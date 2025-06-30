<?php include __DIR__ . '/../layouts/header.php'; ?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/new-product.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/validation.css">

<div class="main">
  <h1>New Stock Movement</h1>
  <p>Record a new inventory movement</p>

  <form method="POST" action="/inventory/public/stock-movements/create" class="standard-form" onsubmit="return handleFormSubmit(event)" novalidate>
    <div class="form-group">
      <label for="product_id">Product *</label>
      <select name="product_id" id="product_id" required>
        <option value="">Select Product</option>
        <?php foreach ($products as $product): ?>
          <option value="<?php echo $product['id']; ?>">
            <?php echo htmlspecialchars($product['name']); ?>
            (Current Stock: <?php echo $product['stock']; ?>)
          </option>
        <?php endforeach; ?>
      </select>
      <small class="form-text">Please select a product</small>
    </div>

    <div class="form-group">
      <label for="type">Movement Type *</label>
      <select name="type" id="type" required>
        <option value="">Select Movement Type</option>
        <option value="in">Stock In</option>
        <option value="out">Stock Out</option>
      </select>
      <small class="form-text">Choose whether stock is coming in or going out</small>
    </div>

    <div class="form-group">
      <label for="quantity">Quantity *</label>
      <input
        type="number"
        name="quantity"
        id="quantity"
        required
        min="1"
        max="999999"
        step="1"
        placeholder="Enter quantity">
      <small class="form-text">Quantity is required (1-999,999)</small>
    </div>

    <div class="form-group">
      <label for="reference">Reference</label>
      <input
        type="text"
        name="reference"
        id="reference"
        maxlength="255"
        pattern="[a-zA-Z0-9\s\-_#.\/]+"
        title="Only letters, numbers, spaces, hyphens, underscores, hash, period, and forward slash are allowed"
        placeholder="Purchase order, invoice number, etc.">
      <small class="form-text">Optional reference (maximum 255 characters)</small>
    </div>

    <div class="form-group">
      <label for="notes">Notes</label>
      <textarea
        name="notes"
        id="notes"
        rows="3"
        maxlength="1000"
        placeholder="Additional information..."></textarea>
      <small class="form-text">Optional notes (maximum 1000 characters)</small>
    </div>

    <div class="form-actions">
      <button type="button" class="btn btn-cancel" onclick="window.location.href='/inventory/public/stock-movements'">
        <i class="fas fa-arrow-left"></i> Cancel
      </button>
      <button type="submit" class="btn btn-primary">
        <i class="fas fa-save"></i> Create Movement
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
    const productId = formData.get('product_id');
    const type = formData.get('type');
    const quantity = formData.get('quantity');
    const reference = formData.get('reference')?.trim();
    const notes = formData.get('notes')?.trim();

    // Validate product selection
    if (!productId) {
      showValidationError('Please select a product', 'product_id');
      return false;
    }

    // Validate movement type
    if (!type) {
      showValidationError('Please select a movement type', 'type');
      return false;
    }

    // Validate quantity
    if (!quantity || quantity === '') {
      showValidationError('Quantity is required', 'quantity');
      return false;
    }

    const quantityNum = parseInt(quantity);
    if (isNaN(quantityNum) || quantityNum < 1) {
      showValidationError('Quantity must be at least 1', 'quantity');
      return false;
    }

    if (quantityNum > 999999) {
      showValidationError('Quantity must not exceed 999,999', 'quantity');
      return false;
    }

    // Validate reference length and format
    if (reference && reference.length > 255) {
      showValidationError('Reference must not exceed 255 characters', 'reference');
      return false;
    }

    if (reference && !/^[a-zA-Z0-9\s\-_#.\/]+$/.test(reference)) {
      showValidationError('Reference contains invalid characters. Only letters, numbers, spaces, hyphens, underscores, hash, period, and forward slash are allowed', 'reference');
      return false;
    }

    // Validate notes length
    if (notes && notes.length > 1000) {
      showValidationError('Notes must not exceed 1000 characters', 'notes');
      return false;
    }

    // Check for sufficient stock for "out" movements
    if (type === 'out') {
      const selectedOption = document.querySelector(`#product_id option[value="${productId}"]`);
      if (selectedOption) {
        const stockText = selectedOption.textContent;
        const stockMatch = stockText.match(/Current Stock:\s*(\d+)/);
        if (stockMatch) {
          const currentStock = parseInt(stockMatch[1]);
          if (quantityNum > currentStock) {
            showValidationError(`Insufficient stock. Available: ${currentStock}, Requested: ${quantityNum}`, 'quantity');
            return false;
          }
        }
      }
    }

    // All validations passed, proceed with submission
    submitForm(form, formData);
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

        // Try to parse as JSON first, if that fails, parse as text
        const contentType = response.headers.get("content-type");
        if (contentType && contentType.includes("application/json")) {
          return response.json();
        } else {
          return response.text().then(html => {
            // Look for success message pattern in HTML response
            const successMatch = html.match(/icon:\s*'success'[\s\S]*?text:\s*'([^']+)'/);
            const errorMatch = html.match(/icon:\s*'error'[\s\S]*?text:\s*'([^']+)'/);

            if (successMatch) {
              return {
                success: true,
                message: successMatch[1]
              };
            } else if (errorMatch) {
              return {
                success: false,
                message: errorMatch[1]
              };
            } else {
              // Check if we were redirected to success page
              if (html.includes('Stock movement created successfully') || html.includes('Movement created successfully')) {
                return {
                  success: true,
                  message: 'Stock movement created successfully'
                };
              }
              throw new Error('Unexpected response format');
            }
          });
        }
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
            window.location.href = '/inventory/public/stock-movements';
          });
        } else {
          throw new Error(data.message || 'Failed to create stock movement');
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
    const productSelect = document.querySelector('select[name="product_id"]');
    const typeSelect = document.querySelector('select[name="type"]');
    const quantityInput = document.querySelector('input[name="quantity"]');
    const referenceInput = document.querySelector('input[name="reference"]');
    const notesInput = document.querySelector('textarea[name="notes"]');

    // Real-time product validation
    if (productSelect) {
      productSelect.addEventListener('change', function() {
        validateProductField(this);
      });
    }

    // Real-time type validation
    if (typeSelect) {
      typeSelect.addEventListener('change', function() {
        validateTypeField(this);
        // Re-validate quantity when type changes (for stock out validation)
        if (quantityInput) {
          validateQuantityField(quantityInput);
        }
      });
    }

    // Real-time quantity validation
    if (quantityInput) {
      quantityInput.addEventListener('blur', function() {
        validateQuantityField(this);
      });

      quantityInput.addEventListener('input', function() {
        if (this.classList.contains('error') || this.classList.contains('has-error')) {
          this.classList.remove('error', 'has-error');
          const errorElement = this.parentElement.querySelector('.validation-error');
          if (errorElement) {
            errorElement.remove();
          }
        }
      });
    }

    // Real-time reference validation
    if (referenceInput) {
      referenceInput.addEventListener('blur', function() {
        validateReferenceField(this);
      });

      referenceInput.addEventListener('input', function() {
        if (this.classList.contains('error') || this.classList.contains('has-error')) {
          this.classList.remove('error', 'has-error');
          const errorElement = this.parentElement.querySelector('.validation-error');
          if (errorElement) {
            errorElement.remove();
          }
        }
      });
    }

    // Real-time notes validation
    if (notesInput) {
      notesInput.addEventListener('input', function() {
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

  function validateProductField(input) {
    const value = input.value;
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

    input.classList.add('valid', 'has-success');
    return true;
  }

  function validateTypeField(input) {
    const value = input.value;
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

    input.classList.add('valid', 'has-success');
    return true;
  }

  function validateQuantityField(input) {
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

    const quantityNum = parseInt(value);
    if (isNaN(quantityNum) || quantityNum < 1) {
      showFieldError(input, 'Quantity must be at least 1');
      input.classList.add('error', 'has-error');
      return false;
    }

    if (quantityNum > 999999) {
      showFieldError(input, 'Quantity must not exceed 999,999');
      input.classList.add('error', 'has-error');
      return false;
    }

    // Check stock availability for "out" movements
    const typeSelect = document.querySelector('select[name="type"]');
    const productSelect = document.querySelector('select[name="product_id"]');

    if (typeSelect && typeSelect.value === 'out' && productSelect && productSelect.value) {
      const selectedOption = productSelect.querySelector(`option[value="${productSelect.value}"]`);
      if (selectedOption) {
        const stockText = selectedOption.textContent;
        const stockMatch = stockText.match(/Current Stock:\s*(\d+)/);
        if (stockMatch) {
          const currentStock = parseInt(stockMatch[1]);
          if (quantityNum > currentStock) {
            showFieldError(input, `Insufficient stock. Available: ${currentStock}`);
            input.classList.add('error', 'has-error');
            return false;
          }
        }
      }
    }

    input.classList.add('valid', 'has-success');
    return true;
  }

  function validateReferenceField(input) {
    const value = input.value.trim();
    const errorElement = input.parentElement.querySelector('.validation-error');

    // Remove existing error
    if (errorElement) {
      errorElement.remove();
    }

    // Remove error classes
    input.classList.remove('error', 'has-error', 'valid', 'has-success');

    if (!value) {
      return true; // Empty is optional
    }

    if (value.length > 255) {
      showFieldError(input, 'Reference must not exceed 255 characters');
      input.classList.add('error', 'has-error');
      return false;
    }

    if (!/^[a-zA-Z0-9\s\-_#.\/]+$/.test(value)) {
      showFieldError(input, 'Reference contains invalid characters');
      input.classList.add('error', 'has-error');
      return false;
    }

    if (!input.classList.contains('error')) {
      input.classList.add('valid', 'has-success');
    }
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

<?php include __DIR__ . '/../layouts/footer.php'; ?>