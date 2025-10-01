<?php

namespace App\Models;

use PDO;
use Exception;

/**
 * Settings Model
 * Manages user/tenant settings
 */
class Settings
{
  private $conn;
  private $userId;

  public function __construct($conn, $userId = null)
  {
    $this->conn = $conn;
    $this->userId = $userId;
  }

  /**
   * Create settings table if it doesn't exist
   */
  public function createTableIfNotExists()
  {
    $sql = "CREATE TABLE IF NOT EXISTS settings (
      id INT AUTO_INCREMENT PRIMARY KEY,
      setting_key VARCHAR(100) NOT NULL,
      setting_value TEXT,
      data_type VARCHAR(20) DEFAULT 'string',
      user_id INT NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY unique_setting (setting_key, user_id)
    )";

    try {
      $this->conn->exec($sql);
      return true;
    } catch (Exception $e) {
      error_log("Error creating settings table: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Get a setting value
   */
  public function get($key, $default = null)
  {
    $sql = "SELECT setting_value, data_type FROM settings 
            WHERE setting_key = ? AND (user_id = ? OR user_id IS NULL)
            ORDER BY user_id DESC LIMIT 1";

    try {
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$key, $this->userId]);
      $result = $stmt->fetch(PDO::FETCH_ASSOC);

      if (!$result) {
        return $default;
      }

      return $this->castValue($result['setting_value'], $result['data_type']);
    } catch (Exception $e) {
      error_log("Error getting setting {$key}: " . $e->getMessage());
      return $default;
    }
  }

  /**
   * Get all settings
   */
  public function getAll()
  {
    $sql = "SELECT setting_key, setting_value, data_type FROM settings 
            WHERE user_id = ? OR user_id IS NULL
            ORDER BY user_id DESC";

    try {
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$this->userId]);
      $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

      $settings = [];
      foreach ($results as $row) {
        // Don't override user-specific settings with global ones
        if (!isset($settings[$row['setting_key']])) {
          $settings[$row['setting_key']] = $this->castValue(
            $row['setting_value'],
            $row['data_type']
          );
        }
      }

      return $settings;
    } catch (Exception $e) {
      error_log("Error getting all settings: " . $e->getMessage());
      return [];
    }
  }

  /**
   * Set a setting value
   */
  public function set($key, $value, $dataType = 'string')
  {
    // Convert value to string for storage
    $stringValue = $this->valueToString($value, $dataType);

    $sql = "INSERT INTO settings (setting_key, setting_value, data_type, user_id)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
            setting_value = VALUES(setting_value),
            data_type = VALUES(data_type),
            updated_at = CURRENT_TIMESTAMP";

    try {
      $stmt = $this->conn->prepare($sql);
      return $stmt->execute([$key, $stringValue, $dataType, $this->userId]);
    } catch (Exception $e) {
      error_log("Error setting {$key}: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Set multiple settings at once
   */
  public function setMultiple($settings)
  {
    try {
      $this->conn->beginTransaction();

      foreach ($settings as $key => $config) {
        $value = $config['value'] ?? $config;
        $dataType = $config['type'] ?? 'string';
        $this->set($key, $value, $dataType);
      }

      $this->conn->commit();
      return true;
    } catch (Exception $e) {
      $this->conn->rollBack();
      error_log("Error setting multiple settings: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Delete a setting
   */
  public function delete($key)
  {
    $sql = "DELETE FROM settings WHERE setting_key = ? AND user_id = ?";

    try {
      $stmt = $this->conn->prepare($sql);
      return $stmt->execute([$key, $this->userId]);
    } catch (Exception $e) {
      error_log("Error deleting setting {$key}: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Cast value based on data type
   */
  private function castValue($value, $dataType)
  {
    switch ($dataType) {
      case 'integer':
      case 'int':
        return (int)$value;
      case 'boolean':
      case 'bool':
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
      case 'float':
      case 'double':
        return (float)$value;
      case 'json':
        return json_decode($value, true);
      case 'string':
      default:
        return $value;
    }
  }

  /**
   * Convert value to string for storage
   */
  private function valueToString($value, $dataType)
  {
    switch ($dataType) {
      case 'json':
        return json_encode($value);
      case 'boolean':
      case 'bool':
        return $value ? '1' : '0';
      default:
        return (string)$value;
    }
  }

  /**
   * Get default settings
   */
  public static function getDefaults()
  {
    return [
      'low_stock_threshold' => 25,
      'default_currency' => 'USD',
      'default_view' => 'grid',
      'auto_adjust_stock' => false,
      'track_batch_numbers' => false,
      'enable_expiry_tracking' => false,
    ];
  }

  /**
   * Reset to defaults
   */
  public function resetToDefaults()
  {
    try {
      $this->conn->beginTransaction();

      // Delete all user settings
      $sql = "DELETE FROM settings WHERE user_id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$this->userId]);

      $this->conn->commit();
      return true;
    } catch (Exception $e) {
      $this->conn->rollBack();
      error_log("Error resetting settings: " . $e->getMessage());
      return false;
    }
  }
}
