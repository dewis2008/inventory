<?php

/**
 * Individual User Tenant Management
 * Each user gets their own isolated database for personal inventory management
 */

require_once __DIR__ . '/tenant_database.php';
require_once __DIR__ . '/database.php';

class IndividualUserTenant
{
  /**
   * Create a new user account with their own isolated database
   */
  public static function createUserWithTenant($userData)
  {
    $manager = TenantDatabaseManager::getInstance();
    $masterConn = getMasterConnection();
    $databaseName = null; // Initialize for cleanup
    $transactionActive = false;

    try {
      $masterConn->beginTransaction();
      $transactionActive = true;

      // 1. First create the user in master database to get user ID
      $hashedPassword = password_hash($userData['password'], PASSWORD_DEFAULT);

      $stmt = $masterConn->prepare("
                INSERT INTO global_users (email, password_hash, first_name, last_name, status) 
                VALUES (?, ?, ?, ?, 'active')
            ");
      $stmt->execute([
        $userData['email'],
        $hashedPassword,
        $userData['first_name'],
        $userData['last_name']
      ]);

      $globalUserId = $masterConn->lastInsertId();

      // 2. Create tenant record with user-specific database name
      $tenantName = $userData['first_name'] . " " . $userData['last_name'] . "'s Inventory";
      $databaseName = 'tenant_user_' . $globalUserId;

      $stmt = $masterConn->prepare("
                INSERT INTO tenants (name, database_name, admin_user_id, domain, plan_type, status) 
                VALUES (?, ?, ?, ?, 'individual', 'active')
            ");
      $stmt->execute([
        $tenantName,
        $databaseName,
        $globalUserId,
        null // No specific domain for individual users
      ]);

      $tenantId = $masterConn->lastInsertId();

      // 3. Set individual user configurations (do this before creating external database)
      self::createIndividualUserConfigurations($masterConn, $tenantId);

      // 7. Link user to tenant (moved before database creation)
      $stmt = $masterConn->prepare("
                INSERT INTO tenant_users (tenant_id, user_id, role, status) 
                VALUES (?, ?, 'admin', 'active')
            ");
      $stmt->execute([$tenantId, 1]); // user_id 1 will be created in tenant database

      // Commit the master database transaction before creating tenant database
      $masterConn->commit();
      $transactionActive = false;

      // 4. Create the actual database (outside transaction)
      $masterConn->exec("CREATE DATABASE `{$databaseName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

      // 5. Create schema in the new tenant database
      $tenantConn = new \PDO(
        "mysql:unix_socket=/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock;dbname={$databaseName};charset=utf8mb4",
        'root',
        '',
        [
          \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
          \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
        ]
      );

      self::createUserTenantSchema($tenantConn);

      // 6. Create the user record in their own database
      $stmt = $tenantConn->prepare("
                INSERT INTO users (username, email, password_hash, first_name, last_name, status) 
                VALUES (?, ?, ?, ?, ?, 'active')
            ");
      $stmt->execute([
        $userData['username'],
        $userData['email'],
        $hashedPassword,
        $userData['first_name'],
        $userData['last_name']
      ]);

      $tenantUserId = $tenantConn->lastInsertId();

      // Update tenant_users with correct user_id
      $masterConn->prepare("
        UPDATE tenant_users 
        SET user_id = ? 
        WHERE tenant_id = ? AND role = 'admin'
      ")->execute([$tenantUserId, $tenantId]);

      return [
        'success' => true,
        'global_user_id' => $globalUserId,
        'tenant_id' => $tenantId,
        'tenant_user_id' => $tenantUserId,
        'database_name' => $databaseName,
        'message' => 'Account created successfully with private inventory database'
      ];
    } catch (Exception $e) {
      // Only rollback if transaction is still active
      if ($transactionActive) {
        try {
          $masterConn->rollback();
        } catch (Exception $rollbackError) {
          error_log("Rollback failed: " . $rollbackError->getMessage());
        }
      }

      // Cleanup: Remove database if it was created
      if ($databaseName) {
        try {
          $masterConn->exec("DROP DATABASE IF EXISTS `{$databaseName}`");
        } catch (Exception $cleanupError) {
          error_log("Database cleanup failed: " . $cleanupError->getMessage());
        }
      }

      throw new Exception("Failed to create user account: " . $e->getMessage());
    }
  }

  /**
   * Get user's tenant information by email
   */
  public static function getUserTenant($email)
  {
    try {
      $masterConn = getMasterConnection();
      $stmt = $masterConn->prepare("
                SELECT 
                    gu.id as global_user_id,
                    gu.email,
                    gu.first_name,
                    gu.last_name,
                    t.id as tenant_id,
                    t.name as tenant_name,
                    t.database_name,
                    tu.user_id as tenant_user_id
                FROM global_users gu
                JOIN tenants t ON t.admin_user_id = gu.id
                JOIN tenant_users tu ON tu.tenant_id = t.id
                WHERE gu.email = ? AND gu.status = 'active' AND t.status = 'active'
            ");
      $stmt->execute([$email]);
      return $stmt->fetch();
    } catch (Exception $e) {
      error_log("Failed to get user tenant: " . $e->getMessage());
      return null;
    }
  }

  /**
   * Delete user account and their tenant database completely
   * WARNING: This permanently deletes all user data and cannot be undone!
   */
  public static function deleteUserAccount($email, $password = null)
  {
    // Get a fresh master connection to avoid any transaction issues
    try {
      $masterConn = new \PDO(
        "mysql:unix_socket=/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock;dbname=inventory_master;charset=utf8mb4",
        'root',
        '',
        [
          \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
          \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
          \PDO::ATTR_AUTOCOMMIT => true // Enable autocommit to avoid transaction conflicts
        ]
      );
    } catch (Exception $e) {
      throw new Exception("Failed to connect to master database: " . $e->getMessage());
    }

    $transactionActive = false;

    try {
      // 1. Verify user exists and password if provided
      $userTenant = self::getUserTenant($email);
      if (!$userTenant) {
        throw new Exception("User account not found or already inactive");
      }

      if ($password !== null) {
        // Verify password
        $stmt = $masterConn->prepare("SELECT password_hash FROM global_users WHERE email = ?");
        $stmt->execute([$email]);
        $storedHash = $stmt->fetchColumn();

        if (!$storedHash || !password_verify($password, $storedHash)) {
          throw new Exception("Invalid password provided");
        }
      }

      // Check if there's an active transaction and roll it back if necessary
      if ($masterConn->inTransaction()) {
        error_log("Rolling back existing transaction before account deletion");
        $masterConn->rollback();
      }

      // Start fresh transaction
      $masterConn->beginTransaction();
      $transactionActive = true;

      $globalUserId = $userTenant['global_user_id'];
      $tenantId = $userTenant['tenant_id'];
      $databaseName = $userTenant['database_name'];

      // 2. Remove uploaded files from tenant database (before dropping database)
      self::cleanupTenantFiles($databaseName);

      // 3. Delete tenant database
      $masterConn->exec("DROP DATABASE IF EXISTS `{$databaseName}`");

      // 4. Remove tenant configurations
      $stmt = $masterConn->prepare("DELETE FROM tenant_configurations WHERE tenant_id = ?");
      $stmt->execute([$tenantId]);

      // 5. Remove tenant users
      $stmt = $masterConn->prepare("DELETE FROM tenant_users WHERE tenant_id = ?");
      $stmt->execute([$tenantId]);

      // 6. Log the deletion BEFORE removing records
      $stmt = $masterConn->prepare("
        INSERT INTO tenant_audit_log (tenant_id, action, details, performed_by) 
        VALUES (?, 'ACCOUNT_DELETED', ?, ?)
      ");
      $stmt->execute([
        $tenantId,
        json_encode([
          'email' => $email,
          'database_name' => $databaseName,
          'deletion_time' => date('Y-m-d H:i:s')
        ]),
        $globalUserId
      ]);

      // 7. Remove global user tenant access
      $stmt = $masterConn->prepare("DELETE FROM global_user_tenant_access WHERE global_user_id = ?");
      $stmt->execute([$globalUserId]);

      // 8. Remove tenant record
      $stmt = $masterConn->prepare("DELETE FROM tenants WHERE id = ?");
      $stmt->execute([$tenantId]);

      // 9. Remove global user record
      $stmt = $masterConn->prepare("DELETE FROM global_users WHERE id = ?");
      $stmt->execute([$globalUserId]);

      // Commit transaction
      $masterConn->commit();
      $transactionActive = false;

      error_log("Account deletion completed successfully for {$email} - Database: {$databaseName}");

      return [
        'success' => true,
        'message' => 'Account and all associated data deleted successfully. Thank you for using our inventory management system.',
        'deleted_database' => $databaseName,
        'deleted_user_id' => $globalUserId,
        'deleted_email' => $email,
        'deletion_timestamp' => date('Y-m-d H:i:s')
      ];
    } catch (Exception $e) {
      // Rollback transaction if active
      if ($transactionActive && isset($masterConn) && $masterConn->inTransaction()) {
        try {
          $masterConn->rollback();
          error_log("Transaction rolled back during account deletion for {$email}");
        } catch (Exception $rollbackError) {
          error_log("Rollback failed during account deletion: " . $rollbackError->getMessage());
        }
      }

      error_log("Account deletion failed for {$email}: " . $e->getMessage());
      throw new Exception("Failed to delete account: " . $e->getMessage());
    } finally {
      // Ensure connection is closed
      if (isset($masterConn)) {
        $masterConn = null;
      }
    }
  }

  /**
   * Login user and set their tenant context
   */
  public static function loginUser($identifier, $password)
  {
    try {
      $masterConn = getMasterConnection();
      $globalUser = null;
      $userTenant = null;

      // First try to find user by email (identifier is email)
      if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
        $stmt = $masterConn->prepare("
                    SELECT id, email, password_hash, first_name, last_name 
                    FROM global_users 
                    WHERE email = ? AND status = 'active'
                ");
        $stmt->execute([$identifier]);
        $globalUser = $stmt->fetch();

        if ($globalUser) {
          $userTenant = self::getUserTenant($identifier);
        }
      } else {
        // Try to find user by username (search across all tenant databases)
        $stmt = $masterConn->prepare("
                    SELECT id, email, password_hash, first_name, last_name 
                    FROM global_users 
                    WHERE status = 'active'
                ");
        $stmt->execute();
        $globalUsers = $stmt->fetchAll();

        // Check each user's tenant database for matching username
        foreach ($globalUsers as $user) {
          $tenant = self::getUserTenant($user['email']);
          if ($tenant) {
            try {
              $tenantConn = getConnection($tenant['tenant_id']);
              $stmt = $tenantConn->prepare("SELECT * FROM users WHERE username = ? AND id = ?");
              $stmt->execute([$identifier, $tenant['tenant_user_id']]);
              $tenantUser = $stmt->fetch();

              if ($tenantUser) {
                $globalUser = $user;
                $userTenant = $tenant;
                break;
              }
            } catch (Exception $e) {
              // Skip this tenant if connection fails
              continue;
            }
          }
        }
      }

      if (!$globalUser || !password_verify($password, $globalUser['password_hash'])) {
        return ['success' => false, 'message' => 'Invalid username/email or password'];
      }

      if (!$userTenant) {
        return ['success' => false, 'message' => 'User account setup incomplete'];
      }

      // Get user record from their tenant database
      $tenantConn = getConnection($userTenant['tenant_id']);
      $stmt = $tenantConn->prepare("SELECT * FROM users WHERE id = ?");
      $stmt->execute([$userTenant['tenant_user_id']]);
      $tenantUser = $stmt->fetch();

      if (!$tenantUser) {
        return ['success' => false, 'message' => 'User data not found'];
      }

      // Set tenant context
      require_once __DIR__ . '/tenant_bootstrap.php';
      TenantBootstrap::setTenantContext($userTenant['tenant_id']);

      return [
        'success' => true,
        'user' => $tenantUser,
        'tenant_info' => $userTenant,
        'message' => 'Login successful'
      ];
    } catch (Exception $e) {
      error_log("Individual user login failed: " . $e->getMessage());
      return ['success' => false, 'message' => 'Login failed: ' . $e->getMessage()];
    }
  }

  /**
   * Create schema for individual user tenant database
   */
  private static function createUserTenantSchema($connection)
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
                INDEX idx_email (email)
            ) ENGINE=InnoDB",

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
                FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL
            ) ENGINE=InnoDB",

      "CREATE TABLE stock_movements (
                id INT PRIMARY KEY AUTO_INCREMENT,
                product_id INT NOT NULL,
                quantity INT NOT NULL,
                type ENUM('in', 'out') NOT NULL,
                reference VARCHAR(100),
                notes TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
            ) ENGINE=InnoDB",

      "CREATE TABLE activity_log (
                id INT PRIMARY KEY AUTO_INCREMENT,
                item_type VARCHAR(50) NOT NULL,
                item_name VARCHAR(200) NOT NULL,
                action VARCHAR(100) NOT NULL,
                timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP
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
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB"
    ];

    foreach ($schemas as $schema) {
      $connection->exec($schema);
    }
  }

  /**
   * Create configurations for individual user
   */
  private static function createIndividualUserConfigurations($masterConn, $tenantId)
  {
    $configs = [
      ['max_users', '1', 'integer'],
      ['max_products', '10000', 'integer'],
      ['max_categories', '1000', 'integer'],
      ['max_suppliers', '1000', 'integer'],
      ['storage_limit_mb', '1000', 'integer'],
      ['backup_enabled', 'true', 'boolean'],
      ['api_access_enabled', 'true', 'boolean']
    ];

    $stmt = $masterConn->prepare("
            INSERT INTO tenant_configurations (tenant_id, config_key, config_value, data_type) 
            VALUES (?, ?, ?, ?)
        ");

    foreach ($configs as $config) {
      $stmt->execute([$tenantId, $config[0], $config[1], $config[2]]);
    }
  }

  /**
   * Clean up uploaded files from tenant database before deletion
   */
  private static function cleanupTenantFiles($databaseName)
  {
    try {
      // Connect to tenant database to get file paths
      $tenantConn = new \PDO(
        "mysql:unix_socket=/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock;dbname={$databaseName};charset=utf8mb4",
        'root',
        '',
        [
          \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
          \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
          \PDO::ATTR_TIMEOUT => 5 // Add timeout to prevent hanging
        ]
      );

      $uploadPaths = [];

      // Get category images
      $stmt = $tenantConn->query("SELECT image FROM categories WHERE image IS NOT NULL");
      while ($row = $stmt->fetch()) {
        $uploadPaths[] = $row['image'];
      }

      // Get product images
      $stmt = $tenantConn->query("SELECT image FROM products WHERE image IS NOT NULL");
      while ($row = $stmt->fetch()) {
        $uploadPaths[] = $row['image'];
      }

      // Get supplier logos (if table exists)
      try {
        $stmt = $tenantConn->query("SELECT image FROM suppliers WHERE image IS NOT NULL");
        while ($row = $stmt->fetch()) {
          $uploadPaths[] = $row['image'];
        }
      } catch (Exception $e) {
        // Suppliers table might not exist, continue
      }

      // Close connection explicitly
      $tenantConn = null;

      // Delete physical files
      foreach ($uploadPaths as $path) {
        if (!empty($path)) {
          $fullPath = __DIR__ . '/../public/uploads/' . $path;
          if (file_exists($fullPath)) {
            unlink($fullPath);
            error_log("Deleted file: {$fullPath}");
          }
        }
      }
    } catch (Exception $e) {
      error_log("Error cleaning up tenant files for database {$databaseName}: " . $e->getMessage());
      // Don't fail the entire deletion process if file cleanup fails
    }
  }
}
