<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - BizzHub</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <link rel="stylesheet" href="/inventory/public/css/login.css">
  <link rel="stylesheet" href="/inventory/public/css/account-deletion-notifications.css">
  <link rel="stylesheet" href="/inventory/public/css/oauth-buttons.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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

    <!-- Right Side - Login Form -->
    <div class="split-right">
      <div class="login-container">
        <div class="login-header">
          <h1>Welcome Back</h1>
          <p>Sign in to your account</p>
        </div>

        <?php if (isset($success)): ?>
          <div id="initial-success" class="notification notification-success" role="alert">
            <div class="notification-icon">
              <i class="fas fa-check-circle"></i>
            </div>
            <div class="notification-content">
              <div class="notification-title">Success</div>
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

        <!-- OAuth Login Buttons -->
        <div class="oauth-section">
          <div class="oauth-buttons">
            <a href="/inventory/public/auth/google" class="oauth-btn oauth-btn-google">
              <svg class="google-icon-svg" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4" />
                <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853" />
                <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05" />
                <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335" />
              </svg>
              Continue with Google
            </a>
            <a href="/inventory/public/auth/facebook" class="oauth-btn oauth-btn-facebook">
              <i class="fab fa-facebook-f"></i>
              Continue with Facebook
            </a>
          </div>
        </div>

        <!-- OR Divider -->
        <div class="oauth-divider">
          <span>OR</span>
        </div>

        <form method="POST" action="/inventory/public/login" id="loginForm" autocomplete="off">
          <div class="form-group">
            <label for="email">Email</label>
            <div class="input-group">
              <span class="input-group-text">
                <i class="fas fa-envelope"></i>
              </span>
              <input type="email" class="form-control <?php echo isset($errors['email']) ? 'is-invalid' : ''; ?>" id="email" name="email"
                placeholder="Enter your email" autocomplete="off" autofocus value="<?php echo htmlspecialchars($formData['email'] ?? $_POST['email'] ?? ''); ?>">
            </div>
            <?php if (isset($errors['email'])): ?>
              <div class="field-error">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($errors['email']) ?>
              </div>
            <?php endif; ?>
          </div>

          <div class="form-group">
            <label for="password">Password</label>
            <div class="input-group">
              <span class="input-group-text">
                <i class="fas fa-lock"></i>
              </span>
              <input type="password" class="form-control <?php echo isset($errors['password']) ? 'is-invalid' : ''; ?>" id="password" name="password"
                placeholder="Enter your password" autocomplete="off">
              <button type="button" class="password-toggle" onclick="togglePassword('password', 'toggleIconLogin')">
                <i class="fas fa-eye" id="toggleIconLogin"></i>
              </button>
            </div>
            <?php if (isset($errors['password'])): ?>
              <div class="field-error">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($errors['password']) ?>
              </div>
            <?php endif; ?>
          </div>

          <div class="form-options">
            <div class="remember-me">
              <input type="checkbox" id="remember_me" name="remember_me" value="1">
              <label for="remember_me">Remember me</label>
            </div>
            <a href="/inventory/public/forgot-password" class="forgot-password">Forgot Password?</a>
          </div>

          <?php if (isset($errors['general'])): ?>
            <div class="general-error">
              <i class="fas fa-exclamation-triangle"></i>
              <?= htmlspecialchars($errors['general']) ?>
              <?php if (isset($emailNotVerified) && $emailNotVerified): ?>
                <div class="resend-verification-prompt">
                  <a href="/inventory/public/resend-verification<?= isset($unverifiedEmail) ? '?email=' . urlencode($unverifiedEmail) : '' ?>">
                    <i class="fas fa-paper-plane"></i> Resend verification email
                  </a>
                </div>
              <?php endif; ?>
            </div>
          <?php endif; ?>

          <button type="submit" class="btn btn-login" id="loginButton">
            <span class="btn-text"><i class="fas fa-sign-in-alt"></i> Sign In</span>
            <span class="btn-loader" style="display: none;">
              <i class="fas fa-spinner fa-spin"></i> Signing in...
            </span>
          </button>
        </form>

        <div class="auth-links">
          <p>Don't have an account? <a href="/inventory/public/register">Create one here</a></p>
          <p style="margin-top: 8px; font-size: 0.9em;">
            Didn't receive the verification email? <a href="/inventory/public/resend-verification">Resend verification email</a>
          </p>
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
      setupEnterKeyNavigation();
      clearFormOnLoad();
      setupFormSubmit();
    });

    // Clear form inputs when page loads (only if no errors)
    function clearFormOnLoad() {
      // Only clear form if there are no validation errors and no preserved form data
      const hasErrors = document.querySelector('.field-error, .general-error');
      const emailField = document.getElementById('email');
      const hasPreservedEmail = emailField.value.trim() !== '';

      if (!hasErrors && !hasPreservedEmail) {
        setTimeout(() => {
          emailField.value = '';
          document.getElementById('password').value = '';
        }, 100);
      } else {
        // If there are errors or preserved data, only clear the password for security
        setTimeout(() => {
          document.getElementById('password').value = '';
        }, 100);
      }
    }

    function setupEnterKeyNavigation() {
      const formInputs = document.querySelectorAll('input[type="email"], input[type="password"]');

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
              document.getElementById('loginForm').submit();
            }
          }
        });
      });
    }

    // Setup form submission with loading state
    function setupFormSubmit() {
      const form = document.getElementById('loginForm');
      const button = document.getElementById('loginButton');

      form.addEventListener('submit', function() {
        // Show loading state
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

    // Initialize notifications
    document.addEventListener('DOMContentLoaded', function() {
      // Handle initial notifications - they're already visible, just start progress bar and auto-dismiss
      const initialSuccess = document.getElementById('initial-success');

      if (initialSuccess) {
        startProgressBar(initialSuccess, 6000);
        setTimeout(() => {
          dismissNotification(initialSuccess);
        }, 6000);
      }

      // Handle SweetAlert messages from account deletion
      <?php if (isset($swal_success) && $swal_success && isset($swal_message)): ?>
        <?php
        $messageParts = explode('|', $swal_message);
        $title = $messageParts[0] ?? 'Account Successfully Deleted';
        $message = $messageParts[1] ?? 'Your account has been permanently deleted.';
        $details = $messageParts[2] ?? '';
        ?>
        Swal.fire({
          title: "✅ <?php echo htmlspecialchars($title); ?>",
          html: `<div class="account-deletion-success">
                  <p><strong><?php echo htmlspecialchars($message); ?></strong></p>
                  
                  <div style="margin-top: 20px; padding: 15px; background-color: #f8f9fa; border-radius: 8px; border-left: 4px solid #1976d2;">
                    <i class="fas fa-heart" style="color: #1976d2;"></i>
                    <strong>Thank you for using our inventory management system.</strong><br>
                    <small>We hope to serve you again in the future!</small>
                  </div>
                 </div>`,
          icon: "success",
          confirmButtonText: "OK",
          confirmButtonColor: "#1976d2",
          allowOutsideClick: false,
          width: 650,
          padding: "2.5em",
          customClass: {
            popup: "account-deletion-success-popup",
            title: "text-success",
            confirmButton: "btn btn-success btn-lg",
          },
        });
      <?php elseif (isset($swal_error) && $swal_error && isset($swal_message)): ?>
        <?php
        $messageParts = explode('|', $swal_message);
        $title = $messageParts[0] ?? 'Account Deletion Failed';
        $message = $messageParts[1] ?? 'An error occurred during account deletion.';
        $details = $messageParts[2] ?? '';
        ?>
        Swal.fire({
          title: "❌ <?php echo htmlspecialchars($title); ?>",
          html: `<div class="account-deletion-error">
                  <p><strong><?php echo htmlspecialchars($message); ?></strong></p>
                  
                  <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Deletion Failed</strong><br>
                    Your account data remains intact and no changes have been made.
                  </div>
                  
                  <?php if (!empty($details)): ?>
                  <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    <strong>Next Steps:</strong><br>
                    <small><?php echo htmlspecialchars($details); ?></small>
                  </div>
                  <?php endif; ?>
                 </div>`,
          icon: "error",
          confirmButtonText: "OK",
          width: 650,
          padding: "2.5em",
          customClass: {
            popup: "account-deletion-error-popup",
            title: "text-danger",
            confirmButton: "btn btn-danger btn-lg",
          },
        });
      <?php endif; ?>
    });
  </script>
</body>

</html>