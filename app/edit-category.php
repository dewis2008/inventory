<?php
$pageTitle = "Edit Category";
include 'includes/header.php';
include 'includes/sidenav.php';
require_once 'includes/category_management.php';
require_once __DIR__ . '/../config/database.php';

// Initialize CategoryManager
$categoryManager = new CategoryManager($conn);

// Get category ID from URL and fetch category data
$category_id = $_GET['id'] ?? null;
$category = $category_id ? $categoryManager->getCategoryById($category_id) : null;

if (!$category) {
  header("Location: categories.php");
  exit();
}
?>

<div class="main">
  <h1>Edit Category</h1>
  <form method="POST" action="api/update_category.php" enctype="multipart/form-data">
    <input type="hidden" name="category_id" value="<?php echo htmlspecialchars($category['id']); ?>">

    <div class="form-group">
      <label>Category Name</label>
      <input type="text" name="name" value="<?php echo htmlspecialchars($category['name']); ?>" required>
    </div>

    <div class="form-group">
      <label>Description</label>
      <textarea name="description" rows="4"><?php echo htmlspecialchars($category['description']); ?></textarea>
    </div>



    <div class="form-group">
      <label for="status">Status</label>
      <select name="status" id="status" class="form-control">
        <option value="active" <?php echo ($category['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
        <option value="inactive" <?php echo ($category['status'] ?? 'active') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
      </select>
    </div>

    <div class="form-group">
      <label for="category-image">Category Image</label>
      <?php if ($category['image']): ?>
        <div class="current-image">
          <img src="<?php echo htmlspecialchars($category['image']); ?>" alt="Current category image">
          <div class="image-delete-option">
            <label class="checkbox-wrapper">
              <input type="checkbox" name="remove_image" value="1">
              <span class="checkbox-label">Remove current image</span>
            </label>
          </div>
        </div>
      <?php endif; ?>
      <input type="file" id="category-image" name="image" accept="image/*">
    </div>

    <div class="form-actions">
      <button type="button" class="btn btn-cancel" onclick="window.location.href='categories.php'">
        <i class="fas fa-arrow-left"></i> Cancel
      </button>
      <button type="submit" class="btn btn-primary">
        <i class="fas fa-save"></i> Update Category
      </button>
      <button type="button" class="btn btn-secondary" onclick="deleteCategory(<?php echo $category['id']; ?>)">
        <i class="fas fa-trash"></i> Delete Category
      </button>
    </div>
  </form>

  <form method="POST" action="api/delete_category.php" id="deleteCategoryForm" style="display: none;">
    <input type="hidden" name="category_id" value="<?php echo $category['id']; ?>">
  </form>
</div>

<style>
  <?php include 'styles/new-category.css'; ?>
</style>


<!-- Add SweetAlert2 library -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
  function deleteCategory(categoryId) {
    Swal.fire({
      title: 'Are you sure?',
      text: "You won't be able to revert this!",
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#d33',
      cancelButtonColor: '#3085d6',
      confirmButtonText: 'Yes, delete it!',
      cancelButtonText: 'No, cancel!'
    }).then((result) => {
      if (result.isConfirmed) {
        fetch('api/delete_category.php', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'category_id=' + categoryId
          })
          .then(response => response.json())
          .then(data => {
            if (data.success) {
              Swal.fire(
                'Deleted!',
                'Category has been deleted.',
                'success'
              ).then(() => {
                window.location.href = 'categories.php';
              });
            } else {
              Swal.fire(
                'Error!',
                data.message, // This will show just "Cannot delete this category because it contains products"
                'error'
              );
            }
          })
          .catch(error => {
            console.error('Error:', error);
            Swal.fire(
              'Error!',
              'Cannot delete this category because it contains products',
              'error'
            );
          });
      } else if (result.dismiss === Swal.DismissReason.cancel) {
        Swal.fire(
          'Cancelled',
          'Your category is safe',
          'error'
        );
      }
    });
  }
</script>