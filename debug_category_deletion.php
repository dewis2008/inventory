<?php
require_once 'vendor/autoload.php';
require_once 'config/database.php';

// This script helps debug category deletion issues
try {
  $conn = getConnection();

  echo "<h2>Category Deletion Debug Tool</h2>";
  echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .category { border: 1px solid #ccc; margin: 10px 0; padding: 10px; }
    .highlight { background-color: yellow; }
    .error { color: red; }
    .success { color: green; }
    table { border-collapse: collapse; width: 100%; }
    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    th { background-color: #f2f2f2; }
  </style>";

  // Get all categories
  $stmt = $conn->prepare("
    SELECT id, name, description, status, created_at, updated_at 
    FROM categories 
    ORDER BY id DESC
  ");
  $stmt->execute();
  $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

  echo "<h3>Current Categories (Total: " . count($categories) . ")</h3>";
  echo "<table>";
  echo "<tr><th>ID</th><th>Name</th><th>Description</th><th>Status</th><th>Created</th><th>Products</th><th>Actions</th></tr>";

  foreach ($categories as $category) {
    // Get product count for this category
    $productStmt = $conn->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
    $productStmt->execute([$category['id']]);
    $productCount = $productStmt->fetchColumn();

    echo "<tr>";
    echo "<td>" . htmlspecialchars($category['id']) . "</td>";
    echo "<td><strong>" . htmlspecialchars($category['name']) . "</strong></td>";
    echo "<td>" . htmlspecialchars(substr($category['description'] ?? '', 0, 50)) . "</td>";
    echo "<td>" . htmlspecialchars($category['status']) . "</td>";
    echo "<td>" . htmlspecialchars($category['created_at']) . "</td>";
    echo "<td>" . $productCount . "</td>";
    echo "<td>";
    if ($productCount == 0) {
      echo "<form method='POST' style='display: inline;'>";
      echo "<input type='hidden' name='delete_category_id' value='" . $category['id'] . "'>";
      echo "<button type='submit' onclick='return confirm(\"Delete category: " . htmlspecialchars($category['name']) . "?\")' style='background: #dc3545; color: white; border: none; padding: 5px 10px; cursor: pointer;'>Delete</button>";
      echo "</form>";
    } else {
      echo "<span style='color: #6c757d;'>Has products</span>";
    }
    echo "</td>";
    echo "</tr>";
  }
  echo "</table>";

  // Handle deletion
  if ($_POST['delete_category_id'] ?? false) {
    $deleteId = (int)$_POST['delete_category_id'];

    echo "<h3>Deleting Category ID: $deleteId</h3>";

    try {
      $conn->beginTransaction();

      // Get category details before deletion
      $stmt = $conn->prepare("SELECT * FROM categories WHERE id = ?");
      $stmt->execute([$deleteId]);
      $categoryToDelete = $stmt->fetch(PDO::FETCH_ASSOC);

      if (!$categoryToDelete) {
        throw new Exception("Category with ID $deleteId not found");
      }

      echo "<p>Found category: <strong>" . htmlspecialchars($categoryToDelete['name']) . "</strong></p>";

      // Check for products
      $stmt = $conn->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
      $stmt->execute([$deleteId]);
      $productCount = $stmt->fetchColumn();

      if ($productCount > 0) {
        throw new Exception("Cannot delete category because it has $productCount products");
      }

      // Delete the category
      $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
      $stmt->execute([$deleteId]);
      $deletedRows = $stmt->rowCount();

      if ($deletedRows > 0) {
        $conn->commit();
        echo "<p class='success'>✅ Successfully deleted category: " . htmlspecialchars($categoryToDelete['name']) . "</p>";
        echo "<p>Rows deleted: $deletedRows</p>";

        // Show remaining categories
        $stmt = $conn->prepare("SELECT id, name FROM categories ORDER BY id DESC");
        $stmt->execute();
        $remaining = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo "<p>Remaining categories:</p>";
        echo "<ul>";
        foreach ($remaining as $cat) {
          echo "<li>ID: " . $cat['id'] . " - " . htmlspecialchars($cat['name']) . "</li>";
        }
        echo "</ul>";

        // Refresh the page to show updated list
        echo "<script>setTimeout(() => window.location.reload(), 2000);</script>";
      } else {
        $conn->rollback();
        echo "<p class='error'>❌ No rows were deleted</p>";
      }
    } catch (Exception $e) {
      $conn->rollback();
      echo "<p class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
  }

  // Check database constraints
  echo "<h3>Database Table Structure</h3>";
  $stmt = $conn->prepare("SHOW CREATE TABLE categories");
  $stmt->execute();
  $createTable = $stmt->fetch(PDO::FETCH_ASSOC);
  echo "<pre>" . htmlspecialchars($createTable['Create Table']) . "</pre>";

  // Show AUTO_INCREMENT info
  $stmt = $conn->prepare("SHOW TABLE STATUS LIKE 'categories'");
  $stmt->execute();
  $status = $stmt->fetch(PDO::FETCH_ASSOC);
  echo "<h3>Table Status</h3>";
  echo "<p>Auto Increment: " . $status['Auto_increment'] . "</p>";
  echo "<p>Rows: " . $status['Rows'] . "</p>";
} catch (Exception $e) {
  echo "<div class='error'><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</div>";
  echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}
