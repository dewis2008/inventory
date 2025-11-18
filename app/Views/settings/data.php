<?php
/**
 * Data management settings tab content
 *
 * Expects:
 * - $activeTab
 */
?>
<section
  id="tab-data"
  class="settings-section tab-panel <?php echo ($activeTab === 'data') ? 'active' : ''; ?>">
  <h2><i class="fas fa-database"></i> Data Management</h2>
  <div class="data-actions">
    <a href="/inventory/scripts/web_data_generator_menu.php" class="btn btn-secondary" target="_blank">
      <i class="fas fa-dice"></i> Sample Data Generator
    </a>
    <p class="help-text">Generate sample data for testing and demonstration purposes</p>
  </div>
</section>


