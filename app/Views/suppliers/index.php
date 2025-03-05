<?php
$pageTitle = "Suppliers";
require_once __DIR__ . '/../layouts/header.php';
?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/suppliers.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/shared-animations.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/filter.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/dom-refresh.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/pagination.css">

<div class="main">
  <div class="header">
    <h1>Suppliers</h1>
    <p>Manage your suppliers here</p>
    <div class="header-actions">
      <div class="search-wrapper">
        <form method="GET" id="searchForm" class="search-form">
          <div class="search-wrapper">
            <input type="text"
              name="search"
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
            <label class="checkbox-wrapper">
              <input type="checkbox" id="show-active" checked>
              <span class="checkbox-label">Show Active</span>
            </label>
            <label class="checkbox-wrapper">
              <input type="checkbox" id="show-inactive" checked>
              <span class="checkbox-label">Show Inactive</span>
            </label>
          </div>
          <button class="btn btn-small" id="clear-filters">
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

  <!-- Add selection toolbar -->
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

  <div class="table-actions">
    <button id="bulk-delete" class="btn btn-secondary" style="display: none;">
      <i class="fas fa-trash"></i> Delete Selected
    </button>
  </div>
  <div class="content-wrapper">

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
                <!-- Add selection indicator inside first td -->
                <div class="selection-indicator">
                  <i class="fas fa-check"></i>
                </div>
                <img src="<?php echo htmlspecialchars($supplier['logo'] ?: 'https://placehold.co/300x300'); ?>"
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
                <a href="/inventory/public/suppliers/edit/<?php echo $supplier['id']; ?>" class="btn btn-small">
                  <i class="fas fa-edit"></i> Edit
                </a>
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
          <!-- Add selection indicator at top level of card -->
          <div class="selection-indicator">
            <i class="fas fa-check"></i>
          </div>
          <div class="supplier-logo">
            <img src="<?php echo htmlspecialchars($supplier['logo'] ?: 'https://placehold.co/300x300'); ?>"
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
                <i class="fas fa-box"></i> <?php echo $supplier['product_count']; ?>
              </span>
              <span class="status-badge <?php echo htmlspecialchars($supplier['status']); ?>">
                <?php echo ucfirst(htmlspecialchars($supplier['status'])); ?>
              </span>
            </div>
            <a href="/inventory/public/suppliers/edit/<?php echo $supplier['id']; ?>" class="btn btn-small suppliers-btn">
              <i class="fas fa-edit"></i> Edit Supplier
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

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
</div>



<?php
require_once __DIR__ . '/../../Helpers/SweetAlert.php';
?>
<script>
  <?php echo SweetAlert::render(); ?>
</script>
<script src="<?php echo $baseUrl; ?>/js/search-handler.js"></script>
<script src="<?php echo $baseUrl; ?>/js/rows-per-page.js"></script>
<script src="<?php echo $baseUrl; ?>/js/selection-manager.js"></script>
<script src="<?php echo $baseUrl; ?>/js/toggle-view.js"></script>
<script src="<?php echo $baseUrl; ?>/js/filter-manager.js"></script>
<script src="<?php echo $baseUrl; ?>/js/auto-sync-manager.js"></script>
<script src="<?php echo $baseUrl; ?>/js/ajax-search-handler.js"></script>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    // Initialize view controller
    new ViewController({
      storagePrefix: 'supplier'
    });

    // Initialize selection manager with supplier-specific settings
    new SelectionManager({
      storagePrefix: 'supplier',
      deleteEndpoint: '/inventory/public/suppliers/bulk-delete',
      idAttribute: 'supplierId',
      tableRowSelector: '.suppliers-table tbody tr',
      cardSelector: '.supplier-card'
    });

    // Initialize rows per page
    new RowsPerPage({
      storagePrefix: 'supplier',
      onChange: function() {
        const searchInput = document.getElementById('searchSuppliers');
        if (searchInput) {
          const event = new Event('input');
          searchInput.dispatchEvent(event);
        }
      }
    });

    // Initialize filter manager with supplier-specific settings
    window.filterManager = new FilterManager({
      storagePrefix: 'supplier',
      itemSelector: '.suppliers-table tbody tr, .suppliers-grid .supplier-card',
      containerSelector: '.content-wrapper',
      activeId: 'show-active',
      inactiveId: 'show-inactive',
      baseUrl: '<?php echo $baseUrl; ?>'
    });

    // Move this line INSIDE the DOMContentLoaded event handler
    window.filterManager.bindPaginationEvents();

    // Initialize AJAX search handler
    new AjaxSearchHandler({
      searchInputSelector: '#searchSuppliers',
      searchEndpoint: '/inventory/public/suppliers/search-ajax',
      storagePrefix: 'supplier',
      paginationSelector: '.pagination',
      onResultsReceived: function(data) {
        // Update suppliers
        if (data.suppliers) {
          // Update table view
          const tableBody = document.querySelector('.suppliers-table tbody');
          if (tableBody) {
            tableBody.innerHTML = data.suppliers.map(supplier => `
              <tr>
                <td class="supplier-logo">
                  <div class="selection-indicator">
                    <i class="fas fa-check"></i>
                  </div>
                  <img src="${supplier.logo || 'https://placehold.co/300x300'}" alt="${supplier.name}">
                </td>
                <td>${supplier.name}</td>
                <td>${supplier.email}</td>
                <td>${supplier.phone}</td>
                <td>${supplier.product_count}</td>
                <td>
                  <span class="status-badge ${supplier.status}">
                    ${supplier.status.charAt(0).toUpperCase() + supplier.status.slice(1)}
                  </span>
                </td>
                <td>
                  <a href="/inventory/public/suppliers/edit/${supplier.id}" class="btn btn-small">
                    <i class="fas fa-edit"></i> Edit
                  </a>
                </td>
              </tr>
            `).join('');
          }

          // Update grid view
          const gridContainer = document.querySelector('.suppliers-grid');
          if (gridContainer) {
            gridContainer.innerHTML = data.suppliers.map(supplier => `
              <div class="supplier-card ${supplier.status === 'inactive' ? 'inactive' : ''}" data-supplier-id="${supplier.id}">
                <div class="selection-indicator">
                  <i class="fas fa-check"></i>
                </div>
                <div class="supplier-logo">
                  <img src="${supplier.logo || 'https://placehold.co/300x300'}" alt="${supplier.name}">
                </div>
                <div class="supplier-info">
                  <h3>${supplier.name}</h3>
                  <p class="supplier-email">${supplier.email}</p>
                  <p class="supplier-phone">${supplier.phone}</p>
                  <div class="supplier-meta">
                    <span class="product-count">${supplier.product_count} products</span>
                    <span class="status-badge ${supplier.status}">${supplier.status.charAt(0).toUpperCase() + supplier.status.slice(1)}</span>
                  </div>
                </div>
                <a href="/inventory/public/suppliers/edit/${supplier.id}" class="btn btn-small">
                  <i class="fas fa-edit"></i> Edit Supplier
                </a>
              </div>
            `).join('');
          }

          // Update pagination if available
          if (data.pagination) {
            const paginationContainer = document.querySelector('.pagination');
            if (paginationContainer) {
              paginationContainer.innerHTML = data.pagination;
            }
          }
        }
      }
    });

    // Existing code...
  });
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>