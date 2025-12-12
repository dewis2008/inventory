-- Migration: Add gallery_images column to products table
-- Date: 2025-12-12
-- Description: Add support for product image galleries for WooCommerce sync

-- Add gallery_images column to products table
ALTER TABLE products ADD COLUMN IF NOT EXISTS gallery_images TEXT NULL
COMMENT 'JSON array of gallery image paths' AFTER image;

-- Update any existing products to have NULL gallery_images
UPDATE products SET gallery_images = NULL WHERE gallery_images IS NULL;
