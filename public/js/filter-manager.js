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
    const activeId = options.activeId || "show-active";
    const inactiveId = options.inactiveId || "show-inactive";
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
    };

    // Debug to check if elements are found
    console.log("Low stock element:", this.elements.showLowStock);

    // Initialize state
    this.state = {
      showActive: true,
      showInactive: true,
      showLowStock: false,
    };

    // Add this to the constructor after initializing elements
    if (!this.elements.filterStatus || !this.elements.quickResetFilter) {
      console.warn(
        "Filter status elements not found. Status indicator will be disabled."
      );
    }

    this.init();
    this.bindEvents();
    this.updateFilterIndicator();
    this.handlePaginationClick = this.handlePaginationClick.bind(this);
  }

  init() {
    const urlParams = new URLSearchParams(window.location.search);

    // Handle different parameter names based on storagePrefix
    let showActive, showInactive;

    // Handle stock_status parameter first
    const stockStatus = urlParams.get("stock_status");
    if (stockStatus === "low") {
      this.state.showActive = true; // Show all items
      this.state.showInactive = true; // Show all items
      this.state.showLowStock = true; // Enable low stock filter

      // Update checkboxes
      if (this.elements.showActive) this.elements.showActive.checked = true;
      if (this.elements.showInactive) this.elements.showInactive.checked = true;
      if (this.elements.showLowStock) this.elements.showLowStock.checked = true;
    } else {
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
    }

    // Apply initial filters
    this.applyFilters();
    this.updateFilterIndicator();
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
    if (this.elements.showActive) {
      this.elements.showActive.addEventListener("change", () =>
        this.handleFilterChange()
      );
    }

    if (this.elements.showInactive) {
      this.elements.showInactive.addEventListener("change", () =>
        this.handleFilterChange()
      );
    }

    // Add listener for low stock checkbox
    if (this.elements.showLowStock) {
      this.elements.showLowStock.addEventListener("change", () =>
        this.handleFilterChange()
      );
    }

    // Clear filters
    if (this.elements.clearFilters) {
      this.elements.clearFilters.addEventListener("click", () =>
        this.clearFilters()
      );
    }

    // Bind quick reset filter event
    if (this.elements.quickResetFilter) {
      this.elements.quickResetFilter.addEventListener("click", () =>
        this.clearFilters()
      );
    }
  }

  handleFilterChange() {
    if (!this.elements.showActive || !this.elements.showInactive) return;

    this.state.showActive = this.elements.showActive.checked;
    this.state.showInactive = this.elements.showInactive.checked;
    this.state.showLowStock = this.elements.showLowStock?.checked || false;

    // Update filter indicator
    this.updateFilterIndicator();

    // Save state to localStorage
    localStorage.setItem(
      `${this.options.storagePrefix}FilterState`,
      JSON.stringify(this.state)
    );

    // Apply filters immediately without page reload
    this.applyFilters();

    // Update URL without page reload using History API
    const url = new URL(window.location.href);

    // Use different parameter names based on storagePrefix
    if (this.options.storagePrefix === "stockMovements") {
      url.searchParams.set("show_in", this.state.showActive ? "1" : "0");
      url.searchParams.set("show_out", this.state.showInactive ? "1" : "0");
    } else {
      url.searchParams.set("show_active", this.state.showActive ? "1" : "0");
      url.searchParams.set(
        "show_inactive",
        this.state.showInactive ? "1" : "0"
      );

      // Add stock_status parameter when low stock is checked
      if (this.state.showLowStock) {
        url.searchParams.set("stock_status", "low");
      } else {
        url.searchParams.delete("stock_status");
      }
    }

    // Reset to page 1 when filters change
    url.searchParams.set("page", "1");

    // Update URL without refreshing
    window.history.pushState({}, "", url.toString());

    // Update pagination if needed
    this.updatePagination(
      document.querySelectorAll(
        this.options.itemSelector + ':not([style*="none"])'
      ).length
    );
  }

  updateFilterIndicator() {
    if (!this.elements.filterStatus) return;

    // Check if filters are in default state
    const isDefaultState =
      this.state.showActive &&
      this.state.showInactive &&
      !this.state.showLowStock; // Include low stock in default state check

    if (isDefaultState) {
      this.elements.filterStatus.classList.remove("active");
    } else {
      this.elements.filterStatus.classList.add("active");
    }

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

    this.elements.showActive.checked = true;
    this.elements.showInactive.checked = true;

    // Reset low stock checkbox if it exists
    if (this.elements.showLowStock) {
      this.elements.showLowStock.checked = false;
    }

    // Update filter indicator
    this.updateFilterIndicator();

    // Clear stored state from localStorage
    localStorage.removeItem(`${this.options.storagePrefix}FilterState`);

    // Apply filters
    this.handleFilterChange();
  }

  applyFilters() {
    if (!this.options.itemSelector) return;

    // At the beginning of applyFilters()
    if (
      this._cachedItems === undefined ||
      this._lastItemSelector !== this.options.itemSelector
    ) {
      this._cachedItems = document.querySelectorAll(this.options.itemSelector);
      this._lastItemSelector = this.options.itemSelector;
    }

    const items = this._cachedItems;

    items.forEach((item) => {
      let shouldShow = true;

      // Handle active/inactive filters (or in/out for stock movements)
      if (this.options.storagePrefix === "stockMovements") {
        // Stock movement logic - unchanged
        const isIn =
          item.classList.contains("movement-in") || item.dataset.type === "in";
        const isOut =
          item.classList.contains("movement-out") ||
          item.dataset.type === "out";

        if (!this.state.showActive && isIn) shouldShow = false;
        if (!this.state.showInactive && isOut) shouldShow = false;
      } else {
        // Products logic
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
            const stockCountEl = inventoryStatus.querySelector(".stock-count");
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

      // Apply visibility
      item.style.display = shouldShow ? "" : "none";
    });

    // Keep these functional parts
    this.updateFilterIndicator();
    this.handleNoResults();
  }

  handleNoResults() {
    // Get container where we might show a "no results" message
    const container = document.querySelector(
      this.options.containerSelector || ".table-container"
    );
    let noResultsEl = document.querySelector(".no-results-message");

    // Check if we have any visible items after filtering
    const hasVisibleItems =
      document.querySelectorAll(
        `${this.options.itemSelector}:not([style*="none"])`
      ).length > 0;

    // Create or show "no results" message if needed
    if (!hasVisibleItems) {
      if (!noResultsEl) {
        noResultsEl = document.createElement("div");
        noResultsEl.className = "no-results-message alert alert-info mt-3";
        noResultsEl.textContent = "No items match the selected filters";
        container?.appendChild(noResultsEl);
      } else {
        noResultsEl.style.display = "";
      }
    } else if (noResultsEl) {
      noResultsEl.style.display = "none";
    }
  }

  handlePaginationClick(url) {
    // Extract just the pathname and search parts (remove origin)
    const urlObj = new URL(url);
    const path = urlObj.pathname;
    const search = urlObj.search;

    // Update URL without reload
    history.pushState({}, "", url);

    // Fetch the data for the new page
    fetch(`${path}/filter${search}`)
      .then((response) => {
        if (!response.ok) {
          throw new Error(`HTTP error! Status: ${response.status}`);
        }
        return response.json();
      })
      .then((data) => {
        if (data.success) {
          // Update the view with the new data
          const items = data[this.getItemsKey()];
          if (items) {
            // Update the appropriate view
            if (typeof updateTableView === "function") {
              updateTableView(items);
            }
            if (typeof updateGridView === "function") {
              updateGridView(items);
            }

            // Update pagination if available
            if (data.pagination) {
              const paginationContainer = document.querySelector(".pagination");
              if (paginationContainer) {
                paginationContainer.innerHTML = data.pagination;
                this.bindPaginationEvents(); // This is crucial
              }
            }
          }
        }
      })
      .catch((error) => {
        console.error("Pagination error:", error);
      });
  }

  updatePagination(visibleCount) {
    if (!this.elements.paginationWrapper) {
      this.elements.paginationWrapper = document.querySelector(".pagination");
    }
    if (!this.elements.paginationWrapper) return;

    const perPage = parseInt(this.elements.rowsPerPageSelect?.value || 16);
    const totalPages = Math.ceil(visibleCount / perPage);
    const currentPage = parseInt(
      new URLSearchParams(window.location.search).get("page") || "1"
    );

    let paginationHtml = this.generatePaginationHtml(
      totalPages,
      currentPage,
      perPage
    );
    this.elements.paginationWrapper.innerHTML = paginationHtml;

    // Add this line to rebind pagination events after updating HTML
    this.bindPaginationEvents();
  }

  generatePaginationHtml(totalPages, currentPage, perPage) {
    if (totalPages <= 1) return "";

    const urlParams = new URLSearchParams(window.location.search);

    const buildQueryString = (page) => {
      const params = new URLSearchParams(urlParams);
      params.set("page", page);
      if (!this.state.showActive) params.set("show_active", "0");
      if (!this.state.showInactive) params.set("show_inactive", "0");
      return "?" + params.toString();
    };

    let html = '<div class="pagination">';

    // Previous button
    if (currentPage > 1) {
      html += `<a href="${buildQueryString(
        currentPage - 1
      )}" class="pagination-button prev-next" data-pagination>
        <i class="fas fa-chevron-left"></i>
      </a>`;
    }

    const renderPageButton = (pageNum) => {
      return `<a href="${buildQueryString(pageNum)}" class="pagination-button${
        currentPage === pageNum ? " active" : ""
      }" data-pagination>${pageNum}</a>`;
    };

    // First page
    html += renderPageButton(1);

    // Calculate range of pages to show
    let startPage = Math.max(2, currentPage - 2);
    let endPage = Math.min(totalPages - 1, currentPage + 2);

    // Add first ellipsis if needed
    if (startPage > 2) {
      html += '<span class="pagination-gap">...</span>';
    }

    // Middle pages
    for (let i = startPage; i <= endPage; i++) {
      html += renderPageButton(i);
    }

    // Add last ellipsis if needed
    if (endPage < totalPages - 1) {
      html += '<span class="pagination-gap">...</span>';
    }

    // Last page if not first
    if (totalPages > 1) {
      html += renderPageButton(totalPages);
    }

    // Next button
    if (currentPage < totalPages) {
      html += `<a href="${buildQueryString(
        currentPage + 1
      )}" class="pagination-button prev-next" data-pagination>
        <i class="fas fa-chevron-right"></i>
      </a>`;
    }

    html += "</div>";
    return html;
  }

  // Add method to bind pagination events after updating pagination HTML
  bindPaginationEvents() {
    const paginationLinks = document.querySelectorAll(".pagination a");
    paginationLinks.forEach((link) => {
      link.addEventListener("click", (e) => {
        e.preventDefault();
        const url = link.getAttribute("href");
        if (url) {
          this.handlePaginationClick(url);
        }
      });
    });
  }

  getItemsKey() {
    switch (this.options.storagePrefix) {
      case "product":
        return "products";
      case "category":
        return "categories";
      case "supplier":
        return "suppliers";
      case "stockMovements":
        return "movements";
      default:
        return "items";
    }
  }
}
