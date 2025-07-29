<?php

/**
 * Row Level Security Implementation for Multi-Tenancy
 * Uses MySQL's native capabilities and triggers to enforce tenant isolation
 */

class RowLevelSecurityManager
{
  private $connection;
  private static $instance = null;
  private $currentTenantId = null;

  private function __construct($connection)
  {
    $this->connection = $connection;
  }

  public static function getInstance($connection = null)
  {
    if (self::$instance === null) {
      if ($connection === null) {
        throw new Exception("Database connection required for first initialization");
      }
      self::$instance = new self($connection);
    }
    return self::$instance;
  }

  /**
   * Set the current tenant context for the session
   */
  public function setTenantContext($tenantId)
  {
    if (!is_numeric($tenantId) || $tenantId <= 0) {
      throw new Exception("Invalid tenant ID");
    }

    $this->currentTenantId = $tenantId;

    // Set MySQL session variable for tenant context
    $stmt = $this->connection->prepare("SET @current_tenant_id = ?");
    $stmt->execute([$tenantId]);

    // Also set in PHP session for additional validation
    $_SESSION['rls_tenant_id'] = $tenantId;

    return true;
  }

  /**
   * Get current tenant ID
   */
  public function getCurrentTenantId()
  {
    if ($this->currentTenantId === null) {
      // Try to get from session
      if (isset($_SESSION['rls_tenant_id'])) {
        $this->currentTenantId = $_SESSION['rls_tenant_id'];

        // Re-set MySQL session variable
        $stmt = $this->connection->prepare("SET @current_tenant_id = ?");
        $stmt->execute([$this->currentTenantId]);
      }
    }

    return $this->currentTenantId;
  }

  /**
   * Clear tenant context
   */
  public function clearTenantContext()
  {
    $this->currentTenantId = null;
    $this->connection->exec("SET @current_tenant_id = NULL");
    unset($_SESSION['rls_tenant_id']);
  }

  /**
   * Create RLS policies for existing tables
   */
  public function createRLSPolicies()
  {
    try {
      $this->connection->beginTransaction();

      // Create tenant validation function
      $this->createTenantValidationFunction();

      // Create RLS triggers for each table
      $this->createRLSTriggersForProducts();
      $this->createRLSTriggersForCategories();
      $this->createRLSTriggersForSuppliers();
      $this->createRLSTriggersForStockMovements();
      $this->createRLSTriggersForActivityLog();

      // Create views with built-in RLS
      $this->createSecureViews();

      $this->connection->commit();
      return true;
    } catch (Exception $e) {
      $this->connection->rollback();
      throw new Exception("Failed to create RLS policies: " . $e->getMessage());
    }
  }

  /**
   * Create tenant validation function
   */
  private function createTenantValidationFunction()
  {
    $sql = "
        DROP FUNCTION IF EXISTS validate_tenant_access;
        ";
    $this->connection->exec($sql);

    $sql = "
        CREATE FUNCTION validate_tenant_access(record_user_id INT) 
        RETURNS BOOLEAN
        READS SQL DATA
        DETERMINISTIC
        BEGIN
            DECLARE current_tenant INT;
            DECLARE user_tenant INT;
            
            -- Get current tenant from session variable
            SET current_tenant = @current_tenant_id;
            
            -- If no tenant context set, deny access
            IF current_tenant IS NULL THEN
                RETURN FALSE;
            END IF;
            
            -- Get user's tenant
            SELECT tenant_id INTO user_tenant 
            FROM tenant_users 
            WHERE user_id = record_user_id AND status = 'active' 
            LIMIT 1;
            
            -- Check if user belongs to current tenant
            RETURN (user_tenant = current_tenant);
        END
        ";
    $this->connection->exec($sql);
  }

