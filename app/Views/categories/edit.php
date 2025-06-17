<?php include __DIR__ . '/../layouts/header.php'; ?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/new-category.css">

<div class="main">
  <h1>Edit Category</h1>
  <form method="POST" action="/inventory/public/categories/edit/<?php echo htmlspecialchars($category['id']); ?>" enctype="multipart/form-data" onsubmit="return handleFormSubmit(event)">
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
          <img src="<?php echo $baseUrl . '/' . htmlspecialchars($category['image']); ?>"
            alt="Current category image">
          <div class="image-delete-option">
            <label class="checkbox-wrapper">
              <input type="checkbox" name="remove_image" value="1">
              <span class="checkbox-label">Remove current image</span>
            </label>
          </div>
        </div>
      <?php endif; ?>
      <input type="file" id="category-image" name="image" accept="image/*">
      <small class="form-text">Supported formats: JPG, JPEG, PNG, GIF</small>
      <small class="form-text">Max file size: 5MB</small>
    </div>

    <div class="form-actions">
      <button type="button" class="btn btn-cancel" onclick="window.location.href='/inventory/public/categories'">
        <i class="fas fa-arrow-left"></i> Cancel
      </button>
      <button type="submit" class="btn btn-primary">
        <i class="fas fa-save"></i> Update Category
      </button>
      <button type="button" class="btn btn-secondary" onclick="deleteCategory(<?php echo $category['id']; ?>)">
        <i class="fas fa-trash"></i> Delete
      </button>
    </div>
  </form>
</div>

<script src="<?php echo $baseUrl; ?>/js/delete-handler.js"></script>
<script>
  function deleteCategory(categoryId) {
    handleDelete({
      itemId: categoryId,
      itemType: 'Category',
      deleteUrl: `/inventory/public/categories/delete/${categoryId}`,
      redirectUrl: '/inventory/public/categories',
      customErrorMessage: 'Cannot delete category with associated products'
    });
  }

  function handleFormSubmit(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);

    fetch(form.action, {
        method: 'POST',
        body: formData,
        headers: {
          'X-Requested-With': 'XMLHttpRequest'
        }
      })
      .then(response => {
        if (!response.ok) {
          return response.json().then(json => {
            throw new Error(json.message || 'Failed to update category');
          });
        }
        return response.json();
      })
      .then(data => {
        if (data.success) {
          // Set suppression flag BEFORE showing the alert to prevent the second one
          sessionStorage.setItem('suppressNextAlert', 'true');

          Swal.fire({
            icon: 'success',
            title: 'Success',
            text: data.message,
            timer: 3000,
            timerProgressBar: true,
            showConfirmButton: true,
            allowOutsideClick: false
          }).then(() => {
            window.location.href = '/inventory/public/categories';
          });
        } else {
          throw new Error(data.message || 'Failed to update category');
        }
      })
      .catch(error => {
        console.error('Error:', error);
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: error.message,
          showConfirmButton: true
        });
      });
  }
</script>

<?php
require_once __DIR__ . '/../../Helpers/SweetAlert.php';
?>
<script>
  <?php echo SweetAlert::render(); ?>
</script>

<script src="<?php echo $baseUrl; ?>/js/image-validation.js"></script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>