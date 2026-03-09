<?php

namespace App\Models;

use PDO;
use Exception;

/**
 * ProductAttribute Model
 * Handles product attributes, terms, and variations for variable products
 */
class ProductAttribute
{
  private $conn;

  public function __construct($conn)
  {
    $this->conn = $conn;
  }

  /**
   * Create a new attribute
   */
  public function createAttribute($userId, $data)
  {
    $sql = "INSERT INTO product_attributes (user_id, name, slug, type, order_by, has_archives) 
            VALUES (?, ?, ?, ?, ?, ?)";

    $slug = $this->generateSlug($data['name']);

    $stmt = $this->conn->prepare($sql);
    $stmt->execute([
      $userId,
      $data['name'],
      $slug,
      $data['type'] ?? 'select',
      $data['order_by'] ?? 'menu_order',
      $data['has_archives'] ?? 0
    ]);

    return $this->conn->lastInsertId();
  }

  /**
   * Create attribute terms (values)
   */
  public function createAttributeTerms($attributeId, $values)
  {
    if (empty($values)) {
      return [];
    }

    $termIds = [];
    $order = 0;

    foreach ($values as $value) {
      // Trim the value to remove extra whitespace but preserve case
      $trimmedValue = trim($value);
      $slug = $this->generateSlug($trimmedValue);

      // Log for debugging
      error_log("Creating/updating attribute term - Original: '$value', Trimmed: '$trimmedValue', Slug: '$slug'");

      // Check if a term with this slug already exists for this attribute
      $selectSql = "SELECT pat.id, pat.name FROM product_attribute_terms pat
                    JOIN product_attributes pa ON pat.attribute_id = pa.id
                    WHERE pat.attribute_id = ? AND pat.slug = ? AND pa.user_id = (SELECT user_id FROM product_attributes WHERE id = ?)";
      $selectStmt = $this->conn->prepare($selectSql);
      $selectStmt->execute([$attributeId, $slug, $attributeId]);
      $existingTerm = $selectStmt->fetch(PDO::FETCH_ASSOC);

      if ($existingTerm) {
        // Term exists - update the name if it's different (to preserve case changes)
        if ($existingTerm['name'] !== $trimmedValue) {
          error_log("Updating existing term ID {$existingTerm['id']} name from '{$existingTerm['name']}' to '$trimmedValue'");
          $updateSql = "UPDATE product_attribute_terms pat
                        JOIN product_attributes pa ON pat.attribute_id = pa.id
                        SET pat.name = ?, pat.order_index = ?
                        WHERE pat.id = ?
                        AND pa.user_id = (SELECT user_id FROM product_attributes WHERE id = ?)";
          $updateStmt = $this->conn->prepare($updateSql);
          $updateStmt->execute([$trimmedValue, $order, $existingTerm['id'], $attributeId]);
        }
        $termIds[] = $existingTerm['id'];
      } else {
        // Term doesn't exist - create new one
        $insertSql = "INSERT INTO product_attribute_terms (attribute_id, name, slug, description, order_index)
                      VALUES (?, ?, ?, ?, ?)";
        $insertStmt = $this->conn->prepare($insertSql);
        $insertStmt->execute([
          $attributeId,
          $trimmedValue,  // Use trimmed value to preserve original case
          $slug,
          '',
          $order
        ]);
        $lastId = $this->conn->lastInsertId();
        if ($lastId > 0) {
          $termIds[] = $lastId;
        }
      }

      $order++;
    }

    return $termIds;
  }

  /**
   * Link attribute to product
   */
  public function linkAttributeToProduct($productId, $attributeId, $data)
  {
    $sql = "INSERT INTO product_variation_attributes 
            (product_id, attribute_id, name, position, is_visible, is_variation) 
            VALUES (?, ?, ?, ?, ?, ?)";

    $stmt = $this->conn->prepare($sql);
    $stmt->execute([
      $productId,
      $attributeId,
      $data['name'],
      $data['position'] ?? 0,
      $data['is_visible'] ?? 1,
      $data['is_variation'] ?? 0
    ]);

    return $this->conn->lastInsertId();
  }

