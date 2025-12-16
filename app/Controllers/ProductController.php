<?php

namespace App\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\Supplier;
use App\Models\WooCommerceAPI;
use App\Services\WooCommerceService;
use App\Helpers\PaginationBuilder;
use App\Helpers\ValidationHelper;
use App\Helpers\ActivityLogger;
use Exception;

/**
 * ProductController
 * 
 * Handles all product-related operations including CRUD and search
 * Extends BaseController to inherit all helper traits
 */
class ProductController extends BaseController
{
  private $productModel;
  private $categoryModel;
  private $supplierModel;
  private $wooApiModel;

  /**
   * Constructor
   * 
   * @param PDO $conn Database connection object
   */
  public function __construct($conn)
  {
    parent::__construct($conn);
    $this->productModel = new Product($conn);
    $this->categoryModel = new Category($conn);
    $this->supplierModel = new Supplier($conn);
    $userId = $_SESSION['user_id'] ?? null;
    $this->wooApiModel = new WooCommerceAPI($conn, $userId);
  }

  /**
   * Display products index page with filtering, sorting, and pagination
   * Supports search, active/inactive filtering, stock status, and customizable items per page
   */
  public function index()
  {
    $userId = $this->requireAuth();

    // Get parameters using helpers
    $pagination = $this->getPaginationParams();
    $filter = $this->getFilterParams('product');
    $sort = $this->getSortParams();

    // Get counts
    $total_products = $this->productModel->count($userId);
    $filtered_products = $this->productModel->getFilteredCount($userId, $filter, $pagination['search']);

    // Build pagination parameters
    $paginationParams = $this->buildPaginationLinkParams($filter, $sort, 'product');
    $paginationObj = PaginationBuilder::build(
      $pagination['page'],
      $filtered_products,
      $pagination['per_page'],
      $paginationParams
    );

    // Get products
    $products = $this->productModel->getAllProducts(
      $userId,
      $pagination['per_page'],
      $this->calculateOffset($pagination['page'], $pagination['per_page']),
      $filter,
      $pagination['search'],
      $sort
    );

    // Add WooCommerce sync status to each product
    foreach ($products as &$product) {
      $product['woo_synced'] = $this->productModel->isWooSynced($userId, $product['id']);
      $product['woo_sync_info'] = $this->productModel->getWooSyncStatus($userId, $product['id']);
    }
    unset($product); // Break the reference

    // Get categories and suppliers for dropdowns
    $categories = $this->categoryModel->getAllCategories($userId);
    $suppliers = $this->supplierModel->getAllSuppliers($userId);

    // Get WooCommerce API configuration status
    $wooApiStatus = $this->getWooApiStatus();

    // Render view
    $this->render('products/index.php', [
      'products' => $products,
      'pagination' => $paginationObj,
      'filter' => $filter,
      'sort' => $sort,
      'categories' => $categories,
      'suppliers' => $suppliers,
      'total_products' => $total_products,
      'filtered_products' => $filtered_products,
      'search' => $pagination['search'],
      'page' => $pagination['page'],
      'per_page' => $pagination['per_page'],
      'wooApiStatus' => $wooApiStatus
    ]);
  }

  /**
   * Create a new product
   * Displays form on GET, processes submission on POST
   */
  public function create()
  {
    $userId = $this->requireAuth();

    if ($this->isPostRequest()) {
      try {
        // Validate and extract input
        $productData = $this->validateProductInput();

        // Create product
        $result = $this->productModel->addProduct($userId, $productData);

        // Log activity on success
        if ($result['success'] && isset($result['product_id'])) {
          ActivityLogger::log('product', $productData['name'], 'created', null, $userId);

          // Auto-sync to WooCommerce if auto-sync is enabled
          $this->autoSyncToWooCommerce($result['product_id'], $userId, true);
        }

        // Handle response (automatically detects AJAX vs regular request)
        $this->handleResponse(
          $result,
          "{$this->baseUrl}/products",
          'Product created successfully'
        );
      } catch (Exception $e) {
        $this->handleError($e, "{$this->baseUrl}/products/new");
      }
    }

    // Show form - load categories and suppliers
    $categories = $this->categoryModel->getAllCategories($userId);
    $suppliers = $this->supplierModel->getAllSuppliers($userId);
    $hasWooCommerce = $this->hasWooCommerceAPI();

    $shippingClasses = [];
    if ($hasWooCommerce) {
      $wooService = $this->getWooService();
      if ($wooService) {
        $shippingClasses = $wooService->getShippingClasses();
      }
    }

    $this->render('products/new.php', [
      'categories' => $categories,
      'suppliers' => $suppliers,
      'hasWooCommerce' => $hasWooCommerce,
      'shippingClasses' => $shippingClasses
    ]);
  }

