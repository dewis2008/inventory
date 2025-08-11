<?php

namespace App\Controllers;

use App\Models\Category;
use App\Helpers\Pagination;
use App\Helpers\FilteredPagination;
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
    // Get current user ID
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
      header('Location: /inventory/public/login');
      exit();
    }

    $search = $_GET['q'] ?? ($_GET['search'] ?? '');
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

    // Extract sort parameters
    $sort = null;
    if (isset($_GET['sort_column']) && isset($_GET['sort_direction'])) {
      $sort = [
        'column' => $_GET['sort_column'],
        'direction' => $_GET['sort_direction']
      ];
    }

    // Get total and filtered counts
    $total_categories = $this->categoryModel->count($userId);
    $filtered_categories = $this->categoryModel->getTotalCategories($userId, $filter, $search);

    // Calculate total pages
    $total_pages = ceil($filtered_categories / $per_page);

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

    // Create pagination with filter parameters
    $pagination = new FilteredPagination(
      $page,
      $total_pages,
      $filtered_categories,
      $per_page,
      $paginationParams
    );

    // Calculate offset
    $offset = ($page - 1) * $per_page;

    // Get paginated results with sorting
    $categories = $this->categoryModel->getAllCategories(
      $userId,
      $per_page,
      $offset,
      $filter,
      $sort,
      $search
    );

    // Remove any potential duplicates by ID and add product count to each category
    $uniqueCategories = [];
    $seenIds = [];

    foreach ($categories as &$category) {
      // Skip if we've seen this ID before (prevents duplicates)
      if (in_array($category['id'], $seenIds)) {
        error_log("Duplicate category ID detected and skipped: " . $category['id']);
        continue;
      }

      $seenIds[] = $category['id'];

      // If sort by product count is used, we already have the count from the SQL query
      if (!($sort && $sort['column'] === 'product_count')) {
        $category['product_count'] = $this->categoryModel->getProductCount($userId, $category['id']);
      } else {
        // Ensure product_count is set as integer
        $category['product_count'] = (int)($category['product_count'] ?? 0);
      }

      $uniqueCategories[] = $category;
    }

    // Use the unique categories
    $categories = $uniqueCategories;

    require_once __DIR__ . '/../Views/categories/index.php';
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
        // Check for duplicate submission using a token system
        $submissionToken = $_POST['submission_token'] ?? '';
        if (empty($submissionToken)) {
          throw new Exception('Invalid submission. Please refresh the page and try again.');
        }

        // Check if this token was already processed
        if (isset($_SESSION['processed_tokens']) && in_array($submissionToken, $_SESSION['processed_tokens'])) {
          throw new Exception('This form has already been submitted. Please refresh the page to submit a new category.');
        }

        // Initialize session array if not exists
        if (!isset($_SESSION['processed_tokens'])) {
          $_SESSION['processed_tokens'] = [];
        }

        // Clean old tokens (keep only last 10)
        if (count($_SESSION['processed_tokens']) > 10) {
          $_SESSION['processed_tokens'] = array_slice($_SESSION['processed_tokens'], -10);
        }

        // Debug incoming data
        error_log("CategoryController::create - POST data: " . json_encode($_POST));
        error_log("CategoryController::create - FILES data: " . json_encode($_FILES));
        error_log("CategoryController::create - Headers: " . json_encode(getallheaders()));

        $name = $_POST['name'] ?? '';
        $description = $_POST['description'] ?? '';
        $status = $_POST['status'] ?? 'active';
        $image = $_FILES['image'] ?? null;

        if (empty($name)) {
          throw new Exception('Category name is required');
        }

        $result = $this->categoryModel->addCategory($userId, $name, $description, $image, $status);

        if ($result['success']) {
          // Mark this token as processed only after successful creation
          $_SESSION['processed_tokens'][] = $submissionToken;

          ActivityLogger::log('category', $_POST['name'], 'created', null, $userId);

          $successMessage = $result['message'] ?? 'Category created successfully';

          // Check if this is an AJAX request
          if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
            // For AJAX requests, return JSON directly
            header('Content-Type: application/json');
            echo json_encode([
              'success' => true,
              'message' => $successMessage
            ]);
            exit();
          } else {
            // For regular form submissions, set session variables
            $_SESSION['swal_success'] = true;
            $_SESSION['swal_message'] = $successMessage;
          }
        } else {
          throw new Exception($result['message'] ?? 'Failed to create category');
        }

        // For regular form submissions (non-AJAX), redirect
        if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || $_SERVER['HTTP_X_REQUESTED_WITH'] !== 'XMLHttpRequest') {
          header('Location: /inventory/public/categories');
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
          header('Location: /inventory/public/categories/new');
          exit();
        }
      }
    }

    // If not POST, show form
    require_once __DIR__ . '/../Views/categories/new.php';
  }

  public function edit($id)
  {
    // Get current user ID
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
      header('Location: /inventory/public/login');
      exit();
    }

    try {
      $category = $this->categoryModel->getCategoryById($userId, $id);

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
          $userId,
          $id,
          $name,
          $description,
          $image,
          $status
        );

        if ($result['success']) {
          ActivityLogger::log('category', $_POST['name'], 'updated', null, $userId);

          $successMessage = $result['message'] ?? 'Category updated successfully';

          // Check if this is an AJAX request
          if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
            // For AJAX requests, return JSON directly
            header('Content-Type: application/json');
            echo json_encode([
              'success' => true,
              'message' => $successMessage
            ]);
            exit();
          } else {
            // For regular form submissions, set session variables
            $_SESSION['swal_success'] = true;
            $_SESSION['swal_message'] = $successMessage;
          }
        } else {
          throw new Exception($result['message'] ?? 'Failed to update category');
        }

        // For regular form submissions (non-AJAX), redirect
        if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || $_SERVER['HTTP_X_REQUESTED_WITH'] !== 'XMLHttpRequest') {
          header('Location: /inventory/public/categories');
          exit();
        }
      }

      require_once __DIR__ . '/../Views/categories/edit.php';
    } catch (Exception $e) {
      if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
        // For AJAX requests, return JSON error
        header('Content-Type: application/json');
        http_response_code(404);
        echo json_encode([
          'success' => false,
          'message' => $e->getMessage()
        ]);
        exit();
      } else {
        $_SESSION['swal_error'] = true;
        $_SESSION['swal_message'] = $e->getMessage();
        header('Location: /inventory/public/categories');
        exit();
      }
    }
  }

  public function delete($id)
  {
    // Set JSON content type header first
    header('Content-Type: application/json');

    // Get current user ID
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
      http_response_code(401);
      echo json_encode(['success' => false, 'message' => 'Authentication required']);
      return;
    }

    try {
      $category = $this->categoryModel->getCategoryById($userId, $id);
      if (!$category) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Category not found']);
        return;
      }

      $result = $this->categoryModel->deleteCategory($userId, $id);
      if ($result['success']) {
        ActivityLogger::log('category', $category['name'], 'deleted', null, $userId);
        echo json_encode(['success' => true, 'message' => 'Category deleted successfully']);
      } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $result['message'] ?? 'Failed to delete category']);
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

    // Get current user ID
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
      http_response_code(401);
      echo json_encode(['success' => false, 'message' => 'Authentication required']);
      return;
    }

    try {
      $data = json_decode(file_get_contents('php://input'), true);
      $ids = $data['ids'] ?? [];

      if (empty($ids)) {
        throw new Exception('No categories selected');
      }

      $result = $this->categoryModel->bulkDelete($userId, $ids);

      if ($result['success']) {
        foreach ($result['categories'] as $category) {
          ActivityLogger::log('category', $category['name'], 'deleted', null, $userId);
        }
        echo json_encode(['success' => true, 'message' => 'Categories deleted successfully']);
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
    // Get current user ID
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
      header('Content-Type: application/json');
      http_response_code(401);
      echo json_encode(['success' => false, 'message' => 'Authentication required']);
      return;
    }

    try {
      $search = isset($_GET['q']) ? trim($_GET['q']) : '';
      $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
      $perPage = isset($_GET['per_page']) ? max(1, intval($_GET['per_page'])) : 16;

      // Build filter array with defaults
      $filter = [
        'show_active' => isset($_GET['show_active']) ? $_GET['show_active'] === '1' : true,
        'show_inactive' => isset($_GET['show_inactive']) ? $_GET['show_inactive'] === '1' : true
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
      $total = $this->categoryModel->getTotalCategories($userId, $filter, $search);

      // Calculate total pages
      $total_pages = ceil($total / $perPage);

      // Create pagination params
      $paginationParams = [
        'show_active' => $filter['show_active'] ? '1' : '0',
        'show_inactive' => $filter['show_inactive'] ? '1' : '0',
        'per_page' => $perPage
      ];

      // Add search parameter to pagination links if present
      if (!empty($search)) {
        $paginationParams['q'] = $search;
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

      // Get categories for current page with sorting
      $categories = $this->categoryModel->getAllCategories($userId, $perPage, ($page - 1) * $perPage, $filter, $sort, $search);
      error_log("Categories returned: " . count($categories));

      // Remove any potential duplicates by ID and add product count to each category
      $uniqueCategories = [];
      $seenIds = [];

      if (!empty($categories)) {
        foreach ($categories as &$category) {
          // Ensure ID is properly set
          if (!isset($category['id']) || empty($category['id'])) {
            error_log("Warning: Category missing ID: " . json_encode($category));
            continue;
          }

          // Skip if we've seen this ID before (prevents duplicates)
          if (in_array($category['id'], $seenIds)) {
            error_log("Duplicate category ID detected and skipped in AJAX: " . $category['id']);
            continue;
          }

          $seenIds[] = $category['id'];

          // If sort by product count is used, we already have the count from the SQL query
          if (!($sort && $sort['column'] === 'product_count')) {
            $category['product_count'] = $this->categoryModel->getProductCount($userId, $category['id']);
          }

          // Ensure all required fields are present
          $category['id'] = (int)$category['id']; // Ensure ID is integer
          $category['name'] = $category['name'] ?? '';
          $category['description'] = $category['description'] ?? '';
          $category['status'] = $category['status'] ?? 'active';
          $category['image'] = $category['image'] ?? '';
          $category['product_count'] = (int)($category['product_count'] ?? 0);

          $uniqueCategories[] = $category;
        }
        unset($category); // Break the reference
      }

      // Return JSON response
      header('Content-Type: application/json');
      echo json_encode([
        'success' => true,
        'categories' => $uniqueCategories,
        'total' => $total,
        'pagination' => $pagination->render()
      ]);
    } catch (Exception $e) {
      header('Content-Type: application/json');
      http_response_code(400);
      echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
  }

  public function filter()
  {
    // Get current user ID
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
      header('Location: /inventory/public/login');
      exit();
    }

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

      $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 16;
      $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
      $search = $_GET['q'] ?? '';

      // Extract sort parameters
      $sort = null;
      if (isset($_GET['sort_column']) && isset($_GET['sort_direction'])) {
        $sort = [
          'column' => $_GET['sort_column'],
          'direction' => $_GET['sort_direction']
        ];
      }

      // Get total unfiltered count
      $total_categories = $this->categoryModel->count($userId);

      // Get count based on the filtered criteria
      $filtered_count = $this->categoryModel->getTotalCategories($userId, $filter, $search);

      // Initialize pagination
      $pagination = new Pagination($total_categories, $filtered_count, $per_page);

      // Get filtered results according to the pagination
      $categories = $this->categoryModel->getAllCategories(
        $userId,
        $pagination->getLimit(),
        $pagination->getOffset(),
        $filter,
        $sort,
        $search
      );

      // Add product count to each category
      foreach ($categories as &$category) {
        $category['product_count'] = $this->categoryModel->getProductCount($userId, $category['id']);
      }

      // Instead of returning JSON, render the view
      require_once __DIR__ . '/../Views/categories/index.php';
    } catch (Exception $e) {
      $_SESSION['swal_error'] = true;
      $_SESSION['swal_message'] = $e->getMessage();
      header('Location: /inventory/public/categories');
      exit();
    }
  }

  public function details($id)
  {
    // Get current user ID
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
      header('Location: /inventory/public/login');
      exit();
    }

    try {
      $category = $this->categoryModel->getCategoryById($userId, $id);

      if (!$category) {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
          header('Content-Type: application/json');
          http_response_code(404);
          echo json_encode(['success' => false, 'message' => 'Category not found']);
          exit();
        } else {
          $_SESSION['swal_error'] = true;
          $_SESSION['swal_message'] = 'Category not found';
          header('Location: /inventory/public/categories');
          exit();
        }
      }

      // Add product count to category details
      $category['product_count'] = $this->categoryModel->getProductCount($userId, $id);

      // If it's an AJAX request, return JSON
      if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
        header('Content-Type: application/json');
        echo json_encode([
          'success' => true,
          'category' => $category
        ]);
        exit();
      }

      // For non-AJAX requests, you could render a details view
      require_once __DIR__ . '/../Views/categories/details.php';
    } catch (Exception $e) {
      if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error fetching category details']);
        exit();
      } else {
        $_SESSION['swal_error'] = true;
        $_SESSION['swal_message'] = 'Error fetching category details';
        header('Location: /inventory/public/categories');
        exit();
      }
    }
  }

  public function checkDuplicate()
  {
    // Get current user ID
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
      header('Content-Type: application/json');
      http_response_code(401);
      echo json_encode(['exists' => false, 'message' => 'Authentication required']);
      return;
    }

    header('Content-Type: application/json');

    $name = $_POST['name'] ?? '';
    $excludeId = $_POST['exclude_id'] ?? null;

    if (empty($name)) {
      echo json_encode(['exists' => false]);
      return;
    }

    $exists = $this->categoryModel->checkDuplicateName($userId, $name, $excludeId);
    echo json_encode(['exists' => $exists]);
  }
}
