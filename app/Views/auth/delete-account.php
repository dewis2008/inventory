<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Delete Account - Inventory Management System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <link rel="stylesheet" href="/inventory/public/css/account-deletion-notifications.css">
  <style>
    .delete-container {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      padding: 20px;
    }

    .delete-card {
      background: white;
      border-radius: 20px;
      box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
      padding: 40px;
      max-width: 600px;
      width: 100%;
      text-align: center;
    }

    .danger-icon {
      font-size: 4rem;
      color: #dc3545;
      margin-bottom: 20px;
    }

    .warning-box {
      background: #fff3cd;
      border: 1px solid #ffeaa7;
      border-radius: 10px;
      padding: 20px;
      margin: 20px 0;
      text-align: left;
    }

    .warning-box h5 {
      color: #856404;
      margin-bottom: 15px;
    }

    .warning-box ul {
      color: #856404;
      margin-bottom: 0;
    }

    .form-group {
      margin-bottom: 20px;
      text-align: left;
    }

    .form-control {
      border-radius: 10px;
      border: 2px solid #e9ecef;
      padding: 12px 15px;
      font-size: 16px;
      transition: all 0.3s ease;
    }

    .form-control:focus {
      border-color: #dc3545;
      box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
    }

    .btn-danger {
      background: linear-gradient(135deg, #dc3545, #c82333);
      border: none;
      border-radius: 10px;
      padding: 12px 30px;
      font-weight: 600;
      transition: all 0.3s ease;
      width: 100%;
    }

    .btn-danger:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(220, 53, 69, 0.4);
    }

    .btn-secondary {
      border-radius: 10px;
      padding: 12px 30px;
      font-weight: 600;
      transition: all 0.3s ease;
      width: 100%;
      margin-bottom: 10px;
    }

    .confirmation-input {
      font-family: 'Courier New', monospace;
      font-weight: bold;
      text-align: center;
      font-size: 18px;
      color: #dc3545;
    }

    .danger-text {
      color: #dc3545;
      font-weight: bold;
    }

    .steps-list {
      list-style: none;
      padding: 0;
      counter-reset: step-counter;
    }

    .steps-list li {
      counter-increment: step-counter;
      margin-bottom: 10px;
      position: relative;
      padding-left: 30px;
    }

    .steps-list li::before {
      content: counter(step-counter);
      position: absolute;
      left: 0;
      top: 0;
      background: #dc3545;
      color: white;
      width: 20px;
      height: 20px;
      border-radius: 50%;
      font-size: 12px;
      font-weight: bold;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    /* Account Deletion Progress Styles */
    .account-deletion-progress {
      text-align: left;
      max-width: 500px;
      margin: 0 auto;
    }

    .deletion-steps {
      margin-bottom: 20px;
    }

    .step {
      display: flex;
      align-items: center;
      padding: 10px 0;
      border-bottom: 1px solid #f0f0f0;
      transition: all 0.3s ease;
    }

    .step:last-child {
      border-bottom: none;
    }

    .step-icon {
      font-size: 1.2em;
      width: 30px;
      text-align: center;
      margin-right: 15px;
    }

    .step-text {
      flex: 1;
      font-weight: 500;
    }

    .step-status {
      width: 25px;
      text-align: center;
    }

    .step.active {
      background-color: #f8f9fa;
      border-radius: 5px;
      padding: 12px;
      margin: 2px 0;
    }

    .step.completed {
      background-color: #d4edda;
    }

    /* Progress bar animation fix */
    #deletion-progress-bar {
      transition: width 0.6s ease-in-out !important;
    }

    /* Custom SweetAlert Styles */
    .account-deletion-warning {
      border-radius: 15px !important;
    }

    .account-deletion-success .swal2-popup {
      border-radius: 15px !important;
      border: 3px solid #28a745 !important;
    }

    .account-deletion-error .swal2-popup {
      border-radius: 15px !important;
      border: 3px solid #dc3545 !important;
    }
  </style>
</head>