  /**
   * Edit an existing product
   * Displays edit form on GET, processes update on POST
   * 
   * @param int $id Product ID to edit
   */
  public function edit($id)
  {
    $userId = $this->requireAuth();

    // Get product
    $product = $this->productModel->getProductById($userId, $id);

    if (!$product) {
      $this->redirectWithError("{$this->baseUrl}/products", 'Product not found');
    }

    if ($this->isPostRequest()) {
      try {
        // Validate and extract input
        $productData = $this->validateProductInput();

        // Update product
        $result = $this->productModel->updateProduct($userId, $id, $productData);

        // Log activity on success
        if ($result['success']) {
          ActivityLogger::log('product', $productData['name'], 'updated', null, $userId);

          // Auto-sync to WooCommerce if product was previously synced or auto-sync is enabled
          $this->autoSyncToWooCommerce($id, $userId);
        }

        // Handle response
        $this->handleResponse(
          $result,
          "{$this->baseUrl}/products",
          'Product updated successfully'
        );
      } catch (Exception $e) {
        $this->handleError($e, "{$this->baseUrl}/products/edit/{$id}");
      }
    }

    // Show edit form - load categories and suppliers
    $categories = $this->categoryModel->getAllCategories($userId);
    $suppliers = $this->supplierModel->getAllSuppliers($userId);
    $hasWooCommerce = $this->hasWooCommerceAPI();

    $shippingClasses = [];
    if ($hasWooCommerce) {
      $wooService = $this->getWooService();
      if ($wooService) {
        $shippingClasses = $wooService->getShippingClasses();
      }
    }

    $this->render('products/edit.php', [
      'product' => $product,
      'categories' => $categories,
      'suppliers' => $suppliers,
      'hasWooCommerce' => $hasWooCommerce,
      'shippingClasses' => $shippingClasses
    ]);
  }

  /**
   * Delete a single product
   * AJAX endpoint that returns JSON response
   * 
   * @param int $id Product ID to delete
   */
  public function delete($id)
  {
    $userId = $this->requireAuth();

    try {
      $product = $this->productModel->getProductById($userId, $id);

      if (!$product) {
        $this->jsonError('Product not found', 404);
      }

      $result = $this->productModel->deleteProduct($userId, $id);

      if ($result['success']) {
        ActivityLogger::log('product', $product['name'], 'deleted', null, $userId);
        $this->jsonSuccess(null, 'Product deleted successfully');
      } else {
        $this->jsonError($result['message'] ?? 'Failed to delete product', 400);
      }
    } catch (Exception $e) {
      $this->jsonError($e->getMessage(), 400);
    }
  }

  /**
   * Delete multiple products at once
   * AJAX endpoint that accepts array of product IDs
   * Logs each deletion for audit trail
   */
  public function bulkDelete()
  {
    $userId = $this->requireAuth();
    $this->handleBulkDelete($this->productModel, $userId, 'product');
  }

  /**
   * Search products via AJAX
   * Returns filtered and paginated results as JSON
   * Supports search query, filtering, sorting, and pagination
   */
  public function searchAjax()
  {
    $userId = $this->requireAuth();

    $this->handleSearchAjax(
      $this->productModel,
      $userId,
      $this->getPaginationParams(),
      $this->getFilterParams('product'),
      $this->getSortParams(),
      'product',
      'getFilteredCount',
      'getAllProducts',
      'products',
      function ($products, $model, $userId) {
        // Add WooCommerce sync status to each product
        foreach ($products as &$product) {
          $product['woo_synced'] = $model->isWooSynced($userId, $product['id']);
        }
        unset($product); // Break the reference
        return $products;
      }
    );
  }

