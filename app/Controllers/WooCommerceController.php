<?php

namespace App\Controllers;

use App\Models\WooCommerceAPI;
use App\Models\WooSyncJob;
use App\Models\Product;
use App\Models\Category;
use App\Models\ProductAttribute;
use App\Services\WooProductImportRunner;
use App\Services\WooProductSyncRunner;
use App\Services\WooCommerceService;
use App\Services\WebhookService;
use App\Helpers\ApiRateLimiter;
use Exception;

/**
 * WooCommerceController
 * Handles WooCommerce integration operations
 */
class WooCommerceController extends BaseController
{
  private $wooApiModel;
  private $productModel;
  private $categoryModel;
  private $attributeModel;
  private $webhookService;
  private $syncJobModel;

  public function __construct($conn)
  {
    parent::__construct($conn);
    $userId = $_SESSION['user_id'] ?? null;
    $this->wooApiModel = new WooCommerceAPI($conn, $userId);
    $this->productModel = new Product($conn);
    $this->categoryModel = new Category($conn);
    $this->attributeModel = new ProductAttribute($conn);
    $this->webhookService = new WebhookService($userId);
    $this->syncJobModel = new WooSyncJob($conn);

    try {
      $this->syncJobModel->ensureTablesExist();
    } catch (Exception $e) {
      error_log('Failed to ensure WooCommerce sync job tables: ' . $e->getMessage());
    }
  }

