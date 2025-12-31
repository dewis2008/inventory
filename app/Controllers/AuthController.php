<?php

namespace App\Controllers;

use App\Helpers\RateLimiter;
use App\Helpers\EmailHelper;
use App\Middleware\CsrfMiddleware;
use Exception;
use League\OAuth2\Client\Provider\Google;
use League\OAuth2\Client\Provider\Facebook;

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/security.php';
require_once __DIR__ . '/../../config/oauth.php';
require_once __DIR__ . '/../../config/email.php';
require_once __DIR__ . '/../../config/env.php';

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

  /**
   * Determine client IP, honoring proxy headers when present
   */
  private function getClientIp(): string
  {
    $candidates = ['HTTP_X_FORWARDED_FOR', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];

    foreach ($candidates as $key) {
      if (!empty($_SERVER[$key])) {
        // X-Forwarded-For may contain a comma-separated list; take the first
        $parts = explode(',', $_SERVER[$key]);
        return trim($parts[0]);
      }
    }

    return 'unknown';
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

    // Handle email not verified flag
    $emailNotVerified = $_SESSION['email_not_verified'] ?? false;
    $unverifiedEmail = $_SESSION['unverified_email'] ?? null;
    unset($_SESSION['email_not_verified'], $_SESSION['unverified_email']);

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

    // Validate CSRF token
    CsrfMiddleware::requireValidToken();

    // Get login credentials - email only
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $ipAddress = $this->getClientIp();

    // Validate input - ensure both fields are provided
    $errors = [];
    if (empty($email)) {
      $errors['email'] = 'Please enter your email';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $errors['email'] = 'Please enter a valid email address';
    }
    if (empty($password)) {
      $errors['password'] = 'Please enter your password';
    }

    if (!empty($errors)) {
      $_SESSION['errors'] = $errors;
      $_SESSION['form_data'] = ['email' => $email]; // Preserve email for form repopulation
      header('Location: /inventory/public/login');
      exit();
    }

    // Initialize rate limiter to prevent brute force attacks
    RateLimiter::setConnection($this->conn);

    // Check rate limiting - block excessive login attempts
    $rateLimitCheck = RateLimiter::isLoginAllowed($email, $ipAddress);
    if (!$rateLimitCheck['allowed']) {
      $_SESSION['errors'] = ['general' => $rateLimitCheck['message']];
      $_SESSION['form_data'] = ['email' => $email]; // Preserve email for form repopulation
      header('Location: /inventory/public/login');
      exit();
    }

    try {
      $manager = \SingleDatabaseManager::getInstance();
      $result = $manager->loginUser($email, $password);

      if ($result['success']) {
        $user = $result['user'];

        // Record successful login attempt
        RateLimiter::recordLoginAttempt($email, $ipAddress, true);

        // Clear any existing lockouts for this account
        RateLimiter::clearLockout($email);

        // Regenerate session ID for security
        session_regenerate_id(true);

        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['last_name'] = $user['last_name'];
        $_SESSION['user_database'] = $user['database_name'] ?? null; // Store user's database name if exists
        $_SESSION['created_at'] = $user['created_at'] ?? null;
        $_SESSION['oauth_provider'] = $user['oauth_provider'] ?? null;
        $_SESSION['auth_method'] = !empty($_SESSION['oauth_provider']) ? 'oauth' : 'password';

        // Handle Remember Me functionality
        if (isset($_POST['remember_me']) && $_POST['remember_me'] == '1') {
          $this->createRememberMeToken($user['id']);
        }

        header('Location: /inventory/public/dashboard');
        exit();
      } else {
        // Record failed login attempt (but not for unverified email - that's not a security issue)
        if (!isset($result['email_not_verified']) || !$result['email_not_verified']) {
          RateLimiter::recordLoginAttempt($email, $ipAddress, false);
        }

        $_SESSION['errors'] = ['general' => $result['message']];
        $_SESSION['form_data'] = ['email' => $email];

        // Pass email_not_verified flag to show resend link
        if (isset($result['email_not_verified']) && $result['email_not_verified']) {
          $_SESSION['email_not_verified'] = true;
          $_SESSION['unverified_email'] = $email;
        }

        header('Location: /inventory/public/login');
        exit();
      }
    } catch (Exception $e) {
      // Record failed login attempt for exceptions too
      RateLimiter::recordLoginAttempt($email, $ipAddress, false);

      $_SESSION['errors'] = ['general' => 'Login failed: ' . $e->getMessage()];
      $_SESSION['form_data'] = ['email' => $email];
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

    // Get reCAPTCHA site key
    $recaptchaSiteKey = \RecaptchaConfig::getSiteKey();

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

    // Validate CSRF token
    CsrfMiddleware::requireValidToken();

    // Sanitize and retrieve form inputs
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $recaptchaResponse = $_POST['g-recaptcha-response'] ?? '';

    // Validate input with individual field errors for better UX
    $errors = [];

    // Validate reCAPTCHA first
    if (empty($recaptchaResponse)) {
      $errors['recaptcha'] = 'Please complete the reCAPTCHA verification';
    } else {
      $remoteIp = $_SERVER['REMOTE_ADDR'] ?? null;
      $recaptchaResult = \RecaptchaConfig::verify($recaptchaResponse, $remoteIp);

      if (!$recaptchaResult['success']) {
        $errorCodes = $recaptchaResult['error_codes'];
        if (in_array('timeout-or-duplicate', $errorCodes)) {
          $errors['recaptcha'] = 'reCAPTCHA has expired. Please try again.';
        } else {
          $errors['recaptcha'] = 'reCAPTCHA verification failed. Please try again.';
        }
        error_log('reCAPTCHA verification failed: ' . implode(', ', $errorCodes));
      }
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
        'email' => $email,
        'first_name' => $firstName,
        'last_name' => $lastName
      ];
      header('Location: /inventory/public/register');
      exit();
    }

    try {
      // Create user with their own database
      $manager = \SingleDatabaseManager::getInstance();

      // Prepare user data for account creation
      $userData = [
        'email' => $email,
        'password' => $password,
        'first_name' => $firstName,
        'last_name' => $lastName
      ];

      // Create the user account and their isolated database
      $result = $manager->createUser($userData);

      if ($result['success']) {
        // Send verification email if email is not already verified (OAuth users are auto-verified)
        if (!$result['email_verified'] && isset($result['verification_token'])) {
          $userName = trim($firstName . ' ' . $lastName);
          $emailSent = EmailHelper::sendEmailVerification($email, $userName, $result['verification_token']);

          if ($emailSent) {
            $_SESSION['success'] = 'Registration successful! Please check your email to verify your account before logging in.';
          } else {
            $_SESSION['success'] = 'Registration successful! However, we couldn\'t send the verification email. Please contact support.';
            error_log("Failed to send verification email to {$email}");
          }
        } else {
          $_SESSION['success'] = 'Registration successful! Your personal inventory database has been created. Please log in.';
        }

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
   * Destroys the user session
   */
  public function logout()
  {
    // Clear remember me token if it exists
    self::clearRememberMe();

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
    $oauthProvider = $_SESSION['oauth_provider'] ?? null;

    if (($createdAt === null || $oauthProvider === null) && isset($_SESSION['user_id'])) {
      try {
        $masterConn = \getMasterConnection();
        $stmt = $masterConn->prepare("SELECT created_at, oauth_providers FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $row = $stmt->fetch();
        if ($row && isset($row['created_at'])) {
          $createdAt = $row['created_at'];
          $_SESSION['created_at'] = $createdAt;
        }
        if ($row && !empty($row['oauth_providers'])) {
          $providers = json_decode($row['oauth_providers'], true);
          if (is_array($providers) && !empty($providers)) {
            $oauthProvider = $providers[0]['provider'] ?? null;
            $_SESSION['oauth_provider'] = $oauthProvider;
          }
        }
      } catch (\Exception $e) {
        // ignore fallback errors
      }
    }

    // Derive auth method if not already set
    $authMethod = $_SESSION['auth_method'] ?? null;
    if ($authMethod === null && $oauthProvider) {
      $authMethod = 'oauth';
      $_SESSION['auth_method'] = $authMethod;
    } elseif ($authMethod === null) {
      $authMethod = 'password';
      $_SESSION['auth_method'] = $authMethod;
    }

    // Return array of user information from session
    return [
      'user_id' => $_SESSION['user_id'] ?? null,
      'first_name' => $_SESSION['first_name'] ?? null,
      'last_name' => $_SESSION['last_name'] ?? null,
      'email' => $_SESSION['email'] ?? null,
      'user_database' => $_SESSION['user_database'] ?? null,
      'created_at' => $createdAt,
      'oauth_provider' => $oauthProvider,
      'auth_method' => $authMethod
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
    $_SESSION['first_name'] = $user['first_name'] ?? '';
    $_SESSION['last_name'] = $user['last_name'] ?? '';
    $_SESSION['email'] = $user['email'];
    $_SESSION['user_database'] = $user['database_name'] ?? null;
    $_SESSION['created_at'] = $user['created_at'] ?? $_SESSION['created_at'] ?? null;
    $_SESSION['oauth_provider'] = $user['oauth_provider'] ?? null;
    $_SESSION['auth_method'] = !empty($_SESSION['oauth_provider']) ? 'oauth' : 'password';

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

      $stmt = $masterConn->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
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

    // Validate CSRF token
    CsrfMiddleware::requireValidToken();

    $confirmation = $_POST['confirmation'] ?? '';

    // Validate input - require explicit confirmation
    $errors = [];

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

      // Delete webhooks associated with the user
      try {
        require_once __DIR__ . '/../Models/WooCommerceWebhook.php';
        $webhookModel = new \App\Models\WooCommerceWebhook($userId);
        $webhookModel->deleteAllForUser();
      } catch (Exception $e) {
        error_log("Failed to delete webhooks for user {$userId}: " . $e->getMessage());
        // Continue with account deletion even if webhook deletion fails
      }

      // FIRST: Clear all sessions to close any database connections
      // This is critical to prevent "database in use" errors
      session_destroy();

      // SECOND: Now delete the account and database
      $manager = \SingleDatabaseManager::getInstance();
      $result = $manager->deleteUser($email);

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

      if (strpos($e->getMessage(), 'not found') !== false) {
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
   * Redirect to Google OAuth
   */
  public function redirectToGoogle()
  {
    try {
      // Check if Google OAuth is configured
      if (!\OAuthConfig::isGoogleConfigured()) {
        $_SESSION['errors'] = ['general' => 'Google authentication is not configured. Please contact administrator.'];
        header('Location: /inventory/public/login');
        exit();
      }

      $provider = new Google(\OAuthConfig::getGoogleConfig());

      // Generate state for CSRF protection
      $state = bin2hex(random_bytes(16));
      $_SESSION['oauth_state'] = $state;

      $authUrl = $provider->getAuthorizationUrl([
        'state' => $state,
        'scope' => ['email', 'profile']
      ]);

      header('Location: ' . $authUrl);
      exit();
    } catch (Exception $e) {
      error_log("Google OAuth redirect error: " . $e->getMessage());
      $_SESSION['errors'] = ['general' => 'Failed to connect to Google. Please try again.'];
      header('Location: /inventory/public/login');
      exit();
    }
  }

  /**
   * Handle Google OAuth callback
   */
  public function handleGoogleCallback()
  {
    try {
      // Validate state to prevent CSRF
      if (
        empty($_GET['state']) ||
        empty($_SESSION['oauth_state']) ||
        $_GET['state'] !== $_SESSION['oauth_state']
      ) {
        throw new Exception('Invalid state parameter');
      }

      // Clear state
      unset($_SESSION['oauth_state']);

      // Check for errors from OAuth provider
      if (isset($_GET['error'])) {
        throw new Exception('OAuth error: ' . ($_GET['error_description'] ?? $_GET['error']));
      }

      if (empty($_GET['code'])) {
        throw new Exception('No authorization code received');
      }

      $provider = new Google(\OAuthConfig::getGoogleConfig());

      // Get access token
      $token = $provider->getAccessToken('authorization_code', [
        'code' => $_GET['code']
      ]);

      // Get user details
      $googleUser = $provider->getResourceOwner($token);
      $googleData = $googleUser->toArray();

      // Extract user information
      $email = $googleData['email'] ?? null;
      $googleId = $googleData['sub'] ?? $googleData['id'] ?? null;
      $firstName = $googleData['given_name'] ?? '';
      $lastName = $googleData['family_name'] ?? '';
      $fullName = $googleData['name'] ?? '';

      if (!$email || !$googleId) {
        throw new Exception('Unable to retrieve email or user ID from Google');
      }

      // Process OAuth login/registration
      $this->processOAuthLogin('google', $googleId, $email, $firstName, $lastName, $fullName);
    } catch (Exception $e) {
      error_log("Google OAuth callback error: " . $e->getMessage());
      $_SESSION['errors'] = ['general' => 'Google authentication failed: ' . $e->getMessage()];
      header('Location: /inventory/public/login');
      exit();
    }
  }

  /**
   * Redirect to Facebook OAuth
   */
  public function redirectToFacebook()
  {
    try {
      // Check if Facebook OAuth is configured
      if (!\OAuthConfig::isFacebookConfigured()) {
        $_SESSION['errors'] = ['general' => 'Facebook authentication is not configured. Please contact administrator.'];
        header('Location: /inventory/public/login');
        exit();
      }

      $provider = new Facebook(\OAuthConfig::getFacebookConfig());

      // Generate state for CSRF protection
      $state = bin2hex(random_bytes(16));
      $_SESSION['oauth_state'] = $state;

      $authUrl = $provider->getAuthorizationUrl([
        'state' => $state,
        'scope' => ['email', 'public_profile']
      ]);

      header('Location: ' . $authUrl);
      exit();
    } catch (Exception $e) {
      error_log("Facebook OAuth redirect error: " . $e->getMessage());
      $_SESSION['errors'] = ['general' => 'Failed to connect to Facebook. Please try again.'];
      header('Location: /inventory/public/login');
      exit();
    }
  }

  /**
   * Handle Facebook OAuth callback
   */
  public function handleFacebookCallback()
  {
    try {
      // Validate state to prevent CSRF
      if (
        empty($_GET['state']) ||
        empty($_SESSION['oauth_state']) ||
        $_GET['state'] !== $_SESSION['oauth_state']
      ) {
        throw new Exception('Invalid state parameter');
      }

      // Clear state
      unset($_SESSION['oauth_state']);

      // Check for errors from OAuth provider
      if (isset($_GET['error'])) {
        throw new Exception('OAuth error: ' . ($_GET['error_description'] ?? $_GET['error']));
      }

      if (empty($_GET['code'])) {
        throw new Exception('No authorization code received');
      }

      $provider = new Facebook(\OAuthConfig::getFacebookConfig());

      // Get access token
      $token = $provider->getAccessToken('authorization_code', [
        'code' => $_GET['code']
      ]);

      // Get user details
      $facebookUser = $provider->getResourceOwner($token);
      $facebookData = $facebookUser->toArray();

      // Extract user information
      $email = $facebookData['email'] ?? null;
      $facebookId = $facebookData['id'] ?? null;
      $firstName = $facebookData['first_name'] ?? '';
      $lastName = $facebookData['last_name'] ?? '';
      $fullName = $facebookData['name'] ?? '';

      if (!$email) {
        throw new Exception('Unable to retrieve email from Facebook. Please ensure you granted email permission.');
      }

      if (!$facebookId) {
        throw new Exception('Unable to retrieve user ID from Facebook');
      }

      // Process OAuth login/registration
      $this->processOAuthLogin('facebook', $facebookId, $email, $firstName, $lastName, $fullName);
    } catch (Exception $e) {
      error_log("Facebook OAuth callback error: " . $e->getMessage());
      $_SESSION['errors'] = ['general' => 'Facebook authentication failed: ' . $e->getMessage()];
      header('Location: /inventory/public/login');
      exit();
    }
  }

  /**
   * Process OAuth login/registration
   * Handles both new user creation and linking to existing accounts
   * 
   * @param string $provider OAuth provider (google, facebook)
   * @param string $providerId OAuth provider user ID
   * @param string $email User email
   * @param string $firstName User first name
   * @param string $lastName User last name
   * @param string $fullName User full name
   */
  private function processOAuthLogin($provider, $providerId, $email, $firstName, $lastName, $fullName)
  {
    try {
      $manager = \SingleDatabaseManager::getInstance();

      // Check if user already exists with this OAuth ID
      $user = $manager->findUserByOAuthId($provider, $providerId);

      if ($user) {
        // User exists with OAuth ID, log them in
        $user['oauth_provider'] = $user['oauth_provider'] ?? $provider;
        $this->createOAuthSession($user);
        header('Location: /inventory/public/dashboard');
        exit();
      }

      // Check if user exists with this email
      $masterConn = getMasterConnection();
      $stmt = $masterConn->prepare("SELECT id, email, first_name, last_name, created_at FROM users WHERE email = ?");
      $stmt->execute([$email]);
      $existingUser = $stmt->fetch();

      if ($existingUser) {
        // User exists with same email - link OAuth account
        $manager->linkOAuthProvider($existingUser['id'], $provider, $providerId);

        // Log user in
        $existingUser['oauth_provider'] = $provider;
        $this->createOAuthSession($existingUser);
        header('Location: /inventory/public/dashboard');
        exit();
      }

      // New user - create account

      // Split full name if first/last names are empty
      if (empty($firstName) && empty($lastName) && !empty($fullName)) {
        $nameParts = explode(' ', $fullName, 2);
        $firstName = $nameParts[0] ?? '';
        $lastName = $nameParts[1] ?? '';
      }

      $userData = [
        'email' => $email,
        'first_name' => $firstName,
        'last_name' => $lastName,
        'oauth_provider' => $provider,
        'oauth_id' => $providerId
      ];

      $result = $manager->createUser($userData);

      if ($result['success']) {
        // Get created user
        $stmt = $masterConn->prepare("SELECT id, email, first_name, last_name, created_at FROM users WHERE id = ?");
        $stmt->execute([$result['user_id']]);
        $newUser = $stmt->fetch();

        // Log user in
        $newUser['oauth_provider'] = $provider;
        $this->createOAuthSession($newUser);
        header('Location: /inventory/public/dashboard');
        exit();
      } else {
        throw new Exception('Failed to create user account');
      }
    } catch (Exception $e) {
      error_log("OAuth login processing error: " . $e->getMessage());
      throw $e;
    }
  }

  /**
   * Create session for OAuth authenticated user
   * 
   * @param array $user User data from database
   */
  private function createOAuthSession($user)
  {
    // Regenerate session ID for security
    session_regenerate_id(true);

    // Set session variables
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['last_name'] = $user['last_name'];
    $_SESSION['user_database'] = $user['database_name'] ?? null;
    $_SESSION['created_at'] = $user['created_at'] ?? null;
    $_SESSION['oauth_provider'] = $user['oauth_provider'] ?? ($_SESSION['oauth_provider'] ?? null);
    $_SESSION['auth_method'] = 'oauth';

    // Update last login
    try {
      $masterConn = getMasterConnection();
      $stmt = $masterConn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
      $stmt->execute([$user['id']]);
    } catch (Exception $e) {
      error_log("Failed to update last login: " . $e->getMessage());
    }
  }

  /**
   * Show forgot password form
   */
  public function showForgotPassword()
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

    require_once __DIR__ . '/../Views/auth/forgot-password.php';
  }

  /**
   * Send password reset code via email
   */
  public function sendResetCode()
  {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header('Location: /inventory/public/forgot-password');
      exit();
    }

    // Validate CSRF token
    CsrfMiddleware::requireValidToken();

    $email = trim($_POST['email'] ?? '');

    // Validate input
    $errors = [];
    if (empty($email)) {
      $errors['email'] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $errors['email'] = 'Please enter a valid email address';
    }

    if (!empty($errors)) {
      $_SESSION['errors'] = $errors;
      $_SESSION['form_data'] = ['email' => $email];
      header('Location: /inventory/public/forgot-password');
      exit();
    }

    try {
      // Ensure auth tables exist
      $manager = \SingleDatabaseManager::getInstance();
      $manager->ensureAuthTablesExist();

      $masterConn = getMasterConnection();

      // Check if user exists
      $stmt = $masterConn->prepare("SELECT id, first_name, last_name FROM users WHERE email = ?");
      $stmt->execute([$email]);
      $user = $stmt->fetch();

      if (!$user) {
        // Email doesn't exist in the database
        $_SESSION['error'] = 'No account found with this email address.';
        $_SESSION['form_data'] = ['email' => $email];
        header('Location: /inventory/public/forgot-password');
        exit();
      }

      // Generate 6-digit code
      $code = EmailHelper::generateVerificationCode();

      // Set expiration (15 minutes from now)
      $expiresAt = date('Y-m-d H:i:s', strtotime('+15 minutes'));

      // Invalidate any existing codes for this user
      $stmt = $masterConn->prepare("UPDATE password_reset_codes SET used = 1 WHERE user_id = ?");
      $stmt->execute([$user['id']]);

      // Store new code in database
      $stmt = $masterConn->prepare("
        INSERT INTO password_reset_codes (user_id, code, expires_at) 
        VALUES (?, ?, ?)
      ");
      $stmt->execute([$user['id'], $code, $expiresAt]);

      // Send email with code
      $userName = trim($user['first_name'] . ' ' . $user['last_name']);
      $emailSent = EmailHelper::sendPasswordResetCode($email, $userName, $code);

      if ($emailSent) {
        $_SESSION['success'] = 'A verification code has been sent to your email. Please check your inbox.';
      } else {
        $_SESSION['error'] = 'Failed to send verification code. Please try again later.';
        error_log("Failed to send password reset email to {$email}");
      }

      header('Location: /inventory/public/reset-password');
      exit();
    } catch (Exception $e) {
      error_log("Password reset code generation error: " . $e->getMessage());
      $_SESSION['error'] = 'An error occurred. Please try again later.';
      header('Location: /inventory/public/forgot-password');
      exit();
    }
  }

  /**
   * Show reset password form
   */
  public function showResetPassword()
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

    require_once __DIR__ . '/../Views/auth/reset-password.php';
  }

  /**
   * Verify code and reset password
   */
  public function resetPassword()
  {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header('Location: /inventory/public/reset-password');
      exit();
    }

    // Validate CSRF token
    CsrfMiddleware::requireValidToken();

    $code = trim($_POST['code'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validate input
    $errors = [];

    if (empty($code)) {
      $errors['code'] = 'Verification code is required';
    } elseif (!preg_match('/^[0-9]{6}$/', $code)) {
      $errors['code'] = 'Invalid verification code format';
    }

    if (empty($password)) {
      $errors['password'] = 'Password is required';
    } else {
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
      $_SESSION['form_data'] = ['code' => $code];
      header('Location: /inventory/public/reset-password');
      exit();
    }

    try {
      $masterConn = getMasterConnection();

      // Find valid code
      $stmt = $masterConn->prepare("
        SELECT user_id, expires_at 
        FROM password_reset_codes 
        WHERE code = ? AND used = 0
        ORDER BY created_at DESC 
        LIMIT 1
      ");
      $stmt->execute([$code]);
      $resetCode = $stmt->fetch();

      if (!$resetCode) {
        $_SESSION['errors'] = ['code' => 'Invalid or already used verification code'];
        $_SESSION['form_data'] = ['code' => $code];
        header('Location: /inventory/public/reset-password');
        exit();
      }

      // Check if code has expired
      if (strtotime($resetCode['expires_at']) < time()) {
        $_SESSION['errors'] = ['code' => 'Verification code has expired. Please request a new one.'];
        header('Location: /inventory/public/reset-password');
        exit();
      }

      // Get current password hash to check if new password is the same
      $stmt = $masterConn->prepare("SELECT password_hash FROM users WHERE id = ?");
      $stmt->execute([$resetCode['user_id']]);
      $user = $stmt->fetch();

      // Check if new password is the same as current password
      if ($user && !empty($user['password_hash']) && password_verify($password, $user['password_hash'])) {
        $_SESSION['errors'] = ['password' => 'New password cannot be the same as your current password. Please choose a different password.'];
        $_SESSION['form_data'] = ['code' => $code];
        header('Location: /inventory/public/reset-password');
        exit();
      }

      // Update password
      $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
      $stmt = $masterConn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
      $stmt->execute([$hashedPassword, $resetCode['user_id']]);

      // Mark code as used
      $stmt = $masterConn->prepare("UPDATE password_reset_codes SET used = 1 WHERE code = ?");
      $stmt->execute([$code]);

      // Clear any remember me tokens for this user (force re-login)
      $stmt = $masterConn->prepare("DELETE FROM remember_me_tokens WHERE user_id = ?");
      $stmt->execute([$resetCode['user_id']]);

      $_SESSION['success'] = 'Password reset successful! You can now log in with your new password.';
      header('Location: /inventory/public/login');
      exit();
    } catch (Exception $e) {
      error_log("Password reset error: " . $e->getMessage());
      $_SESSION['error'] = 'An error occurred while resetting your password. Please try again.';
      header('Location: /inventory/public/reset-password');
      exit();
    }
  }

  /**
   * Create remember me token and set cookie
   * 
   * @param int $userId User ID
   */
  private function createRememberMeToken($userId)
  {
    try {
      // Ensure auth tables exist
      $manager = \SingleDatabaseManager::getInstance();
      $manager->ensureAuthTablesExist();

      $masterConn = getMasterConnection();

      // Generate secure token
      $token = bin2hex(random_bytes(32));

      // Set expiration (30 days from now)
      $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));

      // Store token in database
      $stmt = $masterConn->prepare("
        INSERT INTO remember_me_tokens (user_id, token, expires_at) 
        VALUES (?, ?, ?)
      ");
      $stmt->execute([$userId, $token, $expiresAt]);

      // Set cookie (30 days)
      setcookie(
        'remember_me_token',
        $token,
        [
          'expires' => strtotime('+30 days'),
          'path' => '/inventory/public/',
          'domain' => '',
          'secure' => false, // Set to true in production with HTTPS
          'httponly' => true,
          'samesite' => 'Lax'
        ]
      );

      return true;
    } catch (Exception $e) {
      error_log("Remember me token creation error: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Check and process remember me token for auto-login
   * Should be called before routing
   * 
   * @return bool True if auto-login successful
   */
  public static function checkRememberMe()
  {
    // Skip if already logged in
    if (self::isLoggedIn()) {
      return false;
    }

    // Check if remember me cookie exists
    if (!isset($_COOKIE['remember_me_token'])) {
      return false;
    }

    try {
      $token = $_COOKIE['remember_me_token'];

      // Ensure auth tables exist
      $manager = \SingleDatabaseManager::getInstance();
      $manager->ensureAuthTablesExist();

      $masterConn = getMasterConnection();

      // Find valid token
      $stmt = $masterConn->prepare("
        SELECT rt.user_id, rt.expires_at, u.* 
        FROM remember_me_tokens rt
        JOIN users u ON rt.user_id = u.id
        WHERE rt.token = ?
      ");
      $stmt->execute([$token]);
      $result = $stmt->fetch();

      if (!$result) {
        // Invalid token, clear cookie
        setcookie('remember_me_token', '', time() - 3600, '/inventory/public/');
        return false;
      }

      // Check if token has expired
      if (strtotime($result['expires_at']) < time()) {
        // Expired token, delete from DB and clear cookie
        $stmt = $masterConn->prepare("DELETE FROM remember_me_tokens WHERE token = ?");
        $stmt->execute([$token]);
        setcookie('remember_me_token', '', time() - 3600, '/inventory/public/');
        return false;
      }

      // Valid token - log user in
      session_regenerate_id(true);

      $_SESSION['user_id'] = $result['id'];
      $_SESSION['email'] = $result['email'];
      $_SESSION['first_name'] = $result['first_name'];
      $_SESSION['last_name'] = $result['last_name'];
      $_SESSION['user_database'] = $result['database_name'] ?? null;
      $_SESSION['created_at'] = $result['created_at'] ?? null;

      // Parse oauth_providers JSON to get the provider
      $oauthProvider = null;
      if (!empty($result['oauth_providers'])) {
        $providers = json_decode($result['oauth_providers'], true);
        if (is_array($providers) && !empty($providers)) {
          $oauthProvider = $providers[0]['provider'] ?? null;
        }
      }
      $_SESSION['oauth_provider'] = $oauthProvider;
      $_SESSION['auth_method'] = !empty($oauthProvider) ? 'oauth' : 'password';
      $_SESSION['auto_login'] = true; // Flag to indicate auto-login

      return true;
    } catch (Exception $e) {
      error_log("Remember me check error: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Clear remember me token (on logout)
   */
  public static function clearRememberMe()
  {
    if (isset($_COOKIE['remember_me_token'])) {
      try {
        $token = $_COOKIE['remember_me_token'];
        $masterConn = getMasterConnection();

        // Delete token from database
        $stmt = $masterConn->prepare("DELETE FROM remember_me_tokens WHERE token = ?");
        $stmt->execute([$token]);
      } catch (Exception $e) {
        error_log("Remember me cleanup error: " . $e->getMessage());
      }

      // Clear cookie
      setcookie('remember_me_token', '', time() - 3600, '/inventory/public/');
    }
  }

  /**
   * Verify email address with token
   */
  public function verifyEmail()
  {
    // Get token from query string
    $token = $_GET['token'] ?? '';

    if (empty($token)) {
      $_SESSION['error'] = 'Invalid verification link. No token provided.';
      header('Location: /inventory/public/login');
      exit();
    }

    try {
      $manager = \SingleDatabaseManager::getInstance();
      $result = $manager->verifyEmail($token);

      if ($result['success']) {
        if (isset($result['already_verified']) && $result['already_verified']) {
          $_SESSION['success'] = 'Your email is already verified. You can log in now.';
        } else {
          $_SESSION['success'] = 'Email verified successfully! You can now log in to your account.';
        }
        header('Location: /inventory/public/login');
        exit();
      } else {
        // Check if token expired
        if (isset($result['expired']) && $result['expired']) {
          $_SESSION['error'] = $result['message'];
          $_SESSION['show_resend'] = true;
          header('Location: /inventory/public/resend-verification');
          exit();
        }

        $_SESSION['error'] = $result['message'];
        header('Location: /inventory/public/login');
        exit();
      }
    } catch (Exception $e) {
      error_log("Email verification error: " . $e->getMessage());
      $_SESSION['error'] = 'An error occurred during email verification. Please try again.';
      header('Location: /inventory/public/login');
      exit();
    }
  }

  /**
   * Show resend verification email form
   */
  public function showResendVerification()
  {
    // If user is already logged in, redirect to dashboard
    if (self::isLoggedIn()) {
      header('Location: /inventory/public/dashboard');
      exit();
    }

    $error = $_SESSION['error'] ?? null;
    $errors = $_SESSION['errors'] ?? null;
    $formData = $_SESSION['form_data'] ?? null;
    $showResend = $_SESSION['show_resend'] ?? false;
    unset($_SESSION['error'], $_SESSION['errors'], $_SESSION['form_data'], $_SESSION['show_resend']);

    $success = $_SESSION['success'] ?? null;
    unset($_SESSION['success']);

    require_once __DIR__ . '/../Views/auth/resend-verification.php';
  }

  /**
   * Resend verification email
   */
  public function resendVerification()
  {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header('Location: /inventory/public/resend-verification');
      exit();
    }

    // Validate CSRF token
    CsrfMiddleware::requireValidToken();

    $email = trim($_POST['email'] ?? '');

    // Validate input
    $errors = [];
    if (empty($email)) {
      $errors['email'] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $errors['email'] = 'Please enter a valid email address';
    }

    if (!empty($errors)) {
      $_SESSION['errors'] = $errors;
      $_SESSION['form_data'] = ['email' => $email];
      header('Location: /inventory/public/resend-verification');
      exit();
    }

    try {
      $manager = \SingleDatabaseManager::getInstance();
      $result = $manager->resendVerificationEmail($email);

      if ($result['success']) {
        // Send email
        $emailSent = EmailHelper::sendEmailVerification($email, $result['user_name'], $result['verification_token']);

        if ($emailSent) {
          $_SESSION['success'] = 'Verification email sent! Please check your inbox.';
        } else {
          $_SESSION['error'] = 'Failed to send verification email. Please try again later.';
          error_log("Failed to resend verification email to {$email}");
        }
      } else {
        $_SESSION['error'] = $result['message'];
      }

      header('Location: /inventory/public/resend-verification');
      exit();
    } catch (Exception $e) {
      error_log("Resend verification error: " . $e->getMessage());
      $_SESSION['error'] = 'An error occurred. Please try again later.';
      header('Location: /inventory/public/resend-verification');
      exit();
    }
  }
}
