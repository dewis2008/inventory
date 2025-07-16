<?php

/**
 * Tenant-aware Database Configuration for Multi-Tenancy
 * Each tenant gets their own isolated database for maximum security
 */

class TenantDatabaseManager
{
  private $masterConfig;
  private $connections = [];
  private static $instance = null;

  private function __construct()
  {
    $this->masterConfig = [
      'host' => 'localhost',
      'user' => 'root',
      'pass' => '',
      'charset' => 'utf8mb4',
      'socket' => '/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock',
      'master_db' => 'inventory_master', // Master database for tenant management
      'tenant_db_prefix' => 'tenant_', // Prefix for tenant databases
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
   * Get master database connection for tenant management
   */
  public function getMasterConnection()
  {
    $connectionKey = 'master';

    if (!isset($this->connections[$connectionKey])) {
      $dsn = "mysql:unix_socket={$this->masterConfig['socket']};dbname={$this->masterConfig['master_db']};charset={$this->masterConfig['charset']}";

      $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_PERSISTENT => false, // Disable persistent connections for security
      ];

      try {
        $this->connections[$connectionKey] = new PDO(
          $dsn,
          $this->masterConfig['user'],
          $this->masterConfig['pass'],
          $options
        );
      } catch (PDOException $e) {
        throw new Exception("Master database connection failed: " . $e->getMessage());
      }
    }

    return $this->connections[$connectionKey];
  }

  /**
   * Get tenant-specific database connection
   */
  public function getTenantConnection($tenantId)
  {
    if (!$tenantId) {
      throw new Exception("Tenant ID is required");
    }

    $connectionKey = "tenant_{$tenantId}";

    if (!isset($this->connections[$connectionKey])) {
      // Get tenant database name from tenant record
      $masterConn = $this->getMasterConnection();
      $stmt = $masterConn->prepare("SELECT database_name FROM tenants WHERE id = ? AND status = 'active'");
      $stmt->execute([$tenantId]);
      $tenantDbName = $stmt->fetchColumn();

      if (!$tenantDbName) {
        throw new Exception("Invalid or inactive tenant");
      }

      $dsn = "mysql:unix_socket={$this->masterConfig['socket']};dbname={$tenantDbName};charset={$this->masterConfig['charset']}";

      $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_PERSISTENT => false,
      ];

      try {
        $this->connections[$connectionKey] = new PDO(
          $dsn,
          $this->masterConfig['user'],
          $this->masterConfig['pass'],
          $options
        );

        // Set session variables for additional security
        $this->connections[$connectionKey]->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO'");
      } catch (PDOException $e) {
        throw new Exception("Tenant database connection failed: " . $e->getMessage());
      }
    }

    return $this->connections[$connectionKey];
  }

