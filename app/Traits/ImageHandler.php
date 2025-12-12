<?php

namespace App\Traits;

use App\Helpers\ImageUploader;
use Exception;

/**
 * ImageHandler Trait
 * 
 * Provides image upload, update, and deletion functionality
 */
trait ImageHandler
{
  /**
   * Handle image update (upload new, remove, or keep existing)
   * 
   * @param array|null $newImage New image file from $_FILES
   * @param string|null $currentImage Current image path
   * @param string|null $removeImageFlag Flag indicating image should be removed ('1' or true)
   * @param ImageUploader $uploader Image uploader instance
   * @return string Updated image path
   * @throws Exception If image upload fails
   */
  protected function handleImageUpdate(
    ?array $newImage,
    ?string $currentImage,
    ?string $removeImageFlag,
    ImageUploader $uploader
  ): string {
    $imagePath = $currentImage ?? '';

    // Check if image should be removed
    if ($removeImageFlag === '1' || $removeImageFlag === true || $removeImageFlag === 'true') {
      if ($currentImage) {
        $uploader->delete($currentImage);
      }
      return '';
    }

    // Check if new image was uploaded
    if ($newImage && is_array($newImage) && $newImage['error'] === UPLOAD_ERR_OK) {
      // Delete old image if exists
      if ($currentImage) {
        $uploader->delete($currentImage);
      }

      // Upload new image
      $uploadResult = $uploader->upload($newImage);
      if ($uploadResult) {
        $imagePath = $uploadResult;
      } else {
        throw new Exception('Failed to upload image');
      }
    }

    return $imagePath;
  }

  /**
   * Handle image upload for new entity
   * 
   * @param array|null $image Image file from $_FILES
   * @param ImageUploader $uploader Image uploader instance
   * @return string|null Uploaded image path or null
   * @throws Exception If image upload fails
   */
  protected function handleImageUpload(?array $image, ImageUploader $uploader): ?string
  {
    if (!$image || !is_array($image) || $image['error'] === UPLOAD_ERR_NO_FILE) {
      return null;
    }

    if ($image['error'] !== UPLOAD_ERR_OK) {
      throw new Exception('Image upload error occurred');
    }

    $uploadResult = $uploader->upload($image);
    if (!$uploadResult) {
      throw new Exception('Failed to upload image');
    }

    return $uploadResult;
  }

  /**
   * Delete an image file
   * 
   * @param string|null $imagePath Image path to delete
   * @param ImageUploader $uploader Image uploader instance
   * @return bool Success status
   */
  protected function deleteImage(?string $imagePath, ImageUploader $uploader): bool
  {
    if (!$imagePath) {
      return true;
    }

    return $uploader->delete($imagePath);
  }

  /**
   * Handle gallery images upload for new or existing products
   * 
   * @param array|null $galleryFiles Gallery files from $_FILES['woo_gallery']
   * @param ImageUploader $uploader Image uploader instance
   * @param array|null $existingGallery Existing gallery images to keep
   * @return array Array of gallery image paths
   * @throws Exception If any gallery image upload fails
   */
  protected function handleGalleryUpload(
    ?array $galleryFiles,
    ImageUploader $uploader,
    ?array $existingGallery = null
  ): array {
    $galleryPaths = [];

    // Keep existing gallery images if provided
    if ($existingGallery && is_array($existingGallery)) {
      $galleryPaths = array_filter($existingGallery, function ($path) {
        return !empty($path);
      });
    }

    // Check if new gallery images were uploaded
    if (!$galleryFiles || !isset($galleryFiles['name']) || empty($galleryFiles['name'][0])) {
      return $galleryPaths;
    }

    // Handle multiple file uploads
    $fileCount = count($galleryFiles['name']);

    for ($i = 0; $i < $fileCount; $i++) {
      // Skip if no file was uploaded at this index
      if ($galleryFiles['error'][$i] === UPLOAD_ERR_NO_FILE) {
        continue;
      }

      // Check for upload errors
      if ($galleryFiles['error'][$i] !== UPLOAD_ERR_OK) {
        error_log("Gallery image upload error at index {$i}: " . $galleryFiles['error'][$i]);
        continue;
      }

      // Prepare file array in the format expected by ImageUploader
      $file = [
        'name' => $galleryFiles['name'][$i],
        'type' => $galleryFiles['type'][$i],
        'tmp_name' => $galleryFiles['tmp_name'][$i],
        'error' => $galleryFiles['error'][$i],
        'size' => $galleryFiles['size'][$i]
      ];

      // Upload the image
      $uploadResult = $uploader->upload($file);
      if ($uploadResult) {
        $galleryPaths[] = $uploadResult;
      } else {
        error_log("Failed to upload gallery image at index {$i}");
      }
    }

    return $galleryPaths;
  }

  /**
   * Delete gallery images
   * 
   * @param array|string|null $galleryPaths Gallery image paths to delete (can be JSON string or array)
   * @param ImageUploader $uploader Image uploader instance
   * @return bool Success status
   */
  protected function deleteGalleryImages($galleryPaths, ImageUploader $uploader): bool
  {
    if (!$galleryPaths) {
      return true;
    }

    // Decode if JSON string
    if (is_string($galleryPaths)) {
      $galleryPaths = json_decode($galleryPaths, true);
    }

    if (!is_array($galleryPaths)) {
      return true;
    }

    $success = true;
    foreach ($galleryPaths as $path) {
      if (!empty($path)) {
        if (!$uploader->delete($path)) {
          $success = false;
        }
      }
    }

    return $success;
  }
}
