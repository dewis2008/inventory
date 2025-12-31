<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reset Password - BizzHub</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <link rel="stylesheet" href="/inventory/public/css/reset-password.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link rel="stylesheet" href="/inventory/public/css/sweetalert-custom.css">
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

    <!-- Right Side - Reset Password Form -->
    <div class="split-right">
      <div class="reset-password-container">
        <div class="reset-password-header">
          <h1>Reset Password</h1>
          <p>Enter the 6-digit verification code sent to your email and choose a new password.</p>
        </div>

        <?php if (isset($success)): ?>
          <div id="initial-success" class="notification notification-success" role="alert">
            <div class="notification-icon">
              <i class="fas fa-check-circle"></i>
            </div>
            <div class="notification-content">
              <div class="notification-title">Success</div>
              <div class="notification-message">
                <?= htmlspecialchars($success) ?>
              </div>
            </div>
            <button type="button" class="notification-close" onclick="dismissNotification(this.parentElement)">
              <i class="fas fa-times"></i>
            </button>
            <div class="notification-progress"></div>
          </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
          <div id="initial-error" class="notification notification-error" role="alert">
            <div class="notification-icon">
              <i class="fas fa-exclamation-circle"></i>
            </div>
            <div class="notification-content">
              <div class="notification-title">Error</div>
              <div class="notification-message">
                <?= htmlspecialchars($error) ?>
              </div>
            </div>
            <button type="button" class="notification-close" onclick="dismissNotification(this.parentElement)">
              <i class="fas fa-times"></i>
            </button>
            <div class="notification-progress"></div>
          </div>
        <?php endif; ?>

        <form method="POST" action="/inventory/public/reset-password/verify" id="resetPasswordForm">
          <?php
          require_once __DIR__ . '/../../../vendor/autoload.php';
          require_once __DIR__ . '/../../Middleware/CsrfMiddleware.php';
          echo \App\Middleware\CsrfMiddleware::getTokenField();
          ?>
          <div class="form-group">
            <label for="code">Verification Code</label>
            <div class="input-group">
              <span class="input-group-text">
                <i class="fas fa-shield-alt"></i>
              </span>
              <input type="text" class="form-control <?php echo isset($errors['code']) ? 'is-invalid' : ''; ?>" id="code" name="code"
                placeholder="Enter 6-digit code" autofocus maxlength="6" pattern="[0-9]{6}"
                value="<?php echo htmlspecialchars($formData['code'] ?? $_POST['code'] ?? ''); ?>">
            </div>
            <?php if (isset($errors['code'])): ?>
              <div class="field-error">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($errors['code']) ?>
              </div>
            <?php endif; ?>
            <small class="form-text">The code expires in 15 minutes</small>
          </div>

          <div class="form-group">
            <label for="password">New Password</label>
            <div class="input-group">
              <span class="input-group-text">
                <i class="fas fa-lock"></i>
              </span>
              <input type="password" class="form-control <?php echo isset($errors['password']) ? 'is-invalid' : ''; ?>" id="password" name="password"
                placeholder="Enter new password">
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
            <label for="confirm_password">Confirm New Password</label>
            <div class="input-group">
              <span class="input-group-text">
                <i class="fas fa-lock"></i>
              </span>
              <input type="password" class="form-control <?php echo isset($errors['confirm_password']) ? 'is-invalid' : ''; ?>" id="confirm_password" name="confirm_password"
                placeholder="Confirm new password">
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
          </div>

          <button type="submit" class="btn btn-reset-password" id="resetPasswordButton">
            <span class="btn-text"><i class="fas fa-check"></i> Reset Password</span>
            <span class="btn-loader" style="display: none;">
              <i class="fas fa-spinner fa-spin"></i> Resetting...
            </span>
          </button>
        </form>

        <div class="auth-links">
          <p><a href="/inventory/public/login"><i class="fas fa-arrow-left"></i> Back to Login</a></p>
          <p class="resend-link">Didn't receive a code? <a href="/inventory/public/forgot-password">Request a new one</a></p>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Password toggle function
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

    // Initialize form functionality
    document.addEventListener('DOMContentLoaded', function() {
      setupCodeInput();
      setupFormSubmit();
      setupPasswordValidation();
    });

    // Auto-format verification code input
    function setupCodeInput() {
      document.getElementById('code').addEventListener('input', function(e) {
        this.value = this.value.replace(/[^0-9]/g, '');
      });
    }

    // Setup form submission with loading state
    function setupFormSubmit() {
      const form = document.getElementById('resetPasswordForm');
      const button = document.getElementById('resetPasswordButton');

      form.addEventListener('submit', function() {
        const btnText = button.querySelector('.btn-text');
        const btnLoader = button.querySelector('.btn-loader');

        btnText.style.display = 'none';
        btnLoader.style.display = 'inline-block';
        button.disabled = true;
      });
    }

    // Password validation
    function setupPasswordValidation() {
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

      });

      // Confirm password validation
      document.getElementById('confirm_password').addEventListener('input', function() {
        const password = document.getElementById('password').value;
        const confirmPassword = this.value;
      });
    }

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

      const container = document.getElementById('toast-container');
      container.appendChild(notification);

      setTimeout(() => {
        notification.classList.add('show');
        startProgressBar(notification, duration);
      }, 100);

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

    // Initialize notifications
    document.addEventListener('DOMContentLoaded', function() {
      const initialSuccess = document.getElementById('initial-success');
      const initialError = document.getElementById('initial-error');

      if (initialSuccess) {
        startProgressBar(initialSuccess, 6000);
        setTimeout(() => {
          dismissNotification(initialSuccess);
        }, 6000);
      }

      if (initialError) {
        startProgressBar(initialError, 6000);
        setTimeout(() => {
          dismissNotification(initialError);
        }, 6000);
      }
    });
  </script>
</body>

</html>