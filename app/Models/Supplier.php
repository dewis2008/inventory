<?php

namespace App\Models;

use App\Helpers\ImageUploader;
use App\Helpers\DatabaseSchemaHelper;
use Exception;
use PDO;

require_once __DIR__ . '/../Helpers/DatabaseSchemaHelper.php';

class Supplier
{
  private $conn;
  private $imageUploader;

  public function __construct($conn)
  {
    $this->conn = $conn;
    $this->imageUploader = new ImageUploader('suppliers');
  }

  public function getAllSuppliers($userId, $limit = null, $offset = null, $filter = [], $sortColumn = 'name', $sortDirection = 'asc')
  {
    $sql = "SELECT s.*, COUNT(p.id) as product_count 
            FROM suppliers s 
            LEFT JOIN products p ON s.id = p.supplier_id";

    // Add user filtering for products if column exists
    $productUserWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'products', $userId, 'p');
    if ($productUserWhere) {
      $sql .= $productUserWhere;
    }

    $sql .= " WHERE 1=1";
    $params = [];

    // Bind user ID for the products join condition first to preserve placeholder order
    if ($productUserWhere && $userId !== null) {
      $params[] = $userId;
    }

    // Add user filtering for suppliers if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'suppliers', $userId, 's');
    if ($userWhere) {
      $sql .= $userWhere;
      $params[] = $userId;
    }

    // Apply filters
    if ($filter) {
      // Special case: if no filters are enabled, show no results
      if (isset($filter['show_no_filters']) && $filter['show_no_filters']) {
        $sql .= " AND 1=0";  // This will always return no results
      } elseif (isset($filter['show_active']) || isset($filter['show_inactive'])) {
        $conditions = [];
        if (!empty($filter['show_active'])) {
          $conditions[] = "s.status = 'active'";
        }
        if (!empty($filter['show_inactive'])) {
          $conditions[] = "s.status = 'inactive'";
        }
        if ($conditions) {
          $sql .= " AND (" . implode(" OR ", $conditions) . ")";
        }
      }
    }

    // Add GROUP BY for the aggregation
    $sql .= " GROUP BY s.id";

    // Apply sorting
    $validColumns = [
      'name' => 's.name',
      'email' => 's.email',
      'phone' => 's.phone',
      'product_count' => 'product_count',
      'status' => 's.status',
      'created_at' => 's.created_at'
    ];

    $column = $validColumns[$sortColumn] ?? 's.name';
    $direction = strtoupper($sortDirection) === 'DESC' ? 'DESC' : 'ASC';

    $sql .= " ORDER BY {$column} {$direction}";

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

  public function searchSuppliers($userId, $search, $limit = null, $offset = null, $sortColumn = 'name', $sortDirection = 'asc')
  {
    $sql = "SELECT s.*, COUNT(p.id) as product_count 
            FROM suppliers s 
            LEFT JOIN products p ON s.id = p.supplier_id";

    // Add user filtering for products if column exists
    $productUserWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'products', $userId, 'p');
    if ($productUserWhere) {
      $sql .= $productUserWhere;
    }

    // Prepare params in the same order as placeholders appear in the SQL
    $params = [];

    // First placeholder comes from the JOIN condition if present
    if ($productUserWhere && $userId !== null) {
      $params[] = $userId;
    }

    // Build search WHERE with columns that exist
    $sql .= " WHERE (s.name LIKE ? OR s.email LIKE ? OR s.phone LIKE ?";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";

    // Only include description if the column exists
    if (\App\Helpers\DatabaseSchemaHelper::hasColumn($this->conn, 'suppliers', 'description')) {
      $sql .= " OR s.description LIKE ?";
      $params[] = "%$search%";
    }
    $sql .= ")";

    // Add user filtering for suppliers if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'suppliers', $userId, 's');
    if ($userWhere) {
      $sql .= $userWhere;
      $params[] = $userId;
    }

    // Add GROUP BY for the aggregation
    $sql .= " GROUP BY s.id";

    // Apply sorting
    $validColumns = [
      'name' => 's.name',
      'email' => 's.email',
      'phone' => 's.phone',
      'product_count' => 'product_count',
      'status' => 's.status',
      'created_at' => 's.created_at'
    ];

    $column = $validColumns[$sortColumn] ?? 's.name';
    $direction = strtoupper($sortDirection) === 'DESC' ? 'DESC' : 'ASC';

    $sql .= " ORDER BY {$column} {$direction}";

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

