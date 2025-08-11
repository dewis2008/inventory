<?php

namespace App\Helpers;

use Exception;

/**
 * Rate Limiter for Login Attempts
 * Prevents brute force attacks by limiting login attempts per IP/email
 */
class RateLimiter
{
  private static $conn = null;

  // Rate limiting configuration
  private const MAX_ATTEMPTS_PER_IP = 10; // Max attempts per IP per window
  private const MAX_ATTEMPTS_PER_EMAIL = 5; // Max attempts per email per window
  private const RATE_LIMIT_WINDOW = 900; // 15 minutes in seconds
  private const LOCKOUT_DURATION = 1800; // 30 minutes in seconds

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
  public static function isLoginAllowed($email, $ipAddress)
  {
    $conn = self::getConnection();

    try {
      // Create table if it doesn't exist
      self::createRateLimitTable();

      $currentTime = time();
      $windowStart = $currentTime - self::RATE_LIMIT_WINDOW;

      // Check IP-based rate limiting
      $stmt = $conn->prepare("
                SELECT COUNT(*) 
                FROM login_attempts 
                WHERE ip_address = ? AND attempt_time > ? AND success = 0
            ");
      $stmt->execute([$ipAddress, $windowStart]);
      $ipAttempts = $stmt->fetchColumn();

      if ($ipAttempts >= self::MAX_ATTEMPTS_PER_IP) {
        return [
          'allowed' => false,
          'reason' => 'ip_limit',
          'message' => 'Too many failed login attempts from this IP address. Please try again later.',
          'retry_after' => self::RATE_LIMIT_WINDOW
        ];
      }

      // Check email-based rate limiting
      $stmt = $conn->prepare("
                SELECT COUNT(*) 
                FROM login_attempts 
                WHERE email = ? AND attempt_time > ? AND success = 0
            ");
      $stmt->execute([$email, $windowStart]);
      $emailAttempts = $stmt->fetchColumn();

      if ($emailAttempts >= self::MAX_ATTEMPTS_PER_EMAIL) {
        return [
          'allowed' => false,
          'reason' => 'email_limit',
          'message' => 'Too many failed login attempts for this account. Please try again later.',
          'retry_after' => self::RATE_LIMIT_WINDOW
        ];
      }

      // Check if account is locked out
      $stmt = $conn->prepare("
                SELECT locked_until 
                FROM account_lockouts 
                WHERE email = ? AND locked_until > ?
            ");
      $stmt->execute([$email, $currentTime]);
      $lockout = $stmt->fetch();

      if ($lockout) {
        return [
          'allowed' => false,
          'reason' => 'account_locked',
          'message' => 'Account is temporarily locked due to too many failed login attempts.',
          'retry_after' => $lockout['locked_until'] - $currentTime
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
  public static function recordLoginAttempt($email, $ipAddress, $success, $userAgent = null)
  {
    $conn = self::getConnection();

    try {
      // Record the attempt
      $stmt = $conn->prepare("
                INSERT INTO login_attempts (email, ip_address, user_agent, success, attempt_time)
                VALUES (?, ?, ?, ?, ?)
            ");
      $stmt->execute([
        $email,
        $ipAddress,
        $userAgent ?? $_SERVER['HTTP_USER_AGENT'] ?? '',
        $success ? 1 : 0,
        time()
      ]);

      // If login failed, check if we should lock the account
      if (!$success) {
        self::checkAccountLockout($email);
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
  private static function checkAccountLockout($email)
  {
    $conn = self::getConnection();
    $currentTime = time();
    $windowStart = $currentTime - self::RATE_LIMIT_WINDOW;

    // Count failed attempts in the window
    $stmt = $conn->prepare("
            SELECT COUNT(*) 
            FROM login_attempts 
            WHERE email = ? AND attempt_time > ? AND success = 0
        ");
    $stmt->execute([$email, $windowStart]);
    $failedAttempts = $stmt->fetchColumn();

    // Lock account if too many failed attempts
    if ($failedAttempts >= self::MAX_ATTEMPTS_PER_EMAIL) {
      $lockUntil = $currentTime + self::LOCKOUT_DURATION;

      $stmt = $conn->prepare("
                INSERT INTO account_lockouts (email, locked_until, failed_attempts)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE
                locked_until = VALUES(locked_until),
                failed_attempts = VALUES(failed_attempts),
                locked_at = CURRENT_TIMESTAMP
            ");
      $stmt->execute([$email, $lockUntil, $failedAttempts]);
    }
  }

  /**
   * Get remaining lockout time for an email
   */
  public static function getLockoutInfo($email)
  {
    $conn = self::getConnection();
    $currentTime = time();

    try {
      $stmt = $conn->prepare("
                SELECT locked_until, failed_attempts
                FROM account_lockouts 
                WHERE email = ? AND locked_until > ?
            ");
      $stmt->execute([$email, $currentTime]);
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
   * Clear lockout for an email (after successful login)
   */
  public static function clearLockout($email)
  {
    $conn = self::getConnection();

    try {
      $stmt = $conn->prepare("DELETE FROM account_lockouts WHERE email = ?");
      $stmt->execute([$email]);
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
    $cutoff = time() - (self::RATE_LIMIT_WINDOW * 2); // Keep records for 2x the window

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
   * Create rate limiting tables
   */
  private static function createRateLimitTable()
  {
    $conn = self::getConnection();

    try {
      // Create login attempts table
      $conn->exec("
                CREATE TABLE IF NOT EXISTS login_attempts (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    email VARCHAR(255) NOT NULL,
                    ip_address VARCHAR(45) NOT NULL,
                    user_agent TEXT,
                    success TINYINT(1) NOT NULL DEFAULT 0,
                    attempt_time INT NOT NULL,
                    INDEX idx_email_time (email, attempt_time),
                    INDEX idx_ip_time (ip_address, attempt_time),
                    INDEX idx_attempt_time (attempt_time)
                ) ENGINE=InnoDB
            ");

      // Create account lockouts table
      $conn->exec("
                CREATE TABLE IF NOT EXISTS account_lockouts (
                    email VARCHAR(255) PRIMARY KEY,
                    locked_until INT NOT NULL,
                    failed_attempts INT NOT NULL,
                    locked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_locked_until (locked_until)
                ) ENGINE=InnoDB
            ");
    } catch (Exception $e) {
      error_log("Failed to create rate limit tables: " . $e->getMessage());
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
      $windowStart = time() - self::RATE_LIMIT_WINDOW;
      $stmt = $conn->prepare("
                SELECT 
                    COUNT(*) as total_attempts,
                    SUM(success) as successful_attempts,
                    COUNT(DISTINCT ip_address) as unique_ips,
                    COUNT(DISTINCT email) as unique_emails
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
