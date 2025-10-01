<?php

namespace App\Controllers;

use App\Models\StockMovement;
use App\Models\Product;
use App\Helpers\Pagination;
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

    // Use old Pagination class for compatibility with the view
    $paginationObj = new Pagination($filtered_count, $filtered_count, $per_page);
    $paginationObj->setCustomParams($paginationParams);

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

        // Create stock movement
        $result = $this->stockMovementModel->createMovement(
          $userId,
          intval($_POST['product_id']),
          intval($_POST['quantity']),
          $_POST['type'],
          $_POST['reference'] ?? null,
          $_POST['notes'] ?? null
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
    $this->render('stock-movements/new.php', ['products' => $products]);
  }

  /**
   * Search stock movements via AJAX
   * Returns filtered and paginated results as JSON
   */
  public function searchAjax()
  {
    $userId = $this->requireAuth();

    try {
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

      // Calculate total pages and adjust page if needed
      $page = $pagination['page'];
      $per_page = $pagination['per_page'];
      $total_pages = max(1, ceil($filtered_count / $per_page));

      if ($page > $total_pages && $total_pages > 0) {
        $page = $total_pages;
      } else if ($page < 1) {
        $page = 1;
      }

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

      // Ensure movements is an array and normalize data
      if (!is_array($movements)) {
        $movements = [];
      }

      foreach ($movements as &$movement) {
        $movement['id'] = (int)($movement['id'] ?? 0);
        $movement['product_id'] = (int)($movement['product_id'] ?? 0);
        $movement['product_name'] = $movement['product_name'] ?? '';
        $movement['quantity'] = (int)($movement['quantity'] ?? 0);
        $movement['type'] = $movement['type'] ?? '';
        $movement['reference'] = $movement['reference'] ?? '';
        $movement['notes'] = $movement['notes'] ?? '';
        $movement['created_at'] = $movement['created_at'] ?? '';
      }
      unset($movement);

      // Build pagination
      $paginationParams = $this->buildPaginationLinkParams($filter, $sort, 'stock_movement');
      $paginationObj = PaginationBuilder::build($page, $filtered_count, $per_page, $paginationParams);

      // Return JSON response
      $this->jsonSuccess([
        'movements' => $movements,
        'total' => $filtered_count,
        'pagination' => $paginationObj->render()
      ]);
    } catch (Exception $e) {
      error_log('StockMovementController::searchAjax error: ' . $e->getMessage());
      error_log('StockMovementController::searchAjax trace: ' . $e->getTraceAsString());
      $this->jsonError($e->getMessage(), 400);
    }
  }

  /**
   * Filter stock movements based on type (in/out)
   * Renders the index view with filtered results
   */
  public function filter()
  {
    $userId = $this->requireAuth();

    try {
      // Get parameters
      $pagination = $this->getPaginationParams();
      $filter = $this->getFilterParams('stock_movement');
      $sort = $this->getSortParams();

      // Get filtered count
      $filtered_count = $this->stockMovementModel->getFilteredCount($userId, $filter);

      // Use old Pagination class for compatibility
      $paginationObj = new Pagination($filtered_count, $filtered_count, $pagination['per_page']);

      // Get filtered movements
      $movements = $this->stockMovementModel->getAllMovements(
        $userId,
        $pagination['per_page'],
        $this->calculateOffset($pagination['page'], $pagination['per_page']),
        $filter,
        $sort
      );

      // Render view
      $this->render('stock-movements/index.php', [
        'movements' => $movements,
        'pagination' => $paginationObj,
        'filter' => $filter,
        'sort' => $sort,
        'filtered_count' => $filtered_count
      ]);
    } catch (Exception $e) {
      $this->redirectWithError("{$this->baseUrl}/stock-movements", $e->getMessage());
    }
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
