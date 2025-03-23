<?php include __DIR__ . '/../layouts/header.php'; ?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/new-product.css">

<div class="main">
  <h1>Add New Product</h1>
  <form action="/inventory/public/products/create" method="POST" enctype="multipart/form-data" id="createProductForm" onsubmit="return handleFormSubmit(event)">
    <div class="form-row">
      <div class="form-group">
        <label>Name</label>
        <input type="text" name="name" required>
      </div>
      <div class="form-group">
        <label>SKU</label>
        <input type="text" name="sku" required>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label>Category</label>
        <select name="category" required>
          <option value="">Select Category</option>
          <?php foreach ($categories as $category): ?>
            <option value="<?php echo htmlspecialchars($category['id']); ?>">
              <?php echo htmlspecialchars($category['name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Supplier</label>
        <select name="supplier" required>
          <option value="">Select Supplier</option>
          <?php foreach ($suppliers as $supplier): ?>
            <option value="<?php echo htmlspecialchars($supplier['id']); ?>">
              <?php echo htmlspecialchars($supplier['name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label>Price</label>
        <input type="number" step="0.01" name="price" required>
      </div>
      <div class="form-group">
        <label>Stock</label>
        <input type="number" name="stock" required>
      </div>
    </div>

    <div class="form-group">
      <label>Description</label>
      <textarea name="description" rows="4"></textarea>
    </div>

    <div class="form-group">
      <label>Image</label>
      <input type="file" name="image" accept="image/*">
      <small class="form-text">Supported formats: JPG, JPEG, PNG, GIF</small>
      <small class="form-text">Max file size: 5MB</small>
    </div>

    <div class="form-group">
      <label>Status</label>
      <select name="status">
        <option value="active">Active</option>
        <option value="inactive">Inactive</option>
      </select>
    </div>

    <div class="form-actions">
      <button type="button" class="btn btn-cancel" onclick="window.location.href='/inventory/public/products'">
        <i class="fas fa-arrow-left"></i> Cancel
      </button>
      <button type="submit" class="btn btn-primary">
        <i class="fas fa-save"></i> Create Product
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

    // Show loading state
    Swal.fire({
      title: 'Processing...',
      html: '<div class="loading-message">Please wait while we save your changes<br><small>This may take a few moments</small></div>',
      allowOutsideClick: false,
      allowEscapeKey: false,
      didOpen: () => {
        Swal.showLoading();
        const popup = Swal.getPopup();
        popup.style.padding = '2em';
      }
    });

    // Add minimum delay
    const minDelay = new Promise(resolve => setTimeout(resolve, 1000));

    Promise.all([
        fetch(form.action, {
          method: 'POST',
          body: formData
        }),
        minDelay
      ])
      .then(([response]) => response.text())
      .then(html => {
        // Parse the PHP session message from the response
        const successMatch = html.match(/swal_success.*?message.*?([^']+)/);
        const errorMatch = html.match(/swal_error.*?message.*?([^']+)/);

        if (successMatch) {
          Swal.fire({
            icon: 'success',
            title: 'Success',
            text: successMatch[1],
            timer: 8000,
            timerProgressBar: true,
            showConfirmButton: true,
            allowOutsideClick: false
          }).then(() => {
            sessionStorage.setItem('suppressNextAlert', 'true');
            window.location.href = '/inventory/public/products';
          });
        } else if (errorMatch) {
          Swal.fire({
            icon: 'error',
            title: 'Error',
            text: errorMatch[1],
            showConfirmButton: true
          });
        } else {
          throw new Error('Unexpected response');
        }
      })
      .catch(error => {
        console.error('Error:', error);
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: 'An error occurred while saving. Please try again.',
          showConfirmButton: true
        });
      });

    return false;
  }
</script>

<script src="<?php echo $baseUrl; ?>/js/image-validation.js"></script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>