  public function getTotalSuppliers($userId, $filter = null)
  {
    $sql = "SELECT COUNT(*) as total FROM suppliers WHERE 1=1";
    $params = [];

    // Add user filtering if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'suppliers', $userId);
    if ($userWhere) {
      $sql .= $userWhere;
      $params[] = $userId;
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);
    $result = $stmt->fetch(\PDO::FETCH_ASSOC);
    return (int)$result['total'];
  }

  public function getSupplierById($userId, $id)
  {
    $sql = "SELECT * FROM suppliers WHERE id = ?";
    $params = [$id];

    // Add user filtering if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'suppliers', $userId);
    if ($userWhere) {
      $sql .= $userWhere;
      $params[] = $userId;
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetch(\PDO::FETCH_ASSOC);
  }

  /**
   * Check if adding a new supplier would exceed the tenant's supplier limit
   */
  private function checkSupplierLimit($userId)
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

      // Check if max_suppliers limit exists
      if (!isset($configs['max_suppliers'])) {
        // No limit configured, allow creation
        return;
      }

      $maxSuppliers = (int)$configs['max_suppliers'];

      // Count current suppliers for the user
      $currentCount = $this->count($userId);

      if ($currentCount >= $maxSuppliers) {
        throw new Exception("Supplier limit reached. You can have a maximum of {$maxSuppliers} suppliers. Please delete some suppliers or upgrade your plan to add more.");
      }
    } catch (Exception $e) {
      // If it's our custom limit exception, re-throw it
      if (strpos($e->getMessage(), 'Supplier limit reached') !== false) {
        throw $e;
      }
      // For other errors (like missing tenant info), log and continue
      error_log("Error checking supplier limit: " . $e->getMessage());
    }
  }

  public function createSupplier($userId, $data)
  {
    try {
      // Check supplier limit before adding
      $this->checkSupplierLimit($userId);

      // Validate required fields
      $requiredFields = ['name', 'email'];
      foreach ($requiredFields as $field) {
        if (empty($data[$field])) {
          throw new Exception(ucfirst($field) . ' is required');
        }
      }

      // Validate email format
      if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email format');
      }

      // Check for duplicate email
      if ($this->emailExists($userId, $data['email'])) {
        throw new Exception('A supplier with this email already exists');
      }

      // Validate status
      $validStatuses = ['active', 'inactive'];
      if (!in_array($data['status'], $validStatuses)) {
        throw new Exception('Invalid status value');
      }

      // Handle logo upload if provided
      $image_path = null;
      if (isset($data['logo']) && is_array($data['logo']) && $data['logo']['error'] === 0) {
        try {
          $upload_result = $this->imageUploader->upload($data['logo']);
          if ($upload_result) {
            $image_path = $upload_result;
          }
        } catch (Exception $uploadException) {
          throw new Exception('Logo upload failed: ' . $uploadException->getMessage());
        }
      }

      // Build adaptive INSERT query
      $baseColumns = ['name', 'email', 'phone', 'image', 'status'];
      $columns = DatabaseSchemaHelper::getInsertColumns($this->conn, 'suppliers', $baseColumns, $userId);
      $values = DatabaseSchemaHelper::getInsertValues($this->conn, 'suppliers', [$data['name'], $data['email'], $data['phone'] ?? null, $image_path, $data['status']], $userId);
      $placeholders = DatabaseSchemaHelper::getInsertPlaceholders($this->conn, 'suppliers', count($baseColumns), $userId);

      $sql = "INSERT INTO suppliers (" . implode(', ', $columns) . ") VALUES ({$placeholders})";
      $stmt = $this->conn->prepare($sql);

      if (!$stmt) {
        throw new Exception('Failed to prepare database statement');
      }

      foreach ($values as $i => $value) {
        $stmt->bindValue($i + 1, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
      }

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
      $current_supplier = $this->getSupplierById($userId, $id);
      if (!$current_supplier) {
        throw new Exception('Supplier not found');
      }

      // Validate required fields
      $requiredFields = ['name', 'email'];
      foreach ($requiredFields as $field) {
        if (empty($data[$field])) {
          throw new Exception(ucfirst($field) . ' is required');
        }
      }

      // Validate email format
      if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email format');
      }

      // Check for duplicate email (excluding current supplier)
      if ($this->emailExists($userId, $data['email'], $id)) {
        throw new Exception('A supplier with this email already exists');
      }

      // Validate status
      $validStatuses = ['active', 'inactive'];
      if (!in_array($data['status'], $validStatuses)) {
        throw new Exception('Invalid status value');
      }

      $image_path = $current_supplier['image'];

      // Handle image removal if checkbox is checked
      if (isset($data['remove_image']) && $data['remove_image'] == '1') {
        if ($current_supplier['image']) {
          $this->imageUploader->delete($current_supplier['image']);
        }
        $image_path = '';
      } elseif (isset($data['logo']) && is_array($data['logo']) && $data['logo']['error'] === 0) {
        // Handle new image upload
        if ($current_supplier['image']) {
          $this->imageUploader->delete($current_supplier['image']);
        }
        $upload_result = $this->imageUploader->upload($data['logo']);
        if ($upload_result) {
          $image_path = $upload_result;
        }
      }

      $sql = "UPDATE suppliers SET name = ?, email = ?, phone = ?, image = ?, status = ? WHERE id = ?";
      $params = [$data['name'], $data['email'], $data['phone'] ?? null, $image_path, $data['status'], $id];

      // Add user filtering if column exists
      $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'suppliers', $userId);
      if ($userWhere) {
        $sql .= $userWhere;
        $params[] = $userId;
      }

      $stmt = $this->conn->prepare($sql);

      foreach ($params as $i => $param) {
        $stmt->bindValue($i + 1, $param, is_int($param) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
      }

      if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Supplier updated successfully'];
      }

      throw new Exception($stmt->errorInfo()[2] ?? 'Failed to update supplier');
    } catch (Exception $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function deleteSupplier($userId, $id)
  {
    try {
      // Check if supplier has products
      $productCount = $this->getProductCountForSupplier($userId, $id);
      if ($productCount > 0) {
        return ['success' => false, 'message' => 'Cannot delete supplier with associated products'];
      }

      $sql = "DELETE FROM suppliers WHERE id = ?";
      $params = [$id];

      // Add user filtering if column exists
      $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'suppliers', $userId);
      if ($userWhere) {
        $sql .= $userWhere;
        $params[] = $userId;
      }

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);

      if ($stmt->rowCount() > 0) {
        return ['success' => true, 'message' => 'Supplier deleted successfully'];
      } else {
        return ['success' => false, 'message' => 'Supplier not found or could not be deleted'];
      }
    } catch (Exception $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  private function emailExists($userId, $email, $excludeId = null)
  {
    $sql = "SELECT id FROM suppliers WHERE LOWER(email) = LOWER(?)";
    $params = [trim($email)];

    // Add user filtering if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'suppliers', $userId);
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

  private function getProductCountForSupplier($userId, $supplierId)
  {
    $sql = "SELECT COUNT(*) FROM products WHERE supplier_id = ?";
    $params = [$supplierId];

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
   * Get total count of all suppliers for a user
   */
  public function count($userId)
  {
    $sql = "SELECT COUNT(*) FROM suppliers WHERE 1=1";
    $params = [];

    // Add user filtering if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'suppliers', $userId);
    if ($userWhere) {
      $sql .= $userWhere;
      $params[] = $userId;
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
  }

  /**
   * Get filtered count of suppliers based on filters
   */
  public function getFilteredCount($userId, $filter = null)
  {
    $sql = "SELECT COUNT(*) as total FROM suppliers WHERE 1=1";
    $params = [];

    // Add user filtering if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'suppliers', $userId);
    if ($userWhere) {
      $sql .= $userWhere;
      $params[] = $userId;
    }

    // Apply filters
    if ($filter) {
      // Special case: if no filters are enabled, show no results
      if (isset($filter['show_no_filters']) && $filter['show_no_filters']) {
        $sql .= " AND 1=0";  // This will always return no results
      } elseif (isset($filter['show_active']) || isset($filter['show_inactive'])) {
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

  /**
   * Get product count for a specific supplier
   */
  public function getProductCount($userId, $supplierId)
  {
    return $this->getProductCountForSupplier($userId, $supplierId);
  }

  /**
   * Count suppliers matching a search term
   */
  public function countSearchResults($userId, $search)
  {
    $sql = "SELECT COUNT(*) FROM suppliers WHERE (name LIKE ? OR email LIKE ? OR phone LIKE ?";
    $params = ["%$search%", "%$search%", "%$search%"];

    // Only include description if the column exists
    if (\App\Helpers\DatabaseSchemaHelper::hasColumn($this->conn, 'suppliers', 'description')) {
      $sql .= " OR description LIKE ?";
      $params[] = "%$search%";
    }
    $sql .= ")";

    // Add user filtering if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'suppliers', $userId);
    if ($userWhere) {
      $sql .= $userWhere;
      $params[] = $userId;
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
  }

  /**
   * Get supplier by name for duplicate checking
   */
  public function getSupplierByName($userId, $name)
  {
    $sql = "SELECT * FROM suppliers WHERE name = ?";
    $params = [$name];

    // Add user filtering if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'suppliers', $userId);
    if ($userWhere) {
      $sql .= $userWhere;
      $params[] = $userId;
    }

    $sql .= " LIMIT 1";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch(\PDO::FETCH_ASSOC);
  }

  /**
   * Get supplier by email for duplicate checking
   */
  public function getSupplierByEmail($userId, $email)
  {
    $sql = "SELECT * FROM suppliers WHERE email = ?";
    $params = [$email];

    // Add user filtering if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'suppliers', $userId);
    if ($userWhere) {
      $sql .= $userWhere;
      $params[] = $userId;
    }

    $sql .= " LIMIT 1";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch(\PDO::FETCH_ASSOC);
  }

  /**
   * Get supplier by phone for duplicate checking
   */
  public function getSupplierByPhone($userId, $phone)
  {
    $sql = "SELECT * FROM suppliers WHERE phone = ?";
    $params = [$phone];

    // Add user filtering if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'suppliers', $userId);
    if ($userWhere) {
      $sql .= $userWhere;
      $params[] = $userId;
    }

    $sql .= " LIMIT 1";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch(\PDO::FETCH_ASSOC);
  }

  /**
   * Check if category name already exists (public method for AJAX requests)
   */
  public function checkDuplicateName($userId, $name, $excludeId = null)
  {
    $sql = "SELECT id FROM suppliers WHERE LOWER(name) = LOWER(?)";
    $params = [trim($name)];

    // Add user filtering if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'suppliers', $userId);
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

  public function checkDuplicateSupplier($userId, $supplierData, $excludeId = null)
  {
    $duplicates = [];

    $name = trim($supplierData['name'] ?? '');
    $email = trim($supplierData['email'] ?? '');
    $phone = trim($supplierData['phone'] ?? '');

    // Check for duplicate name
    if (!empty($name)) {
      $nameCheck = $this->getSupplierByName($userId, $name);
      if ($nameCheck && (!$excludeId || $nameCheck['id'] != $excludeId)) {
        $duplicates[] = 'A supplier with this name already exists';
      }
    }

    // Check for duplicate email
    if (!empty($email)) {
      $emailCheck = $this->getSupplierByEmail($userId, $email);
      if ($emailCheck && (!$excludeId || $emailCheck['id'] != $excludeId)) {
        $duplicates[] = 'A supplier with this email already exists';
      }
    }

    // Check for duplicate phone
    if (!empty($phone)) {
      $phoneCheck = $this->getSupplierByPhone($userId, $phone);
      if ($phoneCheck && (!$excludeId || $phoneCheck['id'] != $excludeId)) {
        $duplicates[] = 'A supplier with this phone number already exists';
      }
    }

    return $duplicates;
  }

  /**
   * Bulk delete suppliers
   */
  public function bulkDelete($userId, $ids)
  {
    try {
      if (empty($ids) || !is_array($ids)) {
        throw new Exception('No supplier IDs provided');
      }

      // First, get all suppliers to be deleted for logging purposes
      $suppliersToDelete = [];
      foreach ($ids as $id) {
        $supplier = $this->getSupplierById($userId, $id);
        if ($supplier) {
          // Check if supplier has products
          $productCount = $this->getProductCountForSupplier($userId, $id);
          if ($productCount > 0) {
            throw new Exception("Cannot delete supplier '{$supplier['name']}' because it has {$productCount} associated products");
          }
          $suppliersToDelete[] = $supplier;
        }
      }

      if (empty($suppliersToDelete)) {
        throw new Exception('No valid suppliers found to delete');
      }

      // Create placeholders for the IN clause
      $placeholders = str_repeat('?,', count($ids) - 1) . '?';

      $sql = "DELETE FROM suppliers WHERE id IN ({$placeholders})";
      $params = $ids;

      // Add user filtering if column exists
      $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'suppliers', $userId);
      if ($userWhere) {
        $sql .= $userWhere;
        $params[] = $userId;
      }

      $stmt = $this->conn->prepare($sql);

      foreach ($params as $i => $param) {
        $stmt->bindValue($i + 1, $param, is_int($param) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
      }

      if ($stmt->execute()) {
        $deletedCount = $stmt->rowCount();
        if ($deletedCount > 0) {
          return [
            'success' => true,
            'message' => "Successfully deleted {$deletedCount} supplier(s)",
            'suppliers' => $suppliersToDelete
          ];
        } else {
          throw new Exception('No suppliers were deleted');
        }
      } else {
        throw new Exception('Failed to execute delete query');
      }
    } catch (Exception $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }
}