  /**
   * Get all WooCommerce API configurations
   */
  public function getApis()
  {
    $userId = $this->requireAuth();

    try {
      $apis = $this->wooApiModel->getAll();
      $webhookModel = new \App\Models\WooCommerceWebhook($userId);

      // Mask the consumer secret and app password for security, but keep consumer_key for editing
      foreach ($apis as &$api) {
        $api['consumer_key_masked'] = $this->maskSecret($api['consumer_key']);
        $api['consumer_secret_masked'] = $this->maskSecret($api['consumer_secret']);
        $api['app_password_masked'] = $api['app_password'] ? $this->maskSecret($api['app_password']) : 'Not set';

        // Get webhook count for this API
        $webhooks = $webhookModel->getByApiId($api['id']);
        $api['webhook_count'] = count($webhooks);
        $api['webhooks_registered'] = count($webhooks) > 0;

        // Keep the actual keys for internal use but don't expose secrets in list view
        // We'll need the full keys for editing
      }

      $this->jsonResponse([
        'success' => true,
        'apis' => $apis,
        'count' => count($apis)
      ]);
    } catch (Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 500);
    }
  }

  /**
   * Add a new WooCommerce API configuration
   */
  public function addApi()
  {
    $userId = $this->requireAuth();

    try {
      $input = json_decode(file_get_contents('php://input'), true);

      if (!$input) {
        throw new Exception('Invalid input data');
      }

      // Validate required fields
      $required = ['name', 'store_url', 'consumer_key', 'consumer_secret'];
      foreach ($required as $field) {
        if (empty($input[$field])) {
          throw new Exception("Field '{$field}' is required");
        }
      }

      $result = $this->wooApiModel->add(
        $input['name'],
        $input['store_url'],
        $input['consumer_key'],
        $input['consumer_secret'],
        $input['app_username'] ?? null,
        $input['app_password'] ?? null,
        $input['is_active'] ?? true
      );

      // If API was added successfully, automatically register webhooks
      if ($result['success'] && isset($result['id'])) {
        $webhookResult = $this->autoRegisterWebhooks($result['id'], $userId);
        $result['webhooks'] = $webhookResult;

        if ($webhookResult['success']) {
          $result['message'] .= ' Webhooks registered automatically.';
        } else {
          $result['message'] .= ' Warning: Failed to register webhooks - ' . $webhookResult['message'];
        }
      }

      $this->jsonResponse($result, $result['success'] ? 200 : 400);
    } catch (Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Update a WooCommerce API configuration
   */
  public function updateApi()
  {
    $userId = $this->requireAuth();

    try {
      $input = json_decode(file_get_contents('php://input'), true);

      if (!$input || empty($input['id'])) {
        throw new Exception('Invalid input data');
      }

      $result = $this->wooApiModel->update(
        $input['id'],
        $input['name'],
        $input['store_url'],
        $input['consumer_key'],
        $input['consumer_secret'],
        $input['app_username'] ?? null,
        $input['app_password'] ?? null,
        $input['is_active'] ?? true
      );

      $this->jsonResponse($result, $result['success'] ? 200 : 400);
    } catch (Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Delete a WooCommerce API configuration
   */
  public function deleteApi($id)
  {
    $userId = $this->requireAuth();

    try {
      // Get API details before deletion
      $api = $this->wooApiModel->getById($id);

      if ($api) {
        // Delete webhooks from WooCommerce and local database
        $this->deleteWebhooksForApi($id, $userId, $api);
      }

      // Delete the API configuration
      $result = $this->wooApiModel->delete($id);
      $this->jsonResponse($result, $result['success'] ? 200 : 404);
    } catch (Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Toggle API active status
   */
  public function toggleApiStatus($id)
  {
    $userId = $this->requireAuth();

    try {
      $result = $this->wooApiModel->toggleActive($id);
      $this->jsonResponse($result, $result['success'] ? 200 : 404);
    } catch (Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Test API connection
   */
  public function testConnection($id)
  {
    $userId = $this->requireAuth();

    try {
      // Get the API configuration first
      $api = $this->wooApiModel->getById($id);

      if (!$api) {
        $this->jsonResponse([
          'success' => false,
          'message' => 'API configuration not found'
        ], 404);
        return;
      }

      // Validate required fields
      if (empty($api['store_url']) || empty($api['consumer_key']) || empty($api['consumer_secret'])) {
        $this->jsonResponse([
          'success' => false,
          'message' => 'API configuration is incomplete. Please check your Store URL, Consumer Key, and Consumer Secret.'
        ], 400);
        return;
      }

      // Test the connection
      $result = $this->wooApiModel->testConnection($id);
      $this->jsonResponse($result, $result['success'] ? 200 : 400);
    } catch (Exception $e) {
      error_log("WooCommerce test connection error: " . $e->getMessage());
      $this->jsonResponse([
        'success' => false,
        'message' => 'Test failed: ' . $e->getMessage()
      ], 500);
    }
  }

  /**
   * Sync a single product to WooCommerce
   */
  public function syncProduct()
  {
    $userId = $this->requireAuth();

    // Check rate limit (shared across all WooCommerce operations)
    $rateLimiter = new ApiRateLimiter($this->conn, $userId);
    $rateLimit = $rateLimiter->isAllowed('woocommerce_sync', 5, 60); // 5 requests per minute for all WooCommerce operations

    if (!$rateLimit['allowed']) {
      $this->jsonResponse([
        'success' => false,
        'error' => $rateLimit['message'],
        'rate_limited' => true,
        'reset_in' => $rateLimit['reset_in']
      ], 429);
      return;
    }

    try {
      // Record the API request
      $rateLimiter->recordRequest('woocommerce_sync');

      $input = json_decode(file_get_contents('php://input'), true);

      if (!$input || empty($input['product_id'])) {
        throw new Exception('Product ID is required');
      }

      $apiId = (int)($input['api_id'] ?? 0);

      $jobId = $this->enqueueWooJob(
        $userId,
        $apiId,
        'sync_single',
        ['product_id' => (int)$input['product_id']],
        1
      );

      $this->jsonResponse([
        'success' => true,
        'queued' => true,
        'status' => 'queued',
        'job_id' => $jobId,
        'message' => 'Sync started'
      ]);
      return;

      // Get product details
      $product = $this->productModel->getProductById($userId, $input['product_id']);
      if (!$product) {
        throw new Exception('Product not found');
      }

      // First check if this product IS a parent (has variations)
      $isParent = $this->attributeModel->getVariationInfoByProduct($input['product_id'], null, $userId);

      // Only check SKU if it's not already confirmed as a parent
      if (!$isParent || !isset($isParent['is_parent'])) {
        // Check if this product is a variation child (should not be synced separately)
        $variationInfo = $this->attributeModel->getVariationInfoByProduct(null, $product['sku'], $userId);
        if ($variationInfo && !isset($variationInfo['is_parent'])) {
          throw new Exception('This is a variation product and cannot be synced separately. Sync the parent product instead.');
        }
      }

      // Get category details if product has a category
      $category = null;
      if (!empty($product['category_id'])) {
        $category = $this->categoryModel->getCategoryById($userId, $product['category_id']);
      }

      // Get API configuration
      $api = $this->wooApiModel->getById($input['api_id']);
      if (!$api) {
        throw new Exception('API configuration not found');
      }

      if (!$api['is_active']) {
        throw new Exception('API configuration is not active');
      }

      // Get user's currency setting
      $currencyCode = SettingsController::getSetting($this->conn, $userId, 'default_currency', 'USD');

      // Add currency to product data
      $product['currency'] = $currencyCode;

      // Create WooCommerce service and sync
      $enableImageSync = !empty($api['app_password']);
      $service = new WooCommerceService($api['store_url'], $api['consumer_key'], $api['consumer_secret'], $api['app_password'], $enableImageSync, $api['app_username'] ?? null, $this->conn, $api['id']);

      // Update WooCommerce store currency only when it has changed since last sync
      if ($service->shouldUpdateCurrency($currencyCode)) {
        $currencyUpdateResult = $service->updateStoreCurrency($currencyCode);
        if ($currencyUpdateResult['success']) {
          $service->markCurrencyUpdated($currencyCode);
        } else {
          error_log("Warning: Failed to update store currency: " . $currencyUpdateResult['message']);
        }
      }

      $result = $service->syncProduct($product, $category);

      // Update product with WooCommerce sync status if successful
      if ($result['success']) {
        $this->updateProductWooStatus($input['product_id'], $input['api_id'], $result['woo_id'] ?? null, $product, $result['hash'] ?? null);

        // Mark this product as updated from app to prevent webhook processing
        if (!empty($result['woo_id'])) {
          \App\Services\WebhookService::markAppUpdate('product', $result['woo_id']);
        }
      }

      $this->jsonResponse($result);
    } catch (Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Sync multiple products to WooCommerce
   */
  public function syncMultipleProducts()
  {
    $userId = $this->requireAuth();

    // Check rate limit (shared across all WooCommerce operations)
    $rateLimiter = new ApiRateLimiter($this->conn, $userId);
    $rateLimit = $rateLimiter->isAllowed('woocommerce_sync', 5, 60); // 5 requests per minute for all WooCommerce operations

    if (!$rateLimit['allowed']) {
      $this->jsonResponse([
        'success' => false,
        'error' => $rateLimit['message'],
        'rate_limited' => true,
        'reset_in' => $rateLimit['reset_in']
      ], 429);
      return;
    }

    try {
      // Record the API request
      $rateLimiter->recordRequest('woocommerce_sync');

      $input = json_decode(file_get_contents('php://input'), true);

      if (!$input || empty($input['product_ids'])) {
        throw new Exception('Product IDs are required');
      }

      $apiId = (int)($input['api_id'] ?? 0);

      $productIds = array_values(array_unique(array_map('intval', (array)$input['product_ids'])));
      if (empty($productIds)) {
        throw new Exception('Product IDs are required');
      }

      $jobId = $this->enqueueWooJob(
        $userId,
        $apiId,
        'sync_selected',
        ['product_ids' => $productIds],
        count($productIds)
      );

      $this->jsonResponse([
        'success' => true,
        'queued' => true,
        'status' => 'queued',
        'job_id' => $jobId,
        'message' => 'Sync started for selected products',
        'total' => count($productIds)
      ]);
      return;

      // Get API configuration
      $api = $this->wooApiModel->getById($input['api_id']);
      if (!$api) {
        throw new Exception('API configuration not found');
      }

      if (!$api['is_active']) {
        throw new Exception('API configuration is not active');
      }

      // Batch-fetch all requested products in one query
      $requestedIds  = array_map('intval', $input['product_ids']);
      $productsMap   = $this->productModel->getProductsByIds($userId, $requestedIds);

      // Batch-classify variation status (parent / child / standalone)
      $variationStatus = $this->attributeModel->getBatchVariationStatus($requestedIds, $userId);

      // Collect valid (non-child) products and unique category IDs
      $products          = [];
      $skippedVariations = [];
      $categoryIds       = [];

      foreach ($requestedIds as $productId) {
        $product = $productsMap[$productId] ?? null;
        if (!$product) {
          continue;
        }
        $vstatus = $variationStatus[$productId] ?? 'standalone';
        if ($vstatus === 'child') {
          $skippedVariations[] = $product['name'];
          continue;
        }
        $products[] = $product;
        if (!empty($product['category_id'])) {
          $categoryIds[] = (int)$product['category_id'];
        }
      }

      if (empty($products)) {
        throw new Exception('No valid products found');
      }

      // Batch-fetch all unique categories in one query
      $categoryMap = $this->categoryModel->getCategoriesByIds($userId, array_unique($categoryIds));

      // Batch-fetch all existing WooCommerce sync statuses
      $productIds  = array_column($products, 'id');
      $syncStatuses = $this->productModel->getBatchWooSyncStatus($userId, $productIds);

      // Get user's currency setting
      $currencyCode = SettingsController::getSetting($this->conn, $userId, 'default_currency', 'USD');

      $enableImageSync = !empty($api['app_password']);
      $service = new WooCommerceService($api['store_url'], $api['consumer_key'], $api['consumer_secret'], $api['app_password'], $enableImageSync, $api['app_username'] ?? null, $this->conn, $api['id']);

      if ($service->shouldUpdateCurrency($currencyCode)) {
        $currencyUpdateResult = $service->updateStoreCurrency($currencyCode);
        if ($currencyUpdateResult['success']) {
          $service->markCurrencyUpdated($currencyCode);
        } else {
          error_log("Warning: Failed to update store currency: " . $currencyUpdateResult['message']);
        }
      }

      // Split into simple (batch API) and variable (individual sync)
      $batchItems   = [];
      $variableProds = [];

      foreach ($products as $product) {
        $product['currency'] = $currencyCode;
        $category = isset($product['category_id']) ? ($categoryMap[(int)$product['category_id']] ?? null) : null;
        $syncData = $syncStatuses[$product['id']] ?? [];
        $knownWooId = $syncData['woo_id'] ?? null;
        $lastHash   = $syncData['hash'] ?? null;

        if (($product['product_type'] ?? 'simple') === 'variable') {
          $variableProds[] = ['product' => $product, 'category' => $category,
                              'woo_id' => $knownWooId, 'last_hash' => $lastHash];
        } else {
          $batchItems[] = ['product' => $product, 'category' => $category,
                           'woo_id' => $knownWooId, 'last_hash' => $lastHash];
        }
      }

      $results      = [];
      $successCount = 0;
      $failCount    = 0;

      // Batch-sync simple products
      if (!empty($batchItems)) {
        $batchResults = $service->syncProductsBatch($batchItems);
        foreach ($batchResults as $br) {
          $results[] = [
            'product_id'   => $br['product_id'],
            'product_name' => $productsMap[$br['product_id']]['name'] ?? '',
            'result'       => $br,
          ];
          if ($br['success']) {
            $successCount++;
            $this->updateProductWooStatus($br['product_id'], $input['api_id'], $br['woo_id'] ?? null,
              $productsMap[$br['product_id']] ?? [], $br['hash'] ?? null);
            if (!empty($br['woo_id'])) {
              \App\Services\WebhookService::markAppUpdate('product', $br['woo_id']);
            }
          } else {
            $failCount++;
          }
        }
      }

      // Individual sync for variable products (need variation sync after)
      foreach ($variableProds as $entry) {
        $product  = $entry['product'];
        $category = $entry['category'];
        $result   = $service->syncProduct($product, $category);
        $results[] = [
          'product_id'   => $product['id'],
          'product_name' => $product['name'],
          'result'       => $result,
        ];
        if ($result['success']) {
          $successCount++;
          $this->updateProductWooStatus($product['id'], $input['api_id'], $result['woo_id'] ?? null, $product, $result['hash'] ?? null);
          if (!empty($result['woo_id'])) {
            \App\Services\WebhookService::markAppUpdate('product', $result['woo_id']);
          }
        } else {
          $failCount++;
        }
      }

      $message = "Synced {$successCount} product(s), {$failCount} failed";
      if (!empty($skippedVariations)) {
        $message .= ". Skipped " . count($skippedVariations) . " variation product(s) (variations are synced with their parent product)";
      }

      $this->jsonResponse([
        'success'            => $failCount === 0,
        'message'            => $message,
        'total'              => count($products),
        'success_count'      => $successCount,
        'fail_count'         => $failCount,
        'skipped_variations' => count($skippedVariations),
        'details'            => $results
      ]);
    } catch (Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Sync all products to WooCommerce
   */
  public function syncAllProducts()
  {
    $userId = $this->requireAuth();

    // Check rate limit (shared across all WooCommerce operations)
    $rateLimiter = new ApiRateLimiter($this->conn, $userId);
    $rateLimit = $rateLimiter->isAllowed('woocommerce_sync', 5, 60); // 5 requests per minute for all WooCommerce operations

    if (!$rateLimit['allowed']) {
      $this->jsonResponse([
        'success' => false,
        'error' => $rateLimit['message'],
        'rate_limited' => true,
        'reset_in' => $rateLimit['reset_in']
      ], 429);
      return;
    }

    try {
      // Record the API request
      $rateLimiter->recordRequest('woocommerce_sync');

      $input = json_decode(file_get_contents('php://input'), true);

      if (!$input) {
        throw new Exception('Invalid input data');
      }

      $apiId = (int)($input['api_id'] ?? 0);

      $jobId = $this->enqueueWooJob(
        $userId,
        $apiId,
        'sync_all',
        [],
        0
      );

      $this->jsonResponse([
        'success' => true,
        'queued' => true,
        'status' => 'queued',
        'job_id' => $jobId,
        'message' => 'Sync started'
      ]);
      return;

      // Get API configuration
      $api = $this->wooApiModel->getById($input['api_id']);
      if (!$api) {
        throw new Exception('API configuration not found');
      }

      if (!$api['is_active']) {
        throw new Exception('API configuration is not active');
      }

      // Get all products for the user
      $products = $this->productModel->getAllProducts($userId, null, null, [], '');

      if (empty($products)) {
        throw new Exception('No products found to sync');
      }

      // Get user's currency setting
      $currencyCode = SettingsController::getSetting($this->conn, $userId, 'default_currency', 'USD');

      // Create WooCommerce service and sync
      $enableImageSync = !empty($api['app_password']);
      $service = new WooCommerceService($api['store_url'], $api['consumer_key'], $api['consumer_secret'], $api['app_password'], $enableImageSync, $api['app_username'] ?? null, $this->conn, $api['id']);

      // Update WooCommerce store currency only when it has changed since last sync
      if ($service->shouldUpdateCurrency($currencyCode)) {
        $currencyUpdateResult = $service->updateStoreCurrency($currencyCode);
        if ($currencyUpdateResult['success']) {
          $service->markCurrencyUpdated($currencyCode);
        } else {
          error_log("Warning: Failed to update store currency: " . $currencyUpdateResult['message']);
        }
      }

      // Batch-classify variation status for all products
      $allProductIds   = array_column($products, 'id');
      $variationStatus = $this->attributeModel->getBatchVariationStatus($allProductIds, $userId);

      // Collect valid products and unique category IDs
      $validProducts     = [];
      $skippedVariations = [];
      $categoryIds       = [];

      foreach ($products as $product) {
        $vstatus = $variationStatus[$product['id']] ?? 'standalone';
        if ($vstatus === 'child') {
          $skippedVariations[] = $product['name'];
          continue;
        }
        $validProducts[] = $product;
        if (!empty($product['category_id'])) {
          $categoryIds[] = (int)$product['category_id'];
        }
      }

      // Batch-fetch all unique categories
      $categoryMap = $this->categoryModel->getCategoriesByIds($userId, array_unique($categoryIds));

      // Batch-fetch all existing WooCommerce sync statuses
      $syncableIds  = array_column($validProducts, 'id');
      $syncStatuses = $this->productModel->getBatchWooSyncStatus($userId, $syncableIds);

      // Split into simple (batch API) and variable (individual sync)
      $batchItems    = [];
      $variableProds = [];

      foreach ($validProducts as $product) {
        $product['currency'] = $currencyCode;
        $category = isset($product['category_id']) ? ($categoryMap[(int)$product['category_id']] ?? null) : null;
        $syncData   = $syncStatuses[$product['id']] ?? [];
        $knownWooId = $syncData['woo_id'] ?? null;
        $lastHash   = $syncData['hash'] ?? null;

        if (($product['product_type'] ?? 'simple') === 'variable') {
          $variableProds[] = ['product' => $product, 'category' => $category,
                              'woo_id' => $knownWooId, 'last_hash' => $lastHash];
        } else {
          $batchItems[] = ['product' => $product, 'category' => $category,
                           'woo_id' => $knownWooId, 'last_hash' => $lastHash];
        }
      }

      $results      = [];
      $successCount = 0;
      $failCount    = 0;

      // Batch-sync simple products
      if (!empty($batchItems)) {
        $batchResults = $service->syncProductsBatch($batchItems);
        foreach ($batchResults as $br) {
          $prod = null;
          foreach ($validProducts as $vp) {
            if ($vp['id'] === $br['product_id']) { $prod = $vp; break; }
          }
          $results[] = [
            'product_id'   => $br['product_id'],
            'product_name' => $prod['name'] ?? '',
            'result'       => $br,
          ];
          if ($br['success']) {
            $successCount++;
            $this->updateProductWooStatus($br['product_id'], $input['api_id'], $br['woo_id'] ?? null,
              $prod ?? [], $br['hash'] ?? null);
            if (!empty($br['woo_id'])) {
              \App\Services\WebhookService::markAppUpdate('product', $br['woo_id']);
            }
          } else {
            $failCount++;
          }
        }
      }

      // Individual sync for variable products (need variation sync after)
      foreach ($variableProds as $entry) {
        $product  = $entry['product'];
        $category = $entry['category'];
        $result   = $service->syncProduct($product, $category);
        $results[] = [
          'product_id'   => $product['id'],
          'product_name' => $product['name'],
          'result'       => $result,
        ];
        if ($result['success']) {
          $successCount++;
          $this->updateProductWooStatus($product['id'], $input['api_id'], $result['woo_id'] ?? null, $product, $result['hash'] ?? null);
          if (!empty($result['woo_id'])) {
            \App\Services\WebhookService::markAppUpdate('product', $result['woo_id']);
          }
        } else {
          $failCount++;
        }
      }

      $message = "Synced {$successCount} product(s), {$failCount} failed";
      if (!empty($skippedVariations)) {
        $message .= ". Skipped " . count($skippedVariations) . " variation product(s) (variations are synced with their parent product)";
      }

      $this->jsonResponse([
        'success'            => $failCount === 0,
        'message'            => $message,
        'total'              => count($validProducts),
        'success_count'      => $successCount,
        'fail_count'         => $failCount,
        'skipped_variations' => count($skippedVariations),
        'details'            => $results
      ]);
    } catch (Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Sync selected products to WooCommerce
   */
  public function syncSelectedProducts()
  {
    $userId = $this->requireAuth();

    // Check rate limit (shared across all WooCommerce operations)
    $rateLimiter = new ApiRateLimiter($this->conn, $userId);
    $rateLimit = $rateLimiter->isAllowed('woocommerce_sync', 5, 60); // 5 requests per minute for all WooCommerce operations

    if (!$rateLimit['allowed']) {
      $this->jsonResponse([
        'success' => false,
        'error' => $rateLimit['message'],
        'rate_limited' => true,
        'reset_in' => $rateLimit['reset_in']
      ], 429);
      return;
    }

    try {
      // Record the API request
      $rateLimiter->recordRequest('woocommerce_sync');

      $input = json_decode(file_get_contents('php://input'), true);

      if (!$input || empty($input['product_ids'])) {
        throw new Exception('Product IDs are required');
      }

      $apiId = (int)($input['api_id'] ?? 0);

      $productIds = array_values(array_unique(array_map('intval', (array)$input['product_ids'])));
      if (empty($productIds)) {
        throw new Exception('Product IDs are required');
      }

      $jobId = $this->enqueueWooJob(
        $userId,
        $apiId,
        'sync_selected',
        ['product_ids' => $productIds],
        count($productIds)
      );

      $this->jsonResponse([
        'success' => true,
        'queued' => true,
        'status' => 'queued',
        'job_id' => $jobId,
        'message' => 'Sync started for selected products',
        'total' => count($productIds)
      ]);
      return;

      $productIds = $input['product_ids'];

      // Get API configuration
      $api = $this->wooApiModel->getById($input['api_id']);
      if (!$api) {
        throw new Exception('API configuration not found');
      }

      if (!$api['is_active']) {
        throw new Exception('API configuration is not active');
      }

      // Get user's currency setting
      $currencyCode = SettingsController::getSetting($this->conn, $userId, 'default_currency', 'USD');

      // Create WooCommerce service
      $enableImageSync = !empty($api['app_password']);
      $service = new WooCommerceService($api['store_url'], $api['consumer_key'], $api['consumer_secret'], $api['app_password'], $enableImageSync, $api['app_username'] ?? null, $this->conn, $input['api_id'] ?? $api['id']);

      // Update WooCommerce store currency only when it has changed since last sync
      if ($service->shouldUpdateCurrency($currencyCode)) {
        $currencyUpdateResult = $service->updateStoreCurrency($currencyCode);
        if ($currencyUpdateResult['success']) {
          $service->markCurrencyUpdated($currencyCode);
        } else {
          error_log("Warning: Failed to update store currency: " . $currencyUpdateResult['message']);
        }
      }

      // Batch-fetch all requested products in one query
      $requestedIds  = array_map('intval', $productIds);
      $productsMap   = $this->productModel->getProductsByIds($userId, $requestedIds);

      // Batch-classify variation status
      $variationStatus = $this->attributeModel->getBatchVariationStatus($requestedIds, $userId);

      // Collect valid products and unique category IDs
      $validProducts     = [];
      $skippedVariations = [];
      $categoryIds       = [];

      foreach ($requestedIds as $pid) {
        $product = $productsMap[$pid] ?? null;
        if (!$product) {
          // Will be reported as failed further down
          continue;
        }
        $vstatus = $variationStatus[$pid] ?? 'standalone';
        if ($vstatus === 'child') {
          $skippedVariations[] = $product['name'];
          continue;
        }
        $validProducts[] = $product;
        if (!empty($product['category_id'])) {
          $categoryIds[] = (int)$product['category_id'];
        }
      }

      // Report any product IDs that were not found
      $foundIds = array_column($validProducts, 'id');
      foreach ($requestedIds as $pid) {
        if (!isset($productsMap[$pid])) {
          // already handled; will contribute to failCount below
        }
      }

      // Batch-fetch unique categories
      $categoryMap  = $this->categoryModel->getCategoriesByIds($userId, array_unique($categoryIds));

      // Batch-fetch sync statuses
      $syncableIds  = array_column($validProducts, 'id');
      $syncStatuses = $this->productModel->getBatchWooSyncStatus($userId, $syncableIds);

      // Split into simple (batch API) and variable (individual sync)
      $batchItems    = [];
      $variableProds = [];

      foreach ($validProducts as $product) {
        $product['currency'] = $currencyCode;
        $category   = isset($product['category_id']) ? ($categoryMap[(int)$product['category_id']] ?? null) : null;
        $syncData   = $syncStatuses[$product['id']] ?? [];
        $knownWooId = $syncData['woo_id'] ?? null;
        $lastHash   = $syncData['hash'] ?? null;

        if (($product['product_type'] ?? 'simple') === 'variable') {
          $variableProds[] = ['product' => $product, 'category' => $category,
                              'woo_id' => $knownWooId, 'last_hash' => $lastHash];
        } else {
          $batchItems[] = ['product' => $product, 'category' => $category,
                           'woo_id' => $knownWooId, 'last_hash' => $lastHash];
        }
      }

      $results      = [];
      $successCount = 0;
      $failCount    = count($requestedIds) - count($validProducts) - count($skippedVariations);

      // Batch-sync simple products
      if (!empty($batchItems)) {
        $batchResults = $service->syncProductsBatch($batchItems);
        foreach ($batchResults as $br) {
          $results[] = [
            'product_id'   => $br['product_id'],
            'product_name' => $productsMap[$br['product_id']]['name'] ?? '',
            'result'       => $br,
          ];
          if ($br['success']) {
            $successCount++;
            $this->updateProductWooStatus($br['product_id'], $input['api_id'], $br['woo_id'] ?? null,
              $productsMap[$br['product_id']] ?? [], $br['hash'] ?? null);
            if (!empty($br['woo_id'])) {
              \App\Services\WebhookService::markAppUpdate('product', $br['woo_id']);
            }
          } else {
            $failCount++;
          }
        }
      }

      // Individual sync for variable products
      foreach ($variableProds as $entry) {
        $product  = $entry['product'];
        $category = $entry['category'];
        $result   = $service->syncProduct($product, $category);
        $results[] = [
          'product_id'   => $product['id'],
          'product_name' => $product['name'],
          'result'       => $result,
        ];
        if ($result['success']) {
          $successCount++;
          $this->updateProductWooStatus($product['id'], $input['api_id'], $result['woo_id'] ?? null, $product, $result['hash'] ?? null);
          if (!empty($result['woo_id'])) {
            \App\Services\WebhookService::markAppUpdate('product', $result['woo_id']);
          }
        } else {
          $failCount++;
        }
      }

      $message = "Synced {$successCount} product(s), {$failCount} failed";
      if (!empty($skippedVariations)) {
        $message .= ". Skipped " . count($skippedVariations) . " variation product(s) (variations are synced with their parent product)";
      }

      $this->jsonResponse([
        'success'            => $failCount === 0,
        'message'            => $message,
        'total'              => count($requestedIds),
        'success_count'      => $successCount,
        'fail_count'         => $failCount,
        'skipped_variations' => count($skippedVariations),
        'details'            => $results
      ]);
    } catch (Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Get WooCommerce sync status for products
   */
  public function getSyncStatus()
  {
    $userId = $this->requireAuth();

    try {
      $input = json_decode(file_get_contents('php://input'), true);
      $productIds = $input['product_ids'] ?? [];

      if (empty($productIds)) {
        throw new Exception('Product IDs are required');
      }

      $syncStatuses = $this->productModel->getBatchWooSyncStatus($userId, array_map('intval', $productIds));

      $this->jsonResponse([
        'success' => true,
        'sync_statuses' => $syncStatuses
      ]);
    } catch (Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Create WooCommerce background job
   */
  public function createJob()
  {
    $userId = $this->requireAuth();

    try {
      $input = json_decode(file_get_contents('php://input'), true);
      if (!$input || empty($input['job_type'])) {
        throw new Exception('job_type is required');
      }

      $jobType = (string)$input['job_type'];
      $apiId = (int)($input['api_id'] ?? 0);
      $payload = [];
      $totalItems = 0;
      $rateEndpoint = 'woocommerce_sync';

      $allowedTypes = ['sync_single', 'sync_selected', 'sync_all', 'import_all'];
      if (!in_array($jobType, $allowedTypes, true)) {
        throw new Exception('Invalid job_type');
      }

      if ($jobType === 'sync_single') {
        if (empty($input['product_id'])) {
          throw new Exception('product_id is required for sync_single');
        }
        $payload['product_id'] = (int)$input['product_id'];
        $totalItems = 1;
      } elseif ($jobType === 'sync_selected') {
        $productIds = array_values(array_unique(array_map('intval', (array)($input['product_ids'] ?? []))));
        if (empty($productIds)) {
          throw new Exception('product_ids is required for sync_selected');
        }
        $payload['product_ids'] = $productIds;
        $totalItems = count($productIds);
      } elseif ($jobType === 'import_all') {
        $rateEndpoint = 'woocommerce_refresh';
      }

      $rateLimiter = new ApiRateLimiter($this->conn, $userId);
      $rateLimit = $rateLimiter->isAllowed($rateEndpoint, 5, 60);
      if (!$rateLimit['allowed']) {
        $this->jsonResponse([
          'success' => false,
          'error' => $rateLimit['message'],
          'rate_limited' => true,
          'reset_in' => $rateLimit['reset_in']
        ], 429);
        return;
      }
      $rateLimiter->recordRequest($rateEndpoint);

      $jobId = $this->enqueueWooJob($userId, $apiId, $jobType, $payload, $totalItems);

      $this->jsonResponse([
        'success' => true,
        'queued' => true,
        'status' => 'queued',
        'job_id' => $jobId,
        'job_type' => $jobType,
        'message' => 'Sync started'
      ]);
    } catch (Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Get background job status
   */
  public function getJobStatus($jobId)
  {
    $userId = $this->requireAuth();

    try {
      $job = $this->syncJobModel->getByIdForUser((int)$jobId, $userId);
      if (!$job) {
        $this->jsonResponse([
          'success' => false,
          'message' => 'Sync record not found'
        ], 404);
        return;
      }

      $total = max(0, (int)$job['total_items']);
      $processed = max(0, (int)$job['processed_items']);
      $percent = $total > 0 ? (int)floor(($processed / $total) * 100) : 0;
      if (in_array($job['status'], ['completed', 'failed'], true)) {
        $percent = 100;
      }

      $this->jsonResponse([
        'success' => true,
        'job' => [
          'id' => (int)$job['id'],
          'job_type' => $job['job_type'],
          'status' => $job['status'],
          'total_items' => $total,
          'processed_items' => $processed,
          'success_count' => (int)$job['success_count'],
          'fail_count' => (int)$job['fail_count'],
          'skipped_count' => (int)$job['skipped_count'],
          'progress_message' => $job['progress_message'],
          'error_message' => $job['error_message'],
          'result' => $job['result'],
          'percent' => $percent,
          'created_at' => $job['created_at'],
          'started_at' => $job['started_at'],
          'finished_at' => $job['finished_at']
        ]
      ]);
    } catch (Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Get background job item details
   */
  public function getJobDetails($jobId)
  {
    $userId = $this->requireAuth();

    try {
      $job = $this->syncJobModel->getByIdForUser((int)$jobId, $userId);
      if (!$job) {
        $this->jsonResponse([
          'success' => false,
          'message' => 'Sync record not found'
        ], 404);
        return;
      }

      $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 500;
      $items = $this->syncJobModel->getDetailsForUser((int)$jobId, $userId, $limit);

      $this->jsonResponse([
        'success' => true,
        'job' => [
          'id' => (int)$job['id'],
          'job_type' => $job['job_type'],
          'status' => $job['status']
        ],
        'count' => count($items),
        'items' => $items
      ]);
    } catch (Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Get recent sync queue snapshot for global status widget
   */
  public function getSyncFeed()
  {
    $userId = $this->requireAuth();

    try {
      $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 8;
      $limit = max(1, min(20, $limit));

      $rows = $this->syncJobModel->getRecentForUser($userId, $limit);
      $counts = $this->syncJobModel->getActiveCountsForUser($userId);

      $syncs = [];
      foreach ($rows as $row) {
        $total = max(0, (int)($row['total_items'] ?? 0));
        $processed = max(0, (int)($row['processed_items'] ?? 0));
        $status = (string)($row['status'] ?? 'queued');

        $percent = $total > 0 ? (int)floor(($processed / $total) * 100) : 0;
        if (in_array($status, ['completed', 'failed'], true)) {
          $percent = 100;
        }

        $syncs[] = [
          'id' => (int)$row['id'],
          'status' => $status,
          'status_label' => $this->mapSyncStatusLabel($status, (string)($row['progress_message'] ?? '')),
          'operation' => (string)($row['job_type'] ?? ''),
          'operation_label' => $this->mapSyncTypeLabel((string)($row['job_type'] ?? '')),
          'total_items' => $total,
          'processed_items' => $processed,
          'success_count' => (int)($row['success_count'] ?? 0),
          'fail_count' => (int)($row['fail_count'] ?? 0),
          'skipped_count' => (int)($row['skipped_count'] ?? 0),
          'progress_message' => (string)($row['progress_message'] ?? ''),
          'error_message' => (string)($row['error_message'] ?? ''),
          'percent' => max(0, min(100, $percent)),
          'is_active' => in_array($status, ['queued', 'processing'], true),
          'created_at' => $row['created_at'] ?? null,
          'started_at' => $row['started_at'] ?? null,
          'finished_at' => $row['finished_at'] ?? null
        ];
      }

      $this->jsonResponse([
        'success' => true,
        'summary' => [
          'active_syncs' => (int)($counts['active'] ?? 0),
          'queued_syncs' => (int)($counts['queued'] ?? 0),
          'in_progress_syncs' => (int)($counts['processing'] ?? 0)
        ],
        'syncs' => $syncs
      ]);
    } catch (Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Get shipping classes for a specific API
   */
  public function getShippingClasses()
  {
    $userId = $this->requireAuth();

    // Check rate limit
    $rateLimiter = new ApiRateLimiter($this->conn, $userId);
    $rateLimit = $rateLimiter->isAllowed('get_shipping_classes', 10, 60); // 10 requests per minute

    if (!$rateLimit['allowed']) {
      $this->jsonResponse([
        'success' => false,
        'error' => $rateLimit['message'],
        'rate_limited' => true,
        'reset_in' => $rateLimit['reset_in']
      ], 429);
      return;
    }

    try {
      // Record the API request
      $rateLimiter->recordRequest('get_shipping_classes');

      $input = json_decode(file_get_contents('php://input'), true);

      if (!$input) {
        throw new Exception('Invalid input data');
      }

      $apiId = (int)($input['api_id'] ?? 0);

      $jobId = $this->enqueueWooJob(
        $userId,
        $apiId,
        'import_all',
        [],
        0
      );

      $this->jsonResponse([
        'success' => true,
        'queued' => true,
        'status' => 'queued',
        'job_id' => $jobId,
        'message' => 'Import started'
      ]);
      return;

      // Get API configuration
      $api = $this->wooApiModel->getById($input['api_id']);
      if (!$api) {
        throw new Exception('API configuration not found');
      }

      if (!$api['is_active']) {
        throw new Exception('API configuration is not active');
      }

      // Create WooCommerce service
      $enableImageSync = !empty($api['app_password']);
      $service = new WooCommerceService(
        $api['store_url'],
        $api['consumer_key'],
        $api['consumer_secret'],
        $api['app_password'],
        $enableImageSync,
        $api['app_username'] ?? null,
        $this->conn,
        $input['api_id']
      );

      // Get shipping classes from WooCommerce
      $classes = $service->getShippingClasses();

      // Save to cache
      $wooShippingModel = new \App\Models\WooCommerceShipping($this->conn, $userId);
      $wooShippingModel->saveShippingClasses($classes);

      $this->jsonResponse([
        'success' => true,
        'classes' => $classes,
        'count' => count($classes)
      ]);
    } catch (Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Get shipping methods for a specific API
   */
  public function getShippingMethods()
  {
    $userId = $this->requireAuth();

    // Check rate limit
    $rateLimiter = new ApiRateLimiter($this->conn, $userId);
    $rateLimit = $rateLimiter->isAllowed('get_shipping_methods', 10, 60); // 10 requests per minute

    if (!$rateLimit['allowed']) {
      $this->jsonResponse([
        'success' => false,
        'error' => $rateLimit['message'],
        'rate_limited' => true,
        'reset_in' => $rateLimit['reset_in']
      ], 429);
      return;
    }

    try {
      // Record the API request
      $rateLimiter->recordRequest('get_shipping_methods');

      $input = json_decode(file_get_contents('php://input'), true);

      if (!$input || empty($input['api_id'])) {
        throw new Exception('API ID is required');
      }

      // Get API configuration
      $api = $this->wooApiModel->getById($input['api_id']);
      if (!$api) {
        throw new Exception('API configuration not found');
      }

      if (!$api['is_active']) {
        throw new Exception('API configuration is not active');
      }

      // Create WooCommerce service
      $enableImageSync = !empty($api['app_password']);
      $service = new WooCommerceService(
        $api['store_url'],
        $api['consumer_key'],
        $api['consumer_secret'],
        $api['app_password'],
        $enableImageSync,
        $api['app_username'] ?? null,
        $this->conn,
        $input['api_id']
      );

      // Get shipping methods from WooCommerce
      $methodsResult = $service->getAllShippingMethods();

      if (!$methodsResult['success']) {
        throw new Exception($methodsResult['error'] ?? 'Failed to fetch shipping methods');
      }

      $methods = $methodsResult['data'];

      // Save to cache
      $wooShippingModel = new \App\Models\WooCommerceShipping($this->conn, $userId);
      $wooShippingModel->saveShippingMethods($methods);

      $this->jsonResponse([
        'success' => true,
        'methods' => $methods,
        'count' => count($methods)
      ]);
    } catch (Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Create a new shipping class and sync to WooCommerce
   */
  public function createShippingClass()
  {
    $userId = $this->requireAuth();

    try {
      $input = json_decode(file_get_contents('php://input'), true);

      if (!$input || empty($input['name'])) {
        throw new Exception('Shipping class name is required');
      }

      $name = $input['name'];
      $slug = $input['slug'] ?? null;
      $description = $input['description'] ?? null;

      // Get active API configuration
      $api = $this->wooApiModel->getActive();
      if (!$api) {
        throw new Exception('No active WooCommerce API configuration found');
      }

      // Create WooCommerce service
      $enableImageSync = !empty($api['app_password']);
      $service = new WooCommerceService($api['store_url'], $api['consumer_key'], $api['consumer_secret'], $api['app_password'], $enableImageSync, $api['app_username'] ?? null, $this->conn, $input['api_id'] ?? $api['id']);

      // Create shipping class in WooCommerce
      $result = $service->createShippingClass($name, $slug, $description);

      if ($result['success']) {
        $shippingClass = $result['shipping_class'];

        $this->jsonResponse([
          'success' => true,
          'message' => $result['message'],
          'name' => $shippingClass->name,
          'slug' => $shippingClass->slug,
          'id' => $shippingClass->id
        ]);
      } else {
        throw new Exception($result['message']);
      }
    } catch (Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Create a new brand and sync to WooCommerce
   */
  public function createBrand()
  {
    $userId = $this->requireAuth();

    try {
      $input = json_decode(file_get_contents('php://input'), true);

      if (!$input || empty($input['name'])) {
        throw new Exception('Brand name is required');
      }

      $name = $input['name'];
      $slug = $input['slug'] ?? null;

      // Get active API configuration
      $api = $this->wooApiModel->getActive();
      if (!$api) {
        throw new Exception('No active WooCommerce API configuration found');
      }

      // Create WooCommerce service
      $enableImageSync = !empty($api['app_password']);
      $service = new WooCommerceService($api['store_url'], $api['consumer_key'], $api['consumer_secret'], $api['app_password'], $enableImageSync, $api['app_username'] ?? null, $this->conn, $input['api_id'] ?? $api['id']);

      // Create brand in WooCommerce
      $result = $service->createBrand($name, $slug);

      if ($result['success']) {
        $brand = $result['brand'];

        $this->jsonResponse([
          'success' => true,
          'message' => $result['message'],
          'name' => $brand->name,
          'slug' => $brand->slug,
          'id' => $brand->id
        ]);
      } else {
        throw new Exception($result['message']);
      }
    } catch (Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Create a new tag and sync to WooCommerce
   */
  public function createTag()
  {
    $userId = $this->requireAuth();

    try {
      $input = json_decode(file_get_contents('php://input'), true);

      if (!$input || empty($input['name'])) {
        throw new Exception('Tag name is required');
      }

      $name = $input['name'];
      $slug = $input['slug'] ?? null;
      $description = $input['description'] ?? null;

      // Get active API configuration
      $api = $this->wooApiModel->getActive();
      if (!$api) {
        throw new Exception('No active WooCommerce API configuration found');
      }

      // Create WooCommerce service
      $enableImageSync = !empty($api['app_password']);
      $service = new WooCommerceService($api['store_url'], $api['consumer_key'], $api['consumer_secret'], $api['app_password'], $enableImageSync, $api['app_username'] ?? null, $this->conn, $input['api_id'] ?? $api['id']);

      // Create tag in WooCommerce
      $result = $service->createTag($name, $slug, $description);

      if ($result['success']) {
        $tag = $result['tag'];

        $this->jsonResponse([
          'success' => true,
          'message' => $result['message'],
          'name' => $tag->name,
          'slug' => $tag->slug,
          'id' => $tag->id
        ]);
      } else {
        throw new Exception($result['message']);
      }
    } catch (Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Create a new shipping method in WooCommerce
   */
  public function createShippingMethod()
  {
    $userId = $this->requireAuth();

    try {
      $input = json_decode(file_get_contents('php://input'), true);

      if (!$input || empty($input['zone_id']) || empty($input['method_type']) || empty($input['title'])) {
        throw new Exception('Zone ID, method type, and title are required');
      }

      $zoneId = $input['zone_id'];
      $methodType = $input['method_type'];
      $title = $input['title'];
      $enabled = $input['enabled'] ?? true;

      // Get active API configuration
      $api = $this->wooApiModel->getActive();
      if (!$api) {
        throw new Exception('No active WooCommerce API configuration found');
      }

      // Create WooCommerce service
      $enableImageSync = !empty($api['app_password']);
      $service = new WooCommerceService($api['store_url'], $api['consumer_key'], $api['consumer_secret'], $api['app_password'], $enableImageSync, $api['app_username'] ?? null, $this->conn, $input['api_id'] ?? $api['id']);

      // Create shipping method in WooCommerce
      $result = $service->createShippingMethod($zoneId, $methodType, $title, $enabled);

      if ($result['success']) {
        $method = $result['method'];

        $this->jsonResponse([
          'success' => true,
          'message' => $result['message'],
          'instance_id' => $method->instance_id ?? null,
          'method_id' => $method->method_id ?? $methodType,
          'title' => $title,
          'zone_id' => $zoneId
        ]);
      } else {
        throw new Exception($result['message']);
      }
    } catch (Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Import a single product from WooCommerce to inventory
   */
  public function importFromWooCommerce()
  {
    $userId = $this->requireAuth();

    // Check rate limit (shared across all WooCommerce operations)
    $rateLimiter = new ApiRateLimiter($this->conn, $userId);
    $rateLimit = $rateLimiter->isAllowed('woocommerce_refresh', 5, 60); // 5 requests per minute for all WooCommerce operations

    if (!$rateLimit['allowed']) {
      $this->jsonResponse([
        'success' => false,
        'error' => $rateLimit['message'],
        'rate_limited' => true,
        'reset_in' => $rateLimit['reset_in']
      ], 429);
      return;
    }

    try {
      // Record the API request
      $rateLimiter->recordRequest('woocommerce_refresh');

      $input = json_decode(file_get_contents('php://input'), true);

      if (!$input || empty($input['woo_product_id']) || empty($input['api_id'])) {
        throw new Exception('WooCommerce Product ID and API ID are required');
      }

      // Get API configuration
      $api = $this->wooApiModel->getById($input['api_id']);
      if (!$api) {
        throw new Exception('API configuration not found');
      }

      if (!$api['is_active']) {
        throw new Exception('API configuration is not active');
      }

      // Get product from WooCommerce
      $enableImageSync = !empty($api['app_password']);
      $service = new WooCommerceService($api['store_url'], $api['consumer_key'], $api['consumer_secret'], $api['app_password'], $enableImageSync, $api['app_username'] ?? null, $this->conn, $input['api_id'] ?? $api['id']);
      $wooResult = $service->importProduct($input['woo_product_id']);

      if (!$wooResult['success']) {
        throw new Exception($wooResult['message'] ?? 'Failed to fetch product from WooCommerce');
      }

      $wooProduct = $wooResult['product'];

      // Handle category if product has one
      if (!empty($wooProduct['category_name'])) {
        $categoryName = trim($wooProduct['category_name']);
        $localCategory = $this->categoryModel->getCategoryByName($userId, $categoryName);

        if (!$localCategory) {
          // Create category from WooCommerce
          $categoryData = [
            'name' => $categoryName,
            'description' => strip_tags($wooProduct['category_description'] ?? '')
          ];
          $categoryResult = $this->categoryModel->createFromWooCommerce($userId, $categoryData);
          if ($categoryResult['success']) {
            $wooProduct['category_id'] = $categoryResult['category_id'];
          }
        } else {
          $wooProduct['category_id'] = $localCategory['id'];
        }
      }

      // Check if product with this SKU already exists in inventory
      if (!empty($wooProduct['sku'])) {
        $existingProduct = $this->productModel->getProductBySku($userId, $wooProduct['sku']);

        if ($existingProduct) {
          // Update existing product
          $result = $this->productModel->updateFromWooCommerce(
            $userId,
            $existingProduct['id'],
            $wooProduct
          );

          if ($result['success']) {
            // If variable product, sync attributes and variations
            if (($wooProduct['product_type'] ?? 'simple') === 'variable') {
              $this->webhookService->syncVariableProductData($existingProduct['id'], $wooProduct, $userId);
            }

            // Update sync status
            $this->updateProductWooStatus($existingProduct['id'], $input['api_id'], $input['woo_product_id']);

            $this->jsonResponse([
              'success' => true,
              'message' => 'Product updated from WooCommerce',
              'action' => 'updated',
              'product_id' => $existingProduct['id']
            ]);
            return;
          } else {
            throw new Exception($result['message'] ?? 'Failed to update product');
          }
        }
      }

      // Create new product
      $result = $this->productModel->createFromWooCommerce($userId, $wooProduct);

      if ($result['success']) {
        // If variable product, sync attributes and variations
        if (($wooProduct['product_type'] ?? 'simple') === 'variable') {
          $this->webhookService->syncVariableProductData($result['product_id'], $wooProduct, $userId);
        }

        // Update sync status
        $this->updateProductWooStatus($result['product_id'], $input['api_id'], $input['woo_product_id']);

        $this->jsonResponse([
          'success' => true,
          'message' => 'Product imported from WooCommerce',
          'action' => 'created',
          'product_id' => $result['product_id']
        ]);
      } else {
        throw new Exception($result['message'] ?? 'Failed to create product');
      }
    } catch (Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Import all products from WooCommerce to inventory
   */
  public function importAllFromWooCommerce()
  {
    $userId = $this->requireAuth();

    // Check rate limit (shared across all WooCommerce operations)
    $rateLimiter = new ApiRateLimiter($this->conn, $userId);
    $rateLimit = $rateLimiter->isAllowed('woocommerce_refresh', 5, 60); // 5 requests per minute for all WooCommerce operations

    if (!$rateLimit['allowed']) {
      $this->jsonResponse([
        'success' => false,
        'error' => $rateLimit['message'],
        'rate_limited' => true,
        'reset_in' => $rateLimit['reset_in']
      ], 429);
      return;
    }

    try {
      // Record the API request
      $rateLimiter->recordRequest('woocommerce_refresh');

      $input = json_decode(file_get_contents('php://input'), true);

      if (!$input || empty($input['api_id'])) {
        throw new Exception('API ID is required');
      }

      // Get API configuration
      $api = $this->wooApiModel->getById($input['api_id']);
      if (!$api) {
        throw new Exception('API configuration not found');
      }

      if (!$api['is_active']) {
        throw new Exception('API configuration is not active');
      }

      // Get products from WooCommerce
      $service = new WooCommerceService($api['store_url'], $api['consumer_key'], $api['consumer_secret'], null, false, $api['app_username'] ?? null, $this->conn, $id ?? $api['id']);

      $page = 1;
      $perPage = 100;
      $allProducts = [];
      $hasMore = true;

      // Fetch all products (pagination)
      while ($hasMore) {
        $result = $service->getProducts($page, $perPage);

        if (!$result['success']) {
          throw new Exception($result['message'] ?? 'Failed to fetch products from WooCommerce');
        }

        $products = $result['products'];
        if (empty($products)) {
          $hasMore = false;
        } else {
          $allProducts = array_merge($allProducts, $products);
          $page++;
        }

        // Safety limit to prevent infinite loops
        if ($page > 100) {
          break;
        }
      }

      if (empty($allProducts)) {
        throw new Exception('No products found in WooCommerce store');
      }

      // Import each product
      $results = [];
      $successCount = 0;
      $failCount = 0;
      $updatedCount = 0;
      $createdCount = 0;

      foreach ($allProducts as $wooProduct) {
        try {
          $productData = [
            'name' => $wooProduct->name ?? '',
            'sku' => $wooProduct->sku ?? '',
            'description' => strip_tags($wooProduct->description ?? ''),
            'short_description' => strip_tags($wooProduct->short_description ?? ''),
            'price' => $wooProduct->regular_price ?? 0,
            'sale_price' => !empty($wooProduct->sale_price) ? $wooProduct->sale_price : null,
            'stock' => $wooProduct->stock_quantity ?? 0,
            'stock_status' => $wooProduct->stock_status ?? 'instock',
            'low_stock_amount' => !empty($wooProduct->low_stock_amount) ? $wooProduct->low_stock_amount : null,
            'status' => $service->mapWooStatusToLocal($wooProduct->status ?? 'draft'),
            'product_type' => $wooProduct->type ?? 'simple',
            'featured' => !empty($wooProduct->featured) ? 1 : 0,
            'virtual' => !empty($wooProduct->virtual) ? 1 : 0,
            'tax_status' => $wooProduct->tax_status ?? 'taxable',
            'tax_class' => $wooProduct->tax_class ?? '',
            'reviews_allowed' => !empty($wooProduct->reviews_allowed) ? 1 : 0,
            'sold_individually' => !empty($wooProduct->sold_individually) ? 1 : 0,
            'weight' => !empty($wooProduct->weight) ? $wooProduct->weight : null,
            'length' => !empty($wooProduct->dimensions->length) ? $wooProduct->dimensions->length : null,
            'width' => !empty($wooProduct->dimensions->width) ? $wooProduct->dimensions->width : null,
            'height' => !empty($wooProduct->dimensions->height) ? $wooProduct->dimensions->height : null,
            'purchase_note' => $wooProduct->purchase_note ?? '',
            'tags' => !empty($wooProduct->tags) ? implode(', ', array_map(function ($tag) {
              return $tag->name;
            }, $wooProduct->tags)) : '',
            'woo_product_id' => $wooProduct->id,
            'shipping_class' => $wooProduct->shipping_class ?? '',
            'backorders' => $wooProduct->backorders ?? 'no'
          ];

          // Add sale dates if set
          if (!empty($wooProduct->date_on_sale_from)) {
            $productData['sale_date_from'] = date('Y-m-d', strtotime($wooProduct->date_on_sale_from));
          }
          if (!empty($wooProduct->date_on_sale_to)) {
            $productData['sale_date_to'] = date('Y-m-d', strtotime($wooProduct->date_on_sale_to));
          }

          // Handle images if available
          if (!empty($wooProduct->images) && is_array($wooProduct->images) && count($wooProduct->images) > 0) {
            $mainImage = $wooProduct->images[0];
            if (!empty($mainImage->src)) {
              error_log("Found main image for bulk import product '{$wooProduct->name}': {$mainImage->src}");
              $productData['image'] = $this->downloadImageFromWooCommerce($mainImage->src, $wooProduct->name);
            }

            // Handle gallery images
            $galleryImages = [];
            // Skip the first image as it's the main image
            for ($i = 1; $i < count($wooProduct->images); $i++) {
              $galleryImage = $wooProduct->images[$i];
              if (!empty($galleryImage->src)) {
                // Append index to product name to ensure unique filename
                $galleryPath = $this->downloadImageFromWooCommerce($galleryImage->src, $wooProduct->name . '-gallery-' . $i);
                if ($galleryPath) {
                  $galleryImages[] = $galleryPath;
                }
              }
            }

            if (!empty($galleryImages)) {
              $productData['gallery_images'] = json_encode($galleryImages);
            }
          }

          // Handle category if product has one
          if (!empty($wooProduct->categories) && is_array($wooProduct->categories) && count($wooProduct->categories) > 0) {
            $wooCategory = $wooProduct->categories[0]; // Use first category

            // Get category name - handle both object and array format
            $categoryName = is_object($wooCategory) ? ($wooCategory->name ?? '') : ($wooCategory['name'] ?? '');

            if (!empty($categoryName)) {
              // Check if category exists locally
              $localCategory = $this->categoryModel->getCategoryByName($userId, $categoryName);

              if (!$localCategory) {
                // Create category from WooCommerce
                $categoryDescription = is_object($wooCategory) ? ($wooCategory->description ?? '') : ($wooCategory['description'] ?? '');
                $categoryData = [
                  'name' => $categoryName,
                  'description' => strip_tags($categoryDescription)
                ];
                $categoryResult = $this->categoryModel->createFromWooCommerce($userId, $categoryData);
                if ($categoryResult['success']) {
                  $productData['category_id'] = $categoryResult['category_id'];
                }
              } else {
                $productData['category_id'] = $localCategory['id'];
              }
            }
          }

          // Check if product exists by SKU
          $existingProduct = null;
          if (!empty($productData['sku'])) {
            $existingProduct = $this->productModel->getProductBySku($userId, $productData['sku']);
          }

          if ($existingProduct) {
            // Update existing product
            $result = $this->productModel->updateFromWooCommerce(
              $userId,
              $existingProduct['id'],
              $productData
            );

            if ($result['success']) {
              // If variable product, sync attributes and variations
              if (($productData['product_type'] ?? 'simple') === 'variable') {
                // Convert WooCommerce object to array for webhook service
                $wooProductArray = json_decode(json_encode($wooProduct), true);
                $this->webhookService->syncVariableProductData($existingProduct['id'], $wooProductArray, $userId);
              }

              $this->updateProductWooStatus($existingProduct['id'], $input['api_id'], $wooProduct->id);
              $successCount++;
              $updatedCount++;
              $results[] = [
                'product_name' => $productData['name'],
                'action' => 'updated',
                'success' => true
              ];
            } else {
              $failCount++;
              $results[] = [
                'product_name' => $productData['name'],
                'action' => 'update_failed',
                'success' => false,
                'message' => $result['message'] ?? 'Unknown error'
              ];
            }
          } else {
            // Create new product
            $result = $this->productModel->createFromWooCommerce($userId, $productData);

            if ($result['success']) {
              // If variable product, sync attributes and variations
              if (($productData['product_type'] ?? 'simple') === 'variable') {
                // Convert WooCommerce object to array for webhook service
                $wooProductArray = json_decode(json_encode($wooProduct), true);
                $this->webhookService->syncVariableProductData($result['product_id'], $wooProductArray, $userId);
              }

              $this->updateProductWooStatus($result['product_id'], $input['api_id'], $wooProduct->id);
              $successCount++;
              $createdCount++;
              $results[] = [
                'product_name' => $productData['name'],
                'action' => 'created',
                'success' => true
              ];
            } else {
              $failCount++;
              $results[] = [
                'product_name' => $productData['name'],
                'action' => 'create_failed',
                'success' => false,
                'message' => $result['message'] ?? 'Unknown error'
              ];
            }
          }
        } catch (Exception $e) {
          $failCount++;
          $results[] = [
            'product_name' => $wooProduct->name ?? 'Unknown',
            'action' => 'failed',
            'success' => false,
            'message' => $e->getMessage()
          ];
        }
      }

      $this->jsonResponse([
        'success' => $failCount === 0,
        'message' => "Imported {$successCount} product(s) ({$createdCount} new, {$updatedCount} updated), {$failCount} failed",
        'total' => count($allProducts),
        'success_count' => $successCount,
        'created_count' => $createdCount,
        'updated_count' => $updatedCount,
        'fail_count' => $failCount,
        'details' => $results
      ]);
    } catch (Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Sync product from WooCommerce (update existing product with WooCommerce data)
   */
  public function syncFromWooCommerce()
  {
    $userId = $this->requireAuth();

    // Check rate limit (shared across all WooCommerce operations)
    $rateLimiter = new ApiRateLimiter($this->conn, $userId);
    $rateLimit = $rateLimiter->isAllowed('woocommerce_refresh', 5, 60); // 5 requests per minute for all WooCommerce operations

    if (!$rateLimit['allowed']) {
      $this->jsonResponse([
        'success' => false,
        'error' => $rateLimit['message'],
        'rate_limited' => true,
        'reset_in' => $rateLimit['reset_in']
      ], 429);
      return;
    }

    try {
      // Record the API request
      $rateLimiter->recordRequest('woocommerce_refresh');

      $input = json_decode(file_get_contents('php://input'), true);

      if (!$input || empty($input['product_id'])) {
        throw new Exception('Product ID is required');
      }

      $productId = $input['product_id'];

      // Get product's sync status to find the WooCommerce product ID
      $syncStatus = $this->productModel->getWooSyncStatus($userId, $productId);

      if (!$syncStatus || empty($syncStatus['woo_id']) || empty($syncStatus['api_id'])) {
        throw new Exception('Product is not linked to WooCommerce. Please sync to WooCommerce first.');
      }

      // Get API configuration
      $api = $this->wooApiModel->getById($syncStatus['api_id']);
      if (!$api) {
        throw new Exception('API configuration not found');
      }

      if (!$api['is_active']) {
        throw new Exception('API configuration is not active');
      }

      // Get product from WooCommerce
      $enableImageSync = !empty($api['app_password']);
      $service = new WooCommerceService($api['store_url'], $api['consumer_key'], $api['consumer_secret'], $api['app_password'], $enableImageSync, $api['app_username'] ?? null, $this->conn, $input['api_id'] ?? $api['id']);
      $wooResult = $service->importProduct($syncStatus['woo_id']);

      if (!$wooResult['success']) {
        throw new Exception($wooResult['message'] ?? 'Failed to fetch product from WooCommerce');
      }

      $wooProduct = $wooResult['product'];

      // Update product in inventory
      $result = $this->productModel->updateFromWooCommerce($userId, $productId, $wooProduct);

      if ($result['success']) {
        // If variable product, sync attributes and variations
        if (($wooProduct['product_type'] ?? 'simple') === 'variable') {
          $this->webhookService->syncVariableProductData($productId, $wooProduct, $userId);
        }

        $this->jsonResponse([
          'success' => true,
          'message' => 'Product synced from WooCommerce successfully'
        ]);
      } else {
        throw new Exception($result['message'] ?? 'Failed to update product');
      }
    } catch (Exception $e) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], 400);
    }
  }

  /**
   * Update product WooCommerce sync status
   */
  private function updateProductWooStatus($productId, $apiId, $wooId = null, $product = null, $hash = null)
  {
    try {
      // Store WooCommerce sync info in settings
      $settingKey = "woo_sync_{$productId}";
      $syncData = [
        'api_id' => $apiId,
        'woo_id' => $wooId,
        'synced_at' => date('Y-m-d H:i:s')
      ];

      // Store hash if provided (for change detection)
      if ($hash !== null) {
        $syncData['hash'] = $hash;
      }

      $settingValue = json_encode($syncData);

      $sql = "INSERT INTO settings (setting_key, setting_value, data_type, user_id)
              VALUES (?, ?, 'json', ?)
              ON DUPLICATE KEY UPDATE
              setting_value = VALUES(setting_value),
              updated_at = CURRENT_TIMESTAMP";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$settingKey, $settingValue, $_SESSION['user_id']]);

      // If product had status 'active', update it to 'published' after successful WooCommerce sync
      if ($product && isset($product['status']) && $product['status'] === 'active') {
        $userId = $_SESSION['user_id'] ?? null;
        if ($userId) {
          $updateResult = $this->productModel->updateProductStatus($userId, $productId, 'published');
          if ($updateResult['success']) {
            error_log("Product #{$productId} status updated from 'active' to 'published' after WooCommerce sync");
          } else {
            error_log("Failed to update product #{$productId} status after sync: " . $updateResult['message']);
          }
        }
      }
    } catch (Exception $e) {
      error_log("Error updating product WooCommerce status: " . $e->getMessage());
    }
  }

  private function resolveApiIdForUser(int $userId, $inputApiId = null): int
  {
    $apiId = (int)($inputApiId ?? 0);
    $api = null;

    if ($apiId > 0) {
      $api = $this->wooApiModel->getById($apiId);
    }

    if (!$api) {
      $api = $this->wooApiModel->getActive();
      if (!$api) {
        throw new Exception('API configuration not found');
      }
      $apiId = (int)$api['id'];
    }

    if (empty($api['is_active'])) {
      throw new Exception('API configuration is not active');
    }

    return $apiId;
  }

  private function mapSyncStatusLabel(string $status, string $progressMessage = ''): string
  {
    if ($status === 'queued' && stripos($progressMessage, 'retry') !== false) {
      return 'Retrying sync';
    }

    switch ($status) {
      case 'queued':
        return 'Sync started';
      case 'processing':
        return 'Sync in progress';
      case 'completed':
        return 'Sync completed';
      case 'failed':
        return 'Sync needs attention';
      default:
        return 'Sync update';
    }
  }

  private function mapSyncTypeLabel(string $jobType): string
  {
    switch ($jobType) {
      case 'import_all':
        return 'Import from WooCommerce';
      case 'sync_single':
      case 'sync_selected':
      case 'sync_multiple':
      case 'sync_all':
      default:
        return 'Sync to WooCommerce';
    }
  }

  private function enqueueWooJob(int $userId, int $apiId, string $jobType, array $payload, int $totalItems = 0): int
  {
    $apiId = $this->resolveApiIdForUser($userId, $apiId);

    $this->syncJobModel->ensureTablesExist();
    return $this->syncJobModel->enqueue($userId, $apiId, $jobType, $payload, 3, $totalItems);
  }

  /**
   * Download image from WooCommerce and save it locally
   * Returns the local image path on success, null on failure
   */
  private function downloadImageFromWooCommerce($imageUrl, $productName = '')
  {
    try {
      if (empty($imageUrl)) {
        return null;
      }

      error_log("Downloading image from WooCommerce: {$imageUrl}");

      // Create uploads directory if it doesn't exist
      $uploadsDir = $_SERVER['DOCUMENT_ROOT'] . '/inventory/public/uploads/products/';
      if (!is_dir($uploadsDir)) {
        mkdir($uploadsDir, 0755, true);
      }

      // Get file extension from URL
      $pathInfo = pathinfo(parse_url($imageUrl, PHP_URL_PATH));
      $extension = $pathInfo['extension'] ?? 'jpg';

      // Generate unique filename
      $sanitizedName = $this->sanitizeFileName($productName);
      $uniqueFileName = $sanitizedName . '-' . time() . '.' . $extension;
      $localPath = $uploadsDir . $uniqueFileName;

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

  /**
   * Mask secret for display
   */
  private function maskSecret($secret)
  {
    $length = strlen($secret);
    if ($length <= 8) {
      return str_repeat('*', $length);
    }

    return substr($secret, 0, 4) . str_repeat('*', $length - 8) . substr($secret, -4);
  }

  /**
   * Register webhooks for a WooCommerce API connection (public endpoint)
   */
  public function registerWebhooks()
  {
    try {
      $data = json_decode(file_get_contents('php://input'), true);

      if (!isset($data['api_id'])) {
        $this->jsonResponse([
          'success' => false,
          'message' => 'API ID is required'
        ], 400);
        return;
      }

      $apiId = (int)$data['api_id'];
      $userId = $_SESSION['user_id'];
      $customUrl = $data['delivery_url'] ?? null;

      $result = $this->autoRegisterWebhooks($apiId, $userId, $customUrl);
      $this->jsonResponse($result, $result['success'] ? 200 : 500);
    } catch (\Exception $e) {
      error_log("Error registering webhooks: " . $e->getMessage());
      $this->jsonResponse([
        'success' => false,
        'message' => 'Failed to register webhooks: ' . $e->getMessage()
      ], 500);
    }
  }

  /**
   * Automatically register webhooks for an API connection
   * This is called internally when API is added or manually via endpoint
   *
   * @param int $apiId WooCommerce API ID
   * @param int $userId User ID
   * @param string|null $customDeliveryUrl Optional custom delivery URL
   * @return array Result with success status and details
   */
  private function autoRegisterWebhooks($apiId, $userId, $customDeliveryUrl = null)
  {
    try {
      // Get API configuration
      $apiModel = new \App\Models\WooCommerceAPI($this->conn, $userId);
      $api = $apiModel->getById($apiId);

      if (!$api) {
        return [
          'success' => false,
          'message' => 'API configuration not found'
        ];
      }

      // Initialize WooCommerce service
      $service = new \App\Services\WooCommerceService(
        $api['store_url'],
        $api['consumer_key'],
        $api['consumer_secret'],
        $api['app_password'],
        false,
        $api['app_username']
      );

      // Generate webhook secret
      $secret = bin2hex(random_bytes(32));

      // Get the webhook delivery URL
      if ($customDeliveryUrl) {
        $deliveryUrl = $customDeliveryUrl;
      } else {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        $deliveryUrl = $protocol . '://' . $host . '/inventory/public/webhook/receive';
      }

      error_log("Auto-registering webhooks for API ID {$apiId} with delivery URL: {$deliveryUrl}");

      // Register webhooks in WooCommerce
      $results = $service->registerInventoryWebhooks($deliveryUrl, $secret);

      // Store webhook configurations in database
      $webhookModel = new \App\Models\WooCommerceWebhook($userId);
      $savedCount = 0;
      $failedCount = 0;

      foreach ($results as $topic => $result) {
        if ($result['success']) {
          $webhook = $result['webhook'];

          try {
            $webhookModel->create([
              'user_id' => $userId,
              'woocommerce_api_id' => $apiId,
              'woocommerce_webhook_id' => $webhook['id'],
              'name' => $webhook['name'],
              'topic' => $topic,
              'delivery_url' => $deliveryUrl,
              'secret' => $secret,
              'status' => $webhook['status']
            ]);
            $savedCount++;
            error_log("Successfully registered webhook: {$topic}");
          } catch (\Exception $e) {
            error_log("Failed to save webhook {$topic}: " . $e->getMessage());
            $failedCount++;
          }
        } else {
          error_log("Failed to create webhook in WooCommerce: {$topic} - " . ($result['message'] ?? 'Unknown error'));
          $failedCount++;
        }
      }

      return [
        'success' => $savedCount > 0,
        'message' => "Registered {$savedCount} webhook(s). {$failedCount} failed.",
        'registered' => $savedCount,
        'failed' => $failedCount,
        'results' => $results,
        'delivery_url' => $deliveryUrl
      ];
    } catch (\Exception $e) {
      error_log("Error in autoRegisterWebhooks: " . $e->getMessage());
      return [
        'success' => false,
        'message' => 'Failed to register webhooks: ' . $e->getMessage()
      ];
    }
  }

  /**
   * Delete all webhooks for an API connection
   *
   * @param int $apiId WooCommerce API ID
   * @param int $userId User ID
   * @param array $api API configuration
   */
  private function deleteWebhooksForApi($apiId, $userId, $api)
  {
    try {
      // Get all webhooks for this API
      $webhookModel = new \App\Models\WooCommerceWebhook($userId);
      $webhooks = $webhookModel->getByApiId($apiId);

      if (empty($webhooks)) {
        error_log("No webhooks found for API ID {$apiId}");
        return;
      }

      // Initialize WooCommerce service
      try {
        $service = new \App\Services\WooCommerceService(
          $api['store_url'],
          $api['consumer_key'],
          $api['consumer_secret'],
          $api['app_password'],
          false,
          $api['app_username']
        );

        // Delete each webhook from WooCommerce
        foreach ($webhooks as $webhook) {
          try {
            $service->deleteWebhook($webhook['woocommerce_webhook_id']);
            error_log("Deleted webhook {$webhook['topic']} from WooCommerce");
          } catch (\Exception $e) {
            error_log("Failed to delete webhook from WooCommerce: " . $e->getMessage());
            // Continue even if WooCommerce deletion fails
          }
        }
      } catch (\Exception $e) {
        error_log("Failed to initialize WooCommerce service for webhook deletion: " . $e->getMessage());
        // Continue to delete from local database
      }

      // Delete webhooks from local database
      $webhookModel->deleteByApiId($apiId);
      error_log("Deleted all webhooks from database for API ID {$apiId}");
    } catch (\Exception $e) {
      error_log("Error deleting webhooks for API: " . $e->getMessage());
      // Don't throw - allow API deletion to continue
    }
  }
}
