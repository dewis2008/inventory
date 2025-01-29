<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once '/../includes/category_management.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Initialize CategoryManager
  $categoryManager = new CategoryManager($conn);

  // Get form data
  $name = $_POST['name'] ?? '';
  $description = $_POST['description'] ?? '';
  $status = $_POST['status'] ?? 'active';

  // Handle image upload
  $image = isset($_FILES['image']) ? $_FILES['image'] : null;

  // Add category using CategoryManager
  $result = $categoryManager->addCategory(
    $name,
    $description,
    $image,
    $status
  );

  if ($result['success']) {
    $_SESSION['swal_success'] = true;
    $_SESSION['swal_message'] = 'Category created successfully';
  } else {
    $_SESSION['swal_error'] = true;
    $_SESSION['swal_message'] = 'Failed to create category: ' . $result['message'];
  }

  // Redirect back to categories page
  header('Location: ../categories.php');
  exit();
} else {
  echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
