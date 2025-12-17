/**
 * Gallery Manager
 * Handles product gallery image upload, preview, and reordering
 */

document.addEventListener("DOMContentLoaded", function () {
  const galleryInput = document.getElementById("woo_gallery");

  if (!galleryInput) {
    return; // Exit if gallery input doesn't exist on this page
  }

  const galleryPreview = document.getElementById("gallery-preview");
  const galleryGrid = document.getElementById("gallery-grid");

  // Track new files to upload
  let newGalleryFiles = [];

  // Handle file selection
  galleryInput.addEventListener("change", function (e) {
    const files = Array.from(e.target.files);

    if (files.length === 0) {
      return;
    }

    // Show preview container if hidden
    if (galleryPreview) {
      galleryPreview.style.display = "block";
    }

    // Add new files to the list
    files.forEach((file) => {
      if (!file.type.startsWith("image/")) {
        console.warn("Skipping non-image file:", file.name);
        return;
      }

      // Check file size (5MB limit)
      const maxSize = 5 * 1024 * 1024; // 5MB in bytes
      if (file.size > maxSize) {
        alert(`File ${file.name} is too large. Maximum size is 5MB.`);
        return;
      }

      newGalleryFiles.push(file);
      previewGalleryImage(file);
    });

    // Update the DataTransfer object with all files
    updateFileInput();
  });

  /**
   * Preview a gallery image
   */
  function previewGalleryImage(file) {
    const reader = new FileReader();

    reader.onload = function (e) {
      const itemDiv = document.createElement("div");
      itemDiv.className = "gallery-item new-item";
      itemDiv.dataset.fileName = file.name;

      itemDiv.innerHTML = `
        <img src="${e.target.result}" alt="Gallery preview">
        <button type="button" class="gallery-item-remove" onclick="removeNewGalleryImage('${file.name}', this)">
          <i class="fas fa-times"></i>
        </button>
      `;

      galleryGrid.appendChild(itemDiv);

      // Enable drag and drop for reordering
      enableDragAndDrop(itemDiv);
    };

    reader.readAsDataURL(file);
  }

  /**
   * Update the file input with current gallery files
   */
  function updateFileInput() {
    const dt = new DataTransfer();
    newGalleryFiles.forEach((file) => dt.items.add(file));
    galleryInput.files = dt.files;
  }

  /**
   * Remove a new gallery image (not yet saved)
   */
  window.removeNewGalleryImage = function (fileName, button) {
    // Remove from files array
    newGalleryFiles = newGalleryFiles.filter((f) => f.name !== fileName);

    // Update file input
    updateFileInput();

    // Remove preview
    const itemDiv = button.closest(".gallery-item");
    if (itemDiv) {
      itemDiv.remove();
    }

    // Hide preview container if no images left
    if (galleryGrid.children.length === 0 && galleryPreview) {
      galleryPreview.style.display = "none";
    }
  };

  /**
   * Remove an existing gallery image (for edit mode)
   */
  window.removeExistingGalleryImage = function (button) {
    // Remove the gallery item div (which contains the hidden input)
    const itemDiv = button.closest(".gallery-item");
    if (itemDiv) {
      itemDiv.remove();
    }

    // Hide preview container if no images left
    if (galleryGrid && galleryGrid.children.length === 0 && galleryPreview) {
      galleryPreview.style.display = "none";
    }
  };

  /**
   * Enable drag and drop for gallery items
   */
  function enableDragAndDrop(item) {
    item.draggable = true;

    item.addEventListener("dragstart", function (e) {
      e.dataTransfer.effectAllowed = "move";
      e.dataTransfer.setData("text/html", this.innerHTML);
      this.classList.add("dragging");
    });

    item.addEventListener("dragend", function () {
      this.classList.remove("dragging");

      // Remove all drag-over classes
      document.querySelectorAll(".gallery-item").forEach((i) => {
        i.classList.remove("drag-over");
      });
    });

    item.addEventListener("dragover", function (e) {
      if (e.preventDefault) {
        e.preventDefault();
      }
      e.dataTransfer.dropEffect = "move";

      const dragging = document.querySelector(".dragging");
      if (dragging && dragging !== this) {
        this.classList.add("drag-over");
      }

      return false;
    });

    item.addEventListener("dragleave", function () {
      this.classList.remove("drag-over");
    });

    item.addEventListener("drop", function (e) {
      if (e.stopPropagation) {
        e.stopPropagation();
      }

      const dragging = document.querySelector(".dragging");
      if (dragging && dragging !== this) {
        // Swap the items
        const allItems = Array.from(galleryGrid.children);
        const dragIndex = allItems.indexOf(dragging);
        const dropIndex = allItems.indexOf(this);

        if (dragIndex < dropIndex) {
          this.parentNode.insertBefore(dragging, this.nextSibling);
        } else {
          this.parentNode.insertBefore(dragging, this);
        }

        // Update file order for new images
        reorderNewFiles();
      }

      this.classList.remove("drag-over");
      return false;
    });
  }

  /**
   * Reorder new files array based on DOM order
   */
  function reorderNewFiles() {
    const newOrder = [];
    const items = galleryGrid.querySelectorAll(".gallery-item.new-item");

    items.forEach((item) => {
      const fileName = item.dataset.fileName;
      const file = newGalleryFiles.find((f) => f.name === fileName);
      if (file) {
        newOrder.push(file);
      }
    });

    newGalleryFiles = newOrder;
    updateFileInput();
  }

  // Enable drag and drop for existing items (edit mode)
  document.querySelectorAll(".gallery-item").forEach((item) => {
    enableDragAndDrop(item);
  });

  // Form validation before submit
  const form = galleryInput.closest("form");
  if (form) {
    form.addEventListener("submit", function (e) {
      // Validate gallery images
      const allItems = galleryGrid.querySelectorAll(".gallery-item");

      // Optional: Add maximum gallery size limit
      const maxGalleryImages = 10;
      if (allItems.length > maxGalleryImages) {
        e.preventDefault();
        alert(
          `Maximum ${maxGalleryImages} gallery images allowed. Please remove some images.`
        );
        return false;
      }
    });
  }
});
