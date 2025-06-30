<?php

/**
 * Script to generate 50 sample stock movements
 * This script creates realistic stock movements with random data
 */

// Include the necessary files
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use App\Models\Product;
use App\Models\StockMovement;

try {
  // Get database connection
  $conn = getConnection();

  // Initialize models
  $productModel = new Product($conn);
  $stockMovementModel = new StockMovement($conn);

  echo "🚀 Starting stock movement generation script...\n";
  echo "=" . str_repeat("=", 50) . "\n";

  // Get all products to work with
  $products = $productModel->getAllProducts();

  if (empty($products)) {
    echo "❌ Error: No products found in database. Please add some products first.\n";
    exit(1);
  }

  echo "📦 Found " . count($products) . " products in database\n";
  echo "🎯 Generating 50 stock movements...\n\n";

  // Arrays for generating realistic data
  $movementTypes = ['in', 'out'];
  $movementReasons = [
    'in' => [
      'Purchase Order #PO-',
      'Stock Replenishment #SR-',
      'Transfer In #TI-',
      'Return from Customer #RC-',
      'Initial Stock #IS-',
      'Correction - Count Up #CU-',
      'Supplier Delivery #SD-',
      'Warehouse Transfer #WT-'
    ],
    'out' => [
      'Sales Order #SO-',
      'Customer Order #CO-',
      'Transfer Out #TO-',
      'Damage Write-off #DW-',
      'Theft Report #TR-',
      'Quality Control #QC-',
      'Correction - Count Down #CD-',
      'Sample Distribution #SM-'
    ]
  ];

  $notes = [
    'in' => [
      'Regular stock replenishment',
      'Emergency restock due to high demand',
      'Bulk purchase for better pricing',
      'Return from defective batch replacement',
      'Seasonal stock preparation',
      'Promotional campaign stock',
      'New supplier trial order',
      'Stock correction after audit'
    ],
    'out' => [
      'Regular customer sale',
      'Bulk order fulfillment',
      'Online order shipment',
      'Walk-in customer purchase',
      'Damaged goods removal',
      'End of season clearance',
      'Quality control sampling',
      'Inventory adjustment'
    ]
  ];

  $successCount = 0;
  $failureCount = 0;

  // Generate 50 stock movements
  for ($i = 1; $i <= 50; $i++) {
    // Select random product
    $randomProduct = $products[array_rand($products)];
    $productId = $randomProduct['id'];
    $productName = $randomProduct['name'];
    $currentStock = $randomProduct['stock'];

    // Select random movement type
    $type = $movementTypes[array_rand($movementTypes)];

    // Generate quantity based on type and current stock
    if ($type === 'out') {
      // For outbound movements, ensure we don't go below 0
      $maxOut = min($currentStock, 50); // Max 50 items or current stock
      $quantity = $maxOut > 0 ? rand(1, $maxOut) : 0;

      // Skip if no stock available
      if ($quantity <= 0) {
        echo "⚠️  Movement $i: Skipping outbound for {$productName} (no stock available)\n";
        continue;
      }
    } else {
      // For inbound movements, generate reasonable quantities
      $quantity = rand(5, 100);
    }

    // Generate reference number
    $reasonTemplate = $movementReasons[$type][array_rand($movementReasons[$type])];
    $reference = $reasonTemplate . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT);

    // Generate notes
    $note = $notes[$type][array_rand($notes[$type])];

    // Create the movement
    $result = $stockMovementModel->createMovement(
      $productId,
      $quantity,
      $type,
      $reference,
      $note
    );

    if ($result['success']) {
      $successCount++;
      $typeIcon = $type === 'in' ? '📈' : '📉';
      echo "$typeIcon Movement $successCount: {$type} {$quantity} units - {$productName} ({$reference})\n";

      // Update the product data for next iteration
      if ($type === 'in') {
        $randomProduct['stock'] += $quantity;
      } else {
        $randomProduct['stock'] -= $quantity;
      }

      // Update the products array
      foreach ($products as &$product) {
        if ($product['id'] == $productId) {
          $product['stock'] = $randomProduct['stock'];
          break;
        }
      }
    } else {
      $failureCount++;
      echo "❌ Movement $i failed: " . ($result['message'] ?? 'Unknown error') . "\n";
    }

    // Add small delay to make timestamps more realistic
    usleep(100000); // 0.1 second delay
  }

  echo "\n" . str_repeat("=", 50) . "\n";
  echo "✅ Script completed!\n";
  echo "📊 Summary:\n";
  echo "   - Successful movements: $successCount\n";
  echo "   - Failed movements: $failureCount\n";
  echo "   - Total attempts: 50\n";

  if ($successCount > 0) {
    echo "\n🎉 Stock movements have been successfully generated!\n";
    echo "💡 You can now view them in the Stock Movements section of your inventory system.\n";
  }
} catch (Exception $e) {
  echo "❌ Fatal Error: " . $e->getMessage() . "\n";
  echo "📍 File: " . $e->getFile() . "\n";
  echo "📍 Line: " . $e->getLine() . "\n";
  exit(1);
}

echo "\n🏁 Script execution completed.\n";
