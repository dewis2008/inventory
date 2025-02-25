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

  public function getAllCategories($limit = null, $offset = null, $filter = [])
  {
    // Default filter values
    $showActive = $filter['show_active'] ?? true;
    $showInactive = $filter['show_inactive'] ?? true;

    // Start building the query
    $sql = "SELECT * FROM categories WHERE 1=1";

    // Add status filter conditions
    if ($showActive && !$showInactive) {
      $sql .= " AND status = 'active'";
    } else if (!$showActive && $showInactive) {
      $sql .= " AND status = 'inactive'";
    } else if (!$showActive && !$showInactive) {
      // No records should be returned if both filters are off
      return [];
    }

    $sql .= " ORDER BY name ASC";

    // Add pagination if provided
    if ($limit !== null) {
      $sql .= " LIMIT :limit";
      if ($offset !== null) {
        $sql .= " OFFSET :offset";
      }
    }

    $stmt = $this->conn->prepare($sql);

    // Bind pagination parameters if provided
    if ($limit !== null) {
      $stmt->bindParam(':limit', $limit, \PDO::PARAM_INT);
      if ($offset !== null) {
        $stmt->bindParam(':offset', $offset, \PDO::PARAM_INT);
      }
    }

    $stmt->execute();
    return $stmt->fetchAll(\PDO::FETCH_ASSOC);
  }

  public function addCategory($name, $description, $image = null, $status = 'active')
  {
    try {
      if (!$this->conn) {
        throw new Exception("Database connection not established");
      }

      // Check for duplicate name
      if ($this->categoryNameExists($name)) {
        return ['success' => false, 'message' => 'A category with this name already exists'];
      }

      // Handle image upload
      $image_path = null;
      if ($image && is_array($image) && $image['error'] === 0) {
        $upload_result = $this->imageUploader->upload($image);
        if ($upload_result) {
          $image_path = $upload_result;
        }
      }

      $sql = "INSERT INTO categories (name, description, image, status) VALUES (:name, :description, :image, :status)";
      $stmt = $this->conn->prepare($sql);

      $stmt->bindValue(':name', $name, \PDO::PARAM_STR);
      $stmt->bindValue(':description', $description, \PDO::PARAM_STR);
      $stmt->bindValue(':image', $image_path, \PDO::PARAM_STR);
      $stmt->bindValue(':status', $status, \PDO::PARAM_STR);

      if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Category added successfully'];
      }

      throw new Exception($stmt->errorInfo()[2]);
    } catch (Exception $e) {
      return ['success' => false, 'message' => 'Failed to add category: ' . $e->getMessage()];
    }
  }

  public function updateCategory($id, $name, $description, $new_image, $status)
  {
    try {
      $current_category = $this->getCategoryById($id);
      if (!$current_category) {
        return ['success' => false, 'message' => 'Category not found'];
      }

      $image_to_update = $current_category['image'];

      // Handle image removal if checkbox is checked
      if (isset($_POST['remove_image']) && $_POST['remove_image'] == '1') {
        if ($current_category['image']) {
          $this->imageUploader->delete($current_category['image']);
        }
        $image_to_update = '';
      }
      // Handle new image upload 
      elseif ($new_image && is_array($new_image) && $new_image['error'] === 0) {
        // Delete old image if exists
        if ($current_category['image']) {
          $this->imageUploader->delete($current_category['image']);
        }
        // Upload new image
        $upload_result = $this->imageUploader->upload($new_image);
        if ($upload_result) {
          $image_to_update = $upload_result;
        }
      }

      $sql = "UPDATE categories SET name = :name, description = :description, image = :image, status = :status WHERE id = :id";
      $stmt = $this->conn->prepare($sql);

      $stmt->bindValue(':name', $name, \PDO::PARAM_STR);
      $stmt->bindValue(':description', $description, \PDO::PARAM_STR);
      $stmt->bindValue(':image', $image_to_update, \PDO::PARAM_STR);
      $stmt->bindValue(':status', $status, \PDO::PARAM_STR);
      $stmt->bindValue(':id', $id, \PDO::PARAM_INT);

      if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Category updated successfully'];
      }

      return ['success' => false, 'message' => $stmt->errorInfo()[2]];
    } catch (Exception $e) {
      return ['success' => false, 'message' => 'Failed to update category: ' . $e->getMessage()];
    }
  }

  public function deleteCategory($category_id)
  {
    try {
      // Check if category exists
      $category = $this->getCategoryById($category_id);
      if (!$category) {
        return ['success' => false, 'message' => 'Category not found'];
      }

      // Check for products using PDO
      $stmt = $this->conn->prepare("SELECT COUNT(*) FROM products WHERE category_id = :id");
      $stmt->bindValue(':id', $category_id, PDO::PARAM_INT);
      $stmt->execute();
      $product_count = $stmt->fetchColumn();

      if ($product_count > 0) {
        return [
          'success' => false,
          'message' => 'Cannot delete category because it contains products'
        ];
      }

      $stmt = $this->conn->prepare("DELETE FROM categories WHERE id = :id");
      $stmt->bindValue(':id', $category_id, PDO::PARAM_INT);

      if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Category deleted successfully'];
      }

      return ['success' => false, 'message' => 'Failed to delete category'];
    } catch (Exception $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function getCategoryById($id)
  {
    $sql = "SELECT id, name, description, image, status FROM categories WHERE id = ?";
    $stmt = $this->conn->prepare($sql);

    // Use PDO bindValue instead of bind_param
    $stmt->bindValue(1, $id, \PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetch(\PDO::FETCH_ASSOC);
  }

  public function searchCategories($search, $limit = null, $offset = null)
  {
    $sql = "SELECT c.*, 
            (SELECT COUNT(*) FROM products WHERE category_id = c.id) as product_count 
            FROM categories c 
            WHERE c.name LIKE :search1 
            OR c.description LIKE :search2
            ORDER BY c.name ASC";

    if ($limit !== null && $offset !== null) {
      $sql .= " LIMIT :limit OFFSET :offset";
    }

    $stmt = $this->conn->prepare($sql);
    $searchTerm = "%{$search}%";

    // Bind search parameters separately
    $stmt->bindValue(':search1', $searchTerm, PDO::PARAM_STR);
    $stmt->bindValue(':search2', $searchTerm, PDO::PARAM_STR);

    if ($limit !== null && $offset !== null) {
      $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
      $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    }

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  private function categoryNameExists($name)
  {
    $stmt = $this->conn->prepare("SELECT id FROM categories WHERE name = ?");
    $stmt->bindValue(1, $name, \PDO::PARAM_STR);
    $stmt->execute();
    return $stmt->rowCount() > 0;
  }

  private function getProductCountByCategory($category_id)
  {
    $sql = "SELECT COUNT(*) as count FROM products WHERE category_id = ?";
    $stmt = $this->conn->prepare($sql);
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row['count'];
  }

  public function bulkDelete($ids)
  {
    try {
      $this->conn->beginTransaction();

      // Get categories info before deletion for activity log
      $stmt = $this->conn->prepare("SELECT * FROM categories WHERE id IN (" . str_repeat('?,', count($ids) - 1) . "?)");
      foreach ($ids as $i => $id) {
        $stmt->bindValue($i + 1, $id, PDO::PARAM_INT);
      }
      $stmt->execute();
      $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

      // Check for products in categories
      $stmt = $this->conn->prepare("SELECT COUNT(*) FROM products WHERE category_id IN (" . str_repeat('?,', count($ids) - 1) . "?)");
      foreach ($ids as $i => $id) {
        $stmt->bindValue($i + 1, $id, PDO::PARAM_INT);
      }
      $stmt->execute();
      $productCount = $stmt->fetchColumn();

      if ($productCount > 0) {
        throw new Exception('Cannot delete categories that contain products');
      }

      // Delete categories
      $stmt = $this->conn->prepare("DELETE FROM categories WHERE id IN (" . str_repeat('?,', count($ids) - 1) . "?)");
      foreach ($ids as $i => $id) {
        $stmt->bindValue($i + 1, $id, PDO::PARAM_INT);
      }

      if ($stmt->execute()) {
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

  public function count()
  {
    $stmt = $this->conn->prepare("SELECT COUNT(*) FROM categories");
    $stmt->execute();
    return (int)$stmt->fetchColumn();
  }

  public function getFilteredCount($filter = [])
  {
    // Default filter values
    $showActive = $filter['show_active'] ?? true;
    $showInactive = $filter['show_inactive'] ?? true;

    // Start building the query
    $sql = "SELECT COUNT(*) as count FROM categories WHERE 1=1";

    // Add status filter conditions
    if ($showActive && !$showInactive) {
      $sql .= " AND status = 'active'";
    } else if (!$showActive && $showInactive) {
      $sql .= " AND status = 'inactive'";
    } else if (!$showActive && !$showInactive) {
      // No records should be returned if both filters are off
      return 0;
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute();
    $result = $stmt->fetch(\PDO::FETCH_ASSOC);

    return (int)$result['count'];
  }

  public function getProductCount($category_id)
  {
    // For PDO:
    $sql = "SELECT COUNT(*) as count FROM products WHERE category_id = ?";
    $stmt = $this->conn->prepare($sql);
    $stmt->bindParam(1, $category_id, \PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchColumn();
  }
}
