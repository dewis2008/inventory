<?php
$pageTitle = "Products";
require_once __DIR__ . '/../layouts/header.php';
?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/products.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/shared-animations.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/filter.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/pagination.css">

<div class="main">
  <div class="header">
    <h1>Products</h1>
    <p>Manage your products here</p>
    <div class="header-actions">
      <div class="search-wrapper">
        <form id="searchForm" method="GET" class="search-form">
          <div class="search-wrapper">
            <input type="text"
              name="q"
              id="searchProducts"
              value="<?php echo htmlspecialchars($search ?? ''); ?>"
              placeholder="Search products..."
              autocomplete="off"
              class="search-input">
            <i class="fas fa-search search-icon"></i>
          </div>
        </form>
      </div>

      <!-- Group action buttons together -->
      <div class="center-actions">
        <a href="/inventory/public/products/new" class="btn btn-primary">
          <i class="fas fa-plus"></i> Add Product
        </a>
        <button id="toggle-selection" class="btn btn-primary">
          <i class="fas fa-check-square"></i> Select Items
        </button>
      </div>

      <div class="view-toggle">
        <button class="btn btn-icon" id="table-view-btn" onclick="window.toggleViewRespectingResults('table')">
          <i class="fas fa-table"></i>
        </button>
        <button class="btn btn-icon" id="grid-view-btn" onclick="window.toggleViewRespectingResults('grid')">
          <i class="fas fa-th"></i>
        </button>
      </div>
      <div class="filter-section">
        <div class="filter-dropdown-wrapper">
          <button class="btn btn-icon" id="filter-toggle">
            <i class="fas fa-filter"></i>
          </button>

          <div class="filter-dropdown" id="filter-dropdown">
            <div class="filter-options">
              <!-- Active checkbox -->
              <label class="checkbox-wrapper">
                <input type="checkbox" id="show-active" checked>
                Show Active Products
              </label>

              <!-- Inactive checkbox -->
              <label class="checkbox-wrapper">
                <input type="checkbox" id="show-inactive" checked>
                Show Inactive Products
              </label>

              <!-- Low stock checkbox -->
              <label class="checkbox-wrapper">
                <input type="checkbox" id="show-low-stock">
                Show Low Stock Only
              </label>

              <!-- Apply button -->
              <button id="apply-filters" class="btn btn-primary" disabled>
                <i class="fas fa-check"></i> Apply Filters
              </button>

              <!-- Clear button -->
              <button id="clear-filters" class="btn btn-small">
                <i class="fas fa-times"></i> Clear Filters
              </button>
            </div>
          </div>
        </div>
        <div class="filter-status-indicator" id="filter-status">
          <span class="filter-badge">Filtered</span>
          <button class="btn btn-small reset-filter" id="quick-reset-filter">
            <i class="fas fa-undo"></i> Reset
          </button>
        </div>
      </div>
    </div>

  </div>

  <!-- Add content-wrapper here -->
  <div class="content-wrapper">
    <!-- Empty state message container (initially hidden) -->
    <div class="no-results-message" style="display: none;">
      <div class="empty-state-centered">
        <i class="fas fa-filter"></i>
        <p>No products match the current filters</p>
      </div>
    </div>

    <!-- Search no results message container (initially hidden) -->
    <div class="search-no-results-message" style="display: none;">
      <div class="empty-state-centered">
        <i class="fas fa-search"></i>
        <p>No products found matching your search</p>
      </div>
    </div>

    <!-- Table View -->
    <div class="products-table-wrapper" id="table-view">
      <table class="products-table">
        <thead>
          <tr>
            <!-- Remove checkbox column -->
            <th>Image</th>
            <th>Name</th>
            <th>Category</th>
            <th>SKU</th>
            <th>Supplier</th>
            <th>Price</th>
            <th>Stock</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($products as $product): ?>
            <tr data-product-id="<?php echo $product['id']; ?>" class="<?php echo ($product['status'] ?? 'active') === 'inactive' ? 'inactive' : ''; ?>">
              <td class="product-image">
                <div class="selection-indicator">
                  <i class="fas fa-check"></i>
                </div>
                <img src="<?php echo htmlspecialchars($product['image'] ?: 'https://placehold.co/300x300'); ?>"
                  alt="<?php echo htmlspecialchars($product['name']); ?>">
              </td>
              <td><?php echo htmlspecialchars($product['name']); ?></td>
              <td><?php echo htmlspecialchars($product['category_name']); ?></td>
              <td><span class="sku"><?php echo htmlspecialchars($product['sku']); ?></span></td>
              <td><?php echo htmlspecialchars($product['supplier_name'] ?? 'No Supplier'); ?></td>
              <td class="price">$<?php echo number_format($product['price'], 2); ?></td>
              <td class="stock-cell">
                <span class="stock-badge <?php echo ($product['stock'] <= 25) ? 'low-stock' : (($product['stock'] <= 50) ? 'medium-stock' : ''); ?>">
                  <i class="fas fa-box"></i> <?php echo htmlspecialchars($product['stock'] ?? 0); ?>
                  <?php if ($product['stock'] <= 25): ?>
                    <span class="reorder-warning">Low Stock</span>
                  <?php elseif ($product['stock'] <= 50): ?>
                    <span class="medium-warning">Medium Stock</span>
                  <?php elseif ($product['stock'] >= 50): ?>
                    <span class="instock-warning">In Stock</span>
                  <?php endif; ?>
                </span>
              </td>
              <td>
                <span class="status-badge <?php echo htmlspecialchars($product['status']); ?>">
                  <?php echo ucfirst(htmlspecialchars($product['status'])); ?>
                </span>
              </td>
              <td>
                <a href="/inventory/public/products/edit/<?php echo $product['id']; ?>" class="btn btn-small">
                  <i class="fas fa-edit"></i> Edit
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Grid View -->
    <div class="products-grid" id="grid-view" style="display: none;">
      <?php foreach ($products as $product): ?>
        <div class="product-card <?php echo ($product['status'] ?? 'active') === 'inactive' ? 'inactive' : ''; ?>"
          data-product-id="<?php echo $product['id']; ?>">
          <!-- Add selection indicator at top level of card -->
          <div class="selection-indicator">
            <i class="fas fa-check"></i>
          </div>
          <div class="product-image">
            <img src="<?php echo htmlspecialchars($product['image'] ?: 'https://placehold.co/300x300'); ?>"
              alt="<?php echo htmlspecialchars($product['name']); ?>">
          </div>
          <div class="product-info">
            <span class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></span>
            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
            <div class="product-meta">
              <span class="sku">SKU: <?php echo htmlspecialchars($product['sku']); ?></span>
              <span class="price">$<?php echo number_format($product['price'], 2); ?></span>
            </div>
            <p><?php echo htmlspecialchars($product['description']); ?></p>
            <div class="inventory-status">
              <div class="stock-bar">
                <div class="stock-level" data-stock="<?php echo $product['stock']; ?>"></div>
              </div>
              <div class="stock-info">
                <span class="stock-count"><?php echo $product['stock']; ?> in stock</span>
                <span class="stock-status-text"></span>
              </div>
            </div>
            <a href="/inventory/public/products/edit/<?php echo $product['id']; ?>" class="btn btn-small">
              <i class="fas fa-edit"></i> Edit Product
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <div class="pagination-controls">
      <select id="rows-per-page" class="rows-per-page-select">
        <option value="4" <?php echo ($per_page == 4) ? 'selected' : ''; ?>>4 per page</option>
        <option value="8" <?php echo ($per_page == 8) ? 'selected' : ''; ?>>8 per page</option>
        <option value="16" <?php echo ($per_page == 16) ? 'selected' : ''; ?>>16 per page</option>
        <option value="24" <?php echo ($per_page == 24) ? 'selected' : ''; ?>>24 per page</option>
        <option value="30" <?php echo ($per_page == 30) ? 'selected' : ''; ?>>30 per page</option>
      </select>
      <div class="pagination">
        <?php
        $paginationHtml = $pagination->render();
        echo !empty($paginationHtml) ? $paginationHtml : '<span class="pagination-info">All items shown</span>';
        ?>
      </div>
    </div>
  </div>

  <!-- Selection toolbar remains outside content-wrapper -->
  <div class="selection-toolbar">
    <div class="selection-count">0 items selected</div>
    <div class="selection-actions">
      <button id="toolbar-select-all" class="btn btn-primary">
        <i class="fas fa-check-double"></i> Select All
      </button>
      <button id="cancel-selection" class="btn btn-primary">
        <i class="fas fa-times"></i> Cancel
      </button>
      <button id="delete-selected" class="btn btn-secondary">
        <i class="fas fa-trash"></i> Delete Selected
      </button>
    </div>
  </div>
