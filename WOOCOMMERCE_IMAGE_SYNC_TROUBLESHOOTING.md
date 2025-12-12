# WooCommerce Image Sync Troubleshooting Guide

## Issue: Images Not Appearing in WooCommerce Shop

When products are added or synced from your inventory app to WooCommerce, images may not appear. This guide will help you resolve this issue.

---

## Root Cause

Images were not being uploaded to WooCommerce due to:

1. **Incorrect file path handling** - The image path stored in the database (`uploads/products/filename.jpg`) wasn't being properly converted to the full server path
2. **Missing Application Password configuration** - Image uploads to WordPress require authentication via Application Passwords

---

## What Was Fixed

### 1. Image Path Handling (✅ FIXED)

Updated `WooCommerceService.php` → `prepareProductImage()` method to correctly handle the relative image paths stored in the database.

**Before:**

```php
// Incorrectly handled paths like 'uploads/products/filename.jpg'
if (strpos($imagePath, 'uploads/products/') !== false) {
    $filePath = $_SERVER['DOCUMENT_ROOT'] . '/inventory/public/' . $imagePath;
}
```

**After:**

```php
// Now correctly handles: 'uploads/products/filename.jpg'
if (strpos($imagePath, 'uploads/') === 0) {
    $filePath = $publicDir . $imagePath;
}
```

### 2. Enhanced Logging (✅ ADDED)

Added detailed logging to help troubleshoot image sync issues:

- Shows the original image path from database
- Shows the constructed file path
- Confirms if file exists on disk
- Warns when image sync is disabled
- Warns when Application Password is not configured

---

## How to Enable Image Sync

### ⚠️ IMPORTANT: Application Password Required

Image uploads to WooCommerce **require** a WordPress Application Password. Without this, images cannot be synced.

### Step 1: Create WordPress Application Password

1. Log into your **WordPress Admin Dashboard**
2. Go to **Users → Your Profile** (or Users → All Users → [Your User])
3. Scroll down to **Application Passwords** section
4. Enter a name (e.g., "Inventory App Image Sync")
5. Click **Add New Application Password**
6. **COPY THE PASSWORD IMMEDIATELY** - it will only be shown once
   - Format: `xxxx xxxx xxxx xxxx xxxx xxxx` (24 characters with spaces)
   - Example: `abcd 1234 efgh 5678 ijkl 9012`

### Step 2: Configure in Inventory App

1. In your inventory app, go to **Settings → WooCommerce**
2. Edit your WooCommerce API connection
3. Fill in these fields:
   - **Application Username**: Your WordPress admin username (e.g., `admin`, `yourname`)
   - **Application Password**: Paste the password from Step 1
   - Keep all spaces in the password, or remove all spaces - both work

### Step 3: Save and Test

1. Save the API configuration
2. Create or edit a product with an image
3. Sync it to WooCommerce
4. Check the product in WooCommerce admin - image should now appear

---

## Verification Checklist

Use this checklist to verify everything is configured correctly:

### ✅ Configuration Check

- [ ] Application Password is created in WordPress
- [ ] Application Username is set in Settings → WooCommerce
- [ ] Application Password is set in Settings → WooCommerce
- [ ] WooCommerce API is marked as "Active" in your app

### ✅ File System Check

- [ ] Product images exist in `/public/uploads/products/` folder
- [ ] Files have proper permissions (644 for files, 755 for directories)
- [ ] Web server (Apache/Nginx) can read the files

### ✅ Database Check

- [ ] Product `image` column contains path like `uploads/products/filename.jpg`
- [ ] Path does NOT start with `/` or full URL

### ✅ Logs Check

Look for these messages in your error logs:

**Good signs:**

```
WooCommerceService initialized:
  - Image Sync Enabled: Yes
  - App Username: admin
  - App Password: Set (24 chars)

Processing image for product 'Product Name': uploads/products/123456_image.jpg
  - Original path from DB: uploads/products/123456_image.jpg
  - Constructed file path: /path/to/inventory/public/uploads/products/123456_image.jpg
  - File exists: Yes

✓ Image uploaded successfully to WooCommerce. Media ID: 12345
```

**Bad signs (need attention):**

```
⚠️  WARNING: Image sync is DISABLED
⚠️  WARNING: App Username is required but not set
ERROR: Product image file not found at: /path/to/file.jpg
Authentication failed. HTTP Code: 401
```

---

## Common Issues & Solutions

### Issue 1: "Image sync is DISABLED"

**Cause:** Application Password not configured  
**Solution:** Follow "Step 1" and "Step 2" above to set up Application Password

