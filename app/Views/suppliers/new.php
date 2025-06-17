<?php include __DIR__ . '/../layouts/header.php'; ?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/new-product.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/validation.css">

<div class="main">
  <h1>Add New Supplier</h1>
  <form action="/inventory/public/suppliers/create" method="POST" enctype="multipart/form-data" onsubmit="return handleFormSubmit(event)" novalidate>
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
        placeholder="Enter supplier name">
      <small class="form-text">Supplier name is required (2-255 characters)</small>
    </div>
    <div class="form-group">
      <label>Email *</label>
      <input
        type="email"
        name="email"
        required
        maxlength="255"
        pattern="[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}"
        title="Please enter a valid email address"
        placeholder="Enter email address">
      <small class="form-text">A valid email address is required</small>
    </div>
    <div class="form-group">
      <label>Phone *</label>
      <input
        type="tel"
        name="phone"
        required
        maxlength="20"
        pattern="[\+]?[0-9\s\-\(\)\.]{7,20}"
        title="Enter a valid phone number (minimum 7 digits)"
        placeholder="Enter phone number">
      <small class="form-text">A valid phone number is required (minimum 7 digits)</small>
    </div>
    <div class="form-group">
      <label>Logo</label>
      <input
        type="file"
        name="logo"
        accept="image/jpeg,image/jpg,image/png,image/gif"
        title="Upload a logo image (JPG, PNG, GIF - max 5MB)">
      <small class="form-text">Supported formats: JPG, JPEG, PNG, GIF</small>
      <small class="form-text">Max file size: 5MB, Min dimensions: 50x50px</small>
    </div>
    <div class="form-group">
      <label>Status</label>
      <select name="status" required>
        <option value="active" selected>Active</option>
        <option value="inactive">Inactive</option>
      </select>
      <small class="form-text">Set supplier status</small>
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

  function handleFormSubmit(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);

    // Clear all previous error states
    clearAllErrors();

    // Client-side validation
    const name = formData.get('name')?.trim();
    const email = formData.get('email')?.trim();
    const phone = formData.get('phone')?.trim();
    const logo = formData.get('logo');

    // Validate supplier name
    if (!name) {
      showValidationError('Supplier name is required', 'name');
      return false;
    }

    if (name.length < 2) {
      showValidationError('Supplier name must be at least 2 characters long', 'name');
      return false;
    }

    if (name.length > 255) {
      showValidationError('Supplier name must not exceed 255 characters', 'name');
      return false;
    }

    // Check for valid name characters (letters, numbers, spaces, hyphens, apostrophes, periods)
    const nameRegex = /^[a-zA-Z0-9\s\-'\.&]+$/;
    if (!nameRegex.test(name)) {
      showValidationError('Supplier name contains invalid characters. Only letters, numbers, spaces, hyphens, apostrophes, periods, and & are allowed', 'name');
      return false;
    }

    // Validate email
    if (!email) {
      showValidationError('Email is required', 'email');
      return false;
    }

    if (email.length > 255) {
      showValidationError('Email must not exceed 255 characters', 'email');
      return false;
    }

    // Enhanced email validation
    const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
    if (!emailRegex.test(email)) {
      showValidationError('Please enter a valid email address', 'email');
      return false;
    }

    // Check for common invalid email patterns
    if (email.includes('..') || email.startsWith('.') || email.endsWith('.')) {
      showValidationError('Email contains invalid formatting', 'email');
      return false;
    }

    // Validate phone (optional but if provided, must be valid)
    if (phone) {
      if (phone.length > 20) {
        showValidationError('Phone number must not exceed 20 characters', 'phone');
        return false;
      }

      // Phone validation - allow various formats
      const phoneRegex = /^[\+]?[0-9\s\-\(\)\.]{7,20}$/;
      if (!phoneRegex.test(phone)) {
        showValidationError('Please enter a valid phone number', 'phone');
        return false;
      }

      // Check for minimum number of digits
      const digitCount = phone.replace(/\D/g, '').length;
      if (digitCount < 7) {
        showValidationError('Phone number must contain at least 7 digits', 'phone');
        return false;
      }
    }

    // Validate logo file (if provided)
    if (logo && logo.size > 0) {
      const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
      const maxSize = 5 * 1024 * 1024; // 5MB

      if (!allowedTypes.includes(logo.type)) {
        showValidationError('Logo must be a valid image file (JPG, JPEG, PNG, or GIF)', 'logo');
        return false;
      }

      if (logo.size > maxSize) {
        showValidationError('Logo file size must not exceed 5MB', 'logo');
        return false;
      }

      // Check minimum dimensions (optional)
      const img = new Image();
      img.onload = function() {
        if (this.width < 50 || this.height < 50) {
          showValidationError('Logo image must be at least 50x50 pixels', 'logo');
          return false;
        }
      };
      img.src = URL.createObjectURL(logo);
    }

    // Check for duplicate supplier information
    checkDuplicateSupplier(name, email, phone)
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

          if (duplicates.email) {
            const emailField = document.querySelector('input[name="email"]');
            if (emailField) {
              emailField.classList.add('error', 'has-error');
              showFieldError(emailField, duplicates.email);
            }
          }

          if (duplicates.phone) {
            const phoneField = document.querySelector('input[name="phone"]');
            if (phoneField) {
              phoneField.classList.add('error', 'has-error');
              showFieldError(phoneField, duplicates.phone);
            }
          }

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

  // Helper function to clear all error states
  function clearAllErrors() {
    const inputs = document.querySelectorAll('input, select');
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
      const field = document.querySelector(`input[name="${fieldName}"], select[name="${fieldName}"]`);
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
        if (!response.ok) {
          return response.json().then(data => {
            throw new Error(data.message || 'Server error');
          });
        }
        return response.json();
      })
      .then(data => {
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
            window.location.href = '/inventory/public/suppliers';
          });
        } else {
          throw new Error(data.message || 'Failed to create supplier');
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
    const emailInput = document.querySelector('input[name="email"]');
    const phoneInput = document.querySelector('input[name="phone"]');

    // Real-time name validation
    if (nameInput) {
      nameInput.addEventListener('blur', function() {
        validateNameField(this);
      });

      // Clear error state when user starts typing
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

    // Real-time email validation
    if (emailInput) {
      emailInput.addEventListener('blur', function() {
        validateEmailField(this);
      });

      // Clear error state when user starts typing
      emailInput.addEventListener('input', function() {
        if (this.classList.contains('error') || this.classList.contains('has-error')) {
          this.classList.remove('error', 'has-error');
          const errorElement = this.parentElement.querySelector('.validation-error');
          if (errorElement) {
            errorElement.remove();
          }
        }
      });
    }

    // Real-time phone validation
    if (phoneInput) {
      phoneInput.addEventListener('blur', function() {
        validatePhoneField(this);
      });

      // Clear error state when user starts typing
      phoneInput.addEventListener('input', function() {
        if (this.classList.contains('error') || this.classList.contains('has-error')) {
          this.classList.remove('error', 'has-error');
          const errorElement = this.parentElement.querySelector('.validation-error');
          if (errorElement) {
            errorElement.remove();
          }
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
    checkDuplicateSupplier(value, '', '')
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
        // On error, just mark as valid if no other validation errors
        if (!input.classList.contains('error')) {
          input.classList.add('valid', 'has-success');
        }
      });

    return true;
  }

  function validateEmailField(input) {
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

    if (!/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/.test(value)) {
      showFieldError(input, 'Please enter a valid email address');
      input.classList.add('error', 'has-error');
      return false;
    }

    if (value.length > 255) {
      showFieldError(input, 'Email must not exceed 255 characters');
      input.classList.add('error', 'has-error');
      return false;
    }

    // Check for duplicate email
    checkDuplicateSupplier('', value, '')
      .then(duplicates => {
        if (duplicates.email) {
          showFieldError(input, duplicates.email);
          input.classList.add('error', 'has-error');
          input.classList.remove('valid', 'has-success');
        } else if (!input.classList.contains('error')) {
          input.classList.add('valid', 'has-success');
          input.classList.remove('error', 'has-error');
        }
      })
      .catch(error => {
        console.error('Error checking email duplicate:', error);
        // On error, just mark as valid if no other validation errors
        if (!input.classList.contains('error')) {
          input.classList.add('valid', 'has-success');
        }
      });

    return true;
  }

  function validatePhoneField(input) {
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

    if (!/^[\+]?[0-9\s\-\(\)\.]{7,20}$/.test(value)) {
      showFieldError(input, 'Please enter a valid phone number');
      input.classList.add('error', 'has-error');
      return false;
    }

    const digitCount = value.replace(/\D/g, '').length;
    if (digitCount < 7) {
      showFieldError(input, 'Phone number must contain at least 7 digits');
      input.classList.add('error', 'has-error');
      return false;
    }

    // Check for duplicate phone
    checkDuplicateSupplier('', '', value)
      .then(duplicates => {
        if (duplicates.phone) {
          showFieldError(input, duplicates.phone);
          input.classList.add('error', 'has-error');
          input.classList.remove('valid', 'has-success');
        } else if (!input.classList.contains('error')) {
          input.classList.add('valid', 'has-success');
          input.classList.remove('error', 'has-error');
        }
      })
      .catch(error => {
        console.error('Error checking phone duplicate:', error);
        // On error, just mark as valid if no other validation errors
        if (!input.classList.contains('error')) {
          input.classList.add('valid', 'has-success');
        }
      });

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