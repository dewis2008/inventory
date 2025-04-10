<?php

namespace App\Models;

use App\Helpers\ImageUploader;
use Exception;
use PDO;

class Supplier
{
  private $conn;
  private $imageUploader;

  public function __construct($conn)
  {
    $this->conn = $conn;
    $this->imageUploader = new ImageUploader('suppliers');
  }

  public function getAllSuppliers($limit = null, $offset = null, $filter = [], $sort_column = 'name', $sort_direction = 'asc')
  {
    $sql = "SELECT s.*, 
              (SELECT COUNT(*) FROM products WHERE supplier_id = s.id) as product_count 
              FROM suppliers s WHERE 1=1";

    // Apply filters if provided
    if (!empty($filter)) {
      // Show only active suppliers
      if (
        isset($filter['show_active']) && $filter['show_active'] === false &&
        isset($filter['show_inactive']) && $filter['show_inactive'] === true
      ) {
        $sql .= " AND s.status = 'inactive'";
      }
      // Show only inactive suppliers
      elseif (
        isset($filter['show_inactive']) && $filter['show_inactive'] === false &&
        isset($filter['show_active']) && $filter['show_active'] === true
      ) {
        $sql .= " AND s.status = 'active'";
      }
      // Show neither (empty result)
      elseif (
        isset($filter['show_active']) && $filter['show_active'] === false &&
        isset($filter['show_inactive']) && $filter['show_inactive'] === false
      ) {
        $sql .= " AND 1=0"; // Force empty result
      }
      // Show both active and inactive (default) - no additional conditions needed
    }

    // Apply sorting
    $allowed_columns = ['name', 'email', 'phone', 'status'];
    $allowed_directions = ['asc', 'desc'];

    // Default sort
    $order_by = "s.name ASC";

    // If sort column is allowed
    if (in_array(strtolower($sort_column), $allowed_columns)) {
      // Special handling for product_count which is not a direct database column
      if ($sort_column === 'product_count') {
        $order_by = "product_count " . (strtolower($sort_direction) === 'desc' ? 'DESC' : 'ASC');
      } else {
        $order_by = "s." . $sort_column . " " . (strtolower($sort_direction) === 'desc' ? 'DESC' : 'ASC');
      }
    }

    $sql .= " ORDER BY " . $order_by;

    if ($limit !== null && $offset !== null) {
      $sql .= " LIMIT ? OFFSET ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->bindValue(1, $limit, \PDO::PARAM_INT);
      $stmt->bindValue(2, $offset, \PDO::PARAM_INT);
    } else {
      $stmt = $this->conn->prepare($sql);
    }

    $stmt->execute();
    return $stmt->fetchAll(\PDO::FETCH_ASSOC);
  }

