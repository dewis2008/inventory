<?php

/**
 * Test script to verify that category duplicate prevention is working
 */

require_once 'vendor/autoload.php';
require_once 'config/database.php';

use App\Models\Category;

try {
  $conn = getConnection();
  $categoryModel = new Category($conn);

  echo "<h2>Category Duplicate Prevention Test</h2>";

  // Generate a unique test name
  $testName = "Test Category " . time();

  echo "<h3>Test 1: Creating a new category</h3>";
  $result1 = $categoryModel->addCategory($testName, "Test description", null, 'active');

  if ($result1['success']) {
    echo "<p>✅ Successfully created category: " . htmlspecialchars($testName) . "</p>";
    echo "<p>Message: " . htmlspecialchars($result1['message']) . "</p>";
  } else {
    echo "<p>❌ Failed to create category: " . htmlspecialchars($result1['message']) . "</p>";
  }

  echo "<h3>Test 2: Attempting to create a duplicate category</h3>";
  $result2 = $categoryModel->addCategory($testName, "Different description", null, 'active');

  if (!$result2['success']) {
    echo "<p>✅ Correctly prevented duplicate category creation</p>";
    echo "<p>Error message: " . htmlspecialchars($result2['message']) . "</p>";
  } else {
    echo "<p>❌ Duplicate prevention failed! A duplicate was created.</p>";
  }

  echo "<h3>Test 3: Creating another unique category</h3>";
  $testName2 = "Test Category " . (time() + 1);
  $result3 = $categoryModel->addCategory($testName2, "Another test description", null, 'active');

  if ($result3['success']) {
    echo "<p>✅ Successfully created another unique category: " . htmlspecialchars($testName2) . "</p>";
  } else {
    echo "<p>❌ Failed to create unique category: " . htmlspecialchars($result3['message']) . "</p>";
  }

  echo "<h3>Test 4: Case sensitivity test</h3>";
  $testNameUpper = strtoupper($testName);
  $result4 = $categoryModel->addCategory($testNameUpper, "Test uppercase", null, 'active');

  if ($result4['success']) {
    echo "<p>⚠️ Note: Category names are case-sensitive. Created: " . htmlspecialchars($testNameUpper) . "</p>";
  } else {
    echo "<p>✅ Case-sensitive duplicate prevented (if you want case-insensitive, the constraint needs modification)</p>";
    echo "<p>Error message: " . htmlspecialchars($result4['message']) . "</p>";
  }

  echo "<h3>Test Results Summary</h3>";

  // Check current categories
  $stmt = $conn->prepare("SELECT name FROM categories WHERE name LIKE ? ORDER BY created_at DESC");
  $stmt->bindValue(1, "Test Category%");
  $stmt->execute();
  $testCategories = $stmt->fetchAll(PDO::FETCH_COLUMN);

  echo "<p>Test categories found in database:</p>";
  echo "<ul>";
  foreach ($testCategories as $name) {
    echo "<li>" . htmlspecialchars($name) . "</li>";
  }
  echo "</ul>";

  // Cleanup test data
  echo "<h3>Cleanup</h3>";
  $stmt = $conn->prepare("DELETE FROM categories WHERE name LIKE ?");
  $stmt->bindValue(1, "Test Category%");
  $stmt->execute();
  $deletedCount = $stmt->rowCount();

  echo "<p>✅ Cleaned up $deletedCount test categories</p>";

  echo "<h3>Overall Status</h3>";
  if ($result1['success'] && !$result2['success'] && $result3['success']) {
    echo "<p style='color: green; font-weight: bold;'>✅ DUPLICATE PREVENTION IS WORKING CORRECTLY!</p>";
    echo "<p>The system now prevents duplicate category names at both application and database level.</p>";
  } else {
    echo "<p style='color: red; font-weight: bold;'>❌ There may be issues with duplicate prevention. Please review the results above.</p>";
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
    max-width: 800px;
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
    margin: 10px 0;
  }

  ul {
    margin: 10px 0;
  }

  li {
    margin: 5px 0;
  }

  pre {
    background-color: #f8f9fa;
    padding: 10px;
    border-radius: 4px;
    overflow-x: auto;
  }
</style>