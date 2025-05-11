<?php
$pageTitle = "Categories";
require_once __DIR__ . '/../layouts/header.php';
?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/categories.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/shared-animations.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/filter.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/products-sort.css">

<div class="main">
  <div class="header">
    <h1>Categories</h1>
    <p>Manage your product categories</p>
    <!-- Header actions -->
    <div class="header-actions">
      <!-- Search form -->
      <div class="search-wrapper">
        <form id="searchForm" method="GET" class="search-form">
          <div class="search-wrapper">
            <input type="text" name="q" id="searchCategories"
              value="<?php echo htmlspecialchars($search ?? ''); ?>"
              placeholder="Search categories..."
              autocomplete="off"
              class="search-input">
            <i class="fas fa-search search-icon"></i>
          </div>
        </form>
      </div>

      <!-- Action buttons -->
      <div class="center-actions">
        <a href="<?php echo $baseUrl; ?>/categories/new" class="btn btn-primary">
          <i class="fas fa-plus"></i> Add Category
        </a>
        <button id="toggle-selection" class="btn btn-primary">
          <i class="fas fa-check-square"></i> Select Items
        </button>
      </div>

      <!-- View toggle buttons -->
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
                <input type="checkbox" id="show-active" <?= $filter['show_active'] ? 'checked' : '' ?>>
                Show Active Categories
              </label>

              <!-- Inactive checkbox -->
              <label class="checkbox-wrapper">
                <input type="checkbox" id="show-inactive" <?= $filter['show_inactive'] ? 'checked' : '' ?>>
                Show Inactive Categories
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

  <div class="table-actions">
    <button id="bulk-delete" class="btn btn-secondary" style="display: none;">
      <i class="fas fa-trash"></i> Delete Selected
    </button>
  </div>
  <div class="content-wrapper">
    <!-- Sort control for table view (mirrors products page) -->
    <div id="sort-controls" class="grid-sorting" style="display: flex; justify-content: flex-end; align-items: center; margin-bottom: 1rem;">
      <div class="sort-dropdown">
        <label for="sort-select">Sort by:</label>
        <select id="sort-select" class="sort-select">
          <option value="name-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'name' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Name (A-Z)</option>
          <option value="name-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'name' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Name (Z-A)</option>
          <option value="products-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'products' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Products (Low to High)</option>
          <option value="products-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'products' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Products (High to Low)</option>
          <option value="status-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'status' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Status (A-Z)</option>
          <option value="status-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'status' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Status (Z-A)</option>
        </select>
      </div>
    </div>

    <!-- Sort control for grid view -->
    <div id="grid-sort-controls" class="grid-sorting" style="display: flex; justify-content: flex-end; align-items: center; margin-bottom: 1rem;">
      <div class="sort-dropdown">
        <label for="grid-sort-select">Sort by:</label>
        <select id="grid-sort-select" class="sort-select">
          <option value="name-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'name' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Name (A-Z)</option>
          <option value="name-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'name' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Name (Z-A)</option>
          <option value="products-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'products' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Products (Low to High)</option>
          <option value="products-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'products' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Products (High to Low)</option>
          <option value="status-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'status' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Status (A-Z)</option>
          <option value="status-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'status' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Status (Z-A)</option>
        </select>
      </div>
    </div>

    <!-- Empty state message containers (initially hidden) -->
    <div class="no-results-message" style="display: none;">
      <div class="empty-state-centered">
        <i class="fas fa-filter"></i>
        <p>No categories match the current filters</p>
      </div>
    </div>

    <!-- Search no results message container (initially hidden) -->
    <div class="search-no-results-message" style="display: none;">
      <div class="empty-state-centered">
        <i class="fas fa-search"></i>
        <p>No categories found matching your search</p>
      </div>
    </div>

    <!-- Table View -->
    <div class="categories-table-wrapper" id="table-view">
      <table class="categories-table">
        <thead>
          <tr>
            <th>Image</th>
            <th class="sortable" data-column="name">
              Name
              <span class="sort-indicator">
                <?php if (isset($_GET['sort_column']) && $_GET['sort_column'] === 'name'): ?>
                  <i class="fas fa-sort-<?php echo $_GET['sort_direction'] === 'asc' ? 'up' : 'down'; ?>"></i>
                <?php else: ?>
                  <i class="fas fa-sort"></i>
                <?php endif; ?>
              </span>
            </th>
            <th class="sortable" data-column="description">
              Description
              <span class="sort-indicator">
                <?php if (isset($_GET['sort_column']) && $_GET['sort_column'] === 'description'): ?>
                  <i class="fas fa-sort-<?php echo $_GET['sort_direction'] === 'asc' ? 'up' : 'down'; ?>"></i>
                <?php else: ?>
                  <i class="fas fa-sort"></i>
                <?php endif; ?>
              </span>
            </th>
            <th class="sortable" data-column="products">
              Products
              <span class="sort-indicator">
                <?php if (isset($_GET['sort_column']) && $_GET['sort_column'] === 'products'): ?>
                  <i class="fas fa-sort-<?php echo $_GET['sort_direction'] === 'asc' ? 'up' : 'down'; ?>"></i>
                <?php else: ?>
                  <i class="fas fa-sort"></i>
                <?php endif; ?>
              </span>
            </th>
            <th class="sortable" data-column="status">
              Status
              <span class="sort-indicator">
                <?php if (isset($_GET['sort_column']) && $_GET['sort_column'] === 'status'): ?>
                  <i class="fas fa-sort-<?php echo $_GET['sort_direction'] === 'asc' ? 'up' : 'down'; ?>"></i>
                <?php else: ?>
                  <i class="fas fa-sort"></i>
                <?php endif; ?>
              </span>
            </th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($categories as $category): ?>
            <tr data-category-id="<?php echo $category['id']; ?>" class="<?php echo ($category['status'] ?? 'active') === 'inactive' ? 'inactive' : ''; ?>">
              <td class="category-image">
                <!-- Move selection indicator inside first td -->
                <div class="selection-indicator">
                  <i class="fas fa-check"></i>
                </div>
                <img src="<?php echo htmlspecialchars($category['image'] ?: 'https://placehold.co/300x300'); ?>"
                  alt="<?php echo htmlspecialchars($category['name']); ?>">
              </td>
              <td><?php echo htmlspecialchars($category['name']); ?></td>
              <td class="description"><?php echo htmlspecialchars($category['description']); ?></td>
              <td class="product-count-cell">
                <span class="product-count">
                  <i class="fas fa-box"></i> <?php echo $category['product_count']; ?>
                </span>
              </td>
              <td>
                <span class="status-badge <?php echo htmlspecialchars($category['status'] ?? 'active'); ?>">
                  <?php echo ucfirst(htmlspecialchars($category['status'] ?? 'active')); ?>
                </span>
              </td>
              <td>
                <a href="/inventory/public/categories/edit/<?php echo $category['id']; ?>" class="btn btn-small">
                  <i class="fas fa-edit"></i> Edit
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Grid View -->
    <div class="categories-grid" id="grid-view" style="display: none;">
      <?php foreach ($categories as $category): ?>
        <div class="category-card <?php echo ($category['status'] ?? 'active') === 'inactive' ? 'inactive' : ''; ?>"
          data-category-id="<?php echo $category['id']; ?>">
          <div class="selection-indicator">
            <i class="fas fa-check"></i>
          </div>
          <div class="category-image">
            <img src="<?php echo htmlspecialchars($category['image'] ?: 'https://placehold.co/300x300'); ?>"
              alt="<?php echo htmlspecialchars($category['name']); ?>">
          </div>
          <div class="category-info">
            <h3><?php echo htmlspecialchars($category['name']); ?></h3>
            <p><?php echo htmlspecialchars($category['description']); ?></p>
            <div class="category-meta">
              <span class="status-badge <?php echo htmlspecialchars($category['status'] ?? 'active'); ?>">
                <?php echo ucfirst(htmlspecialchars($category['status'] ?? 'active')); ?>
              </span>
            </div>
            <p class="product-count">Products: <?php echo htmlspecialchars($category['product_count']); ?></p>
            <a href="/inventory/public/categories/edit/<?php echo $category['id']; ?>" class="btn btn-small">
              <i class="fas fa-edit"></i> Edit Category
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Selection toolbar -->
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
</div>

