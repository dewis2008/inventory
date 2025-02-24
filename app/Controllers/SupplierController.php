<?php

namespace App\Controllers;

use App\Models\Supplier;
use App\Helpers\Pagination;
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
    $search = $_GET['search'] ?? '';
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 16; // Add this line

    // Get total count for pagination
    $total_suppliers = $search ?
      count($this->supplierModel->searchSuppliers($search)) :
      count($this->supplierModel->getAllSuppliers());

    // Initialize pagination with per_page parameter
    $pagination = new Pagination($total_suppliers, $per_page); // Pass per_page

    // Get suppliers with pagination
    $suppliers = $search ?
      $this->supplierModel->searchSuppliers($search, $pagination->getLimit(), $pagination->getOffset()) :
      $this->supplierModel->getAllSuppliers($pagination->getLimit(), $pagination->getOffset());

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

  public function searchAjax()
  {
    try {
      $search = $_GET['q'] ?? '';
      $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
      $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 16; // Add this line

      // Get total count for pagination
      $total_suppliers = count($this->supplierModel->searchSuppliers($search));

      // Initialize pagination with per_page parameter
      $pagination = new Pagination($total_suppliers, $per_page); // Pass per_page

      // Get suppliers with pagination
      $suppliers = $this->supplierModel->searchSuppliers(
        $search,
        $pagination->getLimit(),
        $pagination->getOffset()
      );

      echo json_encode([
        'success' => true,
        'suppliers' => $suppliers,
        'pagination' => $pagination->render()
      ]);
    } catch (Exception $e) {
      http_response_code(400);
      echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
  }
}
