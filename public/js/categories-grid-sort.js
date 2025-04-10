// Initialize GridSorter for categories page
document.addEventListener("DOMContentLoaded", function () {
  // Initialize the grid sorter
  new GridSorter({
    gridSortSelectId: "grid-sort-select",
    filterFormId: "filter-form",
    searchInputId: "searchCategories",
    ajaxEndpoint: "/inventory/public/categories/search-ajax",
    entityType: "categories",
  });
});
