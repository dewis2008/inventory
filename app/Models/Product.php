<?php

namespace App\Models;

use App\Helpers\ImageUploader;
use App\Helpers\LowStockAlertHelper;
use App\Traits\ImageHandler;
use Exception;
use PDO;

class Product
{
  use ImageHandler;

  private $conn;
  private $imageUploader;

  public function __construct($conn)
  {
    $this->conn = $conn;
    $this->imageUploader = new ImageUploader('products');
  }

  public function getAllProducts($userId, $limit = null, $offset = null, $filter = [], $search = '', $sort = null)
  {
    $sql = "SELECT p.*, c.name AS category_name, s.name AS supplier_name 
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE 1=1";

    $params = [];

    // Add user filtering
    $sql .= " AND p.user_id = ?";
    $params[] = $userId;

    // Apply search condition if provided
    if ($search) {
      $sql .= " AND (
            p.name LIKE ? OR 
            p.sku LIKE ? OR 
            p.description LIKE ? OR
            c.name LIKE ? OR
            s.name LIKE ?
        )";
      $searchTerm = '%' . $search . '%';
      // Add all search parameters
      $params[] = $searchTerm;
      $params[] = $searchTerm;
      $params[] = $searchTerm;
      $params[] = $searchTerm;
      $params[] = $searchTerm;
    }

