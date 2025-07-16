<?php

/**
 * Tenant Bootstrap - Handles tenant initialization and context management
 * This file is responsible for setting up tenant context during authentication
 */

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/../app/Models/Tenant.php';

class TenantBootstrap
{
  private static $initialized = false;
  private static $currentTenant = null;

  /**
   * Initialize the tenant system
   */
  public static function initialize()
  {
    if (self::$initialized) {
      return;
    }

    // Start session if not already started
    if (session_status() === PHP_SESSION_NONE) {
      session_start();
    }

    // Check if tenant context exists in session
    if (isset($_SESSION['tenant_id'])) {
      $oldTenantId = $_SESSION['tenant_id'];
      $success = self::setTenantContext($oldTenantId);
      if (!$success) {
        // Clear invalid tenant session data
        self::clearTenantContext();
        error_log("Cleared invalid tenant session data for tenant ID: " . $oldTenantId);
      }
    }

    self::$initialized = true;
  }

  /**
   * Set tenant context for current session
   */
  public static function setTenantContext($tenantId)
  {
    try {
      $tenant = initializeTenant($tenantId);
      if ($tenant) {
        $_SESSION['tenant_id'] = $tenantId;
        $_SESSION['tenant_name'] = $tenant['name'];
        $_SESSION['tenant_database'] = $tenant['database_name'];
        self::$currentTenant = $tenant;
        return true;
      }
    } catch (Exception $e) {
      error_log("Failed to set tenant context: " . $e->getMessage());
    }
    return false;
  }

  /**
   * Get current tenant information
   */
  public static function getCurrentTenant()
  {
    return self::$currentTenant;
  }

  /**
   * Clear tenant context (used during logout)
   */
  public static function clearTenantContext()
  {
    unset($_SESSION['tenant_id']);
    unset($_SESSION['tenant_name']);
    unset($_SESSION['tenant_database']);
    self::$currentTenant = null;
  }

  /**
   * Check if user has access to specific tenant
   */
  public static function userHasAccessToTenant($userId, $tenantId)
  {
    try {
      $masterConn = getMasterConnection();
      $stmt = $masterConn->prepare("
                SELECT 1 FROM tenant_users 
                WHERE user_id = ? AND tenant_id = ? AND status = 'active'
            ");
      $stmt->execute([$userId, $tenantId]);
      return $stmt->fetchColumn() !== false;
    } catch (Exception $e) {
      error_log("Failed to check tenant access: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Get all tenants accessible by a user
   */
  public static function getUserTenants($userId)
  {
    try {
      $masterConn = getMasterConnection();
      $stmt = $masterConn->prepare("
                SELECT t.id, t.name, t.database_name, t.domain, tu.role
                FROM tenants t
                JOIN tenant_users tu ON t.id = tu.tenant_id
                WHERE tu.user_id = ? AND tu.status = 'active' AND t.status = 'active'
                ORDER BY t.name
            ");
      $stmt->execute([$userId]);
      return $stmt->fetchAll();
    } catch (Exception $e) {
      error_log("Failed to get user tenants: " . $e->getMessage());
      return [];
    }
  }

  /**
   * Create the default tenant database with existing data
   */
  public static function createDefaultTenant()
  {
    try {
      $manager = TenantDatabaseManager::getInstance();

      // Create tenant database
      $result = $manager->createTenantDatabase(1, 'Default Organization', 1);

      if ($result['success']) {
        echo "✓ Default tenant database created: " . $result['database'] . "\n";
        return true;
      }
    } catch (Exception $e) {
      echo "✗ Failed to create default tenant: " . $e->getMessage() . "\n";
    }
    return false;
  }

  /**
   * Migrate existing data from testas database to default tenant
   */
  public static function migrateExistingData()
  {
    try {
      // Get legacy connection (testas database)
      $legacyConn = new PDO(
        "mysql:unix_socket=/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock;dbname=testas;charset=utf8mb4",
        'root',
        '',
        [
          PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
          PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
      );

      // Get tenant connection
      $tenantConn = getConnection(1);

      $tablesToMigrate = ['users', 'categories', 'suppliers', 'products', 'stock_movements'];

      foreach ($tablesToMigrate as $table) {
        echo "Migrating $table... ";

        // Check if table exists in legacy database
        $stmt = $legacyConn->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$table]);
        if (!$stmt->fetch()) {
          echo "table doesn't exist in legacy DB, skipping.\n";
          continue;
        }

        // Get all data from legacy table
        $data = $legacyConn->query("SELECT * FROM $table")->fetchAll();

        if (empty($data)) {
          echo "no data to migrate.\n";
          continue;
        }

        // Get column info for INSERT statement
        $columns = array_keys($data[0]);
        $placeholders = ':' . implode(', :', $columns);
        $columnList = implode(', ', $columns);

        // Prepare INSERT statement for tenant database
        $insertSql = "INSERT INTO $table ($columnList) VALUES ($placeholders)";
        $insertStmt = $tenantConn->prepare($insertSql);

        $migratedCount = 0;
        foreach ($data as $row) {
          try {
            $insertStmt->execute($row);
            $migratedCount++;
          } catch (PDOException $e) {
            // Skip duplicates or other errors
            continue;
          }
        }

        echo "$migratedCount records migrated.\n";
      }

      echo "✓ Data migration completed successfully!\n";
      return true;
    } catch (Exception $e) {
      echo "✗ Migration failed: " . $e->getMessage() . "\n";
      return false;
    }
  }

  /**
   * Setup script for initializing the tenant system
   */
  public static function setupTenantSystem()
  {
    echo "=== Tenant System Setup ===\n\n";

    // Step 1: Create default tenant database
    echo "1. Creating default tenant database...\n";
    if (!self::createDefaultTenant()) {
      echo "   Setup failed at step 1.\n";
      return false;
    }

    // Step 2: Migrate existing data
    echo "\n2. Migrating existing data...\n";
    if (!self::migrateExistingData()) {
      echo "   Warning: Data migration failed, but system can still work.\n";
    }

    // Step 3: Update session to use default tenant
    echo "\n3. Setting up default tenant context...\n";
    if (self::setTenantContext(1)) {
      echo "✓ Default tenant context established.\n";
    } else {
      echo "✗ Failed to set default tenant context.\n";
    }

    echo "\n=== Setup Complete ===\n";
    echo "Your inventory system is now running with Database Per Tenant architecture!\n";
    echo "- Default tenant ID: 1\n";
    echo "- Default tenant database: tenant_default\n";
    echo "- Master database: inventory_master\n\n";

    return true;
  }
}

// Auto-initialize when included
TenantBootstrap::initialize();
