<?php include __DIR__ . '/../layouts/header.php'; ?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/new-category.css">

<div class="main">
  <h1>Add New Category</h1>
  <form method="POST" action="/inventory/public/categories/create" enctype="multipart/form-data" onsubmit="return handleFormSubmit(event)">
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
      <small class="form-text">Supported formats: JPG, JPEG, PNG, GIF</small>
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

<?php
require_once __DIR__ . '/../../Helpers/SweetAlert.php';
?>
<script>
  <?php echo SweetAlert::render(); ?>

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
            throw new Error(json.message || 'Failed to create category');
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
          throw new Error(data.message || 'Failed to create category');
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

<script src="<?php echo $baseUrl; ?>/js/image-validation.js"></script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>