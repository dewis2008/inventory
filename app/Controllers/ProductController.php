<?php

namespace App\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\Supplier;
use App\Helpers\FilteredPagination;
use App\Helpers\Pagination;
use App\Helpers\ActivityLogger;
use Exception;

class ProductController
{
  private $productModel;
  private $categoryModel;
  private $supplierModel;

  public function __construct($conn)
  {
    $this->productModel = new Product($conn);
    $this->categoryModel = new Category($conn);
    $this->supplierModel = new Supplier($conn);
  }

  public function index()
  {
    $search = $_GET['q'] ?? ($_GET['search'] ?? '');
    $filter = [
      'show_active' => isset($_GET['show_active'])
        ? $_GET['show_active'] === '1' || strtolower($_GET['show_active']) === 'true'
        : true,
      'show_inactive' => isset($_GET['show_inactive'])
        ? $_GET['show_inactive'] === '1' || strtolower($_GET['show_inactive']) === 'true'
        : true,
      'stock_status' => $_GET['stock_status'] ?? null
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

    // Get current user ID
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
      header('Location: /inventory/public/login');
      exit();
    }

    // Get total and filtered counts
    $total_products = $this->productModel->count($userId);
    $filtered_products = $this->productModel->getFilteredCount($userId, $filter, $search);

    // Calculate total pages
    $total_pages = ceil($filtered_products / $per_page);

    // Create filter parameters for pagination links
    $paginationParams = [
      'show_active' => $filter['show_active'] ? '1' : '0',
      'show_inactive' => $filter['show_inactive'] ? '1' : '0',
      'per_page' => $per_page
    ];

    // Add optional parameters only if they exist
    if (!empty($search)) {
      $paginationParams['q'] = $search;
    }

    if ($filter['stock_status']) {
      $paginationParams['stock_status'] = $filter['stock_status'];
    }

    // Add sort parameters to pagination links if present
    if ($sort) {
      $paginationParams['sort_column'] = $sort['column'];
      $paginationParams['sort_direction'] = $sort['direction'];
    }

    // Create pagination with filter parameters
    $pagination = new FilteredPagination(
      $page,
      $total_pages,
      $filtered_products,
      $per_page,
      $paginationParams
    );

    // Calculate offset
    $offset = ($page - 1) * $per_page;

    // Get paginated results with sorting
    $products = $this->productModel->getAllProducts(
      $userId,
      $per_page,
      $offset,
      $filter,
      $search,
      $sort
    );

    // Get categories and suppliers for dropdowns
    $categories = $this->categoryModel->getAllCategories($userId);
    $suppliers = $this->supplierModel->getAllSuppliers($userId);

    require_once __DIR__ . '/../Views/products/index.php';
  }

  public function create()
  {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      try {
        // Check if this is an AJAX request
        $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';

        if ($isAjax) {
          // For AJAX requests, ensure no output before setting headers
          if (ob_get_level()) {
            ob_clean();
          }
          header('Content-Type: application/json');
        }

        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
          if ($isAjax) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Authentication required']);
          } else {
            header('Location: /inventory/public/login');
          }
          exit();
        }

        $result = $this->productModel->addProduct(
          $userId,
          $_POST['name'],
          $_POST['sku'],
          $_POST['description'],
          floatval($_POST['price']),
          intval($_POST['stock']),
          intval($_POST['category']),
          intval($_POST['supplier']),
          $_FILES['image'] ?? null,
          $_POST['status'] ?? 'active'
        );

