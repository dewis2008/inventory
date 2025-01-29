<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once '/../includes/category_management.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Initialize CategoryManager
  $categoryManager = new CategoryManager($conn);

  // Get form data
  $category_id = intval($_POST['category_id']);
  $name = $_POST['name'];
  $description = $_POST['description'];
  $status = $_POST['status'] ?? 'active';

  // Handle image upload
  $new_image = isset($_FILES['image']) ? $_FILES['image'] : null;

  // Update category using CategoryManager
  $result = $categoryManager->updateCategory(
    $category_id,
    $name,
    $description,
    $new_image,
    $status
  );

  if ($result['success']) {
    $_SESSION['swal_success'] = true;
    $_SESSION['swal_message'] = 'Category updated successfully';
  } else {
    $_SESSION['swal_error'] = true;
    $_SESSION['swal_message'] = 'Failed to update category: ' . $result['message'];
  }

  header("Location: ../categories.php");
  exit();
}
