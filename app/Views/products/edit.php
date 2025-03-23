<?php include __DIR__ . '/../layouts/header.php'; ?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/new-product.css">

<div class="main">
  <h1>Edit Product</h1>
  <form method="POST" action="/inventory/public/products/edit/<?php echo $product['id']; ?>" enctype="multipart/form-data" onsubmit="return handleFormSubmit(event)">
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
      <small class="form-text">Supported formats: JPG, JPEG, PNG, GIF</small>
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

<script src="<?php echo $baseUrl; ?>/js/delete-handler.js"></script>
<script>
  function deleteProduct(productId) {
    handleDelete({
      itemId: productId,
      itemType: 'Product',
      deleteUrl: `/inventory/public/products/delete/${productId}`,
      redirectUrl: '/inventory/public/products',
      customErrorMessage: 'Failed to delete product'
    });
  }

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

    fetch(form.action, {
        method: 'POST',
        body: formData,
        headers: {
          'X-Requested-With': 'XMLHttpRequest'
        }
      })
      .then(response => {
        const contentType = response.headers.get('content-type');
        if (contentType && contentType.includes('application/json')) {
          return response.json().then(data => {
            if (!response.ok) throw data;
            return data;
          });
        }
        return response.text().then(text => {
          const successMatch = text.match(/swal_success.*?message.*?([^']+)/);
          const errorMatch = text.match(/swal_error.*?message.*?([^']+)/);
          if (successMatch) {
            return {
              success: true,
              message: successMatch[1]
            };
          } else if (errorMatch) {
            throw {
              success: false,
              message: errorMatch[1]
            };
          } else {
            throw {
              success: false,
              message: 'Unexpected response from server'
            };
          }
        });
      })
      .then(data => {
        Swal.fire({
          icon: 'success',
          title: 'Success',
          text: data.message,
          timer: 8000,
          timerProgressBar: true,
          showConfirmButton: true,
          allowOutsideClick: false
        }).then(() => {
          sessionStorage.setItem('suppressNextAlert', 'true');
          window.location.href = '/inventory/public/products';
        });
      })
      .catch(error => {
        console.error('Error:', error);
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: error.message || 'An error occurred while saving. Please try again.',
          showConfirmButton: true
        });
      });

    return false;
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