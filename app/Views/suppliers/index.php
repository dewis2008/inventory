<?php
$pageTitle = "Suppliers";
require_once __DIR__ . '/../layouts/header.php';
?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/suppliers.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/shared-animations.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/filter.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/pagination.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/products-sort.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/supplier-details-modal.css">

<div class="main">
  <!-- Mobile Header Drawer -->
  <div class="mobile-header-drawer">
    <div class="mobile-header-drawer-content">
      <div class="mobile-drawer-header">
        <h3>Actions & Filters</h3>
      </div>

      <!-- Search in mobile drawer -->
      <div class="mobile-drawer-section">
        <h4><i class="fas fa-search"></i> Search</h4>
        <form id="mobileSearchForm" method="GET" class="search-form">
          <div class="search-wrapper">
            <input type="text"
              name="q"
              id="mobileSearchSuppliers"
              value="<?php echo htmlspecialchars($search ?? ''); ?>"
              placeholder="Search suppliers..."
              autocomplete="off"
              class="search-input">
            <i class="fas fa-search search-icon"></i>
          </div>
        </form>
      </div>

      <!-- Actions in mobile drawer -->
      <div class="mobile-drawer-section">
        <h4><i class="fas fa-bolt"></i> Quick Actions</h4>
        <div class="mobile-drawer-buttons">
          <a href="/inventory/public/suppliers/new" class="btn btn-primary btn-block">
            <i class="fas fa-plus"></i> Add Supplier
          </a>
          <button id="mobile-toggle-selection" class="btn btn-primary btn-block">
            <i class="fas fa-check-square"></i> Select Items
          </button>
        </div>
      </div>

      <!-- View Toggle in mobile drawer -->
      <div class="mobile-drawer-section">
        <h4><i class="fas fa-eye"></i> View</h4>
        <div class="mobile-view-toggle">
          <button class="btn btn-secondary" id="mobile-table-view-btn">
            <i class="fas fa-table"></i> Table View
          </button>
          <button class="btn btn-secondary" id="mobile-grid-view-btn">
            <i class="fas fa-th"></i> Grid View
          </button>
        </div>
      </div>

      <!-- Filters in mobile drawer -->
      <div class="mobile-drawer-section">
        <h4><i class="fas fa-filter"></i> Filters</h4>
        <div class="mobile-filter-options">
          <label class="checkbox-wrapper">
            <input type="checkbox" id="mobile-show-active" <?= $filter['show_active'] ? 'checked' : '' ?>>
            Show Active Suppliers
          </label>
          <label class="checkbox-wrapper">
            <input type="checkbox" id="mobile-show-inactive" <?= $filter['show_inactive'] ? 'checked' : '' ?>>
            Show Inactive Suppliers
          </label>
          <button id="mobile-apply-filters" class="btn btn-primary btn-block" disabled>
            <i class="fas fa-check"></i> Apply Filters
          </button>
          <button id="mobile-clear-filters" class="btn btn-small btn-block">
            <i class="fas fa-times"></i> Clear Filters
          </button>
        </div>
      </div>

      <!-- Sort in mobile drawer -->
      <div class="mobile-drawer-section" id="mobile-sort-controls" style="<?php echo (empty($suppliers) || count($suppliers) === 0) ? 'display: none;' : 'display: block;'; ?>">
        <h4><i class="fas fa-sort"></i> Sort</h4>
        <select id="mobile-sort-select" class="sort-select">
          <option value="name-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'name' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Name (A-Z)</option>
          <option value="name-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'name' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Name (Z-A)</option>
          <option value="email-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'email' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Email (A-Z)</option>
          <option value="email-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'email' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Email (Z-A)</option>
          <option value="product_count-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'product_count' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Products (Low to High)</option>
          <option value="product_count-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'product_count' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Products (High to Low)</option>
          <option value="status-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'status' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Status (A-Z)</option>
          <option value="status-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'status' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Status (Z-A)</option>
        </select>
      </div>
    </div>
  </div>

  <!-- Mobile Header Drawer Overlay -->
  <div class="mobile-header-overlay"></div>

  <div class="header">
    <div class="header-title">
      <h1>Suppliers</h1>
      <p>Manage your suppliers here</p>
    </div>
    <div class="header-actions">
      <div class="search-wrapper">
        <form method="GET" id="searchForm" class="search-form">
          <div class="search-wrapper">
            <input type="text"
              name="q"
              id="searchSuppliers"
              value="<?php echo htmlspecialchars($search ?? ''); ?>"
              placeholder="Search suppliers..."
              class="search-input">
            <i class="fas fa-search search-icon"></i>
          </div>
        </form>
      </div>

      <!-- Group action buttons together -->
      <div class="center-actions">
        <a href="/inventory/public/suppliers/new" class="btn btn-primary">
          <i class="fas fa-plus"></i> Add Supplier
        </a>
        <button id="toggle-selection" class="btn btn-primary">
          <i class="fas fa-check-square"></i> Select Items
        </button>
      </div>

      <div class="view-toggle">
        <!-- Remove the inline onclick handlers -->
        <button class="btn btn-icon" id="table-view-btn">
          <i class="fas fa-table"></i>
        </button>
        <button class="btn btn-icon" id="grid-view-btn">
          <i class="fas fa-th"></i>
        </button>
      </div>
      <div class="filter-dropdown-wrapper">
        <button class="btn btn-icon" id="filter-toggle">
          <i class="fas fa-filter"></i>
        </button>
        <div class="filter-dropdown" id="filter-dropdown">
          <div class="filter-options">
            <!-- Active checkbox -->
            <label class="checkbox-wrapper">
              <input type="checkbox" id="show-active" <?= $filter['show_active'] ? 'checked' : '' ?>>
              Show Active Suppliers
            </label>

            <!-- Inactive checkbox -->
            <label class="checkbox-wrapper">
              <input type="checkbox" id="show-inactive" <?= $filter['show_inactive'] ? 'checked' : '' ?>>
              Show Inactive Suppliers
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

  <!-- Add selection toolbar -->
  <div class="selection-toolbar" style="<?php echo empty($suppliers) ? 'display: none;' : ''; ?>">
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

  <div class="table-actions" style="<?php echo empty($suppliers) ? 'display: none;' : ''; ?>">
    <button id="bulk-delete" class="btn btn-secondary" style="display: none;">
      <i class="fas fa-trash"></i> Delete Selected
    </button>
  </div>
  <div class="content-wrapper">
    <!-- Sort control for table view - always present but conditionally hidden -->
    <div id="sort-controls" class="grid-sorting" style="<?php echo empty($suppliers) ? 'display: none;' : 'display: flex;'; ?>">
      <div class="sort-dropdown">
        <label for="sort-select">Sort by:</label>
        <select id="sort-select" class="sort-select">
          <option value="name-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'name' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Name (A-Z)</option>
          <option value="name-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'name' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Name (Z-A)</option>
          <option value="email-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'email' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Email (A-Z)</option>
          <option value="email-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'email' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Email (Z-A)</option>
          <option value="product_count-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'product_count' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Products (Low to High)</option>
          <option value="product_count-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'product_count' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Products (High to Low)</option>
          <option value="status-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'status' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Status (A-Z)</option>
          <option value="status-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'status' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Status (Z-A)</option>
        </select>
      </div>
    </div>

    <!-- Sort control for grid view - always present but conditionally hidden -->
    <div id="grid-sort-controls" class="grid-sorting" style="display: none;">
      <div class="sort-dropdown">
        <label for="grid-sort-select">Sort by:</label>
        <select id="grid-sort-select" class="sort-select">
          <option value="name-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'name' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Name (A-Z)</option>
          <option value="name-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'name' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Name (Z-A)</option>
          <option value="email-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'email' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Email (A-Z)</option>
          <option value="email-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'email' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Email (Z-A)</option>
          <option value="product_count-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'product_count' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Products (Low to High)</option>
          <option value="product_count-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'product_count' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Products (High to Low)</option>
          <option value="status-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'status' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Status (A-Z)</option>
          <option value="status-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'status' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Status (Z-A)</option>
        </select>
      </div>
    </div>

    <!-- Empty state message containers -->
    <div class="no-results-message" style="display: <?php echo empty($suppliers) && empty($search) ? 'block' : 'none'; ?>;">
      <div class="empty-state-centered">
        <i class="fas fa-truck"></i>
        <p>No suppliers found</p>
      </div>
    </div>

    <!-- Search no results message container (initially hidden) -->
    <div class="search-no-results-message" style="display: none;">
      <div class="empty-state-centered">
        <i class="fas fa-search"></i>
        <p>No suppliers found matching your search</p>
      </div>
    </div>

    <?php if (!empty($suppliers)): ?>
      <!-- Table View -->
      <div class="suppliers-table-wrapper" id="table-view">
        <table class="suppliers-table">
          <thead>
            <tr>
              <th>Logo</th>
              <th>Name</th>
              <th>Email</th>
              <th>Phone</th>
              <th>Products</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($suppliers as $supplier): ?>
              <tr data-supplier-id="<?php echo $supplier['id']; ?>" class="<?php echo ($supplier['status'] ?? 'active') === 'inactive' ? 'inactive' : ''; ?>">
                <td class="supplier-logo">
                  <?php
                  $logoSrc = (!empty($supplier['image'])) ? $baseUrl . '/' . htmlspecialchars($supplier['image']) : 'https://placehold.co/300x300';
                  ?>
                  <img src="<?php echo $logoSrc; ?>"
                    alt="<?php echo htmlspecialchars($supplier['name']); ?>">
                </td>
                <td><?php echo htmlspecialchars($supplier['name']); ?></td>
                <td><?php echo htmlspecialchars($supplier['email']); ?></td>
                <td><?php echo htmlspecialchars($supplier['phone']); ?></td>
                <td class="product-count-cell">
                  <span class="product-count">
                    <i class="fas fa-box"></i> <?php echo $supplier['product_count']; ?>
                  </span>
                </td>
                <td>
                  <span class="status-badge <?php echo htmlspecialchars($supplier['status']); ?>">
                    <?php echo ucfirst(htmlspecialchars($supplier['status'])); ?>
                  </span>
                </td>
                <td>
                  <div class="product-actions">
                    <button class="btn btn-small btn-details" data-supplier-id="<?php echo $supplier['id']; ?>">
                      <i class="fas fa-info-circle"></i> Details
                    </button>
                    <a href="/inventory/public/suppliers/edit/<?php echo $supplier['id']; ?>" class="btn btn-small">
                      <i class="fas fa-edit"></i> Edit
                    </a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Grid View -->
      <div class="suppliers-grid" id="grid-view" style="display: none;">
        <?php foreach ($suppliers as $supplier): ?>
          <div class="supplier-card <?php echo ($supplier['status'] ?? 'active') === 'inactive' ? 'inactive' : ''; ?>" data-supplier-id="<?php echo $supplier['id']; ?>">
            <div class="supplier-logo">
              <?php
              $logoSrc = (!empty($supplier['image'])) ? $baseUrl . '/' . htmlspecialchars($supplier['image']) : 'https://placehold.co/300x300';
              ?>
              <img src="<?php echo $logoSrc; ?>"
                alt="<?php echo htmlspecialchars($supplier['name']); ?>">
            </div>
            <div class="supplier-info">
              <h3><?php echo htmlspecialchars($supplier['name']); ?></h3>
              <div class="supplier-details">
                <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($supplier['email']); ?></p>
                <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($supplier['phone']); ?></p>
              </div>
              <div class="supplier-meta">
                <span class="product-count">
                  <i class="fas fa-box"></i> <?php echo $supplier['product_count'] ?? 0; ?>
                </span>
                <span class="status-badge <?php echo htmlspecialchars($supplier['status']); ?>">
                  <?php echo ucfirst(htmlspecialchars($supplier['status'])); ?>
                </span>
              </div>
              <div class="product-actions">
                <button class="btn btn-small btn-details" data-supplier-id="<?php echo $supplier['id']; ?>">
                  <i class="fas fa-info-circle"></i> Details
                </button>
                <a href="/inventory/public/suppliers/edit/<?php echo $supplier['id']; ?>" class="btn btn-small">
                  <i class="fas fa-edit"></i> Edit
                </a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="pagination-controls" style="<?php echo empty($suppliers) ? 'display: none;' : ''; ?>">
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
</div>

