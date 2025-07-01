<?php
// Simple test script to check if file uploads work
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  echo "<h2>POST Data:</h2>";
  echo "<pre>" . print_r($_POST, true) . "</pre>";

  echo "<h2>FILES Data:</h2>";
  echo "<pre>" . print_r($_FILES, true) . "</pre>";

  if (isset($_FILES['test_image'])) {
    $file = $_FILES['test_image'];
    echo "<h2>File Upload Test:</h2>";
    echo "Name: " . $file['name'] . "<br>";
    echo "Type: " . $file['type'] . "<br>";
    echo "Size: " . $file['size'] . "<br>";
    echo "Error: " . $file['error'] . "<br>";
    echo "Tmp Name: " . $file['tmp_name'] . "<br>";

    if ($file['error'] === 0) {
      echo "<p style='color: green;'>✓ File upload successful!</p>";
    } else {
      echo "<p style='color: red;'>✗ File upload error: " . $file['error'] . "</p>";
    }
  }
}
?>

<!DOCTYPE html>
<html>

<head>
  <title>File Upload Test</title>
</head>

<body>
  <h1>File Upload Test</h1>
  <form method="POST" enctype="multipart/form-data">
    <div>
      <label>Test Image:</label>
      <input type="file" name="test_image" accept="image/*">
    </div>
    <div>
      <input type="submit" value="Test Upload">
    </div>
  </form>
</body>

</html>