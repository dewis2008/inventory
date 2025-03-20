class FilterManager {
  constructor(options = {}) {
    // Check for required options
    if (!options.itemSelector) {
      console.error("FilterManager: itemSelector option is required");
    }

    // Set default values for options
    this.options = {
      storagePrefix: "default",
      itemSelector: ".filterable-item",
      lowStockThreshold: 25,
      ...options,
    };

    // Define constants for consistent ID references
    const activeId =
      this.options.customFilters?.showActive ||
      options.activeId ||
      "show-active";
    const inactiveId =
      this.options.customFilters?.showInactive ||
      options.inactiveId ||
      "show-inactive";
    const lowStockId = options.lowStockId || "show-low-stock"; // Make sure this is defined

    this.elements = {
      filterToggle: document.getElementById("filter-toggle"),
      filterDropdown: document.getElementById("filter-dropdown"),
      showActive: document.getElementById(activeId),
      showInactive: document.getElementById(inactiveId),
      showLowStock: document.getElementById(lowStockId), // Make sure this gets a valid element
      clearFilters: document.getElementById("clear-filters"),
      filterStatus: document.getElementById("filter-status"),
      quickResetFilter: document.getElementById("quick-reset-filter"),
      rowsPerPageSelect: document.getElementById("rows-per-page"),
      applyFilters: document.getElementById("apply-filters"),
    };

    // Initialize state
    this.state = {
      showActive: true,
      showInactive: true,
      showLowStock: false,
      selectionModeActive: false, // Add this line
    };

    // Add new property to control cache invalidation
    this._cacheInvalidated = true;

    // Remove debug logging
    if (!this.elements.filterStatus || !this.elements.quickResetFilter) {
      console.warn(
        "Filter status elements not found. Status indicator will be disabled."
      );
    }

    this.init();
    this.bindEvents();
    this.updateFilterIndicator();

    // Listen for selection UI refreshed events
    document.addEventListener("selectionUIRefreshed", () => {
      this.updateFilterIndicator();
    });

    // Setup filter indicator observer
    this.setupFilterIndicatorObserver();
  }

  init() {
    // Check URL parameters first
    const urlParams = new URLSearchParams(window.location.search);

    // Handle different parameter names based on storagePrefix
    let showActive, showInactive;

    if (this.options.storagePrefix === "stockMovements") {
      showActive = urlParams.get("show_in");
      showInactive = urlParams.get("show_out");
    } else {
      showActive = urlParams.get("show_active");
      showInactive = urlParams.get("show_inactive");

      // Check for stock_status parameter
      const stockStatus = urlParams.get("stock_status");
      if (stockStatus !== null) {
        this.state.showLowStock = stockStatus === "low";
        if (this.elements.showLowStock) {
          this.elements.showLowStock.checked = this.state.showLowStock;
        }
      }
    }

    if (showActive !== null || showInactive !== null) {
      // Use URL parameters if present
      this.state.showActive = showActive !== "0";
      this.state.showInactive = showInactive !== "0";

      // Only set checked if elements exist
      if (this.elements.showActive)
        this.elements.showActive.checked = this.state.showActive;
      if (this.elements.showInactive)
        this.elements.showInactive.checked = this.state.showInactive;

      // Save to localStorage
      localStorage.setItem(
        `${this.options.storagePrefix}FilterState`,
        JSON.stringify(this.state)
      );
    } else {
      // Load from localStorage as fallback
      const savedState = localStorage.getItem(
        `${this.options.storagePrefix}FilterState`
      );
      if (savedState) {
        this.state = JSON.parse(savedState);
        if (this.elements.showActive)
          this.elements.showActive.checked = this.state.showActive;
        if (this.elements.showInactive)
          this.elements.showInactive.checked = this.state.showInactive;
      } else {
        // Default state - show everything
        this.state = {
          showActive: true,
          showInactive: true,
        };
        if (this.elements.showActive) this.elements.showActive.checked = true;
        if (this.elements.showInactive)
          this.elements.showInactive.checked = true;
      }
    }

    // Apply initial filters
    this.applyFilters();

    // Call the method with 'this'
    if (typeof this.updateFilterIndicator === "function") {
      this.updateFilterIndicator();
    }

    // Check URL params for stock_status filter
    if (
      urlParams.has("stock_status") &&
      urlParams.get("stock_status") === "low"
    ) {
      // Auto-check the low stock checkbox
      if (this.elements.showLowStock) {
        this.elements.showLowStock.checked = true;
        this.state.showLowStock = true;
      }
    }
  }

  bindEvents() {
    // Toggle dropdown
    if (this.elements.filterToggle) {
      this.elements.filterToggle.addEventListener("click", () => {
        if (this.elements.filterDropdown) {
          this.elements.filterDropdown.classList.toggle("active");
        }
      });
    }

    // Close dropdown when clicking outside
    document.addEventListener("click", (e) => {
      if (
        this.elements.filterDropdown &&
        !e.target.closest(".filter-dropdown-wrapper")
      ) {
        this.elements.filterDropdown.classList.remove("active");
      }
    });

    // Handle checkbox changes
    const checkboxes = [
      this.elements.showActive,
      this.elements.showInactive,
      this.elements.showLowStock,
    ].filter((el) => el); // Filter out null elements

    checkboxes.forEach((checkbox) => {
      checkbox.addEventListener("change", () => {
        this.updateApplyButtonStatus();
      });
    });

    // Add apply button event handler
    if (this.elements.applyFilters) {
      this.elements.applyFilters.addEventListener("click", () => {
        this.applyFilterChanges();
      });
    }

    // Clear filters
    if (this.elements.clearFilters) {
      this.elements.clearFilters.addEventListener("click", () => {
        this.clearFilters();
      });
    }

    // Bind quick reset filter event
    if (this.elements.quickResetFilter) {
      this.elements.quickResetFilter.addEventListener("click", () =>
        this.clearFilters()
      );
    }
  }

  fetchFilteredDataViaRedirect() {
    // Build URL with current filter parameters
    const url = new URL(window.location.href);
    const path = url.pathname;

    // Get search parameters
    const searchParams = new URLSearchParams(window.location.search);

    // Add filter parameters
    if (this.options.storagePrefix === "stockMovements") {
      searchParams.set("show_in", this.state.showActive ? "1" : "0");
      searchParams.set("show_out", this.state.showInactive ? "1" : "0");
    } else {
      searchParams.set("show_active", this.state.showActive ? "1" : "0");
      searchParams.set("show_inactive", this.state.showInactive ? "1" : "0");

      if (this.state.showLowStock) {
        searchParams.set("stock_status", "low");
      } else {
        searchParams.delete("stock_status");
      }
    }

    // Add search query if present
    const searchInput = document.getElementById("searchProducts");
    if (searchInput && searchInput.value.trim()) {
      searchParams.set("q", searchInput.value.trim());
    }

    // Instead of AJAX, redirect to the filtered URL
    window.location.href = `${path}?${searchParams.toString()}`;
  }

  showLoadingIndicator() {
    let loadingIndicator = document.querySelector(".loading-indicator");
    if (!loadingIndicator) {
      loadingIndicator = document.createElement("div");
      loadingIndicator.className = "loading-indicator";
      loadingIndicator.innerHTML =
        '<i class="fas fa-spinner fa-spin"></i> Loading...';

      const container = document.querySelector(this.options.containerSelector);
      if (container) {
        container.appendChild(loadingIndicator);
      }
    }
  }

  hideLoadingIndicator() {
    const loadingIndicator = document.querySelector(".loading-indicator");
    if (loadingIndicator && loadingIndicator.parentNode) {
      loadingIndicator.parentNode.removeChild(loadingIndicator);
    }
  }

  showErrorMessage(message) {
    const errorMsg = document.createElement("div");
    errorMsg.className = "alert alert-danger filter-error";
    errorMsg.textContent = message;

    const container = document.querySelector(this.options.containerSelector);
    if (container) {
      container.appendChild(errorMsg);

      // Auto-remove after 3 seconds
      setTimeout(() => {
        if (errorMsg.parentNode) {
          errorMsg.parentNode.removeChild(errorMsg);
        }
      }, 3000);
    }
  }

  updateUIWithFilteredData(data) {
    // Update table and grid views
    if (data.products) {
      this.updateTableView(data.products);
      this.updateGridView(data.products);
    }

    // Update pagination with metadata
    if (data.paginationMeta) {
      this.renderPagination(data.paginationMeta);
    }

    // Get URL params from the data object or create new instance
    const urlParams =
      data.urlParams || new URLSearchParams(window.location.search);

    // Update state from URL parameters if present
    if (urlParams.has("show_active")) {
      this.state.showActive = urlParams.get("show_active") !== "0";
      if (this.elements.showActive) {
        this.elements.showActive.checked = this.state.showActive;
      }
    }

    if (urlParams.has("show_inactive")) {
      this.state.showInactive = urlParams.get("show_inactive") !== "0";
      if (this.elements.showInactive) {
        this.elements.showInactive.checked = this.state.showInactive;
      }
    }

    // Update low stock state
    if (
      urlParams.has("stock_status") &&
      urlParams.get("stock_status") === "low"
    ) {
      this.state.showLowStock = true;
      if (this.elements.showLowStock) {
        this.elements.showLowStock.checked = true;
      }
    } else {
      this.state.showLowStock = false;
      if (this.elements.showLowStock) {
        this.elements.showLowStock.checked = false;
      }
    }

    // Update filter indicator
    this.updateFilterIndicator();

    // Update pagination and handle when data.pagination is provided directly
    if (data.pagination) {
      this.updatePagination(data.pagination);
    }
  }

  updateTableView(products) {
    const tableBody = document.querySelector(".products-table tbody");
    if (!tableBody) return;

    tableBody.innerHTML = products
      .map(
        (product) => `
      <tr data-product-id="${product.id}" class="${
          (product.status || "active") === "inactive" ? "inactive" : ""
        }">
        <td class="product-image">
          <div class="selection-indicator">
            <i class="fas fa-check"></i>
          </div>
          <img src="${product.image || "https://placehold.co/300x300"}" 
            alt="${this.escapeHtml(product.name)}">
        </td>
        <td>${this.escapeHtml(product.name)}</td>
        <td>${this.escapeHtml(product.category_name)}</td>
        <td><span class="sku">${this.escapeHtml(product.sku)}</span></td>
        <td>${this.escapeHtml(product.supplier_name || "No Supplier")}</td>
        <td class="price">$${Number(product.price).toFixed(2)}</td>
        <td class="stock-cell">
          <span class="stock-badge ${
            product.stock <= 25
              ? "low-stock"
              : product.stock <= 50
              ? "medium-stock"
              : ""
          }">
            <i class="fas fa-box"></i> ${this.escapeHtml(product.stock || 0)}
            ${
              product.stock <= 25
                ? '<span class="reorder-warning">Low Stock</span>'
                : product.stock <= 50
                ? '<span class="medium-warning">Medium Stock</span>'
                : '<span class="instock-warning">In Stock</span>'
            }
          </span>
        </td>
        <td>
          <span class="status-badge ${this.escapeHtml(product.status)}">
            ${this.capitalizeFirst(this.escapeHtml(product.status))}
          </span>
        </td>
        <td>
          <a href="/inventory/public/products/edit/${
            product.id
          }" class="btn btn-small">
            <i class="fas fa-edit"></i> Edit
          </a>
        </td>
      </tr>
    `
      )
      .join("");
  }

  updateGridView(products) {
    const gridContainer = document.querySelector(".products-grid");
    if (!gridContainer) return;

    gridContainer.innerHTML = products
      .map(
        (product) => `
      <div class="product-card ${
        (product.status || "active") === "inactive" ? "inactive" : ""
      }"
        data-product-id="${product.id}">
        <div class="selection-indicator">
          <i class="fas fa-check"></i>
        </div>
        <div class="product-image">
          <img src="${product.image || "https://placehold.co/300x300"}" 
            alt="${this.escapeHtml(product.name)}">
        </div>
        <div class="product-info">
          <span class="product-category">${this.escapeHtml(
            product.category_name
          )}</span>
          <h3>${this.escapeHtml(product.name)}</h3>
          <div class="product-meta">
            <span class="sku">SKU: ${this.escapeHtml(product.sku)}</span>
            <span class="price">$${Number(product.price).toFixed(2)}</span>
          </div>
          <p>${this.escapeHtml(product.description || "")}</p>
          <div class="inventory-status">
            <div class="stock-bar">
              <div class="stock-level" data-stock="${product.stock}"></div>
            </div>
            <div class="stock-info">
              <span class="stock-count">${product.stock} in stock</span>
              <span class="stock-status-text"></span>
            </div>
          </div>
          <a href="/inventory/public/products/edit/${
            product.id
          }" class="btn btn-small">
            <i class="fas fa-edit"></i> Edit Product
          </a>
        </div>
      </div>
    `
      )
      .join("");
  }

  updatePagination(paginationHtml) {
    const paginationContainer = document.querySelector(".pagination");
    if (paginationContainer) {
      paginationContainer.innerHTML = paginationHtml;
      this.bindPaginationEvents();
    }
  }

  escapeHtml(unsafe) {
    if (unsafe === null || unsafe === undefined) return "";
    return String(unsafe)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#039;");
  }

  capitalizeFirst(string) {
    if (!string) return "";
    return string.charAt(0).toUpperCase() + string.slice(1);
  }

  updateBrowserURL(params) {
    const url = new URL(window.location.href);
    url.search = params.toString();
    window.history.pushState(
      { filters: this.state },
      document.title,
      url.toString()
    );
  }

  // Update the bindPaginationEvents method to set flags for pagination clicks
  bindPaginationEvents() {
    const paginationLinks = document.querySelectorAll(
      ".pagination a[data-pagination]"
    );

    paginationLinks.forEach((link) => {
      // Remove existing event listeners by cloning
      const newLink = link.cloneNode(true);
      link.parentNode.replaceChild(newLink, link);

      // Add new event listener for pagination
      newLink.addEventListener("click", (e) => {
        e.preventDefault();

        // Get page from data attribute
        const page = newLink.dataset.page || "1";

        // Get search term if present
        const searchInput = document.querySelector(".search-input");
        const searchTerm = searchInput ? searchInput.value.trim() : "";

        // Build the URL with current filters and search term
        const url = new URL(window.location.href);
        const searchParams = new URLSearchParams(window.location.search);

        searchParams.set("page", page);

        // Add search term if present
        if (searchTerm) {
          searchParams.set("q", searchTerm);
        }

        // Preserve filter parameters
        if (this.options.storagePrefix === "stockMovements") {
          searchParams.set("show_in", this.state.showActive ? "1" : "0");
          searchParams.set("show_out", this.state.showInactive ? "1" : "0");
        } else {
          searchParams.set("show_active", this.state.showActive ? "1" : "0");
          searchParams.set(
            "show_inactive",
            this.state.showInactive ? "1" : "0"
          );

          if (this.state.showLowStock) {
            searchParams.set("stock_status", "low");
          }
        }

        // Preserve per_page parameter
        const rowsPerPage = document.getElementById("rows-per-page");
        if (rowsPerPage) {
          searchParams.set("per_page", rowsPerPage.value);
        }

        // Redirect to the new page
        window.location.href = `${url.pathname}?${searchParams.toString()}`;
      });
    });
  }

  updateFilterIndicator() {
    if (!this.elements.filterStatus) return;

    // Check if filters are in default state
    const isDefaultState =
      this.state.showActive &&
      this.state.showInactive &&
      !this.state.showLowStock;

    // Update filter indicator visibility
    this.elements.filterStatus.classList.toggle("active", !isDefaultState);

    // Update quick reset filter visibility
    if (this.elements.quickResetFilter) {
      this.elements.quickResetFilter.style.display = isDefaultState
        ? "none"
        : "inline-flex";
    }
  }

  clearFilters() {
    this.state.showActive = true;
    this.state.showInactive = true;
    this.state.showLowStock = false; // Reset low stock state

    // Add null checks before accessing elements
    if (this.elements.showActive) {
      this.elements.showActive.checked = true;
    }

    if (this.elements.showInactive) {
      this.elements.showInactive.checked = true;
    }

    // Reset low stock checkbox if it exists (already has a null check)
    if (this.elements.showLowStock) {
      this.elements.showLowStock.checked = false;
    }

    // Update filter indicator
    this.updateFilterIndicator();

    // Clear stored state from localStorage
    localStorage.removeItem(`${this.options.storagePrefix}FilterState`);

    // Immediately redirect with cleared filters
    this.fetchFilteredDataViaRedirect();
  }

  applyFilters() {
    if (!this.options.itemSelector) return;

    // Always refresh cache if invalidated
    if (this._cacheInvalidated || !this._cachedItems) {
      this._cachedItems = document.querySelectorAll(this.options.itemSelector);
      this._lastItemSelector = this.options.itemSelector;
      this._cacheInvalidated = false;
    }

    const items = this._cachedItems;
    let visibilityChanged = false;
    let visibleCount = 0;

    items.forEach((item) => {
      const previousDisplay = item.style.display;
      let shouldShow = true;

      // Special handling for selected items in selection mode
      if (
        this.state.selectionModeActive &&
        item.classList.contains("selected")
      ) {
        // Always show selected items when in selection mode
        shouldShow = true;
      } else {
        // Your existing filter logic
        if (this.options.storagePrefix === "stockMovements") {
          // Updated stock movement logic to handle both table rows and grid cards
          const isIn =
            item.classList.contains("movement-in") ||
            item.dataset.type === "in" ||
            (item.querySelector && item.querySelector(".movement-type.in")) ||
            (item.querySelector && item.querySelector(".movement-header.in"));

          // FIX: Don't redeclare isOut - we're updating the variable reference instead
          const isOut =
            item.classList.contains("movement-out") ||
            item.dataset.type === "out" ||
            (item.querySelector && item.querySelector(".movement-type.out")) ||
            (item.querySelector && item.querySelector(".movement-header.out"));

          if (!this.state.showActive && isIn) shouldShow = false;
          if (!this.state.showInactive && isOut) shouldShow = false;
        } else {
          // Existing products logic
          const isActive =
            item.classList.contains("active") ||
            item.dataset.status === "active" ||
            !item.classList.contains("inactive"); // Default to active if not marked inactive

          const isInactive =
            item.classList.contains("inactive") ||
            item.dataset.status === "inactive";

          if (!this.state.showActive && isActive) shouldShow = false;
          if (!this.state.showInactive && isInactive) shouldShow = false;

          // Improved low stock filtering with more selector options
          if (this.state.showLowStock) {
            // Try multiple selectors to find stock info with more thorough search
            let stock = null;

            // First check for the inventory-status pattern from stock-bars.js
            const inventoryStatus = item.querySelector(".inventory-status");
            if (inventoryStatus) {
              const stockCountEl =
                inventoryStatus.querySelector(".stock-count");
              if (stockCountEl) {
                stock = parseInt(stockCountEl.textContent.trim(), 10);
              }
            }

            // If not found, try other common selectors
            if (stock === null) {
              const stockEl =
                item.querySelector(".stock-level") ||
                item.querySelector("[data-stock]") ||
                item.querySelector(".stock") ||
                item.querySelector(".quantity");

              if (stockEl) {
                if (stockEl.dataset.stock) {
                  stock = parseInt(stockEl.dataset.stock, 10);
                } else {
                  const stockText = stockEl.textContent.trim();
                  // More aggressive number extraction - get any digits
                  const matches = stockText.match(/\d+/);
                  stock = matches ? parseInt(matches[0], 10) : null;
                }
              } else if (item.dataset.stock) {
                stock = parseInt(item.dataset.stock, 10);
              }
            }

            // Also check for stock information in spans with reorder-warning class
            if (stock === null) {
              const lowStockSpan = item.querySelector(".reorder-warning");
              if (lowStockSpan) {
                // If we found a "Low Stock" warning, assume it's below threshold
                stock = 25; // Force it to be considered low stock
              }
            }

            const lowStockThreshold = this.options.lowStockThreshold || 25;

            // Only apply stock filter if we found a valid stock number
            if (!isNaN(stock) && stock !== null) {
              shouldShow = shouldShow && stock <= lowStockThreshold;
            } else {
              shouldShow = false;
            }
          }
        }
      }

      if (shouldShow) {
        item.style.display = "";
        visibleCount++;
      } else {
        item.style.display = "none";
      }

      // Check if visibility changed
      if (previousDisplay !== item.style.display) {
        visibilityChanged = true;
      }
    });

    // Force a browser repaint to ensure styles are applied
    document.body.classList.add("force-repaint");
    void document.body.offsetWidth;
    document.body.classList.remove("force-repaint");

    this.updateFilterIndicator();
    this.handleNoResults(visibleCount);

    // Update stock bars after filters are applied
    if (typeof window.updateStockBars === "function") {
      setTimeout(() => window.updateStockBars(), 0);
    }
  }

  // New method to force refresh filters
  refreshFilters() {
    // Invalidate the cache to force refresh
    this._cacheInvalidated = true;

    // Re-apply filters to all items
    this.applyFilters();

    // Update the filter indicator
    this.updateFilterIndicator();
  }

  // Add the missing handleNoResults method
  handleNoResults(visibleCount) {
    // Get references to the message containers
    const filterNoResultsMessage = document.querySelector(
      this.options.noResultsSelector || ".no-results-message"
    );
    const searchNoResultsMessage = document.querySelector(
      ".search-no-results-message"
    );

    // Get references to the views - support both products and categories
    const tableView =
      document.getElementById("table-view") ||
      document.querySelector(".products-table-wrapper") ||
      document.querySelector(".categories-table-wrapper");
    const gridView =
      document.getElementById("grid-view") ||
      document.querySelector(".products-grid") ||
      document.querySelector(".categories-grid");

    // References to pagination components
    const paginationControls = document.querySelector(".pagination-controls");
    const paginationLinks = document.querySelector(".pagination");
    const rowsPerPage = document.getElementById("rows-per-page");

    // Check if there's an active search query
    const searchInput =
      document.getElementById("searchProducts") ||
      document.getElementById("searchCategories");
    const isSearchActive = searchInput && searchInput.value.trim() !== "";

    if (visibleCount === 0) {
      // Hide both views when there are no results
      if (tableView) tableView.style.display = "none";
      if (gridView) gridView.style.display = "none";

      // Show "All items shown" when pagination is hidden
      if (paginationLinks) {
        paginationLinks.innerHTML =
          '<span class="pagination-info">All items shown</span>';
      }

      // Show the appropriate message based on whether we're searching or filtering
      if (isSearchActive) {
        // This is a search with no results
        if (searchNoResultsMessage)
          searchNoResultsMessage.style.display = "block";
        if (filterNoResultsMessage)
          filterNoResultsMessage.style.display = "none";
      } else {
        // This is a filter with no results
        if (filterNoResultsMessage)
          filterNoResultsMessage.style.display = "block";
        if (searchNoResultsMessage)
          searchNoResultsMessage.style.display = "none";
      }
    } else {
      // Show the appropriate view when there are results
      const storagePrefix = this.options.storagePrefix || "default";
      const currentView =
        localStorage.getItem(`${storagePrefix}PreferredView`) || "table";

      if (tableView)
        tableView.style.display = currentView === "table" ? "" : "none";
      if (gridView)
        gridView.style.display = currentView === "grid" ? "grid" : "none";

      // Hide both "no results" messages
      if (filterNoResultsMessage) filterNoResultsMessage.style.display = "none";
      if (searchNoResultsMessage) searchNoResultsMessage.style.display = "none";
    }
  }

  // Add this method to your FilterManager class
  setupFilterIndicatorObserver() {
    if (!this.elements.filterStatus) return;

    const container =
      document.querySelector(".filter-section") || document.body;
    const observer = new MutationObserver((mutations) => {
      const filterStatus = document.getElementById("filter-status");
      if (!filterStatus) {
        // If the filter status indicator is missing, re-create it
        const filterSection = document.querySelector(".filter-section");
        if (filterSection) {
          const indicator = document.createElement("div");
          indicator.id = "filter-status";
          indicator.className = "filter-status-indicator";
          indicator.innerHTML = `
            <span class="filter-badge">Filtered</span>
            <button class="btn btn-small reset-filter" id="quick-reset-filter">
              <i class="fas fa-undo"></i> Reset
            </button>
          `;
          filterSection.appendChild(indicator);
          this.elements.filterStatus = indicator;
          this.elements.quickResetFilter = indicator.querySelector(
            "#quick-reset-filter"
          );

          // Re-attach event listener
          if (this.elements.quickResetFilter) {
            this.elements.quickResetFilter.addEventListener("click", () =>
              this.clearFilters()
            );
          }

          // Update indicator state
          this.updateFilterIndicator();
        }
      }
    });

    observer.observe(container, {
      childList: true,
      subtree: true,
    });
  }

  // New method to update Apply button status
  updateApplyButtonStatus() {
    // Get current checkbox states
    const showActive = this.elements.showActive
      ? this.elements.showActive.checked
      : true;
    const showInactive = this.elements.showInactive
      ? this.elements.showInactive.checked
      : true;
    const showLowStock = this.elements.showLowStock
      ? this.elements.showLowStock.checked
      : false;

    // Check if they differ from the current state
    const stateChanged =
      showActive !== this.state.showActive ||
      showInactive !== this.state.showInactive ||
      showLowStock !== this.state.showLowStock;

    // Highlight the Apply button if changes are pending
    if (this.elements.applyFilters) {
      this.elements.applyFilters.classList.toggle("highlight", stateChanged);

      // Optional: Add disabled attribute when no changes
      this.elements.applyFilters.disabled = !stateChanged;
    }
  }

  // New method to apply filter changes
  applyFilterChanges() {
    // Get checkbox states
    const showActive = this.elements.showActive
      ? this.elements.showActive.checked
      : true;
    const showInactive = this.elements.showInactive
      ? this.elements.showInactive.checked
      : true;
    const showLowStock = this.elements.showLowStock
      ? this.elements.showLowStock.checked
      : false;

    // Update state
    this.state.showActive = showActive;
    this.state.showInactive = showInactive;
    this.state.showLowStock = showLowStock;

    // Save to localStorage
    localStorage.setItem(
      `${this.options.storagePrefix}FilterState`,
      JSON.stringify(this.state)
    );

    // Submit the form instead of using redirects
    const filterForm = document.getElementById("filter-form");
    if (filterForm) {
      // Update hidden inputs
      document.getElementById("show_active_input").value = showActive
        ? "1"
        : "0";
      document.getElementById("show_inactive_input").value = showInactive
        ? "1"
        : "0";

      // Handle low stock filter
      const stockStatusInput = document.getElementById("stock_status_input");
      if (stockStatusInput) {
        stockStatusInput.value = showLowStock ? "low" : "";
      } else if (showLowStock) {
        // Create the input if it doesn't exist
        const input = document.createElement("input");
        input.type = "hidden";
        input.name = "stock_status";
        input.id = "stock_status_input";
        input.value = "low";
        filterForm.appendChild(input);
      }

      // Submit the form
      filterForm.submit();
    }
  }

  /**
   * Set selection mode state and update UI accordingly
   * @param {boolean} isActive - Whether selection mode is active or not
   * @param {boolean} forceRefresh - Whether to force refresh the filters
   */
  setSelectionMode(isActive, forceRefresh = false) {
    console.log(
      `FilterManager: Setting selection mode to ${
        isActive ? "active" : "inactive"
      }`
    );

    // Store selection mode state
    this.state.selectionModeActive = isActive;

    // Force cache invalidation to ensure we get fresh elements on next filter
    this._cacheInvalidated = true;

    // Apply filters immediately if requested
    if (forceRefresh) {
      this.refreshFilters();
    }
  }

  /**
   * Handles selection changes in items
   * @param {HTMLElement} element - The element that was selected/deselected
   */
  onSelectionChanged(element) {
    // If element was just selected or deselected, we might need to update visibility
    if (this.state.selectionModeActive) {
      this._cacheInvalidated = true;
      this.applyFilters();
    }
  }
}

// Option 2: Use document querySelector to find the indicator directly
document.addEventListener("filtersApplied", () => {
  setTimeout(() => {
    const filterStatus = document.getElementById("filter-status");
    if (filterStatus) {
      const isDefaultState =
        (!document.getElementById("show-active") ||
          document.getElementById("show-active").checked) &&
        (!document.getElementById("show-inactive") ||
          document.getElementById("show-inactive").checked) &&
        (!document.getElementById("show-low-stock") ||
          !document.getElementById("show-low-stock").checked);

      filterStatus.classList.toggle("active", !isDefaultState);

      const quickResetFilter = document.getElementById("quick-reset-filter");
      if (quickResetFilter) {
        quickResetFilter.style.display = isDefaultState
          ? "none"
          : "inline-flex";
      }
    }
  }, 100);
});
