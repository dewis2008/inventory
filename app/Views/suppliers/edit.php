<?php include __DIR__ . '/../layouts/header.php'; ?>



<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/new-category.css">

<div class="main">
  <h1>Edit Supplier</h1>
  <form action="/inventory/public/suppliers/edit/<?php echo $supplier['id']; ?>" method="POST" enctype="multipart/form-data">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars($supplier['id']); ?>">

    <div class="form-group">
      <label>Name</label>
      <input type="text" name="name" value="<?php echo htmlspecialchars($supplier['name']); ?>" required>
    </div>

    <div class="form-group">
      <label>Email</label>
      <input type="email" name="email" value="<?php echo htmlspecialchars($supplier['email']); ?>" required>
    </div>

    <div class="form-group">
      <label>Phone</label>
      <input type="tel" name="phone" value="<?php echo htmlspecialchars($supplier['phone']); ?>">
    </div>

    <div class="form-group">
      <label>Status</label>
      <select name="status">
        <option value="active" <?php echo $supplier['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
        <option value="inactive" <?php echo $supplier['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
      </select>
    </div>

    <div class="form-group">
      <label>Logo</label>
      <?php if ($supplier['logo']): ?>
        <div class="current-logo">
          <img src="<?php echo $baseUrl . '/' . htmlspecialchars($supplier['logo']); ?>" alt="Current logo">
          <div class="logo-delete-option">
            <label class="checkbox-wrapper">
              <input type="checkbox" name="remove_logo" value="1">
              <span class="checkbox-label">Remove current logo</span>
            </label>
          </div>
        </div>
      <?php endif; ?>
      <input type="file" name="logo" accept="image/*">
      <small class="form-text">Supported formats: JPG, JPEG, PNG, GIF</small>
      <small class="form-text">Max file size: 5MB</small>
    </div>

    <div class="form-actions">
      <button type="button" class="btn btn-cancel" onclick="window.location.href='/inventory/public/suppliers'">
        <i class="fas fa-arrow-left"></i> Cancel
      </button>
      <button type="submit" class="btn btn-primary">
        <i class="fas fa-save"></i> Update Supplier
      </button>
      <button type="button" class="btn btn-secondary" onclick="deleteSupplier(<?php echo $supplier['id']; ?>)">
        <i class="fas fa-trash"></i> Delete
      </button>
    </div>
  </form>
</div>

<script src="<?php echo $baseUrl; ?>/js/delete-handler.js"></script>
<script>
  function deleteSupplier(supplierId) {
    handleDelete({
      itemId: supplierId,
      itemType: 'Supplier',
      deleteUrl: `/inventory/public/suppliers/delete/${supplierId}`,
      redirectUrl: '/inventory/public/suppliers',
      customErrorMessage: 'Cannot delete supplier with associated products'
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