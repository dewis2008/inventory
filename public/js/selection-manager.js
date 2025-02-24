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
    this.elements.toggleBtn?.addEventListener("click", () =>
      this.toggleSelectionMode()
    );
    this.elements.cancelBtn?.addEventListener("click", () =>
      this.handleCancel()
    );
    this.elements.selectAllBtn?.addEventListener("click", () =>
      this.handleSelectAll()
    );
    this.elements.deleteBtn?.addEventListener("click", () =>
      this.handleBulkDelete()
    );

    document.addEventListener("click", (e) => this.handleItemClick(e));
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

      requestAnimationFrame(() => {
        this.elements.toolbar.classList.add("active");
      });
    } else {
      this.handleCancel();
    }

    this.updateSelectionCount();
    localStorage.setItem(
      `${this.options.storagePrefix}SelectionMode`,
      this.state.isSelectionMode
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

    element.classList.toggle("selected");
    this.updateSelectionCount();
    this.updateSelectAllButton(); // Add this line
  }

  handleSelectAll() {
    const elements = Array.from(this.getAllElements());
    this.state.allSelected = !this.state.allSelected; // Toggle state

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
  }

  updateSelectionCount() {
    const selectedCount = this.getSelectedElements().length;
    const totalCount = this.getAllElements().length;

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

  getSelectedElements() {
    return document.querySelectorAll(
      this.state.currentView === "table"
        ? `${this.options.tableRowSelector}.selected`
        : `${this.options.cardSelector}.selected`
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

    localStorage.removeItem(`${this.options.storagePrefix}SelectionMode`);
  }

  // Add this new method
  updateSelectAllButton() {
    if (!this.elements.selectAllBtn) return;

    const elements = Array.from(this.getAllElements());
    const allSelected = elements.every((el) =>
      el.classList.contains("selected")
    );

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
}
