<?php
require_once 'vendor/autoload.php';
require_once 'config/database.php';

try {
  $conn = getConnection();

  echo "<h2>Database Investigation - Duplicate Categories</h2>";

  // Check all categories with detailed info
  $stmt = $conn->prepare("
        SELECT id, name, description, status, created_at, updated_at 
        FROM categories 
        ORDER BY created_at DESC
    ");
  $stmt->execute();
  $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

  echo "<h3>All Categories in Database</h3>";
  echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
  echo "<tr><th>ID</th><th>Name</th><th>Description</th><th>Status</th><th>Created</th><th>Updated</th></tr>";

  $duplicateNames = [];
  foreach ($categories as $cat) {
    $name = $cat['name'];
    if (!isset($duplicateNames[$name])) {
      $duplicateNames[$name] = [];
    }
    $duplicateNames[$name][] = $cat;

    echo "<tr>";
    echo "<td>" . htmlspecialchars($cat['id']) . "</td>";
    echo "<td><strong>" . htmlspecialchars($cat['name']) . "</strong></td>";
    echo "<td>" . htmlspecialchars(substr($cat['description'] ?? '', 0, 30)) . "</td>";
    echo "<td>" . htmlspecialchars($cat['status']) . "</td>";
    echo "<td>" . htmlspecialchars($cat['created_at'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars($cat['updated_at'] ?? '') . "</td>";
    echo "</tr>";
  }
  echo "</table>";

  echo "<h3>Duplicate Analysis</h3>";
  $hasDuplicates = false;
  foreach ($duplicateNames as $name => $entries) {
    if (count($entries) > 1) {
      $hasDuplicates = true;
      echo "<h4 style='color: red;'>Duplicate: " . htmlspecialchars($name) . " (" . count($entries) . " entries)</h4>";
      echo "<table border='1' style='border-collapse: collapse; margin-bottom: 20px;'>";
      echo "<tr><th>ID</th><th>Created At</th><th>Description</th><th>Action</th></tr>";

      // Sort by ID to see which is oldest
      usort($entries, function ($a, $b) {
        return $a['id'] - $b['id'];
      });

      foreach ($entries as $index => $entry) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($entry['id']) . "</td>";
        echo "<td>" . htmlspecialchars($entry['created_at'] ?? '') . "</td>";
        echo "<td>" . htmlspecialchars($entry['description'] ?? '') . "</td>";
        if ($index === 0) {
          echo "<td style='color: green;'><strong>KEEP (oldest)</strong></td>";
        } else {
          echo "<td style='color: red;'>DELETE</td>";
        }
        echo "</tr>";
      }
      echo "</table>";
    }
  }

  if (!$hasDuplicates) {
    echo "<p style='color: green;'>✅ No duplicates found in database!</p>";
  }

  // Check unique constraint
  echo "<h3>Database Constraint Check</h3>";
  $stmt = $conn->prepare("SHOW CREATE TABLE categories");
  $stmt->execute();
  $createTable = $stmt->fetch(PDO::FETCH_ASSOC);

  if (strpos($createTable['Create Table'], 'UNIQUE') !== false) {
    echo "<p style='color: green;'>✅ UNIQUE constraint exists</p>";
    echo "<pre>" . htmlspecialchars($createTable['Create Table']) . "</pre>";
  } else {
    echo "<p style='color: red;'>❌ No UNIQUE constraint found</p>";
  }

  // If we found duplicates, offer to clean them
  if ($hasDuplicates) {
    echo "<h3>Cleanup Action</h3>";
    echo "<p><strong>Would you like to clean these duplicates automatically?</strong></p>";
    echo "<p>This will keep the oldest entry for each duplicate name and remove the rest.</p>";

    // Perform cleanup
    foreach ($duplicateNames as $name => $entries) {
      if (count($entries) > 1) {
        // Sort by ID to get oldest first
        usort($entries, function ($a, $b) {
          return $a['id'] - $b['id'];
        });

        $keepId = $entries[0]['id'];
        $deleteIds = array_slice(array_column($entries, 'id'), 1);

        if (!empty($deleteIds)) {
          $placeholders = str_repeat('?,', count($deleteIds) - 1) . '?';
          $deleteStmt = $conn->prepare("DELETE FROM categories WHERE id IN ($placeholders)");
          foreach ($deleteIds as $index => $id) {
            $deleteStmt->bindValue($index + 1, $id, PDO::PARAM_INT);
          }
          $deleteStmt->execute();

          echo "<p style='color: green;'>✅ Cleaned duplicates for '" . htmlspecialchars($name) . "' - kept ID $keepId, removed: " . implode(', ', $deleteIds) . "</p>";
        }
      }
    }
  }
} catch (Exception $e) {
  echo "<div style='color: red;'><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</div>";
  echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}
?>

<style>
  body {
    font-family: Arial, sans-serif;
    margin: 20px;
    max-width: 1200px;
  }

  table {
    margin: 10px 0;
  }

  th,
  td {
    padding: 8px;
    text-align: left;
    border: 1px solid #ddd;
  }

  th {
    background-color: #f2f2f2;
  }

  h2 {
    color: #333;
    border-bottom: 2px solid #007bff;
    padding-bottom: 10px;
  }

  h3 {
    color: #555;
    margin-top: 20px;
  }

  pre {
    background-color: #f8f9fa;
    padding: 10px;
    border-radius: 4px;
    overflow-x: auto;
    font-size: 12px;
  }
</style>