<?php

namespace App\Helpers;

use Exception;

class MultiSessionManager
{
  private static $conn = null;
  private static $cookieName = 'inventory_browser_id';

  /**
   * Set database connection
   */
  public static function setConnection($connection)
  {
    self::$conn = $connection;
  }

  /**
   * Get database connection
   */
  private static function getConnection()
  {
    if (self::$conn === null) {
      // Get connection from global scope if not set
      global $conn;
      if (isset($conn)) {
        self::$conn = $conn;
      } else {
        require_once __DIR__ . '/../../config/database.php';
        self::$conn = getConnection();
      }
    }
    return self::$conn;
  }

  /**
   * Get browser session ID (unique per browser, not shared)
   */
  private static function getBrowserSessionId()
  {
    // Check if we have a browser ID in cookies
    if (isset($_COOKIE[self::$cookieName]) && !empty($_COOKIE[self::$cookieName])) {
      return $_COOKIE[self::$cookieName];
    }

    // Create a new browser-specific ID using multiple factors
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
    $timestamp = time();
    $randomBytes = bin2hex(random_bytes(16));

    // Create a unique fingerprint
    $fingerprint = hash('sha256', $userAgent . $ipAddress . $timestamp . $randomBytes);
    $browserSessionId = 'browser_' . substr($fingerprint, 0, 32) . '_' . $timestamp;

    // Store in cookie (expires in 30 days)
    setcookie(
      self::$cookieName,
      $browserSessionId,
      time() + (30 * 24 * 60 * 60), // 30 days
      '/', // Available for entire domain
      '', // Domain
      false, // Secure (set to true if using HTTPS)
      true  // HttpOnly
    );

    // Also store in current request for immediate use
    $_COOKIE[self::$cookieName] = $browserSessionId;

    return $browserSessionId;
  }

  /**
   * Get browser-specific session keys
   */
  private static function getSessionKeys()
  {
    $browserSessionId = self::getBrowserSessionId();
    $prefix = 'browser_' . substr(hash('md5', $browserSessionId), 0, 8) . '_';

    return [
      'current' => $prefix . 'current_session_id',
      'sessions' => $prefix . 'multi_sessions',
      'list' => $prefix . 'active_sessions'
    ];
  }

  /**
   * Initialize multi-session support
   */
  public static function initialize()
  {
    $keys = self::getSessionKeys();

    if (!isset($_SESSION[$keys['sessions']])) {
      $_SESSION[$keys['sessions']] = [];
    }

    if (!isset($_SESSION[$keys['list']])) {
      $_SESSION[$keys['list']] = [];
    }

    // If no current session but we have active sessions, set the first one as current
    if (!isset($_SESSION[$keys['current']]) && !empty($_SESSION[$keys['list']])) {
      $_SESSION[$keys['current']] = $_SESSION[$keys['list']][0]['user_id'];
    }
  }

