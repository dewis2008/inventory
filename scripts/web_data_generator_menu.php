<?php

/**
 * Web-based Interactive Data Generator for Inventory Management
 * Access via browser: http://localhost/inventory/scripts/web_data_generator_menu.php
 * 
 * Features:
 * - Per-user database support - choose which user to add data to
 * - Works with user-specific databases
 * - Prevents duplicate creation for categories, suppliers, products, and stock movements
 * - Checks existing names, emails, SKUs, and reference numbers
 * - Includes retry logic to handle collisions
 * - Provides warnings when duplicate limits are reached
 */

// Start output buffering to prevent any accidental output before JSON response
ob_start();

// Suppress any error output that might interfere with JSON
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Include the necessary files
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use App\Models\Product;
use App\Models\Category;
use App\Models\Supplier;
use App\Models\StockMovement;

// Handle AJAX requests FIRST before any HTML output
if (isset($_POST['action'])) {
  // Clear any output buffer
  ob_end_clean();

  // Set content type for JSON
  header('Content-Type: application/json');

  try {
    $response = ['success' => false, 'message' => '', 'data' => []];

    switch ($_POST['action']) {
      case 'get_users':
        // Get master connection to fetch all users
        $masterConn = getMasterConnection();

        // Get users from master database
        $stmt = $masterConn->prepare("SELECT id, email, first_name, last_name, created_at, last_login FROM users ORDER BY created_at DESC");
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Add display-friendly name for each user
        foreach ($users as &$user) {
          $user['display_name'] = trim($user['first_name'] . ' ' . $user['last_name']);
        }

        $response = [
          'success' => true,
          'data' => $users
        ];
        break;

      case 'get_stats':
        $userId = intval($_POST['user_id'] ?? 0);

        if (empty($userId)) {
          throw new Exception('Please select a valid user account.');
        }

        // Get user's database connection
        $manager = SingleDatabaseManager::getInstance();
        $userConn = $manager->getUserConnection($userId);

        // Count records directly from database
        $stmt = $userConn->prepare("SELECT COUNT(*) FROM categories WHERE user_id = ?");
        $stmt->execute([$userId]);
        $categoriesCount = $stmt->fetchColumn();

        $stmt = $userConn->prepare("SELECT COUNT(*) FROM suppliers WHERE user_id = ?");
        $stmt->execute([$userId]);
        $suppliersCount = $stmt->fetchColumn();

        $stmt = $userConn->prepare("SELECT COUNT(*) FROM products WHERE user_id = ?");
        $stmt->execute([$userId]);
        $productsCount = $stmt->fetchColumn();

        $stmt = $userConn->prepare("SELECT COUNT(*) FROM stock_movements WHERE user_id = ?");
        $stmt->execute([$userId]);
        $movementsCount = $stmt->fetchColumn();

        $stats = [
          'categories' => $categoriesCount,
          'suppliers' => $suppliersCount,
          'products' => $productsCount,
          'movements' => $movementsCount
        ];

        $response = [
          'success' => true,
          'data' => $stats
        ];
        break;

      case 'generate':
        $userId = intval($_POST['user_id'] ?? 0);

        if (empty($userId)) {
          throw new Exception('Please select a valid user account.');
        }

        // Get user's database connection
        $manager = SingleDatabaseManager::getInstance();
        $userConn = $manager->getUserConnection($userId);

        $type = $_POST['type'] ?? '';
        $count = intval($_POST['count'] ?? 10);

        if ($count <= 0 || $count > 1000) {
          throw new Exception('Invalid count. Must be between 1 and 1000.');
        }

        switch ($type) {
          case 'categories':
            $response = generateCategories($userConn, $userId, $count);
            break;
          case 'suppliers':
            $response = generateSuppliers($userConn, $userId, $count);
            break;
          case 'products':
            $response = generateProducts($userConn, $userId, $count);
            break;
          case 'movements':
            $response = generateStockMovements($userConn, $userId, $count);
            break;
          case 'complete':
            $response = generateCompleteDataset($userConn, $userId, $_POST);
            break;
          default:
            throw new Exception('Invalid generation type');
        }
        break;

      case 'delete':
        $userId = intval($_POST['user_id'] ?? 0);

        if (empty($userId)) {
          throw new Exception('Please select a valid user account.');
        }

        // Get user's database connection
        $manager = SingleDatabaseManager::getInstance();
        $userConn = $manager->getUserConnection($userId);

        $type = $_POST['type'] ?? '';

        switch ($type) {
          case 'products':
            $response = deleteAllProducts($userConn, $userId);
            break;
          case 'categories':
            $response = deleteAllCategories($userConn, $userId);
            break;
          case 'suppliers':
            $response = deleteAllSuppliers($userConn, $userId);
            break;
          case 'movements':
            $response = deleteAllStockMovements($userConn, $userId);
            break;
          case 'everything':
            $response = deleteEverything($userConn, $userId);
            break;
          default:
            throw new Exception('Invalid delete type');
        }
        break;

      default:
        throw new Exception('Invalid action');
    }

    echo json_encode($response);
    flush();
    exit;
  } catch (Exception $e) {
    echo json_encode([
      'success' => false,
      'message' => $e->getMessage()
    ]);
    flush();
    exit;
  }
}

