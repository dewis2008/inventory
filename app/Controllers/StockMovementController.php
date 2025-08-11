<?php

namespace App\Controllers;

use App\Models\StockMovement;
use App\Models\Product;
use App\Helpers\Pagination;
use App\Helpers\FilteredPagination;
use App\Helpers\ActivityLogger;
use Exception;

class StockMovementController
{
  private $stockMovementModel;
  private $productModel;

  public function __construct($conn)
  {
    $this->stockMovementModel = new StockMovement($conn);
    $this->productModel = new Product($conn);
  }

  public function index()
  {
    // Get current user ID
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
      header('Location: /inventory/public/login');
      exit();
    }

    $search = $_GET['q'] ?? ($_GET['search'] ?? '');
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 16;

    // Parse filter parameters if present
    $filter = [
      'show_in' => isset($_GET['show_in'])
        ? $_GET['show_in'] === '1' || strtolower($_GET['show_in']) === 'true'
        : true,
      'show_out' => isset($_GET['show_out'])
        ? $_GET['show_out'] === '1' || strtolower($_GET['show_out']) === 'true'
        : true
    ];

    // Extract sort parameters
    $sort = null;
    if (isset($_GET['sort_column']) && isset($_GET['sort_direction'])) {
      $sort = [
        'column' => $_GET['sort_column'],
        'direction' => $_GET['sort_direction']
      ];
    }

    // Get filtered count first
    if (!empty($search)) {
      $filtered_count = $this->stockMovementModel->getSearchCount($userId, $search, $filter);
    } else {
      $filtered_count = $this->stockMovementModel->getFilteredCount($userId, $filter);
    }

    // Calculate total pages based on filtered count
    $total_pages = ceil($filtered_count / $per_page);

    // Adjust page number if it's out of bounds
    if ($page > $total_pages && $total_pages > 0) {
      $page = $total_pages;
    } else if ($page < 1) {
      $page = 1;
    }

    // Create pagination parameters for links
    $paginationParams = [
      'per_page' => $per_page,
      'show_in' => $filter['show_in'] ? '1' : '0',
      'show_out' => $filter['show_out'] ? '1' : '0'
    ];

    if (!empty($search)) {
      $paginationParams['q'] = $search;
    }

    // Add sort parameters to pagination links if present
    if ($sort) {
      $paginationParams['sort_column'] = $sort['column'];
      $paginationParams['sort_direction'] = $sort['direction'];
    }

    // Initialize pagination with filtered count and parameters
    $pagination = new Pagination(
      $filtered_count,
      $filtered_count,
      $per_page
    );
    $pagination->setCustomParams($paginationParams);

    // Get movements with pagination
    if (!empty($search)) {
      $movements = $this->stockMovementModel->searchMovements(
        $userId,
        $search,
        $per_page,
        ($page - 1) * $per_page,
        $filter,
        $sort
      );
    } else {
      $movements = $this->stockMovementModel->getAllMovements(
        $userId,
        $per_page,
        ($page - 1) * $per_page,
        $filter,
        $sort
      );
    }

    // Set variables for the view
    $baseUrl = '/inventory/public';