<body>
  <div class="delete-container">
    <div class="delete-card">
      <div class="danger-icon">
        <i class="fas fa-exclamation-triangle"></i>
      </div>

      <h2 class="danger-text mb-3">⚠️ DELETE ACCOUNT ⚠️</h2>
      <p class="lead mb-4">You are about to permanently delete your account and all associated data.</p>

      <?php if (isset($error)): ?>
        <div class="alert alert-danger" role="alert">
          <i class="fas fa-exclamation-circle me-2"></i>
          <?= $error ?>
        </div>
      <?php endif; ?>

      <div class="warning-box">
        <h5><i class="fas fa-skull-crossbones me-2"></i>PERMANENT DATA LOSS WARNING</h5>
        <p><strong>This action cannot be undone!</strong> The following will be permanently deleted:</p>
        <ul class="steps-list">
          <li>Your personal inventory database</li>
          <li>All products, categories, and suppliers</li>
          <li>All stock movements and history</li>
          <li>All uploaded images and files</li>
          <li>Your user account and login credentials</li>
          <li>All session data and preferences</li>
        </ul>
      </div>

      <form method="POST" action="/inventory/public/account/delete" id="deleteForm">
        <div class="form-group">
          <label for="password" class="form-label">
            <i class="fas fa-lock me-2"></i>Confirm Your Password
          </label>
          <input type="password" class="form-control" id="password" name="password"
            placeholder="Enter your current password" required>
        </div>

        <div class="form-group">
          <label for="confirmation" class="form-label">
            <i class="fas fa-keyboard me-2"></i>Type <span class="danger-text">"DELETE"</span> to confirm
          </label>
          <input type="text" class="form-control confirmation-input" id="confirmation" name="confirmation"
            placeholder="Type DELETE here" required>
        </div>

        <div class="d-grid gap-2">
          <button type="button" class="btn btn-secondary" onclick="window.history.back()">
            <i class="fas fa-arrow-left me-2"></i>Cancel - Keep My Account
          </button>
          <button type="submit" class="btn btn-danger" id="deleteButton" disabled>
            <i class="fas fa-trash-alt me-2"></i>DELETE MY ACCOUNT PERMANENTLY
          </button>
        </div>
      </form>

      <div class="mt-4 text-muted">
        <small>
          <i class="fas fa-info-circle me-1"></i>
          Need help? Contact support before deleting your account.
        </small>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const passwordInput = document.getElementById('password');
      const confirmationInput = document.getElementById('confirmation');
      const deleteButton = document.getElementById('deleteButton');
      const deleteForm = document.getElementById('deleteForm');

      function checkFormValidity() {
        const passwordValid = passwordInput.value.length > 0;
        const confirmationValid = confirmationInput.value === 'DELETE';

        deleteButton.disabled = !(passwordValid && confirmationValid);

        if (confirmationValid) {
          confirmationInput.style.borderColor = '#28a745';
          confirmationInput.style.backgroundColor = '#d4edda';
        } else {
          confirmationInput.style.borderColor = '#dc3545';
          confirmationInput.style.backgroundColor = confirmationInput.value.length > 0 ? '#f8d7da' : '';
        }
      }

      passwordInput.addEventListener('input', checkFormValidity);
      confirmationInput.addEventListener('input', checkFormValidity);

      deleteForm.addEventListener('submit', function(e) {
        e.preventDefault();

        // Enhanced confirmation with SweetAlert
        Swal.fire({
          title: '⚠️ FINAL WARNING ⚠️',
          html: `
            <div style="text-align: left; padding: 20px; background: #fff3cd; border-radius: 8px; margin: 10px 0;">
              <h5 style="color: #856404; margin-bottom: 15px;">
                <i class="fas fa-exclamation-triangle"></i> PERMANENT DATA LOSS
              </h5>
              <p style="color: #856404; margin-bottom: 10px;">
                You are about to <strong>permanently delete</strong> your account and all associated data:
              </p>
              <ul style="color: #856404; margin-bottom: 15px; padding-left: 20px;">
                <li>Your personal inventory database</li>
                <li>All products, categories, and suppliers</li>
                <li>All stock movements and history</li>
                <li>All uploaded images and files</li>
                <li>Your user account and login credentials</li>
              </ul>
              <p style="color: #d33; font-weight: bold; text-align: center; margin-bottom: 0;">
                THIS ACTION CANNOT BE UNDONE!
              </p>
            </div>
          `,
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#dc3545',
          cancelButtonColor: '#6c757d',
          confirmButtonText: 'Yes, Delete Everything!',
          cancelButtonText: 'Cancel - Keep My Account',
          reverseButtons: true,
          allowOutsideClick: false,
          allowEscapeKey: false,
          focusCancel: true,
          customClass: {
            popup: 'account-deletion-warning',
            confirmButton: 'btn btn-danger',
            cancelButton: 'btn btn-secondary'
          }
        }).then((result) => {
          if (result.isConfirmed) {
            showAccountDeletionProgress();
          }
        });
      });

      // Method to show account deletion progress
      function showAccountDeletionProgress() {
        Swal.fire({
          title: '🔄 Deleting Your Account...',
          html: `
            <div class="account-deletion-progress">
              <div class="deletion-steps">
                <div class="step" id="step-1">
                  <span class="step-icon">⏳</span>
                  <span class="step-text">Validating deletion request</span>
                  <span class="step-status"><i class="fas fa-spinner fa-spin"></i></span>
                </div>
                <div class="step" id="step-2">
                  <span class="step-icon">🗑️</span>
                  <span class="step-text">Removing database and files</span>
                  <span class="step-status"><i class="fas fa-clock text-muted"></i></span>
                </div>
                <div class="step" id="step-3">
                  <span class="step-icon">🧹</span>
                  <span class="step-text">Cleaning up uploaded files</span>
                  <span class="step-status"><i class="fas fa-clock text-muted"></i></span>
                </div>
                <div class="step" id="step-4">
                  <span class="step-icon">📊</span>
                  <span class="step-text">Updating system records</span>
                  <span class="step-status"><i class="fas fa-clock text-muted"></i></span>
                </div>
                <div class="step" id="step-5">
                  <span class="step-icon">✅</span>
                  <span class="step-text">Finalizing account deletion</span>
                  <span class="step-status"><i class="fas fa-clock text-muted"></i></span>
                </div>
              </div>
              <div class="progress mt-3">
                <div class="progress-bar progress-bar-striped progress-bar-animated bg-danger" 
                     role="progressbar" style="width: 0%" id="deletion-progress-bar"></div>
              </div>
              <p class="text-muted mt-2">
                <small>Please wait while we permanently delete your account and all associated data...</small>
              </p>
            </div>
          `,
          allowOutsideClick: false,
          allowEscapeKey: false,
          showConfirmButton: false,
          willOpen: () => {
            animateDeletionSteps();
          }
        });

        // Submit the form after showing progress
        setTimeout(() => {
          document.getElementById('deleteForm').submit();
        }, 3000);
      }

      // Animate deletion steps
      function animateDeletionSteps() {
        const steps = ['step-1', 'step-2', 'step-3', 'step-4', 'step-5'];
        const progressBar = document.getElementById('deletion-progress-bar');

        // Initialize progress bar
        if (progressBar) {
          progressBar.style.width = '0%';
        }

        steps.forEach((stepId, index) => {
          setTimeout(() => {
            const step = document.getElementById(stepId);
            if (step) {
              step.classList.add('active');
              step.querySelector('.step-status').innerHTML = '<i class="fas fa-spinner fa-spin text-primary"></i>';

              setTimeout(() => {
                step.querySelector('.step-status').innerHTML = '<i class="fas fa-check text-success"></i>';
                step.classList.add('completed');
              }, 400);
            }

            // Update progress bar with animation
            if (progressBar) {
              const progress = ((index + 1) / steps.length) * 100;
              setTimeout(() => {
                progressBar.style.width = progress + '%';
              }, 100);
            }
          }, index * 500);
        });
      }

      // Prevent accidental form submission on Enter
      document.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' && e.target.tagName !== 'BUTTON') {
          e.preventDefault();
        }
      });
    });
  </script>
</body>

</html>