<?php

namespace App\Services;

use Automattic\WooCommerce\Client;
use Exception;

/**
 * WooCommerceService
 * Handles communication with WooCommerce REST API
 */
class WooCommerceService
{
  private $client;
  private $storeUrl;
  private $consumerKey;
  private $consumerSecret;

  public function __construct($storeUrl, $consumerKey, $consumerSecret)
  {
    $this->storeUrl = rtrim($storeUrl, '/');
    $this->consumerKey = $consumerKey;
    $this->consumerSecret = $consumerSecret;

    try {
      $this->client = new Client(
        $this->storeUrl,
        $this->consumerKey,
        $this->consumerSecret,
        [
          'wp_api' => true,
          'version' => 'wc/v3',
          'timeout' => 30,
          'verify_ssl' => false // Allow testing with self-signed certificates
        ]
      );
    } catch (Exception $e) {
      error_log("Error initializing WooCommerce client: " . $e->getMessage());
      throw new Exception("Failed to initialize WooCommerce client: " . $e->getMessage());
    }
  }

  /**
   * Test the API connection
   */
  public function testConnection()
  {
    try {
      // Try to get products with a limit of 1 (lightweight test)
      // This is more reliable than system_status which requires special permissions
      $result = $this->client->get('products', ['per_page' => 1]);

      if (is_array($result) || is_object($result)) {
        return [
          'success' => true,
          'message' => 'Connection successful! Store is accessible.',
          'product_count' => is_array($result) ? count($result) : 1
        ];
      }

      return ['success' => false, 'message' => 'Unable to connect to store'];
    } catch (\Automattic\WooCommerce\HttpClient\HttpClientException $e) {
      error_log("WooCommerce connection test failed: " . $e->getMessage());
      $message = $e->getMessage();

      // Parse common errors
      if (strpos($message, 'consumer_key') !== false || strpos($message, 'consumer_secret') !== false) {
        $message = 'Invalid API credentials. Please check your Consumer Key and Consumer Secret.';
      } elseif (strpos($message, 'SSL') !== false) {
        $message = 'SSL certificate error. Your store may need a valid SSL certificate.';
      } elseif (strpos($message, 'cURL error 6') !== false || strpos($message, 'Could not resolve host') !== false) {
        $message = 'Could not connect to store. Please check the Store URL.';
      } elseif (strpos($message, '401') !== false) {
        $message = 'Authentication failed. Invalid API credentials.';
      } elseif (strpos($message, '404') !== false) {
        $message = 'Store not found. Please verify the Store URL is correct.';
      }

      return [
        'success' => false,
        'message' => $message
      ];
    } catch (Exception $e) {
      error_log("WooCommerce connection test failed: " . $e->getMessage());
      return [
        'success' => false,
        'message' => 'Connection failed: ' . $e->getMessage()
      ];
    }
  }