// Generator functions
function generateCategories($conn, $userId, $count)
{
  $categoryModel = new Category($conn);
  $categoryNames = [
    'Shoes',
    'Pants',
    'Shirts',
    'T-Shirts',
    'Jackets',
    'Coats',
    'Dresses',
    'Skirts',
    'Shorts',
    'Jeans',
    'Sweaters',
    'Hoodies',
    'Activewear',
    'Underwear',
    'Socks',
    'Accessories',
    'Hats',
    'Belts',
    'Scarves',
    'Gloves'
  ];

  $descriptions = [
    'Comfortable and stylish clothing for everyday wear',
    'Premium quality apparel collection',
    'Durable and fashionable clothing items',
    'Latest fashion trends and styles',
    'Professional and casual wear options'
  ];

  // Get existing category names to avoid duplicates
  $existingCategories = $categoryModel->getAllCategories($userId);
  $existingNames = array_column($existingCategories, 'name');

  $successCount = 0;
  $results = [];
  $attempts = 0;
  $maxAttempts = $count * 10; // Prevent infinite loops

  while ($successCount < $count && $attempts < $maxAttempts) {
    $attempts++;

    $name = $categoryNames[array_rand($categoryNames)];
    $suffix = rand(1, 9999);
    $finalName = "{$name} {$suffix}";

    // Check if name already exists
    if (in_array($finalName, $existingNames)) {
      continue; // Skip this iteration and try again
    }

    $description = $descriptions[array_rand($descriptions)];
    $status = rand(1, 10) > 2 ? 'active' : 'inactive';

    $result = $categoryModel->addCategory($userId, $finalName, $description, null, $status);

    if ($result['success']) {
      $successCount++;
      $existingNames[] = $finalName; // Add to existing names to prevent duplicates in this batch
      $results[] = "✅ Category: {$finalName}";
    } else {
      $results[] = "❌ Failed: {$result['message']}";
    }
  }

  if ($attempts >= $maxAttempts && $successCount < $count) {
    $results[] = "⚠️ Warning: Could only generate {$successCount} unique categories out of {$count} requested";
  }

  return [
    'success' => true,
    'message' => "Generated {$successCount} out of {$count} categories",
    'data' => ['results' => $results, 'success_count' => $successCount]
  ];
}

function generateSuppliers($conn, $userId, $count)
{
  $supplierModel = new Supplier($conn);
  $companyNames = [
    'Fashion Forward Apparel',
    'Urban Threads Co',
    'Premium Garments Ltd',
    'StyleCraft Distributors',
    'Trendy Textiles Inc',
    'Metro Fashion Wholesale',
    'Elite Clothing Suppliers',
    'Modern Wear Co',
    'Classic Garments Ltd',
    'Fashion Hub Trading',
    'Urban Style Solutions',
    'Global Apparel Partners'
  ];

  $domains = ['gmail.com', 'company.com', 'business.net', 'supplier.org'];

  // Get existing suppliers to avoid duplicates
  $existingSuppliers = $supplierModel->getAllSuppliers($userId);
  $existingNames = array_column($existingSuppliers, 'name');
  $existingEmails = array_column($existingSuppliers, 'email');

  $successCount = 0;
  $results = [];
  $attempts = 0;
  $maxAttempts = $count * 10; // Prevent infinite loops

  while ($successCount < $count && $attempts < $maxAttempts) {
    $attempts++;

    $companyName = $companyNames[array_rand($companyNames)];
    $suffix = rand(100, 9999);
    $finalName = "{$companyName} {$suffix}";

    // Check if name already exists
    if (in_array($finalName, $existingNames)) {
      continue; // Skip this iteration and try again
    }

    $email = strtolower(str_replace([' ', '&', '.'], ['', 'and', ''], $finalName)) . rand(1, 999) . '@' . $domains[array_rand($domains)];

    // Check if email already exists
    if (in_array($email, $existingEmails)) {
      continue; // Skip this iteration and try again
    }

    $phone = '+1-' . rand(200, 999) . '-' . rand(100, 999) . '-' . rand(1000, 9999);
    $status = rand(1, 10) > 1 ? 'active' : 'inactive';

    $data = [
      'name' => $finalName,
      'email' => $email,
      'phone' => $phone,
      'status' => $status
    ];

    $result = $supplierModel->createSupplier($userId, $data);

    if ($result['success']) {
      $successCount++;
      $existingNames[] = $finalName; // Add to existing names to prevent duplicates in this batch
      $existingEmails[] = $email; // Add to existing emails to prevent duplicates in this batch
      $results[] = "✅ Supplier: {$finalName}";
    } else {
      $results[] = "❌ Failed: {$result['message']}";
    }
  }

  if ($attempts >= $maxAttempts && $successCount < $count) {
    $results[] = "⚠️ Warning: Could only generate {$successCount} unique suppliers out of {$count} requested";
  }

  return [
    'success' => true,
    'message' => "Generated {$successCount} out of {$count} suppliers",
    'data' => ['results' => $results, 'success_count' => $successCount]
  ];
}

