/**
 * Form Validation Helpers
 *
 * Shared validation utilities for all forms across the application
 */

/**
 * Clear all error states from form inputs
 */
function clearAllErrors() {
  const inputs = document.querySelectorAll("input, select, textarea");
  inputs.forEach((input) => {
    input.classList.remove(
      "error",
      "has-error",
      "valid",
      "has-success",
      "invalid"
    );
  });

  const errorElements = document.querySelectorAll(
    ".validation-error, .field-error, .error-message"
  );
  errorElements.forEach((element) => {
    element.remove();
  });
}

/**
 * Show validation error message inline below field
 *
 * @param {string} message - Error message to display
 * @param {string|null} fieldName - Name of the field to highlight (optional)
 */
function showValidationError(message, fieldName = null) {
  // Add error class to the specific field if provided
  if (fieldName) {
    showInlineError(fieldName, message);

    // Also show SweetAlert popup
    Swal.fire({
      icon: "error",
      title: "Validation Error",
      text: message,
      showConfirmButton: true,
      confirmButtonColor: "#dc3545",
    });

    // Auto-switch to the tab containing the error field
    switchToFieldTab(fieldName);
  } else {
    // If no field specified, show a general error at the top of the form
    Swal.fire({
      icon: "error",
      title: "Validation Error",
      text: message,
      showConfirmButton: true,
    });
  }
}

/**
 * Switch to the tab that contains the specified field
 *
 * @param {string} fieldName - Name of the field
 */
function switchToFieldTab(fieldName) {
  const field = document.querySelector(
    `input[name="${fieldName}"], select[name="${fieldName}"], textarea[name="${fieldName}"]`
  );

  if (!field) return;

  // Find the tab pane containing this field
  const tabPane = field.closest(".tab-pane");
  if (!tabPane) return;

  const tabId = tabPane.id;
  if (!tabId) return;

  // Find and click the corresponding tab button
  const tabsNav = document.querySelector(".tabs-nav");
  if (!tabsNav) return;

  const tabButtons = tabsNav.querySelectorAll(".tab-btn");
  tabButtons.forEach((btn) => {
    const onclickAttr = btn.getAttribute("onclick");
    if (onclickAttr && onclickAttr.includes(tabId)) {
      // Remove active class from all tabs
      tabButtons.forEach((b) => b.classList.remove("active"));
      // Add active to this tab
      btn.classList.add("active");

      // Switch tab panes
      const form = tabsNav.closest("form");
      if (form) {
        form
          .querySelectorAll(".tab-pane")
          .forEach((p) => p.classList.remove("active"));
        tabPane.classList.add("active");
      }

      // Scroll to the field
      setTimeout(() => {
        field.scrollIntoView({ behavior: "smooth", block: "center" });
        field.focus();
      }, 300);
    }
  });
}

/**
 * Mark a field as valid
 *
 * @param {string} fieldName - Name of the field to mark as valid
 */
function markFieldValid(fieldName) {
  const field = document.querySelector(
    `input[name="${fieldName}"], select[name="${fieldName}"], textarea[name="${fieldName}"]`
  );
  if (field) {
    field.classList.add("valid", "has-success");
    field.classList.remove("error", "has-error");
  }
}

/**
 * Mark a field as invalid
 *
 * @param {string} fieldName - Name of the field to mark as invalid
 */
function markFieldInvalid(fieldName) {
  const field = document.querySelector(
    `input[name="${fieldName}"], select[name="${fieldName}"], textarea[name="${fieldName}"]`
  );
  if (field) {
    field.classList.add("error", "has-error");
    field.classList.remove("valid", "has-success");
  }
}

/**
 * Display inline error message below a field
 *
 * @param {string} fieldName - Name of the field
 * @param {string} message - Error message to display
 */
function showInlineError(fieldName, message) {
  const field = document.querySelector(
    `input[name="${fieldName}"], select[name="${fieldName}"], textarea[name="${fieldName}"]`
  );
  if (field) {
    // Remove existing error message if present
    const existingError = field.parentElement.querySelector(
      ".error-message, .field-error"
    );
    if (existingError) {
      existingError.remove();
    }

    // Create and insert error message
    const errorElement = document.createElement("div");
    errorElement.className = "error-message";
    errorElement.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;

    // Insert after the input field
    field.parentElement.appendChild(errorElement);

    // Mark field as invalid
    field.classList.add("invalid", "error", "has-error");
    field.classList.remove("valid", "has-success");
  }
}

/**
 * Remove inline error message from a field
 *
 * @param {string} fieldName - Name of the field
 */
function removeInlineError(fieldName) {
  const field = document.querySelector(
    `input[name="${fieldName}"], select[name="${fieldName}"], textarea[name="${fieldName}"]`
  );
  if (field) {
    const errorElement = field.parentElement.querySelector(
      ".error-message, .field-error"
    );
    if (errorElement) {
      errorElement.remove();
    }
    field.classList.remove("error", "has-error", "invalid");
  }
}
