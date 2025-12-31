<?php
$pageTitle = "Products";
require_once __DIR__ . '/../layouts/header.php';
?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/products.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/shared-animations.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/filter.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/pagination.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/products-sort.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/details-modal.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/product-details-modal.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/woocommerce.css">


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
              id="mobileSearchProducts"
              value="<?php echo htmlspecialchars($search ?? ''); ?>"
              placeholder="Search products..."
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
          <a href="<?php echo $baseUrl; ?>/products/new" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add Product
          </a>
          <button id="mobile-toggle-selection" class="btn btn-primary btn-block">
            <i class="fas fa-check-square"></i> Select Items
          </button>

          <?php if ($wooApiStatus['configured']): ?>
            <button
              class="btn woo-sync-toggle <?php echo $wooApiStatus['active'] ? 'btn-success' : 'btn-danger'; ?> btn-block"
              id="mobile-woo-sync-toggle"
              title="<?php echo htmlspecialchars($wooApiStatus['message']); ?>"
              data-inactive="<?php echo !$wooApiStatus['active'] ? '1' : '0'; ?>">
              <i class="fas fa-sync-alt"></i> WooCommerce
              <?php if (!$wooApiStatus['active']): ?>
                <i class="fas fa-exclamation-circle" style="margin-left: 4px;"></i>
              <?php endif; ?>
            </button>

            <?php if ($wooApiStatus['active']): ?>
              <div class="mobile-woo-sync-options" id="mobile-woo-sync-dropdown" style="display: none;">
                <button class="woo-sync-btn import-all btn-block" onclick="importAllFromWoo()">
                  <i class="fas fa-download"></i>
                  <div class="woo-sync-btn-content">
                    <span>Import All Products</span>
                    <small>Get all products from shop</small>
                  </div>
                </button>
                <button class="woo-sync-btn select-push btn-block" onclick="selectProductsToPush()">
                  <i class="fas fa-check-circle"></i>
                  <div class="woo-sync-btn-content">
                    <span>Select Products to Push</span>
                    <small>Choose what to send</small>
                  </div>
                </button>
                <button class="woo-sync-btn sync-all btn-block" onclick="syncAllToWoo()">
                  <i class="fas fa-upload"></i>
                  <div class="woo-sync-btn-content">
                    <span>Push All Products</span>
                    <small>Send all to shop</small>
                  </div>
                </button>
              </div>
            <?php endif; ?>
          <?php endif; ?>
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
            <span class="checkbox-label">Show Active</span>
          </label>
          <label class="checkbox-wrapper">
            <input type="checkbox" id="mobile-show-inactive" <?php echo $filter['show_inactive'] ? 'checked' : ''; ?>>
            <span class="checkbox-label">Show Inactive</span>
          </label>
          <label class="checkbox-wrapper">
            <input type="checkbox" id="mobile-show-published" <?php echo (!empty($filter['show_published'])) ? 'checked' : ''; ?>>
            <span class="checkbox-label">Show Published</span>
          </label>
          <label class="checkbox-wrapper">
            <input type="checkbox" id="mobile-show-draft" <?php echo (!empty($filter['show_draft'])) ? 'checked' : ''; ?>>
            <span class="checkbox-label">Show Draft</span>
          </label>
          <label class="checkbox-wrapper">
            <input type="checkbox" id="mobile-show-pending" <?php echo (!empty($filter['show_pending'])) ? 'checked' : ''; ?>>
            <span class="checkbox-label">Show Pending Review</span>
          </label>
          <label class="checkbox-wrapper">
            <input type="checkbox" id="mobile-show-low-stock" <?php echo ($filter['stock_status'] === 'low') ? 'checked' : ''; ?>>
            <span class="checkbox-label">Show Low Stock Only</span>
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
      <div class="mobile-drawer-section" id="mobile-sort-controls" style="<?php echo (empty($products) || count($products) === 0) ? 'display: none;' : 'display: block;'; ?>">
        <h4><i class="fas fa-sort"></i> Sort</h4>
        <select id="mobile-sort-select" class="sort-select">
          <option value="name-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'name' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Name (A-Z)</option>
          <option value="name-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'name' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Name (Z-A)</option>
          <option value="price-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'price' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Price (Low to High)</option>
          <option value="price-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'price' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Price (High to Low)</option>
          <option value="stock-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'stock' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Stock (Low to High)</option>
          <option value="stock-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'stock' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Stock (High to Low)</option>
          <option value="category-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'category' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Category (A-Z)</option>
          <option value="category-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'category' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Category (Z-A)</option>
          <option value="sku-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'sku' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>SKU (A-Z)</option>
          <option value="sku-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'sku' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>SKU (Z-A)</option>
          <option value="supplier-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'supplier' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Supplier (A-Z)</option>
          <option value="supplier-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'supplier' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Supplier (Z-A)</option>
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
      <h1><i class="fas fa-box"></i> Products</h1>
      <p>Manage your inventory products</p>
    </div>
    <div class="header-actions">
      <div class="search-wrapper">
        <form id="searchForm" method="GET" class="search-form">
          <div class="search-wrapper">
            <input type="text"
              name="q"
              id="searchProducts"
              value="<?php echo htmlspecialchars($search ?? ''); ?>"
              placeholder="Search products..."
              autocomplete="off"
              class="search-input">
            <i class="fas fa-search search-icon"></i>
          </div>
        </form>
      </div>

      <!-- Group action buttons together -->
      <div class="center-actions">
        <a href="<?php echo $baseUrl; ?>/products/new" class="btn btn-primary">
          <i class="fas fa-plus"></i> Add Product
        </a>
        <button id="toggle-selection" class="btn btn-primary">
          <i class="fas fa-check-square"></i> Select Items
        </button>

        <!-- WooCommerce Sync Buttons -->
        <?php if ($wooApiStatus['configured']): ?>
          <div class="woo-sync-dropdown-wrapper">
            <button
              class="btn woo-sync-toggle <?php echo $wooApiStatus['active'] ? 'btn-success' : 'btn-danger'; ?>"
              id="woo-sync-toggle"
              title="<?php echo htmlspecialchars($wooApiStatus['message']); ?>"
              data-inactive="<?php echo !$wooApiStatus['active'] ? '1' : '0'; ?>">
              <i class="fas fa-sync-alt"></i> WooCommerce
              <?php if (!$wooApiStatus['active']): ?>
                <i class="fas fa-exclamation-circle" style="margin-left: 4px;"></i>
              <?php endif; ?>
            </button>

            <?php if ($wooApiStatus['active']): ?>
              <div class="woo-sync-dropdown" id="woo-sync-dropdown">
                <div class="woo-sync-header">
                  <h4><i class="fas fa-shopping-cart"></i> WooCommerce Sync</h4>
                </div>
                <div class="woo-sync-options">
                  <button class="woo-sync-btn import-all" onclick="importAllFromWoo()">
                    <i class="fas fa-download"></i>
                    <div class="woo-sync-btn-content">
                      <span>Import All Products</span>
                      <small>Get all products from shop</small>
                    </div>
                  </button>

                  <button class="woo-sync-btn select-push" onclick="selectProductsToPush()">
                    <i class="fas fa-check-circle"></i>
                    <div class="woo-sync-btn-content">
                      <span>Select Products to Push</span>
                      <small>Choose what to send</small>
                    </div>
                  </button>

                  <button class="woo-sync-btn sync-all" onclick="syncAllToWoo()">
                    <i class="fas fa-upload"></i>
                    <div class="woo-sync-btn-content">
                      <span>Push All Products</span>
                      <small>Send all to shop</small>
                    </div>
                  </button>
                </div>
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>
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
              <!-- Active checkbox -->
              <label class="checkbox-wrapper">
                <input type="checkbox" id="show-active" <?php echo $filter['show_active'] ? 'checked' : ''; ?>>
                <span class="checkbox-label">Show Active</span>
              </label>

              <!-- Inactive checkbox -->
              <label class="checkbox-wrapper">
                <input type="checkbox" id="show-inactive" <?php echo $filter['show_inactive'] ? 'checked' : ''; ?>>
                <span class="checkbox-label">Show Inactive</span>
              </label>

              <!-- WooCommerce statuses -->
              <label class="checkbox-wrapper">
                <input type="checkbox" id="show-published" <?php echo (!empty($filter['show_published'])) ? 'checked' : ''; ?>>
                <span class="checkbox-label">Show Published</span>
              </label>

              <label class="checkbox-wrapper">
                <input type="checkbox" id="show-draft" <?php echo (!empty($filter['show_draft'])) ? 'checked' : ''; ?>>
                <span class="checkbox-label">Show Draft</span>
              </label>

              <label class="checkbox-wrapper">
                <input type="checkbox" id="show-pending" <?php echo (!empty($filter['show_pending'])) ? 'checked' : ''; ?>>
                <span class="checkbox-label">Show Pending Review</span>
              </label>

              <!-- Low stock checkbox -->
              <label class="checkbox-wrapper">
                <input type="checkbox" id="show-low-stock" <?php echo ($filter['stock_status'] === 'low') ? 'checked' : ''; ?>>
                <span class="checkbox-label">Show Low Stock Only</span>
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
      <div class="sort-dropdown" id="sort-controls" style="<?php echo (empty($products) || count($products) === 0) ? 'display: none;' : 'display: flex;'; ?>">
        <label for="sort-select">Sort by:</label>
        <select id="sort-select" class="sort-select">
          <option value="name-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'name' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Name (A-Z)</option>
          <option value="name-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'name' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Name (Z-A)</option>
          <option value="price-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'price' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Price (Low to High)</option>
          <option value="price-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'price' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Price (High to Low)</option>
          <option value="stock-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'stock' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Stock (Low to High)</option>
          <option value="stock-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'stock' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Stock (High to Low)</option>
          <option value="category-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'category' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Category (A-Z)</option>
          <option value="category-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'category' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Category (Z-A)</option>
          <option value="sku-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'sku' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>SKU (A-Z)</option>
          <option value="sku-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'sku' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>SKU (Z-A)</option>
          <option value="supplier-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'supplier' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Supplier (A-Z)</option>
          <option value="supplier-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'supplier' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Supplier (Z-A)</option>
          <option value="status-asc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'status' && $_GET['sort_direction'] === 'asc') ? 'selected' : ''; ?>>Status (A-Z)</option>
          <option value="status-desc" <?php echo (isset($_GET['sort_column']) && $_GET['sort_column'] === 'status' && $_GET['sort_direction'] === 'desc') ? 'selected' : ''; ?>>Status (Z-A)</option>
        </select>
      </div>
    </div>

  </div>

  <!-- Add content-wrapper here -->
  <div class="content-wrapper">
    <!-- Immediate script to ensure sort controls are hidden when no products -->
    <script>
      // Set WooCommerce flag for deletion logic
      window.hasWooCommerce = <?php echo !empty($hasWooCommerce) ? 'true' : 'false'; ?>;

      <?php if (empty($products) || count($products) === 0): ?>
        // Immediately hide sort controls if no products
        const sortControls = document.getElementById('sort-controls');
        if (sortControls) sortControls.style.display = 'none';
      <?php endif; ?>
    </script>

    <!-- Empty state message container -->
    <div class="no-results-message" style="display: <?php echo empty($products) && empty($search) ? 'block' : 'none'; ?>;">
      <div class="empty-state-centered">
        <i class="fas fa-box"></i>
        <p>No products found</p>
      </div>
    </div>

    <!-- Search no results message container (initially hidden) -->
    <div class="search-no-results-message" style="display: none;">
      <div class="empty-state-centered">
        <i class="fas fa-search"></i>
        <p>No products found matching your search</p>
      </div>
    </div>

    <?php if (!empty($products)): ?>
      <!-- Table View -->
      <div class="products-table-wrapper" id="table-view">
        <table class="products-table">
          <thead>
            <tr>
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
              <tr data-product-id="<?php echo $product['id']; ?>" class="<?php echo ($product['status'] ?? 'active') === 'inactive' ? 'inactive' : ''; ?> <?php echo !empty($product['variations']) ? 'parent-product-row' : ''; ?>" <?php echo !empty($product['variations']) ? 'data-has-variations="true"' : ''; ?>>
                <td class="product-image">
                  <div class="selection-indicator">
                    <i class="fas fa-check"></i>
                  </div>
                  <img src="<?php echo htmlspecialchars($product['image'] ?: 'https://placehold.co/300x300'); ?>"
                    alt="<?php echo htmlspecialchars($product['name']); ?>">
                </td>
                <td>
                  <?php if (!empty($product['variations'])): ?>
                    <span class="variation-toggle" style="cursor: pointer; margin-right: 8px;">
                      <i class="fas fa-chevron-right"></i>
                    </span>
                  <?php endif; ?>
                  <?php echo htmlspecialchars($product['name']); ?>
                  <?php if (!empty($product['woo_synced'])): ?>
                    <img src="<?php echo $baseUrl; ?>/images/WooCommerce_logo.svg.png"
                      alt="WooCommerce"
                      class="woo-logo-badge"
                      title="Synced with WooCommerce">
                  <?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars($product['category_name'] ?? 'No Category'); ?></td>
                <td><span class="sku"><?php echo htmlspecialchars($product['sku']); ?></span></td>
                <td><?php echo htmlspecialchars($product['supplier_name'] ?? 'No Supplier'); ?></td>
                <td class="price"><?php echo $currencySymbol . number_format($product['price'], 2); ?></td>
                <td class="stock-cell">
                  <?php
                  // Don't show stock count for parent products with variations
                  if (!empty($product['variations'])): ?>
                    <span class="stock-badge" style="color: #64748b;">
                      <i class="fas fa-layer-group"></i> See variations
                    </span>
                  <?php else:
                    // Use product-specific threshold if set, otherwise use global threshold
                    $productThreshold = !empty($product['low_stock_amount']) ? $product['low_stock_amount'] : $lowStockThreshold;
                    $isLowStock = $product['stock'] <= $productThreshold;
                    $isMediumStock = !$isLowStock && $product['stock'] <= ($productThreshold * 2);
                  ?>
                    <span class="stock-badge <?php echo $isLowStock ? 'low-stock' : ($isMediumStock ? 'medium-stock' : ''); ?>">
                      <i class="fas fa-box"></i> <?php echo htmlspecialchars($product['stock'] ?? 0); ?>
                      <?php if ($isLowStock): ?>
                        <span class="reorder-warning">Low Stock</span>
                      <?php elseif ($isMediumStock): ?>
                        <span class="medium-warning">Medium Stock</span>
                      <?php else: ?>
                        <span class="instock-warning">In Stock</span>
                      <?php endif; ?>
                    </span>
                  <?php endif; ?>
                </td>
                <td>
                  <span class="status-badge <?php echo htmlspecialchars($product['status']); ?>">
                    <?php
                    // Display appropriate status label
                    $status = strtolower($product['status']);
                    if ($status === 'published') {
                      echo 'Published';
                    } elseif ($status === 'pending') {
                      echo 'Pending';
                    } elseif ($status === 'draft') {
                      echo 'Draft';
                    } elseif ($status === 'private') {
                      echo 'Private';
                    } elseif ($status === 'active') {
                      // Only show Active for non-WooCommerce products
                      echo !empty($product['woo_synced']) ? 'Published' : 'Active';
                    } elseif ($status === 'inactive') {
                      echo 'Inactive';
                    } else {
                      echo ucfirst(htmlspecialchars($product['status']));
                    }
                    ?>
                  </span>
                </td>
                <td>
                  <div class="product-actions">
                    <button class="btn btn-small product-details-btn" data-product-id="<?php echo $product['id']; ?>">
                      <i class="fas fa-info-circle"></i> Details
                    </button>
                    <a href="<?php echo $baseUrl; ?>/products/edit/<?php echo $product['id']; ?>" class="btn btn-small">
                      <i class="fas fa-edit"></i> Edit
                    </a>
                  </div>
                </td>
              </tr>
              <?php if (!empty($product['variations'])): ?>
                <?php foreach ($product['variations'] as $variation): ?>
                  <tr class="variation-row" data-parent-id="<?php echo $product['id']; ?>" style="background-color: #f8fafc; display: none;">
                    <td class="product-image" style="padding-left: 3rem;">
                      <div style="display: flex; align-items: center;">
                        <i class="fas fa-level-up-alt fa-rotate-90" style="margin-right: 10px; color: #94a3b8;"></i>
                        <?php if (!empty($variation['image'])):
                          $varImg = $variation['image'];
                          if (!str_starts_with($varImg, 'http') && !str_starts_with($varImg, '/')) {
                            $varImg = $baseUrl . '/' . $varImg;
                          }
                        ?>
                          <img src="<?php echo htmlspecialchars($varImg); ?>" alt="Variation" style="width: 32px; height: 32px; object-fit: cover; border-radius: 4px;">
                        <?php else: ?>
                          <div style="width: 32px; height: 32px; background: #e2e8f0; border-radius: 4px;"></div>
                        <?php endif; ?>
                      </div>
                    </td>
                    <td style="color: #64748b; font-size: 0.9em;">
                      <?php
                      $attrStrings = [];
                      if (!empty($variation['attributes'])) {
                        foreach ($variation['attributes'] as $attr) {
                          $val = $attr['term_name'] ?? ($attr['value'] ?? '');
                          if ($val) {
                            $attrStrings[] = htmlspecialchars($attr['attribute_name']) . ': <strong>' . htmlspecialchars($val) . '</strong>';
                          }
                        }
                      }
                      echo implode(', ', $attrStrings);
                      ?>
                    </td>
                    <td></td>
                    <td><span class="sku" style="font-size: 0.85em;"><?php echo htmlspecialchars($variation['sku']); ?></span></td>
                    <td></td>
                    <td class="price" style="font-size: 0.9em;"><?php echo $currencySymbol . number_format($variation['regular_price'], 2); ?></td>
                    <td class="stock-cell">
                      <?php
                      $varStock = $variation['stock_quantity'] ?? 0;
                      // Use global threshold for variations as they might not have individual settings
                      $varIsLowStock = $varStock <= $lowStockThreshold;
                      $varIsMediumStock = !$varIsLowStock && $varStock <= ($lowStockThreshold * 2);
                      ?>
                      <span class="stock-badge <?php echo $varIsLowStock ? 'low-stock' : ($varIsMediumStock ? 'medium-stock' : ''); ?>" style="font-size: 0.8em;">
                        <i class="fas fa-box"></i> <?php echo htmlspecialchars($varStock); ?>
                        <?php if ($varIsLowStock): ?>
                          <span class="reorder-warning">Low Stock</span>
                        <?php elseif ($varIsMediumStock): ?>
                          <span class="medium-warning">Medium Stock</span>
                        <?php else: ?>
                          <span class="instock-warning">In Stock</span>
                        <?php endif; ?>
                      </span>
                    </td>
                    <td></td>
                    <td class="actions-cell">
                      <button class="btn btn-small product-details-btn" data-product-id="<?php echo $variation['id']; ?>" data-is-variation="true">
                        <i class="fas fa-info-circle"></i> Details
                      </button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Grid View -->
      <div class="products-grid" id="grid-view" style="display: none;">
        <?php foreach ($products as $product): ?>
          <div class="product-card <?php echo ($product['status'] ?? 'active') === 'inactive' ? 'inactive' : ''; ?>"
            data-product-id="<?php echo $product['id']; ?>">
            <!-- Add selection indicator at top level of card -->
            <div class="selection-indicator">
              <i class="fas fa-check"></i>
            </div>
            <?php if (!empty($product['woo_synced'])): ?>
              <div class="product-woo-logo" title="Synced with WooCommerce">
                <img src="<?php echo $baseUrl; ?>/images/WooCommerce_logo.svg.png" alt="WooCommerce">
              </div>
            <?php endif; ?>
            <div class="product-image">
              <img src="<?php echo htmlspecialchars($product['image'] ?: 'https://placehold.co/300x300'); ?>"
                alt="<?php echo htmlspecialchars($product['name']); ?>">
            </div>
            <div class="product-info">
              <span class="product-category"><?php echo htmlspecialchars($product['category_name'] ?? 'No Category'); ?></span>
              <h3><?php echo htmlspecialchars($product['name']); ?></h3>
              <div class="product-meta">
                <span class="sku">SKU: <?php echo htmlspecialchars($product['sku']); ?></span>
                <span class="price"><?php echo $currencySymbol . number_format($product['price'], 2); ?></span>
              </div>
              <?php if (!empty($product['supplier_name'])): ?>
                <div class="product-supplier">
                  <i class="fas fa-truck"></i> <?php echo htmlspecialchars($product['supplier_name']); ?>
                </div>
              <?php else: ?>
                <div class="product-supplier-placeholder"></div>
              <?php endif; ?>
              <p><?php echo htmlspecialchars($product['description']); ?></p>
              <?php if (empty($product['variations'])): ?>
                <div class="inventory-status">
                  <?php
                  // Use product-specific threshold if set, otherwise use global threshold
                  $productThreshold = !empty($product['low_stock_amount']) ? $product['low_stock_amount'] : $lowStockThreshold;
                  ?>
                  <div class="stock-bar">
                    <div class="stock-level"
                      data-stock="<?php echo $product['stock']; ?>"
                      data-threshold="<?php echo $productThreshold; ?>"></div>
                  </div>
                  <div class="stock-info">
                    <span class="stock-count"><?php echo $product['stock']; ?> in stock</span>
                    <span class="stock-status-text"></span>
                  </div>
                </div>
              <?php endif; ?>

              <?php if (!empty($product['variations'])): ?>
                <div class="product-variations">
                  <div class="variations-header">
                    <i class="fas fa-layer-group"></i>
                    <strong><?php echo count($product['variations']); ?> Variations</strong>
                  </div>
                  <div class="variations-list">
                    <?php foreach ($product['variations'] as $variation): ?>
                      <div class="variation-item">
                        <div class="variation-top">
                          <div class="variation-image">
                            <?php if (!empty($variation['image'])):
                              $varImg = $variation['image'];
                              if (!str_starts_with($varImg, 'http') && !str_starts_with($varImg, '/')) {
                                $varImg = $baseUrl . '/' . $varImg;
                              }
                            ?>
                              <img src="<?php echo htmlspecialchars($varImg); ?>" alt="Variation">
                            <?php else: ?>
                              <div class="variation-placeholder">
                                <i class="fas fa-image"></i>
                              </div>
                            <?php endif; ?>
                          </div>
                          <div class="variation-info">
                            <div class="variation-attributes">
                              <?php
                              $attrStrings = [];
                              if (!empty($variation['attributes'])) {
                                foreach ($variation['attributes'] as $attr) {
                                  $val = $attr['term_name'] ?? ($attr['value'] ?? '');
                                  if ($val) {
                                    $attrStrings[] = '<span class="attr-name">' . htmlspecialchars($attr['attribute_name']) . ':</span> <span class="attr-value">' . htmlspecialchars($val) . '</span>';
                                  }
                                }
                              }
                              echo !empty($attrStrings) ? implode(', ', $attrStrings) : 'Standard';
                              ?>
                            </div>
                            <span class="variation-sku">SKU: <?php echo htmlspecialchars($variation['sku']); ?></span>
                          </div>
                        </div>
                        <div class="variation-bottom">
                          <span class="variation-price"><?php echo $currencySymbol . number_format($variation['regular_price'], 2); ?></span>
                          <div class="variation-stock">
                            <?php
                            $varStock = $variation['stock_quantity'] ?? 0;
                            $varIsLowStock = $varStock <= $lowStockThreshold;
                            $varIsMediumStock = !$varIsLowStock && $varStock <= ($lowStockThreshold * 2);
                            ?>
                            <span class="stock-badge <?php echo $varIsLowStock ? 'low-stock' : ($varIsMediumStock ? 'medium-stock' : ''); ?>">
                              <i class="fas fa-box"></i> <?php echo htmlspecialchars($varStock); ?>
                              <?php if ($varIsLowStock): ?>
                                <span class="stock-label">Low</span>
                              <?php elseif ($varIsMediumStock): ?>
                                <span class="stock-label">Medium</span>
                              <?php else: ?>
                                <span class="stock-label">In Stock</span>
                              <?php endif; ?>
                            </span>
                          </div>
                          <div class="variation-actions">
                            <button class="btn btn-small product-details-btn" data-product-id="<?php echo $variation['id']; ?>" data-is-variation="true" title="View Details">
                              <i class="fas fa-info-circle"></i>
                            </button>
                          </div>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php endif; ?>

              <div class="product-actions">
                <button class="btn btn-small product-details-btn" data-product-id="<?php echo $product['id']; ?>">
                  <i class="fas fa-info-circle"></i> Details
                </button>
                <a href="<?php echo $baseUrl; ?>/products/edit/<?php echo $product['id']; ?>" class="btn btn-small">
                  <i class="fas fa-edit"></i> Edit
                </a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <!-- Pagination -->
    <div class="pagination-controls" style="<?php echo empty($products) ? 'display: none;' : ''; ?>">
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

  <!-- Selection toolbar remains outside content-wrapper -->
  <div class="selection-toolbar" style="<?php echo empty($products) ? 'display: none;' : ''; ?>">
    <div class="selection-count">0 items selected</div>
    <div class="selection-actions">
      <button id="toolbar-select-all" class="btn btn-primary">
        <i class="fas fa-check-double"></i> Select All
      </button>
      <button id="cancel-selection" class="btn btn-secondary">
        <i class="fas fa-times"></i> Cancel
      </button>
      <?php if ($wooApiStatus['active']): ?>
        <button id="push-selected-woo" class="btn btn-success">
          <i class="fas fa-upload"></i> Push to WooCommerce
        </button>
      <?php endif; ?>
      <button id="delete-selected" class="btn btn-danger">
        <i class="fas fa-trash"></i> Delete Selected
      </button>
    </div>
  </div>
