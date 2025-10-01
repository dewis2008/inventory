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
   * Get user-friendly upload error message
   * This is the centralized method used by all file upload helpers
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
}
