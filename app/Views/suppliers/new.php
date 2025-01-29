<?php include __DIR__ . '/../layouts/header.php'; ?>

<div class="main">
  <h1>Add New Supplier</h1>
  <form action="/suppliers/create" method="POST" enctype="multipart/form-data">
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
    </div>
    <div class="form-group">
      <label>Status</label>
      <select name="status">
        <option value="active">Active</option>
        <option value="inactive">Inactive</option>
      </select>
    </div>
    <div class="form-actions">
      <button type="button" class="btn btn-cancel" onclick="window.location.href='/suppliers'">
        <i class="fas fa-times"></i> Cancel
      </button>
      <button type="submit" class="btn btn-primary">
        <i class="fas fa-save"></i> Create Supplier
      </button>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>