<?php

namespace App\Models;

use App\Helpers\ImageUploader;
use Exception;
use PDO;

class Category
{
  private $conn;
  private $imageUploader;

  public function __construct($conn)
  {
    $this->conn = $conn;
    $this->imageUploader = new ImageUploader('categories');
  }

  public function getAllCategories($userId, $limit = null, $offset = 0, $filter = null, $search = '', $sort = null)
  {
    try {
      // Special handling for product count sorting - we need to join with products table
      if ($sort && is_array($sort) && $sort['column'] === 'product_count') {
        return $this->getCategoriesWithProductCounts($userId, $limit, $offset, $filter, $search, $sort);
      }

      // Start building the SQL query with placeholders
      $sql = "SELECT id, name, description, image, status, created_at FROM categories WHERE user_id = ?";
      $whereConditions = [];
      $params = [$userId];

      // Add status filter
      if ($filter) {
        $statusConditions = [];
        if (!empty($filter['show_active'])) {
          $statusConditions[] = "status = 'active'";
        }
        if (!empty($filter['show_inactive'])) {
          $statusConditions[] = "status = 'inactive'";
        }

        if (!empty($statusConditions)) {
          $whereConditions[] = '(' . implode(' OR ', $statusConditions) . ')';
        }
      }

      // Add search condition with proper parameter placeholders
      if (!empty($search)) {
        // Use question mark placeholders for proper parameter binding
        $whereConditions[] = "(name LIKE ? OR description LIKE ?)";
        $params[] = "%" . $search . "%";
        $params[] = "%" . $search . "%";
      }

      // Add WHERE clause if there are conditions
      if (!empty($whereConditions)) {
        $sql .= " AND " . implode(' AND ', $whereConditions);
      }

      // Add sorting
      if ($sort && is_array($sort) && !empty($sort['column']) && !empty($sort['direction'])) {
        $validColumns = [
          'name' => 'name',
          'status' => 'status',
          'created_at' => 'created_at'
        ];

        $column = $validColumns[$sort['column']] ?? 'name';
        $direction = strtoupper($sort['direction']) === 'DESC' ? 'DESC' : 'ASC';

        $sql .= " ORDER BY {$column} {$direction}";
      } else {
        // Default sorting
        $sql .= " ORDER BY name ASC";
      }

      // Add limit and offset
      if ($limit !== null) {
        $sql .= " LIMIT " . intval($limit) . " OFFSET " . intval($offset);
      }

      $stmt = $this->conn->prepare($sql);

      // Bind parameters
      foreach ($params as $i => $param) {
        $stmt->bindValue($i + 1, $param, PDO::PARAM_STR);
      }

      $stmt->execute();
      $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

      // Add product count to each category for display
      foreach ($result as &$category) {
        $category['product_count'] = $this->getProductCount($userId, $category['id']);
      }

      return $result;
    } catch (Exception $e) {
      error_log("Error in getAllCategories: " . $e->getMessage());
      return [];
    }
  }

