<?php

namespace App\Controllers;

use App\Models\Supplier;
use App\Helpers\FilteredPagination;
use App\Helpers\ActivityLogger;
use Exception;

class SupplierController
{
  private $supplierModel;

  public function __construct($conn)
  {
    $this->supplierModel = new Supplier($conn);
  }

  public function index()
  {
    // Get user ID from session
    $userId = $_SESSION['user_id'] ?? null;

    // Get parameters from URL
    $search = $_GET['q'] ?? '';
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 16;

    // Get sort parameters
    $sort_column = $_GET['sort_column'] ?? 'name';
    $sort_direction = $_GET['sort_direction'] ?? 'asc';

    // Validate sort parameters
    $allowed_columns = ['name', 'email', 'phone', 'product_count', 'status'];
    $allowed_directions = ['asc', 'desc'];

    if (!in_array($sort_column, $allowed_columns)) {
      $sort_column = 'name';
    }

    if (!in_array($sort_direction, $allowed_directions)) {
      $sort_direction = 'asc';
    }

    // Parse filter parameters if present
    $filter = [
      'show_active' => isset($_GET['show_active'])
        ? $_GET['show_active'] !== '0'
        : true,
      'show_inactive' => isset($_GET['show_inactive'])
        ? $_GET['show_inactive'] !== '0'
        : true
    ];

    // Get total count
    $total_suppliers = $this->supplierModel->count($userId);

    // Get filtered suppliers count
    if (!empty($search)) {
      $filtered_count = $this->supplierModel->countSearchResults($userId, $search);
    } else if ($filter['show_active'] !== true || $filter['show_inactive'] !== true) {
      $filtered_count = $this->supplierModel->getFilteredCount($userId, $filter);
    } else {
      $filtered_count = $total_suppliers;
    }

    // Calculate total pages
    $total_pages = ceil($filtered_count / $per_page);

    // Create pagination params for pagination links
    $paginationParams = [
      'per_page' => $per_page
    ];

    // Add search parameter to pagination links if present
    if (!empty($search)) {
      $paginationParams['q'] = $search;
    }

    // Add filter parameters to pagination links
    if (isset($_GET['show_active'])) {
      $paginationParams['show_active'] = $_GET['show_active'];
    }

    if (isset($_GET['show_inactive'])) {
      $paginationParams['show_inactive'] = $_GET['show_inactive'];
    }

    // Add sort parameters to pagination links
    if (isset($_GET['sort_column']) && isset($_GET['sort_direction'])) {
      $paginationParams['sort_column'] = $sort_column;
      $paginationParams['sort_direction'] = $sort_direction;
    }

    // Initialize FilteredPagination
    $pagination = new FilteredPagination(
      $page,
      $total_pages,
      $filtered_count,
      $per_page,
      $paginationParams
    );

    // Get suppliers with pagination
    if (!empty($search)) {
      $suppliers = $this->supplierModel->searchSuppliers(
        $userId,
        $search,
        $per_page,
        ($page - 1) * $per_page,
        $sort_column,
        $sort_direction
      );
    } else {
      $suppliers = $this->supplierModel->getAllSuppliers(
        $userId,
        $per_page,
        ($page - 1) * $per_page,
        $filter,
        $sort_column,
        $sort_direction
      );
    }

    // Render the view
    require_once __DIR__ . '/../Views/suppliers/index.php';
  }

  public function create()
  {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      try {
        // Get current user ID
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
          header('Location: /inventory/public/login');
          exit();
        }

        // Comprehensive server-side validation
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $status = $_POST['status'] ?? 'active';

        // Validate name
        if (empty($name)) {
          throw new Exception('Supplier name is required');
        }

        if (strlen($name) < 2) {
          throw new Exception('Supplier name must be at least 2 characters long');
        }

        if (strlen($name) > 255) {
          throw new Exception('Supplier name must not exceed 255 characters');
        }

        // Check for valid name characters
        if (!preg_match('/^[a-zA-Z0-9\s\-\'\.&]+$/', $name)) {
          throw new Exception('Supplier name contains invalid characters. Only letters, numbers, spaces, hyphens, apostrophes, periods, and & are allowed');
        }

        // Validate email
        if (empty($email)) {
          throw new Exception('Email is required');
        }

        if (strlen($email) > 255) {
          throw new Exception('Email must not exceed 255 characters');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
          throw new Exception('Please enter a valid email address');
        }

        // Enhanced email validation
        if (!preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $email)) {
          throw new Exception('Email format is invalid');
        }

