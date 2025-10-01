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
            <div class="settings-group-actions">
              <button type="button" class="btn btn-primary btn-sm" id="saveThresholdSettings">
                <i class="fas fa-save"></i> Save Threshold
              </button>
            </div>
          </div>

          <div class="settings-group">
            <h3><i class="fas fa-tags"></i> Product Display</h3>
            <p class="help-text">Customize how products are displayed across the application</p>
            <div class="form-group">
              <label for="default-currency">Default Currency:</label>
              <select id="default-currency" class="form-control">
                <option value="USD" <?php echo ($settings['default_currency'] ?? 'USD') === 'USD' ? 'selected' : ''; ?>>USD ($) - US Dollar</option>
                <option value="EUR" <?php echo ($settings['default_currency'] ?? 'USD') === 'EUR' ? 'selected' : ''; ?>>EUR (€) - Euro</option>
                <option value="GBP" <?php echo ($settings['default_currency'] ?? 'USD') === 'GBP' ? 'selected' : ''; ?>>GBP (£) - British Pound</option>
                <option value="JPY" <?php echo ($settings['default_currency'] ?? 'USD') === 'JPY' ? 'selected' : ''; ?>>JPY (¥) - Japanese Yen</option>
                <option value="CNY" <?php echo ($settings['default_currency'] ?? 'USD') === 'CNY' ? 'selected' : ''; ?>>CNY (¥) - Chinese Yuan</option>
                <option value="INR" <?php echo ($settings['default_currency'] ?? 'USD') === 'INR' ? 'selected' : ''; ?>>INR (₹) - Indian Rupee</option>
                <option value="AUD" <?php echo ($settings['default_currency'] ?? 'USD') === 'AUD' ? 'selected' : ''; ?>>AUD (A$) - Australian Dollar</option>
                <option value="CAD" <?php echo ($settings['default_currency'] ?? 'USD') === 'CAD' ? 'selected' : ''; ?>>CAD (C$) - Canadian Dollar</option>
                <option value="CHF" <?php echo ($settings['default_currency'] ?? 'USD') === 'CHF' ? 'selected' : ''; ?>>CHF - Swiss Franc</option>
                <option value="SEK" <?php echo ($settings['default_currency'] ?? 'USD') === 'SEK' ? 'selected' : ''; ?>>SEK (kr) - Swedish Krona</option>
              </select>
            </div>
            <div class="form-group">
              <label for="default-view">Default View:</label>
              <select id="default-view" class="form-control">
                <option value="grid" <?php echo ($settings['default_view'] ?? 'grid') === 'grid' ? 'selected' : ''; ?>>Grid View</option>
                <option value="list" <?php echo ($settings['default_view'] ?? 'grid') === 'list' ? 'selected' : ''; ?>>List View</option>
              </select>
            </div>
            <div class="settings-group-actions">
              <button type="button" class="btn btn-primary btn-sm" id="saveDisplaySettings">
                <i class="fas fa-save"></i> Save Display Settings
              </button>
            </div>
          </div>

          <div class="settings-group">
            <h3><i class="fas fa-warehouse"></i> Stock Management</h3>
            <p class="help-text">Configure stock movement and tracking preferences</p>
            <div class="checkbox-group">
              <input type="checkbox" id="auto-adjust-stock" <?php echo ($settings['auto_adjust_stock'] ?? false) ? 'checked' : ''; ?>>
              <label for="auto-adjust-stock">Automatically adjust stock on product transactions</label>
            </div>
            <div class="checkbox-group">
              <input type="checkbox" id="track-batch-numbers" <?php echo ($settings['track_batch_numbers'] ?? false) ? 'checked' : ''; ?>>
              <label for="track-batch-numbers">Enable batch/lot number tracking</label>
            </div>
            <div class="checkbox-group">
              <input type="checkbox" id="enable-expiry-tracking" <?php echo ($settings['enable_expiry_tracking'] ?? false) ? 'checked' : ''; ?>>
              <label for="enable-expiry-tracking">Enable expiry date tracking</label>
            </div>
            <div class="settings-group-actions">
              <button type="button" class="btn btn-primary btn-sm" id="saveStockSettings">
                <i class="fas fa-save"></i> Save Stock Settings
              </button>
            </div>
          </div>

          <div class="settings-actions">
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
    const saveThresholdBtn = document.getElementById('saveThresholdSettings');
    const saveDisplayBtn = document.getElementById('saveDisplaySettings');
    const saveStockBtn = document.getElementById('saveStockSettings');
    const resetInventorySettingsBtn = document.getElementById('resetInventorySettings');
    const currencySelect = document.getElementById('default-currency');

    // Currency change handler - update UI immediately
    if (currencySelect) {
      currencySelect.addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        const currencyCode = this.value;

        // Extract symbol from option text (e.g., "USD ($) - US Dollar" -> "$")
        const symbolMatch = selectedOption.text.match(/\(([^)]+)\)/);
        const symbol = symbolMatch ? symbolMatch[1] : '$';

        // Update global config
        if (window.appConfig && window.appConfig.currency) {
          window.appConfig.currency.code = currencyCode;
          window.appConfig.currency.symbol = symbol;
        }

        // Trigger currency changed event to update all prices
        window.dispatchEvent(new CustomEvent('currencyChanged', {
          detail: {
            code: currencyCode,
            symbol: symbol
          }
        }));
      });
    }

    // Save Threshold Settings
    if (saveThresholdBtn) {
      saveThresholdBtn.addEventListener('click', async function() {
        try {
          saveThresholdBtn.disabled = true;
          saveThresholdBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';

          const settings = {
            lowStockThreshold: parseInt(document.getElementById('low-stock-threshold').value) || 25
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
            alert('✓ Stock threshold saved successfully!');
          } else {
            alert('Error: ' + result.message);
          }
        } catch (error) {
          console.error('Error saving threshold:', error);
          alert('Error: Failed to save threshold. Please try again.');
        } finally {
          saveThresholdBtn.disabled = false;
          saveThresholdBtn.innerHTML = '<i class="fas fa-save"></i> Save Threshold';
        }
      });
    }

    // Save Display Settings
    if (saveDisplayBtn) {
      saveDisplayBtn.addEventListener('click', async function() {
        try {
          saveDisplayBtn.disabled = true;
          saveDisplayBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';

          const settings = {
            defaultCurrency: document.getElementById('default-currency').value,
            defaultView: document.getElementById('default-view').value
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
            alert('✓ Display settings saved successfully!');

            // Reload page to update currency symbols everywhere
            setTimeout(() => {
              window.location.reload();
            }, 500);
          } else {
            alert('Error: ' + result.message);
          }
        } catch (error) {
          console.error('Error saving display settings:', error);
          alert('Error: Failed to save display settings. Please try again.');
        } finally {
          saveDisplayBtn.disabled = false;
          saveDisplayBtn.innerHTML = '<i class="fas fa-save"></i> Save Display Settings';
        }
      });
    }

    // Save Stock Management Settings
    if (saveStockBtn) {
      saveStockBtn.addEventListener('click', async function() {
        try {
          saveStockBtn.disabled = true;
          saveStockBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';

          const settings = {
            autoAdjustStock: document.getElementById('auto-adjust-stock').checked,
            trackBatchNumbers: document.getElementById('track-batch-numbers').checked,
            enableExpiryTracking: document.getElementById('enable-expiry-tracking').checked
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
            alert('✓ Stock management settings saved successfully!');
          } else {
            alert('Error: ' + result.message);
          }
        } catch (error) {
          console.error('Error saving stock settings:', error);
          alert('Error: Failed to save stock settings. Please try again.');
        } finally {
          saveStockBtn.disabled = false;
          saveStockBtn.innerHTML = '<i class="fas fa-save"></i> Save Stock Settings';
        }
      });
    }

    if (resetInventorySettingsBtn) {
      resetInventorySettingsBtn.addEventListener('click', async function() {
        if (confirm('Are you sure you want to reset all inventory settings to defaults?')) {
          try {
            // Disable button while resetting
            resetInventorySettingsBtn.disabled = true;
            resetInventorySettingsBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Resetting...';

            // Send AJAX request to reset settings
            const response = await fetch('/inventory/public/settings/reset-inventory', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
              }
            });

            const result = await response.json();

            if (result.success) {
              // Reset form to defaults
              const defaults = result.defaults || {};
              document.getElementById('low-stock-threshold').value = defaults.low_stock_threshold || 25;
              document.getElementById('default-currency').value = defaults.default_currency || 'USD';
              document.getElementById('default-view').value = defaults.default_view || 'grid';
              document.getElementById('auto-adjust-stock').checked = defaults.auto_adjust_stock || false;
              document.getElementById('track-batch-numbers').checked = defaults.track_batch_numbers || false;
              document.getElementById('enable-expiry-tracking').checked = defaults.enable_expiry_tracking || false;

              alert('✓ ' + result.message);

              // Reload page to apply changes
              setTimeout(() => {
                window.location.reload();
              }, 500);
            } else {
              alert('Error: ' + result.message);
            }
          } catch (error) {
            console.error('Error resetting settings:', error);
            alert('Error: Failed to reset settings. Please try again.');
          } finally {
            // Re-enable button
            resetInventorySettingsBtn.disabled = false;
            resetInventorySettingsBtn.innerHTML = '<i class="fas fa-undo"></i> Reset to Defaults';
          }
        }
      });
    }
  });
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>