<?php
// Quick test to verify current database state
require_once 'vendor/autoload.php';
require_once 'config/database.php';

header('Content-Type: application/json');

try {
  $conn = getConnection();

  $stmt = $conn->prepare("SELECT id, name FROM categories ORDER BY id ASC");
  $stmt->execute();
  $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

  echo json_encode([
    'success' => true,
    'count' => count($categories),
    'categories' => $categories,
    'message' => 'Current database state'
  ]);
} catch (Exception $e) {
  echo json_encode([
    'success' => false,
    'message' => $e->getMessage()
  ]);
}