  /**
   * Sync a product to WooCommerce
   */
  public function syncProduct($product, $category = null)
  {
    try {
      // Validate required product data before syncing
      $validation = $this->validateProductData($product);
      if (!$validation['valid']) {
        error_log("Product validation failed: " . $validation['message']);
        return [
          'success' => false,
          'message' => 'Validation failed: ' . $validation['message']
        ];
      }

      // Prepare product data
      $productData = [
        'name' => $product['name'],
        'sku' => $product['sku'],
        'description' => $product['description'] ?? '',
        'regular_price' => (string)$product['price'],
        'manage_stock' => true,
        'stock_quantity' => (int)$product['stock'],
        'status' => $product['status'] === 'active' ? 'publish' : 'draft'
      ];

      // Add category if provided
      if ($category) {
        $wooCategoryId = $this->syncCategory($category);
        if ($wooCategoryId) {
          $productData['categories'] = [
            ['id' => $wooCategoryId]
          ];
        } else {
          error_log("Warning: Category sync failed or returned null for product: " . $product['name']);
        }
      }

      // Add image if available
      if (!empty($product['image'])) {
        $imageUrl = $this->getProductImageUrl($product['image']);
        if ($imageUrl) {
          $productData['images'] = [
            ['src' => $imageUrl]
          ];
        }
      }

      // Check if product already exists in WooCommerce (by SKU)
      $existingProduct = $this->findProductBySku($product['sku']);

      if ($existingProduct) {
        // Update existing product
        $result = $this->client->put('products/' . $existingProduct['id'], $productData);
        return [
          'success' => true,
          'message' => 'Product updated in WooCommerce',
          'woo_id' => $existingProduct['id'],
          'action' => 'updated'
        ];
      } else {
        // Create new product
        $result = $this->client->post('products', $productData);
        return [
          'success' => true,
          'message' => 'Product created in WooCommerce',
          'woo_id' => $result->id ?? null,
          'action' => 'created'
        ];
      }
    } catch (\Automattic\WooCommerce\HttpClient\HttpClientException $e) {
      // Enhanced error logging for WooCommerce-specific errors
      $errorMessage = $e->getMessage();
      $errorDetails = "Product: " . ($product['name'] ?? 'Unknown') . ", SKU: " . ($product['sku'] ?? 'N/A');
      error_log("WooCommerce API error syncing product - {$errorDetails}: {$errorMessage}");

      // Parse common WooCommerce errors for better user feedback
      if (strpos($errorMessage, 'regular_price') !== false) {
        $errorMessage = 'Invalid price format. Please ensure the product has a valid price.';
      } elseif (strpos($errorMessage, 'sku') !== false) {
        $errorMessage = 'SKU error: ' . $errorMessage;
      } elseif (strpos($errorMessage, 'name') !== false) {
        $errorMessage = 'Product name error: ' . $errorMessage;
      }

      return [
        'success' => false,
        'message' => 'Sync failed: ' . $errorMessage
      ];
    } catch (Exception $e) {
      error_log("Error syncing product to WooCommerce: " . $e->getMessage());
      return [
        'success' => false,
        'message' => 'Sync failed: ' . $e->getMessage()
      ];
    }
  }

  /**
   * Validate product data before syncing to WooCommerce
   */
  private function validateProductData($product)
  {
    // Check for required fields
    if (empty($product['name'])) {
      return ['valid' => false, 'message' => 'Product name is required'];
    }

    if (empty($product['sku'])) {
      return ['valid' => false, 'message' => 'Product SKU is required'];
    }

    // Validate price
    if (!isset($product['price']) || $product['price'] === null || $product['price'] === '') {
      return ['valid' => false, 'message' => 'Product price is required'];
    }

    // Ensure price is a valid number
    if (!is_numeric($product['price']) || $product['price'] < 0) {
      return ['valid' => false, 'message' => 'Product price must be a valid positive number'];
    }

    // Validate stock
    if (!isset($product['stock']) || !is_numeric($product['stock']) || $product['stock'] < 0) {
      return ['valid' => false, 'message' => 'Product stock must be a valid positive number'];
    }

    // Validate SKU length (WooCommerce has limits)
    if (strlen($product['sku']) > 100) {
      return ['valid' => false, 'message' => 'Product SKU is too long (max 100 characters)'];
    }

    // Validate name length
    if (strlen($product['name']) > 200) {
      return ['valid' => false, 'message' => 'Product name is too long (max 200 characters)'];
    }

    return ['valid' => true, 'message' => 'Product data is valid'];
  }

  /**
   * Sync multiple products to WooCommerce
   */
  public function syncMultipleProducts($products)
  {
    $results = [];
    $successCount = 0;
    $failCount = 0;

    foreach ($products as $product) {
      $result = $this->syncProduct($product);
      $results[] = [
        'product_id' => $product['id'],
        'product_name' => $product['name'],
        'result' => $result
      ];

      if ($result['success']) {
        $successCount++;
      } else {
        $failCount++;
      }
    }

    return [
      'success' => $failCount === 0,
      'message' => "Synced {$successCount} product(s), {$failCount} failed",
      'total' => count($products),
      'success_count' => $successCount,
      'fail_count' => $failCount,
      'details' => $results
    ];
  }

