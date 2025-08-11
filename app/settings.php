<?php
$pageTitle = "Settings";
include __DIR__ . '/Views/layouts/header.php';
include __DIR__ . '/Views/layouts/sidenav.php';
?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/settings.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/account-deletion-notifications.css">

<?php
// Get current user information
use App\Controllers\AuthController;

AuthController::requireLogin();
$currentUser = AuthController::getCurrentUser();
?>

<div class="main">
  <div class="settings-container">
    <h1><i class="fas fa-cog"></i> Account Settings</h1>

    <!-- Account Information Section -->
    <div class="settings-section">
      <h2><i class="fas fa-user"></i> Account Information</h2>
      <div class="account-info">
        <div class="info-item">
          <label>Username:</label>
          <span><?php echo htmlspecialchars($currentUser['username'] ?? 'N/A'); ?></span>
        </div>
        <div class="info-item">
          <label>Email:</label>
          <span><?php echo htmlspecialchars($currentUser['email'] ?? 'N/A'); ?></span>
        </div>
        <div class="info-item">
          <label>Full Name:</label>
          <span><?php echo htmlspecialchars(($currentUser['first_name'] ?? '') . ' ' . ($currentUser['last_name'] ?? '')); ?></span>
        </div>
        <div class="info-item">
          <label>Account Created:</label>
          <span><?php echo isset($currentUser['created_at']) ? date('F j, Y', strtotime($currentUser['created_at'])) : 'N/A'; ?></span>
        </div>
      </div>
    </div>

    <!-- Data Management Section -->
    <div class="settings-section">
      <h2><i class="fas fa-database"></i> Data Management</h2>
      <div class="data-actions">
        <a href="/inventory/scripts/web_data_generator_menu.php" class="btn btn-secondary" target="_blank">
          <i class="fas fa-dice"></i> Sample Data Generator
        </a>
        <p class="help-text">Generate sample data for testing and demonstration purposes</p>
      </div>
    </div>

    <!-- Danger Zone -->
    <div class="settings-section danger-zone">
      <h2><i class="fas fa-exclamation-triangle"></i> Danger Zone</h2>
      <div class="danger-content">
        <div class="warning-box">
          <h3><i class="fas fa-trash-alt"></i> Delete Account</h3>
          <p><strong>Warning:</strong> This action cannot be undone. Deleting your account will:</p>
          <ul>
            <li><i class="fas fa-database"></i> Permanently delete your entire inventory database</li>
            <li><i class="fas fa-boxes"></i> Remove all products, categories, suppliers, and stock movements</li>
            <li><i class="fas fa-images"></i> Delete all uploaded images and files</li>
            <li><i class="fas fa-history"></i> Remove all activity logs and notifications</li>
            <li><i class="fas fa-user-times"></i> Cancel your account completely</li>
          </ul>
          <button id="deleteAccountBtn" class="btn btn-danger">
            <i class="fas fa-trash-alt"></i> Delete My Account
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Delete Account Confirmation Modal -->
  <div id="deleteAccountModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3><i class="fas fa-exclamation-triangle"></i> Confirm Account Deletion</h3>
        <span class="close" id="closeModal">&times;</span>
      </div>
      <div class="modal-body">
        <div class="warning-message">
          <p><strong><i class="fas fa-exclamation-circle"></i> FINAL WARNING <i class="fas fa-exclamation-circle"></i></strong></p>
          <p>You are about to permanently delete your entire account and all associated data. This action <strong>CANNOT BE UNDONE</strong>.</p>

          <div class="deletion-details">
            <h4>What will be deleted:</h4>
            <ul>
              <li><i class="fas fa-check"></i> Your entire personal inventory database</li>
              <li><i class="fas fa-check"></i> All products, categories, and suppliers</li>
              <li><i class="fas fa-check"></i> All stock movements and history</li>
              <li><i class="fas fa-check"></i> All uploaded images and files</li>
              <li><i class="fas fa-check"></i> All activity logs and notifications</li>
              <li><i class="fas fa-check"></i> Your user account and login credentials</li>
            </ul>
          </div>

          <form id="deleteAccountForm" method="POST" action="/inventory/public/account/delete">
            <div class="form-group">
              <label for="password">Enter your password to confirm:</label>
              <input type="password" id="password" name="password" required class="form-control">
            </div>

            <div class="form-group">
              <label for="confirmation">Type "DELETE" to confirm:</label>
              <input type="text" id="confirmation" name="confirmation" required class="form-control" placeholder="DELETE">
            </div>

            <div class="checkbox-group">
              <input type="checkbox" id="understand" required>
              <label for="understand">I understand that this action cannot be undone and all my data will be permanently lost</label>
            </div>

            <div class="modal-actions">
              <button type="button" class="btn btn-secondary" id="cancelDelete">
                <i class="fas fa-times"></i> Cancel
              </button>
              <button type="submit" class="btn btn-danger" id="confirmDelete" disabled>
                <i class="fas fa-trash-alt"></i> Delete Account
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    const deleteAccountBtn = document.getElementById('deleteAccountBtn');
    const deleteAccountModal = document.getElementById('deleteAccountModal');
    const closeModal = document.getElementById('closeModal');
    const cancelDelete = document.getElementById('cancelDelete');
    const deleteAccountForm = document.getElementById('deleteAccountForm');
    const confirmationInput = document.getElementById('confirmation');
    const understandCheckbox = document.getElementById('understand');
    const confirmDeleteBtn = document.getElementById('confirmDelete');

    // Show modal
    deleteAccountBtn.addEventListener('click', function() {
      deleteAccountModal.style.display = 'block';
    });

    // Close modal
    function closeModalFunction() {
      deleteAccountModal.style.display = 'none';
      deleteAccountForm.reset();
      confirmDeleteBtn.disabled = true;
    }

    closeModal.addEventListener('click', closeModalFunction);
    cancelDelete.addEventListener('click', closeModalFunction);

    // Close modal when clicking outside
    window.addEventListener('click', function(event) {
      if (event.target === deleteAccountModal) {
        closeModalFunction();
      }
    });

    // Enable/disable delete button based on form validation
    function validateForm() {
      const confirmationValue = confirmationInput.value.trim();
      const isChecked = understandCheckbox.checked;
      const passwordValue = document.getElementById('password').value.trim();

      confirmDeleteBtn.disabled = !(
        confirmationValue === 'DELETE' &&
        isChecked &&
        passwordValue.length > 0
      );
    }

    confirmationInput.addEventListener('input', validateForm);
    understandCheckbox.addEventListener('change', validateForm);
    document.getElementById('password').addEventListener('input', validateForm);

    // Handle form submission
    deleteAccountForm.addEventListener('submit', function(e) {
      e.preventDefault();

      // Final confirmation with enhanced SweetAlert
      Swal.fire({
        title: '🚨 ACCOUNT DELETION WARNING 🚨',
        html: `
          <div style="text-align: left; padding: 20px; background: #fff3cd; border-radius: 8px; margin: 10px 0;">
            <h5 style="color: #856404; margin-bottom: 15px;">
              <i class="fas fa-exclamation-triangle"></i> PERMANENT DATA LOSS WARNING
            </h5>
            <p style="color: #856404; margin-bottom: 10px;">
              You are about to <strong>permanently delete</strong> your entire account and all associated data:
            </p>
            <ul style="color: #856404; margin-bottom: 15px; padding-left: 20px;">
              <li>Your entire personal inventory database</li>
              <li>All products, categories, and suppliers</li>
              <li>All stock movements and history</li>
              <li>All uploaded images and files</li>
              <li>All activity logs and notifications</li>
              <li>Your user account and login credentials</li>
            </ul>
            <div style="background: #f8d7da; padding: 15px; border-radius: 5px; border-left: 4px solid #dc3545;">
              <p style="color: #721c24; font-weight: bold; margin: 0; text-align: center;">
                ⚠️ THIS ACTION CANNOT BE UNDONE! ⚠️
              </p>
            </div>
          </div>
        `,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, Delete Everything Forever!',
        cancelButtonText: 'Cancel - Keep My Account Safe',
        reverseButtons: true,
        allowOutsideClick: false,
        allowEscapeKey: false,
        focusCancel: true,
        customClass: {
          popup: 'account-deletion-warning',
          confirmButton: 'btn btn-danger btn-lg',
          cancelButton: 'btn btn-secondary btn-lg'
        }
      }).then((result) => {
        if (result.isConfirmed) {
          // Show enhanced processing notification
          showAccountDeletionProgress();

          // Submit the form after showing progress
          setTimeout(() => {
            deleteAccountForm.submit();
          }, 2500);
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
                <span class="step-status"><i class="fas fa-spinner fa-spin text-primary"></i></span>
              </div>
              <div class="step" id="step-2">
                <span class="step-icon">🔐</span>
                <span class="step-text">Clearing user sessions</span>
                <span class="step-status"><i class="fas fa-clock text-muted"></i></span>
              </div>
              <div class="step" id="step-3">
                <span class="step-icon">🗑️</span>
                <span class="step-text">Removing database and files</span>
                <span class="step-status"><i class="fas fa-clock text-muted"></i></span>
              </div>
              <div class="step" id="step-4">
                <span class="step-icon">🧹</span>
                <span class="step-text">Cleaning up uploaded files</span>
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
              <small><i class="fas fa-info-circle"></i> Please wait while we permanently delete your account and all associated data...</small>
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
        }, index * 400);
      });
    }
  });
</script>

<?php include __DIR__ . '/Views/layouts/footer.php'; ?>