<?php

/**
 * Interactive Data Generator Menu
 * Allows generating various types of data for the inventory system
 */

// Include the necessary files
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use App\Models\Product;
use App\Models\Category;
use App\Models\Supplier;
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
    'bg_blue' => "\033[44m",
    'bg_green' => "\033[42m",
    'bg_red' => "\033[41m",
  ];

  public static function colorize($text, $color)
  {
    return self::$colors[$color] . $text . self::$colors['reset'];
  }
}

class DataGenerator
{
  private $conn;
  private $productModel;
  private $categoryModel;
  private $supplierModel;
  private $stockMovementModel;

  public function __construct()
  {
    $this->conn = getConnection();
    $this->productModel = new Product($this->conn);
    $this->categoryModel = new Category($this->conn);
    $this->supplierModel = new Supplier($this->conn);
    $this->stockMovementModel = new StockMovement($this->conn);
  }

  public function printHeader()
  {
    echo CliColors::colorize("\n" . str_repeat("=", 70) . "\n", 'cyan');
    echo CliColors::colorize("🎛️  INVENTORY DATA GENERATOR MENU\n", 'bold');
    echo CliColors::colorize("   Generate sample data for your inventory system\n", 'white');
    echo CliColors::colorize(str_repeat("=", 70) . "\n", 'cyan');
  }

  public function showMenu()
  {
    echo CliColors::colorize("\n📋 Select what you want to generate:\n\n", 'blue');
    echo CliColors::colorize("1. ", 'yellow') . "📦 Generate Products\n";
    echo CliColors::colorize("2. ", 'yellow') . "🏷️  Generate Categories\n";
    echo CliColors::colorize("3. ", 'yellow') . "🏭 Generate Suppliers\n";
    echo CliColors::colorize("4. ", 'yellow') . "📈 Generate Stock Movements\n";
    echo CliColors::colorize("5. ", 'yellow') . "🎯 Generate Complete Dataset (Categories + Suppliers + Products + Movements)\n";
    echo CliColors::colorize("6. ", 'yellow') . "📊 Show Current Database Stats\n";
    echo CliColors::colorize("0. ", 'red') . "❌ Exit\n";
    echo CliColors::colorize("\nEnter your choice (0-6): ", 'cyan');
  }

  public function getUserInput($prompt = "")
  {
    if ($prompt) {
      echo CliColors::colorize($prompt, 'cyan');
    }
    return trim(fgets(STDIN));
  }

  public function getQuantity($type, $default = 10)
  {
    echo CliColors::colorize("\nHow many {$type} do you want to generate? ", 'cyan');
    echo CliColors::colorize("[Default: {$default}]: ", 'yellow');
    $input = trim(fgets(STDIN));

    if (empty($input)) {
      return $default;
    }

    $quantity = intval($input);
    if ($quantity <= 0 || $quantity > 1000) {
      echo CliColors::colorize("⚠️  Invalid quantity. Using default: {$default}\n", 'yellow');
      return $default;
    }

    return $quantity;
  }

  public function generateCategories($count = 20)
  {
    echo CliColors::colorize("\n🏷️  Generating {$count} categories...\n", 'blue');
    echo CliColors::colorize(str_repeat("-", 50) . "\n", 'white');

    $categoryNames = [
      'Electronics',
      'Clothing',
      'Home & Garden',
      'Sports & Outdoors',
      'Books',
      'Toys & Games',
      'Health & Beauty',
      'Automotive',
      'Food & Beverages',
      'Jewelry',
      'Office Supplies',
      'Pet Supplies',
      'Kitchen & Dining',
      'Tools & Hardware',
      'Baby & Kids',
      'Music & Instruments',
      'Art & Crafts',
      'Furniture',
      'Appliances',
      'Travel & Luggage',
      'Shoes',
      'Watches',
      'Gaming',
      'Photography',
      'Fitness',
      'Outdoor Recreation',
      'Industrial',
      'Medical',
      'Construction',
      'Agriculture'
    ];

    $descriptions = [
      'High-quality products for everyday use',
      'Premium collection of items',
      'Durable and reliable products',
      'Latest trends and innovations',
      'Professional grade equipment',
      'Eco-friendly sustainable products',
      'Budget-friendly options',
      'Luxury premium selection',
      'Essential items for daily needs',
      'Innovative modern solutions'
    ];

    $successCount = 0;
    $failureCount = 0;

    for ($i = 0; $i < $count; $i++) {
      $name = $categoryNames[array_rand($categoryNames)];
      $suffix = rand(1, 999);
      $finalName = $count <= count($categoryNames) ? $name : "{$name} {$suffix}";

      $description = $descriptions[array_rand($descriptions)];
      $status = rand(1, 10) > 2 ? 'active' : 'inactive'; // 80% active

      $result = $this->categoryModel->addCategory($finalName, $description, null, $status);

      if ($result['success']) {
        $successCount++;
        $statusIcon = $status === 'active' ? '✅' : '⚠️';
        echo CliColors::colorize("$statusIcon Category {$successCount}: {$finalName}\n", 'green');
      } else {
        $failureCount++;
        echo CliColors::colorize("❌ Failed: {$result['message']}\n", 'red');
      }

      usleep(50000); // Small delay
    }

    $this->printSummary('Categories', $successCount, $failureCount, $count);
    return $successCount;
  }

