class SelectionManager {
  constructor(options) {
    this.options = {
      tableWrapper: "#table-view",
      gridWrapper: "#grid-view",
      tableRowSelector: "tbody tr",
      cardSelector:
        ".product-card, .category-card, .supplier-card, .movement-card",
      deleteEndpoint: "/inventory/public/items/bulk-delete",
      idAttribute: "id",
      ...options,
    };

    // Initialize rows per page
    new RowsPerPage({
      storagePrefix: this.options.storagePrefix,
    });

    this.state = {
      isSelectionMode: false, // Always start with selection mode off
      currentView:
        localStorage.getItem(`${this.options.storagePrefix}PreferredView`) ||
        "table",
      allSelected: false,
    };

    this.elements = {
      toggleBtn: document.getElementById("toggle-selection"),
      toolbar: document.querySelector(".selection-toolbar"),
      counter: document.querySelector(".selection-count"),
      cancelBtn: document.getElementById("cancel-selection"),
      deleteBtn: document.getElementById("delete-selected"),
      selectAllBtn: document.getElementById("toolbar-select-all"),
      pagination: document.querySelector(".pagination"),
      rowsPerPage: document.getElementById("rows-per-page"),
    };

    window.selectionManager = this;
    this.bindEvents();
    this.listenToViewChanges();
  }

  bindEvents() {
    // First, remove existing event listeners
    if (this.elements.toggleBtn) {
      const toggleBtn = this.elements.toggleBtn;
      const newToggleBtn = toggleBtn.cloneNode(true);
      toggleBtn.parentNode.replaceChild(newToggleBtn, toggleBtn);
      this.elements.toggleBtn = newToggleBtn;

      // Add new event listener
      newToggleBtn.addEventListener("click", (e) => {
        e.preventDefault();
        this.toggleSelectionMode();
      });
    }

    // Do the same for other buttons
    if (this.elements.cancelBtn) {
      const cancelBtn = this.elements.cancelBtn;
      const newCancelBtn = cancelBtn.cloneNode(true);
      cancelBtn.parentNode.replaceChild(newCancelBtn, cancelBtn);
      this.elements.cancelBtn = newCancelBtn;

      newCancelBtn.addEventListener("click", (e) => {
        e.preventDefault();
        this.handleCancel();
      });
    }

    if (this.elements.selectAllBtn) {
      const selectAllBtn = this.elements.selectAllBtn;
      const newSelectAllBtn = selectAllBtn.cloneNode(true);
      selectAllBtn.parentNode.replaceChild(newSelectAllBtn, selectAllBtn);
      this.elements.selectAllBtn = newSelectAllBtn;

      newSelectAllBtn.addEventListener("click", (e) => {
        e.preventDefault();
        this.handleSelectAll();
      });
    }

    if (this.elements.deleteBtn) {
      const deleteBtn = this.elements.deleteBtn;
      const newDeleteBtn = deleteBtn.cloneNode(true);
      deleteBtn.parentNode.replaceChild(newDeleteBtn, deleteBtn);
      this.elements.deleteBtn = newDeleteBtn;

      newDeleteBtn.addEventListener("click", (e) => {
        e.preventDefault();
        this.handleBulkDelete();
      });
    }

    // Use event delegation for item clicks to prevent duplicates
    this._onItemClick = (e) => this.handleItemClick(e);
  }

  listenToViewChanges() {
    window.addEventListener("viewChanged", () => {
      if (this.state.isSelectionMode) {
        this.handleCancel();
      }
    });
  }

  async toggleSelectionMode() {
    this.state.isSelectionMode = !this.state.isSelectionMode;
    document.querySelector(".main").classList.toggle("selection-mode");

    if (this.state.isSelectionMode) {
      const items = this.getAllElements();
      items.forEach((item) => {
        const existingIndicator = item.querySelector(".selection-indicator");
        if (existingIndicator) {
          existingIndicator.remove();
        }

        const indicator = document.createElement("div");
        indicator.className = "selection-indicator";
        indicator.innerHTML = '<i class="fas fa-check"></i>';

        // For table view
        if (this.state.currentView === "table") {
          const firstCell = item.querySelector("td");
          if (firstCell) {
            firstCell.style.position = "relative";
            firstCell.insertBefore(indicator, firstCell.firstChild);
          }
        } else {
          // For grid view
          item.style.position = "relative";
          item.insertBefore(indicator, item.firstChild);
        }
      });

      // Show toolbar and hide pagination/rows per page
      this.elements.toolbar.style.display = "flex";
      if (this.elements.pagination) {
        this.elements.pagination.style.display = "none";
      }
      if (this.elements.rowsPerPage) {
        this.elements.rowsPerPage.style.display = "none";
      }

      // Add animation class after display is set
      setTimeout(() => {
        this.elements.toolbar.classList.add("active");
      }, 10);

      // Tell the filter manager that selection mode is active
      if (
        window.filterManager &&
        typeof window.filterManager.setSelectionMode === "function"
      ) {
        try {
          window.filterManager.setSelectionMode(true, true);
        } catch (error) {
          console.error("Error in filterManager.setSelectionMode:", error);
        }
      }
    } else {
      // Let handleCancel take care of cleanup
      this.handleCancel();
      return; // Exit early to prevent double calls
    }

    this.updateSelectionCount();
    localStorage.setItem(
      `${this.options.storagePrefix}SelectionMode`,
      this.state.isSelectionMode ? "true" : "false"
    );
  }

