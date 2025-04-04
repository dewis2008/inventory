class AjaxSearchHandler {
  constructor(options = {}) {
    this.options = {
      searchInputSelector: "#searchProducts",
      searchEndpoint: "/inventory/public/products/search-ajax",
      minLength: 2,
      debounceTime: 350,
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
      console.log("Input event detected:", query);

      // Don't search if less than min characters unless clearing
      if (query.length > 0 && query.length < this.options.minLength) return;

      // Don't search if query hasn't changed
      if (query === this.lastQuery) return;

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
      form.addEventListener("submit", (e) => {
        e.preventDefault();
        console.log("Form submit event detected");
        this.performSearch(this.searchInput.value.trim(), true);
      });
    }
  }

  performSearch(query, isFormSubmission = false, page = 1, extraParams = {}) {
    // If already searching, don't start another search
    if (this.searchInProgress) {
      console.log("Search already in progress, ignoring request");
      return;
    }

    console.log(
      `Performing search for: "${query}" on endpoint: ${this.options.searchEndpoint}, page: ${page}`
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

    // Add any extra parameters passed
    if (extraParams && typeof extraParams === "object") {
      Object.keys(extraParams).forEach((key) => {
        if (extraParams[key] !== undefined && extraParams[key] !== null) {
          url.searchParams.set(key, extraParams[key]);
        }
      });
    }

    // Make AJAX request with proper error handling
    fetch(url.toString())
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