  /**
   * Create RLS triggers for products table
   */
  private function createRLSTriggersForProducts()
  {
    // Drop existing triggers
    $this->connection->exec("DROP TRIGGER IF EXISTS products_rls_insert");
    $this->connection->exec("DROP TRIGGER IF EXISTS products_rls_update");

    // Insert trigger
    $sql = "
        CREATE TRIGGER products_rls_insert
        BEFORE INSERT ON products
        FOR EACH ROW
        BEGIN
            DECLARE current_tenant INT;
            DECLARE product_count INT;
            DECLARE max_products INT;
            DECLARE tenant_db_name VARCHAR(255);
            
            SET current_tenant = @current_tenant_id;
            
            IF current_tenant IS NULL THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No tenant context set';
            END IF;
            
            -- Validate user belongs to current tenant
            IF NOT validate_tenant_access(NEW.user_id) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Access denied: User does not belong to current tenant';
            END IF;
            
            -- Check product limit
            SET tenant_db_name = CONCAT('tenant_', current_tenant);
            
            -- Get max_products from master database
            SET @sql = CONCAT('SELECT config_value INTO @max_products FROM master_inventory.tenant_configurations WHERE tenant_id = ', current_tenant, ' AND config_key = ''max_products''');
            PREPARE stmt FROM @sql;
            EXECUTE stmt;
            DEALLOCATE PREPARE stmt;
            
            SET max_products = CAST(@max_products AS UNSIGNED);
            
            IF max_products IS NOT NULL AND max_products > 0 THEN
                -- Count current products for the user
                SELECT COUNT(*) INTO product_count FROM products WHERE user_id = NEW.user_id;
                
                IF product_count >= max_products THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = CONCAT('Product limit reached. Maximum allowed: ', max_products);
                END IF;
            END IF;
        END
        ";
    $this->connection->exec($sql);

    // Update trigger
    $sql = "
        CREATE TRIGGER products_rls_update
        BEFORE UPDATE ON products
        FOR EACH ROW
        BEGIN
            DECLARE current_tenant INT;
            SET current_tenant = @current_tenant_id;
            
            IF current_tenant IS NULL THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No tenant context set';
            END IF;
            
            -- Validate old record belongs to current tenant
            IF NOT validate_tenant_access(OLD.user_id) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Access denied: Cannot modify record from different tenant';
            END IF;
            
            -- Validate new user belongs to current tenant
            IF NOT validate_tenant_access(NEW.user_id) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Access denied: Cannot assign to user from different tenant';
            END IF;
        END
        ";
    $this->connection->exec($sql);
  }

  /**
   * Create RLS triggers for categories table
   */
  private function createRLSTriggersForCategories()
  {
    $this->connection->exec("DROP TRIGGER IF EXISTS categories_rls_insert");
    $this->connection->exec("DROP TRIGGER IF EXISTS categories_rls_update");

    $sql = "
        CREATE TRIGGER categories_rls_insert
        BEFORE INSERT ON categories
        FOR EACH ROW
        BEGIN
            DECLARE current_tenant INT;
            DECLARE category_count INT;
            DECLARE max_categories INT;
            DECLARE tenant_db_name VARCHAR(255);
            
            SET current_tenant = @current_tenant_id;
            
            IF current_tenant IS NULL THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No tenant context set';
            END IF;
            
            IF NOT validate_tenant_access(NEW.user_id) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Access denied: User does not belong to current tenant';
            END IF;
            
            -- Check category limit
            SET tenant_db_name = CONCAT('tenant_', current_tenant);
            
            -- Get max_categories from master database
            SET @sql = CONCAT('SELECT config_value INTO @max_categories FROM master_inventory.tenant_configurations WHERE tenant_id = ', current_tenant, ' AND config_key = ''max_categories''');
            PREPARE stmt FROM @sql;
            EXECUTE stmt;
            DEALLOCATE PREPARE stmt;
            
            SET max_categories = CAST(@max_categories AS UNSIGNED);
            
            IF max_categories IS NOT NULL AND max_categories > 0 THEN
                -- Count current categories for the user
                SELECT COUNT(*) INTO category_count FROM categories WHERE user_id = NEW.user_id;
                
                IF category_count >= max_categories THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = CONCAT('Category limit reached. Maximum allowed: ', max_categories);
                END IF;
            END IF;
        END
        ";
    $this->connection->exec($sql);

    $sql = "
        CREATE TRIGGER categories_rls_update
        BEFORE UPDATE ON categories
        FOR EACH ROW
        BEGIN
            DECLARE current_tenant INT;
            SET current_tenant = @current_tenant_id;
            
            IF current_tenant IS NULL THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No tenant context set';
            END IF;
            
            IF NOT validate_tenant_access(OLD.user_id) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Access denied: Cannot modify record from different tenant';
            END IF;
            
            IF NOT validate_tenant_access(NEW.user_id) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Access denied: Cannot assign to user from different tenant';
            END IF;
        END
        ";
    $this->connection->exec($sql);
  }