  handleItemClick(e) {
    if (!this.state.isSelectionMode) return;

    const element = e.target.closest(
      this.state.currentView === "table"
        ? this.options.tableRowSelector
        : this.options.cardSelector
    );

    if (!element || e.target.closest("a, button")) return;

    // Toggle selection with forced reflow
    element.classList.toggle("selected");
    void element.offsetWidth; // Force reflow

    // Update UI immediately
    this.updateSelectionCount();
    this.updateSelectAllButton();

    // Notify FilterManager with a slight delay to ensure DOM updates
    setTimeout(() => {
      if (window.filterManager) {
        window.filterManager.onSelectionChanged(element);
      }
    }, 0);
  }

  handleSelectAll() {
    // Get fresh list of visible elements
    const elements = Array.from(this.getVisibleElements());
    this.state.allSelected = !this.state.allSelected;

    elements.forEach((el) => {
      el.classList.toggle("selected", this.state.allSelected);
    });

    // Update button text and icon
    if (this.elements.selectAllBtn) {
      if (this.state.allSelected) {
        this.elements.selectAllBtn.innerHTML =
          '<i class="fas fa-times-circle"></i> Deselect All';
      } else {
        this.elements.selectAllBtn.innerHTML =
          '<i class="fas fa-check-double"></i> Select All';
      }
    }

    this.updateSelectionCount();

    // Notify FilterManager about bulk selection change
    if (window.filterManager) {
      window.filterManager.refreshFilters();
    }
  }

  updateSelectionCount() {
    // Get the counts from filtered functions
    const visibleElements = this.getVisibleElements();
    const selectedElements = this.getSelectedElements();

    const selectedCount = selectedElements.length;
    const totalCount = visibleElements.length;

    // Add animation class
    this.elements.counter.classList.add("updating");
    this.elements.counter.textContent = `${selectedCount} of ${totalCount} selected`;

    // Remove animation class after animation completes
    setTimeout(() => {
      this.elements.counter.classList.remove("updating");
    }, 300);

    this.elements.deleteBtn.style.display =
      selectedCount > 0 ? "inline-block" : "none";
  }

  getAllElements() {
    return document.querySelectorAll(
      this.state.currentView === "table"
        ? this.options.tableRowSelector
        : this.options.cardSelector
    );
  }

  // Remove duplicate getVisibleElements method
  getVisibleElements() {
    const selector =
      this.state.currentView === "table"
        ? this.options.tableRowSelector
        : this.options.cardSelector;

    // Use the most reliable method to check visibility:
    // 1. Get all elements that match our selector
    // 2. Filter to only those that are actually visible
    return Array.from(document.querySelectorAll(selector)).filter((el) => {
      // Most reliable visibility check - checks all possible ways an element could be hidden
      const style = window.getComputedStyle(el);
      const isVisible =
        style.display !== "none" &&
        style.visibility !== "hidden" &&
        style.opacity !== "0";

      // Additional check for table rows with zero height (sometimes happens)
      if (el.tagName === "TR") {
        return isVisible && el.offsetHeight > 0;
      }

      return isVisible;
    });
  }

  getSelectedElements() {
    // Get only visible AND selected elements
    return this.getVisibleElements().filter((el) =>
      el.classList.contains("selected")
    );
  }

