<?php

/**
 * Database Configuration - Single Shared Database
 *
 * This file provides database connections for the application.
 * Uses a single shared database with QueryGuard to enforce user_id filtering.
 */

require_once __DIR__ . '/QueryGuard.php';
require_once __DIR__ . '/../app/bootstrap.php';

/**
 * SingleDatabaseManager - Manages single shared database for all users
 *
 * This replaces the multi-database approach with a single database
 * where user data is separated by user_id columns with WHERE clause enforcement.
 */
class SingleDatabaseManager
{
  private static $instance = null;
  private $config;
  private $sharedConnection = null;

  private function __construct()
  {
    // Allow runtime overrides via environment while keeping safe defaults for local dev
    $this->config = [
      'host' => $this->getEnv('DB_HOST', 'localhost'),
      'user' => $this->getEnv('DB_USER', 'root'),
      'pass' => $this->getEnv('DB_PASS', ''),
      'charset' => $this->getEnv('DB_CHARSET', 'utf8mb4'),
      'socket' => $this->getEnv('DB_SOCKET', '/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock'),
      'shared_db' => $this->getEnv('DB_NAME', 'inventory_shared'), // Single database for all users
    ];
  }

  // Read env values safely with defaults
  private function getEnv($key, $default = null)
  {
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
  }

  public static function getInstance()
  {
    if (self::$instance === null) {
      self::$instance = new self();
    }
    return self::$instance;
  }

  /**
   * Get shared database connection (stores all user data)
   * Returns raw PDO connection without user filtering
   * Use this only for admin operations or when creating QueryGuard connection
   */
  private function getRawConnection()
  {
    if ($this->sharedConnection !== null) {
      return $this->sharedConnection;
    }

    $dsn = "mysql:unix_socket={$this->config['socket']};dbname={$this->config['shared_db']};charset={$this->config['charset']}";

    $options = [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
      $this->sharedConnection = new PDO($dsn, $this->config['user'], $this->config['pass'], $options);
      return $this->sharedConnection;
    } catch (PDOException $e) {
      throw new Exception("Database connection failed: " . $e->getMessage());
    }
  }

  /**
   * Get user's database connection with QueryGuard protection
   * This wraps the connection to enforce user_id filtering
   *
   * @param int $userId The current user's ID
   * @return QueryGuard Protected connection that enforces WHERE clauses
   */
  public function getUserConnection($userId)
  {
    if (!$userId) {
      throw new Exception("User ID is required");
    }

    $rawConnection = $this->getRawConnection();
    return new QueryGuard($rawConnection, $userId);
  }

  /**
   * Get unprotected connection for authentication operations
   * Use this only for login, registration, and user management
   *
   * @return PDO Raw database connection
   */
  public function getMasterConnection()
  {
    return $this->getRawConnection();
  }

