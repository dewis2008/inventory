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
      paginationWrapper: document.querySelector(".pagination"),
      rowsPerPageSelect: document.getElementById("rows-per-page"),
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

    // Add direct DOM observation
    this.setupMutationObserver();

    // Listen for selection UI refreshed events
    document.addEventListener("selectionUIRefreshed", () => {
      this.updateFilterIndicator();
    });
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
    // Add null checks before accessing checkbox elements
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

    // Invalidate cache since filter state changed
    this._cacheInvalidated = true;

    // Update filter indicator
    this.updateFilterIndicator();

    // Save state to localStorage
    localStorage.setItem(
      `${this.options.storagePrefix}FilterState`,
      JSON.stringify(this.state)
    );

    // Apply filters immediately without page reload
    this.applyFilters();

    // Add automatic sync after filters change
    if (this.state.selectionModeActive && window.selectionManager) {
      setTimeout(() => {
        // Use the fixSelection function if available
        if (typeof window.fixSelection === "function") {
          window.fixSelection();
        } else if (typeof window.fixSelectionCounter === "function") {
          window.fixSelectionCounter();
        } else {
          // Fallback to direct method calls
          window.selectionManager.refreshSelectionUI();
        }
      }, 50); // Short delay to ensure DOM updates
    }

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

    // After applying filters, fetch new data from server
    this.fetchFilteredData();
  }

  fetchFilteredData() {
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

    // Get current page and per_page
    const perPage = this.elements.rowsPerPageSelect
      ? this.elements.rowsPerPageSelect.value
      : searchParams.get("per_page") || 16;

    searchParams.set("per_page", perPage);
    searchParams.set("page", "1");

    // IMPORTANT: Fix the URL construction to ensure there's a slash between the path and "filter"
    let processedPath = path.replace(/^\/inventory\/public\/?/, "");

    // Add trailing slash if needed
    if (processedPath && !processedPath.endsWith("/")) {
      processedPath += "/";
    }

    const endpoint = `/inventory/public/${processedPath}filter?${searchParams.toString()}`;

    // Make the AJAX request with the full URL path
    fetch(endpoint)
      .then((response) => {
        if (!response.ok) {
          throw new Error(`HTTP error! Status: ${response.status}`);
        }
        return response.json();
      })
      .then((data) => {
        if (data.success) {
          const itemsKey = this.getItemsKey();

          // Update the view
          if (typeof updateTableView === "function" && data[itemsKey]) {
            updateTableView(data[itemsKey]);
          }

          if (typeof updateGridView === "function" && data[itemsKey]) {
            updateGridView(data[itemsKey]);
          }

          // Update pagination
          if (data.pagination && this.elements.paginationWrapper) {
            this.elements.paginationWrapper.innerHTML = data.pagination;
            this.bindPaginationEvents();
          }

          // Update URL without refreshing
          window.history.pushState({}, "", `?${searchParams.toString()}`);
        }
      })
      .catch((error) => {
        console.error("Error fetching filtered data:", error);
      });
  }

  updateFilterIndicator() {
    if (!this.elements.filterStatus) return;

    // Check if filters are in default state
    const isDefaultState =
      this.state.showActive &&
      this.state.showInactive &&
      !this.state.showLowStock;

    // Show active filter indicator when:
    // 1. Selection mode is active AND filters are not in default state, OR
    // 2. Filters are not in default state (original behavior)
    if (
      (this.state.selectionModeActive && !isDefaultState) ||
      !isDefaultState
    ) {
      this.elements.filterStatus.classList.add("active");
    } else {
      this.elements.filterStatus.classList.remove("active");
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

    // Apply filters
    this.handleFilterChange();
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
    this.handleNoResults();

    // Always notify SelectionManager to update when in selection mode
    // This ensures the count always reflects the current filter state
    if (this.state.selectionModeActive && window.selectionManager) {
      // Use timeout to ensure DOM updates have completed
      setTimeout(() => {
        window.selectionManager.updateSelectionCount();
        window.selectionManager.updateSelectAllButton();
      }, 10);

      // Also refresh the full UI with a slightly longer delay
      setTimeout(() => {
        window.selectionManager.refreshSelectionUI();
      }, 50);
    }

    // Notify selection manager with a delay to ensure DOM updates are complete
    if (
      visibilityChanged &&
      this.state.selectionModeActive &&
      window.selectionManager
    ) {
      // Using our notification method (will be added by coordinator)
      setTimeout(() => {
        if (typeof this.notifySelectionManager === "function") {
          this.notifySelectionManager("visibility-changed", {
            timestamp: Date.now(),
            visibleCount: visibleCount,
          });
        } else {
          // Fallback to direct call
          window.selectionManager.refreshSelectionUI();
        }
      }, 50);
    }

    // After filter application, always ensure selection is in sync
    if (this.state.selectionModeActive && window.selectionManager) {
      // Use timeout to ensure DOM updates have completed
      setTimeout(() => {
        window.selectionManager.updateSelectionCount();
        window.selectionManager.updateSelectAllButton();

        // Full UI refresh after a slightly longer delay
        setTimeout(() => {
          window.selectionManager.refreshSelectionUI();

          // Dispatch an event that other components can listen for
          document.dispatchEvent(
            new CustomEvent("filtersApplied", {
              detail: { visibleCount: visibleCount },
            })
          );
        }, 50);
      }, 10);
    }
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
    // Reset cache when changing pages
    this._cacheInvalidated = true;
    this._cachedItems = null;

    // Extract pathname and search parts
    const urlObj = new URL(url, window.location.origin);
    const path = urlObj.pathname;
    const search = urlObj.search;
    const searchParams = new URLSearchParams(search);

    // Ensure current filter parameters are set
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

    // Update URL without page reload
    window.history.pushState({}, "", `${path}?${searchParams.toString()}`);

    // Improved route detection logic
    let route = "";
    if (this.options.storagePrefix) {
      switch (this.options.storagePrefix) {
        case "product":
          route = "products";
          break;
        case "category":
          route = "categories";
          break;
        case "supplier":
          route = "suppliers";
          break;
        case "stockMovement":
          route = "stock-movements";
          break;
        default:
          route = this.options.storagePrefix + "s";
      }
    }

    // Fallback: if no route is detected, extract from the current URL
    if (!route) {
      const currentPath = window.location.pathname;
      const pathMatch = currentPath.match(/\/inventory\/public\/([^\/]+)/);
      if (pathMatch && pathMatch[1]) {
        route = pathMatch[1];
      }
    }

    // Remove any trailing slash from the route
    route = route.replace(/\/$/, "");

    console.log("Route detected:", route);
    const endpoint = `/inventory/public/${route}/filter?${searchParams.toString()}`;
    console.log("Fetching page with endpoint:", endpoint);

    // Show loading indicator
    if (this.elements.paginationWrapper) {
      this.elements.paginationWrapper.innerHTML =
        '<div class="loading">Loading...</div>';
    }

    // Fetch new pagination data
    fetch(endpoint)
      .then((response) => {
        if (!response.ok)
          throw new Error(`HTTP error! Status: ${response.status}`);
        return response.json();
      })
      .then((data) => {
        if (data.success) {
          const itemsKey = this.getItemsKey();
          console.log("Using items key:", itemsKey);

          if (typeof updateTableView === "function" && data[itemsKey]) {
            updateTableView(data[itemsKey]);
          }
          if (typeof updateGridView === "function" && data[itemsKey]) {
            updateGridView(data[itemsKey]);
          }
          if (data.pagination && this.elements.paginationWrapper) {
            console.log("Pagination HTML received, updating...");
            this.elements.paginationWrapper.innerHTML = data.pagination;
            setTimeout(() => this.bindPaginationEvents(), 50);
          } else {
            console.warn("No pagination HTML received from server");
          }

          document.dispatchEvent(new CustomEvent("paginationUpdated"));
        } else {
          console.error("Server returned success:false", data);
          if (this.elements.paginationWrapper) this.bindPaginationEvents();
        }
      })
      .catch((error) => {
        console.error("Pagination error:", error);
        console.log("Failed endpoint:", endpoint);
        if (this.elements.paginationWrapper) {
          this.elements.paginationWrapper.innerHTML =
            '<div class="error">Error loading pagination. <button class="retry-btn">Retry</button></div>';
          const retryBtn =
            this.elements.paginationWrapper.querySelector(".retry-btn");
          if (retryBtn) {
            retryBtn.addEventListener("click", () =>
              this.handlePaginationClick(url)
            );
          }
        }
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

      // Ensure filter parameters are always included
      if (this.options.storagePrefix === "stockMovements") {
        params.set("show_in", this.state.showActive ? "1" : "0");
        params.set("show_out", this.state.showInactive ? "1" : "0");
      } else {
        params.set("show_active", this.state.showActive ? "1" : "0");
        params.set("show_inactive", this.state.showInactive ? "1" : "0");

        if (this.state.showLowStock) {
          params.set("stock_status", "low");
        } else {
          params.delete("stock_status");
        }
      }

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

  // Improved method to bind pagination events
  bindPaginationEvents() {
    document.addEventListener("click", (e) => {
      const link = e.target.closest(".pagination a");
      if (link) {
        e.preventDefault(); // Prevent full page reload
        const url = link.getAttribute("href");
        if (url) {
          this.handlePaginationClick(url);
        }
      }
    });
    console.log("Pagination events bound successfully");
  }

  getItemsKey() {
    // Enhanced to explicitly handle category case
    if (this.options.storagePrefix === "category") {
      return "categories";
    }

    switch (this.options.storagePrefix) {
      case "product":
        return "products";
      case "supplier":
        return "suppliers";
      case "stockMovements":
        return "movements";
      default:
        // Try to pluralize the storage prefix
        return this.options.storagePrefix + "s";
    }
  }

  // Method to toggle selection mode
  setSelectionMode(active, forceRefresh = false) {
    const changed = this.state.selectionModeActive !== active;
    this.state.selectionModeActive = active;

    // Always invalidate cache when selection mode changes
    if (changed || forceRefresh) {
      this._cacheInvalidated = true;
    }

    this.updateFilterIndicator();

    // Re-apply filters when selection mode changes to ensure proper visibility
    if (changed || forceRefresh) {
      setTimeout(() => {
        requestAnimationFrame(() => {
          this.applyFilters();
        });
      }, 0);
    }
  }

  // New method to handle selection changes
  onSelectionChanged(element) {
    if (this.state.selectionModeActive) {
      // Invalidate cache to ensure fresh DOM state

      this._cacheInvalidated = true;

      // Force refresh element visibility immediately if it's a deselection
      // This ensures immediate feedback when deselecting
      if (!element.classList.contains("selected")) {
        const shouldBeVisible = this.shouldElementBeVisible(element);
        element.style.display = shouldBeVisible ? "" : "none";
      }

      // Re-apply filters completely
      setTimeout(() => {
        this.applyFilters();
      }, 0);
    }
  }

  // Helper method to check if an element should be visible based on current filters
  shouldElementBeVisible(element) {
    // If selected and in selection mode, always show
    if (
      this.state.selectionModeActive &&
      element.classList.contains("selected")
    ) {
      return true;
    }

    // Otherwise check filters
    if (this.options.storagePrefix === "stockMovements") {
      // For stock movements, 'showActive' controls 'in' movements
      // and 'showInactive' controls 'out' movements
      const isIn =
        element.classList.contains("movement-in") ||
        element.dataset.type === "in";
      const isOut =
        element.classList.contains("movement-out") ||
        element.dataset.type === "out";

      // Handle the case where a movement might be both in and out
      // (this would be unusual but we should handle it)
      if (isIn && isOut) {
        return this.state.showActive || this.state.showInactive;
      }
      // Handle regular in/out movements
      if (isIn && !this.state.showActive) return false;
      if (isOut && !this.state.showInactive) return false;
    } else {
      const isActive =
        element.classList.contains("active") ||
        element.dataset.status === "active" ||
        !element.classList.contains("inactive");

      const isInactive =
        element.classList.contains("inactive") ||
        element.dataset.status === "inactive";

      if (!this.state.showActive && isActive) return false;
      if (!this.state.showInactive && isInactive) return false;

      // Low stock filtering happens separately
      if (this.state.showLowStock) {
        return this.isLowStock(element);
      }
    }

    return true;
  }

  // New method to force refresh filters
  refreshFilters() {
    this._cacheInvalidated = true;

    // Use requestAnimationFrame to ensure DOM is ready
    requestAnimationFrame(() => {
      this.applyFilters();
    });
  }

  // Add new method to observe DOM changes
  setupMutationObserver() {
    // Create observer to watch for class changes on filtered items
    this.observer = new MutationObserver((mutations) => {
      let selectionChanged = false;

      mutations.forEach((mutation) => {
        if (
          mutation.type === "attributes" &&
          mutation.attributeName === "class" &&
          mutation.target.classList.contains("selected")
        ) {
          selectionChanged = true;
        }
      });

      if (selectionChanged && this.state.selectionModeActive) {
        this._cacheInvalidated = true;
        this.applyFilters();
      }
    });

    // Start observing with a delay to ensure DOM is ready
    setTimeout(() => {
      const items = document.querySelectorAll(this.options.itemSelector);
      items.forEach((item) => {
        this.observer.observe(item, { attributes: true });
      });
    }, 500);
  }

  // Add CSS to help with repainting
  addForceRepaintStyles() {
    const styleEl = document.createElement("style");
    styleEl.textContent = `
      .force-repaint {
        transform: translateZ(0);
      }
      
      .force-repaint * {
        transform: translateZ(0);
      }
    `;
    document.head.appendChild(styleEl);
  }

  // Add a helper method to determine low stock status
  isLowStock(element) {
    // Extract stock level using the same logic from applyFilters
    let stock = null;

    const inventoryStatus = element.querySelector(".inventory-status");
    if (inventoryStatus) {
      const stockCountEl = inventoryStatus.querySelector(".stock-count");
      if (stockCountEl) {
        stock = parseInt(stockCountEl.textContent.trim(), 10);
      }
    }

    if (stock === null) {
      const stockEl =
        element.querySelector(".stock-level") ||
        element.querySelector("[data-stock]") ||
        element.querySelector(".stock") ||
        element.querySelector(".quantity");

      if (stockEl) {
        if (stockEl.dataset.stock) {
          stock = parseInt(stockEl.dataset.stock, 10);
        } else {
          const stockText = stockEl.textContent.trim();
          const matches = stockText.match(/\d+/);
          stock = matches ? parseInt(matches[0], 10) : null;
        }
      } else if (element.dataset.stock) {
        stock = parseInt(element.dataset.stock, 10);
      }
    }

    if (stock === null) {
      const lowStockSpan = element.querySelector(".reorder-warning");
      if (lowStockSpan) {
        return true; // Has low stock warning
      }
      return false; // No stock info found
    }

    const lowStockThreshold = this.options.lowStockThreshold || 25;
    return stock <= lowStockThreshold;
  }
}
