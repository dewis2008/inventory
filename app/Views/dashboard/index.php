<?php
$pageTitle = "Dashboard";
include __DIR__ . '/../layouts/header.php';
?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/dashboard.css">

<div class="main">
  <div class="dashboard-header">
    <h1>Welcome Back, Admin</h1>
    <p class="current-date"><?php echo date('l, d M Y'); ?></p>
  </div>

  <div class="dashboard-grid">
    <div class="dashboard-card products">
      <div class="card-header">
        <div class="card-title-section">
          <h3 class="card-title">Total Products</h3>
        </div>
        <div class="icon-wrapper">
          <i class="fas fa-box card-icon"></i>
        </div>
      </div>
      <div class="card-value"><?php echo $totalProducts; ?></div>
      <div class="card-footer">
        <div class="trend-indicator">
          <span class="trend-<?php echo $percentageChange >= 0 ? 'up' : 'down'; ?>">
            <i class="fas fa-arrow-<?php echo $percentageChange >= 0 ? 'up' : 'down'; ?> trend-icon"></i>
            <?php echo number_format(abs($percentageChange), 1); ?>% from last month
          </span>
        </div>
        <?php
        // Get current filter state from session or default values
        $filterParams = [
          'show_active' => '1',
          'show_inactive' => '1'
        ];

        // Build the products link with filter parameters
        $productsLink = "/inventory/public/products?" . http_build_query($filterParams);
        ?>
        <a href="<?php echo htmlspecialchars($productsLink); ?>" class="view-all">View all products</a>
      </div>
    </div>

    <div class="dashboard-card warning">
      <div class="card-header">
        <div class="card-title-section">
          <h3 class="card-title">Low Stock Items</h3>
        </div>
        <div class="icon-wrapper">
          <i class="fas fa-exclamation-triangle card-icon"></i>
        </div>
      </div>
      <div class="card-value"><?php echo $lowStock; ?></div>
      <div class="card-footer">
        <?php
        // Create URL that specifically shows low stock items
        $lowStockLink = "/inventory/public/products";
        $filterParams = [
          'stock_status' => 'low',
          'show_active' => '1',
          'show_inactive' => '1'
        ];

        // Add page=1 to ensure we start at the first page
        $filterParams['page'] = '1';

        $lowStockLink .= '?' . http_build_query($filterParams);
        ?>
        <a href="<?php echo $lowStockLink; ?>" class="view-all">View all low stock items</a>
      </div>
    </div>

    <div class="dashboard-card categories">
      <div class="card-header">
        <div class="card-title-section">
          <h3 class="card-title">Categories</h3>
        </div>
        <div class="icon-wrapper">
          <i class="fas fa-tags card-icon"></i>
        </div>
      </div>
      <div class="card-value"><?php echo $totalCategories; ?></div>
      <div class="card-footer">
        <a href="/inventory/public/categories" class="view-all">Manage categories</a>
      </div>
    </div>

    <div class="dashboard-card suppliers">
      <div class="card-header">
        <div class="card-title-section">
          <h3 class="card-title">Total Suppliers</h3>
        </div>
        <div class="icon-wrapper">
          <i class="fas fa-truck card-icon"></i>
        </div>
      </div>
      <div class="card-value"><?php echo $totalSuppliers; ?></div>
      <div class="card-footer">
        <a href="/inventory/public/suppliers" class="view-all">View suppliers</a>
      </div>
    </div>
  </div>
</div>

