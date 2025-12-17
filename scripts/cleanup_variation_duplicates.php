<?php

/**
 * Cleanup Script: Remove Duplicate Variation Products
 * 
 * This script removes products that were incorrectly imported as separate products
 * when they should have been synced as variations only.
 * 
 * A product is considered a duplicate variation if:
 * 1. It has a parent_id in WooCommerce (stored in product_type or via SKU pattern)
 * 2. It already exists in the product_variations table
 * 
 * Run this once to clean up duplicates created before the webhook fix.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Models/Product.php';
require_once __DIR__ . '/../app/Models/ProductAttribute.php';

use App\Models\Product;
use App\Models\ProductAttribute;

$conn = getMasterConnection();
$productModel = new Product($conn);
$attributeModel = new ProductAttribute($conn);

echo "=== Cleaning Up Duplicate Variation Products ===\n\n";

try {
  // Find products that have matching variations in product_variations table
  $sql = "SELECT p.id, p.user_id, p.sku, p.name, p.woocommerce_product_id, pv.id as variation_id, pv.parent_id
            FROM products p
            INNER JOIN product_variations pv ON p.sku = pv.sku
            WHERE p.sku IS NOT NULL 
            AND p.sku != ''
            AND pv.sku IS NOT NULL
            AND pv.sku != ''";

  $stmt = $conn->prepare($sql);
  $stmt->execute();
  $duplicates = $stmt->fetchAll(PDO::FETCH_ASSOC);

  $count = count($duplicates);
  echo "Found {$count} duplicate variation product(s) that need to be removed.\n\n";

  if ($count === 0) {
    echo "No duplicates found. Your database is clean!\n";
    exit(0);
  }

  echo "The following products will be deleted:\n";
  echo str_repeat("-", 80) . "\n";
  printf("%-10s %-30s %-20s %-20s\n", "User ID", "Product Name", "SKU", "Product ID");
  echo str_repeat("-", 80) . "\n";

  foreach ($duplicates as $duplicate) {
    printf(
      "%-10s %-30s %-20s %-20s\n",
      $duplicate['user_id'],
      substr($duplicate['name'], 0, 28),
      $duplicate['sku'],
      $duplicate['id']
    );
  }

  echo str_repeat("-", 80) . "\n\n";

  // Ask for confirmation
  echo "Do you want to delete these duplicate products? (yes/no): ";
  $handle = fopen("php://stdin", "r");
  $line = fgets($handle);
  $confirmation = trim(strtolower($line));
  fclose($handle);

  if ($confirmation !== 'yes' && $confirmation !== 'y') {
    echo "\nOperation cancelled.\n";
    exit(0);
  }

  echo "\nDeleting duplicate products...\n";

  $deletedCount = 0;
  $failedCount = 0;

  foreach ($duplicates as $duplicate) {
    try {
      $result = $productModel->deleteProduct($duplicate['user_id'], $duplicate['id']);

      if ($result['success']) {
        echo "✓ Deleted: {$duplicate['name']} (ID: {$duplicate['id']}, SKU: {$duplicate['sku']})\n";
        $deletedCount++;
      } else {
        echo "✗ Failed to delete: {$duplicate['name']} (ID: {$duplicate['id']}) - {$result['message']}\n";
        $failedCount++;
      }
    } catch (Exception $e) {
      echo "✗ Error deleting product ID {$duplicate['id']}: " . $e->getMessage() . "\n";
      $failedCount++;
    }
  }

  echo "\n" . str_repeat("=", 80) . "\n";
  echo "Cleanup Complete!\n";
  echo "Successfully deleted: {$deletedCount}\n";
  echo "Failed to delete: {$failedCount}\n";
  echo str_repeat("=", 80) . "\n";
} catch (Exception $e) {
  echo "ERROR: " . $e->getMessage() . "\n";
  exit(1);
}
