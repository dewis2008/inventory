<?php include __DIR__ . '/../layouts/header.php'; ?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/stock-movements.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/filter.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/pagination.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/buttons.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/shared-animations.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/products-sort.css">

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
              name="search"
              id="mobileSearchMovements"
              value="<?php echo htmlspecialchars($search ?? ''); ?>"
              placeholder="Search movements..."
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
          <a href="/inventory/public/stock-movements/new" class="btn btn-primary btn-block">
            <i class="fas fa-plus"></i> Add Movement
          </a>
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
            <input type="checkbox" id="mobile-show-in" <?= $filter['show_in'] ? 'checked' : '' ?>>
            <span class="checkbox-label">Show In</span>
          </label>
          <label class="checkbox-wrapper">
            <input type="checkbox" id="mobile-show-out" <?= $filter['show_out'] ? 'checked' : '' ?>>
            <span class="checkbox-label">Show Out</span>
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
      <div class="mobile-drawer-section" id="mobile-sort-controls" style="<?php echo empty($movements) ? 'display: none;' : 'display: block;'; ?>">
        <h4><i class="fas fa-sort"></i> Sort</h4>
        <select id="mobile-sort-select" class="sort-select">
          <option value="created_at-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'created_at' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Date (Newest First)</option>
          <option value="created_at-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'created_at' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Date (Oldest First)</option>
          <option value="product_name-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'product_name' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Product (A-Z)</option>
          <option value="product_name-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'product_name' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Product (Z-A)</option>
          <option value="type-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'type' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Type (In First)</option>
          <option value="type-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'type' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Type (Out First)</option>
          <option value="quantity-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'quantity' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Quantity (Low to High)</option>
          <option value="quantity-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'quantity' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Quantity (High to Low)</option>
          <option value="reference-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'reference' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Reference (A-Z)</option>
          <option value="reference-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'reference' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Reference (Z-A)</option>
        </select>
      </div>
    </div>
  </div>

  <!-- Mobile Header Drawer Overlay -->
  <div class="mobile-header-overlay"></div>

  <div class="header">
    <div class="header-title">
      <h1><i class="fas fa-exchange-alt"></i> Stock Movements</h1>
      <p>Track your inventory changes</p>
    </div>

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
      <!-- Sort dropdown for both views -->
      <div class="sort-dropdown" id="sort-controls" style="<?php echo (empty($movements) || count($movements) === 0) ? 'display: none;' : 'display: flex;'; ?>">
        <label for="sort-select">Sort by:</label>
        <select id="sort-select" class="sort-select">
          <option value="created_at-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'created_at' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Date (Newest First)</option>
          <option value="created_at-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'created_at' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Date (Oldest First)</option>
          <option value="product_name-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'product_name' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Product (A-Z)</option>
          <option value="product_name-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'product_name' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Product (Z-A)</option>
          <option value="type-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'type' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Type (In First)</option>
          <option value="type-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'type' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Type (Out First)</option>
          <option value="quantity-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'quantity' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Quantity (Low to High)</option>
          <option value="quantity-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'quantity' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Quantity (High to Low)</option>
          <option value="reference-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'reference' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Reference (A-Z)</option>
          <option value="reference-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'reference' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Reference (Z-A)</option>
        </select>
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
      <input type="hidden" name="sort_column" id="sort_column_input" value="<?= $_GET['sort_column'] ?? '' ?>">
      <input type="hidden" name="sort_direction" id="sort_direction_input" value="<?= $_GET['sort_direction'] ?? '' ?>">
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
          <p>No movements found matching your search</p>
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
                    <td>
                      <?php echo htmlspecialchars($movement['product_name'] ?? 'Unknown Product'); ?>
                      <?php if (!empty($movement['variation_attributes'])): ?>
                        <br><small style="color: #64748b;">Variation: <?php echo htmlspecialchars($movement['variation_attributes']); ?></small>
                      <?php endif; ?>
                    </td>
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
                  <h3>
                    <?php echo htmlspecialchars($movement['product_name'] ?? 'Unknown Product'); ?>
                    <?php if (!empty($movement['variation_attributes'])): ?>
                      <small style="display: block; color: #64748b; font-weight: normal; font-size: 0.9em; margin-top: 0.25rem;">Variation: <?php echo htmlspecialchars($movement['variation_attributes']); ?></small>
                    <?php endif; ?>
                  </h3>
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
    <script src="<?php echo $baseUrl; ?>/js/mobile-header-drawer.js"></script>

    <script>
      // Update mobile drawer JavaScript for stock movements
      document.addEventListener('DOMContentLoaded', function() {
        // Sync mobile search with desktop for stock movements
        const mobileSearchInput = document.getElementById('mobileSearchMovements');
        const desktopSearchInput = document.getElementById('searchMovements');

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

        // Sync mobile filters with desktop for stock movements (show-in, show-out)
        const mobileShowIn = document.getElementById('mobile-show-in');
        const mobileShowOut = document.getElementById('mobile-show-out');
        const desktopShowIn = document.getElementById('show-in');
        const desktopShowOut = document.getElementById('show-out');

        if (mobileShowIn && desktopShowIn) {
          mobileShowIn.addEventListener('change', function() {
            desktopShowIn.checked = mobileShowIn.checked;
            desktopShowIn.dispatchEvent(new Event('change'));
          });
        }

        if (mobileShowOut && desktopShowOut) {
          mobileShowOut.addEventListener('change', function() {
            desktopShowOut.checked = mobileShowOut.checked;
            desktopShowOut.dispatchEvent(new Event('change'));
          });
        }
      });
    </script>

    <script>
      document.addEventListener('DOMContentLoaded', function() {
        // Handle view toggling
        window.toggleView = function(view) {
          const tableWrapper = document.querySelector('.movements-table-wrapper');
          const gridContainer = document.querySelector('.movements-grid');
          const tableViewBtn = document.getElementById('table-view-btn');
          const gridViewBtn = document.getElementById('grid-view-btn');
          const mobileTableViewBtn = document.getElementById('mobile-table-view-btn');
          const mobileGridViewBtn = document.getElementById('mobile-grid-view-btn');

          // Store the current view preference
          localStorage.setItem('stockMovementsPreferredView', view);
          window.currentView = view;

          // Don't toggle views if we're showing no results
          if (window.noSearchResults) {
            // Just update button states
            if (tableViewBtn) tableViewBtn.classList.toggle('active', view === 'table');
            if (gridViewBtn) gridViewBtn.classList.toggle('active', view === 'grid');
            if (mobileTableViewBtn) mobileTableViewBtn.classList.toggle('active', view === 'table');
            if (mobileGridViewBtn) mobileGridViewBtn.classList.toggle('active', view === 'grid');
            return;
          }

          // Toggle visibility based on selected view
          if (tableWrapper) {
            tableWrapper.style.display = view === 'table' ? 'block' : 'none';
          }
          if (gridContainer) {
            gridContainer.style.display = view === 'grid' ? 'grid' : 'none';
          }

          // Update button states
          if (tableViewBtn) tableViewBtn.classList.toggle('active', view === 'table');
          if (gridViewBtn) gridViewBtn.classList.toggle('active', view === 'grid');
          if (mobileTableViewBtn) mobileTableViewBtn.classList.toggle('active', view === 'table');
          if (mobileGridViewBtn) mobileGridViewBtn.classList.toggle('active', view === 'grid');

          // Dispatch viewChanged event to close mobile drawer (handled by mobile-header-drawer.js)
          window.dispatchEvent(new CustomEvent('viewChanged', {
            detail: {
              view: view
            }
          }));
        };

        // Add click handlers for view toggle buttons
        document.getElementById('table-view-btn').addEventListener('click', () => toggleView('table'));
        document.getElementById('grid-view-btn').addEventListener('click', () => toggleView('grid'));

        // Add click handlers for mobile view toggle buttons
        const mobileTableViewBtn = document.getElementById('mobile-table-view-btn');
        const mobileGridViewBtn = document.getElementById('mobile-grid-view-btn');
        if (mobileTableViewBtn) {
          mobileTableViewBtn.addEventListener('click', () => toggleView('table'));
        }
        if (mobileGridViewBtn) {
          mobileGridViewBtn.addEventListener('click', () => toggleView('grid'));
        }

        // Set initial view from localStorage or default to table
        const localPreference = localStorage.getItem('stockMovementsPreferredView');
        const savedView = localPreference || 'table';
        toggleView(savedView);

        // Initialize rows per page
        new RowsPerPage({
          storagePrefix: 'stockMovements'
        });

        // Initialize custom filter manager for stock movements
        const stockMovementsFilterManager = {
          elements: {
            filterToggle: document.getElementById('filter-toggle'),
            filterDropdown: document.getElementById('filter-dropdown'),
            showIn: document.getElementById('show-in'),
            showOut: document.getElementById('show-out'),
            applyFilters: document.getElementById('apply-filters'),
            clearFilters: document.getElementById('clear-filters'),
            filterStatus: document.getElementById('filter-status'),
            quickResetFilter: document.getElementById('quick-reset-filter'),
            form: document.getElementById('filter-form')
          },

          init: function() {
            this.loadFilterPreferences();
            this.setupFilterToggle();
            this.setupFilterListeners();
            this.updateFilterStatus();
          },

          loadFilterPreferences: function() {
            // Load filter preferences from localStorage
            const showIn = localStorage.getItem("stockMovementsShowIn");
            const showOut = localStorage.getItem("stockMovementsShowOut");

            if (showIn !== null) {
              this.elements.showIn.checked = showIn === "1";
              document.getElementById('show_in_input').value = showIn;
            }
            if (showOut !== null) {
              this.elements.showOut.checked = showOut === "1";
              document.getElementById('show_out_input').value = showOut;
            }
          },

          saveFilterPreferences: function() {
            // Save filter preferences to localStorage
            const showIn = this.elements.showIn.checked ? "1" : "0";
            const showOut = this.elements.showOut.checked ? "1" : "0";

            localStorage.setItem("stockMovementsShowIn", showIn);
            localStorage.setItem("stockMovementsShowOut", showOut);
          },

          setupFilterToggle: function() {
            if (this.elements.filterToggle && this.elements.filterDropdown) {
              this.elements.filterToggle.addEventListener('click', () => {
                this.elements.filterDropdown.classList.toggle('active');
                // Close when clicked outside
                document.addEventListener('click', (e) => {
                  if (!this.elements.filterToggle.contains(e.target) &&
                    !this.elements.filterDropdown.contains(e.target)) {
                    this.elements.filterDropdown.classList.remove('active');
                  }
                }, {
                  once: true
                });
              });
            }
          },

          setupFilterListeners: function() {
            // Apply filters button
            if (this.elements.applyFilters) {
              this.elements.applyFilters.addEventListener('click', () => {
                const showIn = this.elements.showIn.checked;
                const showOut = this.elements.showOut.checked;

                // Update form values
                document.getElementById('show_in_input').value = showIn ? '1' : '0';
                document.getElementById('show_out_input').value = showOut ? '1' : '0';

                // Save filter preferences
                this.saveFilterPreferences();

                // Close dropdown
                this.elements.filterDropdown.classList.remove('active');

                // Update filter status before submitting
                this.updateFilterStatus();

                // Submit the form
                this.elements.form.submit();
              });
            }

            // Monitor changes to filter checkboxes
            const filterCheckboxes = [this.elements.showIn, this.elements.showOut];
            filterCheckboxes.forEach(checkbox => {
              if (checkbox) {
                checkbox.addEventListener('change', () => {
                  this.enableApplyButton();
                });
              }
            });

            // Clear filters button
            if (this.elements.clearFilters) {
              this.elements.clearFilters.addEventListener('click', () => {
                this.clearFilters();
              });
            }

            // Quick reset filter button
            if (this.elements.quickResetFilter) {
              this.elements.quickResetFilter.addEventListener('click', () => {
                this.clearFilters();
              });
            }
          },

          enableApplyButton: function() {
            if (!this.elements.applyFilters) return;

            const showIn = this.elements.showIn.checked;
            const showOut = this.elements.showOut.checked;
            const currentShowIn = document.getElementById('show_in_input').value === '1';
            const currentShowOut = document.getElementById('show_out_input').value === '1';

            const hasChanges = (showIn !== currentShowIn) || (showOut !== currentShowOut);
            this.elements.applyFilters.disabled = !hasChanges;
          },

          clearFilters: function() {
            // Reset checkboxes to show both
            if (this.elements.showIn) this.elements.showIn.checked = true;
            if (this.elements.showOut) this.elements.showOut.checked = true;

            // Update form values
            document.getElementById('show_in_input').value = '1';
            document.getElementById('show_out_input').value = '1';

            // Clear filter preferences from localStorage
            localStorage.removeItem("stockMovementsShowIn");
            localStorage.removeItem("stockMovementsShowOut");

            // Close dropdown
            this.elements.filterDropdown.classList.remove('active');

            // Update filter status
            this.updateFilterStatus();

            // Submit the form
            this.elements.form.submit();
          },

          updateFilterStatus: function() {
            const showIn = this.elements.showIn ? this.elements.showIn.checked :
              (document.getElementById('show_in_input').value === '1');
            const showOut = this.elements.showOut ? this.elements.showOut.checked :
              (document.getElementById('show_out_input').value === '1');

            // Filter is applied if not showing both types
            const isFiltered = !showIn || !showOut;

            // Update the filter status indicator
            if (this.elements.filterStatus) {
              this.elements.filterStatus.style.display = isFiltered ? 'flex' : 'none';
            }

            // Add visual indication to filter toggle
            if (this.elements.filterToggle) {
              if (isFiltered) {
                this.elements.filterToggle.classList.add('filtered');
              } else {
                this.elements.filterToggle.classList.remove('filtered');
              }
            }

            // Enable/disable apply button
            this.enableApplyButton();
          }
        };

        // Initialize the custom filter manager
        stockMovementsFilterManager.init();

        // Make it globally accessible
        window.filterManager = stockMovementsFilterManager;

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
              const mobileTableViewBtn = document.getElementById('mobile-table-view-btn');
              const mobileGridViewBtn = document.getElementById('mobile-grid-view-btn');
              if (tableViewBtn) tableViewBtn.classList.toggle('active', currentView === 'table');
              if (gridViewBtn) gridViewBtn.classList.toggle('active', currentView === 'grid');
              if (mobileTableViewBtn) mobileTableViewBtn.classList.toggle('active', currentView === 'table');
              if (mobileGridViewBtn) mobileGridViewBtn.classList.toggle('active', currentView === 'grid');

              if (tableBody) {
                tableBody.innerHTML = data.movements.map(movement => `
              <tr class="filterable-item movement-${movement.type}" data-type="${movement.type}">
                <td>
                  ${movement.product_name}
                  ${movement.variation_attributes ? `<br><small style="color: #64748b;">Variation: ${movement.variation_attributes}</small>` : ''}
                </td>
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
                  <h3>
                    ${movement.product_name}
                    ${movement.variation_attributes ? `<small style="display: block; color: #64748b; font-weight: normal; font-size: 0.9em; margin-top: 0.25rem;">Variation: ${movement.variation_attributes}</small>` : ''}
                  </h3>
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

    <script>
      window.gridSortConfig = {
        ajaxEndpoint: '/inventory/public/stock-movements/search-ajax',
        entityType: 'stockMovements',
        storagePrefix: 'stockMovements'
      };
    </script>
    <script src="<?php echo $baseUrl; ?>/js/grid-sort.js"></script>
    <script src="<?php echo $baseUrl; ?>/js/grid-sort-init.js"></script>

    <script>
      // Add sort persistence for stock movements
      document.addEventListener('DOMContentLoaded', function() {
        // Load sort preferences from localStorage
        const sortColumn = localStorage.getItem("stockMovementsSortColumn");
        const sortDirection = localStorage.getItem("stockMovementsSortDirection");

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
        function saveSortPreferences() {
          const sortColumnInput = document.getElementById('sort_column_input');
          const sortDirectionInput = document.getElementById('sort_direction_input');

          if (sortColumnInput && sortDirectionInput) {
            localStorage.setItem("stockMovementsSortColumn", sortColumnInput.value);
            localStorage.setItem("stockMovementsSortDirection", sortDirectionInput.value);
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
            saveSortPreferences();
          });
        }

        if (gridSortSelect) {
          gridSortSelect.addEventListener('change', function() {
            const [column, direction] = this.value.split('-');
            document.getElementById('sort_column_input').value = column;
            document.getElementById('sort_direction_input').value = direction;
            saveSortPreferences();
          });
        }
      });

      // Show loading indicator on page load
      window.addEventListener('load', function() {
        // Hide loading indicator when page is fully loaded
        const loadingIndicator = document.querySelector('.loading-indicator');
        if (loadingIndicator) {
          loadingIndicator.style.display = 'none';
        }
      });

      // Show loading indicator immediately
      (function() {
        if (!document.querySelector('.loading-indicator')) {
          const loadingIndicator = document.createElement('div');
          loadingIndicator.className = 'loading-indicator';
          loadingIndicator.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
          document.body.appendChild(loadingIndicator);
        }
        document.querySelector('.loading-indicator').style.display = 'flex';
      })();
    </script>

    <?php include __DIR__ . '/../layouts/footer.php'; ?>