<?php
$pageTitle = "Settings";
include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/sidenav.php';
?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/settings.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/account-deletion-notifications.css">

<?php
$currentUser = $currentUser ?? [];
?>

<div class="main">
  <div class="settings-header">
    <h1><i class="fas fa-cog"></i> Account Settings</h1>

    <div class="settings-tabs" role="tablist" aria-label="Settings navigation">
      <button
        type="button"
        class="tab-button active"
        data-tab="tab-account"
        role="tab"
        aria-selected="true"
        aria-controls="tab-account"
        id="tab-account-button">
        <i class="fas fa-user"></i>
        Account Information
      </button>
      <button
        type="button"
        class="tab-button"
        data-tab="tab-inventory"
        role="tab"
        aria-selected="false"
        aria-controls="tab-inventory"
        id="tab-inventory-button"
        tabindex="-1">
        <i class="fas fa-boxes"></i>
        Inventory Settings
      </button>
      <button
        type="button"
        class="tab-button"
        data-tab="tab-data"
        role="tab"
        aria-selected="false"
        aria-controls="tab-data"
        id="tab-data-button"
        tabindex="-1">
        <i class="fas fa-database"></i>
        Data Management
      </button>
      <button
        type="button"
        class="tab-button"
        data-tab="tab-danger"
        role="tab"
        aria-selected="false"
        aria-controls="tab-danger"
        id="tab-danger-button"
        tabindex="-1">
        <i class="fas fa-exclamation-triangle"></i>
        Danger Zone
      </button>
    </div>
  </div>

  <div class="settings-container">
    <div class="tab-panels">
      <section
        id="tab-account"
        class="settings-section tab-panel active"
        role="tabpanel"
        aria-labelledby="tab-account-button"
        aria-hidden="false">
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
      </section>

      <section
        id="tab-inventory"
        class="settings-section tab-panel"
        role="tabpanel"
        aria-labelledby="tab-inventory-button"
        aria-hidden="true"
        hidden>
        <h2><i class="fas fa-boxes"></i> Inventory Settings</h2>
        <div class="inventory-settings">
          <div class="settings-group">
            <h3><i class="fas fa-chart-line"></i> Stock Threshold</h3>
            <p class="help-text">Configure low stock threshold</p>
            <div class="form-group">
              <label for="low-stock-threshold">Low Stock Threshold:</label>
              <input type="number" id="low-stock-threshold" class="form-control" placeholder="10" min="0" value="<?php echo htmlspecialchars($settings['low_stock_threshold'] ?? 25); ?>">
            </div>
          </div>

          <div class="settings-group">
            <h3><i class="fas fa-tags"></i> Product Display</h3>
            <p class="help-text">Customize how products are displayed across the application</p>
            <div class="form-group">
              <label for="default-currency">Default Currency:</label>
              <select id="default-currency" class="form-control">
                <?php
                $selectedCurrency = $settings['default_currency'] ?? 'USD';
                if (!empty($currencies)) {
                  foreach ($currencies as $currency) {
                    $isSelected = $currency['code'] === $selectedCurrency ? 'selected' : '';
                    echo sprintf(
                      '<option value="%s" %s>%s (%s) - %s</option>',
                      htmlspecialchars($currency['code']),
                      $isSelected,
                      htmlspecialchars($currency['code']),
                      htmlspecialchars($currency['symbol']),
                      htmlspecialchars($currency['name'])
                    );
                  }
                } else {
                  // Fallback if no currencies loaded
                  echo '<option value="USD" selected>USD ($) - US Dollar</option>';
                }
                ?>
              </select>
            </div>
          </div>

          <div class="settings-actions">
            <button type="button" class="btn btn-primary" id="saveInventorySettings">
              <i class="fas fa-save"></i> Save Settings
            </button>
            <button type="button" class="btn btn-secondary" id="resetInventorySettings">
              <i class="fas fa-undo"></i> Reset All to Defaults
            </button>
          </div>
        </div>
      </section>

      <section
        id="tab-data"
        class="settings-section tab-panel"
        role="tabpanel"
        aria-labelledby="tab-data-button"
        aria-hidden="true"
        hidden>
        <h2><i class="fas fa-database"></i> Data Management</h2>
        <div class="data-actions">
          <a href="/inventory/scripts/web_data_generator_menu.php" class="btn btn-secondary" target="_blank">
            <i class="fas fa-dice"></i> Sample Data Generator
          </a>
          <p class="help-text">Generate sample data for testing and demonstration purposes</p>
        </div>
      </section>

      <section
        id="tab-danger"
        class="settings-section danger-zone tab-panel"
        role="tabpanel"
        aria-labelledby="tab-danger-button"
        aria-hidden="true"
        hidden>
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
      </section>
    </div>
  </div>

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
    const tabButtons = document.querySelectorAll('.tab-button');
    const tabPanels = document.querySelectorAll('.tab-panel');
    const deleteAccountBtn = document.getElementById('deleteAccountBtn');
    const deleteAccountModal = document.getElementById('deleteAccountModal');
    const closeModal = document.getElementById('closeModal');
    const cancelDelete = document.getElementById('cancelDelete');
    const deleteAccountForm = document.getElementById('deleteAccountForm');
    const confirmationInput = document.getElementById('confirmation');
    const understandCheckbox = document.getElementById('understand');
    const confirmDeleteBtn = document.getElementById('confirmDelete');

    function closeModalFunction() {
      deleteAccountModal.style.display = 'none';
      deleteAccountForm.reset();
      confirmDeleteBtn.disabled = true;
    }

    function activateTab(targetId, button) {
      tabButtons.forEach(function(btn) {
        const isActive = btn === button;
        btn.classList.toggle('active', isActive);
        btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
        btn.setAttribute('tabindex', isActive ? '0' : '-1');
      });

      tabPanels.forEach(function(panel) {
        const isTarget = panel.id === targetId;
        panel.classList.toggle('active', isTarget);
        panel.toggleAttribute('hidden', !isTarget);
        panel.setAttribute('aria-hidden', isTarget ? 'false' : 'true');
      });

      button.focus();
    }

    tabButtons.forEach(function(button, index) {
      button.addEventListener('click', function() {
        const targetId = button.getAttribute('data-tab');
        activateTab(targetId, button);
      });

      button.addEventListener('keydown', function(event) {
        const key = event.key;
        if (key !== 'ArrowLeft' && key !== 'ArrowRight') {
          return;
        }

        event.preventDefault();
        const direction = key === 'ArrowRight' ? 1 : -1;
        const nextIndex = (index + direction + tabButtons.length) % tabButtons.length;
        const nextButton = tabButtons[nextIndex];
        const targetId = nextButton.getAttribute('data-tab');
        activateTab(targetId, nextButton);
      });
    });

    deleteAccountBtn.addEventListener('click', function() {
      deleteAccountModal.style.display = 'block';
    });

    closeModal.addEventListener('click', closeModalFunction);
    cancelDelete.addEventListener('click', closeModalFunction);

    window.addEventListener('click', function(event) {
      if (event.target === deleteAccountModal) {
        closeModalFunction();
      }
    });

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

    // Inventory Settings handlers
    const saveInventorySettingsBtn = document.getElementById('saveInventorySettings');
    const resetInventorySettingsBtn = document.getElementById('resetInventorySettings');

    // Save Inventory Settings (Currency and Threshold)
    if (saveInventorySettingsBtn) {
      saveInventorySettingsBtn.addEventListener('click', async function() {
        try {
          saveInventorySettingsBtn.disabled = true;
          saveInventorySettingsBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';

          const settings = {
            lowStockThreshold: parseInt(document.getElementById('low-stock-threshold').value) || 25,
            defaultCurrency: document.getElementById('default-currency').value
          };

          const response = await fetch('/inventory/public/settings/save-inventory', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json'
            },
            body: JSON.stringify(settings)
          });

          const result = await response.json();

          if (result.success) {
            await Swal.fire({
              icon: 'success',
              title: 'Success!',
              text: 'Settings saved successfully!',
              confirmButtonColor: '#4CAF50',
              timer: 2000,
              timerProgressBar: true,
              showConfirmButton: true
            });

            // Reload page to apply changes
            window.location.reload();
          } else {
            Swal.fire({
              icon: 'error',
              title: 'Error',
              text: result.message,
              confirmButtonColor: '#d33'
            });
          }
        } catch (error) {
          console.error('Error saving settings:', error);
          Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Failed to save settings. Please try again.',
            confirmButtonColor: '#d33'
          });
        } finally {
          saveInventorySettingsBtn.disabled = false;
          saveInventorySettingsBtn.innerHTML = '<i class="fas fa-save"></i> Save Settings';
        }
      });
    }

    // Reset Inventory Settings
    if (resetInventorySettingsBtn) {
      resetInventorySettingsBtn.addEventListener('click', async function() {
        const result = await Swal.fire({
          icon: 'warning',
          title: 'Reset Settings?',
          text: 'Are you sure you want to reset all inventory settings to defaults?',
          showCancelButton: true,
          confirmButtonColor: '#3085d6',
          cancelButtonColor: '#d33',
          confirmButtonText: 'Yes, reset!',
          cancelButtonText: 'Cancel'
        });

        if (result.isConfirmed) {
          try {
            resetInventorySettingsBtn.disabled = true;
            resetInventorySettingsBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Resetting...';

            const response = await fetch('/inventory/public/settings/reset-inventory', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
              }
            });

            const result = await response.json();

            if (result.success) {
              await Swal.fire({
                icon: 'success',
                title: 'Reset Complete!',
                text: result.message,
                confirmButtonColor: '#4CAF50',
                timer: 2000,
                timerProgressBar: true,
                showConfirmButton: true
              });

              window.location.reload();
            } else {
              Swal.fire({
                icon: 'error',
                title: 'Error',
                text: result.message,
                confirmButtonColor: '#d33'
              });
            }
          } catch (error) {
            console.error('Error resetting settings:', error);
            Swal.fire({
              icon: 'error',
              title: 'Error',
              text: 'Failed to reset settings. Please try again.',
              confirmButtonColor: '#d33'
            });
          } finally {
            resetInventorySettingsBtn.disabled = false;
            resetInventorySettingsBtn.innerHTML = '<i class="fas fa-undo"></i> Reset All to Defaults';
          }
        }
      });
    }
  });
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>