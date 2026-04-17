class RowsPerPage {
  constructor(options = {}) {
    this.options = {
      selector: "#rows-per-page",
      storagePrefix: "default",
      defaultValue: 16,
      ...options,
    };

    this.element = document.querySelector(this.options.selector);
    if (!this.element) return;

    this.initialize();
    this.bindEvents();
  }

  initialize() {
    // Get stored value or use default
    const storedValue = localStorage.getItem(
      `${this.options.storagePrefix}RowsPerPage`
    );
    if (storedValue) {
      this.element.value = storedValue;
    }

    // Set initial URL if not matching current setting
    const urlParams = new URLSearchParams(window.location.search);
    const currentPerPage = urlParams.get("per_page");
    if (currentPerPage !== this.element.value) {
      this.updateURL(true);
    }
  }

  bindEvents() {
    this.element.addEventListener("change", () => this.handleChange());
  }

  handleChange() {
    const value = this.element.value;
    localStorage.setItem(`${this.options.storagePrefix}RowsPerPage`, value);
    this.updateURL(false);
  }

  updateURL(replace = false) {
    const value = this.element.value;
    const url = new URL(window.location.href);

    // Keep hidden form input in sync for form-based submissions
    const perPageInput = document.getElementById("per_page_input");
    if (perPageInput) {
      perPageInput.value = value;
    }

    // Preserve existing URL parameters
    url.searchParams.set("per_page", value);
    url.searchParams.set("page", "1"); // Reset to first page when changing rows per page

    // Store selection state if needed
    if (window.selectionManager?.state.isSelectionMode) {
      const selectedIds = Array.from(document.querySelectorAll(".selected"))
        .map((el) => el.dataset[`${this.options.storagePrefix}Id`])
        .filter(Boolean);

      if (selectedIds.length) {
        localStorage.setItem(
          `${this.options.storagePrefix}SelectedIds`,
          JSON.stringify(selectedIds)
        );
        localStorage.setItem(
          `${this.options.storagePrefix}SelectionMode`,
          "true"
        );
      }
    }

    if (typeof this.options.onChange === "function") {
      if (replace) {
        window.history.replaceState({}, "", url.toString());
      } else {
        window.history.pushState({}, "", url.toString());
      }
      this.options.onChange();
    } else {
      window.location.href = url.toString();
    }
  }
}
