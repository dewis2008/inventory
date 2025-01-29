<!-- Mobile Menu Button -->
<button class="mobile-menu-btn">
    <i class="fas fa-bars menu-icon"></i>
    <i class="fas fa-times close-icon"></i>
</button>

<!-- Side Navigation -->
<div class="sidenav">
    <!-- User Profile Section -->
    <div class="user-profile">
        <img src="<?php echo $baseUrl; ?>/images/default-avatar.png" alt="User Avatar">
        <div class="user-name">John Doe</div>
        <div class="user-role">Administrator</div>
    </div>

    <!-- Main Navigation -->
    <a href="dashboard.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'class="active"' : ''; ?>>
        <i class="fas fa-tachometer-alt"></i> Dashboard
    </a>
    <a href="products.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'products.php' || basename($_SERVER['PHP_SELF']) == 'edit-product.php') ? 'class="active"' : ''; ?>>
        <i class="fas fa-box"></i> Products
    </a>
    <a href="categories.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'categories.php' || basename($_SERVER['PHP_SELF']) == 'edit-category.php') ? 'class="active"' : ''; ?>>
        <i class="fas fa-tags"></i> Categories
    </a>
    <a href="suppliers.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'suppliers.php' || basename($_SERVER['PHP_SELF']) == 'edit-supplier.php') ? 'class="active"' : ''; ?>>
        <i class="fas fa-truck"></i> Suppliers
    </a>
    <a href="stock-movements.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'stock-movements.php') ? 'class="active"' : ''; ?>>
        <i class="fas fa-exchange-alt"></i> Stock Movements
    </a>
    <a href="reports.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'reports.php') ? 'class="active"' : ''; ?>>
        <i class="fas fa-chart-bar"></i> Reports
    </a>
    <a href="settings.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'settings.php') ? 'class="active"' : ''; ?>>
        <i class="fas fa-cog"></i> Settings
    </a>

    <!-- Quick Actions -->
    <div class="quick-actions">
        <h3 class="quick-actions-title">Quick Actions</h3>
        <hr class="divider">
        <a href="new-product.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'new-product.php') ? 'class="active"' : ''; ?>>
            <i class="fas fa-box-open"></i> Add Product
        </a>
        <a href="new-category.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'new-category.php') ? 'class="active"' : ''; ?>>
            <i class="fas fa-tag"></i> Add Category
        </a>
        <a href="new-supplier.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'new-supplier.php') ? 'class="active"' : ''; ?>>
            <i class="fas fa-truck"></i> Add Supplier
        </a>
        <a href="new-movement.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'new-movement.php') ? 'class="active"' : ''; ?>>
            <i class="fas fa-exchange-alt"></i> Add Movement
        </a>
        <a href="logout.php">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</div>

<!-- Overlay for mobile menu -->
<div class="menu-overlay"></div>