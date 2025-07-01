<?php
require_once 'vendor/autoload.php';
require_once 'config/database.php';

// Test script to reproduce the category duplication issue
try {
  $conn = getConnection();

  echo "<h2>Category Duplication Issue Test</h2>";
  echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .test { border: 1px solid #007bff; margin: 10px 0; padding: 15px; background: #f8f9fa; }
    .error { color: red; }
    .success { color: green; }
    .warning { color: orange; }
    table { border-collapse: collapse; width: 100%; margin: 10px 0; }
    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    th { background-color: #f2f2f2; }
  </style>";

  // Step 1: Show current state
  echo "<div class='test'>";
  echo "<h3>Step 1: Current Categories</h3>";

  $stmt = $conn->prepare("SELECT id, name, description, status FROM categories ORDER BY id DESC");
  $stmt->execute();
  $currentCategories = $stmt->fetchAll(PDO::FETCH_ASSOC);

  echo "<table>";
  echo "<tr><th>ID</th><th>Name</th><th>Description</th><th>Status</th></tr>";
  foreach ($currentCategories as $cat) {
    echo "<tr>";
    echo "<td>" . $cat['id'] . "</td>";
    echo "<td><strong>" . htmlspecialchars($cat['name']) . "</strong></td>";
    echo "<td>" . htmlspecialchars($cat['description'] ?? '') . "</td>";
    echo "<td>" . $cat['status'] . "</td>";
    echo "</tr>";
  }
  echo "</table>";
  echo "<p>Total categories: " . count($currentCategories) . "</p>";
  echo "</div>";

  // Step 2: Test the controller's searchAjax method
  echo "<div class='test'>";
  echo "<h3>Step 2: Test AJAX Search Method</h3>";

  // Simulate what the AJAX search would return
  $_GET['q'] = '';
  $_GET['page'] = '1';
  $_GET['per_page'] = '16';
  $_GET['show_active'] = '1';
  $_GET['show_inactive'] = '1';

  // Import the controller classes
  require_once 'app/Models/Category.php';
  require_once 'app/Controllers/CategoryController.php';
  require_once 'app/Helpers/FilteredPagination.php';

  $categoryModel = new \App\Models\Category($conn);

  // Test getAllCategories method
  $categories = $categoryModel->getAllCategories(16, 0, [
    'show_active' => true,
    'show_inactive' => true
  ], '', null);

  echo "<p>Categories returned by getAllCategories method:</p>";
  echo "<table>";
  echo "<tr><th>ID</th><th>Name</th><th>Description</th><th>Status</th></tr>";
  foreach ($categories as $cat) {
    echo "<tr>";
    echo "<td>" . $cat['id'] . "</td>";
    echo "<td><strong>" . htmlspecialchars($cat['name']) . "</strong></td>";
    echo "<td>" . htmlspecialchars($cat['description'] ?? '') . "</td>";
    echo "<td>" . $cat['status'] . "</td>";
    echo "</tr>";
  }
  echo "</table>";
  echo "<p>Categories from model: " . count($categories) . "</p>";

  // Check for duplicates in the returned data
  $ids = array_column($categories, 'id');
  $uniqueIds = array_unique($ids);
  if (count($ids) !== count($uniqueIds)) {
    echo "<p class='error'>❌ DUPLICATE IDs FOUND IN MODEL RESPONSE!</p>";
    $duplicates = array_diff_assoc($ids, $uniqueIds);
    echo "<p>Duplicate IDs: " . implode(', ', $duplicates) . "</p>";
  } else {
    echo "<p class='success'>✅ No duplicate IDs in model response</p>";
  }

  echo "</div>";

  // Step 3: Test what happens when we simulate deletion
  echo "<div class='test'>";
  echo "<h3>Step 3: Simulate Category Deletion Process</h3>";

  if (!empty($currentCategories)) {
    $lastCategory = $currentCategories[0]; // Get the category with highest ID
    echo "<p>Simulating deletion of category ID: " . $lastCategory['id'] . " ('" . htmlspecialchars($lastCategory['name']) . "')</p>";

    // Check what would happen after deletion
    echo "<p>Categories that would remain after deletion:</p>";
    $remainingCategories = array_filter($currentCategories, function ($cat) use ($lastCategory) {
      return $cat['id'] != $lastCategory['id'];
    });

    echo "<table>";
    echo "<tr><th>ID</th><th>Name</th><th>Description</th><th>Status</th></tr>";
    foreach ($remainingCategories as $cat) {
      echo "<tr>";
      echo "<td>" . $cat['id'] . "</td>";
      echo "<td><strong>" . htmlspecialchars($cat['name']) . "</strong></td>";
      echo "<td>" . htmlspecialchars($cat['description'] ?? '') . "</td>";
      echo "<td>" . $cat['status'] . "</td>";
      echo "</tr>";
    }
    echo "</table>";
    echo "<p>Remaining categories: " . count($remainingCategories) . "</p>";
  }

  echo "</div>";

  // Step 4: Test JSON response format
  echo "<div class='test'>";
  echo "<h3>Step 4: Test JSON Response Format</h3>";

  // Simulate the exact format that would be returned by searchAjax
  $simulatedResponse = [
    'success' => true,
    'categories' => $categories,
    'total' => count($categories),
    'pagination' => '<span class="pagination-info">All items shown</span>',
    'sort' => null,
    'timestamp' => time()
  ];

  echo "<p>Simulated JSON response structure:</p>";
  echo "<pre>" . htmlspecialchars(json_encode($simulatedResponse, JSON_PRETTY_PRINT)) . "</pre>";

  // Check if JSON encoding/decoding changes anything
  $encoded = json_encode($simulatedResponse);
  $decoded = json_decode($encoded, true);

  if ($simulatedResponse === $decoded) {
    echo "<p class='success'>✅ JSON encoding/decoding preserves data integrity</p>";
  } else {
    echo "<p class='error'>❌ JSON encoding/decoding changes data!</p>";
    echo "<p>Original categories count: " . count($simulatedResponse['categories']) . "</p>";
    echo "<p>Decoded categories count: " . count($decoded['categories']) . "</p>";
  }

  echo "</div>";

  // Step 5: Check for potential timing/caching issues
  echo "<div class='test'>";
  echo "<h3>Step 5: Browser Cache and Timing Test</h3>";

  echo "<p>Current timestamp: " . time() . "</p>";
  echo "<p>Current microtime: " . microtime(true) . "</p>";

  // Generate multiple timestamps to simulate rapid requests
  $timestamps = [];
  for ($i = 0; $i < 5; $i++) {
    $timestamps[] = time();
    usleep(100000); // 0.1 second delay
  }

  echo "<p>Multiple timestamps (simulating rapid requests):</p>";
  echo "<ul>";
  foreach ($timestamps as $ts) {
    echo "<li>" . $ts . "</li>";
  }
  echo "</ul>";

  $uniqueTimestamps = array_unique($timestamps);
  if (count($timestamps) === count($uniqueTimestamps)) {
    echo "<p class='success'>✅ All timestamps are unique</p>";
  } else {
    echo "<p class='warning'>⚠️ Some timestamps are identical (potential caching issue)</p>";
  }

  echo "</div>";
} catch (Exception $e) {
  echo "<div class='error'><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</div>";
  echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}
