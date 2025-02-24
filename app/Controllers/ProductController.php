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
    $filter = $_GET['filter'] ?? null;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 16;

    // Get total count based on whether we're searching or not
    $total_products = $this->productModel->getTotalProducts($filter, $search);

    // Initialize pagination with per_page parameter
    $pagination = new Pagination($total_products, $per_page);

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
      $limit = 16;

      // Get total count for pagination
      $total_products = $this->productModel->getTotalProducts(null, $search);

      // Initialize pagination
      $pagination = new Pagination($total_products, $limit);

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
}
