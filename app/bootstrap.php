<?php

/**
 * Bootstrap file for initializing the application
 */

// Load security configuration first
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/env.php';

// Apply security headers to all responses
\SecurityConfig::applySecurityHeaders();

putenv('ENVIRONMENT=testing');

// Load Composer's autoloader
require_once __DIR__ . '/../vendor/autoload.php';

// Load application bootstrap
require_once __DIR__ . '/../app/bootstrap.php';

/**
 * Helper function to autoload classes
 */
spl_autoload_register(function ($className) {
  // Convert namespace to file path
  $classPath = str_replace(['App\\', '\\'], ['', '/'], $className);
  $filePath = __DIR__ . '/' . $classPath . '.php';

  if (file_exists($filePath)) {
    require_once $filePath;
  }
});

// Set default timezone if not set
if (!ini_get('date.timezone')) {
  date_default_timezone_set('UTC');
}

// Enable output buffering for better performance
if (!ob_get_level()) {
  ob_start();
}

/**
 * Performance monitoring helper
 */
function startPerformanceTimer()
{
  return microtime(true);
}

function endPerformanceTimer($start, $operation = '')
{
  $time = microtime(true) - $start;
  if ($time > 1) { // Log slow operations (> 1 second)
    error_log("Slow operation detected: {$operation} took " . number_format($time, 3) . " seconds");
  }
  return $time;
}

// Set error reporting based on environment
if (getenv('ENVIRONMENT') === 'testing') {
  error_reporting(E_ERROR | E_WARNING | E_PARSE);
  ini_set('display_errors', 0);
  ini_set('log_errors', 1);
} else {
  error_reporting(E_ALL);
  ini_set('display_errors', 1);
}