</div>

<form action="/inventory/public/products" method="GET" id="filter-form">
  <input type="hidden" name="show_active" id="show_active_input" value="<?= $filter['show_active'] ? '1' : '0' ?>">
  <input type="hidden" name="show_inactive" id="show_inactive_input" value="<?= $filter['show_inactive'] ? '1' : '0' ?>">

  <!-- Add this if you're using the low stock filter -->
  <input type="hidden" name="stock_status" id="stock_status_input" value="<?= $filter['stock_status'] ?? '' ?>">

  <?php if (!empty($search)): ?>
    <input type="hidden" name="q" value="<?= htmlspecialchars($search) ?>">
  <?php endif; ?>

  <input type="hidden" name="per_page" id="per_page_input" value="<?= $per_page ?>">
</form>

<script src="<?php echo $baseUrl; ?>/js/stock-bars.js"></script>
<script src="<?php echo $baseUrl; ?>/js/rows-per-page.js"></script>
<script src="<?php echo $baseUrl; ?>/js/selection-manager.js"></script>
<script src="<?php echo $baseUrl; ?>/js/toggle-view.js"></script>
<script src="<?php echo $baseUrl; ?>/js/filter-manager.js"></script>
<script src="<?php echo $baseUrl; ?>/js/ajax-search-handler.js"></script>

