<?php
$pageTitle = "Settings";
include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/sidenav.php';
?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/settings.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/account-deletion-notifications.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/woocommerce.css">

<?php
$currentUser = $currentUser ?? [];
$fullName = trim(($currentUser['first_name'] ?? '') . ' ' . ($currentUser['last_name'] ?? '')) ?: 'Your Name';
$email = $currentUser['email'] ?? 'you@business.com';
$phone = $currentUser['phone'] ?? '';
$role = ucfirst($currentUser['role'] ?? 'Administrator');
$memberSince = isset($currentUser['created_at']) ? date('F j, Y', strtotime($currentUser['created_at'])) : 'N/A';
$lastLogin = isset($currentUser['last_login']) ? date('M j, Y - g:i A', strtotime($currentUser['last_login'])) : 'N/A';
$avatarUrl = !empty($currentUser['avatar']) ? $currentUser['avatar'] : $baseUrl . '/images/default-avatar.png';
?>

<div class="main">
  <div class="settings-container">
    <div class="tab-panels">
      <!-- Profile Section -->
      <section
        id="tab-profile"
        class="settings-section tab-panel active">
        <h2><i class="fas fa-user-circle"></i> Profile Settings</h2>

        <div class="profile-settings">
          <!-- Personal Information -->
          <div class="settings-group">
            <h3><i class="fas fa-user"></i> Personal Information</h3>
            <p class="help-text">Update your personal details and profile photo</p>

            <div class="profile-photo-section">
              <div class="profile-photo-wrapper">
                <img src="<?php echo htmlspecialchars($avatarUrl); ?>" alt="Profile Photo" class="profile-photo" id="profilePhoto">
                <button type="button" class="photo-upload-btn" id="uploadPhotoBtn">
                  <i class="fas fa-camera"></i>
                </button>
                <input type="file" id="avatarInput" accept="image/*" style="display: none;">
              </div>
            </div>

            <form id="personalInfoForm">
              <div class="form-row">
                <div class="form-group">
                  <label for="firstName">First Name <span class="required">*</span></label>
                  <input type="text" id="firstName" name="first_name" class="form-control" value="<?php echo htmlspecialchars($currentUser['first_name'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                  <label for="lastName">Last Name <span class="required">*</span></label>
                  <input type="text" id="lastName" name="last_name" class="form-control" value="<?php echo htmlspecialchars($currentUser['last_name'] ?? ''); ?>" required>
                </div>
              </div>

              <div class="form-group">
                <label for="profileEmail">Email <span class="required">*</span></label>
                <input type="email" id="profileEmail" name="email" class="form-control" value="<?php echo htmlspecialchars($email); ?>" required>
                <small class="help-text">Your email address for account notifications</small>
              </div>

              <div class="form-group">
                <label for="profilePhone">Phone Number</label>
                <input type="tel" id="profilePhone" name="phone" class="form-control" value="<?php echo htmlspecialchars($phone); ?>" placeholder="+1 (555) 123-4567">
                <small class="help-text">Optional - Used for account recovery</small>
              </div>

              <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                  <i class="fas fa-save"></i> Save Changes
                </button>
              </div>
            </form>
          </div>

          <!-- Account Settings -->
          <div class="settings-group">
            <h3><i class="fas fa-cog"></i> Account Settings</h3>
            <p class="help-text">Manage your account security and authentication</p>

            <div class="setting-item">
              <div class="setting-info">
                <h4><i class="fas fa-key"></i> Change Password</h4>
                <p>Update your password to keep your account secure</p>
              </div>
              <button type="button" class="btn btn-secondary btn-sm" id="changePasswordBtn">
                <i class="fas fa-edit"></i> Change
              </button>
            </div>

            <div class="setting-item">
              <div class="setting-info">
                <h4><i class="fas fa-shield-alt"></i> Two-Factor Authentication</h4>
                <p>Add an extra layer of security to your account</p>
                <?php
                $twoFactorEnabled = !empty($currentUser['two_factor_secret']);
                $statusClass = $twoFactorEnabled ? 'status-enabled' : 'status-disabled';
                $statusText = $twoFactorEnabled ? 'Enabled' : 'Disabled';
                ?>
                <span class="status-badge <?php echo $statusClass; ?>">
                  <i class="fas fa-circle"></i> <?php echo $statusText; ?>
                </span>
              </div>
              <button type="button" class="btn btn-secondary btn-sm" id="toggle2FABtn">
                <i class="fas fa-<?php echo $twoFactorEnabled ? 'times' : 'check'; ?>"></i>
                <?php echo $twoFactorEnabled ? 'Disable' : 'Enable'; ?>
              </button>
            </div>
          </div>

          <!-- Preferences -->
          <div class="settings-group">
            <h3><i class="fas fa-sliders-h"></i> Preferences</h3>
            <p class="help-text">Customize your experience</p>

            <form id="preferencesForm">
              <div class="form-group">
                <label for="language">Language</label>
                <select id="language" name="language" class="form-control">
                  <option value="en" <?php echo ($currentUser['language'] ?? 'en') === 'en' ? 'selected' : ''; ?>>English</option>
                  <option value="es" <?php echo ($currentUser['language'] ?? '') === 'es' ? 'selected' : ''; ?>>Spanish</option>
                  <option value="fr" <?php echo ($currentUser['language'] ?? '') === 'fr' ? 'selected' : ''; ?>>French</option>
                  <option value="de" <?php echo ($currentUser['language'] ?? '') === 'de' ? 'selected' : ''; ?>>German</option>
                  <option value="it" <?php echo ($currentUser['language'] ?? '') === 'it' ? 'selected' : ''; ?>>Italian</option>
                  <option value="pt" <?php echo ($currentUser['language'] ?? '') === 'pt' ? 'selected' : ''; ?>>Portuguese</option>
                </select>
              </div>

              <div class="form-group">
                <label for="theme">Theme</label>
                <select id="theme" name="theme" class="form-control">
                  <option value="light" <?php echo ($currentUser['theme'] ?? 'light') === 'light' ? 'selected' : ''; ?>>Light</option>
                  <option value="dark" <?php echo ($currentUser['theme'] ?? '') === 'dark' ? 'selected' : ''; ?>>Dark</option>
                  <option value="auto" <?php echo ($currentUser['theme'] ?? '') === 'auto' ? 'selected' : ''; ?>>Auto (System)</option>
                </select>
                <small class="help-text">Choose your preferred color scheme</small>
              </div>

              <div class="form-group">
                <label for="timezone">Timezone</label>
                <select id="timezone" name="timezone" class="form-control">
                  <?php
                  $timezones = [
                    'America/New_York' => 'Eastern Time (ET)',
                    'America/Chicago' => 'Central Time (CT)',
                    'America/Denver' => 'Mountain Time (MT)',
                    'America/Los_Angeles' => 'Pacific Time (PT)',
                    'America/Anchorage' => 'Alaska Time (AKT)',
                    'Pacific/Honolulu' => 'Hawaii Time (HT)',
                    'Europe/London' => 'London (GMT)',
                    'Europe/Paris' => 'Paris (CET)',
                    'Europe/Berlin' => 'Berlin (CET)',
                    'Asia/Tokyo' => 'Tokyo (JST)',
                    'Asia/Shanghai' => 'Shanghai (CST)',
                    'Asia/Dubai' => 'Dubai (GST)',
                    'Australia/Sydney' => 'Sydney (AEST)',
                    'UTC' => 'UTC'
                  ];
                  $userTimezone = $currentUser['timezone'] ?? 'America/New_York';
                  foreach ($timezones as $value => $label) {
                    $selected = $userTimezone === $value ? 'selected' : '';
                    echo "<option value=\"{$value}\" {$selected}>{$label}</option>";
                  }
                  ?>
                </select>
                <small class="help-text">Your timezone for dates and times</small>
              </div>

              <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                  <i class="fas fa-save"></i> Save Preferences
                </button>
              </div>
            </form>
          </div>

          <!-- Security -->
          <div class="settings-group">
            <h3><i class="fas fa-lock"></i> Security</h3>
            <p class="help-text">Monitor your account activity</p>

            <div class="security-info">
              <div class="info-item">
                <i class="fas fa-clock"></i>
                <div>
                  <strong>Last Login</strong>
                  <p><?php echo $lastLogin; ?></p>
                </div>
              </div>
              <div class="info-item">
                <i class="fas fa-map-marker-alt"></i>
                <div>
                  <strong>Login Location</strong>
                  <p>Not available</p>
                </div>
              </div>
            </div>

            <button type="button" class="btn btn-secondary btn-sm" id="viewLoginHistoryBtn">
              <i class="fas fa-history"></i> View Login History
            </button>
          </div>

          <!-- About -->
          <div class="settings-group">
            <h3><i class="fas fa-info-circle"></i> About</h3>
            <p class="help-text">Account information and details</p>

            <div class="about-info">
              <div class="info-item">
                <i class="fas fa-calendar-alt"></i>
                <div>
                  <strong>Member Since</strong>
                  <p><?php echo $memberSince; ?></p>
                </div>
              </div>
              <div class="info-item">
                <i class="fas fa-user-tag"></i>
                <div>
                  <strong>Account Role</strong>
                  <p><?php echo $role; ?></p>
                </div>
              </div>
              <div class="info-item">
                <i class="fas fa-envelope"></i>
                <div>
                  <strong>Email Status</strong>
                  <p><?php echo !empty($currentUser['email_verified']) ? '<span class="status-badge status-enabled"><i class="fas fa-check-circle"></i> Verified</span>' : '<span class="status-badge status-disabled"><i class="fas fa-times-circle"></i> Not Verified</span>'; ?></p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section
        id="tab-inventory"
        class="settings-section tab-panel active">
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
        id="tab-woocommerce"
        class="settings-section tab-panel active">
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

      <section
        id="tab-data"
        class="settings-section tab-panel active">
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
        class="settings-section danger-zone tab-panel active">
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

  <!-- WooCommerce API Modal -->
  <div id="wooApiModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3 id="wooApiModalTitle"><i class="fab fa-woocommerce"></i> Add WooCommerce API</h3>
        <span class="close" id="closeWooApiModal">&times;</span>
      </div>
      <div class="modal-body">
        <form id="wooApiForm">
          <input type="hidden" id="wooApiId" name="id">

          <div class="form-group">
            <label for="wooApiName">Name: <span class="required">*</span></label>
            <input type="text" id="wooApiName" name="name" class="form-control" required placeholder="My Store">
            <small class="help-text">A friendly name to identify this store</small>
          </div>

          <div class="form-group">
            <label for="wooStoreUrl">Store URL: <span class="required">*</span></label>
            <input type="url" id="wooStoreUrl" name="store_url" class="form-control" required placeholder="https://your-store.com">
            <small class="help-text">Your WooCommerce store URL (without trailing slash)</small>
          </div>

          <div class="form-group">
            <label for="wooConsumerKey">Consumer Key: <span class="required">*</span></label>
            <input type="text" id="wooConsumerKey" name="consumer_key" class="form-control" required placeholder="ck_...">
            <small class="help-text">WooCommerce REST API Consumer Key</small>
          </div>

          <div class="form-group">
            <label for="wooConsumerSecret">Consumer Secret: <span class="required">*</span></label>
            <input type="password" id="wooConsumerSecret" name="consumer_secret" class="form-control" required placeholder="cs_...">
            <small class="help-text">WooCommerce REST API Consumer Secret</small>
          </div>

          <div class="form-group">
            <label for="wooAppUsername">Application Username:</label>
            <input type="text" id="wooAppUsername" name="app_username" class="form-control" placeholder="wordpress-username">
            <small class="help-text">WordPress username paired with the application password (required for image uploads)</small>
          </div>

          <div class="form-group">
            <label for="wooAppPassword">Application Password:</label>
            <input type="password" id="wooAppPassword" name="app_password" class="form-control" placeholder="xxxx xxxx xxxx xxxx">
            <small class="help-text">WordPress Application Password for image uploads (optional but recommended for image sync)</small>
          </div>

          <div class="checkbox-group">
            <input type="checkbox" id="wooIsActive" name="is_active" checked>
            <label for="wooIsActive">Active</label>
          </div>

          <div class="modal-actions">
            <button type="button" class="btn btn-secondary" id="cancelWooApi">
              <i class="fas fa-times"></i> Cancel
            </button>
            <button type="submit" class="btn btn-primary" id="saveWooApi">
              <i class="fas fa-save"></i> Save
            </button>
          </div>
        </form>
      </div>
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
    // Profile Photo Upload
    const uploadPhotoBtn = document.getElementById('uploadPhotoBtn');
    const avatarInput = document.getElementById('avatarInput');
    const profilePhoto = document.getElementById('profilePhoto');

    if (uploadPhotoBtn && avatarInput && profilePhoto) {
      uploadPhotoBtn.addEventListener('click', () => avatarInput.click());

      avatarInput.addEventListener('change', async function(e) {
        const file = e.target.files[0];
        if (!file) return;

        // Validate file size (max 5MB)
        if (file.size > 5 * 1024 * 1024) {
          Swal.fire({
            icon: 'error',
            title: 'File Too Large',
            text: 'Please select an image smaller than 5MB',
            confirmButtonColor: '#0d1b2a'
          });
          return;
        }

        // Validate file type
        if (!file.type.startsWith('image/')) {
          Swal.fire({
            icon: 'error',
            title: 'Invalid File Type',
            text: 'Please select an image file',
            confirmButtonColor: '#0d1b2a'
          });
          return;
        }

        // Preview image
        const reader = new FileReader();
        reader.onload = function(evt) {
          profilePhoto.src = evt.target.result;
        };
        reader.readAsDataURL(file);

        // Upload to server
        const formData = new FormData();
        formData.append('avatar', file);

        try {
          const response = await fetch('/inventory/public/settings/upload-avatar', {
            method: 'POST',
            body: formData
          });

          const result = await response.json();

          if (result.success) {
            Swal.fire({
              icon: 'success',
              title: 'Success!',
              text: 'Profile photo updated successfully',
              confirmButtonColor: '#4CAF50',
              timer: 2000
            });
          } else {
            throw new Error(result.message || 'Upload failed');
          }
        } catch (error) {
          console.error('Error uploading avatar:', error);
          Swal.fire({
            icon: 'error',
            title: 'Upload Failed',
            text: error.message || 'Failed to upload profile photo',
            confirmButtonColor: '#d33'
          });
        }
      });
    }

    // Personal Information Form
    const personalInfoForm = document.getElementById('personalInfoForm');
    if (personalInfoForm) {
      personalInfoForm.addEventListener('submit', async function(e) {
        e.preventDefault();

        const formData = new FormData(this);
        const data = Object.fromEntries(formData.entries());

        try {
          const response = await fetch('/inventory/public/settings/update-profile', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
          });

          const result = await response.json();

          if (result.success) {
            Swal.fire({
              icon: 'success',
              title: 'Success!',
              text: 'Personal information updated successfully',
              confirmButtonColor: '#4CAF50',
              timer: 2000
            });
          } else {
            throw new Error(result.message || 'Update failed');
          }
        } catch (error) {
          console.error('Error updating profile:', error);
          Swal.fire({
            icon: 'error',
            title: 'Update Failed',
            text: error.message || 'Failed to update personal information',
            confirmButtonColor: '#d33'
          });
        }
      });
    }

    // Preferences Form
    const preferencesForm = document.getElementById('preferencesForm');
    if (preferencesForm) {
      preferencesForm.addEventListener('submit', async function(e) {
        e.preventDefault();

        const formData = new FormData(this);
        const data = Object.fromEntries(formData.entries());

        try {
          const response = await fetch('/inventory/public/settings/update-preferences', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
          });

          const result = await response.json();

          if (result.success) {
            await Swal.fire({
              icon: 'success',
              title: 'Success!',
              text: 'Preferences updated successfully',
              confirmButtonColor: '#4CAF50',
              timer: 2000
            });

            // Reload if theme changed
            if (data.theme) {
              window.location.reload();
            }
          } else {
            throw new Error(result.message || 'Update failed');
          }
        } catch (error) {
          console.error('Error updating preferences:', error);
          Swal.fire({
            icon: 'error',
            title: 'Update Failed',
            text: error.message || 'Failed to update preferences',
            confirmButtonColor: '#d33'
          });
        }
      });
    }

    // Profile Section interactions (legacy code - keeping for backward compatibility)
    const profileForm = document.getElementById('profileForm');
    const profileFullName = document.getElementById('profileFullName');
    const profileEmail = document.getElementById('profileEmail');
    const profilePhone = document.getElementById('profilePhone');
    const profileRole = document.getElementById('profileRole');
    const profileSummaryName = document.getElementById('profileSummaryName');
    const profileSummaryEmail = document.getElementById('profileSummaryEmail');
    const profileSummaryRole = document.getElementById('profileSummaryRole');
    const nameMessage = document.getElementById('nameMessage');
    const saveProfileBtn = document.getElementById('saveProfileBtn');
    const changeAvatarBtn = document.getElementById('changeAvatarBtn');
    const avatarUpload = document.getElementById('avatarUpload');
    const profileAvatarImg = document.getElementById('profileAvatarImg');
    const emailMessage = document.getElementById('emailMessage');
    const phoneMessage = document.getElementById('phoneMessage');

    const validators = {
      email: (value) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value.trim()),
      phone: (value) => {
        if (!value.trim()) return true;
        return /^[0-9()+\s-]{7,20}$/.test(value.trim());
      }
    };

    function setFieldState(input, isValid) {
      const field = input.closest('.form-field');
      if (!field) return;
      field.classList.toggle('invalid', !isValid);
      field.classList.toggle('valid', isValid);
    }

    function validateName() {
      const hasValue = profileFullName.value.trim().length > 0;
      setFieldState(profileFullName, hasValue);
      if (nameMessage) {
        nameMessage.style.visibility = hasValue ? 'hidden' : 'visible';
      }
      return hasValue;
    }

    function validateEmail() {
      const isValid = validators.email(profileEmail.value);
      setFieldState(profileEmail, isValid);
      emailMessage.style.visibility = isValid ? 'hidden' : 'visible';
      return isValid;
    }

    function validatePhone() {
      const isValid = validators.phone(profilePhone.value);
      setFieldState(profilePhone, isValid);
      phoneMessage.style.visibility = isValid ? 'hidden' : 'visible';
      return isValid;
    }

    if (
      profileForm &&
      profileFullName &&
      profileEmail &&
      profilePhone &&
      profileRole &&
      profileSummaryName &&
      profileSummaryEmail &&
      profileSummaryRole &&
      nameMessage &&
      emailMessage &&
      phoneMessage &&
      saveProfileBtn
    ) {
      emailMessage.style.visibility = 'hidden';
      phoneMessage.style.visibility = 'hidden';
      nameMessage.style.visibility = 'hidden';

      profileFullName.addEventListener('blur', validateName);
      profileEmail.addEventListener('blur', validateEmail);
      profilePhone.addEventListener('blur', validatePhone);

      profileFullName.addEventListener('input', function() {
        profileSummaryName.textContent = this.value.trim() || 'Your Name';
      });

      profileEmail.addEventListener('input', function() {
        profileSummaryEmail.textContent = this.value.trim() || 'you@business.com';
      });

      profileRole.addEventListener('change', function() {
        profileSummaryRole.textContent = this.value;
      });

      profileForm.addEventListener('submit', async function(event) {
        event.preventDefault();
        const nameValid = validateName();
        const emailValid = validateEmail();
        const phoneValid = validatePhone();

        if (!nameValid || !emailValid || !phoneValid) {
          return;
        }

        saveProfileBtn.disabled = true;
        saveProfileBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving';

        await new Promise(resolve => setTimeout(resolve, 800));

        Swal.fire({
          icon: 'success',
          title: 'Profile Updated',
          text: 'Your profile changes have been saved.',
          confirmButtonColor: '#0d1b2a'
        });

        saveProfileBtn.disabled = false;
        saveProfileBtn.innerHTML = '<i class="fas fa-save"></i> Save Changes';
      });
    }

    if (changeAvatarBtn && avatarUpload && profileAvatarImg) {
      const triggerUpload = () => avatarUpload.click();
      changeAvatarBtn.addEventListener('click', triggerUpload);
      profileAvatarImg.addEventListener('click', triggerUpload);

      avatarUpload.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
          if (file.size > 5 * 1024 * 1024) {
            Swal.fire({
              icon: 'error',
              title: 'File Too Large',
              text: 'Please select an image smaller than 5MB',
              confirmButtonColor: '#0d1b2a'
            });
            return;
          }

          const reader = new FileReader();
          reader.onload = function(evt) {
            profileAvatarImg.src = evt.target.result;
          };
          reader.readAsDataURL(file);
        }
      });
    }

    // View Login History
    const viewLoginHistoryBtn = document.getElementById('viewLoginHistoryBtn');
    if (viewLoginHistoryBtn) {
      viewLoginHistoryBtn.addEventListener('click', function() {
        Swal.fire({
          title: '<i class="fas fa-history"></i> Login History',
          html: `
            <div style="text-align: left; padding: 1rem;">
              <p style="margin-bottom: 1rem; color: #64748b;">Recent login activity for your account</p>
              <div style="background: #f8fafc; padding: 1rem; border-radius: 8px; margin-bottom: 0.5rem;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
                  <strong>Current Session</strong>
                  <span style="color: #10b981;">Active</span>
                </div>
                <div style="font-size: 0.875rem; color: #64748b;">
                  <div>Date: <?php echo $lastLogin; ?></div>
                  <div>Location: Not available</div>
                </div>
              </div>
              <p style="margin-top: 1rem; font-size: 0.875rem; color: #64748b;">Login history tracking coming soon</p>
            </div>
          `,
          confirmButtonText: 'Close',
          confirmButtonColor: '#0d1b2a',
          width: '600px'
        });
      });
    }

    // Toggle 2FA
    const toggle2FABtn = document.getElementById('toggle2FABtn');
    if (toggle2FABtn) {
      toggle2FABtn.addEventListener('click', async function() {
        const isEnabled = this.textContent.includes('Disable');

        if (isEnabled) {
          // Disable 2FA
          const result = await Swal.fire({
            title: 'Disable Two-Factor Authentication?',
            text: 'Your account will be less secure without 2FA',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, disable it',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#64748b'
          });

          if (result.isConfirmed) {
            try {
              const response = await fetch('/inventory/public/settings/disable-2fa', {
                method: 'POST'
              });

              const data = await response.json();

              if (data.success) {
                Swal.fire({
                  icon: 'success',
                  title: '2FA Disabled',
                  text: 'Two-factor authentication has been disabled',
                  confirmButtonColor: '#4CAF50'
                }).then(() => window.location.reload());
              } else {
                throw new Error(data.message);
              }
            } catch (error) {
              Swal.fire({
                icon: 'error',
                title: 'Error',
                text: error.message || 'Failed to disable 2FA',
                confirmButtonColor: '#d33'
              });
            }
          }
        } else {
          // Enable 2FA
          Swal.fire({
            title: '<i class="fas fa-mobile-alt"></i> Enable Two-Factor Authentication',
            html: `
              <div style="text-align: center; padding: 1rem;">
                <p style="margin-bottom: 1.5rem; color: #64748b;">Scan this QR code with your authenticator app</p>
                <div style="background: #f8fafc; padding: 2rem; border-radius: 12px; display: inline-block;">
                  <i class="fas fa-qrcode" style="font-size: 150px; color: #667eea;"></i>
                </div>
                <p style="margin-top: 1.5rem; color: #64748b; font-size: 0.875rem;">Or enter this code manually: <strong>ABCD-EFGH-IJKL-MNOP</strong></p>
                <div style="margin-top: 1.5rem;">
                  <label style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #64748b;">Enter 6-digit code</label>
                  <input id="swal-2faCode" type="text" class="swal2-input" style="width: 200px; margin: 0 auto; text-align: center; font-size: 1.5rem; letter-spacing: 0.5rem;" maxlength="6" placeholder="000000">
                </div>
              </div>
            `,
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-check"></i> Verify & Enable',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#667eea',
            cancelButtonColor: '#94a3b8',
            preConfirm: () => {
              const code = document.getElementById('swal-2faCode').value;
              if (code.length !== 6) {
                Swal.showValidationMessage('Please enter a 6-digit code');
                return false;
              }
              return code;
            }
          }).then(async (result) => {
            if (result.isConfirmed) {
              try {
                const response = await fetch('/inventory/public/settings/enable-2fa', {
                  method: 'POST',
                  headers: {
                    'Content-Type': 'application/json'
                  },
                  body: JSON.stringify({
                    code: result.value
                  })
                });

                const data = await response.json();

                if (data.success) {
                  Swal.fire({
                    icon: 'success',
                    title: '2FA Enabled!',
                    text: 'Two-factor authentication has been enabled for your account',
                    confirmButtonColor: '#667eea'
                  }).then(() => window.location.reload());
                } else {
                  throw new Error(data.message);
                }
              } catch (error) {
                Swal.fire({
                  icon: 'error',
                  title: 'Error',
                  text: error.message || 'Failed to enable 2FA',
                  confirmButtonColor: '#d33'
                });
              }
            }
          });
        }
      });
    }

    // Change Password
    const changePasswordBtn = document.getElementById('changePasswordBtn');
    if (changePasswordBtn) {
      changePasswordBtn.addEventListener('click', async function() {
        const {
          value: passwordData
        } = await Swal.fire({
          title: '<i class="fas fa-key"></i> Change Password',
          html: `
            <div style="text-align: left; padding: 1rem;">
              <div style="margin-bottom: 1rem;">
                <label style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #64748b;">Current Password</label>
                <input id="swal-currentPassword" type="password" class="swal2-input" style="width: 100%; margin: 0;" placeholder="Enter current password">
              </div>
              <div style="margin-bottom: 1rem;">
                <label style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #64748b;">New Password</label>
                <input id="swal-newPassword" type="password" class="swal2-input" style="width: 100%; margin: 0;" placeholder="Enter new password">
              </div>
              <div style="margin-bottom: 1rem;">
                <label style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #64748b;">Confirm New Password</label>
                <input id="swal-confirmPassword" type="password" class="swal2-input" style="width: 100%; margin: 0;" placeholder="Confirm new password">
              </div>
            </div>
          `,
          focusConfirm: false,
          showCancelButton: true,
          confirmButtonText: '<i class="fas fa-check"></i> Change Password',
          cancelButtonText: 'Cancel',
          confirmButtonColor: '#667eea',
          cancelButtonColor: '#94a3b8',
          preConfirm: () => {
            const currentPassword = document.getElementById('swal-currentPassword').value;
            const newPassword = document.getElementById('swal-newPassword').value;
            const confirmPassword = document.getElementById('swal-confirmPassword').value;

            if (!currentPassword || !newPassword || !confirmPassword) {
              Swal.showValidationMessage('Please fill in all fields');
              return false;
            }

            if (newPassword !== confirmPassword) {
              Swal.showValidationMessage('New passwords do not match');
              return false;
            }

            if (newPassword.length < 8) {
              Swal.showValidationMessage('Password must be at least 8 characters');
              return false;
            }

            return {
              currentPassword,
              newPassword
            };
          }
        });

        if (passwordData) {
          try {
            const response = await fetch('/inventory/public/settings/change-password', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json'
              },
              body: JSON.stringify(passwordData)
            });

            const result = await response.json();

            if (result.success) {
              Swal.fire({
                icon: 'success',
                title: 'Password Changed!',
                text: 'Your password has been updated successfully',
                confirmButtonColor: '#667eea'
              });
            } else {
              throw new Error(result.message || 'Failed to change password');
            }
          } catch (error) {
            Swal.fire({
              icon: 'error',
              title: 'Error',
              text: error.message || 'Failed to change password',
              confirmButtonColor: '#d33'
            });
          }
        }
      });
    }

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

    if (deleteAccountBtn) {
      deleteAccountBtn.addEventListener('click', function() {
        deleteAccountModal.style.display = 'block';
      });
    }

    if (closeModal) {
      closeModal.addEventListener('click', closeModalFunction);
    }

    if (cancelDelete) {
      cancelDelete.addEventListener('click', closeModalFunction);
    }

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

    // WooCommerce Integration handlers
    const wooApiModal = document.getElementById('wooApiModal');
    const closeWooApiModal = document.getElementById('closeWooApiModal');
    const cancelWooApi = document.getElementById('cancelWooApi');
    const wooApiForm = document.getElementById('wooApiForm');
    const addWooApiBtn = document.getElementById('addWooApiBtn');

    // Load WooCommerce APIs
    async function loadWooApis() {
      try {
        const response = await fetch('/inventory/public/woocommerce/apis');
        const result = await response.json();

        if (result.success) {
          displayWooApis(result.apis);
        }
      } catch (error) {
        console.error('Error loading WooCommerce APIs:', error);
      }
    }

    // Display WooCommerce APIs
    function displayWooApis(apis) {
      const apiList = document.getElementById('wooApiList');

      if (!apis || apis.length === 0) {
        apiList.innerHTML = '<p class="empty-state">No API connections configured yet</p>';
        return;
      }

      let html = '<div class="api-cards">';
      apis.forEach(api => {
        const statusClass = api.is_active ? 'active' : 'inactive';
        const statusIcon = api.is_active ? 'check-circle' : 'times-circle';
        html += `
          <div class="api-card ${statusClass}">
            <div class="api-card-header">
              <h4><i class="fab fa-woocommerce"></i> ${api.name}</h4>
              <span class="api-status">
                <i class="fas fa-${statusIcon}"></i> ${api.is_active ? 'Active' : 'Inactive'}
              </span>
            </div>
            <div class="api-card-body">
              <p><strong>Store:</strong> ${api.store_url}</p>
              <p><strong>Consumer Key:</strong> ${api.consumer_key_masked}</p>
              <p><strong>Consumer Secret:</strong> ${api.consumer_secret_masked}</p>
              <p><strong>App Password:</strong> ${api.app_password_masked}</p>
              <p><small>Added: ${new Date(api.created_at).toLocaleDateString()}</small></p>
            </div>
            <div class="api-card-actions">
              <button class="btn btn-sm btn-secondary" onclick="testWooConnection(${api.id})">
                <i class="fas fa-plug"></i> Test
              </button>
              <button class="btn btn-sm btn-secondary" onclick="editWooApi(${api.id})">
                <i class="fas fa-edit"></i> Edit
              </button>
              <button class="btn btn-sm btn-secondary" onclick="toggleWooApiStatus(${api.id})">
                <i class="fas fa-toggle-${api.is_active ? 'on' : 'off'}"></i> Toggle
              </button>
              <button class="btn btn-sm btn-danger" onclick="deleteWooApi(${api.id})">
                <i class="fas fa-trash"></i> Delete
              </button>
            </div>
          </div>
        `;
      });
      html += '</div>';
      apiList.innerHTML = html;
    }

    // Show add API modal
    addWooApiBtn.addEventListener('click', function() {
      document.getElementById('wooApiModalTitle').innerHTML = '<i class="fab fa-woocommerce"></i> Add WooCommerce API';
      wooApiForm.reset();
      document.getElementById('wooApiId').value = '';
      wooApiModal.style.display = 'block';
    });

    // Close modal
    function closeWooApiModalFunc() {
      wooApiModal.style.display = 'none';
      wooApiForm.reset();
    }

    closeWooApiModal.addEventListener('click', closeWooApiModalFunc);
    cancelWooApi.addEventListener('click', closeWooApiModalFunc);

    // Save WooCommerce API
    wooApiForm.addEventListener('submit', async function(e) {
      e.preventDefault();

      const formData = {
        name: document.getElementById('wooApiName').value,
        store_url: document.getElementById('wooStoreUrl').value,
        consumer_key: document.getElementById('wooConsumerKey').value,
        consumer_secret: document.getElementById('wooConsumerSecret').value,
        app_username: document.getElementById('wooAppUsername').value,
        app_password: document.getElementById('wooAppPassword').value,
        is_active: document.getElementById('wooIsActive').checked
      };

      const apiId = document.getElementById('wooApiId').value;
      if (apiId) {
        formData.id = apiId;
      }

      const url = apiId ? '/inventory/public/woocommerce/api/update' : '/inventory/public/woocommerce/api/add';

      try {
        const response = await fetch(url, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify(formData)
        });

        const result = await response.json();

        if (result.success) {
          await Swal.fire({
            icon: 'success',
            title: 'Success!',
            text: result.message,
            confirmButtonColor: '#4CAF50'
          });

          closeWooApiModalFunc();
          loadWooApis();
        } else {
          Swal.fire({
            icon: 'error',
            title: 'Error',
            text: result.message,
            confirmButtonColor: '#d33'
          });
        }
      } catch (error) {
        console.error('Error saving WooCommerce API:', error);
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: 'Failed to save API configuration',
          confirmButtonColor: '#d33'
        });
      }
    });

    // Edit WooCommerce API
    window.editWooApi = async function(id) {
      try {
        const response = await fetch('/inventory/public/woocommerce/apis');
        const result = await response.json();

        if (result.success) {
          const api = result.apis.find(a => a.id === id);
          if (api) {
            document.getElementById('wooApiModalTitle').innerHTML = '<i class="fab fa-woocommerce"></i> Edit WooCommerce API';
            document.getElementById('wooApiId').value = api.id;
            document.getElementById('wooApiName').value = api.name;
            document.getElementById('wooStoreUrl').value = api.store_url;
            document.getElementById('wooConsumerKey').value = api.consumer_key;
            document.getElementById('wooConsumerSecret').value = ''; // Don't populate secret
            document.getElementById('wooAppUsername').value = '';
            document.getElementById('wooAppPassword').value = ''; // Don't populate app password
            document.getElementById('wooIsActive').checked = api.is_active;
            wooApiModal.style.display = 'block';
          }
        }
      } catch (error) {
        console.error('Error loading API for edit:', error);
      }
    };

    // Delete WooCommerce API
    window.deleteWooApi = async function(id) {
      const result = await Swal.fire({
        icon: 'warning',
        title: 'Delete API?',
        text: 'Are you sure you want to delete this API configuration?',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!',
        cancelButtonText: 'Cancel'
      });

      if (result.isConfirmed) {
        try {
          const response = await fetch(`/inventory/public/woocommerce/api/delete/${id}`, {
            method: 'POST'
          });

          const result = await response.json();

          if (result.success) {
            await Swal.fire({
              icon: 'success',
              title: 'Deleted!',
              text: result.message,
              confirmButtonColor: '#4CAF50'
            });

            loadWooApis();
          } else {
            Swal.fire({
              icon: 'error',
              title: 'Error',
              text: result.message,
              confirmButtonColor: '#d33'
            });
          }
        } catch (error) {
          console.error('Error deleting API:', error);
          Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Failed to delete API configuration',
            confirmButtonColor: '#d33'
          });
        }
      }
    };

    // Toggle API status
    window.toggleWooApiStatus = async function(id) {
      try {
        const response = await fetch(`/inventory/public/woocommerce/api/toggle/${id}`, {
          method: 'POST'
        });

        const result = await response.json();

        if (result.success) {
          await Swal.fire({
            icon: 'success',
            title: 'Updated!',
            text: result.message,
            confirmButtonColor: '#4CAF50',
            timer: 1500,
            showConfirmButton: false
          });

          loadWooApis();
        } else {
          Swal.fire({
            icon: 'error',
            title: 'Error',
            text: result.message,
            confirmButtonColor: '#d33'
          });
        }
      } catch (error) {
        console.error('Error toggling API status:', error);
      }
    };

    // Test connection
    window.testWooConnection = async function(id) {
      Swal.fire({
        title: 'Testing Connection...',
        text: 'Please wait',
        allowOutsideClick: false,
        didOpen: () => {
          Swal.showLoading();
        }
      });

      try {
        const response = await fetch(`/inventory/public/woocommerce/api/test/${id}`, {
          method: 'POST'
        });

        const result = await response.json();

        if (result.success) {
          Swal.fire({
            icon: 'success',
            title: 'Connection Successful!',
            text: result.message,
            confirmButtonColor: '#4CAF50'
          });
        } else {
          Swal.fire({
            icon: 'error',
            title: 'Connection Failed',
            text: result.message,
            confirmButtonColor: '#d33'
          });
        }
      } catch (error) {
        console.error('Error testing connection:', error);
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: 'Failed to test connection',
          confirmButtonColor: '#d33'
        });
      }
    };

    // Load WooCommerce APIs on page load
    loadWooApis();
  });
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>