  /**
   * Create new user account
   *
   * @param array $userData User data including email, password, first_name, last_name
   * @return array Result with success status and user info
   */
  public function createUser($userData)
  {
    $conn = $this->getRawConnection();

    try {
      $conn->beginTransaction();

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

        $oauthProviders = json_encode([
          [
            'provider' => $provider,
            'provider_id' => $providerId,
            'linked_at' => date('Y-m-d H:i:s')
          ]
        ]);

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

      // Create user record (no database_name field needed anymore)
      $stmt = $conn->prepare("
        INSERT INTO users (email, password_hash, first_name, last_name, oauth_providers, oauth_google_id, oauth_facebook_id, email_verified, verification_token, verification_token_expires_at, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
      ");

      $stmt->execute([
        $userData['email'],
        $hashedPassword,
        $userData['first_name'],
        $userData['last_name'],
        $oauthProviders,
        $oauthGoogleId,
        $oauthFacebookId,
        $emailVerified,
        $emailVerified ? null : $verificationToken,
        $emailVerified ? null : $verificationExpiry
      ]);

      $userId = $conn->lastInsertId();

      $conn->commit();

      return [
        'success' => true,
        'user_id' => $userId,
        'verification_token' => $emailVerified ? null : $verificationToken,
        'email_verified' => $emailVerified,
        'message' => 'Account created successfully'
      ];
    } catch (Exception $e) {
      if ($conn->inTransaction()) {
        $conn->rollback();
      }

      throw new Exception("Failed to create user: " . $e->getMessage());
    }
  }

  /**
   * Login user - returns user info
   */
  public function loginUser($identifier, $password)
  {
    try {
      $conn = $this->getRawConnection();

      $stmt = $conn->prepare("
        SELECT id, email, password_hash, first_name, last_name, created_at, email_verified
        FROM users
        WHERE email = ?
      ");
      $stmt->execute([$identifier]);
      $user = $stmt->fetch();

      if (!$user) {
        return ['success' => false, 'message' => 'Invalid email or password'];
      }

      if (!password_verify($password, $user['password_hash'])) {
        return ['success' => false, 'message' => 'Invalid password'];
      }

      if (!$user['email_verified']) {
        return ['success' => false, 'message' => 'Please verify your email address before logging in. Check your inbox for the verification link.', 'email_not_verified' => true];
      }

      // Update last login
      $stmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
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
   */
  public function linkOAuthProvider($userId, $provider, $providerId)
  {
    try {
      $conn = $this->getRawConnection();

      $stmt = $conn->prepare("SELECT oauth_providers, oauth_google_id, oauth_facebook_id FROM users WHERE id = ?");
      $stmt->execute([$userId]);
      $user = $stmt->fetch();

      if (!$user) {
        throw new Exception("User not found");
      }

      $providers = $user['oauth_providers'] ? json_decode($user['oauth_providers'], true) : [];

      foreach ($providers as $existingProvider) {
        if ($existingProvider['provider'] === $provider) {
          return ['success' => true, 'message' => 'Provider already linked'];
        }
      }

      $providers[] = [
        'provider' => $provider,
        'provider_id' => $providerId,
        'linked_at' => date('Y-m-d H:i:s')
      ];

      $oauthProvidersJson = json_encode($providers);

      if ($provider === 'google') {
        $stmt = $conn->prepare("UPDATE users SET oauth_providers = ?, oauth_google_id = ? WHERE id = ?");
        $stmt->execute([$oauthProvidersJson, $providerId, $userId]);
      } elseif ($provider === 'facebook') {
        $stmt = $conn->prepare("UPDATE users SET oauth_providers = ?, oauth_facebook_id = ? WHERE id = ?");
        $stmt->execute([$oauthProvidersJson, $providerId, $userId]);
      }

      return ['success' => true, 'message' => 'OAuth provider linked successfully'];
    } catch (Exception $e) {
      throw new Exception("Failed to link OAuth provider: " . $e->getMessage());
    }
  }

  /**
   * Find user by OAuth provider ID
   */
  public function findUserByOAuthId($provider, $providerId)
  {
    try {
      $conn = $this->getRawConnection();

      if ($provider === 'google') {
        $stmt = $conn->prepare("
          SELECT id, email, first_name, last_name, created_at
          FROM users
          WHERE oauth_google_id = ?
        ");
      } elseif ($provider === 'facebook') {
        $stmt = $conn->prepare("
          SELECT id, email, first_name, last_name, created_at
          FROM users
          WHERE oauth_facebook_id = ?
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
   * Delete user account and their data
   */
  public function deleteUser($email)
  {
    $conn = $this->getRawConnection();

    try {
      $conn->beginTransaction();

      // Get user information
      $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
      $stmt->execute([$email]);
      $user = $stmt->fetch();

      if (!$user) {
        throw new Exception("User not found");
      }

      $userId = $user['id'];

      // Clean up uploaded files
      $this->cleanupUserFiles($userId);

      // Delete user data from all tables
      $tables = [
        'stock_movements',
        'products',
        'categories',
        'suppliers',
        'activity_log',
        'woocommerce_apis',
        'settings'
      ];

      foreach ($tables as $table) {
        $stmt = $conn->prepare("DELETE FROM {$table} WHERE user_id = ?");
        $stmt->execute([$userId]);
      }

      // Delete user record
      $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
      $stmt->execute([$userId]);

      $conn->commit();

      return [
        'success' => true,
        'message' => 'Account and all data deleted successfully',
        'deleted_email' => $email
      ];
    } catch (Exception $e) {
      if ($conn->inTransaction()) {
        $conn->rollback();
      }
      throw new Exception("Failed to delete account: " . $e->getMessage());
    }
  }

  /**
   * Verify email using verification token
   */
  public function verifyEmail($token)
  {
    try {
      $conn = $this->getRawConnection();

      $stmt = $conn->prepare("
        SELECT id, email, email_verified, verification_token_expires_at
        FROM users
        WHERE verification_token = ?
      ");
      $stmt->execute([$token]);
      $user = $stmt->fetch();

      if (!$user) {
        return ['success' => false, 'message' => 'Invalid verification token'];
      }

      if ($user['email_verified']) {
        return ['success' => true, 'message' => 'Email already verified', 'already_verified' => true];
      }

      if (strtotime($user['verification_token_expires_at']) < time()) {
        return ['success' => false, 'message' => 'Verification token has expired. Please request a new verification email.', 'expired' => true];
      }

      $stmt = $conn->prepare("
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
   */
  public function resendVerificationEmail($email)
  {
    try {
      $conn = $this->getRawConnection();

      $stmt = $conn->prepare("
        SELECT id, email_verified, first_name, last_name
        FROM users
        WHERE email = ?
      ");
      $stmt->execute([$email]);
      $user = $stmt->fetch();

      if (!$user) {
        return ['success' => false, 'message' => 'No account found with this email address'];
      }

      if ($user['email_verified']) {
        return ['success' => false, 'message' => 'Email address is already verified'];
      }

      $verificationToken = bin2hex(random_bytes(32));
      $verificationExpiry = date('Y-m-d H:i:s', strtotime('+24 hours'));

      $stmt = $conn->prepare("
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
   * Ensure authentication tables exist in shared database
   */
  public function ensureAuthTablesExist()
  {
    try {
      $conn = $this->getRawConnection();

      $conn->exec("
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

      $conn->exec("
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
  private function cleanupUserFiles($userId)
  {
    try {
      $conn = $this->getRawConnection();
      $uploadPaths = [];

      foreach (['categories', 'products', 'suppliers'] as $table) {
        try {
          $stmt = $conn->prepare("SELECT image FROM {$table} WHERE user_id = ? AND image IS NOT NULL");
          $stmt->execute([$userId]);
          while ($row = $stmt->fetch()) {
            $uploadPaths[] = $row['image'];
          }
        } catch (Exception $e) {
          // Continue if table doesn't exist
        }
      }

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

/**
 * Get user's database connection (requires user to be logged in)
 * Returns a QueryGuard-protected connection that enforces user_id filtering
 */
function getConnection()
{
  if (session_status() === PHP_SESSION_NONE) {
    session_start();
  }

  if (isset($_SESSION['user_id'])) {
    $manager = SingleDatabaseManager::getInstance();
    return $manager->getUserConnection($_SESSION['user_id']);
  }

  // Check if this is a public page that doesn't need user database
  $uri = $_SERVER['REQUEST_URI'] ?? '';
  $isPublicPage = (
    strpos($uri, '/login') !== false ||
    strpos($uri, '/register') !== false ||
    strpos($uri, '/account/delete') !== false ||
    strpos($uri, '/forgot-password') !== false ||
    strpos($uri, '/reset-password') !== false ||
    strpos($uri, '/verify-email') !== false ||
    strpos($uri, '/resend-verification') !== false ||
    strpos($uri, 'auth') !== false ||
    strpos($uri, 'webhook') !== false
  );

  if ($isPublicPage) {
    $manager = SingleDatabaseManager::getInstance();
    return $manager->getMasterConnection();
  }

  throw new Exception('Database connection error: User not authenticated.');
}

/**
 * Get master database connection (for user account operations)
 * Returns unprotected connection for authentication operations
 */
function getMasterConnection()
{
  $manager = SingleDatabaseManager::getInstance();
  return $manager->getMasterConnection();
}
