<?php include __DIR__ . '/../layouts/header.php'; ?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/stock-movements.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/filter.css">

<div class="main">
  <h1>Stock Movements</h1>
  <p>Track your inventory changes</p>

  <div class="header-actions">
    <div class="search-wrapper">
      <form id="searchForm" method="GET" class="search-form">
        <div class="search-wrapper">
          <input type="text"
            id="searchMovements"
            name="search"
            data-current-page="<?php echo $pagination->getCurrentPage(); ?>"
            value="<?php echo htmlspecialchars($search ?? ''); ?>"
            placeholder="Search movements..."
            class="search-input">
          <i class="fas fa-search search-icon"></i>
        </div>
      </form>
    </div>

    <div class="center-actions">
      <a href="/inventory/public/stock-movements/new" class="btn btn-primary">
        <i class="fas fa-plus"></i> Add Movement
      </a>
    </div>

    <div class="view-toggle">
      <button class="btn btn-icon active" onclick="toggleView('table')" id="table-view-btn">
        <i class="fas fa-table"></i>
      </button>
      <button class="btn btn-icon" onclick="toggleView('grid')" id="grid-view-btn">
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
            <input type="checkbox" id="show-in" checked>
            <span class="checkbox-label">Show In</span>
          </label>
          <label class="checkbox-wrapper">
            <input type="checkbox" id="show-out" checked>
            <span class="checkbox-label">Show Out</span>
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

  <!-- Table View -->
  <div class="movements-table-wrapper" id="table-view">
    <table class="movements-table">
      <thead>
        <tr>
          <th>Product</th>
          <th>Type</th>
          <th>Quantity</th>
          <th>Reference</th>
          <th>Date</th>
          <th>Notes</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($movements as $movement): ?>
          <tr class="filterable-item movement-<?php echo $movement['type']; ?>" data-type="<?php echo $movement['type']; ?>">
            <td><?php echo htmlspecialchars($movement['product_name']); ?></td>
            <td>
              <span class="movement-type <?php echo $movement['type']; ?>">
                <?php echo ucfirst($movement['type']); ?>
              </span>
            </td>
            <td><?php echo $movement['quantity']; ?></td>
            <td><?php echo htmlspecialchars($movement['reference']); ?></td>
            <td><?php echo date('M j, Y g:i A', strtotime($movement['created_at'])); ?></td>
            <td><?php echo htmlspecialchars($movement['notes']); ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Grid View -->
  <div class="movements-grid" id="grid-view" style="display: none;">
    <?php foreach ($movements as $movement): ?>
      <div class="movement-card filterable-item movement-<?php echo $movement['type']; ?>" data-type="<?php echo $movement['type']; ?>">
        <div class="movement-header <?php echo $movement['type']; ?>">
          <span class="movement-type">
            <i class="fas fa-<?php echo $movement['type'] === 'in' ? 'arrow-down' : 'arrow-up'; ?>"></i>
            <?php echo ucfirst($movement['type']); ?>
          </span>
          <span class="movement-date">
            <?php echo date('M j, Y', strtotime($movement['created_at'])); ?>
          </span>
        </div>
        <div class="movement-content">
          <h3><?php echo htmlspecialchars($movement['product_name']); ?></h3>
          <p class="movement-quantity">
            <?php echo $movement['type'] === 'in' ? '+' : '-'; ?><?php echo $movement['quantity']; ?> units
          </p>
          <p class="movement-reference"><?php echo htmlspecialchars($movement['reference']); ?></p>
          <p class="movement-notes"><?php echo htmlspecialchars($movement['notes']); ?></p>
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
      <option value="4">4 per page</option>
      <option value="8">8 per page</option>
      <option value="16" selected>16 per page</option>
      <option value="24">24 per page</option>
      <option value="30">30 per page</option>
    </select>
    <div class="pagination"></div>
  </div>
</div>

<?php
require_once __DIR__ . '/../../Helpers/SweetAlert.php';
?>
<script>
  <?php echo SweetAlert::render(); ?>
</script>

<script src="<?php echo $baseUrl; ?>/js/search-handler.js"></script>
<script src="<?php echo $baseUrl; ?>/js/stock-movement-search.js"></script>
<script src="<?php echo $baseUrl; ?>/js/toggle-view.js"></script>
<script src="<?php echo $baseUrl; ?>/js/rows-per-page.js"></script>
<script src="<?php echo $baseUrl; ?>/js/filter-manager.js"></script>
<script src="<?php echo $baseUrl; ?>/js/ajax-search-handler.js"></script>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    // Initialize rows per page
    new RowsPerPage({
      storagePrefix: 'stockMovements'
    });

    // Initialize filter manager
    window.filterManager = new FilterManager({
      storagePrefix: 'stockMovements',
      itemSelector: '.movement-card, tbody tr',
      customFilters: {
        showActive: 'show-in',
        showInactive: 'show-out'
      },
      baseUrl: '<?php echo $baseUrl; ?>'
    });

    // Initialize AJAX search handler
    new AjaxSearchHandler({
      searchInputSelector: '#searchMovements',
      searchEndpoint: '/inventory/public/stock-movements/search-ajax',
      storagePrefix: 'stockMovements',
      paginationSelector: '.pagination',
      onResultsReceived: function(data) {
        // Update stock movements
        if (data.movements) {
          // Update table view
          const tableBody = document.querySelector('.movements-table tbody');
          if (tableBody) {
            tableBody.innerHTML = data.movements.map(movement => `
              <tr class="filterable-item movement-${movement.type}" data-type="${movement.type}">
                <td>${movement.product_name}</td>
                <td>
                  <span class="movement-type ${movement.type}">
                    ${movement.type.charAt(0).toUpperCase() + movement.type.slice(1)}
                  </span>
                </td>
                <td>${movement.quantity}</td>
                <td>${movement.reference || ''}</td>
                <td>${new Date(movement.created_at).toLocaleDateString('en-US', { 
                  month: 'short', 
                  day: 'numeric', 
                  year: 'numeric',
                  hour: 'numeric',
                  minute: 'numeric',
                  hour12: true
                })}</td>
                <td>${movement.notes || ''}</td>
              </tr>
            `).join('');
          }

          // Update grid view
          const gridContainer = document.querySelector('.movements-grid');
          if (gridContainer) {
            gridContainer.innerHTML = data.movements.map(movement => `
              <div class="movement-card filterable-item movement-${movement.type}" data-type="${movement.type}">
                <div class="movement-header ${movement.type}">
                  <span class="movement-type">
                    <i class="fas fa-${movement.type === 'in' ? 'arrow-down' : 'arrow-up'}"></i>
                    ${movement.type.charAt(0).toUpperCase() + movement.type.slice(1)}
                  </span>
                  <span class="movement-date">
                    ${new Date(movement.created_at).toLocaleDateString('en-US', { 
                      month: 'short', 
                      day: 'numeric', 
                      year: 'numeric'
                    })}
                  </span>
                </div>
                <div class="movement-content">
                  <h3>${movement.product_name}</h3>
                  <p class="movement-quantity">
                    ${movement.type === 'in' ? '+' : '-'}${movement.quantity} units
                  </p>
                  <p class="movement-reference">${movement.reference || ''}</p>
                  <p class="movement-notes">${movement.notes || ''}</p>
                </div>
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

<?php include __DIR__ . '/../layouts/footer.php'; ?>