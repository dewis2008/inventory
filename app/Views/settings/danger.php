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
  class="settings-section danger-zone tab-panel <?php echo ($activeTab === 'danger') ? 'active' : ''; ?>">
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


