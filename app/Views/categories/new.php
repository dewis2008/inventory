<?php include __DIR__ . '/../layouts/header.php'; ?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/new-category.css">

<div class="main">
  <h1>Add New Category</h1>
  <form method="POST" action="/inventory/public/categories/create" enctype="multipart/form-data">
    <div class="form-group">
      <label>Category Name</label>
      <input type="text" name="name" required
        placeholder="Enter category name">
    </div>

    <div class="form-group">
      <label>Description</label>
      <textarea name="description" rows="4"
        placeholder="Enter category description..."></textarea>
    </div>

    <div class="form-group">
      <label for="category-image">Category Image</label>
      <input type="file" id="category-image"
        name="image" accept="image/*">
      <small class="form-text">Supported formats: JPG, PNG, GIF</small>
      <small class="form-text">Max file size: 5MB</small>
    </div>

    <div class="form-group">
      <label for="status">Status</label>
      <select name="status" id="status" class="form-control">
        <option value="active">Active</option>
        <option value="inactive">Inactive</option>
      </select>
    </div>

    <div class="form-actions">
      <button type="button" class="btn btn-cancel"
        onclick="window.location.href='/inventory/public/categories'">
        <i class="fas fa-arrow-left"></i> Cancel
      </button>
      <button type="submit" class="btn btn-primary">
        <i class="fas fa-plus"></i> Create Category
      </button>
    </div>
  </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
  <?php if (isset($_SESSION['error'])): ?>
    Swal.fire({
      icon: 'error',
      title: 'Error',
      text: '<?php echo addslashes($_SESSION['error']); ?>',
      confirmButtonColor: '#d33'
    });
    <?php unset($_SESSION['error']); ?>
  <?php endif; ?>
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>