<?php

namespace App\Controllers;

use App\Models\Category;
use App\Helpers\Pagination;
use App\Helpers\PaginationBuilder;
use App\Helpers\ValidationHelper;
use App\Helpers\ActivityLogger;
use Exception;

/**
 * CategoryController
 * 
 * Handles all category-related operations including CRUD and search
 * Extends BaseController to inherit all helper traits
 */
class CategoryController extends BaseController
{
  private $categoryModel;

  /**
   * Constructor
   * 
   * @param PDO $conn Database connection object
   */
  public function __construct($conn)
  {
    parent::__construct($conn);
    $this->categoryModel = new Category($conn);
  }

  /**
   * Display categories index page with filtering, sorting, and pagination
   * Supports search, active/inactive filtering, and customizable items per page
   */
  public function index()
  {
    $userId = $this->requireAuth();

    // Get parameters using helpers
    $pagination = $this->getPaginationParams();
    $filter = $this->getFilterParams('status');
    $sort = $this->getSortParams();

    // Get counts
    $total_categories = $this->categoryModel->count($userId);
    $filtered_categories = $this->categoryModel->getTotalCategories(
      $userId,
      $filter,
      $pagination['search']
    );

    // Build pagination parameters
    $paginationParams = $this->buildPaginationLinkParams($filter, $sort, 'status');
    $paginationObj = PaginationBuilder::build(
      $pagination['page'],
      $filtered_categories,
      $pagination['per_page'],
      $paginationParams
    );

    // Get categories
    $categories = $this->categoryModel->getAllCategories(
      $userId,
      $pagination['per_page'],
      $this->calculateOffset($pagination['page'], $pagination['per_page']),
      $filter,
      $sort,
      $pagination['search']
    );

    // Process categories (deduplication and add product counts)
    $categories = $this->processCategories($categories, $userId, $sort);

    // Render view
    $this->render('categories/index.php', [
      'categories' => $categories,
      'pagination' => $paginationObj,
      'filter' => $filter,
      'sort' => $sort,
      'total_categories' => $total_categories,
      'filtered_categories' => $filtered_categories,
      'search' => $pagination['search'],
      'page' => $pagination['page'],
      'per_page' => $pagination['per_page']
    ]);
  }

  /**
   * Create a new category
   * Displays form on GET, processes submission on POST
   * Implements duplicate submission prevention using tokens
   */
  public function create()
  {
    $userId = $this->requireAuth();

    if ($this->isPostRequest()) {
      try {
        // Validate submission token
        $this->validateSubmissionToken();

        // Get and validate input
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'active';
        $image = $_FILES['image'] ?? null;

        // Validate required fields
        if ($error = ValidationHelper::validateRequired($name, 'Category name')) {
          throw new Exception($error);
        }

        // Validate status
        if ($error = ValidationHelper::validateStatus($status)) {
          throw new Exception($error);
        }

        // Debug logging
        error_log("CategoryController::create - POST data: " . json_encode($_POST));
        error_log("CategoryController::create - FILES data: " . json_encode($_FILES));

        // Create category
        $result = $this->categoryModel->addCategory(
          $userId,
          $name,
          $description,
          $image,
          $status
        );

        // Mark token as processed on success
        if ($result['success']) {
          $this->markTokenAsProcessed($_POST['submission_token'] ?? '');
          ActivityLogger::log('category', $name, 'created', null, $userId);
        }

        // Handle response (automatically detects AJAX vs regular request)
        $this->handleResponse(
          $result,
          "{$this->baseUrl}/categories",
          'Category created successfully'
        );
      } catch (Exception $e) {
        $this->handleError($e, "{$this->baseUrl}/categories/new");
      }
    }

    // Show form
    $this->render('categories/new.php');
  }

  /**
   * Edit an existing category
   * Displays edit form on GET, processes update on POST
   * 
   * @param int $id Category ID to edit
   */
  public function edit($id)
  {
    $userId = $this->requireAuth();

    try {
      $category = $this->categoryModel->getCategoryById($userId, $id);

      if (!$category) {
        throw new Exception('Category not found');
      }

      if ($this->isPostRequest()) {
        // Get and validate input
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'active';
        $image = $_FILES['image'] ?? null;

        // Validate required fields
        if ($error = ValidationHelper::validateRequired($name, 'Category name')) {
          throw new Exception($error);
        }

        // Validate status
        if ($error = ValidationHelper::validateStatus($status)) {
          throw new Exception($error);
        }

        // Update category
        $result = $this->categoryModel->updateCategory(
          $userId,
          $id,
          $name,
          $description,
          $image,
          $status
        );

        // Log activity on success
        if ($result['success']) {
          ActivityLogger::log('category', $name, 'updated', null, $userId);
        }

        // Handle response
        $this->handleResponse(
          $result,
          "{$this->baseUrl}/categories",
          'Category updated successfully'
        );
      }

      // Show edit form
      $this->render('categories/edit.php', ['category' => $category]);
    } catch (Exception $e) {
      $this->handleError($e, "{$this->baseUrl}/categories", 404);
    }
  }

