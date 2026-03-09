<?php

namespace App\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\Supplier;
use App\Models\ProductAttribute;
use App\Models\WooCommerceAPI;
use App\Models\WooCommerceShipping;
use App\Models\WooCommerceCache;
use App\Services\WooCommerceService;
use App\Helpers\PaginationBuilder;
use App\Helpers\ValidationHelper;
use App\Helpers\ActivityLogger;
use App\Helpers\ImageUploader;
use App\Helpers\ApiRateLimiter;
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
  private $attributeModel;
  private $wooShippingModel;
  private $wooCacheModel;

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
    $this->attributeModel = new ProductAttribute($conn);
    $userId = $_SESSION['user_id'] ?? null;
    $this->wooApiModel = new WooCommerceAPI($conn, $userId);
    $this->wooShippingModel = new WooCommerceShipping($conn, $userId);
    $this->wooCacheModel = new WooCommerceCache($conn, $userId);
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

    // PERFORMANCE OPTIMIZATION: Batch fetch all related data to avoid N+1 queries
    if (!empty($products)) {
      $productIds = array_column($products, 'id');

      // Batch fetch WooCommerce sync statuses (1 query instead of N)
      $wooSyncStatuses = $this->productModel->getBatchWooSyncStatus($userId, $productIds);

      // Batch fetch variations for variable products (1 query instead of N)
      $allVariations = $this->attributeModel->getBatchProductVariations($productIds, $userId);

      // Batch fetch variation info (1 query instead of N)
      $allVariationInfo = $this->attributeModel->getBatchVariationInfo($products, $userId);

      // Collect parent product IDs that need to be fetched
      $parentProductIds = [];
      foreach ($allVariationInfo as $productId => $varInfo) {
        if (isset($varInfo['parent_product_id']) && $varInfo['parent_product_id']) {
          $parentProductIds[] = $varInfo['parent_product_id'];
        }
      }

      // Batch fetch parent products if needed
      $parentProducts = [];
      if (!empty($parentProductIds)) {
        $parentProductIds = array_unique($parentProductIds);
        foreach ($parentProductIds as $parentId) {
          $parentProduct = $this->productModel->getProductById($userId, $parentId);
          if ($parentProduct) {
            $parentProducts[$parentId] = $parentProduct;
          }
        }
      }

      // Now apply the data to each product
      foreach ($products as &$product) {
        $productId = $product['id'];

        // Add WooCommerce sync status
        $product['woo_sync_info'] = $wooSyncStatuses[$productId] ?? null;
        $product['woo_synced'] = $product['woo_sync_info'] !== null;

        // Add variations if product is variable
        if (isset($product['product_type']) && $product['product_type'] === 'variable') {
          $product['variations'] = $allVariations[$productId] ?? [];
        }

        // Check if this product is a variation and adjust display
        $variationInfo = $allVariationInfo[$productId] ?? null;
        if ($variationInfo && !isset($variationInfo['is_parent'])) {
          $product['status'] = 'published';

          // Get parent product's category
          $parentProductId = $variationInfo['parent_product_id'] ?? null;
          if ($parentProductId && isset($parentProducts[$parentProductId])) {
            $parentProduct = $parentProducts[$parentProductId];

            if (!empty($parentProduct['category_id'])) {
              $parentCategory = $this->categoryModel->getCategoryById($userId, $parentProduct['category_id']);
              if ($parentCategory) {
                $product['category_name'] = $parentCategory['name'];
              }
            }

            // Inherit supplier from parent product
            if (!empty($parentProduct['supplier_id'])) {
              $parentSupplier = $this->supplierModel->getSupplierById($userId, $parentProduct['supplier_id']);
              if ($parentSupplier) {
                $product['supplier_name'] = $parentSupplier['name'];
                $product['supplier_id'] = $parentProduct['supplier_id'];
              }
            }
          }
        }
      }
      unset($product); // Break the reference
    }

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
      'wooApiStatus' => $wooApiStatus,
      'hasWooCommerce' => $wooApiStatus['active'] ?? false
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
          // Handle product attributes (for all product types)
          $this->handleProductAttributes($result['product_id'], $userId, $productData['product_type']);

          ActivityLogger::log('product', $productData['name'], 'created', null, $userId);
        }

        // Handle response (automatically detects AJAX vs regular request)
        $this->handleResponse(
          $result,
          "{$this->baseUrl}/products",
          'Product created successfully'
        );
      } catch (Exception $e) {
        // Store error in session for inline display
        $_SESSION['form_error'] = $e->getMessage();
        $_SESSION['form_data'] = $_POST;
        header("Location: {$this->baseUrl}/products/new");
        exit();
      }
    }

    // Show form - load categories and suppliers
    $categories = $this->categoryModel->getAllCategories($userId);
    $suppliers = $this->supplierModel->getAllSuppliers($userId);
    $hasWooCommerce = $this->hasWooCommerceAPI();

    $shippingClasses = [];
    $shippingMethods = [];
    $shippingMethodsError = null;
    $brands = [];
    $tags = [];
    $taxClasses = [];
    if ($hasWooCommerce) {
      // Load from cache (database) - much faster than API calls
      $shippingClasses = $this->wooShippingModel->getShippingClasses();
      $shippingMethods = $this->wooShippingModel->getShippingMethods();
      $brands = $this->wooCacheModel->getBrands();
      $tags = $this->wooCacheModel->getTags();
      $taxClasses = $this->wooCacheModel->getTaxClasses();

      // If cache is empty, fetch from API and cache it
      if (empty($shippingClasses) || empty($brands) || empty($tags) || empty($taxClasses)) {
        $wooService = $this->getWooService();
        if ($wooService) {
          if (empty($shippingClasses)) {
            $shippingClasses = $wooService->getShippingClasses();
            $this->wooShippingModel->saveShippingClasses($shippingClasses);
          }
          if (empty($brands)) {
            $brands = $wooService->getBrands();
            $this->wooCacheModel->saveBrands($brands);
          }
          if (empty($tags)) {
            $tags = $wooService->getTags();
            $this->wooCacheModel->saveTags($tags);
          }
          if (empty($taxClasses)) {
            $taxClasses = $wooService->getTaxClasses();
            $this->wooCacheModel->saveTaxClasses($taxClasses);
          }
        }
      }
    }

    $this->render('products/new.php', [
      'categories' => $categories,
      'suppliers' => $suppliers,
      'hasWooCommerce' => $hasWooCommerce,
      'shippingClasses' => $shippingClasses,
      'shippingMethods' => $shippingMethods,
      'shippingMethodsError' => $shippingMethodsError,
      'brands' => $brands,
      'tags' => $tags,
      'taxClasses' => $taxClasses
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

    // Check if this product's SKU corresponds to a variation child (not the parent)
    // If so, redirect to parent product edit with variations tab
    if (!empty($product['sku'])) {
      $variationInfo = $this->attributeModel->getVariationInfoByProduct(null, $product['sku'], $userId);

      if ($variationInfo && !isset($variationInfo['is_parent']) && isset($variationInfo['parent_product_id'])) {
        // This is a variation child product - redirect to parent with variations tab
        $parentId = $variationInfo['parent_product_id'];

        // Only redirect if parent is different from current product (prevent loop)
        if ($parentId != $id) {
          $_SESSION['swal_info'] = true;
          $_SESSION['swal_message'] = 'This is a variation product. Showing parent product with variations tab.';
          $this->redirect("{$this->baseUrl}/products/edit/{$parentId}?tab=variations&variation_id={$variationInfo['id']}");
          return;
        }
      }
    }

    if ($this->isPostRequest()) {
      try {
        // Validate and extract input
        $productData = $this->validateProductInput();

        // Update product
        $result = $this->productModel->updateProduct($userId, $id, $productData);

        // Log activity on success
        if ($result['success']) {
          // Handle product attributes (for all product types)
          $this->handleProductAttributes($id, $userId, $productData['product_type']);

          // Mark this product as updated from app to prevent webhook processing
          $product = $this->productModel->getProductById($userId, $id);
          if (!empty($product['woocommerce_product_id'])) {
            \App\Services\WebhookService::markAppUpdate('product', $product['woocommerce_product_id']);
            error_log("Marked product {$product['woocommerce_product_id']} as app update to prevent webhook loop");
          }

          ActivityLogger::log('product', $productData['name'], 'updated', null, $userId);
        }

        // Handle response
        $this->handleResponse(
          $result,
          "{$this->baseUrl}/products",
          'Product updated successfully'
        );
      } catch (Exception $e) {
        // Store error in session for inline display
        $_SESSION['form_error'] = $e->getMessage();
        $_SESSION['form_data'] = $_POST;
        header("Location: {$this->baseUrl}/products/edit/{$id}");
        exit();
      }
    }

    // Show edit form - load categories and suppliers
    $categories = $this->categoryModel->getAllCategories($userId);
    $suppliers = $this->supplierModel->getAllSuppliers($userId);
    $hasWooCommerce = $this->hasWooCommerceAPI();

    $shippingClasses = [];
    $shippingMethods = [];
    $shippingMethodsError = null;
    $brands = [];
    $tags = [];
    $taxClasses = [];
    if ($hasWooCommerce) {
      // Load from cache (database) - much faster than API calls
      $shippingClasses = $this->wooShippingModel->getShippingClasses();
      $shippingMethods = $this->wooShippingModel->getShippingMethods();
      $brands = $this->wooCacheModel->getBrands();
      $tags = $this->wooCacheModel->getTags();
      $taxClasses = $this->wooCacheModel->getTaxClasses();

      // If cache is empty, fetch from API and cache it
      if (empty($shippingClasses) || empty($brands) || empty($tags) || empty($taxClasses)) {
        $wooService = $this->getWooService();
        if ($wooService) {
          if (empty($shippingClasses)) {
            $shippingClasses = $wooService->getShippingClasses();
            $this->wooShippingModel->saveShippingClasses($shippingClasses);
          }
          if (empty($brands)) {
            $brands = $wooService->getBrands();
            $this->wooCacheModel->saveBrands($brands);
          }
          if (empty($tags)) {
            $tags = $wooService->getTags();
            $this->wooCacheModel->saveTags($tags);
          }
          if (empty($taxClasses)) {
            $taxClasses = $wooService->getTaxClasses();
            $this->wooCacheModel->saveTaxClasses($taxClasses);
          }
        }
      }
    }

    // Load attributes for all products, variations only for variable products
    $productAttributes = $this->attributeModel->getProductAttributes($id, $userId);
    error_log("Loaded attributes for product $id (user $userId): " . print_r($productAttributes, true));
    $productVariations = [];
    if (($product['product_type'] ?? 'simple') === 'variable') {
      $productVariations = $this->attributeModel->getProductVariations($id);
    }

    $this->render('products/edit.php', [
      'product' => $product,
      'categories' => $categories,
      'suppliers' => $suppliers,
      'hasWooCommerce' => $hasWooCommerce,
      'shippingClasses' => $shippingClasses,
      'shippingMethods' => $shippingMethods,
      'shippingMethodsError' => $shippingMethodsError,
      'brands' => $brands,
      'tags' => $tags,
      'taxClasses' => $taxClasses,
      'productAttributes' => $productAttributes,
      'productVariations' => $productVariations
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

      // Check if we should also delete from WooCommerce
      $deleteFromWooCommerce = isset($_POST['delete_from_woocommerce']) && $_POST['delete_from_woocommerce'] === '1';

      // Debug logging
      error_log("DELETE REQUEST - Product ID: {$id}, Delete from WooCommerce: " . ($deleteFromWooCommerce ? 'YES' : 'NO'));
      error_log("POST data: " . json_encode($_POST));

      $result = $this->productModel->deleteProduct($userId, $id, $deleteFromWooCommerce);

      if ($result['success']) {
        $deleteLocation = $deleteFromWooCommerce ? 'from app and WooCommerce store' : 'from app';
        ActivityLogger::log('product', $product['name'], 'deleted ' . $deleteLocation, null, $userId);
        $this->jsonSuccess(null, $result['message'] ?? 'Product deleted successfully');
      } else {
        $this->jsonError($result['message'] ?? 'Failed to delete product', 400);
      }
    } catch (Exception $e) {
      $this->jsonError($e->getMessage(), 400);
    }
  }

  /**
   * Update a single product variation
   * AJAX endpoint that accepts JSON data and returns JSON response
   *
   * @param int $variationId Variation ID to update
   */
  public function updateVariation($variationId)
  {
    $userId = $this->requireAuth();

    try {
      // Get JSON input
      $input = json_decode(file_get_contents('php://input'), true);

      if (!$input) {
        $this->jsonError('Invalid JSON data', 400);
        return;
      }

      // Verify the variation belongs to the user
      $sql = "SELECT pv.*, p.user_id
              FROM product_variations pv
              JOIN products p ON pv.parent_id = p.id
              WHERE pv.id = ? AND p.user_id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$variationId, $userId]);
      $variation = $stmt->fetch(\PDO::FETCH_ASSOC);

      if (!$variation) {
        $this->jsonError('Variation not found', 404);
        return;
      }

      if ($variation['user_id'] != $userId) {
        $this->jsonError('Unauthorized access', 403);
        return;
      }

      // Prepare variation data for update
      $variationData = [
        'sku' => $input['sku'] ?? '',
        'regular_price' => $input['regular_price'] ?? 0,
        'sale_price' => $input['sale_price'] ?? null,
        'stock_quantity' => $input['stock_quantity'] ?? 0,
        'stock_status' => $input['stock_status'] ?? 'instock',
        'backorders' => $input['backorders'] ?? 'no',
        'weight' => $input['weight'] ?? null,
        'length' => $input['length'] ?? null,
        'width' => $input['width'] ?? null,
        'height' => $input['height'] ?? null,
        'shipping_class' => $input['shipping_class'] ?? null,
        'image' => $input['image'] ?? null,
        'description' => $input['description'] ?? '',
        'enabled' => isset($input['enabled']) ? (int)$input['enabled'] : 1
      ];

      // Update the variation
      $this->attributeModel->updateVariation($variationId, $variationData);

      // Update variation attributes if provided
      if (isset($input['attributes']) && is_array($input['attributes'])) {
        $attributesData = [];
        foreach ($input['attributes'] as $attr) {
          if (!isset($attr['name']) || !isset($attr['value'])) {
            continue;
          }

          // Get attribute ID by name
          $attribute = $this->attributeModel->getAttributeByName($userId, $attr['name']);
          if (!$attribute) {
            continue;
          }

          // Get or create term
          $term = $this->attributeModel->getOrCreateAttributeTerm($attribute['id'], $attr['value'], $userId);
          if (!$term) {
            continue;
          }

          $attributesData[] = [
            'attribute_id' => $attribute['id'],
            'term_id' => $term['id'],
            'value' => $attr['value']
          ];
        }

        if (!empty($attributesData)) {
          $this->attributeModel->updateVariationAttributes($variationId, $attributesData);
        }
      }

      ActivityLogger::log('product_variation', "Variation #{$variationId}", 'updated', null, $userId);
      $this->jsonSuccess(['variation_id' => $variationId], 'Variation updated successfully');
    } catch (Exception $e) {
      error_log("Error updating variation: " . $e->getMessage());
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

    try {
      // Parse JSON request body
      $data = json_decode(file_get_contents('php://input'), true);
      $ids = $data['ids'] ?? [];
      $deleteFromWooCommerce = isset($data['delete_from_woocommerce']) && $data['delete_from_woocommerce'] === true;

      // Debug logging
      error_log("BULK DELETE REQUEST - Product IDs: " . json_encode($ids) . ", Delete from WooCommerce: " . ($deleteFromWooCommerce ? 'YES' : 'NO'));

      // Validate input
      if (empty($ids)) {
        throw new Exception('No items selected');
      }

      // Perform bulk deletion
      $result = $this->productModel->bulkDelete($userId, $ids, $deleteFromWooCommerce);

      if ($result['success']) {
        // Log each deleted item
        if (isset($result['products']) && is_array($result['products'])) {
          $deleteLocation = $deleteFromWooCommerce ? 'from app and WooCommerce store' : 'from app';
          foreach ($result['products'] as $item) {
            ActivityLogger::log('product', $item['name'], 'deleted ' . $deleteLocation, null, $userId);
          }
        }
        $this->jsonSuccess(null, $result['message'] ?? 'Products deleted successfully');
      } else {
        throw new Exception($result['message']);
      }
    } catch (Exception $e) {
      $this->jsonError($e->getMessage(), 400);
    }
  }

  /**
   * Search products via AJAX
   * Returns filtered and paginated results as JSON
   * Supports search query, filtering, sorting, and pagination
   */
  public function searchAjax()
  {
    $userId = $this->requireAuth();
    $attributeModel = $this->attributeModel;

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
      function ($products, $model, $userId) use ($attributeModel) {
        // Add WooCommerce sync status to each product
        foreach ($products as &$product) {
          $product['woo_synced'] = $model->isWooSynced($userId, $product['id']);

          // Fetch variations if product is variable
          if (isset($product['product_type']) && $product['product_type'] === 'variable') {
            $product['variations'] = $attributeModel->getProductVariations($product['id']);
          }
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
   * Get variation details
   * AJAX endpoint for displaying variation information
   *
   * @param int $variationId Variation ID
   */
  public function variationDetails($variationId)
  {
    $userId = $this->requireAuth();

    try {
      // Get variation by ID with user_id security filter (includes attributes)
      $variation = $this->attributeModel->getVariationById($variationId, $userId);

      if (!$variation) {
        $this->jsonError('Variation not found or access denied', 404);
        return;
      }

      // Attributes are already included in $variation from getVariationById()
      $this->jsonSuccess(['variation' => $variation]);
    } catch (Exception $e) {
      error_log('Variation Details Error: ' . $e->getMessage());
      error_log('Stack trace: ' . $e->getTraceAsString());
      $this->jsonError('Error fetching variation details: ' . $e->getMessage(), 500);
    }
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

    // Debug log for brand
    error_log("ProductController - Brand received from form: '" . $brand . "' (prefix: '{$prefix}')");
    error_log("ProductController - POST data keys: " . implode(', ', array_keys($_POST)));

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
    $stock_status = $_POST['woo_stock_status'] ?? 'instock';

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
    // Skip price validation for variable products (variations define their own prices)
    if ($product_type !== 'variable') {
      if ($error = ValidationHelper::validateNumeric($price, 'Price', 0)) {
        throw new Exception($error);
      }
    }
    if ($error = ValidationHelper::validateNumeric($stock, 'Stock', 0)) {
      throw new Exception($error);
    }

    // Validate sale price if provided (skip for variable products - variations handle their own pricing)
    if ($product_type !== 'variable') {
      if ($sale_price !== null && $sale_price < 0) {
        throw new Exception('Sale price cannot be negative');
      }
      if ($sale_price !== null && $sale_price > $price) {
        throw new Exception('Sale price cannot be higher than regular price');
      }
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
      'stock_status' => $stock_status,
      'low_stock_amount' => $low_stock_amount,
      'enable_low_stock_alert' => $enable_low_stock_alert,
      'category_id' => $category,
      'supplier_id' => $supplier,
      'status' => $status,
      'product_type' => $product_type,
      'featured' => $featured,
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
        $api['app_username'] ?? null,
        $this->conn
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
   * Validate attribute values string for proper separator usage
   *
   * @param string $valuesString The attribute values string to validate
   * @param string $attributeName The attribute name (for error messages)
   * @throws Exception If invalid separators are found or if values are empty
   */
  private function validateAttributeValuesSeparator($valuesString, $attributeName)
  {
    // Check if values string is empty
    if (empty(trim($valuesString))) {
      throw new Exception("Attribute '{$attributeName}' cannot have empty values. Please provide at least one value.");
    }

    // List of invalid separators - only pipe (|) is allowed
    $invalidSeparators = [',', ';', ':', '/', '\\', '&', '+', '~', '`', '#', '@', '!', '$', '%', '^', '*', '(', ')', '[', ']', '{', '}', '<', '>', '?', '"', "'"];

    foreach ($invalidSeparators as $separator) {
      if (strpos($valuesString, $separator) !== false) {
        throw new Exception("Attribute '{$attributeName}' contains invalid separator '{$separator}'. Only pipe (|) is allowed as a separator for attribute values.");
      }
    }

    // Check for empty values after splitting (e.g., "||" or "Red||Blue")
    $values = array_map('trim', explode('|', $valuesString));
    $values = array_filter($values); // Remove empty values

    if (empty($values)) {
      throw new Exception("Attribute '{$attributeName}' contains only empty values. Please provide valid attribute values.");
    }
  }

  /**
   * Handle product attributes and variations
   * Called after product is created/updated
   *
   * @param int $productId Product ID
   * @param int $userId User ID
   * @param string $productType Product type (simple, variable, etc.)
   */
  private function handleProductAttributes($productId, $userId, $productType = 'simple')
  {
    try {
      // Always clear existing product attributes and variations first
      // This ensures that deleted attributes/variations are removed from the database
      error_log("Clearing existing attributes and variations for product ID: $productId");
      $this->attributeModel->deleteProductVariations($productId);
      $this->attributeModel->deleteProductAttributes($productId);

      // Debug: Check what's in POST
      error_log("handleProductAttributes - Product Type: $productType");
      error_log("handleProductAttributes - Has attributes in POST: " . (!empty($_POST['attributes']) ? 'YES' : 'NO'));
      error_log("handleProductAttributes - Has variations in POST: " . (!empty($_POST['variations']) ? 'YES (' . count($_POST['variations']) . ')' : 'NO'));

      // Check if attributes data exists in POST
      if (empty($_POST['attributes']) || !is_array($_POST['attributes'])) {
        error_log("No attributes data found in POST - product will have no attributes/variations");
        return;
      }

      error_log("Processing attributes for product ID: $productId");
      error_log("Attributes data: " . print_r($_POST['attributes'], true));

      $attributeMap = [];

      // Process each attribute
      foreach ($_POST['attributes'] as $attrData) {
        error_log("Processing attribute: " . print_r($attrData, true));

        // Get attribute name and values first
        $attributeName = isset($attrData['name']) ? trim($attrData['name']) : '';
        $valuesString = isset($attrData['values']) ? trim($attrData['values']) : '';

        // Validate attribute name is not empty
        if (empty($attributeName)) {
          throw new Exception("Attribute name cannot be empty. Please provide a name for all attributes.");
        }

        // Validate that attribute values only use pipe (|) as separator (this will also check for empty values)
        $this->validateAttributeValuesSeparator($valuesString, $attributeName);

        // Split values by pipe separator
        $values = array_map('trim', explode('|', $valuesString));
        $values = array_filter($values); // Remove empty values

        if (empty($values)) {
          error_log("Skipping attribute - no valid values after processing");
          continue;
        }

        error_log("Creating/getting attribute: $attributeName with values: " . implode(', ', $values));

        // Get or create attribute
        $attribute = $this->attributeModel->getOrCreateAttribute($userId, $attributeName);

        if (!$attribute) {
          error_log("ERROR: Failed to create/get attribute: $attributeName");
          continue;
        }

        error_log("Attribute created/retrieved with ID: " . $attribute['id']);

        // Create terms for this attribute
        $termIds = $this->attributeModel->createAttributeTerms($attribute['id'], $values);
        error_log("Created terms: " . print_r($termIds, true));

        // Link attribute to product
        $linkId = $this->attributeModel->linkAttributeToProduct($productId, $attribute['id'], [
          'name' => $attributeName,
          'position' => 0,
          'is_visible' => !empty($attrData['visible']) ? 1 : 0,
          'is_variation' => !empty($attrData['variation']) ? 1 : 0
        ]);
        error_log("Linked attribute to product with link ID: $linkId");

        // Link the selected terms to this product-attribute relationship
        $this->attributeModel->linkTermsToProductAttribute($linkId, $termIds);
        error_log("Linked " . count($termIds) . " terms to product-attribute link");

        // Store attribute mapping for variations
        if (!empty($attrData['variation'])) {
          $attributeMap[$attributeName] = $attribute['id'];
        }
      }

      error_log("Finished processing attributes. Attribute map: " . print_r($attributeMap, true));

      // Process variations only for variable products
      if ($productType === 'variable' && !empty($_POST['variations']) && is_array($_POST['variations'])) {
        error_log("handleProductAttributes - Processing " . count($_POST['variations']) . " variations for product ID: $productId");
        $variationImageUploader = new ImageUploader('products');

        foreach ($_POST['variations'] as $variationKey => $varData) {
          error_log("handleProductAttributes - Processing variation $variationKey: " . json_encode($varData));
          // Validate sale price is less than regular price
          if (!empty($varData['sale_price']) && !empty($varData['regular_price'])) {
            if (floatval($varData['sale_price']) >= floatval($varData['regular_price'])) {
              throw new Exception("Variation $variationKey: Sale price must be less than regular price");
            }
          }

          // Handle variation image upload (input name: variations[<key>][image_file])
          $variationImageFile = $this->getVariationImageFileFromRequest($variationKey);
          if ($variationImageFile) {
            $uploadedPath = $variationImageUploader->upload($variationImageFile);
            if ($uploadedPath) {
              $varData['image'] = $uploadedPath;
            }
          }

          // Generate SKU if empty: use parent SKU + attribute values
          $variationSku = !empty($varData['sku']) ? trim($varData['sku']) : '';
          if (empty($variationSku) && !empty($varData['attributes'])) {
            // Get parent product SKU
            $parentProduct = $this->productModel->getProductById($userId, $productId);
            $parentSku = $parentProduct['sku'] ?? '';

            // Build attribute suffix
            $attributeSuffix = [];
            foreach ($varData['attributes'] as $attrName => $attrValue) {
              if (!empty($attrValue)) {
                $sanitizedValue = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $attrValue));
                $attributeSuffix[] = $sanitizedValue;
              }
            }

            // Generate SKU
            if (!empty($attributeSuffix)) {
              if (!empty($parentSku)) {
                $variationSku = $parentSku . '-' . implode('-', $attributeSuffix);
              } else {
                $variationSku = implode('-', $attributeSuffix);
              }
              error_log("handleProductAttributes - Auto-generated SKU for variation: $variationSku");
            }
          }

          // Create the variation
          $variationId = $this->attributeModel->createVariation($productId, [
            'sku' => $variationSku,
            'regular_price' => $varData['regular_price'] ?? 0,
            'sale_price' => $varData['sale_price'] ?? null,
            'sale_date_from' => $varData['sale_date_from'] ?? null,
            'sale_date_to' => $varData['sale_date_to'] ?? null,
            'stock_quantity' => $varData['stock_quantity'] ?? 0,
            'stock_status' => $varData['stock_status'] ?? 'instock',
            'weight' => $varData['weight'] ?? null,
            'length' => $varData['length'] ?? null,
            'width' => $varData['width'] ?? null,
            'height' => $varData['height'] ?? null,
            'shipping_class' => $varData['shipping_class'] ?? null,
            'tax_class' => $varData['tax_class'] ?? null,
            'image' => $varData['image'] ?? null,
            'description' => $varData['description'] ?? null,
            'enabled' => !empty($varData['enabled']) ? 1 : 0,
            'backorders' => $varData['backorders'] ?? 'no',
            'low_stock_amount' => !empty($varData['low_stock_amount']) ? intval($varData['low_stock_amount']) : null,
            'enable_low_stock_alert' => isset($varData['enable_low_stock_alert']) ? 1 : 0,
            'woocommerce_variation_id' => !empty($varData['woocommerce_variation_id']) ? intval($varData['woocommerce_variation_id']) : null
          ]);

          error_log("handleProductAttributes - Created variation with ID: $variationId");

          // Set variation attributes
          if (!empty($varData['attributes']) && is_array($varData['attributes'])) {
            $varAttributes = [];
            foreach ($varData['attributes'] as $attrName => $attrValue) {
              if (isset($attributeMap[$attrName]) && !empty($attrValue)) {
                $varAttributes[$attributeMap[$attrName]] = $attrValue;
              }
            }

            if (!empty($varAttributes)) {
              $this->attributeModel->setVariationAttributes($variationId, $varAttributes);
            }
          }
        }

        // After all variations are created/updated, sync the parent product stock
        error_log("Syncing parent product stock from variations for product ID: $productId");
        $this->productModel->updateParentStockFromVariations($userId, $productId);
      }
    } catch (Exception $e) {
      error_log("Error handling variable product: " . $e->getMessage());
      throw $e;
    }
  }

  /**
   * Extract a single variation image file array from the nested variations FILES payload.
   *
   * Expected input name: variations[<variationKey>][image_file]
   */
  private function getVariationImageFileFromRequest($variationKey): ?array
  {
    if (empty($_FILES['variations']) || !is_array($_FILES['variations'])) {
      return null;
    }

    $name = $_FILES['variations']['name'][$variationKey]['image_file'] ?? null;
    $error = $_FILES['variations']['error'][$variationKey]['image_file'] ?? UPLOAD_ERR_NO_FILE;

    if (!$name || $error === UPLOAD_ERR_NO_FILE) {
      return null;
    }

    return [
      'name' => $name,
      'type' => $_FILES['variations']['type'][$variationKey]['image_file'] ?? null,
      'tmp_name' => $_FILES['variations']['tmp_name'][$variationKey]['image_file'] ?? null,
      'error' => $error,
      'size' => $_FILES['variations']['size'][$variationKey]['image_file'] ?? 0
    ];
  }

  /**
   * AJAX endpoint to refresh shipping classes and methods
   */
  public function refreshShippingData()
  {
    $userId = $this->requireAuth();

    if (!$this->isAjaxRequest()) {
      $this->jsonResponse(['success' => false, 'error' => 'Invalid request'], 400);
      return;
    }

    // Check rate limit (shared across all WooCommerce refresh operations)
    $rateLimiter = new ApiRateLimiter($this->conn, $userId);
    $rateLimit = $rateLimiter->isAllowed('woocommerce_refresh', 5, 60); // 5 requests per minute for all refresh operations

    if (!$rateLimit['allowed']) {
      $this->jsonResponse([
        'success' => false,
        'error' => $rateLimit['message'],
        'rate_limited' => true,
        'reset_in' => $rateLimit['reset_in']
      ], 429);
      return;
    }

    $hasWooCommerce = $this->hasWooCommerceAPI();
    if (!$hasWooCommerce) {
      $this->jsonResponse(['success' => false, 'error' => 'WooCommerce not configured'], 400);
      return;
    }

    $wooService = $this->getWooService();
    if (!$wooService) {
      $this->jsonResponse(['success' => false, 'error' => 'WooCommerce service not available'], 500);
      return;
    }

    try {
      // Record the API request
      $rateLimiter->recordRequest('woocommerce_refresh', 5, 60);

      // Fetch shipping classes
      $shippingClasses = $wooService->getShippingClasses();
      $classesResult = $this->wooShippingModel->saveShippingClasses($shippingClasses);

      // Fetch shipping methods
      $shippingResult = $wooService->getAllShippingMethods();
      $methods = [];
      if (is_array($shippingResult) && isset($shippingResult['success']) && $shippingResult['success']) {
        $methods = $shippingResult['data'];
      } elseif (is_array($shippingResult)) {
        $methods = $shippingResult;
      }
      $methodsResult = $this->wooShippingModel->saveShippingMethods($methods);

      $this->jsonResponse([
        'success' => true,
        'message' => 'Shipping data refreshed successfully',
        'classes_count' => $classesResult['count'] ?? 0,
        'methods_count' => $methodsResult['count'] ?? 0,
        'shipping_classes' => $shippingClasses,
        'shipping_methods' => $methods
      ]);
    } catch (Exception $e) {
      error_log("Error refreshing shipping data: " . $e->getMessage());
      $this->jsonResponse(['success' => false, 'error' => 'Failed to refresh shipping data: ' . $e->getMessage()], 500);
    }
  }

  /**
   * AJAX endpoint to refresh brands from WooCommerce
   */
  public function refreshBrands()
  {
    $userId = $this->requireAuth();

    if (!$this->isAjaxRequest()) {
      $this->jsonResponse(['success' => false, 'error' => 'Invalid request'], 400);
      return;
    }

    // Check rate limit (shared across all WooCommerce refresh operations)
    $rateLimiter = new ApiRateLimiter($this->conn, $userId);
    $rateLimit = $rateLimiter->isAllowed('woocommerce_refresh', 5, 60); // 5 requests per minute for all refresh operations

    if (!$rateLimit['allowed']) {
      $this->jsonResponse([
        'success' => false,
        'error' => $rateLimit['message'],
        'rate_limited' => true,
        'reset_in' => $rateLimit['reset_in']
      ], 429);
      return;
    }

    $hasWooCommerce = $this->hasWooCommerceAPI();
    if (!$hasWooCommerce) {
      $this->jsonResponse(['success' => false, 'error' => 'WooCommerce not configured'], 400);
      return;
    }

    $wooService = $this->getWooService();
    if (!$wooService) {
      $this->jsonResponse(['success' => false, 'error' => 'WooCommerce service not available'], 500);
      return;
    }

    try {
      // Record the API request
      $rateLimiter->recordRequest('woocommerce_refresh', 5, 60);

      // Fetch brands from WooCommerce
      $brands = $wooService->getBrands();
      $result = $this->wooCacheModel->saveBrands($brands);

      $this->jsonResponse([
        'success' => true,
        'message' => 'Brands refreshed successfully',
        'count' => $result['count'] ?? 0,
        'brands' => $brands
      ]);
    } catch (Exception $e) {
      error_log("Error refreshing brands: " . $e->getMessage());
      $this->jsonResponse(['success' => false, 'error' => 'Failed to refresh brands: ' . $e->getMessage()], 500);
    }
  }

  /**
   * AJAX endpoint to generate product descriptions using AI
   */
  public function generateDescription(): void
  {
    $userId = $this->requireAuth();

    if (!$this->isAjaxRequest()) {
      $this->jsonResponse(['success' => false, 'message' => 'Invalid request'], 400);
      return;
    }

    $data = json_decode(file_get_contents('php://input'), true) ?? [];

    if (empty($data['name'])) {
      $this->jsonResponse(['success' => false, 'message' => 'Product name is required'], 400);
      return;
    }

    $rateLimiter = new ApiRateLimiter($this->conn, $userId);
    $rateLimit = $rateLimiter->isAllowed('ai_generate_description', 10, 60);

    if (!$rateLimit['allowed']) {
      $this->jsonResponse([
        'success'     => false,
        'message'     => $rateLimit['message'],
        'rate_limited' => true,
        'reset_in'    => $rateLimit['reset_in']
      ], 429);
      return;
    }

    try {
      $rateLimiter->recordRequest('ai_generate_description', 10, 60);

      $service = new \App\Services\AiDescriptionService();
      $result = $service->generateDescriptions([
        'name'     => $data['name'],
        'category' => $data['category'] ?? '',
        'brand'    => $data['brand'] ?? '',
        'sku'      => $data['sku'] ?? '',
        'price'    => $data['price'] ?? '',
        'weight'   => $data['weight'] ?? '',
        'tags'     => $data['tags'] ?? '',
      ]);

      ActivityLogger::log('product', $data['name'], 'ai description generated', null, $userId);

      $this->jsonResponse(['success' => true, 'data' => $result]);
    } catch (Exception $e) {
      error_log('AI description generation error: ' . $e->getMessage());
      $this->jsonResponse(['success' => false, 'message' => 'AI service error: ' . $e->getMessage()], 500);
    }
  }

  /**
   * AJAX endpoint to refresh tags from WooCommerce
   */
  public function refreshTags()
  {
    $userId = $this->requireAuth();

    if (!$this->isAjaxRequest()) {
      $this->jsonResponse(['success' => false, 'error' => 'Invalid request'], 400);
      return;
    }

    // Check rate limit (shared across all WooCommerce refresh operations)
    $rateLimiter = new ApiRateLimiter($this->conn, $userId);
    $rateLimit = $rateLimiter->isAllowed('woocommerce_refresh', 5, 60); // 5 requests per minute for all refresh operations

    if (!$rateLimit['allowed']) {
      $this->jsonResponse([
        'success' => false,
        'error' => $rateLimit['message'],
        'rate_limited' => true,
        'reset_in' => $rateLimit['reset_in']
      ], 429);
      return;
    }

    $hasWooCommerce = $this->hasWooCommerceAPI();
    if (!$hasWooCommerce) {
      $this->jsonResponse(['success' => false, 'error' => 'WooCommerce not configured'], 400);
      return;
    }

    $wooService = $this->getWooService();
    if (!$wooService) {
      $this->jsonResponse(['success' => false, 'error' => 'WooCommerce service not available'], 500);
      return;
    }

    try {
      // Record the API request
      $rateLimiter->recordRequest('woocommerce_refresh', 5, 60);

      // Fetch tags from WooCommerce
      $tags = $wooService->getTags();
      $result = $this->wooCacheModel->saveTags($tags);

      $this->jsonResponse([
        'success' => true,
        'message' => 'Tags refreshed successfully',
        'count' => $result['count'] ?? 0,
        'tags' => $tags
      ]);
    } catch (Exception $e) {
      error_log("Error refreshing tags: " . $e->getMessage());
      $this->jsonResponse(['success' => false, 'error' => 'Failed to refresh tags: ' . $e->getMessage()], 500);
    }
  }
}
