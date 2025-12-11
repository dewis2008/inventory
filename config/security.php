<?php

/**
 * Security Configuration
 * Central place for all security-related settings
 */

class SecurityConfig
{
  // Session Security
  public const SESSION_TIMEOUT = 3600; // 1 hour
  public const SESSION_REGENERATE_INTERVAL = 300; // 5 minutes

  // Password Security
  public const PASSWORD_MIN_LENGTH = 8;
  public const PASSWORD_REQUIRE_UPPERCASE = true;
  public const PASSWORD_REQUIRE_LOWERCASE = true;
  public const PASSWORD_REQUIRE_NUMBERS = true;
  public const PASSWORD_REQUIRE_SPECIAL = true;

  // Rate Limiting
  public const MAX_LOGIN_ATTEMPTS_PER_IP = 10;
  public const MAX_LOGIN_ATTEMPTS_PER_EMAIL = 5;
  public const RATE_LIMIT_WINDOW_MINUTES = 15;
  public const ACCOUNT_LOCKOUT_MINUTES = 15;

  // File Upload Security
  public const MAX_UPLOAD_SIZE = 5242880; // 5MB
  public const ALLOWED_IMAGE_TYPES = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
  public const UPLOAD_SCAN_FOR_MALWARE = true;

  // Database Security
  public const ENABLE_SQL_LOGGING = true;
  public const LOG_FAILED_QUERIES = true;
  public const CONNECTION_TIMEOUT = 30;

  // General Security
  public const ENABLE_CSRF_PROTECTION = true;
  public const ENABLE_XSS_PROTECTION = true;
  public const ENABLE_CONTENT_SECURITY_POLICY = true;
  public const FORCE_HTTPS = false; // Set to true in production

  /**
   * Get security headers
   */
  public static function getSecurityHeaders()
  {
    $headers = [
      'X-Content-Type-Options' => 'nosniff',
      'X-Frame-Options' => 'DENY',
      'X-XSS-Protection' => '1; mode=block',
      'Referrer-Policy' => 'strict-origin-when-cross-origin',
    ];

    if (self::ENABLE_CONTENT_SECURITY_POLICY) {
      $headers['Content-Security-Policy'] =
        "default-src 'self'; " .
        "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://www.google.com https://www.gstatic.com; " .
        "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com; " .
        "font-src 'self' https://cdnjs.cloudflare.com https://fonts.gstatic.com; " .
        "img-src 'self' data: https: http:; " .
        "connect-src 'self' https://cdn.jsdelivr.net; " .
        "frame-src https://www.google.com https://www.gstatic.com;";
    }

    if (self::FORCE_HTTPS) {
      $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
    }

    return $headers;
  }

  /**
   * Apply security headers
   */
  public static function applySecurityHeaders()
  {
    foreach (self::getSecurityHeaders() as $header => $value) {
      header("$header: $value");
    }
  }

  /**
   * Validate file upload security
   */
  public static function validateFileUpload($file)
  {
    $errors = [];

    // Check file size
    if ($file['size'] > self::MAX_UPLOAD_SIZE) {
      $errors[] = 'File size too large. Maximum allowed: ' . number_format(self::MAX_UPLOAD_SIZE / 1024 / 1024, 1) . 'MB';
    }

    // Check file type
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, self::ALLOWED_IMAGE_TYPES)) {
      $errors[] = 'Invalid file type. Allowed types: ' . implode(', ', self::ALLOWED_IMAGE_TYPES);
    }

    // Check MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowedMimeTypes = [
      'image/jpeg',
      'image/jpg',
      'image/png',
      'image/gif',
      'image/webp'
    ];

    if (!in_array($mimeType, $allowedMimeTypes)) {
      $errors[] = 'Invalid file content. File does not appear to be a valid image.';
    }

    // Basic malware scan (check for PHP code in image files)
    if (self::UPLOAD_SCAN_FOR_MALWARE) {
      $content = file_get_contents($file['tmp_name']);
      if (preg_match('/<\?php|<script|<\?=/i', $content)) {
        $errors[] = 'Malicious content detected in file.';
      }
    }

    return $errors;
  }

  /**
   * Sanitize input data
   */
  public static function sanitizeInput($input, $type = 'string')
  {
    switch ($type) {
      case 'email':
        return filter_var(trim($input), FILTER_SANITIZE_EMAIL);
      case 'url':
        return filter_var(trim($input), FILTER_SANITIZE_URL);
      case 'int':
        return filter_var($input, FILTER_SANITIZE_NUMBER_INT);
      case 'float':
        return filter_var($input, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
      case 'html':
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
      default:
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
  }

  /**
   * Generate CSRF token
   */
  public static function generateCSRFToken()
  {
    if (!isset($_SESSION['csrf_token'])) {
      $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
  }

  /**
   * Validate CSRF token
   */
  public static function validateCSRFToken($token)
  {
    if (!isset($_SESSION['csrf_token'])) {
      return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
  }

  /**
   * Log security event
   */
  public static function logSecurityEvent($event, $details = [], $severity = 'INFO')
  {
    $logEntry = [
      'timestamp' => date('Y-m-d H:i:s'),
      'event' => $event,
      'severity' => $severity,
      'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
      'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
      'details' => $details
    ];

    error_log("SECURITY_EVENT: " . json_encode($logEntry));
  }
}
