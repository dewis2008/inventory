<?php include __DIR__ . '/../layouts/header.php'; ?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/new-category.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/validation.css">

<?php
// Generate a unique submission token to prevent duplicate submissions
$submissionToken = uniqid('cat_', true) . '_' . time();
?>

<div class="main">
  <h1>Add New Category</h1>
  <form method="POST" action="/inventory/public/categories/create" enctype="multipart/form-data" onsubmit="return handleFormSubmit(event)" novalidate>
    <input type="hidden" name="submission_token" value="<?php echo htmlspecialchars($submissionToken); ?>">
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
        placeholder="Enter category name">
      <small class="form-text">Category name is required (2-255 characters)</small>
    </div>

    <div class="form-group">
      <label>Description</label>
      <textarea
        name="description"
        rows="4"
        maxlength="1000"
        placeholder="Enter category description (optional)"></textarea>
      <small class="form-text">Optional description (maximum 1000 characters)</small>
    </div>

    <div class="form-group">
      <label for="category-image">Image</label>
      <input
        type="file"
        id="category-image"
        name="image"
        accept="image/jpeg,image/jpg,image/png,image/gif"
        title="Upload a category image (JPG, PNG, GIF - max 5MB)">
      <small class="form-text">Supported formats: JPG, JPEG, PNG, GIF</small>
      <small class="form-text">Max file size: 5MB, Min dimensions: 50x50px</small>
    </div>

    <div class="form-group">
      <label for="status">Status</label>
      <select name="status" id="status" required>
        <option value="active" selected>Active</option>
        <option value="inactive">Inactive</option>
      </select>
      <small class="form-text">Set category status</small>
    </div>

    <div class="form-actions">
      <button type="button" class="btn btn-cancel"
        onclick="window.location.href='/inventory/public/categories'">
        <i class="fas fa-arrow-left"></i> Cancel
      </button>
      <button type="submit" class="btn btn-primary" id="create-category-btn">
        <i class="fas fa-save"></i> Create Category
      </button>
    </div>
  </form>
</div>

<?php
require_once __DIR__ . '/../../Helpers/SweetAlert.php';
?>
<script>
  <?php echo SweetAlert::render(); ?>

  let isSubmitting = false; // Add flag to prevent double submissions

  function handleFormSubmit(e) {
    e.preventDefault();

    // Prevent double submission
    if (isSubmitting) {
      console.log('Form submission already in progress, ignoring...');
      return false;
    }

    const form = e.target;
    const formData = new FormData(form);

    // Clear all previous error states
    clearAllErrors();

    // Client-side validation
    const name = formData.get('name')?.trim();
    const description = formData.get('description')?.trim();
    const image = formData.get('image');

    // Validate category name
    if (!name) {
      showValidationError('Category name is required', 'name');
      return false;
    }

    if (name.length < 2) {
      showValidationError('Category name must be at least 2 characters long', 'name');
      return false;
    }

    if (name.length > 255) {
      showValidationError('Category name must not exceed 255 characters', 'name');
      return false;
    }

    // Check for valid name characters
    const nameRegex = /^[a-zA-Z0-9\s\-'\.&]+$/;
    if (!nameRegex.test(name)) {
      showValidationError('Category name contains invalid characters. Only letters, numbers, spaces, hyphens, apostrophes, periods, and & are allowed', 'name');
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

      console.log('Image validation:', {
        name: image.name,
        size: image.size,
        type: image.type
      });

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

    // Check for duplicate category name
    checkDuplicateCategory(name)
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

          showValidationError('A category with this name already exists. Please choose a different name.');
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

  // Function to check for duplicate categories
  async function checkDuplicateCategory(name, excludeId = null) {
    try {
      const response = await fetch('/inventory/public/categories/check-duplicate', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
          name: name,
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
    console.log('Submitting form with data:', {
      name: formData.get('name'),
      description: formData.get('description'),
      image: formData.get('image')?.name || 'No image',
      status: formData.get('status')
    });

    // Set submitting flag and disable form elements
    isSubmitting = true;
    form.classList.add('form-submitting');

    const submitButton = form.querySelector('button[type="submit"]');
    const originalButtonText = submitButton.innerHTML;

    // Disable submit button and show loading state
    submitButton.disabled = true;
    submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating...';

    // Disable all form inputs
    const formInputs = form.querySelectorAll('input, textarea, select, button');
    formInputs.forEach(input => input.disabled = true);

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
            window.location.href = '/inventory/public/categories';
          });
        } else {
          throw new Error(data.message || 'Failed to create category');
        }
      })
      .catch(error => {
        console.error('Error:', error);

        // Reset form state on error
        isSubmitting = false;
        form.classList.remove('form-submitting');
        submitButton.disabled = false;
        submitButton.innerHTML = originalButtonText;
        formInputs.forEach(input => input.disabled = false);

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
    const descriptionInput = document.querySelector('textarea[name="description"]');
    const createButton = document.querySelector('#create-category-btn');

    // Real-time name validation with debouncing
    let nameCheckTimeout;

    if (nameInput) {
      nameInput.addEventListener('blur', function() {
        validateNameField(this);
      });

      nameInput.addEventListener('input', function() {
        // Clear previous timeout
        if (nameCheckTimeout) {
          clearTimeout(nameCheckTimeout);
        }

        // Remove error states immediately
        if (this.classList.contains('error') || this.classList.contains('has-error')) {
          this.classList.remove('error', 'has-error');
          const errorElement = this.parentElement.querySelector('.validation-error');
          if (errorElement) {
            errorElement.remove();
          }
        }

        // Set a timeout to check for duplicates after user stops typing
        if (this.value.trim().length >= 2) {
          nameCheckTimeout = setTimeout(() => {
            validateNameField(this);
          }, 500); // Wait 500ms after user stops typing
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
    checkDuplicateCategory(value)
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

  function showFieldError(input, message) {
    const errorElement = document.createElement('small');
    errorElement.className = 'validation-error';
    errorElement.style.color = 'red';
    errorElement.textContent = message;
    input.parentElement.appendChild(errorElement);
  }
</script>

<script src="<?php echo $baseUrl; ?>/js/image-validation.js"></script>

<style>
  /* Prevent clicking on disabled buttons and show loading state */
  button:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    pointer-events: none;
  }

  input:disabled,
  textarea:disabled,
  select:disabled {
    opacity: 0.7;
    cursor: not-allowed;
  }

  .form-submitting {
    pointer-events: none;
    opacity: 0.8;
  }

  .btn-primary:disabled {
    background-color: #6c757d;
    border-color: #6c757d;
  }
</style>

<?php include __DIR__ . '/../layouts/footer.php'; ?>