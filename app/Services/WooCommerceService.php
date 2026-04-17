<?php

namespace App\Services;

use Automattic\WooCommerce\Client;
use App\Models\ProductAttribute;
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
  private $appUsername;
  private $appPassword;
  private $enableImageSync = false; // Disabled by default - enable after setting up Application Passwords
  private $attributeModel;
  private $conn;
  private bool $debug = false;
  private ?int $apiId = null;
  private array $categoryCache = [];
  private array $brandCache = [];

  public function __construct($storeUrl, $consumerKey, $consumerSecret, $appPassword = null, $enableImageSync = false, $appUsername = null, $conn = null, $apiId = null)
  {
    $this->storeUrl = rtrim($storeUrl, '/');
    $this->consumerKey = $consumerKey;
    $this->consumerSecret = $consumerSecret;
    $this->appUsername = $appUsername;
    $this->appPassword = $appPassword;
    // Auto-enable image sync when an Application Password is provided
    $this->enableImageSync = ($enableImageSync || !empty($appPassword));

    // Initialize ProductAttribute model if connection provided
    if ($conn) {
      $this->conn = $conn;
      $this->attributeModel = new ProductAttribute($conn);
    }

    $this->apiId = $apiId !== null ? (int)$apiId : null;
    $this->debug = filter_var($_ENV['WOO_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN);

    $this->debugLog("WooCommerceService initialized: Store=" . $this->storeUrl . ", ImageSync=" . ($this->enableImageSync ? 'yes' : 'no'));

    if (!$this->enableImageSync) {
      error_log("WARNING: Image sync is DISABLED. Images will NOT be uploaded to WooCommerce.");
    } elseif (empty($this->appUsername)) {
      error_log("WARNING: App Username is required for image uploads but not set.");
    }

    try {
      $this->client = new Client(
        $this->storeUrl,
        $this->consumerKey,
        $this->consumerSecret,
        [
          'wp_api' => true,
          'version' => 'wc/v3',
          'timeout' => 60, // Increased timeout for image uploads
          'verify_ssl' => false, // Allow testing with self-signed certificates
          'query_string_auth' => true // Use query string auth for better compatibility
        ]
      );
    } catch (Exception $e) {
      error_log("Error initializing WooCommerce client: " . $e->getMessage());
      throw new Exception("Failed to initialize WooCommerce client: " . $e->getMessage());
    }
  }

  /**
   * Write to error_log only when WOO_DEBUG=true
   */
  private function debugLog(string $msg): void
  {
    if ($this->debug) {
      error_log($msg);
    }
  }

  /**
   * Returns true if the given currency differs from the last value pushed to this store.
   * Relies on the settings table keyed by api_id, so it is per-store.
   */
  public function shouldUpdateCurrency(string $currency): bool
  {
    if (!$this->conn || !$this->apiId) {
      return true;
    }
    try {
      $stmt = $this->conn->prepare(
        "SELECT setting_value FROM settings WHERE setting_key = ? AND user_id = 0 LIMIT 1"
      );
      $stmt->execute(["woo_last_currency_{$this->apiId}"]);
      $row = $stmt->fetch(\PDO::FETCH_ASSOC);
      return !$row || $row['setting_value'] !== $currency;
    } catch (\Exception $e) {
      return true;
    }
  }

  /**
   * Persist the last-synced currency so shouldUpdateCurrency() can skip redundant calls.
   */
  public function markCurrencyUpdated(string $currency): void
  {
    if (!$this->conn || !$this->apiId) {
      return;
    }
    try {
      $this->conn->prepare(
        "INSERT INTO settings (setting_key, setting_value, data_type, user_id)
         VALUES (?, ?, 'string', 0)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = CURRENT_TIMESTAMP"
      )->execute(["woo_last_currency_{$this->apiId}", $currency]);
    } catch (\Exception $e) {
      // Non-critical — ignore silently
    }
  }

  /**
   * Enable or disable image synchronization
   */
  public function setImageSync($enable)
  {
    $this->enableImageSync = $enable;
    $this->debugLog($enable ? "Image sync enabled" : "Image sync disabled");
  }

  /**
   * Update WooCommerce store currency setting
   */
  public function updateStoreCurrency($currencyCode)
  {
    try {
      $this->debugLog("Updating WooCommerce store currency to: {$currencyCode}");

      $result = $this->client->post('settings/general/woocommerce_currency', ['value' => $currencyCode]);

      $this->debugLog("Currency update result: " . print_r($result, true));

      return [
        'success' => true,
        'message' => "Store currency updated to {$currencyCode}"
      ];
    } catch (\Automattic\WooCommerce\HttpClient\HttpClientException $e) {
      error_log("Failed to update store currency: " . $e->getMessage());
      return [
        'success' => false,
        'message' => 'Failed to update store currency: ' . $e->getMessage()
      ];
    } catch (Exception $e) {
      error_log("Failed to update store currency: " . $e->getMessage());
      return [
        'success' => false,
        'message' => 'Failed to update store currency: ' . $e->getMessage()
      ];
    }
  }

  /**
   * Create a new shipping class in WooCommerce
   */
  public function createShippingClass($name, $slug = null, $description = null)
  {
    try {
      error_log("Creating shipping class in WooCommerce: {$name}");

      $data = [
        'name' => $name
      ];

      if ($slug) {
        $data['slug'] = $slug;
      }

      if ($description) {
        $data['description'] = $description;
      }

      $result = $this->client->post('products/shipping_classes', $data);

      error_log("Shipping class created: " . print_r($result, true));

      return [
        'success' => true,
        'message' => "Shipping class '{$name}' created successfully",
        'shipping_class' => $result
      ];
    } catch (\Automattic\WooCommerce\HttpClient\HttpClientException $e) {
      error_log("Failed to create shipping class: " . $e->getMessage());
      return [
        'success' => false,
        'message' => 'Failed to create shipping class: ' . $e->getMessage()
      ];
    } catch (Exception $e) {
      error_log("Failed to create shipping class: " . $e->getMessage());
      return [
        'success' => false,
        'message' => 'Failed to create shipping class: ' . $e->getMessage()
      ];
    }
  }

  /**
   * Create a new brand in WooCommerce using the Brands plugin
   * This creates brands directly via the products/brands endpoint
   */
  public function createBrand($name, $slug = null)
  {
    try {
      error_log("Creating brand in WooCommerce (Brands plugin): {$name}");

      // Check if brand already exists in WooCommerce (by name)
      $existingBrand = $this->findBrandByName($name);

      if ($existingBrand) {
        error_log("Brand already exists in WooCommerce: " . print_r($existingBrand, true));
        return [
          'success' => false,
          'message' => 'Brand already exists in WooCommerce'
        ];
      }

      // Prepare brand data
      $brandData = [
        'name' => $name
      ];

      if ($slug) {
        $brandData['slug'] = $slug;
      } else {
        // Auto-generate slug if not provided
        $brandData['slug'] = $this->generateSlug($name);
      }

      // Create new brand using the Brands plugin endpoint
      $result = $this->client->post('products/brands', $brandData);

      error_log("Brand created successfully: " . print_r($result, true));

      return [
        'success' => true,
        'message' => "Brand '{$name}' created successfully",
        'brand' => $result
      ];
    } catch (\Automattic\WooCommerce\HttpClient\HttpClientException $e) {
      error_log("Failed to create brand: " . $e->getMessage());
      return [
        'success' => false,
        'message' => 'Failed to create brand: ' . $e->getMessage()
      ];
    } catch (Exception $e) {
      error_log("Unexpected error creating brand: " . $e->getMessage());
      return [
        'success' => false,
        'message' => 'Failed to create brand: ' . $e->getMessage()
      ];
    }
  }

  /**
   * Create a new product tag in WooCommerce
   */
  public function createTag($name, $slug = null, $description = null)
  {
    try {
      error_log("Creating tag in WooCommerce: {$name}");

      $data = [
        'name' => $name
      ];

      if ($slug) {
        $data['slug'] = $slug;
      }

      if ($description) {
        $data['description'] = $description;
      }

      $result = $this->client->post('products/tags', $data);

      error_log("Tag created: " . print_r($result, true));

      return [
        'success' => true,
        'message' => "Tag '{$name}' created successfully",
        'tag' => $result
      ];
    } catch (\Automattic\WooCommerce\HttpClient\HttpClientException $e) {
      error_log("Failed to create tag: " . $e->getMessage());
      return [
        'success' => false,
        'message' => 'Failed to create tag: ' . $e->getMessage()
      ];
    } catch (Exception $e) {
      error_log("Failed to create tag: " . $e->getMessage());
      return [
        'success' => false,
        'message' => 'Failed to create tag: ' . $e->getMessage()
      ];
    }
  }

  /**
   * Get all brands from WooCommerce
   * Brands are stored as product attributes (pa_brand)
   */
  public function getBrands()
  {
    try {
      $brands = $this->client->get('products/brands', ['per_page' => 100]);
      return array_map(function ($brand) {
        return $brand->name;
      }, $brands);
    } catch (\Automattic\WooCommerce\HttpClient\HttpClientException $e) {
      error_log("Failed to fetch brands: " . $e->getMessage());
      return [];
    } catch (Exception $e) {
      error_log("Failed to fetch brands: " . $e->getMessage());
      return [];
    }
  }

  /**
   * Get all tags from WooCommerce
   */
  public function getTags()
  {
    try {
      $tags = $this->client->get('products/tags', ['per_page' => 100]);
      return array_map(function ($tag) {
        return $tag->name;
      }, $tags);
    } catch (\Automattic\WooCommerce\HttpClient\HttpClientException $e) {
      error_log("Failed to fetch tags: " . $e->getMessage());
      return [];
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
   * Generate hash of product data for change detection
   * Only includes fields that are synced to WooCommerce
   */
  private function generateProductHash($product, $category = null)
  {
    // Create array of all syncable fields
    $syncFields = [
      'name' => $product['name'] ?? '',
      'sku' => $product['sku'] ?? '',
      'description' => strip_tags($product['description'] ?? ''),
      'short_description' => strip_tags($product['short_description'] ?? ''),
      'price' => (string)($product['price'] ?? ''),
      'stock' => (int)($product['stock'] ?? 0),
      'stock_status' => $product['woo_stock_status'] ?? $product['stock_status'] ?? 'instock',
      'backorders' => $product['backorders'] ?? 'no',
      'status' => $product['status'] ?? 'active',
      'product_type' => $product['product_type'] ?? 'simple',
      'featured' => !empty($product['featured']),
      'tax_status' => $product['tax_status'] ?? 'taxable',
      'tax_class' => $product['tax_class'] ?? '',
      'reviews_allowed' => !empty($product['reviews_allowed']),
      'sold_individually' => !empty($product['sold_individually']),
      'currency' => $product['currency'] ?? '',
      'sale_price' => $product['sale_price'] ?? '',
      'sale_date_from' => $product['sale_date_from'] ?? '',
      'sale_date_to' => $product['sale_date_to'] ?? '',
      'low_stock_amount' => $product['low_stock_amount'] ?? '',
      'weight' => $product['weight'] ?? '',
      'length' => $product['length'] ?? '',
      'width' => $product['width'] ?? '',
      'height' => $product['height'] ?? '',
      'shipping_class' => $product['shipping_class'] ?? '',
      'purchase_note' => $product['purchase_note'] ?? '',
      'tags' => $product['tags'] ?? '',
      'brand' => $product['brand'] ?? '',
      'image' => $product['image'] ?? '',
      'gallery_images' => $product['gallery_images'] ?? '',
      'category' => $category ? $category['name'] : '',
      'updated_at' => $product['updated_at'] ?? ''
    ];

    // Include attributes if available
    if ($this->attributeModel && !empty($product['id'])) {
      try {
        $userId = $product['user_id'] ?? null;
        $attributes = $this->attributeModel->getProductAttributes($product['id'], $userId);
        $syncFields['attributes'] = json_encode($attributes);
      } catch (Exception $e) {
        $syncFields['attributes'] = '';
      }
    }

    // Generate MD5 hash of serialized fields
    return md5(json_encode($syncFields));
  }

  /**
   * Build a WooCommerce product payload array from local product + category data.
   * Handles stock, optional fields, category sync (cached), image uploads, attributes, brand.
   * Throws on fatal failures; callers should catch.
   */
  private function buildProductPayload(array $product, ?array $category): array
  {
    $stockStatus    = $product['woo_stock_status'] ?? $product['stock_status'] ?? 'instock';
    $stockQuantity  = ($stockStatus === 'outofstock') ? 0 : (int)$product['stock'];

    $productData = [
      'name'             => $product['name'],
      'sku'              => $product['sku'],
      'description'      => $product['description'] ?? '',
      'short_description'=> $product['short_description'] ?? '',
      'regular_price'    => (string)$product['price'],
      'manage_stock'     => true,
      'stock_quantity'   => $stockQuantity,
      'backorders'       => $product['backorders'] ?? 'no',
      'status'           => $product['status'] === 'published' ? 'publish'
        : (in_array($product['status'], ['draft', 'pending']) ? $product['status']
          : ($product['status'] === 'active' ? 'publish' : 'draft')),
      'type'             => $product['product_type'] ?? 'simple',
      'featured'         => !empty($product['featured']),
      'tax_status'       => $product['tax_status'] ?? 'taxable',
      'reviews_allowed'  => !empty($product['reviews_allowed']),
      'sold_individually'=> !empty($product['sold_individually']),
      'stock_status'     => $stockStatus,
    ];

    if (!empty($product['currency'])) {
      $productData['meta_data'][] = ['key' => '_currency', 'value' => $product['currency']];
    }
    if (!empty($product['sale_price'])) {
      $productData['sale_price'] = (string)$product['sale_price'];
    }
    if (!empty($product['sale_date_from'])) {
      $productData['date_on_sale_from'] = date('Y-m-d', strtotime($product['sale_date_from']));
    }
    if (!empty($product['sale_date_to'])) {
      $productData['date_on_sale_to'] = date('Y-m-d', strtotime($product['sale_date_to']));
    }
    if (!empty($product['low_stock_amount'])) {
      $productData['low_stock_amount'] = (int)$product['low_stock_amount'];
    }
    if (array_key_exists('tax_class', $product)) {
      $productData['tax_class'] = (string)$product['tax_class'];
    }
    if (!empty($product['weight']) || !empty($product['length']) || !empty($product['width']) || !empty($product['height'])) {
      $productData['weight'] = !empty($product['weight']) ? (string)$product['weight'] : '';
      $productData['dimensions'] = [
        'length' => !empty($product['length']) ? (string)$product['length'] : '',
        'width'  => !empty($product['width'])  ? (string)$product['width']  : '',
        'height' => !empty($product['height']) ? (string)$product['height'] : '',
      ];
    }
    if (array_key_exists('shipping_class', $product)) {
      $productData['shipping_class'] = (string)$product['shipping_class'];
      $this->debugLog("shipping_class '{$product['shipping_class']}' for product ID: " . ($product['id'] ?? '?'));
    }
    if (!empty($product['purchase_note'])) {
      $productData['purchase_note'] = $product['purchase_note'];
    }
    if (!empty($product['tags'])) {
      $productData['tags'] = array_map(
        fn($t) => ['name' => trim($t)],
        explode(',', $product['tags'])
      );
    }

    // Category (cached API call)
    if ($category) {
      $wooCategoryId = $this->syncCategory($category);
      if ($wooCategoryId) {
        $productData['categories'] = [['id' => $wooCategoryId]];
      } else {
        error_log("Warning: Category sync failed for product: " . $product['name']);
      }
    }

    // Main image
    if (!empty($product['image']) && $this->enableImageSync) {
      $imageData = $this->prepareProductImage($product['image'], $product['name']);
      if ($imageData) {
        $productData['images'] = [$imageData];
      } else {
        error_log("⚠️ Failed to prepare image for product: " . $product['name'] . " — syncing without image");
      }
    } elseif (empty($product['image']) && $this->enableImageSync) {
      $productData['images'] = []; // clear WooCommerce image when removed from app
    }

    // Gallery images
    if (!empty($product['gallery_images']) && $this->enableImageSync) {
      $galleryImages = is_string($product['gallery_images'])
        ? json_decode($product['gallery_images'], true)
        : $product['gallery_images'];
      if (is_array($galleryImages)) {
        $imageArray = $productData['images'] ?? [];
        foreach ($galleryImages as $idx => $path) {
          $gData = $this->prepareProductImage($path, $product['name'] . ' Gallery ' . ($idx + 1));
          if ($gData) {
            $imageArray[] = $gData;
          }
        }
        if (!empty($imageArray)) {
          $productData['images'] = $imageArray;
        }
      }
    }

    // Attributes
    if ($this->attributeModel && !empty($product['id'])) {
      try {
        $userId     = $product['user_id'] ?? null;
        $attributes = $this->attributeModel->getProductAttributes($product['id'], $userId);
        $wooAttributes = [];
        foreach ($attributes as $attr) {
          if (!empty($product['brand']) && strcasecmp($attr['attribute_name'], 'Brand') === 0) {
            continue;
          }
          $wooAttributes[] = [
            'name'      => $attr['attribute_name'],
            'options'   => array_map(fn($t) => $t['name'], $attr['terms']),
            'visible'   => !empty($attr['is_visible']),
            'variation' => !empty($attr['is_variation']),
          ];
        }
        $productData['attributes'] = $wooAttributes;
      } catch (Exception $e) {
        error_log("Failed to load attributes for product '{$product['name']}': " . $e->getMessage());
      }
    }

    // Brand (cached API call)
    if (!empty($product['brand'])) {
      $wooBrandId = $this->syncBrand($product['brand']);
      if ($wooBrandId) {
        $productData['brands'] = [['id' => $wooBrandId]];
      } else {
        $productData['meta_data']   = $productData['meta_data'] ?? [];
        $productData['meta_data'][] = ['key' => '_brand', 'value' => $product['brand']];
      }
    }

    return $productData;
  }

  /**
   * Sync a product to WooCommerce
   */
  public function syncProduct($product, $category = null, $wooId = null)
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

      // OPTIMIZATION: Check if product needs syncing EARLY (before building payload or API calls)
      // This saves time by skipping unchanged products immediately
      if (!empty($product['id']) && $this->conn) {
        $currentHash = $this->generateProductHash($product, $category);

        // Get last sync info from settings
        try {
          $userId = $product['user_id'] ?? null;
          if ($userId) {
            $sql = "SELECT setting_value FROM settings WHERE setting_key = ? AND user_id = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute(["woo_sync_{$product['id']}", $userId]);
            $result = $stmt->fetch(\PDO::FETCH_ASSOC);

            if ($result) {
              $syncData = json_decode($result['setting_value'], true);
              $lastHash = $syncData['hash'] ?? null;
              $lastWooId = $syncData['woo_id'] ?? null;

              // If hash matches AND we have a WooCommerce ID, product hasn't changed - skip sync
              if ($lastHash === $currentHash && $lastWooId) {
                $this->debugLog("SKIP SYNC - Product '{$product['name']}' unchanged since last sync");
                return [
                  'success' => true,
                  'message' => 'Product unchanged, sync skipped',
                  'woo_id' => $lastWooId,
                  'action' => 'skipped',
                  'hash' => $currentHash
                ];
              } elseif ($lastHash !== $currentHash) {
                $this->debugLog("SYNC NEEDED - Product '{$product['name']}' has changes (hash mismatch)");
              }
            }
          }
        } catch (Exception $e) {
          error_log("Warning: Could not check sync hash early: " . $e->getMessage());
          // Continue with sync if hash check fails
        }
      }

      // Build the WooCommerce-ready payload (categories, images, attributes, brand)
      $productData = $this->buildProductPayload($product, $category);

      $stockStatus   = $product['woo_stock_status'] ?? $product['stock_status'] ?? 'instock';
      $stockQuantity = $productData['stock_quantity'];

      // Determine if we should update or create
      $targetWooId = null;

      // 1. Try to use the provided WooCommerce ID
      if ($wooId) {
        try {
          // Verify it exists
          $this->client->get('products/' . $wooId);
          $targetWooId = $wooId;
        } catch (\Exception $e) {
          $this->debugLog("Provided WooCommerce ID {$wooId} not found, falling back to SKU search.");
        }
      }

      // 2. If no valid ID, try to find by SKU
      if (!$targetWooId) {
        $existingProduct = $this->findProductBySku($product['sku']);
        if ($existingProduct) {
          $targetWooId = $existingProduct['id'];
        }
      }

      $this->debugLog("DEBUG SYNC - Product: {$product['name']}, Stock Status: {$stockStatus}, Qty: {$stockQuantity}");

      if ($targetWooId) {
        // Update existing product
        $result = $this->client->put('products/' . $targetWooId, $productData);

        // Log shipping class result
        if (isset($productData['shipping_class'])) {
          $this->debugLog("Update response shipping_class: '" . ($result->shipping_class ?? 'not set') . "' (Expected: '" . $productData['shipping_class'] . "')");
        }

        // Log image upload result
        if (isset($productData['images']) && empty($result->images)) {
          error_log("WARNING: Product image may have failed to upload for: " . $product['name'] . " (WooCommerce ID: " . $targetWooId . ")");
        }

        // If variable product, sync variations
        if ($product['product_type'] === 'variable' && $this->attributeModel && !empty($product['id'])) {
          $this->syncProductVariations($product['id'], $targetWooId);
        }

        // Generate and return hash for change detection
        $currentHash = $this->generateProductHash($product, $category);

        return [
          'success' => true,
          'message' => 'Product updated in WooCommerce',
          'woo_id' => $targetWooId,
          'action' => 'updated',
          'hash' => $currentHash
        ];
      } else {
        // Create new product
        $result = $this->client->post('products', $productData);

        // Log shipping class result
        if (isset($productData['shipping_class'])) {
          $this->debugLog("Create response shipping_class: '" . ($result->shipping_class ?? 'not set') . "' (Expected: '" . $productData['shipping_class'] . "')");
        }

        // Log image upload result
        if (isset($productData['images']) && empty($result->images)) {
          error_log("WARNING: Product image may have failed to upload for: " . $product['name'] . " (WooCommerce ID: " . ($result->id ?? 'unknown') . ")");
        }

        $wooId = $result->id ?? null;

        // If variable product, sync variations
        if ($wooId && $product['product_type'] === 'variable' && $this->attributeModel && !empty($product['id'])) {
          $this->syncProductVariations($product['id'], $wooId);
        }

        // Generate and return hash for change detection
        $currentHash = $this->generateProductHash($product, $category);

        return [
          'success' => true,
          'message' => 'Product created in WooCommerce',
          'woo_id' => $wooId,
          'action' => 'created',
          'hash' => $currentHash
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
      } elseif (strpos($errorMessage, 'already present in the lookup table') !== false || strpos($errorMessage, 'woocommerce_rest_product_not_created') !== false) {
        error_log("⚠️ SKU CONFLICT: The SKU '{$product['sku']}' exists in WooCommerce's lookup table.");
        error_log("   → This usually happens when a product was deleted but not permanently removed.");
        error_log("   → SOLUTION: Go to WooCommerce → Products → Trash, find and permanently delete products with this SKU.");
        error_log("   → Or sync this product again - it will auto-cleanup trashed products.");
        $errorMessage = 'SKU already exists in WooCommerce trash. Please permanently delete the trashed product and try again.';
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
   * Batch-sync simple (non-variable) products using the WooCommerce batch API.
   *
   * Each item in $items must contain:
   *   'product'   => product row array (must include 'id', 'user_id', 'product_type')
   *   'category'  => category row array or null
   *   'woo_id'    => int|null — known WooCommerce product ID from last sync (or null)
   *   'last_hash' => string|null — hash stored at last sync (used to skip unchanged products)
   *
   * Returns an array of per-product result maps:
   *   ['product_id', 'success', 'woo_id', 'action' => 'skipped'|'created'|'updated'|'failed', 'hash', 'message']
   *
   * Variable products MUST be passed through syncProduct() instead because their
   * variations need a separate sync step that the batch endpoint does not support.
   */
  public function syncProductsBatch(array $items): array
  {
    $toCreate    = [];  // payloads that need a new WooCommerce product
    $toUpdate    = [];  // payloads that update an existing WooCommerce product
    $results     = [];
    $createMeta  = []; // track original product_id + hash per create slot
    $updateMeta  = []; // track original product_id + hash per update slot

    foreach ($items as $item) {
      $product   = $item['product'];
      $category  = $item['category'] ?? null;
      $knownWooId = isset($item['woo_id']) ? (int)$item['woo_id'] : null;
      $lastHash  = $item['last_hash'] ?? null;

      try {
        $validation = $this->validateProductData($product);
        if (!$validation['valid']) {
          $results[] = [
            'product_id' => $product['id'],
            'success'    => false,
            'woo_id'     => null,
            'action'     => 'failed',
            'hash'       => null,
            'message'    => 'Validation: ' . $validation['message'],
          ];
          continue;
        }

        $currentHash = $this->generateProductHash($product, $category);

        // Skip unchanged products when we already have a WooCommerce ID
        if ($lastHash === $currentHash && $knownWooId) {
          $results[] = [
            'product_id' => $product['id'],
            'success'    => true,
            'woo_id'     => $knownWooId,
            'action'     => 'skipped',
            'hash'       => $currentHash,
            'message'    => 'Unchanged, sync skipped',
          ];
          continue;
        }

        $payload = $this->buildProductPayload($product, $category);

        if ($knownWooId) {
          $payload['id']  = $knownWooId;
          $toUpdate[]     = $payload;
          $updateMeta[]   = ['product_id' => $product['id'], 'hash' => $currentHash];
        } else {
          $toCreate[]   = $payload;
          $createMeta[] = ['product_id' => $product['id'], 'hash' => $currentHash];
        }
      } catch (Exception $e) {
        $results[] = [
          'product_id' => $product['id'],
          'success'    => false,
          'woo_id'     => null,
          'action'     => 'failed',
          'hash'       => null,
          'message'    => 'Payload build error: ' . $e->getMessage(),
        ];
      }
    }

    // --- Send creates in chunks of 100 ---
    foreach (array_chunk($toCreate, 100, true) as $chunk) {
      $chunkMeta = array_slice($createMeta, 0, count($chunk));
      $createMeta = array_slice($createMeta, count($chunk));
      try {
        $batchResponse = $this->client->post('products/batch', ['create' => array_values($chunk)]);
        $created = is_object($batchResponse) ? ($batchResponse->create ?? []) : [];
        foreach ($created as $idx => $wooProduct) {
          $meta    = $chunkMeta[$idx] ?? null;
          $wooId   = is_object($wooProduct) ? ($wooProduct->id ?? null) : null;
          $isError = is_object($wooProduct) && isset($wooProduct->error);
          $results[] = [
            'product_id' => $meta['product_id'] ?? null,
            'success'    => !$isError && $wooId,
            'woo_id'     => $wooId,
            'action'     => ($isError || !$wooId) ? 'failed' : 'created',
            'hash'       => $meta['hash'] ?? null,
            'message'    => $isError ? ($wooProduct->error->message ?? 'Batch create error') : 'Product created in WooCommerce',
          ];
        }
      } catch (Exception $e) {
        error_log("WooCommerce batch create error: " . $e->getMessage());
        foreach ($chunkMeta as $meta) {
          $results[] = [
            'product_id' => $meta['product_id'],
            'success'    => false,
            'woo_id'     => null,
            'action'     => 'failed',
            'hash'       => null,
            'message'    => 'Batch create failed: ' . $e->getMessage(),
          ];
        }
      }
    }

    // --- Send updates in chunks of 100 ---
    foreach (array_chunk($toUpdate, 100, true) as $chunk) {
      $chunkMeta = array_slice($updateMeta, 0, count($chunk));
      $updateMeta = array_slice($updateMeta, count($chunk));
      try {
        $batchResponse = $this->client->post('products/batch', ['update' => array_values($chunk)]);
        $updated = is_object($batchResponse) ? ($batchResponse->update ?? []) : [];
        foreach ($updated as $idx => $wooProduct) {
          $meta    = $chunkMeta[$idx] ?? null;
          $wooId   = is_object($wooProduct) ? ($wooProduct->id ?? null) : null;
          $isError = is_object($wooProduct) && isset($wooProduct->error);
          $results[] = [
            'product_id' => $meta['product_id'] ?? null,
            'success'    => !$isError && $wooId,
            'woo_id'     => $wooId,
            'action'     => ($isError || !$wooId) ? 'failed' : 'updated',
            'hash'       => $meta['hash'] ?? null,
            'message'    => $isError ? ($wooProduct->error->message ?? 'Batch update error') : 'Product updated in WooCommerce',
          ];
        }
      } catch (Exception $e) {
        error_log("WooCommerce batch update error: " . $e->getMessage());
        foreach ($chunkMeta as $meta) {
          $results[] = [
            'product_id' => $meta['product_id'],
            'success'    => false,
            'woo_id'     => null,
            'action'     => 'failed',
            'hash'       => null,
            'message'    => 'Batch update failed: ' . $e->getMessage(),
          ];
        }
      }
    }

    return $results;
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
        // Check if product is in trash
        $product = $result[0];
        if (isset($product->status) && $product->status === 'trash') {
          error_log("Product with SKU {$sku} found in trash. WooCommerce ID: {$product->id}");
          // Permanently delete the trashed product to clean up
          try {
            $this->client->delete('products/' . $product->id, ['force' => true]);
            error_log("Permanently deleted trashed product with SKU {$sku}");
            return null; // Product is now completely removed
          } catch (Exception $deleteError) {
            error_log("Failed to delete trashed product: " . $deleteError->getMessage());
          }
        }

        return [
          'id' => $product->id,
          'name' => $product->name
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

      // Debug: Log the full product data to understand the structure
      error_log("WooCommerce product data for ID {$wooProductId}: " . json_encode($wooProduct, JSON_PRETTY_PRINT));

      $productData = [
        'name' => $wooProduct->name,
        'sku' => $wooProduct->sku ?? '',
        'description' => strip_tags($wooProduct->description ?? ''),
        'short_description' => strip_tags($wooProduct->short_description ?? ''),
        'price' => $wooProduct->regular_price ?? 0,
        'sale_price' => !empty($wooProduct->sale_price) ? $wooProduct->sale_price : null,
        'stock' => $wooProduct->stock_quantity ?? 0,
        'low_stock_amount' => !empty($wooProduct->low_stock_amount) ? $wooProduct->low_stock_amount : null,
        'status' => $this->mapWooStatusToLocal($wooProduct->status ?? 'draft'),
        'product_type' => $wooProduct->type ?? 'simple',
        'featured' => !empty($wooProduct->featured) ? 1 : 0,
        'tax_status' => $wooProduct->tax_status ?? 'taxable',
        'tax_class' => $wooProduct->tax_class ?? '',
        'reviews_allowed' => !empty($wooProduct->reviews_allowed) ? 1 : 0,
        'sold_individually' => !empty($wooProduct->sold_individually) ? 1 : 0,
        'weight' => !empty($wooProduct->weight) ? $wooProduct->weight : null,
        'length' => !empty($wooProduct->dimensions->length) ? $wooProduct->dimensions->length : null,
        'width' => !empty($wooProduct->dimensions->width) ? $wooProduct->dimensions->width : null,
        'height' => !empty($wooProduct->dimensions->height) ? $wooProduct->dimensions->height : null,
        'shipping_class' => $wooProduct->shipping_class ?? '',
        'backorders' => $wooProduct->backorders ?? 'no',
        'purchase_note' => $wooProduct->purchase_note ?? '',
        'tags' => !empty($wooProduct->tags) ? implode(', ', array_map(function ($tag) {
          return $tag->name;
        }, $wooProduct->tags)) : '',
        'woo_product_id' => $wooProduct->id
      ];

      // Add sale dates if set
      if (!empty($wooProduct->date_on_sale_from)) {
        $productData['sale_date_from'] = date('Y-m-d', strtotime($wooProduct->date_on_sale_from));
      }
      if (!empty($wooProduct->date_on_sale_to)) {
        $productData['sale_date_to'] = date('Y-m-d', strtotime($wooProduct->date_on_sale_to));
      }

      // Include category information if available
      if (!empty($wooProduct->categories) && is_array($wooProduct->categories) && count($wooProduct->categories) > 0) {
        $productData['category_name'] = $wooProduct->categories[0]->name ?? '';
        $productData['category_description'] = strip_tags($wooProduct->categories[0]->description ?? '');
      }

      // Extract brand from meta_data
      if (!empty($wooProduct->meta_data) && is_array($wooProduct->meta_data)) {
        foreach ($wooProduct->meta_data as $meta) {
          if (isset($meta->key) && $meta->key === '_brand' && !empty($meta->value)) {
            $productData['brand'] = $meta->value;
            error_log("✓ Extracted brand from WooCommerce meta_data: " . $meta->value);
            break;
          }
        }
      }

      // Handle images if available
      if (!empty($wooProduct->images) && is_array($wooProduct->images) && count($wooProduct->images) > 0) {
        $mainImage = $wooProduct->images[0];
        if (!empty($mainImage->src)) {
          error_log("Found main image for product '{$wooProduct->name}': {$mainImage->src}");
          $productData['image'] = $this->downloadImageFromWooCommerce($mainImage->src, $wooProduct->name);
        }

        // Handle gallery images
        $galleryImages = [];
        // Skip the first image as it's the main image
        for ($i = 1; $i < count($wooProduct->images); $i++) {
          $galleryImage = $wooProduct->images[$i];
          if (!empty($galleryImage->src)) {
            // Append index to product name to ensure unique filename if time() is same
            $galleryPath = $this->downloadImageFromWooCommerce($galleryImage->src, $wooProduct->name . '-gallery-' . $i);
            if ($galleryPath) {
              $galleryImages[] = $galleryPath;
            }
          }
        }

        // Always set gallery_images to ensure old data is cleared
        if (!empty($galleryImages)) {
          $productData['gallery_images'] = json_encode($galleryImages);
        } else {
          // Explicitly clear gallery if WooCommerce has no gallery images
          $productData['gallery_images'] = null;
        }
      } elseif (isset($wooProduct->images) && empty($wooProduct->images)) {
        // If images array exists but is empty, the main image was removed in WooCommerce
        error_log("Main image was removed for product '{$wooProduct->name}' - clearing image");
        $productData['image'] = null;
        $productData['gallery_images'] = json_encode([]);
      } else {
        error_log("No images found for product '{$wooProduct->name}'");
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
   * Download image from WooCommerce and save it locally
   * Returns the local image path on success, null on failure
   */
  public function downloadImageFromWooCommerce($imageUrl, $productName = '')
  {
    try {
      if (empty($imageUrl)) {
        return null;
      }

      error_log("Downloading image from WooCommerce: {$imageUrl}");

      // Create uploads directory if it doesn't exist
      $uploadsDir = $this->getPublicDir() . '/uploads/products';
      if (!$this->ensureDirectory($uploadsDir)) {
        error_log("Failed to prepare uploads directory: {$uploadsDir}");
        return null;
      }

      // Get file extension from URL
      $pathInfo = pathinfo(parse_url($imageUrl, PHP_URL_PATH));
      $extension = $pathInfo['extension'] ?? 'jpg';

      // Generate unique filename
      $sanitizedName = $this->sanitizeFileName($productName);
      $uniqueFileName = $sanitizedName . '-' . time() . '.' . $extension;
      $localPath = $uploadsDir . '/' . $uniqueFileName;

      // Download the image
      $imageData = file_get_contents($imageUrl);
      if ($imageData === false) {
        error_log("Failed to download image from: {$imageUrl}");
        return null;
      }

      // Save the image locally
      if (file_put_contents($localPath, $imageData) === false) {
        error_log("Failed to save image to: {$localPath}");
        return null;
      }

      // Verify the image was saved correctly
      if (!file_exists($localPath) || filesize($localPath) === 0) {
        error_log("Image file not saved correctly: {$localPath}");
        return null;
      }

      // Return relative path for database storage
      $relativePath = 'uploads/products/' . $uniqueFileName;
      error_log("Successfully downloaded and saved image: {$relativePath}");
      return $relativePath;
    } catch (Exception $e) {
      error_log("Error downloading image from WooCommerce: " . $e->getMessage());
      return null;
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
   * Prepare product image for upload to WooCommerce
   * Uploads image to WordPress media library first, then returns the media ID
   */
  private function prepareProductImage($imagePath, $productName = '')
  {
    if (empty($imagePath)) {
      return null;
    }

    // Construct the full file path
    // The image path from the database is stored as 'uploads/products/filename.jpg'
    $publicDir = $this->getPublicDir();

    // Handle different path formats
    if (strpos($imagePath, '/') === 0) {
      // Absolute path
      $filePath = $imagePath;
    } elseif (strpos($imagePath, 'uploads/') === 0) {
      // Path starts with 'uploads/' (typical format from ImageUploader)
      $filePath = rtrim($publicDir, '/') . '/' . ltrim($imagePath, '/');
    } elseif (strpos($imagePath, 'http://') === 0 || strpos($imagePath, 'https://') === 0) {
      // Full URL - extract filename and construct local path
      $fileName = basename($imagePath);
      $filePath = rtrim($publicDir, '/') . '/uploads/products/' . $fileName;
    } else {
      // Just filename
      $filePath = rtrim($publicDir, '/') . '/uploads/products/' . basename($imagePath);
    }

    // Check if file exists
    error_log("Preparing image for WooCommerce upload:");
    error_log("  - Original path from DB: " . $imagePath);
    error_log("  - Constructed file path: " . $filePath);
    error_log("  - File exists: " . (file_exists($filePath) ? 'Yes' : 'No'));

    if (!file_exists($filePath)) {
      error_log("ERROR: Product image file not found at: " . $filePath);
      error_log("  - Please verify the image file exists in the uploads directory");
      return null;
    }

    try {
      // Upload to WordPress media library and get the media ID
      $mediaId = $this->uploadToWordPressMedia($filePath, $productName);

      if ($mediaId) {
        error_log("Successfully uploaded product image to WooCommerce media library. Media ID: " . $mediaId);
        return ['id' => $mediaId];
      }

      error_log("Failed to upload product image to WooCommerce media library");
      return null;
    } catch (Exception $e) {
      error_log("Error preparing product image: " . $e->getMessage());
      return null;
    }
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
   * Sync a brand to WooCommerce
   * Returns the WooCommerce brand ID
   */
  public function syncBrand($brandName)
  {
    try {
      if (empty($brandName)) {
        return null;
      }

      $cacheKey = strtolower(trim($brandName));
      if (isset($this->brandCache[$cacheKey])) {
        return $this->brandCache[$cacheKey];
      }

      $brandData = [
        'name' => $brandName,
        'slug' => $this->generateSlug($brandName)
      ];

      // Check if brand already exists in WooCommerce (by name)
      $existingBrand = $this->findBrandByName($brandName);

      if ($existingBrand) {
        $wooId = $existingBrand['id'];
      } else {
        // Create new brand — 'products/brands' is the WooCommerce Brands plugin endpoint
        $result = $this->client->post('products/brands', $brandData);
        $wooId = $result->id ?? null;
      }

      if ($wooId) {
        $this->brandCache[$cacheKey] = $wooId;
      }
      return $wooId;
    } catch (Exception $e) {
      error_log("Error syncing brand to WooCommerce: " . $e->getMessage());
      return null;
    }
  }

  /**
   * Find a brand in WooCommerce by name
   */
  private function findBrandByName($name)
  {
    try {
      $result = $this->client->get('products/brands', ['search' => $name]);

      if (!empty($result) && is_array($result)) {
        foreach ($result as $brand) {
          if (strcasecmp($brand->name, $name) === 0) {
            return [
              'id' => $brand->id,
              'name' => $brand->name,
              'slug' => $brand->slug
            ];
          }
        }
      }

      return null;
    } catch (Exception $e) {
      error_log("Error finding brand by name: " . $e->getMessage());
      return null;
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

      // Return cached ID immediately (saves one API round-trip per repeated category)
      $cacheKey = strtolower(trim($category['name']));
      if (isset($this->categoryCache[$cacheKey])) {
        return $this->categoryCache[$cacheKey];
      }

      $categoryData = [
        'name' => $category['name'],
        'description' => strip_tags($category['description'] ?? ''),
        'slug' => $this->generateSlug($category['name'])
      ];

      // Add image if available and enabled
      if (!empty($category['image']) && $this->enableImageSync) {
        $imageData = $this->prepareCategoryImage($category['image'], $category['name']);
        if ($imageData) {
          $categoryData['image'] = $imageData;
        } else {
          error_log("⚠️ Failed to prepare category image for: " . $category['name']);
        }
      }

      // Check if category already exists in WooCommerce (by name/slug)
      $existingCategory = $this->findCategoryByName($category['name']);

      if ($existingCategory) {
        // Update existing category
        $this->client->put('products/categories/' . $existingCategory['id'], $categoryData);
        $wooId = $existingCategory['id'];
      } else {
        // Create new category
        $result = $this->client->post('products/categories', $categoryData);
        $wooId = $result->id ?? null;
      }

      if ($wooId) {
        $this->categoryCache[$cacheKey] = $wooId;
      }
      return $wooId;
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
   * Get parent product SKU
   */
  private function getParentProductSku($productId)
  {
    try {
      $sql = "SELECT sku FROM products WHERE id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$productId]);
      $result = $stmt->fetch(\PDO::FETCH_ASSOC);
      return $result['sku'] ?? '';
    } catch (\Exception $e) {
      error_log("Error getting parent product SKU: " . $e->getMessage());
      return '';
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
        'description' => strip_tags($wooCategory->description ?? ''),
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
   * Prepare category image for upload to WooCommerce
   * Uploads image to WordPress media library first, then returns the media ID
   */
  private function prepareCategoryImage($imagePath, $categoryName = '')
  {
    if (empty($imagePath)) {
      return null;
    }

    // Construct the full file path
    $uploadsDir = $this->getPublicDir() . '/uploads/categories';
    $filePath = $uploadsDir . '/' . basename($imagePath);

    // Check if file exists
    if (!file_exists($filePath)) {
      error_log("Category image file not found: " . $filePath);
      return null;
    }

    try {
      // Upload to WordPress media library and get the media ID
      $mediaId = $this->uploadToWordPressMedia($filePath, $categoryName);

      if ($mediaId) {
        error_log("Successfully uploaded category image to WooCommerce media library. Media ID: " . $mediaId);
        return ['id' => $mediaId];
      }

      error_log("Failed to upload category image to WooCommerce media library");
      return null;
    } catch (Exception $e) {
      error_log("Error preparing category image: " . $e->getMessage());
      return null;
    }
  }

  /**
   * Sanitize a string to be used as a filename
   */
  private function sanitizeFileName($name)
  {
    // Convert to lowercase
    $name = strtolower($name);
    // Replace spaces and special characters with hyphens
    $name = preg_replace('/[^a-z0-9]+/', '-', $name);
    // Remove leading/trailing hyphens
    $name = trim($name, '-');
    // Limit length
    $name = substr($name, 0, 50);
    return $name;
  }

  private function getPublicDir(): string
  {
    return dirname(__DIR__, 2) . '/public';
  }

  private function ensureDirectory(string $dir): bool
  {
    if (is_dir($dir)) {
      return true;
    }

    return @mkdir($dir, 0755, true) || is_dir($dir);
  }

  /**
   * Upload an image to WordPress media library
   * Returns the media ID on success, null on failure
   */
  private function uploadToWordPressMedia($filePath, $title = '')
  {
    try {
      // Read the image file
      $imageData = file_get_contents($filePath);
      if ($imageData === false) {
        error_log("Failed to read image file: " . $filePath);
        return null;
      }

      // Get file info
      $fileName = basename($filePath);
      $finfo = finfo_open(FILEINFO_MIME_TYPE);
      $mimeType = finfo_file($finfo, $filePath);

      // Generate a unique filename
      $imageName = !empty($title) ? $this->sanitizeFileName($title) : pathinfo($fileName, PATHINFO_FILENAME);
      $extension = pathinfo($fileName, PATHINFO_EXTENSION);
      $uniqueFileName = $imageName . '-' . time() . '.' . $extension;

      // Prepare the multipart form data
      $boundary = '----WebKitFormBoundary' . bin2hex(random_bytes(16));
      $body = '';

      // Add file data
      $body .= "--{$boundary}\r\n";
      $body .= 'Content-Disposition: form-data; name="file"; filename="' . $uniqueFileName . '"' . "\r\n";
      $body .= 'Content-Type: ' . $mimeType . "\r\n\r\n";
      $body .= $imageData . "\r\n";

      // Add title if provided
      if (!empty($title)) {
        $body .= "--{$boundary}\r\n";
        $body .= 'Content-Disposition: form-data; name="title"' . "\r\n\r\n";
        $body .= $title . "\r\n";
      }

      $body .= "--{$boundary}--\r\n";

      // Build the URL with query string authentication
      $url = $this->storeUrl . '/wp-json/wp/v2/media';

      // Use app password if available, otherwise fall back to consumer key/secret
      if ($this->appPassword) {
        // For WordPress Application Passwords, a valid WordPress username is REQUIRED
        if (empty($this->appUsername)) {
          error_log("⚠️ Application Password is set but app_username is missing. Set your WordPress username in Settings → WooCommerce → API Connections.");
          return null;
        }

        $username = $this->appUsername;
        $auth = base64_encode($username . ':' . $this->appPassword);
        error_log("Using Application Password authentication for image upload. Username: {$username}");
      } else {
        // Fall back to WooCommerce API authentication
        $url .= '?consumer_key=' . urlencode($this->consumerKey);
        $url .= '&consumer_secret=' . urlencode($this->consumerSecret);
        error_log("Using WooCommerce API authentication for image upload");
      }

      // Upload using cURL
      $ch = curl_init();
      curl_setopt($ch, CURLOPT_URL, $url);
      curl_setopt($ch, CURLOPT_POST, true);
      curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
      curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
      curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
      curl_setopt($ch, CURLOPT_TIMEOUT, 60);

      // Prepare headers
      $headers = [
        'Content-Type: multipart/form-data; boundary=' . $boundary,
        'Content-Length: ' . strlen($body)
      ];

      // Add Basic Auth header if using app password
      if ($this->appPassword && isset($auth)) {
        $headers[] = 'Authorization: Basic ' . $auth;
      }

      curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

      $response = curl_exec($ch);
      $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
      $curlError = curl_error($ch);

      if ($httpCode === 201) {
        $result = json_decode($response, true);
        $mediaId = $result['id'] ?? null;
        if ($mediaId) {
          error_log("✓ Image uploaded successfully to WooCommerce. Media ID: {$mediaId}, Filename: {$uniqueFileName}");
          return $mediaId;
        }
      }

      // Provide helpful error messages
      if ($httpCode === 401) {
        $responseData = json_decode($response, true);
        $errorCode = $responseData['code'] ?? 'unknown';

        if ($errorCode === 'rest_cannot_create') {
          error_log("⚠️ PERMISSION ERROR: WooCommerce API key lacks permission to upload media.");
          error_log("   → Solution: In WooCommerce admin, go to Settings → Advanced → REST API");
          error_log("   → Edit your API key and ensure permissions are set to 'Read/Write'");
          error_log("   → If using WooCommerce.com, you may need Application Passwords instead");
        } elseif ($errorCode === 'invalid_username') {
          error_log("⚠️ INVALID USERNAME: The provided app_username does not match any WordPress user.");
          error_log("   → Solution: In Settings → WooCommerce → API Connections, set 'Application Username' to the exact WordPress login username associated with the Application Password.");
        } else {
          error_log("⚠️ Authentication failed. HTTP Code: {$httpCode}, Response: {$response}");
        }
      } else {
        error_log("WooCommerce media upload failed. HTTP Code: {$httpCode}, cURL Error: {$curlError}, Response: {$response}");
      }

      return null;
    } catch (Exception $e) {
      error_log("Exception uploading image to WooCommerce: " . $e->getMessage());
      return null;
    }
  }

  /**
   * Get all shipping classes from WooCommerce
   */
  public function getShippingClasses()
  {
    try {
      $classes = $this->client->get('products/shipping_classes');

      // Log available classes for debugging
      error_log("WooCommerceService: Fetched " . count($classes) . " shipping classes.");
      foreach ($classes as $c) {
        error_log(" - Class: " . ($c->name ?? 'unknown') . ", Slug: " . ($c->slug ?? 'unknown') . ", ID: " . ($c->id ?? 'unknown'));
      }

      // Convert objects to arrays for consistent usage in views
      return array_map(function ($item) {
        return (array) $item;
      }, $classes);
    } catch (Exception $e) {
      error_log("Error fetching shipping classes: " . $e->getMessage());
      return [];
    }
  }

  /**
   * Get all tax classes from WooCommerce
   */
  public function getTaxClasses()
  {
    try {
      $classes = $this->client->get('taxes/classes');

      // Log available classes for debugging
      error_log("WooCommerceService: Fetched " . count($classes) . " tax classes.");
      foreach ($classes as $c) {
        error_log(" - Tax Class: " . ($c->name ?? 'unknown') . ", Slug: " . ($c->slug ?? 'unknown'));
      }

      // Convert objects to arrays for consistent usage in views
      $taxClasses = array_map(function ($item) {
        return (array) $item;
      }, $classes);

      // Add "Standard" tax class as it's the default but not always returned by API
      array_unshift($taxClasses, [
        'slug' => '',
        'name' => 'Standard'
      ]);

      return $taxClasses;
    } catch (Exception $e) {
      error_log("Error fetching tax classes: " . $e->getMessage());
      // Return at least the standard tax class
      return [
        ['slug' => '', 'name' => 'Standard']
      ];
    }
  }

  /**
   * Get all shipping zones from WooCommerce
   */
  public function getShippingZones()
  {
    try {
      error_log("WooCommerceService: Fetching shipping zones from endpoint: shipping/zones");
      $zones = $this->client->get('shipping/zones');
      error_log("WooCommerceService: Successfully fetched " . count($zones) . " shipping zones");

      return [
        'success' => true,
        'data' => array_map(function ($item) {
          return (array) $item;
        }, $zones)
      ];
    } catch (\Automattic\WooCommerce\HttpClient\HttpClientException $e) {
      $errorMsg = "WooCommerce API error fetching shipping zones: " . $e->getMessage();
      error_log($errorMsg);
      return [
        'success' => false,
        'error' => 'API Error: ' . $e->getMessage(),
        'data' => []
      ];
    } catch (Exception $e) {
      $errorMsg = "Error fetching shipping zones: " . $e->getMessage();
      error_log($errorMsg);
      return [
        'success' => false,
        'error' => $e->getMessage(),
        'data' => []
      ];
    }
  }

  /**
   * Get shipping methods for a specific zone
   */
  public function getShippingMethodsForZone($zoneId)
  {
    try {
      error_log("WooCommerceService: Fetching shipping methods for zone {$zoneId}");
      $methods = $this->client->get("shipping/zones/{$zoneId}/methods");
      error_log("WooCommerceService: Found " . count($methods) . " methods for zone {$zoneId}");

      return [
        'success' => true,
        'data' => array_map(function ($item) {
          return (array) $item;
        }, $methods)
      ];
    } catch (\Automattic\WooCommerce\HttpClient\HttpClientException $e) {
      error_log("WooCommerce API error fetching methods for zone {$zoneId}: " . $e->getMessage());
      return [
        'success' => false,
        'error' => 'API Error: ' . $e->getMessage(),
        'data' => []
      ];
    } catch (Exception $e) {
      error_log("Error fetching shipping methods for zone {$zoneId}: " . $e->getMessage());
      return [
        'success' => false,
        'error' => $e->getMessage(),
        'data' => []
      ];
    }
  }

  /**
   * Get all shipping methods across all zones
   */
  public function getAllShippingMethods()
  {
    try {
      error_log("WooCommerceService: Starting to fetch all shipping methods");

      $zonesResult = $this->getShippingZones();

      if (!$zonesResult['success']) {
        error_log("WooCommerceService: Failed to fetch shipping zones: " . ($zonesResult['error'] ?? 'Unknown error'));
        return [
          'success' => false,
          'error' => $zonesResult['error'] ?? 'Failed to fetch shipping zones',
          'data' => []
        ];
      }

      $zones = $zonesResult['data'];

      if (empty($zones)) {
        error_log("WooCommerceService: No shipping zones configured in WooCommerce");
        return [
          'success' => true,
          'data' => [],
          'message' => 'No shipping zones configured'
        ];
      }

      $allMethods = [];
      $errors = [];

      foreach ($zones as $zone) {
        $methodsResult = $this->getShippingMethodsForZone($zone['id']);

        if ($methodsResult['success']) {
          foreach ($methodsResult['data'] as $method) {
            $method['zone_name'] = $zone['name'];
            $method['zone_id'] = $zone['id'];
            $allMethods[] = $method;
          }
        } else {
          $errors[] = "Zone '{$zone['name']}': " . ($methodsResult['error'] ?? 'Unknown error');
        }
      }

      error_log("WooCommerceService: Successfully fetched " . count($allMethods) . " total shipping methods");

      return [
        'success' => true,
        'data' => $allMethods,
        'errors' => $errors
      ];
    } catch (Exception $e) {
      $errorMsg = "Error fetching all shipping methods: " . $e->getMessage();
      error_log($errorMsg);
      return [
        'success' => false,
        'error' => $e->getMessage(),
        'data' => []
      ];
    }
  }

  /**
   * Create a new shipping method in a specific zone
   */
  public function createShippingMethod($zoneId, $methodType, $title, $enabled = true)
  {
    try {
      error_log("Creating shipping method in zone {$zoneId}: {$title}");

      $data = [
        'method_id' => $methodType,
        'enabled' => $enabled
      ];

      $result = $this->client->post("shipping/zones/{$zoneId}/methods", $data);

      // Update the method title if provided
      if ($title && isset($result->instance_id)) {
        $this->client->put("shipping/zones/{$zoneId}/methods/{$result->instance_id}", [
          'settings' => [
            'title' => ['value' => $title]
          ]
        ]);
      }

      error_log("Shipping method created: " . print_r($result, true));

      return [
        'success' => true,
        'message' => "Shipping method '{$title}' created successfully",
        'method' => $result
      ];
    } catch (\Automattic\WooCommerce\HttpClient\HttpClientException $e) {
      error_log("Failed to create shipping method: " . $e->getMessage());
      return [
        'success' => false,
        'message' => 'Failed to create shipping method: ' . $e->getMessage()
      ];
    } catch (Exception $e) {
      error_log("Unexpected error creating shipping method: " . $e->getMessage());
      return [
        'success' => false,
        'message' => 'Failed to create shipping method: ' . $e->getMessage()
      ];
    }
  }

  /**
   * Map WooCommerce status to local status
   */
  public function mapWooStatusToLocal($wooStatus)
  {
    switch ($wooStatus) {
      case 'publish':
        return 'published';
      case 'pending':
        return 'pending';
      case 'draft':
        return 'draft';
      case 'private':
        return 'inactive';
      case 'future':
        return 'pending';
      default:
        return 'draft';
    }
  }

  /**
   * Create a webhook in WooCommerce
   *
   * @param string $topic Webhook topic (e.g., 'product.created', 'product.updated', 'product.deleted')
   * @param string $deliveryUrl URL to receive webhook notifications
   * @param string $secret Secret for signature validation
   * @param string $name Optional name for the webhook
   * @return array Result with webhook data or error
   */
  public function createWebhook($topic, $deliveryUrl, $secret, $name = null)
  {
    try {
      $data = [
        'name' => $name ?? "Inventory System - {$topic}",
        'topic' => $topic,
        'delivery_url' => $deliveryUrl,
        'secret' => $secret,
        'status' => 'active'
      ];

      $result = $this->client->post('webhooks', $data);

      return [
        'success' => true,
        'webhook' => (array)$result,
        'message' => 'Webhook created successfully'
      ];
    } catch (\Automattic\WooCommerce\HttpClient\HttpClientException $e) {
      error_log("WooCommerce webhook creation failed: " . $e->getMessage());
      return [
        'success' => false,
        'message' => 'Failed to create webhook: ' . $e->getMessage()
      ];
    } catch (Exception $e) {
      error_log("WooCommerce webhook creation error: " . $e->getMessage());
      return [
        'success' => false,
        'message' => $e->getMessage()
      ];
    }
  }

  /**
   * Get all webhooks from WooCommerce
   *
   * @return array List of webhooks or empty array on error
   */
  public function getWebhooks()
  {
    try {
      $webhooks = $this->client->get('webhooks');

      return array_map(function ($item) {
        return (array) $item;
      }, $webhooks);
    } catch (Exception $e) {
      error_log("Error fetching webhooks: " . $e->getMessage());
      return [];
    }
  }

  /**
   * Get a specific webhook by ID
   *
   * @param int $webhookId WooCommerce webhook ID
   * @return array|null Webhook data or null on error
   */
  public function getWebhook($webhookId)
  {
    try {
      $webhook = $this->client->get("webhooks/{$webhookId}");
      return (array)$webhook;
    } catch (Exception $e) {
      error_log("Error fetching webhook {$webhookId}: " . $e->getMessage());
      return null;
    }
  }

  /**
   * Update a webhook in WooCommerce
   *
   * @param int $webhookId WooCommerce webhook ID
   * @param array $data Data to update
   * @return array Result with success status
   */
  public function updateWebhook($webhookId, $data)
  {
    try {
      $result = $this->client->put("webhooks/{$webhookId}", $data);

      return [
        'success' => true,
        'webhook' => (array)$result,
        'message' => 'Webhook updated successfully'
      ];
    } catch (Exception $e) {
      error_log("Error updating webhook {$webhookId}: " . $e->getMessage());
      return [
        'success' => false,
        'message' => $e->getMessage()
      ];
    }
  }

  /**
   * Delete a webhook from WooCommerce
   *
   * @param int $webhookId WooCommerce webhook ID
   * @return array Result with success status
   */
  public function deleteWebhook($webhookId)
  {
    try {
      $this->client->delete("webhooks/{$webhookId}", ['force' => true]);

      return [
        'success' => true,
        'message' => 'Webhook deleted successfully'
      ];
    } catch (Exception $e) {
      error_log("Error deleting webhook {$webhookId}: " . $e->getMessage());
      return [
        'success' => false,
        'message' => $e->getMessage()
      ];
    }
  }

  /**
   * Register all standard webhooks for inventory synchronization
   *
   * @param string $deliveryUrl Base URL to receive webhooks
   * @param string $secret Secret for signature validation
   * @return array Results of webhook creation
   */
  public function registerInventoryWebhooks($deliveryUrl, $secret)
  {
    $topics = [
      'product.created',
      'product.updated',
      'product.deleted',
      'product.restored'
    ];

    $results = [];

    foreach ($topics as $topic) {
      $result = $this->createWebhook($topic, $deliveryUrl, $secret);
      $results[$topic] = $result;

      if ($result['success']) {
        error_log("Successfully registered webhook: {$topic}");
      } else {
        error_log("Failed to register webhook: {$topic} - " . $result['message']);
      }
    }

    return $results;
  }

  /**
   * Sync product variations to WooCommerce
   * Syncs all variations for a variable product
   * Also deletes variations from WooCommerce that no longer exist in the app
   *
   * @param int $productId Local product ID
   * @param int $wooProductId WooCommerce product ID
   * @return array Result with success status
   */
  public function syncProductVariations($productId, $wooProductId)
  {
    if (!$this->attributeModel) {
      error_log("AttributeModel not initialized - cannot sync variations");
      return ['success' => false, 'message' => 'AttributeModel not initialized'];
    }

    try {
      error_log("Syncing variations for product ID: {$productId} to WooCommerce ID: {$wooProductId}");

      // Get all variations from local database
      $variations = $this->attributeModel->getProductVariations($productId);

      // Get all existing variations from WooCommerce
      $wooVariations = [];
      try {
        $wooVariations = $this->client->get("products/{$wooProductId}/variations", ['per_page' => 100]);
        error_log("Found " . count($wooVariations) . " existing variations in WooCommerce");
      } catch (\Exception $e) {
        error_log("Could not fetch existing WooCommerce variations: " . $e->getMessage());
      }

      // Build a set of WooCommerce variation IDs that should exist (from local database)
      $localWooVariationIds = [];
      foreach ($variations as $variation) {
        if (!empty($variation['woocommerce_variation_id'])) {
          $localWooVariationIds[] = $variation['woocommerce_variation_id'];
        }
      }

      error_log("Variation Deletion Check - Local variations count: " . count($variations));
      error_log("Variation Deletion Check - Local WooCommerce variation IDs: " . json_encode($localWooVariationIds));
      error_log("Variation Deletion Check - WooCommerce variations count: " . count($wooVariations));

      // Delete variations from WooCommerce that no longer exist in local database
      $deletedCount = 0;
      foreach ($wooVariations as $wooVar) {
        $wooVarId = $wooVar->id ?? null;
        error_log("Variation Deletion Check - Checking WooCommerce variation ID: {$wooVarId}");
        if ($wooVarId && !in_array($wooVarId, $localWooVariationIds)) {
          try {
            error_log("Deleting variation from WooCommerce - ID: {$wooVarId} (no longer exists in app)");
            $this->client->delete("products/{$wooProductId}/variations/{$wooVarId}", ['force' => true]);
            error_log("✓ Successfully deleted variation ID: {$wooVarId} from WooCommerce");
            $deletedCount++;
          } catch (\Exception $e) {
            error_log("⚠ Failed to delete variation {$wooVarId} from WooCommerce: " . $e->getMessage());
          }
        } else {
          error_log("Variation Deletion Check - Keeping WooCommerce variation ID: {$wooVarId} (exists in app)");
        }
      }

      if ($deletedCount > 0) {
        error_log("Deleted {$deletedCount} variations from WooCommerce that were removed from app");
      }

      if (empty($variations)) {
        error_log("No variations found in app for product ID: {$productId}");
        return [
          'success' => true,
          'message' => $deletedCount > 0 ? "Deleted {$deletedCount} variations from WooCommerce" : 'No variations to sync',
          'deleted_count' => $deletedCount
        ];
      }

      error_log("Found " . count($variations) . " variations to sync from app");

      $syncedCount = 0;
      $errors = [];

      foreach ($variations as $variation) {
        try {
          // Prepare SKU - make it unique by appending attribute values
          $variationSku = !empty($variation['sku']) ? trim($variation['sku']) : '';

          // Build attribute suffix for SKU uniqueness
          $attributeSuffix = [];
          if (!empty($variation['attributes']) && is_array($variation['attributes'])) {
            foreach ($variation['attributes'] as $attr) {
              $value = $attr['value'] ?? $attr['term_name'] ?? '';
              if (!empty($value)) {
                // Sanitize and uppercase the value for SKU
                $sanitizedValue = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $value));
                $attributeSuffix[] = $sanitizedValue;
              }
            }
          }

          // Generate SKU: If base SKU exists, append attributes; otherwise use parent SKU + attributes
          // But only if the SKU doesn't already contain the attribute suffix
          if (!empty($attributeSuffix)) {
            $suffix = implode('-', $attributeSuffix);

            if (!empty($variationSku)) {
              // Check if SKU already ends with the attribute suffix (to avoid duplicates)
              if (!preg_match('/-' . preg_quote($suffix, '/') . '$/i', $variationSku)) {
                // Base SKU exists but doesn't have suffix - append it
                $variationSku .= '-' . $suffix;
                error_log("Variation SKU Generation - Appended suffix to base SKU: $variationSku");
              } else {
                error_log("Variation SKU Generation - SKU already has suffix, using as-is: $variationSku");
              }
            } else {
              // No base SKU - use parent product SKU or generate from attributes
              $parentSku = $this->getParentProductSku($productId);
              if (!empty($parentSku)) {
                $variationSku = $parentSku . '-' . $suffix;
                error_log("Variation SKU Generation - Using parent SKU '$parentSku' with suffix: $variationSku");
              } else {
                // Fallback: just use attribute values
                $variationSku = $suffix;
                error_log("Variation SKU Generation - Using attribute-only SKU: $variationSku");
              }
            }
          } else {
            error_log("Variation SKU Generation - No attribute suffix available, SKU: " . ($variationSku ?: 'empty'));
          }

          // Get stock status for variation
          $varStockStatus = $variation['stock_status'] ?? 'instock';

          // If stock status is outofstock, set stock quantity to 0 in WooCommerce
          $varStockQuantity = ($varStockStatus === 'outofstock') ? 0 : (int)($variation['stock_quantity'] ?? 0);

          $variationData = [
            'regular_price' => (string)($variation['regular_price'] ?? '0'),
            'sale_price' => !empty($variation['sale_price']) ? (string)$variation['sale_price'] : '',
            'stock_quantity' => $varStockQuantity,
            'stock_status' => $varStockStatus,
            'manage_stock' => true,  // Set to true to enable stock management for variations
            'backorders' => $variation['backorders'] ?? 'no',
            'weight' => !empty($variation['weight']) ? (string)$variation['weight'] : '',
            'dimensions' => [
              'length' => !empty($variation['length']) ? (string)$variation['length'] : '',
              'width' => !empty($variation['width']) ? (string)$variation['width'] : '',
              'height' => !empty($variation['height']) ? (string)$variation['height'] : ''
            ],
            'description' => strip_tags($variation['description'] ?? ''),
            'status' => !empty($variation['enabled']) ? 'publish' : 'private'
          ];

          // Add low stock amount if set
          if (!empty($variation['low_stock_amount'])) {
            $variationData['low_stock_amount'] = (int)$variation['low_stock_amount'];
          }

          // Add tax class if present
          if (array_key_exists('tax_class', $variation)) {
            $variationData['tax_class'] = (string)($variation['tax_class'] ?? '');
          }

          // Add shipping class if present
          if (array_key_exists('shipping_class', $variation)) {
            $variationData['shipping_class'] = (string)($variation['shipping_class'] ?? '');
            $this->debugLog("Adding shipping_class to variation payload: '{$variationData['shipping_class']}' for variation ID: " . ($variation['id'] ?? 'unknown'));
          }

          // Only add SKU if not empty to avoid conflicts
          if (!empty($variationSku)) {
            $variationData['sku'] = $variationSku;
          }

          // Add image if available
          error_log("Variation Image Sync Debug - Variation ID: " . ($variation['id'] ?? 'unknown'));
          error_log("  - SKU: " . ($variationSku ?: 'empty (will be auto-generated by WooCommerce)'));
          error_log("  - Image path: " . ($variation['image'] ?? 'empty'));
          error_log("  - Image sync enabled: " . ($this->enableImageSync ? 'yes' : 'no'));

          if (!empty($variation['image']) && $this->enableImageSync) {
            error_log("  - Attempting to prepare variation image...");
            $imageData = $this->prepareProductImage($variation['image'], 'Variation Image');
            if ($imageData) {
              // WooCommerce variations expect the image object with 'id' key
              $variationData['image'] = $imageData;
              error_log("  ✓ Successfully added image to variation (Media ID: " . $imageData['id'] . ")");
            } else {
              error_log("  ✗ Failed to prepare image for variation ID: " . ($variation['id'] ?? 'unknown'));
            }
          } elseif (empty($variation['image']) && $this->enableImageSync) {
            // Explicitly clear the variation image in WooCommerce when removed from app
            error_log("  ℹ Variation image removed - clearing WooCommerce variation image");
            $variationData['image'] = null;
          } elseif (!empty($variation['image']) && !$this->enableImageSync) {
            error_log("  ✗ Image sync disabled for variation - cannot sync image");
            error_log("  → To enable: Set up WordPress Application Password in WooCommerce API settings");
          } elseif (empty($variation['image'])) {
            error_log("  ℹ No image found for this variation");
          }

          // Add attributes for this variation
          if (!empty($variation['attributes']) && is_array($variation['attributes'])) {
            $wooAttributes = [];
            foreach ($variation['attributes'] as $attr) {
              $wooAttributes[] = [
                'name' => $attr['attribute_name'] ?? '',
                'option' => $attr['value'] ?? $attr['term_name'] ?? ''
              ];
            }
            $variationData['attributes'] = $wooAttributes;
          }

          // Check if variation already exists in WooCommerce
          $wooVariationId = $variation['woocommerce_variation_id'] ?? null;

          if ($wooVariationId) {
            try {
              // Update existing variation
              error_log("Updating variation in WooCommerce - WooCommerce Variation ID: {$wooVariationId}");
              if (isset($variationData['image'])) {
                if ($variationData['image'] === null) {
                  error_log("  - Clearing variation image (sending null)");
                } elseif (is_array($variationData['image']) && isset($variationData['image']['id'])) {
                  error_log("  - Sending image with Media ID: " . $variationData['image']['id']);
                }
              }
              $result = $this->client->put("products/{$wooProductId}/variations/{$wooVariationId}", $variationData);
              error_log("✓ Successfully updated variation ID: {$wooVariationId}");
              if (isset($result->image) && isset($result->image->id)) {
                error_log("  - WooCommerce confirmed image: Media ID " . $result->image->id);
              } elseif (empty($result->image) && $variationData['image'] === null) {
                error_log("  ✓ WooCommerce confirmed image cleared");
              } elseif (isset($variationData['image']) && is_array($variationData['image'])) {
                error_log("  ⚠ WARNING: Image was sent but not confirmed in response");
              }
              $syncedCount++;
            } catch (\Exception $e) {
              // If variation doesn't exist, create it
              error_log("Variation {$wooVariationId} not found, creating new one: " . $e->getMessage());
              $result = $this->client->post("products/{$wooProductId}/variations", $variationData);
              $newWooVariationId = $result->id ?? null;

              if ($newWooVariationId) {
                // Update local database with new WooCommerce variation ID and unique SKU
                $this->attributeModel->updateVariation($variation['id'], [
                  'woocommerce_variation_id' => $newWooVariationId,
                  'sku' => $variationSku,
                  'regular_price' => $variation['regular_price'],
                  'sale_price' => $variation['sale_price'],
                  'stock_quantity' => $variation['stock_quantity'],
                  'stock_status' => $variation['stock_status'],
                  'manage_stock' => $variation['manage_stock'],
                  'weight' => $variation['weight'],
                  'length' => $variation['length'],
                  'width' => $variation['width'],
                  'height' => $variation['height'],
                  'image' => $variation['image'],
                  'description' => $variation['description'],
                  'enabled' => $variation['enabled']
                ]);
                error_log("Created new variation with WooCommerce ID: {$newWooVariationId}");

                // Mark this variation as updated from app to prevent webhook processing
                \App\Services\WebhookService::markAppUpdate('variation', $newWooVariationId);

                $syncedCount++;
              }
            }
          } else {
            // No WooCommerce variation ID in local DB - try to find existing variation or create new one
            error_log("No WooCommerce variation ID in local DB - checking if variation exists in WooCommerce");

            // Try to find existing variation by SKU or attributes
            $existingWooVariationId = null;
            try {
              $existingVariations = $this->client->get("products/{$wooProductId}/variations", ['per_page' => 100]);

              // Try to match by SKU first if we have one
              if (!empty($variationSku)) {
                foreach ($existingVariations as $existingVar) {
                  if (isset($existingVar->sku) && $existingVar->sku === $variationSku) {
                    $existingWooVariationId = $existingVar->id;
                    error_log("Found existing variation by SKU: {$variationSku}, WooCommerce ID: {$existingWooVariationId}");
                    break;
                  }
                }
              }

              // If not found by SKU, try to match by attributes
              if (!$existingWooVariationId && !empty($variation['attributes'])) {
                foreach ($existingVariations as $existingVar) {
                  $match = true;
                  foreach ($variation['attributes'] as $localAttr) {
                    $attrName = $localAttr['attribute_name'] ?? '';
                    $attrValue = $localAttr['value'] ?? $localAttr['term_name'] ?? '';

                    $foundMatch = false;
                    foreach ($existingVar->attributes as $wooAttr) {
                      if (strcasecmp($wooAttr->name, $attrName) === 0 && strcasecmp($wooAttr->option, $attrValue) === 0) {
                        $foundMatch = true;
                        break;
                      }
                    }

                    if (!$foundMatch) {
                      $match = false;
                      break;
                    }
                  }

                  if ($match) {
                    $existingWooVariationId = $existingVar->id;
                    error_log("Found existing variation by attributes, WooCommerce ID: {$existingWooVariationId}");
                    break;
                  }
                }
              }
            } catch (\Exception $e) {
              error_log("Could not fetch existing variations: " . $e->getMessage());
            }

            if ($existingWooVariationId) {
              // Update existing variation
              error_log("Updating existing variation in WooCommerce - WooCommerce Variation ID: {$existingWooVariationId}");
              if (isset($variationData['image'])) {
                if ($variationData['image'] === null) {
                  error_log("  - Clearing variation image (sending null)");
                } elseif (is_array($variationData['image']) && isset($variationData['image']['id'])) {
                  error_log("  - Sending image with Media ID: " . $variationData['image']['id']);
                }
              }
              try {
                $result = $this->client->put("products/{$wooProductId}/variations/{$existingWooVariationId}", $variationData);
                error_log("✓ Successfully updated variation ID: {$existingWooVariationId}");
                if (isset($result->image) && isset($result->image->id)) {
                  error_log("  - WooCommerce confirmed image: Media ID " . $result->image->id);
                } elseif (empty($result->image) && $variationData['image'] === null) {
                  error_log("  ✓ WooCommerce confirmed image cleared");
                } elseif (isset($variationData['image']) && is_array($variationData['image'])) {
                  error_log("  ⚠ WARNING: Image was sent but not confirmed in response");
                }

                // Update local database with WooCommerce variation ID and unique SKU
                $this->attributeModel->updateVariation($variation['id'], [
                  'woocommerce_variation_id' => $existingWooVariationId,
                  'sku' => $variationSku,
                  'regular_price' => $variation['regular_price'],
                  'sale_price' => $variation['sale_price'],
                  'stock_quantity' => $variation['stock_quantity'],
                  'stock_status' => $variation['stock_status'],
                  'manage_stock' => $variation['manage_stock'],
                  'weight' => $variation['weight'],
                  'length' => $variation['length'],
                  'width' => $variation['width'],
                  'height' => $variation['height'],
                  'image' => $variation['image'],
                  'description' => $variation['description'],
                  'enabled' => $variation['enabled']
                ]);

                // Mark this variation as updated from app to prevent webhook processing
                \App\Services\WebhookService::markAppUpdate('variation', $existingWooVariationId);

                $syncedCount++;
              } catch (\Exception $e) {
                $errorMsg = "Failed to update existing variation {$existingWooVariationId}: " . $e->getMessage();
                error_log($errorMsg);
                $errors[] = $errorMsg;
              }
            } else {
              // Create new variation
              error_log("Creating new variation in WooCommerce");
              if (isset($variationData['image'])) {
                if ($variationData['image'] === null) {
                  error_log("  - No image for new variation");
                } elseif (is_array($variationData['image']) && isset($variationData['image']['id'])) {
                  error_log("  - Sending image with Media ID: " . $variationData['image']['id']);
                }
              }
              $result = $this->client->post("products/{$wooProductId}/variations", $variationData);
              $newWooVariationId = $result->id ?? null;
              if ($newWooVariationId) {
                error_log("✓ Successfully created variation with WooCommerce ID: {$newWooVariationId}");
                if (isset($result->image) && isset($result->image->id)) {
                  error_log("  - WooCommerce confirmed image: Media ID " . $result->image->id);
                } elseif (isset($variationData['image']) && is_array($variationData['image'])) {
                  error_log("  ⚠ WARNING: Image was sent but not confirmed in response");
                }

                // Update local database with new WooCommerce variation ID and unique SKU
                $this->attributeModel->updateVariation($variation['id'], [
                  'woocommerce_variation_id' => $newWooVariationId,
                  'sku' => $variationSku,
                  'regular_price' => $variation['regular_price'],
                  'sale_price' => $variation['sale_price'],
                  'stock_quantity' => $variation['stock_quantity'],
                  'stock_status' => $variation['stock_status'],
                  'manage_stock' => $variation['manage_stock'],
                  'weight' => $variation['weight'],
                  'length' => $variation['length'],
                  'width' => $variation['width'],
                  'height' => $variation['height'],
                  'image' => $variation['image'],
                  'description' => $variation['description'],
                  'enabled' => $variation['enabled']
                ]);
                error_log("Created new variation with WooCommerce ID: {$newWooVariationId}");

                // Mark this variation as updated from app to prevent webhook processing
                \App\Services\WebhookService::markAppUpdate('variation', $newWooVariationId);

                $syncedCount++;
              }
            }
          }
        } catch (\Exception $e) {
          $errorMsg = "Failed to sync variation " . ($variation['id'] ?? 'unknown') . ": " . $e->getMessage();
          error_log($errorMsg);
          $errors[] = $errorMsg;
        }
      }

      $message = "Synced {$syncedCount} of " . count($variations) . " variations";
      if ($deletedCount > 0) {
        $message .= ", deleted {$deletedCount} from WooCommerce";
      }
      if (!empty($errors)) {
        $message .= " with " . count($errors) . " errors";
      }

      error_log($message);

      return [
        'success' => $syncedCount > 0 || $deletedCount > 0,
        'message' => $message,
        'synced_count' => $syncedCount,
        'deleted_count' => $deletedCount,
        'total_count' => count($variations),
        'errors' => $errors
      ];
    } catch (\Exception $e) {
      error_log("Error syncing variations: " . $e->getMessage());
      return [
        'success' => false,
        'message' => 'Failed to sync variations: ' . $e->getMessage()
      ];
    }
  }

  /**
   * Get WooCommerce attribute ID by name
   */
  private function getAttributeIdByName($name)
  {
    try {
      // Fetch attributes (default limit is 10, might need more)
      // We cache this in a static variable to avoid repeated calls in the same request
      static $cachedAttributes = null;

      if ($cachedAttributes === null) {
        $cachedAttributes = $this->client->get('products/attributes', ['per_page' => 100]);
      }

      foreach ($cachedAttributes as $attribute) {
        if (strcasecmp($attribute->name, $name) === 0) {
          return $attribute->id;
        }
      }
    } catch (\Exception $e) {
      error_log("Failed to fetch attributes: " . $e->getMessage());
    }
    return 0;
  }
}
