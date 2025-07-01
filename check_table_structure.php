<?php
require_once 'config/database.php';

try {
  $conn = getConnection();

  echo "<h2>Categories Table Structure</h2>";

  $stmt = $conn->prepare("DESCRIBE categories");
  $stmt->execute();
  $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

  echo "<table border='1' style='border-collapse: collapse;'>";
  echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";

  foreach ($columns as $column) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
    echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
    echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
    echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
    echo "<td>" . htmlspecialchars($column['Default'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars($column['Extra'] ?? '') . "</td>";
    echo "</tr>";
  }
  echo "</table>";

  echo "<h3>Table Indexes</h3>";
  $stmt = $conn->prepare("SHOW INDEX FROM categories");
  $stmt->execute();
  $indexes = $stmt->fetchAll(PDO::FETCH_ASSOC);

  echo "<table border='1' style='border-collapse: collapse;'>";
  echo "<tr><th>Key Name</th><th>Column</th><th>Unique</th><th>Type</th></tr>";

  foreach ($indexes as $index) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($index['Key_name']) . "</td>";
    echo "<td>" . htmlspecialchars($index['Column_name']) . "</td>";
    echo "<td>" . ($index['Non_unique'] == 0 ? 'YES' : 'NO') . "</td>";
    echo "<td>" . htmlspecialchars($index['Index_type']) . "</td>";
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
</style>