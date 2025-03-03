<?php
$pageTitle = "Categories";
require_once __DIR__ . '/../layouts/header.php';
?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/categories.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/shared-animations.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/filter.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/dom-refresh.css">

<div class="main">
  <div class="header">
    <h1>Categories</h1>
    <p>Manage your categories here</p>
    <div class="header-actions">
      <div class="search-wrapper">
        <form id="searchForm" class="search-form">
          <div class="search-wrapper">
            <input type="text"
              name="search"
              id="searchCategories"
              value="<?php echo htmlspecialchars($search ?? ''); ?>"
              placeholder="Search categories..."
              class="search-input"
              autocomplete="off">
            <i class="fas fa-search search-icon"></i>
          </div>
        </form>
      </div>

      <!-- Group action buttons together -->
      <div class="center-actions">
        <a href="/inventory/public/categories/new" class="btn btn-primary">
          <i class="fas fa-plus"></i> Add Category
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



  <div class="table-actions">
    <button id="bulk-delete" class="btn btn-secondary" style="display: none;">
      <i class="fas fa-trash"></i> Delete Selected
    </button>
  </div>
  <div class="content-wrapper">


    <!-- Table View -->
    <div class="categories-table-wrapper" id="table-view">
      <table class="categories-table">
        <thead>
          <tr>
            <th>Image</th>
            <th>Name</th>
            <th>Description</th>
            <th>Products</th>
            <th>Status</th>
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

<!-- Include the required scripts in the correct order -->
<script src="<?php echo $baseUrl; ?>/js/search-handler.js"></script>
<script src="<?php echo $baseUrl; ?>/js/category-search.js"></script>
<script src="<?php echo $baseUrl; ?>/js/rows-per-page.js"></script>
<script src="<?php echo $baseUrl; ?>/js/selection-manager.js"></script>
<script src="<?php echo $baseUrl; ?>/js/toggle-view.js"></script>
<script src="<?php echo $baseUrl; ?>/js/filter-manager.js"></script>
<script src="<?php echo $baseUrl; ?>/js/auto-sync-manager.js"></script>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    // Initialize view controller
    new ViewController({
      storagePrefix: 'category'
    });

    // Initialize selection manager
    new SelectionManager({
      storagePrefix: 'category',
      deleteEndpoint: '/inventory/public/categories/bulk-delete',
      idAttribute: 'categoryId',
      tableRowSelector: '.categories-table tbody tr',
      cardSelector: '.category-card'
    });

    // Initialize rows per page
    new RowsPerPage({
      storagePrefix: 'category',
      onChange: function() {
        const searchInput = document.getElementById('searchCategories');
        if (searchInput) {
          const event = new Event('input');
          searchInput.dispatchEvent(event);
        }
      }
    });
  });

  window.filterManager = new FilterManager({
    storagePrefix: 'category',
    itemSelector: '.categories-table tbody tr, .categories-grid .category-card',
    containerSelector: '.content-wrapper',
    baseUrl: '<?php echo $baseUrl; ?>' // Add base URL from PHP
  });

  // Bind pagination events on initial load
  window.filterManager.bindPaginationEvents();
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>