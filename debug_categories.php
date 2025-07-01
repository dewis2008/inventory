<?php
// Debug script to help understand category image issues
require_once 'config/database.php';

try {
  $conn = getConnection();

  echo "<h2>Category Debug Information</h2>";

  // Get all categories with their images
  $stmt = $conn->prepare('SELECT id, name, image, status, created_at FROM categories ORDER BY created_at DESC');
  $stmt->execute();
  $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

  echo "<h3>Categories in Database:</h3>";
  echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
  echo "<tr><th>ID</th><th>Name</th><th>Image Path</th><th>Status</th><th>Created</th><th>Image Preview</th></tr>";

  foreach ($categories as $cat) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($cat['id']) . "</td>";
    echo "<td>" . htmlspecialchars($cat['name']) . "</td>";
    echo "<td>" . htmlspecialchars($cat['image'] ?: 'No image') . "</td>";
    echo "<td>" . htmlspecialchars($cat['status']) . "</td>";
    echo "<td>" . htmlspecialchars($cat['created_at']) . "</td>";
    echo "<td>";

    if ($cat['image']) {
      $imagePath = 'public/' . $cat['image'];
      if (file_exists($imagePath)) {
        echo "<img src='" . htmlspecialchars($cat['image']) . "' style='width: 100px; height: 100px; object-fit: cover;'>";
        echo "<br><small>File exists: YES</small>";
      } else {
        echo "<small>File exists: NO</small>";
        echo "<br><small>Expected path: " . htmlspecialchars($imagePath) . "</small>";
      }
    } else {
      echo "<img src='https://placehold.co/100x100' style='width: 100px; height: 100px;'>";
      echo "<br><small>Using placeholder</small>";
    }

    echo "</td>";
    echo "</tr>";
  }
  echo "</table>";

  // Check upload directory
  echo "<h3>Upload Directory Contents:</h3>";
  $uploadDir = 'public/uploads/categories/';
  if (is_dir($uploadDir)) {
    $files = scandir($uploadDir);
    $files = array_filter($files, function ($file) {
      return !in_array($file, ['.', '..']);
    });

    if (empty($files)) {
      echo "<p>No files found in upload directory.</p>";
    } else {
      echo "<ul>";
      foreach ($files as $file) {
        $filePath = $uploadDir . $file;
        $fileSize = filesize($filePath);
        $fileTime = date('Y-m-d H:i:s', filemtime($filePath));
        echo "<li>";
        echo "<strong>" . htmlspecialchars($file) . "</strong> ";
        echo "(" . number_format($fileSize / 1024, 2) . " KB, modified: $fileTime)";
        echo "<br><img src='uploads/categories/" . htmlspecialchars($file) . "' style='width: 100px; height: 100px; object-fit: cover; margin: 5px 0;'>";
        echo "</li>";
      }
      echo "</ul>";
    }
  } else {
    echo "<p>Upload directory does not exist: $uploadDir</p>";
  }

  // Check for orphaned files (files not referenced in database)
  echo "<h3>File Analysis:</h3>";
  $dbImages = array_filter(array_column($categories, 'image'));
  $dbImageFiles = array_map(function ($path) {
    return basename($path);
  }, $dbImages);

  $actualFiles = array_filter(scandir($uploadDir ?: 'public/uploads/categories/'), function ($file) {
    return !in_array($file, ['.', '..']);
  });

  $orphanedFiles = array_diff($actualFiles, $dbImageFiles);
  $missingFiles = array_diff($dbImageFiles, $actualFiles);

  if (!empty($orphanedFiles)) {
    echo "<h4>Orphaned Files (in directory but not in database):</h4>";
    echo "<ul>";
    foreach ($orphanedFiles as $file) {
      echo "<li>" . htmlspecialchars($file) . "</li>";
    }
    echo "</ul>";
  }

  if (!empty($missingFiles)) {
    echo "<h4>Missing Files (in database but not in directory):</h4>";
    echo "<ul>";
    foreach ($missingFiles as $file) {
      echo "<li>" . htmlspecialchars($file) . "</li>";
    }
    echo "</ul>";
  }

  if (empty($orphanedFiles) && empty($missingFiles)) {
    echo "<p><strong>All files are properly synchronized!</strong></p>";
  }
} catch (Exception $e) {
  echo "<div style='color: red;'><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</div>";
}
?>

<style>
  body {
    font-family: Arial, sans-serif;
    margin: 20px;
  }

  table {
    margin: 10px 0;
  }

  th,
  td {
    padding: 8px;
    text-align: left;
  }

  th {
    background-color: #f2f2f2;
  }

  img {
    border: 1px solid #ddd;
  }
</style>