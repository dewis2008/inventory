<?php

namespace App\Controllers;

use App\Helpers\RateLimiter;
use Exception;

require_once __DIR__ . '/../../config/user_database.php';
require_once __DIR__ . '/../../config/security.php';

class AuthController
{
  private $conn;

  /*
    Constructor, db connection object
   */
  public function __construct($conn)
  {
    $this->conn = $conn;
  }

  /*
  Validate password strength using SecurityConfig constants
   Minimum length from SecurityConfig::PASSWORD_MIN_LENGTH
   At least one uppercase letter (if required)
   At least one lowercase letter (if required)
   At least one number (if required)
   At least one special character (if required)
   */
  private function validatePassword($password)
  {
    $errors = [];

    // Check minimum length requirement from SecurityConfig
    if (strlen($password) < \SecurityConfig::PASSWORD_MIN_LENGTH) {
      $errors[] = "Password must be at least " . \SecurityConfig::PASSWORD_MIN_LENGTH . " characters long";
    }

    // Require at least one uppercase letter (if configured)
    if (\SecurityConfig::PASSWORD_REQUIRE_UPPERCASE && !preg_match('/[A-Z]/', $password)) {
      $errors[] = "Password must contain at least one uppercase letter";
    }

    // Require at least one lowercase letter (if configured)
    if (\SecurityConfig::PASSWORD_REQUIRE_LOWERCASE && !preg_match('/[a-z]/', $password)) {
      $errors[] = "Password must contain at least one lowercase letter";
    }

    // Require at least one number (if configured)
    if (\SecurityConfig::PASSWORD_REQUIRE_NUMBERS && !preg_match('/[0-9]/', $password)) {
      $errors[] = "Password must contain at least one number";
    }

    // Require at least one special character (if configured)
    if (\SecurityConfig::PASSWORD_REQUIRE_SPECIAL && !preg_match('/[!@#$%^&*()_+\-=\[\]{}|;:,.<>?]/', $password)) {
      $errors[] = "Password must contain at least one special character";
    }

    return $errors;
  }

