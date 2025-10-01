<?php

namespace App\Helpers;

require_once __DIR__ . '/../../config/security.php';

class ImageUploader
{
  private $baseUploadDir;
  private $allowedTypes;
  private $maxFileSize;

  public function __construct($subdirectory)
  {
    // Load settings from SecurityConfig
    $this->allowedTypes = \SecurityConfig::ALLOWED_IMAGE_TYPES;
    $this->maxFileSize = \SecurityConfig::MAX_UPLOAD_SIZE;

    $this->baseUploadDir = dirname(__DIR__, 2) . '/public/uploads/' . $subdirectory . '/';
    $this->ensureUploadDirectory();
  }

  private function ensureUploadDirectory()
  {
    $baseDir = dirname(__DIR__, 2) . '/public/uploads';

    // First ensure base uploads directory exists
    if (!file_exists($baseDir)) {
      $oldmask = umask(0);
      if (!@mkdir($baseDir, 0755, true)) {
        umask($oldmask);
        error_log("Failed creating base directory: " . $baseDir);
        throw new \Exception("Failed to create base upload directory");
      }
      umask($oldmask);
    }

    // Then ensure subdirectory exists
    if (!file_exists($this->baseUploadDir)) {
      $oldmask = umask(0);
      if (!@mkdir($this->baseUploadDir, 0755, true)) {
        umask($oldmask);
        error_log("Failed creating directory: " . $this->baseUploadDir);
        throw new \Exception("Failed to create upload subdirectory");
      }
      umask($oldmask);
    }

    // Check if directory is writable
    if (!is_writable($this->baseUploadDir)) {
      error_log("Directory not writable: " . $this->baseUploadDir);
      throw new \Exception("Upload directory not writable. Please check permissions.");
    }

    return true;
  }

  public function upload($file)
  {
    // Only validate if a file was actually uploaded
    if (!$file || !is_array($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
      return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
      $errorMessage = "File upload failed";
      switch ($file['error']) {
        case UPLOAD_ERR_INI_SIZE:
          $errorMessage = "File size exceeds PHP upload_max_filesize limit (" . ini_get('upload_max_filesize') . ")";
          break;
        case UPLOAD_ERR_FORM_SIZE:
          $errorMessage = "File size exceeds form MAX_FILE_SIZE limit";
          break;
        case UPLOAD_ERR_PARTIAL:
          $errorMessage = "File was only partially uploaded";
          break;
        case UPLOAD_ERR_NO_TMP_DIR:
          $errorMessage = "Temporary folder is missing";
          break;
        case UPLOAD_ERR_CANT_WRITE:
          $errorMessage = "Failed to write file to disk";
          break;
        case UPLOAD_ERR_EXTENSION:
          $errorMessage = "File upload stopped by extension";
          break;
      }
      throw new \Exception($errorMessage);
    }

    // Use SecurityConfig for additional validation
    if (\SecurityConfig::UPLOAD_SCAN_FOR_MALWARE) {
      $securityErrors = \SecurityConfig::validateFileUpload($file);
      if (!empty($securityErrors)) {
        throw new \Exception(implode('. ', $securityErrors));
      }
    }

    // Get PHP upload limit and use the smaller of our limit or PHP's limit
    $phpMaxSize = $this->parseSize(ini_get('upload_max_filesize'));
    $maxSize = min($this->maxFileSize, $phpMaxSize);

    if ($file['size'] > $maxSize) {
      $maxSizeFormatted = $this->formatBytes($maxSize);
      error_log("ImageUploader: File size (" . $this->formatBytes($file['size']) . ") exceeds limit (" . $maxSizeFormatted . ")");
      throw new \Exception("File size must not exceed " . $maxSizeFormatted);
    }

    $fileInfo = pathinfo($file['name']);
    $extension = strtolower($fileInfo['extension']);

    if (!in_array($extension, $this->allowedTypes)) {
      throw new \Exception("File type not allowed. Allowed types: " . implode(', ', $this->allowedTypes));
    }

    // Generate a more unique filename with timestamp, microseconds, and random string
    $timestamp = time();
    $microseconds = microtime(true);
    $randomString = bin2hex(random_bytes(16)); // Increased from 8 to 16 bytes
    $cleanFileName = preg_replace('/[^a-zA-Z0-9\-_\.]/', '', basename($file['name']));
    $fileName = $timestamp . '_' . str_replace('.', '', $microseconds) . '_' . $randomString . '_' . $cleanFileName;
    $uploadPath = $this->baseUploadDir . $fileName;

    // Ensure the filename is unique (in case of collisions)
    $counter = 1;
    $originalFileName = $fileName;
    while (file_exists($uploadPath)) {
      $pathInfo = pathinfo($originalFileName);
      $fileName = $pathInfo['filename'] . '_' . $counter . '.' . $pathInfo['extension'];
      $uploadPath = $this->baseUploadDir . $fileName;
      $counter++;
    }

    if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
      throw new \Exception("Failed to upload file. Please check permissions.");
    }

    chmod($uploadPath, 0644);

    // Return the relative path from the public directory
    // Remove trailing slash from baseUploadDir for proper basename extraction
    $cleanBaseDir = rtrim($this->baseUploadDir, '/');
    $subdirectory = basename($cleanBaseDir);
    $relativePath = 'uploads/' . $subdirectory . '/' . $fileName;

    return $relativePath;
  }

  public function delete($filePath)
  {
    if ($filePath) {
      $fullPath = dirname(__DIR__, 2) . '/public/' . $filePath;
      if (file_exists($fullPath)) {
        return unlink($fullPath);
      }
    }
    return true;
  }

  /**
   * Parse a size string (like "2M") to bytes
   * @deprecated Use FileHelper::parseSize() instead
   */
  private function parseSize($size)
  {
    return FileHelper::parseSize($size);
  }

  /**
   * Format bytes to human readable format
   * @deprecated Use FileHelper::formatBytes() instead
   */
  private function formatBytes($size)
  {
    return FileHelper::formatBytes($size);
  }
}
