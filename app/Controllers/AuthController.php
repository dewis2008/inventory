<?php

namespace App\Controllers;

use App\Helpers\RateLimiter;
use Exception;

require_once __DIR__ . '/../../config/individual_user_tenant.php';
require_once __DIR__ . '/../../config/tenant_bootstrap.php';

class AuthController
{
  private $conn;

  public function __construct($conn)
  {
    $this->conn = $conn;
  }

  /**
   * Validate password strength
   */
  private function validatePassword($password)
  {
    $errors = [];

    if (strlen($password) < 8) {
      $errors[] = "Password must be at least 8 characters long";
    }

    if (!preg_match('/[A-Z]/', $password)) {
      $errors[] = "Password must contain at least one uppercase letter";
    }

    if (!preg_match('/[a-z]/', $password)) {
      $errors[] = "Password must contain at least one lowercase letter";
    }

    if (!preg_match('/[0-9]/', $password)) {
      $errors[] = "Password must contain at least one number";
    }

    if (!preg_match('/[!@#$%^&*()_+\-=\[\]{}|;:,.<>?]/', $password)) {
      $errors[] = "Password must contain at least one special character";
    }

    // Check for common patterns
    if (preg_match('/(.)\1{2,}/', $password)) {
      $errors[] = "Password cannot contain more than 2 consecutive identical characters";
    }

    // Check for sequential characters
    if (preg_match('/(?:012|123|234|345|456|567|678|789|890|abc|bcd|cde|def|efg|fgh|ghi|hij|ijk|jkl|klm|lmn|mno|nop|opq|pqr|qrs|rst|stu|tuv|uvw|vwx|wxy|xyz)/i', $password)) {
      $errors[] = "Password cannot contain sequential characters";
    }

    return $errors;
  }

