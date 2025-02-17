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

    if (!form || !input) {
      console.error("Search form or input not found");
      return;
    }

    // Prevent form submission
    form.addEventListener("submit", (e) => {
      e.preventDefault();
    });

    // Handle input with debounce
    input.addEventListener("input", (e) => {
      e.preventDefault();
      clearTimeout(this.debounceTimer);
      this.debounceTimer = setTimeout(() => {
        const searchTerm = e.target.value.trim();
        this.performSearch(searchTerm);
      }, this.config.debounceTime);
    });

    // Add pagination click handler
    document.addEventListener("click", (e) => {
      if (e.target.matches(".pagination a")) {
        e.preventDefault();
        const page = new URL(e.target.href).searchParams.get("page") || 1;
        const searchTerm = input.value.trim();
        this.performSearch(searchTerm, page);
      }
    });

    // Prevent Enter key from submitting
    input.addEventListener("keypress", (e) => {
      if (e.key === "Enter") {
        e.preventDefault();
      }
    });
  }

  async performSearch(searchTerm, page = 1) {
    try {
      const response = await fetch(
        `${this.config.baseUrl}/${
          this.config.searchEndpoint
        }?q=${encodeURIComponent(searchTerm)}&page=${page}`
      );

      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }

      const data = await response.json();

      if (data.success && this.config.updateCallback) {
        this.config.updateCallback(data);
        // Update URL with search params
        const url = new URL(window.location.href);
        url.searchParams.set("search", searchTerm);
        url.searchParams.set("page", page);
        window.history.pushState({}, "", url);
      } else {
        console.error("Search failed:", data.message);
      }
    } catch (error) {
      console.error("Error performing search:", error);
    }
  }

  static escapeHtml(str) {
    const div = document.createElement("div");
    div.textContent = str;
    return div.innerHTML;
  }
}
