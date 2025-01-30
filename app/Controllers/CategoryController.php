<?php

namespace App\Controllers;

use App\Models\Category;
use App\Helpers\Pagination;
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
    $limit = 16;
    $offset = ($page - 1) * $limit;

    // Get total count for pagination
    $total_categories = $search
      ? count($this->categoryModel->searchCategories($search))
      : count($this->categoryModel->getAllCategories());
    // Initialize pagination
    $pagination = new Pagination($total_categories, $limit);

    // Get categories with pagination
    $categories = $search
      ? $this->categoryModel->searchCategories($search, $pagination->getLimit(), $pagination->getOffset())
      : $this->categoryModel->getAllCategories($pagination->getLimit(), $pagination->getOffset());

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
        $_SESSION['error'] = 'Category name is required';
        header('Location: /inventory/public/categories/new');
        exit();
      }

      $result = $this->categoryModel->addCategory($name, $description, $image, $status);

      if ($result['success']) {
        $_SESSION['success'] = 'Category created successfully';
        header('Location: /inventory/public/categories');
      } else {
        $_SESSION['error'] = $result['message'];
        header('Location: /inventory/public/categories/new');
      }
      exit();
    }

    require_once __DIR__ . '/../Views/categories/new.php';
  }

  public function edit($id)
  {
    $category = $this->categoryModel->getCategoryById($id);

    if (!$category) {
      $_SESSION['swal_error'] = true;
      $_SESSION['swal_message'] = 'Category not found';
      header('Location: /inventory/public/categories');
      exit();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $name = $_POST['name'] ?? '';
      $description = $_POST['description'] ?? '';
      $status = $_POST['status'] ?? 'active';
      $image = $_FILES['image'] ?? null;

      if (empty($name)) {
        $_SESSION['swal_error'] = true;
        $_SESSION['swal_message'] = 'Category name is required';
        header("Location: /inventory/public/categories/edit/$id");
        exit();
      }

      $result = $this->categoryModel->updateCategory(
        $id,
        $name,
        $description,
        $image,
        $status
      );

      if ($result['success']) {
        $_SESSION['swal_success'] = true;
        $_SESSION['swal_message'] = 'Category updated successfully';
        header('Location: /inventory/public/categories');
      } else {
        $_SESSION['swal_error'] = true;
        $_SESSION['swal_message'] = $result['message'];
        header("Location: /inventory/public/categories/edit/$id");
      }
      exit();
    }

    require_once __DIR__ . '/../Views/categories/edit.php';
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
}
