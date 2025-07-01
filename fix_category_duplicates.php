<?php

/**
 * Script to fix category duplicates and add unique constraint
 * Run this once to prevent future duplicates
 */

require_once 'config/database.php';

try {
  $conn = getConnection();

  echo "<h2>Category Duplicate Fix and Prevention</h2>";

  // Step 1: Find and display duplicates
  echo "<h3>Step 1: Finding duplicate categories</h3>";
  $stmt = $conn->prepare("
        SELECT name, COUNT(*) as count, GROUP_CONCAT(id) as ids 
        FROM categories 
        GROUP BY name 
        HAVING COUNT(*) > 1
    ");
  $stmt->execute();
  $duplicates = $stmt->fetchAll(PDO::FETCH_ASSOC);

  if (empty($duplicates)) {
    echo "<p>✅ No duplicate categories found!</p>";
  } else {
    echo "<p>⚠️ Found " . count($duplicates) . " duplicate category names:</p>";
    echo "<ul>";
    foreach ($duplicates as $dup) {
      echo "<li><strong>" . htmlspecialchars($dup['name']) . "</strong> (appears " . $dup['count'] . " times, IDs: " . htmlspecialchars($dup['ids']) . ")</li>";
    }
    echo "</ul>";

    // Step 2: Remove duplicates (keep the oldest/first one)
    echo "<h3>Step 2: Removing duplicates (keeping oldest entries)</h3>";
    foreach ($duplicates as $dup) {
      $ids = explode(',', $dup['ids']);
      $keepId = min($ids); // Keep the smallest ID (oldest)
      $deleteIds = array_filter($ids, function ($id) use ($keepId) {
        return $id != $keepId;
      });

      if (!empty($deleteIds)) {
        $placeholders = str_repeat('?,', count($deleteIds) - 1) . '?';
        $deleteStmt = $conn->prepare("DELETE FROM categories WHERE id IN ($placeholders)");
        foreach ($deleteIds as $index => $id) {
          $deleteStmt->bindValue($index + 1, $id, PDO::PARAM_INT);
        }
        $deleteStmt->execute();

        echo "<p>✅ Removed duplicate entries for '" . htmlspecialchars($dup['name']) . "' (kept ID: $keepId, removed IDs: " . implode(', ', $deleteIds) . ")</p>";
      }
    }
  }

  // Step 3: Add unique constraint
  echo "<h3>Step 3: Adding unique constraint to prevent future duplicates</h3>";
  try {
    // Check if unique constraint already exists
    $stmt = $conn->prepare("SHOW INDEX FROM categories WHERE Key_name = 'name'");
    $stmt->execute();
    $existingIndex = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existingIndex) {
      echo "<p>✅ Unique constraint on 'name' column already exists!</p>";
    } else {
      // Add unique constraint
      $conn->exec("ALTER TABLE categories ADD UNIQUE KEY unique_name (name)");
      echo "<p>✅ Added unique constraint on 'name' column. Future duplicate category names will be prevented at database level!</p>";
    }
  } catch (Exception $e) {
    echo "<p>❌ Error adding unique constraint: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>This might happen if there are still duplicate names. Please check manually.</p>";
  }

  // Step 4: Final verification
  echo "<h3>Step 4: Final verification</h3>";
  $stmt = $conn->prepare("SELECT COUNT(*) as total_categories FROM categories");
  $stmt->execute();
  $total = $stmt->fetchColumn();

  $stmt = $conn->prepare("SELECT COUNT(DISTINCT name) as unique_names FROM categories");
  $stmt->execute();
  $unique = $stmt->fetchColumn();

  echo "<p>Total categories: $total</p>";
  echo "<p>Unique category names: $unique</p>";

  if ($total == $unique) {
    echo "<p>✅ All category names are now unique!</p>";
  } else {
    echo "<p>⚠️ There are still duplicate names. Manual intervention may be required.</p>";
  }

  echo "<h3>Recent Categories</h3>";
  $stmt = $conn->prepare("SELECT id, name, status, created_at FROM categories ORDER BY created_at DESC LIMIT 10");
  $stmt->execute();
  $recent = $stmt->fetchAll(PDO::FETCH_ASSOC);

  echo "<table border='1' style='border-collapse: collapse;'>";
  echo "<tr><th>ID</th><th>Name</th><th>Status</th><th>Created</th></tr>";
  foreach ($recent as $cat) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($cat['id']) . "</td>";
    echo "<td>" . htmlspecialchars($cat['name']) . "</td>";
    echo "<td>" . htmlspecialchars($cat['status']) . "</td>";
    echo "<td>" . htmlspecialchars($cat['created_at']) . "</td>";
    echo "</tr>";
  }
  echo "</table>";
} catch (Exception $e) {
  echo "<div style='color: red;'><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</div>";
}
?>

<style>
  body {
    font-family: Arial, sans-serif;
    margin: 20px;
    max-width: 1000px;
  }

  table {
    margin: 10px 0;
    width: 100%;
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

  p {
    line-height: 1.5;
  }

  ul {
    margin: 10px 0;
  }

  li {
    margin: 5px 0;
  }
</style>