<?php

namespace App\Controllers;

use App\Models\Supplier;
use App\Helpers\PaginationBuilder;
use App\Helpers\ValidationHelper;
use App\Helpers\FileValidationHelper;
use App\Helpers\ActivityLogger;
use Exception;

/**
 * SupplierController
 * 
 * Handles all supplier-related operations including CRUD and search
 * Extends BaseController to inherit all helper traits
 */
class SupplierController extends BaseController
{
  private $supplierModel;

  /**
   * Constructor
   * 
   * @param PDO $conn Database connection object
   */
  public function __construct($conn)
  {
    parent::__construct($conn);
    $this->supplierModel = new Supplier($conn);
  }

  /**
   * Display suppliers index page with filtering, sorting, and pagination
   */
  public function index()
  {
    $userId = $this->requireAuth();

    // Get parameters using helpers
    $pagination = $this->getPaginationParams();
    $filter = $this->getFilterParams('status');
    $sort = $this->getSortParams();

    // Get counts
    $total_suppliers = $this->supplierModel->count($userId);

    // Determine filtered count based on search or filter
    if (!empty($pagination['search'])) {
      $filtered_count = $this->supplierModel->countSearchResults($userId, $pagination['search']);
    } else if ($filter['show_active'] !== true || $filter['show_inactive'] !== true) {
      $filtered_count = $this->supplierModel->getFilteredCount($userId, $filter);
    } else {
      $filtered_count = $total_suppliers;
    }

    // Build pagination parameters
    $paginationParams = $this->buildPaginationLinkParams($filter, $sort, 'status');
    $paginationObj = PaginationBuilder::build(
      $pagination['page'],
      $filtered_count,
      $pagination['per_page'],
      $paginationParams
    );

    // Get suppliers (search or filter)
    if (!empty($pagination['search'])) {
      $suppliers = $this->supplierModel->searchSuppliers(
        $userId,
        $pagination['search'],
        $pagination['per_page'],
        $this->calculateOffset($pagination['page'], $pagination['per_page']),
        $sort['column'] ?? 'name',
        $sort['direction'] ?? 'asc'
      );
    } else {
      $suppliers = $this->supplierModel->getAllSuppliers(
        $userId,
        $pagination['per_page'],
        $this->calculateOffset($pagination['page'], $pagination['per_page']),
        $filter,
        $sort['column'] ?? 'name',
        $sort['direction'] ?? 'asc'
      );
    }

    // Get default view from settings
    $defaultView = \App\Controllers\SettingsController::getSetting($this->conn, $userId, 'default_view', 'grid');

    // Normalize 'list' to 'table' for JavaScript compatibility
    if ($defaultView === 'list') {
      $defaultView = 'table';
    }

    // Render view
    $this->render('suppliers/index.php', [
      'suppliers' => $suppliers,
      'defaultView' => $defaultView,
      'pagination' => $paginationObj,
      'filter' => $filter,
      'sort' => $sort,
      'total_suppliers' => $total_suppliers,
      'filtered_count' => $filtered_count,
      'search' => $pagination['search'],
      'page' => $pagination['page'],
      'per_page' => $pagination['per_page'],
      'sort_column' => $sort['column'] ?? 'name',
      'sort_direction' => $sort['direction'] ?? 'asc'
    ]);
  }

  /**
   * Create a new supplier
   * Displays form on GET, processes submission on POST
   */
  public function create()
  {
    $userId = $this->requireAuth();

    if ($this->isPostRequest()) {
      try {
        // Get and validate input
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $status = $_POST['status'] ?? 'active';

        // Validate using ValidationHelper
        $this->validateSupplierInput($name, $email, $phone, $status);

        // Check for duplicates
        $supplierData = [
          'name' => $name,
          'email' => $email,
          'phone' => $phone,
          'status' => $status
        ];

        $duplicates = $this->supplierModel->checkDuplicateSupplier($userId, $supplierData);
        if (!empty($duplicates)) {
          throw new Exception(implode('. ', $duplicates));
        }

        // Validate logo file if provided
        $logoError = FileValidationHelper::validateImage($_FILES['logo'] ?? null);
        if ($logoError) {
          throw new Exception($logoError);
        }

        // Create supplier
        $supplierData['logo'] = $_FILES['logo'] ?? null;
        $result = $this->supplierModel->createSupplier($userId, $supplierData);

        // Log activity on success
        if ($result['success']) {
          ActivityLogger::log('supplier', $name, 'created', null, $userId);
        }

        // Handle response
        $this->handleResponse(
          $result,
          "{$this->baseUrl}/suppliers",
          $result['message'] ?? 'Supplier created successfully'
        );
      } catch (Exception $e) {
        error_log('Error in SupplierController::create: ' . $e->getMessage());
        $this->handleError($e, "{$this->baseUrl}/suppliers/new");
      }
    }

    // Show form
    $this->render('suppliers/new.php');
  }

