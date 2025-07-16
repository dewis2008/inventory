<?php

namespace App\Controllers;

use App\Models\User;
use App\Helpers\MultiSessionManager;
use Exception;

require_once __DIR__ . '/../../config/individual_user_tenant.php';
require_once __DIR__ . '/../../config/tenant_bootstrap.php';

class AuthController
{
  private $conn;
  private $userModel;

  public function __construct($conn)
  {
    $this->conn = $conn;
    // For auth operations, we might be using master connection
    // Only initialize User model if we have a tenant connection
    try {
      $this->userModel = new User($conn);
    } catch (Exception $e) {
      // User model initialization can fail with master connection
      // This is OK for login/register operations using IndividualUserTenant
      $this->userModel = null;
    }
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

    $email = trim($_POST['username'] ?? ''); // Using email as username
    $password = $_POST['password'] ?? '';

    // Validate input
    if (empty($email) || empty($password)) {
      $_SESSION['error'] = 'Please enter both email and password';
      header('Location: /inventory/public/login');
      exit();
    }

    try {
      // Use individual user tenant login
      require_once __DIR__ . '/../../config/individual_user_tenant.php';
      $result = \IndividualUserTenant::loginUser($email, $password);

      if ($result['success']) {
        $user = $result['user'];

        // Create user session using MultiSessionManager
        try {
          MultiSessionManager::createUserSession($user);

          $_SESSION['success'] = 'Welcome to your personal inventory system!';
          header('Location: /inventory/public/dashboard');
          exit();
        } catch (Exception $e) {
          error_log("Session creation failed: " . $e->getMessage());

          // Fallback to legacy session creation
          $this->setLegacyUserSession($user);

          $_SESSION['success'] = 'Welcome to your personal inventory system!';
          header('Location: /inventory/public/dashboard');
          exit();
        }
      } else {
        $_SESSION['error'] = $result['message'];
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
      // For registration, we might not have a User model if using master connection
      if ($this->userModel !== null) {
        $passwordErrors = $this->userModel->validatePassword($password);
        $errors = array_merge($errors, $passwordErrors);
      } else {
        // Basic password validation when User model is not available
        if (strlen($password) < 6) {
          $errors[] = 'Password must be at least 6 characters long';
        }
      }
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
      // Create user with individual tenant database
      require_once __DIR__ . '/../../config/individual_user_tenant.php';

      $userData = [
        'username' => $username,
        'email' => $email,
        'password' => $password,
        'first_name' => $firstName,
        'last_name' => $lastName
      ];

      $result = \IndividualUserTenant::createUserWithTenant($userData);

      if ($result['success']) {
        $_SESSION['success'] = 'Registration successful! Your personal inventory database has been created. Please log in.';
        header('Location: /inventory/public/login');
        exit();
      } else {
        $_SESSION['error'] = 'Registration failed. Please try again.';
        header('Location: /inventory/public/register');
        exit();
      }
    } catch (Exception $e) {
      // Log the detailed error for debugging
      error_log("Registration error: " . $e->getMessage());
      error_log("Stack trace: " . $e->getTraceAsString());

      // Check for specific error types to provide better user messages
      $errorMessage = $e->getMessage();

      if (strpos($errorMessage, 'Duplicate entry') !== false) {
        if (strpos($errorMessage, 'email') !== false) {
          $_SESSION['error'] = 'Email address is already registered. Please use a different email or try logging in.';
        } else {
          $_SESSION['error'] = 'Registration failed due to duplicate information. Please check your details.';
        }
      } elseif (strpos($errorMessage, 'CREATE DATABASE') !== false) {
        $_SESSION['error'] = 'Registration failed: Unable to create your personal database. Please try again or contact support.';
      } elseif (strpos($errorMessage, 'connection') !== false || strpos($errorMessage, 'Connection') !== false) {
        $_SESSION['error'] = 'Registration failed: Database connection error. Please try again later.';
      } else {
        $_SESSION['error'] = 'Registration failed: ' . $errorMessage;
      }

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

    // If no more active sessions, clear tenant context and redirect to login
    if (MultiSessionManager::getSessionCount() === 0) {
      require_once __DIR__ . '/../../config/tenant_bootstrap.php';
      \TenantBootstrap::clearTenantContext();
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
      // Check if this is an AJAX request
      $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';

      if ($isAjax) {
        // For AJAX requests, return JSON error response
        header('Content-Type: application/json');
        http_response_code(401);
        echo json_encode([
          'success' => false,
          'message' => 'Authentication required. Please log in to continue.',
          'requireLogin' => true
        ]);
        exit();
      } else {
        // For regular requests, redirect to login
        $_SESSION['error'] = 'Please log in to access this page.';
        header('Location: /inventory/public/login');
        exit();
      }
    }
  }

  /**
   * Check duplicate username via AJAX
   */
  public function checkDuplicateUsername()
  {
    header('Content-Type: application/json');

    $username = $_POST['username'] ?? '';

    if (empty($username)) {
      echo json_encode(['exists' => false]);
      return;
    }

    try {
      // For individual user system, we don't actually need to check username uniqueness globally
      // since each user gets their own database. We just need basic validation.
      // But we can check if it's a reasonable username
      if (strlen($username) < 3 || !preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        echo json_encode(['exists' => false, 'invalid' => true]);
        return;
      }

      // In the individual user system, usernames only need to be unique within their own database
      // So we can always return false for global uniqueness check
      echo json_encode(['exists' => false]);
    } catch (Exception $e) {
      error_log("Username check error: " . $e->getMessage());
      echo json_encode(['exists' => false]);
    }
  }

  /**
   * Check duplicate email via AJAX
   */
  public function checkDuplicateEmail()
  {
    header('Content-Type: application/json');

    $email = $_POST['email'] ?? '';

    if (empty($email)) {
      echo json_encode(['exists' => false]);
      return;
    }

    try {
      // Check email uniqueness in global_users table (master database)
      require_once __DIR__ . '/../../config/database.php';
      $masterConn = getMasterConnection();

      $stmt = $masterConn->prepare("SELECT COUNT(*) FROM global_users WHERE email = ? AND status = 'active'");
      $stmt->execute([$email]);
      $exists = $stmt->fetchColumn() > 0;

      echo json_encode(['exists' => $exists]);
    } catch (Exception $e) {
      error_log("Email check error: " . $e->getMessage());
      echo json_encode(['exists' => false]);
    }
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
   * Show account deletion confirmation page
   */
  public function showDeleteAccount()
  {
    if (!MultiSessionManager::isLoggedIn()) {
      header('Location: /inventory/public/login');
      exit();
    }

    $error = $_SESSION['error'] ?? null;
    unset($_SESSION['error']);

    $success = $_SESSION['success'] ?? null;
    unset($_SESSION['success']);

    require_once __DIR__ . '/../Views/auth/delete-account.php';
  }

  /**
   * Handle account deletion form submission
   */
  public function deleteAccount()
  {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header('Location: /inventory/public/account/delete');
      exit();
    }

    if (!MultiSessionManager::isLoggedIn()) {
      header('Location: /inventory/public/login');
      exit();
    }

    $password = $_POST['password'] ?? '';
    $confirmation = $_POST['confirmation'] ?? '';

    // Validate input
    $errors = [];

    if (empty($password)) {
      $errors[] = 'Password is required to delete your account';
    }

    if ($confirmation !== 'DELETE') {
      $errors[] = 'You must type "DELETE" to confirm account deletion';
    }

    if (!empty($errors)) {
      $_SESSION['error'] = implode('<br>', $errors);
      header('Location: /inventory/public/account/delete');
      exit();
    }

    try {
      $currentUser = MultiSessionManager::getCurrentUser();
      if (!$currentUser || !isset($currentUser['email'])) {
        throw new Exception("Unable to identify current user for deletion");
      }

      $email = $currentUser['email'];

      // Use individual user tenant deletion
      require_once __DIR__ . '/../../config/individual_user_tenant.php';
      $result = \IndividualUserTenant::deleteUserAccount($email, $password);

      if ($result['success']) {
        // Clear all sessions before redirecting
        MultiSessionManager::clearAllSessions();

        // Clear tenant context
        require_once __DIR__ . '/../../config/tenant_bootstrap.php';
        \TenantBootstrap::clearTenantContext();

        $_SESSION['success'] = 'Your account and all associated data have been permanently deleted.';
        header('Location: /inventory/public/login');
        exit();
      } else {
        $_SESSION['error'] = 'Account deletion failed. Please try again.';
        header('Location: /inventory/public/account/delete');
        exit();
      }
    } catch (Exception $e) {
      error_log("Account deletion error: " . $e->getMessage());

      if (strpos($e->getMessage(), 'Invalid password') !== false) {
        $_SESSION['error'] = 'Invalid password. Please enter your current password to delete your account.';
      } else {
        $_SESSION['error'] = 'Account deletion failed: ' . $e->getMessage();
      }

      header('Location: /inventory/public/account/delete');
      exit();
    }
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
