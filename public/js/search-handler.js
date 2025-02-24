class SearchHandler {
  constructor(config) {
    this.config = {
      formId: "searchForm",
      inputId: "searchInput",
      searchEndpoint: "",
      baseUrl: "/inventory/public",
      updateCallback: null,
      debounceTime: 500,
      ...config,
    };

    this.debounceTimer = null;
    this.init();
  }

  init() {
    const form = document.getElementById(this.config.formId);
    const input = document.getElementById(this.config.inputId);
    const rowsPerPage = document.getElementById("rows-per-page");

    if (!form || !input) {
      console.error("Search form or input not found");
      return;
    }

    // Prevent form submission
    form.addEventListener("submit", (e) => {
      e.preventDefault();
    });

    // Handle rows per page change
    if (rowsPerPage) {
      rowsPerPage.addEventListener("change", () => {
        const searchTerm = input.value.trim();
        this.performSearch(searchTerm, 1, rowsPerPage.value);
      });
    }

    // Handle input with debounce
    input.addEventListener("input", (e) => {
      e.preventDefault();
      clearTimeout(this.debounceTimer);
      this.debounceTimer = setTimeout(() => {
        const searchTerm = e.target.value.trim();
        const perPage = rowsPerPage ? rowsPerPage.value : 16;
        this.performSearch(searchTerm, 1, perPage);
      }, this.config.debounceTime);
    });

    // Add pagination click handler
    document.addEventListener("click", (e) => {
      if (e.target.matches(".pagination a")) {
        e.preventDefault();
        const url = new URL(e.target.href);
        const page = url.searchParams.get("page") || 1;
        const perPage =
          url.searchParams.get("per_page") || rowsPerPage?.value || 16;
        const searchTerm = input.value.trim();
        this.performSearch(searchTerm, page, perPage);
      }
    });

    // Prevent Enter key from submitting
    input.addEventListener("keypress", (e) => {
      if (e.key === "Enter") {
        e.preventDefault();
      }
    });
  }

  async performSearch(query, page = 1) {
    const rowsPerPage = document.getElementById("rows-per-page")?.value || 16;
    const url = `${this.config.searchEndpoint}?q=${encodeURIComponent(
      query
    )}&page=${page}&per_page=${rowsPerPage}`;

    try {
      const response = await fetch(url);
      if (!response.ok) throw new Error("Search failed");
      const data = await response.json();

      if (data.success) {
        this.config.updateCallback(data);

        // Update URL without page reload
        const newUrl = new URL(window.location.href);
        newUrl.searchParams.set("page", page);
        newUrl.searchParams.set("per_page", rowsPerPage);
        if (query) {
          newUrl.searchParams.set("search", query);
        } else {
          newUrl.searchParams.delete("search");
        }
        window.history.pushState({}, "", newUrl);
      }
    } catch (error) {
      console.error("Search error:", error);
    }
  }

  static escapeHtml(str) {
    const div = document.createElement("div");
    div.textContent = str;
    return div.innerHTML;
  }
}