<!-- Add form for filter submission -->
<form action="/inventory/public/suppliers" method="GET" id="filter-form">
  <input type="hidden" name="show_active" id="show_active_input" value="<?= $filter['show_active'] ? '1' : '0' ?>">
  <input type="hidden" name="show_inactive" id="show_inactive_input" value="<?= $filter['show_inactive'] ? '1' : '0' ?>">

  <?php if (!empty($search)): ?>
    <input type="hidden" name="q" value="<?= htmlspecialchars($search) ?>">
  <?php endif; ?>

  <input type="hidden" name="per_page" id="per_page_input" value="<?= $_GET['per_page'] ?? 16 ?>">

  <!-- Add hidden inputs for sorting -->
  <?php if (isset($_GET['sort_column']) && isset($_GET['sort_direction'])): ?>
    <input type="hidden" name="sort_column" id="sort_column_input" value="<?= htmlspecialchars($_GET['sort_column']) ?>">
    <input type="hidden" name="sort_direction" id="sort_direction_input" value="<?= htmlspecialchars($_GET['sort_direction']) ?>">
  <?php endif; ?>
</form>

<!-- Supplier Details Modal -->
<div id="supplier-details-modal" class="modal-overlay" style="display: none;">
  <div class="modal-content supplier-details-modal">
    <div class="modal-header">
      <h2>Supplier Details</h2>
      <button class="modal-close" id="close-details-modal">
        <i class="fas fa-times"></i>
      </button>
    </div>
    <div class="modal-body" id="supplier-details-content">
      <div class="loading-spinner">
        <i class="fas fa-spinner fa-spin"></i>
        <p>Loading supplier details...</p>
      </div>
    </div>
  </div>
