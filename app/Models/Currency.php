<?php

namespace App\Models;

use PDO;
use Exception;

/**
 * Currency Model
 * Manages currency data stored in the database
 */
class Currency
{
  private $conn;

  public function __construct($conn)
  {
    $this->conn = $conn;
  }

  /**
   * Create currencies table if it doesn't exist
   */
  public function createTableIfNotExists()
  {
    $sql = "CREATE TABLE IF NOT EXISTS currencies (
      id INT AUTO_INCREMENT PRIMARY KEY,
      code VARCHAR(3) NOT NULL UNIQUE,
      symbol VARCHAR(10) NOT NULL,
      name VARCHAR(100) NOT NULL,
      is_active TINYINT(1) DEFAULT 1,
      display_order INT DEFAULT 0,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      INDEX idx_is_active (is_active),
      INDEX idx_display_order (display_order),
      INDEX idx_code (code)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    try {
      $this->conn->exec($sql);
      return true;
    } catch (Exception $e) {
      error_log("Error creating currencies table: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Get all active currencies ordered by display_order
   */
  public function getAll($activeOnly = true)
  {
    $sql = "SELECT * FROM currencies";

    if ($activeOnly) {
      $sql .= " WHERE is_active = 1";
    }

    $sql .= " ORDER BY display_order ASC, code ASC";

    try {
      $stmt = $this->conn->prepare($sql);
      $stmt->execute();
      return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
      error_log("Error getting currencies: " . $e->getMessage());
      return [];
    }
  }

  /**
   * Get a currency by code
   */
  public function getByCode($code)
  {
    $sql = "SELECT * FROM currencies WHERE code = ?";

    try {
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$code]);
      return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
      error_log("Error getting currency {$code}: " . $e->getMessage());
      return null;
    }
  }

  /**
   * Insert or update a currency
   */
  public function upsert($code, $symbol, $name, $displayOrder = 0)
  {
    $sql = "INSERT INTO currencies (code, symbol, name, display_order, is_active)
            VALUES (?, ?, ?, ?, 1)
            ON DUPLICATE KEY UPDATE
            symbol = VALUES(symbol),
            name = VALUES(name),
            display_order = VALUES(display_order),
            is_active = VALUES(is_active),
            updated_at = CURRENT_TIMESTAMP";

    try {
      $stmt = $this->conn->prepare($sql);
      return $stmt->execute([$code, $symbol, $name, $displayOrder]);
    } catch (Exception $e) {
      error_log("Error upserting currency {$code}: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Get count of currencies in the table
   */
  public function getCount()
  {
    $sql = "SELECT COUNT(*) as count FROM currencies";

    try {
      $stmt = $this->conn->prepare($sql);
      $stmt->execute();
      $result = $stmt->fetch(PDO::FETCH_ASSOC);
      return (int)$result['count'];
    } catch (Exception $e) {
      error_log("Error getting currency count: " . $e->getMessage());
      return 0;
    }
  }

  /**
   * Seed default currencies - the same ones from the hardcoded HTML
   */
  public function seedDefaultCurrencies()
  {
    $currencies = [
      ['code' => 'USD', 'symbol' => '$', 'name' => 'US Dollar', 'order' => 1],
      ['code' => 'EUR', 'symbol' => '€', 'name' => 'Euro', 'order' => 2],
      ['code' => 'GBP', 'symbol' => '£', 'name' => 'British Pound', 'order' => 3],
      ['code' => 'JPY', 'symbol' => '¥', 'name' => 'Japanese Yen', 'order' => 4],
      ['code' => 'CNY', 'symbol' => '¥', 'name' => 'Chinese Yuan', 'order' => 5],
      ['code' => 'INR', 'symbol' => '₹', 'name' => 'Indian Rupee', 'order' => 6],
      ['code' => 'AUD', 'symbol' => 'A$', 'name' => 'Australian Dollar', 'order' => 7],
      ['code' => 'CAD', 'symbol' => 'C$', 'name' => 'Canadian Dollar', 'order' => 8],
      ['code' => 'CHF', 'symbol' => 'CHF', 'name' => 'Swiss Franc', 'order' => 9],
      ['code' => 'SEK', 'symbol' => 'kr', 'name' => 'Swedish Krona', 'order' => 10],
    ];

    try {
      $this->conn->beginTransaction();

      foreach ($currencies as $currency) {
        $this->upsert(
          $currency['code'],
          $currency['symbol'],
          $currency['name'],
          $currency['order']
        );
      }

      $this->conn->commit();
      return true;
    } catch (Exception $e) {
      $this->conn->rollBack();
      error_log("Error seeding currencies: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Check if table needs seeding and seed if empty
   */
  public function seedIfEmpty()
  {
    if ($this->getCount() === 0) {
      return $this->seedDefaultCurrencies();
    }
    return true;
  }
}
