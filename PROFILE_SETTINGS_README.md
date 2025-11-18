# Profile Settings - User Guide

## Overview

The Profile section in Settings provides comprehensive user account management functionality for your inventory management system. This feature allows users to manage their personal information, security settings, preferences, and more.

## Features Implemented

### 1. Personal Information

- **Profile Photo**: Upload and update your profile picture

  - Supports JPEG, PNG, GIF, and WebP formats
  - Maximum file size: 5MB
  - Automatic old photo deletion
  - Real-time preview before upload

- **Full Name**: Update first and last name
- **Email**: Change account email address (with duplicate checking)
- **Phone Number**: Optional phone number for account recovery

### 2. Account Settings

- **Change Password**: Secure password update functionality

  - Requires current password verification
  - Minimum 8 characters
  - Validates password match

- **Two-Factor Authentication (2FA)**: Enhanced security option
  - Enable/disable 2FA
  - QR code generation (placeholder for production TOTP implementation)
  - Status badge showing current state

### 3. Preferences

- **Language**: Choose from multiple languages
  - English, Spanish, French, German, Italian, Portuguese
- **Theme**: Select your preferred color scheme

  - Light mode
  - Dark mode
  - Auto (follows system preference)

- **Timezone**: Set your timezone for accurate date/time display
  - Multiple timezone options
  - Affects all timestamps in the system

### 4. Security

- **Last Login**: View your most recent login time
- **Login History**: Access to recent login activity (placeholder for future enhancement)
- **Login Location**: Track where logins occur (coming soon)

### 5. About

- **Account Creation Date**: When your account was created
- **Account Role**: Your permission level (Administrator, User, etc.)
- **Email Verification Status**: Shows if your email is verified

## Installation & Setup

### Step 1: Run Database Migration