  /**
   * Create RLS triggers for suppliers table
   */
  private function createRLSTriggersForSuppliers()
  {
    $this->connection->exec("DROP TRIGGER IF EXISTS suppliers_rls_insert");
    $this->connection->exec("DROP TRIGGER IF EXISTS suppliers_rls_update");

    $sql = "
        CREATE TRIGGER suppliers_rls_insert
        BEFORE INSERT ON suppliers
        FOR EACH ROW
        BEGIN
            DECLARE current_tenant INT;
            DECLARE supplier_count INT;
            DECLARE max_suppliers INT;
            DECLARE tenant_db_name VARCHAR(255);
            
            SET current_tenant = @current_tenant_id;
            
            IF current_tenant IS NULL THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No tenant context set';
            END IF;
            
            IF NOT validate_tenant_access(NEW.user_id) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Access denied: User does not belong to current tenant';
            END IF;
            
            -- Check supplier limit
            SET tenant_db_name = CONCAT('tenant_', current_tenant);
            
            -- Get max_suppliers from master database
            SET @sql = CONCAT('SELECT config_value INTO @max_suppliers FROM master_inventory.tenant_configurations WHERE tenant_id = ', current_tenant, ' AND config_key = ''max_suppliers''');
            PREPARE stmt FROM @sql;
            EXECUTE stmt;
            DEALLOCATE PREPARE stmt;
            
            SET max_suppliers = CAST(@max_suppliers AS UNSIGNED);
            
            IF max_suppliers IS NOT NULL AND max_suppliers > 0 THEN
                -- Count current suppliers for the user
                SELECT COUNT(*) INTO supplier_count FROM suppliers WHERE user_id = NEW.user_id;
                
                IF supplier_count >= max_suppliers THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = CONCAT('Supplier limit reached. Maximum allowed: ', max_suppliers);
                END IF;
            END IF;
        END
        ";
    $this->connection->exec($sql);

    $sql = "
        CREATE TRIGGER suppliers_rls_update
        BEFORE UPDATE ON suppliers
        FOR EACH ROW
        BEGIN
            DECLARE current_tenant INT;
            SET current_tenant = @current_tenant_id;
            
            IF current_tenant IS NULL THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No tenant context set';
            END IF;
            
            IF NOT validate_tenant_access(OLD.user_id) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Access denied: Cannot modify record from different tenant';
            END IF;
            
            IF NOT validate_tenant_access(NEW.user_id) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Access denied: Cannot assign to user from different tenant';
            END IF;
        END
        ";
    $this->connection->exec($sql);
  }

  /**
   * Create RLS triggers for stock_movements table
   */
  private function createRLSTriggersForStockMovements()
  {
    $this->connection->exec("DROP TRIGGER IF EXISTS stock_movements_rls_insert");
    $this->connection->exec("DROP TRIGGER IF EXISTS stock_movements_rls_update");

    $sql = "
        CREATE TRIGGER stock_movements_rls_insert
        BEFORE INSERT ON stock_movements
        FOR EACH ROW
        BEGIN
            DECLARE current_tenant INT;
            SET current_tenant = @current_tenant_id;
            
            IF current_tenant IS NULL THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No tenant context set';
            END IF;
            
            IF NOT validate_tenant_access(NEW.user_id) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Access denied: User does not belong to current tenant';
            END IF;
        END
        ";
    $this->connection->exec($sql);

    $sql = "
        CREATE TRIGGER stock_movements_rls_update
        BEFORE UPDATE ON stock_movements
        FOR EACH ROW
        BEGIN
            DECLARE current_tenant INT;
            SET current_tenant = @current_tenant_id;
            
            IF current_tenant IS NULL THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No tenant context set';
            END IF;
            
            IF NOT validate_tenant_access(OLD.user_id) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Access denied: Cannot modify record from different tenant';
            END IF;
            
            IF NOT validate_tenant_access(NEW.user_id) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Access denied: Cannot assign to user from different tenant';
            END IF;
        END
        ";
    $this->connection->exec($sql);
  }

  /**
   * Create RLS triggers for activity_log table
   */
  private function createRLSTriggersForActivityLog()
  {
    $this->connection->exec("DROP TRIGGER IF EXISTS activity_log_rls_insert");

    $sql = "
        CREATE TRIGGER activity_log_rls_insert
        BEFORE INSERT ON activity_log
        FOR EACH ROW
        BEGIN
            DECLARE current_tenant INT;
            SET current_tenant = @current_tenant_id;
            
            IF current_tenant IS NULL THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No tenant context set';
            END IF;
            
            IF NEW.user_id IS NOT NULL AND NOT validate_tenant_access(NEW.user_id) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Access denied: User does not belong to current tenant';
            END IF;
        END
        ";
    $this->connection->exec($sql);
  }