  /**
   * Get product details
   * Returns JSON for AJAX requests, renders view for regular requests
   * 
   * @param int $id Product ID
   */
  public function details($id)
  {
    $userId = $this->requireAuth();

    $this->handleDetails(
      $this->productModel,
      $id,
      $userId,
      'product',
      "{$this->baseUrl}/products"
    );
  }

  /**
   * Check for duplicate product name or SKU
   * AJAX endpoint for real-time validation during create/edit
   * Optionally excludes a specific product ID (useful when editing)
   */
  public function checkDuplicate()
  {
    $userId = $this->requireAuth();

    // Parse JSON input
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
      $this->jsonError('Invalid input', 400);
    }

    $name = $input['name'] ?? '';
    $sku = $input['sku'] ?? '';
    $excludeId = $input['excludeId'] ?? null;

    $duplicates = [];

    try {
      // Check for duplicate name
      if (!empty($name)) {
        $nameExists = $this->productModel->checkDuplicateName($userId, $name, $excludeId);
        if ($nameExists) {
          $duplicates['name'] = 'A product with this name already exists';
        }
      }

      // Check for duplicate SKU
      if (!empty($sku)) {
        $skuExists = $this->productModel->checkDuplicateSku($userId, $sku, $excludeId);
        if ($skuExists) {
          $duplicates['sku'] = 'A product with this SKU already exists';
        }
      }

      $this->jsonSuccess(['duplicates' => $duplicates]);
    } catch (Exception $e) {
      $this->jsonError($e->getMessage(), 500);
    }
  }

  /**
   * Check if WooCommerce API is configured and active
   * 
   * @return bool True if at least one active WooCommerce API exists
   */
  private function hasWooCommerceAPI(): bool
  {
    try {
      // Get only active APIs
      $activeApis = $this->wooApiModel->getAll(true);
      return !empty($activeApis);
    } catch (Exception $e) {
      error_log("Error checking WooCommerce API: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Get WooCommerce API configuration status
   * 
   * @return array Status information including 'configured', 'active', 'message'
   */
  private function getWooApiStatus(): array
  {
    try {
      // Get all APIs
      $allApis = $this->wooApiModel->getAll(false);

      if (empty($allApis)) {
        return [
          'configured' => false,
          'active' => false,
          'message' => 'WooCommerce API not configured. Please configure it in Settings to enable synchronization.'
        ];
      }

      // Check if any API is active
      $activeApis = array_filter($allApis, function ($api) {
        return !empty($api['is_active']);
      });

      if (empty($activeApis)) {
        return [
          'configured' => true,
          'active' => false,
          'message' => 'WooCommerce API is configured but inactive. Please activate it in Settings to enable synchronization.'
        ];
      }

      return [
        'configured' => true,
        'active' => true,
        'message' => 'WooCommerce API is active and ready for synchronization.'
      ];
    } catch (Exception $e) {
      error_log("Error getting WooCommerce API status: " . $e->getMessage());
      return [
        'configured' => false,
        'active' => false,
        'message' => 'Unable to check WooCommerce API status.'
      ];
    }
  }

  /**
   * Validate and extract product input from POST data
   * 
   * @return array Validated product data
   * @throws Exception If validation fails
   */
  private function validateProductInput(): array
  {
    // Detect form mode (WooCommerce vs Regular)
    $isWooMode = !empty($_POST['woo_name']) || !empty($_POST['woo_sku']);
    $isRegMode = !empty($_POST['reg_name']) || !empty($_POST['reg_sku']);

    // Determine field prefix
    $prefix = $isWooMode ? 'woo_' : ($isRegMode ? 'reg_' : '');

    // Sanitize basic input - check with and without prefix
    $name = trim($_POST[$prefix . 'name'] ?? $_POST['name'] ?? '');
    $sku = trim($_POST[$prefix . 'sku'] ?? $_POST['sku'] ?? '');
    $description = trim($_POST[$prefix . 'description'] ?? $_POST['description'] ?? '');
    $short_description = trim($_POST[$prefix . 'short_description'] ?? $_POST['short_description'] ?? '');
    $brand = trim($_POST[$prefix . 'brand'] ?? $_POST['brand'] ?? '');
    $status = $_POST[$prefix . 'status'] ?? $_POST['status'] ?? 'active';

    // For WooCommerce mode, use WooCommerce statuses
    if ($isWooMode) {
      // WooCommerce uses: published, draft, pending
      if (!in_array($status, ['published', 'draft', 'pending'])) {
        $status = 'published'; // Default for WooCommerce
      }
    } else {
      // Regular mode uses: active, inactive
      if (!in_array($status, ['active', 'inactive'])) {
        $status = 'active';
      }
    }

    // Handle price field (woo uses 'regular_price', reg uses 'price')
    $price = floatval($_POST[$prefix . 'regular_price'] ?? $_POST[$prefix . 'price'] ?? $_POST['price'] ?? 0);

    // Handle stock field (woo uses 'stock_quantity', reg uses 'stock')
    $stock = intval($_POST[$prefix . 'stock_quantity'] ?? $_POST[$prefix . 'stock'] ?? $_POST['stock'] ?? 0);

    // Category and supplier - use NULL if not provided or 0
    $categoryValue = 0;

    if ($isWooMode) {
      // Explicitly check woo_category
      if (isset($_POST['woo_category']) && $_POST['woo_category'] !== '') {
        $categoryValue = intval($_POST['woo_category']);
      }
    } else {
      // Regular mode
      if (isset($_POST['reg_category']) && $_POST['reg_category'] !== '') {
        $categoryValue = intval($_POST['reg_category']);
      } elseif (isset($_POST['category']) && $_POST['category'] !== '') {
        $categoryValue = intval($_POST['category']);
      }
    }

    $category = $categoryValue > 0 ? $categoryValue : null;

    $supplierValue = intval($_POST[$prefix . 'supplier'] ?? $_POST['supplier'] ?? 0);
    $supplier = $supplierValue > 0 ? $supplierValue : null;

    // Image upload
    $image = $_FILES[$prefix . 'image'] ?? $_FILES['image'] ?? null;

    // Gallery images upload
    $galleryImages = $_FILES[$prefix . 'gallery'] ?? $_FILES['woo_gallery'] ?? null;

    // Existing gallery images (for edit mode)
    $existingGallery = $_POST['existing_gallery'] ?? null;

    // Sanitize WooCommerce-specific fields
    $sale_price = !empty($_POST[$prefix . 'sale_price']) ? floatval($_POST[$prefix . 'sale_price']) : null;
    $sale_date_from = !empty($_POST[$prefix . 'date_on_sale_from']) ? $_POST[$prefix . 'date_on_sale_from'] : null;
    $sale_date_to = !empty($_POST[$prefix . 'date_on_sale_to']) ? $_POST[$prefix . 'date_on_sale_to'] : null;
    $low_stock_amount = !empty($_POST[$prefix . 'low_stock_amount']) ? intval($_POST[$prefix . 'low_stock_amount']) : null;
    $enable_low_stock_alert = isset($_POST[$prefix . 'enable_low_stock_alert']) ? 1 : 0;
    $product_type = $_POST[$prefix . 'type'] ?? $_POST['product_type'] ?? 'simple';
    $featured = isset($_POST[$prefix . 'featured']) ? 1 : 0;
    $virtual = isset($_POST[$prefix . 'virtual']) ? 1 : 0;
    $tax_status = $_POST[$prefix . 'tax_status'] ?? $_POST['tax_status'] ?? 'taxable';
    $tax_class = trim($_POST[$prefix . 'tax_class'] ?? $_POST['tax_class'] ?? '');
    $weight = !empty($_POST[$prefix . 'weight']) ? floatval($_POST[$prefix . 'weight']) : null;
    $length = !empty($_POST[$prefix . 'length']) ? floatval($_POST[$prefix . 'length']) : null;
    $width = !empty($_POST[$prefix . 'width']) ? floatval($_POST[$prefix . 'width']) : null;
    $height = !empty($_POST[$prefix . 'height']) ? floatval($_POST[$prefix . 'height']) : null;
    $shipping_class = trim($_POST[$prefix . 'shipping_class'] ?? $_POST['shipping_class'] ?? '');
    $purchase_note = trim($_POST[$prefix . 'purchase_note'] ?? $_POST['purchase_note'] ?? '');
    $tags = trim($_POST[$prefix . 'tags'] ?? $_POST['tags'] ?? '');
    $reviews_allowed = isset($_POST[$prefix . 'reviews_allowed']) ? 1 : 0;
    $sold_individually = isset($_POST[$prefix . 'sold_individually']) ? 1 : 0;
    $backorders = $_POST['woo_backorders'] ?? 'no';

    // Validate required fields
    if ($error = ValidationHelper::validateRequired($name, 'Product name')) {
      throw new Exception($error);
    }
    // Validate name length
    if ($error = ValidationHelper::validateName($name, 2, 200, 'Product name')) {
      throw new Exception($error);
    }
    if ($error = ValidationHelper::validateRequired($sku, 'SKU')) {
      throw new Exception($error);
    }
    // Validate SKU length
    if ($error = ValidationHelper::validateName($sku, 2, 100, 'SKU')) {
      throw new Exception($error);
    }

    // Validate numeric fields
    if ($error = ValidationHelper::validateNumeric($price, 'Price', 0)) {
      throw new Exception($error);
    }
    if ($error = ValidationHelper::validateNumeric($stock, 'Stock', 0)) {
      throw new Exception($error);
    }

    // Validate sale price if provided
    if ($sale_price !== null && $sale_price < 0) {
      throw new Exception('Sale price cannot be negative');
    }
    if ($sale_price !== null && $sale_price > $price) {
      throw new Exception('Sale price cannot be higher than regular price');
    }

    // Validate dimensions if provided
    if ($weight !== null && $weight < 0) {
      throw new Exception('Weight cannot be negative');
    }
    if ($length !== null && $length < 0) {
      throw new Exception('Length cannot be negative');
    }
    if ($width !== null && $width < 0) {
      throw new Exception('Width cannot be negative');
    }
    if ($height !== null && $height < 0) {
      throw new Exception('Height cannot be negative');
    }

    // Validate status
    if ($isWooMode) {
      // WooCommerce status values
      $validStatuses = ['published', 'draft', 'pending'];
      if (!in_array($status, $validStatuses)) {
        throw new Exception('Invalid status. Must be one of: published, draft, pending');
      }
    } else {
      // Regular mode status values
      if ($error = ValidationHelper::validateStatus($status)) {
        throw new Exception($error);
      }
    }

    return [
      'name' => $name,
      'sku' => $sku,
      'description' => $description,
      'short_description' => $short_description,
      'brand' => $brand ?: null,
      'price' => $price,
      'sale_price' => $sale_price,
      'sale_date_from' => $sale_date_from,
      'sale_date_to' => $sale_date_to,
      'stock' => $stock,
      'low_stock_amount' => $low_stock_amount,
      'enable_low_stock_alert' => $enable_low_stock_alert,
      'category_id' => $category,
      'supplier_id' => $supplier,
      'status' => $status,
      'product_type' => $product_type,
      'featured' => $featured,
      'virtual' => $virtual,
      'tax_status' => $tax_status,
      'tax_class' => $tax_class,
      'weight' => $weight,
      'length' => $length,
      'width' => $width,
      'height' => $height,
      'shipping_class' => $shipping_class,
      'purchase_note' => $purchase_note,
      'tags' => $tags,
      'reviews_allowed' => $reviews_allowed,
      'sold_individually' => $sold_individually,
      'backorders' => $backorders,
      'image' => $image,
      'gallery_images' => $galleryImages,
      'existing_gallery' => $existingGallery
    ];
  }

  /**
   * Auto-sync product to WooCommerce
   * This is called automatically after product create/update
   * 
   * @param int $productId Product ID to sync
   * @param int $userId User ID
   * @param bool $isNewProduct Whether this is a new product
   */
  private function autoSyncToWooCommerce($productId, $userId, $isNewProduct = false)
  {
    try {
      // Check if product was previously synced
      $syncStatus = $this->productModel->getWooSyncStatus($userId, $productId);

      // Only sync if:
      // 1. Product was previously synced (so we keep it in sync)
      // 2. OR it's a new product and auto-sync for new products is enabled in settings
      $shouldSync = false;

      if ($syncStatus !== null) {
        // Product was previously synced, so keep it in sync
        $shouldSync = true;
        $apiId = $syncStatus['api_id'];
        $wooId = $syncStatus['woo_id'] ?? null;
      } elseif ($isNewProduct) {
        // Check if auto-sync for new products is enabled
        $autoSyncEnabled = $this->getAutoSyncSetting($userId);
        if ($autoSyncEnabled) {
          // Get the first active API
          $activeApi = $this->getActiveWooApi();
          if ($activeApi) {
            $shouldSync = true;
            $apiId = $activeApi['id'];
            $wooId = null;
          }
        }
      }

      if (!$shouldSync) {
        return; // No sync needed
      }

      // Get product details
      $product = $this->productModel->getProductById($userId, $productId);
      if (!$product) {
        error_log("Auto-sync failed: Product not found (ID: {$productId})");
        return;
      }

      // Get category details if product has a category
      $category = null;
      if (!empty($product['category_id'])) {
        $category = $this->categoryModel->getCategoryById($userId, $product['category_id']);
      }

      // Get API configuration
      $api = $this->wooApiModel->getById($apiId);
      if (!$api || !$api['is_active']) {
        error_log("Auto-sync failed: API configuration not found or inactive (API ID: {$apiId})");
        return;
      }

      // Sync to WooCommerce with category
      $enableImageSync = !empty($api['app_password']);
      error_log("Auto-sync: Image sync " . ($enableImageSync ? "enabled" : "disabled") . " for product '{$product['name']}' (Image: " . ($product['image'] ?: 'none') . ")");
      $service = new WooCommerceService($api['store_url'], $api['consumer_key'], $api['consumer_secret'], $api['app_password'], $enableImageSync, $api['app_username'] ?? null);
      $result = $service->syncProduct($product, $category, $wooId);

      // Update product with WooCommerce sync status if successful
      if ($result['success']) {
        $this->updateProductWooStatus($productId, $apiId, $result['woo_id'] ?? null);
        error_log("Auto-sync successful: Product '{$product['name']}' (ID: {$productId}) synced to WooCommerce");
      } else {
        error_log("Auto-sync failed: " . ($result['message'] ?? 'Unknown error'));
      }
    } catch (Exception $e) {
      error_log("Auto-sync error: " . $e->getMessage());
      // Don't throw exception - we don't want to break the product update if sync fails
    }
  }

  /**
   * Get WooCommerce Service instance
   * 
   * @return WooCommerceService|null
   */
  private function getWooService()
  {
    $api = $this->getActiveWooApi();
    if ($api) {
      return new WooCommerceService(
        $api['store_url'],
        $api['consumer_key'],
        $api['consumer_secret'],
        $api['app_password'],
        !empty($api['app_password']),
        $api['app_username'] ?? null
      );
    }
    return null;
  }

  /**
   * Get the first active WooCommerce API configuration
   * 
   * @return array|null API configuration or null
   */
  private function getActiveWooApi()
  {
    try {
      $apis = $this->wooApiModel->getAll(true); // Get only active APIs
      return !empty($apis) ? $apis[0] : null;
    } catch (Exception $e) {
      error_log("Error getting active WooCommerce API: " . $e->getMessage());
      return null;
    }
  }

  /**
   * Check if auto-sync for new products is enabled
   * 
   * @param int $userId User ID
   * @return bool True if enabled
   */
  private function getAutoSyncSetting($userId)
  {
    try {
      require_once __DIR__ . '/SettingsController.php';
      return (bool)SettingsController::getSetting($this->conn, $userId, 'woo_auto_sync_new', false);
    } catch (Exception $e) {
      error_log("Error getting auto-sync setting: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Update product WooCommerce sync status
   * 
   * @param int $productId Product ID
   * @param int $apiId WooCommerce API ID
   * @param int|null $wooId WooCommerce product ID
   */
  private function updateProductWooStatus($productId, $apiId, $wooId = null)
  {
    try {
      $userId = $_SESSION['user_id'] ?? null;
      if (!$userId) {
        return;
      }

      // Store WooCommerce sync info in settings
      $settingKey = "woo_sync_{$productId}";
      $settingValue = json_encode([
        'api_id' => $apiId,
        'woo_id' => $wooId,
        'synced_at' => date('Y-m-d H:i:s')
      ]);

      $sql = "INSERT INTO settings (setting_key, setting_value, data_type, user_id)
              VALUES (?, ?, 'json', ?)
              ON DUPLICATE KEY UPDATE
              setting_value = VALUES(setting_value),
              updated_at = CURRENT_TIMESTAMP";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$settingKey, $settingValue, $userId]);
    } catch (Exception $e) {
      error_log("Error updating product WooCommerce status: " . $e->getMessage());
    }
  }
}
