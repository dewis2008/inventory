<?php

namespace App\Controllers;

use App\Models\StockMovement;
use App\Models\Product;
use App\Helpers\Pagination;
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
    $search = trim($_GET['search'] ?? '');
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 16;

    // Get total count for pagination
    $total_movements = $search ?
      count($this->stockMovementModel->searchMovements($search)) :
      count($this->stockMovementModel->getAllMovements());

    // Initialize pagination with per_page parameter
    $pagination = new Pagination($total_movements, $per_page);

    // Get movements with pagination
    $movements = $search ?
      $this->stockMovementModel->searchMovements($search, $pagination->getLimit(), $pagination->getOffset()) :
      $this->stockMovementModel->getAllMovements($pagination->getLimit(), $pagination->getOffset());

    require_once __DIR__ . '/../Views/stock-movements/index.php';
  }

  public function create()
  {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      try {
        $result = $this->stockMovementModel->createMovement(
          intval($_POST['product_id']),
          intval($_POST['quantity']),
          $_POST['type'],
          $_POST['reference'] ?? null,
          $_POST['notes'] ?? null
        );

        if ($result['success']) {
          $product = $this->productModel->getProductById($_POST['product_id']);
          ActivityLogger::log(
            'stock movement',
            $product['name'],
            '',
            [
              'type' => $_POST['type'],
              'quantity' => $_POST['quantity']
            ]
          );
          $_SESSION['swal_success'] = true;
          $_SESSION['swal_message'] = 'Stock movement created successfully';
          header('Location: /inventory/public/stock-movements');
        } else {
          throw new Exception($result['message']);
        }
      } catch (Exception $e) {
        $_SESSION['swal_error'] = true;
        $_SESSION['swal_message'] = $e->getMessage();
        header('Location: /inventory/public/stock-movements/new');
      }
      exit();
    }

    // Get all products for the form
    $products = $this->productModel->getAllProducts();
    require_once __DIR__ . '/../Views/stock-movements/new.php';
  }

  public function searchAjax()
  {
    $search = $_GET['q'] ?? '';
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 16;

    // Get total count for pagination
    $total_movements = count($this->stockMovementModel->searchMovements($search));

    // Initialize pagination with per_page parameter
    $pagination = new Pagination($total_movements, $per_page);

    // Get movements with pagination
    $movements = $this->stockMovementModel->searchMovements(
      $search,
      $pagination->getLimit(),
      $pagination->getOffset()
    );

    header('Content-Type: application/json');
    echo json_encode([
      'success' => true,
      'movements' => $movements,
      'pagination' => $pagination->render()
    ]);
    exit();
  }

  public function filter()
  {
    try {
      $filter = [
        'show_in' => isset($_GET['show_in']) ? $_GET['show_in'] !== '0' : true,
        'show_out' => isset($_GET['show_out']) ? $_GET['show_out'] !== '0' : true
      ];

      $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
      $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 16;

      // Get total unfiltered count
      $total_movements = $this->stockMovementModel->count();

      // Get filtered count
      $filtered_movements = $this->stockMovementModel->getFilteredCount($filter);

      // Initialize pagination with both counts
      $pagination = new Pagination(
        $total_movements,    // Total unfiltered count
        $filtered_movements, // Filtered count
        $per_page           // Records per page
      );

      // Get filtered and paginated results
      $movements = $this->stockMovementModel->getAllMovements(
        $pagination->getLimit(),
        $pagination->getOffset(),
        $filter
      );

      echo json_encode([
        'success' => true,
        'movements' => $movements,
        'pagination' => $pagination->render()
      ]);
    } catch (Exception $e) {
      http_response_code(400);
      echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
      ]);
    }
  }
}
