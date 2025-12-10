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
    <div class="profile-top-grid">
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
                <input type="text" id="firstName" name="first_name" class="form-control" value="<?php echo htmlspecialchars($currentUser['first_name'] ?? ''); ?>">
                <small class="error-text" id="firstNameError"></small>
              </div>
              <div class="form-group">
                <label for="lastName">Last Name <span class="required">*</span></label>
                <input type="text" id="lastName" name="last_name" class="form-control" value="<?php echo htmlspecialchars($currentUser['last_name'] ?? ''); ?>">
                <small class="error-text" id="lastNameError"></small>
              </div>
            </div>

            <div class="form-error" id="personalFormError"></div>

            <div class="form-actions">
              <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Save Changes
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- About -->
      <div class="settings-group about-group">
        <h3><i class="fas fa-info-circle"></i> About</h3>
        <p class="help-text">Account information and details</p>

        <div class="about-info">
          <div class="info-item">
            <i class="fas fa-id-card"></i>
            <div>
              <strong>First Name</strong>
              <p id="aboutFirstName"><?php echo htmlspecialchars($currentUser['first_name'] ?? ''); ?></p>
            </div>
          </div>
          <div class="info-item">
            <i class="fas fa-id-badge"></i>
            <div>
              <strong>Last Name</strong>
              <p id="aboutLastName"><?php echo htmlspecialchars($currentUser['last_name'] ?? ''); ?></p>
            </div>
          </div>
          <div class="info-item">
            <i class="fas fa-envelope"></i>
            <div>
              <strong>Email</strong>
              <p id="aboutEmail"><?php echo htmlspecialchars($email ?? ''); ?></p>
            </div>
          </div>
          <div class="info-item">
            <i class="fas fa-calendar-alt"></i>
            <div>
              <strong>Member Since</strong>
              <p><?php echo $memberSince; ?></p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="profile-settings-grid">
      <?php if (!$isOAuthUser): ?>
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
        </div>
      <?php endif; ?>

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
              <p><?php echo htmlspecialchars($loginLocation ?? 'Not available'); ?></p>
            </div>
          </div>
        </div>

        <div class="form-actions">
          <button type="button" class="btn btn-secondary btn-sm" id="viewLoginHistoryBtn">
            <i class="fas fa-history"></i> View Login History
          </button>
        </div>
      </div>
    </div>
  </div>
</section>