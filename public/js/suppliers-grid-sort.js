// Initialize GridSorter for suppliers page
document.addEventListener("DOMContentLoaded", function () {
  // Table view sorter
  new GridSorter({
    gridSortSelectId: "sort-select",
    filterFormId: "filter-form",
    searchInputId: null, // Don't handle search, let AjaxSearchHandler do it
    ajaxEndpoint: "/inventory/public/suppliers/search-ajax",
    entityType: "suppliers",
    storagePrefix: "supplierTable", // Different prefix for table view
  });

  // Grid view sorter
  new GridSorter({
    gridSortSelectId: "grid-sort-select",
    filterFormId: "filter-form",
    searchInputId: null, // Don't handle search, let AjaxSearchHandler do it
    ajaxEndpoint: "/inventory/public/suppliers/search-ajax",
    entityType: "suppliers",
    storagePrefix: "supplierGrid", // Different prefix for grid view
  });
});