  public function generateSuppliers($count = 15)
  {
    echo CliColors::colorize("\n🏭 Generating {$count} suppliers...\n", 'blue');
    echo CliColors::colorize(str_repeat("-", 50) . "\n", 'white');

    $companyNames = [
      'TechCorp Solutions',
      'Global Supply Co',
      'Premium Vendors Ltd',
      'Quality Distributors',
      'Industrial Partners',
      'Metro Wholesale',
      'Elite Suppliers Inc',
      'Reliable Goods Co',
      'Modern Trading',
      'Advanced Systems',
      'Smart Solutions Ltd',
      'Dynamic Enterprises',
      'Innovative Supplies',
      'Professional Distributors',
      'Express Wholesale',
      'Prime Vendors',
      'Superior Trading',
      'Efficient Supply',
      'Strategic Partners',
      'Excellence Distributors',
      'Rapid Logistics',
      'Premium Partners',
      'Global Networks',
      'Enterprise Solutions',
      'Commercial Suppliers',
      'Business Associates',
      'Trade Masters',
      'Supply Chain Experts',
      'Distribution Leaders',
      'Wholesale Professionals'
    ];

    $domains = ['gmail.com', 'company.com', 'business.net', 'supplier.org', 'trade.co'];

    $successCount = 0;
    $failureCount = 0;

    for ($i = 0; $i < $count; $i++) {
      $companyName = $companyNames[array_rand($companyNames)];
      $suffix = rand(100, 999);
      $finalName = $count <= count($companyNames) ? $companyName : "{$companyName} {$suffix}";

      $email = strtolower(str_replace([' ', '&', '.'], ['', 'and', ''], $finalName)) . rand(1, 99) . '@' . $domains[array_rand($domains)];
      $phone = '+1-' . rand(200, 999) . '-' . rand(100, 999) . '-' . rand(1000, 9999);
      $status = rand(1, 10) > 1 ? 'active' : 'inactive'; // 90% active

      $data = [
        'name' => $finalName,
        'email' => $email,
        'phone' => $phone,
        'status' => $status
      ];

      $result = $this->supplierModel->createSupplier($data);

      if ($result['success']) {
        $successCount++;
        $statusIcon = $status === 'active' ? '✅' : '⚠️';
        echo CliColors::colorize("$statusIcon Supplier {$successCount}: {$finalName}\n", 'green');
      } else {
        $failureCount++;
        echo CliColors::colorize("❌ Failed: {$result['message']}\n", 'red');
      }

      usleep(50000); // Small delay
    }

    $this->printSummary('Suppliers', $successCount, $failureCount, $count);
    return $successCount;
  }

