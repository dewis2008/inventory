<?php include __DIR__ . '/../layouts/header.php'; ?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/stock-movements.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/filter.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/pagination.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/buttons.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/shared-animations.css">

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
            data-current-page="<?php echo $pagination ? $pagination->getCurrentPage() : 1; ?>"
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
      <button class="btn btn-icon active" id="table-view-btn">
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
            <input type="checkbox" id="show-in" <?= $filter['show_in'] ? 'checked' : '' ?>>
            <span class="checkbox-label">Show In</span>
          </label>
          <label class="checkbox-wrapper">
            <input type="checkbox" id="show-out" <?= $filter['show_out'] ? 'checked' : '' ?>>
            <span class="checkbox-label">Show Out</span>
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

  <!-- Add form for filter submission -->
  <form action="/inventory/public/stock-movements" method="GET" id="filter-form">
    <input type="hidden" name="show_in" id="show_in_input" value="<?= $filter['show_in'] ? '1' : '0' ?>">
    <input type="hidden" name="show_out" id="show_out_input" value="<?= $filter['show_out'] ? '1' : '0' ?>">

    <?php if (!empty($search)): ?>
      <input type="hidden" name="q" value="<?= htmlspecialchars($search) ?>">
    <?php endif; ?>

    <input type="hidden" name="per_page" id="per_page_input" value="<?= $per_page ?>">
  </form>

  <!-- Add content-wrapper here -->
  <div class="content-wrapper">
    <!-- Empty state message containers -->
    <div class="no-results-message" style="display: <?php echo empty($movements) && empty($search) ? 'block' : 'none'; ?>;">
      <div class="empty-state-centered">
        <i class="fas fa-exchange-alt"></i>
        <p>No stock movements found</p>
      </div>
    </div>

    <!-- Search no results message container -->
    <div class="search-no-results-message" style="display: none;">
      <div class="empty-state-centered">
        <i class="fas fa-search"></i>
        <p>No movements found matching your search.</p>
      </div>
    </div>

    <?php if (!empty($movements)): ?>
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
            <?php if (isset($movements) && !empty($movements)): ?>
              <?php foreach ($movements as $movement): ?>
                <tr class="filterable-item movement-<?php echo htmlspecialchars($movement['type']); ?>" data-type="<?php echo htmlspecialchars($movement['type']); ?>">
                  <td><?php echo htmlspecialchars($movement['product_name'] ?? 'Unknown Product'); ?></td>
                  <td>
                    <span class="movement-type <?php echo htmlspecialchars($movement['type']); ?>">
                      <?php echo ucfirst(htmlspecialchars($movement['type'])); ?>
                    </span>
                  </td>
                  <td><?php echo htmlspecialchars($movement['quantity']); ?></td>
                  <td><?php echo htmlspecialchars($movement['reference'] ?? ''); ?></td>
                  <td><?php echo date('M j, Y g:i A', strtotime($movement['created_at'])); ?></td>
                  <td><?php echo htmlspecialchars($movement['notes'] ?? ''); ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Grid View -->
      <div class="movements-grid" id="grid-view" style="display: none;">
        <?php if (isset($movements) && !empty($movements)): ?>
          <?php foreach ($movements as $movement): ?>
            <div class="movement-card filterable-item movement-<?php echo htmlspecialchars($movement['type']); ?>" data-type="<?php echo htmlspecialchars($movement['type']); ?>">
              <div class="movement-header <?php echo htmlspecialchars($movement['type']); ?>">
                <span class="movement-type">
                  <i class="fas fa-<?php echo $movement['type'] === 'in' ? 'arrow-down' : 'arrow-up'; ?>"></i>
                  <?php echo ucfirst(htmlspecialchars($movement['type'])); ?>
                </span>
                <span class="movement-date">
                  <?php echo date('M j, Y', strtotime($movement['created_at'])); ?>
                </span>
              </div>
              <div class="movement-content">
                <h3><?php echo htmlspecialchars($movement['product_name'] ?? 'Unknown Product'); ?></h3>
                <p class="movement-quantity">
                  <?php echo $movement['type'] === 'in' ? '+' : '-'; ?><?php echo htmlspecialchars($movement['quantity']); ?> units
                </p>
                <p class="movement-reference"><?php echo htmlspecialchars($movement['reference'] ?? ''); ?></p>
                <p class="movement-notes"><?php echo htmlspecialchars($movement['notes'] ?? ''); ?></p>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <!-- Pagination -->
    <div class="pagination-controls" style="<?php echo empty($movements) ? 'display: none;' : ''; ?>">
      <select id="rows-per-page" class="rows-per-page-select">
        <option value="4" <?php echo ($per_page == 4) ? 'selected' : ''; ?>>4 per page</option>
        <option value="8" <?php echo ($per_page == 8) ? 'selected' : ''; ?>>8 per page</option>
        <option value="16" <?php echo ($per_page == 16) ? 'selected' : ''; ?>>16 per page</option>
        <option value="24" <?php echo ($per_page == 24) ? 'selected' : ''; ?>>24 per page</option>
        <option value="30" <?php echo ($per_page == 30) ? 'selected' : ''; ?>>30 per page</option>
      </select>
      <div class="pagination">
        <?php
        if (!isset($movements) || empty($movements)) {
          echo '<span class="pagination-info">No items to show</span>';
        } else if ($filtered_count <= $per_page) {
          echo '<span class="pagination-info">All items shown</span>';
        } else if (isset($pagination)) {
          // Add data attribute for AJAX pagination handling
          $paginationHtml = str_replace(
            '<a href="',
            '<a data-pagination href="',
            $pagination->render()
          );
          echo $paginationHtml;
        }
        ?>
      </div>
    </div>
  </div>

  <?php
  require_once __DIR__ . '/../../Helpers/SweetAlert.php';
  ?>
  <script>
    <?php echo SweetAlert::render(); ?>
  </script>

  <script src="<?php echo $baseUrl; ?>/js/toggle-view.js"></script>
  <script src="<?php echo $baseUrl; ?>/js/rows-per-page.js"></script>
  <script src="<?php echo $baseUrl; ?>/js/filter-manager.js"></script>
  <script src="<?php echo $baseUrl; ?>/js/ajax-search-handler.js"></script>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      // Handle view toggling
      window.toggleView = function(view) {
        const tableWrapper = document.querySelector('.movements-table-wrapper');
        const gridContainer = document.querySelector('.movements-grid');
        const tableViewBtn = document.getElementById('table-view-btn');
        const gridViewBtn = document.getElementById('grid-view-btn');

        // Store the current view preference
        localStorage.setItem('stockMovementsPreferredView', view);
        window.currentView = view;

        // Don't toggle views if we're showing no results
        if (window.noSearchResults) {
          // Just update button states
          if (tableViewBtn) tableViewBtn.classList.toggle('active', view === 'table');
          if (gridViewBtn) gridViewBtn.classList.toggle('active', view === 'grid');
          return;
        }

        // Toggle visibility based on selected view
        if (tableWrapper) {
          tableWrapper.style.display = view === 'table' ? '' : 'none';
        }
        if (gridContainer) {
          gridContainer.style.display = view === 'grid' ? 'grid' : 'none';
        }

        // Update button states
        if (tableViewBtn) tableViewBtn.classList.toggle('active', view === 'table');
        if (gridViewBtn) gridViewBtn.classList.toggle('active', view === 'grid');
      };

      // Add click handlers for view toggle buttons
      document.getElementById('table-view-btn').addEventListener('click', () => toggleView('table'));
      document.getElementById('grid-view-btn').addEventListener('click', () => toggleView('grid'));

      // Set initial view from localStorage or default to table
      const savedView = localStorage.getItem('stockMovementsPreferredView') || 'table';
      toggleView(savedView);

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

      // Update hidden form fields when checkbox states change
      const applyFiltersButton = document.getElementById('apply-filters');
      if (applyFiltersButton) {
        applyFiltersButton.addEventListener('click', function() {
          // Get current checkbox states
          const showIn = document.getElementById('show-in').checked;
          const showOut = document.getElementById('show-out').checked;

          // Update form values
          document.getElementById('show_in_input').value = showIn ? '1' : '0';
          document.getElementById('show_out_input').value = showOut ? '1' : '0';

          // Submit the form
          document.getElementById('filter-form').submit();
        });
      }

      // Monitor changes to filter checkboxes
      const filterCheckboxes = document.querySelectorAll('#show-in, #show-out');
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
          document.getElementById('show_in_input').value = '1';
          document.getElementById('show_out_input').value = '1';
          document.getElementById('filter-form').submit();
        });
      }

      // Quick reset filter button handler
      const quickResetButton = document.getElementById('quick-reset-filter');
      if (quickResetButton) {
        quickResetButton.addEventListener('click', function() {
          document.getElementById('show_in_input').value = '1';
          document.getElementById('show_out_input').value = '1';
          document.getElementById('filter-form').submit();
        });
      }

      // Initialize AJAX search handler
      new AjaxSearchHandler({
        searchInputSelector: '#searchMovements',
        searchEndpoint: '/inventory/public/stock-movements/search-ajax',
        storagePrefix: 'stockMovements',
        paginationSelector: '.pagination',
        noResultsSelector: '.no-results-message',
        onBeforeSearch: function() {
          window.currentView = localStorage.getItem('stockMovementsPreferredView') || 'table';
        },
        onResultsReceived: function(data) {
          if (data.movements) {
            const tableBody = document.querySelector('.movements-table tbody');
            const gridContainer = document.querySelector('.movements-grid');
            const tableWrapper = document.querySelector('.movements-table-wrapper');
            const paginationContainer = document.querySelector('.pagination-container');
            const paginationControls = document.querySelector('.pagination-controls');
            const rowsPerPage = document.querySelector('.rows-per-page-select');
            const pagination = document.querySelector('.pagination');

            // Get references to both no-results messages
            const filterNoResultsMessage = document.querySelector('.no-results-message');
            const searchNoResultsMessage = document.querySelector('.search-no-results-message');

            // Hide both no-results messages first
            if (filterNoResultsMessage) filterNoResultsMessage.style.display = 'none';
            if (searchNoResultsMessage) searchNoResultsMessage.style.display = 'none';

            if (!data.movements.length) {
              // Hide both table and grid views
              if (tableWrapper) tableWrapper.style.display = 'none';
              if (gridContainer) gridContainer.style.display = 'none';

              // Hide pagination controls for no search results
              // NOTE: We keep header actions visible as requested
              if (paginationControls) paginationControls.style.display = 'none';

              // Show the search-specific no results message
              if (searchNoResultsMessage) {
                searchNoResultsMessage.style.display = 'block';
              }

              if (pagination) {
                pagination.innerHTML = '<span class="pagination-info">No items to show</span>';
              }

              // Set the flag for no results
              window.noSearchResults = true;
              return;
            }

            // Clear the flag since we have results
            window.noSearchResults = false;

            // Show pagination controls when we have results
            if (paginationControls) paginationControls.style.display = '';

            // Update pagination based on total results
            if (pagination) {
              if (data.total <= data.movements.length) {
                pagination.innerHTML = '<span class="pagination-info">All items shown</span>';
              } else if (data.pagination) {
                pagination.innerHTML = data.pagination;
                // Bind pagination events
                pagination.querySelectorAll('[data-pagination]').forEach(link => {
                  link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const url = new URL(this.href);
                    const page = url.searchParams.get('page');
                    const params = new URLSearchParams(window.location.search);
                    params.set('page', page);
                    window.ajaxSearchHandler.performSearch(
                      params.get('q') || '',
                      parseInt(page),
                      parseInt(params.get('per_page') || 16)
                    );
                  });
                });
              }
            }

            // Rest of the existing view update logic...
            const currentView = window.currentView || 'table';

            if (tableWrapper) {
              tableWrapper.style.display = currentView === 'table' ? '' : 'none';
            }
            if (gridContainer) {
              gridContainer.style.display = currentView === 'grid' ? 'grid' : 'none';
            }

            const tableViewBtn = document.getElementById('table-view-btn');
            const gridViewBtn = document.getElementById('grid-view-btn');
            if (tableViewBtn) tableViewBtn.classList.toggle('active', currentView === 'table');
            if (gridViewBtn) gridViewBtn.classList.toggle('active', currentView === 'grid');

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

            if (data.pagination) {
              const paginationElement = document.querySelector('.pagination');
              if (paginationElement) {
                paginationElement.innerHTML = data.pagination;

                const paginationLinks = paginationElement.querySelectorAll('[data-pagination]');
                paginationLinks.forEach(link => {
                  link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const url = new URL(this.href);
                    const page = url.searchParams.get('page');

                    const params = new URLSearchParams(window.location.search);
                    params.set('page', page);

                    window.ajaxSearchHandler.performSearch(
                      params.get('q') || '',
                      parseInt(page),
                      parseInt(params.get('per_page') || 16)
                    );
                  });
                });
              }
            }
          }
        }
      });

      // Add unified pagination event handler
      document.querySelector('.pagination').addEventListener('click', function(e) {
        const paginationLink = e.target.closest('[data-pagination]');
        if (!paginationLink) return;

        e.preventDefault();
        const url = new URL(paginationLink.href);
        const page = url.searchParams.get('page');
        const searchQuery = document.getElementById('searchMovements').value;

        if (searchQuery) {
          // Handle search pagination
          window.ajaxSearchHandler.performSearch(
            searchQuery,
            parseInt(page),
            parseInt(document.getElementById('rows-per-page').value)
          );
        } else {
          // Handle regular pagination
          url.searchParams.set('per_page', document.getElementById('rows-per-page').value);
          window.location.href = url.toString();
        }
      });
    });

    // Check if we need to show the empty state immediately (if there are no movements)
    if (document.querySelectorAll('.movements-table tbody tr, .movement-card').length === 0) {
      const noResultsMsg = document.querySelector('.no-results-message');
      const paginationControls = document.querySelector('.pagination-controls');

      if (noResultsMsg) {
        noResultsMsg.style.display = 'block';

        // Hide both table and grid views  
        const tableView = document.getElementById('table-view');
        const gridView = document.getElementById('grid-view');
        if (tableView) tableView.style.display = 'none';
        if (gridView) gridView.style.display = 'none';

        // Hide pagination controls when no movements exist
        // NOTE: We keep header actions visible as requested
        if (paginationControls) paginationControls.style.display = 'none';
      }
    }
  </script>

  <?php include __DIR__ . '/../layouts/footer.php'; ?>