    // Include the view
    require_once __DIR__ . '/../Views/stock-movements/index.php';
  }

  public function create()
  {
    // Get current user ID
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
      header('Location: /inventory/public/login');
      exit();
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      try {
        // Validate input
        if (empty($_POST['product_id']) || empty($_POST['quantity']) || empty($_POST['type'])) {
          throw new Exception('Product, quantity, and movement type are required');
        }

        $result = $this->stockMovementModel->createMovement(
          $userId,
          intval($_POST['product_id']),
          intval($_POST['quantity']),
          $_POST['type'],
          $_POST['reference'] ?? null,
          $_POST['notes'] ?? null
        );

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

          $successMessage = $result['message'] ?? 'Stock movement created successfully';

          // Check if this is an AJAX request
          if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
            // For AJAX requests, return JSON directly without setting session variables
            header('Content-Type: application/json');
            echo json_encode([
              'success' => true,
              'message' => $successMessage
            ]);
            exit();
          } else {
            // For regular form submissions, set session variables for redirect
            $_SESSION['swal_success'] = true;
            $_SESSION['swal_message'] = $successMessage;
          }
        } else {
          throw new Exception($result['message']);
        }

        // For regular form submissions (non-AJAX), redirect
        if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || $_SERVER['HTTP_X_REQUESTED_WITH'] !== 'XMLHttpRequest') {
          header('Location: /inventory/public/stock-movements');
          exit();
        }
      } catch (Exception $e) {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
          // For AJAX requests, return JSON error
          header('Content-Type: application/json');
          http_response_code(400);
          echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
          ]);
          exit();
        } else {
          $_SESSION['swal_error'] = true;
          $_SESSION['swal_message'] = $e->getMessage();
          header('Location: /inventory/public/stock-movements/new');
          exit();
        }
      }
    }

    // Get all products for the form
    $products = $this->productModel->getAllProducts($userId);
    require_once __DIR__ . '/../Views/stock-movements/new.php';
  }

  public function searchAjax()
  {
    // Set JSON content type header first
    header('Content-Type: application/json');

    try {
      // Get current user ID
      $userId = $_SESSION['user_id'] ?? null;
      if (!$userId) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Authentication required']);
        return;
      }

      $search = $_GET['q'] ?? '';
      $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
      $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 16;

      // Parse filter parameters if present
      $filter = [
        'show_in' => isset($_GET['show_in']) ? $_GET['show_in'] !== '0' : true,
        'show_out' => isset($_GET['show_out']) ? $_GET['show_out'] !== '0' : true
      ];

      // Extract sort parameters
      $sort = null;
      if (isset($_GET['sort_column']) && isset($_GET['sort_direction'])) {
        $sort = [
          'column' => $_GET['sort_column'],
          'direction' => $_GET['sort_direction']
        ];
      }

      // Get filtered count based on search and/or filters
      if (!empty($search)) {
        $filtered_count = $this->stockMovementModel->getSearchCount($userId, $search, $filter);
      } else {
        $filtered_count = $this->stockMovementModel->getFilteredCount($userId, $filter);
      }

      // Calculate total pages based on filtered count
      $total_pages = max(1, ceil($filtered_count / $per_page));

      // If page is out of bounds, adjust it
      if ($page > $total_pages && $total_pages > 0) {
        $page = $total_pages;
      } else if ($page < 1) {
        $page = 1;
      }

      // Calculate offset
      $offset = ($page - 1) * $per_page;

      // Get movements for current page
      if (!empty($search)) {
        $movements = $this->stockMovementModel->searchMovements(
          $userId,
          $search,
          $per_page,
          $offset,
          $filter,
          $sort
        );
      } else {
        $movements = $this->stockMovementModel->getAllMovements(
          $userId,
          $per_page,
          $offset,
          $filter,
          $sort
        );
      }

      // Ensure movements is an array
      if (!is_array($movements)) {
        $movements = [];
      }

      // Ensure all required fields are present in each movement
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
      unset($movement); // Break the reference

      // Create pagination parameters
      $paginationParams = [
        'per_page' => $per_page
      ];

      // Add search and filter parameters to pagination links if present
      if (!empty($search)) {
        $paginationParams['q'] = $search;
      }
      if (isset($_GET['show_in'])) {
        $paginationParams['show_in'] = $_GET['show_in'];
      }
      if (isset($_GET['show_out'])) {
        $paginationParams['show_out'] = $_GET['show_out'];
      }

      // Add sort parameters to pagination links if present
      if ($sort) {
        $paginationParams['sort_column'] = $sort['column'];
        $paginationParams['sort_direction'] = $sort['direction'];
      }

      // Initialize pagination using FilteredPagination for consistency
      $pagination = new FilteredPagination(
        $page,
        $total_pages,
        $filtered_count,
        $per_page,
        $paginationParams
      );

      // Return JSON response
      echo json_encode([
        'success' => true,
        'movements' => $movements,
        'total' => $filtered_count,
        'pagination' => $pagination->render()
      ]);
    } catch (Exception $e) {
      error_log('StockMovementController::searchAjax error: ' . $e->getMessage());
      error_log('StockMovementController::searchAjax trace: ' . $e->getTraceAsString());
      http_response_code(400);
      echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
  }

  public function filter()
  {
    try {
      // Get current user ID
      $userId = $_SESSION['user_id'] ?? null;
      if (!$userId) {
        header('Location: /inventory/public/login');
        exit();
      }

      $filter = [
        'show_in' => isset($_GET['show_in']) ? $_GET['show_in'] !== '0' : true,
        'show_out' => isset($_GET['show_out']) ? $_GET['show_out'] !== '0' : true
      ];

      $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
      $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 16;

      // Extract sort parameters
      $sort = null;
      if (isset($_GET['sort_column']) && isset($_GET['sort_direction'])) {
        $sort = [
          'column' => $_GET['sort_column'],
          'direction' => $_GET['sort_direction']
        ];
      }

      // Get filtered count
      $filtered_count = $this->stockMovementModel->getFilteredCount($userId, $filter);

      // Initialize pagination with filtered count only
      $pagination = new Pagination(
        $filtered_count,    // Total records is filtered count
        $filtered_count,    // Filtered records same as total
        $per_page          // Records per page
      );

      // Get filtered and paginated results
      $movements = $this->stockMovementModel->getAllMovements(
        $userId,
        $per_page,
        ($page - 1) * $per_page,
        $filter,
        $sort
      );

      // Instead of returning JSON, render the view directly
      require_once __DIR__ . '/../Views/stock-movements/index.php';
    } catch (Exception $e) {
      $_SESSION['swal_error'] = true;
      $_SESSION['swal_message'] = $e->getMessage();
      header('Location: /inventory/public/stock-movements');
      exit();
    }
  }

  public function search()
  {
    // Redirect to index with search parameter
    $search = $_GET['q'] ?? '';
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 16;

    header("Location: /inventory/public/stock-movements?search=" . urlencode($search) . "&page=$page&per_page=$per_page");
    exit();
  }
}