  /**
   * Show login form
   */
  public function showLogin()
  {
    // If user is already logged in, redirect to dashboard
    if (self::isLoggedIn()) {
      // Double-check that tenant context is set
      if (!isset($_SESSION['tenant_id'])) {
        $currentUserId = self::getCurrentUserId();
        if ($currentUserId) {
          // Try to restore tenant context before redirecting
          try {
            // For individual user system, we need to find the tenant through master database
            $masterConn = getMasterConnection();
            $stmt = $masterConn->prepare("
              SELECT 
                t.id as tenant_id,
                t.name as tenant_name,
                t.database_name,
                gu.email
              FROM tenant_users tu
              JOIN tenants t ON tu.tenant_id = t.id  
              JOIN global_users gu ON t.admin_user_id = gu.id
              WHERE tu.user_id = ? AND tu.status = 'active' AND t.status = 'active'
              LIMIT 1
            ");
            $stmt->execute([$currentUserId]);
            $tenantInfo = $stmt->fetch(\PDO::FETCH_ASSOC);

            if ($tenantInfo) {
              require_once __DIR__ . '/../../config/tenant_bootstrap.php';
              \TenantBootstrap::setTenantContext($tenantInfo['tenant_id']);
            } else {
              // User/tenant relationship not found, clear the session
              session_destroy();
              goto show_login_form;
            }
          } catch (Exception $e) {
            error_log("Failed to restore tenant context in showLogin: " . $e->getMessage());
            // Clear the potentially broken session
            session_destroy();
            // Don't redirect, show login form instead
            goto show_login_form;
          }
        }
      }

      header('Location: /inventory/public/dashboard');
      exit();
    }

    show_login_form:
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

    $identifier = trim($_POST['username'] ?? ''); // Can be username or email
    $password = $_POST['password'] ?? '';
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    // Validate input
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

    // Initialize rate limiter
    RateLimiter::setConnection($this->conn);

    // Check rate limiting
    $rateLimitCheck = RateLimiter::isLoginAllowed($identifier, $ipAddress);
    if (!$rateLimitCheck['allowed']) {
      $_SESSION['errors'] = ['general' => $rateLimitCheck['message']];
      $_SESSION['form_data'] = ['username' => $identifier]; // Preserve username for form repopulation
      header('Location: /inventory/public/login');
      exit();
    }

    try {
      // Use individual user tenant login with username or email support
      require_once __DIR__ . '/../../config/individual_user_tenant.php';
      $result = \IndividualUserTenant::loginUser($identifier, $password);

      if ($result['success']) {
        $user = $result['user'];
        $tenantInfo = $result['tenant_info'];

        // Record successful login attempt
        RateLimiter::recordLoginAttempt($identifier, $ipAddress, true);

        // Clear any existing lockouts for this account
        RateLimiter::clearLockout($identifier);

        // Ensure tenant context is properly set
        if (!isset($_SESSION['tenant_id']) || $_SESSION['tenant_id'] != $tenantInfo['tenant_id']) {
          require_once __DIR__ . '/../../config/tenant_bootstrap.php';
          \TenantBootstrap::setTenantContext($tenantInfo['tenant_id']);
        }

        // Regenerate session ID for security BEFORE setting session data
        session_regenerate_id(true);

        // Create user session using standard PHP sessions
        try {
          $this->createUserSession($user);

          // Verify session establishment
          if (!self::isLoggedIn()) {
            error_log("Session verification failed after creation, using fallback");
            // Force legacy session creation as fallback
            $this->setLegacyUserSession($user, $tenantInfo);
          }

          $_SESSION['success'] = 'Welcome to your personal inventory system!';
          header('Location: /inventory/public/dashboard');
          exit();
        } catch (Exception $e) {
          error_log("Session creation failed: " . $e->getMessage());

          // Regenerate session ID for security
          session_regenerate_id(true);

          // Fallback to legacy session creation with explicit tenant context
          $this->setLegacyUserSession($user, $tenantInfo);

          $_SESSION['success'] = 'Welcome to your personal inventory system!';
          header('Location: /inventory/public/dashboard');
          exit();
        }
      } else {
        // Record failed login attempt
        RateLimiter::recordLoginAttempt($identifier, $ipAddress, false);

        $_SESSION['errors'] = ['general' => $result['message']];
        $_SESSION['form_data'] = ['username' => $identifier]; // Preserve username for form repopulation
        header('Location: /inventory/public/login');
        exit();
      }
    } catch (Exception $e) {
      // Record failed login attempt for exceptions too
      RateLimiter::recordLoginAttempt($identifier, $ipAddress, false);

      $_SESSION['errors'] = ['general' => 'Login failed: ' . $e->getMessage()];
      $_SESSION['form_data'] = ['username' => $identifier]; // Preserve username for form repopulation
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

    // Validate input with individual field errors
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
    // Simply destroy the current session
    session_destroy();
    session_start();
    $_SESSION['success'] = 'You have been logged out successfully.';

    // Clear tenant context and redirect to login
    require_once __DIR__ . '/../../config/tenant_bootstrap.php';
    \TenantBootstrap::clearTenantContext();
    header('Location: /inventory/public/login');
    exit();
  }

  /**
   * Check if user is logged in
   */
  public static function isLoggedIn()
  {
    if (session_status() === PHP_SESSION_NONE) {
      session_start();
    }
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
  }

  /**
   * Get current user data
   */
  public static function getCurrentUser()
  {
    if (session_status() === PHP_SESSION_NONE) {
      session_start();
    }

    if (!self::isLoggedIn()) {
      return null;
    }

    return [
      'user_id' => $_SESSION['user_id'] ?? null,
      'username' => $_SESSION['username'] ?? null,
      'first_name' => $_SESSION['first_name'] ?? null,
      'last_name' => $_SESSION['last_name'] ?? null,
      'email' => $_SESSION['email'] ?? null,
      'tenant_id' => $_SESSION['tenant_id'] ?? null
    ];
  }

  /**
   * Get current user ID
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
   */
  private function createUserSession($user)
  {
    if (session_status() === PHP_SESSION_NONE) {
      session_start();
    }

    // Regenerate session ID for security
    session_regenerate_id(true);

    // Set session variables
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['first_name'] = $user['first_name'] ?? '';
    $_SESSION['last_name'] = $user['last_name'] ?? '';
    $_SESSION['email'] = $user['email'];
    $_SESSION['tenant_id'] = $user['tenant_id'] ?? null;

    return session_id();
  }

  /**
   * Require login (redirect to login if not logged in)
   */
  public static function requireLogin()
  {
    if (!self::isLoggedIn()) {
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
        $_SESSION['errors'] = ['general' => 'Please log in to access this page.'];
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
   */
  public function deleteAccount()
  {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header('Location: /inventory/public/account/delete');
      exit();
    }

    if (!self::isLoggedIn()) {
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
      $currentUser = self::getCurrentUser();
      if (!$currentUser || !isset($currentUser['email'])) {
        throw new Exception("Unable to identify current user for deletion");
      }

      $email = $currentUser['email'];
      $userId = $currentUser['user_id'];

      // Log the account deletion activity BEFORE clearing sessions and deleting database
      try {
        require_once __DIR__ . '/../Helpers/ActivityLogger.php';
        \App\Helpers\ActivityLogger::log(
          'account',
          $currentUser['username'] ?? $email,
          'account_deletion_initiated',
          [
            'email' => $email,
            'deletion_time' => date('Y-m-d H:i:s'),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
          ],
          $userId
        );
      } catch (Exception $e) {
        // Don't fail deletion if logging fails
        error_log("Failed to log account deletion activity: " . $e->getMessage());
      }

      // FIRST: Clear all sessions to close any database connections
      session_destroy();

      // SECOND: Clear tenant context to close tenant database connections
      require_once __DIR__ . '/../../config/tenant_bootstrap.php';
      \TenantBootstrap::clearTenantContext();

      // THIRD: Now delete the account and database
      require_once __DIR__ . '/../../config/individual_user_tenant.php';
      $result = \IndividualUserTenant::deleteUserAccount($email, $password);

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

      // Check if this is a transaction error but the account might actually be deleted
      if (strpos($e->getMessage(), 'There is no active transaction') !== false) {
        // This might be a false error - check if account actually exists
        try {
          require_once __DIR__ . '/../../config/individual_user_tenant.php';
          $userTenant = \IndividualUserTenant::getUserTenant($userEmail);
          if (!$userTenant) {
            // Account was actually deleted successfully, show success message
            $_SESSION['swal_success'] = true;
            $_SESSION['swal_message'] = 'Account Successfully Deleted|Your account and all associated data have been permanently deleted despite a minor technical issue.|The deletion process completed successfully.';
            header('Location: /inventory/public/login');
            exit();
          }
        } catch (Exception $checkError) {
          error_log("Could not verify account deletion status: " . $checkError->getMessage());
        }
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

  /**
   * Fallback method to set legacy user session
   */
  private function setLegacyUserSession($user, $tenantInfo = null)
  {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['last_name'] = $user['last_name'];
    $_SESSION['logged_in'] = true;

    // Ensure tenant context is set if provided
    if ($tenantInfo) {
      $_SESSION['tenant_id'] = $tenantInfo['tenant_id'];
      $_SESSION['tenant_name'] = $tenantInfo['tenant_name'];
      $_SESSION['tenant_database'] = $tenantInfo['database_name'];
    }
  }
}
