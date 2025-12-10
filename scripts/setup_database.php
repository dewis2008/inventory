<?php

/**
 * Database Setup Script
 *
 * This script creates the shared database and schema for the inventory system.
 *
 * Usage: php setup_database.php
 *
 * What this script does:
 * 1. Creates the inventory_shared database
 * 2. Creates all tables with user_id columns
 * 3. Sets up proper indexes and foreign keys
 */

require_once __DIR__ . '/config/user_database.php';

echo "\n";
echo "╔═══════════════════════════════════════════════════════════╗\n";
echo "║         Inventory System - Database Setup                ║\n";
echo "╚═══════════════════════════════════════════════════════════╝\n";
echo "\n";

try {
  // Create database connection
  $dsn = "mysql:unix_socket=/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock;charset=utf8mb4";
  $pdo = new PDO($dsn, 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
  ]);

  echo "✓ Connected to MySQL\n";

  // Create the shared database
  echo "\nCreating database 'inventory_shared'...\n";
  $pdo->exec("CREATE DATABASE IF NOT EXISTS `inventory_shared` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
  echo "✓ Database created\n";

  // Create schema
  echo "\nCreating tables...\n";
  $manager = SingleDatabaseManager::getInstance();
  $manager->createSharedSchema();
  echo "✓ All tables created successfully\n";

  echo "\n";
  echo "╔═══════════════════════════════════════════════════════════╗\n";
  echo "║              Setup Complete!                              ║\n";
  echo "╚═══════════════════════════════════════════════════════════╝\n";
  echo "\n";
  echo "Database: inventory_shared\n";
  echo "Tables created:\n";
  echo "  - users\n";
  echo "  - categories\n";
  echo "  - suppliers\n";
  echo "  - products\n";
  echo "  - stock_movements\n";
  echo "  - activity_log\n";
  echo "  - woocommerce_apis\n";
  echo "  - settings\n";
  echo "  - password_reset_codes\n";
  echo "  - remember_me_tokens\n";
  echo "\n";
  echo "All tables include user_id columns for data separation.\n";
  echo "QueryGuard will automatically enforce WHERE clauses.\n";
  echo "\n";
  echo "You can now use your application!\n\n";

} catch (Exception $e) {
  echo "\n❌ Error: " . $e->getMessage() . "\n\n";
  exit(1);
}
