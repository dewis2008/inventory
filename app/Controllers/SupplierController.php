<?php

namespace App\Controllers;

use App\Models\Supplier;
use App\Helpers\PaginationBuilder;
use App\Helpers\ValidationHelper;
use App\Helpers\FileHelper;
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

    // Render view
    $this->render('suppliers/index.php', [
      'suppliers' => $suppliers,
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
        $logoError = $this->validateLogoFile($_FILES['logo'] ?? null);
        if ($logoError) {
          throw new Exception($logoError);
        }

        // Create supplier
        $supplierData['logo'] = $_FILES['logo'] ?? null;
        $result = $this->supplierModel->createSupplier($userId, $supplierData);

        // Log activity on success
        if ($result['success']) {
          ActivityLogger::log('supplier', $name, 'created', null, $userId);
          ActivityLogger::broadcastDashboardUpdate([], $userId);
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
        $logoError = $this->validateLogoFile($_FILES['logo'] ?? null);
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
          ActivityLogger::broadcastDashboardUpdate([], $userId);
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
        ActivityLogger::broadcastDashboardUpdate([], $userId);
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

    try {
      // Parse JSON request body
      $data = json_decode(file_get_contents('php://input'), true);
      $ids = $data['ids'] ?? [];

      // Validate input
      if (empty($ids)) {
        throw new Exception('No suppliers selected');
      }

      // Perform bulk deletion
      $result = $this->supplierModel->bulkDelete($userId, $ids);

      if ($result['success']) {
        // Log each deleted supplier
        foreach ($result['suppliers'] as $supplier) {
          ActivityLogger::log('supplier', $supplier['name'], 'deleted', null, $userId);
        }
        ActivityLogger::broadcastDashboardUpdate([], $userId);
        $this->jsonSuccess(null, 'Suppliers deleted successfully');
      } else {
        throw new Exception($result['message']);
      }
    } catch (Exception $e) {
      $this->jsonError($e->getMessage(), 400);
    }
  }

  /**
   * Search suppliers via AJAX
   * Returns filtered and paginated results as JSON
   */
  public function searchAjax()
  {
    $userId = $this->requireAuth();

    try {
      // Get parameters using helpers
      $pagination = $this->getPaginationParams();
      $filter = $this->getFilterParams('status');
      $sort = $this->getSortParams();

      // Get filtered count and suppliers
      if (!empty($pagination['search'])) {
        $filtered_count = $this->supplierModel->countSearchResults($userId, $pagination['search']);
        $suppliers = $this->supplierModel->searchSuppliers(
          $userId,
          $pagination['search'],
          $pagination['per_page'],
          $this->calculateOffset($pagination['page'], $pagination['per_page']),
          $sort['column'] ?? 'name',
          $sort['direction'] ?? 'asc'
        );
      } else {
        $filtered_count = $this->supplierModel->getFilteredCount($userId, $filter);
        $suppliers = $this->supplierModel->getAllSuppliers(
          $userId,
          $pagination['per_page'],
          $this->calculateOffset($pagination['page'], $pagination['per_page']),
          $filter,
          $sort['column'] ?? 'name',
          $sort['direction'] ?? 'asc'
        );
      }

      // Build pagination
      $paginationParams = $this->buildPaginationLinkParams($filter, $sort, 'status');
      $paginationObj = PaginationBuilder::build(
        $pagination['page'],
        $filtered_count,
        $pagination['per_page'],
        $paginationParams
      );

      // Ensure suppliers is an array and normalize data
      if (!is_array($suppliers)) {
        $suppliers = [];
      }

      foreach ($suppliers as &$supplier) {
        $supplier['id'] = (int)($supplier['id'] ?? 0);
        $supplier['name'] = $supplier['name'] ?? '';
        $supplier['email'] = $supplier['email'] ?? '';
        $supplier['phone'] = $supplier['phone'] ?? '';
        $supplier['status'] = $supplier['status'] ?? 'active';
        $supplier['image'] = $supplier['image'] ?? '';
        $supplier['product_count'] = (int)($supplier['product_count'] ?? 0);
      }
      unset($supplier);

      // Return JSON response
      $this->jsonSuccess([
        'suppliers' => $suppliers,
        'total' => $filtered_count,
        'pagination' => $paginationObj->render()
      ]);
    } catch (Exception $e) {
      error_log('SupplierController::searchAjax error: ' . $e->getMessage());
      error_log('SupplierController::searchAjax trace: ' . $e->getTraceAsString());
      $this->jsonError($e->getMessage(), 400);
    }
  }

  /**
   * Filter suppliers based on status (active/inactive)
   * Renders the index view with filtered results
   */
  public function filter()
  {
    $userId = $this->requireAuth();

    try {
      // Get parameters
      $pagination = $this->getPaginationParams();
      $filter = $this->getFilterParams('status');

      // Get counts
      $total_suppliers = $this->supplierModel->count($userId);
      $filtered_count = $this->supplierModel->getFilteredCount($userId, $filter);

      // Build pagination
      $paginationParams = ['per_page' => $pagination['per_page']];
      if (isset($_GET['show_active'])) {
        $paginationParams['show_active'] = $_GET['show_active'];
      }
      if (isset($_GET['show_inactive'])) {
        $paginationParams['show_inactive'] = $_GET['show_inactive'];
      }

      $paginationObj = PaginationBuilder::build(
        $pagination['page'],
        $filtered_count,
        $pagination['per_page'],
        $paginationParams
      );

      // Get filtered suppliers
      $suppliers = $this->supplierModel->getAllSuppliers(
        $userId,
        $pagination['per_page'],
        $this->calculateOffset($pagination['page'], $pagination['per_page']),
        $filter
      );

      // Render view
      $this->render('suppliers/index.php', [
        'suppliers' => $suppliers,
        'pagination' => $paginationObj,
        'filter' => $filter,
        'total_suppliers' => $total_suppliers,
        'filtered_count' => $filtered_count
      ]);
    } catch (Exception $e) {
      $this->redirectWithError("{$this->baseUrl}/suppliers", $e->getMessage());
    }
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

    try {
      // Fetch supplier from database
      $supplier = $this->supplierModel->getSupplierById($userId, $id);

      // Handle supplier not found
      if (!$supplier) {
        if ($this->isAjaxRequest()) {
          $this->jsonError('Supplier not found', 404);
        } else {
          $this->redirectWithError("{$this->baseUrl}/suppliers", 'Supplier not found');
        }
      }

      // Add product count to supplier details
      $supplier['product_count'] = $this->supplierModel->getProductCount($userId, $id);

      // Return appropriate response
      if ($this->isAjaxRequest()) {
        $this->jsonSuccess(['supplier' => $supplier]);
      }

      // For non-AJAX requests, render details view
      $this->render('suppliers/details.php', ['supplier' => $supplier]);
    } catch (Exception $e) {
      error_log('Error in SupplierController::details: ' . $e->getMessage());

      if ($this->isAjaxRequest()) {
        $this->jsonError('Error fetching supplier details', 500);
      } else {
        $this->redirectWithError("{$this->baseUrl}/suppliers", 'Error fetching supplier details');
      }
    }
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

  /**
   * Validate logo file upload
   * 
   * @param array|null $file The $_FILES array entry
   * @return string|null Error message or null if valid
   */
  private function validateLogoFile($file): ?string
  {
    if (!$file || !is_array($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
      return null; // No file uploaded, which is fine
    }

    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
      switch ($file['error']) {
        case UPLOAD_ERR_INI_SIZE:
          return 'Logo file size exceeds the maximum allowed limit (' . ini_get('upload_max_filesize') . ')';
        case UPLOAD_ERR_FORM_SIZE:
          return 'Logo file size exceeds the maximum allowed limit';
        case UPLOAD_ERR_PARTIAL:
          return 'Logo file was only partially uploaded';
        case UPLOAD_ERR_NO_TMP_DIR:
          return 'Temporary folder is missing';
        case UPLOAD_ERR_CANT_WRITE:
          return 'Failed to write logo file to disk';
        case UPLOAD_ERR_EXTENSION:
          return 'Logo file upload stopped by extension';
        default:
          return 'Unknown upload error occurred';
      }
    }

    // Get the smaller of PHP's limit or our limit
    $phpMaxSize = FileHelper::parseSize(ini_get('upload_max_filesize'));
    $maxSize = min(5 * 1024 * 1024, $phpMaxSize); // 5MB or PHP limit, whichever is smaller

    if ($file['size'] > $maxSize) {
      $maxSizeFormatted = FileHelper::formatBytes($maxSize);
      return 'Logo file size must not exceed ' . $maxSizeFormatted;
    }

    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedTypes)) {
      return 'Logo must be a valid image file (JPG, JPEG, PNG, or GIF)';
    }

    // Additional security check - verify file extension matches MIME type
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($fileExtension, $allowedExtensions)) {
      return 'Logo file extension is not allowed';
    }

    // Verify image dimensions (optional - minimum size check)
    $imageInfo = getimagesize($file['tmp_name']);
    if ($imageInfo === false) {
      return 'Logo file is not a valid image';
    }

    list($width, $height) = $imageInfo;
    if ($width < 50 || $height < 50) {
      return 'Logo image must be at least 50x50 pixels';
    }

    // Maximum dimensions check (optional)
    if ($width > 2000 || $height > 2000) {
      return 'Logo image dimensions must not exceed 2000x2000 pixels';
    }

    return null; // No errors
  }
}
