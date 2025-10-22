<?php

/**
 * Migration: Add app_password column to woocommerce_apis table
 * 
 * This migration adds the app_password field to support WordPress Application Passwords
 * for image uploads in WooCommerce integration.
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

      // Check if woocommerce_apis table exists
      $checkTable = $userConn->query("SHOW TABLES LIKE 'woocommerce_apis'");

      if ($checkTable->rowCount() === 0) {
        echo "ℹ️  woocommerce_apis table doesn't exist in {$databaseName}, skipping...\n";
        $skipCount++;
        continue;
      }

      // Check if the column already exists
      $checkColumn = $userConn->query("SHOW COLUMNS FROM woocommerce_apis LIKE 'app_password'");

      if ($checkColumn->rowCount() === 0) {
        // Add the app_password column
        $sql = "ALTER TABLE woocommerce_apis ADD COLUMN app_password VARCHAR(255) NULL AFTER consumer_secret";
        $userConn->exec($sql);

        echo "✓ Successfully added app_password column to woocommerce_apis table in {$databaseName}\n";
        $successCount++;
      } else {
        echo "ℹ️  app_password column already exists in woocommerce_apis table in {$databaseName}\n";
        $skipCount++;
      }

      // Ensure app_username exists
      try {
        $checkUserCol = $userConn->query("SHOW COLUMNS FROM woocommerce_apis LIKE 'app_username'");
        if ($checkUserCol->rowCount() === 0) {
          $userConn->exec("ALTER TABLE woocommerce_apis ADD COLUMN app_username VARCHAR(191) NULL AFTER consumer_secret");
          echo "✓ Added app_username column to woocommerce_apis in {$databaseName}\n";
        }
      } catch (Exception $ie) {
        echo "⚠️  Could not ensure app_username in {$databaseName}: " . $ie->getMessage() . "\n";
      }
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
