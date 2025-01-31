<?php include __DIR__ . '/../layouts/header.php'; ?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/new-product.css">

<div class="main">
  <h1>Add New Supplier</h1>
  <form action="/inventory/public/suppliers/create" method="POST" enctype="multipart/form-data">
    <div class="form-group">
      <label>Name</label>
      <input type="text" name="name" required>
    </div>
    <div class="form-group">
      <label>Email</label>
      <input type="email" name="email" required>
    </div>
    <div class="form-group">
      <label>Phone</label>
      <input type="tel" name="phone">
    </div>
    <div class="form-group">
      <label>Logo</label>
      <input type="file" name="logo" accept="image/*">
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
      <button type="button" class="btn btn-cancel" onclick="window.location.href='/inventory/public/suppliers'">
        <i class="fas fa-arrow-left"></i> Cancel
      </button>
      <button type="submit" class="btn btn-primary">
        <i class="fas fa-save"></i> Create Supplier
      </button>
    </div>
  </form>
</div>


<?php
require_once __DIR__ . '/../../Helpers/SweetAlert.php';
?>
<script>
  <?php echo SweetAlert::render(); ?>
</script>

<script src="<?php echo $baseUrl; ?>/js/image-validation.js"></script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>