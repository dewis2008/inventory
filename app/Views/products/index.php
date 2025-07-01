<?php
$pageTitle = "Products";
require_once __DIR__ . '/../layouts/header.php';
?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/products.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/shared-animations.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/filter.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/pagination.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/products-sort.css">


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
        <button class="btn btn-icon" id="table-view-btn">
          <i class="fas fa-table"></i>
        </button>
        <button class="btn btn-icon" id="grid-view-btn">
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
                <input type="checkbox" id="show-active" <?php echo $filter['show_active'] ? 'checked' : ''; ?>>
                Show Active Products
              </label>

              <!-- Inactive checkbox -->
              <label class="checkbox-wrapper">
                <input type="checkbox" id="show-inactive" <?php echo $filter['show_inactive'] ? 'checked' : ''; ?>>
                Show Inactive Products
              </label>

              <!-- Low stock checkbox -->
              <label class="checkbox-wrapper">
                <input type="checkbox" id="show-low-stock" <?php echo ($filter['stock_status'] === 'low') ? 'checked' : ''; ?>>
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
    <!-- Sort control for all views - always present but conditionally hidden -->
    <div id="sort-controls" class="grid-sorting" style="<?php echo (empty($products) || count($products) === 0) ? 'display: none;' : ''; ?>">
      <div class="sort-dropdown">
        <label for="sort-select">Sort by:</label>
        <select id="sort-select" class="sort-select">
          <option value="name-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'name' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Name (A-Z)</option>
          <option value="name-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'name' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Name (Z-A)</option>
          <option value="price-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'price' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Price (Low to High)</option>
          <option value="price-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'price' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Price (High to Low)</option>
          <option value="stock-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'stock' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Stock (Low to High)</option>
          <option value="stock-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'stock' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Stock (High to Low)</option>
          <option value="category-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'category' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Category (A-Z)</option>
          <option value="category-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'category' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Category (Z-A)</option>
          <option value="sku-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'sku' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>SKU (A-Z)</option>
          <option value="sku-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'sku' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>SKU (Z-A)</option>
          <option value="supplier-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'supplier' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Supplier (A-Z)</option>
          <option value="supplier-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'supplier' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Supplier (Z-A)</option>
          <option value="status-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'status' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Status (A-Z)</option>
          <option value="status-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'status' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Status (Z-A)</option>
        </select>
      </div>
    </div>

    <!-- Immediate script to ensure sort controls are hidden when no products -->
    <script>
      <?php if (empty($products) || count($products) === 0): ?>
        // Immediately hide sort controls if no products
        const sortControls = document.getElementById('sort-controls');
        const gridSortControls = document.getElementById('grid-sort-controls');
        if (sortControls) sortControls.style.display = 'none';
        if (gridSortControls) gridSortControls.style.display = 'none';
      <?php endif; ?>
    </script>

    <!-- Grid Sort control for grid view - always present but conditionally hidden -->
    <div id="grid-sort-controls" class="grid-sorting" style="display: none;">
      <div class="sort-dropdown">
        <label for="grid-sort-select">Sort by:</label>
        <select id="grid-sort-select" class="sort-select">
          <option value="name-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'name' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Name (A-Z)</option>
          <option value="name-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'name' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Name (Z-A)</option>
          <option value="price-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'price' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Price (Low to High)</option>
          <option value="price-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'price' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Price (High to Low)</option>
          <option value="stock-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'stock' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Stock (Low to High)</option>
          <option value="stock-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'stock' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Stock (High to Low)</option>
          <option value="category-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'category' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Category (A-Z)</option>
          <option value="category-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'category' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Category (Z-A)</option>
          <option value="sku-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'sku' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>SKU (A-Z)</option>
          <option value="sku-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'sku' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>SKU (Z-A)</option>
          <option value="supplier-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'supplier' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Supplier (A-Z)</option>
          <option value="supplier-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'supplier' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Supplier (Z-A)</option>
          <option value="status-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'status' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Status (A-Z)</option>
          <option value="status-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'status' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Status (Z-A)</option>
        </select>
      </div>
    </div>

    <!-- Empty state message container -->
    <div class="no-results-message" style="display: <?php echo empty($products) && empty($search) ? 'block' : 'none'; ?>;">
      <div class="empty-state-centered">
        <i class="fas fa-box"></i>
        <p>No products found</p>
      </div>
    </div>

    <!-- Search no results message container (initially hidden) -->
    <div class="search-no-results-message" style="display: none;">
      <div class="empty-state-centered">
        <i class="fas fa-search"></i>
        <p>No products found matching your search</p>
      </div>
    </div>

    <?php if (!empty($products)): ?>
      <!-- Table View -->
      <div class="products-table-wrapper" id="table-view">
        <table class="products-table">
          <thead>
            <tr>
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
    <?php endif; ?>

    <!-- Pagination -->
    <div class="pagination-controls" style="<?php echo empty($products) ? 'display: none;' : ''; ?>">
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
  <div class="selection-toolbar" style="<?php echo empty($products) ? 'display: none;' : ''; ?>">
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

  <!-- Add hidden inputs for sorting -->
  <?php if (isset($_GET['sort_column']) && isset($_GET['sort_direction'])): ?>
    <input type="hidden" name="sort_column" id="sort_column_input" value="<?= htmlspecialchars($_GET['sort_column']) ?>">
    <input type="hidden" name="sort_direction" id="sort_direction_input" value="<?= htmlspecialchars($_GET['sort_direction']) ?>">
  <?php endif; ?>
