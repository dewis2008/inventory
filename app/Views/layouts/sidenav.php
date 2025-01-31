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
        <div class="user-name">Deividas Pilibaitis</div>
        <div class="user-role">Administrator</div>
    </div>

    <!-- Main Navigation -->
    <a href="/inventory/public/dashboard" <?php echo (strpos($_SERVER['REQUEST_URI'], '/inventory/public/dashboard') !== false) ? 'class="active"' : ''; ?>>
        <i class="fas fa-tachometer-alt"></i> Dashboard
    </a>
    <a href="/inventory/public/products" <?php echo (strpos($_SERVER['REQUEST_URI'], '/inventory/public/products') !== false && strpos($_SERVER['REQUEST_URI'], '/new') === false) ? 'class="active"' : ''; ?>>
        <i class="fas fa-box"></i> Products
    </a>
    <a href="/inventory/public/categories" <?php echo (strpos($_SERVER['REQUEST_URI'], '/inventory/public/categories') !== false && strpos($_SERVER['REQUEST_URI'], '/new') === false) ? 'class="active"' : ''; ?>>
        <i class="fas fa-tags"></i> Categories
    </a>
    <a href="/inventory/public/suppliers" <?php echo (strpos($_SERVER['REQUEST_URI'], '/inventory/public/suppliers') !== false && strpos($_SERVER['REQUEST_URI'], '/new') === false) ? 'class="active"' : ''; ?>>
        <i class="fas fa-truck"></i> Suppliers
    </a>
    <a href="/inventory/public/stock-movements" <?php echo (strpos($_SERVER['REQUEST_URI'], '/inventory/public/stock-movements') !== false && strpos($_SERVER['REQUEST_URI'], '/new') === false) ? 'class="active"' : ''; ?>>
        <i class="fas fa-exchange-alt"></i> Stock Movements
    </a>
    <a href="/inventory/public/reports" <?php echo (strpos($_SERVER['REQUEST_URI'], '/inventory/public/reports') !== false) ? 'class="active"' : ''; ?>>
        <i class="fas fa-chart-bar"></i> Reports
    </a>
    <a href="/inventory/public/settings" <?php echo (strpos($_SERVER['REQUEST_URI'], '/inventory/public/settings') !== false) ? 'class="active"' : ''; ?>>
        <i class="fas fa-cog"></i> Settings
    </a>

    <!-- Quick Actions -->
    <div class="quick-actions">
        <h3 class="quick-actions-title">Quick Actions</h3>
        <hr class="divider">
        <a href="/inventory/public/products/new" <?php echo ($_SERVER['REQUEST_URI'] === '/inventory/public/products/new') ? 'class="active"' : ''; ?>>
            <i class="fas fa-box-open"></i> Add Product
        </a>
        <a href="/inventory/public/categories/new" <?php echo ($_SERVER['REQUEST_URI'] === '/inventory/public/categories/new') ? 'class="active"' : ''; ?>>
            <i class="fas fa-tag"></i> Add Category
        </a>
        <a href="/inventory/public/suppliers/new" <?php echo ($_SERVER['REQUEST_URI'] === '/inventory/public/suppliers/new') ? 'class="active"' : ''; ?>>
            <i class="fas fa-truck-loading"></i> Add Supplier
        </a>
        <a href="/inventory/public/stock-movements/new" <?php echo (strpos($_SERVER['REQUEST_URI'], '/inventory/public/stock-movements/new') !== false) ? 'class="active"' : ''; ?>>
            <i class="fas fa-exchange-alt"></i> Add Movement
        </a>
        <a href="/inventory/public/logout">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</div>

<!-- Overlay for mobile menu -->
<div class="menu-overlay"></div>