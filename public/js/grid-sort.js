/**
 * Grid Sorting functionality for inventory system
 * Handles sorting functionality for grid views with client-side caching
 */

class GridSorter {
  constructor(options = {}) {
    this.options = {
      gridSortSelectId: "grid-sort-select",
      filterFormId: "filter-form",
      searchInputId: null, // Optional, depends on the page
      ajaxEndpoint: null, // Must be provided
      entityType: "items", // 'categories', 'products', etc.
      storagePrefix: null, // For localStorage persistence
      cacheEnabled: true, // Enable client-side caching
      cacheTTL: 300000, // 5 minutes in milliseconds
      ...options,
    };

    // Client-side cache
    this.cache = new Map();
    this.pendingRequests = new Map();

    this.init();
  }

  init() {
    // Get grid sort dropdown
    this.gridSortSelect = document.getElementById(
      this.options.gridSortSelectId
    );

    if (!this.gridSortSelect) {
      console.error(
        `Grid sort select with ID ${this.options.gridSortSelectId} not found`
      );
      return;
    }

    if (!this.options.ajaxEndpoint) {
      console.error("No AJAX endpoint provided for grid sorting");
      return;
    }

    // Add event listener
    this.gridSortSelect.addEventListener(
      "change",
      this.handleSortChange.bind(this)
    );

    // Listen for view changes to restore sort dropdown values
    this.setupViewChangeListener();

    // Load saved sort preference if storage prefix is provided
    if (this.options.storagePrefix) {
      this.loadSavedSortPreference();
    }
  }

  setupViewChangeListener() {
    // Listen for view change events to restore sort dropdown values
    window.addEventListener("viewChanged", (e) => {
      const newView = e.detail.view;

      // Check if this sorter is for the current view
      const isCurrentView =
        (newView === "grid" &&
          this.options.gridSortSelectId === "grid-sort-select") ||
        (newView === "table" &&
          this.options.gridSortSelectId === "sort-select");

      if (isCurrentView && this.options.storagePrefix) {
        // Restore the sort dropdown value for the current view
        setTimeout(() => {
          this.loadSavedSortPreference();
        }, 100);
      }
    });
  }

  loadSavedSortPreference() {
    try {
      let savedSortPreference = localStorage.getItem(
        `${this.options.storagePrefix}SortPreference`
      );

      // If no preference found for this view, try to use preference from other view
      if (!savedSortPreference) {
        if (this.options.storagePrefix.includes("Table")) {
          // If this is table view, check if grid view has a preference
          if (this.options.entityType === "categories") {
            savedSortPreference = localStorage.getItem(
              "categoryGridSortPreference"
            );
          } else if (this.options.entityType === "products") {
            savedSortPreference = localStorage.getItem(
              "productGridSortPreference"
            );
          } else if (this.options.entityType === "suppliers") {
            savedSortPreference = localStorage.getItem(
              "supplierGridSortPreference"
            );
          }
        } else if (this.options.storagePrefix.includes("Grid")) {
          // If this is grid view, check if table view has a preference
          if (this.options.entityType === "categories") {
            savedSortPreference = localStorage.getItem(
              "categoryTableSortPreference"
            );
          } else if (this.options.entityType === "products") {
            savedSortPreference = localStorage.getItem(
              "productTableSortPreference"
            );
          } else if (this.options.entityType === "suppliers") {
            savedSortPreference = localStorage.getItem(
              "supplierTableSortPreference"
            );
          }
        }
      }

      if (savedSortPreference && this.gridSortSelect) {
        // Set the dropdown to the saved value
        this.gridSortSelect.value = savedSortPreference;

        // Check if there are already sort parameters in the URL
        const urlParams = new URLSearchParams(window.location.search);
        const currentSortColumn = urlParams.get("sort_column");
        const currentSortDirection = urlParams.get("sort_direction");

        // If there are no sort parameters in URL, apply the saved preference
        if (!currentSortColumn && !currentSortDirection) {
          const [column, direction] = savedSortPreference.split("-");
          // Use a timeout to ensure the page is fully loaded before applying sort
          setTimeout(() => {
            this.updateSortInputs(column, direction);
          }, 100);
        } else {
          // Just set form inputs quietly if URL already has sort params
          const [column, direction] = savedSortPreference.split("-");
          this.updateSortInputsQuietly(column, direction);
        }
      }
    } catch (error) {
      console.error("Error loading saved sort preference:", error);
    }
  }

