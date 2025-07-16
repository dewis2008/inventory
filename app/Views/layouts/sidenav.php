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
        <?php

        use App\Controllers\AuthController;
        use App\Helpers\MultiSessionManager;

        $currentUser = AuthController::getCurrentUser();
        $fullName = isset($currentUser['first_name']) && isset($currentUser['last_name'])
            ? $currentUser['first_name'] . ' ' . $currentUser['last_name']
            : ($currentUser['username'] ?? 'Guest');

        $activeSessions = MultiSessionManager::getActiveSessions();
        $currentUserId = MultiSessionManager::getCurrentUserId();
        $sessionCount = count($activeSessions);
        ?>
        <div class="user-name"><?php echo htmlspecialchars($fullName); ?></div>

        <?php if ($sessionCount > 1): ?>
            <div class="account-switcher">
                <button class="account-switcher-btn" onclick="toggleAccountSwitcher()">
                    <i class="fas fa-users"></i> Switch Account (<?php echo $sessionCount; ?>)
                </button>
                <div class="account-list" id="accountList">
                    <?php foreach ($activeSessions as $session): ?>
                        <div class="account-item <?php echo ($session['user_id'] == $currentUserId) ? 'current' : ''; ?>"
                            onclick="switchToAccount(<?php echo $session['user_id']; ?>)">
                            <div class="account-info">
                                <div class="account-name"><?php echo htmlspecialchars($session['full_name']); ?></div>
                                <div class="account-username">@<?php echo htmlspecialchars($session['username']); ?></div>
                            </div>
                            <?php if ($session['user_id'] == $currentUserId): ?>
                                <div class="current-indicator">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    <div class="account-actions">
                        <button class="add-account-btn" onclick="addNewAccount()">
                            <i class="fas fa-plus"></i> Add Account
                        </button>
                        <button class="logout-all-btn" onclick="logoutAll()">
                            <i class="fas fa-sign-out-alt"></i> Logout All
                        </button>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Main Navigation -->
    <a href="/inventory/public/dashboard" <?php echo (strpos($_SERVER['REQUEST_URI'], '/inventory/public/dashboard') !== false) ? 'class="active"' : ''; ?>>
        <i class="fas fa-tachometer-alt"></i> Dashboard
    </a>
    <!-- Replace the existing Products link with this code -->
    <?php
    // Build products link that preserves current filter state
    $productsLink = "/inventory/public/products";

    // Check if we're already on a products page and extract filter parameters
    if (strpos($_SERVER['REQUEST_URI'], '/inventory/public/products') !== false) {
        $currentQuery = $_SERVER['QUERY_STRING'] ?? '';

        // Parse current query string
        parse_str($currentQuery, $currentParams);

        // Extract only filter-related parameters (exclude page, per_page, sort parameters)
        $filterParams = [];
        $filterKeys = ['q', 'search', 'show_active', 'show_inactive', 'stock_status'];

        foreach ($filterKeys as $key) {
            if (isset($currentParams[$key]) && $currentParams[$key] !== '') {
                $filterParams[$key] = $currentParams[$key];
            }
        }

        // Add filter parameters to the link if any exist
        if (!empty($filterParams)) {
            $productsLink .= '?' . http_build_query($filterParams);
        }
    }
    ?>
    <a href="<?= $productsLink ?>" <?php echo (strpos($_SERVER['REQUEST_URI'], '/inventory/public/products') !== false) ? 'class="active"' : ''; ?>>
        <i class="fas fa-box"></i> Products
    </a>
    <a href="/inventory/public/categories" <?php echo (strpos($_SERVER['REQUEST_URI'], '/inventory/public/categories') !== false) ? 'class="active"' : ''; ?>>
        <i class="fas fa-tags"></i> Categories
    </a>
    <a href="/inventory/public/suppliers" <?php echo (strpos($_SERVER['REQUEST_URI'], '/inventory/public/suppliers') !== false) ? 'class="active"' : ''; ?>>
        <i class="fas fa-truck"></i> Suppliers
    </a>
    <a href="/inventory/public/stock-movements" <?php echo (strpos($_SERVER['REQUEST_URI'], '/inventory/public/stock-movements') !== false) ? 'class="active"' : ''; ?>>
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
        <?php if ($sessionCount > 1): ?>
            <a href="/inventory/public/logout" onclick="return confirmLogout(event)">
                <i class="fas fa-sign-out-alt"></i> Logout Current
            </a>
        <?php else: ?>
            <a href="/inventory/public/logout">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Mobile Overlay -->
<div class="mobile-overlay"></div>