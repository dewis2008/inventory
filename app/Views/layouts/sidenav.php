<!-- Mobile Nav Menu Button (Right side) -->
<button class="mobile-menu-btn">
    <i class="fas fa-bars menu-icon"></i>
    <i class="fas fa-times close-icon"></i>
</button>

<!-- Mobile Header Menu Button (Left side) -->
<button class="mobile-header-menu-btn">
    <i class="fas fa-ellipsis-v menu-icon"></i>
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
            <i class="fas fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>
        <?php
        // Build products link that preserves current search/filter/sort/per_page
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
            <i class="fas fa-box"></i>
            <span>Products</span>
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
            <i class="fas fa-tags"></i>
            <span>Categories</span>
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
            <i class="fas fa-truck"></i>
            <span>Suppliers</span>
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
            <i class="fas fa-exchange-alt"></i>
            <span>Stock Movements</span>
        </a>
        <a href="#" class="nav-item-settings" id="settingsToggle" <?php echo (strpos($_SERVER['REQUEST_URI'], '/inventory/public/settings') !== false) ? 'class="active"' : ''; ?>>
            <i class="fas fa-cog"></i>
            <span>Settings</span>
        </a>
    </div>

    <!-- Settings Navigation (Hidden by default) -->
    <div class="settings-nav" id="settingsNav">
        <a href="#" class="back-button" id="backToMain">
            <i class="fas fa-arrow-left"></i>
            <span>Settings</span>
        </a>
        <a href="/inventory/public/settings?tab=account" <?php echo (strpos($_SERVER['REQUEST_URI'], '/settings') !== false && (!isset($_GET['tab']) || $_GET['tab'] === 'account')) ? 'class="active"' : ''; ?>>
            <i class="fas fa-user-circle"></i>
            <span>Profile</span>
        </a>
        <a href="/inventory/public/settings?tab=inventory" <?php echo (isset($_GET['tab']) && $_GET['tab'] === 'inventory') ? 'class="active"' : ''; ?>>
            <i class="fas fa-boxes"></i>
            <span>Inventory</span>
        </a>
        <a href="/inventory/public/settings?tab=woocommerce" <?php echo (isset($_GET['tab']) && $_GET['tab'] === 'woocommerce') ? 'class="active"' : ''; ?>>
            <i class="fas fa-plug"></i>
            <span>Integration</span>
        </a>
        <a href="/inventory/public/settings?tab=data" <?php echo (isset($_GET['tab']) && $_GET['tab'] === 'data') ? 'class="active"' : ''; ?>>
            <i class="fas fa-database"></i>
            <span>Data</span>
        </a>
        <a href="/inventory/public/settings?tab=danger" <?php echo (isset($_GET['tab']) && $_GET['tab'] === 'danger') ? 'class="active"' : ''; ?>>
            <i class="fas fa-exclamation-triangle"></i>
            <span>Danger Zone</span>
        </a>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions-wrapper">
        <div class="quick-actions">
            <h3 class="quick-actions-title">Quick Actions</h3>
            <hr class="divider">
            <a href="/inventory/public/products/new" <?php echo ($_SERVER['REQUEST_URI'] === '/inventory/public/products/new') ? 'class="active"' : ''; ?>>
                <i class="fas fa-plus-circle"></i>
                <span>Add Product</span>
            </a>
            <a href="/inventory/public/categories/new" <?php echo ($_SERVER['REQUEST_URI'] === '/inventory/public/categories/new') ? 'class="active"' : ''; ?>>
                <i class="fas fa-folder-plus"></i>
                <span>Add Category</span>
            </a>
            <a href="/inventory/public/suppliers/new" <?php echo ($_SERVER['REQUEST_URI'] === '/inventory/public/suppliers/new') ? 'class="active"' : ''; ?>>
                <i class="fas fa-user-plus"></i>
                <span>Add Supplier</span>
            </a>
            <a href="/inventory/public/stock-movements/new" <?php echo (strpos($_SERVER['REQUEST_URI'], '/inventory/public/stock-movements/new') !== false) ? 'class="active"' : ''; ?>>
                <i class="fas fa-arrow-right-arrow-left"></i>
                <span>Add Movement</span>
            </a>
            <a href="/inventory/public/logout">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </div>
</div>

<!-- Mobile Overlay -->
<div class="mobile-overlay"></div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Settings navigation switching
        const settingsToggles = document.querySelectorAll('#settingsToggle');
        const backToMainBtns = document.querySelectorAll('#backToMain');
        const mainNavs = document.querySelectorAll('.main-nav');
        const settingsNavs = document.querySelectorAll('.settings-nav');

        // Auto-open settings menu if we're on a settings page
        const currentPath = window.location.pathname;
        if (currentPath.includes('/settings')) {
            mainNavs.forEach(nav => nav.classList.add('hidden'));
            settingsNavs.forEach(nav => nav.classList.add('active'));
            settingsToggles.forEach(toggle => toggle.classList.add('active'));
        }

        settingsToggles.forEach(settingsToggle => {
            if (settingsToggle) {
                settingsToggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    mainNavs.forEach(nav => nav.classList.add('hidden'));
                    settingsNavs.forEach(nav => nav.classList.add('active'));
                    settingsToggles.forEach(toggle => toggle.classList.add('active'));
                });
            }
        });

        backToMainBtns.forEach(backToMain => {
            if (backToMain) {
                backToMain.addEventListener('click', function(e) {
                    e.preventDefault();
                    settingsNavs.forEach(nav => nav.classList.remove('active'));
                    mainNavs.forEach(nav => nav.classList.remove('hidden'));
                    settingsToggles.forEach(toggle => toggle.classList.remove('active'));
                    // Navigate to dashboard when going back from settings
                    window.location.href = '/inventory/public/dashboard';
                });
            }
        });
    });
</script>