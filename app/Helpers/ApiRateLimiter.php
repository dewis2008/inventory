<?php

namespace App\Helpers;

use PDO;
use Exception;

/**
 * API Rate Limiter - Token Bucket Algorithm
 * Simple and reliable rate limiting without cleanup operations
 */
class ApiRateLimiter
{
  private $conn;
  private $userId;

  // Default limits: 5 requests per 60 seconds
  const DEFAULT_MAX_REQUESTS = 5;
  const DEFAULT_WINDOW_SECONDS = 60;

  public function __construct($conn, $userId)
  {
    $this->conn = $conn;
    $this->userId = $userId;
  }

  /**
   * Create api_rate_limit_buckets table if it doesn't exist
   * Uses token bucket algorithm - stores only last update time and token count
   */
  public function createTableIfNotExists()
  {
    $sql = "CREATE TABLE IF NOT EXISTS api_rate_limit_buckets (
      id INT AUTO_INCREMENT PRIMARY KEY,
      user_id INT NOT NULL,
      endpoint VARCHAR(255) NOT NULL,
      tokens FLOAT NOT NULL DEFAULT 0,
      last_update TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY unique_user_endpoint (user_id, endpoint),
      INDEX idx_user_id (user_id)
    )";

    try {
      $this->conn->exec($sql);
      return true;
    } catch (Exception $e) {
      error_log("Error creating api_rate_limit_buckets table: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Check if request is allowed under rate limit
   * Token Bucket Algorithm:
   * - Tokens regenerate over time
   * - Each request consumes 1 token
   * - If no tokens available, request is denied
   *
   * @param string $endpoint The API endpoint being accessed
   * @param int $maxRequests Maximum requests (bucket capacity)
   * @param int $windowSeconds Refill rate (seconds to fully refill)
   * @return array ['allowed' => bool, 'remaining' => int, 'reset_in' => int, 'message' => string]
   */
  public function isAllowed($endpoint, $maxRequests = self::DEFAULT_MAX_REQUESTS, $windowSeconds = self::DEFAULT_WINDOW_SECONDS)
  {
    try {
      // Ensure table exists
      $this->createTableIfNotExists();

      $currentTime = time();

      // Get current bucket state
      $sql = "SELECT tokens, UNIX_TIMESTAMP(last_update) as last_update_ts
              FROM api_rate_limit_buckets
              WHERE user_id = ? AND endpoint = ?";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$this->userId, $endpoint]);
      $bucket = $stmt->fetch(PDO::FETCH_ASSOC);

      $tokens = $maxRequests; // Start with full bucket
      $lastUpdate = $currentTime;

      if ($bucket) {
        // Calculate tokens regenerated since last update
        $lastUpdate = $bucket['last_update_ts'];
        $timePassed = $currentTime - $lastUpdate;

        // Refill rate: maxRequests tokens per windowSeconds
        $refillRate = $maxRequests / $windowSeconds; // tokens per second
        $tokensToAdd = $timePassed * $refillRate;

        // Add regenerated tokens, cap at max
        $tokens = min($maxRequests, $bucket['tokens'] + $tokensToAdd);
      }

      // Check if we have at least 1 token
      if ($tokens >= 1) {
        // Allow request - will be consumed in recordRequest()
        $remaining = floor($tokens) - 1; // -1 for this request

        return [
          'allowed' => true,
          'remaining' => max(0, $remaining),
          'reset_in' => 0,
          'message' => ''
        ];
      } else {
        // Deny request - not enough tokens
        // Calculate when we'll have 1 token
        $tokensNeeded = 1 - $tokens;
        $refillRate = $maxRequests / $windowSeconds;
        $resetIn = ceil($tokensNeeded / $refillRate);

        return [
          'allowed' => false,
          'remaining' => 0,
          'reset_in' => $resetIn,
          'message' => $this->formatRateLimitMessage($resetIn)
        ];
      }

    } catch (Exception $e) {
      error_log("API rate limiter error: " . $e->getMessage());
      // On error, allow the request but log it
      return [
        'allowed' => true,
        'remaining' => 0,
        'reset_in' => 0,
        'message' => ''
      ];
    }
  }

  /**
   * Record an API request - consumes 1 token
   */
  public function recordRequest($endpoint, $maxRequests = self::DEFAULT_MAX_REQUESTS, $windowSeconds = self::DEFAULT_WINDOW_SECONDS)
  {
    try {
      $currentTime = time();

      // Get current bucket state
      $sql = "SELECT tokens, UNIX_TIMESTAMP(last_update) as last_update_ts
              FROM api_rate_limit_buckets
              WHERE user_id = ? AND endpoint = ?";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$this->userId, $endpoint]);
      $bucket = $stmt->fetch(PDO::FETCH_ASSOC);

      $tokens = $maxRequests; // Start with full bucket
      $lastUpdate = $currentTime;

      if ($bucket) {
        // Calculate tokens regenerated since last update
        $lastUpdate = $bucket['last_update_ts'];
        $timePassed = $currentTime - $lastUpdate;

        // Refill rate: maxRequests tokens per windowSeconds
        $refillRate = $maxRequests / $windowSeconds;
        $tokensToAdd = $timePassed * $refillRate;

        // Add regenerated tokens, cap at max
        $tokens = min($maxRequests, $bucket['tokens'] + $tokensToAdd);
      }

      // Consume 1 token
      $tokens = max(0, $tokens - 1);

      // Update bucket
      $sql = "INSERT INTO api_rate_limit_buckets (user_id, endpoint, tokens, last_update)
              VALUES (?, ?, ?, FROM_UNIXTIME(?))
              ON DUPLICATE KEY UPDATE
              tokens = VALUES(tokens),
              last_update = VALUES(last_update)";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$this->userId, $endpoint, $tokens, $currentTime]);

      return true;
    } catch (Exception $e) {
      error_log("Error recording API request: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Format rate limit message for user
   */
  private function formatRateLimitMessage($seconds)
  {
    if ($seconds < 60) {
      return "Rate limit exceeded. Please try again in " . ceil($seconds) . " seconds.";
    } else {
      $minutes = ceil($seconds / 60);
      return "Rate limit exceeded. Please try again in " . $minutes . " minute" . ($minutes > 1 ? 's' : '') . ".";
    }
  }

  /**
   * Get rate limit status for an endpoint
   */
  public function getStatus($endpoint, $maxRequests = self::DEFAULT_MAX_REQUESTS, $windowSeconds = self::DEFAULT_WINDOW_SECONDS)
  {
    try {
      $currentTime = time();

      // Get current bucket state
      $sql = "SELECT tokens, UNIX_TIMESTAMP(last_update) as last_update_ts
              FROM api_rate_limit_buckets
              WHERE user_id = ? AND endpoint = ?";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$this->userId, $endpoint]);
      $bucket = $stmt->fetch(PDO::FETCH_ASSOC);

      $tokens = $maxRequests; // Default: full bucket

      if ($bucket) {
        // Calculate current tokens
        $lastUpdate = $bucket['last_update_ts'];
        $timePassed = $currentTime - $lastUpdate;

        $refillRate = $maxRequests / $windowSeconds;
        $tokensToAdd = $timePassed * $refillRate;

        $tokens = min($maxRequests, $bucket['tokens'] + $tokensToAdd);
      }

      $available = floor($tokens);
      $resetIn = 0;

      if ($tokens < $maxRequests) {
        // Calculate time to full refill
        $tokensNeeded = $maxRequests - $tokens;
        $refillRate = $maxRequests / $windowSeconds;
        $resetIn = ceil($tokensNeeded / $refillRate);
      }

      return [
        'used' => $maxRequests - $available,
        'remaining' => $available,
        'limit' => $maxRequests,
        'reset_in' => $resetIn
      ];

    } catch (Exception $e) {
      error_log("Error getting rate limit status: " . $e->getMessage());
      return [
        'used' => 0,
        'remaining' => $maxRequests,
        'limit' => $maxRequests,
        'reset_in' => 0
      ];
    }
  }

  /**
   * Reset rate limit for an endpoint (admin function)
   */
  public function reset($endpoint)
  {
    try {
      $sql = "DELETE FROM api_rate_limit_buckets WHERE user_id = ? AND endpoint = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$this->userId, $endpoint]);
      return true;
    } catch (Exception $e) {
      error_log("Error resetting rate limit: " . $e->getMessage());
      return false;
    }
  }
}
