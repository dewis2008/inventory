<?php

namespace App\Helpers;

use Exception;

require_once __DIR__ . '/../../config/security.php';

/**
 * Rate Limiter for Login Attempts
 * Prevents brute force attacks by limiting login attempts per IP/email
 * Uses SecurityConfig for all rate limiting settings
 */
class RateLimiter
{
  private static $conn = null;

  // Get rate limiting configuration from SecurityConfig
  private static function getMaxAttemptsPerIp()
  {
    return \SecurityConfig::MAX_LOGIN_ATTEMPTS_PER_IP;
  }

  private static function getMaxAttemptsPerIdentifier()
  {
    return \SecurityConfig::MAX_LOGIN_ATTEMPTS_PER_EMAIL;
  }

  private static function getRateLimitWindow()
  {
    return \SecurityConfig::RATE_LIMIT_WINDOW_MINUTES * 60; // Convert minutes to seconds
  }

  private static function getLockoutDuration()
  {
    return \SecurityConfig::ACCOUNT_LOCKOUT_MINUTES * 60; // Convert minutes to seconds
  }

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
      require_once __DIR__ . '/../../config/database.php';
      self::$conn = getMasterConnection(); // Use master for rate limiting
    }
    return self::$conn;
  }

  /**
   * Check if login attempt is allowed
   */
  public static function isLoginAllowed($identifier, $ipAddress)
  {
    $conn = self::getConnection();

    try {
      $currentTime = date('Y-m-d H:i:s');
      $windowStart = date('Y-m-d H:i:s', strtotime('-' . self::getRateLimitWindow() . ' seconds'));

      // Check IP-based rate limiting
      $stmt = $conn->prepare("
                SELECT COUNT(*) as attempt_count, MIN(attempt_time) as earliest_attempt
                FROM login_attempts
                WHERE ip_address = ? AND attempt_time > ? AND success = 0
            ");
      $stmt->execute([$ipAddress, $windowStart]);
      $result = $stmt->fetch();
      $ipAttempts = $result ? $result['attempt_count'] : 0;

      if ($ipAttempts >= self::getMaxAttemptsPerIp()) {
        // Calculate remaining time based on earliest failed attempt
        $earliestAttemptTime = strtotime($result['earliest_attempt']);
        $unlockTime = $earliestAttemptTime + self::getRateLimitWindow();
        $remainingSeconds = max(0, $unlockTime - time());

        // Format the remaining time in a user-friendly way
        $timeMessage = self::formatRemainingTime($remainingSeconds);

        return [
          'allowed' => false,
          'reason' => 'ip_limit',
          'message' => "Too many failed login attempts from this IP address. Please try again in {$timeMessage}.",
          'retry_after' => $remainingSeconds
        ];
      }

      // Check identifier-based rate limiting
      $stmt = $conn->prepare("
                SELECT COUNT(*) as attempt_count, MIN(attempt_time) as earliest_attempt
                FROM login_attempts
                WHERE identifier = ? AND attempt_time > ? AND success = 0
            ");
      $stmt->execute([$identifier, $windowStart]);
      $result = $stmt->fetch();
      $identifierAttempts = $result ? $result['attempt_count'] : 0;

      if ($identifierAttempts >= self::getMaxAttemptsPerIdentifier()) {
        // Calculate remaining time based on earliest failed attempt
        $earliestAttemptTime = strtotime($result['earliest_attempt']);
        $unlockTime = $earliestAttemptTime + self::getRateLimitWindow();
        $remainingSeconds = max(0, $unlockTime - time());

        // Format the remaining time in a user-friendly way
        $timeMessage = self::formatRemainingTime($remainingSeconds);

        return [
          'allowed' => false,
          'reason' => 'identifier_limit',
          'message' => "Too many failed login attempts for this account. Please try again in {$timeMessage}.",
          'retry_after' => $remainingSeconds
        ];
      }

      // Check if account is locked out
      $stmt = $conn->prepare("
                SELECT locked_until 
                FROM account_lockouts 
                WHERE email = ? AND locked_until > ?
            ");
      $stmt->execute([$identifier, time()]);
      $lockout = $stmt->fetch();

      if ($lockout) {
        $remainingSeconds = $lockout['locked_until'] - time();
        $timeMessage = self::formatRemainingTime($remainingSeconds);

        return [
          'allowed' => false,
          'reason' => 'account_locked',
          'message' => "Account is temporarily locked due to too many failed login attempts. Please try again in {$timeMessage}.",
          'retry_after' => $remainingSeconds
        ];
      }

      return ['allowed' => true];
    } catch (Exception $e) {
      error_log("Rate limiter error: " . $e->getMessage());
      // If rate limiting fails, allow the login attempt but log the error
      return ['allowed' => true];
    }
  }

  /**
   * Record a login attempt
   */
  public static function recordLoginAttempt($identifier, $ipAddress, $success, $userAgent = null)
  {
    $conn = self::getConnection();

    try {
      // Record the attempt (without user_agent column)
      $stmt = $conn->prepare("
                INSERT INTO login_attempts (identifier, ip_address, success, attempt_time)
                VALUES (?, ?, ?, NOW())
            ");
      $stmt->execute([
        $identifier,
        $ipAddress,
        $success ? 1 : 0
      ]);

      // If login failed, check if we should lock the account
      if (!$success) {
        self::checkAccountLockout($identifier);
      }

      // Clean up old records periodically
      if (rand(1, 100) === 1) { // 1% chance to clean up
        self::cleanupOldRecords();
      }
    } catch (Exception $e) {
      error_log("Failed to record login attempt: " . $e->getMessage());
    }
  }

  /**
   * Check if account should be locked out
   */
  private static function checkAccountLockout($identifier)
  {
    $conn = self::getConnection();
    $currentTime = time();
    $windowStart = date('Y-m-d H:i:s', strtotime('-' . self::getRateLimitWindow() . ' seconds'));

    // Count failed attempts in the window
    $stmt = $conn->prepare("
            SELECT COUNT(*) 
            FROM login_attempts 
            WHERE identifier = ? AND attempt_time > ? AND success = 0
        ");
    $stmt->execute([$identifier, $windowStart]);
    $failedAttempts = $stmt->fetchColumn();

    // Lock account if too many failed attempts
    if ($failedAttempts >= self::getMaxAttemptsPerIdentifier()) {
      $lockUntil = $currentTime + self::getLockoutDuration();

      $stmt = $conn->prepare("
                INSERT INTO account_lockouts (email, locked_until, failed_attempts)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE
                locked_until = VALUES(locked_until),
                failed_attempts = VALUES(failed_attempts),
                locked_at = CURRENT_TIMESTAMP
            ");
      $stmt->execute([$identifier, $lockUntil, $failedAttempts]);
    }
  }

  /**
   * Get remaining lockout time for an identifier
   */
  public static function getLockoutInfo($identifier)
  {
    $conn = self::getConnection();
    $currentTime = time();

    try {
      $stmt = $conn->prepare("
                SELECT locked_until, failed_attempts
                FROM account_lockouts 
                WHERE email = ? AND locked_until > ?
            ");
      $stmt->execute([$identifier, $currentTime]);
      $lockout = $stmt->fetch();

      if ($lockout) {
        return [
          'locked' => true,
          'remaining_time' => $lockout['locked_until'] - $currentTime,
          'failed_attempts' => $lockout['failed_attempts']
        ];
      }

      return ['locked' => false];
    } catch (Exception $e) {
      error_log("Failed to get lockout info: " . $e->getMessage());
      return ['locked' => false];
    }
  }

  /**
   * Clear lockout for an identifier (after successful login)
   */
  public static function clearLockout($identifier)
  {
    $conn = self::getConnection();

    try {
      $stmt = $conn->prepare("DELETE FROM account_lockouts WHERE email = ?");
      $stmt->execute([$identifier]);
    } catch (Exception $e) {
      error_log("Failed to clear lockout: " . $e->getMessage());
    }
  }

  /**
   * Clean up old records
   */
  private static function cleanupOldRecords()
  {
    $conn = self::getConnection();
    $cutoff = date('Y-m-d H:i:s', strtotime('-' . (self::getRateLimitWindow() * 2) . ' seconds'));

    try {
      // Clean up old login attempts
      $stmt = $conn->prepare("DELETE FROM login_attempts WHERE attempt_time < ?");
      $stmt->execute([$cutoff]);

      // Clean up expired lockouts
      $stmt = $conn->prepare("DELETE FROM account_lockouts WHERE locked_until < ?");
      $stmt->execute([time()]);
    } catch (Exception $e) {
      error_log("Failed to cleanup old rate limit records: " . $e->getMessage());
    }
  }



  /**
   * Format remaining time in a user-friendly way
   */
  private static function formatRemainingTime($seconds)
  {
    if ($seconds < 60) {
      return $seconds . ' second' . ($seconds != 1 ? 's' : '');
    } elseif ($seconds < 3600) {
      $minutes = ceil($seconds / 60);
      return $minutes . ' minute' . ($minutes != 1 ? 's' : '');
    } else {
      $hours = ceil($seconds / 3600);
      return $hours . ' hour' . ($hours != 1 ? 's' : '');
    }
  }

  /**
   * Get rate limiting statistics (for admin monitoring)
   */
  public static function getStatistics()
  {
    $conn = self::getConnection();

    try {
      $stats = [];

      // Count recent attempts
      $windowStart = date('Y-m-d H:i:s', strtotime('-' . self::getRateLimitWindow() . ' seconds'));
      $stmt = $conn->prepare("
                SELECT 
                    COUNT(*) as total_attempts,
                    SUM(success) as successful_attempts,
                    COUNT(DISTINCT ip_address) as unique_ips,
                    COUNT(DISTINCT identifier) as unique_identifiers
                FROM login_attempts 
                WHERE attempt_time > ?
            ");
      $stmt->execute([$windowStart]);
      $stats['recent_attempts'] = $stmt->fetch();

      // Count current lockouts
      $stmt = $conn->prepare("
                SELECT COUNT(*) as locked_accounts 
                FROM account_lockouts 
                WHERE locked_until > ?
            ");
      $stmt->execute([time()]);
      $stats['locked_accounts'] = $stmt->fetchColumn();

      return $stats;
    } catch (Exception $e) {
      error_log("Failed to get rate limiting statistics: " . $e->getMessage());
      return [];
    }
  }
}
