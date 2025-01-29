<?php include __DIR__ . '/../layouts/header.php'; ?>

<div class="main">
  <h1>Edit Supplier</h1>
  <form action="/suppliers/edit/<?php echo $supplier['id']; ?>" method="POST" enctype="multipart/form-data">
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
          <img src="<?php echo htmlspecialchars($supplier['logo']); ?>" alt="Current logo">
          <div class="logo-delete-option">
            <label class="checkbox-wrapper">
              <input type="checkbox" name="remove_logo" value="1">
              <span class="checkbox-label">Remove current logo</span>
            </label>
          </div>
        </div>
      <?php endif; ?>
      <input type="file" name="logo" accept="image/*">
    </div>

    <div class="form-actions">
      <button type="button" class="btn btn-cancel" onclick="window.location.href='/suppliers'">
        <i class="fas fa-times"></i> Cancel
      </button>
      <button type="submit" class="btn btn-primary">
        <i class="fas fa-save"></i> Update Supplier
      </button>
      <button type="button" class="btn btn-danger" onclick="deleteSupplier(<?php echo $supplier['id']; ?>)">
        <i class="fas fa-trash"></i> Delete
      </button>
    </div>
  </form>
</div>

<script>
  function deleteSupplier(id) {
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
        fetch(`/suppliers/delete/${id}`, {
            method: 'DELETE'
          })
          .then(response => response.json())
          .then(data => {
            if (data.success) {
              Swal.fire(
                'Deleted!',
                'Supplier has been deleted.',
                'success'
              ).then(() => {
                window.location.href = '/suppliers';
              });
            } else {
              throw new Error(data.message || 'Failed to delete supplier');
            }
          })
          .catch(error => {
            Swal.fire(
              'Error!',
              error.message,
              'error'
            );
          });
      }
    });
  }
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>