</div>

<!-- Product Details Modal -->
<div id="product-details-modal" class="details-modal">
  <div class="modal-content">
    <div class="modal-header">
      <h2><i class="fas fa-box"></i> Product Details</h2>
      <span class="close" id="close-details-modal">&times;</span>
    </div>
    <div class="modal-body" id="product-details-content">
      <div class="modal-loading">
        <i class="fas fa-spinner fa-spin"></i>
        <p>Loading product details...</p>
      </div>
    </div>
  </div>
</div>

<!-- Variation Details Modal -->
<div id="variation-details-modal" class="details-modal">
  <div class="modal-content">
    <div class="modal-header">
      <h2><i class="fas fa-cube"></i> Variation Details</h2>
      <span class="close" id="close-variation-details-modal">&times;</span>
    </div>
    <div class="modal-body" id="variation-details-content">
      <div class="modal-loading">
        <i class="fas fa-spinner fa-spin"></i>
        <p>Loading variation details...</p>
      </div>
    </div>
  </div>
</div>

<form action="/inventory/public/products" method="GET" id="filter-form">
  <input type="hidden" name="show_active" id="show_active_input" value="<?= $filter['show_active'] ? '1' : '0' ?>">
  <input type="hidden" name="show_inactive" id="show_inactive_input" value="<?= $filter['show_inactive'] ? '1' : '0' ?>">
  <input type="hidden" name="show_published" id="show_published_input" value="<?= (!empty($filter['show_published'])) ? '1' : '0' ?>">
  <input type="hidden" name="show_draft" id="show_draft_input" value="<?= (!empty($filter['show_draft'])) ? '1' : '0' ?>">
  <input type="hidden" name="show_pending" id="show_pending_input" value="<?= (!empty($filter['show_pending'])) ? '1' : '0' ?>">

  <!-- Add this if you're using the low stock filter -->
  <input type="hidden" name="stock_status" id="stock_status_input" value="<?= $filter['stock_status'] ?? '' ?>">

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

