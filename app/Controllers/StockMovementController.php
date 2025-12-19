<?php

namespace App\Controllers;

use App\Models\StockMovement;
use App\Models\Product;
use App\Helpers\PaginationBuilder;
use App\Helpers\ActivityLogger;
use Exception;

/**
 * StockMovementController
 * 
 * Handles all stock movement operations including creation and viewing
 * Extends BaseController to inherit all helper traits
 */
class StockMovementController extends BaseController
{
  private $stockMovementModel;
  private $productModel;

  /**
   * Constructor
   * 
   * @param PDO $conn Database connection object
   */
  public function __construct($conn)
  {
    parent::__construct($conn);
    $this->stockMovementModel = new StockMovement($conn);
    $this->productModel = new Product($conn);
  }

  /**
   * Display stock movements index page with filtering, sorting, and pagination
   */
  public function index()
  {
    $userId = $this->requireAuth();

    // Get parameters using helpers
    $pagination = $this->getPaginationParams();
    $filter = $this->getFilterParams('stock_movement');
    $sort = $this->getSortParams();

    // Get filtered count based on search or filter
    if (!empty($pagination['search'])) {
      $filtered_count = $this->stockMovementModel->getSearchCount($userId, $pagination['search'], $filter);
    } else {
      $filtered_count = $this->stockMovementModel->getFilteredCount($userId, $filter);
    }

    // Adjust page if out of bounds
    $page = $pagination['page'];
    $per_page = $pagination['per_page'];
    $total_pages = ceil($filtered_count / $per_page);

    if ($page > $total_pages && $total_pages > 0) {
      $page = $total_pages;
    } else if ($page < 1) {
      $page = 1;
    }

    // Build pagination parameters
    $paginationParams = $this->buildPaginationLinkParams($filter, $sort, 'stock_movement');
    $paginationObj = PaginationBuilder::build(
      $page,
      $filtered_count,
      $per_page,
      $paginationParams
    );

    // Get movements (search or filter)
    if (!empty($pagination['search'])) {
      $movements = $this->stockMovementModel->searchMovements(
        $userId,
        $pagination['search'],
        $per_page,
        $this->calculateOffset($page, $per_page),
        $filter,
        $sort
      );
    } else {
      $movements = $this->stockMovementModel->getAllMovements(
        $userId,
        $per_page,
        $this->calculateOffset($page, $per_page),
        $filter,
        $sort
      );
    }

    // Render view
    $this->render('stock-movements/index.php', [
      'movements' => $movements,
      'pagination' => $paginationObj,
      'filter' => $filter,
      'sort' => $sort,
      'filtered_count' => $filtered_count,
      'search' => $pagination['search'],
      'page' => $page,
      'per_page' => $per_page,
      'baseUrl' => $this->baseUrl
    ]);
  }

  /**
   * Create a new stock movement
   * Displays form on GET, processes submission on POST
   */
  public function create()
  {
    $userId = $this->requireAuth();

    if ($this->isPostRequest()) {
      try {
        // Validate input
        if (empty($_POST['product_id']) || empty($_POST['quantity']) || empty($_POST['type'])) {
          throw new Exception('Product, quantity, and movement type are required');
        }

        // Create stock movement (with optional variation_id)
        $variationId = !empty($_POST['variation_id']) ? intval($_POST['variation_id']) : null;
        $result = $this->stockMovementModel->createMovement(
          $userId,
          intval($_POST['product_id']),
          intval($_POST['quantity']),
          $_POST['type'],
          $_POST['reference'] ?? null,
          $_POST['notes'] ?? null,
          $variationId
        );

        // Log activity on success
        if ($result['success']) {
          $product = $this->productModel->getProductById($userId, $_POST['product_id']);
          ActivityLogger::log(
            'stock movement',
            $product['name'],
            '',
            [
              'type' => $_POST['type'],
              'quantity' => $_POST['quantity']
            ],
            $userId
          );
        }

        // Handle response
        $this->handleResponse(
          $result,
          "{$this->baseUrl}/stock-movements",
          $result['message'] ?? 'Stock movement created successfully'
        );
      } catch (Exception $e) {
        $this->handleError($e, "{$this->baseUrl}/stock-movements/new");
      }
    }

    // Show form - get all products
    $products = $this->productModel->getAllProducts($userId);
    $this->render('stock-movements/new.php', ['products' => $products, 'baseUrl' => $this->baseUrl]);
  }

  /**
   * Get variations for a product via AJAX
   */
  public function getVariations()
  {
    $userId = $this->requireAuth();

    if (empty($_GET['product_id'])) {
      header('Content-Type: application/json');
      echo json_encode(['success' => false, 'message' => 'Product ID required']);
      exit;
    }

    $productId = intval($_GET['product_id']);

    try {
      // Verify product belongs to user
      $product = $this->productModel->getProductById($userId, $productId);
      if (!$product) {
        throw new Exception('Product not found');
      }

      // Get variations
      $attributeModel = new \App\Models\ProductAttribute($this->conn);
      $variations = $attributeModel->getProductVariations($productId);

      header('Content-Type: application/json');
      echo json_encode(['success' => true, 'variations' => $variations]);
    } catch (Exception $e) {
      header('Content-Type: application/json');
      echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
  }

  /**
   * Search stock movements via AJAX
   * Returns filtered and paginated results as JSON
   */
  public function searchAjax()
  {
    $userId = $this->requireAuth();

    $this->handleSearchAjaxCustom(
      $this->stockMovementModel,
      $userId,
      $this->getPaginationParams(),
      $this->getFilterParams('stock_movement'),
      $this->getSortParams(),
      'stock_movement',
      'movements',
      function ($model, $userId, $pagination, $filter, $sort) {
        // Get filtered count based on search or filter
        if (!empty($pagination['search'])) {
          $total = $model->getSearchCount($userId, $pagination['search'], $filter);
        } else {
          $total = $model->getFilteredCount($userId, $filter);
        }

        // Calculate total pages and adjust page if needed
        $page = $pagination['page'];
        $per_page = $pagination['per_page'];
        $total_pages = max(1, ceil($total / $per_page));

        if ($page > $total_pages && $total_pages > 0) {
          $page = $total_pages;
        } else if ($page < 1) {
          $page = 1;
        }

        // Get movements (search or filter)
        if (!empty($pagination['search'])) {
          $records = $model->searchMovements(
            $userId,
            $pagination['search'],
            $per_page,
            $this->calculateOffset($page, $per_page),
            $filter,
            $sort
          );
        } else {
          $records = $model->getAllMovements(
            $userId,
            $per_page,
            $this->calculateOffset($page, $per_page),
            $filter,
            $sort
          );
        }

        return ['records' => $records, 'total' => $total];
      },
      function ($movements) {
        return \App\Helpers\DataNormalizer::normalizeArray(
          $movements,
          \App\Helpers\DataNormalizer::getStockMovementSchema()
        );
      }
    );
  }

  /**
   * Legacy search method - redirects to index with search parameter
   */
  public function search()
  {
    $search = $_GET['q'] ?? '';
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 16;

    $this->redirect("{$this->baseUrl}/stock-movements?search=" . urlencode($search) . "&page={$page}&per_page={$per_page}");
  }
}
