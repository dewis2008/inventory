<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - Inventory Management System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <link rel="stylesheet" href="/inventory/public/css/login.css">
  <link rel="stylesheet" href="/inventory/public/css/account-deletion-notifications.css">
</head>

<body>
  <div class="login-container">
    <div class="login-header">
      <h1><i class="fas fa-boxes"></i> Inventory System</h1>
      <p>Sign in to your account</p>
    </div>

    <!-- Toast Notification Container -->
    <div id="toast-container" class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1060;"></div>

    <?php if (isset($error)): ?>
      <div id="initial-error" class="notification notification-error" role="alert">
        <div class="notification-icon">
          <i class="fas fa-exclamation-circle"></i>
        </div>
        <div class="notification-content">
          <div class="notification-title">Authentication Failed</div>
          <div class="notification-message">
            <?php if (strpos($error, '<br>') !== false): ?>
              <?php
              $errors = explode('<br>', $error);
              foreach ($errors as $index => $singleError):
                $singleError = trim($singleError);
                if (!empty($singleError)):
              ?>
                  <div class="message-item"><?= htmlspecialchars($singleError) ?></div>
              <?php
                endif;
              endforeach;
              ?>
            <?php else: ?>
              <?= htmlspecialchars($error) ?>
            <?php endif; ?>
          </div>
        </div>
        <button type="button" class="notification-close" onclick="dismissNotification(this.parentElement)">
          <i class="fas fa-times"></i>
        </button>
        <div class="notification-progress"></div>
      </div>
    <?php endif; ?>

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

    <form method="POST" action="/inventory/public/login" id="loginForm" autocomplete="off">
      <div class="form-group">
        <label for="username">Username or Email</label>
        <div class="input-group">
          <span class="input-group-text">
            <i class="fas fa-user"></i>
          </span>
          <input type="text" class="form-control" id="username" name="username"
            placeholder="Enter your username or email" autocomplete="off" required>
        </div>
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <div class="input-group">
          <span class="input-group-text">
            <i class="fas fa-lock"></i>
          </span>
          <input type="password" class="form-control" id="password" name="password"
            placeholder="Enter your password" autocomplete="off" required>
          <button type="button" class="password-toggle" onclick="togglePassword()">
            <i class="fas fa-eye" id="toggleIcon"></i>
          </button>
        </div>
      </div>

      <button type="submit" class="btn btn-login">
        <i class="fas fa-sign-in-alt"></i> Sign In
      </button>
    </form>

    <div class="auth-links">
      <p>Don't have an account? <a href="/inventory/public/register">Create one here</a></p>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Initialize form functionality
    document.addEventListener('DOMContentLoaded', function() {
      setupEnterKeyNavigation();
      clearFormOnLoad();
    });

    // Clear form inputs when page loads
    function clearFormOnLoad() {
      setTimeout(() => {
        document.getElementById('username').value = '';
        document.getElementById('password').value = '';
      }, 100);
    }

    function setupEnterKeyNavigation() {
      const formInputs = document.querySelectorAll('input[type="text"], input[type="password"]');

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

    function togglePassword() {
      const passwordInput = document.getElementById('password');
      const toggleIcon = document.getElementById('toggleIcon');

      if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        toggleIcon.className = 'fas fa-eye-slash';
      } else {
        passwordInput.type = 'password';
        toggleIcon.className = 'fas fa-eye';
      }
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
      const initialError = document.getElementById('initial-error');
      const initialSuccess = document.getElementById('initial-success');

      if (initialError) {
        startProgressBar(initialError, 6000);
        setTimeout(() => {
          dismissNotification(initialError);
        }, 6000);
      }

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
                  
                  <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <strong>Deletion Complete</strong><br>
                    All your data including inventory database, products, categories, suppliers, and uploaded files have been completely removed from our system.
                  </div>
                  
                  <?php if (!empty($details)): ?>
                  <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    <strong>Deletion Details:</strong><br>
                    <small><?php echo htmlspecialchars($details); ?></small>
                  </div>
                  <?php endif; ?>
                  
                  <div style="margin-top: 20px; padding: 15px; background-color: #f8f9fa; border-radius: 8px; border-left: 4px solid #007bff;">
                    <i class="fas fa-heart" style="color: #007bff;"></i>
                    <strong>Thank you for using our inventory management system.</strong><br>
                    <small>We hope to serve you again in the future!</small>
                  </div>
                 </div>`,
          icon: "success",
          confirmButtonText: "OK",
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