  /**
   * Edit an existing supplier
   * Displays edit form on GET, processes update on POST
   * 
   * @param int $id Supplier ID to edit
   */
  public function edit($id)
  {
    $userId = $this->requireAuth();

    // Get supplier
    $supplier = $this->supplierModel->getSupplierById($userId, $id);

    if (!$supplier) {
      $this->redirectWithError("{$this->baseUrl}/suppliers", 'Supplier not found');
    }

    if ($this->isPostRequest()) {
      try {
        // Get and validate input
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $status = $_POST['status'] ?? 'active';

        // Validate using ValidationHelper
        $this->validateSupplierInput($name, $email, $phone, $status);

        // Check for duplicates (excluding current supplier)
        $supplierData = [
          'name' => $name,
          'email' => $email,
          'phone' => $phone,
          'status' => $status
        ];

        $duplicates = $this->supplierModel->checkDuplicateSupplier($userId, $supplierData, $id);
        if (!empty($duplicates)) {
          throw new Exception(implode('. ', $duplicates));
        }

        // Validate logo file if provided
        $logoError = FileValidationHelper::validateImage($_FILES['logo'] ?? null);
        if ($logoError) {
          throw new Exception($logoError);
        }

        // Update supplier
        $supplierData['logo'] = $_FILES['logo'] ?? null;
        $supplierData['remove_image'] = $_POST['remove_image'] ?? $_POST['remove_image_state'] ?? null;

        $result = $this->supplierModel->updateSupplier($userId, $id, $supplierData);

        // Log activity on success
        if ($result['success']) {
          ActivityLogger::log('supplier', $name, 'updated', null, $userId);
        }

        // Handle response
        $this->handleResponse(
          $result,
          "{$this->baseUrl}/suppliers",
          'Supplier updated successfully'
        );
      } catch (Exception $e) {
        $this->handleError($e, "{$this->baseUrl}/suppliers/edit/{$id}");
      }
    }

    // Show edit form
    $this->render('suppliers/edit.php', ['supplier' => $supplier]);
  }

  /**
   * Delete a single supplier
   * AJAX endpoint that returns JSON response
   * 
   * @param int $id Supplier ID to delete
   */
  public function delete($id)
  {
    $userId = $this->requireAuth();

    try {
      $supplier = $this->supplierModel->getSupplierById($userId, $id);

      if (!$supplier) {
        $this->jsonError('Supplier not found', 404);
      }

      $result = $this->supplierModel->deleteSupplier($userId, $id);

      if ($result['success']) {
        ActivityLogger::log('supplier', $supplier['name'], 'deleted', null, $userId);
        $this->jsonSuccess(null, $result['message'] ?? 'Supplier deleted successfully');
      } else {
        $this->jsonError($result['message'], 400);
      }
    } catch (Exception $e) {
      $this->jsonError($e->getMessage(), 400);
    }
  }

  /**
   * Delete multiple suppliers at once
   * AJAX endpoint that accepts array of supplier IDs
   */
  public function bulkDelete()
  {
    $userId = $this->requireAuth();
    $this->handleBulkDelete($this->supplierModel, $userId, 'supplier');
  }

  /**
   * Search suppliers via AJAX
   * Returns filtered and paginated results as JSON
   */
  public function searchAjax()
  {
    $userId = $this->requireAuth();

    $this->handleSearchAjaxCustom(
      $this->supplierModel,
      $userId,
      $this->getPaginationParams(),
      $this->getFilterParams('status'),
      $this->getSortParams(),
      'status',
      'suppliers',
      function ($model, $userId, $pagination, $filter, $sort) {
        // Get filtered count and suppliers based on search
        if (!empty($pagination['search'])) {
          $total = $model->countSearchResults($userId, $pagination['search']);
          $records = $model->searchSuppliers(
            $userId,
            $pagination['search'],
            $pagination['per_page'],
            $this->calculateOffset($pagination['page'], $pagination['per_page']),
            $sort['column'] ?? 'name',
            $sort['direction'] ?? 'asc'
          );
        } else {
          $total = $model->getFilteredCount($userId, $filter);
          $records = $model->getAllSuppliers(
            $userId,
            $pagination['per_page'],
            $this->calculateOffset($pagination['page'], $pagination['per_page']),
            $filter,
            $sort['column'] ?? 'name',
            $sort['direction'] ?? 'asc'
          );
        }
        return ['records' => $records, 'total' => $total];
      },
      function ($suppliers) {
        return \App\Helpers\DataNormalizer::normalizeArray(
          $suppliers,
          \App\Helpers\DataNormalizer::getSupplierSchema()
        );
      }
    );
  }

