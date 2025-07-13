<?php

/**
 * Web-based Interactive Data Generator
 * Access via browser: http://localhost/inventory/scripts/web_data_generator_menu.php
 * 
 * Features:
 * - Prevents duplicate creation for categories, suppliers, products, and stock movements
 * - Checks existing names, emails, SKUs, and reference numbers
 * - Includes retry logic to handle collisions
 * - Provides warnings when duplicate limits are reached
 */

// Include the necessary files
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use App\Models\Product;
use App\Models\Category;
use App\Models\Supplier;
use App\Models\StockMovement;

// Set content type
header('Content-Type: text/html; charset=UTF-8');

// Handle AJAX requests
if (isset($_POST['action'])) {
  header('Content-Type: application/json');

  try {
    $conn = getConnection();
    $response = ['success' => false, 'message' => '', 'data' => []];

    switch ($_POST['action']) {
      case 'get_stats':
        $categoryModel = new Category($conn);
        $supplierModel = new Supplier($conn);
        $productModel = new Product($conn);
        $stockMovementModel = new StockMovement($conn);

        $response = [
          'success' => true,
          'data' => [
            'categories' => $categoryModel->count(),
            'suppliers' => $supplierModel->count(),
            'products' => $productModel->count(),
            'movements' => $stockMovementModel->count()
          ]
        ];
        break;

      case 'generate':
        $type = $_POST['type'] ?? '';
        $count = intval($_POST['count'] ?? 10);

        if ($count <= 0 || $count > 1000) {
          throw new Exception('Invalid count. Must be between 1 and 1000.');
        }

        switch ($type) {
          case 'categories':
            $response = generateCategories($conn, $count);
            break;
          case 'suppliers':
            $response = generateSuppliers($conn, $count);
            break;
          case 'products':
            $response = generateProducts($conn, $count);
            break;
          case 'movements':
            $response = generateStockMovements($conn, $count);
            break;
          case 'complete':
            $response = generateCompleteDataset($conn, $_POST);
            break;
          default:
            throw new Exception('Invalid generation type');
        }
        break;

      case 'delete':
        $type = $_POST['type'] ?? '';

        switch ($type) {
          case 'products':
            $response = deleteAllProducts($conn);
            break;
          case 'categories':
            $response = deleteAllCategories($conn);
            break;
          case 'suppliers':
            $response = deleteAllSuppliers($conn);
            break;
          case 'movements':
            $response = deleteAllStockMovements($conn);
            break;
          case 'everything':
            $response = deleteEverything($conn);
            break;
          default:
            throw new Exception('Invalid delete type');
        }
        break;

      default:
        throw new Exception('Invalid action');
    }

    echo json_encode($response);
    exit;
  } catch (Exception $e) {
    echo json_encode([
      'success' => false,
      'message' => $e->getMessage()
    ]);
    exit;
  }
}

// Generator functions
function generateCategories($conn, $count)
{
  $categoryModel = new Category($conn);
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
    'Fitness'
  ];

  $descriptions = [
    'High-quality products for everyday use',
    'Premium collection of items',
    'Durable and reliable products',
    'Latest trends and innovations',
    'Professional grade equipment'
  ];

  // Get existing category names to avoid duplicates
  $existingCategories = $categoryModel->getAllCategories();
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

    $result = $categoryModel->addCategory($finalName, $description, null, $status);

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

function generateSuppliers($conn, $count)
{
  $supplierModel = new Supplier($conn);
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
    'Dynamic Enterprises'
  ];

  $domains = ['gmail.com', 'company.com', 'business.net', 'supplier.org'];

  // Get existing suppliers to avoid duplicates
  $existingSuppliers = $supplierModel->getAllSuppliers();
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

    $result = $supplierModel->createSupplier($data);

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