        if ($result['success']) {
          ActivityLogger::log('product', $_POST['name'], 'created', null, $userId);
          ActivityLogger::broadcastDashboardUpdate([], $userId);

          $successMessage = $result['message'] ?? 'Product created successfully';

          if ($isAjax) {
            // For AJAX requests, return JSON directly without setting session variables
            echo json_encode([
              'success' => true,
              'message' => $successMessage
            ]);
            exit();
          } else {
            // For regular form submissions, set session variables for redirect
            $_SESSION['swal_success'] = true;
            $_SESSION['swal_message'] = $successMessage;
            header('Location: /inventory/public/products');
            exit();
          }
        } else {
          throw new \Exception($result['message'] ?? 'Failed to create product');
        }
      } catch (\Exception $e) {
        // Check if this is an AJAX request
        $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';

        if ($isAjax) {
          // For AJAX requests, return JSON error
          if (ob_get_level()) {
            ob_clean();
          }
          header('Content-Type: application/json');
          http_response_code(400);
          echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
          ]);
          exit();
        } else {
          // For regular form submissions, set session variables for redirect
          $_SESSION['swal_error'] = true;
          $_SESSION['swal_message'] = $e->getMessage();
          header('Location: /inventory/public/products/new');
          exit();
        }
      }
    }

    // If not POST, load the form
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
      header('Location: /inventory/public/login');
      exit();
    }

    $categories = $this->categoryModel->getAllCategories($userId);
    $suppliers = $this->supplierModel->getAllSuppliers($userId);
    require_once __DIR__ . '/../Views/products/new.php';
  }

  public function edit($id)
  {
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
      header('Location: /inventory/public/login');
      exit();
    }

    $product = $this->productModel->getProductById($userId, $id);

    if (!$product) {
      $_SESSION['swal_error'] = true;
      $_SESSION['swal_message'] = 'Product not found';
      header('Location: /inventory/public/products');
      exit();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      try {
        if (empty($_POST['name'])) {
          throw new \Exception('Product name is required');
        }

        $result = $this->productModel->updateProduct(
          $userId,
          $id,
          $_POST['name'],
          $_POST['sku'],
          intval($_POST['category']),
          intval($_POST['supplier']),
          floatval($_POST['price']),
          intval($_POST['stock']),
          $_POST['description'],
          $_FILES['image'] ?? null,
          $_POST['status'] ?? 'active'
        );

        if ($result['success']) {
          ActivityLogger::log('product', $_POST['name'], 'updated', null, $userId);
          ActivityLogger::broadcastDashboardUpdate([], $userId);

          $successMessage = $result['message'] ?? 'Product updated successfully';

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
          throw new \Exception($result['message'] ?? 'Failed to update product');
        }

        // For regular form submissions (non-AJAX), redirect
        if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || $_SERVER['HTTP_X_REQUESTED_WITH'] !== 'XMLHttpRequest') {
          header('Location: /inventory/public/products');
          exit();
        }
      } catch (\Exception $e) {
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
          header("Location: /inventory/public/products/edit/$id");
          exit();
        }
      }
    }

    $categories = $this->categoryModel->getAllCategories($userId);
    $suppliers = $this->supplierModel->getAllSuppliers($userId);
    require_once __DIR__ . '/../Views/products/edit.php';
  }

  public function delete($id)
  {
    // Set JSON content type header first
    header('Content-Type: application/json');

    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
      http_response_code(401);
      echo json_encode(['success' => false, 'message' => 'Authentication required']);
      return;
    }

    try {
      $product = $this->productModel->getProductById($userId, $id);
      if (!$product) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        return;
      }

      $result = $this->productModel->deleteProduct($userId, $id);
      if ($result['success']) {
        ActivityLogger::log('product', $product['name'], 'deleted', null, $userId);
        ActivityLogger::broadcastDashboardUpdate([], $userId);
        echo json_encode(['success' => true, 'message' => 'Product deleted successfully']);
      } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $result['message'] ?? 'Failed to delete product']);
      }
    } catch (Exception $e) {
      http_response_code(400);
      echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
  }

  public function bulkDelete()
  {
    // Set JSON content type header first
    header('Content-Type: application/json');

    try {
      $data = json_decode(file_get_contents('php://input'), true);
      $ids = $data['ids'] ?? [];

      if (empty($ids)) {
        throw new Exception('No products selected');
      }

      $userId = $_SESSION['user_id'] ?? null;
      if (!$userId) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Authentication required']);
        return;
      }

      $result = $this->productModel->bulkDelete($userId, $ids);

      if ($result['success']) {
        // Log activity for each deleted product if products data is available
        if (isset($result['products']) && is_array($result['products'])) {
          foreach ($result['products'] as $product) {
            ActivityLogger::log('product', $product['name'], 'deleted', null, $userId);
          }
        }
        ActivityLogger::broadcastDashboardUpdate([], $userId);
        echo json_encode(['success' => true, 'message' => 'Products deleted successfully']);
      } else {
        throw new Exception($result['message']);
      }
    } catch (Exception $e) {
      http_response_code(400);
      echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
  }

  public function searchAjax()
  {
    // Set JSON content type header first
    header('Content-Type: application/json');

    try {
      // Get user ID first
      $userId = $_SESSION['user_id'] ?? null;
      if (!$userId) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Authentication required']);
        return;
      }

      $search = isset($_GET['q']) ? trim($_GET['q']) : '';
      $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
      $perPage = isset($_GET['per_page']) ? max(1, intval($_GET['per_page'])) : 16;

      // Build filter array with defaults
      $filter = [
        'show_active' => isset($_GET['show_active']) ? $_GET['show_active'] === '1' : true,
        'show_inactive' => isset($_GET['show_inactive']) ? $_GET['show_inactive'] === '1' : true,
        'stock_status' => $_GET['stock_status'] ?? null,
        'category' => isset($_GET['category']) && $_GET['category'] !== '' ? intval($_GET['category']) : null,
        'supplier' => isset($_GET['supplier']) && $_GET['supplier'] !== '' ? intval($_GET['supplier']) : null
      ];

      // Extract sort parameters
      $sort = null;
      if (isset($_GET['sort_column']) && isset($_GET['sort_direction'])) {
        $sort = [
          'column' => $_GET['sort_column'],
          'direction' => $_GET['sort_direction']
        ];
      }

      // Get total filtered count
      $total = $this->productModel->getFilteredCount($userId, $filter, $search);

      // Calculate total pages
      $total_pages = ceil($total / $perPage);

      // Create pagination params - Include search parameter
      $paginationParams = [
        'show_active' => $filter['show_active'] ? '1' : '0',
        'show_inactive' => $filter['show_inactive'] ? '1' : '0',
        'per_page' => $perPage
      ];

      // Add search parameter to pagination links if present
      if (!empty($search)) {
        $paginationParams['q'] = $search;
      }

      if ($filter['stock_status']) {
        $paginationParams['stock_status'] = $filter['stock_status'];
      }

      if ($filter['category']) {
        $paginationParams['category'] = $filter['category'];
      }

      if ($filter['supplier']) {
        $paginationParams['supplier'] = $filter['supplier'];
      }

      // Add sort parameters to pagination links if present
      if ($sort) {
        $paginationParams['sort_column'] = $sort['column'];
        $paginationParams['sort_direction'] = $sort['direction'];
      }

      // Initialize pagination with search parameter preserved
      $pagination = new FilteredPagination(
        $page,
        $total_pages,
        $total,
        $perPage,
        $paginationParams
      );

      // Get products for current page with sorting
      $products = $this->productModel->getAllProducts($userId, $perPage, ($page - 1) * $perPage, $filter, $search, $sort);

      // Return JSON response (header already set at the beginning)
      echo json_encode([
        'success' => true,
        'products' => $products,
        'total' => $total,
        'pagination' => $pagination->render()
      ]);
    } catch (Exception $e) {
      http_response_code(400);
      echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
  }

  public function details($id)
  {
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
      header('Location: /inventory/public/login');
      exit();
    }

    try {
      $product = $this->productModel->getProductById($userId, $id);

      if (!$product) {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
          header('Content-Type: application/json');
          http_response_code(404);
          echo json_encode(['success' => false, 'message' => 'Product not found']);
          exit();
        } else {
          $_SESSION['swal_error'] = true;
          $_SESSION['swal_message'] = 'Product not found';
          header('Location: /inventory/public/products');
          exit();
        }
      }

      // If it's an AJAX request, return JSON
      if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
        header('Content-Type: application/json');
        echo json_encode([
          'success' => true,
          'product' => $product
        ]);
        exit();
      }

      // For non-AJAX requests, you could render a details view
      require_once __DIR__ . '/../Views/products/details.php';
    } catch (Exception $e) {
      if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error fetching product details']);
        exit();
      } else {
        $_SESSION['swal_error'] = true;
        $_SESSION['swal_message'] = 'Error fetching product details';
        header('Location: /inventory/public/products');
        exit();
      }
    }
  }

  public function checkDuplicate()
  {
    // Clear any output buffer and set content type header first
    if (ob_get_level()) {
      ob_clean();
    }
    header('Content-Type: application/json');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      http_response_code(405);
      echo json_encode(['success' => false, 'message' => 'Method not allowed']);
      return;
    }

    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
      http_response_code(400);
      echo json_encode(['success' => false, 'message' => 'Invalid input']);
      return;
    }

    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
      http_response_code(401);
      echo json_encode(['success' => false, 'message' => 'Authentication required']);
      return;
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

      echo json_encode([
        'success' => true,
        'duplicates' => $duplicates
      ]);
    } catch (Exception $e) {
      http_response_code(500);
      echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
  }
}
