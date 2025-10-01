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
    input.classList.remove("error", "has-error", "valid", "has-success");
  });

  const errorElements = document.querySelectorAll(".validation-error");
  errorElements.forEach((element) => {
    element.remove();
  });
}

/**
 * Show validation error message with SweetAlert
 *
 * @param {string} message - Error message to display
 * @param {string|null} fieldName - Name of the field to highlight (optional)
 */
function showValidationError(message, fieldName = null) {
  // Add error class to the specific field if provided
  if (fieldName) {
    const field = document.querySelector(
      `input[name="${fieldName}"], select[name="${fieldName}"], textarea[name="${fieldName}"]`
    );
    if (field) {
      field.classList.add("error", "has-error");
      field.classList.remove("valid", "has-success");
    }
  }

  Swal.fire({
    icon: "error",
    title: "Validation Error",
    text: message,
    showConfirmButton: true,
    confirmButtonColor: "#d33",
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
    const existingError =
      field.parentElement.querySelector(".validation-error");
    if (existingError) {
      existingError.remove();
    }

    // Create and insert error message
    const errorElement = document.createElement("span");
    errorElement.className = "validation-error";
    errorElement.textContent = message;
    field.parentElement.appendChild(errorElement);

    // Mark field as invalid
    markFieldInvalid(fieldName);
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
    const errorElement = field.parentElement.querySelector(".validation-error");
    if (errorElement) {
      errorElement.remove();
    }
    field.classList.remove("error", "has-error");
  }
}
