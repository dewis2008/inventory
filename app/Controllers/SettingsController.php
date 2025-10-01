<?php

namespace App\Controllers;

/**
 * SettingsController
 * 
 * Handles user settings and account management
 * Extends BaseController to inherit all helper traits
 */
class SettingsController extends BaseController
{
  /**
   * Constructor
   * 
   * @param PDO $conn Database connection object
   */
  public function __construct($conn)
  {
    parent::__construct($conn);
  }

  /**
   * Display settings page
   * Shows user account information and settings options
   */
  public function index()
  {
    $userId = $this->requireAuth();

    // Get current user data
    $currentUser = \App\Controllers\AuthController::getCurrentUser();

    // Render settings view
    $this->render('settings/index.php', [
      'currentUser' => $currentUser,
      'pageTitle' => 'Settings'
    ]);
  }
}
