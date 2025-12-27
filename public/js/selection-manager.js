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
      storagePrefix: "default",
      ...options,
    };

    // Initialize state with better defaults
    this.state = {
      isSelectionMode: false,
      currentView:
        localStorage.getItem(`${this.options.storagePrefix}PreferredView`) ||
        "table",
      allSelected: false,
      selectedIds: new Set(), // Track selection by IDs for persistence
      visibleIds: new Set(), // Track which IDs are currently visible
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

    // Make this instance available globally
    window.selectionManager = this;

    // Important: Check if this is a page refresh to exit selection mode
    this._checkForPageRefreshed();

    // Only restore selection if not a page refresh
    const wasInSelectionMode =
      localStorage.getItem(`${this.options.storagePrefix}SelectionMode`) ===
      "true";

    this.bindEvents();
    this.listenToViewChanges();
    this.listenToSearchEvents();

    // Restore selection mode if needed (after binding events) and if not a page refresh
    if (wasInSelectionMode && !this._wasPageRefreshed) {
      setTimeout(() => this.restoreSelectionState(), 100);
    }
  }

  // Add method to detect page refresh
  _checkForPageRefreshed() {
    this._wasPageRefreshed = false;

    // Store the last action timestamp in sessionStorage
    const lastActionTime = sessionStorage.getItem("lastActionTime");
    const currentTime = new Date().getTime();

    if (lastActionTime) {
      // If there's a timestamp and it's recent (less than 5 seconds),
      // consider it a page refresh and clear selection mode
      const timeDiff = currentTime - parseInt(lastActionTime);
      if (timeDiff < 5000) {
        this._wasPageRefreshed = true;

        // Clear selection mode state on page refresh
        localStorage.removeItem(`${this.options.storagePrefix}SelectionMode`);
        localStorage.removeItem(`${this.options.storagePrefix}SelectedIds`);
      }
    }

    // Update the timestamp for next check
    sessionStorage.setItem("lastActionTime", currentTime.toString());

    // Also listen to beforeunload to detect when user is navigating away
    window.addEventListener("beforeunload", () => {
      sessionStorage.setItem("lastActionTime", new Date().getTime().toString());
    });
  }

  bindEvents() {
    // Safely bind event listeners with cleanup
    this._safelyBindClick(this.elements.toggleBtn, () => {
      this.toggleSelectionMode();
    });

    this._safelyBindClick(this.elements.cancelBtn, () => {
      this.handleCancel();
    });

    this._safelyBindClick(this.elements.selectAllBtn, () => {
      this.handleSelectAll();
    });

    this._safelyBindClick(this.elements.deleteBtn, () => {
      this.handleBulkDelete();
    });

    // Bind item click handlers
    this._bindItemClickHandlers();

    // Update visible IDs after binding events
    this._updateVisibleIds();
  }

  _bindItemClickHandlers() {
    // Remove previous handlers to prevent duplicates
    if (this._onItemClick) {
      const tableContainer = document.querySelector(this.options.tableWrapper);
      const gridContainer = document.querySelector(this.options.gridWrapper);

      if (tableContainer) {
        tableContainer.removeEventListener("click", this._onItemClick);
      }
      if (gridContainer) {
        gridContainer.removeEventListener("click", this._onItemClick);
      }
    }

    // Create new handler with improved event delegation
    this._onItemClick = this._handleItemClickWrapper.bind(this);

    // Bind to specific containers for better performance
    const tableContainer = document.querySelector(this.options.tableWrapper);
    const gridContainer = document.querySelector(this.options.gridWrapper);

    if (tableContainer) {
      tableContainer.addEventListener("click", this._onItemClick);
    }

    if (gridContainer) {
      gridContainer.addEventListener("click", this._onItemClick);
    }
  }

  _safelyBindClick(element, handler) {
    if (!element) return;

    // Remove existing click listeners to prevent duplicates
    const newElement = element.cloneNode(true);
    if (element.parentNode) {
      element.parentNode.replaceChild(newElement, element);

      // Update reference in elements object
      for (const key in this.elements) {
        if (this.elements[key] === element) {
          this.elements[key] = newElement;
        }
      }

      // Add the event listener
      newElement.addEventListener("click", (e) => {
        e.preventDefault();
        handler();
      });
    }
  }

  _updateVisibleIds() {
    // Update the set of visible IDs for accurate count calculation
    this.state.visibleIds.clear();
    const visibleElements = this.getVisibleElements();

    visibleElements.forEach((el) => {
      const id = this._getElementId(el);
      if (id) {
        this.state.visibleIds.add(id);
      }
    });
  }

  _handleItemClickWrapper(e) {
    if (!this.state.isSelectionMode) return;

    const selector =
      this.state.currentView === "table"
        ? this.options.tableRowSelector
        : this.options.cardSelector;

    const element = e.target.closest(selector);

    // Skip if no matching element or clicking on interactive elements
    if (!element || e.target.closest("a, button, input, .no-select")) {
      return;
    }

    // Skip variation rows - they should not be selectable
    if (element.classList.contains("variation-row")) {
      return;
    }

    // Toggle selection
    element.classList.toggle("selected");

    // Track selection by ID for persistence
    const id = this._getElementId(element);

    if (id) {
      if (element.classList.contains("selected")) {
        this.state.selectedIds.add(id);
      } else {
        this.state.selectedIds.delete(id);
      }

      // Save selection to localStorage
      this._saveSelectionToStorage();
    }

    // Update UI immediately
    this.updateSelectionCount();
    this.updateSelectAllButton();

    // Notify FilterManager about selection change
    if (
      window.filterManager &&
      typeof window.filterManager.onSelectionChanged === "function"
    ) {
      window.filterManager.onSelectionChanged(element);
    }
  }

  _getElementId(element) {
    // Try different data attributes to find ID
    const id =
      element.dataset[this.options.idAttribute] ||
      element.dataset[`${this.options.storagePrefix}Id`] ||
      element.dataset.id ||
      element.dataset.categoryId || // This will catch data-category-id attributes
      element.dataset.supplierId ||
      element.dataset.productId;

    return id;
  }

  _saveSelectionToStorage() {
    localStorage.setItem(
      `${this.options.storagePrefix}SelectedIds`,
      JSON.stringify([...this.state.selectedIds])
    );
  }

  listenToViewChanges() {
    window.addEventListener("viewChanged", (e) => {
      // Update current view in state
      this.state.currentView =
        e.detail?.view ||
        localStorage.getItem(`${this.options.storagePrefix}PreferredView`) ||
        "table";

      if (this.state.isSelectionMode) {
        // Reapply selection mode with the new view
        setTimeout(() => this.reapplySelectionMode(), 100);
      }
    });
  }

  listenToSearchEvents() {
    // Listen for custom events from AjaxSearchHandler/FilterManager
    document.addEventListener("searchResultsRendered", () => {
      // Update which IDs are currently visible
      this._updateVisibleIds();

      if (this.state.isSelectionMode) {
        setTimeout(() => {
          // Rebind click handlers after DOM update
          this._bindItemClickHandlers();

          // Apply selection indicators to new elements
          this._reapplySelectionIndicators();

          // Mark selected elements
          this._reapplySelectedState();

          // Update UI counters
          this.updateSelectionCount();
          this.updateSelectAllButton();
        }, 100);
      }
    });

    document.addEventListener("filtersApplied", () => {
      // Update which IDs are currently visible
      this._updateVisibleIds();

      if (this.state.isSelectionMode) {
        setTimeout(() => {
          // Rebind click handlers after filter is applied
          this._bindItemClickHandlers();

          // Update counts and UI
          this.updateSelectionCount();
          this.updateSelectAllButton();
        }, 100);
      }
    });
  }

  async toggleSelectionMode() {
    this.state.isSelectionMode = !this.state.isSelectionMode;

    // Update current view state
    this.state.currentView =
      localStorage.getItem(`${this.options.storagePrefix}PreferredView`) ||
      "table";

    document
      .querySelector(".main")
      .classList.toggle("selection-mode", this.state.isSelectionMode);

    if (this.state.isSelectionMode) {
      // Create selection indicators for all items
      const items = this.getAllElements();
      items.forEach(this._addSelectionIndicator.bind(this));

      // Show toolbar and hide pagination controls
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

      // Tell FilterManager that selection mode is active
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
      return;
    }

    // Update visible IDs
    this._updateVisibleIds();
    this.updateSelectionCount();

    localStorage.setItem(
      `${this.options.storagePrefix}SelectionMode`,
      this.state.isSelectionMode ? "true" : "false"
    );
  }

  _addSelectionIndicator(item) {
    // Don't add if already present
    if (item.querySelector(".selection-indicator")) return;

    // Create new indicator
    const indicator = document.createElement("div");
    indicator.className = "selection-indicator";
    indicator.innerHTML = '<i class="fas fa-check"></i>';

    // Position differently based on view
    if (this.state.currentView === "table") {
      const firstCell = item.querySelector("td");
      if (firstCell) {
        firstCell.style.position = "relative";
        firstCell.insertBefore(indicator, firstCell.firstChild);
      }
    } else {
      item.style.position = "relative";
      item.insertBefore(indicator, item.firstChild);
    }

    return indicator;
  }

  _reapplySelectionIndicators() {
    const allElements = this.getAllElements();
    allElements.forEach((item) => {
      // Add indicator if missing
      if (!item.querySelector(".selection-indicator")) {
        this._addSelectionIndicator(item);
      }
    });
  }

  _reapplySelectedState() {
    // Clear all current selected classes
    const allElements = this.getAllElements();
    allElements.forEach((el) => el.classList.remove("selected"));

    // Re-mark elements that should be selected (if they're visible)
    allElements.forEach((item) => {
      const id = this._getElementId(item);
      if (id && this.state.selectedIds.has(id)) {
        item.classList.add("selected");
      }
    });
  }

  handleSelectAll() {
    // Get fresh list of visible elements
    const elements = Array.from(this.getVisibleElements());
    this.state.allSelected = !this.state.allSelected;

    elements.forEach((el) => {
      el.classList.toggle("selected", this.state.allSelected);

      // Update tracking in selectedIds set
      const id = this._getElementId(el);
      if (id) {
        if (this.state.allSelected) {
          this.state.selectedIds.add(id);
        } else {
          this.state.selectedIds.delete(id);
        }
      }
    });

    // Save updated selection
    this._saveSelectionToStorage();

    // Update button text and icon
    if (this.elements.selectAllBtn) {
      this.elements.selectAllBtn.innerHTML = this.state.allSelected
        ? '<i class="fas fa-times-circle"></i> Deselect All'
        : '<i class="fas fa-check-double"></i> Select All';
    }

    this.updateSelectionCount();

    // Notify FilterManager about bulk selection change
    if (
      window.filterManager &&
      typeof window.filterManager.refreshFilters === "function"
    ) {
      window.filterManager.refreshFilters();
    }
  }

  updateSelectionCount() {
    // Get the counts with consideration for visibility
    const visibleCount = this.state.visibleIds.size;

    // Count how many selected items are currently visible
    const selectedVisibleCount = Array.from(this.state.selectedIds).filter(
      (id) => this.state.visibleIds.has(id)
    ).length;

    // For the total selected count, use all selections regardless of visibility
    const totalSelectedCount = this.state.selectedIds.size;

    // Add animation class
    if (this.elements.counter) {
      this.elements.counter.classList.add("updating");

      // Show information about visible and total selections
      if (totalSelectedCount > selectedVisibleCount) {
        this.elements.counter.textContent = `${selectedVisibleCount} of ${visibleCount} visible selected (${totalSelectedCount} total)`;
      } else {
        this.elements.counter.textContent = `${selectedVisibleCount} of ${visibleCount} selected`;
      }

      // Remove animation class after animation completes
      setTimeout(() => {
        this.elements.counter.classList.remove("updating");
      }, 300);
    }

    // Show/hide delete button based on selection
    if (this.elements.deleteBtn) {
      this.elements.deleteBtn.style.display =
        totalSelectedCount > 0 ? "inline-block" : "none";
    }
  }

  getAllElements() {
    const elements = document.querySelectorAll(
      this.state.currentView === "table"
        ? this.options.tableRowSelector
        : this.options.cardSelector
    );
    // Filter out variation rows
    return Array.from(elements).filter(el => !el.classList.contains("variation-row"));
  }

  getVisibleElements() {
    const selector =
      this.state.currentView === "table"
        ? this.options.tableRowSelector
        : this.options.cardSelector;

    // Use reliable method to check visibility
    return Array.from(document.querySelectorAll(selector)).filter((el) => {
      // Skip variation rows
      if (el.classList.contains("variation-row")) {
        return false;
      }

      const style = window.getComputedStyle(el);
      const isVisible =
        style.display !== "none" &&
        style.visibility !== "hidden" &&
        style.opacity !== "0";

      // Additional check for table rows
      if (el.tagName === "TR") {
        return isVisible && el.offsetParent !== null;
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

  getSelectedIds() {
    return Array.from(this.state.selectedIds);
  }

  async handleBulkDelete() {
    const selectedIds = this.getSelectedIds();

    if (selectedIds.length === 0) {
      return;
    }

    const itemType = this._getItemType();
    const itemName = this._getItemName(itemType);
    const deleteUrl = `/inventory/public/${itemType}/bulk-delete`;

    // Check if this is a products page with WooCommerce integration
    const isProductsPage = itemType === 'products';
    const hasWooCommerce = isProductsPage && typeof window.hasWooCommerce !== 'undefined' && window.hasWooCommerce;

    // Debug logging
    console.log('Bulk Delete Debug:', {
      itemType,
      isProductsPage,
      hasWooCommerce,
      windowHasWooCommerce: window.hasWooCommerce
    });

    let deleteFromWooCommerce = false;

    // For WooCommerce products, show enhanced delete dialog
    if (hasWooCommerce) {
      // Step 1: Choose deletion option
      const optionResult = await Swal.fire({
        title: `Delete ${selectedIds.length} ${itemName} from WooCommerce?`,
        html: `
          <div style="text-align: left;">
            <p style="margin-bottom: 20px; color: #666; font-size: 15px;">Choose how you want to delete these ${selectedIds.length} products:</p>
            <div style="margin-bottom: 15px;">
              <label style="display: flex; align-items: flex-start; cursor: pointer; padding: 15px; border: 2px solid #e2e8f0; border-radius: 10px; background: #f8f9fa;">
                <input type="radio" name="bulk_delete_option" value="local" checked style="margin-right: 12px; margin-top: 4px;">
                <div>
                  <strong style="display: block; color: #2d3748; margin-bottom: 5px; font-size: 15px;">Delete from App Only</strong>
                  <small style="color: #718096; font-size: 13px;">Products will remain in your WooCommerce store</small>
                </div>
              </label>
            </div>
            <div>
              <label style="display: flex; align-items: flex-start; cursor: pointer; padding: 15px; border: 2px solid #f0ad4e; border-radius: 10px; background: #fff3cd;">
                <input type="radio" name="bulk_delete_option" value="both" style="margin-right: 12px; margin-top: 4px;">
                <div>
                  <strong style="display: block; color: #856404; margin-bottom: 5px; font-size: 15px;">Delete from App AND WooCommerce Store</strong>
                  <small style="color: #856404; font-size: 13px;">⚠️ Products will be permanently removed from both locations</small>
                </div>
              </label>
            </div>
          </div>
        `,
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Next",
        cancelButtonText: "Cancel",
        reverseButtons: true,
        allowOutsideClick: false,
        customClass: {
          popup: 'swal2-wide'
        },
        preConfirm: () => {
          const selectedOption = document.querySelector('input[name="bulk_delete_option"]:checked');
          if (!selectedOption) {
            Swal.showValidationMessage('Please select a deletion option');
            return false;
          }
          return selectedOption.value;
        }
      });

      if (!optionResult.isConfirmed) {
        return;
      }

      deleteFromWooCommerce = optionResult.value === 'both';

      // Step 2: Only require "DELETE" confirmation if deleting from both locations
      if (deleteFromWooCommerce) {
        const confirmResult = await Swal.fire({
          title: 'Confirm Permanent Deletion',
          html: `
            <div style="text-align: left; margin: 20px 0;">
              <p style="margin-bottom: 15px; color: #666;">
                <strong style="color: #dc3545;">⚠️ WARNING:</strong> This will permanently delete ${selectedIds.length} products from both your app and WooCommerce store!
              </p>
              <p style="margin-bottom: 10px; color: #666;">Type <strong>DELETE</strong> to confirm:</p>
              <input type="text" id="bulk-delete-confirmation" class="swal2-input" placeholder="Type DELETE" style="margin: 0; text-transform: uppercase;">
            </div>
          `,
          icon: 'error',
          showCancelButton: true,
          confirmButtonText: 'Delete',
          cancelButtonText: 'Cancel',
          reverseButtons: true,
          allowOutsideClick: false,
          confirmButtonColor: '#dc3545',
          preConfirm: () => {
            const confirmationInput = document.getElementById('bulk-delete-confirmation');
            if (confirmationInput.value.toUpperCase() !== 'DELETE') {
              Swal.showValidationMessage('You must type DELETE to confirm');
              return false;
            }
            return true;
          },
          didOpen: () => {
            const input = document.getElementById('bulk-delete-confirmation');
            input.focus();
          }
        });

        if (!confirmResult.isConfirmed) {
          return;
        }
      }
      // If local-only deletion, proceed without typing confirmation
    } else {
      // Regular confirmation dialog for non-WooCommerce items
      const { isConfirmed } = await Swal.fire({
        title: `Delete ${selectedIds.length} ${itemName}?`,
        text: `Are you sure you want to delete ${
          selectedIds.length
        } ${itemName.toLowerCase()}? This action cannot be undone.`,
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Yes, delete them!",
        cancelButtonText: "Cancel",
        reverseButtons: true,
        allowOutsideClick: false,
      });

      if (!isConfirmed) {
        return;
      }
    }

    try {
      // Use the universal processing notification system
      await processingNotification.processFormSubmission(
        null, // No form for bulk delete
        "bulk-delete",
        itemType.slice(0, -1), // Remove 's' from plural
        {
          itemName: itemName,
          count: selectedIds.length,
        },
        {
          url: deleteUrl,
          method: "POST",
          body: JSON.stringify({
            ids: selectedIds,
            delete_from_woocommerce: deleteFromWooCommerce
          }),
          headers: {
            "Content-Type": "application/json",
          },
        }
      );

      // Clear cache and redirect
      this._clearCacheData();
      processingNotification.redirectWithCacheBusting(window.location.pathname);
    } catch (error) {
      console.error("Error during bulk delete:", error);
      // Error notification is already handled by processingNotification.processFormSubmission
      // Avoid showing a duplicate popup here.
    }
  }

  _getItemType() {
    // Determine item type based on current page URL
    const path = window.location.pathname;
    if (path.includes("/products")) return "products";
    if (path.includes("/categories")) return "categories";
    if (path.includes("/suppliers")) return "suppliers";
    if (path.includes("/stock-movements")) return "movements";
    return "items";
  }

  _getItemName(itemType) {
    const names = {
      products: "Products",
      categories: "Categories",
      suppliers: "Suppliers",
      movements: "Stock Movements",
      items: "Items",
    };
    return names[itemType] || "Items";
  }

  _clearCacheData() {
    // Clear browser cache
    if (window.caches) {
      window.caches.keys().then((names) => {
        names.forEach((name) => {
          window.caches.delete(name);
        });
      });
    }

    // Clear service worker cache
    if ("serviceWorker" in navigator) {
      navigator.serviceWorker.getRegistrations().then((registrations) => {
        registrations.forEach((registration) => {
          registration.unregister();
        });
      });
    }
  }

  handleCancel() {
    this.state.isSelectionMode = false;
    document.querySelector(".main").classList.remove("selection-mode");

    // Clear selections and remove indicators
    const elements = Array.from(this.getAllElements());
    elements.forEach((el) => {
      el.classList.remove("selected");
      const indicator = el.querySelector(".selection-indicator");
      if (indicator) {
        indicator.remove();
      }
    });

    // Clear selection tracking
    this.state.selectedIds.clear();
    this._saveSelectionToStorage();

    // Reset UI
    if (this.elements.counter) {
      this.elements.counter.textContent = "0 items selected";
    }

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

    // Tell FilterManager that selection mode is inactive
    if (
      window.filterManager &&
      typeof window.filterManager.setSelectionMode === "function"
    ) {
      window.filterManager.setSelectionMode(false);
    }

    // Clear selection mode from localStorage
    localStorage.removeItem(`${this.options.storagePrefix}SelectionMode`);
  }

  updateSelectAllButton() {
    if (!this.elements.selectAllBtn) return;

    const visibleElements = this.getVisibleElements();
    const selectedElements = this.getSelectedElements();

    if (visibleElements.length === 0) {
      // No visible elements, disable button
      this.elements.selectAllBtn.disabled = true;
      this.elements.selectAllBtn.innerHTML =
        '<i class="fas fa-check-double"></i> Select All';
      this.state.allSelected = false;
      return;
    }

    // Re-enable button if it was disabled
    this.elements.selectAllBtn.disabled = false;

    // Check if all visible elements are selected
    const allSelected =
      visibleElements.length > 0 &&
      visibleElements.length === selectedElements.length;

    this.state.allSelected = allSelected;
    this.elements.selectAllBtn.innerHTML = allSelected
      ? '<i class="fas fa-times-circle"></i> Deselect All'
      : '<i class="fas fa-check-double"></i> Select All';
  }

  restoreSelectionState() {
    // Check if we should be in selection mode
    const wasInSelectionMode =
      localStorage.getItem(`${this.options.storagePrefix}SelectionMode`) ===
      "true";
    if (!wasInSelectionMode) return;

    // Get saved selections
    try {
      const storedIds = JSON.parse(
        localStorage.getItem(`${this.options.storagePrefix}SelectedIds`) || "[]"
      );
      if (storedIds.length) {
        // Populate selectedIds set
        this.state.selectedIds = new Set(storedIds);

        // Enter selection mode (but don't call toggleSelectionMode to avoid duplicating work)
        this.state.isSelectionMode = true;
        document.querySelector(".main").classList.add("selection-mode");

        // Add selection indicators
        const items = this.getAllElements();
        items.forEach(this._addSelectionIndicator.bind(this));

        // Mark visible elements as selected
        this._reapplySelectedState();

        // Set up the toolbar and hide pagination
        this.elements.toolbar.style.display = "flex";
        this.elements.toolbar.classList.add("active");

        if (this.elements.pagination) {
          this.elements.pagination.style.display = "none";
        }

        if (this.elements.rowsPerPage) {
          this.elements.rowsPerPage.style.display = "none";
        }

        // Tell FilterManager that selection mode is active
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

        // Update counts and UI
        this._updateVisibleIds();
        this.updateSelectionCount();
        this.updateSelectAllButton();
      }
    } catch (e) {
      console.error("Error restoring selection state:", e);
      localStorage.removeItem(`${this.options.storagePrefix}SelectionMode`);
      localStorage.removeItem(`${this.options.storagePrefix}SelectedIds`);
    }
  }

  refreshSelectionUI() {
    if (!this.state.isSelectionMode) return;

    // Update which IDs are currently visible
    this._updateVisibleIds();

    // Force DOM updates to complete
    setTimeout(() => {
      // Update counts with fresh DOM state
      this.updateSelectionCount();
      this.updateSelectAllButton();

      // Update selection indicators
      const allElements = this.getAllElements();
      allElements.forEach((item) => {
        const indicator = item.querySelector(".selection-indicator");
        if (!indicator) {
          this._addSelectionIndicator(item);
        }
      });

      // Dispatch event for other components
      document.dispatchEvent(new CustomEvent("selectionUIRefreshed"));
    }, 0);
  }

  reapplySelectionMode() {
    if (!this.state.isSelectionMode) return;

    console.log("SelectionManager: Reapplying selection mode");

    // Update UI elements
    document.querySelector(".main").classList.add("selection-mode");

    // Show toolbar
    this.elements.toolbar.style.display = "flex";
    this.elements.toolbar.classList.add("active");

    // Hide pagination components
    if (this.elements.pagination) {
      this.elements.pagination.style.display = "none";
    }

    if (this.elements.rowsPerPage) {
      this.elements.rowsPerPage.style.display = "none";
    }

    // Tell FilterManager we're in selection mode
    if (
      window.filterManager &&
      typeof window.filterManager.setSelectionMode === "function"
    ) {
      window.filterManager.setSelectionMode(true, true);
    }

    // Rebind click handlers specifically (don't rebind all events to avoid duplicating button handlers)
    this._bindItemClickHandlers();

    // Re-apply selection indicators and selected state
    this._reapplySelectionIndicators();
    this._reapplySelectedState();

    // Update visible IDs and UI
    this._updateVisibleIds();
    this.updateSelectionCount();
    this.updateSelectAllButton();
  }
}
