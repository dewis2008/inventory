<?php

namespace App\Helpers;

/**
 * FileValidationHelper
 * 
 * Provides centralized file validation functionality for uploads
 */
class FileValidationHelper
{
  /**
   * Validate image file upload
   * 
   * @param array|null $file The $_FILES array entry
   * @param int $maxSize Maximum file size in bytes (default 5MB)
   * @param int $minWidth Minimum image width in pixels (default 50)
   * @param int $minHeight Minimum image height in pixels (default 50)
   * @param int $maxWidth Maximum image width in pixels (default 2000)
   * @param int $maxHeight Maximum image height in pixels (default 2000)
   * @param array $allowedTypes Allowed MIME types
   * @param array $allowedExtensions Allowed file extensions
   * @return string|null Error message or null if valid
   */
  public static function validateImage(
    ?array $file,
    int $maxSize = 5242880, // 5MB
    int $minWidth = 50,
    int $minHeight = 50,
    int $maxWidth = 2000,
    int $maxHeight = 2000,
    array $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'],
    array $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif']
  ): ?string {
    // No file uploaded (optional file)
    if (!$file || !is_array($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
      return null;
    }

    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
      return self::getUploadErrorMessage($file['error']);
    }

    // Validate file size
    $phpMaxSize = FileHelper::parseSize(ini_get('upload_max_filesize'));
    $effectiveMaxSize = min($maxSize, $phpMaxSize);

    if ($file['size'] > $effectiveMaxSize) {
      $maxSizeFormatted = FileHelper::formatBytes($effectiveMaxSize);
      return "File size must not exceed {$maxSizeFormatted}";
    }

    // Validate MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedTypes)) {
      return 'File must be a valid image (JPG, JPEG, PNG, or GIF)';
    }

    // Validate file extension
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($fileExtension, $allowedExtensions)) {
      return 'File extension is not allowed';
    }

    // Verify image dimensions
    $imageInfo = getimagesize($file['tmp_name']);
    if ($imageInfo === false) {
      return 'File is not a valid image';
    }

    list($width, $height) = $imageInfo;

    // Check minimum dimensions
    if ($width < $minWidth || $height < $minHeight) {
      return "Image must be at least {$minWidth}x{$minHeight} pixels";
    }

    // Check maximum dimensions
    if ($width > $maxWidth || $height > $maxHeight) {
      return "Image dimensions must not exceed {$maxWidth}x{$maxHeight} pixels";
    }

    return null; // No errors
  }

  /**
   * Get user-friendly error message for file upload errors
   * 
   * @param int $errorCode PHP file upload error code
   * @return string Error message
   */
  private static function getUploadErrorMessage(int $errorCode): string
  {
    switch ($errorCode) {
      case UPLOAD_ERR_INI_SIZE:
        return 'File size exceeds the maximum allowed limit (' . ini_get('upload_max_filesize') . ')';
      case UPLOAD_ERR_FORM_SIZE:
        return 'File size exceeds the maximum allowed limit';
      case UPLOAD_ERR_PARTIAL:
        return 'File was only partially uploaded';
      case UPLOAD_ERR_NO_TMP_DIR:
        return 'Temporary folder is missing';
      case UPLOAD_ERR_CANT_WRITE:
        return 'Failed to write file to disk';
      case UPLOAD_ERR_EXTENSION:
        return 'File upload stopped by extension';
      default:
        return 'Unknown upload error occurred';
    }
  }

  /**
   * Validate any file upload (not just images)
   * 
   * @param array|null $file The $_FILES array entry
   * @param int $maxSize Maximum file size in bytes
   * @param array $allowedTypes Allowed MIME types
   * @param array $allowedExtensions Allowed file extensions
   * @return string|null Error message or null if valid
   */
  public static function validateFile(
    ?array $file,
    int $maxSize,
    array $allowedTypes,
    array $allowedExtensions
  ): ?string {
    // No file uploaded (optional file)
    if (!$file || !is_array($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
      return null;
    }

    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
      return self::getUploadErrorMessage($file['error']);
    }

    // Validate file size
    if ($file['size'] > $maxSize) {
      $maxSizeFormatted = FileHelper::formatBytes($maxSize);
      return "File size must not exceed {$maxSizeFormatted}";
    }

    // Validate MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedTypes)) {
      return 'File type is not allowed';
    }

    // Validate file extension
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($fileExtension, $allowedExtensions)) {
      return 'File extension is not allowed';
    }

    return null; // No errors
  }
}
