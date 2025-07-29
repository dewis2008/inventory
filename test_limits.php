<?php

/**
 * Test script for category and supplier limits
 */

require_once 'config/database.php';
require_once 'app/Models/Category.php';
require_once 'app/Models/Supplier.php';
require_once 'config/row_level_security.php';

// Set the correct tenant context
$_SESSION = [];
$_SESSION['tenant_id'] = 26;

$tenantId = 26;
$userId = 1; // Assuming user ID 1 in the tenant database

try {
  echo "🔧 Setting up limits testing...\n";

  // Get connection
  $conn = getConnection($tenantId);

  // Initialize RLS and create triggers with limits
  echo "📝 Setting up database triggers with limits...\n";
  $rlsManager = RowLevelSecurityManager::getInstance($conn);
  $rlsManager->setTenantContext($tenantId);
  $rlsManager->createRLSPolicies();

  echo "✅ Database triggers set up successfully!\n\n";

  // Test Category Limits
  echo "🏷️  Testing Category Limits...\n";
  $categoryModel = new App\Models\Category($conn);
  $currentCategoryCount = $categoryModel->count($userId);
  echo "Current category count for user $userId: $currentCategoryCount\n";

  // Test adding a category
  $result = $categoryModel->addCategory(
    $userId,
    'Test Category ' . time(),
    'Test description for category limits',
    null,
    'active'
  );

  if ($result['success']) {
    echo "✅ Category created successfully: {$result['message']}\n";
  } else {
    echo "❌ Category creation failed: {$result['message']}\n";
  }

  echo "\n";

  // Test Supplier Limits
  echo "🏪 Testing Supplier Limits...\n";
  $supplierModel = new App\Models\Supplier($conn);
  $currentSupplierCount = $supplierModel->count($userId);
  echo "Current supplier count for user $userId: $currentSupplierCount\n";

  // Test adding a supplier
  $result = $supplierModel->createSupplier($userId, [
    'name' => 'Test Supplier ' . time(),
    'email' => 'test' . time() . '@example.com',
    'phone' => '123-456-7890',
    'status' => 'active'
  ]);

  if ($result['success']) {
    echo "✅ Supplier created successfully: {$result['message']}\n";
  } else {
    echo "❌ Supplier creation failed: {$result['message']}\n";
  }

  echo "\n";

  // Show current limits
  echo "📊 Current Tenant Limits:\n";
  $masterConn = getMasterConnection();
  require_once 'app/Models/Tenant.php';
  $tenantModel = new App\Models\Tenant($masterConn);
  $configs = $tenantModel->getTenantConfigurations($tenantId);

  echo "  - Max Products: " . ($configs['max_products'] ?? 'Not set') . "\n";
  echo "  - Max Categories: " . ($configs['max_categories'] ?? 'Not set') . "\n";
  echo "  - Max Suppliers: " . ($configs['max_suppliers'] ?? 'Not set') . "\n";

  echo "\n✅ All tests completed!\n";
} catch (Exception $e) {
  echo "❌ Error: " . $e->getMessage() . "\n";
  echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
