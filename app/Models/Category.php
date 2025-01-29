<?php

namespace App\Models;

use App\Classes\ImageUploader;
use Exception;

require_once __DIR__ . '/../functions.php';

class Category
{
  private $conn;
  private $imageUploader;

  public function __construct($conn)
  {
    $this->conn = $conn;
    $this->imageUploader = new ImageUploader('categories');
  }

  public function getAllCategories($limit = null, $offset = null)
  {
    $sql = "SELECT c.*, COUNT(p.id) as product_count 
                FROM categories c 
                LEFT JOIN products p ON c.id = p.category_id 
                GROUP BY c.id, c.name, c.description, c.image, c.status
                ORDER BY c.name ASC";

    if ($limit !== null && $offset !== null) {
      $sql .= " LIMIT ? OFFSET ?";
    }

    $stmt = $this->conn->prepare($sql);
    if ($limit !== null && $offset !== null) {
      $stmt->bindValue(1, $limit, \PDO::PARAM_INT);
      $stmt->bindValue(2, $offset, \PDO::PARAM_INT);
    }

    $stmt->execute();
    $categories = [];

    while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
      $row['status'] = $row['status'] ?? 'active';
      $categories[] = $row;
    }

    return $categories;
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

      $sql = "INSERT INTO categories (name, description, image, status) VALUES (?, ?, ?, ?)";
      $stmt = $this->conn->prepare($sql);
      $stmt->bind_param("ssss", $name, $description, $image_path, $status);

      if ($stmt->execute()) {
        logActivity('category', $name, 'added');
        return ['success' => true, 'message' => 'Category added successfully'];
      }

      throw new Exception($stmt->error);
    } catch (Exception $e) {
      return ['success' => false, 'message' => 'Failed to add category: ' . $e->getMessage()];
    }
  }

  public function updateCategory($id, $name, $description, $new_image, $status)
  {
    try {
      $current_category = $this->getCategoryById($id);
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

      $sql = "UPDATE categories SET name = ?, description = ?, image = ?, status = ? WHERE id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->bind_param("ssssi", $name, $description, $image_to_update, $status, $id);

      if ($stmt->execute()) {
        logActivity('category', $name, 'updated');
        return ['success' => true];
      }
      return ['success' => false, 'message' => $this->conn->error];
    } catch (Exception $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function deleteCategory($category_id)
  {
    try {
      $product_count = $this->getProductCountByCategory($category_id);
      if ($product_count > 0) {
        return [
          'success' => false,
          'message' => 'Cannot delete this category because it contains products'
        ];
      }

      $category = $this->getCategoryById($category_id);
      $stmt = $this->conn->prepare("DELETE FROM categories WHERE id = ?");
      $stmt->bind_param("i", $category_id);

      if ($stmt->execute()) {
        logActivity('category', $category['name'], 'deleted');
        return ['success' => true];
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
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
  }

  public function searchCategories($search, $limit = null, $offset = null)
  {
    $sql = "SELECT c.*, 
                (SELECT COUNT(*) FROM products WHERE category_id = c.id) as product_count 
                FROM categories c 
                WHERE c.name LIKE :search 
                OR c.description LIKE :search
                ORDER BY c.name ASC";

    if ($limit !== null && $offset !== null) {
      $sql .= " LIMIT :limit OFFSET :offset";
    }

    $stmt = $this->conn->prepare($sql);
    $searchTerm = "%{$search}%";
    $stmt->bindValue(':search', $searchTerm, \PDO::PARAM_STR);

    if ($limit !== null && $offset !== null) {
      $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
      $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
    }

    $stmt->execute();
    return $stmt->fetchAll(\PDO::FETCH_ASSOC);
  }

  private function categoryNameExists($name)
  {
    $stmt = $this->conn->prepare("SELECT id FROM categories WHERE name = ?");
    $stmt->bind_param("s", $name);
    $stmt->execute();
    return $stmt->get_result()->num_rows > 0;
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
}
