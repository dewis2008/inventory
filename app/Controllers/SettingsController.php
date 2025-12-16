<?php

namespace App\Controllers;

use App\Models\Settings;
use App\Models\Currency;

/**
 * SettingsController
 * 
 * Handles user settings and account management
 * Extends BaseController to inherit all helper traits
 */
class SettingsController extends BaseController
{
  private $settingsModel;
  private $currencyModel;

  /**
   * Constructor
   * 
   * @param PDO $conn Database connection object
   */
  public function __construct($conn)
  {
    parent::__construct($conn);
    $userId = $_SESSION['user_id'] ?? null;
    $this->settingsModel = new Settings($conn, $userId);
    $this->currencyModel = new Currency($conn);

    // Ensure settings table exists
    $this->settingsModel->createTableIfNotExists();

    // Ensure currencies table exists and is seeded
    $this->currencyModel->createTableIfNotExists();
    $this->currencyModel->seedIfEmpty();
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

    // Enrich with security-related metadata for the profile tab
    $lastLoginDisplay = 'N/A';
    $loginLocationDisplay = 'Not available';

    try {
      $dbManager = \SingleDatabaseManager::getInstance();
      $masterConn = $dbManager->getMasterConnection();

      // Grab the freshest user fields (including last_login) from the master DB
      $userStmt = $masterConn->prepare("SELECT email, last_login FROM users WHERE id = ?");
      $userStmt->execute([$userId]);
      $userRow = $userStmt->fetch();

      if ($userRow) {
        // Keep session-sourced fields but merge in DB values we need for the view
        $currentUser['email'] = $currentUser['email'] ?? $userRow['email'] ?? null;
        $currentUser['last_login'] = $userRow['last_login'] ?? null;

        if (!empty($userRow['last_login'])) {
          $lastLoginDisplay = date('M j, Y - g:i A', strtotime($userRow['last_login']));
        }

        // Pull the last successful login attempt to show the originating IP
        $identifier = $userRow['email'];
        if (!empty($identifier)) {
          $attemptStmt = $masterConn->prepare("
            SELECT ip_address 
            FROM login_attempts 
            WHERE identifier = ? AND success = 1 
            ORDER BY attempt_time DESC 
            LIMIT 1
          ");
          $attemptStmt->execute([$identifier]);
          $lastAttempt = $attemptStmt->fetch();

          if ($lastAttempt && !empty($lastAttempt['ip_address'])) {
            $loginLocationDisplay = $lastAttempt['ip_address'];
            $currentUser['last_login_ip'] = $lastAttempt['ip_address'];
          }
        }
      }
    } catch (\Exception $e) {
      // If these lookups fail, fall back to the default placeholders without blocking the page
      error_log('Failed to load login metadata: ' . $e->getMessage());
    }

    // Convert the raw IP into a human-friendly location if possible
    if (!empty($loginLocationDisplay) && $loginLocationDisplay !== 'Not available') {
      $loginLocationDisplay = $this->resolveLoginLocation($loginLocationDisplay);
    }

    // Get current settings
    $currentSettings = $this->settingsModel->getAll();
    $defaults = Settings::getDefaults();
    $settings = array_merge($defaults, $currentSettings);

    // Get all active currencies from database
    $currencies = $this->currencyModel->getAll(true);

    $isOAuthUser = (($currentUser['auth_method'] ?? '') === 'oauth') || !empty($currentUser['oauth_provider']);

    // Render settings view
    $this->render('settings/index.php', [
      'currentUser' => $currentUser,
      'pageTitle' => 'Settings',
      'settings' => $settings,
      'currencies' => $currencies,
      'lastLoginDisplay' => $lastLoginDisplay,
      'loginLocationDisplay' => $loginLocationDisplay,
      'isOAuthUser' => $isOAuthUser
    ]);
  }

  /**
   * Save inventory settings via AJAX
   */
  public function saveInventorySettings()
  {
    $userId = $this->requireAuth();

    try {
      $input = json_decode(file_get_contents('php://input'), true);

      if (!$input) {
        throw new \Exception('Invalid input data');
      }

      // Validate currency code exists
      if (isset($input['defaultCurrency'])) {
        $currencyExists = $this->currencyModel->getByCode($input['defaultCurrency']);
        if (!$currencyExists) {
          throw new \Exception('Invalid currency code selected');
        }
      }

      // Validate and normalize low stock threshold (server-side guard against bypassing client checks)
      $maxLowStockThreshold = 99999;
      $rawThreshold = $input['lowStockThreshold'] ?? null;
      $lowStockThreshold = filter_var($rawThreshold, FILTER_VALIDATE_INT);

      if ($lowStockThreshold === false) {
        throw new \Exception('Low stock threshold must be an integer');
      }

      if ($lowStockThreshold < 0 || $lowStockThreshold > $maxLowStockThreshold) {
        throw new \Exception('Low stock threshold must be between 0 and 99,999');
      }

      // Define settings with their data types
      $settingsToSave = [
        'low_stock_threshold' => [
          'value' => $lowStockThreshold,
          'type' => 'number'
        ],
        'default_currency' => [
          'value' => $input['defaultCurrency'] ?? 'USD',
          'type' => 'string'
        ],
        'enable_low_stock_email' => [
          'value' => isset($input['enableLowStockEmail']) ? (int)$input['enableLowStockEmail'] : 0,
          'type' => 'number'
        ],
      ];

      $result = $this->settingsModel->setMultiple($settingsToSave);

      if ($result) {
        $this->jsonResponse([
          'success' => true,
          'message' => 'Settings saved successfully'
        ]);
      } else {
        throw new \Exception('Failed to save settings');
      }
    } catch (\Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Reset settings to defaults via AJAX
   */
  public function resetInventorySettings()
  {
    $userId = $this->requireAuth();

    try {
      $result = $this->settingsModel->resetToDefaults();

      if ($result) {
        $this->jsonResponse([
          'success' => true,
          'message' => 'Settings reset to defaults successfully',
          'defaults' => Settings::getDefaults()
        ]);
      } else {
        throw new \Exception('Failed to reset settings');
      }
    } catch (\Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Get current inventory settings via AJAX
   */
  public function getInventorySettings()
  {
    $userId = $this->requireAuth();

    try {
      $settings = $this->settingsModel->getAll();
      $defaults = Settings::getDefaults();
      $mergedSettings = array_merge($defaults, $settings);

      $this->jsonResponse([
        'success' => true,
        'settings' => $mergedSettings
      ]);
    } catch (\Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }



  /**
   * Get a specific setting value
   * Helper method for use in other parts of the application
   */
  public static function getSetting($conn, $userId, $key, $default = null)
  {
    $settingsModel = new Settings($conn, $userId);
    return $settingsModel->get($key, $default);
  }

  /**
   * Update user profile information
   */
  public function updateProfile()
  {
    $userId = $this->requireAuth();

    try {
      $input = json_decode(file_get_contents('php://input'), true);

      if (!$input) {
        throw new \Exception('Invalid input data');
      }

      // Get master database connection
      $dbManager = \SingleDatabaseManager::getInstance();
      $masterConn = $dbManager->getMasterConnection();

      // Basic required field validation
      $firstName = isset($input['first_name']) ? trim($input['first_name']) : '';
      $lastName = isset($input['last_name']) ? trim($input['last_name']) : '';

      $fieldErrors = [];
      if ($firstName === '') {
        $fieldErrors['first_name'] = 'First name is required';
      }
      if ($lastName === '') {
        $fieldErrors['last_name'] = 'Last name is required';
      }

      if (!empty($fieldErrors)) {
        $this->jsonResponse([
          'success' => false,
          'message' => null,
          'errors' => $fieldErrors
        ], 400);
        return;
      }

      // Validate email format
      if (isset($input['email']) && !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
        throw new \Exception('Invalid email format');
      }

      // Check if email is already taken by another user
      if (isset($input['email'])) {
        $stmt = $masterConn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$input['email'], $userId]);
        if ($stmt->fetch()) {
          throw new \Exception('Email address is already in use');
        }
      }

      // Update user profile
      $updateFields = ['first_name = ?', 'last_name = ?'];
      $updateValues = [$firstName, $lastName];

      if (isset($input['email'])) {
        $updateFields[] = 'email = ?';
        $updateValues[] = $input['email'];
      }
      if (empty($updateFields)) {
        throw new \Exception('No fields to update');
      }

      $updateValues[] = $userId;
      $sql = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = ?";

      $stmt = $masterConn->prepare($sql);
      $result = $stmt->execute($updateValues);

      if ($result) {
        // Update session data
        $stmt = $masterConn->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $updatedUser = $stmt->fetch();

        if ($updatedUser) {
          $_SESSION['user'] = $updatedUser;
          $_SESSION['first_name'] = $updatedUser['first_name'] ?? $_SESSION['first_name'] ?? null;
          $_SESSION['last_name'] = $updatedUser['last_name'] ?? $_SESSION['last_name'] ?? null;
          $_SESSION['email'] = $updatedUser['email'] ?? $_SESSION['email'] ?? null;
        }

        $this->jsonResponse([
          'success' => true,
          'message' => 'Profile updated successfully',
          'updated_user' => [
            'first_name' => $updatedUser['first_name'] ?? $firstName,
            'last_name' => $updatedUser['last_name'] ?? $lastName,
            'email' => $updatedUser['email'] ?? ($input['email'] ?? null)
          ]
        ]);
      } else {
        throw new \Exception('Failed to update profile');
      }
    } catch (\Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Upload user avatar
   */
  public function uploadAvatar()
  {
    $userId = $this->requireAuth();

    try {
      if (!isset($_FILES['avatar'])) {
        throw new \Exception('No file uploaded');
      }

      $file = $_FILES['avatar'];

      // Validate file
      if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new \Exception('File upload error');
      }

      // Validate file size (max 5MB)
      if ($file['size'] > 5 * 1024 * 1024) {
        throw new \Exception('File size must be less than 5MB');
      }

      // Validate file type
      $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
      if (!in_array($file['type'], $allowedTypes)) {
        throw new \Exception('Invalid file type. Only JPEG, PNG, GIF, and WebP are allowed');
      }

      // Generate unique filename
      $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
      $filename = 'avatar_' . $userId . '_' . time() . '.' . $extension;
      $uploadDir = __DIR__ . '/../../public/uploads/avatars/';

      // Create directory if it doesn't exist
      if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
      }

      $uploadPath = $uploadDir . $filename;
      $relativePath = 'avatars/' . $filename;

      // Delete old avatar if exists
      $dbManager = \SingleDatabaseManager::getInstance();
      $masterConn = $dbManager->getMasterConnection();

      $stmt = $masterConn->prepare("SELECT avatar FROM users WHERE id = ?");
      $stmt->execute([$userId]);
      $user = $stmt->fetch();

      if ($user && !empty($user['avatar'])) {
        $oldAvatarPath = __DIR__ . '/../../public/uploads/' . $user['avatar'];
        if (file_exists($oldAvatarPath)) {
          @unlink($oldAvatarPath);
        }
      }

      // Move uploaded file
      if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
        throw new \Exception('Failed to save uploaded file');
      }

      // Update database
      $stmt = $masterConn->prepare("UPDATE users SET avatar = ? WHERE id = ?");
      $result = $stmt->execute([$relativePath, $userId]);

      if ($result) {
        // Update session
        $_SESSION['user']['avatar'] = $relativePath;

        $baseUrl = $this->getBaseUrl();
        $this->jsonResponse([
          'success' => true,
          'message' => 'Avatar uploaded successfully',
          'avatar_url' => $baseUrl . '/uploads/' . $relativePath
        ]);
      } else {
        throw new \Exception('Failed to update database');
      }
    } catch (\Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Update user preferences
   */
  public function updatePreferences()
  {
    $userId = $this->requireAuth();

    try {
      $input = json_decode(file_get_contents('php://input'), true);

      if (!$input) {
        throw new \Exception('Invalid input data');
      }

      // Get master database connection
      $dbManager = \SingleDatabaseManager::getInstance();
      $masterConn = $dbManager->getMasterConnection();

      // Update preferences
      $updateFields = [];
      $updateValues = [];

      if (isset($input['language'])) {
        $updateFields[] = 'language = ?';
        $updateValues[] = $input['language'];
      }
      if (empty($updateFields)) {
        throw new \Exception('No preferences to update');
      }

      $updateValues[] = $userId;
      $sql = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = ?";

      $stmt = $masterConn->prepare($sql);
      $result = $stmt->execute($updateValues);

      if ($result) {
        // Update session data
        $stmt = $masterConn->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $updatedUser = $stmt->fetch();

        if ($updatedUser) {
          $_SESSION['user'] = $updatedUser;
        }

        $this->jsonResponse([
          'success' => true,
          'message' => 'Preferences updated successfully'
        ]);
      } else {
        throw new \Exception('Failed to update preferences');
      }
    } catch (\Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Change user password
   */
  public function changePassword()
  {
    $userId = $this->requireAuth();

    try {
      $currentUser = \App\Controllers\AuthController::getCurrentUser();
      if (($currentUser['auth_method'] ?? '') === 'oauth' || !empty($currentUser['oauth_provider'])) {
        $this->jsonResponse([
          'success' => false,
          'message' => 'Password changes are disabled for OAuth accounts.'
        ], 403);
        return;
      }

      $input = json_decode(file_get_contents('php://input'), true);

      if (!$input || !isset($input['currentPassword']) || !isset($input['newPassword'])) {
        throw new \Exception('Current password and new password are required');
      }

      // Get master database connection
      $dbManager = \SingleDatabaseManager::getInstance();
      $masterConn = $dbManager->getMasterConnection();

      // Verify current password
      $stmt = $masterConn->prepare("SELECT password_hash FROM users WHERE id = ?");
      $stmt->execute([$userId]);
      $user = $stmt->fetch();

      if (!$user || !password_verify($input['currentPassword'], $user['password_hash'])) {
        throw new \Exception('Current password is incorrect');
      }

      // Validate new password strength
      if (strlen($input['newPassword']) < 8) {
        throw new \Exception('New password must be at least 8 characters long');
      }

      // Hash new password
      $newPasswordHash = password_hash($input['newPassword'], PASSWORD_DEFAULT);

      // Update password
      $stmt = $masterConn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
      $result = $stmt->execute([$newPasswordHash, $userId]);

      if ($result) {
        $this->jsonResponse([
          'success' => true,
          'message' => 'Password changed successfully'
        ]);
      } else {
        throw new \Exception('Failed to change password');
      }
    } catch (\Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Get base URL for the application
   */
  private function getBaseUrl()
  {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    return $protocol . '://' . $host . '/inventory/public';
  }

  /**
   * Resolve an IP address to a human-friendly location string
   */
  private function resolveLoginLocation(?string $ip): string
  {
    if (!$ip || $ip === 'unknown' || $ip === 'Not available') {
      return 'Not available';
    }

    // Handle localhost and private networks explicitly
    if ($ip === '::1' || $ip === '127.0.0.1') {
      return 'Localhost (development)';
    }
    $isPublic = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    if ($isPublic === false) {
      return 'Private network';
    }

    // Attempt to geolocate via ipapi.co (gracefully degrade on failure)
    $context = stream_context_create(['http' => ['timeout' => 2]]);
    $response = @file_get_contents("https://ipapi.co/{$ip}/json/", false, $context);
    if (!$response) {
      return $ip;
    }

    $data = json_decode($response, true);
    if (!is_array($data)) {
      return $ip;
    }

    $parts = array_filter([
      $data['city'] ?? null,
      $data['region'] ?? null,
      $data['country_name'] ?? null,
    ]);

    return $parts ? implode(', ', $parts) : $ip;
  }
}
