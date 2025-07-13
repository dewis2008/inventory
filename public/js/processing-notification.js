/**
 * Universal Processing Notification System
 * Provides consistent and enhanced loading notifications for all CRUD operations
 */

class ProcessingNotification {
  constructor() {
    this.isProcessing = false;
    this.currentOperation = null;
  }

  /**
   * Show processing notification for create operations
   */
  showCreateNotification(itemType, itemName = null) {
    const displayName = itemName || this._getDisplayName(itemType);
    this.currentOperation = "create";
    this.isProcessing = true;

    return this._showNotification({
      title: `🔄 Creating ${displayName}...`,
      steps: [
        { icon: "📝", text: "Validating form data" },
        { icon: "💾", text: "Saving to database" },
        { icon: "🖼️", text: "Processing images" },
        { icon: "📊", text: "Updating inventory" },
        { icon: "✅", text: "Finalizing creation" },
      ],
      progressText: `Please wait while we create your ${displayName.toLowerCase()}...`,
      minDelay: 1500,
    });
  }

  /**
   * Show processing notification for update operations
   */
  showUpdateNotification(itemType, itemName = null) {
    const displayName = itemName || this._getDisplayName(itemType);
    this.currentOperation = "update";
    this.isProcessing = true;

    return this._showNotification({
      title: `🔄 Updating ${displayName}...`,
      steps: [
        { icon: "🔍", text: "Validating changes" },
        { icon: "💾", text: "Saving updates" },
        { icon: "🖼️", text: "Processing images" },
        { icon: "📊", text: "Updating records" },
        { icon: "✅", text: "Finalizing updates" },
      ],
      progressText: `Please wait while we save your ${displayName.toLowerCase()} changes...`,
      minDelay: 1500,
    });
  }

  /**
   * Show processing notification for stock movement operations
   */
  showStockMovementNotification(movementType, quantity = null) {
    const displayName = this._getDisplayName("stock-movement");
    this.currentOperation = "stock-movement";
    this.isProcessing = true;

    const quantityText = quantity ? ` (${quantity} units)` : "";
    const actionText = movementType === "in" ? "Stock In" : "Stock Out";

    return this._showNotification({
      title: `🔄 Processing ${actionText}${quantityText}...`,
      steps: [
        { icon: "📋", text: "Validating movement data" },
        { icon: "📊", text: "Calculating stock levels" },
        { icon: "💾", text: "Recording movement" },
        { icon: "🔄", text: "Updating inventory" },
        { icon: "✅", text: "Finalizing transaction" },
      ],
      progressText: `Please wait while we process the ${actionText.toLowerCase()}...`,
      minDelay: 1500,
    });
  }

  /**
   * Show processing notification for delete operations
   */
  showDeleteNotification(itemType, itemName = null) {
    const displayName = itemName || this._getDisplayName(itemType);
    this.currentOperation = "delete";
    this.isProcessing = true;

    return this._showNotification({
      title: `🔄 Deleting ${displayName}...`,
      steps: [
        { icon: "⏳", text: "Validating request" },
        { icon: "🗑️", text: "Removing from database" },
        { icon: "🧹", text: "Cleaning up files" },
        { icon: "📊", text: "Updating inventory" },
        { icon: "✅", text: "Finalizing changes" },
      ],
      progressText: `Please wait while we delete the ${displayName.toLowerCase()}...`,
      minDelay: 1500,
    });
  }

  /**
   * Show processing notification for bulk delete operations
   */
  showBulkDeleteNotification(itemType, itemName = null, count = 0) {
    const displayName = itemName || this._getDisplayName(itemType);
    this.currentOperation = "bulk-delete";
    this.isProcessing = true;

    const countText = count > 0 ? ` (${count} items)` : "";

    return this._showNotification({
      title: `🔄 Deleting ${displayName}${countText}...`,
      steps: [
        { icon: "⏳", text: "Validating selection" },
        { icon: "🗑️", text: "Removing from database" },
        { icon: "🧹", text: "Cleaning up associated data" },
        { icon: "📊", text: "Updating inventory" },
        { icon: "✅", text: "Finalizing changes" },
      ],
      progressText: `Please wait while we delete ${
        count > 0 ? count + " " : ""
      }${displayName.toLowerCase()}...`,
      minDelay: 1500,
    });
  }