Before using the profile features, you need to add the required fields to the users table:

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/inventory
php scripts/migrate_user_profile_fields.php
```

This migration adds the following columns to the `users` table:

- `phone` - User's phone number (VARCHAR 20)
- `avatar` - Profile photo path (VARCHAR 255)
- `timezone` - User timezone (VARCHAR 50, default: 'America/New_York')
- `language` - Language preference (VARCHAR 10, default: 'en')
- `theme` - Theme preference (VARCHAR 20, default: 'light')
- `two_factor_secret` - 2FA secret key (VARCHAR 255)
- `two_factor_enabled` - 2FA status (TINYINT, default: 0)

### Step 2: Create Avatar Upload Directory

Ensure the avatar upload directory exists and has proper permissions:

```bash
mkdir -p public/uploads/avatars
chmod 755 public/uploads/avatars
```

### Step 3: Access Profile Settings

1. Log into your inventory system
2. Navigate to Settings from the sidebar
3. Click on the "Profile" tab (it's the default/first tab)

## Usage Guide

### Updating Personal Information

1. Go to Settings → Profile
2. Update any of the following fields:
   - First Name
   - Last Name
   - Email
   - Phone Number
3. Click "Save Changes"
4. You'll see a success message when the update is complete

### Changing Your Profile Photo

1. Click the camera icon on your profile photo
2. Select an image file from your computer (max 5MB)
3. The image will be uploaded and updated automatically
4. Old profile photos are automatically deleted

### Changing Your Password

1. Go to Settings → Profile → Account Settings
2. Click "Change" next to "Change Password"
3. Enter your current password
4. Enter your new password (minimum 8 characters)
5. Confirm your new password
6. Click "Change Password"

### Enabling Two-Factor Authentication

1. Go to Settings → Profile → Account Settings
2. Click "Enable" next to "Two-Factor Authentication"
3. Scan the QR code with your authenticator app (Google Authenticator, Authy, etc.)
4. Enter the 6-digit code from your app
5. Click "Verify & Enable"

**Note**: The current implementation uses a placeholder QR code. For production use, integrate a proper TOTP library like `spomky-labs/otphp` or `pragmarx/google2fa`.

### Updating Preferences

1. Go to Settings → Profile → Preferences
2. Select your preferred:
   - Language
   - Theme
   - Timezone
3. Click "Save Preferences"
4. If you changed the theme, the page will reload to apply it

### Viewing Security Information

The Security section displays:

- **Last Login**: Date and time of your most recent login
- **Login Location**: Currently shows "Not available" (feature planned)
- **Login History**: Click "View Login History" to see recent activity (placeholder)

### Viewing Account Information

The About section displays:

- **Member Since**: When your account was created
- **Account Role**: Your permission level
- **Email Status**: Whether your email is verified

## Technical Details

### Frontend Components

- **View**: `app/Views/settings/index.php`
- **Styles**: `public/css/settings.css`
- **JavaScript**: Inline in the settings view (handles AJAX submissions, validations)

### Backend Components

- **Controller**: `app/Controllers/SettingsController.php`
  - `updateProfile()` - Updates personal information
  - `uploadAvatar()` - Handles profile photo uploads
  - `updatePreferences()` - Updates user preferences
  - `changePassword()` - Changes user password
  - `enable2FA()` - Enables two-factor authentication
  - `disable2FA()` - Disables two-factor authentication

### Database Schema

**Users Table** (in `inventory_users` database):

```sql
phone VARCHAR(20) NULL
avatar VARCHAR(255) NULL
timezone VARCHAR(50) DEFAULT 'America/New_York'
language VARCHAR(10) DEFAULT 'en'
theme VARCHAR(20) DEFAULT 'light'
two_factor_secret VARCHAR(255) NULL
two_factor_enabled TINYINT(1) DEFAULT 0
```

### API Endpoints

All profile endpoints require authentication:

- `POST /inventory/public/settings/update-profile` - Update personal info
- `POST /inventory/public/settings/upload-avatar` - Upload profile photo
- `POST /inventory/public/settings/update-preferences` - Update preferences
- `POST /inventory/public/settings/change-password` - Change password
- `POST /inventory/public/settings/enable-2fa` - Enable 2FA
- `POST /inventory/public/settings/disable-2fa` - Disable 2FA

### Security Features

- All routes require authentication
- Password changes require current password verification
- Email changes check for duplicates
- Avatar uploads are validated (type, size)
- Old avatars are automatically deleted
- CSRF protection via session management
- Input validation and sanitization

## Future Enhancements

### Planned Features

1. **Complete 2FA Implementation**

   - Real QR code generation
   - TOTP verification
   - Backup codes
   - Recovery options

2. **Login History Tracking**

   - Store login attempts
   - Track IP addresses
   - Device fingerprinting
   - Suspicious activity alerts

3. **Additional Preferences**

   - Date format preferences
   - Currency display format
   - Notification preferences
   - Email frequency settings

4. **Profile Completion**

   - Progress indicator
   - Suggestions for incomplete sections
   - Profile strength meter

5. **Social Media Integration**
   - Link social accounts
   - Share inventory items
   - Import profile photos

## Troubleshooting

### Profile Photo Won't Upload

- Check file size (must be < 5MB)
- Verify file type (JPEG, PNG, GIF, WebP only)
- Ensure `public/uploads/avatars/` directory exists with write permissions

### Password Change Fails

- Verify current password is correct
- Ensure new password meets minimum requirements (8+ characters)
- Check that new password and confirmation match

### Preferences Don't Save

- Check browser console for JavaScript errors
- Verify you're logged in
- Ensure database connection is active

### Migration Script Errors

- Verify database connection settings
- Check that you have proper database permissions
- Ensure the `inventory_users` database exists

## Support

For issues or questions:

1. Check the troubleshooting section above
2. Review server error logs: `/Applications/XAMPP/xamppfiles/logs/`
3. Check browser console for JavaScript errors
4. Verify database migrations ran successfully

## License

This feature is part of the Inventory Management System.