  handleSortChange(event) {
    const selectedValue = event.target.value;
    const [column, direction] = selectedValue.split("-");

    // Exit selection mode if active
    if (
      window.selectionManager &&
      document.querySelector(".main").classList.contains("selection-mode")
    ) {
      // Store this intent to sort after exiting selection mode
      this._pendingSortColumn = column;
      this._pendingSortDirection = direction;

      // Also store the selected value to restore after exiting selection mode
      this._pendingSelectedValue = selectedValue;

      // Cancel selection mode
      window.selectionManager.handleCancel();

      // Schedule the sorting to happen after selection mode is fully exited
      setTimeout(() => {
        // Restore the dropdown value in case it gets reset during the selection exit
        if (this.gridSortSelect && this._pendingSelectedValue) {
          this.gridSortSelect.value = this._pendingSelectedValue;
        }

        this.updateSortInputs(
          this._pendingSortColumn,
          this._pendingSortDirection
        );

        // Clear pending sort
        this._pendingSortColumn = null;
        this._pendingSortDirection = null;
        this._pendingSelectedValue = null;
      }, 300);

      return; // Exit early
    }

    // Save sort preference to localStorage if storagePrefix is set
    if (this.options.storagePrefix) {
      try {
        localStorage.setItem(
          `${this.options.storagePrefix}SortPreference`,
          selectedValue
        );

        // Synchronize between table and grid views
        if (this.options.storagePrefix.includes("Table")) {
          // If this is the table sorter, also update the grid sorter preference
          if (this.options.entityType === "categories") {
            localStorage.setItem(`categoryGridSortPreference`, selectedValue);
            // Update the grid sort dropdown if it exists
            const gridSortSelect = document.getElementById("grid-sort-select");
            if (gridSortSelect) {
              gridSortSelect.value = selectedValue;
            }
          } else if (this.options.entityType === "products") {
            localStorage.setItem(`productGridSortPreference`, selectedValue);
            // Update the grid sort dropdown if it exists
            const gridSortSelect = document.getElementById("grid-sort-select");
            if (gridSortSelect) {
              gridSortSelect.value = selectedValue;
            }
          } else if (this.options.entityType === "suppliers") {
            localStorage.setItem(`supplierGridSortPreference`, selectedValue);
            // Update the grid sort dropdown if it exists
            const gridSortSelect = document.getElementById("grid-sort-select");
            if (gridSortSelect) {
              gridSortSelect.value = selectedValue;
            }
          } else if (this.options.entityType === "stockMovements") {
            localStorage.setItem(
              `stockMovementsGridSortPreference`,
              selectedValue
            );
            // Update the grid sort dropdown if it exists
            const gridSortSelect = document.getElementById("grid-sort-select");
            if (gridSortSelect) {
              gridSortSelect.value = selectedValue;
            }
          }
        } else if (this.options.storagePrefix.includes("Grid")) {
          // If this is the grid sorter, also update the table sorter preference
          if (this.options.entityType === "categories") {
            localStorage.setItem(`categoryTableSortPreference`, selectedValue);
            // Update the table sort dropdown if it exists
            const tableSortSelect = document.getElementById("sort-select");
            if (tableSortSelect) {
              tableSortSelect.value = selectedValue;
            }
          } else if (this.options.entityType === "products") {
            localStorage.setItem(`productTableSortPreference`, selectedValue);
            // Update the table sort dropdown if it exists
            const tableSortSelect = document.getElementById("sort-select");
            if (tableSortSelect) {
              tableSortSelect.value = selectedValue;
            }
          } else if (this.options.entityType === "suppliers") {
            localStorage.setItem(`supplierTableSortPreference`, selectedValue);
            // Update the table sort dropdown if it exists
            const tableSortSelect = document.getElementById("sort-select");
            if (tableSortSelect) {
              tableSortSelect.value = selectedValue;
            }
          } else if (this.options.entityType === "stockMovements") {
            localStorage.setItem(
              `stockMovementsTableSortPreference`,
              selectedValue
            );
            // Update the table sort dropdown if it exists
            const tableSortSelect = document.getElementById("sort-select");
            if (tableSortSelect) {
              tableSortSelect.value = selectedValue;
            }
          }
        }
      } catch (error) {
        console.error("Error saving sort preference to localStorage:", error);
      }
    }

    this.updateSortInputs(column, direction);
  }

  // Quietly update sort inputs without showing loading or making AJAX requests (for initial page load)
  updateSortInputsQuietly(column, direction) {
    // Update hidden form inputs for sorting
    let sortColumnInput = document.getElementById("sort_column_input");
    let sortDirectionInput = document.getElementById("sort_direction_input");
    const filterForm = document.getElementById(this.options.filterFormId);

    if (!filterForm) {
      console.error(
        `Filter form with ID ${this.options.filterFormId} not found`
      );
      return;
    }

    // Create inputs if they don't exist
    if (!sortColumnInput) {
      sortColumnInput = document.createElement("input");
      sortColumnInput.type = "hidden";
      sortColumnInput.id = "sort_column_input";
      sortColumnInput.name = "sort_column";
      filterForm.appendChild(sortColumnInput);
    }

    if (!sortDirectionInput) {
      sortDirectionInput = document.createElement("input");
      sortDirectionInput.type = "hidden";
      sortDirectionInput.id = "sort_direction_input";
      sortDirectionInput.name = "sort_direction";
      filterForm.appendChild(sortDirectionInput);
    }

    // Set the values without triggering any AJAX requests
    sortColumnInput.value = column;
    sortDirectionInput.value = direction;
  }

