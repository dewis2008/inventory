document.addEventListener("DOMContentLoaded", function () {
  const mobileMenuBtn = document.querySelector(".mobile-menu-btn");
  const sidenav = document.querySelector(".sidenav");
  const overlay = document.querySelector(".mobile-overlay"); // Changed from .menu-overlay to .mobile-overlay

  // Add null checks to prevent errors
  if (!mobileMenuBtn || !sidenav || !overlay) {
    console.warn(
      "Sidenav elements not found. Expected mobile menu structure not present."
    );
    return;
  }

  // Toggle menu
  mobileMenuBtn.addEventListener("click", function () {
    sidenav.classList.toggle("active");
    overlay.classList.toggle("active");
    mobileMenuBtn.classList.toggle("active");
    document.body.style.overflow = sidenav.classList.contains("active")
      ? "hidden"
      : "";
  });

  // Close menu when clicking overlay
  overlay.addEventListener("click", function () {
    sidenav.classList.remove("active");
    overlay.classList.remove("active");
    mobileMenuBtn.classList.remove("active");
    document.body.style.overflow = "";
  });

  // Add ripple effect on click for nav links
  const navLinks = document.querySelectorAll(".sidenav a");
  navLinks.forEach((link) => {
    link.addEventListener("click", createRipple);
    // Ensure per_page persists across sections to avoid flash of default size
    link.addEventListener("click", function (e) {
      try {
        const href = link.getAttribute("href");
        if (!href) return;

        const url = new URL(href, window.location.origin);
        const path = url.pathname;

        // Map section paths to localStorage keys used by RowsPerPage
        const storageKeyByPath = {
          "/inventory/public/products": "productsRowsPerPage",
          "/inventory/public/categories": "categoryRowsPerPage",
          "/inventory/public/suppliers": "supplierRowsPerPage",
          "/inventory/public/stock-movements": "stockMovementsRowsPerPage",
        };

        const storageKey = storageKeyByPath[path];
        if (!storageKey) return; // Not a list page we manage

        const perPage = localStorage.getItem(storageKey) || "16";
        if (!perPage) return;

        url.searchParams.set("per_page", perPage);
        url.searchParams.set("page", "1");

        // Navigate with parameters to prevent brief render with defaults
        e.preventDefault();
        window.location.href = url.toString();
      } catch (err) {
        // Fail safe: if anything goes wrong, let default navigation proceed
      }
    });
  });
});

// Ripple effect function
function createRipple(event) {
  const button = event.currentTarget;
  const ripple = document.createElement("span");
  const rect = button.getBoundingClientRect();

  ripple.style.position = "absolute";
  ripple.style.borderRadius = "50%";
  ripple.style.backgroundColor = "rgba(255, 255, 255, 0.3)";
  ripple.style.width = ripple.style.height = "100px";
  ripple.style.left = `${event.clientX - rect.left - 50}px`;
  ripple.style.top = `${event.clientY - rect.top - 50}px`;
  ripple.style.transform = "scale(0)";
  ripple.style.animation = "ripple 0.6s linear";

  button.appendChild(ripple);
  setTimeout(() => ripple.remove(), 600);
}

// Add ripple animation styles if not already present
if (!document.querySelector("#ripple-style")) {
  const styleSheet = document.createElement("style");
  styleSheet.id = "ripple-style";
  styleSheet.textContent = `
    @keyframes ripple {
        to {
            transform: scale(4);
            opacity: 0;
        }
    }
  `;
  document.head.appendChild(styleSheet);
}
