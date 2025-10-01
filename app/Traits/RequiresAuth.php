<?php

namespace App\Traits;

/**
 * RequiresAuth Trait
 * 
 * Provides authentication verification functionality
 */
trait RequiresAuth
{
  /**
   * Require authentication and return user ID
   * Redirects to login if not authenticated
   * Returns JSON error for AJAX requests
   * 
   * @return int User ID
   */
  protected function requireAuth(): int
  {
    $userId = $_SESSION['user_id'] ?? null;

    if (!$userId) {
      // Check if this is an AJAX request
      if ($this->isAjaxRequest()) {
        $this->jsonResponse([
          'success' => false,
          'message' => 'Authentication required. Please log in to continue.',
          'requireLogin' => true
        ], 401);
      }

      // For regular requests, redirect to login
      $_SESSION['errors'] = ['general' => 'Please log in to access this page.'];
      header('Location: /inventory/public/login');
      exit();
    }

    return (int)$userId;
  }

  /**
   * Get current user ID without requiring authentication
   * 
   * @return int|null User ID or null if not logged in
   */
  protected function getUserId(): ?int
  {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
  }

  /**
   * Check if user is currently authenticated
   * 
   * @return bool
   */
  protected function isAuthenticated(): bool
  {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
  }
}