  /**
   * Delete a single category
   * AJAX endpoint that returns JSON response
   * 
   * @param int $id Category ID to delete
   */
  public function delete($id)
  {
    $userId = $this->requireAuth();

    try {
      $category = $this->categoryModel->getCategoryById($userId, $id);

      if (!$category) {
        $this->jsonError('Category not found', 404);
      }

      $result = $this->categoryModel->deleteCategory($userId, $id);

      if ($result['success']) {
        ActivityLogger::log('category', $category['name'], 'deleted', null, $userId);
        $this->jsonSuccess(null, 'Category deleted successfully');
      } else {
        $this->jsonError($result['message'] ?? 'Failed to delete category', 400);
      }
    } catch (Exception $e) {
      $this->jsonError($e->getMessage(), 400);
    }
  }

  /**
   * Delete multiple categories at once
   * AJAX endpoint that accepts array of category IDs
   * Logs each deletion for audit trail
   */
  public function bulkDelete()
  {
    $userId = $this->requireAuth();

    try {
      // Parse JSON request body
      $data = json_decode(file_get_contents('php://input'), true);
      $ids = $data['ids'] ?? [];

      // Validate input
      if (empty($ids)) {
        throw new Exception('No categories selected');
      }

      // Perform bulk deletion
      $result = $this->categoryModel->bulkDelete($userId, $ids);

      if ($result['success']) {
        // Log each deleted category
        foreach ($result['categories'] as $category) {
          ActivityLogger::log('category', $category['name'], 'deleted', null, $userId);
        }
        $this->jsonSuccess(null, 'Categories deleted successfully');
      } else {
        throw new Exception($result['message']);
      }
    } catch (Exception $e) {
      $this->jsonError($e->getMessage(), 400);
    }
  }

  /**
   * Search categories via AJAX
   * Returns filtered and paginated results as JSON
   * Supports search query, filtering, sorting, and pagination
   */
  public function searchAjax()
  {
    $userId = $this->requireAuth();

    try {
      // Get parameters using helpers
      $pagination = $this->getPaginationParams();
      $filter = $this->getFilterParams('status');
      $sort = $this->getSortParams();

      // Get total filtered count
      $total = $this->categoryModel->getTotalCategories($userId, $filter, $pagination['search']);

      // Build pagination
      $paginationParams = $this->buildPaginationLinkParams($filter, $sort, 'status');
      $paginationObj = PaginationBuilder::build(
        $pagination['page'],
        $total,
        $pagination['per_page'],
        $paginationParams
      );

      // Get categories
      $categories = $this->categoryModel->getAllCategories(
        $userId,
        $pagination['per_page'],
        $this->calculateOffset($pagination['page'], $pagination['per_page']),
        $filter,
        $sort,
        $pagination['search']
      );

      // Process categories
      $categories = $this->processCategories($categories, $userId, $sort);

      // Return JSON response
      $this->jsonSuccess([
        'categories' => $categories,
        'total' => $total,
        'pagination' => $paginationObj->render()
      ]);
    } catch (Exception $e) {
      $this->jsonError($e->getMessage(), 400);
    }
  }

  /**
   * Filter categories based on status (active/inactive)
   * Renders the index view with filtered results
   */
  public function filter()
  {
    $userId = $this->requireAuth();

    try {
      // Get parameters using helpers
      $pagination = $this->getPaginationParams();
      $filter = $this->getFilterParams('status');
      $sort = $this->getSortParams();

      // Get counts
      $total_categories = $this->categoryModel->count($userId);
      $filtered_count = $this->categoryModel->getTotalCategories($userId, $filter, $pagination['search']);

      // Initialize pagination (using old Pagination class for compatibility)
      $paginationObj = new Pagination($total_categories, $filtered_count, $pagination['per_page']);

      // Get filtered results
      $categories = $this->categoryModel->getAllCategories(
        $userId,
        $paginationObj->getLimit(),
        $paginationObj->getOffset(),
        $filter,
        $sort,
        $pagination['search']
      );

      // Add product count to each category
      foreach ($categories as &$category) {
        $category['product_count'] = $this->categoryModel->getProductCount($userId, $category['id']);
      }

      // Render view
      $this->render('categories/index.php', [
        'categories' => $categories,
        'pagination' => $paginationObj,
        'filter' => $filter,
        'sort' => $sort,
        'total_categories' => $total_categories,
        'filtered_count' => $filtered_count,
        'search' => $pagination['search']
      ]);
    } catch (Exception $e) {
      $this->redirectWithError("{$this->baseUrl}/categories", $e->getMessage());
    }
  }

