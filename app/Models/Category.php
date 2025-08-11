<?php

namespace App\Models;

use App\Helpers\ImageUploader;
use App\Helpers\DatabaseSchemaHelper;
use Exception;
use PDO;

require_once __DIR__ . '/../Helpers/DatabaseSchemaHelper.php';

class Category
{
  private $conn;
  private $imageUploader;

  public function __construct($conn)
  {
    $this->conn = $conn;
    $this->imageUploader = new ImageUploader('categories');
  }

  public function getAllCategories($userId, $limit = null, $offset = null, $filter = [], $sort = null, $search = '')
  {
    // Check if we need to sort by product count
    $needsProductCountJoin = $sort && isset($sort['column']) && $sort['column'] === 'product_count';

    if ($needsProductCountJoin) {
      // Use a subquery to get product counts for sorting
      $sql = "SELECT c.*, COALESCE(pc.product_count, 0) as product_count 
              FROM categories c
              LEFT JOIN (
                SELECT category_id, COUNT(*) as product_count 
                FROM products p2
                WHERE 1=1";

      $params = [];

      // Add user filtering for products subquery if column exists
      $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'products', $userId, 'p2');
      if ($userWhere) {
        $sql .= $userWhere;
        $params[] = $userId;
      }

      $sql .= " GROUP BY category_id
              ) pc ON c.id = pc.category_id
              WHERE 1=1";
    } else {
      $sql = "SELECT c.* FROM categories c WHERE 1=1";
      $params = [];
    }

    // Add user filtering for categories if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'categories', $userId, 'c');
    if ($userWhere) {
      $sql .= $userWhere;
      $params[] = $userId;
    }

    // Apply search condition if provided
    if ($search) {
      $sql .= " AND (c.name LIKE ? OR c.description LIKE ?)";
      $searchTerm = '%' . $search . '%';
      $params[] = $searchTerm;
      $params[] = $searchTerm;
    }

    // Apply filters
    if ($filter) {
      if (isset($filter['show_active']) || isset($filter['show_inactive'])) {
        $conditions = [];
        if (!empty($filter['show_active'])) {
          $conditions[] = "c.status = 'active'";
        }
        if (!empty($filter['show_inactive'])) {
          $conditions[] = "c.status = 'inactive'";
        }
        if ($conditions) {
          $sql .= " AND (" . implode(" OR ", $conditions) . ")";
        }
      }
    }

    // Apply sorting
    if ($sort && is_array($sort) && !empty($sort['column']) && !empty($sort['direction'])) {
      $validColumns = [
        'name' => 'c.name',
        'status' => 'c.status',
        'created_at' => 'c.created_at',
        'product_count' => $needsProductCountJoin ? 'product_count' : 'c.created_at'
      ];

      $column = $validColumns[$sort['column']] ?? 'c.created_at';
      $direction = strtoupper($sort['direction']) === 'ASC' ? 'ASC' : 'DESC';

      $sql .= " ORDER BY {$column} {$direction}";
    } else {
      $sql .= " ORDER BY c.name ASC";
    }

    if ($limit !== null && $offset !== null) {
      $sql .= " LIMIT ? OFFSET ?";
      $params[] = $limit;
      $params[] = $offset;
    }

    $stmt = $this->conn->prepare($sql);

