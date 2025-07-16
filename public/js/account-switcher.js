// Account Switcher JavaScript Functionality

/**
 * Toggle the account switcher dropdown
 */
function toggleAccountSwitcher() {
  const accountList = document.getElementById("accountList");
  if (accountList) {
    accountList.classList.toggle("show");
  }
}

/**
 * Switch to a different user account
 */
function switchToAccount(userId) {
  if (!userId) {
    console.error("User ID is required for switching accounts");
    return;
  }

  // Show loading state
  const accountList = document.getElementById("accountList");
  if (accountList) {
    accountList.style.opacity = "0.5";
    accountList.style.pointerEvents = "none";
  }

  // Create form data
  const formData = new FormData();
  formData.append("user_id", userId);

  // Make the request
  fetch("/inventory/public/auth/switch-session", {
    method: "POST",
    body: formData,
    headers: {
      "X-Requested-With": "XMLHttpRequest",
    },
  })
    .then((response) => {
      if (response.ok) {
        // Reload the page to reflect the new session
        window.location.reload();
      } else {
        throw new Error("Failed to switch account");
      }
    })
    .catch((error) => {
      console.error("Error switching account:", error);

      // Show error message
      if (typeof Swal !== "undefined") {
        Swal.fire({
          icon: "error",
          title: "Switch Failed",
          text: "Failed to switch to the selected account. Please try again.",
          confirmButtonColor: "#d33",
        });
      } else {
        alert("Failed to switch to the selected account. Please try again.");
      }

      // Reset loading state
      if (accountList) {
        accountList.style.opacity = "1";
        accountList.style.pointerEvents = "auto";
      }
    });
}

/**
 * Add a new account (redirect to login in new tab)
 */
function addNewAccount() {
  // Open login page in new tab
  window.open("/inventory/public/login", "_blank");

  // Hide the account switcher
  const accountList = document.getElementById("accountList");
  if (accountList) {
    accountList.classList.remove("show");
  }
}

/**
 * Logout all accounts
 */
function logoutAll() {
  if (typeof Swal !== "undefined") {
    Swal.fire({
      title: "Logout All Accounts?",
      text: "This will log out all active accounts on this device.",
      icon: "warning",
      showCancelButton: true,
      confirmButtonColor: "#dc3545",
      cancelButtonColor: "#6c757d",
      confirmButtonText: "Yes, logout all",
      cancelButtonText: "Cancel",
    }).then((result) => {
      if (result.isConfirmed) {
        performLogoutAll();
      }
    });
  } else {
    if (confirm("Are you sure you want to logout all accounts?")) {
      performLogoutAll();
    }
  }
}

/**
 * Perform the logout all action
 */
function performLogoutAll() {
  window.location.href = "/inventory/public/logout?type=all";
}

/**
 * Close account switcher when clicking outside
 */
document.addEventListener("click", function (event) {
  const accountSwitcher = document.querySelector(".account-switcher");
  const accountList = document.getElementById("accountList");

  if (
    accountSwitcher &&
    accountList &&
    !accountSwitcher.contains(event.target)
  ) {
    accountList.classList.remove("show");
  }
});

/**
 * Handle keyboard navigation
 */
document.addEventListener("keydown", function (event) {
  const accountList = document.getElementById("accountList");

  if (accountList && accountList.classList.contains("show")) {
    // Close on Escape key
    if (event.key === "Escape") {
      accountList.classList.remove("show");
      event.preventDefault();
    }
  }
});

/**
 * Initialize account switcher functionality
 */
document.addEventListener("DOMContentLoaded", function () {
  // Add event listeners for any existing account switcher elements
  const switcherBtn = document.querySelector(".account-switcher-btn");
  if (switcherBtn) {
    switcherBtn.addEventListener("click", function (e) {
      e.stopPropagation();
      toggleAccountSwitcher();
    });
  }

  // Prevent account list clicks from bubbling up
  const accountList = document.getElementById("accountList");
  if (accountList) {
    accountList.addEventListener("click", function (e) {
      e.stopPropagation();
    });
  }
});

/**
 * Refresh account list (useful after login/logout events)
 */
function refreshAccountList() {
  fetch("/inventory/public/auth/active-sessions", {
    method: "GET",
    headers: {
      "X-Requested-With": "XMLHttpRequest",
    },
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.session_count > 1) {
        // Reload page to update the account switcher UI
        window.location.reload();
      }
    })
    .catch((error) => {
      console.error("Error refreshing account list:", error);
    });
}

/**
 * Confirm logout action when multiple sessions are active
 */
function confirmLogout(event) {
  event.preventDefault();

  if (typeof Swal !== "undefined") {
    Swal.fire({
      title: "Logout Options",
      text: "What would you like to do?",
      icon: "question",
      showCancelButton: true,
      showDenyButton: true,
      confirmButtonText: "Logout Current Account",
      denyButtonText: "Logout All Accounts",
      cancelButtonText: "Cancel",
      confirmButtonColor: "#17a2b8",
      denyButtonColor: "#dc3545",
      cancelButtonColor: "#6c757d",
    }).then((result) => {
      if (result.isConfirmed) {
        // Logout current account only
        window.location.href = "/inventory/public/logout?type=current";
      } else if (result.isDenied) {
        // Logout all accounts
        window.location.href = "/inventory/public/logout?type=all";
      }
    });
  } else {
    // Fallback for browsers without SweetAlert
    const choice = confirm(
      "Do you want to logout the current account only?\n\nOK = Logout current account\nCancel = Logout all accounts"
    );
    if (choice) {
      window.location.href = "/inventory/public/logout?type=current";
    } else {
      window.location.href = "/inventory/public/logout?type=all";
    }
  }

  return false;
}
