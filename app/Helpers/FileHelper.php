<?php

namespace App\Helpers;

/**
 * FileHelper
 * 
 * Provides file-related utility functions
 */
class FileHelper
{
  /**
   * Parse a size string (like "2M", "500K") to bytes
   * 
   * @param string $size Size string
   * @return int Size in bytes
   */
  public static function parseSize(string $size): int
  {
    $size = trim($size);

    if (empty($size)) {
      return 0;
    }

    $last = strtolower(substr($size, -1, 1));

    // If last character is not a unit, treat entire string as bytes
    if (!in_array($last, ['k', 'm', 'g', 't'])) {
      return (int)$size;
    }

    $value = (int)substr($size, 0, -1);

    switch ($last) {
      case 't':
        $value *= 1024;
      case 'g':
        $value *= 1024;
      case 'm':
        $value *= 1024;
      case 'k':
        $value *= 1024;
    }

    return $value;
  }

  /**
   * Format bytes to human readable format
   * 
   * @param int $size Size in bytes
   * @param int $precision Decimal precision
   * @return string Formatted size string
   */
  public static function formatBytes(int $size, int $precision = 2): string
  {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];

    $i = 0;
    while ($size > 1024 && $i < count($units) - 1) {
      $size /= 1024;
      $i++;
    }

    return round($size, $precision) . ' ' . $units[$i];
  }

  /**
   * Validate file upload
   * 
   * @param array|null $file File array from $_FILES
   * @return array Validation result with 'valid' and 'error' keys
   */
  public static function validateUpload(?array $file): array
  {
    if (!$file || !is_array($file)) {
      return ['valid' => false, 'error' => 'No file provided'];
    }

    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
      return ['valid' => true, 'error' => null]; // No file is OK
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
      $error = self::getUploadErrorMessage($file['error']);
      return ['valid' => false, 'error' => $error];
    }

    return ['valid' => true, 'error' => null];
  }

  /**
   * Get user-friendly upload error message
   * 
   * @param int $errorCode PHP upload error code
   * @return string Error message
   */
  public static function getUploadErrorMessage(int $errorCode): string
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
   * Get MIME type of a file
   * 
   * @param string $filePath Path to file
   * @return string|false MIME type or false on failure
   */
  public static function getMimeType(string $filePath)
  {
    if (!file_exists($filePath)) {
      return false;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $filePath);
    finfo_close($finfo);

    return $mimeType;
  }

  /**
   * Generate a unique filename
   * 
   * @param string $originalName Original filename
   * @param bool $preserveExtension Whether to preserve original extension
   * @return string Unique filename
   */
  public static function generateUniqueFilename(string $originalName, bool $preserveExtension = true): string
  {
    $timestamp = time();
    $microseconds = microtime(true);
    $randomString = bin2hex(random_bytes(16));

    if ($preserveExtension) {
      $pathInfo = pathinfo($originalName);
      $extension = isset($pathInfo['extension']) ? '.' . strtolower($pathInfo['extension']) : '';
      $cleanName = preg_replace('/[^a-zA-Z0-9\-_]/', '', $pathInfo['filename']);

      return $timestamp . '_' . str_replace('.', '', $microseconds) . '_' .
        $randomString . '_' . $cleanName . $extension;
    }

    return $timestamp . '_' . str_replace('.', '', $microseconds) . '_' . $randomString;
  }

  /**
   * Sanitize filename
   * 
   * @param string $filename Filename to sanitize
   * @return string Sanitized filename
   */
  public static function sanitizeFilename(string $filename): string
  {
    // Remove any path information
    $filename = basename($filename);

    // Replace spaces with underscores
    $filename = str_replace(' ', '_', $filename);

    // Remove any character that isn't alphanumeric, underscore, dash, or dot
    $filename = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', $filename);

    // Remove multiple consecutive dots
    $filename = preg_replace('/\.+/', '.', $filename);

    return $filename;
  }
}