<script src="<?php echo $baseUrl; ?>/js/stock-bars.js"></script>
<script src="<?php echo $baseUrl; ?>/js/rows-per-page.js"></script>
<script src="<?php echo $baseUrl; ?>/js/selection-manager.js"></script>
<script src="<?php echo $baseUrl; ?>/js/toggle-view.js"></script>
<script src="<?php echo $baseUrl; ?>/js/filter-manager.js"></script>
<script src="<?php echo $baseUrl; ?>/js/ajax-search-handler.js"></script>
<script src="<?php echo $baseUrl; ?>/js/mobile-header-drawer.js"></script>
<script>
  window.gridSortConfig = {
    ajaxEndpoint: '/inventory/public/products/search-ajax',
    entityType: 'products',
    storagePrefix: 'products'
  };
</script>
<script src="<?php echo $baseUrl; ?>/js/grid-sort.js"></script>
<script>
  // Ensure currency formatting is applied after any dynamic updates
  document.addEventListener('gridSortComplete', function() {
    if (window.CurrencyFormatter && typeof window.CurrencyFormatter.updateAll === 'function') {
      window.CurrencyFormatter.updateAll();
    }
    // Reinitialize variation collapse after sorting with a small delay to ensure DOM is ready
    setTimeout(function() {
      if (typeof window.initVariationCollapse === 'function') {

        window.initVariationCollapse();
      }
    }, 100);
  });
  document.addEventListener('DOMContentLoaded', function() {
    if (window.CurrencyFormatter && typeof window.CurrencyFormatter.updateAll === 'function') {
      window.CurrencyFormatter.updateAll();
    }
  });
  // Hook into AjaxSearchHandler results to refresh currency formatting
  (function() {
    const originalHandler = (window.AjaxSearchHandler && window.AjaxSearchHandler.prototype && window.AjaxSearchHandler.prototype.onResultsReceived) ? window.AjaxSearchHandler.prototype.onResultsReceived : null;
    // We already call formatting inside page-specific onResultsReceived, but keep a safety refresh after DOM settles
    document.addEventListener('ajaxSearchResultsRendered', function() {
      if (window.CurrencyFormatter && typeof window.CurrencyFormatter.updateAll === 'function') {
        setTimeout(() => window.CurrencyFormatter.updateAll(), 0);
      }
    });
  })();