  /**
   * Find a product in WooCommerce by SKU
   */
  private function findProductBySku($sku)
  {
    try {
      $result = $this->client->get('products', ['sku' => $sku]);

      if (!empty($result) && is_array($result) && count($result) > 0) {
        return [
          'id' => $result[0]->id,
          'name' => $result[0]->name
        ];
      }

      return null;
    } catch (Exception $e) {
      error_log("Error finding product by SKU: " . $e->getMessage());
      return null;
    }
  }

  /**
   * Get all products from WooCommerce
   */
  public function getProducts($page = 1, $perPage = 100)
  {
    try {
      $result = $this->client->get('products', [
        'page' => $page,
        'per_page' => $perPage
      ]);

      return [
        'success' => true,
        'products' => $result,
        'count' => is_array($result) ? count($result) : 0
      ];
    } catch (Exception $e) {
      error_log("Error getting products from WooCommerce: " . $e->getMessage());
      return [
        'success' => false,
        'message' => 'Failed to get products: ' . $e->getMessage()
      ];
    }
  }

  /**
   * Import a product from WooCommerce
   */
  public function importProduct($wooProductId)
  {
    try {
      $wooProduct = $this->client->get('products/' . $wooProductId);

      if (!$wooProduct) {
        return ['success' => false, 'message' => 'Product not found in WooCommerce'];
      }

      $productData = [
        'name' => $wooProduct->name,
        'sku' => $wooProduct->sku ?? '',
        'description' => $wooProduct->description ?? '',
        'price' => $wooProduct->regular_price ?? 0,
        'stock' => $wooProduct->stock_quantity ?? 0,
        'status' => $wooProduct->status === 'publish' ? 'active' : 'inactive',
        'woo_product_id' => $wooProduct->id
      ];

      // Include category information if available
      if (!empty($wooProduct->categories) && is_array($wooProduct->categories) && count($wooProduct->categories) > 0) {
        $productData['category_name'] = $wooProduct->categories[0]->name ?? '';
        $productData['category_description'] = $wooProduct->categories[0]->description ?? '';
      }

      return [
        'success' => true,
        'product' => $productData
      ];
    } catch (Exception $e) {
      error_log("Error importing product from WooCommerce: " . $e->getMessage());
      return [
        'success' => false,
        'message' => 'Import failed: ' . $e->getMessage()
      ];
    }
  }

  /**
   * Delete a product from WooCommerce
   */
  public function deleteProduct($wooProductId)
  {
    try {
      $this->client->delete('products/' . $wooProductId, ['force' => true]);
      return [
        'success' => true,
        'message' => 'Product deleted from WooCommerce'
      ];
    } catch (Exception $e) {
      error_log("Error deleting product from WooCommerce: " . $e->getMessage());
      return [
        'success' => false,
        'message' => 'Delete failed: ' . $e->getMessage()
      ];
    }
  }

  /**
   * Update stock quantity in WooCommerce
   */
  public function updateStock($wooProductId, $quantity)
  {
    try {
      $this->client->put('products/' . $wooProductId, [
        'stock_quantity' => (int)$quantity
      ]);

      return [
        'success' => true,
        'message' => 'Stock updated in WooCommerce'
      ];
    } catch (Exception $e) {
      error_log("Error updating stock in WooCommerce: " . $e->getMessage());
      return [
        'success' => false,
        'message' => 'Stock update failed: ' . $e->getMessage()
      ];
    }
  }

  /**
   * Get product image URL
   */
  private function getProductImageUrl($imagePath)
  {
    if (empty($imagePath)) {
      return null;
    }

    // Get the base URL
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    // Construct the full image URL
    $baseUrl = $protocol . '://' . $host;

    // Clean up the image path
    $imagePath = ltrim($imagePath, '/');

    return $baseUrl . '/inventory/public/uploads/products/' . basename($imagePath);
  }

