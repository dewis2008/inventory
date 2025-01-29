<?php include __DIR__ . '/../layouts/header.php'; ?>

<div class="main">
  <h1>Edit Category</h1>
  <form method="POST" action="/categories/edit/<?php echo htmlspecialchars($category['id']); ?>" enctype="multipart/form-data">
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
      <button type="button" class="btn btn-cancel" onclick="window.location.href='/categories'">
        <i class="fas fa-arrow-left"></i> Cancel
      </button>
      <button type="submit" class="btn btn-primary">
        <i class="fas fa-save"></i> Update Category
      </button>
      <button type="button" class="btn btn-danger" onclick="deleteCategory(<?php echo $category['id']; ?>)">
        <i class="fas fa-trash"></i> Delete
      </button>
    </div>
  </form>
</div>

<script>
  function deleteCategory(id) {
    Swal.fire({
      title: 'Are you sure?',
      text: "You won't be able to revert this!",
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#d33',
      cancelButtonColor: '#3085d6',
      confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
      if (result.isConfirmed) {
        fetch(`/categories/delete/${id}`, {
            method: 'DELETE'
          })
          .then(response => response.json())
          .then(data => {
            if (data.success) {
              Swal.fire('Deleted!', 'Category has been deleted.', 'success')
                .then(() => {
                  window.location.href = '/categories';
                });
            } else {
              throw new Error(data.message);
            }
          })
          .catch(error => {
            Swal.fire('Error!', error.message, 'error');
          });
      }
    });
  }
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>