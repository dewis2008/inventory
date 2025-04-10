// filepath: /Applications/XAMPP/xamppfiles/htdocs/inventory/public/js/products-sort.js
// Initialize Sorter for products page (works for both table and grid view)
document.addEventListener("DOMContentLoaded", function () {
  // Initialize the unified sorter
  new GridSorter({
    gridSortSelectId: "sort-select",
    filterFormId: "filter-form",
    searchInputId: "searchProducts",
    ajaxEndpoint: "/inventory/public/products/search-ajax",
    entityType: "products",
    storagePrefix: "product", // Match the prefix used by other components
  });
});
