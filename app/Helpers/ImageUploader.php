<?php

namespace App\Helpers;

class ImageUploader
{
  private $baseUploadDir;
  private $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
  private $maxFileSize = 5242880; // 5MB

  public function __construct($subdirectory)
  {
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
      throw new \Exception("File upload failed");
    }

    if ($file['size'] > $this->maxFileSize) {
      throw new \Exception("File size exceeds maximum limit of 5MB");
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

    // Log the upload for debugging
    error_log("ImageUploader: Successfully uploaded file to: " . $relativePath);
    error_log("ImageUploader: Base upload dir: " . $this->baseUploadDir);
    error_log("ImageUploader: Subdirectory: " . $subdirectory);
    error_log("ImageUploader: Full upload path: " . $uploadPath);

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
}