    foreach ($params as $i => $param) {
      $stmt->bindValue($i + 1, $param, is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function getTotalCategories($userId, $filter = null, $search = '')
  {
    $sql = "SELECT COUNT(*) as total FROM categories WHERE 1=1";
    $params = [];

    // Add user filtering if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'categories', $userId);
    if ($userWhere) {
      $sql .= $userWhere;
      $params[] = $userId;
    }

    // Apply search condition if provided
    if ($search) {
      $sql .= " AND (name LIKE ? OR description LIKE ?)";
      $searchTerm = '%' . $search . '%';
      $params[] = $searchTerm;
      $params[] = $searchTerm;
    }

    // Apply filters
    if ($filter) {
      if (isset($filter['show_active']) || isset($filter['show_inactive'])) {
        $conditions = [];
        if (!empty($filter['show_active'])) {
          $conditions[] = "status = 'active'";
        }
        if (!empty($filter['show_inactive'])) {
          $conditions[] = "status = 'inactive'";
        }
        if ($conditions) {
          $sql .= " AND (" . implode(" OR ", $conditions) . ")";
        }
      }
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);
    $result = $stmt->fetch(\PDO::FETCH_ASSOC);
    return (int)$result['total'];
  }

  public function getCategoryById($userId, $id)
  {
    $sql = "SELECT * FROM categories WHERE id = ?";
    $params = [$id];

    // Add user filtering if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'categories', $userId);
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

  /**
   * Check if adding a new category would exceed the tenant's category limit
   */
  private function checkCategoryLimit($userId)
  {
    try {
      // Get current tenant ID from session or context
      $tenantId = $_SESSION['tenant_id'] ?? null;
      if (!$tenantId) {
        // If no tenant context, skip limit check (for backwards compatibility)
        return;
      }

      // Get tenant configurations
      $masterConn = getMasterConnection();
      require_once __DIR__ . '/Tenant.php';
      $tenantModel = new Tenant($masterConn);
      $configs = $tenantModel->getTenantConfigurations($tenantId);

      // Check if max_categories limit exists
      if (!isset($configs['max_categories'])) {
        // No limit configured, allow creation
        return;
      }

      $maxCategories = (int)$configs['max_categories'];

      // Count current categories for the user
      $currentCount = $this->count($userId);

      if ($currentCount >= $maxCategories) {
        throw new Exception("Category limit reached. You can have a maximum of {$maxCategories} categories. Please delete some categories or upgrade your plan to add more.");
      }
    } catch (Exception $e) {
      // If it's our custom limit exception, re-throw it
      if (strpos($e->getMessage(), 'Category limit reached') !== false) {
        throw $e;
      }
      // For other errors (like missing tenant info), log and continue
      error_log("Error checking category limit: " . $e->getMessage());
    }
  }

  public function addCategory($userId, $name, $description, $image = null, $status = 'active')
  {
    try {
      // Check category limit before adding
      $this->checkCategoryLimit($userId);

      if (!$this->conn) {
        throw new Exception("Database connection not established");
      }

      error_log("CategoryModel: Adding category - Name: $name, Description: $description, Status: $status");

      // Start a transaction to prevent race conditions
      $this->conn->beginTransaction();

      try {
        // Check for duplicate name within transaction
        if ($this->categoryNameExists($userId, $name)) {
          error_log("CategoryModel: Duplicate name found for: $name");
          $this->conn->rollback();
          return ['success' => false, 'message' => 'A category with this name already exists'];
        }

        // Handle image upload
        $image_path = null;
        if ($image && is_array($image) && $image['error'] === 0) {
          try {
            error_log("CategoryModel: Processing image upload - Original name: " . $image['name'] . ", Size: " . $image['size']);
            $upload_result = $this->imageUploader->upload($image);
            if ($upload_result) {
              $image_path = $upload_result;
              error_log("Category image upload successful: " . $image_path);
            }
          } catch (Exception $e) {
            error_log("Category image upload failed: " . $e->getMessage());
            $this->conn->rollback();
            throw new Exception("Image upload failed: " . $e->getMessage());
          }
        } else {
          error_log("CategoryModel: No image uploaded or upload error. Image data: " . json_encode($image));
        }

        // Build adaptive INSERT query
        $baseColumns = ['name', 'description', 'image', 'status'];
        $columns = DatabaseSchemaHelper::getInsertColumns($this->conn, 'categories', $baseColumns, $userId);
        $values = DatabaseSchemaHelper::getInsertValues($this->conn, 'categories', [$name, $description, $image_path, $status], $userId);
        $placeholders = DatabaseSchemaHelper::getInsertPlaceholders($this->conn, 'categories', count($baseColumns), $userId);

        $sql = "INSERT INTO categories (" . implode(', ', $columns) . ") VALUES ({$placeholders})";
        error_log("CategoryModel: SQL Query: " . $sql);
        error_log("CategoryModel: Values: " . json_encode($values));

        $stmt = $this->conn->prepare($sql);

        foreach ($values as $i => $value) {
          $stmt->bindValue($i + 1, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }

        if ($stmt->execute()) {
          $categoryId = $this->conn->lastInsertId();
          $this->conn->commit();
          error_log("CategoryModel: Category added successfully with ID: " . $categoryId);

          return [
            'success' => true,
            'message' => 'Category added successfully',
            'category_id' => $categoryId
          ];
        } else {
          error_log("CategoryModel: Failed to execute statement - Error: " . implode(', ', $stmt->errorInfo()));
          $this->conn->rollback();
          return ['success' => false, 'message' => 'Failed to add category'];
        }
      } catch (Exception $e) {
        error_log("CategoryModel: Exception in transaction: " . $e->getMessage());
        $this->conn->rollback();
        throw $e;
      }
    } catch (Exception $e) {
      error_log("CategoryModel: Exception in addCategory: " . $e->getMessage());
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function updateCategory($userId, $id, $name, $description, $new_image, $status)
  {
    try {
      $current_category = $this->getCategoryById($userId, $id);
      if (!$current_category) {
        throw new Exception('Category not found');
      }

      if (empty($name)) {
        throw new Exception('Category name is required');
      }

      if ($this->categoryNameExists($userId, $name, $id)) {
        throw new Exception('A category with this name already exists');
      }

      $image_path = $current_category['image'];

      // Handle image removal if checkbox is checked
      if (isset($_POST['remove_image']) && $_POST['remove_image'] == '1') {
        if ($current_category['image']) {
          $this->imageUploader->delete($current_category['image']);
        }
        $image_path = '';
      } elseif ($new_image && is_array($new_image) && $new_image['error'] === 0) {
        // Handle new image upload
        if ($current_category['image']) {
          $this->imageUploader->delete($current_category['image']);
        }
        $upload_result = $this->imageUploader->upload($new_image);
        if ($upload_result) {
          $image_path = $upload_result;
        }
      }

      $sql = "UPDATE categories SET name = ?, description = ?, image = ?, status = ? WHERE id = ?";
      $params = [$name, $description, $image_path, $status, $id];

      // Add user filtering if column exists
      $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'categories', $userId);
      if ($userWhere) {
        $sql .= $userWhere;
        $params[] = $userId;
      }

      $stmt = $this->conn->prepare($sql);

      foreach ($params as $i => $param) {
        $stmt->bindValue($i + 1, $param, is_int($param) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
      }

      if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Category updated successfully'];
      }

      throw new Exception($stmt->errorInfo()[2] ?? 'Failed to update category');
    } catch (Exception $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function deleteCategory($userId, $id)
  {
    try {
      // Check if category has products
      $productCount = $this->getProductCountForCategory($userId, $id);
      if ($productCount > 0) {
        return ['success' => false, 'message' => 'Cannot delete category with associated products'];
      }

      $sql = "DELETE FROM categories WHERE id = ?";
      $params = [$id];

      // Add user filtering if column exists
      $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'categories', $userId);
      if ($userWhere) {
        $sql .= $userWhere;
        $params[] = $userId;
      }

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);

      if ($stmt->rowCount() > 0) {
        return ['success' => true, 'message' => 'Category deleted successfully'];
      } else {
        return ['success' => false, 'message' => 'Category not found or could not be deleted'];
      }
    } catch (Exception $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function bulkDelete($userId, $ids)
  {
    try {
      if (empty($ids) || !is_array($ids)) {
        throw new Exception('No categories selected for deletion');
      }

      // Check if any categories have products
      $placeholders = str_repeat('?,', count($ids) - 1) . '?';
      $sql = "SELECT COUNT(*) FROM products WHERE category_id IN ($placeholders)";
      $params = $ids;

      // Add user filtering if column exists in products table
      $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'products', $userId);
      if ($userWhere) {
        $sql .= $userWhere;
        $params[] = $userId;
      }

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);
      $productCount = $stmt->fetchColumn();

      if ($productCount > 0) {
        return ['success' => false, 'message' => 'Cannot delete categories with associated products'];
      }

      // Delete categories
      $sql = "DELETE FROM categories WHERE id IN ($placeholders)";
      $params = $ids;

      // Add user filtering if column exists
      $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'categories', $userId);
      if ($userWhere) {
        $sql .= $userWhere;
        $params[] = $userId;
      }

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);

      $deletedCount = $stmt->rowCount();

      return [
        'success' => true,
        'message' => "Successfully deleted {$deletedCount} category(ies)",
        'deleted_count' => $deletedCount
      ];
    } catch (Exception $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  private function categoryNameExists($userId, $name, $excludeId = null)
  {
    $sql = "SELECT id FROM categories WHERE LOWER(name) = LOWER(?)";
    $params = [trim($name)];

    // Add user filtering if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'categories', $userId);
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
  }

  private function getProductCountForCategory($userId, $categoryId)
  {
    $sql = "SELECT COUNT(*) FROM products WHERE category_id = ?";
    $params = [$categoryId];

    // Add user filtering if column exists in products table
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
   * Get total count of all categories for a user
   */
  public function count($userId)
  {
    $sql = "SELECT COUNT(*) FROM categories WHERE 1=1";
    $params = [];

    // Add user filtering if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'categories', $userId);
    if ($userWhere) {
      $sql .= $userWhere;
      $params[] = $userId;
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
  }

  /**
   * Get product count for a specific category
   */
  public function getProductCount($userId, $categoryId)
  {
    return $this->getProductCountForCategory($userId, $categoryId);
  }

  /**
   * Check if category name already exists (public method for AJAX requests)
   */
  public function checkDuplicateName($userId, $name, $excludeId = null)
  {
    return $this->categoryNameExists($userId, $name, $excludeId);
  }
}