### Issue 2: "App Username is required but not set"

**Cause:** Application Username field is empty  
**Solution:** Set your WordPress admin username in Settings → WooCommerce → Application Username

### Issue 3: "Product image file not found"

**Cause:** Image file doesn't exist on disk or path is wrong  
**Solution:**

1. Check if file exists: `/Applications/XAMPP/xamppfiles/htdocs/inventory/public/uploads/products/`
2. Verify database has correct path (should start with `uploads/products/`)
3. Re-upload the product image if missing

### Issue 4: "Authentication failed. HTTP Code: 401"

**Cause:** Invalid Application Password or Username  
**Solution:**

1. Verify the WordPress username is correct (case-sensitive)
2. Generate a new Application Password
3. Update Settings → WooCommerce with new credentials

### Issue 5: "Permission Error: API key lacks permission"

**Cause:** WooCommerce REST API key has read-only permissions  
**Solution:**

1. Go to WordPress Admin → WooCommerce → Settings → Advanced → REST API
2. Edit your API key
3. Change Permissions to **"Read/Write"**
4. Save changes

---

## Testing Image Sync

### Quick Test:

1. Create a new product with an image
2. Click "Sync to WooCommerce" (or it auto-syncs if enabled)
3. Check error logs for messages
4. Go to WooCommerce admin → Products
5. Verify image appears

### Full Test:

1. **Create Product** - Add product with main image and gallery images
2. **Sync** - Sync to WooCommerce
3. **Verify in WooCommerce** - Check product has all images
4. **Check Media Library** - Verify images appear in WordPress Media Library
5. **View on Store** - Check product page on your WooCommerce store

---

## Where Images Are Stored

### Local Inventory App:

- **Main Images**: `/Applications/XAMPP/xamppfiles/htdocs/inventory/public/uploads/products/`
- **Category Images**: `/Applications/XAMPP/xamppfiles/htdocs/inventory/public/uploads/categories/`
- **Database Path Format**: `uploads/products/filename.jpg`

### WooCommerce:

- **Location**: WordPress Media Library
- **Access**: WordPress Admin → Media
- **URL**: Your WooCommerce site's `/wp-content/uploads/` directory

---

## Debugging Steps

If images still don't sync after following this guide:

### 1. Check Error Logs

**XAMPP Error Log**: `/Applications/XAMPP/xamppfiles/logs/error_log`

Look for messages containing:

- `WooCommerceService initialized`
- `Processing image for product`
- `Image uploaded successfully`
- `Authentication failed`

### 2. Test Connection

1. Go to Settings → WooCommerce
2. Click "Test Connection" on your API
3. Verify it shows "Active" status

### 3. Manual Image Upload Test

Try uploading an image directly to WordPress Media Library to ensure your WordPress installation allows uploads.

### 4. Check File Permissions

```bash
# Navigate to your inventory directory
cd /Applications/XAMPP/xamppfiles/htdocs/inventory

# Check uploads directory permissions
ls -la public/uploads/products/

# Should show something like:
# -rw-r--r--  (644 for files)
# drwxr-xr-x  (755 for directories)
```

### 5. Verify PHP Settings

Check that PHP allows file uploads:

```php
upload_max_filesize = 10M
post_max_size = 10M
```

---

## Still Having Issues?

If images still don't sync after following all steps:

1. **Check the error logs** - Most issues are logged with helpful messages
2. **Verify Application Password** - Regenerate it and update settings
3. **Test with a simple product** - Use a small image (< 1MB) for testing
4. **Check WordPress permissions** - Ensure WordPress allows your user to upload media
5. **Try disabling security plugins** - Some security plugins block API uploads

---

## Summary

**The main fix was correcting the image path handling** in the code. However, for image sync to work, you **MUST** configure the Application Password in WordPress and add it to your inventory app settings.

Without the Application Password, the WooCommerce REST API alone **cannot** upload images to WordPress - this is a WordPress security requirement.

---

## Quick Reference

**Required Settings:**

- ✅ WooCommerce REST API Key (Consumer Key + Secret)
- ✅ WordPress Application Password
- ✅ WordPress Username
- ✅ All set in: Settings → WooCommerce → API Connections

**Image Path Format:**

- ❌ BAD: `/full/path/to/file.jpg`
- ❌ BAD: `https://example.com/uploads/file.jpg`
- ✅ GOOD: `uploads/products/filename.jpg`

**Permissions:**

- REST API: Read/Write
- Application Password: Created for your admin user
- Files: 644 (rw-r--r--)
- Directories: 755 (rwxr-xr-x)
