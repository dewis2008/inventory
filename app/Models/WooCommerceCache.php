<?php

namespace App\Models;

use PDO;
use Exception;

/**
 * WooCommerceCache Model
 * Manages cached WooCommerce data (brands, tags, etc.)
 */
class WooCommerceCache
{
  private $conn;
  private $userId;

  public function __construct($conn, $userId = null)
  {
    $this->conn = $conn;
    $this->userId = $userId;
  }

  /**
   * Create woocommerce_brands table if it doesn't exist
   */
  public function createBrandsTableIfNotExists()
  {
    $sql = "CREATE TABLE IF NOT EXISTS woocommerce_brands (
      id INT AUTO_INCREMENT PRIMARY KEY,
      name VARCHAR(255) NOT NULL,
      user_id INT NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY unique_brand (name, user_id),
      INDEX idx_user_id (user_id)
    )";

    try {
      $this->conn->exec($sql);
      return true;
    } catch (Exception $e) {
      error_log("Error creating woocommerce_brands table: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Create woocommerce_tags table if it doesn't exist
   */
  public function createTagsTableIfNotExists()
  {
    $sql = "CREATE TABLE IF NOT EXISTS woocommerce_tags (
      id INT AUTO_INCREMENT PRIMARY KEY,
      name VARCHAR(255) NOT NULL,
      user_id INT NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY unique_tag (name, user_id),
      INDEX idx_user_id (user_id)
    )";

    try {
      $this->conn->exec($sql);
      return true;
    } catch (Exception $e) {
      error_log("Error creating woocommerce_tags table: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Save brands to database
   */
  public function saveBrands($brands)
  {
    try {
      // Clear existing brands for this user
      $this->clearBrands();

      $sql = "INSERT INTO woocommerce_brands (name, user_id) VALUES (?, ?)";
      $stmt = $this->conn->prepare($sql);

      foreach ($brands as $brand) {
        $stmt->execute([$brand, $this->userId]);
      }

      return ['success' => true, 'count' => count($brands)];
    } catch (Exception $e) {
      error_log("Error saving brands: " . $e->getMessage());
      return ['success' => false, 'error' => $e->getMessage()];
    }
  }

  /**
   * Save tags to database
   */
  public function saveTags($tags)
  {
    try {
      // Clear existing tags for this user
      $this->clearTags();

      $sql = "INSERT INTO woocommerce_tags (name, user_id) VALUES (?, ?)";
      $stmt = $this->conn->prepare($sql);

      foreach ($tags as $tag) {
        $stmt->execute([$tag, $this->userId]);
      }

      return ['success' => true, 'count' => count($tags)];
    } catch (Exception $e) {
      error_log("Error saving tags: " . $e->getMessage());
      return ['success' => false, 'error' => $e->getMessage()];
    }
  }

  /**
   * Get cached brands
   */
  public function getBrands()
  {
    try {
      $sql = "SELECT name FROM woocommerce_brands WHERE user_id = ? ORDER BY name";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$this->userId]);

      $brands = [];
      while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $brands[] = $row['name'];
      }

      return $brands;
    } catch (Exception $e) {
      error_log("Error getting brands: " . $e->getMessage());
      return [];
    }
  }

  /**
   * Get cached tags
   */
  public function getTags()
  {
    try {
      $sql = "SELECT name FROM woocommerce_tags WHERE user_id = ? ORDER BY name";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$this->userId]);

      $tags = [];
      while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $tags[] = $row['name'];
      }

      return $tags;
    } catch (Exception $e) {
      error_log("Error getting tags: " . $e->getMessage());
      return [];
    }
  }

  /**
   * Clear brands for this user
   */
  private function clearBrands()
  {
    try {
      $sql = "DELETE FROM woocommerce_brands WHERE user_id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$this->userId]);
    } catch (Exception $e) {
      error_log("Error clearing brands: " . $e->getMessage());
    }
  }

  /**
   * Clear tags for this user
   */
  private function clearTags()
  {
    try {
      $sql = "DELETE FROM woocommerce_tags WHERE user_id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$this->userId]);
    } catch (Exception $e) {
      error_log("Error clearing tags: " . $e->getMessage());
    }
  }

  /**
   * Check if brands are cached and not too old
   */
  public function areBrandsCached($maxAgeMinutes = 1440)
  {
    try {
      $sql = "SELECT COUNT(*) as count, MAX(updated_at) as last_update
              FROM woocommerce_brands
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
      error_log("Error checking brands cache: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Check if tags are cached and not too old
   */
  public function areTagsCached($maxAgeMinutes = 1440)
  {
    try {
      $sql = "SELECT COUNT(*) as count, MAX(updated_at) as last_update
              FROM woocommerce_tags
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
      error_log("Error checking tags cache: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Create woocommerce_tax_classes table if it doesn't exist
   */
  public function createTaxClassesTableIfNotExists()
  {
    $sql = "CREATE TABLE IF NOT EXISTS woocommerce_tax_classes (
      id INT AUTO_INCREMENT PRIMARY KEY,
      slug VARCHAR(255) NOT NULL,
      name VARCHAR(255) NOT NULL,
      user_id INT NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY unique_tax_class (slug, user_id),
      INDEX idx_user_id (user_id)
    )";

    try {
      $this->conn->exec($sql);
      return true;
    } catch (Exception $e) {
      error_log("Error creating woocommerce_tax_classes table: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Save tax classes to database
   */
  public function saveTaxClasses($taxClasses)
  {
    try {
      // Clear existing tax classes for this user
      $this->clearTaxClasses();

      $sql = "INSERT INTO woocommerce_tax_classes (slug, name, user_id) VALUES (?, ?, ?)";
      $stmt = $this->conn->prepare($sql);

      foreach ($taxClasses as $taxClass) {
        $slug = is_array($taxClass) ? ($taxClass['slug'] ?? '') : '';
        $name = is_array($taxClass) ? ($taxClass['name'] ?? '') : '';
        $stmt->execute([$slug, $name, $this->userId]);
      }

      return ['success' => true, 'count' => count($taxClasses)];
    } catch (Exception $e) {
      error_log("Error saving tax classes: " . $e->getMessage());
      return ['success' => false, 'error' => $e->getMessage()];
    }
  }

  /**
   * Get cached tax classes
   */
  public function getTaxClasses()
  {
    try {
      $sql = "SELECT slug, name FROM woocommerce_tax_classes WHERE user_id = ? ORDER BY name";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$this->userId]);

      $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
      return $results;
    } catch (Exception $e) {
      error_log("Error fetching cached tax classes: " . $e->getMessage());
      return [];
    }
  }

  /**
   * Clear tax classes for current user
   */
  private function clearTaxClasses()
  {
    try {
      $sql = "DELETE FROM woocommerce_tax_classes WHERE user_id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$this->userId]);
    } catch (Exception $e) {
      error_log("Error clearing tax classes: " . $e->getMessage());
    }
  }

  /**
   * Check if tax classes are cached
   */
  public function areTaxClassesCached($maxAgeMinutes = 1440)
  {
    try {
      $sql = "SELECT COUNT(*) as count, MAX(updated_at) as last_update
              FROM woocommerce_tax_classes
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
      error_log("Error checking tax classes cache: " . $e->getMessage());
      return false;
    }
  }
}
