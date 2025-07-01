<?php
// Enhanced debugging for category creation issue
require_once 'config/database.php';
require_once 'app/Helpers/ImageUploader.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  echo "<h2>Debug Information:</h2>";

  echo "<h3>POST Data:</h3>";
  echo "<pre>" . print_r($_POST, true) . "</pre>";

  echo "<h3>FILES Data:</h3>";
  echo "<pre>" . print_r($_FILES, true) . "</pre>";

  echo "<h3>Headers:</h3>";
  foreach (getallheaders() as $name => $value) {
    echo "$name: $value<br>";
  }

  // Test ImageUploader
  if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
    echo "<h3>Testing ImageUploader:</h3>";
    try {
      $uploader = new \App\Helpers\ImageUploader('categories');
      $result = $uploader->upload($_FILES['image']);
      echo "<p style='color: green;'>✓ ImageUploader worked! Result: $result</p>";
    } catch (Exception $e) {
      echo "<p style='color: red;'>✗ ImageUploader failed: " . $e->getMessage() . "</p>";
    }
  } else {
    echo "<h3>No image uploaded (error code: " . ($_FILES['image']['error'] ?? 'N/A') . ")</h3>";
  }

  exit;
}
?>
<!DOCTYPE html>
<html>

<head>
  <title>Category Upload Debug</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      margin: 20px;
    }

    .form-group {
      margin-bottom: 15px;
    }

    label {
      display: block;
      margin-bottom: 5px;
      font-weight: bold;
    }

    input,
    textarea,
    select {
      width: 300px;
      padding: 8px;
    }

    button {
      padding: 10px 20px;
      background: #007cba;
      color: white;
      border: none;
      cursor: pointer;
    }
  </style>
</head>

<body>
  <h1>Category Creation Debug Form</h1>
  <form method="POST" enctype="multipart/form-data">
    <div class="form-group">
      <label>Category Name:</label>
      <input type="text" name="name" value="Test Category" required>
    </div>

    <div class="form-group">
      <label>Description:</label>
      <textarea name="description">Test description</textarea>
    </div>

    <div class="form-group">
      <label>Image:</label>
      <input type="file" name="image" accept="image/*">
    </div>

    <div class="form-group">
      <label>Status:</label>
      <select name="status">
        <option value="active">Active</option>
        <option value="inactive">Inactive</option>
      </select>
    </div>

    <button type="submit">Submit Debug Test</button>
  </form>

  <script>
    // Debug form submission
    document.querySelector('form').addEventListener('submit', function(e) {
      const formData = new FormData(this);
      console.log('Form submission data:');
      for (let [key, value] of formData.entries()) {
        console.log(key, value);
      }
    });

    // Debug file selection
    document.querySelector('input[type="file"]').addEventListener('change', function(e) {
      console.log('File selected:', e.target.files[0]);
    });
  </script>
</body>

</html>