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
}
