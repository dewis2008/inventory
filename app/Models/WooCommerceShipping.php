<?php

namespace App\Models;

use PDO;
use Exception;

/**
 * WooCommerceShipping Model
 * Manages cached WooCommerce shipping classes and methods
 */
class WooCommerceShipping
{
  private $conn;
  private $userId;

  public function __construct($conn, $userId = null)
  {
    $this->conn = $conn;
    $this->userId = $userId;
  }

  /**
   * Save shipping classes to database
   */
  public function saveShippingClasses($classes)
  {
    try {
      // Clear existing classes for this user
      $this->clearShippingClasses();

      $sql = "INSERT INTO woocommerce_shipping_classes (class_data, name, slug, user_id)
              VALUES (?, ?, ?, ?)";

      $stmt = $this->conn->prepare($sql);

      foreach ($classes as $class) {
        $stmt->execute([
          json_encode($class),
          $class['name'] ?? '',
          $class['slug'] ?? '',
          $this->userId
        ]);
      }

      return ['success' => true, 'count' => count($classes)];
    } catch (Exception $e) {
      error_log("Error saving shipping classes: " . $e->getMessage());
      return ['success' => false, 'error' => $e->getMessage()];
    }
  }

  /**
   * Save shipping methods to database
   */
  public function saveShippingMethods($methods)
  {
    try {
      // Clear existing methods for this user
      $this->clearShippingMethods();

      $sql = "INSERT INTO woocommerce_shipping_methods (method_data, zone_name, method_id, title, enabled, user_id)
              VALUES (?, ?, ?, ?, ?, ?)";

      $stmt = $this->conn->prepare($sql);

      foreach ($methods as $method) {
        $stmt->execute([
          json_encode($method),
          $method['zone_name'] ?? '',
          $method['method_id'] ?? '',
          $method['title'] ?? '',
          isset($method['enabled']) ? ($method['enabled'] ? 1 : 0) : 1,
          $this->userId
        ]);
      }

      return ['success' => true, 'count' => count($methods)];
    } catch (Exception $e) {
      error_log("Error saving shipping methods: " . $e->getMessage());
      return ['success' => false, 'error' => $e->getMessage()];
    }
  }

  /**
   * Get cached shipping classes
   */
  public function getShippingClasses()
  {
    try {
      $sql = "SELECT class_data FROM woocommerce_shipping_classes
              WHERE user_id = ? ORDER BY name";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$this->userId]);

      $classes = [];
      while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $class = json_decode($row['class_data'], true);
        if ($class) {
          $classes[] = $class;
        }
      }

      return $classes;
    } catch (Exception $e) {
      error_log("Error getting shipping classes: " . $e->getMessage());
      return [];
    }
  }

  /**
   * Get cached shipping methods
   */
  public function getShippingMethods()
  {
    try {
      $sql = "SELECT method_data FROM woocommerce_shipping_methods
              WHERE user_id = ? ORDER BY zone_name, title";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$this->userId]);

      $methods = [];
      while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $method = json_decode($row['method_data'], true);
        if ($method) {
          $methods[] = $method;
        }
      }

      return $methods;
    } catch (Exception $e) {
      error_log("Error getting shipping methods: " . $e->getMessage());
      return [];
    }
  }

  /**
   * Clear shipping classes for this user
   */
  private function clearShippingClasses()
  {
    try {
      $sql = "DELETE FROM woocommerce_shipping_classes WHERE user_id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$this->userId]);
    } catch (Exception $e) {
      error_log("Error clearing shipping classes: " . $e->getMessage());
    }
  }

  /**
   * Clear shipping methods for this user
   */
  private function clearShippingMethods()
  {
    try {
      $sql = "DELETE FROM woocommerce_shipping_methods WHERE user_id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$this->userId]);
    } catch (Exception $e) {
      error_log("Error clearing shipping methods: " . $e->getMessage());
    }
  }

  /**
   * Check if shipping classes are cached and not too old
   */
  public function areShippingClassesCached($maxAgeMinutes = 60)
  {
    try {
      $sql = "SELECT COUNT(*) as count, MAX(updated_at) as last_update
              FROM woocommerce_shipping_classes
              WHERE user_id = ?";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$this->userId]);
      $result = $stmt->fetch(PDO::FETCH_ASSOC);

      if ($result['count'] == 0) {
        return false;
      }

      $lastUpdate = strtotime($result['last_update']);
      $now = time();
      $ageMinutes = ($now - $lastUpdate) / 60;

      return $ageMinutes <= $maxAgeMinutes;
    } catch (Exception $e) {
      error_log("Error checking shipping classes cache: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Check if shipping methods are cached and not too old
   */
  public function areShippingMethodsCached($maxAgeMinutes = 60)
  {
    try {
      $sql = "SELECT COUNT(*) as count, MAX(updated_at) as last_update
              FROM woocommerce_shipping_methods
              WHERE user_id = ?";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$this->userId]);
      $result = $stmt->fetch(PDO::FETCH_ASSOC);

      if ($result['count'] == 0) {
        return false;
      }

      $lastUpdate = strtotime($result['last_update']);
      $now = time();
      $ageMinutes = ($now - $lastUpdate) / 60;

      return $ageMinutes <= $maxAgeMinutes;
    } catch (Exception $e) {
      error_log("Error checking shipping methods cache: " . $e->getMessage());
      return false;
    }
  }
}