<?php
require_once __DIR__ . '/../../Helpers/SweetAlert.php';
?>
<script>
  <?php echo SweetAlert::render(); ?>
</script>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    try {
      // Track the current view (declare at top level)
      let currentView = localStorage.getItem('productPreferredView') || 'table';
      let wasInSelectionMode = false;

      // Create a reference to the no results message
      window.noResultsMessage = document.querySelector('.no-results-message');

      // Bind reset filters button
      const resetFiltersBtn = document.getElementById('reset-filters-btn');
      if (resetFiltersBtn) {
        resetFiltersBtn.addEventListener('click', function() {
          if (window.filterManager) {
            window.filterManager.clearFilters();
          }
        });
      }

      // Initialize view controller
      new ViewController({
        storagePrefix: 'product'
      });

      // Initialize selection manager
      window.selectionManager = new SelectionManager({
        storagePrefix: 'product',
        deleteEndpoint: '/inventory/public/products/bulk-delete',
        idAttribute: 'productId',
        tableRowSelector: '.products-table tbody tr',
        cardSelector: '.product-card'
      });

      // Initialize rows per page with a callback that triggers search or filter
      new RowsPerPage({
        storagePrefix: 'products',
        onChange: function() {
          // If there's an active search, trigger the search handler
          const searchInput = document.getElementById('searchProducts');
          if (searchInput && searchInput.value.trim()) {
            const event = new Event('input');
            searchInput.dispatchEvent(event);
          } else {
            // Otherwise, trigger filter refresh
            if (window.filterManager) {
              window.filterManager.fetchFilteredData();
            }
          }
        }
      });

      // Initialize AJAX search handler
      new AjaxSearchHandler({
        searchInputSelector: '#searchProducts',
        searchEndpoint: '/inventory/public/products/search-ajax',
        storagePrefix: 'product',
        paginationSelector: '.pagination',
        onBeforeSearch: function() {
          // Capture the current selection mode state before search
          wasInSelectionMode = document.querySelector(".main").classList.contains("selection-mode");
          // Store current view
          currentView = localStorage.getItem('productPreferredView') || 'table';
        },
        onResultsReceived: function(data) {
          // Update the products
          const tableBody = document.querySelector('.products-table tbody');
          const gridContainer = document.querySelector('.products-grid');
          const tableWrapper = document.querySelector('.products-table-wrapper');
          const contentWrapper = document.querySelector('.content-wrapper');
          const paginationContainer = document.querySelector('.pagination-controls');

          // Get references to both no-results messages
          const filterNoResultsMessage = document.querySelector('.no-results-message');
          const searchNoResultsMessage = document.querySelector('.search-no-results-message');

          // Hide both no-results messages first
          if (filterNoResultsMessage) filterNoResultsMessage.style.display = 'none';
          if (searchNoResultsMessage) searchNoResultsMessage.style.display = 'none';

          // Check if we have products
          if (!data.products || data.products.length === 0) {
            // Hide both table and grid views
            if (tableWrapper) tableWrapper.style.display = 'none';
            if (gridContainer) gridContainer.style.display = 'none';

            // Show the search-specific no results message
            if (searchNoResultsMessage) {
              searchNoResultsMessage.style.display = 'block';
            }

            // Set the flag for no results
            window.noSearchResults = true;
            return;
          }

          // Clear the flag since we have results
          window.noSearchResults = false;

          // If we have results, respect the current view preference
          if (tableWrapper) {
            tableWrapper.style.display = currentView === 'table' ? '' : 'none';
          }

          if (gridContainer) {
            gridContainer.style.display = currentView === 'grid' ? 'grid' : 'none';
          }

          // Update the product list
          if (window.filterManager) {
            window.filterManager.updateUIWithFilteredData(data);
          }

          // Make sure we re-initialize any stock bars or other dynamic elements
          if (window.updateStockBars) {
            setTimeout(() => window.updateStockBars(), 100);
          }

          // Add a delay to ensure DOM is fully updated
          setTimeout(() => {
            // Update the view toggle buttons to show active state
            const tableViewBtn = document.getElementById('table-view-btn');
            const gridViewBtn = document.getElementById('grid-view-btn');
            if (tableViewBtn) tableViewBtn.classList.toggle('active', currentView === 'table');
            if (gridViewBtn) gridViewBtn.classList.toggle('active', currentView === 'grid');

            // Rebind selection manager events safely
            if (window.selectionManager) {
              window.selectionManager.bindEvents();
            }

            // Restore selection mode if it was active
            if (wasInSelectionMode && window.selectionManager) {
              console.log("Restoring selection mode after search");
              if (typeof window.selectionManager.reapplySelectionMode === 'function') {
                window.selectionManager.reapplySelectionMode();
              } else {
                // Manual restoration for older versions without reapplySelectionMode
                document.querySelector(".main").classList.add("selection-mode");

                const toolbar = document.querySelector(".selection-toolbar");
                if (toolbar) {
                  toolbar.style.display = "flex";
                  toolbar.classList.add("active");
                }

                const pagination = document.querySelector(".pagination");
                const rowsPerPage = document.getElementById("rows-per-page");
                if (pagination) pagination.style.display = "none";
                if (rowsPerPage) rowsPerPage.style.display = "none";

                // Make sure filter manager knows we're in selection mode
                if (window.filterManager && typeof window.filterManager.setSelectionMode === 'function') {
                  window.filterManager.setSelectionMode(true, true);
                }
              }

              // Update selection count and UI
              if (window.selectionManager) {
                window.selectionManager.updateSelectionCount();
                window.selectionManager.updateSelectAllButton();
              }
            }
          }, 150); // Slightly longer delay to ensure everything is ready
        }
      });
    } catch (error) {
      console.error('Error initializing product components:', error);
    }
  });

  // Add this function to make view toggling respect no results
  window.toggleViewRespectingResults = function(view) {
    const tableWrapper = document.querySelector('.products-table-wrapper');
    const gridContainer = document.querySelector('.products-grid');

    // Update current view
    window.currentView = view;

    // Check if we're showing no results
    if (window.noSearchResults) {
      // If showing "no results" message, don't show either view
      if (tableWrapper) tableWrapper.style.display = 'none';
      if (gridContainer) gridContainer.style.display = 'none';

      // Still update localStorage for future use
      localStorage.setItem('productPreferredView', view);

      // Update active button state
      const tableViewBtn = document.getElementById('table-view-btn');
      const gridViewBtn = document.getElementById('grid-view-btn');
      if (tableViewBtn) tableViewBtn.classList.toggle('active', view === 'table');
      if (gridViewBtn) gridViewBtn.classList.toggle('active', view === 'grid');

      return;
    }

    // Normal behavior when we have results
    if (tableWrapper) {
      tableWrapper.style.display = view === 'table' ? '' : 'none';
    }
    if (gridContainer) {
      gridContainer.style.display = view === 'grid' ? 'grid' : 'none';
    }

    // Save preference
    localStorage.setItem('productPreferredView', view);

    // Update active button state
    const tableViewBtn = document.getElementById('table-view-btn');
    const gridViewBtn = document.getElementById('grid-view-btn');
    if (tableViewBtn) tableViewBtn.classList.toggle('active', view === 'table');
    if (gridViewBtn) gridViewBtn.classList.toggle('active', view === 'grid');
  };
