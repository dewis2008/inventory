<?php
/**
 * Profile settings tab content
 *
 * Expects:
 * - $currentUser
 * - $settings
 * - $currencies
 * - $activeTab
 */
?>
<section
  id="tab-profile"
  class="tab-panel profile-tab <?php echo ($activeTab === 'account') ? 'active' : ''; ?>">
  <h2><i class="fas fa-user-circle"></i> Profile Settings</h2>

  <div class="profile-settings">
    <!-- Personal Information -->
    <div class="settings-group personal-info-group">
      <h3><i class="fas fa-user"></i> Personal Information</h3>
      <p class="help-text">Update your personal details and profile photo</p>

      <div class="personal-info-content">
        <div class="profile-photo-section">
          <div class="profile-photo-wrapper">
            <img src="<?php echo htmlspecialchars($avatarUrl); ?>" alt="Profile Photo" class="profile-photo" id="profilePhoto">
            <button type="button" class="photo-upload-btn" id="uploadPhotoBtn">
              <i class="fas fa-camera"></i>
            </button>
            <input type="file" id="avatarInput" accept="image/*" style="display: none;">
          </div>
        </div>

        <form id="personalInfoForm" class="personal-info-form">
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
    </div>

    <div class="profile-settings-grid">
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
  </div>
</section>