  /**
   * Validate tenant exists and is active
   */
  private function validateTenant($tenantId)
  {
    try {
      $masterConn = $this->getMasterConnection();
      $stmt = $masterConn->prepare("SELECT status FROM tenants WHERE id = ? AND status = 'active'");
      $stmt->execute([$tenantId]);
      return $stmt->fetchColumn() !== false;
    } catch (Exception $e) {
      error_log("Tenant validation failed: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Create new tenant database
   */
  public function createTenantDatabase($tenantId, $tenantName, $adminUserId)
  {
    try {
      $masterConn = $this->getMasterConnection();
      $tenantDbName = $this->masterConfig['tenant_db_prefix'] . $tenantId;

      // Start transaction
      $masterConn->beginTransaction();

      // Create tenant record in master database
      $stmt = $masterConn->prepare("
                INSERT INTO tenants (id, name, database_name, admin_user_id, status, created_at) 
                VALUES (?, ?, ?, ?, 'active', NOW())
            ");
      $stmt->execute([$tenantId, $tenantName, $tenantDbName, $adminUserId]);

      // Create tenant database
      $masterConn->exec("CREATE DATABASE `{$tenantDbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

      // Switch to tenant database and create schema
      $tenantConn = $this->getTenantConnection($tenantId);
      $this->createTenantSchema($tenantConn);

      $masterConn->commit();

      return ['success' => true, 'database' => $tenantDbName];
    } catch (Exception $e) {
      if (isset($masterConn)) {
        $masterConn->rollback();
      }
      throw new Exception("Failed to create tenant database: " . $e->getMessage());
    }
  }

  /**
   * Create schema for new tenant database
   */
  private function createTenantSchema($connection)
  {
    $schemas = [
      "CREATE TABLE users (
                id INT PRIMARY KEY AUTO_INCREMENT,
                username VARCHAR(50) UNIQUE NOT NULL,
                email VARCHAR(100) UNIQUE NOT NULL,
                password_hash VARCHAR(255) NOT NULL,
                first_name VARCHAR(50),
                last_name VARCHAR(50),
                status ENUM('active', 'inactive') DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                last_login TIMESTAMP NULL,
                INDEX idx_username (username),
                INDEX idx_email (email),
                INDEX idx_status (status)
            ) ENGINE=InnoDB",

      "CREATE TABLE categories (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                name VARCHAR(100) NOT NULL,
                description TEXT,
                image VARCHAR(255),
                status ENUM('active', 'inactive') DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                UNIQUE KEY unique_name (user_id, name),
                INDEX idx_user (user_id),
                INDEX idx_status (status)
            ) ENGINE=InnoDB",

      "CREATE TABLE suppliers (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                name VARCHAR(100) NOT NULL,
                email VARCHAR(100),
                phone VARCHAR(20),
                address TEXT,
                image VARCHAR(255),
                status ENUM('active', 'inactive') DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                UNIQUE KEY unique_email (user_id, email),
                INDEX idx_user (user_id),
                INDEX idx_status (status),
                INDEX idx_name (name)
            ) ENGINE=InnoDB",

      "CREATE TABLE products (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                name VARCHAR(200) NOT NULL,
                sku VARCHAR(100) NOT NULL,
                description TEXT,
                price DECIMAL(10,2) DEFAULT 0.00,
                stock INT DEFAULT 0,
                category_id INT,
                supplier_id INT,
                image VARCHAR(255),
                status ENUM('active', 'inactive') DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
                FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
                UNIQUE KEY unique_sku (user_id, sku),
                INDEX idx_user (user_id),
                INDEX idx_sku (sku),
                INDEX idx_category (category_id),
                INDEX idx_supplier (supplier_id),
                INDEX idx_status (status),
                INDEX idx_stock (stock)
            ) ENGINE=InnoDB",

      "CREATE TABLE stock_movements (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                product_id INT NOT NULL,
                quantity INT NOT NULL,
                type ENUM('in', 'out') NOT NULL,
                reference VARCHAR(100),
                notes TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
                INDEX idx_user (user_id),
                INDEX idx_product (product_id),
                INDEX idx_type (type),
                INDEX idx_created (created_at)
            ) ENGINE=InnoDB",

      "CREATE TABLE activity_log (
                id INT PRIMARY KEY AUTO_INCREMENT,
                item_type VARCHAR(50) NOT NULL,
                item_name VARCHAR(200) NOT NULL,
                action VARCHAR(100) NOT NULL,
                user_id INT(11) DEFAULT NULL,
                timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_item_type (item_type),
                INDEX idx_timestamp (timestamp),
                INDEX idx_user_id (user_id)
            ) ENGINE=InnoDB",

      "CREATE TABLE user_sessions (
                id INT PRIMARY KEY AUTO_INCREMENT,
                browser_session_id VARCHAR(255) NOT NULL,
                user_id INT NOT NULL,
                user_agent TEXT,
                ip_address VARCHAR(45),
                is_active BOOLEAN DEFAULT TRUE,
                last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                INDEX idx_browser_session (browser_session_id),
                INDEX idx_user_active (user_id, is_active),
                INDEX idx_last_activity (last_activity)
            ) ENGINE=InnoDB"
    ];

    foreach ($schemas as $schema) {
      $connection->exec($schema);
    }
  }

  /**
   * Get current tenant ID from session or context
   */
  public function getCurrentTenantId()
  {
    // Try to get tenant ID from session first
    if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['tenant_id'])) {
      return $_SESSION['tenant_id'];
    }

    // Try to get from user context
    if (isset($_SESSION['user_id'])) {
      $masterConn = $this->getMasterConnection();
      $stmt = $masterConn->prepare("
                SELECT tenant_id FROM tenant_users 
                WHERE user_id = ? AND status = 'active'
            ");
      $stmt->execute([$_SESSION['user_id']]);
      $tenantId = $stmt->fetchColumn();

      if ($tenantId) {
        $_SESSION['tenant_id'] = $tenantId;
        return $tenantId;
      }
    }

    throw new Exception("No valid tenant context found");
  }

  /**
   * Close all connections
   */
  public function closeConnections()
  {
    $this->connections = [];
  }

  /**
   * Get connection for current tenant
   */
  public function getCurrentTenantConnection()
  {
    $tenantId = $this->getCurrentTenantId();
    return $this->getTenantConnection($tenantId);
  }
}
