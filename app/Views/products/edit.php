<?php include __DIR__ . '/../layouts/header.php'; ?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/new-product.css">

<div class="main">
  <h1>Edit Product</h1>
  <form method="POST" action="/inventory/public/products/edit/<?php echo $product['id']; ?>" enctype="multipart/form-data">
    <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product['id']); ?>">

    <div class="form-group">
      <label>Product Name</label>
      <input type="text" name="name" value="<?php echo htmlspecialchars($product['name']); ?>" required>
    </div>

    <div class="form-group">
      <label>SKU</label>
      <input type="text" name="sku" value="<?php echo htmlspecialchars($product['sku']); ?>" required>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label>Price</label>
        <input type="number" step="0.01" name="price" value="<?php echo htmlspecialchars($product['price']); ?>" required>
      </div>
      <div class="form-group">
        <label>Stock</label>
        <input type="number" name="stock" value="<?php echo htmlspecialchars($product['stock']); ?>" required>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label for="category">Category:</label>
        <select id="category" name="category" required>
          <option value="">Select a category</option>
          <?php foreach ($categories as $category): ?>
            <option value="<?php echo htmlspecialchars($category['id']); ?>"
              <?php echo ($category['id'] == $product['category_id']) ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($category['name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="supplier">Supplier:</label>
        <select id="supplier" name="supplier" required>
          <option value="">Select a supplier</option>
          <?php foreach ($suppliers as $supplier): ?>
            <option value="<?php echo htmlspecialchars($supplier['id']); ?>"
              <?php echo ($supplier['id'] == $product['supplier_id']) ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($supplier['name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-group">
      <label>Status</label>
      <select name="status" required>
        <option value="active" <?php echo ($product['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
        <option value="inactive" <?php echo ($product['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
      </select>
    </div>

    <div class="form-group">
      <label>Description</label>
      <textarea name="description" rows="4"><?php echo htmlspecialchars($product['description']); ?></textarea>
    </div>

    <div class="form-group">
      <label>Image</label>
      <?php if ($product['image']): ?>
        <div class="current-image">
          <img src="<?php echo $baseUrl . '/' . htmlspecialchars($product['image']); ?>" alt="Current product image" style="max-width: 200px; height: auto;">
          <div class="image-delete-option">
            <label class="checkbox-wrapper">
              <input type="checkbox" name="remove_image" value="1">
              <span class="checkbox-label">Remove current image</span>
            </label>
          </div>
        </div>
      <?php endif; ?>
      <input type="file" name="image" accept="image/*">
      <small class="form-text">Supported formats: JPG, PNG, GIF</small>
      <small class="form-text">Max file size: 5MB</small>
    </div>

    <div class="form-actions">
      <button type="button" class="btn btn-cancel" onclick="window.location.href='/inventory/public/products'">
        <i class="fas fa-arrow-left"></i> Cancel
      </button>
      <button type="submit" class="btn btn-primary">
        <i class="fas fa-save"></i> Update Product
      </button>
      <button type="button" class="btn btn-secondary" onclick="deleteProduct(<?php echo $product['id']; ?>)">
        <i class="fas fa-trash"></i> Delete
      </button>
    </div>
  </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
  function deleteProduct(productId) {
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
        fetch(`/inventory/public/products/delete/${productId}`, {
            method: 'DELETE'
          })
          .then(response => response.json())
          .then(data => {
            if (data.success) {
              Swal.fire(
                'Deleted!',
                'Product has been deleted.',
                'success'
              ).then(() => {
                window.location.href = '/inventory/public/products';
              });
            } else {
              Swal.fire(
                'Error!',
                data.message || 'Failed to delete product',
                'error'
              );
            }
          })
          .catch(error => {
            console.error('Error:', error);
            Swal.fire(
              'Error!',
              'An error occurred while deleting the product',
              'error'
            );
          });
      }
    });
  }

  <?php if (isset($_SESSION['swal_error']) && isset($_SESSION['swal_message'])): ?>
    Swal.fire({
      icon: 'error',
      title: 'Error',
      text: '<?php echo addslashes($_SESSION['swal_message']); ?>',
      confirmButtonColor: '#d33'
    });
    <?php
    unset($_SESSION['swal_error']);
    unset($_SESSION['swal_message']);
    ?>
  <?php endif; ?>
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>