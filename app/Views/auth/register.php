<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register - Inventory Management System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <link rel="stylesheet" href="/inventory/public/css/register.css">
  <script src="https://www.google.com/recaptcha/api.js" async defer></script>
</head>

<body>
  <!-- Toast Notification Container -->
  <div id="toast-container" class="toast-container position-fixed top-0 start-0 p-3" style="z-index: 1060;"></div>

  <div class="split-container">
    <!-- Left Side - Background Image -->
    <div class="split-left">
      <div class="image-overlay">
        <div class="overlay-content">
          <div class="logo-container">
            <img src="/inventory/public/images/bizzhub-high-resolution-logo-transparent.png" alt="BizzHub Logo" class="bizzhub-logo">
          </div>
        </div>
      </div>
    </div>

    <!-- Right Side - Register Form -->
    <div class="split-right">
      <div class="register-container">
        <div class="register-header">
          <h1>Create Account</h1>
          <p>Sign up to get started</p>
        </div>

        <?php if (isset($success)): ?>
          <div id="initial-success" class="notification notification-success" role="alert">
            <div class="notification-icon">
              <i class="fas fa-check-circle"></i>
            </div>
            <div class="notification-content">
              <div class="notification-title">Registration Successful</div>
              <div class="notification-message">
                <?php if (strpos($success, '<br>') !== false): ?>
                  <?php
                  $messages = explode('<br>', $success);
                  foreach ($messages as $index => $singleMessage):
                    $singleMessage = trim($singleMessage);
                    if (!empty($singleMessage)):
                  ?>
                      <div class="message-item"><?= htmlspecialchars($singleMessage) ?></div>
                  <?php
                    endif;
                  endforeach;
                  ?>
                <?php else: ?>
                  <?= htmlspecialchars($success) ?>
                <?php endif; ?>
              </div>
            </div>
            <button type="button" class="notification-close" onclick="dismissNotification(this.parentElement)">
              <i class="fas fa-times"></i>
            </button>
            <div class="notification-progress"></div>
          </div>
        <?php endif; ?>

        <form method="POST" action="/inventory/public/register" id="registerForm">
          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label for="first_name">First Name</label>
                <div class="input-group">
                  <span class="input-group-text">
                    <i class="fas fa-user"></i>
                  </span>
                  <input type="text" class="form-control <?php echo isset($errors['first_name']) ? 'is-invalid' : ''; ?>" id="first_name" name="first_name"
                    placeholder="First name" autocomplete="given-name"
                    value="<?= isset($formData['first_name']) ? htmlspecialchars($formData['first_name']) : (isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : '') ?>">
                </div>
                <?php if (isset($errors['first_name'])): ?>
                  <div class="field-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($errors['first_name']) ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label for="last_name">Last Name</label>
                <div class="input-group">
                  <span class="input-group-text">
                    <i class="fas fa-user"></i>
                  </span>
                  <input type="text" class="form-control <?php echo isset($errors['last_name']) ? 'is-invalid' : ''; ?>" id="last_name" name="last_name"
                    placeholder="Last name" autocomplete="family-name"
                    value="<?= isset($formData['last_name']) ? htmlspecialchars($formData['last_name']) : (isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : '') ?>">
                </div>
                <?php if (isset($errors['last_name'])): ?>
                  <div class="field-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($errors['last_name']) ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <div class="form-group">
            <label for="username">Username</label>
            <div class="input-group">
              <span class="input-group-text">
                <i class="fas fa-at"></i>
              </span>
              <input type="text" class="form-control <?php echo isset($errors['username']) ? 'is-invalid' : ''; ?>" id="username" name="username"
                placeholder="Choose a username" autocomplete="new-username"
                value="<?= isset($formData['username']) ? htmlspecialchars($formData['username']) : (isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '') ?>">
            </div>
            <?php if (isset($errors['username'])): ?>
              <div class="field-error">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($errors['username']) ?>
              </div>
            <?php endif; ?>
            <div class="valid-feedback"></div>
          </div>

          <div class="form-group">
            <label for="email">Email Address</label>
            <div class="input-group">
              <span class="input-group-text">
                <i class="fas fa-envelope"></i>
              </span>
              <input type="email" class="form-control <?php echo isset($errors['email']) ? 'is-invalid' : ''; ?>" id="email" name="email"
                placeholder="Enter your email address" autocomplete="email"
                value="<?= isset($formData['email']) ? htmlspecialchars($formData['email']) : (isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '') ?>">
            </div>
            <?php if (isset($errors['email'])): ?>
              <div class="field-error">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($errors['email']) ?>
              </div>
            <?php endif; ?>
            <div class="valid-feedback"></div>
          </div>

          <div class="form-group">
            <label for="password">Password</label>
            <div class="input-group">
              <span class="input-group-text">
                <i class="fas fa-lock"></i>
              </span>
              <input type="password" class="form-control <?php echo isset($errors['password']) ? 'is-invalid' : ''; ?>" id="password" name="password"
                placeholder="Create a password" autocomplete="new-password">
              <button type="button" class="password-toggle" onclick="togglePassword('password', 'toggleIcon1')">
                <i class="fas fa-eye" id="toggleIcon1"></i>
              </button>
            </div>
            <?php if (isset($errors['password'])): ?>
              <div class="field-error">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($errors['password']) ?>
              </div>
            <?php endif; ?>
            <div class="password-requirements">
              <ul id="passwordRequirements">
                <li id="length">At least 8 characters</li>
                <li id="uppercase">At least one uppercase letter</li>
                <li id="lowercase">At least one lowercase letter</li>
                <li id="number">At least one number</li>
                <li id="special">At least one special character (!@#$%^&*()_+-=[]{}|;:,.<>?)</li>
              </ul>
            </div>
          </div>

          <div class="form-group">
            <label for="confirm_password">Confirm Password</label>
            <div class="input-group">
              <span class="input-group-text">
                <i class="fas fa-lock"></i>
              </span>
              <input type="password" class="form-control <?php echo isset($errors['confirm_password']) ? 'is-invalid' : ''; ?>" id="confirm_password" name="confirm_password"
                placeholder="Confirm your password" autocomplete="new-password">
              <button type="button" class="password-toggle" onclick="togglePassword('confirm_password', 'toggleIcon2')">
                <i class="fas fa-eye" id="toggleIcon2"></i>
              </button>
            </div>
            <?php if (isset($errors['confirm_password'])): ?>
              <div class="field-error">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($errors['confirm_password']) ?>
              </div>
            <?php endif; ?>
            <div class="valid-feedback"></div>
          </div>

          <div class="form-group">
            <div class="g-recaptcha" data-sitekey="<?= htmlspecialchars($recaptchaSiteKey ?? '') ?>"></div>
            <?php if (isset($errors['recaptcha'])): ?>
              <div class="field-error">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($errors['recaptcha']) ?>
              </div>
            <?php endif; ?>
          </div>

          <button type="submit" class="btn btn-register" id="registerButton">
            <span class="btn-text"><i class="fas fa-user-plus"></i> Create Account</span>
            <span class="btn-loader" style="display: none;">
              <i class="fas fa-spinner fa-spin"></i> Creating Account...
            </span>
          </button>
        </form>

        <div class="auth-links">
          <p>Already have an account? <a href="/inventory/public/login">Sign in here</a></p>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Form data preservation
    const STORAGE_KEY = 'register_form_data';
    const fieldsToSave = ['first_name', 'last_name', 'username', 'email']; // Don't save passwords

    // Load saved form data on page load
    document.addEventListener('DOMContentLoaded', function() {
      loadFormData();
      setupFormPersistence();
      setupEnterKeyNavigation();
      setupFormSubmit();
    });

    function saveFormData() {
      const formData = {};
      fieldsToSave.forEach(fieldId => {
        const field = document.getElementById(fieldId);
        if (field && field.value.trim()) {
          formData[fieldId] = field.value;
        }
      });
      localStorage.setItem(STORAGE_KEY, JSON.stringify(formData));
    }

    function loadFormData() {
      const savedData = localStorage.getItem(STORAGE_KEY);
      if (savedData) {
        try {
          const formData = JSON.parse(savedData);
          fieldsToSave.forEach(fieldId => {
            const field = document.getElementById(fieldId);
            // Only restore if the field is empty (not populated from server)
            if (field && !field.value && formData[fieldId]) {
              field.value = formData[fieldId];
              // Trigger input event to run validation
              field.dispatchEvent(new Event('input'));
            }
          });
        } catch (e) {
          console.log('Error loading saved form data:', e);
        }
      }
    }

    function clearFormData() {
      localStorage.removeItem(STORAGE_KEY);
    }

    function setupFormPersistence() {
      // Save data as user types
      fieldsToSave.forEach(fieldId => {
        const field = document.getElementById(fieldId);
        if (field) {
          field.addEventListener('input', saveFormData);
          field.addEventListener('blur', saveFormData);
        }
      });

      // Clear saved data on successful form submission
      document.getElementById('registerForm').addEventListener('submit', function(e) {
        // If there are no server errors, clear the saved data
        setTimeout(() => {
          if (!document.querySelector('.alert-danger')) {
            clearFormData();
          }
        }, 100);
      });
    }

    function setupEnterKeyNavigation() {
      const formInputs = document.querySelectorAll('input[type="text"], input[type="email"], input[type="password"]');

      formInputs.forEach((input, index) => {
        input.addEventListener('keydown', function(e) {
          if (e.key === 'Enter') {
            e.preventDefault(); // Prevent form submission

            // Find next input
            const nextIndex = index + 1;
            if (nextIndex < formInputs.length) {
              formInputs[nextIndex].focus();
            } else {
              // If it's the last input, submit the form
              document.getElementById('registerForm').submit();
            }
          }
        });
      });
    }

    // Setup form submission with loading state
    function setupFormSubmit() {
      const form = document.getElementById('registerForm');
      const button = document.getElementById('registerButton');

      form.addEventListener('submit', function() {
        // Show loading state
        const btnText = button.querySelector('.btn-text');
        const btnLoader = button.querySelector('.btn-loader');

        btnText.style.display = 'none';
        btnLoader.style.display = 'inline-block';
        button.disabled = true;
      });
    }

    function togglePassword(inputId, iconId) {
      const passwordInput = document.getElementById(inputId);
      const toggleIcon = document.getElementById(iconId);

      if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        toggleIcon.className = 'fas fa-eye-slash';
      } else {
        passwordInput.type = 'password';
        toggleIcon.className = 'fas fa-eye';
      }
    }

    // Password validation
    document.getElementById('password').addEventListener('input', function() {
      const password = this.value;
      const requirements = {
        length: password.length >= 8,
        uppercase: /[A-Z]/.test(password),
        lowercase: /[a-z]/.test(password),
        number: /[0-9]/.test(password),
        special: /[!@#$%^&*()_+\-=\[\]{}|;:,.<>?]/.test(password)
      };

      for (const [key, met] of Object.entries(requirements)) {
        const element = document.getElementById(key);
        if (met) {
          element.classList.add('valid');
          element.classList.remove('invalid');
        } else {
          element.classList.add('invalid');
          element.classList.remove('valid');
        }
      }

      // Update form control styling
      const allMet = Object.values(requirements).every(met => met);
      if (password.length > 0) {
        if (allMet) {
          this.classList.add('is-valid');
          this.classList.remove('is-invalid');
        } else {
          this.classList.add('is-invalid');
          this.classList.remove('is-valid');
        }
      }
    });

    // Confirm password validation
    document.getElementById('confirm_password').addEventListener('input', function() {
      const password = document.getElementById('password').value;
      const confirmPassword = this.value;
      const existingError = this.parentElement.parentElement.querySelector('.field-error');
      const validFeedback = this.parentElement.parentElement.querySelector('.valid-feedback');

      // Don't override server-side errors initially
      if (existingError && existingError.textContent.includes('Passwords do not match')) {
        return;
      }

      if (confirmPassword.length > 0) {
        if (password === confirmPassword) {
          this.classList.add('is-valid');
          this.classList.remove('is-invalid');
          validFeedback.textContent = 'Passwords match!';
        } else {
          this.classList.add('is-invalid');
          this.classList.remove('is-valid');
          validFeedback.textContent = '';
        }
      } else {
        this.classList.remove('is-valid', 'is-invalid');
        validFeedback.textContent = '';
      }
    });

    // Username validation
    let usernameTimeout;
    document.getElementById('username').addEventListener('input', function() {
      const username = this.value;
      const existingError = this.parentElement.parentElement.querySelector('.field-error');
      const validFeedback = this.parentElement.parentElement.querySelector('.valid-feedback');

      clearTimeout(usernameTimeout);

      // Don't override server-side errors initially
      if (existingError && existingError.textContent.includes('Username is required')) {
        return;
      }

      if (username.length < 3) {
        this.classList.add('is-invalid');
        this.classList.remove('is-valid');
        validFeedback.textContent = '';
        return;
      }

      if (!/^[a-zA-Z0-9_]+$/.test(username)) {
        this.classList.add('is-invalid');
        this.classList.remove('is-valid');
        validFeedback.textContent = '';
        return;
      }

      // Check for duplicate username
      usernameTimeout = setTimeout(() => {
        fetch('/inventory/public/auth/check-duplicate-username', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'username=' + encodeURIComponent(username)
          })
          .then(response => response.json())
          .then(data => {
            if (data.exists) {
              this.classList.add('is-invalid');
              this.classList.remove('is-valid');
              validFeedback.textContent = '';
              showValidationNotification('username', false, 'This username is already taken. Please choose a different one.');
            } else {
              this.classList.add('is-valid');
              this.classList.remove('is-invalid');
              validFeedback.textContent = 'Username is available';
            }
          })
          .catch(error => {
            console.error('Username validation error:', error);
            showNotification('error', 'Connection Error', 'Unable to verify username availability. Please try again.');
          });
      }, 500);
    });

    // Email validation
    let emailTimeout;
    document.getElementById('email').addEventListener('input', function() {
      const email = this.value;
      const existingError = this.parentElement.parentElement.querySelector('.field-error');
      const validFeedback = this.parentElement.parentElement.querySelector('.valid-feedback');

      clearTimeout(emailTimeout);

      // Don't override server-side errors initially
      if (existingError && existingError.textContent.includes('Email is required')) {
        return;
      }

      if (email.length === 0) {
        this.classList.remove('is-valid', 'is-invalid');
        validFeedback.textContent = '';
        return;
      }

      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        this.classList.add('is-invalid');
        this.classList.remove('is-valid');
        validFeedback.textContent = '';
        return;
      }

      // Check for duplicate email
      emailTimeout = setTimeout(() => {
        fetch('/inventory/public/auth/check-duplicate-email', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'email=' + encodeURIComponent(email)
          })
          .then(response => response.json())
          .then(data => {
            if (data.exists) {
              this.classList.add('is-invalid');
              this.classList.remove('is-valid');
              validFeedback.textContent = '';
              showValidationNotification('email', false, 'This email is already registered. Please use a different email or try logging in.');
            } else {
              this.classList.add('is-valid');
              this.classList.remove('is-invalid');
              validFeedback.textContent = 'Email is available';
            }
          })
          .catch(error => {
            console.error('Email validation error:', error);
            showNotification('error', 'Connection Error', 'Unable to verify email availability. Please try again.');
          });
      }, 500);
    });

    // Enhanced notification system
    function showNotification(type, title, message, duration = 6000) {
      const notification = document.createElement('div');
      notification.className = `notification notification-${type} dynamic`;
      notification.setAttribute('role', 'alert');

      const iconMap = {
        'error': 'fas fa-exclamation-circle',
        'success': 'fas fa-check-circle',
        'warning': 'fas fa-exclamation-triangle',
        'info': 'fas fa-info-circle'
      };

      notification.innerHTML = `
        <div class="notification-icon">
          <i class="${iconMap[type] || iconMap.info}"></i>
        </div>
        <div class="notification-content">
          <div class="notification-title">${title}</div>
          <div class="notification-message">${message}</div>
        </div>
        <button type="button" class="notification-close" onclick="dismissNotification(this.parentElement)">
          <i class="fas fa-times"></i>
        </button>
        <div class="notification-progress"></div>
      `;

      // Add to container
      const container = document.getElementById('toast-container');
      container.appendChild(notification);

      // Trigger animation
      setTimeout(() => {
        notification.classList.add('show');
        startProgressBar(notification, duration);
      }, 100);

      // Auto dismiss
      setTimeout(() => {
        dismissNotification(notification);
      }, duration);

      return notification;
    }

    function dismissNotification(notification) {
      if (!notification) return;

      notification.classList.remove('show');
      notification.classList.add('hiding');

      setTimeout(() => {
        if (notification.parentNode) {
          notification.parentNode.removeChild(notification);
        }
      }, 300);
    }

    function startProgressBar(notification, duration) {
      const progressBar = notification.querySelector('.notification-progress');
      if (progressBar) {
        progressBar.style.animationDuration = `${duration}ms`;
        progressBar.classList.add('animate');
      }
    }

    // Enhanced validation feedback with notifications
    function showValidationNotification(field, isValid, message) {
      const existingNotifications = document.querySelectorAll(`[data-field="${field}"]`);
      existingNotifications.forEach(n => dismissNotification(n));

      if (!isValid && message) {
        const notification = showNotification('warning', 'Validation Error', message, 4000);
        notification.setAttribute('data-field', field);
      }
    }

    // Initialize notifications
    document.addEventListener('DOMContentLoaded', function() {
      // Handle initial notifications - they're already visible, just start progress bar and auto-dismiss
      const initialSuccess = document.getElementById('initial-success');

      if (initialSuccess) {
        startProgressBar(initialSuccess, 7000);
        setTimeout(() => {
          dismissNotification(initialSuccess);
        }, 7000);
      }
    });
  </script>
</body>

</html>