  /* 
  Display the login page. If user is already logged in, redirect to dashboard.
  */
  public function showLogin()
  {
    // If user is already logged in, redirect to dashboard
    if (self::isLoggedIn()) {
      header('Location: /inventory/public/dashboard');
      exit();
    }
    $error = $_SESSION['error'] ?? null;
    $errors = $_SESSION['errors'] ?? null;
    $formData = $_SESSION['form_data'] ?? null;
    unset($_SESSION['error'], $_SESSION['errors'], $_SESSION['form_data']);

    $success = $_SESSION['success'] ?? null;
    unset($_SESSION['success']);

    // Handle SweetAlert messages from account deletion
    $swal_success = $_SESSION['swal_success'] ?? false;
    $swal_error = $_SESSION['swal_error'] ?? false;
    $swal_message = $_SESSION['swal_message'] ?? null;
    unset($_SESSION['swal_success'], $_SESSION['swal_error'], $_SESSION['swal_message']);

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

    // Get login credentials - identifier can be either username or email
    $identifier = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    // Validate input - ensure both fields are provided
    $errors = [];
    if (empty($identifier)) {
      $errors['username'] = 'Please enter your username or email';
    }
    if (empty($password)) {
      $errors['password'] = 'Please enter your password';
    }

    if (!empty($errors)) {
      $_SESSION['errors'] = $errors;
      $_SESSION['form_data'] = ['username' => $identifier]; // Preserve username for form repopulation
      header('Location: /inventory/public/login');
      exit();
    }

    // Initialize rate limiter to prevent brute force attacks
    RateLimiter::setConnection($this->conn);

    // Check rate limiting - block excessive login attempts
    $rateLimitCheck = RateLimiter::isLoginAllowed($identifier, $ipAddress);
    if (!$rateLimitCheck['allowed']) {
      $_SESSION['errors'] = ['general' => $rateLimitCheck['message']];
      $_SESSION['form_data'] = ['username' => $identifier]; // Preserve username for form repopulation
      header('Location: /inventory/public/login');
      exit();
    }

    try {
      $manager = \UserDatabaseManager::getInstance();
      $result = $manager->loginUser($identifier, $password);

      if ($result['success']) {
        $user = $result['user'];

        // Record successful login attempt
        RateLimiter::recordLoginAttempt($identifier, $ipAddress, true);

        // Clear any existing lockouts for this account
        RateLimiter::clearLockout($identifier);

        // Regenerate session ID for security
        session_regenerate_id(true);

        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['last_name'] = $user['last_name'];
        $_SESSION['user_database'] = $user['database_name']; // Store user's database name
        $_SESSION['created_at'] = $user['created_at'] ?? null;

        header('Location: /inventory/public/dashboard');
        exit();
      } else {
        // Record failed login attempt
        RateLimiter::recordLoginAttempt($identifier, $ipAddress, false);

        $_SESSION['errors'] = ['general' => $result['message']];
        $_SESSION['form_data'] = ['username' => $identifier];
        header('Location: /inventory/public/login');
        exit();
      }
    } catch (Exception $e) {
      // Record failed login attempt for exceptions too
      RateLimiter::recordLoginAttempt($identifier, $ipAddress, false);

      $_SESSION['errors'] = ['general' => 'Login failed: ' . $e->getMessage()];
      $_SESSION['form_data'] = ['username' => $identifier];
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
    if (self::isLoggedIn()) {
      header('Location: /inventory/public/dashboard');
      exit();
    }

    $error = $_SESSION['error'] ?? null;
    $errors = $_SESSION['errors'] ?? null;
    $formData = $_SESSION['form_data'] ?? null;
    unset($_SESSION['error'], $_SESSION['errors'], $_SESSION['form_data']);

    $success = $_SESSION['success'] ?? null;
    unset($_SESSION['success']);

    require_once __DIR__ . '/../Views/auth/register.php';
  }

  /**
   * Handle registration form submission
   * Creates a new user account with their own isolated database
   */
  public function register()
  {
    // Only accept POST requests for security
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header('Location: /inventory/public/register');
      exit();
    }

    // Sanitize and retrieve form inputs
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');

    // Validate input with individual field errors for better UX
    $errors = [];

    if (empty($username)) {
      $errors['username'] = 'Username is required';
    } elseif (strlen($username) < 3) {
      $errors['username'] = 'Username must be at least 3 characters';
    }

    if (empty($email)) {
      $errors['email'] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $errors['email'] = 'Please enter a valid email address';
    }

    if (empty($firstName)) {
      $errors['first_name'] = 'First name is required';
    }

    if (empty($lastName)) {
      $errors['last_name'] = 'Last name is required';
    }

    if (empty($password)) {
      $errors['password'] = 'Password is required';
    } else {
      // Use the built-in password validation
      $passwordErrors = $this->validatePassword($password);
      if (!empty($passwordErrors)) {
        $errors['password'] = implode('. ', $passwordErrors);
      }
    }

    if ($password !== $confirmPassword) {
      $errors['confirm_password'] = 'Passwords do not match';
    }

    if (!empty($errors)) {
      $_SESSION['errors'] = $errors;
      $_SESSION['form_data'] = [
        'username' => $username,
        'email' => $email,
        'first_name' => $firstName,
        'last_name' => $lastName
      ];
      header('Location: /inventory/public/register');
      exit();
    }

    try {
      // Create user with their own database
      $manager = \UserDatabaseManager::getInstance();

      // Prepare user data for account creation
      $userData = [
        'username' => $username,
        'email' => $email,
        'password' => $password,
        'first_name' => $firstName,
        'last_name' => $lastName
      ];

      // Create the user account and their isolated database
      $result = $manager->createUser($userData);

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
        } elseif (strpos($errorMessage, 'username') !== false) {
          $_SESSION['error'] = 'Username is already taken. Please choose a different username.';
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
   * Destroys the user session
   */
  public function logout()
  {
    // Destroy the current session to log user out
    session_destroy();

    // Start a new session for flash messages
    session_start();
    $_SESSION['success'] = 'You have been logged out successfully.';

    header('Location: /inventory/public/login');
    exit();
  }

  /**
   * Check if user is logged in
   * 
   * @return bool True if user is logged in, false otherwise
   */
  public static function isLoggedIn()
  {
    // Start session if not already started
    if (session_status() === PHP_SESSION_NONE) {
      session_start();
    }
    // Check if user_id is set and not empty in session
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
  }

  /**
   * Get current user data from session
   * 
   * @return array|null User data array or null if not logged in
   */
  public static function getCurrentUser()
  {
    if (session_status() === PHP_SESSION_NONE) {
      session_start();
    }

    // Return null if user is not logged in
    if (!self::isLoggedIn()) {
      return null;
    }

    // Prefer session value; fallback to master DB if missing
    $createdAt = $_SESSION['created_at'] ?? null;
    if ($createdAt === null && isset($_SESSION['user_id'])) {
      try {
        $masterConn = \getMasterConnection();
        $stmt = $masterConn->prepare("SELECT created_at FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $row = $stmt->fetch();
        if ($row && isset($row['created_at'])) {
          $createdAt = $row['created_at'];
          $_SESSION['created_at'] = $createdAt;
        }
      } catch (\Exception $e) {
        // ignore fallback errors
      }
    }

    // Return array of user information from session
    return [
      'user_id' => $_SESSION['user_id'] ?? null,
      'username' => $_SESSION['username'] ?? null,
      'first_name' => $_SESSION['first_name'] ?? null,
      'last_name' => $_SESSION['last_name'] ?? null,
      'email' => $_SESSION['email'] ?? null,
      'user_database' => $_SESSION['user_database'] ?? null,
      'created_at' => $createdAt
    ];
  }

  /**
   * Get current user ID
   * 
   * @return int|null User ID or null if not logged in
   */
  public static function getCurrentUserId()
  {
    if (session_status() === PHP_SESSION_NONE) {
      session_start();
    }
    return $_SESSION['user_id'] ?? null;
  }

  /**
   * Create user session with standard PHP sessions
   * Stores user information in session for authentication
   * 
   * @param array $user User data array
   * @return string Session ID
   */
  private function createUserSession($user)
  {
    if (session_status() === PHP_SESSION_NONE) {
      session_start();
    }

    // Regenerate session ID for security - prevents session fixation attacks
    session_regenerate_id(true);

    // Set session variables with user information
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['first_name'] = $user['first_name'] ?? '';
    $_SESSION['last_name'] = $user['last_name'] ?? '';
    $_SESSION['email'] = $user['email'];
    $_SESSION['user_database'] = $user['database_name'];

    return session_id();
  }

  /**
   * Require login (redirect to login if not logged in)
   * Used as a middleware to protect routes that require authentication
   * Handles both AJAX and regular requests appropriately
   */
  public static function requireLogin()
  {
    if (!self::isLoggedIn()) {
      // Check if this is an AJAX request by examining headers
      $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';

      if ($isAjax) {
        // For AJAX requests, return JSON error response
        header('Content-Type: application/json');
        http_response_code(401); // Unauthorized
        echo json_encode([
          'success' => false,
          'message' => 'Authentication required. Please log in to continue.',
          'requireLogin' => true
        ]);
        exit();
      } else {
        // For regular requests, redirect to login page
        $_SESSION['errors'] = ['general' => 'Please log in to access this page.'];
        header('Location: /inventory/public/login');
        exit();
      }
    }
  }

  /**
   * Check duplicate username via AJAX
   * Usernames must be unique globally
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
      // Check username uniqueness in users table (master database)
      $masterConn = getMasterConnection();

      $stmt = $masterConn->prepare("SELECT COUNT(*) FROM users WHERE username = ? AND status = 'active'");
      $stmt->execute([$username]);
      $exists = $stmt->fetchColumn() > 0;

      echo json_encode(['exists' => $exists]);
    } catch (Exception $e) {
      error_log("Username check error: " . $e->getMessage());
      echo json_encode(['exists' => false]);
    }
  }

  /**
   * Check duplicate email via AJAX
   * Emails must be unique globally across all users
   * Used for real-time validation during registration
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
      // Check email uniqueness in users table (master database)
      // Email must be unique globally since it's used for login
      $masterConn = getMasterConnection();

      $stmt = $masterConn->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND status = 'active'");
      $stmt->execute([$email]);
      $exists = $stmt->fetchColumn() > 0;

      echo json_encode(['exists' => $exists]);
    } catch (Exception $e) {
      error_log("Email check error: " . $e->getMessage());
      echo json_encode(['exists' => false]);
    }
  }

  /**
   * Show account deletion confirmation page
   */
  public function showDeleteAccount()
  {
    if (!self::isLoggedIn()) {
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
   * WARNING: This permanently deletes the user account and all their data
   * Requires password verification and explicit confirmation
   */
  public function deleteAccount()
  {
    // Only accept POST requests
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header('Location: /inventory/public/account/delete');
      exit();
    }

    // Ensure user is logged in
    if (!self::isLoggedIn()) {
      header('Location: /inventory/public/login');
      exit();
    }

    $password = $_POST['password'] ?? '';
    $confirmation = $_POST['confirmation'] ?? '';

    // Validate input - require both password and explicit confirmation
    $errors = [];

    if (empty($password)) {
      $errors[] = 'Password is required to delete your account';
    }

    // User must type exactly "DELETE" to confirm - prevents accidental deletion
    if ($confirmation !== 'DELETE') {
      $errors[] = 'You must type "DELETE" to confirm account deletion';
    }

    if (!empty($errors)) {
      $_SESSION['error'] = implode('<br>', $errors);
      header('Location: /inventory/public/account/delete');
      exit();
    }

    try {
      $currentUser = self::getCurrentUser();
      if (!$currentUser || !isset($currentUser['email'])) {
        throw new Exception("Unable to identify current user for deletion");
      }

      $email = $currentUser['email'];
      $userId = $currentUser['user_id'];

      // FIRST: Clear all sessions to close any database connections
      // This is critical to prevent "database in use" errors
      session_destroy();

      // SECOND: Now delete the account and database
      $manager = \UserDatabaseManager::getInstance();
      $result = $manager->deleteUser($email, $password);

      if ($result['success']) {
        // Clear any remaining session data
        session_destroy();
        session_start();

        // Enhanced success notification with more details
        $_SESSION['swal_success'] = true;
        $_SESSION['swal_message'] = 'Account Successfully Deleted|Your account and all associated data have been permanently deleted. Thank you for using our inventory management system. We hope to serve you again in the future.|' .
          'Email: ' . ($result['deleted_email'] ?? 'N/A') . ' | ' .
          'Database: ' . ($result['deleted_database'] ?? 'Removed') . ' | ' .
          'Deletion completed: ' . ($result['deletion_timestamp'] ?? date('Y-m-d H:i:s'));
        header('Location: /inventory/public/login');
        exit();
      } else {
        // If deletion failed, we still have sessions cleared, redirect to login
        session_destroy();
        session_start();
        $_SESSION['swal_error'] = true;
        $_SESSION['swal_message'] = 'Account Deletion Failed|' . ($result['message'] ?? 'Unknown error occurred') . '|Please try logging in again to retry the deletion process.';
        header('Location: /inventory/public/login');
        exit();
      }
    } catch (Exception $e) {
      $userEmail = isset($currentUser['email']) ? $currentUser['email'] : 'unknown';
      error_log("Account deletion error for {$userEmail}: " . $e->getMessage());

      // Clear session context and redirect to login for safety
      session_destroy();
      session_start();

      // Check if account was actually deleted
      try {
        $masterConn = getMasterConnection();
        $stmt = $masterConn->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $stmt->execute([$userEmail]);
        $userExists = $stmt->fetchColumn() > 0;

        if (!$userExists) {
          // Account was actually deleted successfully
          $_SESSION['swal_success'] = true;
          $_SESSION['swal_message'] = 'Account Successfully Deleted|Your account and all associated data have been permanently deleted.|The deletion process completed successfully.';
          header('Location: /inventory/public/login');
          exit();
        }
      } catch (Exception $checkError) {
        error_log("Could not verify account deletion status: " . $checkError->getMessage());
      }

      if (strpos($e->getMessage(), 'Invalid password') !== false) {
        $_SESSION['swal_error'] = true;
        $_SESSION['swal_message'] = 'Invalid Password|The password you entered is incorrect.|Please log in again and try deleting your account with the correct password.';
      } elseif (strpos($e->getMessage(), 'not found') !== false) {
        $_SESSION['swal_error'] = true;
        $_SESSION['swal_message'] = 'Account Not Found|Your account was not found or has already been deleted.|No further action is required.';
      } else {
        $_SESSION['swal_error'] = true;
        $_SESSION['swal_message'] = 'Account Deletion Error|' . $e->getMessage() . '|Please try logging in again to retry the deletion process.';
      }

      header('Location: /inventory/public/login');
      exit();
    }
  }
}
