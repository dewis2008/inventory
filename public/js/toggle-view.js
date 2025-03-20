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
      toggleSelectionBtn: document.getElementById("toggle-selection"),
      mainContainer: document.querySelector(".main"),
      toolbar: document.querySelector(".selection-toolbar"),
      selectionCount: document.querySelector(".selection-count"),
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
    // Add a global method to check if we're displaying empty results
    window.isShowingNoResults = () => {
      return document.querySelector(".no-results-message") !== null;
    };

    // Add a global method to toggle view while respecting empty results
    window.toggleViewRespectingResults = (view) => {
      if (window.isShowingNoResults()) {
        // If showing "no results" message, don't show the actual content views
        if (this.elements.tableView)
          this.elements.tableView.style.display = "none";
        if (this.elements.gridView)
          this.elements.gridView.style.display = "none";

        // Still update the active toggle button
        this.elements.tableBtn.classList.toggle("active", view === "table");
        this.elements.gridBtn.classList.toggle("active", view === "grid");

        // Save preference
        localStorage.setItem(
          `${this.options.storagePrefix}PreferredView`,
          view
        );
        return;
      }

      // Normal toggle behavior if we have results
      this.setView(view);
    };
  }

  init() {
    // Get stored preference
    const preferredView =
      localStorage.getItem(`${this.options.storagePrefix}PreferredView`) ||
      "table";

    // Initialize view based on preference
    this.setView(preferredView, false);

    // Bind events
    this.elements.tableBtn.addEventListener("click", () =>
      this.setView("table")
    );
    this.elements.gridBtn.addEventListener("click", () => this.setView("grid"));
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

    // Check if we're showing "no results" message safely
    const isNoResults =
      (window.isShowingNoResults && window.isShowingNoResults()) ||
      document.querySelector(".no-results-message") !== null;

    if (isNoResults) {
      // If showing "no results" message, don't show either view
      if (this.elements.tableView)
        this.elements.tableView.style.display = "none";
      if (this.elements.gridView) this.elements.gridView.style.display = "none";
    } else {
      // Normal behavior when we have results
      if (this.elements.tableView) {
        this.elements.tableView.style.display = view === "table" ? "" : "none";
      }
      if (this.elements.gridView) {
        this.elements.gridView.style.display =
          view === "grid" ? "grid" : "none";
      }
    }

    // Always update the toggle buttons
    if (this.elements.tableBtn) {
      this.elements.tableBtn.classList.toggle("active", view === "table");
    }
    if (this.elements.gridBtn) {
      this.elements.gridBtn.classList.toggle("active", view === "grid");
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

// Create and export a global instance
window.viewController = new ViewController();
