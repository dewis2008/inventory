<?php

namespace App\Models;

use PDO;
use Exception;

class User
{
  private $conn;

  public function __construct($conn)
  {
    $this->conn = $conn;
  }

  /**
   * Create a new user
   */
  public function createUser($username, $email, $password, $firstName, $lastName)
  {
    // Check if username or email already exists
    if ($this->checkDuplicateUsername($username)) {
      throw new Exception("Username already exists");
    }

    if ($this->checkDuplicateEmail($email)) {
      throw new Exception("Email already exists");
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    $sql = "INSERT INTO users (username, email, password_hash, first_name, last_name, status) 
                VALUES (?, ?, ?, ?, ?, 'active')";

    $stmt = $this->conn->prepare($sql);
    $success = $stmt->execute([$username, $email, $hashedPassword, $firstName, $lastName]);

    if ($success) {
      return $this->conn->lastInsertId();
    }

    throw new Exception("Failed to create user");
  }

  /**
   * Authenticate user login
   */
  public function login($username, $password)
  {
    $sql = "SELECT * FROM users WHERE (username = ? OR email = ?) AND status = 'active'";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$username, $username]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password_hash'])) {
      // Update last login
      $this->updateLastLogin($user['id']);

      // Remove password hash from returned user data
      unset($user['password_hash']);

      return $user;
    }

