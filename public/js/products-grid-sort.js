// Initialize GridSorter for products page
document.addEventListener("DOMContentLoaded", function () {
  // Table view sorter
  new GridSorter({
    gridSortSelectId: "sort-select",
    filterFormId: "filter-form",
    searchInputId: null, // Don't handle search, let AjaxSearchHandler do it
    ajaxEndpoint: "/inventory/public/products/search-ajax",
    entityType: "products",
    storagePrefix: "productTable", // Different prefix for table view
  });

  // Grid view sorter
  new GridSorter({
    gridSortSelectId: "grid-sort-select",
    filterFormId: "filter-form",
    searchInputId: null, // Don't handle search, let AjaxSearchHandler do it
    ajaxEndpoint: "/inventory/public/products/search-ajax",
    entityType: "products",
    storagePrefix: "productGrid", // Different prefix for grid view
  });
});
