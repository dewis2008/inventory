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

    // Close mobile header drawer if open
    const mobileHeaderDrawer = document.querySelector(".mobile-header-drawer");
    const mobileHeaderOverlay = document.querySelector(
      ".mobile-header-overlay"
    );
    const mobileHeaderMenuBtn = document.querySelector(
      ".mobile-header-menu-btn"
    );

    if (sidenav.classList.contains("active")) {
      // Close action menu when opening mobile menu
      if (mobileHeaderDrawer) mobileHeaderDrawer.classList.remove("active");
      if (mobileHeaderOverlay) mobileHeaderOverlay.classList.remove("active");
      if (mobileHeaderMenuBtn) mobileHeaderMenuBtn.classList.remove("active");
    }

    // Prevent body scrolling when menu is open
    if (sidenav.classList.contains("active")) {
      document.body.classList.add("no-scroll");
      document.body.style.overflow = "hidden";
    } else {
      document.body.classList.remove("no-scroll");
      document.body.style.overflow = "";
    }
  });

  // Close menu when clicking overlay
  overlay.addEventListener("click", function () {
    sidenav.classList.remove("active");
    overlay.classList.remove("active");
    mobileMenuBtn.classList.remove("active");
    document.body.classList.remove("no-scroll");
    document.body.style.overflow = "";
  });

  // Add ripple effect on click for nav links (exclude settings nav links and back button)
  const navLinks = document.querySelectorAll(
    ".sidenav a:not(.settings-nav a):not(.back-button)"
  );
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

        // Preserve filters and sort for stock movements
        if (path === "/inventory/public/stock-movements") {
          // Preserve filter preferences
          const showIn = localStorage.getItem("stockMovementsShowIn");
          const showOut = localStorage.getItem("stockMovementsShowOut");

          if (showIn !== null) {
            url.searchParams.set("show_in", showIn);
          }
          if (showOut !== null) {
            url.searchParams.set("show_out", showOut);
          }

          // Preserve sort preferences - check both table and grid preferences
          const tableSortPref = localStorage.getItem(
            "stockMovementsTableSortPreference"
          );
          const gridSortPref = localStorage.getItem(
            "stockMovementsGridSortPreference"
          );
          const sortPref = tableSortPref || gridSortPref;

          if (sortPref && sortPref.includes("_")) {
            const [sortColumn, sortDirection] = sortPref.split("_");
            url.searchParams.set("sort_column", sortColumn);
            url.searchParams.set("sort_direction", sortDirection);
          }
        }

        // Preserve filters and sort for suppliers
        if (path === "/inventory/public/suppliers") {
          // Preserve filter preferences
          const showActive = localStorage.getItem("suppliersShowActive");
          const showInactive = localStorage.getItem("suppliersShowInactive");

          if (showActive !== null) {
            url.searchParams.set("show_active", showActive);
          }
          if (showInactive !== null) {
            url.searchParams.set("show_inactive", showInactive);
          }

          // Preserve sort preferences - check both table and grid preferences
          const tableSortPref = localStorage.getItem(
            "supplierTableSortPreference"
          );
          const gridSortPref = localStorage.getItem(
            "supplierGridSortPreference"
          );
          const sortPref = tableSortPref || gridSortPref;

          if (sortPref && sortPref.includes("_")) {
            const [sortColumn, sortDirection] = sortPref.split("_");
            url.searchParams.set("sort_column", sortColumn);
            url.searchParams.set("sort_direction", sortDirection);
          }
        }

        // Preserve filters and sort for categories
        if (path === "/inventory/public/categories") {
          // Preserve filter preferences
          const showActive = localStorage.getItem("categoriesShowActive");
          const showInactive = localStorage.getItem("categoriesShowInactive");

          if (showActive !== null) {
            url.searchParams.set("show_active", showActive);
          }
          if (showInactive !== null) {
            url.searchParams.set("show_inactive", showInactive);
          }

          // Preserve sort preferences - check both table and grid preferences
          const tableSortPref = localStorage.getItem(
            "categoryTableSortPreference"
          );
          const gridSortPref = localStorage.getItem(
            "categoryGridSortPreference"
          );
          const sortPref = tableSortPref || gridSortPref;

          if (sortPref && sortPref.includes("_")) {
            const [sortColumn, sortDirection] = sortPref.split("_");
            url.searchParams.set("sort_column", sortColumn);
            url.searchParams.set("sort_direction", sortDirection);
          }
        }

        // Preserve filters and sort for products
        if (path === "/inventory/public/products") {
          // Preserve filter preferences
          const showActive = localStorage.getItem("productsShowActive");
          const showInactive = localStorage.getItem("productsShowInactive");
          const stockStatus = localStorage.getItem("productsStockStatus");

          if (showActive !== null) {
            url.searchParams.set("show_active", showActive);
          }
          if (showInactive !== null) {
            url.searchParams.set("show_inactive", showInactive);
          }
          if (stockStatus !== null && stockStatus !== "") {
            url.searchParams.set("stock_status", stockStatus);
          }

          // Preserve sort preferences - check both table and grid preferences
          const tableSortPref = localStorage.getItem(
            "productTableSortPreference"
          );
          const gridSortPref = localStorage.getItem(
            "productGridSortPreference"
          );
          const sortPref = tableSortPref || gridSortPref;

          if (sortPref && sortPref.includes("_")) {
            const [sortColumn, sortDirection] = sortPref.split("_");
            url.searchParams.set("sort_column", sortColumn);
            url.searchParams.set("sort_direction", sortDirection);
          }
        }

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