  public function generateProducts($count = 50)
  {
    echo CliColors::colorize("\n📦 Generating {$count} products...\n", 'blue');
    echo CliColors::colorize(str_repeat("-", 50) . "\n", 'white');

    // Get existing categories and suppliers
    $categories = $this->categoryModel->getAllCategories();
    $suppliers = $this->supplierModel->getAllSuppliers();

    if (empty($categories)) {
      echo CliColors::colorize("❌ No categories found! Please generate categories first.\n", 'red');
      return 0;
    }

    if (empty($suppliers)) {
      echo CliColors::colorize("❌ No suppliers found! Please generate suppliers first.\n", 'red');
      return 0;
    }

    $productNames = [
      'Premium Widget',
      'Deluxe Gadget',
      'Professional Tool',
      'Advanced Device',
      'Smart Item',
      'Quality Product',
      'Essential Component',
      'Modern Solution',
      'Innovative Equipment',
      'Standard Unit',
      'Elite Model',
      'Superior Item',
      'Enhanced Version',
      'Upgraded Device',
      'Classic Model',
      'Digital Solution',
      'Wireless System',
      'Portable Unit',
      'Compact Device',
      'Heavy Duty Tool',
      'Lightweight Model',
      'Durable Equipment',
      'Flexible Solution',
      'Multi-Purpose Tool',
      'High-Performance Unit',
      'Energy Efficient Device',
      'Weather Resistant Item',
      'Corrosion Resistant Tool',
      'Anti-Static Device',
      'Waterproof Equipment'
    ];

    $adjectives = ['Pro', 'Max', 'Plus', 'Ultra', 'Super', 'Mega', 'Prime', 'Elite', 'Deluxe', 'Standard'];
    $versions = ['2024', 'X', 'Pro', 'Lite', 'XL', 'Mini', 'Advanced', 'Basic', 'Premium', 'Standard'];

    $successCount = 0;
    $failureCount = 0;

    for ($i = 0; $i < $count; $i++) {
      $baseName = $productNames[array_rand($productNames)];
      $adjective = $adjectives[array_rand($adjectives)];
      $version = $versions[array_rand($versions)];
      $name = "{$baseName} {$adjective} {$version}";

      $sku = 'SKU-' . strtoupper(substr(md5($name . time() . $i), 0, 8));
      $description = "High-quality {$baseName} designed for professional use. Features advanced technology and reliable performance.";
      $price = number_format(rand(10, 5000) + (rand(0, 99) / 100), 2, '.', '');
      $stock = rand(0, 500);
      $categoryId = $categories[array_rand($categories)]['id'];
      $supplierId = $suppliers[array_rand($suppliers)]['id'];
      $status = rand(1, 10) > 2 ? 'active' : 'inactive'; // 80% active

      $result = $this->productModel->addProduct(
        $name,
        $sku,
        $description,
        $price,
        $stock,
        $categoryId,
        $supplierId,
        null,
        $status
      );

      if ($result['success']) {
        $successCount++;
        $statusIcon = $status === 'active' ? '✅' : '⚠️';
        echo CliColors::colorize("$statusIcon Product {$successCount}: {$name} (Stock: {$stock})\n", 'green');
      } else {
        $failureCount++;
        echo CliColors::colorize("❌ Failed: {$result['message']}\n", 'red');
      }

      usleep(30000); // Small delay
    }

    $this->printSummary('Products', $successCount, $failureCount, $count);
    return $successCount;
  }

  public function generateStockMovements($count = 50)
  {
    echo CliColors::colorize("\n📈 Generating {$count} stock movements...\n", 'blue');
    echo CliColors::colorize(str_repeat("-", 50) . "\n", 'white');

    // Get all products
    $products = $this->productModel->getAllProducts();

    if (empty($products)) {
      echo CliColors::colorize("❌ No products found! Please generate products first.\n", 'red');
      return 0;
    }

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

    for ($i = 0; $i < $count; $i++) {
      $randomProduct = $products[array_rand($products)];
      $productId = $randomProduct['id'];
      $productName = $randomProduct['name'];
      $currentStock = $randomProduct['stock'];

      $type = $movementTypes[array_rand($movementTypes)];

      if ($type === 'out') {
        $maxOut = min($currentStock, 50);
        $quantity = $maxOut > 0 ? rand(1, $maxOut) : 0;

        if ($quantity <= 0) {
          continue;
        }
      } else {
        $quantity = rand(5, 100);
      }

      $reasonTemplate = $movementReasons[$type][array_rand($movementReasons[$type])];
      $reference = $reasonTemplate . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT);
      $note = $notes[$type][array_rand($notes[$type])];

      $result = $this->stockMovementModel->createMovement(
        $productId,
        $quantity,
        $type,
        $reference,
        $note
      );

      if ($result['success']) {
        $successCount++;
        $typeIcon = $type === 'in' ? '📈' : '📉';
        echo CliColors::colorize("$typeIcon Movement {$successCount}: {$type} {$quantity} units - {$productName}\n", 'green');

        // Update product data for next iteration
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
        echo CliColors::colorize("❌ Failed: " . ($result['message'] ?? 'Unknown error') . "\n", 'red');
      }

      usleep(50000);
    }

