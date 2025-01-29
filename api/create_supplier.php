<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once '/../includes/supplier_management.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: ../suppliers.php');
  exit();
}

try {
  // Initialize SupplierManager
  $supplierManager = new SupplierManager($conn);

  // Validate required fields
  if (empty($_POST['name']) || empty($_POST['email'])) {
    throw new Exception('Name and email are required');
  }

  // Validate email format
  if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
    throw new Exception('Invalid email format');
  }

  // Prepare supplier data
  $supplierData = [
    'name' => trim($_POST['name']),
    'email' => trim($_POST['email']),
    'phone' => trim($_POST['phone'] ?? ''),
    'status' => $_POST['status'] ?? 'active',
    'logo' => null
  ];

  // Let SupplierManager handle the logo upload
  if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
    $result = $supplierManager->createSupplier($supplierData, $_FILES['logo']);
  } else {
    $result = $supplierManager->createSupplier($supplierData);
  }

  if ($result['success']) {
    $_SESSION['toast_message'] = 'Supplier created successfully';
    $_SESSION['toast_type'] = 'success';
    header('Location: ../suppliers.php');
  } else {
    throw new Exception($result['message']);
  }
} catch (Exception $e) {
  $_SESSION['toast_message'] = $e->getMessage();
  $_SESSION['toast_type'] = 'error';
  header('Location: ../new-supplier.php');
}
exit();
