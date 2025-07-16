<?php

namespace App\Controllers;

use App\Models\User;
use App\Helpers\MultiSessionManager;
use Exception;

class AuthController
{
  private $conn;
  private $userModel;

  public function __construct($conn)
  {
    $this->conn = $conn;
    $this->userModel = new User($conn);
  }

  /**
   * Show login form
   */
  public function showLogin()
  {
    // If user is already logged in, redirect to dashboard
    if (MultiSessionManager::isLoggedIn()) {
      header('Location: /inventory/public/dashboard');
      exit();
    }

    $error = $_SESSION['error'] ?? null;
    unset($_SESSION['error']);

    $success = $_SESSION['success'] ?? null;
    unset($_SESSION['success']);

    require_once __DIR__ . '/../Views/auth/login.php';
  }

  /**
   * Handle login form submission
   */
  public function login()
  {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header('Location: /inventory/public/login');
      exit();
    }

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validate input
    if (empty($username) || empty($password)) {
      $_SESSION['error'] = 'Please enter both username and password';
      header('Location: /inventory/public/login');
      exit();
    }

    try {
      $user = $this->userModel->login($username, $password);

      if ($user) {
        // Create user session using MultiSessionManager
        try {
          MultiSessionManager::createUserSession($user);

          // Redirect to dashboard
          header('Location: /inventory/public/dashboard');
          exit();
        } catch (Exception $e) {
          error_log("Session creation failed: " . $e->getMessage());
          error_log("Stack trace: " . $e->getTraceAsString());

          // Fallback to legacy session creation
          $this->setLegacyUserSession($user);

          // Redirect to dashboard
          header('Location: /inventory/public/dashboard');
          exit();
        }
      } else {
        $_SESSION['error'] = 'Invalid username or password';
        header('Location: /inventory/public/login');
        exit();
      }
    } catch (Exception $e) {
      $_SESSION['error'] = 'Login failed: ' . $e->getMessage();
      header('Location: /inventory/public/login');
      exit();
    }
  }

  /**
   * Show registration form
   */
  public function showRegister()
  {
    // If user is already logged in, redirect to dashboard
    if (MultiSessionManager::isLoggedIn()) {
      header('Location: /inventory/public/dashboard');
      exit();
    }

    $error = $_SESSION['error'] ?? null;
    unset($_SESSION['error']);

    $success = $_SESSION['success'] ?? null;
    unset($_SESSION['success']);

    require_once __DIR__ . '/../Views/auth/register.php';
  }

  /**
   * Handle registration form submission
   */
  public function register()
  {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header('Location: /inventory/public/register');
      exit();
    }

    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');

    // Validate input
    $errors = [];

    if (empty($username)) {
      $errors[] = 'Username is required';
    } elseif (strlen($username) < 3) {
      $errors[] = 'Username must be at least 3 characters';
    }

    if (empty($email)) {
      $errors[] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $errors[] = 'Please enter a valid email address';
    }

    if (empty($firstName)) {
      $errors[] = 'First name is required';
    }

    if (empty($lastName)) {
      $errors[] = 'Last name is required';
    }

    if (empty($password)) {
      $errors[] = 'Password is required';
    } else {
      $passwordErrors = $this->userModel->validatePassword($password);
      $errors = array_merge($errors, $passwordErrors);
    }

    if ($password !== $confirmPassword) {
      $errors[] = 'Passwords do not match';
    }

    if (!empty($errors)) {
      $_SESSION['error'] = implode('<br>', $errors);
      header('Location: /inventory/public/register');
      exit();
    }

    try {
      $userId = $this->userModel->createUser($username, $email, $password, $firstName, $lastName);

      if ($userId) {
        $_SESSION['success'] = 'Registration successful! Please log in.';
        header('Location: /inventory/public/login');
        exit();
      } else {
        $_SESSION['error'] = 'Registration failed. Please try again.';
        header('Location: /inventory/public/register');
        exit();
      }
    } catch (Exception $e) {
      $_SESSION['error'] = 'Registration failed: ' . $e->getMessage();
      header('Location: /inventory/public/register');
      exit();
    }
  }

  /**
   * Handle logout
   */
  public function logout()
  {
    // Get logout type from query parameter (current or all)
    $logoutType = $_GET['type'] ?? 'current';

    if ($logoutType === 'all') {
      // Clear all sessions
      MultiSessionManager::clearAllSessions();
      $_SESSION['success'] = 'All accounts have been logged out successfully.';
    } else {
      // Remove only current user session
      $currentUserId = MultiSessionManager::getCurrentUserId();
      if ($currentUserId) {
        MultiSessionManager::removeUserSession($currentUserId);
        $_SESSION['success'] = 'You have been logged out successfully.';
      }
    }

    // If no more active sessions, redirect to login
    if (MultiSessionManager::getSessionCount() === 0) {
      header('Location: /inventory/public/login');
    } else {
      // Redirect to dashboard with remaining active session
      header('Location: /inventory/public/dashboard');
    }
    exit();
  }

  /**
   * Check if user is logged in
   */
  public static function isLoggedIn()
  {
    return MultiSessionManager::isLoggedIn();
  }

  /**
   * Get current user data
   */
  public static function getCurrentUser()
  {
    return MultiSessionManager::getCurrentUser();
  }

  /**
   * Require login (redirect to login if not logged in)
   */
  public static function requireLogin()
  {
    if (!MultiSessionManager::isLoggedIn()) {
      $_SESSION['error'] = 'Please log in to access this page.';
      header('Location: /inventory/public/login');
      exit();
    }
  }

  /**
   * Check duplicate username via AJAX
   */
  public function checkDuplicateUsername()
  {
    header('Content-Type: application/json');

    $username = $_POST['username'] ?? '';
    $excludeId = $_POST['exclude_id'] ?? null;

    if (empty($username)) {
      echo json_encode(['exists' => false]);
      return;
    }

    $exists = $this->userModel->checkDuplicateUsername($username, $excludeId);
    echo json_encode(['exists' => $exists]);
  }

  /**
   * Check duplicate email via AJAX
   */
  public function checkDuplicateEmail()
  {
    header('Content-Type: application/json');

    $email = $_POST['email'] ?? '';
    $excludeId = $_POST['exclude_id'] ?? null;

    if (empty($email)) {
      echo json_encode(['exists' => false]);
      return;
    }

    $exists = $this->userModel->checkDuplicateEmail($email, $excludeId);
    echo json_encode(['exists' => $exists]);
  }

  /**
   * Switch to a different user session
   */
  public function switchSession()
  {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header('Location: /inventory/public/dashboard');
      exit();
    }

    $userId = $_POST['user_id'] ?? null;

    if (!$userId) {
      $_SESSION['error'] = 'Invalid session switch request.';
      header('Location: /inventory/public/dashboard');
      exit();
    }

    if (MultiSessionManager::switchToSession($userId)) {
      $_SESSION['success'] = 'Successfully switched to account.';
    } else {
      $_SESSION['error'] = 'Failed to switch session. Session may have expired.';
    }

    header('Location: /inventory/public/dashboard');
    exit();
  }

  /**
   * Get active sessions for current browser
   */
  public function getActiveSessions()
  {
    header('Content-Type: application/json');

    $sessions = MultiSessionManager::getActiveSessions();
    $currentUserId = MultiSessionManager::getCurrentUserId();

    $response = [
      'sessions' => $sessions,
      'current_user_id' => $currentUserId,
      'session_count' => count($sessions)
    ];

    echo json_encode($response);
  }

  /**
   * Fallback method to set legacy user session
   */
  private function setLegacyUserSession($user)
  {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['last_name'] = $user['last_name'];
    $_SESSION['logged_in'] = true;
  }
}
