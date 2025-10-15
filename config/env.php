<?php

/**
 * Environment Variable Loader
 * 
 * Simple .env file parser for loading environment variables
 * Loads variables from .env file and makes them available via getenv()
 */

class EnvLoader
{
  /**
   * Load environment variables from .env file
   * 
   * @param string $path Path to .env file
   * @return bool True if loaded successfully
   */
  public static function load($path = null)
  {
    // Default to root directory .env file
    if ($path === null) {
      $path = __DIR__ . '/../.env';
    }

    // Check if .env file exists
    if (!file_exists($path)) {
      // In production, .env might not exist (using server env vars)
      // So we return true without error
      return true;
    }

    // Read .env file
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    if ($lines === false) {
      return false;
    }

    foreach ($lines as $line) {
      // Skip comments and empty lines
      if (empty($line) || strpos(trim($line), '#') === 0) {
        continue;
      }

      // Parse KEY=VALUE format
      if (strpos($line, '=') !== false) {
        list($name, $value) = explode('=', $line, 2);

        $name = trim($name);
        $value = trim($value);

        // Remove quotes from value if present
        if (preg_match('/^"(.*)"$/', $value, $matches)) {
          $value = $matches[1];
        } elseif (preg_match("/^'(.*)'$/", $value, $matches)) {
          $value = $matches[1];
        }

        // Skip if already set (server environment variables take precedence)
        if (getenv($name) === false) {
          // Set environment variable
          putenv("{$name}={$value}");
          $_ENV[$name] = $value;
          $_SERVER[$name] = $value;
        }
      }
    }

    return true;
  }

  /**
   * Get environment variable with optional default
   * 
   * @param string $key Variable name
   * @param mixed $default Default value if not found
   * @return mixed Variable value or default
   */
  public static function get($key, $default = null)
  {
    $value = getenv($key);

    if ($value === false) {
      return $default;
    }

    // Convert string booleans to actual booleans
    if (strtolower($value) === 'true') {
      return true;
    }

    if (strtolower($value) === 'false') {
      return false;
    }

    // Convert string null to actual null
    if (strtolower($value) === 'null') {
      return null;
    }

    return $value;
  }

  /**
   * Check if environment variable is set
   * 
   * @param string $key Variable name
   * @return bool True if set
   */
  public static function has($key)
  {
    return getenv($key) !== false;
  }

  /**
   * Get required environment variable (throws exception if not found)
   * 
   * @param string $key Variable name
   * @return mixed Variable value
   * @throws Exception If variable not found
   */
  public static function getRequired($key)
  {
    $value = self::get($key);

    if ($value === null) {
      throw new Exception("Required environment variable '{$key}' is not set");
    }

    return $value;
  }
}

/**
 * reCAPTCHA Configuration
 * 
 * Google reCAPTCHA v2 settings for form protection
 * Get your keys from: https://www.google.com/recaptcha/admin
 * 
 * Configure your keys in .env file:
 * RECAPTCHA_SITE_KEY=your_site_key_here
 * RECAPTCHA_SECRET_KEY=your_secret_key_here
 */
class RecaptchaConfig
{
  /**
   * Check if reCAPTCHA is configured
   * 
   * @return bool True if both keys are configured
   */
  public static function isConfigured()
  {
    $siteKey = EnvLoader::get('RECAPTCHA_SITE_KEY');
    $secretKey = EnvLoader::get('RECAPTCHA_SECRET_KEY');

    return !empty($siteKey) && !empty($secretKey);
  }

  /**
   * Get reCAPTCHA site key from environment variables
   * 
   * @return string Site key
   * @throws Exception If RECAPTCHA_SITE_KEY is not set
   */
  public static function getSiteKey()
  {
    $siteKey = EnvLoader::get('RECAPTCHA_SITE_KEY');

    if (empty($siteKey)) {
      throw new Exception('RECAPTCHA_SITE_KEY is not configured in .env file');
    }

    return $siteKey;
  }

  /**
   * Get reCAPTCHA secret key from environment variables
   * 
   * @return string Secret key
   * @throws Exception If RECAPTCHA_SECRET_KEY is not set
   */
  public static function getSecretKey()
  {
    $secretKey = EnvLoader::get('RECAPTCHA_SECRET_KEY');

    if (empty($secretKey)) {
      throw new Exception('RECAPTCHA_SECRET_KEY is not configured in .env file');
    }

    return $secretKey;
  }

  /**
   * Verify reCAPTCHA response
   * 
   * @param string $response reCAPTCHA response token
   * @param string $remoteIp User's IP address
   * @return array Verification result with 'success' and 'error_codes'
   */
  public static function verify($response, $remoteIp = null)
  {
    if (empty($response)) {
      return [
        'success' => false,
        'error_codes' => ['missing-input-response']
      ];
    }

    $secretKey = self::getSecretKey();

    // Prepare verification request
    $data = [
      'secret' => $secretKey,
      'response' => $response
    ];

    if ($remoteIp) {
      $data['remoteip'] = $remoteIp;
    }

    // Make request to Google reCAPTCHA API
    $url = 'https://www.google.com/recaptcha/api/siteverify';

    $options = [
      'http' => [
        'method' => 'POST',
        'header' => 'Content-Type: application/x-www-form-urlencoded',
        'content' => http_build_query($data)
      ]
    ];

    $context = stream_context_create($options);
    $result = @file_get_contents($url, false, $context);

    if ($result === false) {
      error_log('reCAPTCHA verification failed: Unable to contact Google API');
      return [
        'success' => false,
        'error_codes' => ['connection-failed']
      ];
    }

    $json = json_decode($result, true);

    return [
      'success' => $json['success'] ?? false,
      'error_codes' => $json['error-codes'] ?? []
    ];
  }
}

// Auto-load .env file when this file is included
EnvLoader::load();
