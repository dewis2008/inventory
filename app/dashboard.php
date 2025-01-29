<?php
$pageTitle = "Dashboard";
include 'includes/header.php';
include 'includes/sidenav.php';
require_once __DIR__ . '/config/database.php';
require_once 'includes/constants.php';
require_once 'includes/product_management.php';
require_once 'includes/category_management.php';
require_once 'includes/supplier_management.php';
require_once 'functions.php';

// Initialize managers
$productManager = new ProductManager($conn);
$categoryManager = new CategoryManager($conn);
$supplierManager = new SupplierManager($conn);

// Get sales data first
$salesQuery = "SELECT 
    DATE_FORMAT(created_at, '%b') as month,
    COUNT(*) as total
    FROM products 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%m-%Y'), MONTH(created_at)
    ORDER BY created_at ASC";

$salesResult = $conn->query($salesQuery);
$salesData = [
    'labels' => [],
    'data' => []
];

while ($row = $salesResult->fetch_assoc()) {
    $salesData['labels'][] = $row['month'];
    $salesData['data'][] = $row['total'];
}

// Add debug line after salesData is defined
error_log("Sales Data: " . print_r($salesData, true));

// Get current and last month/year
$currentMonth = date('m');
$currentYear = date('Y');
$lastMonth = date('m', strtotime('-1 month'));
$lastYear = date('Y', strtotime('-1 month'));

// Get current month product count using ProductManager
$currentMonthQuery = "SELECT COUNT(*) as count FROM products WHERE MONTH(created_at) = ? AND YEAR(created_at) = ?";
$stmt = $conn->prepare($currentMonthQuery);
$stmt->bind_param("ss", $currentMonth, $currentYear);
$stmt->execute();
$currentMonthCount = $stmt->get_result()->fetch_assoc()['count'];

// Get last month product count using ProductManager
$lastMonthQuery = "SELECT COUNT(*) as count FROM products WHERE MONTH(created_at) = ? AND YEAR(created_at) = ?";
$stmt = $conn->prepare($lastMonthQuery);
$stmt->bind_param("ss", $lastMonth, $lastYear);
$stmt->execute();
$lastMonthCount = $stmt->get_result()->fetch_assoc()['count'];

// Calculate percentage change
$percentageChange = 0;
if ($lastMonthCount > 0) {
    $percentageChange = (($currentMonthCount - $lastMonthCount) / $lastMonthCount) * 100;
}

// Format percentage for display
$percentageFormatted = number_format(abs($percentageChange), 1);
$trendDirection = $percentageChange >= 0 ? 'up' : 'down';
$trendColor = $percentageChange >= 0 ? 'success' : 'danger';

// Get totals using ProductManager and CategoryManager methods
$totalProducts = count($productManager->getAllProducts());
$totalCategories = count($categoryManager->getAllCategories());
$totalSuppliers = count($supplierManager->getAllSuppliers());
$lowStockProducts = $productManager->getAllProducts(null, null, 'low-stock');
$lowStock = count($lowStockProducts);

// Get recent activities
$recentActivities = getRecentActivities(10);
?>