  /**
   * Show success notification after operation completion
   */
  showSuccessNotification(
    operation,
    itemType,
    itemName = null,
    additionalInfo = null
  ) {
    const displayName = itemName || this._getDisplayName(itemType);
    const operationText = this._getOperationText(operation);

    this.isProcessing = false;
    this.currentOperation = null;

    const additionalInfoHtml = additionalInfo
      ? `<p><small>${additionalInfo}</small></p>`
      : "";

    // Get appropriate success title based on operation
    let successTitle;
    let successMessage;

    switch (operation) {
      case "create":
        successTitle = "✅ Created Successfully!";
        successMessage = `<strong>${displayName}</strong> has been successfully created.`;
        break;
      case "update":
        successTitle = "✅ Updated Successfully!";
        successMessage = `<strong>${displayName}</strong> has been successfully updated.`;
        break;
      case "delete":
        successTitle = "✅ Deleted Successfully!";
        successMessage = `<strong>${displayName}</strong> has been successfully deleted.`;
        break;
      case "bulk-delete":
        successTitle = "✅ Bulk Delete Complete!";
        successMessage = `<strong>${displayName}</strong> have been successfully deleted.`;
        break;
      case "stock-movement":
        successTitle = "✅ Movement Complete!";
        successMessage = `<strong>${displayName}</strong> has been successfully processed.`;
        break;
      default:
        successTitle = "✅ Operation Complete!";
        successMessage = `<strong>${displayName}</strong> has been successfully ${operationText}.`;
    }

    return Swal.fire({
      title: successTitle,
      html: `<div class="success-notification">
              <p>${successMessage}</p>
              ${additionalInfoHtml}
              <p><small>Redirecting you back...</small></p>
             </div>`,
      icon: "success",
      timer: 3000,
      timerProgressBar: true,
      showConfirmButton: true,
      allowOutsideClick: false,
      padding: "2em",
    });
  }

  /**
   * Show error notification
   */
  showErrorNotification(operation, itemType, error, itemName = null) {
    const displayName = itemName || this._getDisplayName(itemType);
    const operationText = this._getOperationText(operation);

    this.isProcessing = false;
    this.currentOperation = null;

    return Swal.fire({
      title: `❌ ${operationText} Failed`,
      html: `<div class="error-notification">
              <p>An error occurred while ${operation}ing the ${displayName.toLowerCase()}.</p>
              <p><small><strong>Error:</strong> ${
                error.message || error || "Unknown error"
              }</small></p>
              <p><small>Please try again or contact support if the problem persists.</small></p>
             </div>`,
      icon: "error",
      showConfirmButton: true,
      padding: "2em",
    });
  }

  /**
   * Process form submission with appropriate notifications
   */
  async processFormSubmission(
    form,
    operation,
    itemType,
    options = {},
    customRequest = null
  ) {
    let formData;
    let requestUrl;
    let requestMethod = "POST";
    let requestBody;
    let requestHeaders = {
      "X-Requested-With": "XMLHttpRequest",
      "Cache-Control": "no-cache, no-store, must-revalidate",
      Pragma: "no-cache",
      Expires: "0",
    };

    // Handle custom requests (for delete operations)
    if (customRequest) {
      requestUrl = customRequest.url;
      requestMethod = customRequest.method || "POST";
      requestBody = customRequest.body;
      if (customRequest.headers) {
        requestHeaders = { ...requestHeaders, ...customRequest.headers };
      }
    } else if (form) {
      // Handle form-based requests
      formData = new FormData(form);
      requestUrl = form.action;
      requestBody = formData;
    } else {
      throw new Error("Either form or customRequest must be provided");
    }

    const itemName = options.itemName || this._getDisplayName(itemType);
    const count = options.count || 0;

    try {
      // Show appropriate processing notification
      let notificationPromise;

      if (operation === "create") {
        notificationPromise = this.showCreateNotification(itemType, itemName);
      } else if (operation === "update") {
        notificationPromise = this.showUpdateNotification(itemType, itemName);
      } else if (operation === "stock-movement") {
        const movementType = formData
          ? formData.get("type")
          : options.movementType;
        const quantity = formData ? formData.get("quantity") : options.quantity;
        notificationPromise = this.showStockMovementNotification(
          movementType,
          quantity
        );
      } else if (operation === "delete") {
        notificationPromise = this.showDeleteNotification(itemType, itemName);
      } else if (operation === "bulk-delete") {
        notificationPromise = this.showBulkDeleteNotification(
          itemType,
          itemName,
          count
        );
      } else {
        throw new Error(`Unsupported operation: ${operation}`);
      }

      // Make the request
      const response = await fetch(requestUrl, {
        method: requestMethod,
        body: requestBody,
        headers: requestHeaders,
      });

      // Wait for notification to be visible
      await notificationPromise;

      // Handle response
      if (!response.ok) {
        let errorMessage;
        try {
          const errorData = await response.json();
          errorMessage =
            errorData.message || `HTTP error! status: ${response.status}`;
        } catch (jsonError) {
          errorMessage = `HTTP error! status: ${response.status}`;
        }
        throw new Error(errorMessage);
      }

      let data;
      try {
        data = await response.json();
      } catch (jsonError) {
        // If JSON parsing fails, assume success for delete operations
        if (operation === "delete" || operation === "bulk-delete") {
          data = {
            success: true,
            message: `Successfully ${operation.replace("-", " ")}d ${itemName}`,
          };
        } else {
          throw new Error("Invalid response format");
        }
      }

      if (!data.success) {
        throw new Error(data.message || `Failed to ${operation} ${itemType}`);
      }

      // Show success notification
      await this.showSuccessNotification(
        operation,
        itemType,
        itemName,
        data.message
      );

      return data;
    } catch (error) {
      // Show error notification
      await this.showErrorNotification(operation, itemType, error, itemName);
      throw error;
    }
  }

