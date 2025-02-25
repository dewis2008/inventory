<?php

namespace App\Controllers;

use App\Models\Category;
use App\Helpers\Pagination;
use App\Helpers\ActivityLogger;
use Exception;

class CategoryController
{
  private $categoryModel;

  public function __construct($conn)
  {
    $this->categoryModel = new Category($conn);
  }

  public function index()
  {
    $search = $_GET['search'] ?? '';
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 16;

    // Get total unfiltered count
    $total_categories = $this->categoryModel->count();

    // Get filtered count (for search)
    $filtered_categories = $search
      ? count($this->categoryModel->searchCategories($search))
      : $total_categories;

    // Initialize pagination with both counts
    $pagination = new Pagination(
      $total_categories,    // Total unfiltered count
      $filtered_categories, // Filtered count
      $per_page            // Records per page
    );

    // Get categories with pagination
    $categories = $search
      ? $this->categoryModel->searchCategories($search, $pagination->getLimit(), $pagination->getOffset())
      : $this->categoryModel->getAllCategories($pagination->getLimit(), $pagination->getOffset());

    // Add product count to each category
    foreach ($categories as &$category) {
      $category['product_count'] = $this->categoryModel->getProductCount($category['id']);
    }

    require_once __DIR__ . '/../Views/categories/index.php';
  }

  public function create()
  {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $name = $_POST['name'] ?? '';
      $description = $_POST['description'] ?? '';
      $status = $_POST['status'] ?? 'active';
      $image = $_FILES['image'] ?? null;

      if (empty($name)) {
        $_SESSION['swal_error'] = true; // Changed from $_SESSION['error']
        $_SESSION['swal_message'] = 'Category name is required';
        header('Location: /inventory/public/categories/new');
        exit();
      }

      $result = $this->categoryModel->addCategory($name, $description, $image, $status);

      if ($result['success']) {
        ActivityLogger::log('category', $_POST['name'], 'created');
        ActivityLogger::broadcastDashboardUpdate();
        $_SESSION['swal_success'] = true; // Changed from $_SESSION['success']
        $_SESSION['swal_message'] = 'Category created successfully';
        header('Location: /inventory/public/categories');
        exit(); // Add this line
      } else {
        $_SESSION['swal_error'] = true; // Changed from $_SESSION['error']
        $_SESSION['swal_message'] = $result['message'];
        header('Location: /inventory/public/categories/new');
        exit(); // Add this line
      }
    }

    require_once __DIR__ . '/../Views/categories/new.php';
  }

  public function edit($id)
  {
    try {
      $category = $this->categoryModel->getCategoryById($id);

      if (!$category) {
        throw new Exception('Category not found');
      }

      if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = $_POST['name'] ?? '';
        $description = $_POST['description'] ?? '';
        $status = $_POST['status'] ?? 'active';
        $image = $_FILES['image'] ?? null;

        if (empty($name)) {
          throw new Exception('Category name is required');
        }

        $result = $this->categoryModel->updateCategory(
          $id,
          $name,
          $description,
          $image,
          $status
        );

        if ($result['success']) {
          ActivityLogger::log('category', $_POST['name'], 'updated');
          ActivityLogger::broadcastDashboardUpdate();
          $_SESSION['swal_success'] = true;
          $_SESSION['swal_message'] = 'Category updated successfully';
          header('Location: /inventory/public/categories');
          exit();
        } else {
          throw new Exception($result['message']);
        }
      }

      require_once __DIR__ . '/../Views/categories/edit.php';
    } catch (Exception $e) {
      $_SESSION['swal_error'] = true;
      $_SESSION['swal_message'] = $e->getMessage();
      header("Location: /inventory/public/categories/edit/$id");
      exit();
    }
  }

  public function delete($id)
  {
    if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
      header('HTTP/1.1 405 Method Not Allowed');
      echo json_encode(['success' => false, 'message' => 'Method not allowed']);
      exit();
    }

    try {
      // Check if category exists before attempting deletion
      $category = $this->categoryModel->getCategoryById($id);
      if (!$category) {
        throw new Exception('Category not found');
      }

      $result = $this->categoryModel->deleteCategory($id);

      header('Content-Type: application/json');
      if ($result['success']) {
        ActivityLogger::log('category', $category['name'], 'deleted');
        ActivityLogger::broadcastDashboardUpdate();
        echo json_encode([
          'success' => true,
          'message' => $result['message'] ?? 'Category deleted successfully'
        ]);
      } else {
        echo json_encode([
          'success' => false,
          'message' => $result['message'] ?? 'Failed to delete category'
        ]);
      }
    } catch (Exception $e) {
      header('Content-Type: application/json');
      echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit();
  }

  public function search()
  {
    $search = $_GET['q'] ?? '';
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = 16;
    $offset = ($page - 1) * $limit;

    $categories = $this->categoryModel->searchCategories($search, $limit, $offset);

    require_once __DIR__ . '/../Views/categories/index.php';
  }

  public function bulkDelete()
  {
    try {
      $data = json_decode(file_get_contents('php://input'), true);
      $ids = $data['ids'] ?? [];

      if (empty($ids)) {
        throw new Exception('No categories selected');
      }

      $result = $this->categoryModel->bulkDelete($ids);

      if ($result['success']) {
        foreach ($result['categories'] as $category) {
          ActivityLogger::log('category', $category['name'], 'deleted');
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

      // Get total count for pagination
      $total_categories = count($this->categoryModel->searchCategories($search));

      // Initialize pagination with per_page parameter
      $pagination = new Pagination($total_categories, $per_page);

      // Get categories with pagination
      $categories = $this->categoryModel->searchCategories(
        $search,
        $pagination->getLimit(),
        $pagination->getOffset()
      );

      echo json_encode([
        'success' => true,
        'categories' => $categories,
        'pagination' => $pagination->render()
      ]);
    } catch (Exception $e) {
      http_response_code(400);
      echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
  }

  public function filter()
  {
    try {
      // Parse boolean values correctly
      $filter = [
        'show_active' => isset($_GET['show_active'])
          ? $_GET['show_active'] === '1' || strtolower($_GET['show_active']) === 'true'
          : true,
        'show_inactive' => isset($_GET['show_inactive'])
          ? $_GET['show_inactive'] === '1' || strtolower($_GET['show_inactive']) === 'true'
          : true,
      ];

      // Get count based on the filtered criteria
      $filtered_count = $this->categoryModel->getFilteredCount($filter);

      // Get paginated items
      $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 16;
      $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
      $pagination = new Pagination($filtered_count, $filtered_count, $per_page);

      // Get filtered results according to the pagination
      $categories = $this->categoryModel->getAllCategories(
        $pagination->getLimit(),
        $pagination->getOffset(),
        $filter
      );

      // Add product count to each category
      foreach ($categories as &$category) {
        $category['product_count'] = $this->categoryModel->getProductCount($category['id']);
      }

      echo json_encode([
        'success'       => true,
        'categories'    => $categories,
        'pagination'    => $pagination->render(),
        'total_records' => $filtered_count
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
