<?php

namespace App\Models;

use App\Classes\ImageUploader;
use Exception;

require_once __DIR__ . '/../functions.php';

class Supplier
{
  private $conn;
  private $imageUploader;

  public function __construct($conn)
  {
    $this->conn = $conn;
    $this->imageUploader = new ImageUploader('suppliers');
  }

  public function getAllSuppliers($limit = null, $offset = null)
  {
    $sql = "SELECT s.*, 
                (SELECT COUNT(*) FROM products WHERE supplier_id = s.id) as product_count 
                FROM suppliers s ORDER BY s.name";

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
        logActivity('supplier', $data['name'], 'added');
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
        $logo_path = '';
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

      $sql = "UPDATE suppliers SET name = ?, email = ?, phone = ?, logo = ?, status = ? WHERE id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->bind_param(
        "sssssi",
        $data['name'],
        $data['email'],
        $data['phone'],
        $logo_path,
        $data['status'],
        $id
      );

      if ($stmt->execute()) {
        logActivity('supplier', $data['name'], 'updated');
        return ['success' => true];
      }
      return ['success' => false, 'message' => $stmt->error];
    } catch (Exception $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function deleteSupplier($id)
  {
    try {
      // Get supplier details before deletion
      $supplier = $this->getSupplierById($id);

      // Check for associated products
      if ($this->getSupplierProductCount($id) > 0) {
        return ['success' => false, 'message' => 'Cannot delete supplier with associated products'];
      }

      // Delete supplier logo if exists
      if ($supplier['logo']) {
        $this->imageUploader->delete($supplier['logo']);
      }

      $stmt = $this->conn->prepare("DELETE FROM suppliers WHERE id = ?");
      $stmt->bind_param("i", $id);

      if ($stmt->execute()) {
        logActivity('supplier', $supplier['name'], 'deleted');
        return ['success' => true];
      }
      return ['success' => false, 'message' => 'Failed to delete supplier'];
    } catch (Exception $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function searchSuppliers($search, $limit = null, $offset = null)
  {
    $sql = "SELECT s.*, 
                (SELECT COUNT(*) FROM products WHERE supplier_id = s.id) as product_count 
                FROM suppliers s 
                WHERE s.name LIKE ? 
                OR s.email LIKE ? 
                OR s.phone LIKE ?
                ORDER BY s.name ASC";

    if ($limit !== null && $offset !== null) {
      $sql .= " LIMIT ? OFFSET ?";
    }

    $stmt = $this->conn->prepare($sql);
    $search = "%{$search}%";

    if ($limit !== null && $offset !== null) {
      $stmt->bind_param("sssii", $search, $search, $search, $limit, $offset);
    } else {
      $stmt->bind_param("sss", $search, $search, $search);
    }

    try {
      $stmt->execute();
      return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
      error_log("Error searching suppliers: " . $e->getMessage());
      return [];
    }
  }

  private function getSupplierProductCount($id)
  {
    $sql = "SELECT COUNT(*) as count FROM products WHERE supplier_id = ?";
    $stmt = $this->conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row['count'];
  }
}