  /**
   * Get supplier details
   * Returns JSON for AJAX requests, renders view for regular requests
   * 
   * @param int $id Supplier ID
   */
  public function details($id)
  {
    $userId = $this->requireAuth();

    $this->handleDetails(
      $this->supplierModel,
      $id,
      $userId,
      'supplier',
      "{$this->baseUrl}/suppliers",
      function ($supplier, $model, $userId, $id) {
        // Add product count to supplier details
        $supplier['product_count'] = $model->getProductCount($userId, $id);
        return $supplier;
      }
    );
  }

  /**
   * Check for duplicate supplier name, email, or phone
   * AJAX endpoint for real-time validation during create/edit
   */
  public function checkDuplicate()
  {
    $userId = $this->requireAuth();

    try {
      // Check if it's a simple name duplicate check (like categories)
      if (isset($_POST['name'])) {
        $name = $_POST['name'] ?? '';
        $excludeId = $_POST['exclude_id'] ?? null;

        if (empty($name)) {
          $this->jsonResponse(['exists' => false]);
        }

        $exists = $this->supplierModel->checkDuplicateName($userId, $name, $excludeId);
        $this->jsonResponse(['exists' => $exists]);
      }

      // Handle comprehensive duplicate check with JSON input
      $input = json_decode(file_get_contents('php://input'), true);

      if (!$input) {
        throw new Exception('Invalid request data');
      }

      $name = trim($input['name'] ?? '');
      $email = trim($input['email'] ?? '');
      $phone = trim($input['phone'] ?? '');
      $excludeId = $input['excludeId'] ?? null;

      $duplicates = [];

      // Check for duplicate name
      if (!empty($name)) {
        $nameCheck = $this->supplierModel->getSupplierByName($userId, $name);
        if ($nameCheck && (!$excludeId || $nameCheck['id'] != $excludeId)) {
          $duplicates['name'] = 'A supplier with this name already exists';
        }
      }

      // Check for duplicate email
      if (!empty($email)) {
        $emailCheck = $this->supplierModel->getSupplierByEmail($userId, $email);
        if ($emailCheck && (!$excludeId || $emailCheck['id'] != $excludeId)) {
          $duplicates['email'] = 'A supplier with this email already exists';
        }
      }

      // Check for duplicate phone
      if (!empty($phone)) {
        $phoneCheck = $this->supplierModel->getSupplierByPhone($userId, $phone);
        if ($phoneCheck && (!$excludeId || $phoneCheck['id'] != $excludeId)) {
          $duplicates['phone'] = 'A supplier with this phone number already exists';
        }
      }

      $this->jsonSuccess(['duplicates' => $duplicates]);
    } catch (Exception $e) {
      $this->jsonError($e->getMessage(), 400);
    }
  }

  /**
   * Validate supplier input using ValidationHelper
   * 
   * @param string $name Supplier name
   * @param string $email Email address
   * @param string $phone Phone number
   * @param string $status Status (active/inactive)
   * @throws Exception If validation fails
   */
  private function validateSupplierInput(string $name, string $email, string $phone, string $status): void
  {
    // Validate name
    if ($error = ValidationHelper::validateName($name, 2, 255)) {
      throw new Exception($error);
    }

    // Validate email
    if ($error = ValidationHelper::validateEmail($email, 255)) {
      throw new Exception($error);
    }

    // Validate phone (optional but if provided, must be valid)
    if ($error = ValidationHelper::validatePhone($phone, true, 7, 20)) {
      throw new Exception($error);
    }

    // Validate status
    if ($error = ValidationHelper::validateStatus($status, ['active', 'inactive'])) {
      throw new Exception($error);
    }
  }
}