  /**
   * Link specific terms to a product-attribute relationship
   */
  public function linkTermsToProductAttribute($productAttributeId, $termIds)
  {
    if (empty($termIds) || !is_array($termIds)) {
      return;
    }

    $sql = "INSERT IGNORE INTO product_attribute_values (product_attribute_id, term_id) VALUES (?, ?)";
    $stmt = $this->conn->prepare($sql);

    foreach ($termIds as $termId) {
      $stmt->execute([$productAttributeId, $termId]);
    }
  }

  /**
   * Create product variation
   */
  public function createVariation($parentId, $data)
  {
    // Helper to convert empty strings to null for numeric fields
    $toNumericOrNull = function ($value) {
      return ($value === '' || $value === null) ? null : $value;
    };

    $sql = "INSERT INTO product_variations
            (parent_id, woocommerce_variation_id, sku, regular_price, sale_price,
             sale_date_from, sale_date_to, stock_quantity, stock_status, manage_stock, backorders,
             low_stock_amount, enable_low_stock_alert,
             weight, length, width, height, shipping_class, tax_class, image, description, enabled)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $this->conn->prepare($sql);
    $stmt->execute([
      $parentId,
      $data['woocommerce_variation_id'] ?? null,
      $data['sku'] ?? null,
      $toNumericOrNull($data['regular_price'] ?? null),
      $toNumericOrNull($data['sale_price'] ?? null),
      $data['sale_date_from'] ?? null,
      $data['sale_date_to'] ?? null,
      $data['stock_quantity'] ?? 0,
      $data['stock_status'] ?? 'instock',
      $data['manage_stock'] ?? 1,
      $data['backorders'] ?? 'no',
      $data['low_stock_amount'] ?? null,
      $data['enable_low_stock_alert'] ?? 0,
      $toNumericOrNull($data['weight'] ?? null),
      $toNumericOrNull($data['length'] ?? null),
      $toNumericOrNull($data['width'] ?? null),
      $toNumericOrNull($data['height'] ?? null),
      $data['shipping_class'] ?? null,
      $data['tax_class'] ?? null,
      $data['image'] ?? null,
      $data['description'] ?? null,
      $data['enabled'] ?? 1
    ]);

    return $this->conn->lastInsertId();
  }

  /**
   * Set variation attribute values
   */
  public function setVariationAttributes($variationId, $attributes)
  {
    if (empty($attributes)) {
      return;
    }

    // Delete existing attributes for this variation with user_id security check
    $sql = "DELETE pvav FROM product_variation_attribute_values pvav
            INNER JOIN product_variations pv ON pvav.variation_id = pv.id
            INNER JOIN products p ON pv.parent_id = p.id
            WHERE pvav.variation_id = ?
            AND p.user_id = (
              SELECT user_id FROM products
              WHERE id = (SELECT parent_id FROM product_variations WHERE id = ?)
            )";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$variationId, $variationId]);

    // Insert new attributes
    $sql = "INSERT INTO product_variation_attribute_values
            (variation_id, attribute_id, term_id, value)
            VALUES (?, ?, ?, ?)";

    $stmt = $this->conn->prepare($sql);

    foreach ($attributes as $attributeId => $value) {
      $stmt->execute([
        $variationId,
        $attributeId,
        null, // term_id can be null if using custom value
        $value
      ]);
    }
  }