  /**
   * Internal method to show processing notification
   */
  _showNotification(config) {
    return new Promise((resolve) => {
      Swal.fire({
        title: config.title,
        html: this._generateNotificationHTML(config),
        allowOutsideClick: false,
        allowEscapeKey: false,
        showConfirmButton: false,
        willOpen: () => {
          Swal.showLoading();
        },
      });

      // Resolve after minimum delay
      setTimeout(() => {
        resolve();
      }, config.minDelay || 1500);
    });
  }

  /**
   * Generate HTML for processing notification
   */
  _generateNotificationHTML(config) {
    const stepsHtml = config.steps
      .map(
        (step) => `
      <div class="step active">
        <span class="step-icon">${step.icon}</span>
        <span class="step-text">${step.text}</span>
      </div>
    `
      )
      .join("");

    return `
      <div class="processing-notification">
        <div class="processing-details">
          <div class="processing-steps">
            ${stepsHtml}
          </div>
          <div class="processing-progress">
            <div class="progress-bar">
              <div class="progress-fill"></div>
            </div>
            <p class="progress-text">${config.progressText}</p>
          </div>
        </div>
      </div>
    `;
  }

  /**
   * Get display name for item type
   */
  _getDisplayName(itemType) {
    const names = {
      product: "Product",
      category: "Category",
      supplier: "Supplier",
      "stock-movement": "Stock Movement",
      movement: "Stock Movement",
      stock: "Stock Movement",
    };
    return (
      names[itemType] || itemType.charAt(0).toUpperCase() + itemType.slice(1)
    );
  }

  /**
   * Get operation text for notifications
   */
  _getOperationText(operation) {
    switch (operation) {
      case "create":
        return "created";
      case "update":
        return "updated";
      case "stock-movement":
        return "processed";
      case "delete":
        return "Delete";
      case "bulk-delete":
        return "Delete";
      default:
        return "processed";
    }
  }

  /**
   * Clear cache data after operations
   */
  clearCacheData() {
    // Clear browser cache
    if (window.caches) {
      window.caches.keys().then((names) => {
        names.forEach((name) => {
          window.caches.delete(name);
        });
      });
    }

    // Clear service worker cache
    if ("serviceWorker" in navigator) {
      navigator.serviceWorker.getRegistrations().then((registrations) => {
        registrations.forEach((registration) => {
          registration.unregister();
        });
      });
    }
  }

  /**
   * Redirect with cache busting
   */
  redirectWithCacheBusting(url, delay = 500) {
    setTimeout(() => {
      const timestamp = Date.now();
      const separator = url.includes("?") ? "&" : "?";
      const cacheBustUrl = `${url}${separator}refresh=${timestamp}`;

      // Set flag to suppress next alert
      sessionStorage.setItem("suppressNextAlert", "true");

      // Clear cache and redirect
      this.clearCacheData();
      window.location.replace(cacheBustUrl);
    }, delay);
  }

  /**
   * Check if currently processing
   */
  isCurrentlyProcessing() {
    return this.isProcessing;
  }

  /**
   * Get current operation
   */
  getCurrentOperation() {
    return this.currentOperation;
  }
}

// Create global instance
window.ProcessingNotification = ProcessingNotification;
window.processingNotification = new ProcessingNotification();

// Export for module systems
if (typeof module !== "undefined" && module.exports) {
  module.exports = ProcessingNotification;
}
