<?php include __DIR__ . '/../layouts/header.php'; ?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/suppliers.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/shared-animations.css">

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
        <button class="btn btn-icon" onclick="toggleView('table')" id="table-view-btn">
          <i class="fas fa-table"></i>
        </button>
        <button class="btn btn-icon" onclick="toggleView('grid')" id="grid-view-btn">
          <i class="fas fa-th"></i>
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
            <th><input type="checkbox" id="select-all"></th>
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
            <tr class="<?php echo ($supplier['status'] ?? 'active') === 'inactive' ? 'inactive' : ''; ?>" data-supplier-id="<?php echo $supplier['id']; ?>">
              <td>
                <input type="checkbox" class="supplier-checkbox" value="<?php echo $supplier['id']; ?>">
              </td>
              <td class="supplier-logo">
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
          <div class="checkmark"></div>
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

    <!-- Pagination -->
    <?php if (isset($pagination)): ?>
      <?php echo $pagination->render(); ?>
    <?php endif; ?>
  </div>
</div>

<script>
  function toggleView(viewType) {
    const tableView = document.getElementById('table-view');
    const gridView = document.getElementById('grid-view');
    const tableBtn = document.getElementById('table-view-btn');
    const gridBtn = document.getElementById('grid-view-btn');

    if (viewType === 'table') {
      tableView.style.display = 'block';
      gridView.style.display = 'none';
      tableBtn.classList.add('active');
      gridBtn.classList.remove('active');
      localStorage.setItem('suppliersPreferredView', 'table');
    } else {
      tableView.style.display = 'none';
      gridView.style.display = 'grid';
      gridBtn.classList.add('active');
      tableBtn.classList.remove('active');
      localStorage.setItem('suppliersPreferredView', 'grid');
    }
  }

  document.addEventListener('DOMContentLoaded', function() {
    const preferredView = localStorage.getItem('suppliersPreferredView') || 'table';
    toggleView(preferredView);
  });
</script>

<?php
require_once __DIR__ . '/../../Helpers/SweetAlert.php';
?>
<script>
  <?php echo SweetAlert::render(); ?>
</script>
<script src="<?php echo $baseUrl; ?>/js/search-handler.js"></script>
<script src="<?php echo $baseUrl; ?>/js/supplier-search.js"></script>
<script src="<?php echo $baseUrl; ?>/js/supplier-selection.js"></script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>