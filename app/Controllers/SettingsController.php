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

      // Define settings with their data types
      $settingsToSave = [
        'low_stock_threshold' => [
          'value' => $input['lowStockThreshold'] ?? 25,
          'type' => 'integer'
        ],
        'default_currency' => [
          'value' => $input['defaultCurrency'] ?? 'USD',
          'type' => 'string'
        ],
        'default_view' => [
          'value' => $input['defaultView'] ?? 'grid',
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
   * Save view preference via AJAX
   */
  public function saveViewPreference()
  {
    $userId = $this->requireAuth();

    try {
      $input = json_decode(file_get_contents('php://input'), true);

      if (!$input || !isset($input['defaultView'])) {
        throw new \Exception('Invalid input data');
      }

      $view = $input['defaultView'];

      // Validate view value
      if (!in_array($view, ['grid', 'list', 'table'])) {
        throw new \Exception('Invalid view value');
      }

      // Normalize 'table' to 'list' if needed
      if ($view === 'table') {
        $view = 'list';
      }

      // Save the preference
      $result = $this->settingsModel->set('default_view', $view, 'string');

      if ($result) {
        $this->jsonResponse([
          'success' => true,
          'message' => 'View preference saved'
        ]);
      } else {
        throw new \Exception('Failed to save view preference');
      }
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
}
