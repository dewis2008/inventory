<?php

/**
 * Secure Connection Manager with Database User Isolation
 * Creates separate database users per tenant for maximum isolation
 */

class SecureConnectionManager
{
  private static $instance = null;
  private $connections = [];
  private $masterConnection = null;
  private $config;

  private function __construct()
  {
    $this->config = [
      'host' => 'localhost',
      'socket' => '/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock',
      'charset' => 'utf8mb4',
      'database' => 'testas',
      'master_user' => 'root',
      'master_pass' => '',
      'tenant_user_prefix' => 'tenant_user_',
      'max_connections_per_tenant' => 5,
      'connection_timeout' => 30,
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
   * Get master database connection
   */
  private function getMasterConnection()
  {
    if ($this->masterConnection === null) {
      $dsn = "mysql:unix_socket={$this->config['socket']};dbname={$this->config['database']};charset={$this->config['charset']}";

      $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => $this->config['connection_timeout'],
        PDO::ATTR_PERSISTENT => false,
      ];

      $this->masterConnection = new PDO(
        $dsn,
        $this->config['master_user'],
        $this->config['master_pass'],
        $options
      );

      // Set secure session variables
      $this->masterConnection->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO'");
      $this->masterConnection->exec("SET SESSION innodb_lock_wait_timeout = 10");
    }

    return $this->masterConnection;
  }

  /**
   * Create database user for tenant
   */
  public function createTenantDatabaseUser($tenantId, $password = null)
  {
    $masterConn = $this->getMasterConnection();
    $username = $this->config['tenant_user_prefix'] . $tenantId;

    if ($password === null) {
      $password = $this->generateSecurePassword();
    }

    try {
      $masterConn->beginTransaction();

      // Create user
      $stmt = $masterConn->prepare("CREATE USER ?@'localhost' IDENTIFIED BY ?");
      $stmt->execute([$username, $password]);

      // Grant specific permissions only to tenant's data
      $this->grantTenantPermissions($masterConn, $username, $tenantId);

      // Store encrypted credentials
      $this->storeTenantCredentials($tenantId, $username, $password);

      $masterConn->commit();

      return [
        'success' => true,
        'username' => $username,
        'message' => 'Tenant database user created successfully'
      ];
    } catch (Exception $e) {
      $masterConn->rollback();
      throw new Exception("Failed to create tenant database user: " . $e->getMessage());
    }
  }

  /**
   * Grant tenant-specific permissions
   */
  private function grantTenantPermissions($connection, $username, $tenantId)
  {
    // Create tenant-specific view if not exists
    $this->createTenantView($connection, $tenantId);

    $statements = [
      // Grant SELECT, INSERT, UPDATE, DELETE on tenant's data only
      "GRANT SELECT, INSERT, UPDATE, DELETE ON {$this->config['database']}.tenant_{$tenantId}_products TO '{$username}'@'localhost'",
      "GRANT SELECT, INSERT, UPDATE, DELETE ON {$this->config['database']}.tenant_{$tenantId}_categories TO '{$username}'@'localhost'",
      "GRANT SELECT, INSERT, UPDATE, DELETE ON {$this->config['database']}.tenant_{$tenantId}_suppliers TO '{$username}'@'localhost'",
      "GRANT SELECT, INSERT, UPDATE, DELETE ON {$this->config['database']}.tenant_{$tenantId}_stock_movements TO '{$username}'@'localhost'",
      "GRANT INSERT ON {$this->config['database']}.activity_log TO '{$username}'@'localhost'",

      // Grant EXECUTE on tenant-specific procedures
      "GRANT EXECUTE ON FUNCTION {$this->config['database']}.validate_tenant_access TO '{$username}'@'localhost'",

      // Flush privileges
      "FLUSH PRIVILEGES"
    ];

    foreach ($statements as $sql) {
      try {
        $connection->exec($sql);
      } catch (Exception $e) {
        error_log("Permission grant failed: " . $sql . " - " . $e->getMessage());
        // Continue with other grants
      }
    }
  }

  /**
   * Create tenant-specific database views
   */
  private function createTenantView($connection, $tenantId)
  {
    $views = [
      "tenant_{$tenantId}_products" => "
                CREATE OR REPLACE VIEW tenant_{$tenantId}_products AS
                SELECT * FROM products WHERE user_id IN (
                    SELECT user_id FROM tenant_users 
                    WHERE tenant_id = {$tenantId} AND status = 'active'
                )
            ",
      "tenant_{$tenantId}_categories" => "
                CREATE OR REPLACE VIEW tenant_{$tenantId}_categories AS
                SELECT * FROM categories WHERE user_id IN (
                    SELECT user_id FROM tenant_users 
                    WHERE tenant_id = {$tenantId} AND status = 'active'
                )
            ",
      "tenant_{$tenantId}_suppliers" => "
                CREATE OR REPLACE VIEW tenant_{$tenantId}_suppliers AS
                SELECT * FROM suppliers WHERE user_id IN (
                    SELECT user_id FROM tenant_users 
                    WHERE tenant_id = {$tenantId} AND status = 'active'
                )
            ",
      "tenant_{$tenantId}_stock_movements" => "
                CREATE OR REPLACE VIEW tenant_{$tenantId}_stock_movements AS
                SELECT * FROM stock_movements WHERE user_id IN (
                    SELECT user_id FROM tenant_users 
                    WHERE tenant_id = {$tenantId} AND status = 'active'
                )
            "
    ];

    foreach ($views as $viewName => $sql) {
      try {
        $connection->exec($sql);
      } catch (Exception $e) {
        error_log("View creation failed for {$viewName}: " . $e->getMessage());
      }
    }
  }

  /**
   * Store tenant database credentials securely
   */
  private function storeTenantCredentials($tenantId, $username, $password)
  {
    $masterConn = $this->getMasterConnection();

    // Encrypt password
    $encryptedPassword = $this->encryptPassword($password);

    $sql = "INSERT INTO tenant_db_credentials (tenant_id, username, encrypted_password, created_at)
                VALUES (?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE
                username = VALUES(username),
                encrypted_password = VALUES(encrypted_password),
                updated_at = NOW()";

    $stmt = $masterConn->prepare($sql);
    $stmt->execute([$tenantId, $username, $encryptedPassword]);
  }

  /**
   * Get tenant database connection using tenant-specific user
   */
  public function getTenantConnection($tenantId)
  {
    $connectionKey = "tenant_{$tenantId}";

    // Check if connection exists and is still alive
    if (isset($this->connections[$connectionKey])) {
      try {
        // Test connection
        $this->connections[$connectionKey]->query("SELECT 1");
        return $this->connections[$connectionKey];
      } catch (Exception $e) {
        // Connection is dead, remove it
        unset($this->connections[$connectionKey]);
      }
    }

    // Check connection pool limit
    $tenantConnections = array_filter(
      array_keys($this->connections),
      function ($key) use ($tenantId) {
        return strpos($key, "tenant_{$tenantId}_") === 0;
      }
    );

    if (count($tenantConnections) >= $this->config['max_connections_per_tenant']) {
      throw new Exception("Maximum connections exceeded for tenant {$tenantId}");
    }

    // Get tenant credentials
    $credentials = $this->getTenantCredentials($tenantId);
    if (!$credentials) {
      throw new Exception("No database credentials found for tenant {$tenantId}");
    }

    // Create new connection
    $dsn = "mysql:unix_socket={$this->config['socket']};dbname={$this->config['database']};charset={$this->config['charset']}";

    $options = [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES => false,
      PDO::ATTR_TIMEOUT => $this->config['connection_timeout'],
      PDO::ATTR_PERSISTENT => false,
    ];

    try {
      $connection = new PDO($dsn, $credentials['username'], $credentials['password'], $options);

      // Set tenant context
      $connection->exec("SET @current_tenant_id = {$tenantId}");

      // Set security parameters
      $connection->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO'");
      $connection->exec("SET SESSION max_execution_time = 30000"); // 30 seconds
      $connection->exec("SET SESSION innodb_lock_wait_timeout = 10");

      // Store connection with unique key
      $uniqueKey = $connectionKey . "_" . uniqid();
      $this->connections[$uniqueKey] = $connection;

      return $connection;
    } catch (Exception $e) {
      throw new Exception("Failed to connect with tenant credentials: " . $e->getMessage());
    }
  }

  /**
   * Get tenant database credentials
   */
  private function getTenantCredentials($tenantId)
  {
    $masterConn = $this->getMasterConnection();

    $sql = "SELECT username, encrypted_password FROM tenant_db_credentials WHERE tenant_id = ?";
    $stmt = $masterConn->prepare($sql);
    $stmt->execute([$tenantId]);

    $result = $stmt->fetch();
    if (!$result) {
      return null;
    }

    return [
      'username' => $result['username'],
      'password' => $this->decryptPassword($result['encrypted_password'])
    ];
  }

  /**
   * Revoke tenant database access
   */
  public function revokeTenantAccess($tenantId)
  {
    $masterConn = $this->getMasterConnection();
    $username = $this->config['tenant_user_prefix'] . $tenantId;

    try {
      $masterConn->beginTransaction();

      // Drop user
      $stmt = $masterConn->prepare("DROP USER IF EXISTS ?@'localhost'");
      $stmt->execute([$username]);

      // Drop tenant views
      $this->dropTenantViews($masterConn, $tenantId);

      // Remove credentials
      $stmt = $masterConn->prepare("DELETE FROM tenant_db_credentials WHERE tenant_id = ?");
      $stmt->execute([$tenantId]);

      // Close any existing connections
      $this->closeTenantConnections($tenantId);

      $masterConn->commit();

      return true;
    } catch (Exception $e) {
      $masterConn->rollback();
      throw new Exception("Failed to revoke tenant access: " . $e->getMessage());
    }
  }

  /**
   * Drop tenant-specific views
   */
  private function dropTenantViews($connection, $tenantId)
  {
    $views = [
      "tenant_{$tenantId}_products",
      "tenant_{$tenantId}_categories",
      "tenant_{$tenantId}_suppliers",
      "tenant_{$tenantId}_stock_movements"
    ];

    foreach ($views as $view) {
      try {
        $connection->exec("DROP VIEW IF EXISTS {$view}");
      } catch (Exception $e) {
        error_log("Failed to drop view {$view}: " . $e->getMessage());
      }
    }
  }

  /**
   * Close tenant connections
   */
  private function closeTenantConnections($tenantId)
  {
    $prefix = "tenant_{$tenantId}_";

    foreach ($this->connections as $key => $connection) {
      if (strpos($key, $prefix) === 0) {
        unset($this->connections[$key]);
      }
    }
  }

  /**
   * Generate secure password
   */
  private function generateSecurePassword($length = 32)
  {
    $chars = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789!@#$%^&*';
    $password = '';

    for ($i = 0; $i < $length; $i++) {
      $password .= $chars[random_int(0, strlen($chars) - 1)];
    }

    return $password;
  }

  /**
   * Encrypt password for storage
   */
  private function encryptPassword($password)
  {
    $key = hash('sha256', 'inventory_tenant_key_' . $_SERVER['HTTP_HOST'] ?? 'localhost');
    $iv = random_bytes(16);
    $encrypted = openssl_encrypt($password, 'AES-256-CBC', $key, 0, $iv);
    return base64_encode($iv . $encrypted);
  }

  /**
   * Decrypt password from storage
   */
  private function decryptPassword($encryptedPassword)
  {
    $key = hash('sha256', 'inventory_tenant_key_' . $_SERVER['HTTP_HOST'] ?? 'localhost');
    $data = base64_decode($encryptedPassword);
    $iv = substr($data, 0, 16);
    $encrypted = substr($data, 16);
    return openssl_decrypt($encrypted, 'AES-256-CBC', $key, 0, $iv);
  }

  /**
   * Create table for storing tenant credentials
   */
  public function createCredentialsTable()
  {
    $masterConn = $this->getMasterConnection();

    $sql = "
        CREATE TABLE IF NOT EXISTS tenant_db_credentials (
            id INT PRIMARY KEY AUTO_INCREMENT,
            tenant_id INT NOT NULL UNIQUE,
            username VARCHAR(100) NOT NULL,
            encrypted_password TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            INDEX idx_tenant_id (tenant_id)
        ) ENGINE=InnoDB
        ";

    $masterConn->exec($sql);
  }

  /**
   * Get connection statistics
   */
  public function getConnectionStats()
  {
    $stats = [
      'total_connections' => count($this->connections),
      'tenant_connections' => [],
      'connection_details' => []
    ];

    foreach ($this->connections as $key => $connection) {
      if (strpos($key, 'tenant_') === 0) {
        $tenantId = explode('_', $key)[1];

        if (!isset($stats['tenant_connections'][$tenantId])) {
          $stats['tenant_connections'][$tenantId] = 0;
        }
        $stats['tenant_connections'][$tenantId]++;

        $stats['connection_details'][] = [
          'key' => $key,
          'tenant_id' => $tenantId,
          'active' => $this->isConnectionActive($connection)
        ];
      }
    }

    return $stats;
  }

  /**
   * Check if connection is active
   */
  private function isConnectionActive($connection)
  {
    try {
      $connection->query("SELECT 1");
      return true;
    } catch (Exception $e) {
      return false;
    }
  }

  /**
   * Close all connections
   */
  public function closeAllConnections()
  {
    $this->connections = [];
    $this->masterConnection = null;
  }

  /**
   * Rotate tenant password
   */
  public function rotateTenantPassword($tenantId)
  {
    $newPassword = $this->generateSecurePassword();
    $username = $this->config['tenant_user_prefix'] . $tenantId;

    $masterConn = $this->getMasterConnection();

    try {
      $masterConn->beginTransaction();

      // Update user password
      $stmt = $masterConn->prepare("ALTER USER ?@'localhost' IDENTIFIED BY ?");
      $stmt->execute([$username, $newPassword]);

      // Update stored credentials
      $this->storeTenantCredentials($tenantId, $username, $newPassword);

      // Close existing connections to force re-authentication
      $this->closeTenantConnections($tenantId);

      $masterConn->commit();

      return [
        'success' => true,
        'message' => 'Password rotated successfully'
      ];
    } catch (Exception $e) {
      $masterConn->rollback();
      throw new Exception("Failed to rotate password: " . $e->getMessage());
    }
  }
}

/**
 * Helper function to get secure connection manager
 */
function getSecureConnectionManager()
{
  return SecureConnectionManager::getInstance();
}