    // Apply filters
    if ($filter) {
      // Special case: if no filters are enabled, show no results
      if (isset($filter['show_no_filters']) && $filter['show_no_filters']) {
        $sql .= " AND 1=0";  // This will always return no results
      } elseif (
        isset($filter['show_active']) || isset($filter['show_inactive']) ||
        isset($filter['show_published']) || isset($filter['show_draft']) || isset($filter['show_pending'])
      ) {
        $conditions = [];
        if (!empty($filter['show_active'])) {
          $conditions[] = "p.status = 'active'";
        }
        if (!empty($filter['show_inactive'])) {
          $conditions[] = "p.status = 'inactive'";
        }
        if (!empty($filter['show_published'])) {
          $conditions[] = "p.status = 'published'";
        }
        if (!empty($filter['show_draft'])) {
          $conditions[] = "p.status = 'draft'";
        }
        if (!empty($filter['show_pending'])) {
          $conditions[] = "p.status = 'pending'";
        }
        if ($conditions) {
          $sql .= " AND (" . implode(" OR ", $conditions) . ")";
        }
      }

      if (isset($filter['stock_status']) && $filter['stock_status'] === 'low') {
        $threshold = $this->getLowStockThreshold($userId);
        // Include products with low stock OR products that have low stock variations
        $sql .= " AND (p.stock <= COALESCE(p.low_stock_amount, ?)
                      OR EXISTS (
                        SELECT 1 FROM product_variations pv
                        WHERE pv.parent_id = p.id
                        AND pv.stock_quantity <= COALESCE(pv.low_stock_amount, ?)
                      ))";
        $params[] = $threshold;
        $params[] = $threshold;
      }
    }

    // Apply sorting
    if ($sort && is_array($sort) && !empty($sort['column']) && !empty($sort['direction'])) {
      $direction = strtoupper($sort['direction']) === 'ASC' ? 'ASC' : 'DESC';

      // Special handling for price sorting to include variation prices
      if ($sort['column'] === 'price') {
        // Use the minimum price from variations if they exist, otherwise use product price
        if ($direction === 'ASC') {
          $sql .= " ORDER BY COALESCE(
                      (SELECT MIN(pv.regular_price)
                       FROM product_variations pv
                       WHERE pv.parent_id = p.id),
                      p.price
                    ) ASC";
        } else {
          $sql .= " ORDER BY COALESCE(
                      (SELECT MIN(pv.regular_price)
                       FROM product_variations pv
                       WHERE pv.parent_id = p.id),
                      p.price
                    ) DESC";
        }
      } elseif ($sort['column'] === 'stock') {
        // Use the minimum stock from variations if they exist, otherwise use product stock
        if ($direction === 'ASC') {
          $sql .= " ORDER BY COALESCE(
                      (SELECT MIN(pv.stock_quantity)
                       FROM product_variations pv
                       WHERE pv.parent_id = p.id),
                      p.stock
                    ) ASC";
        } else {
          $sql .= " ORDER BY COALESCE(
                      (SELECT MIN(pv.stock_quantity)
                       FROM product_variations pv
                       WHERE pv.parent_id = p.id),
                      p.stock
                    ) DESC";
        }
      } else {
        $validColumns = [
          'name' => 'p.name',
          'sku' => 'p.sku',
          'category' => 'c.name',
          'supplier' => 's.name',
          'status' => 'p.status',
          'created_at' => 'p.created_at'
        ];

        $column = $validColumns[$sort['column']] ?? 'p.created_at';

        // Build ORDER BY clause without string interpolation
        if ($direction === 'ASC') {
          $sql .= " ORDER BY " . $column . " ASC";
        } else {
          $sql .= " ORDER BY " . $column . " DESC";
        }
      }
    } else {
      // Default sorting
      $sql .= " ORDER BY p.created_at DESC";
    }

    if ($limit !== null && $offset !== null) {
      $sql .= " LIMIT ? OFFSET ?";
      $params[] = $limit;
      $params[] = $offset;
    }

    $stmt = $this->conn->prepare($sql);

    // Bind all parameters
    foreach ($params as $i => $param) {
      $stmt->bindValue($i + 1, $param, is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function countSearchResults($userId, $search)
  {
    $sql = "SELECT COUNT(*) as total 
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE (
                p.name LIKE ? OR 
                p.sku LIKE ? OR 
                p.description LIKE ? OR
                c.name LIKE ? OR
                s.name LIKE ?
            )";

    $params = [];
    $searchTerm = '%' . $search . '%';
    $params = [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm];

    // Add user filtering
    $sql .= " AND p.user_id = ?";
    $params[] = $userId;

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);
    $result = $stmt->fetch(\PDO::FETCH_ASSOC);
    return (int)$result['total'];
  }

  public function getTotalProducts($userId, $filter = null, $search = null)
  {
    if ($search) {
      return $this->countSearchResults($userId, $search);
    }

    $sql = "SELECT COUNT(*) as total FROM products WHERE user_id = ?";
    $params = [$userId];

    if ($filter === 'low-stock') {
      // Get threshold from settings
      $threshold = $this->getLowStockThreshold($userId);
      $sql .= " AND stock <= ?";
      $params[] = $threshold;
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);
    $result = $stmt->fetch(\PDO::FETCH_ASSOC);
    return (int)$result['total'];
  }

  /**
   * Get low stock threshold from settings
   */
  private function getLowStockThreshold($userId)
  {
    try {
      require_once __DIR__ . '/../Controllers/SettingsController.php';
      return \App\Controllers\SettingsController::getSetting($this->conn, $userId, 'low_stock_threshold', 25);
    } catch (\Exception $e) {
      // Fallback to default if settings can't be retrieved
      return 25;
    }
  }

  public function getProductById($userId, $id)
  {
    $sql = "SELECT p.*, c.name as category_name, s.name as supplier_name 
                    FROM products p 
                    LEFT JOIN categories c ON p.category_id = c.id
                    LEFT JOIN suppliers s ON p.supplier_id = s.id
                    WHERE p.id = ?";

    $params = [$id];

    // Add user filtering
    $sql .= " AND p.user_id = ?";
    $params[] = $userId;

    $stmt = $this->conn->prepare($sql);
    foreach ($params as $i => $param) {
      $stmt->bindValue($i + 1, $param, \PDO::PARAM_INT);
    }
    $stmt->execute();

    return $stmt->fetch(\PDO::FETCH_ASSOC);
  }

  /**
   * Fetch multiple products in a single query, keyed by product id.
   * Returns [ productId => productRow, ... ]
   */
  public function getProductsByIds(int $userId, array $ids): array
  {
    if (empty($ids)) {
      return [];
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql = "SELECT p.*, c.name AS category_name, s.name AS supplier_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE p.id IN ($placeholders) AND p.user_id = ?";

    $params = array_merge($ids, [$userId]);
    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

    $indexed = [];
    foreach ($rows as $row) {
      $indexed[(int)$row['id']] = $row;
    }
    return $indexed;
  }

  public function addProduct($userId, $data)
  {
    try {
      // Verify that category belongs to the user
      if (!empty($data['category_id'])) {
        $categorySql = "SELECT id FROM categories WHERE id = ? AND user_id = ?";
        $categoryParams = [$data['category_id'], $userId];

        $categoryCheck = $this->conn->prepare($categorySql);
        $categoryCheck->execute($categoryParams);
        if (!$categoryCheck->fetch()) {
          throw new Exception("Invalid category selected");
        }
      }

      // Verify that supplier exists
      if (!empty($data['supplier_id'])) {
        $supplierSql = "SELECT id FROM suppliers WHERE id = ? AND user_id = ?";
        $supplierParams = [$data['supplier_id'], $userId];

        $supplierCheck = $this->conn->prepare($supplierSql);
        $supplierCheck->execute($supplierParams);
        if (!$supplierCheck->fetch()) {
          throw new Exception("Invalid supplier selected");
        }
      }

      // Handle image upload
      $image_path = null;
      if (!empty($data['image']) && is_array($data['image']) && $data['image']['error'] === 0) {
        $upload_result = $this->imageUploader->upload($data['image']);
        if ($upload_result) {
          $image_path = $upload_result;
        }
      }

      // Handle gallery images upload
      $gallery_paths = [];
      if (!empty($data['gallery_images'])) {
        $gallery_paths = $this->handleGalleryUpload(
          $data['gallery_images'],
          $this->imageUploader,
          $data['existing_gallery'] ?? null
        );
      } elseif (!empty($data['existing_gallery'])) {
        // Keep existing gallery if no new images uploaded
        $gallery_paths = $data['existing_gallery'];
      }
      $gallery_json = !empty($gallery_paths) ? json_encode(array_values($gallery_paths)) : null;

      // Build adaptive INSERT query with all WooCommerce fields
      $baseColumns = [
        'name',
        'sku',
        'description',
        'short_description',
        'price',
        'sale_price',
        'sale_date_from',
        'sale_date_to',
        'stock',
        'stock_status',
        'low_stock_amount',
        'enable_low_stock_alert',
        'category_id',
        'supplier_id',
        'brand',
        'image',
        'gallery_images',
        'status',
        'product_type',
        'featured',
        'tax_status',
        'tax_class',
        'weight',
        'length',
        'width',
        'height',
        'shipping_class',
        'purchase_note',
        'tags',
        'reviews_allowed',
        'sold_individually',
        'backorders'
      ];

      $brandValue = $data['brand'] ?? null;
      error_log("Product Model - addProduct - Brand value: '" . ($brandValue ?? 'NULL') . "'");

      $values = [
        $data['name'],
        $data['sku'],
        $data['description'] ?? '',
        $data['short_description'] ?? '',
        $data['price'],
        $data['sale_price'] ?? null,
        $data['sale_date_from'] ?? null,
        $data['sale_date_to'] ?? null,
        $data['stock'],
        $data['stock_status'] ?? 'instock',
        $data['low_stock_amount'] ?? null,
        $data['enable_low_stock_alert'] ?? 0,
        $data['category_id'] ?? null,
        $data['supplier_id'] ?? null,
        $brandValue,
        $image_path,
        $gallery_json,
        $data['status'] ?? 'active',
        $data['product_type'] ?? 'simple',
        !empty($data['featured']) ? 1 : 0,
        $data['tax_status'] ?? 'taxable',
        $data['tax_class'] ?? '',
        $data['weight'] ?? null,
        $data['length'] ?? null,
        $data['width'] ?? null,
        $data['height'] ?? null,
        $data['shipping_class'] ?? null,
        $data['purchase_note'] ?? '',
        $data['tags'] ?? '',
        isset($data['reviews_allowed']) ? 1 : 0,
        !empty($data['sold_individually']) ? 1 : 0,
        $data['backorders'] ?? 'no'
      ];

      $columns = array_merge(['user_id'], $baseColumns);
      $values = array_merge([$userId], $values);
      $placeholders = str_repeat('?,', count($columns) - 1) . '?';

      $sql = "INSERT INTO products (" . implode(', ', $columns) . ") VALUES ({$placeholders})";
      $stmt = $this->conn->prepare($sql);

      foreach ($values as $i => $value) {
        $stmt->bindValue($i + 1, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
      }

      if ($stmt->execute()) {
        $productId = $this->conn->lastInsertId();
        return ['success' => true, 'message' => 'Product added successfully', 'product_id' => $productId];
      }

      return ['success' => false, 'message' => $stmt->errorInfo()[2]];
    } catch (Exception $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  /**
   * Update product status only
   * Used after WooCommerce sync to update local status to match WooCommerce
   */
  public function updateProductStatus($userId, $id, $status)
  {
    try {
      // Validate status
      $validStatuses = ['active', 'inactive', 'published', 'draft', 'pending'];
      if (!in_array($status, $validStatuses)) {
        throw new Exception('Invalid status value');
      }

      $sql = "UPDATE products SET status = ? WHERE id = ? AND user_id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$status, $id, $userId]);

      if ($stmt->rowCount() > 0) {
        return ['success' => true, 'message' => 'Product status updated successfully'];
      } else {
        return ['success' => false, 'message' => 'Product not found or no changes made'];
      }
    } catch (Exception $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function updateProduct($userId, $id, $data)
  {
    try {
      $current_product = $this->getProductById($userId, $id);
      if (!$current_product) {
        throw new Exception('Product not found');
      }

      // Verify that category belongs to the user
      if (!empty($data['category_id'])) {
        $categorySql = "SELECT id FROM categories WHERE id = ? AND user_id = ?";
        $categoryParams = [$data['category_id'], $userId];

        $categoryCheck = $this->conn->prepare($categorySql);
        $categoryCheck->execute($categoryParams);
        if (!$categoryCheck->fetch()) {
          throw new Exception("Invalid category selected");
        }
      }

      // Verify that supplier exists
      if (!empty($data['supplier_id'])) {
        $supplierSql = "SELECT id FROM suppliers WHERE id = ? AND user_id = ?";
        $supplierParams = [$data['supplier_id'], $userId];

        $supplierCheck = $this->conn->prepare($supplierSql);
        $supplierCheck->execute($supplierParams);
        if (!$supplierCheck->fetch()) {
          throw new Exception("Invalid supplier selected");
        }
      }

      // Validate required fields
      if (empty($data['name'])) {
        throw new Exception('Product name is required');
      }
      if (empty($data['sku'])) {
        throw new Exception('SKU is required');
      }
      if ($data['price'] < 0) {
        throw new Exception('Price cannot be negative');
      }
      if ($data['stock'] < 0) {
        throw new Exception('Stock cannot be negative');
      }

      $image_path = $current_product['image'];

      // Handle image removal - if existing_main_image is not present but there's a current image, it was removed
      if ($current_product['image'] && !isset($_POST['existing_main_image'])) {
        // Image was removed
        $this->imageUploader->delete($current_product['image']);
        $image_path = '';
      } elseif (!empty($data['image']) && is_array($data['image']) && $data['image']['error'] === 0) {
        // Handle new image upload
        // Delete old image if exists
        if ($current_product['image']) {
          $this->imageUploader->delete($current_product['image']);
        }
        // Upload new image
        $upload_result = $this->imageUploader->upload($data['image']);
        if ($upload_result) {
          $image_path = $upload_result;
        }
      }

      // Handle gallery images update
      $gallery_paths = [];
      if (!empty($data['gallery_images'])) {
        $gallery_paths = $this->handleGalleryUpload(
          $data['gallery_images'],
          $this->imageUploader,
          $data['existing_gallery'] ?? null
        );
      } elseif (isset($data['existing_gallery']) && !empty($data['existing_gallery'])) {
        // Keep existing gallery if no new images uploaded
        $gallery_paths = is_array($data['existing_gallery']) ? $data['existing_gallery'] : [];
      }
      // If existing_gallery is explicitly set but empty, clear the gallery
      // Convert empty arrays or empty strings to null
      if (isset($data['existing_gallery']) && empty($data['existing_gallery'])) {
        $gallery_json = null;
      } else {
        $gallery_json = !empty($gallery_paths) ? json_encode(array_values($gallery_paths)) : null;
      }

      $sql = "UPDATE products
              SET name = ?, sku = ?, category_id = ?, supplier_id = ?, brand = ?,
                  price = ?, sale_price = ?, sale_date_from = ?, sale_date_to = ?,
                  stock = ?, stock_status = ?, low_stock_amount = ?, enable_low_stock_alert = ?, description = ?, short_description = ?,
                  image = ?, gallery_images = ?, status = ?, product_type = ?,
                  featured = ?, tax_status = ?, tax_class = ?,
                  weight = ?, length = ?, width = ?, height = ?, shipping_class = ?,
                  purchase_note = ?, tags = ?, reviews_allowed = ?, sold_individually = ?, backorders = ?
              WHERE id = ?";

      $params = [
        $data['name'],
        $data['sku'],
        $data['category_id'] ?? null,
        $data['supplier_id'] ?? null,
        $data['brand'] ?? null,
        $data['price'],
        $data['sale_price'] ?? null,
        $data['sale_date_from'] ?? null,
        $data['sale_date_to'] ?? null,
        $data['stock'],
        $data['stock_status'] ?? 'instock',
        $data['low_stock_amount'] ?? null,
        $data['enable_low_stock_alert'] ?? 0,
        $data['description'] ?? '',
        $data['short_description'] ?? '',
        $image_path,
        $gallery_json,
        $data['status'] ?? 'active',
        $data['product_type'] ?? 'simple',
        !empty($data['featured']) ? 1 : 0,
        $data['tax_status'] ?? 'taxable',
        $data['tax_class'] ?? '',
        $data['weight'] ?? null,
        $data['length'] ?? null,
        $data['width'] ?? null,
        $data['height'] ?? null,
        $data['shipping_class'] ?? null,
        $data['purchase_note'] ?? '',
        $data['tags'] ?? '',
        isset($data['reviews_allowed']) ? 1 : 0,
        !empty($data['sold_individually']) ? 1 : 0,
        $data['backorders'] ?? 'no',
        $id
      ];

      // Add user filtering
      $sql .= " AND user_id = ?";
      $params[] = $userId;

      $stmt = $this->conn->prepare($sql);

      foreach ($params as $i => $param) {
        $stmt->bindValue($i + 1, $param, is_int($param) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
      }

      if ($stmt->execute()) {
        // Check and send low stock alert if stock changed
        if ($current_product['stock'] != $data['stock']) {
          $this->checkLowStockAlert($userId, $id, $data['stock'], $current_product['stock']);
        }

        return ['success' => true, 'message' => 'Product updated successfully'];
      }

      throw new Exception($stmt->errorInfo()[2] ?? 'Failed to update product');
    } catch (Exception $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function deleteProduct($userId, $id, $deleteFromWooCommerce = false)
  {
    try {
      $this->conn->beginTransaction();

      // Get product details before deletion
      $product = $this->getProductById($userId, $id);

      if (!$product) {
        $this->conn->rollback();
        return ['success' => false, 'message' => 'Product not found'];
      }

      // Get WooCommerce sync status to find the WooCommerce product ID
      $wooSyncStatus = $this->getWooSyncStatus($userId, $id);
      $wooProductId = null;

      if ($wooSyncStatus) {
        // Check for different possible field names
        if (isset($wooSyncStatus['woo_product_id'])) {
          $wooProductId = $wooSyncStatus['woo_product_id'];
        } elseif (isset($wooSyncStatus['woo_id'])) {
          $wooProductId = $wooSyncStatus['woo_id'];
        } elseif (isset($wooSyncStatus['product_id'])) {
          $wooProductId = $wooSyncStatus['product_id'];
        }
      }

      // Debug logging
      error_log("Product Model - Delete from WooCommerce: " . ($deleteFromWooCommerce ? 'YES' : 'NO'));
      error_log("Product Model - Woo Sync Status: " . json_encode($wooSyncStatus));
      error_log("Product Model - Woo Product ID: " . ($wooProductId ?? 'NULL'));

      // If deleteFromWooCommerce is true and product is synced with WooCommerce, delete from WooCommerce
      if ($deleteFromWooCommerce && !empty($wooProductId)) {
        error_log("Product Model - Attempting to delete product {$wooProductId} from WooCommerce");
        try {
          // Get active WooCommerce API configuration
          $wooApiModel = new \App\Models\WooCommerceAPI($this->conn, $userId);
          $apis = $wooApiModel->getAll(true); // Get active APIs only

          if (empty($apis)) {
            $this->conn->rollback();
            return [
              'success' => false,
              'message' => 'No active WooCommerce API configuration found'
            ];
          }

          $apiConfig = $apis[0]; // Use the first active API

          // Initialize WooCommerce service with proper parameters
          $wooService = new \App\Services\WooCommerceService(
            $apiConfig['store_url'],
            $apiConfig['consumer_key'],
            $apiConfig['consumer_secret'],
            $apiConfig['app_password'] ?? null,
            !empty($apiConfig['app_password']), // enable image sync
            $apiConfig['app_username'] ?? null,
            $this->conn
          );

          $wooDeleteResult = $wooService->deleteProduct($wooProductId);

          error_log("Product Model - WooCommerce delete result: " . json_encode($wooDeleteResult));

          if (!$wooDeleteResult['success']) {
            $this->conn->rollback();
            return [
              'success' => false,
              'message' => 'Failed to delete from WooCommerce: ' . ($wooDeleteResult['message'] ?? 'Unknown error')
            ];
          }
        } catch (Exception $e) {
          error_log("Product Model - Exception deleting from WooCommerce: " . $e->getMessage());
          $this->conn->rollback();
          return [
            'success' => false,
            'message' => 'Error deleting from WooCommerce: ' . $e->getMessage()
          ];
        }
      } else {
        error_log("Product Model - Skipping WooCommerce deletion. Delete flag: " . ($deleteFromWooCommerce ? 'true' : 'false') . ", Woo Product ID: " . ($wooProductId ?? 'NULL'));
      }

      // Delete WooCommerce sync status from settings table
      if (!empty($wooProductId)) {
        $sql = "DELETE FROM settings WHERE setting_key = ? AND user_id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(["woo_sync_{$id}", $userId]);
      }

      // Delete product variations (this will also delete variation images)
      $attributeModel = new ProductAttribute($this->conn);
      $attributeModel->deleteProductVariations($id);
      $attributeModel->deleteProductAttributes($id);

      // Delete product images from filesystem
      if (!empty($product['image'])) {
        $this->imageUploader->delete($product['image']);
      }

      // Delete gallery images from filesystem
      if (!empty($product['gallery_images'])) {
        $galleryImages = json_decode($product['gallery_images'], true);
        if (is_array($galleryImages)) {
          foreach ($galleryImages as $galleryImage) {
            $this->imageUploader->delete($galleryImage);
          }
        }
      }

      // Delete related stock movements first
      $sql = "DELETE FROM stock_movements WHERE product_id = ? AND user_id = ?";
      $params = [$id, $userId];

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);

      // Now delete the product
      $sql = "DELETE FROM products WHERE id = ? AND user_id = ?";
      $params = [$id, $userId];

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);

      if ($stmt->rowCount() > 0) {
        $this->conn->commit();

        $message = 'Product deleted successfully';
        if ($deleteFromWooCommerce && !empty($wooProductId)) {
          $message = 'Product deleted successfully from both app and WooCommerce store';
        } else if (!$deleteFromWooCommerce && !empty($wooProductId)) {
          $message = 'Product deleted from app (still exists in WooCommerce store)';
        }

        return ['success' => true, 'message' => $message];
      } else {
        $this->conn->rollback();
        return ['success' => false, 'message' => 'Product not found or could not be deleted'];
      }
    } catch (Exception $e) {
      $this->conn->rollback();
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function bulkDelete($userId, $ids, $deleteFromWooCommerce = false)
  {
    try {
      if (empty($ids) || !is_array($ids)) {
        throw new Exception('No products selected for deletion');
      }

      $this->conn->beginTransaction();

      $placeholders = str_repeat('?,', count($ids) - 1) . '?';

      // First, fetch the product details before deletion for activity logging and image deletion
      $sql = "SELECT id, name, image, gallery_images FROM products WHERE id IN ($placeholders) AND user_id = ?";
      $params = array_merge($ids, [$userId]);

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);
      $productsToDelete = $stmt->fetchAll(PDO::FETCH_ASSOC);

      $wooDeletedCount = 0;
      $wooFailedCount = 0;

      // Delete from WooCommerce if requested
      if ($deleteFromWooCommerce) {
        // Get active WooCommerce API configuration
        $wooApiModel = new \App\Models\WooCommerceAPI($this->conn, $userId);
        $apis = $wooApiModel->getAll(true);

        if (!empty($apis)) {
          $apiConfig = $apis[0];

          // Initialize WooCommerce service
          $wooService = new \App\Services\WooCommerceService(
            $apiConfig['store_url'],
            $apiConfig['consumer_key'],
            $apiConfig['consumer_secret'],
            $apiConfig['app_password'] ?? null,
            !empty($apiConfig['app_password']),
            $apiConfig['app_username'] ?? null,
            $this->conn
          );

          // Delete each product from WooCommerce
          foreach ($ids as $productId) {
            $wooSyncStatus = $this->getWooSyncStatus($userId, $productId);
            $wooProductId = null;

            if ($wooSyncStatus) {
              if (isset($wooSyncStatus['woo_product_id'])) {
                $wooProductId = $wooSyncStatus['woo_product_id'];
              } elseif (isset($wooSyncStatus['woo_id'])) {
                $wooProductId = $wooSyncStatus['woo_id'];
              } elseif (isset($wooSyncStatus['product_id'])) {
                $wooProductId = $wooSyncStatus['product_id'];
              }
            }

            if (!empty($wooProductId)) {
              $wooDeleteResult = $wooService->deleteProduct($wooProductId);
              if ($wooDeleteResult['success']) {
                $wooDeletedCount++;
                // Delete sync status
                $sql = "DELETE FROM settings WHERE setting_key = ? AND user_id = ?";
                $stmt = $this->conn->prepare($sql);
                $stmt->execute(["woo_sync_{$productId}", $userId]);
              } else {
                $wooFailedCount++;
                error_log("Failed to delete product {$productId} (WooCommerce ID: {$wooProductId}) from WooCommerce: " . ($wooDeleteResult['message'] ?? 'Unknown error'));
              }
            }
          }
        }
      } else {
        // Just delete sync status without deleting from WooCommerce
        foreach ($ids as $productId) {
          $sql = "DELETE FROM settings WHERE setting_key = ? AND user_id = ?";
          $stmt = $this->conn->prepare($sql);
          $stmt->execute(["woo_sync_{$productId}", $userId]);
        }
      }

      // Delete product variations and attributes (this will also delete variation images)
      $attributeModel = new ProductAttribute($this->conn);
      foreach ($ids as $productId) {
        $attributeModel->deleteProductVariations($productId);
        $attributeModel->deleteProductAttributes($productId);
      }

      // Delete product images from filesystem
      foreach ($productsToDelete as $productToDelete) {
        // Delete main image
        if (!empty($productToDelete['image'])) {
          $this->imageUploader->delete($productToDelete['image']);
        }

        // Delete gallery images
        if (!empty($productToDelete['gallery_images'])) {
          $galleryImages = json_decode($productToDelete['gallery_images'], true);
          if (is_array($galleryImages)) {
            foreach ($galleryImages as $galleryImage) {
              $this->imageUploader->delete($galleryImage);
            }
          }
        }
      }

      // Delete related stock movements first
      $sql = "DELETE FROM stock_movements WHERE product_id IN ($placeholders) AND user_id = ?";
      $params = array_merge($ids, [$userId]);

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);

      // Delete the products
      $sql = "DELETE FROM products WHERE id IN ($placeholders) AND user_id = ?";
      $params = array_merge($ids, [$userId]);

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);

      $deletedCount = $stmt->rowCount();

      $this->conn->commit();

      // Build message
      $message = "Successfully deleted {$deletedCount} product(s) from app";
      if ($deleteFromWooCommerce) {
        if ($wooDeletedCount > 0) {
          $message .= " and {$wooDeletedCount} from WooCommerce store";
        }
        if ($wooFailedCount > 0) {
          $message .= " (failed to delete {$wooFailedCount} from WooCommerce)";
        }
      }

      return [
        'success' => true,
        'message' => $message,
        'deleted_count' => $deletedCount,
        'woo_deleted_count' => $wooDeletedCount,
        'woo_failed_count' => $wooFailedCount,
        'products' => $productsToDelete
      ];
    } catch (Exception $e) {
      $this->conn->rollback();
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  /**
   * Check if a product name already exists (excluding a specific product ID)
   */
  public function checkDuplicateName($userId, $name, $excludeId = null)
  {
    try {
      $sql = "SELECT id FROM products WHERE LOWER(name) = LOWER(?) AND user_id = ?";
      $params = [trim((string)($name ?? '')), $userId];

      if ($excludeId) {
        $sql .= " AND id != ?";
        $params[] = $excludeId;
      }

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);

      return $stmt->fetch(\PDO::FETCH_ASSOC) !== false;
    } catch (Exception $e) {
      return false;
    }
  }

  /**
   * Check if a product SKU already exists (excluding a specific product ID)
   */
  public function checkDuplicateSku($userId, $sku, $excludeId = null)
  {
    try {
      $sql = "SELECT id FROM products WHERE UPPER(sku) = UPPER(?) AND user_id = ?";
      $params = [trim((string)($sku ?? '')), $userId];

      if ($excludeId) {
        $sql .= " AND id != ?";
        $params[] = $excludeId;
      }

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);

      return $stmt->fetch(\PDO::FETCH_ASSOC) !== false;
    } catch (Exception $e) {
      return false;
    }
  }

  /**
   * Get total count of all products for a user
   */
  public function count($userId)
  {
    $sql = "SELECT COUNT(*) FROM products WHERE user_id = ?";
    $params = [$userId];

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
  }

  /**
   * Get WooCommerce sync status for a product
   */
  public function getWooSyncStatus($userId, $productId)
  {
    try {
      $sql = "SELECT setting_value FROM settings 
              WHERE setting_key = ? AND user_id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute(["woo_sync_{$productId}", $userId]);
      $result = $stmt->fetch(\PDO::FETCH_ASSOC);

      if ($result) {
        return json_decode($result['setting_value'], true);
      }

      return null;
    } catch (Exception $e) {
      error_log("Error getting WooCommerce sync status: " . $e->getMessage());
      return null;
    }
  }

  /**
   * Check if a product is synced with WooCommerce
   */
  public function isWooSynced($userId, $productId)
  {
    return $this->getWooSyncStatus($userId, $productId) !== null;
  }

  /**
   * Batch fetch WooCommerce sync status for multiple products
   * Solves N+1 query problem by fetching all sync statuses in one query
   *
   * @param int $userId User ID
   * @param array $productIds Array of product IDs
   * @return array Associative array with product_id as key and sync status as value
   */
  public function getBatchWooSyncStatus($userId, $productIds)
  {
    if (empty($productIds)) {
      return [];
    }

    try {
      // Build IN clause with placeholders
      $placeholders = str_repeat('?,', count($productIds) - 1) . '?';

      // Build the LIKE patterns for each product
      $likeConditions = [];
      $params = [$userId];

      foreach ($productIds as $productId) {
        $likeConditions[] = "setting_key = ?";
        $params[] = "woo_sync_{$productId}";
      }

      $sql = "SELECT setting_key, setting_value FROM settings
              WHERE user_id = ? AND (" . implode(' OR ', $likeConditions) . ")";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);
      $results = $stmt->fetchAll(\PDO::FETCH_ASSOC);

      // Map results to product IDs
      $syncStatuses = [];
      foreach ($results as $row) {
        // Extract product ID from setting_key (format: woo_sync_{productId})
        if (preg_match('/woo_sync_(\d+)/', $row['setting_key'], $matches)) {
          $productId = (int)$matches[1];
          $syncStatuses[$productId] = json_decode($row['setting_value'], true);
        }
      }

      // Fill in null for products without sync status
      foreach ($productIds as $productId) {
        if (!isset($syncStatuses[$productId])) {
          $syncStatuses[$productId] = null;
        }
      }

      return $syncStatuses;
    } catch (Exception $e) {
      error_log("Error fetching batch WooCommerce sync status: " . $e->getMessage());
      return array_fill_keys($productIds, null);
    }
  }

  /**
   * Get filtered count of products based on filters and search
   */
  public function getFilteredCount($userId, $filter = null, $search = null)
  {
    // Build the SQL query to count filtered results
    $sql = "SELECT COUNT(*) as total FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE 1=1";

    $params = [];

    // Add user filtering
    $sql .= " AND p.user_id = ?";
    $params[] = $userId;

    // Apply search conditions if search is provided
    if ($search) {
      $sql .= " AND (p.name LIKE ? 
                OR p.sku LIKE ? 
                OR p.description LIKE ?
                OR c.name LIKE ?
                OR s.name LIKE ?)";

      $searchTerm = '%' . $search . '%';
      $params[] = $searchTerm;
      $params[] = $searchTerm;
      $params[] = $searchTerm;
      $params[] = $searchTerm;
      $params[] = $searchTerm;
    }

    // Apply filters
    if ($filter) {
      // Special case: if no filters are enabled, show no results
      if (isset($filter['show_no_filters']) && $filter['show_no_filters']) {
        $sql .= " AND 1=0";  // This will always return no results
      } elseif (
        isset($filter['show_active']) || isset($filter['show_inactive']) ||
        isset($filter['show_published']) || isset($filter['show_draft']) || isset($filter['show_pending'])
      ) {
        $conditions = [];
        if (!empty($filter['show_active'])) {
          $conditions[] = "p.status = 'active'";
        }
        if (!empty($filter['show_inactive'])) {
          $conditions[] = "p.status = 'inactive'";
        }
        if (!empty($filter['show_published'])) {
          $conditions[] = "p.status = 'published'";
        }
        if (!empty($filter['show_draft'])) {
          $conditions[] = "p.status = 'draft'";
        }
        if (!empty($filter['show_pending'])) {
          $conditions[] = "p.status = 'pending'";
        }
        if ($conditions) {
          $sql .= " AND (" . implode(" OR ", $conditions) . ")";
        }
      }

      // Apply stock filter
      if (isset($filter['stock_status']) && $filter['stock_status'] === 'low') {
        $threshold = $this->getLowStockThreshold($userId);
        // Include products with low stock OR products that have low stock variations
        $sql .= " AND (p.stock <= COALESCE(p.low_stock_amount, ?)
                      OR EXISTS (
                        SELECT 1 FROM product_variations pv
                        WHERE pv.parent_id = p.id
                        AND pv.stock_quantity <= COALESCE(pv.low_stock_amount, ?)
                      ))";
        $params[] = $threshold;
        $params[] = $threshold;
      }
    }

    $stmt = $this->conn->prepare($sql);

    // Bind parameters
    foreach ($params as $i => $param) {
      $stmt->bindValue($i + 1, $param, \PDO::PARAM_STR);
    }

    $stmt->execute();
    $result = $stmt->fetch(\PDO::FETCH_ASSOC);
    return (int)$result['total'];
  }

  /**
   * Get product by SKU
   */
  public function getProductBySku($userId, $sku)
  {
    try {
      $sql = "SELECT * FROM products WHERE sku = ? AND user_id = ?";
      $params = [$sku, $userId];

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);
      return $stmt->fetch(\PDO::FETCH_ASSOC);
    } catch (Exception $e) {
      error_log("Error getting product by SKU: " . $e->getMessage());
      return null;
    }
  }

  /**
   * Get product by WooCommerce product ID
   */
  public function getProductByWooCommerceId($userId, $woocommerceProductId)
  {
    try {
      $sql = "SELECT * FROM products WHERE woocommerce_product_id = ? AND user_id = ?";
      $params = [$woocommerceProductId, $userId];

      $stmt = $this->conn->prepare($sql);
      $stmt->execute($params);
      return $stmt->fetch(\PDO::FETCH_ASSOC);
    } catch (Exception $e) {
      error_log("Error getting product by WooCommerce ID: " . $e->getMessage());
      return null;
    }
  }

  /**
   * Create product from WooCommerce data
   */
  public function createFromWooCommerce($userId, $wooProduct)
  {
    try {
      $name = $wooProduct['name'] ?? 'Unnamed Product';
      $sku = $wooProduct['sku'] ?? 'WOO-' . time();
      $description = $wooProduct['description'] ?? '';
      $shortDescription = $wooProduct['short_description'] ?? '';
      $price = floatval($wooProduct['price'] ?? 0);
      $salePrice = !empty($wooProduct['sale_price']) ? floatval($wooProduct['sale_price']) : null;
      $saleDateFrom = $wooProduct['sale_date_from'] ?? null;
      $saleDateTo = $wooProduct['sale_date_to'] ?? null;
      $stock = intval($wooProduct['stock'] ?? 0);
      $stockStatus = $wooProduct['stock_status'] ?? 'instock';
      $lowStockAmount = !empty($wooProduct['low_stock_amount']) ? intval($wooProduct['low_stock_amount']) : null;
      $enableLowStockAlert = !empty($wooProduct['enable_low_stock_alert']) ? 1 : 0;
      $status = $wooProduct['status'] ?? 'active';
      $brand = $wooProduct['brand'] ?? null;
      $shippingClass = $wooProduct['shipping_class'] ?? '';
      $backorders = $wooProduct['backorders'] ?? 'no';
      $productType = $wooProduct['product_type'] ?? 'simple';
      $featured = !empty($wooProduct['featured']) ? 1 : 0;
      $taxStatus = $wooProduct['tax_status'] ?? 'taxable';
      $taxClass = $wooProduct['tax_class'] ?? '';
      $reviewsAllowed = !empty($wooProduct['reviews_allowed']) ? 1 : 0;
      $soldIndividually = !empty($wooProduct['sold_individually']) ? 1 : 0;
      $weight = $wooProduct['weight'] ?? null;
      $length = $wooProduct['length'] ?? null;
      $width = $wooProduct['width'] ?? null;
      $height = $wooProduct['height'] ?? null;
      $purchaseNote = $wooProduct['purchase_note'] ?? '';
      $tags = $wooProduct['tags'] ?? '';

      // Use category_id from WooCommerce if provided, otherwise null
      $categoryId = $wooProduct['category_id'] ?? null;
      $supplierId = null;
      $image = $wooProduct['image'] ?? null; // Image path from WooCommerce import
      $galleryImages = $wooProduct['gallery_images'] ?? null;

      $woocommerceProductId = $wooProduct['woocommerce_product_id'] ?? null;

      // Build INSERT query with user_id
      $baseColumns = [
        'woocommerce_product_id',
        'name',
        'sku',
        'description',
        'short_description',
        'price',
        'sale_price',
        'sale_date_from',
        'sale_date_to',
        'stock_status',
        'stock',
        'low_stock_amount',
        'enable_low_stock_alert',
        'category_id',
        'supplier_id',
        'brand',
        'image',
        'gallery_images',
        'status',
        'shipping_class',
        'backorders',
        'product_type',
        'featured',
        'tax_status',
        'tax_class',
        'reviews_allowed',
        'sold_individually',
        'weight',
        'length',
        'width',
        'height',
        'purchase_note',
        'tags'
      ];
      $columns = array_merge(['user_id'], $baseColumns);
      $values = array_merge([$userId], [
        $woocommerceProductId,
        $name,
        $sku,
        $description,
        $shortDescription,
        $price,
        $salePrice,
        $saleDateFrom,
        $saleDateTo,
        $stockStatus,
        $stock,
        $lowStockAmount,
        $enableLowStockAlert,
        $categoryId,
        $supplierId,
        $brand,
        $image,
        $galleryImages,
        $status,
        $shippingClass,
        $backorders,
        $productType,
        $featured,
        $taxStatus,
        $taxClass,
        $reviewsAllowed,
        $soldIndividually,
        $weight,
        $length,
        $width,
        $height,
        $purchaseNote,
        $tags
      ]);
      $placeholders = str_repeat('?,', count($columns) - 1) . '?';

      $sql = "INSERT INTO products (" . implode(', ', $columns) . ") VALUES ({$placeholders})";
      $stmt = $this->conn->prepare($sql);

      foreach ($values as $i => $value) {
        $stmt->bindValue($i + 1, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
      }

      if ($stmt->execute()) {
        $productId = $this->conn->lastInsertId();
        return ['success' => true, 'message' => 'Product imported from WooCommerce', 'product_id' => $productId];
      }

      return ['success' => false, 'message' => $stmt->errorInfo()[2]];
    } catch (Exception $e) {
      error_log("Error creating product from WooCommerce: " . $e->getMessage());
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  /**
   * Update product from WooCommerce data
   */
  public function updateFromWooCommerce($userId, $productId, $wooProduct)
  {
    try {
      // Get current product
      $currentProduct = $this->getProductById($userId, $productId);
      if (!$currentProduct) {
        throw new Exception('Product not found');
      }

      $name = $wooProduct['name'] ?? $currentProduct['name'];
      $sku = $wooProduct['sku'] ?? $currentProduct['sku'];
      $description = $wooProduct['description'] ?? $currentProduct['description'];
      $shortDescription = $wooProduct['short_description'] ?? $currentProduct['short_description'];
      $price = floatval($wooProduct['price'] ?? $currentProduct['price']);
      $salePrice = isset($wooProduct['sale_price']) ? (float)$wooProduct['sale_price'] : $currentProduct['sale_price'];
      $saleDateFrom = $wooProduct['sale_date_from'] ?? $currentProduct['sale_date_from'];
      $saleDateTo = $wooProduct['sale_date_to'] ?? $currentProduct['sale_date_to'];

      // Only update stock if provided (not null) - when stock_status is outofstock, webhook sends null to preserve local stock
      $stock = isset($wooProduct['stock']) && $wooProduct['stock'] !== null
        ? intval($wooProduct['stock'])
        : $currentProduct['stock'];

      $stockStatus = $wooProduct['stock_status'] ?? 'instock';
      $lowStockAmount = isset($wooProduct['low_stock_amount']) ? (int)$wooProduct['low_stock_amount'] : $currentProduct['low_stock_amount'];
      $enableLowStockAlert = isset($wooProduct['enable_low_stock_alert']) ? (int)$wooProduct['enable_low_stock_alert'] : ($currentProduct['enable_low_stock_alert'] ?? 0);
      $status = $wooProduct['status'] ?? $currentProduct['status'];
      $brand = $wooProduct['brand'] ?? $currentProduct['brand'];
      $shippingClass = $wooProduct['shipping_class'] ?? $currentProduct['shipping_class'];
      $backorders = $wooProduct['backorders'] ?? $currentProduct['backorders'];
      $productType = $wooProduct['product_type'] ?? $currentProduct['product_type'];
      $featured = isset($wooProduct['featured']) ? (int)$wooProduct['featured'] : $currentProduct['featured'];
      $taxStatus = $wooProduct['tax_status'] ?? $currentProduct['tax_status'];
      $taxClass = $wooProduct['tax_class'] ?? $currentProduct['tax_class'];
      $reviewsAllowed = isset($wooProduct['reviews_allowed']) ? (int)$wooProduct['reviews_allowed'] : $currentProduct['reviews_allowed'];
      $soldIndividually = isset($wooProduct['sold_individually']) ? (int)$wooProduct['sold_individually'] : $currentProduct['sold_individually'];
      $weight = $wooProduct['weight'] ?? $currentProduct['weight'];
      $length = $wooProduct['length'] ?? $currentProduct['length'];
      $width = $wooProduct['width'] ?? $currentProduct['width'];
      $height = $wooProduct['height'] ?? $currentProduct['height'];
      $purchaseNote = $wooProduct['purchase_note'] ?? $currentProduct['purchase_note'];
      $tags = $wooProduct['tags'] ?? $currentProduct['tags'];

      // Update WooCommerce product ID if provided
      $woocommerceProductId = $wooProduct['woocommerce_product_id'] ?? $currentProduct['woocommerce_product_id'];

      // Update category if provided from WooCommerce, otherwise keep existing
      $categoryId = $wooProduct['category_id'] ?? $currentProduct['category_id'];
      $supplierId = $currentProduct['supplier_id'];
      // Update image if provided from WooCommerce, otherwise keep existing
      $image = $wooProduct['image'] ?? $currentProduct['image'];
      $galleryImages = $wooProduct['gallery_images'] ?? $currentProduct['gallery_images'] ?? null;

      $sql = "UPDATE products
              SET woocommerce_product_id = ?, name = ?, sku = ?, category_id = ?, supplier_id = ?, brand = ?,
                  price = ?, stock = ?, stock_status = ?, description = ?, image = ?, gallery_images = ?, status = ?,
                  shipping_class = ?, backorders = ?,
                  short_description = ?, sale_price = ?, sale_date_from = ?, sale_date_to = ?,
                  low_stock_amount = ?, enable_low_stock_alert = ?, product_type = ?, featured = ?,
                  tax_status = ?, tax_class = ?, reviews_allowed = ?, sold_individually = ?,
                  weight = ?, length = ?, width = ?, height = ?, purchase_note = ?, tags = ?
              WHERE id = ? AND user_id = ?";

      $params = [
        $woocommerceProductId,
        $name,
        $sku,
        $categoryId,
        $supplierId,
        $brand,
        $price,
        $stock,
        $stockStatus,
        $description,
        $image,
        $galleryImages,
        $status,
        $shippingClass,
        $backorders,
        $shortDescription,
        $salePrice,
        $saleDateFrom,
        $saleDateTo,
        $lowStockAmount,
        $enableLowStockAlert,
        $productType,
        $featured,
        $taxStatus,
        $taxClass,
        $reviewsAllowed,
        $soldIndividually,
        $weight,
        $length,
        $width,
        $height,
        $purchaseNote,
        $tags,
        $productId,
        $userId
      ];

      $stmt = $this->conn->prepare($sql);

      foreach ($params as $i => $param) {
        $stmt->bindValue($i + 1, $param, is_int($param) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
      }

      if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Product updated from WooCommerce'];
      }

      throw new Exception($stmt->errorInfo()[2] ?? 'Failed to update product');
    } catch (Exception $e) {
      error_log("Error updating product from WooCommerce: " . $e->getMessage());
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  /**
   * Check and send low stock alert for a product
   *
   * @param int $userId
   * @param int $productId
   * @param int $newStock New stock level
   * @param int $previousStock Previous stock level
   */
  private function checkLowStockAlert($userId, $productId, $newStock, $previousStock)
  {
    try {
      $alertHelper = new LowStockAlertHelper($this->conn, $userId);
      $alertHelper->checkAndSendAlert($productId, $newStock, $previousStock);
    } catch (\Exception $e) {
      // Log error but don't fail the product update
      error_log("Error checking low stock alert: " . $e->getMessage());
    }
  }

  /**
   * Update parent product stock from all variations
   * For variable products, the parent stock should be the sum of all variation stocks
   *
   * @param int $userId
   * @param int $productId
   * @return bool Success status
   */
  public function updateParentStockFromVariations($userId, $productId)
  {
    try {
      // Get product to verify it's a variable product
      $product = $this->getProductById($userId, $productId);

      if (!$product) {
        error_log("Product not found: $productId");
        return false;
      }

      // Only update if it's a variable product
      if ($product['product_type'] !== 'variable') {
        return true; // Not an error, just not applicable
      }

      // Calculate total stock from all variations
      $sql = "SELECT COALESCE(SUM(pv.stock_quantity), 0) as total_stock
              FROM product_variations pv
              JOIN products p ON pv.parent_id = p.id
              WHERE pv.parent_id = ? AND p.user_id = ?";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$productId, $userId]);
      $result = $stmt->fetch(PDO::FETCH_ASSOC);

      $totalStock = (int)$result['total_stock'];

      // Update parent product stock
      $updateSql = "UPDATE products
                    SET stock = ?
                    WHERE id = ? AND user_id = ?";

      $updateStmt = $this->conn->prepare($updateSql);
      $updateStmt->execute([$totalStock, $productId, $userId]);

      error_log("Updated parent product $productId stock to $totalStock (sum of all variations)");

      return true;
    } catch (\Exception $e) {
      error_log("Error updating parent stock from variations: " . $e->getMessage());
      return false;
    }
  }
}
