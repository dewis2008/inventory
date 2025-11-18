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
  class="settings-section tab-panel <?php echo ($activeTab === 'inventory') ? 'active' : ''; ?>">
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


