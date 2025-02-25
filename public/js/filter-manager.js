class FilterManager {
  constructor(options = {}) {
    this.options = {
      storagePrefix: "items",
      itemSelector: ".product-card, .category-card, .supplier-card, tbody tr",
      onFilterChange: null,
      customFilters: null,
      ...options,
    };

    // Default filter elements
    const activeId = this.options.customFilters?.showActive || "show-active";
    const inactiveId =
      this.options.customFilters?.showInactive || "show-inactive";

    this.elements = {
      filterToggle: document.getElementById("filter-toggle"),
      filterDropdown: document.getElementById("filter-dropdown"),
      showActive: document.getElementById(activeId),
      showInactive: document.getElementById(inactiveId),
      clearFilters: document.getElementById("clear-filters"),
      rowsPerPageSelect: document.getElementById("rows-per-page"),
    };

    // Update state keys to be more generic
    this.state = {
      showActive: true,
      showInactive: true,
    };

    this.init();
    this.bindEvents();
    this.handlePaginationClick = this.handlePaginationClick.bind(this);
  }

  init() {
    // Check URL parameters first
    const urlParams = new URLSearchParams(window.location.search);
    const showActive = urlParams.get("show_active");
    const showInactive = urlParams.get("show_inactive");

    if (showActive !== null || showInactive !== null) {
      // Use URL parameters if present
      this.state.showActive = showActive !== "0";
      this.state.showInactive = showInactive !== "0";
      this.elements.showActive.checked = this.state.showActive;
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
        this.elements.showActive.checked = this.state.showActive;
        this.elements.showInactive.checked = this.state.showInactive;
      } else {
        // Default state - show everything
        this.state = {
          showActive: true,
          showInactive: true,
        };
        this.elements.showActive.checked = true;
        this.elements.showInactive.checked = true;
      }
    }

    // Apply initial filters
    this.applyFilters();
  }

  bindEvents() {
    // Toggle dropdown
    this.elements.filterToggle.addEventListener("click", () => {
      this.elements.filterDropdown.classList.toggle("active");
    });

    // Close dropdown when clicking outside
    document.addEventListener("click", (e) => {
      if (!e.target.closest(".filter-dropdown-wrapper")) {
        this.elements.filterDropdown.classList.remove("active");
      }
    });

    // Handle checkbox changes
    this.elements.showActive.addEventListener("change", () =>
      this.handleFilterChange()
    );
    this.elements.showInactive.addEventListener("change", () =>
      this.handleFilterChange()
    );

    // Clear filters
    this.elements.clearFilters.addEventListener("click", () =>
      this.clearFilters()
    );
  }

  handleFilterChange() {
    this.state.showActive = this.elements.showActive.checked;
    this.state.showInactive = this.elements.showInactive.checked;

    // Save state to localStorage
    localStorage.setItem(
      `${this.options.storagePrefix}FilterState`,
      JSON.stringify(this.state)
    );

    // Build filter URL
    const url = new URL(window.location.href);

    // Use different parameter names for stock movements
    if (this.options.storagePrefix === "stockMovements") {
      url.searchParams.set("show_in", this.state.showActive ? "1" : "0");
      url.searchParams.set("show_out", this.state.showInactive ? "1" : "0");
    } else {
      url.searchParams.set("show_active", this.state.showActive ? "1" : "0");
      url.searchParams.set(
        "show_inactive",
        this.state.showInactive ? "1" : "0"
      );
    }

    url.searchParams.set("page", "1"); // Reset to first page when filtering

    // Update the browser history without reloading
    history.pushState({}, "", `${url.pathname}?${url.searchParams.toString()}`);

    // Construct the filter endpoint URL
    const filterEndpoint = `${url.pathname}/filter`;

    // Fetch filtered results
    fetch(`${filterEndpoint}?${url.searchParams.toString()}`)
      .then((response) => {
        if (!response.ok) {
          throw new Error(`HTTP error! Status: ${response.status}`);
        }
        return response.json();
      })
      .then((data) => {
        if (data.success) {
          // Determine which view update function to call based on storagePrefix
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
        console.error("Filter error:", error);
      });
  }

  clearFilters() {
    this.elements.showActive.checked = true;
    this.elements.showInactive.checked = true;

    // Update state
    this.state.showActive = true;
    this.state.showInactive = true;

    // Clear stored state from localStorage
    localStorage.removeItem(`${this.options.storagePrefix}FilterState`);

    // Apply filters
    this.handleFilterChange();
  }

  applyFilters() {
    const items = document.querySelectorAll(this.options.itemSelector);

    // Apply filters
    items.forEach((item) => {
      const isInactive = item.classList.contains("inactive");
      const shouldShow =
        (isInactive && this.state.showInactive) ||
        (!isInactive && this.state.showActive);

      item.style.display = shouldShow ? "" : "none";
    });

    if (this.options.onFilterChange) {
      this.options.onFilterChange(this.state);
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
    const paginationLinks = document.querySelectorAll("[data-pagination]");

    // If there are no pagination links or they're all on one page,
    // hide the pagination container
    if (paginationLinks.length <= 1) {
      const paginationContainer = document.querySelector(".pagination");
      if (paginationContainer) {
        paginationContainer.style.display = "none";
      }
      return;
    } else {
      // Show the pagination container if it was hidden
      const paginationContainer = document.querySelector(".pagination");
      if (paginationContainer) {
        paginationContainer.style.display = "";
      }
    }

    paginationLinks.forEach((link) => {
      // Remove any existing click listeners first
      link.removeEventListener("click", this._handlePaginationClickEvent);

      // Create a bound handler function
      this._handlePaginationClickEvent = (e) => {
        e.preventDefault();
        this.handlePaginationClick(link.href);
      };

      // Add the new event listener
      link.addEventListener("click", this._handlePaginationClickEvent);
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