  /**
   * Create secure views with built-in RLS
   */
  private function createSecureViews()
  {
    // Secure products view
    $this->connection->exec("DROP VIEW IF EXISTS secure_products");
    $sql = "
        CREATE VIEW secure_products AS
        SELECT p.*
        FROM products p
        INNER JOIN tenant_users tu ON p.user_id = tu.user_id
        WHERE tu.tenant_id = @current_tenant_id AND tu.status = 'active'
        ";
    $this->connection->exec($sql);

    // Secure categories view
    $this->connection->exec("DROP VIEW IF EXISTS secure_categories");
    $sql = "
        CREATE VIEW secure_categories AS
        SELECT c.*
        FROM categories c
        INNER JOIN tenant_users tu ON c.user_id = tu.user_id
        WHERE tu.tenant_id = @current_tenant_id AND tu.status = 'active'
        ";
    $this->connection->exec($sql);

    // Secure suppliers view
    $this->connection->exec("DROP VIEW IF EXISTS secure_suppliers");
    $sql = "
        CREATE VIEW secure_suppliers AS
        SELECT s.*
        FROM suppliers s
        INNER JOIN tenant_users tu ON s.user_id = tu.user_id
        WHERE tu.tenant_id = @current_tenant_id AND tu.status = 'active'
        ";
    $this->connection->exec($sql);

    // Secure stock movements view
    $this->connection->exec("DROP VIEW IF EXISTS secure_stock_movements");
    $sql = "
        CREATE VIEW secure_stock_movements AS
        SELECT sm.*
        FROM stock_movements sm
        INNER JOIN tenant_users tu ON sm.user_id = tu.user_id
        WHERE tu.tenant_id = @current_tenant_id AND tu.status = 'active'
        ";
    $this->connection->exec($sql);
  }

  /**
   * Execute query with tenant context validation
   */
  public function executeSecureQuery($sql, $params = [])
  {
    if ($this->getCurrentTenantId() === null) {
      throw new Exception("No tenant context set for secure query execution");
    }

    $stmt = $this->connection->prepare($sql);
    return $stmt->execute($params);
  }

  /**
   * Get secure connection with tenant context
   */
  public function getSecureConnection()
  {
    if ($this->getCurrentTenantId() === null) {
      throw new Exception("No tenant context set");
    }

    return $this->connection;
  }

  /**
   * Remove RLS policies (for testing or migration)
   */
  public function removeRLSPolicies()
  {
    $triggers = [
      'products_rls_insert',
      'products_rls_update',
      'categories_rls_insert',
      'categories_rls_update',
      'suppliers_rls_insert',
      'suppliers_rls_update',
      'stock_movements_rls_insert',
      'stock_movements_rls_update',
      'activity_log_rls_insert'
    ];

    foreach ($triggers as $trigger) {
      $this->connection->exec("DROP TRIGGER IF EXISTS {$trigger}");
    }

    $views = ['secure_products', 'secure_categories', 'secure_suppliers', 'secure_stock_movements'];
    foreach ($views as $view) {
      $this->connection->exec("DROP VIEW IF EXISTS {$view}");
    }

    $this->connection->exec("DROP FUNCTION IF EXISTS validate_tenant_access");
  }

  /**
   * Test RLS implementation
   */
  public function testRLS()
  {
    $results = [];

    try {
      // Test with no tenant context
      $this->clearTenantContext();
      try {
        $this->connection->exec("INSERT INTO products (user_id, name, sku) VALUES (1, 'Test', 'TEST-001')");
        $results['no_context'] = 'FAILED - Should have been blocked';
      } catch (Exception $e) {
        $results['no_context'] = 'PASSED - Correctly blocked: ' . $e->getMessage();
      }

      // Test with valid tenant context
      $this->setTenantContext(1);
      try {
        $this->connection->exec("INSERT INTO products (user_id, name, sku) VALUES (1, 'Test Valid', 'TEST-002')");
        $results['valid_context'] = 'PASSED - Insert allowed';

        // Clean up
        $this->connection->exec("DELETE FROM products WHERE sku = 'TEST-002'");
      } catch (Exception $e) {
        $results['valid_context'] = 'FAILED - Should have been allowed: ' . $e->getMessage();
      }

      // Test cross-tenant access
      try {
        $this->connection->exec("INSERT INTO products (user_id, name, sku) VALUES (999, 'Test Invalid', 'TEST-003')");
        $results['cross_tenant'] = 'FAILED - Should have been blocked';
      } catch (Exception $e) {
        $results['cross_tenant'] = 'PASSED - Correctly blocked cross-tenant: ' . $e->getMessage();
      }
    } catch (Exception $e) {
      $results['error'] = $e->getMessage();
    }

    return $results;
  }
}

/**
 * Helper function to get RLS manager instance
 */
function getRLSManager($connection = null)
{
  return RowLevelSecurityManager::getInstance($connection);
}
