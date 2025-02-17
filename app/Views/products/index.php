<?php
$pageTitle = "Products";
require_once __DIR__ . '/../layouts/header.php';
?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/products.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/shared-animations.css">

<div class="main">
  <div class="header">
    <h1>Products</h1>
    <p>Manage your products here</p>
    <div class="header-actions">
      <div class="search-wrapper">
        <form id="searchForm" method="GET" class="search-form">
          <div class="search-wrapper">
            <input type="text"
              name="search"
              id="searchProducts"
              value="<?php echo htmlspecialchars($search ?? ''); ?>"
              placeholder="Search products..."
              class="search-input">
            <i class="fas fa-search search-icon"></i>
          </div>
        </form>
      </div>

      <!-- Group action buttons together -->
      <div class="center-actions">
        <a href="/inventory/public/products/new" class="btn btn-primary">
          <i class="fas fa-plus"></i> Add Product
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




  <!-- Table View -->
  <div class="products-table-wrapper" id="table-view">
    <table class="products-table">
      <thead>
        <tr>
          <!-- Remove checkbox column -->
          <th>Image</th>
          <th>Name</th>
          <th>Category</th>
          <th>SKU</th>
          <th>Supplier</th>
          <th>Price</th>
          <th>Stock</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($products as $product): ?>
          <tr class="<?php echo ($product['status'] ?? 'active') === 'inactive' ? 'inactive' : ''; ?>"
            data-product-id="<?php echo $product['id']; ?>">
            <!-- Remove checkbox cell -->
            <td class="product-image">
              <img src="<?php echo htmlspecialchars($product['image'] ?: 'https://placehold.co/300x300'); ?>"
                alt="<?php echo htmlspecialchars($product['name']); ?>">
            </td>
            <td><?php echo htmlspecialchars($product['name']); ?></td>
            <td><?php echo htmlspecialchars($product['category_name']); ?></td>
            <td><span class="sku"><?php echo htmlspecialchars($product['sku']); ?></span></td>
            <td><?php echo htmlspecialchars($product['supplier_name'] ?? 'No Supplier'); ?></td>
            <td class="price">$<?php echo number_format($product['price'], 2); ?></td>
            <td class="stock-cell">
              <span class="stock-badge <?php echo ($product['stock'] <= 25) ? 'low-stock' : (($product['stock'] <= 50) ? 'medium-stock' : ''); ?>">
                <i class="fas fa-box"></i> <?php echo htmlspecialchars($product['stock'] ?? 0); ?>
                <?php if ($product['stock'] <= 25): ?>
                  <span class="reorder-warning">Low Stock</span>
                <?php elseif ($product['stock'] <= 50): ?>
                  <span class="medium-warning">Medium Stock</span>
                <?php elseif ($product['stock'] >= 50): ?>
                  <span class="instock-warning">In Stock</span>
                <?php endif; ?>
              </span>
            </td>
            <td>
              <span class="status-badge <?php echo htmlspecialchars($product['status']); ?>">
                <?php echo ucfirst(htmlspecialchars($product['status'])); ?>
              </span>
            </td>
            <td>
              <a href="/inventory/public/products/edit/<?php echo $product['id']; ?>" class="btn btn-small">
                <i class="fas fa-edit"></i> Edit
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Grid View -->
  <div class="products-grid" id="grid-view" style="display: none;">
    <?php foreach ($products as $product): ?>
      <div class="product-card <?php echo ($product['status'] ?? 'active') === 'inactive' ? 'inactive' : ''; ?>"
        data-product-id="<?php echo $product['id']; ?>">
        <div class="checkmark"></div>
        <div class="product-image">
          <img src="<?php echo htmlspecialchars($product['image'] ?: 'https://placehold.co/300x300'); ?>"
            alt="<?php echo htmlspecialchars($product['name']); ?>">
        </div>
        <div class="product-info">
          <span class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></span>
          <h3><?php echo htmlspecialchars($product['name']); ?></h3>
          <div class="product-meta">
            <span class="sku">SKU: <?php echo htmlspecialchars($product['sku']); ?></span>
            <span class="price">$<?php echo number_format($product['price'], 2); ?></span>
          </div>
          <p><?php echo htmlspecialchars($product['description']); ?></p>
          <div class="inventory-status">
            <div class="stock-bar">
              <div class="stock-level" data-stock="<?php echo $product['stock']; ?>"></div>
            </div>
            <div class="stock-info">
              <span class="stock-count"><?php echo $product['stock']; ?> in stock</span>
              <span class="stock-status-text"></span>
            </div>
          </div>
          <a href="/inventory/public/products/edit/<?php echo $product['id']; ?>" class="btn btn-small">
            <i class="fas fa-edit"></i> Edit Product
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

  <!-- Pagination -->
  <?php if (isset($pagination)): ?>
    <?php echo $pagination->render(); ?>
  <?php endif; ?>
</div>

<script src="<?php echo $baseUrl; ?>/js/stock-bars.js"></script>
<script>
  document.addEventListener('DOMContentLoaded', updateStockBars);

  function toggleView(viewType) {
    const tableView = document.getElementById('table-view');
    const gridView = document.getElementById('grid-view');
    const tableBtn = document.getElementById('table-view-btn');
    const gridBtn = document.getElementById('grid-view-btn');
    const toggleSelectionBtn = document.getElementById('toggle-selection');
    const mainContainer = document.querySelector('.main');

    // First, exit selection mode if active
    if (mainContainer.classList.contains('selection-mode')) {
      // Remove selection mode class
      mainContainer.classList.remove('selection-mode');

      // Reset all checkmarks
      document.querySelectorAll('.checkmark').forEach(checkmark => {
        checkmark.classList.remove('checked');
      });

      // Reset selection count
      document.querySelector('.selection-count').textContent = '0 items selected';

      // Hide selection toolbar
      document.querySelector('.selection-toolbar').style.display = 'none';
    }

    // Reset toggle selection button state
    toggleSelectionBtn.classList.remove('active');
    requestAnimationFrame(() => {
      toggleSelectionBtn.style.display = "inline-block";
      toggleSelectionBtn.style.opacity = "1";
    });

    // Rest of the view switching logic
    if (viewType === 'table') {
      tableView.style.display = 'block';
      gridView.style.display = 'none';
      tableBtn.classList.add('active');
      gridBtn.classList.remove('active');
      localStorage.setItem('productsPreferredView', 'table');
    } else {
      tableView.style.display = 'none';
      gridView.style.display = 'grid';
      gridBtn.classList.add('active');
      tableBtn.classList.remove('active');
      localStorage.setItem('productsPreferredView', 'grid');
    }

    // Dispatch view change event
    window.dispatchEvent(new CustomEvent('viewChanged', {
      detail: {
        view: viewType
      }
    }));
  }

  document.addEventListener('DOMContentLoaded', function() {
    const preferredView = localStorage.getItem('productsPreferredView') || 'table';
    toggleView(preferredView);
  });
</script>

<script src="<?php echo $baseUrl; ?>/js/search-handler.js"></script>
<script src="<?php echo $baseUrl; ?>/js/product-search.js"></script>
<script src="<?php echo $baseUrl; ?>/js/product-selection.js"></script>

<?php
require_once __DIR__ . '/../../Helpers/SweetAlert.php';
?>
<script>
  <?php echo SweetAlert::render(); ?>
</script>



<?php require_once __DIR__ . '/../layouts/footer.php'; ?>