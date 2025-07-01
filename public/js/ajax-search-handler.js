class AjaxSearchHandler {
  constructor(options = {}) {
    this.options = {
      searchInputSelector: "#searchProducts",
      searchEndpoint: "/inventory/public/products/search-ajax",
      minLength: 1,
      debounceTime: 300,
      onResultsReceived: null,
      storagePrefix: "default",
      paginationSelector: ".pagination",
      ...options,
    };

    this.searchInput = document.querySelector(this.options.searchInputSelector);
    if (!this.searchInput) {
      console.error(
        "Search input element not found:",
        this.options.searchInputSelector
      );
      console.log(
        "Available elements with search in id:",
        Array.from(document.querySelectorAll('[id*="search"]')).map(
          (el) => el.id
        )
      );
      return;
    }

    this.paginationContainer = document.querySelector(
      this.options.paginationSelector
    );

    this.lastQuery = "";
    this.debounceTimer = null;
    this.searchInProgress = false;

    console.log(
      "AjaxSearchHandler initialized for",
      this.options.searchInputSelector
    );

    this.init();
  }

  init() {
    this.bindEvents();

    // Listen for GridSorter completion events to sync with sorting
    document.addEventListener("gridSortComplete", (e) => {
      const data = e.detail.data;
      const entityType = e.detail.entityType;

      // Check if this search handler matches the entity type being sorted
      const searchInputId = this.options.searchInputSelector.replace("#", "");
      const expectedEntityTypes = {
        searchProducts: "products",
        searchCategories: "categories",
        searchSuppliers: "suppliers",
      };

      if (expectedEntityTypes[searchInputId] === entityType) {
        // Update pagination display and rebind events
        this.updatePaginationDisplay(data);
        this.bindPaginationEvents();

        // Update browser history with current search and sort params
        const currentQuery = this.searchInput.value.trim();
        if (currentQuery) {
          this.updateBrowserHistory(currentQuery, 1, {});
        }
      }
    });

    // Get URL parameters
    const urlParams = new URLSearchParams(window.location.search);

    // Check for stock_status parameter in URL and update form
    const stockStatus = urlParams.get("stock_status");
    if (stockStatus) {
      // Update hidden stock_status input if it exists
      let stockStatusInput = document.getElementById("stock_status_input");
      const filterForm = document.getElementById("filter-form");

      if (!stockStatusInput && filterForm) {
        stockStatusInput = document.createElement("input");
        stockStatusInput.type = "hidden";
        stockStatusInput.id = "stock_status_input";
        stockStatusInput.name = "stock_status";
        filterForm.appendChild(stockStatusInput);
      }

      if (stockStatusInput) {
        stockStatusInput.value = stockStatus;

        // Also update the checkbox if it exists
        const showLowStockCheckbox = document.getElementById("show-low-stock");
        if (showLowStockCheckbox && stockStatus === "low") {
          showLowStockCheckbox.checked = true;
        }
      }
    }

    // Check for sort parameters in URL and set form inputs
    const sortColumn = urlParams.get("sort_column");
    const sortDirection = urlParams.get("sort_direction");

    if (sortColumn && sortDirection) {
      // Update hidden sort inputs if they exist
      let sortColumnInput = document.getElementById("sort_column_input");
      let sortDirectionInput = document.getElementById("sort_direction_input");
      const filterForm = document.getElementById("filter-form");

      if (!sortColumnInput && filterForm) {
        sortColumnInput = document.createElement("input");
        sortColumnInput.type = "hidden";
        sortColumnInput.id = "sort_column_input";
        sortColumnInput.name = "sort_column";
        filterForm.appendChild(sortColumnInput);
      }

      if (!sortDirectionInput && filterForm) {
        sortDirectionInput = document.createElement("input");
        sortDirectionInput.type = "hidden";
        sortDirectionInput.id = "sort_direction_input";
        sortDirectionInput.name = "sort_direction";
        filterForm.appendChild(sortDirectionInput);
      }

      if (sortColumnInput && sortDirectionInput) {
        sortColumnInput.value = sortColumn;
        sortDirectionInput.value = sortDirection;

        // Also update the sort dropdown if it exists
        const sortValue = `${sortColumn}-${sortDirection}`;
        const gridSortSelect = document.getElementById("grid-sort-select");
        const tableSortSelect = document.getElementById("sort-select");

        if (gridSortSelect) gridSortSelect.value = sortValue;
        if (tableSortSelect) tableSortSelect.value = sortValue;
      }
    }

    // If there's already a search term, apply it immediately
    if (this.searchInput.value.trim() !== "") {
      this.lastQuery = this.searchInput.value.trim();
      console.log("Initial search term found:", this.lastQuery);
      this.performSearch(this.lastQuery);
    }
  }

  bindEvents() {
    console.log("Binding input event to:", this.options.searchInputSelector);

    this.searchInput.addEventListener("input", (e) => {
      const query = e.target.value.trim();
      console.log("Input event detected:", query, "length:", query.length);

      // Don't search if less than min characters unless clearing
      if (query.length > 0 && query.length < this.options.minLength) {
        console.log("Query too short, skipping search");
        return;
      }

      // Don't search if query hasn't changed
      if (query === this.lastQuery) {
        console.log("Query unchanged, skipping search");
        return;
      }

      // Store the query
      this.lastQuery = query;

      // Clear previous timer
      if (this.debounceTimer) {
        clearTimeout(this.debounceTimer);
      }

      // Set new timer
      this.debounceTimer = setTimeout(() => {
        console.log("Debounce timer triggered, performing search for:", query);
        this.performSearch(query);
      }, this.options.debounceTime);
    });

    // Handle form submission
    const form = this.searchInput.closest("form");
    if (form) {
      console.log("Found form, adding submit event listener:", form);
      form.addEventListener("submit", (e) => {
        e.preventDefault();
        console.log("Form submit event detected, preventing default");
        this.performSearch(this.searchInput.value.trim(), true);
      });
    } else {
      console.log("No form found for search input");
    }
  }

  performSearch(query, isFormSubmission = false, page = 1, extraParams = {}) {
    // If already searching, don't start another search
    if (this.searchInProgress) {
      console.log("Search already in progress, ignoring request");
      return;
    }

    console.log(
      `Performing search for: "${query}" on endpoint: ${this.options.searchEndpoint}, page: ${page}, isFormSubmission: ${isFormSubmission}`
    );

    this.searchInProgress = true;
    this.showLoadingIndicator();

    // Build search URL
    const url = new URL(this.options.searchEndpoint, window.location.origin);
    url.searchParams.set("q", query);
    url.searchParams.set("page", page);

    // Get per page value
    let perPage = 16; // Default
    const perPageSelect = document.getElementById("rows-per-page");
    const perPageInput = document.getElementById("per_page_input");
    const urlParams = new URLSearchParams(window.location.search);

    if (perPageSelect) {
      perPage = perPageSelect.value;
    } else if (perPageInput) {
      perPage = perPageInput.value;
    } else if (urlParams.has("per_page")) {
      perPage = urlParams.get("per_page");
    }

    url.searchParams.set("per_page", perPage);

    // Add filter parameters if they exist
    if (document.getElementById("show_active_input")) {
      url.searchParams.set(
        "show_active",
        document.getElementById("show_active_input").value
      );
    }

    if (document.getElementById("show_inactive_input")) {
      url.searchParams.set(
        "show_inactive",
        document.getElementById("show_inactive_input").value
      );
    }

    // Add stock_status parameter if it exists
    const stockStatusInput = document.getElementById("stock_status_input");
    if (stockStatusInput && stockStatusInput.value) {
      url.searchParams.set("stock_status", stockStatusInput.value);
    } else {
      // Check if stock_status is in the URL
      const stockStatus = urlParams.get("stock_status");
      if (stockStatus) {
        url.searchParams.set("stock_status", stockStatus);
      }
    }

    // Add sort parameters if they exist
    const sortColumnInput = document.getElementById("sort_column_input");
    const sortDirectionInput = document.getElementById("sort_direction_input");

    if (sortColumnInput && sortDirectionInput) {
      url.searchParams.set("sort_column", sortColumnInput.value);
      url.searchParams.set("sort_direction", sortDirectionInput.value);
    } else {
      // Check if sort params are in the URL
      const sortColumn = urlParams.get("sort_column");
      const sortDirection = urlParams.get("sort_direction");

      if (sortColumn && sortDirection) {
        url.searchParams.set("sort_column", sortColumn);
        url.searchParams.set("sort_direction", sortDirection);
      }
    }

    // Add any extra parameters passed
    if (extraParams && typeof extraParams === "object") {
      Object.keys(extraParams).forEach((key) => {
        if (extraParams[key] !== undefined && extraParams[key] !== null) {
          url.searchParams.set(key, extraParams[key]);
        }
      });
    }

    // Make AJAX request with proper error handling
    fetch(url.toString(), {
      headers: {
        "Cache-Control": "no-cache, no-store, must-revalidate",
        Pragma: "no-cache",
        Expires: "0",
      },
    })
      .then((response) => {
        if (!response.ok) {
          return response.text().then((text) => {
            try {
              const errorData = JSON.parse(text);
              throw new Error(
                errorData.message || `Server error: ${response.status}`
              );
            } catch (e) {
              throw new Error(`Server error: ${response.status}`);
            }
          });
        }
        return response.json();
      })
      .then((data) => {
        this.hideLoadingIndicator();

        if (data.success) {
          console.log("Search results received:", data);

          // Show success notification if present
          if (data.message) {
            Swal.fire({
              icon: "success",
              title: "Success",
              text: data.message,
              timer: 5000,
              timerProgressBar: true,
              showConfirmButton: true,
              allowOutsideClick: true,
            });
          }

          this.updateBrowserHistory(query, page, extraParams);
          this.updatePaginationDisplay(data);

          if (typeof this.options.onResultsReceived === "function") {
            data.urlParams = new URLSearchParams(window.location.search);
            this.options.onResultsReceived(data);
          }

          this.bindPaginationEvents();
        } else {
          console.error("Search returned an error:", data.message);
          Swal.fire({
            icon: "error",
            title: "Error",
            text: data.message || "An error occurred while searching",
            showConfirmButton: true,
          });
        }
      })
      .catch((error) => {
        this.hideLoadingIndicator();
        console.error("Search error:", error.message);
        Swal.fire({
          icon: "error",
          title: "Error",
          text: error.message,
          showConfirmButton: true,
        });
      })
      .finally(() => {
        this.searchInProgress = false;
      });
  }

  updatePaginationDisplay(data) {
    const paginationContainer = document.querySelector(
      this.options.paginationSelector
    );
    if (!paginationContainer) return;

    // Get per page value
    let perPage = 16; // Default
    const perPageSelect = document.getElementById("rows-per-page");
    if (perPageSelect) {
      perPage = parseInt(perPageSelect.value, 10);
    }

    // Check total items
    const totalItems = data.total || 0;

    // If total items is less than or equal to per_page, or no pagination data,
    // show "All items shown" instead of pagination controls
    if (totalItems <= perPage || !data.pagination) {
      paginationContainer.innerHTML =
        '<span class="pagination-info">All items shown</span>';
    } else {
      // Otherwise use the provided pagination HTML
      paginationContainer.innerHTML = data.pagination;
    }
  }

  bindPaginationEvents() {
    // Find all pagination links in the container
    const paginationLinks = document.querySelectorAll(
      `${this.options.paginationSelector} a`
    );

    console.log("Found pagination links:", paginationLinks.length);

    paginationLinks.forEach((link) => {
      // Remove existing event listeners by cloning and replacing
      const newLink = link.cloneNode(true);
      if (link.parentNode) {
        link.parentNode.replaceChild(newLink, link);

        // Add new event listener
        newLink.addEventListener("click", (e) => {
          e.preventDefault();

          // Extract page number from the URL
          const pageMatch = newLink.href.match(/[?&]page=(\d+)/);
          const page = pageMatch ? pageMatch[1] : "1";

          console.log("Pagination link clicked. Going to page:", page);

          // Perform search with the current query and new page number
          this.performSearch(this.lastQuery, false, page);
        });
      }
    });
  }

  showLoadingIndicator() {
    // Add loading class to search input
    this.searchInput.classList.add("loading");

    // Find or create loader
    let loader = document.querySelector(".search-loader");
    if (!loader) {
      loader = document.createElement("div");
      loader.className = "search-loader";
      loader.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
      this.searchInput.parentNode.appendChild(loader);
    }
    loader.style.display = "block";
  }

  hideLoadingIndicator() {
    // Remove loading class
    this.searchInput.classList.remove("loading");

    // Hide loader
    const loader = document.querySelector(".search-loader");
    if (loader) {
      loader.style.display = "none";
    }
  }

  updateBrowserHistory(query, page = 1, extraParams = {}) {
    // Update URL without refreshing the page
    if (window.history && window.history.pushState) {
      const url = new URL(window.location.href);

      if (query) {
        url.searchParams.set("q", query);
      } else {
        url.searchParams.delete("q");
      }

      url.searchParams.set("page", page);

      // Preserve stock_status parameter if it exists
      const stockStatusInput = document.getElementById("stock_status_input");
      if (stockStatusInput && stockStatusInput.value) {
        url.searchParams.set("stock_status", stockStatusInput.value);
      } else {
        // Preserve existing stock_status from the URL
        const currentUrlParams = new URLSearchParams(window.location.search);
        const stockStatus = currentUrlParams.get("stock_status");

        if (stockStatus) {
          url.searchParams.set("stock_status", stockStatus);
        } else {
          // If no stock status is set, remove it from the URL
          url.searchParams.delete("stock_status");
        }
      }

      // Preserve sort parameters if they exist
      const sortColumnInput = document.getElementById("sort_column_input");
      const sortDirectionInput = document.getElementById(
        "sort_direction_input"
      );

      if (
        sortColumnInput &&
        sortDirectionInput &&
        sortColumnInput.value &&
        sortDirectionInput.value
      ) {
        url.searchParams.set("sort_column", sortColumnInput.value);
        url.searchParams.set("sort_direction", sortDirectionInput.value);
      } else {
        // Preserve existing sort params from the URL
        const currentUrlParams = new URLSearchParams(window.location.search);
        const sortColumn = currentUrlParams.get("sort_column");
        const sortDirection = currentUrlParams.get("sort_direction");

        if (sortColumn && sortDirection) {
          url.searchParams.set("sort_column", sortColumn);
          url.searchParams.set("sort_direction", sortDirection);
        }
      }

      // Add any extra parameters to the URL
      if (extraParams && typeof extraParams === "object") {
        Object.keys(extraParams).forEach((key) => {
          if (extraParams[key] !== undefined && extraParams[key] !== null) {
            url.searchParams.set(key, extraParams[key]);
          }
        });
      }

      window.history.pushState(
        { query, page, extraParams },
        "",
        url.toString()
      );
    }
  }
}
