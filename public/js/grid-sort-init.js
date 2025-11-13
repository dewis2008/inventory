/**
 * Generic Grid Sort Initializer
 *
 * Initializes GridSorter for any entity type based on data attributes or window config
 *
 * Usage: Add to HTML:
 * <script>
 *   window.gridSortConfig = {
 *     ajaxEndpoint: '/inventory/public/products/search-ajax',
 *     entityType: 'products',
 *     storagePrefix: 'product'
 *   };
 * </script>
 * <script src="/inventory/public/js/grid-sort-init.js"></script>
 */

(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", function () {
    // Get configuration from window object
    const config = window.gridSortConfig;

    if (!config) {
      console.warn("gridSortConfig not found. GridSorter not initialized.");
      return;
    }

    // Validate required config
    if (!config.ajaxEndpoint || !config.entityType) {
      console.error("gridSortConfig must include ajaxEndpoint and entityType");
      return;
    }

    const storagePrefix = config.storagePrefix || config.entityType;
    const baseUrl = config.baseUrl || "/inventory/public";

    // Initialize single sorter for both table and grid views
    const sortSelect = document.getElementById("sort-select");
    if (sortSelect) {
      new GridSorter({
        gridSortSelectId: "sort-select",
        filterFormId: "filter-form",
        searchInputId: null, // Don't handle search, let AjaxSearchHandler do it
        ajaxEndpoint: config.ajaxEndpoint,
        entityType: config.entityType,
        storagePrefix: storagePrefix,
      });
      console.log(`GridSorter initialized for ${config.entityType}`);
    }
  });
})();
