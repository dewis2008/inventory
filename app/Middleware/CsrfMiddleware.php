<?php

namespace App\Middleware;

require_once __DIR__ . '/../../config/security.php';

/**
 * CSRF Protection Middleware
 * Validates CSRF tokens for all POST, PUT, DELETE, PATCH requests
 */
class CsrfMiddleware
{
  /**
   * Validate CSRF token for state-changing requests
   *
   * @return array ['valid' => bool, 'message' => string]
   */
  public static function validate()
  {
    // Only validate for state-changing HTTP methods
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($method, ['POST', 'PUT', 'DELETE', 'PATCH'])) {
      return ['valid' => true];
    }

    // Check if CSRF protection is enabled
    if (!\SecurityConfig::ENABLE_CSRF_PROTECTION) {
      return ['valid' => true];
    }

    // Get token from POST data or headers
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;

    if (!$token) {
      \SecurityConfig::logSecurityEvent(
        'CSRF_TOKEN_MISSING',
        [
          'method' => $method,
          'uri' => $_SERVER['REQUEST_URI'] ?? 'unknown',
          'referer' => $_SERVER['HTTP_REFERER'] ?? 'none'
        ],
        'WARNING'
      );

      return [
        'valid' => false,
        'message' => 'CSRF token missing. Please refresh the page and try again.'
      ];
    }

    // Validate token
    if (!\SecurityConfig::validateCSRFToken($token)) {
      \SecurityConfig::logSecurityEvent(
        'CSRF_TOKEN_INVALID',
        [
          'method' => $method,
          'uri' => $_SERVER['REQUEST_URI'] ?? 'unknown',
          'referer' => $_SERVER['HTTP_REFERER'] ?? 'none',
          'provided_token_length' => strlen($token)
        ],
        'WARNING'
      );

      return [
        'valid' => false,
        'message' => 'Invalid CSRF token. Please refresh the page and try again.'
      ];
    }

    return ['valid' => true];
  }

  /**
   * Require CSRF validation or terminate request
   * Use this at the beginning of protected routes
   */
  public static function requireValidToken()
  {
    $result = self::validate();

    if (!$result['valid']) {
      // Check if this is an AJAX request
      $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';

      if ($isAjax) {
        // For AJAX requests, return JSON error
        header('Content-Type: application/json');
        http_response_code(403); // Forbidden
        echo json_encode([
          'success' => false,
          'message' => $result['message'],
          'csrf_error' => true
        ]);
        exit();
      } else {
        // For regular requests, set error and redirect back
        $_SESSION['error'] = $result['message'];

        // Try to redirect to referer or fallback to dashboard
        $referer = $_SERVER['HTTP_REFERER'] ?? '/inventory/public/dashboard';
        header('Location: ' . $referer);
        exit();
      }
    }
  }

  /**
   * Generate and return CSRF token for forms
   *
   * @return string CSRF token
   */
  public static function getToken()
  {
    return \SecurityConfig::generateCSRFToken();
  }

  /**
   * Generate HTML hidden input field with CSRF token
   *
   * @return string HTML input field
   */
  public static function getTokenField()
  {
    $token = self::getToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
  }

  /**
   * Get CSRF token meta tag for AJAX requests
   *
   * @return string HTML meta tag
   */
  public static function getMetaTag()
  {
    $token = self::getToken();
    return '<meta name="csrf-token" content="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
  }

  /**
   * Regenerate CSRF token (call after sensitive operations)
   */
  public static function regenerateToken()
  {
    unset($_SESSION['csrf_token']);
    return \SecurityConfig::generateCSRFToken();
  }
}
