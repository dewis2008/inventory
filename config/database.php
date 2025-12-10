<?php

/**
 * Database Configuration - Single Shared Database
 *
 * This file provides database connections for the application.
 * Uses a single shared database with QueryGuard to enforce user_id filtering.
 */

require_once __DIR__ . '/user_database.php';
require_once __DIR__ . '/../app/bootstrap.php';


/**
 * Get user's database connection (requires user to be logged in)
 * Returns a QueryGuard-protected connection that enforces user_id filtering
 */
function getConnection()
{
  if (session_status() === PHP_SESSION_NONE) {
    session_start();
  }

  if (isset($_SESSION['user_id'])) {
    $manager = SingleDatabaseManager::getInstance();
    return $manager->getUserConnection($_SESSION['user_id']);
  }

  // Check if this is a public page that doesn't need user database
  $uri = $_SERVER['REQUEST_URI'] ?? '';
  $isPublicPage = (
    strpos($uri, '/login') !== false ||
    strpos($uri, '/register') !== false ||
    strpos($uri, '/account/delete') !== false ||
    strpos($uri, '/forgot-password') !== false ||
    strpos($uri, '/reset-password') !== false ||
    strpos($uri, '/verify-email') !== false ||
    strpos($uri, '/resend-verification') !== false ||
    strpos($uri, 'auth') !== false
  );

  if ($isPublicPage) {
    $manager = SingleDatabaseManager::getInstance();
    return $manager->getMasterConnection();
  }

  throw new Exception('Database connection error: User not authenticated.');
}

/**
 * Get master database connection (for user account operations)
 * Returns unprotected connection for authentication operations
 */
function getMasterConnection()
{
  $manager = SingleDatabaseManager::getInstance();
  return $manager->getMasterConnection();
}

/**
 * Get database manager instance
 */
function getDatabaseManager()
{
  return SingleDatabaseManager::getInstance();
}
