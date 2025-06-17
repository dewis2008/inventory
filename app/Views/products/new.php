<?php include __DIR__ . '/../layouts/header.php'; ?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/new-product.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/validation.css">

<div class="main">
  <h1>Add New Product</h1>
  <form action="/inventory/public/products/create" method="POST" enctype="multipart/form-data" onsubmit="return handleFormSubmit(event)" novalidate>
    <div class="form-row">
      <div class="form-group">
        <label>Name *</label>
        <input
          type="text"
          name="name"
          required
          maxlength="255"
          minlength="2"
          pattern="[a-zA-Z0-9\s\-'\.&]+"
          title="Only letters, numbers, spaces, hyphens, apostrophes, periods, and & are allowed"
          placeholder="Enter product name">
        <small class="form-text">Product name is required (2-255 characters)</small>
      </div>
      <div class="form-group">
        <label>SKU *</label>
        <input
          type="text"
          name="sku"
          required
          maxlength="100"
          minlength="2"
          pattern="[A-Z0-9\-_]+"
          title="Only uppercase letters, numbers, hyphens, and underscores are allowed"
          placeholder="Enter SKU (e.g., PROD-001)"
          style="text-transform: uppercase;">
        <small class="form-text">SKU is required (2-100 characters, uppercase letters, numbers, hyphens, underscores)</small>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label>Category *</label>
        <select name="category" required>
          <option value="">Select Category</option>
          <?php foreach ($categories as $category): ?>
            <option value="<?php echo htmlspecialchars($category['id']); ?>">
              <?php echo htmlspecialchars($category['name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
        <small class="form-text">Please select a category</small>
      </div>
      <div class="form-group">
        <label>Supplier *</label>
        <select name="supplier" required>
          <option value="">Select Supplier</option>
          <?php foreach ($suppliers as $supplier): ?>
            <option value="<?php echo htmlspecialchars($supplier['id']); ?>">
              <?php echo htmlspecialchars($supplier['name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
        <small class="form-text">Please select a supplier</small>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label>Price *</label>
        <input
          type="number"
          step="0.01"
          name="price"
          required
          min="0.01"
          max="999999.99"
          placeholder="0.00">
        <small class="form-text">Price is required (minimum $0.01, maximum $999,999.99)</small>
      </div>
      <div class="form-group">
        <label>Stock *</label>
        <input
          type="number"
          name="stock"
          required
          min="0"
          max="999999"
          placeholder="0">
        <small class="form-text">Stock quantity is required (0-999,999)</small>
      </div>
    </div>

    <div class="form-group">
      <label>Description</label>
      <textarea
        name="description"
        rows="4"
        maxlength="1000"
        placeholder="Enter product description (optional)"></textarea>
      <small class="form-text">Optional description (maximum 1000 characters)</small>
    </div>

    <div class="form-group">
      <label>Image</label>
      <input
        type="file"
        name="image"
        accept="image/jpeg,image/jpg,image/png,image/gif"
        title="Upload a product image (JPG, PNG, GIF - max 5MB)">
      <small class="form-text">Supported formats: JPG, JPEG, PNG, GIF</small>
      <small class="form-text">Max file size: 5MB, Min dimensions: 50x50px</small>
    </div>

    <div class="form-group">
      <label>Status</label>
      <select name="status" required>
        <option value="active" selected>Active</option>
        <option value="inactive">Inactive</option>
      </select>
      <small class="form-text">Set product status</small>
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

    // Clear all previous error states
    clearAllErrors();

    // Client-side validation
    const name = formData.get('name')?.trim();
    const sku = formData.get('sku')?.trim();
    const category = formData.get('category');
    const supplier = formData.get('supplier');
    const price = formData.get('price');
    const stock = formData.get('stock');
    const description = formData.get('description')?.trim();
    const image = formData.get('image');

    // Validate product name
    if (!name) {
      showValidationError('Product name is required', 'name');
      return false;
    }

    if (name.length < 2) {
      showValidationError('Product name must be at least 2 characters long', 'name');
      return false;
    }

    if (name.length > 255) {
      showValidationError('Product name must not exceed 255 characters', 'name');
      return false;
    }

    // Check for valid name characters
    const nameRegex = /^[a-zA-Z0-9\s\-'\.&]+$/;
    if (!nameRegex.test(name)) {
      showValidationError('Product name contains invalid characters. Only letters, numbers, spaces, hyphens, apostrophes, periods, and & are allowed', 'name');
      return false;
    }

    // Validate SKU
    if (!sku) {
      showValidationError('SKU is required', 'sku');
      return false;
    }

    if (sku.length < 2) {
      showValidationError('SKU must be at least 2 characters long', 'sku');
      return false;
    }

    if (sku.length > 100) {
      showValidationError('SKU must not exceed 100 characters', 'sku');
      return false;
    }

    // SKU validation - only uppercase letters, numbers, hyphens, underscores
    const skuRegex = /^[A-Z0-9\-_]+$/;
    if (!skuRegex.test(sku)) {
      showValidationError('SKU must contain only uppercase letters, numbers, hyphens, and underscores', 'sku');
      return false;
    }

    // Validate category
    if (!category) {
      showValidationError('Please select a category', 'category');
      return false;
    }

    // Validate supplier
    if (!supplier) {
      showValidationError('Please select a supplier', 'supplier');
      return false;
    }

    // Validate price
    if (!price || price === '') {
      showValidationError('Price is required', 'price');
      return false;
    }

    const priceNum = parseFloat(price);
    if (isNaN(priceNum) || priceNum < 0.01) {
      showValidationError('Price must be at least $0.01', 'price');
      return false;
    }

    if (priceNum > 999999.99) {
      showValidationError('Price must not exceed $999,999.99', 'price');
      return false;
    }

    // Validate stock
    if (stock === '' || stock === null) {
      showValidationError('Stock quantity is required', 'stock');
      return false;
    }

    const stockNum = parseInt(stock);
    if (isNaN(stockNum) || stockNum < 0) {
      showValidationError('Stock must be a non-negative number', 'stock');
      return false;
    }

    if (stockNum > 999999) {
      showValidationError('Stock must not exceed 999,999', 'stock');
      return false;
    }

    // Validate description length
    if (description && description.length > 1000) {
      showValidationError('Description must not exceed 1000 characters', 'description');
      return false;
    }

    // Validate image file (if provided)
    if (image && image.size > 0) {
      const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
      const maxSize = 5 * 1024 * 1024; // 5MB

      if (!allowedTypes.includes(image.type)) {
        showValidationError('Image must be a valid image file (JPG, JPEG, PNG, or GIF)', 'image');
        return false;
      }

      if (image.size > maxSize) {
        showValidationError('Image file size must not exceed 5MB', 'image');
        return false;
      }

      // Check minimum dimensions (optional)
      const img = new Image();
      img.onload = function() {
        if (this.width < 50 || this.height < 50) {
          showValidationError('Image must be at least 50x50 pixels', 'image');
          return false;
        }
      };
      img.src = URL.createObjectURL(image);
    }

    // Check for duplicate product information
    checkDuplicateProduct(name, sku)
      .then(duplicates => {
        if (Object.keys(duplicates).length > 0) {
          // Highlight duplicate fields in red
          if (duplicates.name) {
            const nameField = document.querySelector('input[name="name"]');
            if (nameField) {
              nameField.classList.add('error', 'has-error');
              showFieldError(nameField, duplicates.name);
            }
          }

          if (duplicates.sku) {
            const skuField = document.querySelector('input[name="sku"]');
            if (skuField) {
              skuField.classList.add('error', 'has-error');
              showFieldError(skuField, duplicates.sku);
            }
          }

          showValidationError('A product with this information already exists. Please check the highlighted fields above.');
          return false;
        }

        // All validations passed, proceed with submission
        submitForm(form, formData);
      })
      .catch(error => {
        console.error('Duplicate check error:', error);
        // If duplicate check fails, proceed anyway (server will validate)
        submitForm(form, formData);
      });

    return false; // Prevent default form submission
  }

  // Helper function to clear all error states
  function clearAllErrors() {
    const inputs = document.querySelectorAll('input, select, textarea');
    inputs.forEach(input => {
      input.classList.remove('error', 'has-error', 'valid', 'has-success');
    });

    const errorElements = document.querySelectorAll('.validation-error');
    errorElements.forEach(element => {
      element.remove();
    });
  }

  // Helper function to show validation errors
  function showValidationError(message, fieldName = null) {
    // Add error class to the specific field if provided
    if (fieldName) {
      const field = document.querySelector(`input[name="${fieldName}"], select[name="${fieldName}"], textarea[name="${fieldName}"]`);
      if (field) {
        field.classList.add('error', 'has-error');
        field.classList.remove('valid', 'has-success');
      }
    }

    Swal.fire({
      icon: 'error',
      title: 'Validation Error',
      text: message,
      showConfirmButton: true,
      confirmButtonColor: '#d33'
    });
  }

  // Function to check for duplicate products
  async function checkDuplicateProduct(name, sku, excludeId = null) {
    try {
      const response = await fetch('/inventory/public/products/check-duplicate', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
          name: name,
          sku: sku,
          excludeId: excludeId
        })
      });

      // Check if response is ok
      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }

      // Check if response is JSON
      const contentType = response.headers.get("content-type");
      if (!contentType || !contentType.includes("application/json")) {
        throw new Error("Server returned non-JSON response");
      }

      const data = await response.json();

      if (data.success) {
        return data.duplicates || {};
      } else {
        throw new Error(data.message || 'Failed to check duplicates');
      }
    } catch (error) {
      console.error('Error checking duplicates:', error);
      return {}; // Return empty object on error
    }
  }

  function submitForm(form, formData) {
    // Show loading state
    Swal.fire({
      title: 'Processing...',
      text: 'Please wait while we save your changes',
      allowOutsideClick: false,
      allowEscapeKey: false,
      showConfirmButton: false,
      willOpen: () => {
        Swal.showLoading();
      }
    });

    // Add minimum delay
    const minDelay = new Promise(resolve => setTimeout(resolve, 1000));

    Promise.all([
        fetch(form.action, {
          method: 'POST',
          body: formData,
          headers: {
            'X-Requested-With': 'XMLHttpRequest'
          }
        }),
        minDelay
      ])
      .then(([response]) => {
        console.log('Response status:', response.status);
        console.log('Response headers:', response.headers);

        // Check if response is ok
        if (!response.ok) {
          throw new Error(`HTTP error! status: ${response.status}`);
        }

        // Check if response is JSON
        const contentType = response.headers.get("content-type");
        console.log('Content-Type:', contentType);

        if (!contentType || !contentType.includes("application/json")) {
          // Try to get the response text to see what we actually got
          return response.text().then(text => {
            console.log('Non-JSON response received:', text.substring(0, 500));
            throw new Error("Server returned non-JSON response. Check console for details.");
          });
        }

        return response.json();
      })
      .then(data => {
        console.log('Response data:', data);
        if (data.success) {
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
        } else {
          throw new Error(data.message || 'Failed to create product');
        }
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

  // Add real-time validation feedback
  document.addEventListener('DOMContentLoaded', function() {
    const nameInput = document.querySelector('input[name="name"]');
    const skuInput = document.querySelector('input[name="sku"]');
    const priceInput = document.querySelector('input[name="price"]');
    const stockInput = document.querySelector('input[name="stock"]');
    const descriptionInput = document.querySelector('textarea[name="description"]');

    // Auto-uppercase SKU input
    if (skuInput) {
      skuInput.addEventListener('input', function() {
        this.value = this.value.toUpperCase();
        if (this.classList.contains('error') || this.classList.contains('has-error')) {
          this.classList.remove('error', 'has-error');
          const errorElement = this.parentElement.querySelector('.validation-error');
          if (errorElement) {
            errorElement.remove();
          }
        }
      });

      skuInput.addEventListener('blur', function() {
        validateSkuField(this);
      });
    }

    // Real-time name validation
    if (nameInput) {
      nameInput.addEventListener('blur', function() {
        validateNameField(this);
      });

      nameInput.addEventListener('input', function() {
        if (this.classList.contains('error') || this.classList.contains('has-error')) {
          this.classList.remove('error', 'has-error');
          const errorElement = this.parentElement.querySelector('.validation-error');
          if (errorElement) {
            errorElement.remove();
          }
        }
      });
    }

    // Real-time price validation
    if (priceInput) {
      priceInput.addEventListener('blur', function() {
        validatePriceField(this);
      });

      priceInput.addEventListener('input', function() {
        if (this.classList.contains('error') || this.classList.contains('has-error')) {
          this.classList.remove('error', 'has-error');
          const errorElement = this.parentElement.querySelector('.validation-error');
          if (errorElement) {
            errorElement.remove();
          }
        }
      });
    }

    // Real-time stock validation
    if (stockInput) {
      stockInput.addEventListener('blur', function() {
        validateStockField(this);
      });

      stockInput.addEventListener('input', function() {
        if (this.classList.contains('error') || this.classList.contains('has-error')) {
          this.classList.remove('error', 'has-error');
          const errorElement = this.parentElement.querySelector('.validation-error');
          if (errorElement) {
            errorElement.remove();
          }
        }
      });
    }

    // Real-time description validation
    if (descriptionInput) {
      descriptionInput.addEventListener('input', function() {
        const maxLength = 1000;
        const currentLength = this.value.length;

        // Update character count
        let counter = this.parentElement.querySelector('.char-counter');
        if (!counter) {
          counter = document.createElement('small');
          counter.className = 'char-counter form-text';
          this.parentElement.appendChild(counter);
        }
        counter.textContent = `${currentLength}/${maxLength} characters`;

        if (currentLength > maxLength) {
          this.classList.add('error', 'has-error');
          counter.style.color = 'red';
        } else {
          this.classList.remove('error', 'has-error');
          counter.style.color = '';
        }
      });
    }
  });

  function validateNameField(input) {
    const value = input.value.trim();
    const errorElement = input.parentElement.querySelector('.validation-error');

    // Remove existing error
    if (errorElement) {
      errorElement.remove();
    }

    // Remove error classes
    input.classList.remove('error', 'has-error', 'valid', 'has-success');

    if (!value) {
      return true; // Empty is handled by required validation
    }

    if (value.length < 2 || value.length > 255) {
      showFieldError(input, 'Name must be between 2 and 255 characters');
      input.classList.add('error', 'has-error');
      return false;
    }

    if (!/^[a-zA-Z0-9\s\-'\.&]+$/.test(value)) {
      showFieldError(input, 'Name contains invalid characters');
      input.classList.add('error', 'has-error');
      return false;
    }

    // Check for duplicate name
    checkDuplicateProduct(value, '', '')
      .then(duplicates => {
        if (duplicates.name) {
          showFieldError(input, duplicates.name);
          input.classList.add('error', 'has-error');
          input.classList.remove('valid', 'has-success');
        } else if (!input.classList.contains('error')) {
          input.classList.add('valid', 'has-success');
          input.classList.remove('error', 'has-error');
        }
      })
      .catch(error => {
        console.error('Error checking name duplicate:', error);
        if (!input.classList.contains('error')) {
          input.classList.add('valid', 'has-success');
        }
      });

    return true;
  }

  function validateSkuField(input) {
    const value = input.value.trim();
    const errorElement = input.parentElement.querySelector('.validation-error');

    // Remove existing error
    if (errorElement) {
      errorElement.remove();
    }

    // Remove error classes
    input.classList.remove('error', 'has-error', 'valid', 'has-success');

    if (!value) {
      return true; // Empty is handled by required validation
    }

    if (value.length < 2 || value.length > 100) {
      showFieldError(input, 'SKU must be between 2 and 100 characters');
      input.classList.add('error', 'has-error');
      return false;
    }

    if (!/^[A-Z0-9\-_]+$/.test(value)) {
      showFieldError(input, 'SKU must contain only uppercase letters, numbers, hyphens, and underscores');
      input.classList.add('error', 'has-error');
      return false;
    }

    // Check for duplicate SKU
    checkDuplicateProduct('', value)
      .then(duplicates => {
        if (duplicates.sku) {
          showFieldError(input, duplicates.sku);
          input.classList.add('error', 'has-error');
          input.classList.remove('valid', 'has-success');
        } else if (!input.classList.contains('error')) {
          input.classList.add('valid', 'has-success');
          input.classList.remove('error', 'has-error');
        }
      })
      .catch(error => {
        console.error('Error checking SKU duplicate:', error);
        if (!input.classList.contains('error')) {
          input.classList.add('valid', 'has-success');
        }
      });

    return true;
  }

  function validatePriceField(input) {
    const value = input.value.trim();
    const errorElement = input.parentElement.querySelector('.validation-error');

    // Remove existing error
    if (errorElement) {
      errorElement.remove();
    }

    // Remove error classes
    input.classList.remove('error', 'has-error', 'valid', 'has-success');

    if (!value) {
      return true; // Empty is handled by required validation
    }

    const priceNum = parseFloat(value);
    if (isNaN(priceNum) || priceNum < 0.01) {
      showFieldError(input, 'Price must be at least $0.01');
      input.classList.add('error', 'has-error');
      return false;
    }

    if (priceNum > 999999.99) {
      showFieldError(input, 'Price must not exceed $999,999.99');
      input.classList.add('error', 'has-error');
      return false;
    }

    input.classList.add('valid', 'has-success');
    return true;
  }

  function validateStockField(input) {
    const value = input.value.trim();
    const errorElement = input.parentElement.querySelector('.validation-error');

    // Remove existing error
    if (errorElement) {
      errorElement.remove();
    }

    // Remove error classes
    input.classList.remove('error', 'has-error', 'valid', 'has-success');

    if (value === '') {
      return true; // Empty is handled by required validation
    }

    const stockNum = parseInt(value);
    if (isNaN(stockNum) || stockNum < 0) {
      showFieldError(input, 'Stock must be a non-negative number');
      input.classList.add('error', 'has-error');
      return false;
    }

    if (stockNum > 999999) {
      showFieldError(input, 'Stock must not exceed 999,999');
      input.classList.add('error', 'has-error');
      return false;
    }

    input.classList.add('valid', 'has-success');
    return true;
  }

  function showFieldError(input, message) {
    const errorElement = document.createElement('small');
    errorElement.className = 'validation-error';
    errorElement.style.color = 'red';
    errorElement.textContent = message;
    input.parentElement.appendChild(errorElement);
  }
</script>

<script src="<?php echo $baseUrl; ?>/js/image-validation.js"></script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>