<?php

/**
 * Danger zone settings tab content
 *
 * Expects:
 * - $activeTab
 */
?>
<section
  id="tab-danger"
  class="tab-panel danger-tab <?php echo ($activeTab === 'danger') ? 'active' : ''; ?>">
  <h2><i class="fas fa-exclamation-triangle"></i> Danger Zone</h2>

  <div class="danger-settings">
    <div class="danger-settings-grid">
      <!-- Delete Account -->
      <div class="settings-group delete-account-group">
        <h3><i class="fas fa-trash-alt"></i> Delete Account</h3>
        <p class="help-text">Permanently remove your account and all data</p>

        <div class="delete-preview">
          <div class="delete-icon-wrapper">
            <i class="fas fa-user-times"></i>
          </div>
          <div class="delete-warning-text">
            <strong>Irreversible Action</strong>
            <p>This cannot be undone</p>
          </div>
        </div>

        <div class="form-actions">
          <button id="deleteAccountBtn" class="btn btn-danger">
            <i class="fas fa-trash-alt"></i> Delete My Account
          </button>
        </div>
      </div>

      <!-- What Will Be Deleted -->
      <div class="settings-group deletion-info-group">
        <h3><i class="fas fa-info-circle"></i> What Will Be Deleted</h3>
        <p class="help-text">The following data will be permanently removed</p>

        <div class="deletion-info">
          <div class="info-item">
            <i class="fas fa-database"></i>
            <div>
              <strong>Inventory Database</strong>
              <p>All your inventory records</p>
            </div>
          </div>
          <div class="info-item">
            <i class="fas fa-boxes"></i>
            <div>
              <strong>Products & Categories</strong>
              <p>All products, categories, and suppliers</p>
            </div>
          </div>
          <div class="info-item">
            <i class="fas fa-exchange-alt"></i>
            <div>
              <strong>Stock Movements</strong>
              <p>Complete transaction history</p>
            </div>
          </div>
          <div class="info-item">
            <i class="fas fa-images"></i>
            <div>
              <strong>Uploaded Files</strong>
              <p>All images and attachments</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Warning Notice -->
    <div class="settings-group warning-notice-group">
      <h3><i class="fas fa-shield-alt"></i> Important Notice</h3>
      <p class="help-text">Please read before proceeding</p>

      <div class="notice-content">
        <div class="notice-item">
          <div class="notice-icon">
            <i class="fas fa-exclamation-circle"></i>
          </div>
          <div class="notice-text">
            <strong>No Recovery</strong>
            <p>Once deleted, your data cannot be recovered. Make sure to export any important data before proceeding.</p>
          </div>
        </div>
        <div class="notice-item">
          <div class="notice-icon">
            <i class="fas fa-clock"></i>
          </div>
          <div class="notice-text">
            <strong>Immediate Effect</strong>
            <p>Account deletion takes effect immediately. You will be logged out and unable to access your account.</p>
          </div>
        </div>
        <div class="notice-item">
          <div class="notice-icon">
            <i class="fas fa-plug"></i>
          </div>
          <div class="notice-text">
            <strong>Connected Services</strong>
            <p>Any WooCommerce or external integrations will be disconnected automatically.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>