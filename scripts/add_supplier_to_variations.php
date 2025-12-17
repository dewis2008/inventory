<?php

/**
 * Migration Script: Add supplier_id column to product_variations table
 * This allows tracking which supplier provides each product variation
 */

require_once __DIR__ . '/../config/database.php';

try {
  $db = SingleDatabaseManager::getInstance();
  $conn = $db->getMasterConnection();

  echo "Adding supplier_id column to product_variations table...\n";

  // Check if column already exists
  $checkSql = "SHOW COLUMNS FROM product_variations LIKE 'supplier_id'";
  $result = $conn->query($checkSql);

  if ($result->rowCount() > 0) {
    echo "✓ Column supplier_id already exists in product_variations table.\n";
  } else {
    // Add the supplier_id column
    $sql = "ALTER TABLE product_variations 
            ADD COLUMN supplier_id INT DEFAULT NULL AFTER shipping_class,
            ADD INDEX idx_supplier_id (supplier_id),
            ADD CONSTRAINT fk_variation_supplier 
            FOREIGN KEY (supplier_id) REFERENCES suppliers(id) 
            ON DELETE SET NULL";

    $conn->exec($sql);
    echo "✓ Successfully added supplier_id column to product_variations table.\n";
    echo "✓ Added index on supplier_id.\n";
    echo "✓ Added foreign key constraint to suppliers table.\n";
  }

  echo "\n✓ Migration completed successfully!\n";
} catch (PDOException $e) {
  echo "✗ Error: " . $e->getMessage() . "\n";
  exit(1);
}
