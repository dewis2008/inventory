<?php

/**
 * Inventory settings tab content
 *
 * Expects:
 * - $settings
 * - $currencies
 * - $activeTab
 */
?>
<section
  id="tab-inventory"
  class="tab-panel inventory-tab <?php echo ($activeTab === 'inventory') ? 'active' : ''; ?>">
  <h2><i class="fas fa-boxes"></i> Inventory Settings</h2>

  <div class="inventory-settings">
    <div class="inventory-settings-grid">
      <!-- Stock Threshold -->
      <div class="settings-group stock-threshold-group">
        <h3><i class="fas fa-chart-line"></i> Stock Threshold</h3>
        <p class="help-text">Configure low stock alert threshold</p>

        <div class="threshold-content">
          <div class="threshold-preview">
            <div class="threshold-icon">
              <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="threshold-value" id="thresholdPreview">
              <?php echo htmlspecialchars($settings['low_stock_threshold'] ?? 25); ?>
            </div>
            <span class="threshold-label">Units</span>
          </div>

          <form id="thresholdForm" class="threshold-form">
            <div class="form-group">
              <label for="low-stock-threshold">Low Stock Threshold</label>
              <input type="number" id="low-stock-threshold" name="low_stock_threshold" class="form-control" placeholder="10" min="0" max="99999" value="<?php echo htmlspecialchars($settings['low_stock_threshold'] ?? 25); ?>">
              <small class="form-hint">Products below this quantity will trigger alerts</small>
            </div>

            <div class="form-group">
              <label class="checkbox-wrapper">
                <input type="checkbox" id="enable-low-stock-email" name="enable_low_stock_email" value="1" <?php echo (!empty($settings['enable_low_stock_email']) && $settings['enable_low_stock_email'] == '1') ? 'checked' : ''; ?>>
                <span class="checkbox-label">Enable Email Alerts for Low Stock</span>
              </label>
              <small class="form-hint">Send email notifications when products fall below threshold</small>
            </div>
          </form>
        </div>
      </div>

      <!-- Product Display -->
      <div class="settings-group display-group">
        <h3><i class="fas fa-tags"></i> Product Display</h3>
        <p class="help-text">Customize how products are displayed</p>

        <div class="display-info">
          <div class="info-item">
            <i class="fas fa-money-bill-wave"></i>
            <div>
              <strong>Currency</strong>
              <p id="currentCurrency"><?php echo htmlspecialchars($settings['default_currency'] ?? 'USD'); ?></p>
            </div>
          </div>
        </div>

        <form id="displayForm" class="display-form">
          <div class="form-group">
            <label for="default-currency">Default Currency</label>
            <select id="default-currency" name="default_currency" class="form-control">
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
                echo '<option value="USD" selected>USD ($) - US Dollar</option>';
              }
              ?>
            </select>
          </div>
        </form>
      </div>
    </div>

    <!-- Quick Stats -->
    <div class="settings-group stats-group">
      <h3><i class="fas fa-info-circle"></i> Current Configuration</h3>
      <p class="help-text">Overview of your inventory settings</p>

      <div class="config-info">
        <div class="info-item">
          <i class="fas fa-bell"></i>
          <div>
            <strong>Low Stock Alert</strong>
            <p id="configThreshold"><?php echo htmlspecialchars($settings['low_stock_threshold'] ?? 25); ?> units</p>
          </div>
        </div>
        <div class="info-item">
          <i class="fas fa-dollar-sign"></i>
          <div>
            <strong>Default Currency</strong>
            <p id="configCurrency"><?php echo htmlspecialchars($settings['default_currency'] ?? 'USD'); ?></p>
          </div>
        </div>
        <div class="info-item">
          <i class="fas fa-clock"></i>
          <div>
            <strong>Last Updated</strong>
            <p><?php echo date('M d, Y'); ?></p>
          </div>
        </div>
      </div>
    </div>

    <div class="settings-actions">
      <button type="button" class="btn btn-primary" id="saveInventorySettings">
        <i class="fas fa-save"></i> Save Settings
      </button>
      <button type="button" class="btn btn-secondary" id="resetInventorySettings">
        <i class="fas fa-undo"></i> Reset to Defaults
      </button>
    </div>
  </div>
</section>