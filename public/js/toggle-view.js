class ViewController {
  constructor(options) {
    this.options = {
      storagePrefix: "items",
      updateCallback: null,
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

    this.init();
  }

  init() {
    // Load preferred view on startup
    const preferredView =
      localStorage.getItem(`${this.options.storagePrefix}PreferredView`) ||
      "table";
    this.toggleView(preferredView);

    // Bind events
    if (this.elements.tableBtn) {
      this.elements.tableBtn.addEventListener("click", () =>
        this.toggleView("table")
      );
    }
    if (this.elements.gridBtn) {
      this.elements.gridBtn.addEventListener("click", () =>
        this.toggleView("grid")
      );
    }
  }

  cancelSelectionMode() {
    // Get SelectionManager instance
    const selectionManager = window.selectionManager;
    if (selectionManager) {
      selectionManager.handleCancel();
    }
  }

  toggleView(viewType) {
    const { elements } = this;

    // Store currently selected items before switching views
    const selectedItems = new Set();
    if (window.selectionManager?.state.isSelectionMode) {
      const currentItems = window.selectionManager.getSelectedElements();
      currentItems.forEach((item) => {
        const itemId =
          item.dataset[`${this.options.storagePrefix}Id`] ||
          item.dataset.id ||
          item.dataset.supplierId ||
          item.dataset.categoryId ||
          item.dataset.productId;
        if (itemId) {
          selectedItems.add(itemId);
        }
      });
    }

    // Switch view
    if (viewType === "table") {
      elements.tableView.style.display = "block";
      elements.gridView.style.display = "none";
      elements.tableBtn?.classList.add("active");
      elements.gridBtn?.classList.remove("active");
    } else {
      elements.tableView.style.display = "none";
      elements.gridView.style.display = "grid";
      elements.gridBtn?.classList.add("active");
      elements.tableBtn?.classList.remove("active");
    }

    // Save preference
    localStorage.setItem(
      `${this.options.storagePrefix}PreferredView`,
      viewType
    );

    // Update selection manager's current view
    if (window.selectionManager) {
      window.selectionManager.state.currentView = viewType;
    }

    // Restore selection state if in selection mode
    if (window.selectionManager?.state.isSelectionMode) {
      // Re-apply selection-mode class to main container
      elements.mainContainer?.classList.add("selection-mode");

      // Get all items in new view
      const items = document.querySelectorAll(
        viewType === "table"
          ? "tbody tr"
          : `.${this.options.storagePrefix}-card`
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

    // Dispatch view change event
    window.dispatchEvent(
      new CustomEvent("viewChanged", {
        detail: { view: viewType },
      })
    );
  }
}

// Create and export a global instance
window.viewController = new ViewController();
