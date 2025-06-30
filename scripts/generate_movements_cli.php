#!/usr/bin/env php
<?php
/**
 * CLI Script to generate 50 sample stock movements
 * Run from terminal: php generate_movements_cli.php
 */

// Include the necessary files
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use App\Models\Product;
use App\Models\StockMovement;

// CLI Colors for better output
class CliColors
{
  public static $colors = [
    'reset' => "\033[0m",
    'red' => "\033[31m",
    'green' => "\033[32m",
    'yellow' => "\033[33m",
    'blue' => "\033[34m",
    'magenta' => "\033[35m",
    'cyan' => "\033[36m",
    'white' => "\033[37m",
    'bold' => "\033[1m",
  ];

  public static function colorize($text, $color)
  {
    return self::$colors[$color] . $text . self::$colors['reset'];
  }
}

function printHeader()
{
  echo CliColors::colorize("\n" . str_repeat("=", 60) . "\n", 'cyan');
  echo CliColors::colorize("🚀 STOCK MOVEMENT GENERATOR\n", 'bold');
  echo CliColors::colorize("   Generate 50 sample stock movements\n", 'white');
  echo CliColors::colorize(str_repeat("=", 60) . "\n", 'cyan');
}

function printStep($step, $total, $message)
{
  $percentage = round(($step / $total) * 100);
  $bar = str_repeat("█", floor($percentage / 5)) . str_repeat("░", 20 - floor($percentage / 5));
  echo "\r" . CliColors::colorize("[$bar] $percentage% ", 'cyan') . $message;
}

try {
  printHeader();

  // Get database connection
  echo CliColors::colorize("🔗 Connecting to database...\n", 'blue');
  $conn = getConnection();

  // Initialize models
  $productModel = new Product($conn);
  $stockMovementModel = new StockMovement($conn);

  echo CliColors::colorize("✅ Database connection established\n", 'green');

  // Get all products to work with
  echo CliColors::colorize("📦 Fetching products from database...\n", 'blue');
  $products = $productModel->getAllProducts();

  if (empty($products)) {
    echo CliColors::colorize("❌ Error: No products found in database.\n", 'red');
    echo CliColors::colorize("   Please add some products first before generating movements.\n", 'yellow');
    exit(1);
  }

  echo CliColors::colorize("✅ Found " . count($products) . " products\n", 'green');
  echo CliColors::colorize("🎯 Starting movement generation...\n\n", 'blue');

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
  $movements = [];

  // Generate 50 stock movements
  for ($i = 1; $i <= 50; $i++) {
    printStep($i, 50, "Generating movement $i/50...");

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
      $movements[] = [
        'type' => $type,
        'quantity' => $quantity,
        'product' => $productName,
        'reference' => $reference
      ];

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
    }

    // Add small delay to make timestamps more realistic
    usleep(50000); // 0.05 second delay
  }

  // Clear the progress line
  echo "\r" . str_repeat(" ", 80) . "\r";

  // Print results
  echo CliColors::colorize("\n" . str_repeat("=", 60) . "\n", 'cyan');
  echo CliColors::colorize("📊 GENERATION RESULTS\n", 'bold');
  echo CliColors::colorize(str_repeat("-", 60) . "\n", 'white');

  echo CliColors::colorize("✅ Successful movements: ", 'green') . CliColors::colorize($successCount, 'bold') . "\n";
  echo CliColors::colorize("❌ Failed movements: ", 'red') . CliColors::colorize($failureCount, 'bold') . "\n";
  echo CliColors::colorize("🎯 Total attempts: ", 'blue') . CliColors::colorize("50", 'bold') . "\n";
  echo CliColors::colorize("📈 Success rate: ", 'magenta') . CliColors::colorize(round(($successCount / 50) * 100, 1) . "%", 'bold') . "\n";

  if ($successCount > 0) {
    echo "\n" . CliColors::colorize("🎉 GENERATION COMPLETED SUCCESSFULLY!\n", 'green');
    echo CliColors::colorize("💡 Recent movements created:\n", 'blue');

    // Show last 5 movements
    $recentMovements = array_slice($movements, -5);
    foreach ($recentMovements as $movement) {
      $typeIcon = $movement['type'] === 'in' ? '📈' : '📉';
      $typeColor = $movement['type'] === 'in' ? 'green' : 'yellow';
      echo "   $typeIcon " . CliColors::colorize($movement['type'], $typeColor) .
        " " . $movement['quantity'] . " units - " .
        substr($movement['product'], 0, 25) .
        ($movement['reference'] ? " (" . $movement['reference'] . ")" : "") . "\n";
    }

    echo "\n" . CliColors::colorize("📋 You can now view all movements in your inventory system's", 'cyan');
    echo CliColors::colorize("\n   Stock Movements section.", 'cyan') . "\n";
  }

  echo CliColors::colorize("\n" . str_repeat("=", 60) . "\n", 'cyan');
  echo CliColors::colorize("🏁 Script execution completed.\n", 'green');
} catch (Exception $e) {
  echo "\n" . CliColors::colorize("❌ FATAL ERROR\n", 'red');
  echo CliColors::colorize("Error: " . $e->getMessage() . "\n", 'red');
  echo CliColors::colorize("File: " . $e->getFile() . "\n", 'yellow');
  echo CliColors::colorize("Line: " . $e->getLine() . "\n", 'yellow');
  exit(1);
}