        // Check for invalid email patterns
        if (strpos($email, '..') !== false || substr($email, 0, 1) === '.' || substr($email, -1) === '.') {
          throw new Exception('Email contains invalid formatting');
        }

        // Check for duplicate supplier information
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

        // Validate phone (optional but if provided, must be valid)
        if (!empty($phone)) {
          if (strlen($phone) > 20) {
            throw new Exception('Phone number must not exceed 20 characters');
          }

          if (!preg_match('/^[\+]?[0-9\s\-\(\)\.]{7,20}$/', $phone)) {
            throw new Exception('Please enter a valid phone number');
          }

          // Check minimum digit count
          $digitCount = preg_replace('/\D/', '', $phone);
          if (strlen($digitCount) < 7) {
            throw new Exception('Phone number must contain at least 7 digits');
          }
        }

        // Validate status
        $validStatuses = ['active', 'inactive'];
        if (!in_array($status, $validStatuses)) {
          throw new Exception('Invalid status value');
        }

        // Validate logo file if provided
        $logoError = $this->validateLogoFile($_FILES['logo'] ?? null);
        if ($logoError) {
          throw new Exception($logoError);
        }

        $supplierData = [
          'name' => $name,
          'email' => $email,
          'phone' => $phone,
          'status' => $status,
          'logo' => $_FILES['logo'] ?? null
        ];

        $result = $this->supplierModel->createSupplier($userId, $supplierData);

        if ($result['success']) {
          ActivityLogger::log('supplier', $name, 'created', null, $userId);
          ActivityLogger::broadcastDashboardUpdate([], $userId);

          // Check if this is an AJAX request
          if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode([
              'success' => true,
              'message' => $result['message'] ?? 'Supplier created successfully'
            ]);
            exit();
          }