    $this->printSummary('Stock Movements', $successCount, $failureCount, $count);
    return $successCount;
  }

  public function generateCompleteDataset()
  {
    echo CliColors::colorize("\n🎯 Generating Complete Dataset...\n", 'blue');
    echo CliColors::colorize(str_repeat("=", 50) . "\n", 'cyan');

    $categories = $this->getQuantity('categories', 15);
    $suppliers = $this->getQuantity('suppliers', 10);
    $products = $this->getQuantity('products', 50);
    $movements = $this->getQuantity('stock movements', 75);

    echo CliColors::colorize("\n🚀 Starting complete dataset generation...\n", 'bold');

    $categoriesCreated = $this->generateCategories($categories);
    $suppliersCreated = $this->generateSuppliers($suppliers);
    $productsCreated = $this->generateProducts($products);
    $movementsCreated = $this->generateStockMovements($movements);

    echo CliColors::colorize("\n" . str_repeat("=", 50) . "\n", 'cyan');
    echo CliColors::colorize("🎉 COMPLETE DATASET GENERATION FINISHED!\n", 'bold');
    echo CliColors::colorize("Categories created: {$categoriesCreated}\n", 'green');
    echo CliColors::colorize("Suppliers created: {$suppliersCreated}\n", 'green');
    echo CliColors::colorize("Products created: {$productsCreated}\n", 'green');
    echo CliColors::colorize("Stock movements created: {$movementsCreated}\n", 'green');
    echo CliColors::colorize(str_repeat("=", 50) . "\n", 'cyan');
  }

  public function showDatabaseStats()
  {
    echo CliColors::colorize("\n📊 Current Database Statistics\n", 'blue');
    echo CliColors::colorize(str_repeat("-", 40) . "\n", 'white');

    try {
      $categoryCount = $this->categoryModel->count();
      $supplierCount = $this->supplierModel->count();
      $productCount = $this->productModel->count();
      $movementCount = $this->stockMovementModel->count();

      echo CliColors::colorize("🏷️  Categories: ", 'cyan') . CliColors::colorize($categoryCount, 'bold') . "\n";
      echo CliColors::colorize("🏭 Suppliers: ", 'cyan') . CliColors::colorize($supplierCount, 'bold') . "\n";
      echo CliColors::colorize("📦 Products: ", 'cyan') . CliColors::colorize($productCount, 'bold') . "\n";
      echo CliColors::colorize("📈 Stock Movements: ", 'cyan') . CliColors::colorize($movementCount, 'bold') . "\n";

      echo CliColors::colorize("\n💡 Database Status: ", 'blue');
      if ($categoryCount > 0 && $supplierCount > 0 && $productCount > 0) {
        echo CliColors::colorize("Ready for operation ✅\n", 'green');
      } else {
        echo CliColors::colorize("Needs more data ⚠️\n", 'yellow');
      }
    } catch (Exception $e) {
      echo CliColors::colorize("❌ Error retrieving stats: " . $e->getMessage() . "\n", 'red');
    }
  }

  private function printSummary($type, $success, $failure, $total)
  {
    echo CliColors::colorize("\n" . str_repeat("-", 50) . "\n", 'white');
    echo CliColors::colorize("📊 {$type} Generation Summary:\n", 'blue');
    echo CliColors::colorize("✅ Successful: {$success}\n", 'green');
    echo CliColors::colorize("❌ Failed: {$failure}\n", 'red');
    echo CliColors::colorize("🎯 Total attempted: {$total}\n", 'cyan');
    echo CliColors::colorize("📈 Success rate: " . round(($success / $total) * 100, 1) . "%\n", 'magenta');
  }

  public function run()
  {
    $this->printHeader();

    while (true) {
      $this->showMenu();
      $choice = $this->getUserInput();

      switch ($choice) {
        case '1':
          $count = $this->getQuantity('products', 50);
          $this->generateProducts($count);
          break;

        case '2':
          $count = $this->getQuantity('categories', 20);
          $this->generateCategories($count);
          break;

        case '3':
          $count = $this->getQuantity('suppliers', 15);
          $this->generateSuppliers($count);
          break;

        case '4':
          $count = $this->getQuantity('stock movements', 50);
          $this->generateStockMovements($count);
          break;

        case '5':
          $this->generateCompleteDataset();
          break;

        case '6':
          $this->showDatabaseStats();
          break;

        case '0':
          echo CliColors::colorize("\n👋 Thank you for using the Data Generator!\n", 'green');
          echo CliColors::colorize("🎉 Happy inventory managing!\n\n", 'cyan');
          exit(0);

        default:
          echo CliColors::colorize("\n❌ Invalid choice. Please select 0-6.\n", 'red');
          break;
      }

      echo CliColors::colorize("\nPress Enter to continue...", 'yellow');
      fgets(STDIN);
    }
  }
}

// Initialize and run the generator
try {
  $generator = new DataGenerator();
  $generator->run();
} catch (Exception $e) {
  echo CliColors::colorize("\n❌ Fatal Error: " . $e->getMessage() . "\n", 'red');
  echo CliColors::colorize("📍 File: " . $e->getFile() . "\n", 'yellow');
  echo CliColors::colorize("📍 Line: " . $e->getLine() . "\n", 'yellow');
  exit(1);
}