<!-- Add form for filter submission, similar to products page -->
<form action="/inventory/public/categories" method="GET" id="filter-form">
  <input type="hidden" name="show_active" id="show_active_input" value="<?= $filter['show_active'] ? '1' : '0' ?>">
  <input type="hidden" name="show_inactive" id="show_inactive_input" value="<?= $filter['show_inactive'] ? '1' : '0' ?>">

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

<?php
require_once __DIR__ . '/../../Helpers/SweetAlert.php';
?>
<script>
  <?php echo SweetAlert::render(); ?>
</script>

<!-- Include the required scripts in the correct order -->
<script src="<?php echo $baseUrl; ?>/js/rows-per-page.js"></script>
<script src="<?php echo $baseUrl; ?>/js/selection-manager.js"></script>
<script src="<?php echo $baseUrl; ?>/js/toggle-view.js"></script>
<script src="<?php echo $baseUrl; ?>/js/filter-manager.js"></script>
<script src="<?php echo $baseUrl; ?>/js/ajax-search-handler.js"></script>
<script src="<?php echo $baseUrl; ?>/js/grid-sort.js"></script>
<script src="<?php echo $baseUrl; ?>/js/categories-grid-sort.js"></script>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    try {
      // Initialize view controller
      new ViewController({
        storagePrefix: 'category'
      });

      // Initialize selection manager
      window.selectionManager = new SelectionManager({
        storagePrefix: 'category',
        deleteEndpoint: '/inventory/public/categories/bulk-delete',
        idAttribute: 'categoryId',
        tableRowSelector: '.categories-table tbody tr',
        cardSelector: '.category-card'
      });

      // Initialize rows per page with a callback that triggers search or filter
      new RowsPerPage({
        storagePrefix: 'category',
        onChange: function() {
          // Update the hidden per_page input
          document.getElementById('per_page_input').value = this.getRowsPerPage();

          // If there's an active search, trigger the search handler
          const searchInput = document.getElementById('searchCategories');
          if (searchInput && searchInput.value.trim() && window.categorySearchHandler) {
            window.categorySearchHandler.performSearch(searchInput.value.trim());
          } else {
            // Otherwise submit the filter form
            document.getElementById('filter-form').submit();
          }
        }
      });

      // Initialize filter manager
      window.filterManager = new FilterManager({
        storagePrefix: 'category',
        itemSelector: '.categories-table tbody tr, .category-card',
        containerSelector: '.content-wrapper',
        baseUrl: '<?php echo $baseUrl; ?>',
        useFormSubmission: true
      });

      // Initialize AJAX search handler
      window.categorySearchHandler = new AjaxSearchHandler({
        searchInputSelector: '#searchCategories',
        searchEndpoint: '/inventory/public/categories/search-ajax',
        storagePrefix: 'category',
        paginationSelector: '.pagination',
        onResultsReceived: function(data) {
          console.log("Categories search results received:", data);

          // Update the categories
          const tableBody = document.querySelector('.categories-table tbody');
          const gridContainer = document.querySelector('.categories-grid');
          const tableWrapper = document.querySelector('.categories-table-wrapper');
          const contentWrapper = document.querySelector('.content-wrapper');

          // IMPORTANT: Check if we're in selection mode before replacing content
          const wasInSelectionMode = document.querySelector('.main')?.classList.contains('selection-mode');
          console.log("Selection mode was:", wasInSelectionMode ? "active" : "inactive");

          // Get references to both no-results messages
          const filterNoResultsMessage = document.querySelector('.no-results-message');
          const searchNoResultsMessage = document.querySelector('.search-no-results-message');

          // Hide both no-results messages first
          if (filterNoResultsMessage) filterNoResultsMessage.style.display = 'none';
          if (searchNoResultsMessage) searchNoResultsMessage.style.display = 'none';

          // Get current view preference
          const currentView = localStorage.getItem('categoryPreferredView') || 'table';

          // Check if we have categories
          if (!data.categories || data.categories.length === 0) {
            // Hide both views when no results
            if (tableWrapper) tableWrapper.style.display = 'none';
            if (gridContainer) gridContainer.style.display = 'none';

            // Show the search-specific no results message
            if (searchNoResultsMessage) {
              searchNoResultsMessage.style.display = 'block';
            }

            // Set a flag that we're showing no results
            window.noSearchResults = true;

            return; // Exit early, no need to update tables
          }

          // Clear the flag since we have results
          window.noSearchResults = false;
          window.skipTableUpdate = false;

          // If we have results, respect the current view preference
          if (tableWrapper) {
            tableWrapper.style.display = currentView === 'table' ? '' : 'none';
          }

          if (gridContainer) {
            gridContainer.style.display = currentView === 'grid' ? 'grid' : 'none';
          }

          // Update table view content
          if (tableBody) {
            tableBody.innerHTML = data.categories.map(category => `
              <tr data-category-id="${category.id}" class="${category.status === 'inactive' ? 'inactive' : ''}">
                <td class="category-image">
                  <div class="selection-indicator">
                    <i class="fas fa-check"></i>
                  </div>
                  <img src="${category.image || 'https://placehold.co/300x300'}" alt="${category.name}">
                </td>
                <td>${category.name}</td>
                <td class="description">${category.description || 'No description'}</td>
                <td class="product-count-cell">
                  <span class="product-count">
                    <i class="fas fa-box"></i> ${category.product_count}
                  </span>
                </td>
                <td>
                  <span class="status-badge ${category.status}">
                    ${category.status.charAt(0).toUpperCase() + category.status.slice(1)}
                  </span>
                </td>
                <td>
                  <a href="/inventory/public/categories/edit/${category.id}" class="btn btn-small">
                    <i class="fas fa-edit"></i> Edit
                  </a>
                </td>
              </tr>
            `).join('');
          }

          // Update grid view content
          if (gridContainer) {
            gridContainer.innerHTML = data.categories.map(category => `
        <div class="category-card ${category.status === 'inactive' ? 'inactive' : ''}" data-category-id="${category.id}">
          <div class="selection-indicator">
            <i class="fas fa-check"></i>
          </div>
          <div class="category-image">
            <img src="${category.image || 'https://placehold.co/300x300'}" alt="${category.name}">
          </div>
          <div class="category-info">
            <h3>${category.name}</h3>
            <p>${category.description || 'No description'}</p>
            <div class="category-meta">
              <span class="status-badge ${category.status}">
                ${category.status.charAt(0).toUpperCase() + category.status.slice(1)}
              </span>
            </div>
            <p class="product-count"><i class="fas fa-box"></i> ${category.product_count} products</p>
            <a href="/inventory/public/categories/edit/${category.id}" class="btn btn-small">
              <i class="fas fa-edit"></i> Edit Category
            </a>
          </div>
        </div>
        
      `).join('');
          }

          // Add a delay to ensure DOM is fully updated
          setTimeout(() => {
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
        }
      });

      // Handle sort functionality with AJAX
      const sortableHeaders = document.querySelectorAll('th.sortable');
      sortableHeaders.forEach(header => {
        header.addEventListener('click', function() {
          const column = this.dataset.column;
          let direction = 'asc';

          // Check if we're already sorting by this column
          const currentSortColumn = document.getElementById('sort_column_input');
          const currentSortDirection = document.getElementById('sort_direction_input');

          if (currentSortColumn && currentSortDirection) {
            if (currentSortColumn.value === column) {
              // Toggle direction if clicking on the same column
              direction = currentSortDirection.value === 'asc' ? 'desc' : 'asc';
            }

            // Update existing inputs
            currentSortColumn.value = column;
            currentSortDirection.value = direction;
          } else {
            // Create new inputs if they don't exist
            const columnInput = document.createElement('input');
            columnInput.type = 'hidden';
            columnInput.id = 'sort_column_input';
            columnInput.name = 'sort_column';
            columnInput.value = column;

            const directionInput = document.createElement('input');
            directionInput.type = 'hidden';
            directionInput.id = 'sort_direction_input';
            directionInput.name = 'sort_direction';
            directionInput.value = direction;

            const form = document.getElementById('filter-form');
            form.appendChild(columnInput);
            form.appendChild(directionInput);
          }

          // Update sort indicators visually
          updateSortIndicators(column, direction);

          // Show loading indicator
          showLoadingIndicator();

          // Get current filter and pagination parameters
          const params = new URLSearchParams();

          // Add sort parameters
          params.append('sort_column', column);
          params.append('sort_direction', direction);

          // Add filter parameters
          params.append('show_active', document.getElementById('show_active_input').value);
          params.append('show_inactive', document.getElementById('show_inactive_input').value);

          // Add search parameter if it exists
          const searchInput = document.getElementById('searchCategories');
          if (searchInput && searchInput.value.trim()) {
            params.append('q', searchInput.value.trim());
          }

          // Add per_page parameter
          params.append('per_page', document.getElementById('per_page_input').value);

          // Make AJAX request
          fetch('/inventory/public/categories/search-ajax?' + params.toString())
            .then(response => response.json())
            .then(data => {
              hideLoadingIndicator();

              if (data.success) {
                // Update the categories display
                updateCategoriesDisplay(data);
              } else {
                console.error('Error fetching sorted categories:', data.message);
                Swal.fire({
                  icon: 'error',
                  title: 'Sorting Error',
                  text: data.message || 'Failed to sort categories'
                });
              }
            })
            .catch(error => {
              hideLoadingIndicator();
              console.error('Error during sort AJAX request:', error);
              Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Failed to sort categories. Please try again.'
              });
            });
        });
      });

      // Function to show loading indicator
      function showLoadingIndicator() {
        // Create loading indicator if it doesn't exist
        if (!document.querySelector('.loading-indicator')) {
          const loadingIndicator = document.createElement('div');
          loadingIndicator.className = 'loading-indicator';
          loadingIndicator.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
          loadingIndicator.style.position = 'fixed';
          loadingIndicator.style.top = '50%';
          loadingIndicator.style.left = '50%';
          loadingIndicator.style.transform = 'translate(-50%, -50%)';
          loadingIndicator.style.background = 'rgba(255, 255, 255, 0.8)';
          loadingIndicator.style.padding = '20px';
          loadingIndicator.style.borderRadius = '5px';
          loadingIndicator.style.zIndex = '9999';
          loadingIndicator.style.display = 'flex';
          loadingIndicator.style.alignItems = 'center';
          loadingIndicator.style.gap = '10px';
          document.body.appendChild(loadingIndicator);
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

      // Function to update categories display after sorting
      function updateCategoriesDisplay(data) {
        const tableBody = document.querySelector('.categories-table tbody');
        const gridContainer = document.querySelector('.categories-grid');
        const tableWrapper = document.querySelector('.categories-table-wrapper');
        const currentView = localStorage.getItem('categoryPreferredView') || 'table';

        // Get references to no-results messages
        const filterNoResultsMessage = document.querySelector('.no-results-message');
        const searchNoResultsMessage = document.querySelector('.search-no-results-message');

        // Hide both no-results messages first
        if (filterNoResultsMessage) filterNoResultsMessage.style.display = 'none';
        if (searchNoResultsMessage) searchNoResultsMessage.style.display = 'none';

        if (!data.categories || data.categories.length === 0) {
          // Hide both table and grid views
          if (tableWrapper) tableWrapper.style.display = 'none';
          if (gridContainer) gridContainer.style.display = 'none';

          // Show the appropriate no results message
          const searchInput = document.getElementById('searchCategories');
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
          tableBody.innerHTML = data.categories.map(category => `
            <tr data-category-id="${category.id}" class="${category.status === 'inactive' ? 'inactive' : ''}">
              <td class="category-image">
                <div class="selection-indicator">
                  <i class="fas fa-check"></i>
                </div>
                <img src="${category.image || 'https://placehold.co/300x300'}" alt="${category.name}">
              </td>
              <td>${category.name}</td>
              <td class="description">${category.description || 'No description'}</td>
              <td class="product-count-cell">
                <span class="product-count">
                  <i class="fas fa-box"></i> ${category.product_count}
                </span>
              </td>
              <td>
                <span class="status-badge ${category.status}">
                  ${category.status.charAt(0).toUpperCase() + category.status.slice(1)}
                </span>
              </td>
              <td>
                <a href="/inventory/public/categories/edit/${category.id}" class="btn btn-small">
                  <i class="fas fa-edit"></i> Edit
                </a>
              </td>
            </tr>
          `).join('');
        }

        // Update grid view with sorted data
        if (gridContainer) {
          gridContainer.innerHTML = data.categories.map(category => `
            <div class="category-card ${category.status === 'inactive' ? 'inactive' : ''}" data-category-id="${category.id}">
              <div class="selection-indicator">
                <i class="fas fa-check"></i>
              </div>
              <div class="category-image">
                <img src="${category.image || 'https://placehold.co/300x300'}" alt="${category.name}">
              </div>
              <div class="category-info">
                <h3>${category.name}</h3>
                <p>${category.description || 'No description'}</p>
                <div class="category-meta">
                  <span class="status-badge ${category.status}">
                    ${category.status.charAt(0).toUpperCase() + category.status.slice(1)}
                  </span>
                </div>
                <p class="product-count"><i class="fas fa-box"></i> ${category.product_count} products</p>
                <a href="/inventory/public/categories/edit/${category.id}" class="btn btn-small">
                  <i class="fas fa-edit"></i> Edit Category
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

        // Rebind selection manager events
        if (window.selectionManager) {
          window.selectionManager.bindEvents();
        }

        // Rebind pagination events if filter manager is available
        if (window.filterManager && typeof window.filterManager.bindPaginationEvents === 'function') {
          window.filterManager.bindPaginationEvents();
        }
      }
    } catch (error) {
      console.error('Error initializing components:', error);
    }
  });
</script>

<script>
  document.addEventListener('DOMContentLoaded', function() {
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

    // Handle grid view sort dropdown
    const gridSortSelect = document.getElementById('grid-sort-select');
    if (gridSortSelect) {
      gridSortSelect.addEventListener('change', function() {
        const [column, direction] = this.value.split('-');

        // Update hidden form inputs for sorting
        let sortColumnInput = document.getElementById('sort_column_input');
        let sortDirectionInput = document.getElementById('sort_direction_input');

        // Create inputs if they don't exist
        if (!sortColumnInput) {
          sortColumnInput = document.createElement('input');
          sortColumnInput.type = 'hidden';
          sortColumnInput.id = 'sort_column_input';
          sortColumnInput.name = 'sort_column';
          document.getElementById('filter-form').appendChild(sortColumnInput);
        }

        if (!sortDirectionInput) {
          sortDirectionInput = document.createElement('input');
          sortDirectionInput.type = 'hidden';
          sortDirectionInput.id = 'sort_direction_input';
          sortDirectionInput.name = 'sort_direction';
          document.getElementById('filter-form').appendChild(sortDirectionInput);
        }

        // Set the values
        sortColumnInput.value = column;
        sortDirectionInput.value = direction;

        // Show loading indicator
        showLoadingIndicator();

        // Get current filter and pagination parameters
        const params = new URLSearchParams();

        // Add sort parameters
        params.append('sort_column', column);
        params.append('sort_direction', direction);

        // Add filter parameters
        params.append('show_active', document.getElementById('show_active_input').value);
        params.append('show_inactive', document.getElementById('show_inactive_input').value);

        // Add search parameter if it exists
        const searchInput = document.getElementById('searchCategories');
        if (searchInput && searchInput.value.trim()) {
          params.append('q', searchInput.value.trim());
        }

        // Add per_page parameter if it exists
        const perPageInput = document.getElementById('per_page_input');
        if (perPageInput) {
          params.append('per_page', perPageInput.value);
        }

        // Make AJAX request
        fetch('/inventory/public/categories/search-ajax?' + params.toString())
          .then(response => response.json())
          .then(data => {
            hideLoadingIndicator();

            if (data.success) {
              // Update the categories display
              updateCategoriesDisplay(data);
            } else {
              console.error('Error fetching sorted categories:', data.message);
              Swal.fire({
                icon: 'error',
                title: 'Sorting Error',
                text: data.message || 'Failed to sort categories'
              });
            }
          })
          .catch(error => {
            hideLoadingIndicator();
            console.error('Error during sort AJAX request:', error);
            Swal.fire({
              icon: 'error',
              title: 'Error',
              text: 'Failed to sort categories. Please try again.'
            });
          });
      });
    }

    // Clear filters button handler
    const clearFiltersButton = document.getElementById('clear-filters');
    if (clearFiltersButton) {
      clearFiltersButton.addEventListener('click', function() {
        document.getElementById('show_active_input').value = '1';
        document.getElementById('show_inactive_input').value = '1';
        document.getElementById('filter-form').submit();
      });
    }

    // Quick reset filter button handler
    const quickResetButton = document.getElementById('quick-reset-filter');
    if (quickResetButton) {
      quickResetButton.addEventListener('click', function() {
        document.getElementById('show_active_input').value = '1';
        document.getElementById('show_inactive_input').value = '1';
        document.getElementById('filter-form').submit();
      });
    }
  });
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>