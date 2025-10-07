<?php

namespace App\Controllers;

use App\Models\Category;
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
      $pagination['search'],
      $sort
    );

    // Process categories (deduplication and add product counts)
    $categories = $this->processCategories($categories, $this->categoryModel, $userId, $sort);

    // Get default view from settings
    $defaultView = \App\Controllers\SettingsController::getSetting($this->conn, $userId, 'default_view', 'grid');

    // Normalize 'list' to 'table' for JavaScript compatibility
    if ($defaultView === 'list') {
      $defaultView = 'table';
    }

    // Render view
    $this->render('categories/index.php', [
      'categories' => $categories,
      'defaultView' => $defaultView,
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
        // Validate and extract input
        $categoryData = $this->validateCategoryInput();

        // Create category
        $result = $this->categoryModel->addCategory(
          $userId,
          $categoryData['name'],
          $categoryData['description'],
          $categoryData['image'],
          $categoryData['status']
        );

        // Log activity on success
        if ($result['success']) {
          ActivityLogger::log('category', $categoryData['name'], 'created', null, $userId);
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
        // Validate and extract input
        $categoryData = $this->validateCategoryInput();

        // Update category
        $result = $this->categoryModel->updateCategory(
          $userId,
          $id,
          $categoryData['name'],
          $categoryData['description'],
          $categoryData['image'],
          $categoryData['status']
        );

        // Log activity on success
        if ($result['success']) {
          ActivityLogger::log('category', $categoryData['name'], 'updated', null, $userId);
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
    $this->handleBulkDelete($this->categoryModel, $userId, 'category');
  }

  /**
   * Search categories via AJAX
   * Returns filtered and paginated results as JSON
   * Supports search query, filtering, sorting, and pagination
   */
  public function searchAjax()
  {
    $userId = $this->requireAuth();

    $this->handleSearchAjax(
      $this->categoryModel,
      $userId,
      $this->getPaginationParams(),
      $this->getFilterParams('status'),
      $this->getSortParams(),
      'status',
      'getTotalCategories',
      'getAllCategories',
      'categories',
      [$this, 'processCategories']
    );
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

    $this->handleDetails(
      $this->categoryModel,
      $id,
      $userId,
      'category',
      "{$this->baseUrl}/categories",
      function ($category, $model, $userId, $id) {
        // Add product count to category details
        $category['product_count'] = $model->getProductCount($userId, $id);
        return $category;
      }
    );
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
   * @param object $model Category model instance (not used, but required by trait signature)
   * @param int $userId User ID
   * @param array|null $sort Sort parameters
   * @return array Processed categories
   */
  protected function processCategories(array $categories, $model, int $userId, ?array $sort): array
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
   * Validate and extract category input from POST data
   * 
   * @return array Validated category data
   * @throws Exception If validation fails
   */
  private function validateCategoryInput(): array
  {
    // Sanitize input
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

    return [
      'name' => $name,
      'description' => $description,
      'status' => $status,
      'image' => $image
    ];
  }
}