</form>

<script src="<?php echo $baseUrl; ?>/js/stock-bars.js"></script>
<script src="<?php echo $baseUrl; ?>/js/rows-per-page.js"></script>
<script src="<?php echo $baseUrl; ?>/js/selection-manager.js"></script>
<script src="<?php echo $baseUrl; ?>/js/toggle-view.js"></script>
<script src="<?php echo $baseUrl; ?>/js/filter-manager.js"></script>
<script src="<?php echo $baseUrl; ?>/js/ajax-search-handler.js"></script>
<script src="<?php echo $baseUrl; ?>/js/grid-sort.js"></script>
<script src="<?php echo $baseUrl; ?>/js/products-grid-sort.js"></script>


<!-- SweetAlert is already initialized in the page header or footer, no need to include it again -->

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
          const sortControls = document.getElementById('sort-controls');
          const gridSortControls = document.getElementById('grid-sort-controls');
          const selectionToolbar = document.querySelector('.selection-toolbar');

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

            // Hide sort controls, pagination, and selection toolbar for no search results
            // NOTE: We keep header actions visible as requested
            if (sortControls) sortControls.style.display = 'none';
            if (gridSortControls) gridSortControls.style.display = 'none';
            if (paginationContainer) paginationContainer.style.display = 'none';
            if (selectionToolbar) selectionToolbar.style.display = 'none';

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

          // Show sort controls, pagination, and selection toolbar when we have results
          if (sortControls) sortControls.style.display = '';
          if (paginationContainer) paginationContainer.style.display = '';
          if (selectionToolbar) selectionToolbar.style.display = '';

          // If we have results, respect the current view preference
          if (tableWrapper) {
            tableWrapper.style.display = currentView === 'table' ? '' : 'none';
          }

          if (gridContainer) {
            gridContainer.style.display = currentView === 'grid' ? 'grid' : 'none';
          }

          // Update the products display directly using the same logic as GridSorter
          const selectedItems = new Set();
          if (window.selectionManager && window.selectionManager.selectedItems) {
            window.selectionManager.selectedItems.forEach(id => selectedItems.add(id));
          }

          // Update table view
          if (tableBody) {
            tableBody.innerHTML = data.products.map(product => `
              <tr data-product-id="${product.id}" class="${(product.status || 'active') === 'inactive' ? 'inactive' : ''} ${selectedItems.has(product.id.toString()) ? 'selected' : ''}">
                <td class="product-image">
                  <div class="selection-indicator">
                    <i class="fas fa-check"></i>
                  </div>
                  <img src="${product.image || 'https://placehold.co/300x300'}" alt="${product.name}">
                </td>
                <td>${product.name}</td>
                <td>${product.category_name || 'No Category'}</td>
                <td><span class="sku">${product.sku}</span></td>
                <td>${product.supplier_name || 'No Supplier'}</td>
                <td class="price">$${Number(product.price).toFixed(2)}</td>
                <td class="stock-cell">
                  <span class="stock-badge ${product.stock <= 25 ? 'low-stock' : product.stock <= 50 ? 'medium-stock' : ''}">
                    <i class="fas fa-box"></i> ${product.stock || 0}
                    ${product.stock <= 25 ? '<span class="reorder-warning">Low Stock</span>' : product.stock <= 50 ? '<span class="medium-warning">Medium Stock</span>' : '<span class="instock-warning">In Stock</span>'}
                  </span>
                </td>
                <td>
                  <span class="status-badge ${product.status}">
                    ${product.status.charAt(0).toUpperCase() + product.status.slice(1)}
                  </span>
                </td>
                <td>
                  <a href="/inventory/public/products/edit/${product.id}" class="btn btn-small">
                    <i class="fas fa-edit"></i> Edit
                  </a>
                </td>
              </tr>
            `).join('');
          }

          // Update grid view
          if (gridContainer) {
            gridContainer.innerHTML = data.products.map(product => `
              <div class="product-card ${(product.status || 'active') === 'inactive' ? 'inactive' : ''} ${selectedItems.has(product.id.toString()) ? 'selected' : ''}" data-product-id="${product.id}">
                <div class="selection-indicator">
                  <i class="fas fa-check"></i>
                </div>
                <div class="product-image">
                  <img src="${product.image || 'https://placehold.co/300x300'}" alt="${product.name}">
                </div>
                <div class="product-info">
                  <span class="product-category">${product.category_name || 'No Category'}</span>
                  <h3>${product.name}</h3>
                  <div class="product-meta">
                    <span class="sku">SKU: ${product.sku}</span>
                    <span class="price">$${Number(product.price).toFixed(2)}</span>
                  </div>
                  <p>${product.description || 'No description'}</p>
                  <div class="inventory-status">
                    <div class="stock-bar">
                      <div class="stock-level" data-stock="${product.stock}"></div>
                    </div>
                    <div class="stock-info">
                      <span class="stock-count">${product.stock} in stock</span>
                      <span class="stock-status-text"></span>
                    </div>
                  </div>
                  <a href="/inventory/public/products/edit/${product.id}" class="btn btn-small">
                    <i class="fas fa-edit"></i> Edit Product
                  </a>
                </div>
              </div>
            `).join('');
          }

          // Update pagination if available
          const paginationDisplay = document.querySelector('.pagination');
          if (paginationDisplay && data.pagination) {
            paginationDisplay.innerHTML = data.pagination;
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
  });

  // Function to show loading indicator
  function showLoadingIndicator() {
    // Create loading indicator if it doesn't exist
    if (!document.querySelector('.loading-indicator')) {
      const loadingIndicator = document.createElement('div');
      loadingIndicator.className = 'loading-indicator';
      loadingIndicator.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
      document.querySelector('.content-wrapper').appendChild(loadingIndicator);
    } else {
      document.querySelector('.loading-indicator').style.display = 'flex';
    }
  }

  // Function to hide loading indicator
  function hideLoadingIndicator() {
    const loadingIndicator = document.querySelector('.loading-indicator');
    if (loadingIndicator) {
      loadingIndicator.style.display = 'none';
    }
  }

  // Function to update sort indicators
  function updateSortIndicators(column, direction) {
    // Exit selection mode if active
    if (window.selectionManager && document.querySelector('.main').classList.contains('selection-mode')) {
      // Store sorting parameters for after selection mode is exited
      window._pendingSortColumn = column;
      window._pendingSortDirection = direction;

      // Cancel selection mode
      window.selectionManager.handleCancel();

      // Apply sorting after selection mode is fully exited
      setTimeout(() => {
        updateSortIndicators(window._pendingSortColumn, window._pendingSortDirection);
        // Clear pending sort
        window._pendingSortColumn = null;
        window._pendingSortDirection = null;
      }, 300);

      return; // Exit early
    }

    // Reset all indicators to default
    document.querySelectorAll('th.sortable .sort-indicator i').forEach(icon => {
      icon.className = 'fas fa-sort';
    });

    // Update the active column's indicator
    const activeHeader = document.querySelector(`th.sortable[data-column="${column}"] .sort-indicator i`);
    if (activeHeader) {
      activeHeader.className = `fas fa-sort-${direction === 'asc' ? 'up' : 'down'}`;
    }
  }

  // Function to update products display after sorting
  function updateProductsDisplay(data) {
    const tableBody = document.querySelector('.products-table tbody');
    const gridContainer = document.querySelector('.products-grid');
    const tableWrapper = document.querySelector('.products-table-wrapper');
    const currentView = localStorage.getItem('productPreferredView') || 'table';

    // Store currently selected items before updating the UI
    const selectedItems = new Set();
    if (window.selectionManager && window.selectionManager.selectedItems) {
      window.selectionManager.selectedItems.forEach(id => selectedItems.add(id));
    }

    // Get references to no-results messages
    const filterNoResultsMessage = document.querySelector('.no-results-message');
    const searchNoResultsMessage = document.querySelector('.search-no-results-message');

    // Hide both no-results messages first
    if (filterNoResultsMessage) filterNoResultsMessage.style.display = 'none';
    if (searchNoResultsMessage) searchNoResultsMessage.style.display = 'none';

    if (!data.products || data.products.length === 0) {
      // Hide both table and grid views
      if (tableWrapper) tableWrapper.style.display = 'none';
      if (gridContainer) gridContainer.style.display = 'none';

      // Show the appropriate no results message
      const searchInput = document.getElementById('searchProducts');
      if (searchInput && searchInput.value.trim()) {
        if (searchNoResultsMessage) searchNoResultsMessage.style.display = 'block';
      } else {
        if (filterNoResultsMessage) filterNoResultsMessage.style.display = 'block';
      }
      return;
    }

    // If we have results, respect the current view preference
    if (tableWrapper) {
      tableWrapper.style.display = currentView === 'table' ? '' : 'none';
    }

    if (gridContainer) {
      gridContainer.style.display = currentView === 'grid' ? 'grid' : 'none';
    }

    // Update table view with sorted data
    if (tableBody) {
      tableBody.innerHTML = data.products.map(product => `
          <tr data-product-id="${product.id}" class="${(product.status || 'active') === 'inactive' ? 'inactive' : ''} ${selectedItems.has(product.id.toString()) ? 'selected' : ''}">
            <td class="product-image">
              <div class="selection-indicator">
                <i class="fas fa-check"></i>
              </div>
              <img src="${product.image || 'https://placehold.co/300x300'}" alt="${product.name}">
            </td>
            <td>${product.name}</td>
            <td>${product.category_name || 'No Category'}</td>
            <td><span class="sku">${product.sku}</span></td>
            <td>${product.supplier_name || 'No Supplier'}</td>
            <td class="price">$${Number(product.price).toFixed(2)}</td>
            <td class="stock-cell">
              <span class="stock-badge ${(product.stock <= 25) ? 'low-stock' : ((product.stock <= 50) ? 'medium-stock' : '')}">
                <i class="fas fa-box"></i> ${product.stock || 0}
                ${product.stock <= 25 ? '<span class="reorder-warning">Low Stock</span>' : 
                  (product.stock <= 50 ? '<span class="medium-warning">Medium Stock</span>' : 
                  '<span class="instock-warning">In Stock</span>')}
              </span>
            </td>
            <td>
              <span class="status-badge ${product.status}">
                ${product.status.charAt(0).toUpperCase() + product.status.slice(1)}
              </span>
            </td>
            <td>
              <a href="/inventory/public/products/edit/${product.id}" class="btn btn-small">
                <i class="fas fa-edit"></i> Edit
              </a>
            </td>
          </tr>
        `).join('');
    }

    // Update grid view with sorted data
    if (gridContainer) {
      gridContainer.innerHTML = data.products.map(product => `
          <div class="product-card ${(product.status || 'active') === 'inactive' ? 'inactive' : ''} ${selectedItems.has(product.id.toString()) ? 'selected' : ''}" data-product-id="${product.id}">
            <div class="selection-indicator">
              <i class="fas fa-check"></i>
            </div>
            <div class="product-image">
              <img src="${product.image || 'https://placehold.co/300x300'}" alt="${product.name}">
            </div>
            <div class="product-info">
              <span class="product-category">${product.category_name || 'No Category'}</span>
              <h3>${product.name}</h3>
              <div class="product-meta">
                <span class="sku">SKU: ${product.sku}</span>
                <span class="price">$${Number(product.price).toFixed(2)}</span>
              </div>
              <p>${product.description || 'No description'}</p>
              <div class="inventory-status">
                <div class="stock-bar">
                  <div class="stock-level" data-stock="${product.stock}"></div>
                </div>
                <div class="stock-info">
                  <span class="stock-count">${product.stock} in stock</span>
                  <span class="stock-status-text"></span>
                </div>
              </div>
              <a href="/inventory/public/products/edit/${product.id}" class="btn btn-small">
                <i class="fas fa-edit"></i> Edit Product
              </a>
            </div>
          </div>
        `).join('');
    }

    // Update pagination if available
    const paginationContainer = document.querySelector('.pagination');
    if (paginationContainer && data.pagination) {
      paginationContainer.innerHTML = data.pagination;
    }

    // Re-initialize any stock bars or other dynamic elements
    if (window.updateStockBars) {
      setTimeout(() => window.updateStockBars(), 100);
    }

    // Rebind selection manager events
    if (window.selectionManager) {
      // First update the selection manager's tracking of visible IDs
      if (typeof window.selectionManager._updateVisibleIds === "function") {
        setTimeout(() => {
          window.selectionManager._updateVisibleIds();

          // Update visible IDs in state
          const visibleProductIds = new Set();
          data.products.forEach(product => {
            visibleProductIds.add(product.id.toString());
          });

          // Since _updateVisibleIds may have its own implementation, we'll make sure
          // to directly update the visible IDs set with our current data
          window.selectionManager.state.visibleIds = visibleProductIds;

          // Refresh selection UI
          window.selectionManager.bindEvents();
          window.selectionManager.updateSelectionCount();

          // Dispatch event to notify other components
          const event = new CustomEvent("visibleItemsUpdated", {
            detail: {
              source: "inlineSort"
            }
          });
          document.dispatchEvent(event);
        }, 100);
      }

      // If we were in selection mode, restore the selection state
      if (document.querySelector('.main').classList.contains('selection-mode')) {
        // Update the selection count display
        window.selectionManager.updateSelectionCount();
      }
    }

    // Rebind pagination events
    window.filterManager.bindPaginationEvents();
  }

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
  const hasProducts = <?php echo (!empty($products) && count($products) > 0) ? 'true' : 'false'; ?>;
  if (!hasProducts) {
    const noResultsMsg = document.querySelector('.no-results-message');
    const sortControls = document.getElementById('sort-controls');
    const gridSortControls = document.getElementById('grid-sort-controls');
    const paginationContainer = document.querySelector('.pagination-controls');
    const selectionToolbar = document.querySelector('.selection-toolbar');

    if (noResultsMsg) {
      noResultsMsg.style.display = 'block';

      // Hide both table and grid views
      const tableView = document.getElementById('table-view');
      const gridView = document.getElementById('grid-view');
      if (tableView) tableView.style.display = 'none';
      if (gridView) gridView.style.display = 'none';

      // Hide sort controls, pagination, and selection toolbar when no products exist
      // NOTE: We keep header actions visible as requested
      if (sortControls) sortControls.style.display = 'none';
      if (gridSortControls) gridSortControls.style.display = 'none';
      if (paginationContainer) paginationContainer.style.display = 'none';
      if (selectionToolbar) selectionToolbar.style.display = 'none';
    }
  }
</script>

<?php
require_once __DIR__ . '/../../Helpers/SweetAlert.php';
?>
<script>
  <?php echo SweetAlert::render(); ?>
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>