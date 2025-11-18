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

    // Get current settings
    $currentSettings = $this->settingsModel->getAll();
    $defaults = Settings::getDefaults();
    $settings = array_merge($defaults, $currentSettings);

    // Get all active currencies from database
    $currencies = $this->currencyModel->getAll(true);

    // Render settings view
    $this->render('settings/index.php', [
      'currentUser' => $currentUser,
      'pageTitle' => 'Settings',
      'settings' => $settings,
      'currencies' => $currencies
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

      // Define settings with their data types
      $settingsToSave = [
        'low_stock_threshold' => [
          'value' => $input['lowStockThreshold'] ?? 25,
          'type' => 'number'
        ],
        'default_currency' => [
          'value' => $input['defaultCurrency'] ?? 'USD',
          'type' => 'string'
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
      require_once __DIR__ . '/../../config/user_database.php';
      $dbManager = \UserDatabaseManager::getInstance();
      $masterConn = $dbManager->getMasterConnection();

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
      $updateFields = [];
      $updateValues = [];

      if (isset($input['first_name'])) {
        $updateFields[] = 'first_name = ?';
        $updateValues[] = $input['first_name'];
      }
      if (isset($input['last_name'])) {
        $updateFields[] = 'last_name = ?';
        $updateValues[] = $input['last_name'];
      }
      if (isset($input['email'])) {
        $updateFields[] = 'email = ?';
        $updateValues[] = $input['email'];
      }
      if (isset($input['phone'])) {
        $updateFields[] = 'phone = ?';
        $updateValues[] = $input['phone'] ?: null;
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
        }

        $this->jsonResponse([
          'success' => true,
          'message' => 'Profile updated successfully'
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
      require_once __DIR__ . '/../../config/user_database.php';
      $dbManager = \UserDatabaseManager::getInstance();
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
      require_once __DIR__ . '/../../config/user_database.php';
      $dbManager = \UserDatabaseManager::getInstance();
      $masterConn = $dbManager->getMasterConnection();

      // Update preferences
      $updateFields = [];
      $updateValues = [];

      if (isset($input['language'])) {
        $updateFields[] = 'language = ?';
        $updateValues[] = $input['language'];
      }
      if (isset($input['theme'])) {
        $updateFields[] = 'theme = ?';
        $updateValues[] = $input['theme'];
      }
      if (isset($input['timezone'])) {
        $updateFields[] = 'timezone = ?';
        $updateValues[] = $input['timezone'];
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
      $input = json_decode(file_get_contents('php://input'), true);

      if (!$input || !isset($input['currentPassword']) || !isset($input['newPassword'])) {
        throw new \Exception('Current password and new password are required');
      }

      // Get master database connection
      require_once __DIR__ . '/../../config/user_database.php';
      $dbManager = \UserDatabaseManager::getInstance();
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
   * Enable two-factor authentication
   */
  public function enable2FA()
  {
    $userId = $this->requireAuth();

    try {
      $input = json_decode(file_get_contents('php://input'), true);

      // In a production environment, you would:
      // 1. Generate a secret key
      // 2. Generate a QR code
      // 3. Verify the code entered by the user
      // 4. Store the secret in the database

      // For now, this is a placeholder implementation
      require_once __DIR__ . '/../../config/user_database.php';
      $dbManager = \UserDatabaseManager::getInstance();
      $masterConn = $dbManager->getMasterConnection();

      // Generate a simple secret (in production, use a proper TOTP library)
      $secret = bin2hex(random_bytes(16));

      $stmt = $masterConn->prepare("UPDATE users SET two_factor_secret = ?, two_factor_enabled = 1 WHERE id = ?");
      $result = $stmt->execute([$secret, $userId]);

      if ($result) {
        // Update session
        $_SESSION['user']['two_factor_enabled'] = 1;
        $_SESSION['user']['two_factor_secret'] = $secret;

        $this->jsonResponse([
          'success' => true,
          'message' => 'Two-factor authentication enabled successfully'
        ]);
      } else {
        throw new \Exception('Failed to enable 2FA');
      }
    } catch (\Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Disable two-factor authentication
   */
  public function disable2FA()
  {
    $userId = $this->requireAuth();

    try {
      require_once __DIR__ . '/../../config/user_database.php';
      $dbManager = \UserDatabaseManager::getInstance();
      $masterConn = $dbManager->getMasterConnection();

      $stmt = $masterConn->prepare("UPDATE users SET two_factor_secret = NULL, two_factor_enabled = 0 WHERE id = ?");
      $result = $stmt->execute([$userId]);

      if ($result) {
        // Update session
        $_SESSION['user']['two_factor_enabled'] = 0;
        $_SESSION['user']['two_factor_secret'] = null;

        $this->jsonResponse([
          'success' => true,
          'message' => 'Two-factor authentication disabled successfully'
        ]);
      } else {
        throw new \Exception('Failed to disable 2FA');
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
}
