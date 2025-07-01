// Initialize GridSorter for categories page
document.addEventListener("DOMContentLoaded", function () {
  // Table view sorter
  new GridSorter({
    gridSortSelectId: "sort-select",
    filterFormId: "filter-form",
    searchInputId: null, // Don't handle search, let AjaxSearchHandler do it
    ajaxEndpoint: "/inventory/public/categories/search-ajax",
    entityType: "categories",
    storagePrefix: "categoryTable",
  });
  // Grid view sorter
  new GridSorter({
    gridSortSelectId: "grid-sort-select",
    filterFormId: "filter-form",
    searchInputId: null, // Don't handle search, let AjaxSearchHandler do it
    ajaxEndpoint: "/inventory/public/categories/search-ajax",
    entityType: "categories",
    storagePrefix: "categoryGrid",
  });
});
