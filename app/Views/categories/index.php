<?php
$pageTitle = "Categories";
include __DIR__ . '/../layouts/header.php';
?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/categories.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/shared-animations.css">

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
        <button class="btn btn-icon" onclick="toggleView('table')" id="table-view-btn">
          <i class="fas fa-table"></i>
        </button>
        <button class="btn btn-icon" onclick="toggleView('grid')" id="grid-view-btn">
          <i class="fas fa-th"></i>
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
            <!-- Remove checkbox column -->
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
            <tr class="<?php echo ($category['status'] ?? 'active') === 'inactive' ? 'inactive' : ''; ?>"
              data-category-id="<?php echo $category['id']; ?>">
              <!-- Remove checkbox cell -->
              <td class="category-image">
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
          data-category-id="<?php echo $category['id']; ?>"> <!-- Add data-category-id attribute -->
          <div class="checkmark"></div>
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

    <!-- Pagination -->
    <?php if (isset($pagination)): ?>
      <?php echo $pagination->render(); ?>
    <?php endif; ?>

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
  </div>
</div>

<script>
  function toggleView(viewType) {
    const tableView = document.getElementById('table-view');
    const gridView = document.getElementById('grid-view');
    const tableBtn = document.getElementById('table-view-btn');
    const gridBtn = document.getElementById('grid-view-btn');
    const toggleSelectionBtn = document.getElementById('toggle-selection');
    const selectionToolbar = document.querySelector('.selection-toolbar');

    // Exit selection mode if active
    if (document.querySelector('.selection-mode')) {
      // Reset selection mode state
      document.querySelectorAll('.selected').forEach(el => el.classList.remove('selected'));
      tableView?.classList.remove('selection-mode');
      gridView?.classList.remove('selection-mode');

      // Hide toolbar with animation
      if (selectionToolbar) {
        selectionToolbar.classList.remove('active');
        setTimeout(() => {
          selectionToolbar.style.display = 'none';
        }, 300);
      }
    }

    // Reset toggle selection button visibility
    requestAnimationFrame(() => {
      toggleSelectionBtn.style.display = "inline";
      toggleSelectionBtn.style.opacity = "1";
    });

    // Rest of toggle view code...
    if (viewType === 'table') {
      tableView.style.display = 'block';
      gridView.style.display = 'none';
      tableBtn.classList.add('active');
      gridBtn.classList.remove('active');
      localStorage.setItem('categoriesPreferredView', 'table');
    } else {
      tableView.style.display = 'none';
      gridView.style.display = 'grid';
      gridBtn.classList.add('active');
      tableBtn.classList.remove('active');
      localStorage.setItem('categoriesPreferredView', 'grid');
    }

    // Dispatch view change event
    window.dispatchEvent(new CustomEvent('viewChanged', {
      detail: {
        view: viewType
      }
    }));
  }

  // Load preferred view from localStorage
  document.addEventListener('DOMContentLoaded', function() {
    const preferredView = localStorage.getItem('categoriesPreferredView') || 'table';
    toggleView(preferredView);
  });
</script>

<?php
require_once __DIR__ . '/../../Helpers/SweetAlert.php';
?>
<script>
  <?php echo SweetAlert::render(); ?>
</script>

<!-- Replace the existing search JavaScript section with these script tags -->
<script src="<?php echo $baseUrl; ?>/js/search-handler.js"></script>
<script src="<?php echo $baseUrl; ?>/js/category-search.js"></script>

<!-- Add script before closing body tag -->
<script src="<?php echo $baseUrl; ?>/js/category-selection.js"></script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>