</div>

<?php
require_once __DIR__ . '/../../Helpers/SweetAlert.php';
?>
<script>
  <?php echo SweetAlert::render(); ?>
</script>
<script src="<?php echo $baseUrl; ?>/js/rows-per-page.js"></script>
<script src="<?php echo $baseUrl; ?>/js/selection-manager.js"></script>
<script src="<?php echo $baseUrl; ?>/js/delete-handler.js"></script>
<script src="<?php echo $baseUrl; ?>/js/toggle-view.js"></script>
<script src="<?php echo $baseUrl; ?>/js/filter-manager.js"></script>
<script src="<?php echo $baseUrl; ?>/js/ajax-search-handler.js"></script>
<script>
  window.gridSortConfig = {
    ajaxEndpoint: '/inventory/public/suppliers/search-ajax',
    entityType: 'suppliers',
    storagePrefix: 'supplier'
  };
</script>
<script src="<?php echo $baseUrl; ?>/js/grid-sort.js"></script>
<script src="<?php echo $baseUrl; ?>/js/grid-sort-init.js"></script>
<script src="<?php echo $baseUrl; ?>/js/mobile-header-drawer.js"></script>

<script>
  // Update mobile drawer JavaScript for suppliers
  document.addEventListener('DOMContentLoaded', function() {
    // Sync mobile search with desktop for suppliers
    const mobileSearchInput = document.getElementById('mobileSearchSuppliers');
    const desktopSearchInput = document.getElementById('searchSuppliers');

    if (mobileSearchInput && desktopSearchInput) {
      mobileSearchInput.addEventListener('input', function(e) {
        desktopSearchInput.value = e.target.value;
        desktopSearchInput.dispatchEvent(new Event('input'));
      });

      // Sync mobile search form submission
      const mobileSearchForm = document.getElementById('mobileSearchForm');
      if (mobileSearchForm) {
        mobileSearchForm.addEventListener('submit', function(e) {
          e.preventDefault();
          desktopSearchInput.value = mobileSearchInput.value;
          const searchForm = document.getElementById('searchForm');
          if (searchForm) {
            searchForm.submit();
          }
        });
      }
    }
  });
