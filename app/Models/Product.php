<?php

namespace App\Models;

use App\Helpers\ImageUploader;
use Exception;
use PDO;

require_once __DIR__ . '/../Helpers/Constants.php';

class Product
{
  private $conn;
  private $imageUploader;

  public function __construct($conn)
  {
    $this->conn = $conn;
    $this->imageUploader = new ImageUploader('products');
  }

  public function getAllProducts($userId, $limit = null, $offset = null, $filter = [], $search = '', $sort = null)
  {
    $sql = "SELECT p.*, c.name AS category_name, s.name AS supplier_name 
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id AND c.user_id = ?
            LEFT JOIN suppliers s ON p.supplier_id = s.id AND s.user_id = ?
            WHERE p.user_id = ?";

    $params = [$userId, $userId, $userId];

    // Apply search condition if provided
    if ($search) {
      $sql .= " AND (
            p.name LIKE ? OR 
            p.sku LIKE ? OR 
            p.description LIKE ? OR
            c.name LIKE ? OR
            s.name LIKE ?
        )";
      $searchTerm = '%' . $search . '%';
      // Add all search parameters
      $params[] = $searchTerm;
      $params[] = $searchTerm;
      $params[] = $searchTerm;
      $params[] = $searchTerm;
      $params[] = $searchTerm;
    }

    // Apply filters
    if ($filter) {
      if (isset($filter['show_active']) || isset($filter['show_inactive'])) {
        $conditions = [];
        if (!empty($filter['show_active'])) {
          $conditions[] = "p.status = 'active'";
        }
        if (!empty($filter['show_inactive'])) {
          $conditions[] = "p.status = 'inactive'";
        }
        if ($conditions) {
          $sql .= " AND (" . implode(" OR ", $conditions) . ")";
        }
      }

      if (isset($filter['stock_status']) && $filter['stock_status'] === 'low') {
        $sql .= " AND p.stock <= 25";
      }
    }

    // Apply sorting
    if ($sort && is_array($sort) && !empty($sort['column']) && !empty($sort['direction'])) {
      $validColumns = [
        'name' => 'p.name',
        'sku' => 'p.sku',
        'price' => 'p.price',
        'stock' => 'p.stock',
        'category' => 'c.name',
        'supplier' => 's.name',
        'status' => 'p.status'
      ];

      $column = $validColumns[$sort['column']] ?? 'p.name';
      $direction = strtoupper($sort['direction']) === 'DESC' ? 'DESC' : 'ASC';

      $sql .= " ORDER BY {$column} {$direction}";
    } else {
      // Default sorting
      $sql .= " ORDER BY p.name ASC";
    }

    if ($limit !== null) {
      $sql .= " LIMIT ?";
      $params[] = (int)$limit;

      if ($offset !== null) {
        $sql .= " OFFSET ?";
        $params[] = (int)$offset;
      }
    }

    $stmt = $this->conn->prepare($sql);

    // Bind all parameters
    foreach ($params as $i => $param) {
      $stmt->bindValue($i + 1, $param);
    }