  public function getSupplierById($id)
  {
    $sql = "SELECT * FROM suppliers WHERE id = ?";
    $stmt = $this->conn->prepare($sql);
    $stmt->bindValue(1, $id, \PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch(\PDO::FETCH_ASSOC);
  }

  public function createSupplier($data, $logo = null)
  {
    try {
      // Handle logo upload if provided
      if ($logo && is_array($logo) && $logo['error'] === 0) {
        $upload_result = $this->imageUploader->upload($logo);
        if ($upload_result) {
          $data['logo'] = $upload_result;
        }
      }

      $sql = "INSERT INTO suppliers (name, email, phone, logo, status) VALUES (?, ?, ?, ?, ?)";
      $stmt = $this->conn->prepare($sql);
      $stmt->bindValue(1, $data['name'], \PDO::PARAM_STR);
      $stmt->bindValue(2, $data['email'], \PDO::PARAM_STR);
      $stmt->bindValue(3, $data['phone'], \PDO::PARAM_STR);
      $stmt->bindValue(4, $data['logo'], \PDO::PARAM_STR);
      $stmt->bindValue(5, $data['status'], \PDO::PARAM_STR);

      if ($stmt->execute()) {
        return ['success' => true];
      }
      return ['success' => false, 'message' => $stmt->errorInfo()[2]];
    } catch (Exception $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function updateSupplier($id, $data)
  {
    try {
      $current_supplier = $this->getSupplierById($id);
      $logo_path = $current_supplier['logo'];

      // Handle logo removal
      if (isset($_POST['remove_logo']) && $current_supplier['logo']) {
        $this->imageUploader->delete($current_supplier['logo']);
        $logo_path = null;
      }
      // Handle new logo upload
      elseif (isset($_FILES['logo']) && $_FILES['logo']['error'] === 0) {
        if ($current_supplier['logo']) {
          $this->imageUploader->delete($current_supplier['logo']);
        }
        $upload_result = $this->imageUploader->upload($_FILES['logo']);
        if ($upload_result) {
          $logo_path = $upload_result;
        }
      }

      $sql = "UPDATE suppliers SET name = :name, email = :email, phone = :phone, logo = :logo, status = :status WHERE id = :id";
      $stmt = $this->conn->prepare($sql);

      // Use PDO bindValue instead of bind_param
      $stmt->bindValue(':name', $data['name'], \PDO::PARAM_STR);
      $stmt->bindValue(':email', $data['email'], \PDO::PARAM_STR);
      $stmt->bindValue(':phone', $data['phone'], \PDO::PARAM_STR);
      $stmt->bindValue(':logo', $logo_path, \PDO::PARAM_STR);
      $stmt->bindValue(':status', $data['status'], \PDO::PARAM_STR);
      $stmt->bindValue(':id', $id, \PDO::PARAM_INT);

      if ($stmt->execute()) {
        return ['success' => true];
      }
      return ['success' => false, 'message' => $stmt->errorInfo()[2]];
    } catch (Exception $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function deleteSupplier($id)
  {
    try {
      // Get supplier details before deletion
      $supplier = $this->getSupplierById($id);

      if (!$supplier) {
        return ['success' => false, 'message' => 'Supplier not found'];
      }

      // Check for associated products
      if ($this->getSupplierProductCount($id) > 0) {
        return ['success' => false, 'message' => 'Cannot delete supplier with associated products'];
      }

      // Delete supplier logo if exists
      if ($supplier['logo']) {
        $this->imageUploader->delete($supplier['logo']);
      }

      $stmt = $this->conn->prepare("DELETE FROM suppliers WHERE id = :id");
      $stmt->bindValue(':id', $id, PDO::PARAM_INT);

      if ($stmt->execute()) {
        return ['success' => true];
      }

      return ['success' => false, 'message' => 'Failed to delete supplier'];
    } catch (Exception $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function searchSuppliers($search, $limit = null, $offset = null, $sort_column = 'name', $sort_direction = 'asc')
  {
    $sql = "SELECT s.*, 
            (SELECT COUNT(*) FROM products WHERE supplier_id = s.id) as product_count 
            FROM suppliers s 
            WHERE s.name LIKE :search1 
            OR s.email LIKE :search2 
            OR s.phone LIKE :search3";

    // Apply sorting
    $allowed_columns = ['name', 'email', 'phone', 'status'];
    $allowed_directions = ['asc', 'desc'];

    // Default sort
    $order_by = "s.name ASC";

    // If sort column is allowed
    if (in_array(strtolower($sort_column), $allowed_columns)) {
      // Special handling for product_count which is not a direct database column
      if ($sort_column === 'product_count') {
        $order_by = "product_count " . (strtolower($sort_direction) === 'desc' ? 'DESC' : 'ASC');
      } else {
        $order_by = "s." . $sort_column . " " . (strtolower($sort_direction) === 'desc' ? 'DESC' : 'ASC');
      }
    }

    $sql .= " ORDER BY " . $order_by;

    if ($limit !== null && $offset !== null) {
      $sql .= " LIMIT :limit OFFSET :offset";
    }

    $stmt = $this->conn->prepare($sql);
    $searchTerm = "%{$search}%";

    // Use PDO bindValue instead of bind_param
    $stmt->bindValue(':search1', $searchTerm, PDO::PARAM_STR);
    $stmt->bindValue(':search2', $searchTerm, PDO::PARAM_STR);
    $stmt->bindValue(':search3', $searchTerm, PDO::PARAM_STR);

    if ($limit !== null && $offset !== null) {
      $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
      $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    }

    try {
      $stmt->execute();
      return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
      error_log("Error searching suppliers: " . $e->getMessage());
      return [];
    }
  }

  public function bulkDelete($ids)
  {
    try {
      $this->conn->beginTransaction();

      // Get suppliers info before deletion for activity log
      $stmt = $this->conn->prepare("SELECT * FROM suppliers WHERE id IN (" . str_repeat('?,', count($ids) - 1) . "?)");
      foreach ($ids as $i => $id) {
        $stmt->bindValue($i + 1, $id, PDO::PARAM_INT);
      }
      $stmt->execute();
      $suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);

      // Check for products linked to suppliers
      $stmt = $this->conn->prepare("SELECT COUNT(*) FROM products WHERE supplier_id IN (" . str_repeat('?,', count($ids) - 1) . "?)");
      foreach ($ids as $i => $id) {
        $stmt->bindValue($i + 1, $id, PDO::PARAM_INT);
      }
      $stmt->execute();
      $productCount = $stmt->fetchColumn();

      if ($productCount > 0) {
        throw new Exception('Cannot delete suppliers that have associated products');
      }

      // Delete suppliers
      $stmt = $this->conn->prepare("DELETE FROM suppliers WHERE id IN (" . str_repeat('?,', count($ids) - 1) . "?)");
      foreach ($ids as $i => $id) {
        $stmt->bindValue($i + 1, $id, PDO::PARAM_INT);
      }

      if ($stmt->execute()) {
        $this->conn->commit();
        return ['success' => true, 'suppliers' => $suppliers];
      }

      $this->conn->rollBack();
      return ['success' => false, 'message' => 'Failed to delete suppliers'];
    } catch (Exception $e) {
      if ($this->conn->inTransaction()) {
        $this->conn->rollBack();
      }
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function count()
  {
    $stmt = $this->conn->prepare("SELECT COUNT(*) FROM suppliers");
    $stmt->execute();
    return (int)$stmt->fetchColumn();
  }

  public function countSearchResults($search)
  {
    $sql = "SELECT COUNT(*) as count 
            FROM suppliers s 
            WHERE s.name LIKE :search1 
            OR s.email LIKE :search2 
            OR s.phone LIKE :search3";

    $stmt = $this->conn->prepare($sql);

    $searchTerm = "%{$search}%";
    $stmt->bindValue(':search1', $searchTerm, PDO::PARAM_STR);
    $stmt->bindValue(':search2', $searchTerm, PDO::PARAM_STR);
    $stmt->bindValue(':search3', $searchTerm, PDO::PARAM_STR);

    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['count'];
  }

  public function getFilteredCount($filters)
  {
    $sql = "SELECT COUNT(*) as count FROM suppliers WHERE 1=1";

    if (isset($filters['show_active']) && !$filters['show_active']) {
      $sql .= " AND status = 'inactive'";
    }
    if (isset($filters['show_inactive']) && !$filters['show_inactive']) {
      $sql .= " AND status = 'active'";
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute();
    return (int)$stmt->fetch(\PDO::FETCH_ASSOC)['count'];
  }

  private function getSupplierProductCount($id)
  {
    $sql = "SELECT COUNT(*) as count FROM products WHERE supplier_id = ?";
    $stmt = $this->conn->prepare($sql);
    $stmt->bindValue(1, $id, \PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchColumn();
  }
}