  async handleBulkDelete() {
    const selectedIds = Array.from(this.getSelectedElements())
      .map((el) => {
        // Check for different possible ID data attributes
        return (
          el.dataset[`${this.options.storagePrefix}Id`] ||
          el.dataset.id ||
          el.dataset.supplierId ||
          el.dataset.categoryId ||
          el.dataset.productId
        );
      })
      .filter(Boolean);

    if (!selectedIds.length) return;

    const confirmResult = await Swal.fire({
      title: "Are you sure?",
      text: `You are about to delete ${selectedIds.length} items`,
      icon: "warning",
      showCancelButton: true,
      confirmButtonColor: "#d33",
      cancelButtonColor: "#3085d6",
      confirmButtonText: "Yes, delete them!",
    });

    if (confirmResult.isConfirmed) {
      try {
        const response = await fetch(this.options.deleteEndpoint, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            Accept: "application/json",
          },
          body: JSON.stringify({ ids: selectedIds }),
        });

        if (!response.ok) {
          throw new Error(`HTTP error! status: ${response.status}`);
        }

        const data = await response.json();

        if (data.success) {
          await Swal.fire("Deleted!", "Items have been deleted.", "success");
          window.location.reload();
        } else {
          throw new Error(data.message || "Failed to delete items");
        }
      } catch (error) {
        console.error("Delete error:", error);
        Swal.fire("Error!", error.message, "error");
      }
    }
  }

  handleCancel() {
    this.state.isSelectionMode = false;
    document.querySelector(".main").classList.remove("selection-mode");

    // Clear selections
    const elements = Array.from(this.getAllElements());
    elements.forEach((el) => {
      el.classList.remove("selected");
      const indicator = el.querySelector(".selection-indicator");
      if (indicator) {
        indicator.remove();
      }
    });

    // Reset UI
    this.elements.counter.textContent = "0 items selected";
    this.elements.toolbar.classList.remove("active");
    setTimeout(() => {
      this.elements.toolbar.style.display = "none";
    }, 300);

    // Show pagination and rows per page again
    if (this.elements.pagination) {
      this.elements.pagination.style.display = "flex";
    }
    if (this.elements.rowsPerPage) {
      this.elements.rowsPerPage.style.display = "block";
    }

    // Reset select all button
    if (this.elements.selectAllBtn) {
      this.elements.selectAllBtn.innerHTML =
        '<i class="fas fa-check-double"></i> Select All';
    }
    this.state.allSelected = false;

    // Tell the filter manager that selection mode is inactive
    if (window.filterManager) {
      window.filterManager.setSelectionMode(false);
    }

    localStorage.removeItem(`${this.options.storagePrefix}SelectionMode`);
  }

  updateSelectAllButton() {
    if (!this.elements.selectAllBtn) return;

    const elements = Array.from(this.getVisibleElements()); // Changed to only check visible elements
    const allSelected =
      elements.length > 0 &&
      elements.every((el) => el.classList.contains("selected"));

    this.state.allSelected = allSelected;
    this.elements.selectAllBtn.innerHTML = allSelected
      ? '<i class="fas fa-times-circle"></i> Deselect All'
      : '<i class="fas fa-check-double"></i> Select All';
  }

  // Add this new method
  restoreSelectionState() {
    if (this.state.isSelectionMode) {
      const selectedIds = JSON.parse(
        localStorage.getItem(`${this.options.storagePrefix}SelectedIds`) || "[]"
      );
      if (selectedIds.length) {
        this.toggleSelectionMode();
        selectedIds.forEach((id) => {
          const element = document.querySelector(
            `[data-${this.options.storagePrefix}-id="${id}"]`
          );
          if (element) {
            element.classList.add("selected");
          }
        });
        this.updateSelectionCount();
        this.updateSelectAllButton();
      } else {
        localStorage.removeItem(`${this.options.storagePrefix}SelectionMode`);
      }
    }
  }

  // Keep only one implementation of refreshSelectionUI
  refreshSelectionUI() {
    if (!this.state.isSelectionMode) return;

    // Force DOM updates to complete
    document.body.classList.add("force-repaint");
    void document.body.offsetWidth;
    document.body.classList.remove("force-repaint");

    // Update counts with fresh DOM state
    this.updateSelectionCount();
    this.updateSelectAllButton();

    // Force selection indicators to update based on actual computed visibility
    const allElements = this.getAllElements();
    allElements.forEach((item) => {
      const indicator = item.querySelector(".selection-indicator");
      if (indicator) {
        const computedStyle = window.getComputedStyle(item);
        const isVisible = computedStyle.display !== "none";

        // Use more direct approach to ensure visibility updates
        if (isVisible) {
          indicator.style.visibility = "visible";
          indicator.style.opacity = "1";
        } else {
          indicator.style.visibility = "hidden";
          indicator.style.opacity = "0";
        }
      }
    });

    // Dispatch custom event that filter manager can listen for
    document.dispatchEvent(new CustomEvent("selectionUIRefreshed"));
  }

  /**
   * Reapplies selection mode after content changes (search, pagination, etc)
   */
  reapplySelectionMode() {
    console.log("SelectionManager: Reapplying selection mode");

    // Update state
    this.state.isSelectionMode = true;

    // Apply to UI
    document.querySelector(".main").classList.add("selection-mode");

    // Make toolbar visible
    this.elements.toolbar.style.display = "flex";
    this.elements.toolbar.classList.add("active");

    // Hide pagination components
    if (this.elements.pagination) {
      this.elements.pagination.style.display = "none";
    }
    if (this.elements.rowsPerPage) {
      this.elements.rowsPerPage.style.display = "none";
    }

    // Tell the filter manager we're in selection mode
    if (
      window.filterManager &&
      typeof window.filterManager.setSelectionMode === "function"
    ) {
      window.filterManager.setSelectionMode(true, true);
    }

    // Rebind all events
    this.bindEvents();

    // Update UI state
    this.updateSelectionCount();
    this.updateSelectAllButton();
  }
}
