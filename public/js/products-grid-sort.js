// Initialize GridSorter for products page
document.addEventListener("DOMContentLoaded", function () {
  // Initialize the grid sorter
  new GridSorter({
    gridSortSelectId: "grid-sort-select",
    filterFormId: "filter-form",
    searchInputId: "searchProducts",
    ajaxEndpoint: "/inventory/public/products/search-ajax",
    entityType: "products",
  });
});