  /**
   * Get all attributes for a user
   */
  public function getUserAttributes($userId)
  {
    $sql = "SELECT * FROM product_attributes WHERE user_id = ? ORDER BY name";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  /**
   * Get attribute by ID
   */
  public function getAttributeById($attributeId, $userId = null)
  {
    if ($userId !== null) {
      $sql = "SELECT * FROM product_attributes WHERE id = ? AND user_id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$attributeId, $userId]);
    } else {
      $sql = "SELECT * FROM product_attributes WHERE id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$attributeId]);
    }
    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  /**
   * Get attribute terms
   */
  public function getAttributeTerms($attributeId)
  {
    $sql = "SELECT pat.* FROM product_attribute_terms pat
            JOIN product_attributes pa ON pat.attribute_id = pa.id
            WHERE pat.attribute_id = ? AND pa.user_id = (SELECT user_id FROM product_attributes WHERE id = ?)
            ORDER BY pat.order_index, pat.name";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$attributeId, $attributeId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  /**
   * Get product attributes
   */
  public function getProductAttributes($productId, $userId = null)
  {
    // If userId is provided, use it for filtering; otherwise rely on join
    if ($userId !== null) {
      $sql = "SELECT pva.*, pa.name as attribute_name, pa.slug 
              FROM product_variation_attributes pva
              JOIN product_attributes pa ON pva.attribute_id = pa.id
              JOIN products p ON pva.product_id = p.id
              WHERE pva.product_id = ? AND p.user_id = ? AND pa.user_id = ?
              ORDER BY pva.position";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$productId, $userId, $userId]);
    } else {
      $sql = "SELECT pva.*, pa.name as attribute_name, pa.slug 
              FROM product_variation_attributes pva
              JOIN product_attributes pa ON pva.attribute_id = pa.id
              JOIN products p ON pva.product_id = p.id
              WHERE pva.product_id = ? AND p.user_id = pa.user_id
              ORDER BY pva.position";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$productId]);
    }

    $attributes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get only the selected terms for each product-attribute link
    foreach ($attributes as &$attr) {
      $attr['terms'] = $this->getSelectedTermsForProductAttribute($attr['id']);
    }

    return $attributes;
  }

  /**
   * Get only the terms selected for a specific product-attribute link
   */
  private function getSelectedTermsForProductAttribute($productAttributeId)
  {
    $sql = "SELECT pat.* 
            FROM product_attribute_terms pat
            JOIN product_attribute_values pav ON pat.id = pav.term_id
            JOIN product_variation_attributes pva ON pav.product_attribute_id = pva.id
            JOIN product_attributes pa ON pat.attribute_id = pa.id
            JOIN products p ON pva.product_id = p.id
            WHERE pav.product_attribute_id = ? AND p.user_id = pa.user_id";

    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$productAttributeId]);
    return $stmt->fetchAll(\PDO::FETCH_ASSOC);
  }

  /**
   * Get variation attribute values
   */
  public function getVariationAttributes($variationId)
  {
    $sql = "SELECT pvav.*, pa.name as attribute_name, pa.slug,
                   pat.name as term_name
            FROM product_variation_attribute_values pvav
            JOIN product_attributes pa ON pvav.attribute_id = pa.id
            JOIN product_variations pv ON pvav.variation_id = pv.id
            JOIN products p ON pv.parent_id = p.id
            LEFT JOIN product_attribute_terms pat ON pvav.term_id = pat.id
            WHERE pvav.variation_id = ? AND pa.user_id = p.user_id";

    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$variationId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  /**
   * Update variation
   */
  public function updateVariation($variationId, $data)
  {
    // Helper to convert empty strings to null for numeric fields
    $toNumericOrNull = function ($value) {
      return ($value === '' || $value === null) ? null : $value;
    };

    // Get the parent product ID and user_id first with user_id security check
    $parentSql = "SELECT pv.parent_id, p.user_id
                  FROM product_variations pv
                  JOIN products p ON pv.parent_id = p.id
                  WHERE pv.id = ?
                  AND p.user_id IS NOT NULL";
    $parentStmt = $this->conn->prepare($parentSql);
    $parentStmt->execute([$variationId]);
    $parentResult = $parentStmt->fetch(PDO::FETCH_ASSOC);
    $parentId = $parentResult['parent_id'] ?? null;
    $userId = $parentResult['user_id'] ?? null;

    $sql = "UPDATE product_variations pv
            JOIN products p ON pv.parent_id = p.id
            SET pv.sku = ?, pv.regular_price = ?, pv.sale_price = ?,
            pv.sale_date_from = ?, pv.sale_date_to = ?,
            pv.stock_quantity = ?, pv.stock_status = ?, pv.manage_stock = ?, pv.backorders = ?,
            pv.low_stock_amount = ?, pv.enable_low_stock_alert = ?,
            pv.weight = ?, pv.length = ?, pv.width = ?, pv.height = ?, pv.shipping_class = ?, pv.tax_class = ?,
            pv.image = ?, pv.description = ?, pv.enabled = ?
            WHERE pv.id = ?
            AND p.user_id = (SELECT user_id FROM products WHERE id = pv.parent_id)";

    $stmt = $this->conn->prepare($sql);
    $result = $stmt->execute([
      $data['sku'] ?? null,
      $toNumericOrNull($data['regular_price'] ?? null),
      $toNumericOrNull($data['sale_price'] ?? null),
      $data['sale_date_from'] ?? null,
      $data['sale_date_to'] ?? null,
      $data['stock_quantity'] ?? 0,
      $data['stock_status'] ?? 'instock',
      $data['manage_stock'] ?? 1,
      $data['backorders'] ?? 'no',
      $data['low_stock_amount'] ?? null,
      $data['enable_low_stock_alert'] ?? 0,
      $toNumericOrNull($data['weight'] ?? null),
      $toNumericOrNull($data['length'] ?? null),
      $toNumericOrNull($data['width'] ?? null),
      $toNumericOrNull($data['height'] ?? null),
      $data['shipping_class'] ?? null,
      $data['tax_class'] ?? null,
      !empty($data['image']) ? $data['image'] : null,
      $data['description'] ?? null,
      $data['enabled'] ?? 1,
      $variationId
    ]);

    // Update parent product stock from all variations if stock was changed
    if ($result && $parentId && $userId && isset($data['stock_quantity'])) {
      // We already have user_id from the earlier query
      $productModel = new Product($this->conn);
      $productModel->updateParentStockFromVariations($userId, $parentId);
    }

    return $result;
  }

  /**
   * Delete product variations
   */
  public function deleteProductVariations($productId)
  {
    // First, get all variations to delete their images
    $selectSql = "SELECT pv.image FROM product_variations pv
                  INNER JOIN products p ON pv.parent_id = p.id
                  WHERE pv.parent_id = ? AND p.user_id = (SELECT user_id FROM products WHERE id = ?)";
    $selectStmt = $this->conn->prepare($selectSql);
    $selectStmt->execute([$productId, $productId]);
    $variations = $selectStmt->fetchAll(PDO::FETCH_ASSOC);

    // Delete variation images from filesystem
    if (!empty($variations)) {
      $imageUploader = new \App\Helpers\ImageUploader('products');
      foreach ($variations as $variation) {
        if (!empty($variation['image'])) {
          $imageUploader->delete($variation['image']);
        }
      }
    }

    // Now delete the variation records
    $sql = "DELETE pv FROM product_variations pv
            INNER JOIN products p ON pv.parent_id = p.id
            WHERE pv.parent_id = ? AND p.user_id = (SELECT user_id FROM products WHERE id = ?)";
    $stmt = $this->conn->prepare($sql);
    return $stmt->execute([$productId, $productId]);
  }

  /**
   * Delete product attributes
   */
  public function deleteProductAttributes($productId)
  {
    $sql = "DELETE pva FROM product_variation_attributes pva 
            INNER JOIN products p ON pva.product_id = p.id 
            WHERE pva.product_id = ? AND p.user_id = (SELECT user_id FROM products WHERE id = ?)";
    $stmt = $this->conn->prepare($sql);
    return $stmt->execute([$productId, $productId]);
  }

  /**
   * Get attribute by name and user
   */
  public function getAttributeByName($userId, $name)
  {
    $sql = "SELECT * FROM product_attributes WHERE user_id = ? AND name = ?";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$userId, $name]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  /**
   * Get or create attribute
   */
  public function getOrCreateAttribute($userId, $name)
  {
    $attribute = $this->getAttributeByName($userId, $name);

    if (!$attribute) {
      $attributeId = $this->createAttribute($userId, ['name' => $name]);
      $attribute = $this->getAttributeById($attributeId, $userId);
    }

    return $attribute;
  }

  /**
   * Generate slug from name
   */
  private function generateSlug($name)
  {
    $slug = strtolower(trim($name));
    $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    return trim($slug, '-');
  }

  /**
   * Get variation by ID
   */
  public function getVariationById($variationId, $userId = null)
  {
    $sql = "SELECT pv.* FROM product_variations pv
            JOIN products p ON pv.parent_id = p.id
            WHERE pv.id = ?";

    $params = [$variationId];

    // Add user_id filter if provided (for security)
    if ($userId !== null) {
      $sql .= " AND p.user_id = ?";
      $params[] = $userId;
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);
    $variation = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($variation) {
      $variation['attributes'] = $this->getVariationAttributes($variationId);
    }

    return $variation;
  }

  /**
   * Delete variation
   */
  public function deleteVariation($variationId)
  {
    $sql = "DELETE FROM product_variations WHERE id = ?";
    $stmt = $this->conn->prepare($sql);
    return $stmt->execute([$variationId]);
  }

  /**
   * Get all variations for a product
   */
  public function getProductVariations($productId)
  {
    $sql = "SELECT pv.* FROM product_variations pv
            JOIN products p ON pv.parent_id = p.id
            WHERE pv.parent_id = ? AND p.user_id = (SELECT user_id FROM products WHERE id = ?)
            ORDER BY pv.id";

    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$productId, $productId]);
    $variations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get attributes for each variation
    foreach ($variations as &$variation) {
      $variation['attributes'] = $this->getVariationAttributes($variation['id']);
    }

    return $variations;
  }

