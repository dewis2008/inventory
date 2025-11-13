<?php
$pageTitle = "Categories";
require_once __DIR__ . '/../layouts/header.php';
?>

<!-- Prevent browser caching for this page -->
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<meta http-equiv="Pragma" content="no-cache">
<meta http-equiv="Expires" content="0">

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/categories.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/shared-animations.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/filter.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/products-sort.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/category-details-modal.css">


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
              id="mobileSearchCategories"
              value="<?php echo htmlspecialchars($search ?? ''); ?>"
              placeholder="Search categories..."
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
          <a href="<?php echo $baseUrl; ?>/categories/new" class="btn btn-primary btn-block">
            <i class="fas fa-plus"></i> Add Category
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
            <input type="checkbox" id="mobile-show-active" <?php echo $filter['show_active'] ? 'checked' : ''; ?>>
            Show Active Categories
          </label>
          <label class="checkbox-wrapper">
            <input type="checkbox" id="mobile-show-inactive" <?php echo $filter['show_inactive'] ? 'checked' : ''; ?>>
            Show Inactive Categories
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
      <div class="mobile-drawer-section" id="mobile-sort-controls" style="<?php echo (empty($categories) || count($categories) === 0) ? 'display: none;' : 'display: block;'; ?>">
        <h4><i class="fas fa-sort"></i> Sort</h4>
        <select id="mobile-sort-select" class="sort-select">
          <option value="name-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'name' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Name (A-Z)</option>
          <option value="name-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'name' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Name (Z-A)</option>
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
      <h1>Categories</h1>
      <p>Manage your product categories</p>
    </div>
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

  <div class="table-actions" style="<?php echo empty($categories) ? 'display: none;' : ''; ?>">
    <button id="bulk-delete" class="btn btn-secondary" style="display: none;">
      <i class="fas fa-trash"></i> Delete Selected
    </button>
  </div>
  <div class="content-wrapper">
    <!-- Sort control for table view - always present but conditionally hidden -->
    <div id="sort-controls" class="grid-sorting" style="<?php echo empty($categories) ? 'display: none;' : 'display: flex;'; ?>">
      <div class="sort-dropdown">
        <label for="sort-select">Sort by:</label>
        <select id="sort-select" class="sort-select">
          <option value="name-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'name' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Name (A-Z)</option>
          <option value="name-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'name' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Name (Z-A)</option>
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
          <option value="product_count-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'product_count' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Products (Low to High)</option>
          <option value="product_count-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'product_count' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Products (High to Low)</option>
          <option value="status-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'status' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Status (A-Z)</option>
          <option value="status-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'status' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Status (Z-A)</option>
        </select>
      </div>
    </div>

    <!-- Empty state message containers -->
    <div class="no-results-message" style="display: <?php echo empty($categories) && empty($search) ? 'block' : 'none'; ?>;">
      <div class="empty-state-centered">
        <i class="fas fa-tags"></i>
        <p>No categories found</p>
      </div>
    </div>

    <!-- Search no results message container (initially hidden) -->
    <div class="search-no-results-message" style="display: none;">
      <div class="empty-state-centered">
        <i class="fas fa-search"></i>
        <p>No categories found matching your search</p>
      </div>
    </div>

    <?php if (!empty($categories)): ?>
      <!-- Table View -->
      <div class="categories-table-wrapper" id="table-view">
        <table class="categories-table">
          <thead>
            <tr>
              <th>Image</th>
              <th>
                Name
              </th>
              <th>
                Description
              </th>
              <th>
                Products
              </th>
              <th>
                Status
              </th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($categories as $category): ?>
              <tr data-category-id="<?php echo $category['id']; ?>" class="<?php echo ($category['status'] ?? 'active') === 'inactive' ? 'inactive' : ''; ?>">
                <td class="category-image">
                  <?php
                  $imageUrl = !empty($category['image']) ? htmlspecialchars($category['image']) : 'https://placehold.co/300x300';
                  // Add a unique parameter to prevent caching issues
                  if (!empty($category['image'])) {
                    $imageUrl .= '?v=' . time() . '&id=' . $category['id'];
                  }
                  ?>
                  <img src="<?php echo $imageUrl; ?>"
                    alt="<?php echo htmlspecialchars($category['name']); ?>"
                    onerror="this.src='https://placehold.co/300x300'">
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
                  <button class="btn btn-small category-details-btn" data-category-id="<?php echo $category['id']; ?>">
                    <i class="fas fa-info-circle"></i> Details
                  </button>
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
            <div class="category-image">
              <?php
              $imageUrl = !empty($category['image']) ? htmlspecialchars($category['image']) : 'https://placehold.co/300x300';
              // Add a unique parameter to prevent caching issues
              if (!empty($category['image'])) {
                $imageUrl .= '?v=' . time() . '&id=' . $category['id'];
              }
              ?>
              <img src="<?php echo $imageUrl; ?>"
                alt="<?php echo htmlspecialchars($category['name']); ?>"
                onerror="this.src='https://placehold.co/300x300'">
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
              <div class="product-actions">
                <button class="btn btn-small category-details-btn" data-category-id="<?php echo $category['id']; ?>">
                  <i class="fas fa-info-circle"></i> Details
                </button>
                <a href="/inventory/public/categories/edit/<?php echo $category['id']; ?>" class="btn btn-small">
                  <i class="fas fa-edit"></i> Edit
                </a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <!-- Selection toolbar -->
    <div class="selection-toolbar" style="<?php echo empty($categories) ? 'display: none;' : ''; ?>">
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

    <?php if (!empty($categories)): ?>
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
    <?php endif; ?>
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

  <!-- Add hidden inputs for sorting - always present for GridSorter -->
  <input type="hidden" name="sort_column" id="sort_column_input" value="<?= htmlspecialchars($_GET['sort_column'] ?? '') ?>">
  <input type="hidden" name="sort_direction" id="sort_direction_input" value="<?= htmlspecialchars($_GET['sort_direction'] ?? '') ?>">
