<?php

class UserDatabaseManager
{
  private static $instance = null;
  private $config;
  private $masterConnection = null;
  private function __construct()
  {
    $this->config = [
      'host' => 'localhost',
      'user' => 'root',
      'pass' => '',
      'charset' => 'utf8mb4',
      'socket' => '/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock',
      'master_db' => 'inventory_users',
    ];
  }

  public static function getInstance()
  {
    if (self::$instance === null) {
      self::$instance = new self();
    }
    return self::$instance;
  }

  /**
   * Get master database connection (stores user accounts and database mappings)
   * Caches the connection for reuse
   */
  public function getMasterConnection()
  {
    // Return cached connection if it exists
    if ($this->masterConnection !== null) {
      return $this->masterConnection;
    }

    $dsn = "mysql:unix_socket={$this->config['socket']};dbname={$this->config['master_db']};charset={$this->config['charset']}";

    $options = [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
      $this->masterConnection = new PDO($dsn, $this->config['user'], $this->config['pass'], $options);
      return $this->masterConnection;
    } catch (PDOException $e) {
      throw new Exception("Master database connection failed: " . $e->getMessage());
    }
  }

  /**
   * Get user's database connection
   */
  public function getUserConnection($databaseName)
  {
    if (!$databaseName) {
      throw new Exception("Database name is required");
    }

    $dsn = "mysql:unix_socket={$this->config['socket']};dbname={$databaseName};charset={$this->config['charset']}";

    $options = [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
      return new PDO($dsn, $this->config['user'], $this->config['pass'], $options);
    } catch (PDOException $e) {
      throw new Exception("User database connection failed: " . $e->getMessage());
    }
  }