function generateProducts($conn, $count)
{
  $productModel = new Product($conn);
  $categoryModel = new Category($conn);
  $supplierModel = new Supplier($conn);

  $categories = $categoryModel->getAllCategories();
  $suppliers = $supplierModel->getAllSuppliers();

  if (empty($categories)) {
    throw new Exception('No categories found! Please generate categories first.');
  }

  if (empty($suppliers)) {
    throw new Exception('No suppliers found! Please generate suppliers first.');
  }

  // Get existing products to avoid duplicates
  $existingProducts = $productModel->getAllProducts();
  $existingNames = array_column($existingProducts, 'name');
  $existingSkus = array_column($existingProducts, 'sku');

  $productNames = [
    'Premium Widget',
    'Deluxe Gadget',
    'Professional Tool',
    'Advanced Device',
    'Smart Item',
    'Quality Product',
    'Essential Component',
    'Modern Solution',
    'Innovative Equipment'
  ];

  $adjectives = ['Pro', 'Max', 'Plus', 'Ultra', 'Super', 'Elite', 'Deluxe'];
  $versions = ['2024', 'X', 'Pro', 'Lite', 'XL', 'Mini', 'Advanced'];

  $successCount = 0;
  $results = [];
  $attempts = 0;
  $maxAttempts = $count * 10; // Prevent infinite loops

  while ($successCount < $count && $attempts < $maxAttempts) {
    $attempts++;

    $baseName = $productNames[array_rand($productNames)];
    $adjective = $adjectives[array_rand($adjectives)];
    $version = $versions[array_rand($versions)];
    $suffix = rand(100, 9999);
    $name = "{$baseName} {$adjective} {$version} {$suffix}";

    // Check if name already exists
    if (in_array($name, $existingNames)) {
      continue; // Skip this iteration and try again
    }

    $sku = 'SKU-' . strtoupper(substr(md5($name . time() . $attempts), 0, 8));

    // Check if SKU already exists
    if (in_array($sku, $existingSkus)) {
      continue; // Skip this iteration and try again
    }

    $description = "High-quality {$baseName} designed for professional use.";
    $price = number_format(rand(10, 5000) + (rand(0, 99) / 100), 2, '.', '');
    $stock = rand(0, 500);
    $categoryId = $categories[array_rand($categories)]['id'];
    $supplierId = $suppliers[array_rand($suppliers)]['id'];
    $status = rand(1, 10) > 2 ? 'active' : 'inactive';

    $result = $productModel->addProduct(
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

function generateStockMovements($conn, $count)
{
  $productModel = new Product($conn);
  $stockMovementModel = new StockMovement($conn);

  $products = $productModel->getAllProducts();

  if (empty($products)) {
    throw new Exception('No products found! Please generate products first.');
  }

  // Get existing stock movements to avoid duplicate references
  $existingMovements = $stockMovementModel->getAllMovements();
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

    $result = $stockMovementModel->createMovement($productId, $quantity, $type, $reference, $note);

    if ($result['success']) {
      $successCount++;
      $existingReferences[] = $reference; // Add to existing references to prevent duplicates in this batch
      $typeIcon = $type === 'in' ? '📈' : '📉';
      $results[] = "{$typeIcon} Movement: {$type} {$quantity} units - {$productName}";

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

function generateCompleteDataset($conn, $params)
{
  $categories = intval($params['categories'] ?? 15);
  $suppliers = intval($params['suppliers'] ?? 10);
  $products = intval($params['products'] ?? 50);
  $movements = intval($params['movements'] ?? 75);

  $results = [];

  $catResult = generateCategories($conn, $categories);
  $results['categories'] = $catResult;

  $supResult = generateSuppliers($conn, $suppliers);
  $results['suppliers'] = $supResult;

  $prodResult = generateProducts($conn, $products);
  $results['products'] = $prodResult;

  $movResult = generateStockMovements($conn, $movements);
  $results['movements'] = $movResult;

  return [
    'success' => true,
    'message' => 'Complete dataset generated successfully',
    'data' => $results
  ];
}

// Delete functions
function deleteAllProducts($conn)
{
  try {
    // First delete all stock movements to maintain referential integrity
    $stmt = $conn->prepare("DELETE FROM stock_movements");
    $stmt->execute();
    $movementsDeleted = $stmt->rowCount();

    // Then delete all products
    $stmt = $conn->prepare("DELETE FROM products");
    $stmt->execute();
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

function deleteAllCategories($conn)
{
  try {
    // First delete all stock movements
    $stmt = $conn->prepare("DELETE FROM stock_movements");
    $stmt->execute();
    $movementsDeleted = $stmt->rowCount();

    // Then delete all products
    $stmt = $conn->prepare("DELETE FROM products");
    $stmt->execute();
    $productsDeleted = $stmt->rowCount();

    // Finally delete all categories
    $stmt = $conn->prepare("DELETE FROM categories");
    $stmt->execute();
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

function deleteAllSuppliers($conn)
{
  try {
    // First delete all stock movements
    $stmt = $conn->prepare("DELETE FROM stock_movements");
    $stmt->execute();
    $movementsDeleted = $stmt->rowCount();

    // Then delete all products
    $stmt = $conn->prepare("DELETE FROM products");
    $stmt->execute();
    $productsDeleted = $stmt->rowCount();

    // Finally delete all suppliers
    $stmt = $conn->prepare("DELETE FROM suppliers");
    $stmt->execute();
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

function deleteAllStockMovements($conn)
{
  try {
    $stmt = $conn->prepare("DELETE FROM stock_movements");
    $stmt->execute();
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

function deleteEverything($conn)
{
  try {
    // Delete in proper order to maintain referential integrity
    $stmt = $conn->prepare("DELETE FROM stock_movements");
    $stmt->execute();
    $movementsDeleted = $stmt->rowCount();

    $stmt = $conn->prepare("DELETE FROM products");
    $stmt->execute();
    $productsDeleted = $stmt->rowCount();

    $stmt = $conn->prepare("DELETE FROM categories");
    $stmt->execute();
    $categoriesDeleted = $stmt->rowCount();

    $stmt = $conn->prepare("DELETE FROM suppliers");
    $stmt->execute();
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

    .stats-panel {
      background: #f8f9fa;
      padding: 20px;
      border-bottom: 1px solid #dee2e6;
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
  </style>
</head>

<body>
  <div class="container">
    <div class="header">
      <h1>🎛️ Inventory Data Generator</h1>
      <p>Generate sample data for your inventory management system</p>
    </div>

    <div class="stats-panel">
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

    <div class="main-content">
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
            <p style="color: rgba(255, 255, 255, 0.9);">⚠️ WARNING: This will delete ALL data from your inventory system!</p>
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
    // Load stats on page load
    document.addEventListener('DOMContentLoaded', function() {
      loadStats();
    });

    function loadStats() {
      fetch('', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
          },
          body: 'action=get_stats'
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            document.getElementById('categories-count').textContent = data.data.categories;
            document.getElementById('suppliers-count').textContent = data.data.suppliers;
            document.getElementById('products-count').textContent = data.data.products;
            document.getElementById('movements-count').textContent = data.data.movements;
          }
        })
        .catch(error => {
          console.error('Error loading stats:', error);
        });
    }

    function generateData(type) {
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
          body: `action=generate&type=${type}&count=${count}`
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
          body: `action=generate&type=complete&categories=${categories}&suppliers=${suppliers}&products=${products}&movements=${movements}`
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
      let confirmMessage = '';

      switch (type) {
        case 'products':
          confirmMessage = 'Are you sure you want to delete ALL products and their stock movements? This action cannot be undone!';
          break;
        case 'categories':
          confirmMessage = 'Are you sure you want to delete ALL categories, products, and stock movements? This action cannot be undone!';
          break;
        case 'suppliers':
          confirmMessage = 'Are you sure you want to delete ALL suppliers, products, and stock movements? This action cannot be undone!';
          break;
        case 'movements':
          confirmMessage = 'Are you sure you want to delete ALL stock movements? This action cannot be undone!';
          break;
        case 'everything':
          confirmMessage = '⚠️ DANGER ⚠️\n\nThis will delete EVERYTHING from your inventory system:\n- All categories\n- All suppliers\n- All products\n- All stock movements\n\nThis action CANNOT be undone!\n\nAre you absolutely sure?';
          break;
      }

      if (!confirm(confirmMessage)) {
        return;
      }

      // Double confirmation for delete everything
      if (type === 'everything') {
        if (!confirm('FINAL WARNING: You are about to delete ALL data. Type "DELETE" in the next prompt to confirm.')) {
          return;
        }
        const finalConfirm = prompt('Type "DELETE" to confirm deletion of all data:');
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
          body: `action=delete&type=${type}`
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