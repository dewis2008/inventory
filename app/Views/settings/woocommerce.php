<?php

/**
 * WooCommerce integration settings tab content
 *
 * Expects:
 * - $activeTab
 */
?>
<section
  id="tab-woocommerce"
  class="tab-panel integration-tab <?php echo ($activeTab === 'woocommerce') ? 'active' : ''; ?>">
  <h2><i class="fas fa-plug"></i> WooCommerce Integration</h2>

  <div class="integration-settings">
    <div class="integration-settings-grid">
      <!-- API Connections -->
      <div class="settings-group api-connections-group">
        <h3><i class="fas fa-link"></i> API Connections</h3>
        <p class="help-text">Manage your WooCommerce store connections</p>

        <div class="api-list-wrapper">
          <div class="api-list" id="wooApiList">
            <div class="loading-spinner" style="display: none;">
              <i class="fas fa-spinner fa-spin"></i> Loading...
            </div>
          </div>
        </div>

        <div class="form-actions">
          <button type="button" class="btn btn-primary" id="addWooApiBtn">
            <i class="fas fa-plus"></i> Add New Connection
          </button>
        </div>
      </div>

      <!-- Integration Info -->
      <div class="settings-group integration-info-group">
        <h3><i class="fas fa-info-circle"></i> About WooCommerce</h3>
        <p class="help-text">Integration features and capabilities</p>

        <div class="integration-info">
          <div class="info-item">
            <i class="fas fa-sync-alt"></i>
            <div>
              <strong>Two-Way Sync</strong>
              <p>Sync products between your inventory and WooCommerce</p>
            </div>
          </div>
          <div class="info-item">
            <i class="fas fa-cloud-upload-alt"></i>
            <div>
              <strong>Push to Store</strong>
              <p>Upload local products to your WooCommerce store</p>
            </div>
          </div>
          <div class="info-item">
            <i class="fas fa-cloud-download-alt"></i>
            <div>
              <strong>Import Products</strong>
              <p>Import products from your WooCommerce store</p>
            </div>
          </div>
          <div class="info-item">
            <i class="fas fa-cubes"></i>
            <div>
              <strong>Stock Updates</strong>
              <p>Keep stock levels synchronized automatically</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Quick Guide -->
    <div class="settings-group guide-group">
      <h3><i class="fas fa-book"></i> Quick Setup Guide</h3>
      <p class="help-text">How to connect your WooCommerce store</p>

      <div class="guide-steps">
        <div class="guide-step">
          <div class="step-number">1</div>
          <div class="step-content">
            <strong>Configure Permalinks</strong>
            <p>In WordPress, go to Settings → Permalinks and select "Post name" or any option except "Plain"</p>
          </div>
        </div>
        <div class="guide-step">
          <div class="step-number">2</div>
          <div class="step-content">
            <strong>Generate API Keys</strong>
            <p>Go to WooCommerce → Settings → Advanced → REST API → Add Key with Read/Write permissions</p>
          </div>
        </div>
        <div class="guide-step">
          <div class="step-number">3</div>
          <div class="step-content">
            <strong>Create Application Password</strong>
            <p>In WordPress, go to Users → Profile → Application Passwords and generate a new password</p>
          </div>
        </div>
        <div class="guide-step">
          <div class="step-number">4</div>
          <div class="step-content">
            <strong>Copy Credentials</strong>
            <p>Save your Consumer Key, Consumer Secret, and Application Password securely</p>
          </div>
        </div>
        <div class="guide-step">
          <div class="step-number">5</div>
          <div class="step-content">
            <strong>Add Connection</strong>
            <p>Click "Add New Connection" and enter your store URL and API credentials</p>
          </div>
        </div>
        <div class="guide-step">
          <div class="step-number">6</div>
          <div class="step-content">
            <strong>Start Syncing</strong>
            <p>Once connected, use the sync button to manage your products</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>