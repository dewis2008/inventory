<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once '/../includes/supplier_management.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
  header('Location: ../suppliers.php');
  exit();
}

try {
  // Initialize SupplierManager
  $supplierManager = new SupplierManager($conn);

  // Get supplier data
  $id = intval($_POST['id']);

  // Prepare supplier data
  $supplierData = [
    'name' => trim($_POST['name']),
    'email' => trim($_POST['email']),
    'phone' => trim($_POST['phone'] ?? ''),
    'status' => $_POST['status'] ?? 'active',
    'logo' => null
  ];

  // Handle logo through SupplierManager class
  $result = $supplierManager->updateSupplier($id, $supplierData);

  if ($result['success']) {
    $_SESSION['toast_message'] = 'Supplier updated successfully';
    $_SESSION['toast_type'] = 'success';
  } else {
    throw new Exception($result['message']);
  }
} catch (Exception $e) {
  $_SESSION['toast_message'] = $e->getMessage();
  $_SESSION['toast_type'] = 'error';
}

header('Location: ../suppliers.php');
exit();