function generateProducts($conn, $userId, $count)
{
  $productModel = new Product($conn);
  $categoryModel = new Category($conn);
  $supplierModel = new Supplier($conn);

  $categories = $categoryModel->getAllCategories($userId);
  $suppliers = $supplierModel->getAllSuppliers($userId);

  if (empty($categories)) {
    throw new Exception('No categories found! Please generate categories first.');
  }

  if (empty($suppliers)) {
    throw new Exception('No suppliers found! Please generate suppliers first.');
  }

  // Get existing products to avoid duplicates
  $existingProducts = $productModel->getAllProducts($userId);
  $existingNames = array_column($existingProducts, 'name');
  $existingSkus = array_column($existingProducts, 'sku');

  // Clothing-specific product data
  $clothingTypes = [
    'Shoes' => ['Running Sneakers', 'Leather Boots', 'Canvas Shoes', 'Dress Shoes', 'Sandals', 'Loafers', 'High Heels', 'Slip-Ons'],
    'Pants' => ['Chino Pants', 'Cargo Pants', 'Dress Pants', 'Khakis', 'Corduroy Pants', 'Linen Pants'],
    'Shirts' => ['Oxford Shirt', 'Flannel Shirt', 'Dress Shirt', 'Casual Shirt', 'Denim Shirt', 'Polo Shirt'],
    'T-Shirts' => ['Crew Neck T-Shirt', 'V-Neck T-Shirt', 'Graphic Tee', 'Henley Shirt', 'Long Sleeve Tee'],
    'Jackets' => ['Bomber Jacket', 'Denim Jacket', 'Leather Jacket', 'Windbreaker', 'Blazer', 'Varsity Jacket'],
    'Coats' => ['Trench Coat', 'Pea Coat', 'Overcoat', 'Parka', 'Raincoat', 'Winter Coat'],
    'Dresses' => ['Cocktail Dress', 'Maxi Dress', 'Sundress', 'Wrap Dress', 'A-Line Dress', 'Shift Dress'],
    'Skirts' => ['Pencil Skirt', 'A-Line Skirt', 'Pleated Skirt', 'Mini Skirt', 'Maxi Skirt'],
    'Shorts' => ['Denim Shorts', 'Cargo Shorts', 'Athletic Shorts', 'Board Shorts', 'Chino Shorts'],
    'Jeans' => ['Skinny Jeans', 'Straight Leg Jeans', 'Bootcut Jeans', 'Relaxed Fit Jeans', 'Distressed Jeans'],
    'Sweaters' => ['Cardigan', 'Pullover Sweater', 'Turtleneck', 'V-Neck Sweater', 'Cable Knit Sweater'],
    'Hoodies' => ['Zip-Up Hoodie', 'Pullover Hoodie', 'Graphic Hoodie', 'Athletic Hoodie'],
    'Activewear' => ['Yoga Pants', 'Track Pants', 'Sports Bra', 'Compression Shirt', 'Running Shorts'],
    'Underwear' => ['Boxer Briefs', 'Briefs', 'Boyshorts', 'Bikini Underwear', 'Trunks'],
    'Socks' => ['Crew Socks', 'Ankle Socks', 'Dress Socks', 'Athletic Socks', 'Wool Socks'],
    'Accessories' => ['Leather Belt', 'Canvas Belt', 'Wool Scarf', 'Silk Scarf', 'Beanie', 'Baseball Cap'],
    'Hats' => ['Baseball Cap', 'Beanie', 'Fedora', 'Bucket Hat', 'Panama Hat', 'Trucker Hat'],
    'Belts' => ['Leather Belt', 'Canvas Belt', 'Braided Belt', 'Reversible Belt', 'Web Belt'],
    'Scarves' => ['Wool Scarf', 'Silk Scarf', 'Cotton Scarf', 'Cashmere Scarf', 'Infinity Scarf'],
    'Gloves' => ['Leather Gloves', 'Wool Gloves', 'Touchscreen Gloves', 'Winter Gloves', 'Driving Gloves']
  ];

  $brands = ['Nike', 'Adidas', 'Zara', 'H&M', 'Uniqlo', 'Gap', 'Levi\'s', 'Calvin Klein', 'Tommy Hilfiger', 'Ralph Lauren', 'Gucci', 'Prada'];
  $colors = ['Black', 'White', 'Navy', 'Gray', 'Blue', 'Red', 'Green', 'Brown', 'Beige', 'Khaki', 'Burgundy', 'Olive'];
  $sizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
  $materials = ['Cotton', '100% Cotton', 'Polyester', 'Wool', 'Denim', 'Leather', 'Linen', 'Silk', 'Canvas'];

  $successCount = 0;
  $results = [];
  $attempts = 0;
  $maxAttempts = $count * 10; // Prevent infinite loops

  while ($successCount < $count && $attempts < $maxAttempts) {
    $attempts++;

    // Pick a random category from available categories
    $category = $categories[array_rand($categories)];
    $categoryName = $category['name'];
    $categoryId = $category['id'];

    // Get clothing type based on category, or use a random one if not found
    $clothingItems = $clothingTypes[$categoryName] ?? $clothingTypes[array_rand($clothingTypes)];
    $clothingItem = $clothingItems[array_rand($clothingItems)];

    // Generate realistic product details
    $brand = $brands[array_rand($brands)];
    $color = $colors[array_rand($colors)];
    $material = $materials[array_rand($materials)];

    // Create product name: Brand + Color + Clothing Item
    $name = "{$brand} {$color} {$clothingItem}";

    // Check if name already exists
    if (in_array($name, $existingNames)) {
      continue; // Skip this iteration and try again
    }

    $sku = 'CLO-' . strtoupper(substr(md5($name . time() . $attempts), 0, 8));

    // Check if SKU already exists
    if (in_array($sku, $existingSkus)) {
      continue; // Skip this iteration and try again
    }

    $description = "{$material} {$clothingItem} in {$color}. Perfect for {$categoryName} collection.";

    // Realistic clothing prices
    $priceRanges = [
      'Shoes' => [40, 250],
      'Pants' => [30, 150],
      'Shirts' => [25, 120],
      'T-Shirts' => [15, 60],
      'Jackets' => [60, 300],
      'Coats' => [80, 400],
      'Dresses' => [40, 200],
      'Skirts' => [25, 100],
      'Shorts' => [20, 80],
      'Jeans' => [40, 150],
      'Sweaters' => [35, 150],
      'Hoodies' => [30, 100],
      'Activewear' => [25, 120],
      'Underwear' => [10, 40],
      'Socks' => [5, 25],
      'Accessories' => [15, 80],
      'Hats' => [15, 60],
      'Belts' => [20, 100],
      'Scarves' => [15, 80],
      'Gloves' => [15, 70]
    ];

    $priceRange = $priceRanges[$categoryName] ?? [20, 100];
    $price = number_format(rand($priceRange[0], $priceRange[1]) + (rand(0, 99) / 100), 2, '.', '');
    $stock = rand(0, 200);
    $supplierId = $suppliers[array_rand($suppliers)]['id'];
    $status = rand(1, 10) > 2 ? 'active' : 'inactive';

    $productData = [
      'name' => $name,
      'sku' => $sku,
      'description' => $description,
      'price' => $price,
      'stock' => $stock,
      'category_id' => $categoryId,
      'supplier_id' => $supplierId,
      'status' => $status
    ];

    $result = $productModel->addProduct($userId, $productData);

    if ($result['success']) {
      $successCount++;
      $existingNames[] = $name; // Add to existing names to prevent duplicates in this batch
      $existingSkus[] = $sku; // Add to existing SKUs to prevent duplicates in this batch
      $results[] = "✅ Product: {$name} (Stock: {$stock})";
    } else {
      $results[] = "❌ Failed: {$result['message']}";
    }
  }

  if ($attempts >= $maxAttempts && $successCount < $count) {
    $results[] = "⚠️ Warning: Could only generate {$successCount} unique products out of {$count} requested";
  }

  return [
    'success' => true,
    'message' => "Generated {$successCount} out of {$count} products",
    'data' => ['results' => $results, 'success_count' => $successCount]
  ];
}