</form>

<?php
require_once __DIR__ . '/../../Helpers/SweetAlert.php';
?>
<script>
  <?php echo SweetAlert::render(); ?>
</script>

<!-- Category Details Modal -->
<div id="category-details-modal" class="modal-overlay" style="display: none;">
  <div class="modal-content category-details-modal">
    <div class="modal-header">
      <h2>Category Details</h2>
      <button class="modal-close" id="close-details-modal">
        <i class="fas fa-times"></i>
      </button>
    </div>
    <div class="modal-body" id="category-details-content">
      <div class="loading-spinner">
        <i class="fas fa-spinner fa-spin"></i>
        <p>Loading category details...</p>
      </div>
    </div>
  </div>
</div>

<!-- Include the required scripts in the correct order -->
<script src="<?php echo $baseUrl; ?>/js/rows-per-page.js"></script>
<script src="<?php echo $baseUrl; ?>/js/selection-manager.js"></script>
<script src="<?php echo $baseUrl; ?>/js/delete-handler.js"></script>
<script src="<?php echo $baseUrl; ?>/js/toggle-view.js"></script>
<script src="<?php echo $baseUrl; ?>/js/filter-manager.js"></script>
<script src="<?php echo $baseUrl; ?>/js/ajax-search-handler.js"></script>
<script>
  window.gridSortConfig = {
    ajaxEndpoint: '/inventory/public/categories/search-ajax',
    entityType: 'categories',
    storagePrefix: 'category'
  };
</script>
<script src="<?php echo $baseUrl; ?>/js/grid-sort.js"></script>
<script src="<?php echo $baseUrl; ?>/js/grid-sort-init.js"></script>
<script src="<?php echo $baseUrl; ?>/js/mobile-header-drawer.js"></script>

