<?php

/**
 * Migration: Add WooCommerce fields to products table
 * 
 * This migration adds all necessary WooCommerce-compatible fields to the products table
 * to support full WooCommerce product synchronization.
 */

require_once __DIR__ . '/../config/user_database.php';

// Get database manager
$manager = UserDatabaseManager::getInstance();

try {
  // Get master connection
  $masterConn = $manager->getMasterConnection();

  // Get all user databases
  $stmt = $masterConn->query("SELECT database_name FROM users WHERE status = 'active'");
  $users = $stmt->fetchAll();

  $successCount = 0;
  $skipCount = 0;
  $errorCount = 0;

  foreach ($users as $user) {
    $databaseName = $user['database_name'];

    try {
      // Connect to user's database
      $userConn = $manager->getUserConnection($databaseName);

      // Check if products table exists
      $checkTable = $userConn->query("SHOW TABLES LIKE 'products'");

      if ($checkTable->rowCount() === 0) {
        echo "ℹ️  products table doesn't exist in {$databaseName}, skipping...\n";
        $skipCount++;
        continue;
      }

      // Check which columns need to be added
      $checkColumns = [
        'short_description',
        'product_type',
        'catalog_visibility',
        'featured',
        'virtual',
        'sale_price',
        'sale_date_from',
        'sale_date_to',
        'low_stock_amount',
        'tax_status',
        'tax_class',
        'weight',
        'length',
        'width',
        'height',
        'shipping_class',
        'purchase_note',
        'tags',
        'reviews_allowed',
        'sold_individually'
      ];

      $existingColumns = [];
      $result = $userConn->query("SHOW COLUMNS FROM products");
      while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        $existingColumns[] = $row['Field'];
      }

      $columnsToAdd = [];
      foreach ($checkColumns as $column) {
        if (!in_array($column, $existingColumns)) {
          $columnsToAdd[] = $column;
        }
      }

      if (empty($columnsToAdd)) {
        echo "ℹ️  All WooCommerce fields already exist in products table in {$databaseName}\n";
        $skipCount++;
        continue;
      }

      // Add columns one by one
      $alterStatements = [];

      if (in_array('short_description', $columnsToAdd)) {
        $alterStatements[] = "ADD COLUMN short_description TEXT NULL AFTER description";
      }

      if (in_array('product_type', $columnsToAdd)) {
        $alterStatements[] = "ADD COLUMN product_type VARCHAR(50) DEFAULT 'simple' AFTER status";
      }

      if (in_array('catalog_visibility', $columnsToAdd)) {
        $alterStatements[] = "ADD COLUMN catalog_visibility VARCHAR(50) DEFAULT 'visible' AFTER product_type";
      }

      if (in_array('featured', $columnsToAdd)) {
        $alterStatements[] = "ADD COLUMN featured TINYINT(1) DEFAULT 0 AFTER catalog_visibility";
      }

      if (in_array('virtual', $columnsToAdd)) {
        $alterStatements[] = "ADD COLUMN virtual TINYINT(1) DEFAULT 0 AFTER featured";
      }

      if (in_array('sale_price', $columnsToAdd)) {
        $alterStatements[] = "ADD COLUMN sale_price DECIMAL(10,2) NULL AFTER price";
      }

      if (in_array('sale_date_from', $columnsToAdd)) {
        $alterStatements[] = "ADD COLUMN sale_date_from DATE NULL AFTER sale_price";
      }

      if (in_array('sale_date_to', $columnsToAdd)) {
        $alterStatements[] = "ADD COLUMN sale_date_to DATE NULL AFTER sale_date_from";
      }

      if (in_array('low_stock_amount', $columnsToAdd)) {
        $alterStatements[] = "ADD COLUMN low_stock_amount INT NULL AFTER stock";
      }

      if (in_array('tax_status', $columnsToAdd)) {
        $alterStatements[] = "ADD COLUMN tax_status VARCHAR(50) DEFAULT 'taxable' AFTER virtual";
      }

      if (in_array('tax_class', $columnsToAdd)) {
        $alterStatements[] = "ADD COLUMN tax_class VARCHAR(50) DEFAULT '' AFTER tax_status";
      }

      if (in_array('weight', $columnsToAdd)) {
        $alterStatements[] = "ADD COLUMN weight DECIMAL(10,2) NULL AFTER tax_class";
      }

      if (in_array('length', $columnsToAdd)) {
        $alterStatements[] = "ADD COLUMN length DECIMAL(10,2) NULL AFTER weight";
      }

      if (in_array('width', $columnsToAdd)) {
        $alterStatements[] = "ADD COLUMN width DECIMAL(10,2) NULL AFTER length";
      }

      if (in_array('height', $columnsToAdd)) {
        $alterStatements[] = "ADD COLUMN height DECIMAL(10,2) NULL AFTER width";
      }

      if (in_array('shipping_class', $columnsToAdd)) {
        $alterStatements[] = "ADD COLUMN shipping_class VARCHAR(100) NULL AFTER height";
      }

      if (in_array('purchase_note', $columnsToAdd)) {
        $alterStatements[] = "ADD COLUMN purchase_note TEXT NULL AFTER shipping_class";
      }

      if (in_array('tags', $columnsToAdd)) {
        $alterStatements[] = "ADD COLUMN tags VARCHAR(500) NULL AFTER purchase_note";
      }

      if (in_array('reviews_allowed', $columnsToAdd)) {
        $alterStatements[] = "ADD COLUMN reviews_allowed TINYINT(1) DEFAULT 1 AFTER tags";
      }

      if (in_array('sold_individually', $columnsToAdd)) {
        $alterStatements[] = "ADD COLUMN sold_individually TINYINT(1) DEFAULT 0 AFTER reviews_allowed";
      }

      // Execute all ALTER statements
      foreach ($alterStatements as $statement) {
        $sql = "ALTER TABLE products " . $statement;
        $userConn->exec($sql);
      }

      echo "✓ Successfully added " . count($columnsToAdd) . " WooCommerce fields to products table in {$databaseName}\n";
      $successCount++;
    } catch (Exception $e) {
      echo "❌ Error updating {$databaseName}: " . $e->getMessage() . "\n";
      $errorCount++;
    }
  }

  echo "\nMigration Summary:\n";
  echo "✓ Successfully updated: {$successCount} databases\n";
  echo "ℹ️  Skipped (already up to date): {$skipCount} databases\n";
  echo "❌ Errors: {$errorCount} databases\n";
} catch (PDOException $e) {
  echo "❌ Database Error: " . $e->getMessage() . "\n";
  exit(1);
} catch (Exception $e) {
  echo "❌ Error: " . $e->getMessage() . "\n";
  exit(1);
}

echo "\nMigration completed!\n";
