<?php include __DIR__ . '/../layouts/header.php'; ?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/new-category.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/validation.css">

<div class="main">
  <h1>Edit Supplier</h1>
  <form action="/inventory/public/suppliers/edit/<?php echo $supplier['id']; ?>" method="POST" enctype="multipart/form-data" onsubmit="return handleFormSubmit(event)" novalidate>
    <input type="hidden" name="id" value="<?php echo htmlspecialchars($supplier['id']); ?>">

    <div class="form-group">
      <label>Name *</label>
      <input
        type="text"
        name="name"
        value="<?php echo htmlspecialchars($supplier['name']); ?>"
        required
        maxlength="255"
        minlength="2"
        pattern="[a-zA-Z0-9\s\-'\.&]+"
        title="Only letters, numbers, spaces, hyphens, apostrophes, periods, and & are allowed"
        placeholder="Enter supplier name">
      <small class="form-text">Supplier name is required (2-255 characters)</small>
    </div>

    <div class="form-group">
      <label>Email *</label>
      <input
        type="email"
        name="email"
        value="<?php echo htmlspecialchars($supplier['email']); ?>"
        required
        maxlength="255"
        pattern="[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}"
        title="Please enter a valid email address"
        placeholder="Enter email address">
      <small class="form-text">A valid email address is required</small>
    </div>

    <div class="form-group">
      <label>Phone</label>
      <input
        type="tel"
        name="phone"
        value="<?php echo htmlspecialchars($supplier['phone']); ?>"
        maxlength="20"
        pattern="[\+]?[0-9\s\-\(\)\.]{7,20}"
        title="Enter a valid phone number (minimum 7 digits)"
        placeholder="Enter phone number (optional)">
      <small class="form-text">Optional phone number (minimum 7 digits)</small>
    </div>

    <div class="form-group">
      <label>Status</label>
      <select name="status" required>
        <option value="active" <?php echo $supplier['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
        <option value="inactive" <?php echo $supplier['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
      </select>
      <small class="form-text">Set supplier status</small>
    </div>

    <div class="form-group">
      <label>Logo</label>
      <?php if (isset($supplier['image']) && $supplier['image']): ?>
        <div class="current-logo">
          <img src="<?php echo $baseUrl . '/' . htmlspecialchars($supplier['image']); ?>" alt="Current logo">
          <div class="logo-delete-option">
            <label class="checkbox-wrapper">
              <input type="checkbox" name="remove_image" value="1" id="remove-image-checkbox">
              <span class="checkbox-label">Remove current logo</span>
            </label>
            <input type="hidden" name="remove_image_state" id="remove-image-state" value="0">
          </div>
        </div>
      <?php endif; ?>
      <input
        type="file"
        name="logo"
        accept="image/jpeg,image/jpg,image/png,image/gif"
        title="Upload a logo image (JPG, PNG, GIF - max 5MB)">
      <small class="form-text">Supported formats: JPG, JPEG, PNG, GIF</small>
      <small class="form-text">Max file size: 5MB, Min dimensions: 50x50px</small>
    </div>

    <div class="form-actions">
      <button type="button" class="btn btn-cancel" onclick="window.location.href='/inventory/public/suppliers'">
        <i class="fas fa-arrow-left"></i> Cancel
      </button>
      <button type="submit" class="btn update">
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

  function handleFormSubmit(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);

    // Client-side validation
    const name = formData.get('name')?.trim();
    const email = formData.get('email')?.trim();
    const phone = formData.get('phone')?.trim();
    const logo = formData.get('logo');

    // Validate supplier name
    if (!name) {
      showValidationError('Supplier name is required');
      return false;
    }

    if (name.length < 2) {
      showValidationError('Supplier name must be at least 2 characters long');
      return false;
    }

    if (name.length > 255) {
      showValidationError('Supplier name must not exceed 255 characters');
      return false;
    }

    // Check for valid name characters
    const nameRegex = /^[a-zA-Z0-9\s\-'\.&]+$/;
    if (!nameRegex.test(name)) {
      showValidationError('Supplier name contains invalid characters. Only letters, numbers, spaces, hyphens, apostrophes, periods, and & are allowed');
      return false;
    }

    // Validate email
    if (!email) {
      showValidationError('Email is required');
      return false;
    }

    if (email.length > 255) {
      showValidationError('Email must not exceed 255 characters');
      return false;
    }

    // Enhanced email validation
    const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
    if (!emailRegex.test(email)) {
      showValidationError('Please enter a valid email address');
      return false;
    }

    // Check for common invalid email patterns
    if (email.includes('..') || email.startsWith('.') || email.endsWith('.')) {
      showValidationError('Email contains invalid formatting');
      return false;
    }

    // Validate phone (optional but if provided, must be valid)
    if (phone) {
      if (phone.length > 20) {
        showValidationError('Phone number must not exceed 20 characters');
        return false;
      }

      // Phone validation - allow various formats
      const phoneRegex = /^[\+]?[0-9\s\-\(\)\.]{7,20}$/;
      if (!phoneRegex.test(phone)) {
        showValidationError('Please enter a valid phone number');
        return false;
      }

      // Check for minimum number of digits
      const digitCount = phone.replace(/\D/g, '').length;
      if (digitCount < 7) {
        showValidationError('Phone number must contain at least 7 digits');
        return false;
      }
    }

    // Validate logo file (if provided)
    if (logo && logo.size > 0) {
      const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
      const maxSize = 5 * 1024 * 1024; // 5MB

      if (!allowedTypes.includes(logo.type)) {
        showValidationError('Logo must be a valid image file (JPG, JPEG, PNG, or GIF)');
        return false;
      }

      if (logo.size > maxSize) {
        showValidationError('Logo file size must not exceed 5MB');
        return false;
      }
    }

    // Get supplier ID for duplicate checking
    const supplierId = form.querySelector('input[name="id"]').value; // Check for duplicate supplier information (excluding current supplier)
    checkDuplicateSupplier(name, email, phone, supplierId)
      .then(duplicates => {
        if (Object.keys(duplicates).length > 0) {
          showValidationError('A supplier with this information already exists. Please check the highlighted fields above.');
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

  // Helper function to show validation errors
  function showValidationError(message) {
    Swal.fire({
      icon: 'error',
      title: 'Validation Error',
      text: message,
      showConfirmButton: true,
      confirmButtonColor: '#d33'
    });
  }

  // Function to check for duplicate suppliers
  async function checkDuplicateSupplier(name, email, phone, excludeId = null) {
    try {
      const response = await fetch('/inventory/public/suppliers/check-duplicate', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
          name: name,
          email: email,
          phone: phone,
          excludeId: excludeId
        })
      });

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

  async function submitForm(form, formData) {
    try {
      // Use the universal processing notification system
      await processingNotification.processFormSubmission(form, 'update', 'supplier', {
        itemName: formData.get('name') || 'Supplier'
      });

      // Redirect with cache busting
      processingNotification.redirectWithCacheBusting('/inventory/public/suppliers');

    } catch (error) {
      console.error('Error updating supplier:', error);
      // Error notification is already handled by processFormSubmission
    }

    return false;
  }

  // Add real-time validation feedback for edit form
  document.addEventListener('DOMContentLoaded', function() {
    const nameInput = document.querySelector('input[name="name"]');
    const emailInput = document.querySelector('input[name="email"]');
    const phoneInput = document.querySelector('input[name="phone"]');

    // Sync checkbox with hidden field
    const removeImageCheckbox = document.getElementById('remove-image-checkbox');
    const removeImageState = document.getElementById('remove-image-state');
    if (removeImageCheckbox && removeImageState) {
      removeImageCheckbox.addEventListener('change', function() {
        removeImageState.value = this.checked ? '1' : '0';
      });
    }

    // Real-time name validation
    if (nameInput) {
      nameInput.addEventListener('blur', function() {
        validateNameField(this);
      });
    }

    // Real-time email validation
    if (emailInput) {
      emailInput.addEventListener('blur', function() {
        validateEmailField(this);
      });
    }

    // Real-time phone validation
    if (phoneInput) {
      phoneInput.addEventListener('blur', function() {
        validatePhoneField(this);
      });
    }
  });

  function validateNameField(input) {
    const value = input.value.trim();
    const errorElement = input.parentElement.querySelector('.validation-error');
    const supplierId = document.querySelector('input[name="id"]').value;

    // Remove existing error
    if (errorElement) {
      errorElement.remove();
    }

    if (value && (value.length < 2 || value.length > 255)) {
      showFieldError(input, 'Name must be between 2 and 255 characters');
      return false;
    }

    if (value && !/^[a-zA-Z0-9\s\-'\.&]+$/.test(value)) {
      showFieldError(input, 'Name contains invalid characters');
      return false;
    }

    // Check for duplicate name
    if (value) {
      checkDuplicateSupplier(value, '', '', supplierId)
        .then(duplicates => {
          if (duplicates.name) {
            showFieldError(input, duplicates.name);
          }
        })
        .catch(error => {
          console.error('Error checking name duplicate:', error);
        });
    }

    return true;
  }

  function validateEmailField(input) {
    const value = input.value.trim();
    const errorElement = input.parentElement.querySelector('.validation-error');
    const supplierId = document.querySelector('input[name="id"]').value;

    // Remove existing error
    if (errorElement) {
      errorElement.remove();
    }

    if (value && !/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/.test(value)) {
      showFieldError(input, 'Please enter a valid email address');
      return false;
    }

    if (value && value.length > 255) {
      showFieldError(input, 'Email must not exceed 255 characters');
      return false;
    }

    // Check for duplicate email
    if (value) {
      checkDuplicateSupplier('', value, '', supplierId)
        .then(duplicates => {
          if (duplicates.email) {
            showFieldError(input, duplicates.email);
          }
        })
        .catch(error => {
          console.error('Error checking email duplicate:', error);
        });
    }

    return true;
  }

  function validatePhoneField(input) {
    const value = input.value.trim();
    const errorElement = input.parentElement.querySelector('.validation-error');
    const supplierId = document.querySelector('input[name="id"]').value;

    // Remove existing error
    if (errorElement) {
      errorElement.remove();
    }

    if (value && !/^[\+]?[0-9\s\-\(\)\.]{7,20}$/.test(value)) {
      showFieldError(input, 'Please enter a valid phone number');
      return false;
    }

    if (value) {
      const digitCount = value.replace(/\D/g, '').length;
      if (digitCount < 7) {
        showFieldError(input, 'Phone number must contain at least 7 digits');
        return false;
      }

      // Check for duplicate phone
      checkDuplicateSupplier('', '', value, supplierId)
        .then(duplicates => {
          if (duplicates.phone) {
            showFieldError(input, duplicates.phone);
          }
        })
        .catch(error => {
          console.error('Error checking phone duplicate:', error);
        });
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

<?php
require_once __DIR__ . '/../../Helpers/SweetAlert.php';
?>
<script src="<?php echo $baseUrl; ?>/js/form-validation-helpers.js"></script>
<script>
  <?php echo SweetAlert::render(); ?>
</script>

<script src="<?php echo $baseUrl; ?>/js/image-validation.js"></script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>