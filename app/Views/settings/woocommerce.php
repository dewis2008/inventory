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
  class="settings-section tab-panel <?php echo ($activeTab === 'woocommerce') ? 'active' : ''; ?>">
  <h2><i class="fas fa-plug"></i> WooCommerce Integration</h2>
  <div class="woocommerce-settings">
    <div class="settings-group">
      <h3><i class="fas fa-plug"></i> API Connections</h3>
      <p class="help-text">Manage your WooCommerce store connections</p>

      <div class="api-list" id="wooApiList">
        <div class="loading-spinner" style="display: none;">
          <i class="fas fa-spinner fa-spin"></i> Loading...
        </div>
      </div>

      <button type="button" class="btn btn-primary" id="addWooApiBtn">
        <i class="fas fa-plus"></i> Add New API Connection
      </button>
    </div>
  </div>
</section>