          $_SESSION['swal_success'] = true;
          $_SESSION['swal_message'] = $result['message'] ?? 'Supplier created successfully';
          header('Location: /inventory/public/suppliers');
        } else {
          throw new Exception($result['message'] ?? 'Failed to create supplier');
        }
      } catch (Exception $e) {
        error_log('Error in SupplierController::create: ' . $e->getMessage());

        // Check if this is an AJAX request
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
          header('Content-Type: application/json');
          http_response_code(400);
          echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
          ]);
          exit();
        }

        $_SESSION['swal_error'] = true;
        $_SESSION['swal_message'] = $e->getMessage();
        header('Location: /inventory/public/suppliers/new');
      }
      exit();
    }

    require_once __DIR__ . '/../Views/suppliers/new.php';
  }

  public function edit($id)
  {
    // Get user ID from session
    $userId = $_SESSION['user_id'] ?? null;

    $supplier = $this->supplierModel->getSupplierById($userId, $id);

    if (!$supplier) {
      $_SESSION['swal_error'] = true;
      $_SESSION['swal_message'] = 'Supplier not found';
      header('Location: /inventory/public/suppliers');
      exit();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      try {
        // Comprehensive server-side validation
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $status = $_POST['status'] ?? 'active';

        // Validate name
        if (empty($name)) {
          throw new Exception('Supplier name is required');
        }

        if (strlen($name) < 2) {
          throw new Exception('Supplier name must be at least 2 characters long');
        }

        if (strlen($name) > 255) {
          throw new Exception('Supplier name must not exceed 255 characters');
        }

        // Check for valid name characters
        if (!preg_match('/^[a-zA-Z0-9\s\-\'\.&]+$/', $name)) {
          throw new Exception('Supplier name contains invalid characters. Only letters, numbers, spaces, hyphens, apostrophes, periods, and & are allowed');
        }

        // Validate email
        if (empty($email)) {
          throw new Exception('Email is required');
        }

        if (strlen($email) > 255) {
          throw new Exception('Email must not exceed 255 characters');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
          throw new Exception('Please enter a valid email address');
        }

        // Enhanced email validation
        if (!preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $email)) {
          throw new Exception('Email format is invalid');
        }

        // Check for invalid email patterns
        if (strpos($email, '..') !== false || substr($email, 0, 1) === '.' || substr($email, -1) === '.') {
          throw new Exception('Email contains invalid formatting');
        }

        // Check for duplicate supplier information (excluding current supplier)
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

        // Validate phone (optional but if provided, must be valid)
        if (!empty($phone)) {
          if (strlen($phone) > 20) {
            throw new Exception('Phone number must not exceed 20 characters');
          }

          if (!preg_match('/^[\+]?[0-9\s\-\(\)\.]{7,20}$/', $phone)) {
            throw new Exception('Please enter a valid phone number');
          }

          // Check minimum digit count
          $digitCount = preg_replace('/\D/', '', $phone);
          if (strlen($digitCount) < 7) {
            throw new Exception('Phone number must contain at least 7 digits');
          }
        }

        // Validate status
        $validStatuses = ['active', 'inactive'];
        if (!in_array($status, $validStatuses)) {
          throw new Exception('Invalid status value');
        }

        // Validate logo file if provided
        $logoError = $this->validateLogoFile($_FILES['logo'] ?? null);
        if ($logoError) {
          throw new Exception($logoError);
        }

        $supplierData = [
          'name' => $name,
          'email' => $email,
          'phone' => $phone,
          'status' => $status,
          'logo' => $_FILES['logo'] ?? null,
          'remove_image' => $_POST['remove_image'] ?? $_POST['remove_image_state'] ?? null
        ];

        $result = $this->supplierModel->updateSupplier($userId, $id, $supplierData);

        if ($result['success']) {
          ActivityLogger::log('supplier', $_POST['name'], 'updated', null, $userId);
          ActivityLogger::broadcastDashboardUpdate([], $userId);

          // Check if this is an AJAX request
          if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode([
              'success' => true,
              'message' => 'Supplier updated successfully'
            ]);
            exit();
          }

          $_SESSION['swal_success'] = true;
          $_SESSION['swal_message'] = 'Supplier updated successfully';
          header('Location: /inventory/public/suppliers');
        } else {
          throw new Exception($result['message']);
        }
      } catch (Exception $e) {
        // Check if this is an AJAX request
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
          header('Content-Type: application/json');
          http_response_code(400);
          echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
          ]);
          exit();
        }

        $_SESSION['swal_error'] = true;
        $_SESSION['swal_message'] = $e->getMessage();
        header("Location: /inventory/public/suppliers/edit/$id");
      }
      exit();
    }

    require_once __DIR__ . '/../Views/suppliers/edit.php';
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
      $supplier = $this->supplierModel->getSupplierById($userId, $id);
      if (!$supplier) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Supplier not found']);
        return;
      }

      $result = $this->supplierModel->deleteSupplier($userId, $id);
      if ($result['success']) {
        ActivityLogger::log('supplier', $supplier['name'], 'deleted', null, $userId);
        ActivityLogger::broadcastDashboardUpdate([], $userId);
        echo json_encode(['success' => true, 'message' => $result['message'] ?? 'Supplier deleted successfully']);
      } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $result['message']]);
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
        throw new Exception('No suppliers selected');
      }

      $result = $this->supplierModel->bulkDelete($userId, $ids);

      if ($result['success']) {
        foreach ($result['suppliers'] as $supplier) {
          ActivityLogger::log('supplier', $supplier['name'], 'deleted', null, $userId);
        }
        ActivityLogger::broadcastDashboardUpdate([], $userId);
        echo json_encode(['success' => true, 'message' => 'Suppliers deleted successfully']);
      } else {
        throw new Exception($result['message']);
      }
    } catch (Exception $e) {
      http_response_code(400);
      echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
  }

  public function search()
  {
    // Redirect to index with search parameter
    $search = $_GET['q'] ?? '';
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 16;

    header("Location: /inventory/public/suppliers?search=" . urlencode($search) . "&page=$page&per_page=$per_page");
    exit();
  }

  public function searchAjax()
  {
    // Set JSON content type header first
    header('Content-Type: application/json');

    try {
      // Get user ID from session and check authentication
      $userId = $_SESSION['user_id'] ?? null;
      if (!$userId) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Authentication required']);
        return;
      }

      $search = $_GET['q'] ?? '';
      $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
      $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 16;

      // Get sort parameters
      $sort_column = $_GET['sort_column'] ?? 'name';
      $sort_direction = $_GET['sort_direction'] ?? 'asc';

      // Validate sort parameters
      $allowed_columns = ['name', 'email', 'phone', 'product_count', 'status'];
      $allowed_directions = ['asc', 'desc'];

      if (!in_array($sort_column, $allowed_columns)) {
        $sort_column = 'name';
      }

      if (!in_array($sort_direction, $allowed_directions)) {
        $sort_direction = 'asc';
      }

      // Parse filter parameters for non-search mode
      $filter = [
        'show_active' => isset($_GET['show_active']) ? $_GET['show_active'] !== '0' : true,
        'show_inactive' => isset($_GET['show_inactive']) ? $_GET['show_inactive'] !== '0' : true
      ];

      $paginationParams = ['per_page' => $per_page];

      if (!empty($search)) {
        // Count and fetch using search
        $filtered_count = $this->supplierModel->countSearchResults($userId, $search);
        $total_pages = max(1, (int)ceil($filtered_count / $per_page));

        $paginationParams['q'] = $search;
        if (isset($_GET['sort_column']) && isset($_GET['sort_direction'])) {
          $paginationParams['sort_column'] = $sort_column;
          $paginationParams['sort_direction'] = $sort_direction;
        }

        $pagination = new FilteredPagination(
          $page,
          $total_pages,
          $filtered_count,
          $per_page,
          $paginationParams
        );

        $suppliers = $this->supplierModel->searchSuppliers(
          $userId,
          $search,
          $per_page,
          ($page - 1) * $per_page,
          $sort_column,
          $sort_direction
        );
      } else {
        // No search term: use filter-based count and fetch
        $filtered_count = $this->supplierModel->getFilteredCount($userId, $filter);
        $total_pages = max(1, (int)ceil($filtered_count / $per_page));

        // Add filter parameters to pagination
        if (isset($_GET['show_active'])) {
          $paginationParams['show_active'] = $_GET['show_active'];
        }
        if (isset($_GET['show_inactive'])) {
          $paginationParams['show_inactive'] = $_GET['show_inactive'];
        }
        if (isset($_GET['sort_column']) && isset($_GET['sort_direction'])) {
          $paginationParams['sort_column'] = $sort_column;
          $paginationParams['sort_direction'] = $sort_direction;
        }

        $pagination = new FilteredPagination(
          $page,
          $total_pages,
          $filtered_count,
          $per_page,
          $paginationParams
        );

        $suppliers = $this->supplierModel->getAllSuppliers(
          $userId,
          $per_page,
          ($page - 1) * $per_page,
          $filter,
          $sort_column,
          $sort_direction
        );
      }

      // Ensure suppliers is an array and add product count to each supplier if not already present
      if (!is_array($suppliers)) {
        $suppliers = [];
      }

      foreach ($suppliers as &$supplier) {
        // Ensure all required fields are present
        $supplier['id'] = (int)($supplier['id'] ?? 0);
        $supplier['name'] = $supplier['name'] ?? '';
        $supplier['email'] = $supplier['email'] ?? '';
        $supplier['phone'] = $supplier['phone'] ?? '';
        $supplier['status'] = $supplier['status'] ?? 'active';
        $supplier['image'] = $supplier['image'] ?? '';
        $supplier['product_count'] = (int)($supplier['product_count'] ?? 0);
      }
      unset($supplier); // Break the reference

      // Return JSON response
      echo json_encode([
        'success' => true,
        'suppliers' => $suppliers,
        'total' => $filtered_count,
        'pagination' => $pagination->render()
      ]);
    } catch (Exception $e) {
      error_log('SupplierController::searchAjax error: ' . $e->getMessage());
      error_log('SupplierController::searchAjax trace: ' . $e->getTraceAsString());
      http_response_code(400);
      echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
  }

  public function filter()
  {
    try {
      // Get user ID from session
      $userId = $_SESSION['user_id'] ?? null;

      $filter = [
        'show_active' => isset($_GET['show_active']) ? $_GET['show_active'] !== '0' : true,
        'show_inactive' => isset($_GET['show_inactive']) ? $_GET['show_inactive'] !== '0' : true
      ];

      $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
      $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 16;

      // Get total count
      $total_suppliers = $this->supplierModel->count($userId);

      // Get filtered count
      $filtered_count = $this->supplierModel->getFilteredCount($userId, $filter);

      // Calculate total pages
      $total_pages = ceil($filtered_count / $per_page);

      // Create pagination params
      $paginationParams = [
        'per_page' => $per_page
      ];

      // Add filter parameters to pagination links
      if (isset($_GET['show_active'])) {
        $paginationParams['show_active'] = $_GET['show_active'];
      }

      if (isset($_GET['show_inactive'])) {
        $paginationParams['show_inactive'] = $_GET['show_inactive'];
      }

      // Initialize FilteredPagination
      $pagination = new FilteredPagination(
        $page,
        $total_pages,
        $filtered_count,
        $per_page,
        $paginationParams
      );

      // Get filtered and paginated results
      $suppliers = $this->supplierModel->getAllSuppliers(
        $userId,
        $per_page,
        ($page - 1) * $per_page,
        $filter
      );

      // Instead of returning JSON, render the view
      require_once __DIR__ . '/../Views/suppliers/index.php';
    } catch (Exception $e) {
      $_SESSION['swal_error'] = true;
      $_SESSION['swal_message'] = $e->getMessage();
      header('Location: /inventory/public/suppliers');
      exit();
    }
  }

  public function details($id)
  {
    // Get current user ID
    $userId = $_SESSION['user_id'] ?? null;

    try {
      $supplier = $this->supplierModel->getSupplierById($userId, $id);

      if (!$supplier) {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
          header('Content-Type: application/json');
          http_response_code(404);
          echo json_encode(['success' => false, 'message' => 'Supplier not found']);
          exit();
        } else {
          $_SESSION['swal_error'] = true;
          $_SESSION['swal_message'] = 'Supplier not found';
          header('Location: /inventory/public/suppliers');
          exit();
        }
      }

      // Add product count to supplier details
      $supplier['product_count'] = $this->supplierModel->getProductCount($userId, $id);

      // If it's an AJAX request, return JSON
      if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
        header('Content-Type: application/json');
        echo json_encode([
          'success' => true,
          'supplier' => $supplier
        ]);
        exit();
      }

      // For non-AJAX requests, you could render a details view
      require_once __DIR__ . '/../Views/suppliers/details.php';
    } catch (Exception $e) {
      error_log('Error in SupplierController::details: ' . $e->getMessage());

      if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error fetching supplier details']);
        exit();
      } else {
        $_SESSION['swal_error'] = true;
        $_SESSION['swal_message'] = 'Error fetching supplier details';
        header('Location: /inventory/public/suppliers');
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
      echo json_encode(['success' => false, 'message' => 'Authentication required']);
      return;
    }

    header('Content-Type: application/json');

    try {
      // Check if it's a simple name duplicate check (like categories)
      if (isset($_POST['name'])) {
        $name = $_POST['name'] ?? '';
        $excludeId = $_POST['exclude_id'] ?? null;

        if (empty($name)) {
          echo json_encode(['exists' => false]);
          return;
        }

        $exists = $this->supplierModel->checkDuplicateName($userId, $name, $excludeId);
        echo json_encode(['exists' => $exists]);
        return;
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

      echo json_encode([
        'success' => true,
        'duplicates' => $duplicates
      ]);
    } catch (Exception $e) {
      http_response_code(400);
      echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
      ]);
    }
  }

  private function validateLogoFile($file)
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
    $phpMaxSize = $this->parseSize(ini_get('upload_max_filesize'));
    $maxSize = min(5 * 1024 * 1024, $phpMaxSize); // 5MB or PHP limit, whichever is smaller

    if ($file['size'] > $maxSize) {
      $maxSizeFormatted = $this->formatBytes($maxSize);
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

  /**
   * Parse a size string (like "2M") to bytes
   */
  private function parseSize($size)
  {
    $size = trim($size);
    $last = strtolower(substr($size, -1, 1));
    $value = (int)substr($size, 0, -1);

    switch ($last) {
      case 'g':
        $value *= 1024;
      case 'm':
        $value *= 1024;
      case 'k':
        $value *= 1024;
    }

    return $value;
  }

  /**
   * Format bytes to human readable format
   */
  private function formatBytes($size)
  {
    $units = array('B', 'KB', 'MB', 'GB');

    for ($i = 0; $size > 1024 && $i < count($units) - 1; $i++) {
      $size /= 1024;
    }

    return round($size, 2) . ' ' . $units[$i];
  }
}