  updateSortInputs(column, direction) {
    // Exit selection mode if active
    if (
      window.selectionManager &&
      document.querySelector(".main").classList.contains("selection-mode")
    ) {
      // Store this intent to sort after exiting selection mode
      this._pendingSortColumn = column;
      this._pendingSortDirection = direction;

      // Cancel selection mode
      window.selectionManager.handleCancel();

      // Schedule the sorting to happen after selection mode is fully exited
      setTimeout(() => {
        this.updateSortInputs(
          this._pendingSortColumn,
          this._pendingSortDirection
        );
        // Clear pending sort
        this._pendingSortColumn = null;
        this._pendingSortDirection = null;
      }, 300);

      return; // Exit early
    }

    // Update hidden form inputs for sorting
    let sortColumnInput = document.getElementById("sort_column_input");
    let sortDirectionInput = document.getElementById("sort_direction_input");
    const filterForm = document.getElementById(this.options.filterFormId);

    if (!filterForm) {
      console.error(
        `Filter form with ID ${this.options.filterFormId} not found`
      );
      return;
    }

    // Create inputs if they don't exist
    if (!sortColumnInput) {
      sortColumnInput = document.createElement("input");
      sortColumnInput.type = "hidden";
      sortColumnInput.id = "sort_column_input";
      sortColumnInput.name = "sort_column";
      filterForm.appendChild(sortColumnInput);
    }

    if (!sortDirectionInput) {
      sortDirectionInput = document.createElement("input");
      sortDirectionInput.type = "hidden";
      sortDirectionInput.id = "sort_direction_input";
      sortDirectionInput.name = "sort_direction";
      filterForm.appendChild(sortDirectionInput);
    }

    // Set the values
    sortColumnInput.value = column;
    sortDirectionInput.value = direction;

    // Show loading indicator
    this.showLoadingIndicator();

    // Get current filter and pagination parameters
    const params = new URLSearchParams();

    // Add sort parameters
    params.append("sort_column", column);
    params.append("sort_direction", direction);

    // Add filter parameters based on entity type
    if (this.options.entityType === "stockMovements") {
      // Stock movements use different filter parameters
      const showInInput = document.getElementById("show_in_input");
      const showOutInput = document.getElementById("show_out_input");

      if (showInInput) {
        params.append("show_in", showInInput.value);
      }
      if (showOutInput) {
        params.append("show_out", showOutInput.value);
      }
    } else {
      // Products, categories, suppliers use show_active/show_inactive
      const showActiveInput = document.getElementById("show_active_input");
      const showInactiveInput = document.getElementById("show_inactive_input");

      if (showActiveInput) {
        params.append("show_active", showActiveInput.value);
      }
      if (showInactiveInput) {
        params.append("show_inactive", showInactiveInput.value);
      }
    }

    // Add stock status parameter if it exists
    const stockStatusInput = document.getElementById("stock_status_input");
    if (stockStatusInput && stockStatusInput.value) {
      params.append("stock_status", stockStatusInput.value);
    }

    // Add search parameter if it exists - check URL or global search handlers
    const urlParams = new URLSearchParams(window.location.search);
    const currentSearch = urlParams.get("q");
    if (currentSearch && currentSearch.trim()) {
      params.append("q", currentSearch.trim());
    }

    // Add per_page parameter if it exists
    const perPageInput = document.getElementById("per_page_input");
    if (perPageInput) {
      params.append("per_page", perPageInput.value);
    }

    // Preserve current page parameter
    const currentUrlParams = new URLSearchParams(window.location.search);
    const currentPage = currentUrlParams.get("page");
    if (currentPage) {
      params.append("page", currentPage);
    }

    // Make AJAX request with caching
    this.fetchWithCache(this.options.ajaxEndpoint + "?" + params.toString())
      .then((data) => {
        this.hideLoadingIndicator();

        if (data.success) {
          // Update browser URL to maintain sort state on refresh
          const currentUrl = new URL(window.location.href);
          currentUrl.searchParams.set("sort_column", column);
          currentUrl.searchParams.set("sort_direction", direction);

          // Update URL without reloading the page
          window.history.replaceState({}, "", currentUrl.toString());

          // Dispatch custom event with the data
          const event = new CustomEvent("gridSortComplete", {
            detail: {
              data: data,
              entityType: this.options.entityType,
            },
          });
          document.dispatchEvent(event);

          // Update the appropriate display based on entity type
          if (this.options.entityType === "categories") {
            this.updateCategoriesDisplay(data);
          } else if (this.options.entityType === "products") {
            this.updateProductsDisplay(data);
          } else if (this.options.entityType === "suppliers") {
            this.updateSuppliersDisplay(data);
          } else if (this.options.entityType === "stockMovements") {
            this.updateStockMovementsDisplay(data);
          }
        } else {
          console.error(
            `Error fetching sorted ${this.options.entityType}:`,
            data.message
          );
          if (window.Swal) {
            window.Swal.fire({
              icon: "error",
              title: "Sorting Error",
              text: data.message || `Failed to sort ${this.options.entityType}`,
            });
          }
        }
      })
      .catch((error) => {
        this.hideLoadingIndicator();
        console.error(
          `Error during ${this.options.entityType} sort AJAX request:`,
          error
        );
        if (window.Swal) {
          window.Swal.fire({
            icon: "error",
            title: "Error",
            text: `Failed to sort ${this.options.entityType}. Please try again.`,
          });
        }
      });
  }

  showLoadingIndicator() {
    // Create loading indicator if it doesn't exist
    if (!document.querySelector(".loading-indicator")) {
      const loadingIndicator = document.createElement("div");
      loadingIndicator.className = "loading-indicator";
      loadingIndicator.innerHTML =
        '<i class="fas fa-spinner fa-spin"></i> Loading...';
      // Append to body (CSS will handle styles)
      document.body.appendChild(loadingIndicator);
    }
    // Always show the loading indicator when this method is called
    document.querySelector(".loading-indicator").style.display = "flex";
  }

  hideLoadingIndicator() {
    const loadingIndicator = document.querySelector(".loading-indicator");
    if (loadingIndicator) {
      loadingIndicator.style.display = "none";
    }
  }

