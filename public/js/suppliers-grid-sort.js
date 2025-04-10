/**
 * Suppliers Grid Sort
 * Handles sorting functionality for the suppliers grid view
 */
document.addEventListener("DOMContentLoaded", function () {
  // Initialize the grid sort functionality
  const gridSortSelect = document.getElementById("grid-sort-select");
  const gridSortControls = document.getElementById("grid-sort-controls");
  const tableView = document.getElementById("table-view");
  const gridView = document.getElementById("grid-view");

  // Show/hide grid sort controls based on current view
  function toggleGridSortControls() {
    const currentView =
      localStorage.getItem("supplierPreferredView") || "table";
    if (gridSortControls) {
      gridSortControls.style.display = currentView === "grid" ? "flex" : "none";
    }
  }

  // Call on page load
  toggleGridSortControls();

  // Listen for view changes
  document.addEventListener("viewChanged", function (e) {
    toggleGridSortControls();
  });

  // Handle grid sort changes
  if (gridSortSelect) {
    gridSortSelect.addEventListener("change", function () {
      const sortValue = this.value;
      const [column, direction] = sortValue.split("-");

      // Update or create sort inputs in the filter form
      const form = document.getElementById("filter-form");
      let columnInput = document.getElementById("sort_column_input");
      let directionInput = document.getElementById("sort_direction_input");

      if (!columnInput) {
        columnInput = document.createElement("input");
        columnInput.type = "hidden";
        columnInput.id = "sort_column_input";
        columnInput.name = "sort_column";
        form.appendChild(columnInput);
      }

      if (!directionInput) {
        directionInput = document.createElement("input");
        directionInput.type = "hidden";
        directionInput.id = "sort_direction_input";
        directionInput.name = "sort_direction";
        form.appendChild(directionInput);
      }

      columnInput.value = column;
      directionInput.value = direction;

      // Submit the form
      form.submit();
    });
  }

  // Handle table header sorting
  const sortableHeaders = document.querySelectorAll(
    ".suppliers-table th.sortable"
  );
  sortableHeaders.forEach((header) => {
    header.addEventListener("click", function () {
      const column = this.dataset.column;
      let direction = "asc";

      // Check if we're already sorting by this column
      const currentColumn = document.getElementById("sort_column_input")?.value;
      const currentDirection = document.getElementById(
        "sort_direction_input"
      )?.value;

      if (currentColumn === column) {
        // Toggle direction if clicking on the same column
        direction = currentDirection === "asc" ? "desc" : "asc";
      }

      // Update or create sort inputs in filter form
      const form = document.getElementById("filter-form");
      let columnInput = document.getElementById("sort_column_input");
      let directionInput = document.getElementById("sort_direction_input");

      if (!columnInput) {
        columnInput = document.createElement("input");
        columnInput.type = "hidden";
        columnInput.id = "sort_column_input";
        columnInput.name = "sort_column";
        form.appendChild(columnInput);
      }

      if (!directionInput) {
        directionInput = document.createElement("input");
        directionInput.type = "hidden";
        directionInput.id = "sort_direction_input";
        directionInput.name = "sort_direction";
        form.appendChild(directionInput);
      }

      columnInput.value = column;
      directionInput.value = direction;

      // Submit the form
      form.submit();
    });
  });
});