    return $this->executeAndFetch($stmt);
  }

  public function countSearchResults($userId, $search)
  {
    $sql = "SELECT COUNT(*) as total 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id AND c.user_id = ?
            LEFT JOIN suppliers s ON p.supplier_id = s.id AND s.user_id = ?
            WHERE p.user_id = ? AND (
                p.name LIKE ? OR 
                p.sku LIKE ? OR 
                c.name LIKE ? OR
                s.name LIKE ? OR
                p.description LIKE ?
            )";

    $stmt = $this->conn->prepare($sql);
    $searchTerm = "%{$search}%";

    $stmt->bindValue(1, $userId, \PDO::PARAM_INT);
    $stmt->bindValue(2, $userId, \PDO::PARAM_INT);
    $stmt->bindValue(3, $userId, \PDO::PARAM_INT);
    $stmt->bindValue(4, $searchTerm, \PDO::PARAM_STR);
    $stmt->bindValue(5, $searchTerm, \PDO::PARAM_STR);
    $stmt->bindValue(6, $searchTerm, \PDO::PARAM_STR);
    $stmt->bindValue(7, $searchTerm, \PDO::PARAM_STR);
    $stmt->bindValue(8, $searchTerm, \PDO::PARAM_STR);

    $stmt->execute();
    $result = $stmt->fetch(\PDO::FETCH_ASSOC);
    return (int)$result['total'];
  }

  public function getTotalProducts($userId, $filter = null, $search = null)
  {
    if ($search) {
      return $this->countSearchResults($userId, $search);
    }

    $sql = "SELECT COUNT(*) as total FROM products WHERE user_id = ?";
    $params = [$userId];

    if ($filter === 'low-stock') {
      $sql .= " AND stock <= " . \LOW_STOCK_THRESHOLD;
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);
    $result = $stmt->fetch(\PDO::FETCH_ASSOC);
    return (int)$result['total'];
  }

  public function getProductById($userId, $id)
  {
    $sql = "SELECT p.*, c.name as category_name, s.name as supplier_name 
                    FROM products p 
                    LEFT JOIN categories c ON p.category_id = c.id AND c.user_id = ?
                    LEFT JOIN suppliers s ON p.supplier_id = s.id AND s.user_id = ?
                    WHERE p.id = ? AND p.user_id = ?";

    $stmt = $this->conn->prepare($sql);
    $stmt->bindValue(1, $userId, \PDO::PARAM_INT);
    $stmt->bindValue(2, $userId, \PDO::PARAM_INT);
    $stmt->bindValue(3, $id, \PDO::PARAM_INT);
    $stmt->bindValue(4, $userId, \PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetch(\PDO::FETCH_ASSOC);
  }

  public function addProduct($userId, $name, $sku, $description, $price, $stock, $category_id, $supplier_id, $image, $status = 'active')
  {
    try {
      // Verify that category and supplier belong to the user
      if ($category_id) {
        $categoryCheck = $this->conn->prepare("SELECT id FROM categories WHERE id = ? AND user_id = ?");
        $categoryCheck->execute([$category_id, $userId]);
        if (!$categoryCheck->fetch()) {
          throw new Exception("Invalid category selected");
        }
      }

      if ($supplier_id) {
        $supplierCheck = $this->conn->prepare("SELECT id FROM suppliers WHERE id = ? AND user_id = ?");
        $supplierCheck->execute([$supplier_id, $userId]);
        if (!$supplierCheck->fetch()) {
          throw new Exception("Invalid supplier selected");
        }
      }

      // Handle image upload
      $image_path = null;
      if ($image && is_array($image) && $image['error'] === 0) {
        $upload_result = $this->imageUploader->upload($image);
        if ($upload_result) {
          $image_path = $upload_result;
        }
      }

      $sql = "INSERT INTO products (user_id, name, sku, description, price, stock, category_id, supplier_id, image, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

      $stmt = $this->conn->prepare($sql);

      $stmt->bindValue(1, $userId, \PDO::PARAM_INT);
      $stmt->bindValue(2, $name, \PDO::PARAM_STR);
      $stmt->bindValue(3, $sku, \PDO::PARAM_STR);
      $stmt->bindValue(4, $description, \PDO::PARAM_STR);
      $stmt->bindValue(5, $price, \PDO::PARAM_STR);
      $stmt->bindValue(6, $stock, \PDO::PARAM_INT);
      $stmt->bindValue(7, $category_id, \PDO::PARAM_INT);
      $stmt->bindValue(8, $supplier_id, \PDO::PARAM_INT);
      $stmt->bindValue(9, $image_path, \PDO::PARAM_STR);
      $stmt->bindValue(10, $status, \PDO::PARAM_STR);

      if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Product added successfully'];
      }

      return ['success' => false, 'message' => $stmt->errorInfo()[2]];
    } catch (Exception $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function updateProduct($userId, $id, $name, $sku, $category_id, $supplier_id, $price, $stock, $description, $new_image, $status)
  {
    try {
      $current_product = $this->getProductById($userId, $id);
      if (!$current_product) {
        throw new Exception('Product not found');
      }

      // Verify that category and supplier belong to the user
      if ($category_id) {
        $categoryCheck = $this->conn->prepare("SELECT id FROM categories WHERE id = ? AND user_id = ?");
        $categoryCheck->execute([$category_id, $userId]);
        if (!$categoryCheck->fetch()) {
          throw new Exception("Invalid category selected");
        }
      }

      if ($supplier_id) {
        $supplierCheck = $this->conn->prepare("SELECT id FROM suppliers WHERE id = ? AND user_id = ?");
        $supplierCheck->execute([$supplier_id, $userId]);
        if (!$supplierCheck->fetch()) {
          throw new Exception("Invalid supplier selected");
        }
      }

      // Validate required fields
      if (empty($name)) {
        throw new Exception('Product name is required');
      }
      if (empty($sku)) {
        throw new Exception('SKU is required');
      }
      if ($price < 0) {
        throw new Exception('Price cannot be negative');
      }
      if ($stock < 0) {
        throw new Exception('Stock cannot be negative');
      }

      $image_path = $current_product['image'];

      // Handle image removal if checkbox is checked
      if (isset($_POST['remove_image']) && $_POST['remove_image'] == '1') {
        if ($current_product['image']) {
          $this->imageUploader->delete($current_product['image']);
        }
        $image_path = '';
      } elseif ($new_image && is_array($new_image) && $new_image['error'] === 0) {
        // Handle new image upload
        // Delete old image if exists
        if ($current_product['image']) {
          $this->imageUploader->delete($current_product['image']);
        }
        // Upload new image
        $upload_result = $this->imageUploader->upload($new_image);
        if ($upload_result) {
          $image_path = $upload_result;
        }
      }

      $sql = "UPDATE products 
              SET name = ?, sku = ?, category_id = ?, supplier_id = ?, 
                  price = ?, stock = ?, description = ?, image = ?, status = ? 
              WHERE id = ? AND user_id = ?";

      $stmt = $this->conn->prepare($sql);

      $stmt->bindValue(1, $name, \PDO::PARAM_STR);
      $stmt->bindValue(2, $sku, \PDO::PARAM_STR);
      $stmt->bindValue(3, $category_id, \PDO::PARAM_INT);
      $stmt->bindValue(4, $supplier_id, \PDO::PARAM_INT);
      $stmt->bindValue(5, $price, \PDO::PARAM_STR);
      $stmt->bindValue(6, $stock, \PDO::PARAM_INT);
      $stmt->bindValue(7, $description, \PDO::PARAM_STR);
      $stmt->bindValue(8, $image_path, \PDO::PARAM_STR);
      $stmt->bindValue(9, $status, \PDO::PARAM_STR);
      $stmt->bindValue(10, $id, \PDO::PARAM_INT);
      $stmt->bindValue(11, $userId, \PDO::PARAM_INT);

      if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Product updated successfully'];
      }

      throw new Exception($stmt->errorInfo()[2] ?? 'Failed to update product');
    } catch (Exception $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function deleteProduct($userId, $id)
  {
    try {
      // Start transaction
      $this->conn->beginTransaction();

      // Get product info before deletion for activity log
      $product = $this->getProductById($userId, $id);

      if (!$product) {
        throw new Exception("Product not found");
      }

      // Delete product image if exists
      if ($product['image']) {
        $this->imageUploader->delete($product['image']);
      }

      // First delete related stock movements
      $stmt = $this->conn->prepare("DELETE FROM stock_movements WHERE product_id = ? AND user_id = ?");
      $stmt->bindValue(1, $id, \PDO::PARAM_INT);
      $stmt->bindValue(2, $userId, \PDO::PARAM_INT);
      $stmt->execute();

      // Then delete the product
      $stmt = $this->conn->prepare("DELETE FROM products WHERE id = ? AND user_id = ?");
      $stmt->bindValue(1, $id, \PDO::PARAM_INT);
      $stmt->bindValue(2, $userId, \PDO::PARAM_INT);

      if ($stmt->execute()) {
        // If successful, commit transaction
        $this->conn->commit();
        return ['success' => true];
      }

      // If we get here, something went wrong
      $this->conn->rollBack();
      return ['success' => false, 'message' => 'Failed to delete product'];
    } catch (Exception $e) {
      // If any error occurs, rollback the transaction
      if ($this->conn->inTransaction()) {
        $this->conn->rollBack();
      }
      return ['success' => false, 'message' => "Failed to delete product: " . $e->getMessage()];
    }
  }

  public function bulkDelete($userId, $ids)
  {
    try {
      $this->conn->beginTransaction();

      // Get products info before deletion for activity log
      $placeholders = str_repeat('?,', count($ids) - 1) . '?';
      $stmt = $this->conn->prepare("SELECT * FROM products WHERE id IN ($placeholders) AND user_id = ?");
      foreach ($ids as $i => $id) {
        $stmt->bindValue($i + 1, $id, PDO::PARAM_INT);
      }
      $stmt->bindValue(count($ids) + 1, $userId, PDO::PARAM_INT);
      $stmt->execute();
      $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

      // Delete product images
      foreach ($products as $product) {
        if ($product['image']) {
          $this->imageUploader->delete($product['image']);
        }
      }

      // Delete related stock movements
      $stmt = $this->conn->prepare("DELETE FROM stock_movements WHERE product_id IN ($placeholders) AND user_id = ?");
      foreach ($ids as $i => $id) {
        $stmt->bindValue($i + 1, $id, PDO::PARAM_INT);
      }
      $stmt->bindValue(count($ids) + 1, $userId, PDO::PARAM_INT);
      $stmt->execute();

      // Delete products
      $stmt = $this->conn->prepare("DELETE FROM products WHERE id IN ($placeholders) AND user_id = ?");
      foreach ($ids as $i => $id) {
        $stmt->bindValue($i + 1, $id, PDO::PARAM_INT);
      }
      $stmt->bindValue(count($ids) + 1, $userId, PDO::PARAM_INT);

      if ($stmt->execute()) {
        $this->conn->commit();
        return ['success' => true, 'products' => $products];
      }

      $this->conn->rollBack();
      return ['success' => false, 'message' => 'Failed to delete products'];
    } catch (Exception $e) {
      if ($this->conn->inTransaction()) {
        $this->conn->rollBack();
      }
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  private function executeAndFetch($stmt)
  {
    try {
      $stmt->execute();
      $items = [];
      while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
        $row['status'] = $row['status'] ?? 'active';
        $items[] = $row;
      }
      return $items;
    } catch (Exception $e) {
      error_log("Database error: " . $e->getMessage());
      return [];
    }
  }

  public function count($userId)
  {
    $stmt = $this->conn->prepare("SELECT COUNT(*) FROM products WHERE user_id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetchColumn();
  }

  public function getFilteredCount($userId, $filter = null, $search = null)
  {
    // Build the SQL query to count filtered results
    $sql = "SELECT COUNT(*) as total FROM products p
            LEFT JOIN categories c ON p.category_id = c.id AND c.user_id = ?
            LEFT JOIN suppliers s ON p.supplier_id = s.id AND s.user_id = ?
            WHERE p.user_id = ?";

    $params = [$userId, $userId, $userId];

    // Apply search conditions if search is provided
    if ($search) {
      $sql .= " AND (p.name LIKE ? 
                OR p.sku LIKE ? 
                OR c.name LIKE ?
                OR s.name LIKE ?
                OR p.description LIKE ?)";

      $searchTerm = '%' . $search . '%';
      $params[] = $searchTerm;
      $params[] = $searchTerm;
      $params[] = $searchTerm;
      $params[] = $searchTerm;
      $params[] = $searchTerm;
    }

    // Apply filters
    if ($filter) {
      $activeCondition = $filter['show_active'] ? "p.status = 'active'" : "0=1";
      $inactiveCondition = $filter['show_inactive'] ? "p.status = 'inactive'" : "0=1";

      $sql .= " AND (($activeCondition) OR ($inactiveCondition))";

      // Apply stock filter
      if (isset($filter['stock_status']) && $filter['stock_status'] === 'low') {
        $sql .= " AND p.stock <= 25";
      }
    }

    $stmt = $this->conn->prepare($sql);

    // Bind parameters
    foreach ($params as $i => $param) {
      $stmt->bindValue($i + 1, $param, \PDO::PARAM_STR);
    }

    $stmt->execute();
    $result = $stmt->fetch(\PDO::FETCH_ASSOC);
    return (int)$result['total'];
  }

  /**
   * Check if a product name already exists (excluding a specific product ID)
   */
  public function checkDuplicateName($userId, $name, $excludeId = null)
  {
    try {
      $sql = "SELECT id FROM products WHERE LOWER(name) = LOWER(?) AND user_id = ?";
      $params = [trim($name), $userId];

      if ($excludeId) {
        $sql .= " AND id != ?";
        $params[] = $excludeId;
      }

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);

      return $stmt->fetch(\PDO::FETCH_ASSOC) !== false;
    } catch (Exception $e) {
      return false;
    }
  }

  /**
   * Check if a product SKU already exists (excluding a specific product ID)
   */
  public function checkDuplicateSku($userId, $sku, $excludeId = null)
  {
    try {
      $sql = "SELECT id FROM products WHERE UPPER(sku) = UPPER(?) AND user_id = ?";
      $params = [trim($sku), $userId];

      if ($excludeId) {
        $sql .= " AND id != ?";
        $params[] = $excludeId;
      }

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);

      return $stmt->fetch(\PDO::FETCH_ASSOC) !== false;
    } catch (Exception $e) {
      return false;
    }
  }
}