</script>
<script src="<?php echo $baseUrl; ?>/js/grid-sort-init.js"></script>
<script src="<?php echo $baseUrl; ?>/js/delete-handler.js"></script>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    try {
      // Track the current view (declare at top level)
      let currentView = localStorage.getItem('productPreferredView') || 'table';
      let wasInSelectionMode = false;

      // Create a reference to the no results message
      window.noResultsMessage = document.querySelector('.no-results-message');

      // Bind reset filters button
      const resetFiltersBtn = document.getElementById('reset-filters-btn');
      if (resetFiltersBtn) {
        resetFiltersBtn.addEventListener('click', function() {
          if (window.filterManager) {
            window.filterManager.clearFilters();
          }
        });
      }

      // Initialize view controller
      new ViewController({
        storagePrefix: 'product'
      });

      // Initialize selection manager
      window.selectionManager = new SelectionManager({
        storagePrefix: 'product',
        deleteEndpoint: '/inventory/public/products/bulk-delete',
        idAttribute: 'productId',
        tableRowSelector: '.products-table tbody tr',
        cardSelector: '.product-card'
      });

      // Initialize rows per page with a callback that triggers search or filter
      new RowsPerPage({
        storagePrefix: 'products',
        onChange: function() {
          // If there's an active search, trigger the search handler
          const searchInput = document.getElementById('searchProducts');
          if (searchInput && searchInput.value.trim()) {
            const event = new Event('input');
            searchInput.dispatchEvent(event);
          } else {
            // Otherwise, trigger filter refresh
            if (window.filterManager) {
              window.filterManager.fetchFilteredData();
            }
          }
        }
      });

      // Initialize AJAX search handler
      new AjaxSearchHandler({
        searchInputSelector: '#searchProducts',
        searchEndpoint: '/inventory/public/products/search-ajax',
        storagePrefix: 'product',
        paginationSelector: '.pagination',
        onBeforeSearch: function() {
          // Capture the current selection mode state before search
          wasInSelectionMode = document.querySelector(".main").classList.contains("selection-mode");
          // Store current view
          currentView = localStorage.getItem('productPreferredView') || 'table';
        },
        onResultsReceived: function(data) {
          // Update the products
          const tableBody = document.querySelector('.products-table tbody');
          const gridContainer = document.querySelector('.products-grid');
          const tableWrapper = document.querySelector('.products-table-wrapper');
          const contentWrapper = document.querySelector('.content-wrapper');
          const paginationContainer = document.querySelector('.pagination-controls');
          const sortControls = document.getElementById('sort-controls');
          const selectionToolbar = document.querySelector('.selection-toolbar');

          // Get references to both no-results messages
          const filterNoResultsMessage = document.querySelector('.no-results-message');
          const searchNoResultsMessage = document.querySelector('.search-no-results-message');

          // Hide both no-results messages first
          if (filterNoResultsMessage) filterNoResultsMessage.style.display = 'none';
          if (searchNoResultsMessage) searchNoResultsMessage.style.display = 'none';

          // Check if we have products
          if (!data.products || data.products.length === 0) {
            // Hide both table and grid views
            if (tableWrapper) tableWrapper.style.display = 'none';
            if (gridContainer) gridContainer.style.display = 'none';

            // Hide sort controls, pagination, and selection toolbar for no search results
            // NOTE: We keep header actions visible as requested
            if (sortControls) sortControls.style.display = 'none';
            if (paginationContainer) paginationContainer.style.display = 'none';
            if (selectionToolbar) selectionToolbar.style.display = 'none';

            // Show the search-specific no results message
            if (searchNoResultsMessage) {
              searchNoResultsMessage.style.display = 'block';
            }

            // Set the flag for no results
            window.noSearchResults = true;
            return;
          }

          // Clear the flag since we have results
          window.noSearchResults = false;

          // Show sort controls, pagination, and selection toolbar when we have results
          if (sortControls) sortControls.style.display = '';
          if (paginationContainer) paginationContainer.style.display = '';
          if (selectionToolbar) selectionToolbar.style.display = '';

          // If we have results, respect the current view preference
          if (tableWrapper) {
            tableWrapper.style.display = currentView === 'table' ? '' : 'none';
          }

          if (gridContainer) {
            gridContainer.style.display = currentView === 'grid' ? 'grid' : 'none';
          }

          // Update the products display directly using the same logic as GridSorter
          const selectedItems = new Set();
          if (window.selectionManager && window.selectionManager.selectedItems) {
            window.selectionManager.selectedItems.forEach(id => selectedItems.add(id));
          }

          // Update table view
          if (tableBody) {
            const globalLowThreshold = (window.appConfig && window.appConfig.inventory && window.appConfig.inventory.lowStockThreshold) || 25;
            tableBody.innerHTML = data.products.map(product => {
              // Use product-specific threshold if set, otherwise use global
              const productThreshold = product.low_stock_amount || globalLowThreshold;
              const lowThreshold = productThreshold;
              const mediumThreshold = lowThreshold * 2;

              // Display appropriate status label
              const statusLower = product.status.toLowerCase();
              let statusDisplay = product.status.charAt(0).toUpperCase() + product.status.slice(1);
              if (statusLower === 'published') {
                statusDisplay = 'Published';
              } else if (statusLower === 'pending') {
                statusDisplay = 'Pending';
              } else if (statusLower === 'draft') {
                statusDisplay = 'Draft';
              } else if (statusLower === 'active') {
                statusDisplay = 'Active';
              } else if (statusLower === 'inactive') {
                statusDisplay = 'Inactive';
              }

              return `
              <tr data-product-id="${product.id}" class="${(product.status || 'active') === 'inactive' ? 'inactive' : ''} ${product.variations && product.variations.length > 0 ? 'parent-product-row' : ''} ${selectedItems.has(product.id.toString()) ? 'selected' : ''}" ${product.variations && product.variations.length > 0 ? 'data-has-variations="true"' : ''}>
                <td class="product-image">
                  <div class="selection-indicator">
                    <i class="fas fa-check"></i>
                  </div>
                  <img src="${product.image || 'https://placehold.co/300x300'}" alt="${product.name}">
                </td>
                <td>
                  ${product.variations && product.variations.length > 0 ? '<span class="variation-toggle" style="cursor: pointer; margin-right: 8px;"><i class="fas fa-chevron-right"></i></span>' : ''}
                  ${product.name}${product.woo_synced ? `<img src="<?php echo $baseUrl; ?>/images/WooCommerce_logo.svg.png" alt="WooCommerce" class="woo-logo-badge" title="Synced with WooCommerce">` : ''}
                </td>
                <td>${product.category_name || 'No Category'}</td>
                <td><span class="sku">${product.sku}</span></td>
                <td>${product.supplier_name || 'No Supplier'}</td>
                <td class="price">${window.CurrencyFormatter ? window.CurrencyFormatter.format(product.price) : '$' + Number(product.price).toFixed(2)}</td>
                <td class="stock-cell">
                  ${product.variations && product.variations.length > 0 ? `
                    <span class="stock-badge" style="color: #64748b;">
                      <i class="fas fa-layer-group"></i> See variations
                    </span>
                  ` : `
                    <span class="stock-badge ${product.stock <= lowThreshold ? 'low-stock' : product.stock <= mediumThreshold ? 'medium-stock' : ''}">
                      <i class="fas fa-box"></i> ${product.stock || 0}
                      ${product.stock <= lowThreshold ? '<span class="reorder-warning">Low Stock</span>' : product.stock <= mediumThreshold ? '<span class="medium-warning">Medium Stock</span>' : '<span class="instock-warning">In Stock</span>'}
                    </span>
                  `}
                </td>
                <td>
                  <span class="status-badge ${product.status}">
                    ${statusDisplay}
                  </span>
                </td>
                <td>
                  <button class="btn btn-small product-details-btn" data-product-id="${product.id}">
                    <i class="fas fa-info-circle"></i> Details
                  </button>
                  <a href="<?php echo $baseUrl; ?>/products/edit/${product.id}" class="btn btn-small">
                    <i class="fas fa-edit"></i> Edit
                  </a>
                </td>
              </tr>
              ${product.variations && product.variations.length > 0 ? product.variations.map(variation => `
                <tr class="variation-row" data-parent-id="${product.id}" style="background-color: #f8fafc; display: none;">
                  <td class="product-image" style="padding-left: 3rem;">
                    <div style="display: flex; align-items: center;">
                      <i class="fas fa-level-up-alt fa-rotate-90" style="margin-right: 10px; color: #94a3b8;"></i>
                      ${variation.image ? 
                        `<img src="${variation.image}" alt="Variation" style="width: 32px; height: 32px; object-fit: cover; border-radius: 4px;">` : 
                        `<div style="width: 32px; height: 32px; background: #e2e8f0; border-radius: 4px;"></div>`
                      }
                    </div>
                  </td>
                  <td style="color: #64748b; font-size: 0.9em;">
                    ${(() => {
                      const attrStrings = [];
                      if (variation.attributes) {
                        variation.attributes.forEach(attr => {
                          const val = attr.term_name || attr.value;
                          if (val) {
                            attrStrings.push(`${attr.attribute_name}: <strong>${val}</strong>`);
                          }
                        });
                      }
                      return attrStrings.join(', ');
                    })()}
                  </td>
                  <td></td>
                  <td><span class="sku" style="font-size: 0.85em;">${variation.sku}</span></td>
                  <td></td>
                  <td class="price" style="font-size: 0.9em;">${window.CurrencyFormatter ? window.CurrencyFormatter.format(variation.regular_price) : '$' + Number(variation.regular_price).toFixed(2)}</td>
                  <td class="stock-cell">
                    <span class="stock-badge ${
                      (variation.stock_quantity || 0) <= lowThreshold
                        ? 'low-stock'
                        : (variation.stock_quantity || 0) <= mediumThreshold
                        ? 'medium-stock'
                        : ''
                    }" style="font-size: 0.8em;">
                      <i class="fas fa-box"></i> ${variation.stock_quantity || 0}
                      ${
                        (variation.stock_quantity || 0) <= lowThreshold
                          ? '<span class="reorder-warning">Low Stock</span>'
                          : (variation.stock_quantity || 0) <= mediumThreshold
                          ? '<span class="medium-warning">Medium Stock</span>'
                          : '<span class="instock-warning">In Stock</span>'
                      }
                    </span>
                  </td>
                  <td></td>
                  <td class="actions-cell">
                    <button class="btn btn-small product-details-btn" data-product-id="${variation.id}" data-is-variation="true">
                      <i class="fas fa-info-circle"></i> Details
                    </button>
                  </td>
                </tr>
              `).join('') : ''}
            `;
            }).join('');
          }

          // Update grid view
          if (gridContainer) {
            gridContainer.innerHTML = data.products.map(product => `
              <div class="product-card ${(product.status || 'active') === 'inactive' ? 'inactive' : ''} ${selectedItems.has(product.id.toString()) ? 'selected' : ''}" data-product-id="${product.id}">
                <div class="selection-indicator">
                  <i class="fas fa-check"></i>
                </div>
                ${product.woo_synced ? `<div class="product-woo-logo" title="Synced with WooCommerce">
                  <img src="<?php echo $baseUrl; ?>/images/WooCommerce_logo.svg.png" alt="WooCommerce">
                </div>` : ''}
                <div class="product-image">
                  <img src="${product.image || 'https://placehold.co/300x300'}" alt="${product.name}">
                </div>
                <div class="product-info">
                  <span class="product-category">${product.category_name || 'No Category'}</span>
                  <h3>${product.name}</h3>
                  <div class="product-meta">
                    <span class="sku">SKU: ${product.sku}</span>
                    <span class="price">${window.CurrencyFormatter ? window.CurrencyFormatter.format(product.price) : '$' + Number(product.price).toFixed(2)}</span>
                  </div>
                  <p>${product.description || 'No description'}</p>
                  ${!product.variations || product.variations.length === 0 ? `
                    <div class="inventory-status">
                      <div class="stock-bar">
                        <div class="stock-level" data-stock="${product.stock}" data-threshold="${product.low_stock_amount || '<?php echo $lowStockThreshold; ?>'}"></div>
                      </div>
                      <div class="stock-info">
                        <span class="stock-count">${product.stock} in stock</span>
                        <span class="stock-status-text"></span>
                      </div>
                    </div>
                  ` : ''}
                  <div class="product-actions">
                    <button class="btn btn-small product-details-btn" data-product-id="${product.id}">
                      <i class="fas fa-info-circle"></i> Details
                    </button>
                    <a href="<?php echo $baseUrl; ?>/products/edit/${product.id}" class="btn btn-small">
                      <i class="fas fa-edit"></i> Edit
                    </a>
                  </div>
                </div>
              </div>
            `).join('');
          }

          // Update pagination if available
          const paginationDisplay = document.querySelector('.pagination');
          if (paginationDisplay && data.pagination) {
            paginationDisplay.innerHTML = data.pagination;
          }

          // Make sure we re-initialize any stock bars or other dynamic elements
          if (window.updateStockBars) {
            setTimeout(() => window.updateStockBars(), 100);
          }

          // Add a delay to ensure DOM is fully updated
          setTimeout(() => {
            // Update the view toggle buttons to show active state
            const tableViewBtn = document.getElementById('table-view-btn');
            const gridViewBtn = document.getElementById('grid-view-btn');
            if (tableViewBtn) tableViewBtn.classList.toggle('active', currentView === 'table');
            if (gridViewBtn) gridViewBtn.classList.toggle('active', currentView === 'grid');

            // Rebind product detail buttons after dynamic content update
            if (window.bindProductDetailButtons) {
              window.bindProductDetailButtons();
            }

            // Rebind selection manager events safely
            if (window.selectionManager) {
              window.selectionManager.bindEvents();
            }

            // Restore selection mode if it was active
            if (wasInSelectionMode && window.selectionManager) {
              if (typeof window.selectionManager.reapplySelectionMode === 'function') {
                window.selectionManager.reapplySelectionMode();
              } else {
                // Manual restoration for older versions without reapplySelectionMode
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

              // Update selection count and UI
              if (window.selectionManager) {
                window.selectionManager.updateSelectionCount();
                window.selectionManager.updateSelectAllButton();
              }
            }

            // Dispatch event to notify that AJAX search results have been rendered
            // This triggers the variation collapse initialization
            document.dispatchEvent(new CustomEvent('ajaxSearchResultsRendered'));
          }, 150); // Slightly longer delay to ensure everything is ready
        }
      });

      // Initialize filter manager
      window.filterManager = new FilterManager({
        storagePrefix: 'products',
        itemSelector: '.products-table tbody tr, .product-card',
        containerSelector: '.content-wrapper',
        lowStockThreshold: <?php echo (int)$lowStockThreshold; ?>,
        baseUrl: '<?php echo $baseUrl; ?>',
        paginationSelector: '.pagination',
        useFormSubmission: true,
        noResultsSelector: '.no-results-message'
      });

      // Make sure pagination links work right away
      window.filterManager.bindPaginationEvents();

    } catch (error) {
      console.error('Error initializing product components:', error);
    }

    // Update hidden form fields when Apply button is clicked
    const applyFiltersButton = document.getElementById('apply-filters');
    if (applyFiltersButton) {
      applyFiltersButton.addEventListener('click', function() {
        // Get current checkbox states
        const showActive = document.getElementById('show-active').checked;
        const showInactive = document.getElementById('show-inactive').checked;
        const showPublished = document.getElementById('show-published').checked;
        const showDraft = document.getElementById('show-draft').checked;
        const showPending = document.getElementById('show-pending').checked;
        const showLowStock = document.getElementById('show-low-stock').checked;

        // Update form values
        document.getElementById('show_active_input').value = showActive ? '1' : '0';
        document.getElementById('show_inactive_input').value = showInactive ? '1' : '0';
        document.getElementById('show_published_input').value = showPublished ? '1' : '0';
        document.getElementById('show_draft_input').value = showDraft ? '1' : '0';
        document.getElementById('show_pending_input').value = showPending ? '1' : '0';

        const stockStatusInput = document.getElementById('stock_status_input');
        if (stockStatusInput) {
          stockStatusInput.value = showLowStock ? 'low' : '';
        } else if (showLowStock) {
          const input = document.createElement('input');
          input.type = 'hidden';
          input.name = 'stock_status';
          input.id = 'stock_status_input';
          input.value = 'low';
          document.getElementById('filter-form').appendChild(input);
        }

        // Submit the form
        document.getElementById('filter-form').submit();
      });
    }

    // Check if we need to show the empty state immediately (if there are no products)
    const hasProducts = <?php echo (!empty($products) && count($products) > 0) ? 'true' : 'false'; ?>;
    if (!hasProducts) {
      const noResultsMsg = document.querySelector('.no-results-message');
      const sortControls = document.getElementById('sort-controls');
      const paginationContainer = document.querySelector('.pagination-controls');
      const selectionToolbar = document.querySelector('.selection-toolbar');

      if (noResultsMsg) {
        noResultsMsg.style.display = 'block';

        // Hide both table and grid views
        const tableView = document.getElementById('table-view');
        const gridView = document.getElementById('grid-view');
        if (tableView) tableView.style.display = 'none';
        if (gridView) gridView.style.display = 'none';

        // Hide sort controls, pagination, and selection toolbar when no products exist
        // NOTE: We keep header actions visible as requested
        if (sortControls) sortControls.style.display = 'none';
        if (paginationContainer) paginationContainer.style.display = 'none';
        if (selectionToolbar) selectionToolbar.style.display = 'none';
      }
    }

    // Product Details Modal functionality
    function initProductDetailsModal() {
      const modal = document.getElementById('product-details-modal');
      const modalContent = document.getElementById('product-details-content');
      const closeButton = document.getElementById('close-details-modal');

      // Function to open modal and load product details
      function openProductDetails(productId) {
        modal.classList.add('show');
        document.body.classList.add('no-scroll');

        // Show loading state
        modalContent.innerHTML = `
          <div class="modal-loading">
            <i class="fas fa-spinner fa-spin"></i>
            <p>Loading product details...</p>
          </div>
        `;

        // Fetch product details
        fetch(`/inventory/public/products/details/${productId}`, {
            method: 'GET',
            headers: {
              'X-Requested-With': 'XMLHttpRequest',
              'Content-Type': 'application/json'
            }
          })
          .then(response => response.json())
          .then(data => {
            if (data.success) {
              displayProductDetails(data.product);
            } else {
              modalContent.innerHTML = `
              <div class="modal-error">
                <i class="fas fa-exclamation-triangle"></i>
                <p>Error: ${data.message}</p>
              </div>
            `;
            }
          })
          .catch(error => {
            console.error('Error fetching product details:', error);
            modalContent.innerHTML = `
            <div class="modal-error">
              <i class="fas fa-exclamation-triangle"></i>
              <p>Failed to load product details. Please try again.</p>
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

      // Function to display product details in modal
      function displayProductDetails(product) {
        const globalLowThreshold = (window.appConfig && window.appConfig.inventory && window.appConfig.inventory.lowStockThreshold) || 25;
        // Use product-specific threshold if set, otherwise use global
        const productThreshold = product.low_stock_amount || globalLowThreshold;
        const lowThreshold = productThreshold;
        const mediumThreshold = lowThreshold * 2;
        const stockStatus = product.stock <= lowThreshold ? 'low-stock' :
          product.stock <= mediumThreshold ? 'medium-stock' : 'in-stock';
        const stockText = product.stock <= lowThreshold ? 'Low Stock' :
          product.stock <= mediumThreshold ? 'Medium Stock' : 'In Stock';

        // Display appropriate status label
        const statusLower = product.status.toLowerCase();
        let statusDisplay = product.status.charAt(0).toUpperCase() + product.status.slice(1);
        if (statusLower === 'published') {
          statusDisplay = 'Published';
        } else if (statusLower === 'pending') {
          statusDisplay = 'Pending';
        } else if (statusLower === 'draft') {
          statusDisplay = 'Draft';
        } else if (statusLower === 'active') {
          statusDisplay = 'Active';
        } else if (statusLower === 'inactive') {
          statusDisplay = 'Inactive';
        }

        modalContent.innerHTML = `
          <div class="product-details-grid">
            <div class="product-image-section">
              <img src="${product.image || 'https://placehold.co/400x400'}"
                   alt="${product.name}"
                   class="product-detail-image">
            </div>
            <div class="product-info-section">
              <div class="product-header">
                <h3>${product.name}</h3>
                <span class="status-badge ${product.status}">${statusDisplay}</span>
                ${product.featured == 1 ? '<span class="status-badge featured"><i class="fas fa-star"></i> Featured</span>' : ''}
              </div>

              <div class="product-meta-grid">
                <div class="meta-item">
                  <label>SKU:</label>
                  <span class="sku-code">${product.sku}</span>
                </div>
                <div class="meta-item">
                  <label>Price:</label>
                  <span class="price-value">${window.CurrencyFormatter ? window.CurrencyFormatter.format(product.price) : '$' + Number(product.price).toFixed(2)}</span>
                </div>
                ${product.sale_price ? `
                  <div class="meta-item">
                    <label>Sale Price:</label>
                    <span class="price-value sale-price">${window.CurrencyFormatter ? window.CurrencyFormatter.format(product.sale_price) : '$' + Number(product.sale_price).toFixed(2)}</span>
                  </div>
                ` : ''}
                ${product.sale_date_from || product.sale_date_to ? `
                  <div class="meta-item">
                    <label>Sale Period:</label>
                    <span>${product.sale_date_from || 'N/A'} to ${product.sale_date_to || 'N/A'}</span>
                  </div>
                ` : ''}
                <div class="meta-item">
                  <label>Category:</label>
                  <span>${product.category_name || 'No Category'}</span>
                </div>
                <div class="meta-item">
                  <label>Supplier:</label>
                  <span>${product.supplier_name || 'No Supplier'}</span>
                </div>
                ${product.brand ? `
                  <div class="meta-item">
                    <label>Brand:</label>
                    <span>${product.brand}</span>
                  </div>
                ` : ''}
                <div class="meta-item">
                  <label>Product Type:</label>
                  <span>${product.product_type || 'Simple'}</span>
                </div>
                ${product.product_type !== 'variable' ? `
                  <div class="meta-item">
                    <label>Stock Level:</label>
                    <div class="stock-info-detailed">
                      <span class="stock-badge ${stockStatus}">
                        <i class="fas fa-box"></i> ${product.stock} units
                      </span>
                      <span class="stock-status-text">${stockText}</span>
                    </div>
                  </div>
                ` : ''}
                <div class="meta-item">
                  <label>Stock Status:</label>
                  <span class="${product.stock_status === 'instock' ? 'text-success' : 'text-danger'}">${product.stock_status === 'instock' ? 'In Stock' : 'Out of Stock'}</span>
                </div>
                ${product.low_stock_amount ? `
                  <div class="meta-item">
                    <label>Low Stock Threshold:</label>
                    <span>${product.low_stock_amount} units</span>
                  </div>
                ` : ''}
                ${product.enable_low_stock_alert == 1 ? `
                  <div class="meta-item">
                    <label>Low Stock Alert:</label>
                    <span class="text-success"><i class="fas fa-check-circle"></i> Enabled</span>
                  </div>
                ` : ''}
                ${product.backorders ? `
                  <div class="meta-item">
                    <label>Backorders:</label>
                    <span>${product.backorders === 'no' ? 'Not Allowed' : product.backorders === 'notify' ? 'Allowed with Notification' : 'Allowed'}</span>
                  </div>
                ` : ''}
                ${product.sold_individually == 1 ? `
                  <div class="meta-item">
                    <label>Sold Individually:</label>
                    <span class="text-info"><i class="fas fa-check-circle"></i> Yes (One per order)</span>
                  </div>
                ` : ''}
                ${product.weight || product.length || product.width || product.height ? `
                  <div class="meta-item full-width">
                    <label>Dimensions & Weight:</label>
                    <span>
                      ${product.weight ? `Weight: ${product.weight} ` : ''}
                      ${product.length || product.width || product.height ? `| Size: ${product.length || '?'} × ${product.width || '?'} × ${product.height || '?'}` : ''}
                    </span>
                  </div>
                ` : ''}
                ${product.shipping_class ? `
                  <div class="meta-item">
                    <label>Shipping Class:</label>
                    <span>${product.shipping_class}</span>
                  </div>
                ` : ''}
                ${product.tax_status ? `
                  <div class="meta-item">
                    <label>Tax Status:</label>
                    <span>${product.tax_status === 'taxable' ? 'Taxable' : 'Non-Taxable'}</span>
                  </div>
                ` : ''}
                ${product.tax_class ? `
                  <div class="meta-item">
                    <label>Tax Class:</label>
                    <span>${product.tax_class}</span>
                  </div>
                ` : ''}
                ${product.reviews_allowed == 1 ? `
                  <div class="meta-item">
                    <label>Reviews:</label>
                    <span class="text-success"><i class="fas fa-check-circle"></i> Allowed</span>
                  </div>
                ` : ''}
                ${product.tags ? `
                  <div class="meta-item full-width">
                    <label>Tags:</label>
                    <span>${product.tags}</span>
                  </div>
                ` : ''}
                ${product.woocommerce_product_id ? `
                  <div class="meta-item">
                    <label>WooCommerce ID:</label>
                    <span>${product.woocommerce_product_id}</span>
                  </div>
                ` : ''}
                ${product.created_at ? `
                  <div class="meta-item">
                    <label>Created:</label>
                    <span>${new Date(product.created_at).toLocaleDateString()}</span>
                  </div>
                ` : ''}
                ${product.updated_at ? `
                  <div class="meta-item">
                    <label>Last Updated:</label>
                    <span>${new Date(product.updated_at).toLocaleDateString()}</span>
                  </div>
                ` : ''}
              </div>

              ${product.short_description ? `
                <div class="product-description">
                  <label>Short Description:</label>
                  <p>${product.short_description}</p>
                </div>
              ` : ''}

              ${product.description ? `
                <div class="product-description">
                  <label>Full Description:</label>
                  <p>${product.description}</p>
                </div>
              ` : ''}

              ${product.purchase_note ? `
                <div class="product-description">
                  <label>Purchase Note:</label>
                  <p>${product.purchase_note}</p>
                </div>
              ` : ''}

              <div class="modal-actions">
                <a href="<?php echo $baseUrl; ?>/products/edit/${product.id}" class="btn btn-primary">
                  <i class="fas fa-edit"></i> Edit Product
                </a>
                <button class="btn btn-danger" onclick="deleteProductFromModal(${product.id})">
                  <i class="fas fa-trash"></i> Delete Product
                </button>
                <button class="btn btn-secondary" onclick="closeProductDetailsModal()">
                  <i class="fas fa-times"></i> Close
                </button>
              </div>
            </div>
          </div>
        `;
      }

      // Function to close modal
      window.closeProductDetailsModal = function() {
        modal.classList.remove('show');
        document.body.classList.remove('no-scroll');
      };

      // Event listeners
      closeButton.addEventListener('click', window.closeProductDetailsModal);

      // Close modal when clicking outside
      modal.addEventListener('click', function(e) {
        if (e.target === modal) {
          window.closeProductDetailsModal();
        }
      });

      // Close modal with Escape key
      document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && modal.classList.contains('show')) {
          window.closeProductDetailsModal();
        }
      });

      // Bind to existing product detail buttons
      function bindProductDetailButtons() {
        document.querySelectorAll('.product-details-btn').forEach(button => {
          button.addEventListener('click', function() {
            const productId = this.getAttribute('data-product-id');
            const isVariation = this.getAttribute('data-is-variation') === 'true';

            if (isVariation) {
              // Open variation details modal
              if (window.openVariationDetails) {
                window.openVariationDetails(productId);
              } else {
                console.error('Variation details function not available');
              }
            } else {
              // Open product details modal
              openProductDetails(productId);
            }
          });
        });
      }

      // Initial binding
      bindProductDetailButtons();

      // Re-bind after dynamic content updates
      window.bindProductDetailButtons = bindProductDetailButtons;
    }

    // Initialize product details modal
    initProductDetailsModal();

    // Function to delete product from modal
    window.deleteProductFromModal = function(productId) {
      handleDelete({
        itemId: productId,
        itemType: 'Product',
        deleteUrl: `/inventory/public/products/delete/${productId}`,
        redirectUrl: '/inventory/public/products',
        customErrorMessage: 'Cannot delete this product'
      });
    };

    // ========== WooCommerce Sync Functions ==========

    // Toggle WooCommerce dropdown
    const wooSyncToggle = document.getElementById('woo-sync-toggle');
    const wooSyncDropdown = document.getElementById('woo-sync-dropdown');

    if (wooSyncToggle) {
      const isInactive = wooSyncToggle.getAttribute('data-inactive') === '1';

      wooSyncToggle.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();

        // Check if API is inactive
        if (isInactive) {
          // Show message when clicking inactive button
          Swal.fire({
            icon: 'warning',
            title: 'WooCommerce API Inactive',
            html: wooSyncToggle.getAttribute('title'),
            confirmButtonText: 'Go to Settings',
            confirmButtonColor: '#4caf50',
            showCancelButton: true,
            cancelButtonText: 'Close',
            cancelButtonColor: '#757575'
          }).then((result) => {
            if (result.isConfirmed) {
              window.location.href = '/inventory/public/settings?tab=woocommerce';
            }
          });
        } else if (wooSyncDropdown) {
          // Normal dropdown functionality for active API
          const isOpening = !wooSyncDropdown.classList.contains('show');
          wooSyncDropdown.classList.toggle('show');

          // Show brief notification when opening dropdown
          if (isOpening) {
            const Toast = Swal.mixin({
              toast: true,
              position: 'top-end',
              showConfirmButton: false,
              timer: 2000,
              timerProgressBar: true,
              didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer);
                toast.addEventListener('mouseleave', Swal.resumeTimer);
              }
            });

            Toast.fire({
              icon: 'success',
              title: 'WooCommerce sync ready',
              text: 'Choose an option below'
            });
          }
        }
      });

      // Close dropdown when clicking outside (only for active API)
      if (!isInactive && wooSyncDropdown) {
        document.addEventListener('click', function(e) {
          if (!wooSyncToggle.contains(e.target) && !wooSyncDropdown.contains(e.target)) {
            wooSyncDropdown.classList.remove('show');
          }
        });
      }
    }

    <?php if (!$wooApiStatus['configured']): ?>
      // If WooCommerce is not configured, show a subtle message on page load (optional)
      console.info('WooCommerce API is not configured. Configure it in Settings to enable product synchronization.');
    <?php elseif (!$wooApiStatus['active']): ?>
      // If WooCommerce is configured but inactive
      console.warn('WooCommerce API is configured but inactive. Activate it in Settings to enable product synchronization.');
    <?php endif; ?>

    // Resolve active Woo API dynamically (fallback to 1 if none found)
    let WOO_API_ID = 1;
    (async function initWooApiId() {
      try {
        const resp = await fetch('/inventory/public/woocommerce/apis');
        const data = await resp.json();
        if (data && data.success && Array.isArray(data.apis)) {
          const activeApis = data.apis.filter(a => a.is_active);
          if (activeApis.length > 0) {
            WOO_API_ID = activeApis[0].id;
          }
        }
      } catch (e) {
        console.warn('Unable to auto-detect Woo API. Falling back to ID 1.');
      }
    })();

    // Helper: Show loading notification
    function showWooLoading(message = 'Syncing') {
      Swal.fire({
        title: message,
        html: '<div style="padding: 30px;"><i class="fas fa-circle-notch fa-spin fa-3x" style="color: #3498db;"></i></div>',
        showConfirmButton: false,
        allowOutsideClick: false,
        customClass: {
          popup: 'woo-sync-loading-popup',
          htmlContainer: 'woo-sync-loading-content'
        },
        didOpen: () => {
          // Ensure no scrolling
          const popup = Swal.getPopup();
          if (popup) {
            popup.style.overflow = 'hidden';
          }
        }
      });
    }

    // Helper: Show result notification
    function showWooResult(success, message, details = '') {
      Swal.fire({
        icon: success ? 'success' : 'error',
        title: success ? 'Success!' : 'Error',
        html: message + (details ? `<br><small>${details}</small>` : ''),
        confirmButtonText: 'OK'
      });
    }

    // Helper: Close WooCommerce dropdown
    function closeWooDropdown() {
      const dropdown = document.getElementById('woo-sync-dropdown');
      if (dropdown) {
        dropdown.classList.remove('show');
      }
    }

    // 1. Import ALL products from WooCommerce
    window.importAllFromWoo = async function() {
      closeWooDropdown();
      const result = await Swal.fire({
        icon: 'question',
        title: 'Import All Products?',
        html: 'This will import all products from your WooCommerce store.<br><small>Existing products will be updated by SKU</small>',
        showCancelButton: true,
        confirmButtonText: 'Yes, Import All',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#ff9800'
      });

      if (!result.isConfirmed) return;

      showWooLoading('Importing from WooCommerce');

      try {
        const response = await fetch('/inventory/public/woocommerce/import/all', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({
            api_id: WOO_API_ID
          })
        });

        const data = await response.json();

        if (data.success || data.success_count > 0) {
          showWooResult(true, data.message,
            `Created: ${data.created_count}, Updated: ${data.updated_count}, Failed: ${data.fail_count}`);
          setTimeout(() => location.reload(), 2000);
        } else {
          // Check if it's a rate limit error
          if (data.rate_limited) {
            const resetTime = Math.ceil(data.reset_in);
            let timeMessage;

            if (resetTime <= 1) {
              timeMessage = 'a few seconds';
            } else if (resetTime < 60) {
              timeMessage = `${resetTime} second${resetTime !== 1 ? 's' : ''}`;
            } else {
              const minutes = Math.ceil(resetTime / 60);
              timeMessage = `${minutes} minute${minutes !== 1 ? 's' : ''}`;
            }

            Swal.fire({
              icon: 'warning',
              title: 'Rate Limit Exceeded',
              html: `<p>${data.error}</p><p>Please try again in <strong>${timeMessage}</strong>.</p>`,
              confirmButtonText: 'OK'
            });
          } else {
            showWooResult(false, data.message || 'Import failed');
          }
        }
      } catch (error) {
        showWooResult(false, 'Error: ' + error.message);
      }
    };

    // 2. Sync ALL products TO WooCommerce
    window.syncAllToWoo = async function() {
      closeWooDropdown();
      const result = await Swal.fire({
        icon: 'warning',
        title: 'Sync All Products?',
        html: 'This will push ALL inventory products to WooCommerce.<br><small>This may take several minutes</small>',
        showCancelButton: true,
        confirmButtonText: 'Yes, Sync All',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#f44336'
      });

      if (!result.isConfirmed) return;

      showWooLoading('Syncing Products to WooCommerce');

      try {
        const response = await fetch('/inventory/public/woocommerce/sync/all', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({
            api_id: WOO_API_ID
          })
        });

        const data = await response.json();

        if (data.success || data.success_count > 0) {
          showWooResult(true, data.message,
            `Success: ${data.success_count}, Failed: ${data.fail_count}`);
          setTimeout(() => location.reload(), 2000);
        } else {
          // Check if it's a rate limit error
          if (data.rate_limited) {
            const resetTime = Math.ceil(data.reset_in);
            let timeMessage;

            if (resetTime <= 1) {
              timeMessage = 'a few seconds';
            } else if (resetTime < 60) {
              timeMessage = `${resetTime} second${resetTime !== 1 ? 's' : ''}`;
            } else {
              const minutes = Math.ceil(resetTime / 60);
              timeMessage = `${minutes} minute${minutes !== 1 ? 's' : ''}`;
            }

            Swal.fire({
              icon: 'warning',
              title: 'Rate Limit Exceeded',
              html: `<p>${data.error}</p><p>Please try again in <strong>${timeMessage}</strong>.</p>`,
              confirmButtonText: 'OK'
            });
          } else {
            showWooResult(false, data.message || 'Sync failed');
          }
        }
      } catch (error) {
        showWooResult(false, 'Error: ' + error.message);
      }
    };

    // 3. Select specific products to push (uses existing selection manager)
    window.selectProductsToPush = function() {
      closeWooDropdown();

      // Trigger the existing selection mode
      const toggleBtn = document.getElementById('toggle-selection');
      if (toggleBtn && window.selectionManager) {
        window.selectionManager.toggleSelectionMode();
      }
    };

    // Handle push selected products button in toolbar
    document.getElementById('push-selected-woo')?.addEventListener('click', async function() {
      if (!window.selectionManager) return;

      const selectedIds = Array.from(window.selectionManager.state.selectedIds);

      if (selectedIds.length === 0) {
        Swal.fire({
          icon: 'warning',
          title: 'No Products Selected',
          text: 'Please select at least one product to push to WooCommerce',
          confirmButtonColor: '#4CAF50'
        });
        return;
      }

      // Confirm
      const result = await Swal.fire({
        icon: 'warning',
        title: 'Push Selected Products?',
        html: `This will push ${selectedIds.length} product(s) to WooCommerce.<br><small>This may take a few minutes</small>`,
        showCancelButton: true,
        confirmButtonText: 'Yes, Push',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#4CAF50'
      });

      if (!result.isConfirmed) return;

      showWooLoading(`Syncing ${selectedIds.length} Selected Product${selectedIds.length > 1 ? 's' : ''}`);

      try {
        const response = await fetch('/inventory/public/woocommerce/sync/selected', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({
            api_id: WOO_API_ID,
            product_ids: selectedIds
          })
        });

        const data = await response.json();

        if (data.success || data.success_count > 0) {
          showWooResult(true, data.message,
            `Success: ${data.success_count}, Failed: ${data.fail_count}`);

          // Exit selection mode and reload
          window.selectionManager.handleCancel();
          setTimeout(() => location.reload(), 2000);
        } else {
          // Check if it's a rate limit error
          if (data.rate_limited) {
            const resetTime = Math.ceil(data.reset_in);
            let timeMessage;

            if (resetTime <= 1) {
              timeMessage = 'a few seconds';
            } else if (resetTime < 60) {
              timeMessage = `${resetTime} second${resetTime !== 1 ? 's' : ''}`;
            } else {
              const minutes = Math.ceil(resetTime / 60);
              timeMessage = `${minutes} minute${minutes !== 1 ? 's' : ''}`;
            }

            Swal.fire({
              icon: 'warning',
              title: 'Rate Limit Exceeded',
              html: `<p>${data.error}</p><p>Please try again in <strong>${timeMessage}</strong>.</p>`,
              confirmButtonText: 'OK'
            });
          } else {
            showWooResult(false, data.message || 'Push failed');
          }
        }
      } catch (error) {
        showWooResult(false, 'Error: ' + error.message);
      }
    });
  });

  // Variation Details Modal Functions
  window.openVariationDetails = function(variationId) {
    const modal = document.getElementById('variation-details-modal');
    const modalContent = document.getElementById('variation-details-content');

    // Show modal
    modal.classList.add('show');
    document.body.classList.add('no-scroll');

    // Show loading state
    modalContent.innerHTML = '<div class="modal-loading"><i class="fas fa-spinner fa-spin"></i><p>Loading variation details...</p></div>';

    // Fetch variation details
    fetch(`<?php echo $baseUrl; ?>/products/variations/${variationId}`, {
        method: 'GET',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Content-Type': 'application/json'
        }
      })
      .then(response => {
        if (!response.ok) {
          throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
      })
      .then(data => {
        if (data.success && data.variation) {
          displayVariationDetails(data.variation);
        } else {
          console.error('API returned error:', data);
          modalContent.innerHTML = `<div class="modal-error"><i class="fas fa-exclamation-triangle"></i><p>Failed to load variation details${data.message ? ': ' + data.message : ''}</p></div>`;
        }
      })
      .catch(error => {
        console.error('Error fetching variation details:', error);
        modalContent.innerHTML = `<div class="modal-error"><i class="fas fa-exclamation-triangle"></i><p>Error loading variation details: ${error.message}</p></div>`;
      });
  };

  function displayVariationDetails(variation) {
    const modalContent = document.getElementById('variation-details-content');

    // Build attributes display
    let attributesHTML = '';
    if (variation.attributes && variation.attributes.length > 0) {
      attributesHTML = '<div class="meta-item full-width"><label>Attributes:</label><div class="attribute-badges">';
      variation.attributes.forEach(attr => {
        const termValue = attr.term_name || attr.term_value || attr.value || '';
        attributesHTML += `<span class="attribute-badge"><strong>${attr.attribute_name}:</strong> ${termValue}</span>`;
      });
      attributesHTML += '</div></div>';
    }

    modalContent.innerHTML = `
      <div class="product-details-grid">
        <div class="product-image-section">
          <img src="${variation.image || 'https://placehold.co/300x300'}"
               alt="Variation Image"
               class="product-detail-image">
        </div>
        <div class="product-info-section">
          <div class="product-header">
            <h3>Variation #${variation.id}</h3>
            <span class="status-badge ${variation.enabled == 1 ? 'published' : 'draft'}">
              ${variation.enabled == 1 ? 'Enabled' : 'Disabled'}
            </span>
          </div>

          <div class="product-meta-grid">
            ${attributesHTML}

            <div class="meta-item">
              <label>SKU:</label>
              <span>${variation.sku || 'N/A'}</span>
            </div>
            <div class="meta-item">
              <label>Regular Price:</label>
              <span class="price-value">${window.CurrencyFormatter ? window.CurrencyFormatter.format(variation.regular_price || 0) : '$' + Number(variation.regular_price || 0).toFixed(2)}</span>
            </div>
            ${variation.sale_price ? `
              <div class="meta-item">
                <label>Sale Price:</label>
                <span class="price-value sale-price">${window.CurrencyFormatter ? window.CurrencyFormatter.format(variation.sale_price) : '$' + Number(variation.sale_price).toFixed(2)}</span>
              </div>
            ` : ''}
            <div class="meta-item">
              <label>Stock Quantity:</label>
              <span><i class="fas fa-box"></i> ${variation.stock_quantity || 0} units</span>
            </div>
            <div class="meta-item">
              <label>Stock Status:</label>
              <span class="${variation.stock_status === 'instock' ? 'text-success' : 'text-danger'}">
                ${variation.stock_status === 'instock' ? 'In Stock' : variation.stock_status === 'outofstock' ? 'Out of Stock' : 'On Backorder'}
              </span>
            </div>
            ${variation.manage_stock == 1 ? `
              <div class="meta-item">
                <label>Manage Stock:</label>
                <span class="text-success"><i class="fas fa-check-circle"></i> Yes</span>
              </div>
            ` : ''}
            ${variation.low_stock_amount ? `
              <div class="meta-item">
                <label>Low Stock Threshold:</label>
                <span>${variation.low_stock_amount} units</span>
              </div>
            ` : ''}
            ${variation.enable_low_stock_alert == 1 ? `
              <div class="meta-item">
                <label>Low Stock Alert:</label>
                <span class="text-success"><i class="fas fa-check-circle"></i> Enabled</span>
              </div>
            ` : ''}
            ${variation.backorders ? `
              <div class="meta-item">
                <label>Backorders:</label>
                <span>${variation.backorders === 'no' ? 'Not Allowed' : variation.backorders === 'notify' ? 'Allowed with Notification' : 'Allowed'}</span>
              </div>
            ` : ''}
            ${variation.weight || variation.length || variation.width || variation.height ? `
              <div class="meta-item full-width">
                <label>Dimensions & Weight:</label>
                <span>
                  ${variation.weight ? `Weight: ${variation.weight} kg` : ''}
                  ${variation.length || variation.width || variation.height ? ` | Size: ${variation.length || '?'} × ${variation.width || '?'} × ${variation.height || '?'} cm` : ''}
                </span>
              </div>
            ` : ''}
            ${variation.shipping_class ? `
              <div class="meta-item">
                <label>Shipping Class:</label>
                <span>${variation.shipping_class}</span>
              </div>
            ` : ''}
            ${variation.tax_class ? `
              <div class="meta-item">
                <label>Tax Class:</label>
                <span>${variation.tax_class}</span>
              </div>
            ` : ''}
            ${variation.woocommerce_variation_id ? `
              <div class="meta-item">
                <label>WooCommerce ID:</label>
                <span>${variation.woocommerce_variation_id}</span>
              </div>
            ` : ''}
          </div>

          ${variation.description ? `
            <div class="product-description">
              <label>Description:</label>
              <p>${variation.description}</p>
            </div>
          ` : ''}

          <div class="modal-actions">
            <button class="btn btn-primary" onclick="window.location.href='<?php echo $baseUrl; ?>/products/edit/${variation.parent_id}?tab=variations&variation_id=${variation.id}'">
              <i class="fas fa-edit"></i> Edit
            </button>
            <button class="btn btn-secondary" onclick="closeVariationDetailsModal()">
              <i class="fas fa-times"></i> Close
            </button>
          </div>
        </div>
      </div>
    `;
  }

  window.closeVariationDetailsModal = function() {
    const modal = document.getElementById('variation-details-modal');
    modal.classList.remove('show');
    document.body.classList.remove('no-scroll');
  };

  // Event listeners for variation modal
  document.addEventListener('DOMContentLoaded', function() {
    const variationModal = document.getElementById('variation-details-modal');
    const closeBtn = variationModal.querySelector('.close');

    closeBtn.addEventListener('click', closeVariationDetailsModal);

    // Close modal when clicking outside
    variationModal.addEventListener('click', function(e) {
      if (e.target === variationModal) {
        closeVariationDetailsModal();
      }
    });

    // Close modal with Escape key
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape' && variationModal.classList.contains('show')) {
        closeVariationDetailsModal();
      }
    });
  });
</script>

<script>
  // Variation collapse/expand functionality with localStorage
  // Define globally so it can be called from gridSortComplete event
  const VARIATION_STORAGE_KEY = 'productVariationsExpandedState';

  // Get expanded state from localStorage
  function getExpandedState() {
    try {
      const stored = localStorage.getItem(VARIATION_STORAGE_KEY);
      return stored ? JSON.parse(stored) : {};
    } catch (e) {
      console.error('Error reading variation state from localStorage:', e);
      return {};
    }
  }

  // Save expanded state to localStorage
  function saveExpandedState(productId, isExpanded) {
    try {
      const state = getExpandedState();
      if (isExpanded) {
        state[productId] = true;
      } else {
        delete state[productId];
      }
      localStorage.setItem(VARIATION_STORAGE_KEY, JSON.stringify(state));
    } catch (e) {
      console.error('Error saving variation state to localStorage:', e);
    }
  }

  // Make function globally available
  window.initVariationCollapse = function() {
    // Find all parent product rows with variations
    const parentRows = document.querySelectorAll('.parent-product-row');
    const expandedState = getExpandedState();

    console.log('Initializing variation collapse for', parentRows.length, 'products');

    parentRows.forEach(function(parentRow) {
      const productId = parentRow.dataset.productId;
      const toggleIcon = parentRow.querySelector('.variation-toggle');

      if (!toggleIcon) {
        console.log('No toggle icon found for product', productId);
        return;
      }

      // Check if this row already has the click handler initialized
      if (parentRow.dataset.collapseInitialized === 'true') {
        console.log('Already initialized for product', productId);
        return;
      }

      // Mark as initialized
      parentRow.dataset.collapseInitialized = 'true';
      console.log('Initializing collapse for product', productId);

      // Restore saved state from localStorage
      if (expandedState[productId]) {
        const variationRows = document.querySelectorAll(`.variation-row[data-parent-id="${productId}"]`);
        const icon = toggleIcon.querySelector('i');

        variationRows.forEach(function(row) {
          row.style.display = '';
        });
        icon.classList.remove('fa-chevron-right');
        icon.classList.add('fa-chevron-down');
      }

      // Add click handler to specific cells only (not the actions cell)
      const allCells = parentRow.querySelectorAll('td');
      console.log('Found', allCells.length, 'cells for product', productId);

      const clickHandler = function(e) {
        console.log('Cell clicked for product', productId, 'Target:', e.target);
        // Don't prevent default if clicking on a link or button
        if (e.target.tagName === 'A' || e.target.closest('a') || e.target.tagName === 'BUTTON' || e.target.closest('button')) {
          console.log('Click on link/button detected, allowing default action');
          return;
        }
        e.preventDefault();
        toggleVariations(productId, toggleIcon);
      };

      allCells.forEach(function(cell, index) {
        const hasActions = cell.querySelector('.product-actions');
        const hasSelection = cell.querySelector('.selection-indicator');

        console.log('Cell', index, 'for product', productId, '- hasActions:', !!hasActions, 'hasSelection:', !!hasSelection);

        // Skip cells that contain product-actions or selection-indicator
        if (hasActions || hasSelection) {
          console.log('Skipping cell', index, 'with actions/selection for product', productId);
          return;
        }
        console.log('Adding click handler to cell', index, 'for product', productId);
        cell.style.cursor = 'pointer';
        cell.addEventListener('click', clickHandler, false);
      });

      // Also add click handler specifically to the toggle icon for better UX
      toggleIcon.addEventListener('click', function(e) {
        e.stopPropagation();
        toggleVariations(productId, toggleIcon);
      });
    });
  }

  function toggleVariations(parentId, toggleIcon) {
    // Find all variation rows for this parent
    const variationRows = document.querySelectorAll(`.variation-row[data-parent-id="${parentId}"]`);
    const icon = toggleIcon.querySelector('i');

    if (!variationRows.length) return;

    // Check current state
    const isCollapsed = variationRows[0].style.display === 'none';

    variationRows.forEach(function(row) {
      if (isCollapsed) {
        // Expand
        row.style.display = '';
        icon.classList.remove('fa-chevron-right');
        icon.classList.add('fa-chevron-down');
      } else {
        // Collapse
        row.style.display = 'none';
        icon.classList.remove('fa-chevron-down');
        icon.classList.add('fa-chevron-right');
      }
    });

    // Save state to localStorage
    saveExpandedState(parentId, isCollapsed);
  }

  // Initialize variation collapse with proper timing
  function safeInitVariationCollapse() {
    if (document.readyState === 'loading') {
      // DOM not ready yet, wait for DOMContentLoaded
      document.addEventListener('DOMContentLoaded', function() {
        setTimeout(window.initVariationCollapse, 150);
      });
    } else {
      // DOM already loaded, initialize immediately
      setTimeout(window.initVariationCollapse, 50);
    }
  }

  // Initialize on page load
  safeInitVariationCollapse();

  // Also initialize after window fully loads as fallback
  window.addEventListener('load', function() {
    setTimeout(window.initVariationCollapse, 200);
  });

  // Also reinitialize after AJAX updates
  document.addEventListener('ajaxSearchResultsRendered', function() {
    setTimeout(window.initVariationCollapse, 150);
  });
</script>

<?php
require_once __DIR__ . '/../../Helpers/SweetAlert.php';
?>
<script>
  // Debug: Check if session variables exist

  <?php echo SweetAlert::render(); ?>
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>