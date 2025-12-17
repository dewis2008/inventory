/**
 * Main Image Manager
 * Handles main product image upload, preview, and removal
 */

/**
 * Remove the main image - defined globally for onclick attribute
 */
window.removeMainImage = function (button) {
  const mainImagePreview = document.getElementById("main-image-preview");
  const mainImageInput = document.getElementById("main_image_input");
  const existingImageInput = document.querySelector(
    'input[name="existing_main_image"]'
  );

  if (mainImagePreview) {
    // For new product form, just hide the preview and clear the image
    if (mainImagePreview.querySelector("img")) {
      const img = mainImagePreview.querySelector("img");
      img.src = "";
      mainImagePreview.style.display = "none";
    } else {
      // For edit form, remove the preview entirely
      mainImagePreview.remove();
    }
  }

  // Clear the file input
  if (mainImageInput) {
    mainImageInput.value = "";
  }

  // Remove the existing image hidden input to signal removal (edit form)
  if (existingImageInput) {
    existingImageInput.remove();
  }
};

document.addEventListener("DOMContentLoaded", function () {
  const mainImageInput = document.getElementById("main_image_input");

  if (!mainImageInput) {
    return; // Exit if main image input doesn't exist on this page
  }

  // Handle file selection for new image upload
  mainImageInput.addEventListener("change", function (e) {
    const file = e.target.files[0];

    if (!file) {
      return;
    }

    // Validate file type
    if (!file.type.startsWith("image/")) {
      alert("Please select an image file.");
      mainImageInput.value = "";
      return;
    }

    // Check file size (5MB limit)
    const maxSize = 5 * 1024 * 1024; // 5MB in bytes
    if (file.size > maxSize) {
      alert(`File ${file.name} is too large. Maximum size is 5MB.`);
      mainImageInput.value = "";
      return;
    }

    // Preview the new image
    previewMainImage(file);
  });

  /**
   * Preview the main image
   */
  function previewMainImage(file) {
    const reader = new FileReader();

    reader.onload = function (e) {
      const existingPreview = document.getElementById("main-image-preview");

      if (existingPreview) {
        // Preview container exists (new product form) - just update the image
        const img = existingPreview.querySelector("img");
        if (img) {
          img.src = e.target.result;
          existingPreview.style.display = "block";
        } else {
          // Preview exists but no img - recreate it
          existingPreview.remove();
          createNewPreview(e.target.result);
        }
      } else {
        // No preview container (edit form) - create new one
        createNewPreview(e.target.result);
      }
    };

    reader.readAsDataURL(file);
  }

  /**
   * Create a new preview element
   */
  function createNewPreview(imageSrc) {
    const previewDiv = document.createElement("div");
    previewDiv.id = "main-image-preview";
    previewDiv.className = "main-image-preview";

    previewDiv.innerHTML = `
      <div class="main-image-item">
        <img src="${imageSrc}" alt="Main product image preview">
        <button type="button" class="main-image-remove" onclick="removeMainImage(this)">
          <i class="fas fa-times"></i>
        </button>
      </div>
    `;

    // Insert before the upload button container
    const uploadButton = mainImageInput.parentNode;
    uploadButton.parentNode.insertBefore(previewDiv, uploadButton);
  }
});
