<?php

namespace App\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\Supplier;
use App\Models\ProductAttribute;
use App\Models\WooCommerceAPI;
use App\Services\WooCommerceService;
use App\Helpers\PaginationBuilder;
use App\Helpers\ValidationHelper;
use App\Helpers\ActivityLogger;
use App\Helpers\ImageUploader;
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

      // Fetch variations if product is variable
      if (isset($product['product_type']) && $product['product_type'] === 'variable') {
        $product['variations'] = $this->attributeModel->getProductVariations($product['id']);
      }

      // Check if this product is a variation and adjust display
      $variationInfo = $this->attributeModel->getVariationInfoByProduct($product['id'], $product['sku'], $userId);
      if ($variationInfo && !isset($variationInfo['is_parent'])) {
        $product['status'] = 'published';
        // Get parent product's category
        $parentProduct = $this->productModel->getProductById($userId, $variationInfo['parent_product_id']);
        if ($parentProduct && !empty($parentProduct['category_id'])) {
          $parentCategory = $this->categoryModel->getCategoryById($userId, $parentProduct['category_id']);
          if ($parentCategory) {
            $product['category_name'] = $parentCategory['name'];
          }
        }

        // Get supplier from variation if set, otherwise inherit from parent
        if (!empty($variationInfo['supplier_id'])) {
          $varSupplier = $this->supplierModel->getSupplierById($userId, $variationInfo['supplier_id']);
          if ($varSupplier) {
            $product['supplier_name'] = $varSupplier['name'];
            $product['supplier_id'] = $variationInfo['supplier_id'];
          }
        } elseif ($parentProduct && !empty($parentProduct['supplier_id'])) {
          // Inherit supplier from parent if variation doesn't have one
          $parentSupplier = $this->supplierModel->getSupplierById($userId, $parentProduct['supplier_id']);
          if ($parentSupplier) {
            $product['supplier_name'] = $parentSupplier['name'];
            $product['supplier_id'] = $parentProduct['supplier_id'];
          }
        }
      }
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

    // Check if this product's SKU corresponds to a variation
    // If so, redirect to parent product edit with variations tab
    $variationInfo = $this->attributeModel->getVariationInfoByProduct($id, $product['sku'], $userId);

    if ($variationInfo && !isset($variationInfo['is_parent'])) {
      // This is a variation child product - redirect to parent with variations tab
      $parentId = $variationInfo['parent_product_id'];
      $_SESSION['swal_info'] = true;
      $_SESSION['swal_message'] = 'This is a variation product. Showing parent product with variations tab.';
      $this->redirect("{$this->baseUrl}/products/edit/{$parentId}?tab=variations&variation_id={$variationInfo['id']}");
      return;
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

          ActivityLogger::log('product', $productData['name'], 'updated', null, $userId);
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
   * Handle product attributes and variations
   * Called after product is created/updated
   * 
   * @param int $productId Product ID
   * @param int $userId User ID
   * @param string $productType Product type (simple, variable, etc.)
   */
  private function handleProductAttributes($productId, $userId, $productType = 'simple')
  {
    // Check if attributes data exists in POST
    if (empty($_POST['attributes']) || !is_array($_POST['attributes'])) {
      error_log("No attributes data found in POST or not an array");
      error_log("POST data: " . print_r($_POST, true));
      return;
    }

    try {
      error_log("Processing attributes for product ID: $productId");
      error_log("Attributes data: " . print_r($_POST['attributes'], true));

      // Clear existing product attributes and variations
      $this->attributeModel->deleteProductVariations($productId);
      $this->attributeModel->deleteProductAttributes($productId);

      $attributeMap = [];

      // Process each attribute
      foreach ($_POST['attributes'] as $attrData) {
        error_log("Processing attribute: " . print_r($attrData, true));

        if (empty($attrData['name']) || empty($attrData['values'])) {
          error_log("Skipping attribute - missing name or values");
          continue;
        }

        $attributeName = trim($attrData['name']);
        $valuesString = trim($attrData['values']);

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
        $variationImageUploader = new ImageUploader('products');

        foreach ($_POST['variations'] as $variationKey => $varData) {
          // Handle variation image upload (input name: variations[<key>][image_file])
          $variationImageFile = $this->getVariationImageFileFromRequest($variationKey);
          if ($variationImageFile) {
            $uploadedPath = $variationImageUploader->upload($variationImageFile);
            if ($uploadedPath) {
              $varData['image'] = $uploadedPath;
            }
          }

          // Create the variation
          $variationId = $this->attributeModel->createVariation($productId, [
            'sku' => $varData['sku'] ?? null,
            'regular_price' => $varData['regular_price'] ?? 0,
            'sale_price' => $varData['sale_price'] ?? null,
            'stock_quantity' => $varData['stock_quantity'] ?? 0,
            'stock_status' => $varData['stock_status'] ?? 'instock',
            'weight' => $varData['weight'] ?? null,
            'length' => $varData['length'] ?? null,
            'width' => $varData['width'] ?? null,
            'height' => $varData['height'] ?? null,
            'shipping_class' => $varData['shipping_class'] ?? null,
            'supplier_id' => $varData['supplier_id'] ?? null,
            'image' => $varData['image'] ?? null,
            'description' => $varData['description'] ?? null,
            'enabled' => !empty($varData['enabled']) ? 1 : 0,
            'backorders' => $varData['backorders'] ?? 'no'
          ]);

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
}
