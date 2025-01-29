<?php
require_once __DIR__ . '/config/database.php';

function getAllStockMovements($limit = null, $offset = null)
{
  global $conn;

  $sql = "SELECT sm.*, p.name as product_name 
          FROM stock_movements sm
          JOIN products p ON sm.product_id = p.id
          ORDER BY sm.created_at DESC";

  if ($limit !== null && $offset !== null) {
    $sql .= " LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $limit, $offset);
  } else {
    $stmt = $conn->prepare($sql);
  }

  $stmt->execute();
  return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function searchStockMovements($search, $limit = null, $offset = null)
{
  global $conn;

  $sql = "SELECT sm.*, p.name as product_name 
          FROM stock_movements sm
          JOIN products p ON sm.product_id = p.id
          WHERE p.name LIKE ? OR sm.reference LIKE ? OR sm.notes LIKE ?
          ORDER BY sm.created_at DESC";

  if ($limit !== null && $offset !== null) {
    $sql .= " LIMIT ? OFFSET ?";
  }

  $stmt = $conn->prepare($sql);
  $searchTerm = "%{$search}%";

  if ($limit !== null) {
    $stmt->bind_param("sssii", $searchTerm, $searchTerm, $searchTerm, $limit, $offset);
  } else {
    $stmt->bind_param("sss", $searchTerm, $searchTerm, $searchTerm);
  }

  $stmt->execute();
  return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function createStockMovement($product_id, $quantity, $type, $reference = null, $notes = null)
{
  global $conn;

  $sql = "INSERT INTO stock_movements (product_id, quantity, type, reference, notes) 
          VALUES (?, ?, ?, ?, ?)";

  $stmt = $conn->prepare($sql);
  $stmt->bind_param("iisss", $product_id, $quantity, $type, $reference, $notes);

  if ($stmt->execute()) {
    // Update product stock
    updateProductStock($product_id, $quantity, $type);
    return true;
  }
  return false;
}

function updateProductStock($product_id, $quantity, $type)
{
  global $conn;

  $sql = "UPDATE products 
          SET stock = stock " . ($type === 'in' ? '+' : '-') . " ? 
          WHERE id = ?";

  $stmt = $conn->prepare($sql);
  $stmt->bind_param("ii", $quantity, $product_id);
  return $stmt->execute();
}


function getProductStock($product_id)
{
  global $conn;

  $sql = "SELECT stock FROM products WHERE id = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("i", $product_id);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($row = $result->fetch_assoc()) {
    return $row['stock'];
  }
  return 0;
}

function getAllProducts()
{
  global $conn;

  $sql = "SELECT id, name, stock FROM products ORDER BY name";
  $result = $conn->query($sql);
  return $result->fetch_all(MYSQLI_ASSOC);
}
