<?php
$pageTitle = "Add New Category";
include 'includes/header.php';
include 'includes/sidenav.php';
require_once 'includes/category_management.php';

// Include the CSS file for new-category page
echo '<link rel="stylesheet" href="styles/new-category.css">';
?>

<div class="main">
  <h1>Add New Category</h1>
  <form method="POST" action="api/add_category.php" enctype="multipart/form-data">
    <div class="form-group">
      <label>Category Name</label>
      <input type="text" name="name" required>
    </div>

    <div class="form-group">
      <label>Description</label>
      <textarea name="description" rows="4"></textarea>
    </div>

    <div class="form-group">
      <label for="category-image">Category Image</label>
      <input type="file" id="category-image" name="image" accept="image/*">
    </div>

    <div class="form-group">
      <label for="status">Status</label>
      <select name="status" id="status" class="form-control">
        <option value="active" <?php echo ($category['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
        <option value="inactive" <?php echo ($category['status'] ?? 'active') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
      </select>
    </div>

    <div class="form-actions">
      <button type="button" class="btn btn-cancel" onclick="window.location.href='categories.php'"><i class="fas fa-arrow-left"></i> Cancel</button>
      <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Create Category</button>
    </div>
  </form>
</div>