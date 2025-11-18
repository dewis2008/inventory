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
   * 
   * @param array $userData User data including username, email, password, first_name, last_name
   *                        Optional: oauth_provider, oauth_id for OAuth registrations
   */
  public function createUser($userData)
  {
    $masterConn = $this->getMasterConnection();
    $databaseName = null;

    try {
      $masterConn->beginTransaction();

      // Hash password (generate random for OAuth users)
      $password = $userData['password'] ?? bin2hex(random_bytes(32));
      $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

      // Prepare OAuth data
      $oauthProviders = null;
      $oauthGoogleId = null;
      $oauthFacebookId = null;

      if (isset($userData['oauth_provider']) && isset($userData['oauth_id'])) {
        $provider = $userData['oauth_provider'];
        $providerId = $userData['oauth_id'];

        // Store provider info as JSON
        $oauthProviders = json_encode([
          [
            'provider' => $provider,
            'provider_id' => $providerId,
            'linked_at' => date('Y-m-d H:i:s')
          ]
        ]);

        // Set appropriate OAuth ID field
        if ($provider === 'google') {
          $oauthGoogleId = $providerId;
        } elseif ($provider === 'facebook') {
          $oauthFacebookId = $providerId;
        }
      }

      // Generate verification token
      $verificationToken = bin2hex(random_bytes(32));
      $verificationExpiry = date('Y-m-d H:i:s', strtotime('+24 hours'));

      // For OAuth users, email is automatically verified
      $emailVerified = isset($userData['oauth_provider']) ? 1 : 0;

      // Create user record in master database (note: phone, avatar, timezone, language, theme, two_factor_secret will use default NULL values)
      $stmt = $masterConn->prepare("
        INSERT INTO users (username, email, password_hash, first_name, last_name, database_name, status, oauth_providers, oauth_google_id, oauth_facebook_id, email_verified, verification_token, verification_token_expires_at, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, 'active', ?, ?, ?, ?, ?, ?, NOW())
      ");

      // Generate unique database name
      $databaseName = 'user_' . uniqid() . '_db';

      $stmt->execute([
        $userData['username'],
        $userData['email'],
        $hashedPassword,
        $userData['first_name'],
        $userData['last_name'],
        $databaseName,
        $oauthProviders,
        $oauthGoogleId,
        $oauthFacebookId,
        $emailVerified,
        $emailVerified ? null : $verificationToken,
        $emailVerified ? null : $verificationExpiry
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
        'verification_token' => $emailVerified ? null : $verificationToken,
        'email_verified' => $emailVerified,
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
        SELECT id, username, email, password_hash, first_name, last_name, database_name, created_at, email_verified 
        FROM users 
        WHERE (email = ? OR username = ?) AND status = 'active'
      ");
      $stmt->execute([$identifier, $identifier]);
      $user = $stmt->fetch();

      // Check if user exists
      if (!$user) {
        return ['success' => false, 'message' => 'Invalid username or email'];
      }

      // Check if password is correct
      if (!password_verify($password, $user['password_hash'])) {
        return ['success' => false, 'message' => 'Invalid password'];
      }

      // Check if email is verified
      if (!$user['email_verified']) {
        return ['success' => false, 'message' => 'Please verify your email address before logging in. Check your inbox for the verification link.', 'email_not_verified' => true];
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
   * Link OAuth provider to existing user account
   * 
   * @param int $userId User ID
   * @param string $provider OAuth provider name (google, facebook)
   * @param string $providerId OAuth provider user ID
   * @return array Result with success status
   */
  public function linkOAuthProvider($userId, $provider, $providerId)
  {
    try {
      $masterConn = $this->getMasterConnection();

      // Get current OAuth providers
      $stmt = $masterConn->prepare("SELECT oauth_providers, oauth_google_id, oauth_facebook_id FROM users WHERE id = ?");
      $stmt->execute([$userId]);
      $user = $stmt->fetch();

      if (!$user) {
        throw new Exception("User not found");
      }

      // Parse existing providers
      $providers = $user['oauth_providers'] ? json_decode($user['oauth_providers'], true) : [];

      // Check if provider is already linked
      foreach ($providers as $existingProvider) {
        if ($existingProvider['provider'] === $provider) {
          // Already linked, just return success
          return ['success' => true, 'message' => 'Provider already linked'];
        }
      }

      // Add new provider
      $providers[] = [
        'provider' => $provider,
        'provider_id' => $providerId,
        'linked_at' => date('Y-m-d H:i:s')
      ];

      $oauthProvidersJson = json_encode($providers);

      // Update OAuth fields
      if ($provider === 'google') {
        $stmt = $masterConn->prepare("UPDATE users SET oauth_providers = ?, oauth_google_id = ? WHERE id = ?");
        $stmt->execute([$oauthProvidersJson, $providerId, $userId]);
      } elseif ($provider === 'facebook') {
        $stmt = $masterConn->prepare("UPDATE users SET oauth_providers = ?, oauth_facebook_id = ? WHERE id = ?");
        $stmt->execute([$oauthProvidersJson, $providerId, $userId]);
      }

      return ['success' => true, 'message' => 'OAuth provider linked successfully'];
    } catch (Exception $e) {
      throw new Exception("Failed to link OAuth provider: " . $e->getMessage());
    }
  }

  /**
   * Find user by OAuth provider ID
   * 
   * @param string $provider OAuth provider name (google, facebook)
   * @param string $providerId OAuth provider user ID
   * @return array|null User data or null if not found
   */
  public function findUserByOAuthId($provider, $providerId)
  {
    try {
      $masterConn = $this->getMasterConnection();

      if ($provider === 'google') {
        $stmt = $masterConn->prepare("
          SELECT id, username, email, first_name, last_name, database_name, created_at
          FROM users 
          WHERE oauth_google_id = ? AND status = 'active'
        ");
      } elseif ($provider === 'facebook') {
        $stmt = $masterConn->prepare("
          SELECT id, username, email, first_name, last_name, database_name, created_at
          FROM users 
          WHERE oauth_facebook_id = ? AND status = 'active'
        ");
      } else {
        return null;
      }

      $stmt->execute([$providerId]);
      $user = $stmt->fetch();

      return $user ?: null;
    } catch (Exception $e) {
      error_log("Error finding user by OAuth ID: " . $e->getMessage());
      return null;
    }
  }

  /**
   * Delete user account and their database
   */
  public function deleteUser($email)
  {
    $masterConn = $this->getMasterConnection();

    try {
      // Get user information
      $stmt = $masterConn->prepare("SELECT id, database_name FROM users WHERE email = ? AND status = 'active'");
      $stmt->execute([$email]);
      $user = $stmt->fetch();

      if (!$user) {
        throw new Exception("User not found");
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
        name VARCHAR(50) NOT NULL,
        description TEXT,
        image VARCHAR(255),
        status ENUM('active', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_name (name)
      ) ENGINE=InnoDB",

      "CREATE TABLE suppliers (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(50) NOT NULL,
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
        name VARCHAR(50) NOT NULL,
        sku VARCHAR(16) UNIQUE NOT NULL,
        description TEXT,
        short_description VARCHAR(500),
        price DECIMAL(10,2) DEFAULT 0.00,
        stock INT DEFAULT 0,
        category_id INT,
        supplier_id INT,
        brand VARCHAR(100) DEFAULT NULL,
        image VARCHAR(255),
        status ENUM('active', 'inactive') DEFAULT 'active',
        sale_price DECIMAL(10,2) DEFAULT NULL,
        sale_date_from DATE DEFAULT NULL,
        sale_date_to DATE DEFAULT NULL,
        low_stock_amount INT DEFAULT NULL,
        product_type VARCHAR(20) DEFAULT 'simple',
        catalog_visibility VARCHAR(20) DEFAULT 'visible',
        featured TINYINT(1) DEFAULT 0,
        virtual TINYINT(1) DEFAULT 0,
        tax_status VARCHAR(20) DEFAULT 'taxable',
        tax_class VARCHAR(50) DEFAULT NULL,
        weight DECIMAL(10,2) DEFAULT NULL,
        length DECIMAL(10,2) DEFAULT NULL,
        width DECIMAL(10,2) DEFAULT NULL,
        height DECIMAL(10,2) DEFAULT NULL,
        shipping_class VARCHAR(50) DEFAULT NULL,
        purchase_note VARCHAR(500) DEFAULT NULL,
        tags TEXT DEFAULT NULL,
        reviews_allowed TINYINT(1) DEFAULT 1,
        sold_individually TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
        FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
        INDEX idx_sku (sku),
        INDEX idx_category (category_id),
        INDEX idx_supplier (supplier_id),
        INDEX idx_brand (brand),
        INDEX idx_featured (featured),
        INDEX idx_product_type (product_type)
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
      ) ENGINE=InnoDB",

      "CREATE TABLE woocommerce_apis (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        store_url VARCHAR(255) NOT NULL,
        consumer_key VARCHAR(255) NOT NULL,
        consumer_secret VARCHAR(255) NOT NULL,
        app_username VARCHAR(191) NULL,
        app_password VARCHAR(255) NULL,
        is_active BOOLEAN DEFAULT 1,
        user_id INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_api (name, user_id)
      ) ENGINE=InnoDB",

      "CREATE TABLE settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) NOT NULL,
        setting_value TEXT,
        data_type ENUM('string', 'number', 'boolean', 'json') DEFAULT 'string',
        user_id INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_setting (setting_key, user_id)
      ) ENGINE=InnoDB"
    ];

    foreach ($schemas as $schema) {
      $connection->exec($schema);
    }
  }

  /**
   * Verify email using verification token
   * 
   * @param string $token Verification token
   * @return array Result with success status
   */
  public function verifyEmail($token)
  {
    try {
      $masterConn = $this->getMasterConnection();

      // Find user with this token
      $stmt = $masterConn->prepare("
        SELECT id, email, email_verified, verification_token_expires_at 
        FROM users 
        WHERE verification_token = ? AND status = 'active'
      ");
      $stmt->execute([$token]);
      $user = $stmt->fetch();

      if (!$user) {
        return ['success' => false, 'message' => 'Invalid verification token'];
      }

      // Check if already verified
      if ($user['email_verified']) {
        return ['success' => true, 'message' => 'Email already verified', 'already_verified' => true];
      }

      // Check if token has expired
      if (strtotime($user['verification_token_expires_at']) < time()) {
        return ['success' => false, 'message' => 'Verification token has expired. Please request a new verification email.', 'expired' => true];
      }

      // Update user - mark as verified and clear token
      $stmt = $masterConn->prepare("
        UPDATE users 
        SET email_verified = 1, 
            verification_token = NULL, 
            verification_token_expires_at = NULL 
        WHERE id = ?
      ");
      $stmt->execute([$user['id']]);

      return [
        'success' => true,
        'message' => 'Email verified successfully! You can now log in.',
        'user_email' => $user['email']
      ];
    } catch (Exception $e) {
      error_log("Email verification error: " . $e->getMessage());
      return ['success' => false, 'message' => 'Email verification failed'];
    }
  }

  /**
   * Resend verification email
   * 
   * @param string $email User email
   * @return array Result with success status and new token
   */
  public function resendVerificationEmail($email)
  {
    try {
      $masterConn = $this->getMasterConnection();

      // Find user
      $stmt = $masterConn->prepare("
        SELECT id, email_verified, first_name, last_name 
        FROM users 
        WHERE email = ? AND status = 'active'
      ");
      $stmt->execute([$email]);
      $user = $stmt->fetch();

      if (!$user) {
        return ['success' => false, 'message' => 'No account found with this email address'];
      }

      // Check if already verified
      if ($user['email_verified']) {
        return ['success' => false, 'message' => 'Email address is already verified'];
      }

      // Generate new verification token
      $verificationToken = bin2hex(random_bytes(32));
      $verificationExpiry = date('Y-m-d H:i:s', strtotime('+24 hours'));

      // Update user with new token
      $stmt = $masterConn->prepare("
        UPDATE users 
        SET verification_token = ?, 
            verification_token_expires_at = ? 
        WHERE id = ?
      ");
      $stmt->execute([$verificationToken, $verificationExpiry, $user['id']]);

      return [
        'success' => true,
        'verification_token' => $verificationToken,
        'user_name' => trim($user['first_name'] . ' ' . $user['last_name']),
        'message' => 'Verification email sent successfully'
      ];
    } catch (Exception $e) {
      error_log("Resend verification error: " . $e->getMessage());
      return ['success' => false, 'message' => 'Failed to send verification email'];
    }
  }

  /**
   * Ensure authentication tables exist in master database
   * Creates password_reset_codes and remember_me_tokens tables if they don't exist
   */
  public function ensureAuthTablesExist()
  {
    try {
      $masterConn = $this->getMasterConnection();

      // Create password_reset_codes table
      $masterConn->exec("
        CREATE TABLE IF NOT EXISTS password_reset_codes (
          id INT PRIMARY KEY AUTO_INCREMENT,
          user_id INT NOT NULL,
          code VARCHAR(6) NOT NULL,
          expires_at DATETIME NOT NULL,
          used TINYINT DEFAULT 0,
          created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          INDEX idx_user_id (user_id),
          INDEX idx_code (code),
          INDEX idx_expires (expires_at),
          FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
      ");

      // Create remember_me_tokens table
      $masterConn->exec("
        CREATE TABLE IF NOT EXISTS remember_me_tokens (
          id INT PRIMARY KEY AUTO_INCREMENT,
          user_id INT NOT NULL,
          token VARCHAR(64) UNIQUE NOT NULL,
          expires_at DATETIME NOT NULL,
          created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          INDEX idx_user_id (user_id),
          INDEX idx_token (token),
          INDEX idx_expires (expires_at),
          FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
      ");

      return true;
    } catch (Exception $e) {
      error_log("Error creating auth tables: " . $e->getMessage());
      return false;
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
