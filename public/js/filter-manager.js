class FilterManager {
  constructor(options = {}) {
    this.options = {
      storagePrefix: "default",
      itemSelector: "tbody tr",
      containerSelector: ".products-table-wrapper",
      lowStockThreshold: 25,
      baseUrl: "",
      paginationSelector: ".pagination",
      tableViewSelector: "#table-view",
      gridViewSelector: "#grid-view",
      useFormSubmission: false,
      noResultsSelector: ".no-results-message",
      ...options,
    };

    this.elements = {
      filterToggle: document.getElementById("filter-toggle"),
      filterDropdown: document.getElementById("filter-dropdown"),
      showActive: document.getElementById("show-active"),
      showInactive: document.getElementById("show-inactive"),
      showLowStock: document.getElementById("show-low-stock"),
      applyFilters: document.getElementById("apply-filters"),
      clearFilters: document.getElementById("clear-filters"),
      filterStatus: document.getElementById("filter-status"),
      quickResetFilter: document.getElementById("quick-reset-filter"),
      form: document.getElementById("filter-form"),
      tableView: document.querySelector(this.options.tableViewSelector),
      gridView: document.querySelector(this.options.gridViewSelector),
      noResultsMessage: document.querySelector(this.options.noResultsSelector),
      tableItems: document.querySelectorAll(
        `${this.options.tableViewSelector} ${this.options.itemSelector}`
      ),
      gridItems: document.querySelectorAll(
        `${this.options.gridViewSelector} ${this.options.itemSelector}`
      ),
      pagination: document.querySelector(this.options.paginationSelector),
      rowsPerPage: document.getElementById("rows-per-page"),
      container: document.querySelector(this.options.containerSelector),
    };

    // Settings
    this.selectionMode = false;
    this.isFilterApplied = false;

    // Filter state (get initial state from URL parameters)
    this.filter = {
      showActive: this.getBoolFromUrlParam("show_active", true),
      showInactive: this.getBoolFromUrlParam("show_inactive", true),
      showLowStock: this.getUrlParam("stock_status") === "low",
    };

    // Update checkbox states based on URL params
    this.updateCheckboxes();

    // Save initial filter state to localStorage for sidenav restoration
    this.saveFiltersToLocalStorage();

    // Add click listener for filter toggle
    if (this.elements.filterToggle && this.elements.filterDropdown) {
      this.elements.filterToggle.addEventListener("click", () => {
        this.elements.filterDropdown.classList.toggle("active");
        // Close when clicked outside
        document.addEventListener(
          "click",
          (e) => {
            if (
              !this.elements.filterToggle.contains(e.target) &&
              !this.elements.filterDropdown.contains(e.target)
            ) {
              this.elements.filterDropdown.classList.remove("active");
            }
          },
          { once: true }
        );
      });
    }

    // Apply button handler
    if (this.elements.applyFilters) {
      this.elements.applyFilters.addEventListener("click", () => {
        if (this.options.useFormSubmission) {
          // We're using form submission, so just update the hidden inputs
          // The form will be submitted by the onClick handler added in the page
          this.updateFilterStatus();
          return;
        }

        // Get the current filter state from checkboxes
        this.filter.showActive = this.elements.showActive?.checked ?? true;
        this.filter.showInactive = this.elements.showInactive?.checked ?? true;
        this.filter.showLowStock = this.elements.showLowStock?.checked ?? false;

        // Close dropdown
        this.elements.filterDropdown?.classList.remove("active");

        // Apply filters
        this.applyFilters();
        this.updateFilterStatus();
      });
    }

    // Clear filters handler
    if (this.elements.clearFilters) {
      this.elements.clearFilters.addEventListener("click", () => {
        this.clearFilters();
      });
    }

    // Quick reset filter handler
    if (this.elements.quickResetFilter) {
      this.elements.quickResetFilter.addEventListener("click", () => {
        this.clearFilters();
      });
    }

    // Change event for checkboxes to enable/disable apply button
    const checkboxes = [
      this.elements.showActive,
      this.elements.showInactive,
      this.elements.showLowStock,
    ];
    checkboxes.forEach((checkbox) => {
      if (checkbox) {
        checkbox.addEventListener("change", () => {
          this.enableApplyButton();
        });
      }
    });

    // Set initial filter status based on URL parameters
    this.updateFilterStatus(
      !this.filter.showActive ||
        !this.filter.showInactive ||
        this.filter.showLowStock
    );

    // Enable apply button if filters are changed from the initial state
    this.enableApplyButton();
  }

  // Get a parameter from the URL
  getUrlParam(name, defaultValue = "") {
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get(name) ?? defaultValue;
  }

  // Get a boolean parameter from the URL
  getBoolFromUrlParam(name, defaultValue = false) {
    const param = this.getUrlParam(name);
    if (param === null || param === "") return defaultValue;
    return param === "1" || param.toLowerCase() === "true";
  }

  // Save filter state to localStorage for sidenav restoration
  saveFiltersToLocalStorage() {
    const prefix = this.options.storagePrefix;
    localStorage.setItem(`${prefix}ShowActive`, this.filter.showActive ? "1" : "0");
    localStorage.setItem(`${prefix}ShowInactive`, this.filter.showInactive ? "1" : "0");
    localStorage.setItem(`${prefix}StockStatus`, this.filter.showLowStock ? "low" : "");
  }

  // Update checkboxes based on the filter state
  updateCheckboxes() {
    if (this.elements.showActive) {
      this.elements.showActive.checked = this.filter.showActive;
    }
    if (this.elements.showInactive) {
      this.elements.showInactive.checked = this.filter.showInactive;
    }
    if (this.elements.showLowStock) {
      this.elements.showLowStock.checked = this.filter.showLowStock;
    }
  }

  // Update filter status indicator
  updateFilterStatus(isFiltered = null) {
    if (isFiltered === null) {
      // Determine if filters are applied by checking current filter state
      isFiltered =
        !this.filter.showActive ||
        !this.filter.showInactive ||
        this.filter.showLowStock;
    }

    this.isFilterApplied = isFiltered;

    // Update the filter status indicator
    if (this.elements.filterStatus) {
      this.elements.filterStatus.style.display = isFiltered ? "flex" : "none";
    }

    // Add a data attribute to the main container for CSS targeting
    if (this.elements.container) {
      this.elements.container.dataset.filtered = isFiltered ? "true" : "false";
    }

    // Add a CSS class to the filter toggle for visual indication
    if (this.elements.filterToggle) {
      if (isFiltered) {
        this.elements.filterToggle.classList.add("filtered");
      } else {
        this.elements.filterToggle.classList.remove("filtered");
      }
    }
  }

  // Enable/disable apply button based on whether filters have changed
  enableApplyButton() {
    if (!this.elements.applyFilters) return;

    const activeChanged =
      this.filter.showActive !== (this.elements.showActive?.checked ?? true);
    const inactiveChanged =
      this.filter.showInactive !==
      (this.elements.showInactive?.checked ?? true);
    const lowStockChanged =
      this.filter.showLowStock !==
      (this.elements.showLowStock?.checked ?? false);

    const anyChanged = activeChanged || inactiveChanged || lowStockChanged;

    this.elements.applyFilters.disabled = !anyChanged;
  }

  // Apply filters to the table
  applyFilters() {
    // Grab the current filters from checkboxes
    const showActive = this.elements.showActive?.checked ?? true;
    const showInactive = this.elements.showInactive?.checked ?? true;
    const showLowStock = this.elements.showLowStock?.checked ?? false;

    // Update filter state
    this.filter.showActive = showActive;
    this.filter.showInactive = showInactive;
    this.filter.showLowStock = showLowStock;

    // Save to localStorage so sidenav can restore them
    this.saveFiltersToLocalStorage();

    // Are we using AJAX?
    if (this.options.useFormSubmission) {
      this.fetchFilteredData();
      return;
    }

    // Apply client-side filtering
    this.applyClientSideFilters();
  }

  // Apply client-side filtering
  applyClientSideFilters() {
    // Get all items
    const tableItems = Array.from(
      document.querySelectorAll(
        `${this.options.tableViewSelector} ${this.options.itemSelector}`
      )
    );
    const gridItems = Array.from(
      document.querySelectorAll(
        `${this.options.gridViewSelector} ${this.options.itemSelector}`
      )
    );
    const allItems = [...tableItems, ...gridItems];

    // Track visible count
    let visibleCount = 0;

    // Apply filters to each item
    allItems.forEach((item) => {
      let visible = true;

      // Check active/inactive filter
      if (item.classList.contains("inactive")) {
        visible = this.filter.showInactive;
      } else {
        visible = this.filter.showActive;
      }

      // Check low stock filter
      if (visible && this.filter.showLowStock) {
        // Find stock information
        const stockBadge = item.querySelector(".stock-badge");
        if (stockBadge && stockBadge.classList.contains("low-stock")) {
          // Item is low stock, so keep it visible
        } else {
          // Item is not low stock, hide it
          visible = false;
        }
      }

      // Update item visibility
      item.style.display = visible ? "" : "none";

      // Count visible items
      if (visible) visibleCount++;
    });

    // Check if we need to show "no results" message
    this.updateNoResultsMessage(visibleCount === 0);

    // Disable apply button after applying
    if (this.elements.applyFilters) {
      this.elements.applyFilters.disabled = true;
    }
  }

  // Update the no results message visibility
  updateNoResultsMessage(showNoResults) {
    // Get current view preference
    const currentView =
      localStorage.getItem(`${this.options.storagePrefix}PreferredView`) ||
      "table";

    // Check if search-no-results is visible
    const searchNoResults = document.querySelector(
      ".search-no-results-message"
    );
    const isSearchNoResults =
      searchNoResults &&
      window.getComputedStyle(searchNoResults).display !== "none";

    // Update the normal no-results message only if it's not a search no results situation
    if (!isSearchNoResults && this.elements.noResultsMessage) {
      this.elements.noResultsMessage.style.display = showNoResults
        ? "block"
        : "none";
    }

    // Update view containers
    if (this.elements.tableView) {
      this.elements.tableView.style.display =
        !showNoResults && currentView === "table" ? "block" : "none";
    }

    if (this.elements.gridView) {
      this.elements.gridView.style.display =
        !showNoResults && currentView === "grid" ? "grid" : "none";
    }

    // Update pagination status
    if (this.elements.pagination && this.elements.rowsPerPage) {
      const showPagination = !this.selectionMode && !showNoResults;
      this.elements.pagination.style.display = showPagination ? "" : "none";
      this.elements.rowsPerPage.style.display = showPagination ? "" : "none";
    }
  }

  // Clear filters and reset
  clearFilters() {
    // Reset checkboxes
    if (this.elements.showActive) this.elements.showActive.checked = true;
    if (this.elements.showInactive) this.elements.showInactive.checked = true;
    if (this.elements.showLowStock) this.elements.showLowStock.checked = false;

    // Reset filter state
    this.filter.showActive = true;
    this.filter.showInactive = true;
    this.filter.showLowStock = false;

    // Save to localStorage so sidenav can restore them
    this.saveFiltersToLocalStorage();

    // Close dropdown if open
    if (this.elements.filterDropdown) {
      this.elements.filterDropdown.classList.remove("active");
    }

    // Are we using AJAX?
    if (this.options.useFormSubmission) {
      // Update hidden inputs
      const form = this.elements.form;
      if (form) {
        const activeInput = form.querySelector("#show_active_input");
        const inactiveInput = form.querySelector("#show_inactive_input");
        const stockStatusInput = form.querySelector("#stock_status_input");

        if (activeInput) activeInput.value = "1";
        if (inactiveInput) inactiveInput.value = "1";
        if (stockStatusInput) stockStatusInput.value = "";

        // Submit the form
        form.submit();
      }
      return;
    }

    // Apply client-side filtering
    this.applyClientSideFilters();

    // Update filter status indicator
    this.updateFilterStatus(false);

    // Disable apply button
    if (this.elements.applyFilters) {
      this.elements.applyFilters.disabled = true;
    }
  }

  // Helper for server-side filtering
  fetchFilteredData() {
    if (!this.elements.form) {
      console.error("No filter form found");
      return;
    }

    // Update hidden inputs
    const form = this.elements.form;
    const activeInput = form.querySelector("#show_active_input");
    const inactiveInput = form.querySelector("#show_inactive_input");
    const stockStatusInput = form.querySelector("#stock_status_input");

    if (activeInput)
      activeInput.value = this.elements.showActive?.checked ? "1" : "0";
    if (inactiveInput)
      inactiveInput.value = this.elements.showInactive?.checked ? "1" : "0";
    if (stockStatusInput && this.elements.showLowStock) {
      stockStatusInput.value = this.elements.showLowStock.checked ? "low" : "";
    }

    // Submit the form to reload with filters
    form.submit();
  }

  // Bind event listeners to pagination links
  bindPaginationEvents() {
    const paginationLinks = document.querySelectorAll(
      `${this.options.paginationSelector} a`
    );

    paginationLinks.forEach((link) => {
      link.addEventListener("click", (e) => {
        if (this.selectionMode) {
          // Prevent pagination in selection mode
          e.preventDefault();
          return;
        }

        // Standard link behavior - no need to prevent default
      });
    });
  }

  // Set selection mode
  setSelectionMode(isSelectionMode, skipBindEvents = false) {
    this.selectionMode = isSelectionMode;

    // Hide pagination in selection mode
    if (this.elements.pagination && this.elements.rowsPerPage) {
      this.elements.pagination.style.display = isSelectionMode ? "none" : "";
      this.elements.rowsPerPage.style.display = isSelectionMode ? "none" : "";
    }

    // If necessary, rebind events (e.g. after AJAX updates)
    if (!skipBindEvents) {
      this.bindPaginationEvents();
    }
  }

  // For AJAX response handling - update the UI with filtered data
  updateUIWithFilteredData(data) {
    // Update table body
    const tableBody = document.querySelector(
      `${this.options.tableViewSelector} tbody`
    );
    const gridContainer = document.querySelector(this.options.gridViewSelector);

    if (!tableBody || !gridContainer) {
      console.error("Could not find table body or grid container");
      return;
    }

    // Clear existing content
    tableBody.innerHTML = "";
    gridContainer.innerHTML = "";

    // Get current view preference for later
    const currentView =
      localStorage.getItem(`${this.options.storagePrefix}PreferredView`) ||
      "table";

    // Check if we have items
    if (!data.products || data.products.length === 0) {
      // Show "no results" message
      if (this.elements.noResultsMessage) {
        this.elements.noResultsMessage.style.display = "block";
      }

      // Hide both views
      if (this.elements.tableView) {
        this.elements.tableView.style.display = "none";
      }
      if (this.elements.gridView) {
        this.elements.gridView.style.display = "none";
      }

      // Hide pagination
      if (this.elements.pagination && this.elements.rowsPerPage) {
        this.elements.pagination.style.display = "none";
        this.elements.rowsPerPage.style.display = "none";
      }

      // Add empty results message if needed
      return;
    }

    // We have items - hide no results message
    if (this.elements.noResultsMessage) {
      this.elements.noResultsMessage.style.display = "none";
    }

    // Show the appropriate view based on current preference
    // Use window.toggleViewRespectingResults function if available (improved function)
    if (typeof window.toggleViewRespectingResults === "function") {
      window.toggleViewRespectingResults(currentView);
    } else {
      // Fallback to direct manipulation
      if (this.elements.tableView) {
        this.elements.tableView.style.display =
          currentView === "table" ? "block" : "none";
      }
      if (this.elements.gridView) {
        this.elements.gridView.style.display =
          currentView === "grid" ? "grid" : "none";
      }
    }

    // Create the markup for items based on data.html if available, otherwise use raw data
    if (data.tableHtml && data.gridHtml) {
      tableBody.innerHTML = data.tableHtml;
      gridContainer.innerHTML = data.gridHtml;
    } else {
      // Add products to the table and grid views
      data.products.forEach((product) => {
        tableBody.appendChild(this.createTableRow(product));
        gridContainer.appendChild(this.createGridCard(product));
      });
    }

    // Update pagination if available
    if (data.pagination && this.elements.pagination) {
      this.elements.pagination.innerHTML = data.pagination;
      this.bindPaginationEvents();
    }

    // Rebind any event handlers after updating the DOM
    if (window.selectionManager) {
      window.selectionManager.bindEvents();
    }
  }

  // Helper to create a table row from product data
  createTableRow(product) {
    const tr = document.createElement("tr");
    tr.dataset.productId = product.id;
    if (product.status === "inactive") {
      tr.classList.add("inactive");
    }

    // Create HTML for the table row
    tr.innerHTML = `
      <td class="product-image">
        <div class="selection-indicator">
          <i class="fas fa-check"></i>
        </div>
        <img src="${product.image || "https://placehold.co/300x300"}" alt="${
      product.name
    }">
      </td>
      <td>${product.name}${product.woo_synced ? `<img src="${this.options.baseUrl}/images/WooCommerce_logo.svg.png" alt="WooCommerce" class="woo-logo-badge" title="Synced with WooCommerce">` : ''}</td>
      <td>${product.category_name}</td>
      <td><span class="sku">${product.sku}</span></td>
      <td>${product.supplier_name || "No Supplier"}</td>
      <td class="price">${
        window.CurrencyFormatter
          ? window.CurrencyFormatter.format(product.price)
          : "$" + parseFloat(product.price).toFixed(2)
      }</td>
      <td class="stock-cell">
        <span class="stock-badge ${
          product.stock <= this.options.lowStockThreshold
            ? "low-stock"
            : product.stock <= this.options.lowStockThreshold * 2
            ? "medium-stock"
            : ""
        }">
          <i class="fas fa-box"></i> ${product.stock || 0}
          ${
            product.stock <= this.options.lowStockThreshold
              ? '<span class="reorder-warning">Low Stock</span>'
              : product.stock <= this.options.lowStockThreshold * 2
              ? '<span class="medium-warning">Medium Stock</span>'
              : '<span class="instock-warning">In Stock</span>'
          }
        </span>
      </td>
      <td>
        <span class="status-badge ${product.status}">
          ${product.status.charAt(0).toUpperCase() + product.status.slice(1)}
        </span>
      </td>
      <td>
        <a href="${this.options.baseUrl}/products/edit/${
      product.id
    }" class="btn btn-small">
          <i class="fas fa-edit"></i> Edit
        </a>
      </td>
    `;

    return tr;
  }

  // Helper to create a grid card from product data
  createGridCard(product) {
    const card = document.createElement("div");
    card.className = "product-card";
    card.dataset.productId = product.id;
    if (product.status === "inactive") {
      card.classList.add("inactive");
    }

    // Create HTML for the card
    card.innerHTML = `
      <div class="selection-indicator">
        <i class="fas fa-check"></i>
      </div>
      ${product.woo_synced ? `<div class="product-woo-logo" title="Synced with WooCommerce">
        <img src="${this.options.baseUrl}/images/WooCommerce_logo.svg.png" alt="WooCommerce">
      </div>` : ''}
      <div class="product-image">
        <img src="${product.image || "https://placehold.co/300x300"}" alt="${
      product.name
    }">
      </div>
      <div class="product-info">
        <span class="product-category">${product.category_name}</span>
        <h3>${product.name}</h3>
        <div class="product-meta">
          <span class="sku">SKU: ${product.sku}</span>
          <span class="price">${
            window.CurrencyFormatter
              ? window.CurrencyFormatter.format(product.price)
              : "$" + parseFloat(product.price).toFixed(2)
          }</span>
        </div>
        <p>${product.description || ""}</p>
        <div class="inventory-status">
          <div class="stock-bar">
            <div class="stock-level" data-stock="${product.stock}"></div>
          </div>
          <div class="stock-info">
            <span class="stock-count">${product.stock} in stock</span>
            <span class="stock-status-text"></span>
          </div>
        </div>
        <a href="${this.options.baseUrl}/products/edit/${
      product.id
    }" class="btn btn-small">
          <i class="fas fa-edit"></i> Edit Product
        </a>
      </div>
    `;

    return card;
  }
}