  /**
   * Get WooCommerce store information
   */
  public function getStoreInfo()
  {
    try {
      // Get basic store info from settings endpoint
      $result = $this->client->get('settings/general');

      return [
        'success' => true,
        'info' => $result
      ];
    } catch (Exception $e) {
      error_log("Error getting store info: " . $e->getMessage());
      return [
        'success' => false,
        'message' => 'Failed to get store info: ' . $e->getMessage()
      ];
    }
  }

  /**
   * Sync a category to WooCommerce
   * Returns the WooCommerce category ID
   */
  public function syncCategory($category)
  {
    try {
      if (empty($category) || empty($category['name'])) {
        return null;
      }

      $categoryData = [
        'name' => $category['name'],
        'description' => $category['description'] ?? '',
        'slug' => $this->generateSlug($category['name'])
      ];

      // Add image if available
      if (!empty($category['image'])) {
        $imageUrl = $this->getCategoryImageUrl($category['image']);
        if ($imageUrl) {
          $categoryData['image'] = ['src' => $imageUrl];
        }
      }

      // Check if category already exists in WooCommerce (by name/slug)
      $existingCategory = $this->findCategoryByName($category['name']);

      if ($existingCategory) {
        // Update existing category
        $this->client->put('products/categories/' . $existingCategory['id'], $categoryData);
        return $existingCategory['id'];
      } else {
        // Create new category
        $result = $this->client->post('products/categories', $categoryData);
        return $result->id ?? null;
      }
    } catch (Exception $e) {
      error_log("Error syncing category to WooCommerce: " . $e->getMessage());
      return null;
    }
  }

  /**
   * Find a category in WooCommerce by name
   */
  private function findCategoryByName($name)
  {
    try {
      $result = $this->client->get('products/categories', ['search' => $name]);

      if (!empty($result) && is_array($result)) {
        foreach ($result as $cat) {
          if (strcasecmp($cat->name, $name) === 0) {
            return [
              'id' => $cat->id,
              'name' => $cat->name,
              'slug' => $cat->slug
            ];
          }
        }
      }

      return null;
    } catch (Exception $e) {
      error_log("Error finding category by name: " . $e->getMessage());
      return null;
    }
  }

  /**
   * Get all categories from WooCommerce
   */
  public function getCategories($page = 1, $perPage = 100)
  {
    try {
      $result = $this->client->get('products/categories', [
        'page' => $page,
        'per_page' => $perPage
      ]);

      return [
        'success' => true,
        'categories' => $result,
        'count' => is_array($result) ? count($result) : 0
      ];
    } catch (Exception $e) {
      error_log("Error getting categories from WooCommerce: " . $e->getMessage());
      return [
        'success' => false,
        'message' => 'Failed to get categories: ' . $e->getMessage()
      ];
    }
  }

  /**
   * Import a category from WooCommerce
   */
  public function importCategory($wooCategoryId)
  {
    try {
      $wooCategory = $this->client->get('products/categories/' . $wooCategoryId);

      if (!$wooCategory) {
        return ['success' => false, 'message' => 'Category not found in WooCommerce'];
      }

      $categoryData = [
        'name' => $wooCategory->name,
        'description' => $wooCategory->description ?? '',
        'slug' => $wooCategory->slug ?? '',
        'woo_category_id' => $wooCategory->id
      ];

      return [
        'success' => true,
        'category' => $categoryData
      ];
    } catch (Exception $e) {
      error_log("Error importing category from WooCommerce: " . $e->getMessage());
      return [
        'success' => false,
        'message' => 'Import failed: ' . $e->getMessage()
      ];
    }
  }

  /**
   * Generate a URL-friendly slug from a category name
   */
  private function generateSlug($name)
  {
    $slug = strtolower($name);
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    $slug = trim($slug, '-');
    return $slug;
  }

  /**
   * Get category image URL
   */
  private function getCategoryImageUrl($imagePath)
  {
    if (empty($imagePath)) {
      return null;
    }

    // Get the base URL
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    // Construct the full image URL
    $baseUrl = $protocol . '://' . $host;

    // Clean up the image path
    $imagePath = ltrim($imagePath, '/');

    return $baseUrl . '/inventory/public/uploads/categories/' . basename($imagePath);
  }
}
