<?php
/**
 * PHPUnit Bootstrap File
 * Initializes test environment and autoloading
 */

// Autoloader
require_once __DIR__ . '/../vendor/autoload.php';

// Define test mode constant
define('TEST_MODE', true);
define('PHPUNIT_RUNNING', true);

// Start session for tests
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set error reporting for tests
error_reporting(E_ALL);
ini_set('display_errors', '1');
