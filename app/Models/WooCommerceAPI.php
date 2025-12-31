<?php

namespace App\Models;

use PDO;
use Exception;

// Load Encryptor for automatic encryption/decryption
require_once __DIR__ . '/../Utils/Encryptor.php';

/**
 * WooCommerceAPI Model
 * Manages WooCommerce API credentials for multiple stores
 *
 * SECURITY: All sensitive credentials (consumer_key, consumer_secret, app_password)
 * are automatically encrypted before saving and decrypted after fetching.
 */
class WooCommerceAPI
{
  private $conn;
  private $userId;

  public function __construct($conn, $userId = null)
  {
    $this->conn = $conn;
    $this->userId = $userId;
  }

  /**
   * Create woocommerce_apis table if it doesn't exist
   * Note: VARCHAR(500) for encrypted fields to accommodate base64 + nonce + tag
   */
  public function createTableIfNotExists()
  {
    $sql = "CREATE TABLE IF NOT EXISTS woocommerce_apis (
      id INT AUTO_INCREMENT PRIMARY KEY,
      name VARCHAR(100) NOT NULL,
      store_url VARCHAR(255) NOT NULL,
      consumer_key VARCHAR(500) NOT NULL,
      consumer_secret VARCHAR(500) NOT NULL,
      app_username VARCHAR(191) NULL,
      app_password VARCHAR(500) NULL,
      is_active BOOLEAN DEFAULT 1,
      user_id INT NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY unique_api (name, user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    try {
      $this->conn->exec($sql);
      return true;
    } catch (Exception $e) {
      error_log("Error creating woocommerce_apis table: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Add a new WooCommerce API configuration
   * SECURITY: Automatically encrypts sensitive credentials before saving
   */
  public function add($name, $storeUrl, $consumerKey, $consumerSecret, $appUsername = null, $appPassword = null, $isActive = true)
  {
    try {
      // Clean and validate store URL
      $storeUrl = rtrim($storeUrl, '/');

      // Check if name already exists for this user
      if ($this->nameExists($name)) {
        throw new Exception("An API configuration with this name already exists");
      }

      // ENCRYPT sensitive credentials before storing
      $encryptedConsumerKey = \Encryptor::encrypt($consumerKey);
      $encryptedConsumerSecret = \Encryptor::encrypt($consumerSecret);
      $encryptedAppPassword = $appPassword ? \Encryptor::encrypt($appPassword) : null;

      $sql = "INSERT INTO woocommerce_apis (name, store_url, consumer_key, consumer_secret, app_username, app_password, is_active, user_id)
              VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

      $stmt = $this->conn->prepare($sql);
      $result = $stmt->execute([
        $name,
        $storeUrl,
        $encryptedConsumerKey,
        $encryptedConsumerSecret,
        $appUsername,
        $encryptedAppPassword,
        $isActive ? 1 : 0,
        $this->userId
      ]);

      if ($result) {
        return [
          'success' => true,
          'message' => 'WooCommerce API added successfully',
          'id' => $this->conn->lastInsertId()
        ];
      }

      return ['success' => false, 'message' => 'Failed to add WooCommerce API'];
    } catch (Exception $e) {
      error_log("Error adding WooCommerce API: " . $e->getMessage());
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  /**
   * Update an existing WooCommerce API configuration
   * SECURITY: Automatically encrypts sensitive credentials before saving
   */
  public function update($id, $name, $storeUrl, $consumerKey, $consumerSecret, $appUsername = null, $appPassword = null, $isActive = true)
  {
    try {
      $storeUrl = rtrim($storeUrl, '/');

      // Check if name exists for another API configuration
      if ($this->nameExists($name, $id)) {
        throw new Exception("An API configuration with this name already exists");
      }

      // ENCRYPT sensitive credentials before storing
      $encryptedConsumerKey = \Encryptor::encrypt($consumerKey);
      $encryptedConsumerSecret = \Encryptor::encrypt($consumerSecret);
      $encryptedAppPassword = $appPassword ? \Encryptor::encrypt($appPassword) : null;

      $sql = "UPDATE woocommerce_apis
              SET name = ?, store_url = ?, consumer_key = ?, consumer_secret = ?, app_username = ?, app_password = ?, is_active = ?
              WHERE id = ? AND user_id = ?";

      $stmt = $this->conn->prepare($sql);
      $result = $stmt->execute([
        $name,
        $storeUrl,
        $encryptedConsumerKey,
        $encryptedConsumerSecret,
        $appUsername,
        $encryptedAppPassword,
        $isActive ? 1 : 0,
        $id,
        $this->userId
      ]);

      if ($result && $stmt->rowCount() > 0) {
        return ['success' => true, 'message' => 'WooCommerce API updated successfully'];
      }

      return ['success' => false, 'message' => 'API not found or no changes made'];
    } catch (Exception $e) {
      error_log("Error updating WooCommerce API: " . $e->getMessage());
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  /**
   * Delete a WooCommerce API configuration
   */
  public function delete($id)
  {
    try {
      $sql = "DELETE FROM woocommerce_apis WHERE id = ? AND user_id = ?";
      $stmt = $this->conn->prepare($sql);
      $result = $stmt->execute([$id, $this->userId]);

      if ($result && $stmt->rowCount() > 0) {
        return ['success' => true, 'message' => 'WooCommerce API deleted successfully'];
      }

      return ['success' => false, 'message' => 'API not found'];
    } catch (Exception $e) {
      error_log("Error deleting WooCommerce API: " . $e->getMessage());
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  /**
   * Decrypt sensitive fields in API configuration
   * SECURITY: Automatically decrypts credentials after fetching from database
   */
  private function decryptApiData($api)
  {
    if (!$api) {
      return $api;
    }

    // Decrypt sensitive fields
    $api['consumer_key'] = \Encryptor::decrypt($api['consumer_key']);
    $api['consumer_secret'] = \Encryptor::decrypt($api['consumer_secret']);
    $api['app_password'] = \Encryptor::decrypt($api['app_password']);

    return $api;
  }

  /**
   * Get all WooCommerce API configurations for current user
   * SECURITY: Automatically decrypts credentials after fetching
   */
  public function getAll($activeOnly = false)
  {
    try {
      $sql = "SELECT * FROM woocommerce_apis WHERE user_id = ?";
      $params = [$this->userId];

      if ($activeOnly) {
        $sql .= " AND is_active = 1";
      }

      $sql .= " ORDER BY created_at DESC";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);
      $apis = $stmt->fetchAll(PDO::FETCH_ASSOC);

      // Decrypt all API credentials
      return array_map([$this, 'decryptApiData'], $apis);
    } catch (Exception $e) {
      error_log("Error getting WooCommerce APIs: " . $e->getMessage());
      return [];
    }
  }

  /**
   * Get the active WooCommerce API configuration
   * SECURITY: Automatically decrypts credentials after fetching
   */
  public function getActive()
  {
    try {
      $sql = "SELECT * FROM woocommerce_apis WHERE user_id = ? AND is_active = 1 LIMIT 1";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$this->userId]);
      $api = $stmt->fetch(PDO::FETCH_ASSOC);

      return $this->decryptApiData($api);
    } catch (Exception $e) {
      error_log("Error getting active WooCommerce API: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Get a specific WooCommerce API configuration by ID
   * SECURITY: Automatically decrypts credentials after fetching
   */
  public function getById($id)
  {
    try {
      $sql = "SELECT * FROM woocommerce_apis WHERE id = ? AND user_id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$id, $this->userId]);
      $api = $stmt->fetch(PDO::FETCH_ASSOC);

      return $this->decryptApiData($api);
    } catch (Exception $e) {
      error_log("Error getting WooCommerce API: " . $e->getMessage());
      return null;
    }
  }

  /**
   * Check if API name already exists
   */
  private function nameExists($name, $excludeId = null)
  {
    try {
      $sql = "SELECT id FROM woocommerce_apis WHERE name = ? AND user_id = ?";
      $params = [$name, $this->userId];

      if ($excludeId) {
        $sql .= " AND id != ?";
        $params[] = $excludeId;
      }

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);
      return $stmt->fetch(PDO::FETCH_ASSOC) !== false;
    } catch (Exception $e) {
      return false;
    }
  }

  /**
   * Toggle active status
   */
  public function toggleActive($id)
  {
    try {
      $sql = "UPDATE woocommerce_apis SET is_active = NOT is_active WHERE id = ? AND user_id = ?";
      $stmt = $this->conn->prepare($sql);
      $result = $stmt->execute([$id, $this->userId]);

      if ($result && $stmt->rowCount() > 0) {
        return ['success' => true, 'message' => 'API status updated successfully'];
      }

      return ['success' => false, 'message' => 'API not found'];
    } catch (Exception $e) {
      error_log("Error toggling API status: " . $e->getMessage());
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  /**
   * Test API connection
   */
  public function testConnection($id)
  {
    try {
      $api = $this->getById($id);
      if (!$api) {
        return ['success' => false, 'message' => 'API configuration not found'];
      }

      // We'll test the connection using the WooCommerceService
      require_once __DIR__ . '/../Services/WooCommerceService.php';
      $service = new \App\Services\WooCommerceService($api['store_url'], $api['consumer_key'], $api['consumer_secret'], $api['app_password'], false, $api['app_username'] ?? null);

      return $service->testConnection();
    } catch (Exception $e) {
      error_log("Error testing API connection: " . $e->getMessage());
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  /**
   * Get count of API configurations
   */
  public function count()
  {
    try {
      $sql = "SELECT COUNT(*) as total FROM woocommerce_apis WHERE user_id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$this->userId]);
      $result = $stmt->fetch(PDO::FETCH_ASSOC);
      return (int)$result['total'];
    } catch (Exception $e) {
      return 0;
    }
  }

  /**
   * Get all WooCommerce API configurations for all users (no user filtering)
   * Used for webhook processing when we need to find which user the webhook belongs to
   * SECURITY: Automatically decrypts credentials after fetching
   */
  public function getAllForAllUsers()
  {
    try {
      $sql = "SELECT * FROM woocommerce_apis ORDER BY user_id, created_at DESC";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute();
      $apis = $stmt->fetchAll(PDO::FETCH_ASSOC);

      // Decrypt all API credentials
      return array_map([$this, 'decryptApiData'], $apis);
    } catch (Exception $e) {
      error_log("Error getting all WooCommerce APIs: " . $e->getMessage());
      return [];
    }
  }
}
