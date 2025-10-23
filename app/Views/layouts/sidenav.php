<!-- Top Black Line -->
<div class="top-bar">
    <!-- User Profile Section -->
    <div class="user-profile">

        <?php

        use App\Controllers\AuthController;

        $currentUser = AuthController::getCurrentUser();
        $fullName = isset($currentUser['first_name']) && isset($currentUser['last_name'])
            ? $currentUser['first_name'] . ' ' . $currentUser['last_name']
            : ($currentUser['username'] ?? 'Guest');
        ?>
        <div class="user-name"><?php echo htmlspecialchars($fullName); ?></div>
        <img src="<?php echo $baseUrl; ?>/images/default-avatar.png" alt="User Avatar">
    </div>
</div>

<!-- Mobile Menu Button -->
<button class="mobile-menu-btn">
    <i class="fas fa-bars menu-icon"></i>
    <i class="fas fa-times close-icon"></i>
</button>

<!-- Side Navigation -->
<div class="sidenav">
    <!-- Logo Section -->
    <div class="logo-section">
        <img src="<?php echo $baseUrl; ?>/images/bizzhub-high-resolution-logo-transparent.png" alt="BizzHub Logo">
    </div>

    <!-- Main Navigation -->
    <div class="main-nav">
        <a href="/inventory/public/dashboard" <?php echo (strpos($_SERVER['REQUEST_URI'], '/inventory/public/dashboard') !== false) ? 'class="active"' : ''; ?>>
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        <?php
        // Build products link that preserves current search/filter/sort/per_page (page intentionally reset via JS)
        $productsLink = "/inventory/public/products";
        if (strpos($_SERVER['REQUEST_URI'], '/inventory/public/products') !== false) {
            $currentQuery = $_SERVER['QUERY_STRING'] ?? '';
            parse_str($currentQuery, $currentParams);
            $allowedKeys = ['q', 'search', 'show_active', 'show_inactive', 'stock_status', 'category', 'supplier', 'sort_column', 'sort_direction', 'per_page'];
            $params = [];
            foreach ($allowedKeys as $key) {
                if (isset($currentParams[$key]) && $currentParams[$key] !== '') {
                    $params[$key] = $currentParams[$key];
                }
            }
            if (!empty($params)) {
                $productsLink .= '?' . http_build_query($params);
            }
        }
        ?>
        <a href="<?= $productsLink ?>" <?php echo (strpos($_SERVER['REQUEST_URI'], '/inventory/public/products') !== false) ? 'class="active"' : ''; ?>>
            <i class="fas fa-box"></i> Products
        </a>
        <?php
        // Build categories link preserving search/status/sort/per_page
        $categoriesLink = "/inventory/public/categories";
        if (strpos($_SERVER['REQUEST_URI'], '/inventory/public/categories') !== false) {
            $currentQuery = $_SERVER['QUERY_STRING'] ?? '';
            parse_str($currentQuery, $currentParams);
            $allowedKeys = ['q', 'search', 'show_active', 'show_inactive', 'sort_column', 'sort_direction', 'per_page'];
            $params = [];
            foreach ($allowedKeys as $key) {
                if (isset($currentParams[$key]) && $currentParams[$key] !== '') {
                    $params[$key] = $currentParams[$key];
                }
            }
            if (!empty($params)) {
                $categoriesLink .= '?' . http_build_query($params);
            }
        }
        ?>
        <a href="<?= $categoriesLink ?>" <?php echo (strpos($_SERVER['REQUEST_URI'], '/inventory/public/categories') !== false) ? 'class="active"' : ''; ?>>
            <i class="fas fa-tags"></i> Categories
        </a>
        <?php
        // Build suppliers link preserving search/status/sort/per_page
        $suppliersLink = "/inventory/public/suppliers";
        if (strpos($_SERVER['REQUEST_URI'], '/inventory/public/suppliers') !== false) {
            $currentQuery = $_SERVER['QUERY_STRING'] ?? '';
            parse_str($currentQuery, $currentParams);
            $allowedKeys = ['q', 'search', 'show_active', 'show_inactive', 'sort_column', 'sort_direction', 'per_page'];
            $params = [];
            foreach ($allowedKeys as $key) {
                if (isset($currentParams[$key]) && $currentParams[$key] !== '') {
                    $params[$key] = $currentParams[$key];
                }
            }
            if (!empty($params)) {
                $suppliersLink .= '?' . http_build_query($params);
            }
        }
        ?>
        <a href="<?= $suppliersLink ?>" <?php echo (strpos($_SERVER['REQUEST_URI'], '/inventory/public/suppliers') !== false) ? 'class="active"' : ''; ?>>
            <i class="fas fa-truck"></i> Suppliers
        </a>
        <?php
        // Build stock movements link preserving search/in-out/sort/per_page
        $stockMovementsLink = "/inventory/public/stock-movements";
        if (strpos($_SERVER['REQUEST_URI'], '/inventory/public/stock-movements') !== false) {
            $currentQuery = $_SERVER['QUERY_STRING'] ?? '';
            parse_str($currentQuery, $currentParams);
            $allowedKeys = ['q', 'search', 'show_in', 'show_out', 'sort_column', 'sort_direction', 'per_page'];
            $params = [];
            foreach ($allowedKeys as $key) {
                if (isset($currentParams[$key]) && $currentParams[$key] !== '') {
                    $params[$key] = $currentParams[$key];
                }
            }
            if (!empty($params)) {
                $stockMovementsLink .= '?' . http_build_query($params);
            }
        }
        ?>
        <a href="<?= $stockMovementsLink ?>" <?php echo (strpos($_SERVER['REQUEST_URI'], '/inventory/public/stock-movements') !== false) ? 'class="active"' : ''; ?>>
            <i class="fas fa-exchange-alt"></i> Stock Movements
        </a>
        <a href="/inventory/public/settings" <?php echo (strpos($_SERVER['REQUEST_URI'], '/inventory/public/settings') !== false) ? 'class="active"' : ''; ?>>
            <i class="fas fa-cog"></i> Settings
        </a>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions-wrapper">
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
</div>

<!-- Mobile Overlay -->
<div class="mobile-overlay"></div>