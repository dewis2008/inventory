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
    $conn = self::getConnection();
    $browserSessionId = self::getBrowserSessionId();
    $userId = $user['id'];
    $keys = self::getSessionKeys();

    try {
      // Check if user already has an active session for this browser
      $stmt = $conn->prepare("
        SELECT id FROM user_sessions 
        WHERE browser_session_id = ? AND user_id = ? AND is_active = 1
      ");
      $stmt->execute([$browserSessionId, $userId]);

      if (!$stmt->fetch()) {
        // Insert new session record
        $stmt = $conn->prepare("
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
        $stmt = $conn->prepare("
          UPDATE user_sessions 
          SET last_activity = CURRENT_TIMESTAMP 
          WHERE browser_session_id = ? AND user_id = ? AND is_active = 1
        ");
        $stmt->execute([$browserSessionId, $userId]);
      }

      // Set as current session
      $_SESSION[$keys['current']] = $userId;

      // Note: Tenant context should already be set by the login process
      // We don't override it here to preserve the user's actual tenant

      // Update legacy session variables for backward compatibility
      self::setLegacySessionVars($user);

      return $browserSessionId . '_' . $userId;
    } catch (Exception $e) {
      error_log("MultiSessionManager::createUserSession error: " . $e->getMessage());
      // Fallback to old method if database fails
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
      $conn = self::getConnection();
      $browserSessionId = self::getBrowserSessionId();

      // Check if the user session exists for this browser
      $stmt = $conn->prepare("
        SELECT u.id, u.username, u.email, u.first_name, u.last_name
        FROM user_sessions us
        JOIN users u ON us.user_id = u.id
        WHERE us.browser_session_id = ? AND us.user_id = ? AND us.is_active = 1
      ");
      $stmt->execute([$browserSessionId, $userId]);
      $user = $stmt->fetch(\PDO::FETCH_ASSOC);

      if (!$user) {
        return false;
      }

      // Update last activity for this session
      $stmt = $conn->prepare("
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
      $conn = self::getConnection();
      $browserSessionId = self::getBrowserSessionId();

      // Deactivate session in database
      $stmt = $conn->prepare("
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
      $conn = self::getConnection();
      $browserSessionId = self::getBrowserSessionId();

      // Deactivate all sessions for this browser
      $stmt = $conn->prepare("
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
      $conn = self::getConnection();
      $browserSessionId = self::getBrowserSessionId();

      $stmt = $conn->prepare("
        SELECT u.id, u.username, u.email, u.first_name, u.last_name
        FROM user_sessions us
        JOIN users u ON us.user_id = u.id
        WHERE us.browser_session_id = ? AND us.user_id = ? AND us.is_active = 1
      ");
      $stmt->execute([$browserSessionId, $userId]);
      $user = $stmt->fetch(\PDO::FETCH_ASSOC);

      if ($user) {
        // Update last activity
        $stmt = $conn->prepare("
          UPDATE user_sessions 
          SET last_activity = CURRENT_TIMESTAMP 
          WHERE browser_session_id = ? AND user_id = ? AND is_active = 1
        ");
        $stmt->execute([$browserSessionId, $userId]);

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
          'username' => $sessionData['username'],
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

    if (!isset($_SESSION[$keys['current']])) {
      return false;
    }

    $userId = $_SESSION[$keys['current']];

    try {
      $conn = self::getConnection();
      $browserSessionId = self::getBrowserSessionId();

      $stmt = $conn->prepare("
        SELECT COUNT(*) 
        FROM user_sessions us
        WHERE us.browser_session_id = ? AND us.user_id = ? AND us.is_active = 1
      ");
      $stmt->execute([$browserSessionId, $userId]);

      $isLoggedIn = $stmt->fetchColumn() > 0;

      // If user is logged in but tenant context is missing, try to restore it
      if ($isLoggedIn && !isset($_SESSION['tenant_id'])) {
        self::restoreTenantContext($userId);
      }

      return $isLoggedIn;
    } catch (Exception $e) {
      error_log("MultiSessionManager::isLoggedIn error: " . $e->getMessage());

      // Fallback to legacy session check
      $isLoggedIn = isset($_SESSION[$keys['sessions']][$userId]) &&
        $_SESSION[$keys['sessions']][$userId]['logged_in'] === true;

      // Try to restore tenant context for legacy sessions too
      if ($isLoggedIn && !isset($_SESSION['tenant_id'])) {
        self::restoreTenantContext($userId);
      }

      return $isLoggedIn;
    }
  }

  /**
   * Get all active sessions
   */
  public static function getActiveSessions()
  {
    self::initialize();

    try {
      $conn = self::getConnection();
      $browserSessionId = self::getBrowserSessionId();

      $stmt = $conn->prepare("
        SELECT us.user_id, u.username, u.first_name, u.last_name, u.email, us.created_at as login_time
        FROM user_sessions us
        JOIN users u ON us.user_id = u.id
        WHERE us.browser_session_id = ? AND us.is_active = 1
        ORDER BY us.last_activity DESC
      ");
      $stmt->execute([$browserSessionId]);

      $sessions = [];
      while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
        $sessions[] = [
          'user_id' => $row['user_id'],
          'username' => $row['username'],
          'full_name' => $row['first_name'] . ' ' . $row['last_name'],
          'email' => $row['email'],
          'login_time' => strtotime($row['login_time'])
        ];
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
      // Get user's email to look up their tenant
      $conn = self::getConnection();
      $stmt = $conn->prepare("SELECT email FROM users WHERE id = ?");
      $stmt->execute([$userId]);
      $user = $stmt->fetch(\PDO::FETCH_ASSOC);

      if ($user && $user['email']) {
        // Use IndividualUserTenant to get tenant info
        require_once __DIR__ . '/../../config/individual_user_tenant.php';
        $userTenant = \IndividualUserTenant::getUserTenant($user['email']);

        if ($userTenant) {
          // Restore tenant context
          require_once __DIR__ . '/../../config/tenant_bootstrap.php';
          \TenantBootstrap::setTenantContext($userTenant['tenant_id']);
          return true;
        }
      }
    } catch (Exception $e) {
      error_log("Failed to restore tenant context for user {$userId}: " . $e->getMessage());
    }
    return false;
  }
}