  updateCategoriesDisplay(data) {
    const tableBody = document.querySelector(".categories-table tbody");
    const gridContainer = document.querySelector(".categories-grid");
    const tableWrapper = document.querySelector(".categories-table-wrapper");
    const currentView =
      localStorage.getItem("categoryPreferredView") || "table";

    // Get references to no-results messages
    const filterNoResultsMessage = document.querySelector(
      ".no-results-message"
    );
    const searchNoResultsMessage = document.querySelector(
      ".search-no-results-message"
    );

    // Hide both no-results messages first
    if (filterNoResultsMessage) filterNoResultsMessage.style.display = "none";
    if (searchNoResultsMessage) searchNoResultsMessage.style.display = "none";

    if (!data.categories || data.categories.length === 0) {
      // Hide both table and grid views
      if (tableWrapper) tableWrapper.style.display = "none";
      if (gridContainer) gridContainer.style.display = "none";

      // Hide sort controls when no results
      const sortControls = document.getElementById("sort-controls");
      const gridSortControls = document.getElementById("grid-sort-controls");
      if (sortControls) sortControls.style.display = "none";
      if (gridSortControls) gridSortControls.style.display = "none";

      // Show the appropriate no results message
      const searchInput = document.getElementById(this.options.searchInputId);
      if (searchInput && searchInput.value.trim()) {
        if (searchNoResultsMessage)
          searchNoResultsMessage.style.display = "block";
      } else {
        if (filterNoResultsMessage)
          filterNoResultsMessage.style.display = "block";
      }
      return;
    }

    // If we have results, respect the current view preference
    if (tableWrapper) {
      tableWrapper.style.display = currentView === "table" ? "" : "none";
    }

    if (gridContainer) {
      gridContainer.style.display = currentView === "grid" ? "grid" : "none";
    }

    // Show appropriate sort controls based on current view when we have results
    const sortControls = document.getElementById("sort-controls");
    const gridSortControls = document.getElementById("grid-sort-controls");

    if (currentView === "table") {
      if (sortControls) sortControls.style.display = "flex";
      if (gridSortControls) gridSortControls.style.display = "none";
    } else if (currentView === "grid") {
      if (sortControls) sortControls.style.display = "none";
      if (gridSortControls) gridSortControls.style.display = "flex";
    }

    // Update table view with sorted data
    if (tableBody) {
      tableBody.innerHTML = data.categories
        .map(
          (category) => `
        <tr data-category-id="${category.id}" class="${
            category.status === "inactive" ? "inactive" : ""
          }">
          <td class="category-image">
            <div class="selection-indicator">
              <i class="fas fa-check"></i>
            </div>
            <img src="${
              category.image || "https://placehold.co/300x300"
            }" alt="${category.name}">
          </td>
          <td>${category.name}</td>
          <td class="description">${
            category.description || "No description"
          }</td>
          <td class="product-count-cell">
            <span class="product-count">
              <i class="fas fa-box"></i> ${category.product_count}
            </span>
          </td>
          <td>
            <span class="status-badge ${category.status}">
              ${
                category.status.charAt(0).toUpperCase() +
                category.status.slice(1)
              }
            </span>
          </td>
          <td>
            <button class="btn btn-small category-details-btn" data-category-id="${
              category.id
            }">
              <i class="fas fa-info-circle"></i> Details
            </button>
            <a href="/inventory/public/categories/edit/${
              category.id
            }" class="btn btn-small">
              <i class="fas fa-edit"></i> Edit
            </a>
          </td>
        </tr>
      `
        )
        .join("");
    }

    // Update grid view with sorted data
    if (gridContainer) {
      gridContainer.innerHTML = data.categories
        .map(
          (category) => `
        <div class="category-card ${
          category.status === "inactive" ? "inactive" : ""
        }" data-category-id="${category.id}">
          <div class="selection-indicator">
            <i class="fas fa-check"></i>
          </div>
          <div class="category-image">
            <img src="${
              category.image || "https://placehold.co/300x300"
            }" alt="${category.name}">
          </div>
          <div class="category-info">
            <h3>${category.name}</h3>
            <p>${category.description || "No description"}</p>
            <div class="category-meta">
              <span class="status-badge ${category.status}">
                ${
                  category.status.charAt(0).toUpperCase() +
                  category.status.slice(1)
                }
              </span>
            </div>
            <p class="product-count"><i class="fas fa-box"></i> ${
              category.product_count
            } products</p>
            <div class="product-actions">
              <button class="btn btn-small category-details-btn" data-category-id="${
                category.id
              }">
                <i class="fas fa-info-circle"></i> Details
              </button>
              <a href="/inventory/public/categories/edit/${
                category.id
              }" class="btn btn-small">
                <i class="fas fa-edit"></i> Edit
              </a>
            </div>
          </div>
        </div>
      `
        )
        .join("");
    }

    // Update pagination if available
    const paginationContainer = document.querySelector(".pagination");
    if (paginationContainer && data.pagination) {
      paginationContainer.innerHTML = data.pagination;
      // Ensure our pagination links have sort parameters
      this.rebindPaginationWithSortParams();
    }

    // Rebind selection manager events
    if (window.selectionManager) {
      window.selectionManager.bindEvents();
    }

    // Rebind pagination events if filter manager is available
    if (
      window.filterManager &&
      typeof window.filterManager.bindPaginationEvents === "function"
    ) {
      window.filterManager.bindPaginationEvents();
    }

    // Preserve sort dropdown values after content update
    this.preserveSortDropdownValues();

    // Re-bind category detail buttons after dynamic content updates
    if (window.bindCategoryDetailButtons) {
      window.bindCategoryDetailButtons();
    }
  }

  // Enhanced method to rebind pagination links ensuring they preserve sort parameters
  rebindPaginationWithSortParams() {
    const paginationContainer = document.querySelector(".pagination");
    if (!paginationContainer) return;

    const paginationLinks = paginationContainer.querySelectorAll("a");
    if (!paginationLinks.length) return;

    // Get current sort parameters
    const sortColumnInput = document.getElementById("sort_column_input");
    const sortDirectionInput = document.getElementById("sort_direction_input");

    // Get current stock status parameter
    const stockStatusInput = document.getElementById("stock_status_input");

    // Add params to each pagination link
    paginationLinks.forEach((link) => {
      const url = new URL(link.href);

      // Add sort parameters
      if (
        sortColumnInput &&
        sortDirectionInput &&
        sortColumnInput.value &&
        sortDirectionInput.value
      ) {
        url.searchParams.set("sort_column", sortColumnInput.value);
        url.searchParams.set("sort_direction", sortDirectionInput.value);
      }

      // Add stock status parameter
      if (stockStatusInput && stockStatusInput.value) {
        url.searchParams.set("stock_status", stockStatusInput.value);
      }

      link.href = url.toString();
    });
  }

