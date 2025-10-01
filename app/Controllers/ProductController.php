<?php

namespace App\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\Supplier;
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

    // Get categories and suppliers for dropdowns
    $categories = $this->categoryModel->getAllCategories($userId);
    $suppliers = $this->supplierModel->getAllSuppliers($userId);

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
      'per_page' => $pagination['per_page']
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
        // Validate and sanitize input
        $name = trim($_POST['name'] ?? '');
        $sku = trim($_POST['sku'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $stock = intval($_POST['stock'] ?? 0);
        $category = intval($_POST['category'] ?? 0);
        $supplier = intval($_POST['supplier'] ?? 0);
        $status = $_POST['status'] ?? 'active';
        $image = $_FILES['image'] ?? null;

        // Validate required fields
        if ($error = ValidationHelper::validateRequired($name, 'Product name')) {
          throw new Exception($error);
        }
        if ($error = ValidationHelper::validateRequired($sku, 'SKU')) {
          throw new Exception($error);
        }

        // Validate numeric fields
        if ($error = ValidationHelper::validateNumeric($price, 'Price', 0)) {
          throw new Exception($error);
        }
        if ($error = ValidationHelper::validateNumeric($stock, 'Stock', 0)) {
          throw new Exception($error);
        }

        // Validate status
        if ($error = ValidationHelper::validateStatus($status)) {
          throw new Exception($error);
        }

        // Create product
        $result = $this->productModel->addProduct(
          $userId,
          $name,
          $sku,
          $description,
          $price,
          $stock,
          $category,
          $supplier,
          $image,
          $status
        );

        // Log activity on success
        if ($result['success']) {
          ActivityLogger::log('product', $name, 'created', null, $userId);
          ActivityLogger::broadcastDashboardUpdate([], $userId);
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

    $this->render('products/new.php', [
      'categories' => $categories,
      'suppliers' => $suppliers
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
        // Validate and sanitize input
        $name = trim($_POST['name'] ?? '');
        $sku = trim($_POST['sku'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $stock = intval($_POST['stock'] ?? 0);
        $category = intval($_POST['category'] ?? 0);
        $supplier = intval($_POST['supplier'] ?? 0);
        $status = $_POST['status'] ?? 'active';
        $image = $_FILES['image'] ?? null;

        // Validate required fields
        if ($error = ValidationHelper::validateRequired($name, 'Product name')) {
          throw new Exception($error);
        }
        if ($error = ValidationHelper::validateRequired($sku, 'SKU')) {
          throw new Exception($error);
        }

        // Validate numeric fields
        if ($error = ValidationHelper::validateNumeric($price, 'Price', 0)) {
          throw new Exception($error);
        }
        if ($error = ValidationHelper::validateNumeric($stock, 'Stock', 0)) {
          throw new Exception($error);
        }

        // Validate status
        if ($error = ValidationHelper::validateStatus($status)) {
          throw new Exception($error);
        }

        // Update product
        $result = $this->productModel->updateProduct(
          $userId,
          $id,
          $name,
          $sku,
          $category,
          $supplier,
          $price,
          $stock,
          $description,
          $image,
          $status
        );

        // Log activity on success
        if ($result['success']) {
          ActivityLogger::log('product', $name, 'updated', null, $userId);
          ActivityLogger::broadcastDashboardUpdate([], $userId);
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

    $this->render('products/edit.php', [
      'product' => $product,
      'categories' => $categories,
      'suppliers' => $suppliers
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
        ActivityLogger::broadcastDashboardUpdate([], $userId);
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

    try {
      // Parse JSON request body
      $data = json_decode(file_get_contents('php://input'), true);
      $ids = $data['ids'] ?? [];

      // Validate input
      if (empty($ids)) {
        throw new Exception('No products selected');
      }

      // Perform bulk deletion
      $result = $this->productModel->bulkDelete($userId, $ids);

      if ($result['success']) {
        // Log each deleted product
        if (isset($result['products']) && is_array($result['products'])) {
          foreach ($result['products'] as $product) {
            ActivityLogger::log('product', $product['name'], 'deleted', null, $userId);
          }
        }
        ActivityLogger::broadcastDashboardUpdate([], $userId);
        $this->jsonSuccess(null, 'Products deleted successfully');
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

    try {
      // Get parameters using helpers
      $pagination = $this->getPaginationParams();
      $filter = $this->getFilterParams('product');
      $sort = $this->getSortParams();

      // Get total filtered count
      $total = $this->productModel->getFilteredCount($userId, $filter, $pagination['search']);

      // Build pagination
      $paginationParams = $this->buildPaginationLinkParams($filter, $sort, 'product');
      $paginationObj = PaginationBuilder::build(
        $pagination['page'],
        $total,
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

      // Return JSON response
      $this->jsonSuccess([
        'products' => $products,
        'total' => $total,
        'pagination' => $paginationObj->render()
      ]);
    } catch (Exception $e) {
      $this->jsonError($e->getMessage(), 400);
    }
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

    try {
      // Fetch product from database
      $product = $this->productModel->getProductById($userId, $id);

      // Handle product not found
      if (!$product) {
        if ($this->isAjaxRequest()) {
          $this->jsonError('Product not found', 404);
        } else {
          $this->redirectWithError("{$this->baseUrl}/products", 'Product not found');
        }
      }

      // Return appropriate response
      if ($this->isAjaxRequest()) {
        $this->jsonSuccess(['product' => $product]);
      }

      // For non-AJAX requests, render details view
      $this->render('products/details.php', ['product' => $product]);
    } catch (Exception $e) {
      if ($this->isAjaxRequest()) {
        $this->jsonError('Error fetching product details', 500);
      } else {
        $this->redirectWithError("{$this->baseUrl}/products", 'Error fetching product details');
      }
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
}
