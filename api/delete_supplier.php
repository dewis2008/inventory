<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once '/../includes/supplier_management.php';

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
  http_response_code(405);
  exit('Method not allowed');
}

$id = $_GET['id'] ?? null;
if (!$id) {
  http_response_code(400);
  exit('Invalid supplier ID');
}

try {
  // Initialize SupplierManager
  $supplierManager = new SupplierManager($conn);

  // Attempt to delete the supplier
  $result = $supplierManager->deleteSupplier($id);

  if ($result['success']) {
    http_response_code(200);
    echo json_encode(['success' => true]);
  } else {
    throw new Exception($result['message']);
  }
} catch (Exception $e) {
  http_response_code(400);
  echo json_encode(['error' => $e->getMessage()]);
}
