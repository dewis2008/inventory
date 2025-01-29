<?php
session_start();
$pageTitle = "Edit Supplier";
require_once 'includes/header.php';
require_once 'includes/sidenav.php';
require_once __DIR__ . '/../config/database.php';
require_once 'includes/supplier_management.php';

// Initialize SupplierManager
$supplierManager = new SupplierManager($conn);

if (!isset($_GET['id'])) {
  header('Location: suppliers.php');
  exit();
}

// Get supplier using SupplierManager
$supplier = $supplierManager->getSupplierById($_GET['id']);
if (!$supplier) {
  $_SESSION['toast_message'] = 'Supplier not found';
  $_SESSION['toast_type'] = 'error';
  header('Location: suppliers.php');
  exit();
}
?>

<div class="main">
  <h1>Edit Supplier</h1>
  <form action="api/update_supplier.php" method="POST" enctype="multipart/form-data">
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
          <!-- Add checkbox for logo deletion -->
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
      <button type="button" class="btn btn-cancel" onclick="window.location.href='suppliers.php'">
        <i class="fas fa-arrow-left"></i> Cancel
      </button>
      <button type="submit" class="btn btn-primary">
        <i class="fas fa-save"></i> Update
      </button>
      <button type="button" class="btn btn-secondary" onclick="deleteSupplier(<?php echo $supplier['id']; ?>)">
        <i class="fas fa-trash"></i> Delete
      </button>
    </div>
  </form>

  <!-- Delete Form -->
  <form id="deleteForm" action="api/delete_supplier.php" method="POST" style="display: none;">
    <input type="hidden" name="id" value="<?php echo $supplier['id']; ?>">
  </form>

  <script>
    function deleteSupplier(supplierId) {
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
          fetch(`api/delete_supplier.php?id=${supplierId}`, {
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
                  window.location.href = 'suppliers.php';
                });
              } else {
                Swal.fire(
                  'Error!',
                  data.error || 'Failed to delete supplier',
                  'error'
                );
              }
            })
            .catch(error => {
              console.error('Error:', error);
              Swal.fire(
                'Error!',
                'An error occurred while deleting the supplier',
                'error'
              );
            });
        } else if (result.dismiss === Swal.DismissReason.cancel) {
          Swal.fire(
            'Cancelled',
            'Your supplier is safe',
            'error'
          );
        }
      });
    }
  </script>
</div>

<style>
  <?php include 'styles/new-category.css'; ?>
</style>