  /**
   * Create new user account with their own database
   */
  public function createUser($userData)
  {
    $masterConn = $this->getMasterConnection();
    $databaseName = null;

    try {
      $masterConn->beginTransaction();

      // Hash password
      $hashedPassword = password_hash($userData['password'], PASSWORD_DEFAULT);

      // Create user record in master database
      $stmt = $masterConn->prepare("
        INSERT INTO users (username, email, password_hash, first_name, last_name, database_name, status, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, 'active', NOW())
      ");

      // Generate unique database name
      $databaseName = 'user_' . uniqid() . '_db';

      $stmt->execute([
        $userData['username'],
        $userData['email'],
        $hashedPassword,
        $userData['first_name'],
        $userData['last_name'],
        $databaseName
      ]);

      $userId = $masterConn->lastInsertId();

      // Commit before creating database
      $masterConn->commit();

      // Create the user's database
      $masterConn->exec("CREATE DATABASE `{$databaseName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

      // Create schema in user's database
      $userConn = $this->getUserConnection($databaseName);
      $this->createUserSchema($userConn);

      return [
        'success' => true,
        'user_id' => $userId,
        'database_name' => $databaseName,
        'message' => 'Account created successfully'
      ];
    } catch (Exception $e) {
      if ($masterConn->inTransaction()) {
        $masterConn->rollback();
      }

      // Cleanup database if it was created
      if ($databaseName) {
        try {
          $masterConn->exec("DROP DATABASE IF EXISTS `{$databaseName}`");
        } catch (Exception $cleanupError) {
          error_log("Database cleanup failed: " . $cleanupError->getMessage());
        }
      }

      throw new Exception("Failed to create user: " . $e->getMessage());
    }
  }

  /**
   * Login user - returns user info and database connection
   */
  public function loginUser($identifier, $password)
  {
    try {
      $masterConn = $this->getMasterConnection();

      // Find user by email or username
      $stmt = $masterConn->prepare("
        SELECT id, username, email, password_hash, first_name, last_name, database_name, created_at 
        FROM users 
        WHERE (email = ? OR username = ?) AND status = 'active'
      ");
      $stmt->execute([$identifier, $identifier]);
      $user = $stmt->fetch();

      if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['success' => false, 'message' => 'Invalid username/email or password'];
      }

      // Update last login
      $stmt = $masterConn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
      $stmt->execute([$user['id']]);

      return [
        'success' => true,
        'user' => $user,
        'message' => 'Login successful'
      ];
    } catch (Exception $e) {
      error_log("Login failed: " . $e->getMessage());
      return ['success' => false, 'message' => 'Login failed'];
    }
  }

  /**
   * Delete user account and their database
   */
  public function deleteUser($email, $password)
  {
    $masterConn = $this->getMasterConnection();

    try {
      // Verify user and password
      $stmt = $masterConn->prepare("SELECT id, password_hash, database_name FROM users WHERE email = ? AND status = 'active'");
      $stmt->execute([$email]);
      $user = $stmt->fetch();

      if (!$user || !password_verify($password, $user['password_hash'])) {
        throw new Exception("Invalid email or password");
      }

      $databaseName = $user['database_name'];
      $userId = $user['id'];

      // Clean up uploaded files
      $this->cleanupUserFiles($databaseName);

      // Drop user's database
      $masterConn->exec("DROP DATABASE IF EXISTS `{$databaseName}`");

      // Delete user record
      $stmt = $masterConn->prepare("DELETE FROM users WHERE id = ?");
      $stmt->execute([$userId]);

      return [
        'success' => true,
        'message' => 'Account and all data deleted successfully',
        'deleted_email' => $email,
        'deleted_database' => $databaseName
      ];
    } catch (Exception $e) {
      throw new Exception("Failed to delete account: " . $e->getMessage());
    }
  }

  /**
   * Create schema for new user database
   */
  private function createUserSchema($connection)
  {
    $schemas = [
      "CREATE TABLE categories (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL,
        description TEXT,
        image VARCHAR(255),
        status ENUM('active', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_name (name)
      ) ENGINE=InnoDB",

      "CREATE TABLE suppliers (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100),
        phone VARCHAR(20),
        address TEXT,
        image VARCHAR(255),
        status ENUM('active', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_email (email)
      ) ENGINE=InnoDB",

      "CREATE TABLE products (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(200) NOT NULL,
        sku VARCHAR(100) UNIQUE NOT NULL,
        description TEXT,
        price DECIMAL(10,2) DEFAULT 0.00,
        stock INT DEFAULT 0,
        category_id INT,
        supplier_id INT,
        image VARCHAR(255),
        status ENUM('active', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
        FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
        INDEX idx_sku (sku),
        INDEX idx_category (category_id),
        INDEX idx_supplier (supplier_id)
      ) ENGINE=InnoDB",

      "CREATE TABLE stock_movements (
        id INT PRIMARY KEY AUTO_INCREMENT,
        product_id INT NOT NULL,
        quantity INT NOT NULL,
        type ENUM('in', 'out') NOT NULL,
        reference VARCHAR(100),
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
        INDEX idx_product (product_id),
        INDEX idx_type (type),
        INDEX idx_created (created_at)
      ) ENGINE=InnoDB",

      "CREATE TABLE activity_log (
        id INT PRIMARY KEY AUTO_INCREMENT,
        item_type VARCHAR(50) NOT NULL,
        item_name VARCHAR(200) NOT NULL,
        action VARCHAR(100) NOT NULL,
        timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_item_type (item_type),
        INDEX idx_timestamp (timestamp)
      ) ENGINE=InnoDB"
    ];

    foreach ($schemas as $schema) {
      $connection->exec($schema);
    }
  }

  /**
   * Clean up uploaded files before deleting user
   */
  private function cleanupUserFiles($databaseName)
  {
    try {
      $userConn = $this->getUserConnection($databaseName);
      $uploadPaths = [];

      // Get all image paths
      foreach (['categories', 'products', 'suppliers'] as $table) {
        try {
          $stmt = $userConn->query("SELECT image FROM {$table} WHERE image IS NOT NULL");
          while ($row = $stmt->fetch()) {
            $uploadPaths[] = $row['image'];
          }
        } catch (Exception $e) {
          // Table might not exist, continue
        }
      }

      // Delete physical files
      foreach ($uploadPaths as $path) {
        if (!empty($path)) {
          $fullPath = __DIR__ . '/../public/uploads/' . $path;
          if (file_exists($fullPath)) {
            @unlink($fullPath);
          }
        }
      }
    } catch (Exception $e) {
      error_log("Error cleaning up files: " . $e->getMessage());
    }
  }
}
