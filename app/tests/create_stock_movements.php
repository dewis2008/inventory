<?php
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Models/StockMovement.php';
require_once __DIR__ . '/../Models/Product.php';
require_once __DIR__ . '/../Helpers/ActivityLogger.php';
require_once __DIR__ . '/../Helpers/ImageUploader.php';

class StockMovementGenerator
{
  private $conn;
  private $stockMovementModel;
  private $productModel;

  public function __construct()
  {
    $this->conn = getConnection();
    $this->stockMovementModel = new App\Models\StockMovement($this->conn);
    $this->productModel = new App\Models\Product($this->conn);
    App\Helpers\ActivityLogger::setConnection($this->conn);
  }

  public function generateMovements($count = 50)
  {
    echo "Starting to generate $count stock movements...\n";

    // Get all products
    $products = $this->productModel->getAllProducts();

    // References for realistic data
    $references = [
      'PO-',
      'INV-',
      'ORD-',
      'REQ-',
      'DEL-'
    ];

    // Notes for realistic data
    $notes = [
      'Regular stock update',
      'Inventory adjustment',
      'Customer order',
      'Supplier delivery',
      'Stock correction',
      'Warehouse transfer',
      'Quality control check',
      'Emergency restock',
      'Return from customer',
      'Seasonal stock adjustment'
    ];

    for ($i = 0; $i < $count; $i++) {
      try {
        // Random product
        $product = $products[array_rand($products)];

        // Random type (60% chance for 'in', 40% for 'out')
        $type = (rand(1, 100) <= 60) ? 'in' : 'out';

        // Random quantity (1-50)
        $quantity = rand(1, 50);

        // If it's an 'out' movement, make sure we don't exceed stock
        if ($type === 'out') {
          $quantity = min($quantity, $product['stock']);
        }

        // Generate reference
        $reference = $references[array_rand($references)] . date('Ymd') . '-' . rand(1000, 9999);

        // Random note
        $note = $notes[array_rand($notes)];

        $result = $this->stockMovementModel->createMovement(
          $product['id'],
          $quantity,
          $type,
          $reference,
          $note
        );

        if ($result['success']) {
          echo "Created movement #{$i}: {$type} {$quantity} units for {$product['name']}\n";
        } else {
          echo "Failed to create movement #{$i}: {$result['message']}\n";
        }

        // Add some random delay to make timestamps more realistic
        usleep(rand(100000, 500000)); // 0.1 to 0.5 seconds

      } catch (Exception $e) {
        echo "Error creating movement #{$i}: {$e->getMessage()}\n";
      }
    }

    echo "\nFinished generating stock movements!\n";
  }
}

// Run the generator
$generator = new StockMovementGenerator();
$generator->generateMovements(50);