  updateProductsDisplay(data) {
    const tableBody = document.querySelector(".products-table tbody");
    const gridContainer = document.querySelector(".products-grid");
    const tableWrapper = document.querySelector(".products-table-wrapper");
    const currentView = localStorage.getItem("productPreferredView") || "table";

    // Store currently selected items before updating the UI
    const selectedItems = new Set();
    if (window.selectionManager && window.selectionManager.selectedItems) {
      window.selectionManager.selectedItems.forEach((id) =>
        selectedItems.add(id)
      );
    }

    // Get references to no-results messages
    const filterNoResultsMessage = document.querySelector(
      ".no-results-message"
    );
    const searchNoResultsMessage = document.querySelector(
      ".search-no-results-message"
    );

    // Hide both no-results messages first
    if (filterNoResultsMessage) filterNoResultsMessage.style.display = "none";
    if (searchNoResultsMessage) searchNoResultsMessage.style.display = "none";

    if (!data.products || data.products.length === 0) {
      // Hide both table and grid views
      if (tableWrapper) tableWrapper.style.display = "none";
      if (gridContainer) gridContainer.style.display = "none";

      // Hide sort controls when no results
      const sortControls = document.getElementById("sort-controls");
      const gridSortControls = document.getElementById("grid-sort-controls");
      if (sortControls) sortControls.style.display = "none";
      if (gridSortControls) gridSortControls.style.display = "none";

      // Show the appropriate no results message
      const searchInput = document.getElementById(this.options.searchInputId);
      if (searchInput && searchInput.value.trim()) {
        if (searchNoResultsMessage)
          searchNoResultsMessage.style.display = "block";
      } else {
        if (filterNoResultsMessage)
          filterNoResultsMessage.style.display = "block";
      }
      return;
    }

    // If we have results, respect the current view preference
    if (tableWrapper) {
      tableWrapper.style.display = currentView === "table" ? "" : "none";
    }

    if (gridContainer) {
      gridContainer.style.display = currentView === "grid" ? "grid" : "none";
    }

    // Show appropriate sort controls based on current view when we have results
    const sortControls = document.getElementById("sort-controls");
    const gridSortControls = document.getElementById("grid-sort-controls");

    if (currentView === "table") {
      if (sortControls) sortControls.style.display = "flex";
      if (gridSortControls) gridSortControls.style.display = "none";
    } else if (currentView === "grid") {
      if (sortControls) sortControls.style.display = "none";
      if (gridSortControls) gridSortControls.style.display = "flex";
    }

    // Update table view with sorted data
    if (tableBody) {
      tableBody.innerHTML = data.products
        .map(
          (product) => `
        <tr data-product-id="${product.id}" class="${
            (product.status || "active") === "inactive" ? "inactive" : ""
          } ${selectedItems.has(product.id.toString()) ? "selected" : ""}">
          <td class="product-image">
            <div class="selection-indicator">
              <i class="fas fa-check"></i>
            </div>
            <img src="${
              product.image || "https://placehold.co/300x300"
            }" alt="${product.name}">
          </td>
          <td>${product.name}</td>
          <td>${product.category_name || "No Category"}</td>
          <td><span class="sku">${product.sku}</span></td>
          <td>${product.supplier_name || "No Supplier"}</td>
          <td class="price">${
            window.CurrencyFormatter
              ? window.CurrencyFormatter.format(product.price)
              : "$" + Number(product.price).toFixed(2)
          }</td>
          <td class="stock-cell">
            <span class="stock-badge ${
              product.stock <= 25
                ? "low-stock"
                : product.stock <= 50
                ? "medium-stock"
                : ""
            }">
              <i class="fas fa-box"></i> ${product.stock || 0}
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
            <span class="status-badge ${product.status}">
              ${
                product.status.charAt(0).toUpperCase() + product.status.slice(1)
              }
            </span>
          </td>
          <td>
            <button class="btn btn-small product-details-btn" data-product-id="${
              product.id
            }">
              <i class="fas fa-info-circle"></i> Details
            </button>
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

    // Update grid view with sorted data
    if (gridContainer) {
      gridContainer.innerHTML = data.products
        .map(
          (product) => `
        <div class="product-card ${
          (product.status || "active") === "inactive" ? "inactive" : ""
        } ${
            selectedItems.has(product.id.toString()) ? "selected" : ""
          }" data-product-id="${product.id}">
          <div class="selection-indicator">
            <i class="fas fa-check"></i>
          </div>
          <div class="product-image">
            <img src="${
              product.image || "https://placehold.co/300x300"
            }" alt="${product.name}">
          </div>
          <div class="product-info">
            <span class="product-category">${
              product.category_name || "No Category"
            }</span>
            <h3>${product.name}</h3>
            <div class="product-meta">
              <span class="sku">SKU: ${product.sku}</span>
              <span class="price">${
                window.CurrencyFormatter
                  ? window.CurrencyFormatter.format(product.price)
                  : "$" + Number(product.price).toFixed(2)
              }</span>
            </div>
            <p>${product.description || "No description"}</p>
            <div class="inventory-status">
              <div class="stock-bar">
                <div class="stock-level" data-stock="${product.stock}"></div>
              </div>
              <div class="stock-info">
                <span class="stock-count">${product.stock} in stock</span>
                <span class="stock-status-text"></span>
              </div>
            </div>
            <div class="product-actions">
              <button class="btn btn-small product-details-btn" data-product-id="${
                product.id
              }">
                <i class="fas fa-info-circle"></i> Details
              </button>
              <a href="/inventory/public/products/edit/${
                product.id
              }" class="btn btn-small">
                <i class="fas fa-edit"></i> Edit
              </a>
            </div>
          </div>
        </div>
      `
        )
        .join("");
    }

    // Update pagination if available
    const paginationContainer = document.querySelector(".pagination");
    if (paginationContainer && data.pagination) {
      paginationContainer.innerHTML = data.pagination;
      // Ensure our pagination links have sort parameters
      this.rebindPaginationWithSortParams();
    }

    // After DOM updates, refresh currency formatting in case new elements were added
    if (
      window.CurrencyFormatter &&
      typeof window.CurrencyFormatter.updateAll === "function"
    ) {
      window.CurrencyFormatter.updateAll();
    }

    // Update stock bars after view change
    if (
      window.updateStockBars &&
      typeof window.updateStockBars === "function"
    ) {
      setTimeout(() => window.updateStockBars(), 100);
    }

    // Rebind selection manager events
    if (window.selectionManager) {
      // First update the selection manager's tracking of visible IDs
      if (typeof window.selectionManager._updateVisibleIds === "function") {
        setTimeout(() => {
          window.selectionManager._updateVisibleIds();

          // Update visible IDs in state
          const visibleProductIds = new Set();
          data.products.forEach((product) => {
            visibleProductIds.add(product.id.toString());
          });

          // Since _updateVisibleIds may have its own implementation, we'll make sure
          // to directly update the visible IDs set with our current data
          window.selectionManager.state.visibleIds = visibleProductIds;

          // Refresh selection UI
          window.selectionManager.bindEvents();
          window.selectionManager.updateSelectionCount();

          // Dispatch event to notify other components
          const event = new CustomEvent("visibleItemsUpdated", {
            detail: { source: "gridSorter" },
          });
          document.dispatchEvent(event);
        }, 100);
      }

      // If we were in selection mode, restore the selection state
      if (
        document.querySelector(".main").classList.contains("selection-mode")
      ) {
        // Update the selection count display
        window.selectionManager.updateSelectionCount();
      }
    }

    // Rebind pagination events if filter manager is available
    if (
      window.filterManager &&
      typeof window.filterManager.bindPaginationEvents === "function"
    ) {
      window.filterManager.bindPaginationEvents();
    }

    // Preserve sort dropdown values after content update
    this.preserveSortDropdownValues();

    // Rebind product detail buttons after dynamic content update
    if (typeof window.bindProductDetailButtons === "function") {
      window.bindProductDetailButtons();
    }
  }

  updateSuppliersDisplay(data) {
    const tableBody = document.querySelector(".suppliers-table tbody");
    const gridContainer = document.querySelector(".suppliers-grid");
    const tableWrapper = document.querySelector(".suppliers-table-wrapper");
    const currentView =
      localStorage.getItem("supplierPreferredView") || "table";

    // Get references to no-results messages
    const filterNoResultsMessage = document.querySelector(
      ".no-results-message"
    );
    const searchNoResultsMessage = document.querySelector(
      ".search-no-results-message"
    );

    // Hide both no-results messages first
    if (filterNoResultsMessage) filterNoResultsMessage.style.display = "none";
    if (searchNoResultsMessage) searchNoResultsMessage.style.display = "none";

    if (!data.suppliers || data.suppliers.length === 0) {
      // Hide both table and grid views
      if (tableWrapper) tableWrapper.style.display = "none";
      if (gridContainer) gridContainer.style.display = "none";

      // Hide sort controls when no results
      const sortControls = document.getElementById("sort-controls");
      const gridSortControls = document.getElementById("grid-sort-controls");
      if (sortControls) sortControls.style.display = "none";
      if (gridSortControls) gridSortControls.style.display = "none";

      // Show the appropriate no results message
      const searchInput = document.getElementById(this.options.searchInputId);
      if (searchInput && searchInput.value.trim()) {
        if (searchNoResultsMessage)
          searchNoResultsMessage.style.display = "block";
      } else {
        if (filterNoResultsMessage)
          filterNoResultsMessage.style.display = "block";
      }
      return;
    }

    // If we have results, respect the current view preference
    if (tableWrapper) {
      tableWrapper.style.display = currentView === "table" ? "" : "none";
    }

    if (gridContainer) {
      gridContainer.style.display = currentView === "grid" ? "grid" : "none";
    }

    // Show appropriate sort controls based on current view when we have results
    const sortControls = document.getElementById("sort-controls");
    const gridSortControls = document.getElementById("grid-sort-controls");

    if (currentView === "table") {
      if (sortControls) sortControls.style.display = "flex";
      if (gridSortControls) gridSortControls.style.display = "none";
    } else if (currentView === "grid") {
      if (sortControls) sortControls.style.display = "none";
      if (gridSortControls) gridSortControls.style.display = "flex";
    }

    // Update table view with sorted data
    if (tableBody) {
      tableBody.innerHTML = data.suppliers
        .map(
          (supplier) => `
        <tr data-supplier-id="${supplier.id}" class="${
            supplier.status === "inactive" ? "inactive" : ""
          }">
          <td class="supplier-logo">
            <div class="selection-indicator">
              <i class="fas fa-check"></i>
            </div>
            <img src="${
              supplier.image
                ? window.filterManager.options.baseUrl + "/" + supplier.image
                : "https://placehold.co/300x300"
            }" alt="${supplier.name}">
          </td>
          <td>${supplier.name}</td>
          <td>${supplier.email}</td>
          <td>${supplier.phone}</td>
          <td class="product-count-cell">
            <span class="product-count">
              <i class="fas fa-box"></i> ${supplier.product_count}
            </span>
          </td>
          <td>
            <span class="status-badge ${supplier.status}">
              ${
                supplier.status.charAt(0).toUpperCase() +
                supplier.status.slice(1)
              }
            </span>
          </td>
          <td>
            <div class="product-actions">
              <button class="btn btn-small btn-details" data-supplier-id="${
                supplier.id
              }">
                <i class="fas fa-info-circle"></i> Details
              </button>
              <a href="/inventory/public/suppliers/edit/${
                supplier.id
              }" class="btn btn-small">
                <i class="fas fa-edit"></i> Edit
              </a>
            </div>
          </td>
        </tr>
      `
        )
        .join("");
    }

    // Update grid view with sorted data
    if (gridContainer) {
      gridContainer.innerHTML = data.suppliers
        .map(
          (supplier) => `
        <div class="supplier-card ${
          supplier.status === "inactive" ? "inactive" : ""
        }" data-supplier-id="${supplier.id}">
          <div class="selection-indicator">
            <i class="fas fa-check"></i>
          </div>
          <div class="supplier-logo">
            <img src="${
              supplier.image
                ? window.filterManager.options.baseUrl + "/" + supplier.image
                : "https://placehold.co/300x300"
            }" alt="${supplier.name}">
          </div>
          <div class="supplier-info">
            <h3>${supplier.name}</h3>
            <div class="supplier-details">
              <p><i class="fas fa-envelope"></i> ${supplier.email}</p>
              <p><i class="fas fa-phone"></i> ${supplier.phone}</p>
            </div>
            <div class="supplier-meta">
              <span class="product-count">
                <i class="fas fa-box"></i> ${supplier.product_count}
              </span>
              <span class="status-badge ${supplier.status}">
                ${
                  supplier.status.charAt(0).toUpperCase() +
                  supplier.status.slice(1)
                }
              </span>
            </div>
            <div class="product-actions">
              <button class="btn btn-small btn-details" data-supplier-id="${
                supplier.id
              }">
                <i class="fas fa-info-circle"></i> Details
              </button>
              <a href="/inventory/public/suppliers/edit/${
                supplier.id
              }" class="btn btn-small">
                <i class="fas fa-edit"></i> Edit
              </a>
            </div>
          </div>
        </div>
      `
        )
        .join("");
    }

    // Update pagination if available
    const paginationContainer = document.querySelector(".pagination");
    if (paginationContainer && data.pagination) {
      paginationContainer.innerHTML = data.pagination;
      // Ensure our pagination links have sort parameters
      this.rebindPaginationWithSortParams();
    }

    // Rebind selection manager events
    if (window.selectionManager) {
      window.selectionManager.bindEvents();
    }

    // Rebind pagination events if filter manager is available
    if (
      window.filterManager &&
      typeof window.filterManager.bindPaginationEvents === "function"
    ) {
      window.filterManager.bindPaginationEvents();
    }

    // Preserve sort dropdown values after content update
    this.preserveSortDropdownValues();

    // Rebind supplier detail buttons after dynamic content update
    if (typeof window.bindSupplierDetailButtons === "function") {
      window.bindSupplierDetailButtons();
    }
  }

  updateStockMovementsDisplay(data) {
    const tableBody = document.querySelector(".movements-table tbody");
    const gridContainer = document.querySelector(".movements-grid");
    const tableWrapper = document.querySelector(".movements-table-wrapper");
    const currentView =
      localStorage.getItem("stockMovementsPreferredView") || "table";

    // Get references to no-results messages
    const filterNoResultsMessage = document.querySelector(
      ".no-results-message"
    );
    const searchNoResultsMessage = document.querySelector(
      ".search-no-results-message"
    );

    // Hide both no-results messages first
    if (filterNoResultsMessage) filterNoResultsMessage.style.display = "none";
    if (searchNoResultsMessage) searchNoResultsMessage.style.display = "none";

    if (!data.movements || data.movements.length === 0) {
      // Hide both table and grid views
      if (tableWrapper) tableWrapper.style.display = "none";
      if (gridContainer) gridContainer.style.display = "none";

      // Hide sort controls when no results
      const sortControls = document.getElementById("sort-controls");
      const gridSortControls = document.getElementById("grid-sort-controls");
      if (sortControls) sortControls.style.display = "none";
      if (gridSortControls) gridSortControls.style.display = "none";

      // Show the appropriate no results message
      const searchInput = document.getElementById(this.options.searchInputId);
      if (searchInput && searchInput.value.trim()) {
        if (searchNoResultsMessage)
          searchNoResultsMessage.style.display = "block";
      } else {
        if (filterNoResultsMessage)
          filterNoResultsMessage.style.display = "block";
      }
      return;
    }

    // If we have results, respect the current view preference
    if (tableWrapper) {
      tableWrapper.style.display = currentView === "table" ? "" : "none";
    }

    if (gridContainer) {
      gridContainer.style.display = currentView === "grid" ? "grid" : "none";
    }

    // Show appropriate sort controls based on current view when we have results
    const sortControls = document.getElementById("sort-controls");
    const gridSortControls = document.getElementById("grid-sort-controls");

    if (currentView === "table") {
      if (sortControls) sortControls.style.display = "flex";
      if (gridSortControls) gridSortControls.style.display = "none";
    } else if (currentView === "grid") {
      if (sortControls) sortControls.style.display = "none";
      if (gridSortControls) gridSortControls.style.display = "flex";
    }

    // Update table view with sorted data
    if (tableBody) {
      tableBody.innerHTML = data.movements
        .map(
          (movement) => `
            <tr class="filterable-item movement-${movement.type}" data-type="${
            movement.type
          }">
              <td>${movement.product_name || "Unknown Product"}</td>
              <td>
                <span class="movement-type ${movement.type}">
                  ${
                    movement.type.charAt(0).toUpperCase() +
                    movement.type.slice(1)
                  }
                </span>
              </td>
              <td>${movement.quantity}</td>
              <td>${movement.reference || ""}</td>
              <td>${new Date(movement.created_at).toLocaleDateString("en-US", {
                month: "short",
                day: "numeric",
                year: "numeric",
                hour: "numeric",
                minute: "2-digit",
                hour12: true,
              })}</td>
              <td>${movement.notes || ""}</td>
            </tr>
          `
        )
        .join("");
    }

    // Update grid view with sorted data
    if (gridContainer) {
      gridContainer.innerHTML = data.movements
        .map(
          (movement) => `
            <div class="movement-card filterable-item movement-${
              movement.type
            }" data-type="${movement.type}">
              <div class="movement-header ${movement.type}">
                <span class="movement-type">
                  <i class="fas fa-${
                    movement.type === "in" ? "arrow-down" : "arrow-up"
                  }"></i>
                  ${
                    movement.type.charAt(0).toUpperCase() +
                    movement.type.slice(1)
                  }
                </span>
                <span class="movement-date">
                  ${new Date(movement.created_at).toLocaleDateString("en-US", {
                    month: "short",
                    day: "numeric",
                    year: "numeric",
                  })}
                </span>
              </div>
              <div class="movement-content">
                <h3>${movement.product_name || "Unknown Product"}</h3>
                <p class="movement-quantity">
                  ${movement.type === "in" ? "+" : "-"}${
            movement.quantity
          } units
                </p>
                <p class="movement-reference">${movement.reference || ""}</p>
                <p class="movement-notes">${movement.notes || ""}</p>
              </div>
            </div>
          `
        )
        .join("");
    }

    // Update pagination
    if (data.pagination) {
      const paginationElement = document.querySelector(".pagination");
      if (paginationElement) {
        paginationElement.innerHTML = data.pagination;
      }
    }

    // Re-bind pagination events
    this.rebindPaginationWithSortParams();

    // Re-bind filter manager events if available
    if (
      typeof window.filterManager !== "undefined" &&
      window.filterManager.bindPaginationEvents
    ) {
      window.filterManager.bindPaginationEvents();
    }

    // Preserve sort dropdown values after content update
    this.preserveSortDropdownValues();
  }

  preserveSortDropdownValues() {
    // Restore sort dropdown values after DOM updates
    if (this.options.storagePrefix) {
      setTimeout(() => {
        const savedSortPreference = localStorage.getItem(
          `${this.options.storagePrefix}SortPreference`
        );

        if (savedSortPreference && this.gridSortSelect) {
          this.gridSortSelect.value = savedSortPreference;
        }
      }, 50);
    }
  }

  /**
   * Fetch data with client-side caching
   */
  fetchWithCache(url) {
    if (!this.options.cacheEnabled) {
      return this.fetchFromServer(url);
    }

    const cacheKey = this.generateCacheKey(url);
    const cachedData = this.getCachedData(cacheKey);

    if (cachedData) {
      console.log("GridSorter: Using cached data for", url);
      return Promise.resolve(cachedData);
    }

    // Check if request is already pending
    if (this.pendingRequests.has(cacheKey)) {
      console.log("GridSorter: Request already pending for", url);
      return this.pendingRequests.get(cacheKey);
    }

    // Make new request
    const requestPromise = this.fetchFromServer(url)
      .then((data) => {
        this.setCachedData(cacheKey, data);
        this.pendingRequests.delete(cacheKey);
        return data;
      })
      .catch((error) => {
        this.pendingRequests.delete(cacheKey);
        throw error;
      });

    this.pendingRequests.set(cacheKey, requestPromise);
    return requestPromise;
  }

  /**
   * Fetch data from server
   */
  fetchFromServer(url) {
    return fetch(url).then((response) => {
      if (!response.ok) {
        throw new Error("Network response was not ok");
      }
      return response.json();
    });
  }

  /**
   * Generate cache key from URL
   */
  generateCacheKey(url) {
    // Remove timestamp and other volatile params for better cache hits
    const urlObj = new URL(url, window.location.origin);
    const params = new URLSearchParams(urlObj.search);

    // Sort parameters for consistent cache keys
    const sortedParams = Array.from(params.entries()).sort();
    const normalizedUrl =
      urlObj.pathname + "?" + new URLSearchParams(sortedParams).toString();

    return btoa(normalizedUrl).replace(/[^a-zA-Z0-9]/g, "");
  }

  /**
   * Get cached data if still valid
   */
  getCachedData(cacheKey) {
    const cached = this.cache.get(cacheKey);
    if (!cached) {
      return null;
    }

    const now = Date.now();
    if (now - cached.timestamp > this.options.cacheTTL) {
      this.cache.delete(cacheKey);
      return null;
    }

    return cached.data;
  }

  /**
   * Store data in cache
   */
  setCachedData(cacheKey, data) {
    this.cache.set(cacheKey, {
      data: data,
      timestamp: Date.now(),
    });

    // Limit cache size to prevent memory issues
    if (this.cache.size > 50) {
      const oldestKey = this.cache.keys().next().value;
      this.cache.delete(oldestKey);
    }
  }

  /**
   * Clear cache (useful when data changes)
   */
  clearCache() {
    this.cache.clear();
    this.pendingRequests.clear();
    console.log("GridSorter: Cache cleared");
  }

  /**
   * Clear cache for specific entity type
   */
  clearEntityCache() {
    const keysToDelete = [];
    for (const key of this.cache.keys()) {
      if (key.includes(this.options.entityType)) {
        keysToDelete.push(key);
      }
    }

    keysToDelete.forEach((key) => this.cache.delete(key));
    console.log(
      `GridSorter: Cleared ${keysToDelete.length} cache entries for ${this.options.entityType}`
    );
  }

  /**
   * Get cache statistics
   */
  getCacheStats() {
    const stats = {
      size: this.cache.size,
      pendingRequests: this.pendingRequests.size,
      entries: [],
    };

    for (const [key, value] of this.cache.entries()) {
      stats.entries.push({
        key: key,
        age: Date.now() - value.timestamp,
        size: JSON.stringify(value.data).length,
      });
    }

    return stats;
  }
}

// Make the class globally available
window.GridSorter = GridSorter;
