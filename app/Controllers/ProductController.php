<?php

namespace App\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\Supplier;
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
    $search = $_GET['search'] ?? '';
    $filter = [
      'show_active' => isset($_GET['show_active'])
        ? $_GET['show_active'] === '1' || strtolower($_GET['show_active']) === 'true'
        : true,
      'show_inactive' => isset($_GET['show_inactive'])
        ? $_GET['show_inactive'] === '1' || strtolower($_GET['show_inactive']) === 'true'
        : true
    ];
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 16;
    $stockStatus = $_GET['stock_status'] ?? null;

    // Get total and filtered counts
    $total_products = $this->productModel->count();
    $filtered_products = $search ?
      count($this->productModel->searchProducts($search)) :
      $this->productModel->getFilteredCount($filter);

    // Initialize pagination with both counts
    $pagination = new Pagination($total_products, $filtered_products, $per_page);

    // Get paginated results
    $products = $search ?
      $this->productModel->searchProducts(
        $search,
        $pagination->getLimit(),
        $pagination->getOffset()
      ) :
      $this->productModel->getAllProducts(
        $pagination->getLimit(),
        $pagination->getOffset(),
        $filter
      );

    // Get categories and suppliers for dropdowns
    $categories = $this->categoryModel->getAllCategories();
    $suppliers = $this->supplierModel->getAllSuppliers();

    require_once __DIR__ . '/../Views/products/index.php';
  }


  public function create()
  {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $result = $this->productModel->addProduct(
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
        ActivityLogger::log('product', $_POST['name'], 'created');
        ActivityLogger::broadcastDashboardUpdate();
        $_SESSION['swal_success'] = true;
        $_SESSION['swal_message'] = 'Product created successfully';
        header('Location: /inventory/public/products');
        exit();
      } else {
        $_SESSION['swal_error'] = true;
        $_SESSION['swal_message'] = $result['message'];
        header('Location: /inventory/public/products/new');
        exit();
      }
    }

    // If not POST, load the form
    $categories = $this->categoryModel->getAllCategories();
    $suppliers = $this->supplierModel->getAllSuppliers();
    require_once __DIR__ . '/../Views/products/new.php';
  }

  public function edit($id)
  {
    $product = $this->productModel->getProductById($id);

    if (!$product) {
      $_SESSION['swal_error'] = true;
      $_SESSION['swal_message'] = 'Product not found';
      header('Location: /inventory/public/products');
      exit();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      try {
        $result = $this->productModel->updateProduct(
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
          ActivityLogger::log('product', $_POST['name'], 'updated');
          ActivityLogger::broadcastDashboardUpdate();
          $_SESSION['swal_success'] = true;
          $_SESSION['swal_message'] = 'Product updated successfully';
          header('Location: /inventory/public/products');
        } else {
          throw new \Exception($result['message']);
        }
      } catch (\Exception $e) {
        $_SESSION['swal_error'] = true;
        $_SESSION['swal_message'] = $e->getMessage();
        header("Location: /inventory/public/products/edit/$id");
      }
      exit();
    }

    $categories = $this->categoryModel->getAllCategories();
    $suppliers = $this->supplierModel->getAllSuppliers();
    require_once __DIR__ . '/../Views/products/edit.php';
  }

  public function delete($id)
  {
    try {
      $product = $this->productModel->getProductById($id);
      $result = $this->productModel->deleteProduct($id);
      if ($result) {
        ActivityLogger::log('product', $product['name'], 'deleted');
        ActivityLogger::broadcastDashboardUpdate();
        echo json_encode(['success' => true]);
      }
    } catch (Exception $e) {
      http_response_code(400);
      echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
  }

  public function bulkDelete()
  {
    try {
      $data = json_decode(file_get_contents('php://input'), true);
      $ids = $data['ids'] ?? [];

      if (empty($ids)) {
        throw new Exception('No products selected');
      }

      $result = $this->productModel->bulkDelete($ids);

      if ($result['success']) {
        foreach ($result['products'] as $product) {
          ActivityLogger::log('product', $product['name'], 'deleted');
        }
        ActivityLogger::broadcastDashboardUpdate();
        echo json_encode(['success' => true]);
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
    try {
      $search = $_GET['q'] ?? '';
      $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
      $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 16;

      // Get total unfiltered count
      $total_products = $this->productModel->count();

      // Get filtered count for search
      $filtered_products = $this->productModel->getTotalProducts(null, $search);

      // Initialize pagination with both counts
      $pagination = new Pagination(
        $total_products,    // Total unfiltered count
        $filtered_products, // Filtered count
        $per_page          // Records per page
      );

      // Get paginated search results
      $products = $this->productModel->searchProducts(
        $search,
        $pagination->getLimit(),
        $pagination->getOffset()
      );

      echo json_encode([
        'success' => true,
        'products' => $products,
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

  public function filter()
  {
    try {
<<<<<<< HEAD
<<<<<<< HEAD
      // Log request for debugging
      error_log("Filter request received: " . json_encode($_GET));

      // Get query parameters
      $search = $_GET['search'] ?? '';
      $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
      $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 16;

      // Get filter parameters, defaulting to show both if not specified
      $params = [
        'show_active' => isset($_GET['show_active']) ? $_GET['show_active'] : '1',
        'show_inactive' => isset($_GET['show_inactive']) ? $_GET['show_inactive'] : '1',
        'stock_status' => $_GET['stock_status'] ?? null
      ];

      // First get base products query (with search if provided)
      if (!empty($search)) {
        $allProducts = $this->productModel->searchProducts($search, null, null);
      } else {
        $allProducts = $this->productModel->getAllProducts(null, null);
      }

      // Apply filtering in PHP (this is more flexible than doing it in SQL)
      $filteredProducts = [];

      foreach ($allProducts as $product) {
        $isActive = ($product['status'] ?? 'active') === 'active';
        $showActive = $params['show_active'] !== '0';
        $showInactive = $params['show_inactive'] !== '0';
        $showLowStock = $params['stock_status'] === 'low';
=======
      // Parse boolean values correctly
      $filter = [
        'show_active' => isset($_GET['show_active'])
          ? $_GET['show_active'] === '1' || strtolower($_GET['show_active']) === 'true'
          : true, // Default to true if not set
        'show_inactive' => isset($_GET['show_inactive'])
          ? $_GET['show_inactive'] === '1' || strtolower($_GET['show_inactive']) === 'true'
          : true, // Default to true if not set
      ];

      $stockStatus = $_GET['stock_status'] ?? null;
      $filter['stock_status'] = $stockStatus;

      // Get count based on the filtered criteria
      $filtered_count = $this->productModel->getFilteredCount($filter);

=======
      // Parse boolean values correctly
      $filter = [
        'show_active' => isset($_GET['show_active'])
          ? $_GET['show_active'] === '1' || strtolower($_GET['show_active']) === 'true'
          : true, // Default to true if not set
        'show_inactive' => isset($_GET['show_inactive'])
          ? $_GET['show_inactive'] === '1' || strtolower($_GET['show_inactive']) === 'true'
          : true, // Default to true if not set
      ];

      $stockStatus = $_GET['stock_status'] ?? null;
      $filter['stock_status'] = $stockStatus;

      // Get count based on the filtered criteria
      $filtered_count = $this->productModel->getFilteredCount($filter);

>>>>>>> parent of 2dd7227 (selection and filtering sync)
      // Get paginated items
      $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 16;
      $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
      $pagination = new Pagination($filtered_count, $filtered_count, $per_page);

      // Get filtered results according to the pagination
      $products = $this->productModel->getAllProducts(
        $pagination->getLimit(),
        $pagination->getOffset(),
        $filter
      );
>>>>>>> parent of 2dd7227 (selection and filtering sync)

        // Check if product should be included based on active/inactive filters
        $includeProduct = ($isActive && $showActive) || (!$isActive && $showInactive);

        // Apply low stock filter if needed
        if ($includeProduct && $showLowStock) {
          $stock = (int)($product['stock'] ?? 0);
          $includeProduct = $stock <= 25; // Low stock threshold
        }

        if ($includeProduct) {
          $filteredProducts[] = $product;
        }
      }

      // Calculate total counts
      $totalCount = count($allProducts);
      $filteredCount = count($filteredProducts);

      // Apply pagination to filtered results
      $totalPages = ceil($filteredCount / $per_page);

      // Validate current page
      if ($page > $totalPages && $totalPages > 0) {
        $page = $totalPages;
      }

      $offset = ($page - 1) * $per_page;
      $pagedProducts = array_slice($filteredProducts, $offset, $per_page);

      // Initialize custom pagination with the current parameters
      $pagination = new Pagination($totalCount, $filteredCount, $per_page);

      // Ensure these parameters are preserved in pagination links
      $paginationHtml = $pagination->render();

      // Success response with all needed data
      echo json_encode([
<<<<<<< HEAD
<<<<<<< HEAD
        'success' => true,
        'products' => $pagedProducts,
        'total' => $totalCount,
        'filtered' => $filteredCount,
        'pagination' => $paginationHtml,
        'current_page' => $page,
        'total_pages' => $totalPages
=======
=======
>>>>>>> parent of 2dd7227 (selection and filtering sync)
        'success'       => true,
        'products'      => $products,
        'pagination'    => $pagination->render(),
        'total_records' => $filtered_count
<<<<<<< HEAD
>>>>>>> parent of 2dd7227 (selection and filtering sync)
=======
>>>>>>> parent of 2dd7227 (selection and filtering sync)
      ]);
    } catch (Exception $e) {
      error_log("Filter error: " . $e->getMessage());
      http_response_code(400);
      echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
      ]);
    }
  }
}
