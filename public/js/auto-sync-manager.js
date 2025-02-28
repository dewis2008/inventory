/**
 * AutoSyncManager - Ensures filter and selection stay in sync automatically
 */
class AutoSyncManager {
  constructor() {
    this.initialized = false;

    // Wait for DOM to be ready
    if (document.readyState === "loading") {
      document.addEventListener("DOMContentLoaded", () => this.init());
    } else {
      this.init();
    }
  }

  init() {
    if (this.initialized) return;

    // Watch for any filter changes
    this.watchFilterChanges();

    // Watch for selection mode toggle
    this.watchSelectionMode();

    // Monitor DOM mutations for dynamic elements
    this.setupMutationObserver();

    this.initialized = true;
  }

  watchFilterChanges() {
    // Watch filter checkboxes
    const filterCheckboxes = document.querySelectorAll(
      "#show-active, #show-inactive, #show-low-stock"
    );
    filterCheckboxes.forEach((checkbox) => {
      checkbox.addEventListener("change", () => {
        this.scheduleSync();
      });
    });

    // Watch filter reset buttons
    const resetButtons = document.querySelectorAll(
      "#quick-reset-filter, #clear-filters"
    );
    resetButtons.forEach((button) => {
      button.addEventListener("click", () => {
        this.scheduleSync();
      });
    });

    // Listen for custom events
    document.addEventListener("filtersApplied", () => {
      this.scheduleSync();
    });
  }

  watchSelectionMode() {
    // Watch the selection toggle button
    const toggleBtn = document.getElementById("toggle-selection");
    if (toggleBtn) {
      toggleBtn.addEventListener("click", () => {
        // Short delay to let selection manager update the state
        setTimeout(() => {
          if (window.selectionManager?.state?.isSelectionMode) {
            this.scheduleSync();
          }
        }, 100);
      });
    }

    // Selection action buttons
    const selectionButtons = document.querySelectorAll(
      "#toolbar-select-all, #cancel-selection"
    );
    selectionButtons.forEach((button) => {
      button.addEventListener("click", () => {
        this.scheduleSync();
      });
    });
  }

  setupMutationObserver() {
    // Watch for DOM changes that might indicate filtering or selection changes
    this.observer = new MutationObserver((mutations) => {
      let shouldSync = false;

      mutations.forEach((mutation) => {
        // Check if selection or visibility changed
        if (mutation.type === "attributes") {
          if (
            mutation.attributeName === "class" &&
            mutation.target.classList.contains("selected")
          ) {
            shouldSync = true;
          } else if (
            mutation.attributeName === "style" &&
            mutation.target.style.display !== undefined
          ) {
            shouldSync = true;
          }
        }
      });

      if (shouldSync && window.selectionManager?.state?.isSelectionMode) {
        this.scheduleSync();
      }
    });

    // Start observing with a delay to ensure the DOM is ready
    setTimeout(() => {
      const target =
        document.querySelector(".content-wrapper") || document.body;
      this.observer.observe(target, {
        attributes: true,
        attributeFilter: ["class", "style"],
        subtree: true,
      });
    }, 500);
  }

  scheduleSync() {
    // Only sync if in selection mode
    if (!window.selectionManager?.state?.isSelectionMode) {
      return;
    }

    // Debounce to prevent multiple syncs in rapid succession
    clearTimeout(this._syncTimeout);
    this._syncTimeout = setTimeout(() => {
      this.performSync();
    }, 50);
  }

  performSync() {
    // Directly call refresh methods
    if (window.filterManager) {
      window.filterManager._cacheInvalidated = true;
      window.filterManager.applyFilters();
    }

    if (window.selectionManager?.refreshSelectionUI) {
      window.selectionManager.refreshSelectionUI();
    }
  }
}

// Initialize auto-sync manager
const autoSyncManager = new AutoSyncManager();
