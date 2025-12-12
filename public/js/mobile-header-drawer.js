document.addEventListener("DOMContentLoaded", function () {
  const mobileHeaderMenuBtn = document.querySelector(".mobile-header-menu-btn");
  const mobileHeaderDrawer = document.querySelector(".mobile-header-drawer");
  const mobileHeaderOverlay = document.querySelector(".mobile-header-overlay");

  // Check if elements exist
  if (!mobileHeaderMenuBtn || !mobileHeaderDrawer || !mobileHeaderOverlay) {
    console.warn("Mobile header drawer elements not found");
    return;
  }

  // Toggle mobile header drawer
  mobileHeaderMenuBtn.addEventListener("click", function () {
    mobileHeaderDrawer.classList.toggle("active");
    mobileHeaderOverlay.classList.toggle("active");
    mobileHeaderMenuBtn.classList.toggle("active");

    // Close sidenav if open
    const sidenav = document.querySelector(".sidenav");
    const mobileOverlay = document.querySelector(".mobile-overlay");
    const mobileMenuBtn = document.querySelector(".mobile-menu-btn");

    if (mobileHeaderDrawer.classList.contains("active")) {
      // Close mobile menu when opening action menu
      if (sidenav) sidenav.classList.remove("active");
      if (mobileOverlay) mobileOverlay.classList.remove("active");
      if (mobileMenuBtn) mobileMenuBtn.classList.remove("active");
    }

    // Prevent body scrolling when drawer is open
    if (mobileHeaderDrawer.classList.contains("active")) {
      document.body.classList.add("no-scroll");
      document.body.style.overflow = "hidden";
    } else {
      document.body.classList.remove("no-scroll");
      document.body.style.overflow = "";
    }
  });

  // Close drawer when clicking overlay
  mobileHeaderOverlay.addEventListener("click", function () {
    mobileHeaderDrawer.classList.remove("active");
    mobileHeaderOverlay.classList.remove("active");
    mobileHeaderMenuBtn.classList.remove("active");
    document.body.classList.remove("no-scroll");
    document.body.style.overflow = "";
  });

  // Sync mobile search with desktop
  const mobileSearchInput = document.getElementById("mobileSearchProducts");
  const desktopSearchInput = document.getElementById("searchProducts");

  if (mobileSearchInput && desktopSearchInput) {
    mobileSearchInput.addEventListener("input", function (e) {
      desktopSearchInput.value = e.target.value;
      // Trigger search on desktop
      const searchForm = document.getElementById("searchForm");
      if (searchForm) {
        searchForm.dispatchEvent(new Event("submit"));
      }
    });

    // Sync mobile search form submission
    const mobileSearchForm = document.getElementById("mobileSearchForm");
    if (mobileSearchForm) {
      mobileSearchForm.addEventListener("submit", function (e) {
        e.preventDefault();
        desktopSearchInput.value = mobileSearchInput.value;
        const searchForm = document.getElementById("searchForm");
        if (searchForm) {
          searchForm.submit();
        }
      });
    }
  }

  // Sync mobile selection toggle with desktop
  const mobileToggleSelection = document.getElementById(
    "mobile-toggle-selection"
  );

  function triggerDesktopSelectionToggle() {
    const desktopToggleSelection = document.getElementById("toggle-selection");

    if (!desktopToggleSelection) {
      console.warn("Desktop selection toggle not found");
      return false;
    }

    desktopToggleSelection.dispatchEvent(
      new MouseEvent("click", { bubbles: true, cancelable: true })
    );
    return true;
  }

  if (mobileToggleSelection) {
    mobileToggleSelection.addEventListener("click", function () {
      const toggled = triggerDesktopSelectionToggle();

      if (!toggled) {
        return;
      }

      // Close drawer after action
      mobileHeaderDrawer.classList.remove("active");
      mobileHeaderOverlay.classList.remove("active");
      mobileHeaderMenuBtn.classList.remove("active");
      document.body.classList.remove("no-scroll");
      document.body.style.overflow = "";
    });
  }

  // Define global close drawer function
  window.closeMobileDrawer = function () {
    mobileHeaderDrawer.classList.remove("active");
    mobileHeaderOverlay.classList.remove("active");
    mobileHeaderMenuBtn.classList.remove("active");
    document.body.classList.remove("no-scroll");
    document.body.style.overflow = "";
  };

  // Note: Mobile view toggle buttons are now handled by toggle-view.js
  // This provides better integration with the ViewController class
  // We just need to close the drawer when view changes occur
  window.addEventListener("viewChanged", function () {
    window.closeMobileDrawer();
  });

  // Sync mobile filters with desktop
  const mobileShowActive = document.getElementById("mobile-show-active");
  const mobileShowInactive = document.getElementById("mobile-show-inactive");
  const mobileShowPublished = document.getElementById("mobile-show-published");
  const mobileShowDraft = document.getElementById("mobile-show-draft");
  const mobileShowPending = document.getElementById("mobile-show-pending");
  const mobileShowLowStock = document.getElementById("mobile-show-low-stock");
  const desktopShowActive = document.getElementById("show-active");
  const desktopShowInactive = document.getElementById("show-inactive");
  const desktopShowPublished = document.getElementById("show-published");
  const desktopShowDraft = document.getElementById("show-draft");
  const desktopShowPending = document.getElementById("show-pending");
  const desktopShowLowStock = document.getElementById("show-low-stock");

  // Sync checkboxes
  function syncFilters() {
    if (mobileShowActive && desktopShowActive) {
      mobileShowActive.addEventListener("change", function () {
        desktopShowActive.checked = mobileShowActive.checked;
        desktopShowActive.dispatchEvent(new Event("change"));
      });
    }

    if (mobileShowInactive && desktopShowInactive) {
      mobileShowInactive.addEventListener("change", function () {
        desktopShowInactive.checked = mobileShowInactive.checked;
        desktopShowInactive.dispatchEvent(new Event("change"));
      });
    }

    if (mobileShowPublished && desktopShowPublished) {
      mobileShowPublished.addEventListener("change", function () {
        desktopShowPublished.checked = mobileShowPublished.checked;
        desktopShowPublished.dispatchEvent(new Event("change"));
      });
    }

    if (mobileShowDraft && desktopShowDraft) {
      mobileShowDraft.addEventListener("change", function () {
        desktopShowDraft.checked = mobileShowDraft.checked;
        desktopShowDraft.dispatchEvent(new Event("change"));
      });
    }

    if (mobileShowPending && desktopShowPending) {
      mobileShowPending.addEventListener("change", function () {
        desktopShowPending.checked = mobileShowPending.checked;
        desktopShowPending.dispatchEvent(new Event("change"));
      });
    }

    if (mobileShowLowStock && desktopShowLowStock) {
      mobileShowLowStock.addEventListener("change", function () {
        desktopShowLowStock.checked = mobileShowLowStock.checked;
        desktopShowLowStock.dispatchEvent(new Event("change"));
      });
    }
  }

  syncFilters();

  // Mobile apply filters button
  const mobileApplyFilters = document.getElementById("mobile-apply-filters");
  const desktopApplyFilters = document.getElementById("apply-filters");

  if (mobileApplyFilters && desktopApplyFilters) {
    // Enable/disable mobile apply button based on desktop state
    const observer = new MutationObserver(function (mutations) {
      mutations.forEach(function (mutation) {
        if (mutation.attributeName === "disabled") {
          mobileApplyFilters.disabled = desktopApplyFilters.disabled;
        }
      });
    });

    observer.observe(desktopApplyFilters, { attributes: true });

    mobileApplyFilters.addEventListener("click", function () {
      desktopApplyFilters.click();
      // Close drawer after applying filters
      setTimeout(() => {
        mobileHeaderDrawer.classList.remove("active");
        mobileHeaderOverlay.classList.remove("active");
        mobileHeaderMenuBtn.classList.remove("active");
        document.body.classList.remove("no-scroll");
        document.body.style.overflow = "";
      }, 300);
    });
  }

  // Mobile clear filters button
  const mobileClearFilters = document.getElementById("mobile-clear-filters");
  const desktopClearFilters = document.getElementById("clear-filters");

  if (mobileClearFilters && desktopClearFilters) {
    mobileClearFilters.addEventListener("click", function () {
      desktopClearFilters.click();
      // Update mobile checkboxes
      if (mobileShowActive) mobileShowActive.checked = true;
      if (mobileShowInactive) mobileShowInactive.checked = true;
      if (mobileShowPublished) mobileShowPublished.checked = true;
      if (mobileShowDraft) mobileShowDraft.checked = true;
      if (mobileShowPending) mobileShowPending.checked = true;
      if (mobileShowLowStock) mobileShowLowStock.checked = false;
      // Close drawer after clearing filters
      setTimeout(() => {
        mobileHeaderDrawer.classList.remove("active");
        mobileHeaderOverlay.classList.remove("active");
        mobileHeaderMenuBtn.classList.remove("active");
        document.body.classList.remove("no-scroll");
        document.body.style.overflow = "";
      }, 300);
    });
  }

  // Sync mobile sort with desktop
  const mobileSortSelect = document.getElementById("mobile-sort-select");
  const desktopSortSelect = document.getElementById("sort-select");

  if (mobileSortSelect && desktopSortSelect) {
    mobileSortSelect.addEventListener("change", function () {
      desktopSortSelect.value = mobileSortSelect.value;
      desktopSortSelect.dispatchEvent(new Event("change"));
      // Close drawer after sorting
      setTimeout(() => {
        mobileHeaderDrawer.classList.remove("active");
        mobileHeaderOverlay.classList.remove("active");
        mobileHeaderMenuBtn.classList.remove("active");
        document.body.classList.remove("no-scroll");
        document.body.style.overflow = "";
      }, 300);
    });
  }

  // Mobile WooCommerce sync toggle
  const mobileWooSyncToggle = document.getElementById("mobile-woo-sync-toggle");
  const mobileWooSyncDropdown = document.getElementById(
    "mobile-woo-sync-dropdown"
  );

  if (mobileWooSyncToggle && mobileWooSyncDropdown) {
    mobileWooSyncToggle.addEventListener("click", function () {
      const isHidden = mobileWooSyncDropdown.style.display === "none";
      mobileWooSyncDropdown.style.display = isHidden ? "flex" : "none";
    });
  }

  // Close drawer when clicking any link inside (except WooCommerce buttons)
  const drawerLinks = mobileHeaderDrawer.querySelectorAll("a");
  drawerLinks.forEach(function (link) {
    link.addEventListener("click", function () {
      mobileHeaderDrawer.classList.remove("active");
      mobileHeaderOverlay.classList.remove("active");
      mobileHeaderMenuBtn.classList.remove("active");
      document.body.classList.remove("no-scroll");
      document.body.style.overflow = "";
    });
  });
});