  /**
   * Get category details
   * Returns JSON for AJAX requests, renders view for regular requests
   * Includes product count for the category
   * 
   * @param int $id Category ID
   */
  public function details($id)
  {
    $userId = $this->requireAuth();

    try {
      // Fetch category from database
      $category = $this->categoryModel->getCategoryById($userId, $id);

      // Handle category not found
      if (!$category) {
        if ($this->isAjaxRequest()) {
          $this->jsonError('Category not found', 404);
        } else {
          $this->redirectWithError("{$this->baseUrl}/categories", 'Category not found');
        }
      }

      // Add product count to category details
      $category['product_count'] = $this->categoryModel->getProductCount($userId, $id);

      // Return appropriate response
      if ($this->isAjaxRequest()) {
        $this->jsonSuccess(['category' => $category]);
      }

      // For non-AJAX requests, render details view
      $this->render('categories/details.php', ['category' => $category]);
    } catch (Exception $e) {
      if ($this->isAjaxRequest()) {
        $this->jsonError('Error fetching category details', 500);
      } else {
        $this->redirectWithError("{$this->baseUrl}/categories", 'Error fetching category details');
      }
    }
  }

  /**
   * Check for duplicate category name
   * AJAX endpoint for real-time validation during create/edit
   * Optionally excludes a specific category ID (useful when editing)
   */
  public function checkDuplicate()
  {
    $userId = $this->requireAuth();

    $name = $_POST['name'] ?? '';
    $excludeId = $_POST['exclude_id'] ?? null;

    // Return false if no name provided
    if (empty($name)) {
      $this->jsonResponse(['exists' => false]);
    }

    // Check if category name already exists
    $exists = $this->categoryModel->checkDuplicateName($userId, $name, $excludeId);
    $this->jsonResponse(['exists' => $exists]);
  }

  /**
   * Process categories: remove duplicates and add product counts
   * 
   * @param array $categories Array of categories
   * @param int $userId User ID
   * @param array|null $sort Sort parameters
   * @return array Processed categories
   */
  private function processCategories(array $categories, int $userId, ?array $sort): array
  {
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
      // Otherwise, fetch it separately for each category
      if (!($sort && $sort['column'] === 'product_count')) {
        $category['product_count'] = $this->categoryModel->getProductCount($userId, $category['id']);
      } else {
        // Ensure product_count is set as integer when it comes from SQL query
        $category['product_count'] = (int)($category['product_count'] ?? 0);
      }

      // Ensure proper types for JSON/display
      $category['id'] = (int)($category['id'] ?? 0);
      $category['name'] = $category['name'] ?? '';
      $category['description'] = $category['description'] ?? '';
      $category['status'] = $category['status'] ?? 'active';
      $category['image'] = $category['image'] ?? '';

      $uniqueCategories[] = $category;
    }

    return $uniqueCategories;
  }

  /**
   * Validate submission token to prevent duplicate submissions
   * 
   * @throws Exception If token is invalid or already processed
   */
  private function validateSubmissionToken(): void
  {
    $token = $_POST['submission_token'] ?? '';

    if (empty($token)) {
      throw new Exception('Invalid submission. Please refresh the page and try again.');
    }

    if (isset($_SESSION['processed_tokens']) && in_array($token, $_SESSION['processed_tokens'])) {
      throw new Exception('This form has already been submitted. Please refresh the page to submit a new category.');
    }
  }

  /**
   * Mark submission token as processed
   * 
   * @param string $token Submission token
   */
  private function markTokenAsProcessed(string $token): void
  {
    if (empty($token)) {
      return;
    }

    if (!isset($_SESSION['processed_tokens'])) {
      $_SESSION['processed_tokens'] = [];
    }

    $_SESSION['processed_tokens'][] = $token;

    // Keep only last 10 tokens to prevent session bloat
    if (count($_SESSION['processed_tokens']) > 10) {
      $_SESSION['processed_tokens'] = array_slice($_SESSION['processed_tokens'], -10);
    }
  }
}
