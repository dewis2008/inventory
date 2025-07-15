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

  public function getAllSuppliers($userId, $limit = null, $offset = null, $filter = [], $sort_column = 'name', $sort_direction = 'asc')
  {
    $sql = "SELECT s.*, 
              (SELECT COUNT(*) FROM products WHERE supplier_id = s.id AND user_id = ?) as product_count 
              FROM suppliers s WHERE s.user_id = ?";

    $params = [$userId, $userId];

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
    $allowed_columns = ['name', 'email', 'phone', 'status', 'product_count'];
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
      $stmt->bindValue(1, $userId, \PDO::PARAM_INT);
      $stmt->bindValue(2, $userId, \PDO::PARAM_INT);
      $stmt->bindValue(3, $limit, \PDO::PARAM_INT);
      $stmt->bindValue(4, $offset, \PDO::PARAM_INT);
    } else {
      $stmt = $this->conn->prepare($sql);
      $stmt->bindValue(1, $userId, \PDO::PARAM_INT);
      $stmt->bindValue(2, $userId, \PDO::PARAM_INT);
    }

    $stmt->execute();
    return $stmt->fetchAll(\PDO::FETCH_ASSOC);
  }

  public function getSupplierById($userId, $id)
  {
    $sql = "SELECT * FROM suppliers WHERE id = ? AND user_id = ?";
    $stmt = $this->conn->prepare($sql);
    $stmt->bindValue(1, $id, \PDO::PARAM_INT);
    $stmt->bindValue(2, $userId, \PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch(\PDO::FETCH_ASSOC);
  }

  public function getSupplierByEmail($userId, $email)
  {
    try {
      $sql = "SELECT * FROM suppliers WHERE email = ? AND user_id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->bindValue(1, $email, \PDO::PARAM_STR);
      $stmt->bindValue(2, $userId, \PDO::PARAM_INT);
      $stmt->execute();
      return $stmt->fetch(\PDO::FETCH_ASSOC);
    } catch (\PDOException $e) {
      error_log('PDO Exception in getSupplierByEmail: ' . $e->getMessage());
      return false;
    }
  }

  public function getSupplierByPhone($userId, $phone)
  {
    try {
      $sql = "SELECT * FROM suppliers WHERE phone = ? AND phone != '' AND user_id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->bindValue(1, $phone, \PDO::PARAM_STR);
      $stmt->bindValue(2, $userId, \PDO::PARAM_INT);
      $stmt->execute();
      return $stmt->fetch(\PDO::FETCH_ASSOC);
    } catch (\PDOException $e) {
      error_log('PDO Exception in getSupplierByPhone: ' . $e->getMessage());
      return false;
    }
  }

  public function getSupplierByName($userId, $name)
  {
    try {
      $sql = "SELECT * FROM suppliers WHERE LOWER(name) = LOWER(?) AND user_id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->bindValue(1, $name, \PDO::PARAM_STR);
      $stmt->bindValue(2, $userId, \PDO::PARAM_INT);
      $stmt->execute();
      return $stmt->fetch(\PDO::FETCH_ASSOC);
    } catch (\PDOException $e) {
      error_log('PDO Exception in getSupplierByName: ' . $e->getMessage());
      return false;
    }
  }

  public function checkDuplicateSupplier($userId, $data, $excludeId = null)
  {
    try {
      $duplicates = [];

      // Check for duplicate name
      $nameCheck = $this->getSupplierByName($userId, $data['name']);
      if ($nameCheck && (!$excludeId || $nameCheck['id'] != $excludeId)) {
        $duplicates[] = 'A supplier with this name already exists';
      }

      // Check for duplicate email
      $emailCheck = $this->getSupplierByEmail($userId, $data['email']);
      if ($emailCheck && (!$excludeId || $emailCheck['id'] != $excludeId)) {
        $duplicates[] = 'A supplier with this email already exists';
      }

      // Check for duplicate phone (only if phone is provided and not empty)
      if (!empty($data['phone'])) {
        $phoneCheck = $this->getSupplierByPhone($userId, $data['phone']);
        if ($phoneCheck && (!$excludeId || $phoneCheck['id'] != $excludeId)) {
          $duplicates[] = 'A supplier with this phone number already exists';
        }
      }

      return $duplicates;
    } catch (\PDOException $e) {
      error_log('PDO Exception in checkDuplicateSupplier: ' . $e->getMessage());
      return ['Database error occurred while checking for duplicates'];
    }
  }

  public function createSupplier($userId, $data, $logo = null)
  {
    try {
      // Validate required fields
      if (empty($data['name'])) {
        throw new Exception('Supplier name is required');
      }

      if (strlen($data['name']) < 2) {
        throw new Exception('Supplier name must be at least 2 characters long');
      }

      if (strlen($data['name']) > 255) {
        throw new Exception('Supplier name must not exceed 255 characters');
      }

      if (!preg_match('/^[a-zA-Z0-9\s\-\'\.&]+$/', $data['name'])) {
        throw new Exception('Supplier name contains invalid characters');
      }

      if (empty($data['email'])) {
        throw new Exception('Email is required');
      }

      if (strlen($data['email']) > 255) {
        throw new Exception('Email must not exceed 255 characters');
      }

      if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Please enter a valid email address');
      }

      if (!preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $data['email'])) {
        throw new Exception('Email format is invalid');
      }

      // Check for duplicates
      $duplicates = $this->checkDuplicateSupplier($userId, $data);
      if (!empty($duplicates)) {
        throw new Exception(implode('. ', $duplicates));
      }

      // Validate phone (if provided)
      if (!empty($data['phone'])) {
        if (strlen($data['phone']) > 20) {
          throw new Exception('Phone number must not exceed 20 characters');
        }

        if (!preg_match('/^[\+]?[0-9\s\-\(\)\.]{7,20}$/', $data['phone'])) {
          throw new Exception('Please enter a valid phone number');
        }

        $digitCount = preg_replace('/\D/', '', $data['phone']);
        if (strlen($digitCount) < 7) {
          throw new Exception('Phone number must contain at least 7 digits');
        }
      }

      // Validate status
      $validStatuses = ['active', 'inactive'];
      if (!in_array($data['status'], $validStatuses)) {
        throw new Exception('Invalid status value');
      }

      // Handle logo upload if provided
      if ($logo && is_array($logo) && $logo['error'] === 0) {
        try {
          $upload_result = $this->imageUploader->upload($logo);
          if ($upload_result) {
            $data['logo'] = $upload_result;
          }
        } catch (Exception $uploadException) {
          throw new Exception('Logo upload failed: ' . $uploadException->getMessage());
        }
      }

      $sql = "INSERT INTO suppliers (user_id, name, email, phone, logo, status) VALUES (?, ?, ?, ?, ?, ?)";
      $stmt = $this->conn->prepare($sql);

      if (!$stmt) {
        throw new Exception('Failed to prepare database statement');
      }

      $stmt->bindValue(1, $userId, \PDO::PARAM_INT);
      $stmt->bindValue(2, $data['name'], \PDO::PARAM_STR);
      $stmt->bindValue(3, $data['email'], \PDO::PARAM_STR);
      $stmt->bindValue(4, $data['phone'], \PDO::PARAM_STR);
      $stmt->bindValue(5, $data['logo'] ?? null, \PDO::PARAM_STR);
      $stmt->bindValue(6, $data['status'], \PDO::PARAM_STR);

      if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Supplier created successfully'];
      }

      $errorInfo = $stmt->errorInfo();
      error_log('Supplier creation failed: ' . print_r($errorInfo, true));
      throw new Exception('Database error: ' . ($errorInfo[2] ?? 'Unknown error'));
    } catch (\PDOException $e) {
      error_log('PDO Exception in createSupplier: ' . $e->getMessage());
      return ['success' => false, 'message' => 'Database connection error. Please try again.'];
    } catch (Exception $e) {
      error_log('Exception in createSupplier: ' . $e->getMessage());
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function updateSupplier($userId, $id, $data)
  {
    try {
      // Validate required fields
      if (empty($data['name'])) {
        throw new Exception('Supplier name is required');
      }

      if (strlen($data['name']) < 2) {
        throw new Exception('Supplier name must be at least 2 characters long');
      }

      if (strlen($data['name']) > 255) {
        throw new Exception('Supplier name must not exceed 255 characters');
      }

      if (!preg_match('/^[a-zA-Z0-9\s\-\'\.&]+$/', $data['name'])) {
        throw new Exception('Supplier name contains invalid characters');
      }

      if (empty($data['email'])) {
        throw new Exception('Email is required');
      }

      if (strlen($data['email']) > 255) {
        throw new Exception('Email must not exceed 255 characters');
      }

      if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Please enter a valid email address');
      }

      if (!preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $data['email'])) {
        throw new Exception('Email format is invalid');
      }

      // Check for duplicates excluding current supplier
      $duplicates = $this->checkDuplicateSupplier($userId, $data, $id);
      if (!empty($duplicates)) {
        throw new Exception(implode('. ', $duplicates));
      }

      // Validate phone (if provided)
      if (!empty($data['phone'])) {
        if (strlen($data['phone']) > 20) {
          throw new Exception('Phone number must not exceed 20 characters');
        }

        if (!preg_match('/^[\+]?[0-9\s\-\(\)\.]{7,20}$/', $data['phone'])) {
          throw new Exception('Please enter a valid phone number');
        }

        $digitCount = preg_replace('/\D/', '', $data['phone']);
        if (strlen($digitCount) < 7) {
          throw new Exception('Phone number must contain at least 7 digits');
        }
      }

      // Validate status
      $validStatuses = ['active', 'inactive'];
      if (!in_array($data['status'], $validStatuses)) {
        throw new Exception('Invalid status value');
      }

      $current_supplier = $this->getSupplierById($userId, $id);
      if (!$current_supplier) {
        throw new Exception('Supplier not found');
      }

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

      $sql = "UPDATE suppliers SET name = :name, email = :email, phone = :phone, logo = :logo, status = :status WHERE id = :id AND user_id = :user_id";
      $stmt = $this->conn->prepare($sql);

      $stmt->bindValue(':name', $data['name'], \PDO::PARAM_STR);
      $stmt->bindValue(':email', $data['email'], \PDO::PARAM_STR);
      $stmt->bindValue(':phone', $data['phone'], \PDO::PARAM_STR);
      $stmt->bindValue(':logo', $logo_path, \PDO::PARAM_STR);
      $stmt->bindValue(':status', $data['status'], \PDO::PARAM_STR);
      $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
      $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);

      if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Supplier updated successfully'];
      }
      return ['success' => false, 'message' => $stmt->errorInfo()[2]];
    } catch (Exception $e) {
      error_log('Exception in updateSupplier: ' . $e->getMessage());
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function deleteSupplier($userId, $id)
  {
    try {
      // Get supplier details before deletion
      $supplier = $this->getSupplierById($userId, $id);

      if (!$supplier) {
        return ['success' => false, 'message' => 'Supplier not found'];
      }

      // Check for associated products
      if ($this->getProductCount($userId, $id) > 0) {
        return ['success' => false, 'message' => 'Cannot delete supplier with associated products'];
      }

      // Delete supplier logo if exists
      if ($supplier['logo']) {
        $this->imageUploader->delete($supplier['logo']);
      }

      $stmt = $this->conn->prepare("DELETE FROM suppliers WHERE id = :id AND user_id = :user_id");
      $stmt->bindValue(':id', $id, PDO::PARAM_INT);
      $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);

      if ($stmt->execute()) {
        return ['success' => true];
      }

      return ['success' => false, 'message' => 'Failed to delete supplier'];
    } catch (Exception $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function searchSuppliers($userId, $search, $limit = null, $offset = null, $sort_column = 'name', $sort_direction = 'asc')
  {
    $sql = "SELECT s.*, 
            (SELECT COUNT(*) FROM products WHERE supplier_id = s.id AND user_id = ?) as product_count 
            FROM suppliers s 
            WHERE s.user_id = ? AND (
                s.name LIKE ? OR 
                s.email LIKE ? OR 
                s.phone LIKE ?
            )";

    // Apply sorting
    $allowed_columns = ['name', 'email', 'phone', 'status', 'product_count'];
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
    }

    $stmt = $this->conn->prepare($sql);
    $searchTerm = "%{$search}%";

    $stmt->bindValue(1, $userId, PDO::PARAM_INT);
    $stmt->bindValue(2, $userId, PDO::PARAM_INT);
    $stmt->bindValue(3, $searchTerm, PDO::PARAM_STR);
    $stmt->bindValue(4, $searchTerm, PDO::PARAM_STR);
    $stmt->bindValue(5, $searchTerm, PDO::PARAM_STR);

    if ($limit !== null && $offset !== null) {
      $stmt->bindValue(6, $limit, PDO::PARAM_INT);
      $stmt->bindValue(7, $offset, PDO::PARAM_INT);
    }

    try {
      $stmt->execute();
      return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
      error_log("Error searching suppliers: " . $e->getMessage());
      return [];
    }
  }

  public function bulkDelete($userId, $ids)
  {
    try {
      $this->conn->beginTransaction();

      // Get suppliers info before deletion for activity log
      $placeholders = str_repeat('?,', count($ids) - 1) . '?';
      $stmt = $this->conn->prepare("SELECT * FROM suppliers WHERE id IN ($placeholders) AND user_id = ?");
      foreach ($ids as $i => $id) {
        $stmt->bindValue($i + 1, $id, PDO::PARAM_INT);
      }
      $stmt->bindValue(count($ids) + 1, $userId, PDO::PARAM_INT);
      $stmt->execute();
      $suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);

      // Check for products linked to suppliers
      $stmt = $this->conn->prepare("SELECT COUNT(*) FROM products WHERE supplier_id IN ($placeholders) AND user_id = ?");
      foreach ($ids as $i => $id) {
        $stmt->bindValue($i + 1, $id, PDO::PARAM_INT);
      }
      $stmt->bindValue(count($ids) + 1, $userId, PDO::PARAM_INT);
      $stmt->execute();
      $productCount = $stmt->fetchColumn();

      if ($productCount > 0) {
        throw new Exception('Cannot delete suppliers that have associated products');
      }

      // Delete suppliers
      $stmt = $this->conn->prepare("DELETE FROM suppliers WHERE id IN ($placeholders) AND user_id = ?");
      foreach ($ids as $i => $id) {
        $stmt->bindValue($i + 1, $id, PDO::PARAM_INT);
      }
      $stmt->bindValue(count($ids) + 1, $userId, PDO::PARAM_INT);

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

  public function count($userId)
  {
    $stmt = $this->conn->prepare("SELECT COUNT(*) FROM suppliers WHERE user_id = ?");
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
  }

  public function countSearchResults($userId, $search)
  {
    $sql = "SELECT COUNT(*) as count 
            FROM suppliers s 
            WHERE s.user_id = ? AND (
                s.name LIKE ? OR 
                s.email LIKE ? OR 
                s.phone LIKE ?
            )";

    $stmt = $this->conn->prepare($sql);

    $searchTerm = "%{$search}%";
    $stmt->bindValue(1, $userId, PDO::PARAM_INT);
    $stmt->bindValue(2, $searchTerm, PDO::PARAM_STR);
    $stmt->bindValue(3, $searchTerm, PDO::PARAM_STR);
    $stmt->bindValue(4, $searchTerm, PDO::PARAM_STR);

    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['count'];
  }

  public function getFilteredCount($userId, $filters)
  {
    $sql = "SELECT COUNT(*) as count FROM suppliers WHERE user_id = ?";
    $params = [$userId];

    if (isset($filters['show_active']) && !$filters['show_active']) {
      $sql .= " AND status = 'inactive'";
    }
    if (isset($filters['show_inactive']) && !$filters['show_inactive']) {
      $sql .= " AND status = 'active'";
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetch(\PDO::FETCH_ASSOC)['count'];
  }

  public function getProductCount($userId, $id)
  {
    $sql = "SELECT COUNT(*) as count FROM products WHERE supplier_id = ? AND user_id = ?";
    $stmt = $this->conn->prepare($sql);
    $stmt->bindValue(1, $id, \PDO::PARAM_INT);
    $stmt->bindValue(2, $userId, \PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchColumn();
  }
}
