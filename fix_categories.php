<?php
// Fix existing categories script
require_once 'config/database.php';

echo "<h2>Category Image Fix Script</h2>";

try {
  $conn = getConnection();

  // Check current state
  echo "<h3>Current Categories:</h3>";
  $stmt = $conn->prepare('SELECT id, name, image FROM categories ORDER BY id');
  $stmt->execute();
  $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

  foreach ($categories as $cat) {
    echo "<p>ID: {$cat['id']}, Name: {$cat['name']}, Image: " . ($cat['image'] ?: 'None') . "</p>";
  }

  // Check if there are any orphaned files that should be associated with categories
  $uploadDir = 'public/uploads/categories/';
  if (is_dir($uploadDir)) {
    $files = array_diff(scandir($uploadDir), ['.', '..']);

    if (!empty($files)) {
      echo "<h3>Available image files:</h3>";
      foreach ($files as $file) {
        echo "<p>- $file</p>";
      }

      // If you have specific categories without images, you can manually assign them here
      echo "<h3>Manual Assignment (if needed):</h3>";
      echo "<p>You can uncomment and modify the code below to manually assign images to categories:</p>";
      echo "<pre>";
      echo "// Example:\n";
      echo "// \$stmt = \$conn->prepare('UPDATE categories SET image = ? WHERE id = ?');\n";
      echo "// \$stmt->execute(['uploads/categories/smartphone-image.jpg', 1414]); // Smartphones\n";
      echo "// \$stmt->execute(['uploads/categories/laptop-image.jpg', 1415]);     // Laptops\n";
      echo "</pre>";
    } else {
      echo "<p>No image files found in upload directory.</p>";
    }
  }

  // Test image upload functionality
  echo "<h3>Test Upload Functionality:</h3>";
  echo "<form method='POST' enctype='multipart/form-data'>";
  echo "<p>Select a category to test image upload:</p>";
  echo "<select name='category_id'>";
  foreach ($categories as $cat) {
    echo "<option value='{$cat['id']}'>{$cat['name']}</option>";
  }
  echo "</select><br><br>";
  echo "<input type='file' name='test_image' accept='image/*'><br><br>";
  echo "<input type='submit' name='test_upload' value='Test Upload'>";
  echo "</form>";

  // Handle test upload
  if (isset($_POST['test_upload']) && isset($_FILES['test_image'])) {
    $categoryId = (int)$_POST['category_id'];
    $file = $_FILES['test_image'];

    if ($file['error'] === 0) {
      require_once 'app/Helpers/ImageUploader.php';

      try {
        $uploader = new \App\Helpers\ImageUploader('categories');
        $imagePath = $uploader->upload($file);

        if ($imagePath) {
          // Update database
          $stmt = $conn->prepare('UPDATE categories SET image = ? WHERE id = ?');
          $stmt->execute([$imagePath, $categoryId]);

          echo "<div style='color: green; background: #e8f5e8; padding: 10px; margin: 10px 0;'>";
          echo "<strong>Success!</strong> Image uploaded and assigned to category ID $categoryId<br>";
          echo "Image path: $imagePath";
          echo "</div>";

          // Refresh to show updated data
          echo "<script>setTimeout(() => location.reload(), 2000);</script>";
        } else {
          echo "<div style='color: red;'>Upload failed: No image path returned</div>";
        }
      } catch (Exception $e) {
        echo "<div style='color: red;'>Upload failed: " . htmlspecialchars($e->getMessage()) . "</div>";
      }
    } else {
      echo "<div style='color: red;'>File upload error: " . $file['error'] . "</div>";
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
  }

  form {
    background: #f9f9f9;
    padding: 15px;
    border-radius: 5px;
    margin: 10px 0;
  }

  select,
  input {
    margin: 5px;
    padding: 5px;
  }
</style>