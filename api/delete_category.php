<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once '/../includes/category_management.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Initialize CategoryManager
  $categoryManager = new CategoryManager($conn);

  $category_id = isset($_POST['category_id']) ? intval($_POST['category_id']) : 0;

  if ($category_id > 0) {
    $result = $categoryManager->deleteCategory($category_id);
    echo json_encode($result);
  } else {
    echo json_encode([
      'success' => false,
      'message' => 'Invalid category ID'
    ]);
  }
  exit();
}

echo json_encode([
  'success' => false,
  'message' => 'Invalid request method'
]);