</script>

<script>
  // Add sort persistence for suppliers
  document.addEventListener('DOMContentLoaded', function() {
    // Load sort preferences from localStorage
    const sortColumn = localStorage.getItem("suppliersSortColumn");
    const sortDirection = localStorage.getItem("suppliersSortDirection");

    if (sortColumn && sortDirection) {
      const sortValue = sortColumn + '-' + sortDirection;

      // Update both sort dropdowns
      const tableSortSelect = document.getElementById('sort-select');
      const gridSortSelect = document.getElementById('grid-sort-select');

      if (tableSortSelect) {
        tableSortSelect.value = sortValue;
      }
      if (gridSortSelect) {
        gridSortSelect.value = sortValue;
      }

      // Update hidden inputs
      const sortColumnInput = document.getElementById('sort_column_input');
      const sortDirectionInput = document.getElementById('sort_direction_input');

      if (sortColumnInput) {
        sortColumnInput.value = sortColumn;
      }
      if (sortDirectionInput) {
        sortDirectionInput.value = sortDirection;
      }
    }

    // Save sort preferences when sort changes
    function saveSupplierSortPreferences() {
      const sortColumnInput = document.getElementById('sort_column_input');
      const sortDirectionInput = document.getElementById('sort_direction_input');

      if (sortColumnInput && sortDirectionInput) {
        localStorage.setItem("suppliersSortColumn", sortColumnInput.value);
        localStorage.setItem("suppliersSortDirection", sortDirectionInput.value);
      }
    }

    // Listen for sort changes
    const tableSortSelect = document.getElementById('sort-select');
    const gridSortSelect = document.getElementById('grid-sort-select');

    if (tableSortSelect) {
      tableSortSelect.addEventListener('change', function() {
        const [column, direction] = this.value.split('-');
        document.getElementById('sort_column_input').value = column;
        document.getElementById('sort_direction_input').value = direction;
        saveSupplierSortPreferences();
      });
    }

    if (gridSortSelect) {
      gridSortSelect.addEventListener('change', function() {
        const [column, direction] = this.value.split('-');
        document.getElementById('sort_column_input').value = column;
        document.getElementById('sort_direction_input').value = direction;
        saveSupplierSortPreferences();
      });
    }
  });
