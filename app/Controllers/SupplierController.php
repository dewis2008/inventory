<?php

namespace App\Controllers;

use App\Models\Supplier;
use App\Helpers\Pagination;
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
    $limit = 16;

    // Get total count for pagination
    $total_suppliers = $search ?
      count($this->supplierModel->searchSuppliers($search)) :
      count($this->supplierModel->getAllSuppliers());

    // Initialize pagination
    $pagination = new Pagination($total_suppliers, $limit);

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
        'status' => $_POST['status'] ?? 'active'
      ];

      $result = $this->supplierModel->createSupplier($supplierData, $_FILES['logo'] ?? null);

      if ($result['success']) {
        $_SESSION['success'] = 'Supplier created successfully';
        header('Location: /suppliers');
      } else {
        $_SESSION['error'] = $result['message'];
        header('Location: /suppliers/new');
      }
      exit();
    }

    require_once __DIR__ . '/../Views/suppliers/new.php';
  }

  public function edit($id)
  {
    $supplier = $this->supplierModel->getSupplierById($id);

    if (!$supplier) {
      $_SESSION['error'] = 'Supplier not found';
      header('Location: /suppliers');
      exit();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $supplierData = [
        'name' => trim($_POST['name']),
        'email' => trim($_POST['email']),
        'phone' => trim($_POST['phone'] ?? ''),
        'status' => $_POST['status'] ?? 'active'
      ];

      $result = $this->supplierModel->updateSupplier($id, $supplierData);

      if ($result['success']) {
        $_SESSION['success'] = 'Supplier updated successfully';
        header('Location: /suppliers');
      } else {
        $_SESSION['error'] = $result['message'];
        header("Location: /suppliers/edit/$id");
      }
      exit();
    }

    require_once __DIR__ . '/../Views/suppliers/edit.php';
  }

  public function delete($id)
  {
    try {
      $result = $this->supplierModel->deleteSupplier($id);
      echo json_encode(['success' => true]);
    } catch (Exception $e) {
      http_response_code(400);
      echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
  }
}
