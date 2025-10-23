<?php

namespace App\Models;

use App\Helpers\ImageUploader;
use App\Helpers\DatabaseSchemaHelper;
use Exception;
use PDO;

require_once __DIR__ . '/../Helpers/DatabaseSchemaHelper.php';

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
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE 1=1";

    $params = [];

    // Add user filtering if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'products', $userId, 'p');
    if ($userWhere) {
      $sql .= $userWhere;
      $params[] = $userId;
    }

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
      // Special case: if no filters are enabled, show no results
      if (isset($filter['show_no_filters']) && $filter['show_no_filters']) {
        $sql .= " AND 1=0";  // This will always return no results
      } elseif (isset($filter['show_active']) || isset($filter['show_inactive'])) {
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
        $threshold = $this->getLowStockThreshold($userId);
        $sql .= " AND p.stock <= ?";
        $params[] = $threshold;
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
        'status' => 'p.status',
        'created_at' => 'p.created_at'
      ];

      $column = $validColumns[$sort['column']] ?? 'p.created_at';
      $direction = strtoupper($sort['direction']) === 'ASC' ? 'ASC' : 'DESC';

      $sql .= " ORDER BY {$column} {$direction}";
    } else {
      // Default sorting
      $sql .= " ORDER BY p.created_at DESC";
    }

    if ($limit !== null && $offset !== null) {
      $sql .= " LIMIT ? OFFSET ?";
      $params[] = $limit;
      $params[] = $offset;
    }

    $stmt = $this->conn->prepare($sql);

    // Bind all parameters
    foreach ($params as $i => $param) {
      $stmt->bindValue($i + 1, $param, is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function countSearchResults($userId, $search)
  {
    $sql = "SELECT COUNT(*) as total 
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE (
                p.name LIKE ? OR 
                p.sku LIKE ? OR 
                p.description LIKE ? OR
                c.name LIKE ? OR
                s.name LIKE ?
            )";

    $params = [];
    $searchTerm = '%' . $search . '%';
    $params = [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm];

    // Add user filtering if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'products', $userId, 'p');
    if ($userWhere) {
      $sql .= $userWhere;
      $params[] = $userId;
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);
    $result = $stmt->fetch(\PDO::FETCH_ASSOC);
    return (int)$result['total'];
  }

  public function getTotalProducts($userId, $filter = null, $search = null)
  {
    if ($search) {
      return $this->countSearchResults($userId, $search);
    }

    $sql = "SELECT COUNT(*) as total FROM products WHERE 1=1";
    $params = [];

    // Add user filtering if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'products', $userId);
    if ($userWhere) {
      $sql .= $userWhere;
      $params[] = $userId;
    }

    if ($filter === 'low-stock') {
      // Get threshold from settings
      $threshold = $this->getLowStockThreshold($userId);
      $sql .= " AND stock <= ?";
      $params[] = $threshold;
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);
    $result = $stmt->fetch(\PDO::FETCH_ASSOC);
    return (int)$result['total'];
  }

  /**
   * Get low stock threshold from settings
   */
  private function getLowStockThreshold($userId)
  {
    try {
      require_once __DIR__ . '/../Controllers/SettingsController.php';
      return \App\Controllers\SettingsController::getSetting($this->conn, $userId, 'low_stock_threshold', 25);
    } catch (\Exception $e) {
      // Fallback to default if settings can't be retrieved
      return 25;
    }
  }

  public function getProductById($userId, $id)
  {
    $sql = "SELECT p.*, c.name as category_name, s.name as supplier_name 
                    FROM products p 
                    LEFT JOIN categories c ON p.category_id = c.id
                    LEFT JOIN suppliers s ON p.supplier_id = s.id
                    WHERE p.id = ?";

    $params = [$id];

    // Add user filtering if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'products', $userId, 'p');
    if ($userWhere) {
      $sql .= $userWhere;
      $params[] = $userId;
    }

    $stmt = $this->conn->prepare($sql);
    foreach ($params as $i => $param) {
      $stmt->bindValue($i + 1, $param, \PDO::PARAM_INT);
    }
    $stmt->execute();

    return $stmt->fetch(\PDO::FETCH_ASSOC);
  }

  public function addProduct($userId, $data)
  {
    try {
      // Verify that category belongs to the user (if user_id column exists in categories)
      if (!empty($data['category_id'])) {
        $categorySql = "SELECT id FROM categories WHERE id = ?";
        $categoryParams = [$data['category_id']];

        $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'categories', $userId);
        if ($userWhere) {
          $categorySql .= $userWhere;
          $categoryParams[] = $userId;
        }

        $categoryCheck = $this->conn->prepare($categorySql);
        $categoryCheck->execute($categoryParams);
        if (!$categoryCheck->fetch()) {
          throw new Exception("Invalid category selected");
        }
      }

      // Verify that supplier exists (suppliers might not have user_id filtering)
      if (!empty($data['supplier_id'])) {
        $supplierSql = "SELECT id FROM suppliers WHERE id = ?";
        $supplierParams = [$data['supplier_id']];

        $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'suppliers', $userId);
        if ($userWhere) {
          $supplierSql .= $userWhere;
          $supplierParams[] = $userId;
        }

        $supplierCheck = $this->conn->prepare($supplierSql);
        $supplierCheck->execute($supplierParams);
        if (!$supplierCheck->fetch()) {
          throw new Exception("Invalid supplier selected");
        }
      }

      // Handle image upload
      $image_path = null;
      if (!empty($data['image']) && is_array($data['image']) && $data['image']['error'] === 0) {
        $upload_result = $this->imageUploader->upload($data['image']);
        if ($upload_result) {
          $image_path = $upload_result;
        }
      }

      // Build adaptive INSERT query with all WooCommerce fields
      $baseColumns = [
        'name',
        'sku',
        'description',
        'short_description',
        'price',
        'sale_price',
        'sale_date_from',
        'sale_date_to',
        'stock',
        'low_stock_amount',
        'category_id',
        'supplier_id',
        'brand',
        'image',
        'status',
        'product_type',
        'catalog_visibility',
        'featured',
        'virtual',
        'tax_status',
        'tax_class',
        'weight',
        'length',
        'width',
        'height',
        'shipping_class',
        'purchase_note',
        'tags',
        'reviews_allowed',
        'sold_individually'
      ];

      $values = [
        $data['name'],
        $data['sku'],
        $data['description'] ?? '',
        $data['short_description'] ?? '',
        $data['price'],
        $data['sale_price'] ?? null,
        $data['sale_date_from'] ?? null,
        $data['sale_date_to'] ?? null,
        $data['stock'],
        $data['low_stock_amount'] ?? null,
        $data['category_id'] ?? null,
        $data['supplier_id'] ?? null,
        $data['brand'] ?? null,
        $image_path,
        $data['status'] ?? 'active',
        $data['product_type'] ?? 'simple',
        $data['catalog_visibility'] ?? 'visible',
        !empty($data['featured']) ? 1 : 0,
        !empty($data['virtual']) ? 1 : 0,
        $data['tax_status'] ?? 'taxable',
        $data['tax_class'] ?? '',
        $data['weight'] ?? null,
        $data['length'] ?? null,
        $data['width'] ?? null,
        $data['height'] ?? null,
        $data['shipping_class'] ?? null,
        $data['purchase_note'] ?? '',
        $data['tags'] ?? '',
        isset($data['reviews_allowed']) ? 1 : 0,
        !empty($data['sold_individually']) ? 1 : 0
      ];

      $columns = DatabaseSchemaHelper::getInsertColumns($this->conn, 'products', $baseColumns, $userId);
      $values = DatabaseSchemaHelper::getInsertValues($this->conn, 'products', $values, $userId);
      $placeholders = DatabaseSchemaHelper::getInsertPlaceholders($this->conn, 'products', count($baseColumns), $userId);

      $sql = "INSERT INTO products (" . implode(', ', $columns) . ") VALUES ({$placeholders})";
      $stmt = $this->conn->prepare($sql);

      foreach ($values as $i => $value) {
        $stmt->bindValue($i + 1, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
      }

      if ($stmt->execute()) {
        $productId = $this->conn->lastInsertId();
        return ['success' => true, 'message' => 'Product added successfully', 'product_id' => $productId];
      }

      return ['success' => false, 'message' => $stmt->errorInfo()[2]];
    } catch (Exception $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function updateProduct($userId, $id, $data)
  {
    try {
      $current_product = $this->getProductById($userId, $id);
      if (!$current_product) {
        throw new Exception('Product not found');
      }

      // Verify that category belongs to the user (if user_id column exists)
      if (!empty($data['category_id'])) {
        $categorySql = "SELECT id FROM categories WHERE id = ?";
        $categoryParams = [$data['category_id']];

        $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'categories', $userId);
        if ($userWhere) {
          $categorySql .= $userWhere;
          $categoryParams[] = $userId;
        }

        $categoryCheck = $this->conn->prepare($categorySql);
        $categoryCheck->execute($categoryParams);
        if (!$categoryCheck->fetch()) {
          throw new Exception("Invalid category selected");
        }
      }

      // Verify that supplier exists (suppliers might not have user_id filtering)
      if (!empty($data['supplier_id'])) {
        $supplierSql = "SELECT id FROM suppliers WHERE id = ?";
        $supplierParams = [$data['supplier_id']];

        $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'suppliers', $userId);
        if ($userWhere) {
          $supplierSql .= $userWhere;
          $supplierParams[] = $userId;
        }

        $supplierCheck = $this->conn->prepare($supplierSql);
        $supplierCheck->execute($supplierParams);
        if (!$supplierCheck->fetch()) {
          throw new Exception("Invalid supplier selected");
        }
      }

      // Validate required fields
      if (empty($data['name'])) {
        throw new Exception('Product name is required');
      }
      if (empty($data['sku'])) {
        throw new Exception('SKU is required');
      }
      if ($data['price'] < 0) {
        throw new Exception('Price cannot be negative');
      }
      if ($data['stock'] < 0) {
        throw new Exception('Stock cannot be negative');
      }

      $image_path = $current_product['image'];

      // Handle image removal if checkbox is checked
      if (isset($_POST['remove_image']) && $_POST['remove_image'] == '1') {
        if ($current_product['image']) {
          $this->imageUploader->delete($current_product['image']);
        }
        $image_path = '';
      } elseif (!empty($data['image']) && is_array($data['image']) && $data['image']['error'] === 0) {
        // Handle new image upload
        // Delete old image if exists
        if ($current_product['image']) {
          $this->imageUploader->delete($current_product['image']);
        }
        // Upload new image
        $upload_result = $this->imageUploader->upload($data['image']);
        if ($upload_result) {
          $image_path = $upload_result;
        }
      }

      $sql = "UPDATE products 
              SET name = ?, sku = ?, category_id = ?, supplier_id = ?, brand = ?,
                  price = ?, sale_price = ?, sale_date_from = ?, sale_date_to = ?,
                  stock = ?, low_stock_amount = ?, description = ?, short_description = ?,
                  image = ?, status = ?, product_type = ?, catalog_visibility = ?,
                  featured = ?, virtual = ?, tax_status = ?, tax_class = ?,
                  weight = ?, length = ?, width = ?, height = ?, shipping_class = ?,
                  purchase_note = ?, tags = ?, reviews_allowed = ?, sold_individually = ?
              WHERE id = ?";

      $params = [
        $data['name'],
        $data['sku'],
        $data['category_id'] ?? null,
        $data['supplier_id'] ?? null,
        $data['brand'] ?? null,
        $data['price'],
        $data['sale_price'] ?? null,
        $data['sale_date_from'] ?? null,
        $data['sale_date_to'] ?? null,
        $data['stock'],
        $data['low_stock_amount'] ?? null,
        $data['description'] ?? '',
        $data['short_description'] ?? '',
        $image_path,
        $data['status'] ?? 'active',
        $data['product_type'] ?? 'simple',
        $data['catalog_visibility'] ?? 'visible',
        !empty($data['featured']) ? 1 : 0,
        !empty($data['virtual']) ? 1 : 0,
        $data['tax_status'] ?? 'taxable',
        $data['tax_class'] ?? '',
        $data['weight'] ?? null,
        $data['length'] ?? null,
        $data['width'] ?? null,
        $data['height'] ?? null,
        $data['shipping_class'] ?? null,
        $data['purchase_note'] ?? '',
        $data['tags'] ?? '',
        isset($data['reviews_allowed']) ? 1 : 0,
        !empty($data['sold_individually']) ? 1 : 0,
        $id
      ];

      // Add user filtering if column exists
      $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'products', $userId);
      if ($userWhere) {
        $sql .= $userWhere;
        $params[] = $userId;
      }

      $stmt = $this->conn->prepare($sql);

      foreach ($params as $i => $param) {
        $stmt->bindValue($i + 1, $param, is_int($param) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
      }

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
      $this->conn->beginTransaction();

      // Delete related stock movements first
      $sql = "DELETE FROM stock_movements WHERE product_id = ?";
      $params = [$id];

      $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'stock_movements', $userId);
      if ($userWhere) {
        $sql .= $userWhere;
        $params[] = $userId;
      }

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);

      // Now delete the product
      $sql = "DELETE FROM products WHERE id = ?";
      $params = [$id];

      $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'products', $userId);
      if ($userWhere) {
        $sql .= $userWhere;
        $params[] = $userId;
      }

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);

      if ($stmt->rowCount() > 0) {
        $this->conn->commit();
        return ['success' => true, 'message' => 'Product deleted successfully'];
      } else {
        $this->conn->rollback();
        return ['success' => false, 'message' => 'Product not found or could not be deleted'];
      }
    } catch (Exception $e) {
      $this->conn->rollback();
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function bulkDelete($userId, $ids)
  {
    try {
      if (empty($ids) || !is_array($ids)) {
        throw new Exception('No products selected for deletion');
      }

      $this->conn->beginTransaction();

      $placeholders = str_repeat('?,', count($ids) - 1) . '?';

      // First, fetch the product details before deletion for activity logging
      $sql = "SELECT id, name FROM products WHERE id IN ($placeholders)";
      $params = $ids;

      $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'products', $userId);
      if ($userWhere) {
        $sql .= $userWhere;
        $params[] = $userId;
      }

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);
      $productsToDelete = $stmt->fetchAll(PDO::FETCH_ASSOC);

      // Delete related stock movements first
      $sql = "DELETE FROM stock_movements WHERE product_id IN ($placeholders)";
      $params = $ids;

      $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'stock_movements', $userId);
      if ($userWhere) {
        $sql .= $userWhere;
        $params[] = $userId;
      }

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);

      // Delete the products
      $sql = "DELETE FROM products WHERE id IN ($placeholders)";
      $params = $ids;

      $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'products', $userId);
      if ($userWhere) {
        $sql .= $userWhere;
        $params[] = $userId;
      }

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);

      $deletedCount = $stmt->rowCount();

      $this->conn->commit();

      return [
        'success' => true,
        'message' => "Successfully deleted {$deletedCount} product(s)",
        'deleted_count' => $deletedCount,
        'products' => $productsToDelete
      ];
    } catch (Exception $e) {
      $this->conn->rollback();
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  /**
   * Check if a product name already exists (excluding a specific product ID)
   */
  public function checkDuplicateName($userId, $name, $excludeId = null)
  {
    try {
      $sql = "SELECT id FROM products WHERE LOWER(name) = LOWER(?)";
      $params = [trim((string)($name ?? ''))];

      // Add user filtering if column exists
      $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'products', $userId);
      if ($userWhere) {
        $sql .= $userWhere;
        $params[] = $userId;
      }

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
      $sql = "SELECT id FROM products WHERE UPPER(sku) = UPPER(?)";
      $params = [trim((string)($sku ?? ''))];

      // Add user filtering if column exists
      $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'products', $userId);
      if ($userWhere) {
        $sql .= $userWhere;
        $params[] = $userId;
      }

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
   * Get total count of all products for a user
   */
  public function count($userId)
  {
    $sql = "SELECT COUNT(*) FROM products WHERE 1=1";
    $params = [];

    // Add user filtering if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'products', $userId);
    if ($userWhere) {
      $sql .= $userWhere;
      $params[] = $userId;
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
  }

  /**
   * Get WooCommerce sync status for a product
   */
  public function getWooSyncStatus($userId, $productId)
  {
    try {
      $sql = "SELECT setting_value FROM settings 
              WHERE setting_key = ? AND user_id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute(["woo_sync_{$productId}", $userId]);
      $result = $stmt->fetch(\PDO::FETCH_ASSOC);

      if ($result) {
        return json_decode($result['setting_value'], true);
      }

      return null;
    } catch (Exception $e) {
      error_log("Error getting WooCommerce sync status: " . $e->getMessage());
      return null;
    }
  }

  /**
   * Check if a product is synced with WooCommerce
   */
  public function isWooSynced($userId, $productId)
  {
    return $this->getWooSyncStatus($userId, $productId) !== null;
  }

  /**
   * Get filtered count of products based on filters and search
   */
  public function getFilteredCount($userId, $filter = null, $search = null)
  {
    // Build the SQL query to count filtered results
    $sql = "SELECT COUNT(*) as total FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE 1=1";

    $params = [];

    // Add user filtering if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'products', $userId, 'p');
    if ($userWhere) {
      $sql .= $userWhere;
      $params[] = $userId;
    }

    // Apply search conditions if search is provided
    if ($search) {
      $sql .= " AND (p.name LIKE ? 
                OR p.sku LIKE ? 
                OR p.description LIKE ?
                OR c.name LIKE ?
                OR s.name LIKE ?)";

      $searchTerm = '%' . $search . '%';
      $params[] = $searchTerm;
      $params[] = $searchTerm;
      $params[] = $searchTerm;
      $params[] = $searchTerm;
      $params[] = $searchTerm;
    }

    // Apply filters
    if ($filter) {
      // Special case: if no filters are enabled, show no results
      if (isset($filter['show_no_filters']) && $filter['show_no_filters']) {
        $sql .= " AND 1=0";  // This will always return no results
      } elseif (isset($filter['show_active']) || isset($filter['show_inactive'])) {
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

      // Apply stock filter
      if (isset($filter['stock_status']) && $filter['stock_status'] === 'low') {
        $threshold = $this->getLowStockThreshold($userId);
        $sql .= " AND p.stock <= ?";
        $params[] = $threshold;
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
   * Get product by SKU
   */
  public function getProductBySku($userId, $sku)
  {
    try {
      $sql = "SELECT * FROM products WHERE sku = ?";
      $params = [$sku];

      // Add user filtering if column exists
      $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'products', $userId);
      if ($userWhere) {
        $sql .= $userWhere;
        $params[] = $userId;
      }

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);
      return $stmt->fetch(\PDO::FETCH_ASSOC);
    } catch (Exception $e) {
      error_log("Error getting product by SKU: " . $e->getMessage());
      return null;
    }
  }

  /**
   * Create product from WooCommerce data
   */
  public function createFromWooCommerce($userId, $wooProduct)
  {
    try {
      $name = $wooProduct['name'] ?? 'Unnamed Product';
      $sku = $wooProduct['sku'] ?? 'WOO-' . time();
      $description = $wooProduct['description'] ?? '';
      $price = floatval($wooProduct['price'] ?? 0);
      $stock = intval($wooProduct['stock'] ?? 0);
      $status = $wooProduct['status'] ?? 'active';
      $brand = $wooProduct['brand'] ?? null;

      // Use category_id from WooCommerce if provided, otherwise null
      $categoryId = $wooProduct['category_id'] ?? null;
      $supplierId = null;
      $image = $wooProduct['image'] ?? null; // Image path from WooCommerce import

      // Build adaptive INSERT query
      $baseColumns = ['name', 'sku', 'description', 'price', 'stock', 'category_id', 'supplier_id', 'brand', 'image', 'status'];
      $columns = DatabaseSchemaHelper::getInsertColumns($this->conn, 'products', $baseColumns, $userId);
      $values = DatabaseSchemaHelper::getInsertValues($this->conn, 'products', [$name, $sku, $description, $price, $stock, $categoryId, $supplierId, $brand, $image, $status], $userId);
      $placeholders = DatabaseSchemaHelper::getInsertPlaceholders($this->conn, 'products', count($baseColumns), $userId);

      $sql = "INSERT INTO products (" . implode(', ', $columns) . ") VALUES ({$placeholders})";
      $stmt = $this->conn->prepare($sql);

      foreach ($values as $i => $value) {
        $stmt->bindValue($i + 1, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
      }

      if ($stmt->execute()) {
        $productId = $this->conn->lastInsertId();
        return ['success' => true, 'message' => 'Product imported from WooCommerce', 'product_id' => $productId];
      }

      return ['success' => false, 'message' => $stmt->errorInfo()[2]];
    } catch (Exception $e) {
      error_log("Error creating product from WooCommerce: " . $e->getMessage());
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  /**
   * Update product from WooCommerce data
   */
  public function updateFromWooCommerce($userId, $productId, $wooProduct)
  {
    try {
      // Get current product
      $currentProduct = $this->getProductById($userId, $productId);
      if (!$currentProduct) {
        throw new Exception('Product not found');
      }

      $name = $wooProduct['name'] ?? $currentProduct['name'];
      $sku = $wooProduct['sku'] ?? $currentProduct['sku'];
      $description = $wooProduct['description'] ?? $currentProduct['description'];
      $price = floatval($wooProduct['price'] ?? $currentProduct['price']);
      $stock = intval($wooProduct['stock'] ?? $currentProduct['stock']);
      $status = $wooProduct['status'] ?? $currentProduct['status'];
      $brand = $wooProduct['brand'] ?? $currentProduct['brand'];

      // Update category if provided from WooCommerce, otherwise keep existing
      $categoryId = $wooProduct['category_id'] ?? $currentProduct['category_id'];
      $supplierId = $currentProduct['supplier_id'];
      // Update image if provided from WooCommerce, otherwise keep existing
      $image = $wooProduct['image'] ?? $currentProduct['image'];

      $sql = "UPDATE products 
              SET name = ?, sku = ?, category_id = ?, supplier_id = ?, brand = ?,
                  price = ?, stock = ?, description = ?, image = ?, status = ? 
              WHERE id = ?";

      $params = [$name, $sku, $categoryId, $supplierId, $brand, $price, $stock, $description, $image, $status, $productId];

      // Add user filtering if column exists
      $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'products', $userId);
      if ($userWhere) {
        $sql .= $userWhere;
        $params[] = $userId;
      }

      $stmt = $this->conn->prepare($sql);

      foreach ($params as $i => $param) {
        $stmt->bindValue($i + 1, $param, is_int($param) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
      }

      if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Product updated from WooCommerce'];
      }

      throw new Exception($stmt->errorInfo()[2] ?? 'Failed to update product');
    } catch (Exception $e) {
      error_log("Error updating product from WooCommerce: " . $e->getMessage());
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }
}