  /**
   * Batch fetch variations for multiple products
   * Solves N+1 query problem by fetching all variations in one query
   *
   * @param array $productIds Array of product IDs
   * @param int $userId User ID for security filtering
   * @return array Associative array with product_id as key and variations array as value
   */
  public function getBatchProductVariations($productIds, $userId)
  {
    if (empty($productIds)) {
      return [];
    }

    try {
      // Build IN clause
      $placeholders = str_repeat('?,', count($productIds) - 1) . '?';

      $sql = "SELECT pv.*, pv.parent_id as product_id
              FROM product_variations pv
              INNER JOIN products p ON pv.parent_id = p.id
              WHERE pv.parent_id IN ($placeholders)
                AND p.user_id = ?
              ORDER BY pv.parent_id, pv.id";

      $params = array_merge($productIds, [$userId]);
      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);
      $allVariations = $stmt->fetchAll(PDO::FETCH_ASSOC);

      // Batch fetch attributes for all variations
      $variationIds = array_column($allVariations, 'id');
      $variationAttributes = [];

      if (!empty($variationIds)) {
        $attrPlaceholders = str_repeat('?,', count($variationIds) - 1) . '?';
        $attrSql = "SELECT pvav.variation_id, pvav.attribute_id, pvav.value, pa.name as attribute_name
                    FROM product_variation_attribute_values pvav
                    JOIN product_attributes pa ON pvav.attribute_id = pa.id
                    JOIN product_variations pv ON pvav.variation_id = pv.id
                    JOIN products p ON pv.parent_id = p.id
                    WHERE pvav.variation_id IN ($attrPlaceholders)
                      AND p.user_id = ?";

        $attrParams = array_merge($variationIds, [$userId]);
        $attrStmt = $this->conn->prepare($attrSql);
        $attrStmt->execute($attrParams);
        $attributes = $attrStmt->fetchAll(PDO::FETCH_ASSOC);

        // Group attributes by variation ID
        foreach ($attributes as $attr) {
          $variationAttributes[$attr['variation_id']][] = $attr;
        }
      }

      // Group variations by product ID and add attributes
      $productVariations = [];
      foreach ($allVariations as $variation) {
        $productId = $variation['product_id'];
        $variationId = $variation['id'];

        // Add attributes to this variation
        $variation['attributes'] = $variationAttributes[$variationId] ?? [];

        if (!isset($productVariations[$productId])) {
          $productVariations[$productId] = [];
        }
        $productVariations[$productId][] = $variation;
      }

      // Fill in empty arrays for products without variations
      foreach ($productIds as $productId) {
        if (!isset($productVariations[$productId])) {
          $productVariations[$productId] = [];
        }
      }

      return $productVariations;
    } catch (Exception $e) {
      error_log("Error fetching batch product variations: " . $e->getMessage());
      return array_fill_keys($productIds, []);
    }
  }

  /**
   * Batch fetch variation info for multiple products
   * Solves N+1 query problem
   *
   * @param array $products Array of products with 'id' and 'sku' keys
   * @param int $userId User ID
   * @return array Associative array with product_id as key and variation info as value
   */
  public function getBatchVariationInfo($products, $userId)
  {
    if (empty($products)) {
      return [];
    }

    try {
      $productIds = array_column($products, 'id');
      $skus = array_column($products, 'sku');

      // Build query to find all variation info in one go
      $placeholders = str_repeat('?,', count($productIds) - 1) . '?';

      $sql = "SELECT
                pv.id as variation_id,
                pv.parent_id as parent_product_id,
                pv.sku as variation_sku,
                p.id as product_id,
                p.sku as product_sku,
                'is_variation' as type
              FROM product_variations pv
              JOIN products p ON p.sku = pv.sku
              WHERE p.id IN ($placeholders) AND p.user_id = ?

              UNION

              SELECT
                NULL as variation_id,
                p.id as parent_product_id,
                NULL as variation_sku,
                p.id as product_id,
                p.sku as product_sku,
                'is_parent' as type
              FROM products p
              WHERE p.id IN ($placeholders)
                AND p.user_id = ?
                AND p.product_type = 'variable'";

      $params = array_merge($productIds, [$userId], $productIds, [$userId]);
      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);
      $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

      // Map results to product IDs
      $variationInfo = [];
      foreach ($results as $row) {
        $productId = $row['product_id'];

        if ($row['type'] === 'is_variation') {
          $variationInfo[$productId] = [
            'parent_product_id' => $row['parent_product_id'],
            'variation_id' => $row['variation_id'],
            'is_variation' => true
          ];
        } elseif ($row['type'] === 'is_parent') {
          // Only set if not already set as variation
          if (!isset($variationInfo[$productId])) {
            $variationInfo[$productId] = [
              'is_parent' => true
            ];
          }
        }
      }

      return $variationInfo;
    } catch (Exception $e) {
      error_log("Error fetching batch variation info: " . $e->getMessage());
      return [];
    }
  }

  /**
   * Get variation by WooCommerce variation ID
   */
  public function getVariationByWooCommerceId($woocommerceVariationId, $parentId = null)
  {
    if ($parentId !== null) {
      $sql = "SELECT pv.* FROM product_variations pv
              JOIN products p ON pv.parent_id = p.id
              WHERE pv.woocommerce_variation_id = ? AND pv.parent_id = ?
              AND p.user_id = (SELECT user_id FROM products WHERE id = ?)";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$woocommerceVariationId, $parentId, $parentId]);
    } else {
      $sql = "SELECT * FROM product_variations WHERE woocommerce_variation_id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$woocommerceVariationId]);
    }

    $variation = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($variation) {
      $variation['attributes'] = $this->getVariationAttributes($variation['id']);
    }

    return $variation;
  }

  /**
   * Delete variation by WooCommerce variation ID
   */
  public function deleteVariationByWooCommerceId($woocommerceVariationId, $userId)
  {
    // First find the variation
    $variation = $this->getVariationByWooCommerceId($woocommerceVariationId);

    if (!$variation) {
      return false;
    }

    // Verify user ownership through parent product
    $sql = "SELECT p.user_id FROM products p
            JOIN product_variations pv ON p.id = pv.parent_id
            WHERE pv.id = ?";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$variation['id']]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$result || $result['user_id'] != $userId) {
      error_log("User $userId does not own variation with WooCommerce ID: $woocommerceVariationId");
      return false;
    }

    // Delete the variation
    return $this->deleteVariation($variation['id']);
  }

  /**
   * Remove duplicate variations for a product
   * Keeps the oldest variation when duplicates are found based on matching attributes
   */
  public function removeDuplicateVariations($productId, $userId)
  {
    // Get all variations for this product
    $variations = $this->getProductVariations($productId);

    if (count($variations) <= 1) {
      return ['removed' => 0, 'message' => 'No duplicates found'];
    }

    $seen = [];
    $toDelete = [];

    foreach ($variations as $variation) {
      // Create a signature based on attributes
      $attributes = $variation['attributes'] ?? [];
      $signature = [];

      foreach ($attributes as $attr) {
        $signature[] = ($attr['attribute_name'] ?? '') . ':' . ($attr['value'] ?? $attr['term_name'] ?? '');
      }

      sort($signature);
      $key = implode('|', $signature);

      if (isset($seen[$key])) {
        // This is a duplicate - mark for deletion
        $toDelete[] = $variation['id'];
        error_log("Duplicate variation found for product $productId: variation ID " . $variation['id'] . " (signature: $key)");
      } else {
        // First time seeing this combination - keep it
        $seen[$key] = $variation['id'];
      }
    }

    // Delete duplicates
    $deletedCount = 0;
    foreach ($toDelete as $variationId) {
      if ($this->deleteVariation($variationId)) {
        $deletedCount++;
      }
    }

    if ($deletedCount > 0) {
      error_log("Removed $deletedCount duplicate variations for product $productId");
    }

    return [
      'removed' => $deletedCount,
      'message' => $deletedCount > 0 ? "Removed $deletedCount duplicate variation(s)" : 'No duplicates found'
    ];
  }

  /**
   * Get or create attribute term by name
   */
  public function getOrCreateAttributeTerm($attributeId, $termName, $userId = null)
  {
    $slug = $this->generateSlug($termName);

    if ($userId !== null) {
      $sql = "SELECT pat.* FROM product_attribute_terms pat
              JOIN product_attributes pa ON pat.attribute_id = pa.id
              WHERE pat.attribute_id = ? AND pat.slug = ? AND pa.user_id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$attributeId, $slug, $userId]);
    } else {
      $sql = "SELECT pat.* FROM product_attribute_terms pat
              JOIN product_attributes pa ON pat.attribute_id = pa.id
              WHERE pat.attribute_id = ? AND pat.slug = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$attributeId, $slug]);
    }
    $term = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$term) {
      $termIds = $this->createAttributeTerms($attributeId, [$termName]);
      if (!empty($termIds)) {
        $sql = "SELECT * FROM product_attribute_terms WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$termIds[0]]);
        $term = $stmt->fetch(PDO::FETCH_ASSOC);
      }
    }

    return $term;
  }

  /**
   * Update variation attributes (replacement method that uses term_id correctly)
   */
  public function updateVariationAttributes($variationId, $attributes)
  {
    if (empty($attributes)) {
      return;
    }

    // Delete existing attributes for this variation with user_id security check
    $sql = "DELETE pvav FROM product_variation_attribute_values pvav
            INNER JOIN product_variations pv ON pvav.variation_id = pv.id
            INNER JOIN products p ON pv.parent_id = p.id
            WHERE pvav.variation_id = ?
            AND p.user_id = (
              SELECT user_id FROM products
              WHERE id = (SELECT parent_id FROM product_variations WHERE id = ?)
            )";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$variationId, $variationId]);

    // Insert new attributes
    $sql = "INSERT INTO product_variation_attribute_values
            (variation_id, attribute_id, term_id, value)
            VALUES (?, ?, ?, ?)";

    $stmt = $this->conn->prepare($sql);

    foreach ($attributes as $attribute) {
      $stmt->execute([
        $variationId,
        $attribute['attribute_id'] ?? null,
        $attribute['term_id'] ?? null,
        $attribute['value'] ?? null
      ]);
    }
  }

  /**
   * Check if a product (by ID or SKU) corresponds to a variation
   * Returns the variation data and parent product info if found
   */
  public function getVariationInfoByProduct($productId = null, $sku = null, $userId = null)
  {
    if (!$productId && !$sku) {
      return null;
    }

    if (!$userId) {
      return null; // userId is required for security
    }

    // First, check if there's a variation with matching SKU
    if ($sku) {
      $sql = "SELECT pv.*, p.id as parent_product_id, p.name as parent_name, p.user_id
              FROM product_variations pv
              JOIN products p ON pv.parent_id = p.id
              WHERE pv.sku = ? AND p.user_id = ?";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$sku, $userId]);

      $variation = $stmt->fetch(PDO::FETCH_ASSOC);
      if ($variation) {
        $variation['attributes'] = $this->getVariationAttributes($variation['id']);
        return $variation;
      }
    }

    // If productId is provided, check if it's the parent of any variations
    // This is less common but handles edge cases
    if ($productId) {
      $sql = "SELECT COUNT(*) 
              FROM product_variations pv
              JOIN products p ON pv.parent_id = p.id
              WHERE pv.parent_id = ? AND p.user_id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$productId, $userId]);
      $hasVariations = $stmt->fetchColumn() > 0;

      if ($hasVariations) {
        return ['is_parent' => true, 'product_id' => $productId];
      }
    }

    return null;
  }

  /**
   * Classify a batch of products as 'parent', 'child', or 'standalone' in a single query.
   *
   * Returns [ productId => 'parent'|'child'|'standalone', ... ] for all supplied product IDs.
   *
   * 'parent'     – product has variation rows under it (variable product, should be synced)
   * 'child'      – product's SKU exists as a variation row (should NOT be synced separately)
   * 'standalone' – neither
   */
  public function getBatchVariationStatus(array $productIds, int $userId): array
  {
    if (empty($productIds)) {
      return [];
    }

    $status = array_fill_keys($productIds, 'standalone');

    $placeholders = implode(',', array_fill(0, count($productIds), '?'));

    // 1. Find all product IDs that are parents (have at least one variation row)
    $parentSql = "SELECT DISTINCT pv.parent_id
                  FROM product_variations pv
                  JOIN products p ON pv.parent_id = p.id
                  WHERE pv.parent_id IN ($placeholders) AND p.user_id = ?";
    $stmt = $this->conn->prepare($parentSql);
    $stmt->execute(array_merge($productIds, [$userId]));
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $parentId) {
      if (isset($status[(int)$parentId])) {
        $status[(int)$parentId] = 'parent';
      }
    }

    // 2. Find all product IDs whose SKU matches a variation row (they are variation children)
    $childSql = "SELECT p.id
                 FROM products p
                 JOIN product_variations pv ON pv.sku = p.sku
                 WHERE p.id IN ($placeholders) AND p.user_id = ?";
    $stmt = $this->conn->prepare($childSql);
    $stmt->execute(array_merge($productIds, [$userId]));
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $childId) {
      // Don't overwrite 'parent' — a product can have its own SKU as a variation only if mis-configured
      if (isset($status[(int)$childId]) && $status[(int)$childId] === 'standalone') {
        $status[(int)$childId] = 'child';
      }
    }

    return $status;
  }
}
