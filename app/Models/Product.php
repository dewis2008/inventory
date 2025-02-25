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

  public function getAllProducts($limit = null, $offset = null, $filter = [])
  {
    $sql = "SELECT p.*, c.name as category_name, s.name as supplier_name
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE 1=1";

    if (is_array($filter)) {
      // Show only active products
      if (
        isset($filter['show_active']) && $filter['show_active'] === true &&
        isset($filter['show_inactive']) && $filter['show_inactive'] === false
      ) {
        $sql .= " AND p.status = 'active'";
      }
      // Show only inactive products
      elseif (
        isset($filter['show_active']) && $filter['show_active'] === false &&
        isset($filter['show_inactive']) && $filter['show_inactive'] === true
      ) {
        $sql .= " AND p.status = 'inactive'";
      }
      // Show neither (empty result)
      elseif (
        isset($filter['show_active']) && $filter['show_active'] === false &&
        isset($filter['show_inactive']) && $filter['show_inactive'] === false
      ) {
        $sql .= " AND 1=0"; // Force empty result
      }
      // Show both active and inactive (default) - no additional conditions needed

      // Add stock filter condition
      if (isset($filter['stock_status']) && $filter['stock_status'] === 'low') {
        $sql .= " AND p.stock <= 25";
      }
    }

    $sql .= " ORDER BY p.name ASC";

    if ($limit !== null && $offset !== null) {
      $sql .= " LIMIT ? OFFSET ?";
    }

    $stmt = $this->conn->prepare($sql);

    if ($limit !== null && $offset !== null) {
      $stmt->bindValue(1, $limit, \PDO::PARAM_INT);
      $stmt->bindValue(2, $offset, \PDO::PARAM_INT);
    }

    return $this->executeAndFetch($stmt);
  }

  public function searchProducts($search, $limit = null, $offset = null)
  {
    $sql = "SELECT p.*, c.name as category_name, s.name as supplier_name
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE p.name LIKE :search1 
            OR p.sku LIKE :search2 
            OR c.name LIKE :search3
            OR s.name LIKE :search4
            OR p.description LIKE :search5
            ORDER BY p.name ASC";

    if ($limit !== null && $offset !== null) {
      $sql .= " LIMIT :limit OFFSET :offset";
    }

    $stmt = $this->conn->prepare($sql);
    $searchTerm = "%{$search}%";

    // Bind each search parameter uniquely
    $stmt->bindValue(':search1', $searchTerm, \PDO::PARAM_STR);
    $stmt->bindValue(':search2', $searchTerm, \PDO::PARAM_STR);
    $stmt->bindValue(':search3', $searchTerm, \PDO::PARAM_STR);
    $stmt->bindValue(':search4', $searchTerm, \PDO::PARAM_STR);
    $stmt->bindValue(':search5', $searchTerm, \PDO::PARAM_STR);

    if ($limit !== null && $offset !== null) {
      $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
      $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
    }

    return $this->executeAndFetch($stmt);
  }

  public function countSearchResults($search)
  {
    $sql = "SELECT COUNT(*) as total 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE p.name LIKE :search1 
            OR p.sku LIKE :search2 
            OR c.name LIKE :search3
            OR s.name LIKE :search4
            OR p.description LIKE :search5";

    $stmt = $this->conn->prepare($sql);
    $searchTerm = "%{$search}%";

    $stmt->bindValue(':search1', $searchTerm, \PDO::PARAM_STR);
    $stmt->bindValue(':search2', $searchTerm, \PDO::PARAM_STR);
    $stmt->bindValue(':search3', $searchTerm, \PDO::PARAM_STR);
    $stmt->bindValue(':search4', $searchTerm, \PDO::PARAM_STR);
    $stmt->bindValue(':search5', $searchTerm, \PDO::PARAM_STR);

    $stmt->execute();
    $result = $stmt->fetch(\PDO::FETCH_ASSOC);
    return (int)$result['total'];
  }

  public function getTotalProducts($filter = null, $search = null)
  {
    if ($search) {
      return $this->countSearchResults($search);
    }

    $sql = "SELECT COUNT(*) as total FROM products";
    if ($filter === 'low-stock') {
      $sql .= " WHERE stock <= " . \LOW_STOCK_THRESHOLD;
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute();
    $result = $stmt->fetch(\PDO::PARAM_INT);
    return (int)$result['total'];
  }

  public function getProductById($id)
  {
    $sql = "SELECT p.*, c.name as category_name, s.name as supplier_name 
                    FROM products p 
                    LEFT JOIN categories c ON p.category_id = c.id 
                    LEFT JOIN suppliers s ON p.supplier_id = s.id 
                    WHERE p.id = ?";

    $stmt = $this->conn->prepare($sql);
    $stmt->bindValue(1, $id, \PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetch(\PDO::FETCH_ASSOC);
  }

  public function addProduct($name, $sku, $description, $price, $stock, $category_id, $supplier_id, $image, $status = 'active')
  {
    try {
      // Handle image upload
      $image_path = null;
      if ($image && is_array($image) && $image['error'] === 0) {
        $upload_result = $this->imageUploader->upload($image);
        if ($upload_result) {
          $image_path = $upload_result;
        }
      }

      $sql = "INSERT INTO products (name, sku, description, price, stock, category_id, supplier_id, image, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

      $stmt = $this->conn->prepare($sql);

      // Use PDO bindValue instead of bind_param
      $stmt->bindValue(1, $name, \PDO::PARAM_STR);
      $stmt->bindValue(2, $sku, \PDO::PARAM_STR);
      $stmt->bindValue(3, $description, \PDO::PARAM_STR);
      $stmt->bindValue(4, $price, \PDO::PARAM_STR);
      $stmt->bindValue(5, $stock, \PDO::PARAM_INT);
      $stmt->bindValue(6, $category_id, \PDO::PARAM_INT);
      $stmt->bindValue(7, $supplier_id, \PDO::PARAM_INT);
      $stmt->bindValue(8, $image_path, \PDO::PARAM_STR);
      $stmt->bindValue(9, $status, \PDO::PARAM_STR);

      if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Product added successfully'];
      }

      return ['success' => false, 'message' => $stmt->errorInfo()[2]];
    } catch (Exception $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function updateProduct($id, $name, $sku, $category_id, $supplier_id, $price, $stock, $description, $new_image, $status)
  {
    try {
      $current_product = $this->getProductById($id);
      $image_path = $current_product['image'];

      // Handle image removal if checkbox is checked
      if (isset($_POST['remove_image']) && $_POST['remove_image'] == '1') {
        if ($current_product['image']) {
          $this->imageUploader->delete($current_product['image']);
        }
        $image_path = '';
      }
      // Handle new image upload
      elseif ($new_image && is_array($new_image) && $new_image['error'] === 0) {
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
                WHERE id = ?";

      $stmt = $this->conn->prepare($sql);

      // Use PDO bindValue instead of bind_param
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

      if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Product updated successfully'];
      }

      return ['success' => false, 'message' => $stmt->errorInfo()[2]];
    } catch (Exception $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function deleteProduct($id)
  {
    try {
      // Start transaction
      $this->conn->beginTransaction();

      // Get product info before deletion for activity log
      $product = $this->getProductById($id);

      if (!$product) {
        throw new Exception("Product not found");
      }

      // Delete product image if exists
      if ($product['image']) {
        $this->imageUploader->delete($product['image']);
      }

      // First delete related stock movements
      $stmt = $this->conn->prepare("DELETE FROM stock_movements WHERE product_id = ?");
      $stmt->bindValue(1, $id, \PDO::PARAM_INT);
      $stmt->execute();

      // Then delete the product
      $stmt = $this->conn->prepare("DELETE FROM products WHERE id = ?");
      $stmt->bindValue(1, $id, \PDO::PARAM_INT);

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

  public function bulkDelete($ids)
  {
    try {
      $this->conn->beginTransaction();

      // Get products info before deletion for activity log
      $stmt = $this->conn->prepare("SELECT * FROM products WHERE id IN (" . str_repeat('?,', count($ids) - 1) . "?)");
      foreach ($ids as $i => $id) {
        $stmt->bindValue($i + 1, $id, PDO::PARAM_INT);
      }
      $stmt->execute();
      $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

      // Delete product images
      foreach ($products as $product) {
        if ($product['image']) {
          $this->imageUploader->delete($product['image']);
        }
      }

      // Delete related stock movements
      $stmt = $this->conn->prepare("DELETE FROM stock_movements WHERE product_id IN (" . str_repeat('?,', count($ids) - 1) . "?)");
      foreach ($ids as $i => $id) {
        $stmt->bindValue($i + 1, $id, PDO::PARAM_INT);
      }
      $stmt->execute();

      // Delete products
      $stmt = $this->conn->prepare("DELETE FROM products WHERE id IN (" . str_repeat('?,', count($ids) - 1) . "?)");
      foreach ($ids as $i => $id) {
        $stmt->bindValue($i + 1, $id, PDO::PARAM_INT);
      }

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
  public function count()
  {
    $stmt = $this->conn->prepare("SELECT COUNT(*) FROM products");
    $stmt->execute();
    return $stmt->fetchColumn();
  }
  public function getFilteredCount($filters)
  {
    $sql = "SELECT COUNT(*) as count FROM products WHERE 1=1";

    if (is_array($filters)) {
      // Show only active products
      if (
        isset($filters['show_active']) && $filters['show_active'] === true &&
        isset($filters['show_inactive']) && $filters['show_inactive'] === false
      ) {
        $sql .= " AND status = 'active'";
      }
      // Show only inactive products
      elseif (
        isset($filters['show_active']) && $filters['show_active'] === false &&
        isset($filters['show_inactive']) && $filters['show_inactive'] === true
      ) {
        $sql .= " AND status = 'inactive'";
      }
      // Show neither (empty result)
      elseif (
        isset($filters['show_active']) && $filters['show_active'] === false &&
        isset($filters['show_inactive']) && $filters['show_inactive'] === false
      ) {
        $sql .= " AND 1=0"; // Force empty result
      }
      // Show both active and inactive (default) - no additional conditions needed
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute();
    return (int)$stmt->fetch(\PDO::FETCH_ASSOC)['count'];
  }
}
