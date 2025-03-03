<?php
// filename: create_dummy_data.php

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config/database.php';

function createDummyData($conn)
{
  try {
    // Create 10 categories
    $categories = [];
    $categoryNames = [
      'Electronics',
      'Computers',
      'Mobile Devices',
      'Accessories',
      'Networking',
      'Storage',
      'Gaming',
      'Audio',
      'Cameras',
      'Smart Home'
    ];

    foreach ($categoryNames as $name) {
      $sql = "INSERT INTO categories (name, description, status) 
                   VALUES (?, ?, 'active')";
      $stmt = $conn->prepare($sql);
      $description = "Quality $name products for your needs";
      $stmt->execute([$name, $description]);
      $categories[] = $conn->lastInsertId();
    }

    // Create 10 suppliers
    $suppliers = [];
    $supplierNames = [
      'Tech Solutions',
      'Global Gadgets',
      'Digital World',
      'Smart Systems',
      'Future Tech',
      'Innovation Hub',
      'Elite Electronics',
      'Prime Products',
      'Tech Zone',
      'Cyber Systems'
    ];

    foreach ($supplierNames as $name) {
      $sql = "INSERT INTO suppliers (name, email, phone, status) 
                   VALUES (?, ?, ?, 'active')";
      $stmt = $conn->prepare($sql);
      $email = strtolower(str_replace(' ', '', $name)) . '@example.com';
      $phone = '+1-' . rand(100, 999) . '-' . rand(100, 999) . '-' . rand(1000, 9999);
      $stmt->execute([$name, $email, $phone]);
      $suppliers[] = $conn->lastInsertId();
    }

    // Create 30 products
    $productNames = [
      'Premium Laptop',
      'Wireless Mouse',
      'Gaming Keyboard',
      'USB Hub',
      'Smart Speaker',
      'External SSD',
      'Webcam Pro',
      'Gaming Headset',
      'Bluetooth Earbuds',
      'Power Bank',
      'Mechanical Keyboard',
      '4K Monitor',
      'Graphics Card',
      'Wi-Fi Router',
      'Tablet Pro',
      'Smartphone X',
      'Desktop PC',
      'Noise-Cancelling Headphones',
      'Wireless Charger',
      'Portable Projector',
      'Network Switch',
      'USB Flash Drive',
      'Smart Watch',
      'HDMI Cable',
      'Security Camera',
      'Surround Sound System',
      'LED Monitor',
      'Laser Printer',
      'Digital Camera',
      'VR Headset'
    ];

    foreach ($productNames as $name) {
      $sql = "INSERT INTO products (name, sku, description, price, 
                    category_id, supplier_id, stock, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'active')";

      $stmt = $conn->prepare($sql);
      $sku = 'SKU' . rand(10000, 99999);
      $description = "High-quality $name with premium features";
      $price = rand(50, 1000) + 0.99;
      $categoryId = $categories[array_rand($categories)];
      $supplierId = $suppliers[array_rand($suppliers)];
      $stock = rand(10, 100);

      $stmt->execute([
        $name,
        $sku,
        $description,
        $price,
        $categoryId,
        $supplierId,
        $stock
      ]);
    }

    echo "Successfully created dummy data!\n";
    echo "- 10 categories\n";
    echo "- 10 suppliers\n";
    echo "- 30 products\n";
  } catch (PDOException $e) {
    echo "Error creating dummy data: " . $e->getMessage() . "\n";
  }
}

// Get database connection
$conn = getConnection();

// Create the dummy data
createDummyData($conn);
