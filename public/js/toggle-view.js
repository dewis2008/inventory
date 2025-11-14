class ViewController {
  constructor(options = {}) {
    this.options = {
      storagePrefix: "default",
      ...options,
    };

    this.elements = {
      tableView: document.getElementById("table-view"),
      gridView: document.getElementById("grid-view"),
      tableBtn: document.getElementById("table-view-btn"),
      gridBtn: document.getElementById("grid-view-btn"),
      mobileTableBtn: document.getElementById("mobile-table-view-btn"),
      mobileGridBtn: document.getElementById("mobile-grid-view-btn"),
      toggleSelectionBtn: document.getElementById("toggle-selection"),
      mainContainer: document.querySelector(".main"),
      toolbar: document.querySelector(".selection-toolbar"),
      selectionCount: document.querySelector(".selection-count"),
      gridSortControls: document.getElementById("grid-sort-controls"), // Grid view sort controls
      tableSortControls: document.getElementById("sort-controls"), // Add reference to table sort controls
    };

    if (!this.elements.tableBtn || !this.elements.gridBtn) {
      console.error("View toggle buttons not found");
      return;
    }

    // Define global helper functions BEFORE init() is called
    this.defineGlobalHelpers();

    // Now initialize the component
    this.init();
  }

  // Add this new method to define global helper functions
  defineGlobalHelpers() {
    // Store a reference to the controller instance
    const controller = this;

    // Add a global method to check if we're displaying empty results
    window.isShowingNoResults = () => {
      const noResultsEl = document.querySelector(".no-results-message");
      const searchNoResultsEl = document.querySelector(
        ".search-no-results-message"
      );

      // Check if either no-results element exists AND is visible
      const noResultsVisible =
        (noResultsEl && getComputedStyle(noResultsEl).display === "block") ||
        (searchNoResultsEl &&
          getComputedStyle(searchNoResultsEl).display === "block");

      // Also check if there are actually any items in the DOM
      const hasItemsInDOM =
        document.querySelectorAll(
          ".products-table tbody tr, .product-card, .categories-table tbody tr, .category-card, .suppliers-table tbody tr, .supplier-card"
        ).length > 0;

      // Return true if either no results are showing OR there are no items in DOM
      return noResultsVisible || !hasItemsInDOM;
    };

    // Add a global method to toggle view while respecting empty results
    // Use the stored controller reference instead of 'this'
    window.toggleViewRespectingResults = function (view) {
      if (window.isShowingNoResults()) {
        // If showing "no results" message, don't show the actual content views
        if (controller.elements.tableView)
          controller.elements.tableView.style.display = "none";
        if (controller.elements.gridView)
          controller.elements.gridView.style.display = "none";

        // Still update the active toggle button
        controller.elements.tableBtn.classList.toggle(
          "active",
          view === "table"
        );
        controller.elements.gridBtn.classList.toggle("active", view === "grid");

        // Also update mobile toggle buttons if they exist
        if (controller.elements.mobileTableBtn) {
          controller.elements.mobileTableBtn.classList.toggle(
            "active",
            view === "table"
          );
        }
        if (controller.elements.mobileGridBtn) {
          controller.elements.mobileGridBtn.classList.toggle(
            "active",
            view === "grid"
          );
        }

        // Save preference
        localStorage.setItem(
          `${controller.options.storagePrefix}PreferredView`,
          view
        );
        return;
      }

      // Normal toggle behavior if we have results
      controller.setView(view);
    };
  }

  init() {
    // Get stored preference from localStorage
    const localPreference = localStorage.getItem(
      `${this.options.storagePrefix}PreferredView`
    );
    const preferredView = localPreference || "grid";

    // Initialize view based on preference
    this.setView(preferredView, false);

    // Initialize sort controls visibility based on initial view
    // But hide them if we're showing no results
    const showingSortControls = !window.isShowingNoResults();

    // Show sort controls for both views - use single control if gridSortControls doesn't exist
    if (this.elements.tableSortControls) {
      this.elements.tableSortControls.style.display = showingSortControls
        ? "flex"
        : "none";
    }

    if (this.elements.gridSortControls) {
      this.elements.gridSortControls.style.display = showingSortControls
        ? "flex"
        : "none";
    }

    // Remove previous click handlers if there are any
    const oldTableBtn = this.elements.tableBtn;
    const oldGridBtn = this.elements.gridBtn;

    const newTableBtn = oldTableBtn.cloneNode(true);
    const newGridBtn = oldGridBtn.cloneNode(true);

    if (oldTableBtn.parentNode) {
      oldTableBtn.parentNode.replaceChild(newTableBtn, oldTableBtn);
      this.elements.tableBtn = newTableBtn;
    }

    if (oldGridBtn.parentNode) {
      oldGridBtn.parentNode.replaceChild(newGridBtn, oldGridBtn);
      this.elements.gridBtn = newGridBtn;
    }

    // Bind new events using addEventListener instead of onclick
    this.elements.tableBtn.addEventListener("click", (e) => {
      e.preventDefault();
      this.setView("table");
    });

    this.elements.gridBtn.addEventListener("click", (e) => {
      e.preventDefault();
      this.setView("grid");
    });

    // Bind mobile toggle buttons if they exist
    if (this.elements.mobileTableBtn) {
      this.elements.mobileTableBtn.addEventListener("click", (e) => {
        e.preventDefault();
        this.setView("table");
      });
    }

    if (this.elements.mobileGridBtn) {
      this.elements.mobileGridBtn.addEventListener("click", (e) => {
        e.preventDefault();
        this.setView("grid");
      });
    }
  }

  cancelSelectionMode() {
    // Get SelectionManager instance
    const selectionManager = window.selectionManager;
    if (selectionManager) {
      selectionManager.handleCancel();
    }
  }

  setView(view, savePreference = true) {
    // Cancel selection mode before changing view
    if (window.selectionManager?.state.isSelectionMode) {
      this.cancelSelectionMode();
    }

    // Check if we're showing "no results" message by checking for visibility
    const isNoResults = window.isShowingNoResults();

    if (isNoResults) {
      // If showing "no results" message, don't show either view
      if (this.elements.tableView)
        this.elements.tableView.style.display = "none";
      if (this.elements.gridView) this.elements.gridView.style.display = "none";
      if (this.elements.gridSortControls)
        this.elements.gridSortControls.style.display = "none";
      if (this.elements.tableSortControls)
        this.elements.tableSortControls.style.display = "none";
    } else {
      // Normal behavior when we have results
      if (this.elements.tableView) {
        this.elements.tableView.classList.remove("active");
        this.elements.tableView.style.display =
          view === "table" ? "block" : "none";
        if (view === "table") this.elements.tableView.classList.add("active");
      }

      if (this.elements.gridView) {
        this.elements.gridView.classList.remove("active");
        this.elements.gridView.style.display =
          view === "grid" ? "grid" : "none";
        if (view === "grid") this.elements.gridView.classList.add("active");
      }

      // Show/hide sort controls based on whether we have results
      // Use single control for both views if gridSortControls doesn't exist
      const showingSortControls = !window.isShowingNoResults();

      if (this.elements.gridSortControls) {
        this.elements.gridSortControls.style.display = showingSortControls
          ? "flex"
          : "none";
      }

      // Show/hide table sort controls for both views
      if (this.elements.tableSortControls) {
        this.elements.tableSortControls.style.display = showingSortControls
          ? "flex"
          : "none";
      }
    }

    // Save preference if requested
    if (savePreference) {
      localStorage.setItem(`${this.options.storagePrefix}PreferredView`, view);
    }

    // Always update the toggle buttons
    if (this.elements.tableBtn) {
      this.elements.tableBtn.classList.toggle("active", view === "table");
    }

    if (this.elements.gridBtn) {
      this.elements.gridBtn.classList.toggle("active", view === "grid");
    }

    // Also update mobile toggle buttons if they exist
    if (this.elements.mobileTableBtn) {
      this.elements.mobileTableBtn.classList.toggle("active", view === "table");
    }

    if (this.elements.mobileGridBtn) {
      this.elements.mobileGridBtn.classList.toggle("active", view === "grid");
    }

    // Save preference if requested
    if (savePreference) {
      localStorage.setItem(`${this.options.storagePrefix}PreferredView`, view);
    }

    // Update selection manager's current view
    if (window.selectionManager) {
      window.selectionManager.state.currentView = view;
    }

    // Restore selection state if in selection mode
    if (window.selectionManager?.state.isSelectionMode) {
      // Re-apply selection-mode class to main container
      this.elements.mainContainer?.classList.add("selection-mode");

      // Get all items in new view
      const selectedItems = window.selectionManager.state.selectedIds;
      const items = document.querySelectorAll(
        view === "table" ? "tbody tr" : `.${this.options.storagePrefix}-card`
      );

      // Re-apply selections and indicators
      items.forEach((item) => {
        const itemId =
          item.dataset[`${this.options.storagePrefix}Id`] ||
          item.dataset.id ||
          item.dataset.supplierId ||
          item.dataset.categoryId ||
          item.dataset.productId;

        if (selectedItems.has(itemId)) {
          item.classList.add("selected");
        }

        // Ensure selection indicator exists
        if (!item.querySelector(".selection-indicator")) {
          const indicator = document.createElement("div");
          indicator.className = "selection-indicator";
          indicator.innerHTML = '<i class="fas fa-check"></i>';
          item.appendChild(indicator);
        }
      });

      // Update selection count
      window.selectionManager.updateSelectionCount();
      window.selectionManager.updateSelectAllButton();
    }

    // Update stock bars after view change
    if (typeof window.updateStockBars === "function") {
      setTimeout(() => window.updateStockBars(), 0);
    }

    // Dispatch view change event
    window.dispatchEvent(
      new CustomEvent("viewChanged", {
        detail: { view: view },
      })
    );
  }
}

// Note: ViewController instances should be created per page with specific options
// Global instance removed to prevent conflicts with page-specific instances
