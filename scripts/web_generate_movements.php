<?php

/**
 * Web-based script to generate 50 sample stock movements
 * Access this file through your browser: http://localhost/inventory/scripts/web_generate_movements.php
 */

// Include the necessary files
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use App\Models\Product;
use App\Models\StockMovement;

// Set content type for better display
header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Stock Movement Generator</title>
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      max-width: 800px;
      margin: 0 auto;
      padding: 20px;
      background-color: #f5f5f5;
    }

    .container {
      background: white;
      padding: 30px;
      border-radius: 10px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }

    .header {
      text-align: center;
      margin-bottom: 30px;
      color: #333;
    }

    .progress {
      background: #e0e0e0;
      border-radius: 10px;
      overflow: hidden;
      margin: 20px 0;
    }

    .progress-bar {
      background: linear-gradient(90deg, #4CAF50, #45a049);
      height: 20px;
      border-radius: 10px;
      transition: width 0.3s ease;
    }

    .log {
      background: #f8f9fa;
      border: 1px solid #dee2e6;
      border-radius: 5px;
      padding: 15px;
      height: 400px;
      overflow-y: auto;
      font-family: monospace;
      font-size: 14px;
      margin: 20px 0;
    }

    .success {
      color: #28a745;
    }

    .error {
      color: #dc3545;
    }

    .info {
      color: #007bff;
    }

    .warning {
      color: #ffc107;
    }

    .summary {
      background: #e8f5e8;
      border-left: 4px solid #28a745;
      padding: 15px;
      margin: 20px 0;
      border-radius: 5px;
    }

    .btn {
      background: #007bff;
      color: white;
      padding: 10px 20px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      font-size: 16px;
    }

    .btn:hover {
      background: #0056b3;
    }
  </style>
</head>

<body>
  <div class="container">
    <div class="header">
      <h1>🚀 Stock Movement Generator</h1>
      <p>Generate 50 sample stock movements for testing</p>
    </div>

    <?php
    try {
      // Get database connection
      $conn = getConnection();

      // Initialize models
      $productModel = new Product($conn);
      $stockMovementModel = new StockMovement($conn);

      echo '<div class="log" id="log">';
      echo '<div class="info">🔄 Starting stock movement generation...</div>';

      // Get all products to work with
      $products = $productModel->getAllProducts();

      if (empty($products)) {
        echo '<div class="error">❌ Error: No products found in database. Please add some products first.</div>';
        echo '</div></div></body></html>';
        exit;
      }

      echo '<div class="info">📦 Found ' . count($products) . ' products in database</div>';
      echo '<div class="info">🎯 Generating 50 stock movements...</div>';
      echo '<div style="margin: 10px 0;">━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━</div>';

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
            echo '<div class="warning">⚠️  Movement ' . $i . ': Skipping outbound for ' . htmlspecialchars($productName) . ' (no stock available)</div>';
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
          echo '<div class="success">' . $typeIcon . ' Movement ' . $successCount . ': ' . $type . ' ' . $quantity . ' units - ' . htmlspecialchars($productName) . ' (' . htmlspecialchars($reference) . ')</div>';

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
          echo '<div class="error">❌ Movement ' . $i . ' failed: ' . htmlspecialchars($result['message'] ?? 'Unknown error') . '</div>';
        }

        // Flush output to show progress
        ob_flush();
        flush();

        // Add small delay to make timestamps more realistic
        usleep(100000); // 0.1 second delay
      }

      echo '<div style="margin: 10px 0;">━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━</div>';
      echo '<div class="success">✅ Script completed!</div>';
      echo '</div>';

      // Summary
      echo '<div class="summary">';
      echo '<h3>📊 Generation Summary</h3>';
      echo '<ul>';
      echo '<li><strong>Successful movements:</strong> ' . $successCount . '</li>';
      echo '<li><strong>Failed movements:</strong> ' . $failureCount . '</li>';
      echo '<li><strong>Total attempts:</strong> 50</li>';
      echo '<li><strong>Success rate:</strong> ' . round(($successCount / 50) * 100, 1) . '%</li>';
      echo '</ul>';

      if ($successCount > 0) {
        echo '<div style="margin-top: 15px; padding: 10px; background: #d4edda; border-radius: 5px; color: #155724;">';
        echo '🎉 <strong>Stock movements have been successfully generated!</strong><br>';
        echo '💡 You can now view them in the Stock Movements section of your inventory system.';
        echo '</div>';
      }
      echo '</div>';
    } catch (Exception $e) {
      echo '<div class="error">❌ Fatal Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
      echo '<div class="error">📍 File: ' . htmlspecialchars($e->getFile()) . '</div>';
      echo '<div class="error">📍 Line: ' . $e->getLine() . '</div>';
      echo '</div>';
    }
    ?>

    <div style="text-align: center; margin-top: 20px;">
      <button class="btn" onclick="window.location.reload()">🔄 Generate Again</button>
      <button class="btn" onclick="window.close()" style="background: #6c757d;">❌ Close</button>
    </div>
  </div>

  <script>
    // Auto-scroll to bottom of log
    const log = document.getElementById('log');
    if (log) {
      log.scrollTop = log.scrollHeight;
    }
  </script>
</body>

</html>