<script>
  // Update mobile drawer JavaScript for categories
  document.addEventListener('DOMContentLoaded', function() {
    // Sync mobile search with desktop for categories
    const mobileSearchInput = document.getElementById('mobileSearchCategories');
    const desktopSearchInput = document.getElementById('searchCategories');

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

          // Validate the received data
          if (!data.categories || !Array.isArray(data.categories)) {
            console.error("Invalid categories data received:", data);
            return;
          }

          // Filter out any categories with invalid IDs
          const validCategories = data.categories.filter(category => {
            if (!category.id || isNaN(category.id) || category.id <= 0) {
              console.error("Category with invalid ID filtered out:", category);
              return false;
            }
            return true;
          });

          // Update data with valid categories only
          data.categories = validCategories;

          // Update the categories
          const tableBody = document.querySelector('.categories-table tbody');
          const gridContainer = document.querySelector('.categories-grid');
          const tableWrapper = document.querySelector('.categories-table-wrapper');
          const contentWrapper = document.querySelector('.content-wrapper');
          const sortControls = document.getElementById('sort-controls');
          const gridSortControls = document.getElementById('grid-sort-controls');
          const paginationControls = document.querySelector('.pagination-controls');
          const selectionToolbar = document.querySelector('.selection-toolbar');
          const tableActions = document.querySelector('.table-actions');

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

            // Hide sort controls, pagination, and toolbars for no search results
            // NOTE: We keep header actions visible as requested
            if (sortControls) sortControls.style.display = 'none';
            if (gridSortControls) gridSortControls.style.display = 'none';
            if (paginationControls) paginationControls.style.display = 'none';
            if (selectionToolbar) selectionToolbar.style.display = 'none';
            if (tableActions) tableActions.style.display = 'none';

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

          // Show sort controls, pagination, and toolbars when we have results
          if (sortControls) sortControls.style.display = 'flex';
          if (paginationControls) paginationControls.style.display = '';
          if (selectionToolbar) selectionToolbar.style.display = '';
          if (tableActions) tableActions.style.display = '';

          // If we have results, respect the current view preference
          if (tableWrapper) {
            tableWrapper.style.display = currentView === 'table' ? '' : 'none';
          }

          if (gridContainer) {
            gridContainer.style.display = currentView === 'grid' ? 'grid' : 'none';
          }

          // Update table view content
          if (tableBody) {
            tableBody.innerHTML = data.categories.map(category => {
              // Validate category data
              if (!category.id) {
                console.error('Category missing ID:', category);
                return '';
              }

              const imageUrl = category.image ?
                `${category.image}?v=${Date.now()}` :
                'https://placehold.co/300x300';

              return `
              <tr data-category-id="${category.id}" class="${category.status === 'inactive' ? 'inactive' : ''}">
                <td class="category-image">
                  <img src="${imageUrl}" alt="${category.name}" onerror="this.src='https://placehold.co/300x300'">
                </td>
                <td>${category.name}</td>
                <td class="description">${category.description || 'No description'}</td>
                <td class="product-count-cell">
                  <span class="product-count">
                    <i class="fas fa-box"></i> ${category.product_count || 0}
                  </span>
                </td>
                <td>
                  <span class="status-badge ${category.status}">
                    ${category.status.charAt(0).toUpperCase() + category.status.slice(1)}
                  </span>
                </td>
                <td>
                  <button class="btn btn-small category-details-btn" data-category-id="${category.id}">
                    <i class="fas fa-info-circle"></i> Details
                  </button>
                  <a href="/inventory/public/categories/edit/${category.id}" class="btn btn-small">
                    <i class="fas fa-edit"></i> Edit
                  </a>
                </td>
              </tr>
            `;
            }).filter(html => html !== '').join(''); // Filter out empty rows
          }

          // Update grid view content
          if (gridContainer) {
            gridContainer.innerHTML = data.categories.map(category => {
              // Validate category data
              if (!category.id) {
                console.error('Category missing ID:', category);
                return '';
              }

              const imageUrl = category.image ?
                `${category.image}?v=${Date.now()}` :
                'https://placehold.co/300x300';

              return `
        <div class="category-card ${category.status === 'inactive' ? 'inactive' : ''}" data-category-id="${category.id}">
          <div class="category-image">
            <img src="${imageUrl}" alt="${category.name}" onerror="this.src='https://placehold.co/300x300'">
          </div>
          <div class="category-info">
            <h3>${category.name}</h3>
            <p>${category.description || 'No description'}</p>
            <div class="category-meta">
              <span class="status-badge ${category.status}">
                ${category.status.charAt(0).toUpperCase() + category.status.slice(1)}
              </span>
            </div>
            <p class="product-count"><i class="fas fa-box"></i> ${category.product_count || 0} products</p>
            <div class="product-actions">
              <button class="btn btn-small category-details-btn" data-category-id="${category.id}">
                <i class="fas fa-info-circle"></i> Details
              </button>
              <a href="/inventory/public/categories/edit/${category.id}" class="btn btn-small">
                <i class="fas fa-edit"></i> Edit
              </a>
            </div>
          </div>
        </div>
        
      `;
            }).filter(html => html !== '').join(''); // Filter out empty cards
          }

          // Add a delay to ensure DOM is fully updated
          setTimeout(() => {
            // Rebind selection manager events safely
            if (window.selectionManager) {
              window.selectionManager.bindEvents();
            }

            // Rebind category detail button events
            if (typeof window.bindCategoryDetailButtons === 'function') {
              window.bindCategoryDetailButtons();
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
    } catch (error) {
      console.error('Error initializing components:', error);
    }
  });
</script>

<script>
  document.addEventListener('DOMContentLoaded', function() {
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

  // Check if we need to show the empty state immediately (if there are no categories)
  if (document.querySelectorAll('.categories-table tbody tr, .category-card').length === 0) {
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

      // Hide sort controls, pagination, and toolbars when no categories exist
      // NOTE: We keep header actions visible as requested
      if (sortControls) sortControls.style.display = 'none';
      if (gridSortControls) gridSortControls.style.display = 'none';
      if (paginationControls) paginationControls.style.display = 'none';
      if (selectionToolbar) selectionToolbar.style.display = 'none';
      if (tableActions) tableActions.style.display = 'none';
    }
  }
</script>

<script>
  // Check if we need to show the empty state immediately (if there are no categories)
  document.addEventListener('DOMContentLoaded', function() {
    const tableBody = document.querySelector('.categories-table tbody');
    const gridContainer = document.querySelector('.categories-grid');

    // Function to remove duplicate categories based on ID
    function removeDuplicateCategories() {
      const seenIds = new Set();

      // Remove duplicates from table view
      if (tableBody) {
        const rows = tableBody.querySelectorAll('tr[data-category-id]');
        rows.forEach(row => {
          const id = row.getAttribute('data-category-id');
          if (seenIds.has(id)) {
            console.log('Removing duplicate category row with ID:', id);
            row.remove();
          } else {
            seenIds.add(id);
          }
        });
      }

      // Reset seen IDs for grid view
      seenIds.clear();

      // Remove duplicates from grid view
      if (gridContainer) {
        const cards = gridContainer.querySelectorAll('.category-card[data-category-id]');
        cards.forEach(card => {
          const id = card.getAttribute('data-category-id');
          if (seenIds.has(id)) {
            console.log('Removing duplicate category card with ID:', id);
            card.remove();
          } else {
            seenIds.add(id);
          }
        });
      }
    }

    // Remove duplicates on page load
    removeDuplicateCategories();

    // Also check for duplicates after any AJAX updates
    const observer = new MutationObserver(function(mutations) {
      mutations.forEach(function(mutation) {
        if (mutation.type === 'childList' && mutation.addedNodes.length > 0) {
          // Check if new nodes contain category data
          const hasCategories = Array.from(mutation.addedNodes).some(node =>
            node.nodeType === Node.ELEMENT_NODE &&
            (node.matches('.category-card, tr[data-category-id]') ||
              node.querySelector && node.querySelector('.category-card, tr[data-category-id]'))
          );
          if (hasCategories) {
            setTimeout(removeDuplicateCategories, 100);
          }
        }
      });
    });

    // Observe changes to table and grid containers
    if (tableBody) observer.observe(tableBody, {
      childList: true,
      subtree: true
    });
    if (gridContainer) observer.observe(gridContainer, {
      childList: true,
      subtree: true
    });

    // Check for empty states - function implementation included above
    // The checkEmptyState functionality is already handled in the inline code above

    // Initialize category details modal
    initCategoryDetailsModal();
  });

  // Category Details Modal Functions
  function initCategoryDetailsModal() {
    const modal = document.getElementById('category-details-modal');
    const modalContent = document.getElementById('category-details-content');
    const closeButton = document.getElementById('close-details-modal');

    // Function to open modal and load category details
    function openCategoryDetails(categoryId) {
      modal.style.display = 'flex';
      document.body.classList.add('no-scroll');
      document.body.style.overflow = 'hidden';

      // Show loading state
      modalContent.innerHTML = `
        <div class="loading-spinner">
          <i class="fas fa-spinner fa-spin"></i>
          <p>Loading category details...</p>
        </div>
      `;

      // Fetch category details
      fetch(`/inventory/public/categories/details/${categoryId}`, {
          method: 'GET',
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/json'
          }
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            displayCategoryDetails(data.category);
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
          console.error('Error fetching category details:', error);
          modalContent.innerHTML = `
          <div class="error-message">
            <i class="fas fa-exclamation-triangle"></i>
            <p>Failed to load category details. Please try again.</p>
          </div>
        `;
        });
    }

    // Function to truncate description to a few sentences
    function truncateDescription(text) {
      if (!text) return '';

      // First, try to split by sentences (. ! ?)
      const sentences = text.match(/[^.!?]+[.!?]+/g);

      if (sentences && sentences.length > 0) {
        // Take first 2-3 sentences, max 200 characters
        let truncated = sentences.slice(0, 2).join(' ').trim();

        if (truncated.length > 200) {
          truncated = truncated.substring(0, 200).trim();
          // Make sure we don't cut in the middle of a word
          const lastSpace = truncated.lastIndexOf(' ');
          if (lastSpace > 0) {
            truncated = truncated.substring(0, lastSpace);
          }
          return truncated + '...';
        }

        // If we have more sentences, add ellipsis
        if (sentences.length > 2) {
          return truncated + '...';
        }

        return truncated;
      }

      // If no sentence endings found, just truncate at 200 chars
      if (text.length > 200) {
        let truncated = text.substring(0, 200).trim();
        const lastSpace = truncated.lastIndexOf(' ');
        if (lastSpace > 0) {
          truncated = truncated.substring(0, lastSpace);
        }
        return truncated + '...';
      }

      return text;
    }

    // Function to display category details in modal
    function displayCategoryDetails(category) {
      modalContent.innerHTML = `
        <div class="category-details-grid">
          <div class="category-image-section">
            <img src="${category.image || 'https://placehold.co/400x400'}" 
                 alt="${category.name}" 
                 class="category-detail-image">
          </div>
          <div class="category-info-section">
            <div class="category-header">
              <h3>${category.name}</h3>
              <span class="status-badge ${category.status}">${category.status.charAt(0).toUpperCase() + category.status.slice(1)}</span>
            </div>
            
            <div class="category-meta-grid">
              <div class="meta-item">
                <label>Product Count:</label>
                <div class="product-count-detailed">
                  <span class="product-count-badge">
                    <i class="fas fa-box"></i> ${category.product_count} products
                  </span>
                </div>
              </div>
              ${category.created_at ? `
                <div class="meta-item">
                  <label>Created:</label>
                  <span>${new Date(category.created_at).toLocaleDateString()}</span>
                </div>
              ` : ''}
            </div>
            
            ${category.description ? `
              <div class="category-description">
                <label>Description:</label>
                <p>${truncateDescription(category.description)}</p>
              </div>
            ` : ''}
            
            <div class="modal-actions">
              <a href="/inventory/public/categories/edit/${category.id}" class="btn btn-primary">
                <i class="fas fa-edit"></i> Edit Category
              </a>
              <button class="btn btn-danger" onclick="deleteCategoryFromModal(${category.id})">
                <i class="fas fa-trash"></i> Delete Category
              </button>
              <button class="btn btn-secondary" onclick="closeCategoryDetailsModal()">
                <i class="fas fa-times"></i> Close
              </button>
            </div>
          </div>
        </div>
      `;
    }

    // Function to close modal
    window.closeCategoryDetailsModal = function() {
      modal.style.display = 'none';
      document.body.classList.remove('no-scroll');
      document.body.style.overflow = '';
    };

    // Event listeners
    closeButton.addEventListener('click', window.closeCategoryDetailsModal);

    // Close modal when clicking outside
    modal.addEventListener('click', function(e) {
      if (e.target === modal) {
        window.closeCategoryDetailsModal();
      }
    });

    // Close modal with Escape key
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape' && modal.style.display === 'flex') {
        window.closeCategoryDetailsModal();
      }
    });

    // Bind to existing category detail buttons
    function bindCategoryDetailButtons() {
      document.querySelectorAll('.category-details-btn').forEach(button => {
        button.addEventListener('click', function() {
          const categoryId = this.getAttribute('data-category-id');
          openCategoryDetails(categoryId);
        });
      });
    }

    // Initial binding
    bindCategoryDetailButtons();

    // Re-bind after dynamic content updates
    window.bindCategoryDetailButtons = bindCategoryDetailButtons;
  }

  // Function to delete category from modal (referenced in modal actions)
  window.deleteCategoryFromModal = function(categoryId) {
    // Close the modal first
    window.closeCategoryDetailsModal();

    // Use the unified delete handler with processing notifications
    handleDelete({
      itemId: categoryId,
      itemType: 'Category',
      deleteUrl: `/inventory/public/categories/delete/${categoryId}`,
      redirectUrl: '/inventory/public/categories',
      customErrorMessage: 'Cannot delete this category'
    });
  };
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>