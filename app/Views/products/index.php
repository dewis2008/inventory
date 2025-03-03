<?php
$pageTitle = "Products";
require_once __DIR__ . '/../layouts/header.php';
?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/products.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/shared-animations.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/filter.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/dom-refresh.css">

<div class="main">
  <div class="header">
    <h1>Products</h1>
    <p>Manage your products here</p>
    <div class="header-actions">
      <div class="search-wrapper">
        <form id="searchForm" method="GET" class="search-form">
          <div class="search-wrapper">
            <input type="text"
              name="search"
              id="searchProducts"
              value="<?php echo htmlspecialchars($search ?? ''); ?>"
              placeholder="Search products..."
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
              <label class="checkbox-wrapper">
                <!-- Change id from "show-in" to "show-active" -->
                <input type="checkbox" id="show-active" checked>
                <span class="checkbox-label">Show Active</span>
              </label>
              <label class="checkbox-wrapper">
                <!-- Change id from "show-out" to "show-inactive" -->
                <input type="checkbox" id="show-inactive" checked>
                <span class="checkbox-label">Show Inactive</span>
              </label>
              <label class="checkbox-wrapper">
                <input type="checkbox" id="show-low-stock">
                <span class="checkbox-label">Show Low Stock</span>
              </label>
            </div>
            <button id="clear-filters" class="btn btn-small">
              <i class="fas fa-times"></i> Clear Filters
            </button>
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
    <?php if (isset($pagination)): ?>
      <?php echo $pagination->render(); ?>
    <?php endif; ?>

    <div class="pagination-controls">
      <select id="rows-per-page" class="rows-per-page-select">
        <option value="4" <?php echo ($_GET['per_page'] ?? 16) == 4 ? 'selected' : ''; ?>>4 per page</option>
        <option value="8" <?php echo ($_GET['per_page'] ?? 16) == 8 ? 'selected' : ''; ?>>8 per page</option>
        <option value="16" <?php echo ($_GET['per_page'] ?? 16) == 16 ? 'selected' : ''; ?>>16 per page</option>
        <option value="24" <?php echo ($_GET['per_page'] ?? 16) == 24 ? 'selected' : ''; ?>>24 per page</option>
        <option value="30" <?php echo ($_GET['per_page'] ?? 16) == 30 ? 'selected' : ''; ?>>30 per page</option>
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

<script src="<?php echo $baseUrl; ?>/js/stock-bars.js"></script>
<script src="<?php echo $baseUrl; ?>/js/search-handler.js"></script>
<script src="<?php echo $baseUrl; ?>/js/product-search.js"></script>
<script src="<?php echo $baseUrl; ?>/js/rows-per-page.js"></script>
<script src="<?php echo $baseUrl; ?>/js/table-view-updater.js"></script>
<script src="<?php echo $baseUrl; ?>/js/selection-manager.js"></script>
<script src="<?php echo $baseUrl; ?>/js/toggle-view.js"></script>
<script src="<?php echo $baseUrl; ?>/js/filter-manager.js"></script>
<script src="<?php echo $baseUrl; ?>/js/selection-debug.js"></script>
<script src="<?php echo $baseUrl; ?>/js/auto-sync-manager.js"></script>

<?php
require_once __DIR__ . '/../../Helpers/SweetAlert.php';
?>
<script>
  <?php echo SweetAlert::render(); ?>

  // Add global error handler for debugging
  window.addEventListener('error', function(e) {
    console.error('Global error:', e.message, 'at', e.filename, ':', e.lineno);
  });
</script>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    try {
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
        storagePrefix: 'product',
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

      // Initialize filter manager
      window.filterManager = new FilterManager({
        storagePrefix: 'product',
        itemSelector: '.products-table tbody tr, .products-grid .product-card',
        containerSelector: '.content-wrapper',
        baseUrl: '<?php echo $baseUrl; ?>'
      });

      // Bind pagination events
      window.filterManager.bindPaginationEvents();

      // Make sure the SearchHandler's pagination events don't conflict with FilterManager
      // by using a centralized pagination handler
      document.addEventListener('click', function(e) {
        if (e.target.closest('.pagination a')) {
          e.preventDefault();
          const url = e.target.closest('.pagination a').getAttribute('href');
          const searchInput = document.getElementById('searchProducts');

          if (searchInput && searchInput.value.trim()) {
            // If there's an active search, let SearchHandler handle pagination
            const urlObj = new URL(url, window.location.origin);
            const page = urlObj.searchParams.get('page') || 1;
            const searchTerm = searchInput.value.trim();
            const rowsPerPage = document.getElementById('rows-per-page')?.value || 16;

            // Find the SearchHandler instance and call its method
            const searchHandler = window.searchHandler;
            if (searchHandler && searchHandler.performSearch) {
              searchHandler.performSearch(searchTerm, page, rowsPerPage);
            }
          } else {
            // Otherwise, let FilterManager handle pagination
            window.filterManager.handlePaginationClick(url);
          }
        }
      }, {
        capture: true
      });

      console.log('All components initialized successfully');
    } catch (error) {
      console.error('Error initializing components:', error);
    }
  });
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>