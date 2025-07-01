<?php
require_once 'vendor/autoload.php';
require_once 'config/database.php';

try {
  $conn = getConnection();

  echo "<h2>Current Categories Analysis</h2>";

  // Check for duplicate names
  $stmt = $conn->prepare("
        SELECT name, COUNT(*) as count, GROUP_CONCAT(id ORDER BY id) as ids, 
               GROUP_CONCAT(created_at ORDER BY id) as created_dates
        FROM categories 
        GROUP BY name 
        HAVING COUNT(*) > 1
        ORDER BY name
    ");
  $stmt->execute();
  $duplicates = $stmt->fetchAll(PDO::FETCH_ASSOC);

  if (empty($duplicates)) {
    echo "<p style='color: green;'>✅ No duplicate category names found!</p>";
  } else {
    echo "<p style='color: red;'>⚠️ Found " . count($duplicates) . " duplicate category names:</p>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Name</th><th>Count</th><th>IDs</th><th>Created Dates</th><th>Action</th></tr>";

    foreach ($duplicates as $dup) {
      echo "<tr>";
      echo "<td>" . htmlspecialchars($dup['name']) . "</td>";
      echo "<td>" . $dup['count'] . "</td>";
      echo "<td>" . htmlspecialchars($dup['ids']) . "</td>";
      echo "<td>" . htmlspecialchars($dup['created_dates']) . "</td>";
      echo "<td>";

      // Auto-fix duplicates (keep the oldest, remove the rest)
      $ids = explode(',', $dup['ids']);
      $keepId = min($ids); // Keep the smallest ID (oldest)
      $deleteIds = array_filter($ids, function ($id) use ($keepId) {
        return $id != $keepId;
      });

      if (!empty($deleteIds)) {
        // Delete duplicates
        $placeholders = str_repeat('?,', count($deleteIds) - 1) . '?';
        $deleteStmt = $conn->prepare("DELETE FROM categories WHERE id IN ($placeholders)");
        foreach ($deleteIds as $index => $id) {
          $deleteStmt->bindValue($index + 1, $id, PDO::PARAM_INT);
        }
        $deleteStmt->execute();

        echo "Removed duplicates (kept ID: $keepId, removed: " . implode(', ', $deleteIds) . ")";
      }

      echo "</td>";
      echo "</tr>";
    }
    echo "</table>";
  }

  // Show current categories
  echo "<h3>Current Categories (after cleanup)</h3>";
  $stmt = $conn->prepare("SELECT id, name, description, status, created_at FROM categories ORDER BY name ASC");
  $stmt->execute();
  $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

  echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
  echo "<tr><th>ID</th><th>Name</th><th>Description</th><th>Status</th><th>Created</th></tr>";

  foreach ($categories as $cat) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($cat['id']) . "</td>";
    echo "<td>" . htmlspecialchars($cat['name']) . "</td>";
    echo "<td>" . htmlspecialchars(substr($cat['description'] ?? '', 0, 50)) . (strlen($cat['description'] ?? '') > 50 ? '...' : '') . "</td>";
    echo "<td>";
    if ($cat['status'] === 'active') {
      echo "<span style='color: green;'>Active</span>";
    } else {
      echo "<span style='color: orange;'>Inactive</span>";
    }
    echo "</td>";
    echo "<td>" . htmlspecialchars($cat['created_at'] ?? 'N/A') . "</td>";
    echo "</tr>";
  }
  echo "</table>";

  echo "<p><strong>Total categories:</strong> " . count($categories) . "</p>";

  // Verify unique constraint exists
  echo "<h3>Database Constraints Check</h3>";
  $stmt = $conn->prepare("SHOW INDEX FROM categories WHERE Key_name = 'unique_name'");
  $stmt->execute();
  $uniqueIndex = $stmt->fetch(PDO::FETCH_ASSOC);

  if ($uniqueIndex) {
    echo "<p style='color: green;'>✅ Unique constraint on 'name' column exists</p>";
  } else {
    echo "<p style='color: red;'>❌ Unique constraint missing - adding it now...</p>";
    try {
      $conn->exec("ALTER TABLE categories ADD UNIQUE KEY unique_name (name)");
      echo "<p style='color: green;'>✅ Unique constraint added successfully</p>";
    } catch (Exception $e) {
      echo "<p style='color: red;'>❌ Failed to add unique constraint: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
  }
} catch (Exception $e) {
  echo "<div style='color: red;'><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</div>";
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
</style>