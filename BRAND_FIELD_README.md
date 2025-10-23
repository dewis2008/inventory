# Brand Field Addition - README

## Overview

This update adds a **Brand** input field to both the "New Product" and "Edit Product" forms. This feature aligns with WooCommerce's product structure, which includes brand information.

## Changes Made

### 1. Database Schema

- **New Column**: `brand` (VARCHAR(100), nullable)
- **Location**: Added to `products` table after `supplier_id`
- **Index**: Created `idx_brand` for improved search performance

### 2. Files Modified

#### Views

- **`app/Views/products/new.php`**: Added brand input field in the product creation form
- **`app/Views/products/edit.php`**: Added brand input field in the product edit form

#### Models

- **`app/Models/Product.php`**:
  - Updated `addProduct()` method to handle brand field
  - Updated `updateProduct()` method to handle brand field
  - Updated `createFromWooCommerce()` method to sync brand from WooCommerce
  - Updated `updateFromWooCommerce()` method to sync brand from WooCommerce

#### Controllers

- **`app/Controllers/ProductController.php`**:
  - Updated `validateProductInput()` method to sanitize and validate brand input

### 3. Migration Scripts Created

- **`scripts/add_brand_column.sql`**: SQL script to add brand column manually
- **`scripts/migrate_brand_column.php`**: PHP script to add brand column automatically

## Installation Instructions

### Option 1: Run PHP Migration Script (Recommended)

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/inventory/scripts
php migrate_brand_column.php
```

### Option 2: Run SQL Script Manually

1. Open phpMyAdmin or your MySQL client
2. Select your inventory database
3. Run the SQL script located at `scripts/add_brand_column.sql`

### Option 3: Run SQL Command Directly

```sql
ALTER TABLE products ADD COLUMN brand VARCHAR(100) DEFAULT NULL AFTER supplier_id;
CREATE INDEX idx_brand ON products(brand);
```

## Features

### Brand Input Field

- **Type**: Text input
- **Max Length**: 100 characters
- **Required**: No (optional field)
- **Location**: Below Category and Supplier fields in both new and edit forms
- **Placeholder**: "Enter brand name (optional)"

### WooCommerce Integration

The brand field is now included in WooCommerce synchronization:

- When importing products from WooCommerce, brand data will be stored
- When syncing products to WooCommerce, brand data will be sent
- Brand data is preserved during two-way sync operations

## Usage

### Creating a New Product

1. Navigate to **Products** → **Add New Product**
2. Fill in the required fields (Name, SKU, Category, Supplier, Price, Stock)
3. **Optional**: Enter the brand name in the "Brand" field
4. Complete the rest of the form
5. Click "Create Product"

### Editing an Existing Product

1. Navigate to **Products**
2. Click the edit icon on any product
3. **Optional**: Enter or update the brand name in the "Brand" field
4. Make any other changes needed
5. Click "Update Product"

## Database Structure

### Products Table Schema (Updated)

```sql
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    sku VARCHAR(16) NOT NULL UNIQUE,
    category_id INT,
    supplier_id INT,
    brand VARCHAR(100) DEFAULT NULL,  -- NEW FIELD
    price DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL,
    description TEXT,
    short_description VARCHAR(500),
    image VARCHAR(255),
    status ENUM('active', 'inactive') DEFAULT 'active',
    -- WooCommerce fields
    sale_price DECIMAL(10,2),
    sale_date_from DATE,
    sale_date_to DATE,
    low_stock_amount INT,
    product_type VARCHAR(20) DEFAULT 'simple',
    catalog_visibility VARCHAR(20) DEFAULT 'visible',
    featured TINYINT(1) DEFAULT 0,
    virtual TINYINT(1) DEFAULT 0,
    tax_status VARCHAR(20) DEFAULT 'taxable',
    tax_class VARCHAR(50),
    weight DECIMAL(10,2),
    length DECIMAL(10,2),
    width DECIMAL(10,2),
    height DECIMAL(10,2),
    shipping_class VARCHAR(50),
    purchase_note VARCHAR(500),
    tags TEXT,
    reviews_allowed TINYINT(1) DEFAULT 1,
    sold_individually TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_brand (brand)  -- NEW INDEX
);
```

## Validation

The brand field has the following validation rules:

- **Optional**: Not required for product creation/update
- **Max Length**: 100 characters
- **Characters**: Any characters allowed (including special characters)
- **Sanitization**: Trimmed of leading/trailing whitespace

## Backward Compatibility

This update is fully backward compatible:

- Existing products without brand data will continue to work
- The brand field defaults to `NULL` if not provided
- No existing functionality is affected
- Old products can be updated to include brand information

## Testing Checklist

After running the migration, test the following:

- [ ] Create a new product without brand (should work)
- [ ] Create a new product with brand (should save brand)
- [ ] Edit existing product and add brand (should update)
- [ ] Edit existing product and remove brand (should clear brand)
- [ ] View product details (brand should display if set)
- [ ] WooCommerce sync (brand should sync if WooCommerce API is configured)

## Troubleshooting

### Migration Fails

**Error**: "Column 'brand' already exists"
**Solution**: The column is already added. No action needed.

**Error**: "Table 'products' doesn't exist"
**Solution**: Ensure you're connected to the correct database.

### Brand Not Saving

**Check**:

1. Verify the database column was created: `SHOW COLUMNS FROM products LIKE 'brand';`
2. Check browser console for JavaScript errors
3. Verify form data is being submitted correctly

### Brand Not Displaying

**Check**:

1. Clear browser cache
2. Ensure the view files were updated correctly
3. Check if product has brand data: `SELECT id, name, brand FROM products WHERE id = ?;`

## Support

If you encounter any issues:

1. Check the database migration ran successfully
2. Verify all files were updated correctly
3. Check PHP error logs for any server-side errors
4. Check browser console for JavaScript errors

## Future Enhancements

Potential future improvements:

- Brand dropdown with pre-defined brands
- Brand management page (CRUD operations for brands)
- Brand filtering in product list
- Brand-based reporting
- Brand logo support
