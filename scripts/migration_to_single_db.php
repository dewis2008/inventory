<?php

/**
 * Migration Script: Multi-Database to Single Shared Database
 *
 * This script migrates from the old multi-database structure (one database per user)
 * to the new single shared database structure with user_id filtering.
 *
 * IMPORTANT: Run this script from the command line
 * Usage: php migration_to_single_db.php
 *
 * What this script does:
 * 1. Creates the new shared database (inventory_shared)
 * 2. Creates all tables with user_id columns
 * 3. Migrates data from each user's database to the shared database
 * 4. Adds user_id to all migrated records
 * 5. Optionally drops old user databases after successful migration
 *
 * BACKUP YOUR DATA BEFORE RUNNING THIS SCRIPT!
 */

require_once __DIR__ . '/config/user_database.php';
require_once __DIR__ . '/config/user_database_single.php';

class DatabaseMigrator
{
  private $oldManager;
  private $newManager;
  private $config;
  private $log = [];

  public function __construct()
  {
    $this->oldManager = UserDatabaseManager::getInstance();
    $this->newManager = SingleDatabaseManager::getInstance();

    $this->config = [
      'host' => 'localhost',
      'user' => 'root',
      'pass' => '',
      'socket' => '/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock',
      'old_master_db' => 'inventory_users',
      'new_shared_db' => 'inventory_shared'
    ];
  }

  /**
   * Main migration process
   */
  public function migrate($dropOldDatabases = false)
  {
    try {
      $this->log("=== Starting Migration to Single Database ===\n");

      // Step 1: Create shared database
      $this->log("Step 1: Creating shared database...");
      $this->createSharedDatabase();
      $this->log("✓ Shared database created\n");

      // Step 2: Get all users from master database
      $this->log("Step 2: Retrieving all users...");
      $users = $this->getAllUsers();
      $this->log("✓ Found " . count($users) . " users\n");

      // Step 3: Migrate each user's data
      $this->log("Step 3: Migrating user data...");
      $successCount = 0;
      $failCount = 0;

      foreach ($users as $user) {
        try {
          $this->log("\n  Migrating user: {$user['username']} (ID: {$user['id']})");
          $this->migrateUserData($user);
          $successCount++;
          $this->log("  ✓ Successfully migrated user {$user['username']}");
        } catch (Exception $e) {
          $failCount++;
          $this->log("  ✗ Failed to migrate user {$user['username']}: " . $e->getMessage());
        }
      }

      $this->log("\n=== Migration Summary ===");
      $this->log("Total users: " . count($users));
      $this->log("Successfully migrated: {$successCount}");
      $this->log("Failed: {$failCount}");

      // Step 4: Optionally drop old databases
      if ($dropOldDatabases && $failCount === 0) {
        $this->log("\nStep 4: Cleaning up old databases...");
        $this->dropOldDatabases($users);
        $this->log("✓ Old databases removed\n");
      } else {
        $this->log("\nOld databases NOT removed (set \$dropOldDatabases = true to remove them)");
      }

      $this->log("\n=== Migration Complete ===\n");

      // Save log to file
      $this->saveLog();

      return [
        'success' => true,
        'total' => count($users),
        'migrated' => $successCount,
        'failed' => $failCount
      ];

    } catch (Exception $e) {
      $this->log("FATAL ERROR: " . $e->getMessage());
      $this->saveLog();
      throw $e;
    }
  }

  /**
   * Create the shared database and schema
   */
  private function createSharedDatabase()
  {
    $dsn = "mysql:unix_socket={$this->config['socket']};charset=utf8mb4";
    $pdo = new PDO($dsn, $this->config['user'], $this->config['pass']);

    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$this->config['new_shared_db']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    // Create schema
    $this->newManager->createSharedSchema();
  }

  /**
   * Get all users from master database
   */
  private function getAllUsers()
  {
    $masterConn = $this->oldManager->getMasterConnection();
    $stmt = $masterConn->query("SELECT id, username, email, database_name FROM users WHERE status = 'active' ORDER BY id");
    return $stmt->fetchAll();
  }

  /**
   * Migrate a single user's data
   */
  private function migrateUserData($user)
  {
    $userId = $user['id'];
    $databaseName = $user['database_name'];

    // Connect to old user database
    $oldConn = $this->oldManager->getUserConnection($databaseName);

    // Get raw connection to new shared database
    $newConn = $this->newManager->getMasterConnection();

    // Begin transaction
    $newConn->beginTransaction();

    try {
      // Migrate categories
      $this->migrateTable($oldConn, $newConn, 'categories', $userId);

      // Migrate suppliers
      $this->migrateTable($oldConn, $newConn, 'suppliers', $userId);

      // Migrate products
      $this->migrateTable($oldConn, $newConn, 'products', $userId);

      // Migrate stock_movements
      $this->migrateTable($oldConn, $newConn, 'stock_movements', $userId);

      // Migrate activity_log
      $this->migrateTable($oldConn, $newConn, 'activity_log', $userId);

      // Migrate woocommerce_apis
      $this->migrateTable($oldConn, $newConn, 'woocommerce_apis', $userId, ['user_id']); // Skip user_id column if exists

      // Migrate settings
      $this->migrateTable($oldConn, $newConn, 'settings', $userId, ['user_id']); // Skip user_id column if exists

      // Commit transaction
      $newConn->commit();

    } catch (Exception $e) {
      $newConn->rollBack();
      throw $e;
    }
  }