  /**
   * Get categories with product counts for sorting by product count
   */
  private function getCategoriesWithProductCounts($userId, $limit = null, $offset = 0, $filter = null, $search = '', $sort = null)
  {
    try {
      // Build a query that includes product counts via JOIN
      $sql = "SELECT c.id, c.name, c.description, c.image, c.status, c.created_at, 
            COUNT(p.id) as product_count 
            FROM categories c 
            LEFT JOIN products p ON c.id = p.category_id AND p.user_id = ?
            WHERE c.user_id = ?";

      $whereConditions = [];
      $params = [$userId, $userId];

      // Add status filter
      if ($filter) {
        $statusConditions = [];
        if (!empty($filter['show_active'])) {
          $statusConditions[] = "c.status = 'active'";
        }
        if (!empty($filter['show_inactive'])) {
          $statusConditions[] = "c.status = 'inactive'";
        }

        if (!empty($statusConditions)) {
          $whereConditions[] = '(' . implode(' OR ', $statusConditions) . ')';
        }
      }

      // Add search condition
      if (!empty($search)) {
        $whereConditions[] = "(c.name LIKE ? OR c.description LIKE ?)";
        $params[] = "%" . $search . "%";
        $params[] = "%" . $search . "%";
      }

      // Add WHERE clause if there are conditions
      if (!empty($whereConditions)) {
        $sql .= " AND " . implode(' AND ', $whereConditions);
      }

      // Add GROUP BY to make the COUNT work correctly
      $sql .= " GROUP BY c.id";

      // Add sorting by product count - FIXED DIRECTION HANDLING
      if ($sort && isset($sort['direction'])) {
        $direction = strtoupper($sort['direction']) === 'DESC' ? 'DESC' : 'ASC';
      } else {
        $direction = 'ASC';
      }
      $sql .= " ORDER BY product_count " . $direction;

      // Add LIMIT and OFFSET
      if ($limit !== null) {
        $sql .= " LIMIT " . intval($limit) . " OFFSET " . intval($offset);
      }

      error_log("Category product count sort SQL: " . $sql);
      error_log("Category product count params: " . json_encode($params));

      $stmt = $this->conn->prepare($sql);

      // Bind parameters
      foreach ($params as $i => $param) {
        $stmt->bindValue($i + 1, $param, PDO::PARAM_STR);
      }

      $stmt->execute();
      return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
      error_log("Error in getCategoriesWithProductCounts: " . $e->getMessage());
      return [];
    }
  }