    return false;
  }

  /**
   * Get user by ID
   */
  public function getUserById($id)
  {
    $sql = "SELECT id, username, email, first_name, last_name, status, created_at, updated_at, last_login 
                FROM users WHERE id = ?";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$id]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  /**
   * Get user by username
   */
  public function getUserByUsername($username)
  {
    $sql = "SELECT id, username, email, first_name, last_name, status, created_at, updated_at, last_login 
                FROM users WHERE username = ?";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$username]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  /**
   * Get user by email
   */
  public function getUserByEmail($email)
  {
    $sql = "SELECT id, username, email, first_name, last_name, status, created_at, updated_at, last_login 
                FROM users WHERE email = ?";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$email]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  /**
   * Update user's last login timestamp
   */
  private function updateLastLogin($userId)
  {
    $sql = "UPDATE users SET last_login = NOW() WHERE id = ?";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$userId]);
  }

  /**
   * Check if username already exists
   */
  public function checkDuplicateUsername($username, $excludeId = null)
  {
    $sql = "SELECT COUNT(*) FROM users WHERE username = ?";
    $params = [$username];

    if ($excludeId) {
      $sql .= " AND id != ?";
      $params[] = $excludeId;
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchColumn() > 0;
  }

  /**
   * Check if email already exists
   */
  public function checkDuplicateEmail($email, $excludeId = null)
  {
    $sql = "SELECT COUNT(*) FROM users WHERE email = ?";
    $params = [$email];

    if ($excludeId) {
      $sql .= " AND id != ?";
      $params[] = $excludeId;
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchColumn() > 0;
  }

  /**
   * Get all users with optional filtering
   */
  public function getAllUsers($limit = null, $offset = null, $filter = [], $search = '')
  {
    $sql = "SELECT id, username, email, first_name, last_name, status, created_at, updated_at, last_login 
                FROM users WHERE 1=1";

    $params = [];

    // Apply search condition if provided
    if ($search) {
      $sql .= " AND (username LIKE ? OR email LIKE ? OR first_name LIKE ? OR last_name LIKE ?)";
      $searchTerm = '%' . $search . '%';
      $params[] = $searchTerm;
      $params[] = $searchTerm;
      $params[] = $searchTerm;
      $params[] = $searchTerm;
    }

    // Apply filters
    if (isset($filter['status']) && $filter['status'] !== '') {
      $sql .= " AND status = ?";
      $params[] = $filter['status'];
    }

    // Order by
    $sql .= " ORDER BY created_at DESC";

    // Apply limit and offset
    if ($limit !== null) {
      $sql .= " LIMIT " . intval($limit);
      if ($offset !== null) {
        $sql .= " OFFSET " . intval($offset);
      }
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  /**
   * Get total user count
   */
  public function getTotalUsers($filter = null, $search = null)
  {
    $sql = "SELECT COUNT(*) FROM users WHERE 1=1";
    $params = [];

    // Apply search condition if provided
    if ($search) {
      $sql .= " AND (username LIKE ? OR email LIKE ? OR first_name LIKE ? OR last_name LIKE ?)";
      $searchTerm = '%' . $search . '%';
      $params[] = $searchTerm;
      $params[] = $searchTerm;
      $params[] = $searchTerm;
      $params[] = $searchTerm;
    }

    // Apply filters
    if (isset($filter['status']) && $filter['status'] !== '') {
      $sql .= " AND status = ?";
      $params[] = $filter['status'];
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchColumn();
  }

  /**
   * Update user information
   */
  public function updateUser($id, $username, $email, $firstName, $lastName, $status = null)
  {
    // Check for duplicates excluding current user
    if ($this->checkDuplicateUsername($username, $id)) {
      throw new Exception("Username already exists");
    }

    if ($this->checkDuplicateEmail($email, $id)) {
      throw new Exception("Email already exists");
    }

    $sql = "UPDATE users SET username = ?, email = ?, first_name = ?, last_name = ?, updated_at = NOW()";
    $params = [$username, $email, $firstName, $lastName];

    if ($status !== null) {
      $sql .= ", status = ?";
      $params[] = $status;
    }

    $sql .= " WHERE id = ?";
    $params[] = $id;

    $stmt = $this->conn->prepare($sql);
    return $stmt->execute($params);
  }

  /**
   * Update user password
   */
  public function updatePassword($id, $newPassword)
  {
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

    $sql = "UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?";
    $stmt = $this->conn->prepare($sql);

    return $stmt->execute([$hashedPassword, $id]);
  }

  /**
   * Delete user (soft delete by setting status to inactive)
   */
  public function deleteUser($id)
  {
    $sql = "UPDATE users SET status = 'inactive', updated_at = NOW() WHERE id = ?";
    $stmt = $this->conn->prepare($sql);

    return $stmt->execute([$id]);
  }

  /**
   * Permanently delete user account and all associated data
   * WARNING: This permanently deletes all user data and cannot be undone!
   */
  public function permanentlyDeleteUserAccount($userId)
  {
    try {
      $this->conn->beginTransaction();

      // 1. Delete user sessions
      $stmt = $this->conn->prepare("DELETE FROM user_sessions WHERE user_id = ?");
      $stmt->execute([$userId]);

      // 2. Delete activity logs for this user
      $stmt = $this->conn->prepare("DELETE FROM activity_log WHERE user_id = ?");
      $stmt->execute([$userId]);

      // 3. Delete stock movements (these reference products)
      $stmt = $this->conn->prepare("DELETE FROM stock_movements WHERE product_id IN (SELECT id FROM products WHERE user_id = ?)");
      $stmt->execute([$userId]);

      // 4. Get product images before deleting products
      $stmt = $this->conn->prepare("SELECT image FROM products WHERE user_id = ? AND image IS NOT NULL");
      $stmt->execute([$userId]);
      $productImages = $stmt->fetchAll(PDO::FETCH_COLUMN);

      // 5. Delete products
      $stmt = $this->conn->prepare("DELETE FROM products WHERE user_id = ?");
      $stmt->execute([$userId]);

      // 6. Get category images before deleting categories
      $stmt = $this->conn->prepare("SELECT image FROM categories WHERE user_id = ? AND image IS NOT NULL");
      $stmt->execute([$userId]);
      $categoryImages = $stmt->fetchAll(PDO::FETCH_COLUMN);

      // 7. Delete categories
      $stmt = $this->conn->prepare("DELETE FROM categories WHERE user_id = ?");
      $stmt->execute([$userId]);

      // 8. Get supplier images before deleting suppliers
      $stmt = $this->conn->prepare("SELECT image FROM suppliers WHERE user_id = ? AND image IS NOT NULL");
      $stmt->execute([$userId]);
      $supplierImages = $stmt->fetchAll(PDO::FETCH_COLUMN);

      // 9. Delete suppliers
      $stmt = $this->conn->prepare("DELETE FROM suppliers WHERE user_id = ?");
      $stmt->execute([$userId]);

      // 10. Finally delete the user
      $stmt = $this->conn->prepare("DELETE FROM users WHERE id = ?");
      $stmt->execute([$userId]);

      $this->conn->commit();

      // 11. Delete physical files (outside transaction)
      $this->deleteUploadedFiles(array_merge($productImages, $categoryImages, $supplierImages));

      return [
        'success' => true,
        'message' => 'Account and all associated data deleted successfully'
      ];
    } catch (Exception $e) {
      $this->conn->rollback();
      throw new Exception("Failed to delete user account: " . $e->getMessage());
    }
  }

  /**
   * Delete uploaded files from filesystem
   */
  private function deleteUploadedFiles($imagePaths)
  {
    foreach ($imagePaths as $imagePath) {
      if (!empty($imagePath)) {
        $fullPath = __DIR__ . '/../../public/uploads/' . $imagePath;
        if (file_exists($fullPath)) {
          unlink($fullPath);
          error_log("Deleted uploaded file: {$fullPath}");
        }
      }
    }
  }

  /**
   * Validate password strength
   */
  public function validatePassword($password)
  {
    $errors = [];

    if (strlen($password) < 8) {
      $errors[] = "Password must be at least 8 characters long";
    }

    if (!preg_match('/[A-Z]/', $password)) {
      $errors[] = "Password must contain at least one uppercase letter";
    }

    if (!preg_match('/[a-z]/', $password)) {
      $errors[] = "Password must contain at least one lowercase letter";
    }

    if (!preg_match('/[0-9]/', $password)) {
      $errors[] = "Password must contain at least one number";
    }

    return $errors;
  }
}