  /**
   * Create a new user session
   */
  public static function createUserSession($user)
  {
    self::initialize();
    $userId = $user['id'];
    $keys = self::getSessionKeys();

    // Always set legacy session variables first for immediate compatibility
    self::setLegacySessionVars($user);
    $_SESSION[$keys['current']] = $userId;

    // Ensure tenant context is maintained
    if (!isset($_SESSION['tenant_id'])) {
      self::restoreTenantContext($userId);
    }

    try {
      // Use master connection for user_sessions table
      require_once __DIR__ . '/../../config/database.php';
      $masterConn = getMasterConnection();
      $browserSessionId = self::getBrowserSessionId();

      // Check if user already has an active session for this browser
      $stmt = $masterConn->prepare("
        SELECT id FROM user_sessions 
        WHERE browser_session_id = ? AND user_id = ? AND is_active = 1
      ");
      $stmt->execute([$browserSessionId, $userId]);

      if (!$stmt->fetch()) {
        // Insert new session record
        $stmt = $masterConn->prepare("
          INSERT INTO user_sessions 
          (browser_session_id, user_id, user_agent, ip_address) 
          VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
          $browserSessionId,
          $userId,
          $_SERVER['HTTP_USER_AGENT'] ?? '',
          $_SERVER['REMOTE_ADDR'] ?? ''
        ]);
      } else {
        // Update last activity for existing session
        $stmt = $masterConn->prepare("
          UPDATE user_sessions 
          SET last_activity = CURRENT_TIMESTAMP 
          WHERE browser_session_id = ? AND user_id = ? AND is_active = 1
        ");
        $stmt->execute([$browserSessionId, $userId]);
      }

      return $browserSessionId . '_' . $userId;
    } catch (Exception $e) {
      error_log("MultiSessionManager::createUserSession error: " . $e->getMessage());
      // Don't fail if database operations fail - legacy session is already set
      return self::createUserSessionFallback($user);
    }
  }

  /**
   * Switch to a different user session
   */
  public static function switchToSession($userId)
  {
    self::initialize();
    $keys = self::getSessionKeys();

    try {
      // Check session in master database and get user from tenant database
      require_once __DIR__ . '/../../config/database.php';
      $masterConn = getMasterConnection();
      $browserSessionId = self::getBrowserSessionId();

      // Check if the user session exists for this browser in master database
      $stmt = $masterConn->prepare("
          SELECT us.user_id
          FROM user_sessions us
          WHERE us.browser_session_id = ? AND us.user_id = ? AND us.is_active = 1
        ");
      $stmt->execute([$browserSessionId, $userId]);
      $sessionExists = $stmt->fetch(\PDO::FETCH_ASSOC);
      if (!$sessionExists) {
        return false;
      }

      // Get user data from tenant database
      $conn = self::getConnection();
      $stmt = $conn->prepare("
        SELECT id, username, email, first_name, last_name
        FROM users
        WHERE id = ?
      ");
      $stmt->execute([$userId]);
      $user = $stmt->fetch(\PDO::FETCH_ASSOC);

      if (!$user) {
        return false;
      }

      // Update last activity for this session in master database
      $stmt = $masterConn->prepare("
        UPDATE user_sessions 
        SET last_activity = CURRENT_TIMESTAMP 
        WHERE browser_session_id = ? AND user_id = ? AND is_active = 1
      ");
      $stmt->execute([$browserSessionId, $userId]);

      // Switch to new session
      $_SESSION[$keys['current']] = $userId;

      // Set legacy session variables for backward compatibility
      self::setLegacySessionVars($user);

      return true;
    } catch (Exception $e) {
      error_log("MultiSessionManager::switchToSession error: " . $e->getMessage());

      // Fallback to old method
      if (!isset($_SESSION[$keys['sessions']][$userId])) {
        return false;
      }

      $_SESSION[$keys['current']] = $userId;
      $sessionData = $_SESSION[$keys['sessions']][$userId];
      self::setLegacySessionVars($sessionData);

      return true;
    }
  }

  /**
   * Remove a user session
   */
  public static function removeUserSession($userId)
  {
    self::initialize();
    $keys = self::getSessionKeys();

    try {
      // Use a fresh master connection for session management to avoid conflicts
      $masterConn = new \PDO(
        "mysql:unix_socket=/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock;dbname=inventory_master;charset=utf8mb4",
        'root',
        '',
        [
          \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
          \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
          \PDO::ATTR_AUTOCOMMIT => true
        ]
      );

      $browserSessionId = self::getBrowserSessionId();

      // Deactivate session in database
      $stmt = $masterConn->prepare("
        UPDATE user_sessions 
        SET is_active = 0 
        WHERE browser_session_id = ? AND user_id = ?
      ");
      $stmt->execute([$browserSessionId, $userId]);
    } catch (Exception $e) {
      error_log("MultiSessionManager::removeUserSession error: " . $e->getMessage());
    }

    // Remove from legacy sessions data
    if (isset($_SESSION[$keys['sessions']][$userId])) {
      unset($_SESSION[$keys['sessions']][$userId]);
    }

    // Remove from active sessions list
    $sessionIndex = self::findSessionInList($userId);
    if ($sessionIndex !== false) {
      array_splice($_SESSION[$keys['list']], $sessionIndex, 1);
    }

    // If this was the current session, switch to another or clear
    if (isset($_SESSION[$keys['current']]) && $_SESSION[$keys['current']] == $userId) {
      $activeSessions = self::getActiveSessions();
      if (!empty($activeSessions)) {
        // Switch to the first available session
        self::switchToSession($activeSessions[0]['user_id']);
      } else {
        // No more sessions, clear everything
        self::clearAllSessions();
      }
    }
  }

  /**
   * Clear all sessions
   */
  public static function clearAllSessions()
  {
    $keys = self::getSessionKeys();

    try {
      // Use a fresh master connection for session management to avoid conflicts
      $masterConn = new \PDO(
        "mysql:unix_socket=/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock;dbname=inventory_master;charset=utf8mb4",
        'root',
        '',
        [
          \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
          \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
          \PDO::ATTR_AUTOCOMMIT => true
        ]
      );

      $browserSessionId = self::getBrowserSessionId();

      // Deactivate all sessions for this browser
      $stmt = $masterConn->prepare("
        UPDATE user_sessions 
        SET is_active = 0 
        WHERE browser_session_id = ?
      ");
      $stmt->execute([$browserSessionId]);
    } catch (Exception $e) {
      error_log("MultiSessionManager::clearAllSessions error: " . $e->getMessage());
    }

    unset($_SESSION[$keys['sessions']]);
    unset($_SESSION[$keys['list']]);
    unset($_SESSION[$keys['current']]);

    // Clear legacy session variables
    self::clearLegacySessionVars();

    // Clear the browser cookie
    self::clearBrowserCookie();
  }

  /**
   * Clear the browser cookie
   */
  private static function clearBrowserCookie()
  {
    if (isset($_COOKIE[self::$cookieName])) {
      setcookie(
        self::$cookieName,
        '',
        time() - 3600, // Expire in the past
        '/',
        '',
        false,
        true
      );
      unset($_COOKIE[self::$cookieName]);
    }
  }

  /**
   * Get current user session data
   */
  public static function getCurrentUser()
  {
    self::initialize();
    $keys = self::getSessionKeys();

    if (!isset($_SESSION[$keys['current']])) {
      return null;
    }

    $userId = $_SESSION[$keys['current']];

    try {
      // First check if we have a valid session in master database
      require_once __DIR__ . '/../../config/database.php';
      $masterConn = getMasterConnection();
      $browserSessionId = self::getBrowserSessionId();

      $stmt = $masterConn->prepare("
        SELECT us.user_id, us.is_active
        FROM user_sessions us
        WHERE us.browser_session_id = ? AND us.user_id = ? AND us.is_active = 1
      ");
      $stmt->execute([$browserSessionId, $userId]);
      $sessionExists = $stmt->fetch(\PDO::FETCH_ASSOC);

      if (!$sessionExists) {
        return null;
      }

      // Update last activity in master database
      $stmt = $masterConn->prepare("
        UPDATE user_sessions 
        SET last_activity = CURRENT_TIMESTAMP 
        WHERE browser_session_id = ? AND user_id = ? AND is_active = 1
      ");
      $stmt->execute([$browserSessionId, $userId]);

      // Get user data from tenant database
      $conn = self::getConnection();
      $stmt = $conn->prepare("
        SELECT id, username, email, first_name, last_name
        FROM users
        WHERE id = ?
      ");
      $stmt->execute([$userId]);
      $user = $stmt->fetch(\PDO::FETCH_ASSOC);

      if ($user) {
        return $user;
      }

      return null;
    } catch (Exception $e) {
      error_log("MultiSessionManager::getCurrentUser error: " . $e->getMessage());

      // Fallback to legacy session data
      if (isset($_SESSION[$keys['sessions']][$userId])) {
        $sessionData = $_SESSION[$keys['sessions']][$userId];
        return [
          'id' => $sessionData['user_id'],
          'username' => $sessionData['username'] ?? $sessionData['email'],
          'email' => $sessionData['email'],
          'first_name' => $sessionData['first_name'],
          'last_name' => $sessionData['last_name']
        ];
      }

      return null;
    }
  }

  /**
   * Check if user is logged in
   */
  public static function isLoggedIn()
  {
    self::initialize();
    $keys = self::getSessionKeys();

    // First check legacy session variables for immediate fallback
    $legacyLoggedIn = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true && isset($_SESSION['user_id']);

    if (!isset($_SESSION[$keys['current']])) {
      return $legacyLoggedIn;
    }

    $userId = $_SESSION[$keys['current']];

    try {
      // Check sessions in the master database
      require_once __DIR__ . '/../../config/database.php';
      $masterConn = getMasterConnection();
      $browserSessionId = self::getBrowserSessionId();

      $stmt = $masterConn->prepare("
        SELECT COUNT(*) 
        FROM user_sessions us
        WHERE us.browser_session_id = ? AND us.user_id = ? AND us.is_active = 1
      ");
      $stmt->execute([$browserSessionId, $userId]);

      $isLoggedIn = $stmt->fetchColumn() > 0;

      // If database check fails but legacy session is valid, prefer legacy
      if (!$isLoggedIn && $legacyLoggedIn) {
        return true;
      }

      // If user is logged in but tenant context is missing, try to restore it ONCE
      if ($isLoggedIn && !isset($_SESSION['tenant_id']) && !isset($_SESSION['_tenant_restoration_attempted'])) {
        $_SESSION['_tenant_restoration_attempted'] = true; // Prevent infinite loops
        self::restoreTenantContext($userId);
        unset($_SESSION['_tenant_restoration_attempted']); // Clear flag after attempt
      }

      return $isLoggedIn;
    } catch (Exception $e) {
      error_log("MultiSessionManager::isLoggedIn error: " . $e->getMessage());

      // Fallback to legacy session check with more comprehensive validation
      $legacyCheck = $legacyLoggedIn || (
        isset($_SESSION[$keys['sessions']][$userId]) &&
        $_SESSION[$keys['sessions']][$userId]['logged_in'] === true
      );

      // Try to restore tenant context for legacy sessions too (but only once)
      if ($legacyCheck && !isset($_SESSION['tenant_id']) && !isset($_SESSION['_tenant_restoration_attempted'])) {
        $_SESSION['_tenant_restoration_attempted'] = true; // Prevent infinite loops
        self::restoreTenantContext($userId);
        unset($_SESSION['_tenant_restoration_attempted']); // Clear flag after attempt
      }

      return $legacyCheck;
    }
  }

  /**
   * Get all active sessions
   */
  public static function getActiveSessions()
  {
    self::initialize();

    try {
      // Get active sessions from master database
      require_once __DIR__ . '/../../config/database.php';
      $masterConn = getMasterConnection();
      $browserSessionId = self::getBrowserSessionId();

      $stmt = $masterConn->prepare("
        SELECT us.user_id, us.created_at as login_time
        FROM user_sessions us
        WHERE us.browser_session_id = ? AND us.is_active = 1
        ORDER BY us.last_activity DESC
      ");
      $stmt->execute([$browserSessionId]);

      $sessions = [];
      $tenantConn = self::getConnection();

      while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
        // Get user details from tenant database
        $userStmt = $tenantConn->prepare("
          SELECT username, first_name, last_name, email 
          FROM users 
          WHERE id = ?
        ");
        $userStmt->execute([$row['user_id']]);
        $userRow = $userStmt->fetch(\PDO::FETCH_ASSOC);

        if ($userRow) {
          $sessions[] = [
            'user_id' => $row['user_id'],
            'username' => $userRow['username'],
            'full_name' => $userRow['first_name'] . ' ' . $userRow['last_name'],
            'email' => $userRow['email'],
            'login_time' => strtotime($row['login_time'])
          ];
        }
      }

      return $sessions;
    } catch (Exception $e) {
      error_log("MultiSessionManager::getActiveSessions error: " . $e->getMessage());
      $keys = self::getSessionKeys();
      return $_SESSION[$keys['list']] ?? [];
    }
  }

  /**
   * Fallback method using old session storage
   */
  private static function createUserSessionFallback($user)
  {
    $keys = self::getSessionKeys();
    $userId = $user['id'];
    $sessionId = self::generateSessionId($userId);

    // Store user session data in PHP session as fallback
    $_SESSION[$keys['sessions']][$userId] = [
      'session_id' => $sessionId,
      'user_id' => $user['id'],
      'username' => $user['username'],
      'email' => $user['email'],
      'first_name' => $user['first_name'],
      'last_name' => $user['last_name'],
      'logged_in' => true,
      'login_time' => time(),
      'last_activity' => time()
    ];

    // Add to active sessions list if not already present
    $existingIndex = self::findSessionInList($userId);
    if ($existingIndex === false) {
      $_SESSION[$keys['list']][] = [
        'user_id' => $userId,
        'username' => $user['username'],
        'full_name' => $user['first_name'] . ' ' . $user['last_name'],
        'email' => $user['email'],
        'login_time' => time()
      ];
    }

    $_SESSION[$keys['current']] = $userId;
    self::setLegacySessionVars($user);

    return $sessionId;
  }

  /**
   * Get current session user ID
   */
  public static function getCurrentUserId()
  {
    $keys = self::getSessionKeys();
    return $_SESSION[$keys['current']] ?? null;
  }

  /**
   * Check if a user has an active session
   */
  public static function hasActiveSession($userId)
  {
    self::initialize();
    $keys = self::getSessionKeys();
    return isset($_SESSION[$keys['sessions']][$userId]);
  }

  /**
   * Get session count
   */
  public static function getSessionCount()
  {
    self::initialize();
    $keys = self::getSessionKeys();
    return count($_SESSION[$keys['list']]);
  }

  /**
   * Helper method to generate session ID
   */
  private static function generateSessionId($userId)
  {
    return 'session_' . $userId . '_' . time() . '_' . bin2hex(random_bytes(8));
  }

  /**
   * Helper method to find session in list
   */
  private static function findSessionInList($userId)
  {
    $keys = self::getSessionKeys();
    foreach ($_SESSION[$keys['list']] as $index => $session) {
      if ($session['user_id'] == $userId) {
        return $index;
      }
    }
    return false;
  }

  /**
   * Set legacy session variables for backward compatibility
   */
  private static function setLegacySessionVars($user)
  {
    $_SESSION['user_id'] = $user['user_id'] ?? $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['last_name'] = $user['last_name'];
    $_SESSION['logged_in'] = true;
  }

  /**
   * Clear legacy session variables
   */
  private static function clearLegacySessionVars()
  {
    unset($_SESSION['user_id']);
    unset($_SESSION['username']);
    unset($_SESSION['email']);
    unset($_SESSION['first_name']);
    unset($_SESSION['last_name']);
    unset($_SESSION['logged_in']);
  }

  /**
   * Restore tenant context for logged-in user
   */
  private static function restoreTenantContext($userId)
  {
    try {
      // For individual user tenant system, we need to find which tenant this user belongs to
      // by checking the global_users and tenants tables in the master database
      require_once __DIR__ . '/../../config/database.php';
      $masterConn = getMasterConnection();

      // Find the user's tenant by looking up their tenant_users relationship
      $stmt = $masterConn->prepare("
        SELECT 
          t.id as tenant_id,
          t.name as tenant_name,
          t.database_name,
          gu.email
        FROM tenant_users tu
        JOIN tenants t ON tu.tenant_id = t.id  
        JOIN global_users gu ON t.admin_user_id = gu.id
        WHERE tu.user_id = ? AND tu.status = 'active' AND t.status = 'active'
        LIMIT 1
      ");
      $stmt->execute([$userId]);
      $tenantInfo = $stmt->fetch(\PDO::FETCH_ASSOC);

      if ($tenantInfo) {
        // Restore tenant context using the bootstrap
        require_once __DIR__ . '/../../config/tenant_bootstrap.php';
        $success = \TenantBootstrap::setTenantContext($tenantInfo['tenant_id']);

        if ($success) {
          error_log("Successfully restored tenant context for user {$userId} to tenant {$tenantInfo['tenant_id']}");
          return true;
        } else {
          error_log("Failed to set tenant context for user {$userId} to tenant {$tenantInfo['tenant_id']}");
        }
      } else {
        error_log("No tenant found for user ID: {$userId}");
      }
    } catch (Exception $e) {
      error_log("Failed to restore tenant context for user {$userId}: " . $e->getMessage());
    }
    return false;
  }
}