  public function addCategory($userId, $name, $description, $image = null, $status = 'active')
  {
    try {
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

        $sql = "INSERT INTO categories (user_id, name, description, image, status) VALUES (:user_id, :name, :description, :image, :status)";
        $stmt = $this->conn->prepare($sql);

        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':name', $name, \PDO::PARAM_STR);
        $stmt->bindValue(':description', $description, \PDO::PARAM_STR);
        $stmt->bindValue(':image', $image_path, \PDO::PARAM_STR);
        $stmt->bindValue(':status', $status, \PDO::PARAM_STR);

        error_log("CategoryModel: Executing SQL with image_path: " . ($image_path ?? 'NULL'));

        if ($stmt->execute()) {
          $newId = $this->conn->lastInsertId();
          $this->conn->commit();

          error_log("CategoryModel: Category created successfully with ID: $newId");
          return ['success' => true, 'message' => 'Category added successfully'];
        }

        $this->conn->rollback();
        $errorInfo = $stmt->errorInfo();
        error_log("CategoryModel: SQL Error: " . json_encode($errorInfo));

        // Check if it's a duplicate entry error (MySQL error code 1062)
        if ($errorInfo[1] == 1062 && strpos($errorInfo[2], 'unique_name') !== false) {
          throw new Exception('A category with this name already exists');
        }

        throw new Exception($errorInfo[2] ?: 'Database error occurred');
      } catch (Exception $e) {
        $this->conn->rollback();
        throw $e;
      }
    } catch (Exception $e) {
      error_log("CategoryModel: Error adding category: " . $e->getMessage());
      return ['success' => false, 'message' => 'Failed to add category: ' . $e->getMessage()];
    }
  }

  public function updateCategory($userId, $id, $name, $description, $new_image, $status)
  {
    try {
      $current_category = $this->getCategoryById($userId, $id);
      if (!$current_category) {
        return ['success' => false, 'message' => 'Category not found'];
      }

      // Check for duplicate name (excluding current category)
      if ($this->categoryNameExistsExcluding($userId, $name, $id)) {
        return ['success' => false, 'message' => 'A category with this name already exists'];
      }

      $image_to_update = $current_category['image'];

      // Handle image removal if checkbox is checked
      if (isset($_POST['remove_image']) && $_POST['remove_image'] == '1') {
        if ($current_category['image']) {
          $this->imageUploader->delete($current_category['image']);
          error_log("Category image removed: " . $current_category['image']);
        }
        $image_to_update = '';
        // Handle new image upload 
      } elseif ($new_image && is_array($new_image) && $new_image['error'] === 0) {
        // Delete old image if exists
        if ($current_category['image']) {
          $this->imageUploader->delete($current_category['image']);
          error_log("Category old image deleted: " . $current_category['image']);
        }
        // Upload new image
        try {
          $upload_result = $this->imageUploader->upload($new_image);
          if ($upload_result) {
            $image_to_update = $upload_result;
            error_log("Category image updated: " . $image_to_update);
          }
        } catch (Exception $e) {
          error_log("Category image update failed: " . $e->getMessage());
          throw new Exception("Image upload failed: " . $e->getMessage());
        }
      }

      $sql = "UPDATE categories SET name = :name, description = :description, image = :image, status = :status WHERE id = :id AND user_id = :user_id";
      $stmt = $this->conn->prepare($sql);

      $stmt->bindValue(':name', $name, \PDO::PARAM_STR);
      $stmt->bindValue(':description', $description, \PDO::PARAM_STR);
      $stmt->bindValue(':image', $image_to_update, \PDO::PARAM_STR);
      $stmt->bindValue(':status', $status, \PDO::PARAM_STR);
      $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
      $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);

      if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Category updated successfully'];
      }

      return ['success' => false, 'message' => 'Failed to update category'];
    } catch (Exception $e) {
      error_log("CategoryModel: Error updating category: " . $e->getMessage());
      return ['success' => false, 'message' => 'Failed to update category: ' . $e->getMessage()];
    }
  }

  public function deleteCategory($userId, $id)
  {
    try {
      // Check for associated products
      if ($this->getProductCount($userId, $id) > 0) {
        return ['success' => false, 'message' => 'Cannot delete category with associated products'];
      }

      $category = $this->getCategoryById($userId, $id);
      if (!$category) {
        return ['success' => false, 'message' => 'Category not found'];
      }

      // Delete category image if exists
      if ($category['image']) {
        $this->imageUploader->delete($category['image']);
      }

      $stmt = $this->conn->prepare("DELETE FROM categories WHERE id = ? AND user_id = ?");
      $stmt->bindValue(1, $id, \PDO::PARAM_INT);
      $stmt->bindValue(2, $userId, \PDO::PARAM_INT);

      if ($stmt->execute()) {
        return ['success' => true];
      }

      return ['success' => false, 'message' => 'Failed to delete category'];
    } catch (Exception $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function getCategoryById($userId, $id)
  {
    $sql = "SELECT * FROM categories WHERE id = ? AND user_id = ?";
    $stmt = $this->conn->prepare($sql);
    $stmt->bindValue(1, $id, \PDO::PARAM_INT);
    $stmt->bindValue(2, $userId, \PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch(\PDO::FETCH_ASSOC);
  }

  public function searchCategories($userId, $search, $limit = null, $offset = 0)
  {
    $sql = "SELECT id, name, description, image, status, created_at FROM categories 
            WHERE user_id = ? AND (name LIKE ? OR description LIKE ?) 
            ORDER BY name ASC";

    $params = [$userId, "%$search%", "%$search%"];

    if ($limit !== null) {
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

  public function checkDuplicateName($userId, $name, $excludeId = null)
  {
    if ($excludeId) {
      return $this->categoryNameExistsExcluding($userId, $name, $excludeId);
    } else {
      return $this->categoryNameExists($userId, $name);
    }
  }

  private function categoryNameExists($userId, $name)
  {
    $stmt = $this->conn->prepare("SELECT id FROM categories WHERE name = ? AND user_id = ?");
    $stmt->bindValue(1, $name, \PDO::PARAM_STR);
    $stmt->bindValue(2, $userId, \PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->rowCount() > 0;
  }

  private function categoryNameExistsExcluding($userId, $name, $excludeId)
  {
    $stmt = $this->conn->prepare("SELECT id FROM categories WHERE name = ? AND id != ? AND user_id = ?");
    $stmt->bindValue(1, $name, \PDO::PARAM_STR);
    $stmt->bindValue(2, $excludeId, \PDO::PARAM_INT);
    $stmt->bindValue(3, $userId, \PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->rowCount() > 0;
  }

  public function bulkDelete($userId, $ids)
  {
    try {
      $this->conn->beginTransaction();

      // Get categories info before deletion for activity log and image deletion
      $placeholders = str_repeat('?,', count($ids) - 1) . '?';
      $stmt = $this->conn->prepare("SELECT * FROM categories WHERE id IN ($placeholders) AND user_id = ?");
      foreach ($ids as $i => $id) {
        $stmt->bindValue($i + 1, $id, PDO::PARAM_INT);
      }
      $stmt->bindValue(count($ids) + 1, $userId, PDO::PARAM_INT);
      $stmt->execute();
      $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

      // Check for products in categories
      $stmt = $this->conn->prepare("SELECT COUNT(*) FROM products WHERE category_id IN ($placeholders) AND user_id = ?");
      foreach ($ids as $i => $id) {
        $stmt->bindValue($i + 1, $id, PDO::PARAM_INT);
      }
      $stmt->bindValue(count($ids) + 1, $userId, PDO::PARAM_INT);
      $stmt->execute();
      $productCount = $stmt->fetchColumn();

      if ($productCount > 0) {
        throw new Exception('Cannot delete categories that contain products');
      }

      // Delete categories from database
      $stmt = $this->conn->prepare("DELETE FROM categories WHERE id IN ($placeholders) AND user_id = ?");
      foreach ($ids as $i => $id) {
        $stmt->bindValue($i + 1, $id, PDO::PARAM_INT);
      }
      $stmt->bindValue(count($ids) + 1, $userId, PDO::PARAM_INT);

      if ($stmt->execute()) {
        // Delete associated image files
        foreach ($categories as $category) {
          if (!empty($category['image'])) {
            try {
              $this->imageUploader->delete($category['image']);
              error_log("CategoryModel: Successfully deleted image file during bulk delete: " . $category['image']);
            } catch (Exception $imageError) {
              error_log("CategoryModel: Failed to delete image file during bulk delete: " . $category['image'] . " - " . $imageError->getMessage());
              // Don't fail the entire operation if image deletion fails
            }
          }
        }

        $this->conn->commit();
        return ['success' => true, 'categories' => $categories];
      }

      $this->conn->rollBack();
      return ['success' => false, 'message' => 'Failed to delete categories'];
    } catch (Exception $e) {
      if ($this->conn->inTransaction()) {
        $this->conn->rollBack();
      }
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function count($userId)
  {
    $stmt = $this->conn->prepare("SELECT COUNT(*) FROM categories WHERE user_id = ?");
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
  }

  public function getTotalCategories($userId, $filter = null, $search = null)
  {
    $sql = "SELECT COUNT(*) as total FROM categories WHERE user_id = ?";
    $params = [$userId];

    // Apply search conditions if search is provided
    if ($search) {
      $sql .= " AND (name LIKE ? OR description LIKE ?)";
      $searchTerm = '%' . $search . '%';
      $params[] = $searchTerm;
      $params[] = $searchTerm;
    }

    // Apply filters
    if ($filter) {
      if (isset($filter['show_active']) && isset($filter['show_inactive'])) {
        if ($filter['show_active'] && !$filter['show_inactive']) {
          $sql .= " AND status = 'active'";
        } elseif (!$filter['show_active'] && $filter['show_inactive']) {
          $sql .= " AND status = 'inactive'";
        }
        // If both are true or both are false, show all
      }
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);
    $result = $stmt->fetch(\PDO::FETCH_ASSOC);
    return (int)$result['total'];
  }

  public function getProductCount($userId, $category_id)
  {
    try {
      $sql = "SELECT COUNT(*) as count FROM products WHERE category_id = ? AND user_id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->bindValue(1, $category_id, PDO::PARAM_INT);
      $stmt->bindValue(2, $userId, PDO::PARAM_INT);
      $stmt->execute();
      return (int)$stmt->fetchColumn();
    } catch (Exception $e) {
      error_log("Error in getProductCount: " . $e->getMessage());
      return 0;
    }
  }
}