<div class="main">
    <div class="dashboard-header">
        <h1>Welcome Back, Admin</h1>
        <p class="current-date"><?php echo date('l, d M Y'); ?></p>
    </div>

    <div class="dashboard-grid">
        <div class="dashboard-card">
            <div class="card-header">
                <div>
                    <h3>Total Products</h3>
                    <p class="card-value"><?php echo $totalProducts; ?></p>
                </div>
                <div class="icon-wrapper products">
                    <i class="fas fa-box card-icon"></i>
                </div>
            </div>
            <div class="card-footer">
                <a href="products.php" class="view-all">View all products →</a>
            </div>
            <div class="card-footer">
                <span class="trend-<?php echo $trendDirection; ?> text-<?php echo $trendColor; ?>">
                    <i class="fas fa-arrow-<?php echo $trendDirection; ?>"></i>
                    <?php echo $percentageFormatted; ?>% from last month
                </span>
            </div>
        </div>

        <div class="dashboard-card">
            <div class="card-header">
                <div>
                    <h3>Low Stock Items</h3>
                    <p class="card-value"><?php echo $lowStock; ?></p>
                </div>
                <div class="icon-wrapper warning">
                    <i class="fas fa-exclamation-triangle card-icon"></i>
                </div>
            </div>
            <div class="card-footer">
                <a href="products.php?filter=low-stock" class="view-all">View all low stock items →</a>
            </div>
        </div>

        <div class="dashboard-card">
            <div class="card-header">
                <div>
                    <h3>Categories</h3>
                    <p class="card-value"><?php echo $totalCategories; ?></p>
                </div>
                <div class="icon-wrapper categories">
                    <i class="fas fa-tags card-icon"></i>
                </div>
            </div>
            <div class="card-footer">
                <a href="categories.php" class="view-all">Manage categories →</a>
            </div>
        </div>

        <div class="dashboard-card">
            <div class="card-header">
                <div>
                    <h3>Total Suppliers</h3>
                    <p class="card-value"><?php echo $totalSuppliers; ?></p>
                </div>
                <div class="icon-wrapper suppliers">
                    <i class="fas fa-truck card-icon"></i>
                </div>
            </div>
            <div class="card-footer">
                <a href="suppliers.php" class="view-all">View suppliers →</a>
            </div>
        </div>
    </div>

    <div class="dashboard-content">
        <div class="chart-section">
            <div class="chart-container">
                <div class="chart-header">
                    <h3>Products Overview</h3>
                    <div class="chart-actions">
                        <button class="btn-period active" data-period="weekly">Weekly</button>
                        <button class="btn-period" data-period="monthly">Monthly</button>
                        <button class="btn-period" data-period="yearly">Yearly</button>
                    </div>
                </div>
                <canvas id="salesChart"></canvas>
            </div>
        </div>

        <div class="activity-section">
            <div class="recent-activity">
                <div class="section-header">
                    <h3>Recent Activity</h3>
                </div>
                <?php foreach ($recentActivities as $activity): ?>
                    <div class="activity-item">
                        <div class="activity-icon <?php
                                                    echo isset($activity['action']) ?
                                                        ($activity['action'] === 'updated' ? 'bg-update' : ($activity['action'] === 'deleted' ? 'bg-delete' : 'bg-add')) : 'bg-add';
                                                    ?>">
                            <i class="fas fa-<?php
                                                echo isset($activity['action']) && $activity['action'] === 'deleted' ? 'trash' : (isset($activity['item_type']) ?
                                                    ($activity['item_type'] === 'product' ? 'box' : ($activity['item_type'] === 'category' ? 'tags' : 'truck')) : 'box');
                                                ?>"></i>
                        </div>
                        <div class="activity-content">
                            <p><?php echo ucfirst($activity['item_type'] ?? 'item') . " '" . htmlspecialchars($activity['item_name']) . "' was " . ($activity['action'] ?? 'added'); ?></p>
                            <span class="activity-time"><?php echo date('M j, Y g:i A', strtotime($activity['timestamp'])); ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<style>
    <?php include 'styles/dashboard.css'; ?>
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('salesChart').getContext('2d');
        const chart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($salesData['labels']); ?>,
                datasets: [{
                    label: 'Products Added',
                    data: <?php echo json_encode($salesData['data']); ?>,
                    borderColor: '#3498db',
                    tension: 0.4,
                    fill: {
                        target: 'origin',
                        above: 'rgba(52, 152, 219, 0.1)',
                    }
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            display: false
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        // Period button click handlers
        document.querySelectorAll('.btn-period').forEach(button => {
            button.addEventListener('click', function() {
                const period = this.dataset.period;
                fetch(`api/get_sales_data.php?period=${period}`)
                    .then(response => response.json())
                    .then(data => {
                        chart.data.labels = data.labels;
                        chart.data.datasets[0].data = data.values;
                        chart.update();

                        document.querySelectorAll('.btn-period').forEach(btn =>
                            btn.classList.remove('active'));
                        this.classList.add('active');
                    });
            });
        });
    });
</script>