</script>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    // Initialize filter manager
    window.filterManager = new FilterManager({
      storagePrefix: 'product',
      itemSelector: '.products-table tbody tr, .product-card',
      containerSelector: '.content-wrapper',
      lowStockThreshold: 25,
      baseUrl: '<?php echo $baseUrl; ?>',
      paginationSelector: '.pagination',
      useFormSubmission: true,
      noResultsSelector: '.no-results-message' // Add reference to the no results message
    });

    // Make sure pagination links work right away
    window.filterManager.bindPaginationEvents();

    // Update hidden form fields when Apply button is clicked
    const applyFiltersButton = document.getElementById('apply-filters');
    if (applyFiltersButton) {
      applyFiltersButton.addEventListener('click', function() {
        // Get current checkbox states
        const showActive = document.getElementById('show-active').checked;
        const showInactive = document.getElementById('show-inactive').checked;
        const showLowStock = document.getElementById('show-low-stock').checked;

        // Update form values
        document.getElementById('show_active_input').value = showActive ? '1' : '0';
        document.getElementById('show_inactive_input').value = showInactive ? '1' : '0';

        const stockStatusInput = document.getElementById('stock_status_input');
        if (stockStatusInput) {
          stockStatusInput.value = showLowStock ? 'low' : '';
        } else if (showLowStock) {
          const input = document.createElement('input');
          input.type = 'hidden';
          input.name = 'stock_status';
          input.id = 'stock_status_input';
          input.value = 'low';
          document.getElementById('filter-form').appendChild(input);
        }

        // Submit the form
        document.getElementById('filter-form').submit();
      });
    }

    // Check if we need to show the empty state immediately (if there are no products)
    if (document.querySelectorAll('.products-table tbody tr, .product-card').length === 0) {
      const noResultsMsg = document.querySelector('.no-results-message');
      if (noResultsMsg) {
        noResultsMsg.style.display = 'block';

        // Hide both table and grid views
        const tableView = document.getElementById('table-view');
        const gridView = document.getElementById('grid-view');
        if (tableView) tableView.style.display = 'none';
        if (gridView) gridView.style.display = 'none';
      }
    }
  });
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>