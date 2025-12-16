<?php

/**
 * Script to create product attributes and variations tables
 * Run this script once to add support for variable products
 */

require_once __DIR__ . '/../config/database.php';

try {
  $db = SingleDatabaseManager::getInstance();
  $conn = $db->getMasterConnection();

  echo "Creating product attributes and variations tables...\n\n";

  // Create product_attributes table
  $sql = "CREATE TABLE IF NOT EXISTS product_attributes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    type VARCHAR(20) DEFAULT 'select',
    order_by VARCHAR(20) DEFAULT 'menu_order',
    has_archives TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_slug (slug),
    UNIQUE KEY unique_user_slug (user_id, slug)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

  $conn->exec($sql);
  echo "✓ Created product_attributes table\n";

  // Create product_attribute_terms table (values for each attribute)
  $sql = "CREATE TABLE IF NOT EXISTS product_attribute_terms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    attribute_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    description TEXT,
    order_index INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_attribute_id (attribute_id),
    INDEX idx_slug (slug),
    UNIQUE KEY unique_attribute_slug (attribute_id, slug),
    FOREIGN KEY (attribute_id) REFERENCES product_attributes(id) ON DELETE CASCADE
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

  $conn->exec($sql);
  echo "✓ Created product_attribute_terms table\n";

  // Create product_variation_attributes table (links products to their attributes)
  $sql = "CREATE TABLE IF NOT EXISTS product_variation_attributes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    attribute_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    position INT DEFAULT 0,
    is_visible TINYINT(1) DEFAULT 1,
    is_variation TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_product_id (product_id),
    INDEX idx_attribute_id (attribute_id),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (attribute_id) REFERENCES product_attributes(id) ON DELETE CASCADE
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

  $conn->exec($sql);
  echo "✓ Created product_variation_attributes table\n";

  // Create product_variations table (the actual product variations)
  $sql = "CREATE TABLE IF NOT EXISTS product_variations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parent_id INT NOT NULL,
    woocommerce_variation_id INT DEFAULT NULL,
    sku VARCHAR(100),
    price DECIMAL(10,2),
    regular_price DECIMAL(10,2),
    sale_price DECIMAL(10,2),
    sale_date_from DATE,
    sale_date_to DATE,
    stock_quantity INT DEFAULT 0,
    stock_status VARCHAR(20) DEFAULT 'instock',
    manage_stock TINYINT(1) DEFAULT 1,
    weight DECIMAL(10,2),
    length DECIMAL(10,2),
    width DECIMAL(10,2),
    height DECIMAL(10,2),
    image VARCHAR(255),
    description TEXT,
    enabled TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_parent_id (parent_id),
    INDEX idx_sku (sku),
    INDEX idx_woocommerce_variation_id (woocommerce_variation_id),
    FOREIGN KEY (parent_id) REFERENCES products(id) ON DELETE CASCADE
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

  $conn->exec($sql);
  echo "✓ Created product_variations table\n";

  // Create product_variation_attribute_values table (attribute values for each variation)
  $sql = "CREATE TABLE IF NOT EXISTS product_variation_attribute_values (
    id INT AUTO_INCREMENT PRIMARY KEY,
    variation_id INT NOT NULL,
    attribute_id INT NOT NULL,
    term_id INT DEFAULT NULL,
    value VARCHAR(200),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_variation_id (variation_id),
    INDEX idx_attribute_id (attribute_id),
    INDEX idx_term_id (term_id),
    FOREIGN KEY (variation_id) REFERENCES product_variations(id) ON DELETE CASCADE,
    FOREIGN KEY (attribute_id) REFERENCES product_attributes(id) ON DELETE CASCADE,
    FOREIGN KEY (term_id) REFERENCES product_attribute_terms(id) ON DELETE SET NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

  $conn->exec($sql);
  echo "✓ Created product_variation_attribute_values table\n";

  echo "\n✓ All tables created successfully!\n";
  echo "\nYou can now create variable products with attributes and variations.\n";
} catch (PDOException $e) {
  echo "✗ Error: " . $e->getMessage() . "\n";
  exit(1);
}
