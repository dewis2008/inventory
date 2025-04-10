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
    $total_suppliers = $this->supplierModel->count();

    // Get filtered suppliers count
    if (!empty($search)) {
      $filtered_count = $this->supplierModel->countSearchResults($search);
    } else if ($filter['show_active'] !== true || $filter['show_inactive'] !== true) {
      $filtered_count = $this->supplierModel->getFilteredCount($filter);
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
        $search,
        $per_page,
        ($page - 1) * $per_page,
        $sort_column,
        $sort_direction
      );
    } else {
      $suppliers = $this->supplierModel->getAllSuppliers(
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
      $supplierData = [
        'name' => trim($_POST['name']),
        'email' => trim($_POST['email']),
        'phone' => trim($_POST['phone'] ?? ''),
        'status' => $_POST['status'] ?? 'active',
        'logo' => null
      ];

      $result = $this->supplierModel->createSupplier($supplierData, $_FILES['logo'] ?? null);

      if ($result['success']) {
        ActivityLogger::log('supplier', $_POST['name'], 'created');
        ActivityLogger::broadcastDashboardUpdate();
        $_SESSION['swal_success'] = true;
        $_SESSION['swal_message'] = 'Supplier created successfully';
        header('Location: /inventory/public/suppliers');
      } else {
        $_SESSION['swal_error'] = true;
        $_SESSION['swal_message'] = $result['message'];
        header('Location: /inventory/public/suppliers/new');
      }
      exit();
    }

    require_once __DIR__ . '/../Views/suppliers/new.php';
  }

  public function edit($id)
  {
    $supplier = $this->supplierModel->getSupplierById($id);

    if (!$supplier) {
      $_SESSION['swal_error'] = true;
      $_SESSION['swal_message'] = 'Supplier not found';
      header('Location: /inventory/public/suppliers');
      exit();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      try {
        $supplierData = [
          'name' => trim($_POST['name']),
          'email' => trim($_POST['email']),
          'phone' => trim($_POST['phone'] ?? ''),
          'status' => $_POST['status'] ?? 'active'
        ];

        $result = $this->supplierModel->updateSupplier($id, $supplierData);

        if ($result['success']) {
          ActivityLogger::log('supplier', $_POST['name'], 'updated');
          ActivityLogger::broadcastDashboardUpdate();
          $_SESSION['swal_success'] = true;
          $_SESSION['swal_message'] = 'Supplier updated successfully';
          header('Location: /inventory/public/suppliers');
        } else {
          throw new Exception($result['message']);
        }
      } catch (Exception $e) {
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
    try {
      $supplier = $this->supplierModel->getSupplierById($id);
      $result = $this->supplierModel->deleteSupplier($id);
      if ($result['success']) {
        ActivityLogger::log('supplier', $supplier['name'], 'deleted');
        ActivityLogger::broadcastDashboardUpdate();
        echo json_encode(['success' => true, 'message' => $result['message']]);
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
    try {
      $data = json_decode(file_get_contents('php://input'), true);
      $ids = $data['ids'] ?? [];

      if (empty($ids)) {
        throw new Exception('No suppliers selected');
      }

      $result = $this->supplierModel->bulkDelete($ids);

      if ($result['success']) {
        foreach ($result['suppliers'] as $supplier) {
          ActivityLogger::log('supplier', $supplier['name'], 'deleted');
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
    try {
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

      // Get filtered count
      $filtered_count = $this->supplierModel->countSearchResults($search);

      // Calculate total pages
      $total_pages = ceil($filtered_count / $per_page);

      // Create pagination params
      $paginationParams = [
        'per_page' => $per_page
      ];

      // Add search parameter to pagination links if present
      if (!empty($search)) {
        $paginationParams['q'] = $search;
      }

      // Add sort parameters to pagination links if present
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

      // Get suppliers for current page
      $suppliers = $this->supplierModel->searchSuppliers(
        $search,
        $per_page,
        ($page - 1) * $per_page,
        $sort_column,
        $sort_direction
      );

      // Return JSON response
      header('Content-Type: application/json');
      echo json_encode([
        'success' => true,
        'suppliers' => $suppliers,
        'total' => $filtered_count,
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
    try {
      $filter = [
        'show_active' => isset($_GET['show_active']) ? $_GET['show_active'] !== '0' : true,
        'show_inactive' => isset($_GET['show_inactive']) ? $_GET['show_inactive'] !== '0' : true
      ];

      $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
      $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 16;

      // Get total count
      $total_suppliers = $this->supplierModel->count();

      // Get filtered count
      $filtered_count = $this->supplierModel->getFilteredCount($filter);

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
}
