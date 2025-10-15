<?php

require_once __DIR__ . '/user_database.php';
require_once __DIR__ . '/../app/bootstrap.php';


/**
 * Get user's database connection (requires user to be logged in)
 */
function getConnection()
{
  // Check if user is logged in
  if (session_status() === PHP_SESSION_NONE) {
    session_start();
  }

  // If user is logged in, get their database connection
  if (isset($_SESSION['user_database'])) {
    $manager = UserDatabaseManager::getInstance();
    return $manager->getUserConnection($_SESSION['user_database']);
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
    // For public pages, return master connection
    $manager = UserDatabaseManager::getInstance();
    return $manager->getMasterConnection();
  }

  throw new Exception('Database connection error: User not authenticated.');
}

/**
 * Get master database connection (for user account operations)
 */
function getMasterConnection()
{
  $manager = UserDatabaseManager::getInstance();
  return $manager->getMasterConnection();
}
