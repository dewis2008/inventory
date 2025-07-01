<?php

/**
 * Debug script to see what data is being sent to the categories page
 */

// Start output buffering to capture the categories page output
ob_start();

// Include the categories controller to see what data it's generating
require_once 'vendor/autoload.php';
require_once 'config/database.php';

use App\Controllers\CategoryController;

$conn = getConnection();
$controller = new CategoryController($conn);

// Simulate the request
$_GET = array(); // Clear any existing GET parameters
$_SERVER['REQUEST_METHOD'] = 'GET';

// Call the index method (this will set variables that the view uses)
$controller->index();

// Get the captured output
$output = ob_get_clean();

echo "<h2>Debug: Categories Controller Data</h2>";

// The index method will have set these variables for the view:
// $categories, $pagination, $search, $filter, $per_page, etc.

// Let's check what categories were loaded
if (isset($categories)) {
  echo "<h3>Categories Data Loaded by Controller:</h3>";
  echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
  echo "<tr><th>ID</th><th>Name</th><th>Description</th><th>Status</th><th>Product Count</th></tr>";

  foreach ($categories as $category) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($category['id']) . "</td>";
    echo "<td><strong>" . htmlspecialchars($category['name']) . "</strong></td>";
    echo "<td>" . htmlspecialchars(substr($category['description'] ?? '', 0, 30)) . "</td>";
    echo "<td>" . htmlspecialchars($category['status'] ?? 'active') . "</td>";
    echo "<td>" . htmlspecialchars($category['product_count'] ?? '0') . "</td>";
    echo "</tr>";
  }
  echo "</table>";

  // Check for duplicates
  $names = array_column($categories, 'name');
  $duplicateNames = array_count_values($names);
  $duplicates = array_filter($duplicateNames, function ($count) {
    return $count > 1;
  });

  if (!empty($duplicates)) {
    echo "<h3 style='color: red;'>🚨 DUPLICATES FOUND IN CONTROLLER DATA:</h3>";
    foreach ($duplicates as $name => $count) {
      echo "<p style='color: red;'><strong>" . htmlspecialchars($name) . "</strong> appears $count times</p>";
    }
  } else {
    echo "<h3 style='color: green;'>✅ No duplicates in controller data</h3>";
  }

  echo "<p><strong>Total categories loaded by controller:</strong> " . count($categories) . "</p>";
} else {
  echo "<p style='color: red;'>❌ No categories variable found</p>";
}

// Check filter and pagination info
if (isset($filter)) {
  echo "<h3>Filter Settings:</h3>";
  echo "<pre>" . print_r($filter, true) . "</pre>";
}

if (isset($pagination)) {
  echo "<h3>Pagination Info:</h3>";
  echo "<p>Current page data available</p>";
}

if (isset($search)) {
  echo "<h3>Search Term:</h3>";
  echo "<p>" . htmlspecialchars($search) . "</p>";
}

if (isset($per_page)) {
  echo "<h3>Per Page:</h3>";
  echo "<p>" . htmlspecialchars($per_page) . "</p>";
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
  }
</style>