</script>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    try {
      // Initialize view controller
      new ViewController({
        storagePrefix: 'supplier'
      });

      // Initialize selection manager
      window.selectionManager = new SelectionManager({
        storagePrefix: 'supplier',
        deleteEndpoint: '/inventory/public/suppliers/bulk-delete',
        idAttribute: 'supplierId',
        tableRowSelector: '.suppliers-table tbody tr',
        cardSelector: '.supplier-card'
      });

      // Debug logging
      console.log('=== SUPPLIER SELECTION DEBUG ===');
      console.log('Total supplier rows in DOM:', document.querySelectorAll('.suppliers-table tbody tr').length);
      console.log('Total supplier cards in DOM:', document.querySelectorAll('.supplier-card').length);
      console.log('Table view display:', document.getElementById('table-view')?.style.display);
      console.log('Grid view display:', document.getElementById('grid-view')?.style.display);
      console.log('Current view preference:', localStorage.getItem('supplierPreferredView') || 'table');

      // Test one supplier element
      const firstRow = document.querySelector('.suppliers-table tbody tr');
      if (firstRow) {
        console.log('First supplier data-supplier-id:', firstRow.dataset.supplierId);
        console.log('First supplier offsetParent:', firstRow.offsetParent);
        console.log('First supplier visibility:', window.getComputedStyle(firstRow).display);
      }

      // Initialize rows per page
      new RowsPerPage({
        storagePrefix: 'supplier',
        onChange: function() {
          document.getElementById('per_page_input').value = this.getRowsPerPage();
          document.getElementById('filter-form').submit();
        }
      });

      // Initialize filter manager with supplier-specific settings
      window.filterManager = new FilterManager({
        storagePrefix: 'supplier',
        itemSelector: '.suppliers-table tbody tr, .suppliers-grid .supplier-card',
        containerSelector: '.content-wrapper',
        activeId: 'show-active',
        inactiveId: 'show-inactive',
        baseUrl: '<?php echo $baseUrl; ?>',
        noResultsSelector: '.no-results-message'
      });

      // Bind pagination events
      document.querySelectorAll('.pagination a[data-pagination]').forEach(function(link) {
        link.addEventListener('click', function(e) {
          e.preventDefault();

          const url = new URL(this.href);
          const page = url.searchParams.get('page');

          // Add the page parameter to the filter form
          const pageInput = document.createElement('input');
          pageInput.type = 'hidden';
          pageInput.name = 'page';
          pageInput.value = page;

          const filterForm = document.getElementById('filter-form');
          filterForm.appendChild(pageInput);
          filterForm.submit();
        });
      });

      // Initialize AJAX search handler
      new AjaxSearchHandler({
        searchInputSelector: '#searchSuppliers',
        searchEndpoint: '/inventory/public/suppliers/search-ajax',
        storagePrefix: 'supplier',
        paginationSelector: '.pagination',
        onBeforeSearch: function() {
          // Store current view
          currentView = localStorage.getItem('supplierPreferredView') || 'table';
        },
        onResultsReceived: function(data) {
          // Update suppliers
          if (data.suppliers) {
            // Get references to both no-results messages
            const filterNoResultsMessage = document.querySelector('.no-results-message');
            const searchNoResultsMessage = document.querySelector('.search-no-results-message');

            // Hide both no-results messages first
            if (filterNoResultsMessage) filterNoResultsMessage.style.display = 'none';
            if (searchNoResultsMessage) searchNoResultsMessage.style.display = 'none';

            const tableBody = document.querySelector('.suppliers-table tbody');
            const gridContainer = document.querySelector('.suppliers-grid');
            const tableWrapper = document.querySelector('.suppliers-table-wrapper');
            const contentWrapper = document.querySelector('.content-wrapper');
            const paginationControls = document.querySelector('.pagination-controls');
            const sortControls = document.getElementById('sort-controls');
            const gridSortControls = document.getElementById('grid-sort-controls');
            const selectionToolbar = document.querySelector('.selection-toolbar');
            const tableActions = document.querySelector('.table-actions');

            // Check if we have suppliers
            if (!data.suppliers.length) {
              // Hide both table and grid views
              if (tableWrapper) tableWrapper.style.display = 'none';
              if (gridContainer) gridContainer.style.display = 'none';

              // Hide sort controls, pagination, and toolbars for no search results
              // NOTE: We keep header actions visible as requested
              if (sortControls) sortControls.style.display = 'none';
              if (gridSortControls) gridSortControls.style.display = 'none';
              if (paginationControls) paginationControls.style.display = 'none';
              if (selectionToolbar) selectionToolbar.style.display = 'none';
              if (tableActions) tableActions.style.display = 'none';

              // Show "All items shown" when pagination is hidden
              const paginationLinks = document.querySelector('.pagination');
              if (paginationLinks) {
                paginationLinks.innerHTML = '<span class="pagination-info">All items shown</span>';
              }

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

            // Show sort controls, pagination, and toolbars when we have results
            if (sortControls) sortControls.style.display = '';
            if (paginationControls) paginationControls.style.display = '';
            if (selectionToolbar) selectionToolbar.style.display = '';
            if (tableActions) tableActions.style.display = '';

            // If we have results, respect the current view preference
            const currentView = localStorage.getItem('supplierPreferredView') || 'table';

            if (tableWrapper) {
              tableWrapper.style.display = currentView === 'table' ? '' : 'none';
            }

            if (gridContainer) {
              gridContainer.style.display = currentView === 'grid' ? 'grid' : 'none';
            }

            // Update table view
            if (tableBody) {
              tableBody.innerHTML = data.suppliers.map(supplier => `
              <tr data-supplier-id="${supplier.id}" class="${supplier.status === 'inactive' ? 'inactive' : ''}">
                <td class="supplier-logo">
                  <img src="${supplier.image ? window.filterManager.options.baseUrl + '/' + supplier.image : 'https://placehold.co/300x300'}" alt="${supplier.name}">
                </td>
                <td>${supplier.name}</td>
                <td>${supplier.email}</td>
                <td>${supplier.phone}</td>
                <td class="product-count-cell">
                  <span class="product-count">
                    <i class="fas fa-box"></i> ${supplier.product_count}
                  </span>
                </td>
                <td>
                  <span class="status-badge ${supplier.status}">
                    ${supplier.status.charAt(0).toUpperCase() + supplier.status.slice(1)}
                  </span>
                </td>
                <td>
                  <div class="product-actions">
                    <button class="btn btn-small btn-details" data-supplier-id="${supplier.id}">
                      <i class="fas fa-info-circle"></i> Details
                    </button>
                    <a href="/inventory/public/suppliers/edit/${supplier.id}" class="btn btn-small">
                      <i class="fas fa-edit"></i> Edit
                    </a>
                  </div>
                </td>
              </tr>
            `).join('');
            }

            // Update grid view
            if (gridContainer) {
              gridContainer.innerHTML = data.suppliers.map(supplier => `
              <div class="supplier-card ${supplier.status === 'inactive' ? 'inactive' : ''}" data-supplier-id="${supplier.id}">
                <div class="supplier-logo">
                  <img src="${supplier.image ? window.filterManager.options.baseUrl + '/' + supplier.image : 'https://placehold.co/300x300'}" alt="${supplier.name}">
                </div>
                <div class="supplier-info">
                  <h3>${supplier.name}</h3>
                  <div class="supplier-details">
                    <p><i class="fas fa-envelope"></i> ${supplier.email}</p>
                    <p><i class="fas fa-phone"></i> ${supplier.phone}</p>
                  </div>
                  <div class="supplier-meta">
                    <span class="product-count">
                      <i class="fas fa-box"></i> ${supplier.product_count}
                    </span>
                    <span class="status-badge ${supplier.status}">
                      ${supplier.status.charAt(0).toUpperCase() + supplier.status.slice(1)}
                    </span>
                  </div>
                  <div class="product-actions">
                    <button class="btn btn-small btn-details" data-supplier-id="${supplier.id}">
                      <i class="fas fa-info-circle"></i> Details
                    </button>
                    <a href="/inventory/public/suppliers/edit/${supplier.id}" class="btn btn-small">
                      <i class="fas fa-edit"></i> Edit
                    </a>
                  </div>
                </div>
              </div>
            `).join('');
            }

            // IMPORTANT: Check if we're in selection mode before replacing content
            const wasInSelectionMode = document.querySelector('.main')?.classList.contains('selection-mode');

            // Add a delay to ensure DOM is fully updated
            setTimeout(() => {
              // Rebind selection manager events safely
              if (window.selectionManager) {
                window.selectionManager.bindEvents();
              }

              // Re-bind supplier detail buttons after updating content
              if (window.bindSupplierDetailButtons) {
                window.bindSupplierDetailButtons();
              }

              // Restore selection mode if it was active
              if (wasInSelectionMode && window.selectionManager) {
                console.log("Restoring selection mode after search");

                if (typeof window.selectionManager.reapplySelectionMode === 'function') {
                  window.selectionManager.reapplySelectionMode();
                } else {
                  // Handle older versions that don't have the reapplySelectionMode method
                  console.log("Manual restoration of selection mode");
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
              }
            }, 100);

            // Update pagination if available
            if (data.pagination) {
              const paginationContainer = document.querySelector('.pagination');
              if (paginationContainer) {
                paginationContainer.innerHTML = data.pagination;

                // Rebind pagination events for the newly added pagination links
                setTimeout(function() {
                  document.querySelectorAll('.pagination a[data-pagination]').forEach(function(link) {
                    link.addEventListener('click', function(e) {
                      e.preventDefault();

                      const url = new URL(this.href);
                      const page = url.searchParams.get('page');

                      // Add the page parameter to the search input
                      const searchInput = document.getElementById('searchSuppliers');
                      const currentValue = searchInput.value;

                      // Trigger a search with the page parameter
                      const ajaxHandler = document.querySelector('#searchSuppliers').__ajaxHandler;
                      if (ajaxHandler) {
                        ajaxHandler.performSearch(currentValue, page);
                      }
                    });
                  });
                }, 0);
              }
            }
          }
        }
      });

      // Update hidden form fields when checkbox states change
      const applyFiltersButton = document.getElementById('apply-filters');
      if (applyFiltersButton) {
        applyFiltersButton.addEventListener('click', function() {
          // Get current checkbox states
          const showActive = document.getElementById('show-active').checked;
          const showInactive = document.getElementById('show-inactive').checked;

          // Update form values
          document.getElementById('show_active_input').value = showActive ? '1' : '0';
          document.getElementById('show_inactive_input').value = showInactive ? '1' : '0';

          // Save filter preferences
          saveSupplierFilterPreferences();

          // Submit the form
          document.getElementById('filter-form').submit();
        });
      }

      // Monitor changes to filter checkboxes
      const filterCheckboxes = document.querySelectorAll('#show-active, #show-inactive');
      filterCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
          // Enable apply button when changes are made
          if (applyFiltersButton) {
            applyFiltersButton.disabled = false;
          }
        });
      });

      // Clear filters button handler
      const clearFiltersButton = document.getElementById('clear-filters');
      if (clearFiltersButton) {
        clearFiltersButton.addEventListener('click', function() {
          document.getElementById('show_active_input').value = '1';
          document.getElementById('show_inactive_input').value = '1';

          // Clear filter preferences from localStorage
          clearSupplierFilterPreferences();

          document.getElementById('filter-form').submit();
        });
      }

      // Quick reset filter button handler
      const quickResetButton = document.getElementById('quick-reset-filter');
      if (quickResetButton) {
        quickResetButton.addEventListener('click', function() {
          document.getElementById('show_active_input').value = '1';
          document.getElementById('show_inactive_input').value = '1';

          // Clear filter preferences from localStorage
          clearSupplierFilterPreferences();

          document.getElementById('filter-form').submit();
        });
      }

      // Initialize supplier details modal
      initSupplierDetailsModal();

      // Filter persistence functions
      function loadSupplierFilterPreferences() {
        // Load filter preferences from localStorage
        const showActive = localStorage.getItem("suppliersShowActive");
        const showInactive = localStorage.getItem("suppliersShowInactive");

        if (showActive !== null) {
          document.getElementById('show-active').checked = showActive === "1";
          document.getElementById('show_active_input').value = showActive;
        }
        if (showInactive !== null) {
          document.getElementById('show-inactive').checked = showInactive === "1";
          document.getElementById('show_inactive_input').value = showInactive;
        }
      }

      function saveSupplierFilterPreferences() {
        // Save filter preferences to localStorage
        const showActive = document.getElementById('show-active').checked ? "1" : "0";
        const showInactive = document.getElementById('show-inactive').checked ? "1" : "0";

        localStorage.setItem("suppliersShowActive", showActive);
        localStorage.setItem("suppliersShowInactive", showInactive);
      }

      function clearSupplierFilterPreferences() {
        // Clear filter preferences from localStorage
        localStorage.removeItem("suppliersShowActive");
        localStorage.removeItem("suppliersShowInactive");
      }

      // Load filter preferences on page load
      loadSupplierFilterPreferences();
    } catch (error) {
      console.error('Error initializing components:', error);
    }
  });

  // Supplier Details Modal Functions
  function initSupplierDetailsModal() {
    const modal = document.getElementById('supplier-details-modal');
    const modalContent = document.getElementById('supplier-details-content');
    const closeButton = document.getElementById('close-details-modal');

    // Function to open modal and load supplier details
    function openSupplierDetails(supplierId) {
      modal.style.display = 'flex';
      document.body.classList.add('no-scroll');
      document.body.style.overflow = 'hidden';

      // Show loading state
      modalContent.innerHTML = `
        <div class="loading-spinner">
          <i class="fas fa-spinner fa-spin"></i>
          <p>Loading supplier details...</p>
        </div>
      `;

      // Fetch supplier details
      fetch(`/inventory/public/suppliers/details/${supplierId}`, {
          method: 'GET',
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/json'
          }
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            displaySupplierDetails(data.supplier);
          } else {
            modalContent.innerHTML = `
            <div class="error-message">
              <i class="fas fa-exclamation-triangle"></i>
              <p>Error: ${data.message}</p>
            </div>
          `;
          }
        })
        .catch(error => {
          console.error('Error fetching supplier details:', error);
          modalContent.innerHTML = `
          <div class="error-message">
            <i class="fas fa-exclamation-triangle"></i>
            <p>Failed to load supplier details. Please try again.</p>
          </div>
        `;
        });
    }

    // Function to display supplier details in modal
    function displaySupplierDetails(supplier) {
      modalContent.innerHTML = `
        <div class="supplier-details-grid">
          <div class="supplier-image-section">
            <img src="${supplier.image ? window.filterManager.options.baseUrl + '/' + supplier.image : 'https://placehold.co/400x400'}" 
                 alt="${supplier.name}" 
                 class="supplier-detail-image">
          </div>
          <div class="supplier-info-section">
            <div class="supplier-header">
              <h3>${supplier.name}</h3>
              <span class="status-badge ${supplier.status}">${supplier.status.charAt(0).toUpperCase() + supplier.status.slice(1)}</span>
            </div>
            
            <div class="supplier-meta-grid">
              <div class="meta-item">
                <label>Email:</label>
                <span>${supplier.email}</span>
              </div>
              <div class="meta-item">
                <label>Phone:</label>
                <span>${supplier.phone || 'Not provided'}</span>
              </div>
              <div class="meta-item">
                <label>Product Count:</label>
                <div class="product-count-detailed">
                  <span class="product-count-badge">
                    <i class="fas fa-box"></i> ${supplier.product_count} products
                  </span>
                </div>
              </div>
              ${supplier.created_at ? `
                <div class="meta-item">
                  <label>Created:</label>
                  <span>${new Date(supplier.created_at).toLocaleDateString()}</span>
                </div>
              ` : ''}
            </div>
            
            <div class="modal-actions">
              <a href="/inventory/public/suppliers/edit/${supplier.id}" class="btn btn-primary">
                <i class="fas fa-edit"></i> Edit Supplier
              </a>
              <button class="btn btn-danger" onclick="deleteSupplierFromModal(${supplier.id})">
                <i class="fas fa-trash"></i> Delete Supplier
              </button>
              <button class="btn btn-secondary" onclick="closeSupplierDetailsModal()">
                <i class="fas fa-times"></i> Close
              </button>
            </div>
          </div>
        </div>
      `;
    }

    // Function to close modal
    window.closeSupplierDetailsModal = function() {
      modal.style.display = 'none';
      document.body.classList.remove('no-scroll');
      document.body.style.overflow = '';
    };

    // Event listeners
    closeButton.addEventListener('click', window.closeSupplierDetailsModal);

    // Close modal when clicking outside
    modal.addEventListener('click', function(e) {
      if (e.target === modal) {
        window.closeSupplierDetailsModal();
      }
    });

    // Close modal with Escape key
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape' && modal.style.display === 'flex') {
        window.closeSupplierDetailsModal();
      }
    });

    // Bind to existing supplier detail buttons
    function bindSupplierDetailButtons() {
      document.querySelectorAll('.btn-details[data-supplier-id]').forEach(button => {
        button.addEventListener('click', function() {
          const supplierId = this.getAttribute('data-supplier-id');
          openSupplierDetails(supplierId);
        });
      });
    }

    // Initial binding
    bindSupplierDetailButtons();

    // Re-bind after dynamic content updates
    window.bindSupplierDetailButtons = bindSupplierDetailButtons;
  }

  // Function to delete supplier from modal (referenced in modal actions)
  window.deleteSupplierFromModal = function(supplierId) {
    // Close the modal first
    window.closeSupplierDetailsModal();

    // Use the unified delete handler with processing notifications
    handleDelete({
      itemId: supplierId,
      itemType: 'Supplier',
      deleteUrl: `/inventory/public/suppliers/delete/${supplierId}`,
      redirectUrl: '/inventory/public/suppliers',
      customErrorMessage: 'Cannot delete this supplier'
    });
  };

  // Check if we need to show the empty state immediately (if there are no suppliers)
  if (document.querySelectorAll('.suppliers-table tbody tr, .supplier-card').length === 0) {
    const noResultsMsg = document.querySelector('.no-results-message');
    const sortControls = document.getElementById('sort-controls');
    const gridSortControls = document.getElementById('grid-sort-controls');
    const paginationControls = document.querySelector('.pagination-controls');
    const selectionToolbar = document.querySelector('.selection-toolbar');
    const tableActions = document.querySelector('.table-actions');

    if (noResultsMsg) {
      noResultsMsg.style.display = 'block';

      // Hide both table and grid views
      const tableView = document.getElementById('table-view');
      const gridView = document.getElementById('grid-view');
      if (tableView) tableView.style.display = 'none';
      if (gridView) gridView.style.display = 'none';

      // Hide sort controls, pagination, and toolbars when no suppliers exist
      // NOTE: We keep header actions visible as requested
      if (sortControls) sortControls.style.display = 'none';
      if (gridSortControls) gridSortControls.style.display = 'none';
      if (paginationControls) paginationControls.style.display = 'none';
      if (selectionToolbar) selectionToolbar.style.display = 'none';
      if (tableActions) tableActions.style.display = 'none';
    }
  }
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>