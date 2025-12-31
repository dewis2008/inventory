<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Resend Verification Email - BizzHub</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <link rel="stylesheet" href="/inventory/public/css/forgot-password.css">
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

    <!-- Right Side - Resend Verification Form -->
    <div class="split-right">
      <div class="forgot-password-container">
        <div class="forgot-password-header">
          <h1>Resend Verification Email</h1>
          <p>Enter your email address to receive a new verification link</p>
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

        <form method="POST" action="/inventory/public/resend-verification" id="resendVerificationForm">
          <?php
          require_once __DIR__ . '/../../../vendor/autoload.php';
          require_once __DIR__ . '/../../Middleware/CsrfMiddleware.php';
          echo \App\Middleware\CsrfMiddleware::getTokenField();
          ?>
          <div class="form-group">
            <label for="email">Email Address</label>
            <div class="input-group">
              <span class="input-group-text">
                <i class="fas fa-envelope"></i>
              </span>
              <input type="email" class="form-control <?php echo isset($errors['email']) ? 'is-invalid' : ''; ?>" id="email" name="email"
                placeholder="Enter your registered email address" autofocus required
                value="<?php echo htmlspecialchars($formData['email'] ?? $_GET['email'] ?? $_POST['email'] ?? ''); ?>">
            </div>
            <?php if (isset($errors['email'])): ?>
              <div class="field-error">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($errors['email']) ?>
              </div>
            <?php endif; ?>
          </div>

          <button type="submit" class="btn btn-forgot-password" id="resendButton">
            <span class="btn-text"><i class="fas fa-paper-plane"></i> Resend Verification Email</span>
            <span class="btn-loader" style="display: none;">
              <i class="fas fa-spinner fa-spin"></i> Sending...
            </span>
          </button>
        </form>

        <div class="auth-links">
          <p><a href="/inventory/public/login"><i class="fas fa-arrow-left"></i> Back to Login</a></p>
          <p style="margin-top: 0.5rem;"><a href="/inventory/public/register"><i class="fas fa-user-plus"></i> Create New Account</a></p>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Initialize form functionality
    document.addEventListener('DOMContentLoaded', function() {
      setupFormSubmit();
    });

    // Setup form submission with loading state
    function setupFormSubmit() {
      const form = document.getElementById('resendVerificationForm');
      const button = document.getElementById('resendButton');

      form.addEventListener('submit', function() {
        const btnText = button.querySelector('.btn-text');
        const btnLoader = button.querySelector('.btn-loader');

        btnText.style.display = 'none';
        btnLoader.style.display = 'inline-block';
        button.disabled = true;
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