  /**
   * Migrate a table from old database to new database
   */
  private function migrateTable($oldConn, $newConn, $tableName, $userId, $skipColumns = [])
  {
    try {
      // Check if table exists in old database
      $stmt = $oldConn->query("SHOW TABLES LIKE '{$tableName}'");
      if ($stmt->rowCount() === 0) {
        $this->log("    - {$tableName}: table doesn't exist, skipping");
        return;
      }

      // Get columns from old table
      $stmt = $oldConn->query("DESCRIBE {$tableName}");
      $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

      // Remove columns to skip and columns that don't exist in old table
      $columns = array_diff($columns, $skipColumns);
      $columns = array_diff($columns, ['user_id']); // Always exclude user_id from old table

      // Get data from old table
      $stmt = $oldConn->query("SELECT * FROM {$tableName}");
      $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

      if (count($rows) === 0) {
        $this->log("    - {$tableName}: no data, skipping");
        return;
      }

      // Prepare INSERT statement for new table
      $columnsList = implode(', ', $columns);
      $placeholders = implode(', ', array_fill(0, count($columns), '?'));

      $insertSql = "INSERT INTO {$tableName} (user_id, {$columnsList}) VALUES (?, {$placeholders})";
      $insertStmt = $newConn->prepare($insertSql);

      // Insert each row with user_id
      $insertedCount = 0;
      foreach ($rows as $row) {
        $values = [$userId];
        foreach ($columns as $column) {
          $values[] = $row[$column] ?? null;
        }

        $insertStmt->execute($values);
        $insertedCount++;
      }

      $this->log("    - {$tableName}: migrated {$insertedCount} rows");

    } catch (Exception $e) {
      throw new Exception("Failed to migrate table {$tableName}: " . $e->getMessage());
    }
  }

  /**
   * Drop old user databases
   */
  private function dropOldDatabases($users)
  {
    $dsn = "mysql:unix_socket={$this->config['socket']};charset=utf8mb4";
    $pdo = new PDO($dsn, $this->config['user'], $this->config['pass']);

    foreach ($users as $user) {
      try {
        $databaseName = $user['database_name'];
        $pdo->exec("DROP DATABASE IF EXISTS `{$databaseName}`");
        $this->log("  ✓ Dropped database: {$databaseName}");
      } catch (Exception $e) {
        $this->log("  ✗ Failed to drop database {$user['database_name']}: " . $e->getMessage());
      }
    }
  }

  /**
   * Log a message
   */
  private function log($message)
  {
    $this->log[] = $message;
    echo $message . "\n";
  }

  /**
   * Save log to file
   */
  private function saveLog()
  {
    $logFile = __DIR__ . '/migration_log_' . date('Y-m-d_H-i-s') . '.txt';
    file_put_contents($logFile, implode("\n", $this->log));
    echo "\nLog saved to: {$logFile}\n";
  }
}

// Run migration if executed directly
if (php_sapi_name() === 'cli') {
  echo "\n";
  echo "╔═══════════════════════════════════════════════════════════╗\n";
  echo "║   DATABASE MIGRATION: Multi-DB to Single Shared DB       ║\n";
  echo "╚═══════════════════════════════════════════════════════════╝\n";
  echo "\n";
  echo "⚠️  WARNING: This will migrate all user data to a new database.\n";
  echo "   Make sure you have backed up your data before proceeding!\n";
  echo "\n";

  echo "Do you want to proceed with the migration? (yes/no): ";
  $handle = fopen("php://stdin", "r");
  $line = trim(fgets($handle));

  if (strtolower($line) !== 'yes') {
    echo "\nMigration cancelled.\n\n";
    exit(0);
  }

  echo "\nDo you want to DROP old user databases after migration? (yes/no): ";
  $line = trim(fgets($handle));
  $dropOldDatabases = (strtolower($line) === 'yes');

  fclose($handle);

  echo "\n";

  try {
    $migrator = new DatabaseMigrator();
    $result = $migrator->migrate($dropOldDatabases);

    if ($result['failed'] === 0) {
      echo "\n✅ Migration completed successfully!\n";
      echo "\nNext steps:\n";
      echo "1. Update config/database.php to use SingleDatabaseManager\n";
      echo "2. Test your application thoroughly\n";
      echo "3. Update session handling (no more 'user_database' in session)\n";
      echo "\n";
    } else {
      echo "\n⚠️  Migration completed with errors. Please check the log file.\n\n";
    }

  } catch (Exception $e) {
    echo "\n❌ Migration failed: " . $e->getMessage() . "\n\n";
    exit(1);
  }

} else {
  echo "This script must be run from the command line.\n";
  echo "Usage: php migration_to_single_db.php\n";
  exit(1);
}
