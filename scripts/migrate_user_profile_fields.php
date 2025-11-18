<?php

/**
 * Migration Script: Add Profile Fields to Users Table
 * 
 * This script adds new profile fields to the users table in the master database:
 * - phone: User's phone number (optional)
 * - avatar: URL/path to user's profile photo
 * - timezone: User's timezone preference
 * - language: User's language preference
 * - theme: User's theme preference (light/dark/auto)
 * - two_factor_secret: Secret key for 2FA
 * - two_factor_enabled: Boolean for 2FA status
 * 
 * Run this script once to update the database schema.
 */

require_once __DIR__ . '/../config/user_database.php';

try {
  $dbManager = UserDatabaseManager::getInstance();
  $masterConn = $dbManager->getMasterConnection();

  echo "Starting migration: Adding profile fields to users table...\n\n";

  // Check if columns already exist before adding
  $columns = [
    'phone' => "ALTER TABLE users ADD COLUMN phone VARCHAR(20) NULL AFTER last_name",
    'avatar' => "ALTER TABLE users ADD COLUMN avatar VARCHAR(255) NULL AFTER phone",
    'timezone' => "ALTER TABLE users ADD COLUMN timezone VARCHAR(50) DEFAULT 'America/New_York' AFTER avatar",
    'language' => "ALTER TABLE users ADD COLUMN language VARCHAR(10) DEFAULT 'en' AFTER timezone",
    'theme' => "ALTER TABLE users ADD COLUMN theme VARCHAR(20) DEFAULT 'light' AFTER language",
    'two_factor_secret' => "ALTER TABLE users ADD COLUMN two_factor_secret VARCHAR(255) NULL AFTER theme",
    'two_factor_enabled' => "ALTER TABLE users ADD COLUMN two_factor_enabled TINYINT(1) DEFAULT 0 AFTER two_factor_secret"
  ];

  foreach ($columns as $columnName => $sql) {
    try {
      // Check if column exists
      $stmt = $masterConn->prepare("
        SELECT COUNT(*) as count 
        FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_SCHEMA = 'inventory_users' 
        AND TABLE_NAME = 'users' 
        AND COLUMN_NAME = ?
      ");
      $stmt->execute([$columnName]);
      $result = $stmt->fetch();

      if ($result['count'] == 0) {
        // Column doesn't exist, add it
        $masterConn->exec($sql);
        echo "✓ Added column: {$columnName}\n";
      } else {
        echo "• Column already exists: {$columnName} (skipped)\n";
      }
    } catch (Exception $e) {
      echo "✗ Error adding column {$columnName}: " . $e->getMessage() . "\n";
    }
  }

  echo "\n✓ Migration completed successfully!\n";
  echo "\nNew profile fields added:\n";
  echo "  - phone: User's phone number\n";
  echo "  - avatar: Profile photo path\n";
  echo "  - timezone: Timezone preference\n";
  echo "  - language: Language preference\n";
  echo "  - theme: Theme preference (light/dark/auto)\n";
  echo "  - two_factor_secret: 2FA secret key\n";
  echo "  - two_factor_enabled: 2FA status\n";
} catch (Exception $e) {
  echo "✗ Migration failed: " . $e->getMessage() . "\n";
  exit(1);
}