function generateStockMovements($conn, $userId, $count)
{
  $productModel = new Product($conn);
  $stockMovementModel = new StockMovement($conn);

  $products = $productModel->getAllProducts($userId);

  if (empty($products)) {
    throw new Exception('No products found! Please generate products first.');
  }

  // Get existing stock movements to avoid duplicate references
  $existingMovements = $stockMovementModel->getAllMovements($userId);
  $existingReferences = array_column($existingMovements, 'reference');

  $movementTypes = ['in', 'out'];
  $movementReasons = [
    'in' => ['Purchase Order #PO-', 'Stock Replenishment #SR-', 'Transfer In #TI-'],
    'out' => ['Sales Order #SO-', 'Customer Order #CO-', 'Transfer Out #TO-']
  ];

  $notes = [
    'in' => ['Regular stock replenishment', 'Emergency restock', 'Bulk purchase'],
    'out' => ['Regular customer sale', 'Bulk order fulfillment', 'Online order shipment']
  ];

  $successCount = 0;
  $results = [];
  $attempts = 0;
  $maxAttempts = $count * 10; // Prevent infinite loops

  while ($successCount < $count && $attempts < $maxAttempts) {
    $attempts++;

    $randomProduct = $products[array_rand($products)];
    $productId = $randomProduct['id'];
    $productName = $randomProduct['name'];
    $currentStock = $randomProduct['stock'];

    $type = $movementTypes[array_rand($movementTypes)];

    if ($type === 'out') {
      $maxOut = min($currentStock, 50);
      $quantity = $maxOut > 0 ? rand(1, $maxOut) : 0;
      if ($quantity <= 0) continue;
    } else {
      $quantity = rand(5, 100);
    }

    $reasonTemplate = $movementReasons[$type][array_rand($movementReasons[$type])];
    $reference = $reasonTemplate . str_pad(rand(1000, 99999), 5, '0', STR_PAD_LEFT);

    // Check if reference already exists
    if (in_array($reference, $existingReferences)) {
      continue; // Skip this iteration and try again
    }

    $note = $notes[$type][array_rand($notes[$type])];

    $result = $stockMovementModel->createMovement($userId, $productId, $quantity, $type, $reference, $note);

    if ($result['success']) {
      // Generate random date within the last 7 months (approximately 210 days)
      // Distribute evenly across the time period
      $daysAgo = rand(1, 210);
      $hoursVariation = rand(0, 23);
      $minutesVariation = rand(0, 59);
      $secondsVariation = rand(0, 59);

      // Calculate the exact timestamp
      $randomTimestamp = strtotime("-{$daysAgo} days -{$hoursVariation} hours -{$minutesVariation} minutes -{$secondsVariation} seconds");
      $randomDate = date('Y-m-d H:i:s', $randomTimestamp);

      // Update the created_at timestamp for this movement
      $movementId = $result['data']['id'] ?? null;
      if ($movementId) {
        $stmt = $conn->prepare("UPDATE stock_movements SET created_at = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$randomDate, $movementId, $userId]);
      }

      $successCount++;
      $existingReferences[] = $reference; // Add to existing references to prevent duplicates in this batch
      $typeIcon = $type === 'in' ? '📈' : '📉';
      $results[] = "{$typeIcon} Movement: {$type} {$quantity} units - {$productName} ({$randomDate})";

      // Update product stock for next iteration
      if ($type === 'in') {
        $randomProduct['stock'] += $quantity;
      } else {
        $randomProduct['stock'] -= $quantity;
      }

      foreach ($products as &$product) {
        if ($product['id'] == $productId) {
          $product['stock'] = $randomProduct['stock'];
          break;
        }
      }
    } else {
      $results[] = "❌ Failed: " . ($result['message'] ?? 'Unknown error');
    }
  }

  if ($attempts >= $maxAttempts && $successCount < $count) {
    $results[] = "⚠️ Warning: Could only generate {$successCount} unique stock movements out of {$count} requested";
  }

  return [
    'success' => true,
    'message' => "Generated {$successCount} out of {$count} stock movements",
    'data' => ['results' => $results, 'success_count' => $successCount]
  ];
}

function generateCompleteDataset($conn, $userId, $params)
{
  $categories = intval($params['categories'] ?? 15);
  $suppliers = intval($params['suppliers'] ?? 10);
  $products = intval($params['products'] ?? 50);
  $movements = intval($params['movements'] ?? 75);

  $results = [];

  $catResult = generateCategories($conn, $userId, $categories);
  $results['categories'] = $catResult;

  $supResult = generateSuppliers($conn, $userId, $suppliers);
  $results['suppliers'] = $supResult;

  $prodResult = generateProducts($conn, $userId, $products);
  $results['products'] = $prodResult;

  $movResult = generateStockMovements($conn, $userId, $movements);
  $results['movements'] = $movResult;

  return [
    'success' => true,
    'message' => 'Complete dataset generated successfully',
    'data' => $results
  ];
}

// Delete functions
function deleteAllProducts($conn, $userId)
{
  try {
    // First delete all stock movements to maintain referential integrity
    $stmt = $conn->prepare("DELETE FROM stock_movements WHERE user_id = ?");
    $stmt->execute([$userId]);
    $movementsDeleted = $stmt->rowCount();

    // Then delete all products
    $stmt = $conn->prepare("DELETE FROM products WHERE user_id = ?");
    $stmt->execute([$userId]);
    $productsDeleted = $stmt->rowCount();

    return [
      'success' => true,
      'message' => "Deleted {$productsDeleted} products and {$movementsDeleted} related stock movements",
      'data' => ['products_deleted' => $productsDeleted, 'movements_deleted' => $movementsDeleted]
    ];
  } catch (Exception $e) {
    return [
      'success' => false,
      'message' => 'Error deleting products: ' . $e->getMessage()
    ];
  }
}

function deleteAllCategories($conn, $userId)
{
  try {
    // First delete all stock movements
    $stmt = $conn->prepare("DELETE FROM stock_movements WHERE user_id = ?");
    $stmt->execute([$userId]);
    $movementsDeleted = $stmt->rowCount();

    // Then delete all products
    $stmt = $conn->prepare("DELETE FROM products WHERE user_id = ?");
    $stmt->execute([$userId]);
    $productsDeleted = $stmt->rowCount();

    // Finally delete all categories
    $stmt = $conn->prepare("DELETE FROM categories WHERE user_id = ?");
    $stmt->execute([$userId]);
    $categoriesDeleted = $stmt->rowCount();

    return [
      'success' => true,
      'message' => "Deleted {$categoriesDeleted} categories, {$productsDeleted} products, and {$movementsDeleted} stock movements",
      'data' => [
        'categories_deleted' => $categoriesDeleted,
        'products_deleted' => $productsDeleted,
        'movements_deleted' => $movementsDeleted
      ]
    ];
  } catch (Exception $e) {
    return [
      'success' => false,
      'message' => 'Error deleting categories: ' . $e->getMessage()
    ];
  }
}

function deleteAllSuppliers($conn, $userId)
{
  try {
    // First delete all stock movements
    $stmt = $conn->prepare("DELETE FROM stock_movements WHERE user_id = ?");
    $stmt->execute([$userId]);
    $movementsDeleted = $stmt->rowCount();

    // Then delete all products
    $stmt = $conn->prepare("DELETE FROM products WHERE user_id = ?");
    $stmt->execute([$userId]);
    $productsDeleted = $stmt->rowCount();

    // Finally delete all suppliers
    $stmt = $conn->prepare("DELETE FROM suppliers WHERE user_id = ?");
    $stmt->execute([$userId]);
    $suppliersDeleted = $stmt->rowCount();

    return [
      'success' => true,
      'message' => "Deleted {$suppliersDeleted} suppliers, {$productsDeleted} products, and {$movementsDeleted} stock movements",
      'data' => [
        'suppliers_deleted' => $suppliersDeleted,
        'products_deleted' => $productsDeleted,
        'movements_deleted' => $movementsDeleted
      ]
    ];
  } catch (Exception $e) {
    return [
      'success' => false,
      'message' => 'Error deleting suppliers: ' . $e->getMessage()
    ];
  }
}

function deleteAllStockMovements($conn, $userId)
{
  try {
    $stmt = $conn->prepare("DELETE FROM stock_movements WHERE user_id = ?");
    $stmt->execute([$userId]);
    $movementsDeleted = $stmt->rowCount();

    return [
      'success' => true,
      'message' => "Deleted {$movementsDeleted} stock movements",
      'data' => ['movements_deleted' => $movementsDeleted]
    ];
  } catch (Exception $e) {
    return [
      'success' => false,
      'message' => 'Error deleting stock movements: ' . $e->getMessage()
    ];
  }
}

function deleteEverything($conn, $userId)
{
  try {
    // Delete in proper order to maintain referential integrity
    $stmt = $conn->prepare("DELETE FROM stock_movements WHERE user_id = ?");
    $stmt->execute([$userId]);
    $movementsDeleted = $stmt->rowCount();

    $stmt = $conn->prepare("DELETE FROM products WHERE user_id = ?");
    $stmt->execute([$userId]);
    $productsDeleted = $stmt->rowCount();

    $stmt = $conn->prepare("DELETE FROM categories WHERE user_id = ?");
    $stmt->execute([$userId]);
    $categoriesDeleted = $stmt->rowCount();

    $stmt = $conn->prepare("DELETE FROM suppliers WHERE user_id = ?");
    $stmt->execute([$userId]);
    $suppliersDeleted = $stmt->rowCount();

    return [
      'success' => true,
      'message' => "Deleted everything: {$categoriesDeleted} categories, {$suppliersDeleted} suppliers, {$productsDeleted} products, and {$movementsDeleted} stock movements",
      'data' => [
        'categories_deleted' => $categoriesDeleted,
        'suppliers_deleted' => $suppliersDeleted,
        'products_deleted' => $productsDeleted,
        'movements_deleted' => $movementsDeleted
      ]
    ];
  } catch (Exception $e) {
    return [
      'success' => false,
      'message' => 'Error deleting everything: ' . $e->getMessage()
    ];
  }
}

// If we get here, it's not an AJAX request, so show the HTML page
// Clear the output buffer and start fresh for HTML
ob_end_clean();
header('Content-Type: text/html; charset=UTF-8');
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inventory Data Generator</title>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      min-height: 100vh;
      padding: 20px;
    }

    .container {
      max-width: 1200px;
      margin: 0 auto;
      background: white;
      border-radius: 15px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
      overflow: hidden;
    }

    .header {
      background: linear-gradient(135deg, #4CAF50, #45a049);
      color: white;
      padding: 30px;
      text-align: center;
    }

    .header h1 {
      font-size: 2.5em;
      margin-bottom: 10px;
    }

    .header p {
      font-size: 1.2em;
      opacity: 0.9;
    }

    .user-selection {
      background: #e8f5e8;
      padding: 20px;
      border-bottom: 2px solid #4CAF50;
    }

    .user-selection h3 {
      margin-bottom: 15px;
      color: #2e7d32;
      text-align: center;
    }

    .user-select-container {
      max-width: 400px;
      margin: 0 auto;
    }

    .user-select-container label {
      display: block;
      margin-bottom: 8px;
      font-weight: bold;
      color: #2e7d32;
    }

    .user-select-container select {
      width: 100%;
      padding: 12px;
      border: 2px solid #4CAF50;
      border-radius: 8px;
      font-size: 16px;
      background: white;
      color: #333;
    }

    .user-select-container select:disabled {
      background: #f5f5f5;
      color: #999;
      border-color: #ccc;
    }

    .user-select-container select:focus {
      outline: none;
      border-color: #45a049;
      box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.2);
    }

    .stats-panel {
      background: #f8f9fa;
      padding: 20px;
      border-bottom: 1px solid #dee2e6;
      display: none;
    }

    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 15px;
    }

    .stat-card {
      background: white;
      padding: 20px;
      border-radius: 10px;
      text-align: center;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
      transition: transform 0.3s ease;
    }

    .stat-card:hover {
      transform: translateY(-5px);
    }

    .stat-icon {
      font-size: 2em;
      margin-bottom: 10px;
    }

    .stat-number {
      font-size: 2em;
      font-weight: bold;
      color: #333;
    }

    .stat-label {
      color: #666;
      margin-top: 5px;
    }

    .main-content {
      padding: 30px;
      display: none;
    }

    .generator-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 20px;
      margin-bottom: 30px;
    }

    .generator-card {
      background: #f8f9fa;
      border-radius: 10px;
      padding: 25px;
      border: 2px solid transparent;
      transition: all 0.3s ease;
    }

    .generator-card:hover {
      border-color: #4CAF50;
      box-shadow: 0 5px 15px rgba(76, 175, 80, 0.2);
    }

    .generator-card h3 {
      color: #333;
      margin-bottom: 15px;
      font-size: 1.3em;
    }

    .generator-card p {
      color: #666;
      margin-bottom: 20px;
      line-height: 1.5;
    }

    .input-group {
      margin-bottom: 15px;
    }

    .input-group label {
      display: block;
      margin-bottom: 5px;
      font-weight: bold;
      color: #333;
    }

    .input-group input,
    .input-group select {
      width: 100%;
      padding: 10px;
      border: 2px solid #ddd;
      border-radius: 5px;
      font-size: 16px;
    }

    .btn {
      background: #4CAF50;
      color: white;
      padding: 12px 24px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      font-size: 16px;
      font-weight: bold;
      transition: all 0.3s ease;
      width: 100%;
    }

    .btn:hover {
      background: #45a049;
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    }

    .btn:disabled {
      background: #ccc;
      cursor: not-allowed;
      transform: none;
    }

    .btn-secondary {
      background: #007bff;
    }

    .btn-secondary:hover {
      background: #0056b3;
    }

    .btn-danger {
      background: #dc3545;
    }

    .btn-danger:hover {
      background: #c82333;
    }

    .complete-dataset {
      background: linear-gradient(135deg, #667eea, #764ba2);
      color: white;
      grid-column: 1 / -1;
    }

    .complete-dataset h3 {
      color: white;
    }

    .complete-dataset p {
      color: rgba(255, 255, 255, 0.9);
    }

    .complete-inputs {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
      gap: 15px;
      margin-bottom: 20px;
    }

    .results-panel {
      margin-top: 30px;
      background: #f8f9fa;
      border-radius: 10px;
      padding: 20px;
      display: none;
    }

    .results-content {
      max-height: 400px;
      overflow-y: auto;
      background: white;
      border-radius: 5px;
      padding: 15px;
      font-family: monospace;
      font-size: 14px;
      line-height: 1.4;
    }

    .loading {
      display: none;
      text-align: center;
      padding: 20px;
      color: #666;
    }

    .spinner {
      border: 4px solid #f3f3f3;
      border-top: 4px solid #4CAF50;
      border-radius: 50%;
      width: 40px;
      height: 40px;
      animation: spin 1s linear infinite;
      margin: 0 auto 15px;
    }

    @keyframes spin {
      0% {
        transform: rotate(0deg);
      }

      100% {
        transform: rotate(360deg);
      }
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

    .no-user-selected {
      text-align: center;
      padding: 40px;
      color: #666;
      font-style: italic;
    }
  </style>
</head>

<body>
  <div class="container">
    <div class="header">
      <h1>🎛️ Inventory Data Generator</h1>
      <p>Generate sample data for your inventory management system</p>
    </div>

    <!-- User Selection Panel -->
    <div class="user-selection">
      <h3>👤 Select User Account</h3>
      <div class="user-select-container">
        <label for="user-select">Choose User Account:</label>
        <select id="user-select">
          <option value="">-- Select User Account --</option>
        </select>
      </div>
    </div>

    <!-- Stats Panel -->
    <div class="stats-panel" id="stats-panel">
      <h3 style="margin-bottom: 20px; text-align: center;">📊 Current Database Statistics</h3>
      <div class="stats-grid" id="stats-grid">
        <div class="stat-card">
          <div class="stat-icon">🏷️</div>
          <div class="stat-number" id="categories-count">-</div>
          <div class="stat-label">Categories</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon">🏭</div>
          <div class="stat-number" id="suppliers-count">-</div>
          <div class="stat-label">Suppliers</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon">📦</div>
          <div class="stat-number" id="products-count">-</div>
          <div class="stat-label">Products</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon">📈</div>
          <div class="stat-number" id="movements-count">-</div>
          <div class="stat-label">Stock Movements</div>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="main-content">
      <div class="no-user-selected" id="no-user-selected">
        <h3>Please select a user account above to continue</h3>
        <p>Choose which user account you want to generate data for.</p>
      </div>

      <div class="generator-grid">
        <!-- Categories Generator -->
        <div class="generator-card">
          <h3>🏷️ Generate Categories</h3>
          <p>Create product categories for organizing your inventory</p>
          <div class="input-group">
            <label for="categories-count-input">Number of categories:</label>
            <input type="number" id="categories-count-input" value="20" min="1" max="100">
          </div>
          <button class="btn" onclick="generateData('categories')">Generate Categories</button>
        </div>

        <!-- Suppliers Generator -->
        <div class="generator-card">
          <h3>🏭 Generate Suppliers</h3>
          <p>Create supplier companies for your products</p>
          <div class="input-group">
            <label for="suppliers-count-input">Number of suppliers:</label>
            <input type="number" id="suppliers-count-input" value="15" min="1" max="100">
          </div>
          <button class="btn" onclick="generateData('suppliers')">Generate Suppliers</button>
        </div>

        <!-- Products Generator -->
        <div class="generator-card">
          <h3>📦 Generate Products</h3>
          <p>Create products (requires categories and suppliers)</p>
          <div class="input-group">
            <label for="products-count-input">Number of products:</label>
            <input type="number" id="products-count-input" value="50" min="1" max="500">
          </div>
          <button class="btn" onclick="generateData('products')">Generate Products</button>
        </div>

        <!-- Stock Movements Generator -->
        <div class="generator-card">
          <h3>📈 Generate Stock Movements</h3>
          <p>Create stock movement transactions (requires products)</p>
          <div class="input-group">
            <label for="movements-count-input">Number of movements:</label>
            <input type="number" id="movements-count-input" value="50" min="1" max="200">
          </div>
          <button class="btn" onclick="generateData('movements')">Generate Movements</button>
        </div>

        <!-- Complete Dataset Generator -->
        <div class="generator-card complete-dataset">
          <h3>🎯 Generate Complete Dataset</h3>
          <p>Generate a full set of data: categories, suppliers, products, and stock movements</p>
          <div class="complete-inputs">
            <div class="input-group">
              <label for="complete-categories">Categories:</label>
              <input type="number" id="complete-categories" value="15" min="1" max="50">
            </div>
            <div class="input-group">
              <label for="complete-suppliers">Suppliers:</label>
              <input type="number" id="complete-suppliers" value="10" min="1" max="50">
            </div>
            <div class="input-group">
              <label for="complete-products">Products:</label>
              <input type="number" id="complete-products" value="50" min="1" max="200">
            </div>
            <div class="input-group">
              <label for="complete-movements">Movements:</label>
              <input type="number" id="complete-movements" value="75" min="1" max="300">
            </div>
          </div>
          <button class="btn" onclick="generateCompleteDataset()">Generate Complete Dataset</button>
        </div>
      </div>

      <!-- Delete Section -->
      <div style="margin-top: 40px;">
        <h2 style="text-align: center; margin-bottom: 20px; color: #dc3545;">🗑️ Delete Data</h2>
        <div class="generator-grid">
          <!-- Delete Products -->
          <div class="generator-card" style="border: 2px solid #dc3545;">
            <h3 style="color: #dc3545;">🗑️ Delete All Products</h3>
            <p>Delete all products and their related stock movements</p>
            <button class="btn btn-danger" onclick="deleteData('products')">Delete All Products</button>
          </div>

          <!-- Delete Categories -->
          <div class="generator-card" style="border: 2px solid #dc3545;">
            <h3 style="color: #dc3545;">🗑️ Delete All Categories</h3>
            <p>Delete all categories, products, and stock movements</p>
            <button class="btn btn-danger" onclick="deleteData('categories')">Delete All Categories</button>
          </div>

          <!-- Delete Suppliers -->
          <div class="generator-card" style="border: 2px solid #dc3545;">
            <h3 style="color: #dc3545;">🗑️ Delete All Suppliers</h3>
            <p>Delete all suppliers, products, and stock movements</p>
            <button class="btn btn-danger" onclick="deleteData('suppliers')">Delete All Suppliers</button>
          </div>

          <!-- Delete Stock Movements -->
          <div class="generator-card" style="border: 2px solid #dc3545;">
            <h3 style="color: #dc3545;">🗑️ Delete All Stock Movements</h3>
            <p>Delete all stock movement transactions only</p>
            <button class="btn btn-danger" onclick="deleteData('movements')">Delete All Movements</button>
          </div>

          <!-- Delete Everything -->
          <div class="generator-card" style="border: 2px solid #dc3545; grid-column: 1 / -1; background: linear-gradient(135deg, #dc3545, #c82333); color: white;">
            <h3 style="color: white;">💥 Delete Everything</h3>
            <p style="color: rgba(255, 255, 255, 0.9);">⚠️ WARNING: This will delete ALL data from the selected user account!</p>
            <button class="btn btn-danger" onclick="deleteData('everything')" style="background: #fff; color: #dc3545; font-weight: bold;">Delete Everything</button>
          </div>
        </div>
      </div>

      <div class="loading" id="loading">
        <div class="spinner"></div>
        <p>Generating data, please wait...</p>
      </div>

      <div class="results-panel" id="results-panel">
        <h3>📋 Generation Results</h3>
        <div class="results-content" id="results-content"></div>
        <button class="btn btn-secondary" onclick="hideResults()" style="margin-top: 15px; width: auto;">Close Results</button>
      </div>
    </div>
  </div>

  <script>
    let currentUserId = null;

    // Load users on page load
    document.addEventListener('DOMContentLoaded', function() {
      loadUsers();
    });

    function loadUsers() {
      fetch('', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
          },
          body: 'action=get_users'
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            const userSelect = document.getElementById('user-select');
            userSelect.innerHTML = '<option value="">-- Select User Account --</option>';

            data.data.forEach(user => {
              const option = document.createElement('option');
              option.value = user.id;
              option.textContent = `${user.display_name} (${user.email})`;
              userSelect.appendChild(option);
            });

            // Add event listener for user selection change
            userSelect.addEventListener('change', function() {
              const selectedUserId = this.value;
              if (selectedUserId) {
                currentUserId = selectedUserId;
                showMainContent();
                loadStats();
              } else {
                currentUserId = null;
                hideMainContent();
              }
            });
          } else {
            console.error('Error loading users:', data.message);
            alert('Error loading users: ' + data.message);
          }
        })
        .catch(error => {
          console.error('Error loading users:', error);
          alert('Error loading users');
        });
    }

    function showMainContent() {
      document.getElementById('stats-panel').style.display = 'block';
      document.getElementById('main-content').style.display = 'block';
      document.getElementById('no-user-selected').style.display = 'none';
    }

    function hideMainContent() {
      document.getElementById('stats-panel').style.display = 'none';
      document.getElementById('main-content').style.display = 'none';
      document.getElementById('no-user-selected').style.display = 'block';

      // Reset stats
      document.getElementById('categories-count').textContent = '-';
      document.getElementById('suppliers-count').textContent = '-';
      document.getElementById('products-count').textContent = '-';
      document.getElementById('movements-count').textContent = '-';
    }

    function loadStats() {
      if (!currentUserId) {
        return;
      }

      fetch('', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
          },
          body: `action=get_stats&user_id=${encodeURIComponent(currentUserId)}`
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            document.getElementById('categories-count').textContent = data.data.categories;
            document.getElementById('suppliers-count').textContent = data.data.suppliers;
            document.getElementById('products-count').textContent = data.data.products;
            document.getElementById('movements-count').textContent = data.data.movements;
          } else {
            console.error('Error loading stats:', data.message);
          }
        })
        .catch(error => {
          console.error('Error loading stats:', error);
        });
    }

    function generateData(type) {
      if (!currentUserId) {
        alert('Please select a user account first.');
        return;
      }

      const countInput = document.getElementById(type + '-count-input');
      const count = parseInt(countInput.value);

      if (count <= 0 || count > 1000) {
        alert('Please enter a valid count (1-1000)');
        return;
      }

      showLoading();

      fetch('', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
          },
          body: `action=generate&type=${type}&count=${count}&user_id=${encodeURIComponent(currentUserId)}`
        })
        .then(response => response.json())
        .then(data => {
          hideLoading();
          showResults(data);
          loadStats(); // Refresh stats
        })
        .catch(error => {
          hideLoading();
          showResults({
            success: false,
            message: 'Error: ' + error.message,
            data: {
              results: []
            }
          });
        });
    }

    function generateCompleteDataset() {
      if (!currentUserId) {
        alert('Please select a user account first.');
        return;
      }

      const categories = parseInt(document.getElementById('complete-categories').value);
      const suppliers = parseInt(document.getElementById('complete-suppliers').value);
      const products = parseInt(document.getElementById('complete-products').value);
      const movements = parseInt(document.getElementById('complete-movements').value);

      showLoading();

      fetch('', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
          },
          body: `action=generate&type=complete&categories=${categories}&suppliers=${suppliers}&products=${products}&movements=${movements}&user_id=${encodeURIComponent(currentUserId)}`
        })
        .then(response => response.json())
        .then(data => {
          hideLoading();
          showCompleteResults(data);
          loadStats(); // Refresh stats
        })
        .catch(error => {
          hideLoading();
          showResults({
            success: false,
            message: 'Error: ' + error.message,
            data: {
              results: []
            }
          });
        });
    }

    function deleteData(type) {
      if (!currentUserId) {
        alert('Please select a user account first.');
        return;
      }

      let confirmMessage = '';

      switch (type) {
        case 'products':
          confirmMessage = 'Are you sure you want to delete ALL products and their stock movements for the selected user? This action cannot be undone!';
          break;
        case 'categories':
          confirmMessage = 'Are you sure you want to delete ALL categories, products, and stock movements for the selected user? This action cannot be undone!';
          break;
        case 'suppliers':
          confirmMessage = 'Are you sure you want to delete ALL suppliers, products, and stock movements for the selected user? This action cannot be undone!';
          break;
        case 'movements':
          confirmMessage = 'Are you sure you want to delete ALL stock movements for the selected user? This action cannot be undone!';
          break;
        case 'everything':
          confirmMessage = '⚠️ DANGER ⚠️\n\nThis will delete EVERYTHING from the selected user account:\n- All categories\n- All suppliers\n- All products\n- All stock movements\n\nThis action CANNOT be undone!\n\nAre you absolutely sure?';
          break;
      }

      if (!confirm(confirmMessage)) {
        return;
      }

      // Double confirmation for delete everything
      if (type === 'everything') {
        if (!confirm('FINAL WARNING: You are about to delete ALL data for the selected user. Type "DELETE" in the next prompt to confirm.')) {
          return;
        }
        const finalConfirm = prompt('Type "DELETE" to confirm deletion of all data for the selected user:');
        if (finalConfirm !== 'DELETE') {
          alert('Deletion cancelled - confirmation text did not match.');
          return;
        }
      }

      showLoading();

      fetch('', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
          },
          body: `action=delete&type=${type}&user_id=${encodeURIComponent(currentUserId)}`
        })
        .then(response => response.json())
        .then(data => {
          hideLoading();
          showResults(data);
          loadStats(); // Refresh stats
        })
        .catch(error => {
          hideLoading();
          showResults({
            success: false,
            message: 'Error: ' + error.message,
            data: {
              results: []
            }
          });
        });
    }

    function showLoading() {
      document.getElementById('loading').style.display = 'block';
      document.getElementById('results-panel').style.display = 'none';
    }

    function hideLoading() {
      document.getElementById('loading').style.display = 'none';
    }

    function showResults(data) {
      const resultsPanel = document.getElementById('results-panel');
      const resultsContent = document.getElementById('results-content');

      let html = '';

      if (data.success) {
        html += `<div class="success">✅ ${data.message}</div><br>`;
        if (data.data && data.data.results) {
          data.data.results.forEach(result => {
            html += `<div>${result}</div>`;
          });
        }
      } else {
        html += `<div class="error">❌ ${data.message}</div>`;
      }

      resultsContent.innerHTML = html;
      resultsPanel.style.display = 'block';
      resultsContent.scrollTop = resultsContent.scrollHeight;
    }

    function showCompleteResults(data) {
      const resultsPanel = document.getElementById('results-panel');
      const resultsContent = document.getElementById('results-content');

      let html = '';

      if (data.success) {
        html += `<div class="success">🎉 ${data.message}</div><br>`;

        if (data.data) {
          ['categories', 'suppliers', 'products', 'movements'].forEach(type => {
            if (data.data[type]) {
              const typeData = data.data[type];
              html += `<div class="info"><strong>📊 ${type.charAt(0).toUpperCase() + type.slice(1)}:</strong> ${typeData.message}</div>`;

              if (typeData.data && typeData.data.results) {
                typeData.data.results.slice(0, 5).forEach(result => {
                  html += `<div style="margin-left: 20px;">${result}</div>`;
                });

                if (typeData.data.results.length > 5) {
                  html += `<div style="margin-left: 20px; color: #666;">... and ${typeData.data.results.length - 5} more</div>`;
                }
              }
              html += '<br>';
            }
          });
        }
      } else {
        html += `<div class="error">❌ ${data.message}</div>`;
      }

      resultsContent.innerHTML = html;
      resultsPanel.style.display = 'block';
      resultsContent.scrollTop = resultsContent.scrollHeight;
    }

    function hideResults() {
      document.getElementById('results-panel').style.display = 'none';
    }
  </script>
</body>

</html>