<div class="dashboard-content">
  <div class="chart-section">
    <div class="chart-container">
      <div class="chart-header">
        <h3>Stock Movement Overview</h3>
        <div class="chart-actions">
          <button class="btn-period active" data-period="6">6 Months</button>
          <button class="btn-period" data-period="12">12 Months</button>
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
      <?php if (!empty($recentActivities)): ?>
        <?php foreach ($recentActivities as $activity): ?>
          <div class="activity-item">
            <div class="activity-icon <?php
                                      if ($activity['item_type'] === 'stock movement' && strpos($activity['item_name'], 'removed from') !== false) {
                                        echo 'bg-delete';
                                      } else {
                                        echo $activity['action'] === 'updated' ? 'bg-update' : ($activity['action'] === 'deleted' ? 'bg-delete' : 'bg-add');
                                      }
                                      ?>">
              <i class="fas fa-<?php
                                echo $activity['item_type'] === 'product' ? 'box' : ($activity['item_type'] === 'category' ? 'tags' : ($activity['item_type'] === 'stock movement' ? 'exchange-alt' : 'truck'));
                                ?>"></i>
            </div>
            <div class="activity-content">
              <p>
                <?php if ($activity['item_type'] === 'stock movement'): ?>
                  <?php echo htmlspecialchars($activity['item_name']); ?>
                <?php else: ?>
                  <?php
                  // Capitalize first letter of item type and action
                  $itemType = ucfirst($activity['item_type']);
                  $action = ucfirst($activity['action']);
                  echo htmlspecialchars($itemType . ' "' . $activity['item_name'] . '" was ' . $action);
                  ?>
                <?php endif; ?>
              </p>
              <small class="activity-time"><?php echo date('M j, Y g:i A', strtotime($activity['timestamp'])); ?></small>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <p class="no-activities">No recent activities</p>
      <?php endif; ?>
    </div>
  </div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  document.addEventListener('DOMContentLoaded', function() {
    const ws = new WebSocket('ws://localhost:8080');
    const ctx = document.getElementById('salesChart').getContext('2d');
    let chart;

    ws.onopen = function() {
      console.log('Connected to WebSocket server');
      initChart(<?php echo json_encode($salesData); ?>);
    };

    function initChart(data) {
      chart = new Chart(ctx, {
        type: 'line',
        data: {
          labels: data.labels,
          datasets: [{
            label: 'Net Stock Movement',
            data: data.data,
            borderColor: '#3498db',
            tension: 0.4,
            fill: {
              target: 'origin',
              above: 'rgba(46, 204, 113, 0.1)', // Green for positive values
              below: 'rgba(231, 76, 60, 0.1)' // Red for negative values
            }
          }]
        },
        options: {
          responsive: true,
          plugins: {
            legend: {
              display: true,
              position: 'top'
            },
            tooltip: {
              mode: 'index',
              intersect: false,
              callbacks: {
                label: function(context) {
                  const value = context.parsed.y;
                  const sign = value >= 0 ? '+' : '';
                  return `${sign}${value} units ${value >= 0 ? 'added' : 'removed'}`;
                },
                title: function(context) {
                  return `${context[0].label}`;
                }
              }
            }
          },
          scales: {
            y: {
              beginAtZero: true,
              grid: {
                color: 'rgba(0, 0, 0, 0.05)'
              },
              ticks: {
                callback: function(value) {
                  const sign = value >= 0 ? '+' : '';
                  return `${sign}${value}`;
                }
              }
            },
            x: {
              grid: {
                color: 'rgba(0, 0, 0, 0.05)'
              }
            }
          },
          interaction: {
            intersect: false,
            mode: 'index'
          },
          elements: {
            point: {
              radius: 4,
              hoverRadius: 6,
              backgroundColor: function(context) {
                const value = context.raw;
                return value >= 0 ? 'rgba(46, 204, 113, 1)' : 'rgba(231, 76, 60, 1)';
              }
            },
            line: {
              borderWidth: 2
            }
          }
        }
      });
    }

    ws.onerror = function(error) {
      console.error('WebSocket Error:', error);
    };

    ws.onmessage = function(event) {
      console.log('Received update:', event.data);
      const data = JSON.parse(event.data);
      updateDashboardStats(data);
      if (data.chartData) {
        updateChart(data.chartData);
      }
      if (data.recentActivities) {
        updateRecentActivities(data.recentActivities);
      }
    };

    function updateDashboardStats(data) {
      // Update total products
      document.querySelector('.dashboard-card.products .card-value')
        .textContent = data.totalProducts;

      // Update percentage change
      const trendElement = document.querySelector('.dashboard-card.products .trend-indicator .trend-up, .dashboard-card.products .trend-indicator .trend-down');
      trendElement.className = `trend-${data.percentageChange >= 0 ? 'up' : 'down'}`;
      trendElement.innerHTML = `
            <i class="fas fa-arrow-${data.percentageChange >= 0 ? 'up' : 'down'} trend-icon"></i>
            ${Math.abs(data.percentageChange).toFixed(1)}% from last month
        `;

      // Update other stats...
      document.querySelector('.dashboard-card.warning .card-value')
        .textContent = data.lowStock;

      document.querySelector('.dashboard-card.categories .card-value')
        .textContent = data.totalCategories;

      document.querySelector('.dashboard-card.suppliers .card-value')
        .textContent = data.totalSuppliers;
    }

    function updateChart(chartData) {
      if (chart) {
        chart.data.labels = chartData.labels;
        chart.data.datasets[0].data = chartData.data;
        chart.update();
      }
    }

    function updateRecentActivities(activities) {
      const container = document.querySelector('.recent-activity');
      let html = '<div class="section-header"><h3>Recent Activity</h3></div>';

      if (activities && activities.length > 0) {
        activities.forEach(activity => {
          const isStockMovement = activity.item_type === 'stock movement';
          const iconClass = isStockMovement && activity.item_name.includes('removed from') ?
            'bg-delete' :
            activity.action === 'updated' ?
            'bg-update' :
            activity.action === 'deleted' ?
            'bg-delete' :
            'bg-add';

          const icon = activity.item_type === 'product' ?
            'box' :
            activity.item_type === 'category' ?
            'tags' :
            activity.item_type === 'stock movement' ?
            'exchange-alt' :
            'truck';

          html += `
                  <div class="activity-item">
                      <div class="activity-icon ${iconClass}">
                          <i class="fas fa-${icon}"></i>
                      </div>
                      <div class="activity-content">
                          <p>${isStockMovement 
                              ? activity.item_name 
                              : `${activity.item_type.charAt(0).toUpperCase() + activity.item_type.slice(1)} "${activity.item_name}" was ${activity.action}`}</p>
                          <small class="activity-time">${new Date(activity.timestamp).toLocaleString()}</small>
                      </div>
                  </div>
              `;
        });
      } else {
        html += '<p class="no-activities">No recent activities</p>';
      }

      container.innerHTML = html;
    }

    // Handle period changes
    document.querySelectorAll('.btn-period').forEach(button => {
      button.addEventListener('click', function() {
        const period = this.dataset.period;
        fetch(`/inventory/public/dashboard/chart-data?period=${period}`)
          .then(response => response.json())
          .then(result => {
            if (result.success) {
              // Update chart
              updateChart(result.data);

              // Update dashboard stats with the complete result object
              updateDashboardStats(result);

              // Send WebSocket update
              ws.send(JSON.stringify({
                type: 'chart-update',
                data: result.data,
                totalProducts: result.totalProducts,
                totalCategories: result.totalCategories,
                totalSuppliers: result.totalSuppliers,
                lowStock: result.lowStock,
                percentageChange: result.percentageChange,
                period: period
              }));
            }
          });

        document.querySelectorAll('.btn-period').forEach(btn =>
          btn.classList.remove('active')
        );
        this.classList.add('active');
      });
    });
  });
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>