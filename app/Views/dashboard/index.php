<?php
$pageTitle = "Dashboard";
include __DIR__ . '/../layouts/header.php';
?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/dashboard.css">

<div class="main-dashboard">
  <div class="dashboard-container">
    <!-- Dashboard Header -->
    <div class="dashboard-header">
      <div class="header-content">
        <h1><i class="fas fa-tachometer-alt"></i> Dashboard</h1>
        <p class="header-subtitle">Welcome back! Here's your inventory overview</p>
      </div>
      <div class="header-date">
        <i class="fas fa-calendar-alt"></i>
        <span><?php echo date('l, d M Y'); ?></span>
      </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-section">
      <div class="stats-grid">
        <!-- Total Products Card -->
        <div class="stat-card">
          <div class="stat-icon products">
            <i class="fas fa-box"></i>
          </div>
          <div class="stat-content">
            <span class="stat-label">Total Products</span>
            <span class="stat-value"><?php echo $totalProducts; ?></span>
            <div class="stat-trend trend-<?php echo $percentageChange >= 0 ? 'up' : 'down'; ?>">
              <i class="fas fa-arrow-<?php echo $percentageChange >= 0 ? 'up' : 'down'; ?>"></i>
              <?php echo number_format(abs($percentageChange), 1); ?>% from last month
            </div>
          </div>
          <?php
          $filterParams = ['show_active' => '1', 'show_inactive' => '1'];
          $productsLink = "/inventory/public/products?" . http_build_query($filterParams);
          ?>
          <a href="<?php echo htmlspecialchars($productsLink); ?>" class="stat-link">
            View all <i class="fas fa-arrow-right"></i>
          </a>
        </div>

        <!-- Low Stock Card -->
        <div class="stat-card">
          <div class="stat-icon warning">
            <i class="fas fa-exclamation-triangle"></i>
          </div>
          <div class="stat-content">
            <span class="stat-label">Low Stock Items</span>
            <span class="stat-value"><?php echo $lowStock; ?></span>
            <div class="stat-info">
              <i class="fas fa-info-circle"></i>
              Needs attention
            </div>
          </div>
          <?php
          $lowStockLink = "/inventory/public/products?" . http_build_query([
            'stock_status' => 'low',
            'show_active' => '1',
            'show_inactive' => '1',
            'page' => '1'
          ]);
          ?>
          <a href="<?php echo $lowStockLink; ?>" class="stat-link">
            View all <i class="fas fa-arrow-right"></i>
          </a>
        </div>

        <!-- Categories Card -->
        <div class="stat-card">
          <div class="stat-icon categories">
            <i class="fas fa-tags"></i>
          </div>
          <div class="stat-content">
            <span class="stat-label">Categories</span>
            <span class="stat-value"><?php echo $totalCategories; ?></span>
            <div class="stat-info">
              <i class="fas fa-folder-open"></i>
              Organized
            </div>
          </div>
          <a href="/inventory/public/categories" class="stat-link">
            Manage <i class="fas fa-arrow-right"></i>
          </a>
        </div>

        <!-- Suppliers Card -->
        <div class="stat-card">
          <div class="stat-icon suppliers">
            <i class="fas fa-truck"></i>
          </div>
          <div class="stat-content">
            <span class="stat-label">Total Suppliers</span>
            <span class="stat-value"><?php echo $totalSuppliers; ?></span>
            <div class="stat-info">
              <i class="fas fa-handshake"></i>
              Partners
            </div>
          </div>
          <a href="/inventory/public/suppliers" class="stat-link">
            View all <i class="fas fa-arrow-right"></i>
          </a>
        </div>
      </div>
    </div>

    <!-- Main Content Grid -->
    <div class="dashboard-content">
      <!-- Chart Section -->
      <div class="content-card chart-card">
        <div class="card-header">
          <div class="card-title">
            <h3><i class="fas fa-chart-line"></i> Stock Movement Overview</h3>
            <p class="card-subtitle">Track your inventory changes over time</p>
          </div>
          <div class="chart-actions">
            <button class="btn-period active" data-period="6"><span>6 Months</span></button>
            <button class="btn-period" data-period="12"><span>12 Months</span></button>
          </div>
        </div>

        <!-- Chart Insights -->
        <div class="chart-insights">
          <div class="insight-item positive">
            <div class="insight-icon">
              <i class="fas fa-arrow-up"></i>
            </div>
            <div class="insight-content">
              <span class="insight-label">Stock Additions</span>
              <span class="insight-value" id="total-additions">-</span>
            </div>
          </div>
          <div class="insight-item negative">
            <div class="insight-icon">
              <i class="fas fa-arrow-down"></i>
            </div>
            <div class="insight-content">
              <span class="insight-label">Stock Removals</span>
              <span class="insight-value" id="total-removals">-</span>
            </div>
          </div>
          <div class="insight-item neutral">
            <div class="insight-icon">
              <i class="fas fa-equals"></i>
            </div>
            <div class="insight-content">
              <span class="insight-label">Net Change</span>
              <span class="insight-value" id="net-change">-</span>
            </div>
          </div>
        </div>

        <div class="chart-wrapper">
          <canvas id="salesChart"></canvas>
        </div>
      </div>

      <!-- Activity Section -->
      <div class="content-card activity-card">
        <div class="card-header">
          <div class="card-title">
            <h3><i class="fas fa-history"></i> Recent Activity</h3>
            <p class="card-subtitle">
              <?php echo count($recentActivities); ?> total activities
              <?php if (count($recentActivities) > 3): ?>
                • Showing 3 recent
              <?php endif; ?>
            </p>
          </div>
        </div>

        <?php if (!empty($recentActivities)): ?>
          <div class="activity-timeline">
            <?php
            $displayActivities = array_slice($recentActivities, 0, 3);
            foreach ($displayActivities as $index => $activity):
              $isStockMovement = $activity['item_type'] === 'stock movement';
              $isRemoval = $isStockMovement && strpos($activity['item_name'], 'removed from') !== false;

              if ($isStockMovement) {
                $iconClass = $isRemoval ? 'delete' : 'add';
                $actionText = $isRemoval ? 'Stock Removed' : 'Stock Added';
              } else {
                $iconClass = $activity['action'] === 'updated' ? 'update' : ($activity['action'] === 'deleted' ? 'delete' : 'add');
                $actionText = ucfirst($activity['action']);
              }

              $icon = $activity['item_type'] === 'product' ? 'box' : ($activity['item_type'] === 'category' ? 'tags' : ($isStockMovement ? 'exchange-alt' : 'truck'));

              $timestamp = strtotime($activity['timestamp']);
              $diff = time() - $timestamp;

              if ($diff < 60) {
                $timeAgo = 'Just now';
              } elseif ($diff < 3600) {
                $timeAgo = floor($diff / 60) . 'm ago';
              } elseif ($diff < 86400) {
                $timeAgo = floor($diff / 3600) . 'h ago';
              } elseif ($diff < 604800) {
                $timeAgo = floor($diff / 86400) . 'd ago';
              } else {
                $timeAgo = date('M j, Y', $timestamp);
              }
            ?>
              <div class="activity-item" style="animation-delay: <?php echo $index * 0.1; ?>s">
                <div class="activity-icon <?php echo $iconClass; ?>">
                  <i class="fas fa-<?php echo $icon; ?>"></i>
                </div>
                <div class="activity-content">
                  <div class="activity-header">
                    <span class="activity-badge <?php echo $iconClass; ?>"><?php echo $actionText; ?></span>
                    <span class="activity-time"><i class="fas fa-clock"></i> <?php echo $timeAgo; ?></span>
                  </div>
                  <p class="activity-text">
                    <?php if ($isStockMovement): ?>
                      <?php echo htmlspecialchars($activity['item_name']); ?>
                    <?php else: ?>
                      <span class="item-type"><?php echo ucfirst($activity['item_type']); ?></span>
                      <span class="item-name">"<?php echo htmlspecialchars($activity['item_name']); ?>"</span>
                    <?php endif; ?>
                  </p>
                  <div class="activity-meta">
                    <span><i class="fas fa-<?php echo $icon; ?>"></i> <?php echo ucfirst(str_replace('_', ' ', $activity['item_type'])); ?></span>
                    <span><?php echo date('M j, Y \a\t g:i A', $timestamp); ?></span>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="activity-footer">
            <button class="btn-activity" onclick="showTodaysActivity()">
              <i class="fas fa-calendar-day"></i> Today's Activity
            </button>
            <button class="btn-activity secondary" onclick="showCompleteHistory()">
              <i class="fas fa-history"></i> View History
            </button>
          </div>
        <?php else: ?>
          <div class="empty-state">
            <div class="empty-icon">
              <i class="fas fa-history"></i>
            </div>
            <h4>No Recent Activity</h4>
            <p>When you start managing your inventory, recent activities will appear here.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Today's Activity Modal -->
<div id="todaysActivityModal" class="activity-modal">
  <div class="modal-content">
    <div class="modal-header">
      <h3>
        <i class="fas fa-calendar-day"></i>
        Today's Activity
        <span class="modal-date"><?php echo date('l, F j, Y'); ?></span>
      </h3>
      <button class="modal-close" onclick="closeTodaysActivity()">
        <i class="fas fa-times"></i>
      </button>
    </div>
    <div class="modal-body">
      <div id="todaysActivityContent">
        <div class="loading-spinner">
          <i class="fas fa-spinner fa-spin"></i>
          Loading today's activities...
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Complete History Modal -->
<div id="completeHistoryModal" class="activity-modal">
  <div class="modal-content modal-large">
    <div class="modal-header">
      <h3>
        <i class="fas fa-history"></i>
        Complete Activity History
        <span class="modal-date">All time activities</span>
      </h3>
      <button class="modal-close" onclick="closeCompleteHistory()">
        <i class="fas fa-times"></i>
      </button>
    </div>
    <div class="modal-body">
      <div class="history-filters">
        <div class="filter-group">
          <label for="activityTypeFilter">Filter by type:</label>
          <select id="activityTypeFilter" onchange="filterHistory()">
            <option value="all">All Activities</option>
            <option value="product">Products</option>
            <option value="category">Categories</option>
            <option value="supplier">Suppliers</option>
            <option value="stock movement">Stock Movements</option>
          </select>
        </div>
        <div class="filter-group">
          <label for="activityActionFilter">Filter by action:</label>
          <select id="activityActionFilter" onchange="filterHistory()">
            <option value="all">All Actions</option>
            <option value="created">Created</option>
            <option value="updated">Updated</option>
            <option value="deleted">Deleted</option>
          </select>
        </div>
        <div class="filter-group">
          <label for="activityDateFilter">Filter by date:</label>
          <select id="activityDateFilter" onchange="filterHistory()">
            <option value="all">All Time</option>
            <option value="today">Today</option>
            <option value="yesterday">Yesterday</option>
            <option value="week">This Week</option>
            <option value="month">This Month</option>
          </select>
        </div>
      </div>
      <div id="completeHistoryContent">
        <div class="loading-spinner">
          <i class="fas fa-spinner fa-spin"></i>
          Loading complete history...
        </div>
      </div>
      <div class="history-pagination" id="historyPagination" style="display: none;">
        <button class="pagination-btn" id="prevBtn" onclick="changePage(-1)">
          <i class="fas fa-chevron-left"></i> Previous
        </button>
        <span class="pagination-info" id="paginationInfo">Page 1 of 1</span>
        <button class="pagination-btn" id="nextBtn" onclick="changePage(1)">
          Next <i class="fas fa-chevron-right"></i>
        </button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('salesChart').getContext('2d');
    let chart;

    const initialData = <?php echo json_encode($salesData); ?>;
    initChart(initialData);

    let resizeTimeout;
    window.addEventListener('resize', function() {
      clearTimeout(resizeTimeout);
      resizeTimeout = setTimeout(function() {
        if (chart) {
          const wrapper = chart.canvas.parentNode;
          const screenWidth = window.innerWidth;
          if (screenWidth <= 480) {
            wrapper.style.height = '250px';
          } else if (screenWidth <= 768) {
            wrapper.style.height = '300px';
          } else if (screenWidth <= 1024) {
            wrapper.style.height = '350px';
          } else {
            wrapper.style.height = '400px';
          }
          chart.resize();
        }
      }, 250);
    });
    updateInsights(initialData);

    function initChart(data) {
      const gradient = ctx.createLinearGradient(0, 0, 0, 400);
      gradient.addColorStop(0, 'rgba(25, 118, 210, 0.9)');
      gradient.addColorStop(0.5, 'rgba(25, 118, 210, 0.5)');
      gradient.addColorStop(1, 'rgba(25, 118, 210, 0.1)');

      chart = new Chart(ctx, {
        type: 'line',
        data: {
          labels: data.labels,
          datasets: [{
            label: 'Net Stock Movement',
            data: data.data,
            borderColor: '#1976d2',
            backgroundColor: function(context) {
              const value = context.parsed?.y ?? 0;
              return value >= 0 ? 'rgba(16, 185, 129, 0.1)' : 'rgba(239, 68, 68, 0.1)';
            },
            borderWidth: 3,
            tension: 0.4,
            fill: {
              target: 'origin',
              above: 'rgba(16, 185, 129, 0.1)',
              below: 'rgba(239, 68, 68, 0.1)'
            },
            pointBackgroundColor: function(context) {
              const value = context.raw;
              return value >= 0 ? '#10b981' : '#ef4444';
            },
            pointBorderColor: '#ffffff',
            pointBorderWidth: 3,
            pointRadius: 6,
            pointHoverRadius: 10,
            segment: {
              borderColor: function(ctx) {
                const value = ctx.p1.parsed.y;
                return value >= 0 ? '#10b981' : '#ef4444';
              }
            }
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          animation: {
            duration: 1500,
            easing: 'easeInOutQuart'
          },
          plugins: {
            legend: {
              display: false
            },
            tooltip: {
              backgroundColor: 'rgba(255, 255, 255, 0.95)',
              titleColor: '#1e293b',
              bodyColor: '#475569',
              borderColor: 'rgba(25, 118, 210, 0.2)',
              borderWidth: 1,
              cornerRadius: 12,
              padding: 16,
              displayColors: false,
              callbacks: {
                title: function(context) {
                  return `${context[0].label}`;
                },
                label: function(context) {
                  const value = context.parsed.y;
                  const sign = value >= 0 ? '+' : '';
                  return `${sign}${value} units`;
                }
              }
            }
          },
          scales: {
            y: {
              beginAtZero: true,
              grid: {
                color: 'rgba(148, 163, 184, 0.1)',
                drawBorder: false
              },
              ticks: {
                font: {
                  family: "'Open Sans', sans-serif",
                  size: 12
                },
                color: '#64748b',
                callback: function(value) {
                  return value >= 0 ? '+' + value : value;
                }
              }
            },
            x: {
              grid: {
                display: false
              },
              ticks: {
                font: {
                  family: "'Open Sans', sans-serif",
                  size: 12
                },
                color: '#64748b'
              }
            }
          }
        }
      });
    }

    function updateInsights(data) {
      const totalAdditions = data.data.filter(val => val > 0).reduce((sum, val) => sum + val, 0);
      const totalRemovals = Math.abs(data.data.filter(val => val < 0).reduce((sum, val) => sum + val, 0));
      const netChange = data.data.reduce((sum, val) => sum + val, 0);

      animateValue('total-additions', 0, totalAdditions, 1000);
      animateValue('total-removals', 0, totalRemovals, 1000);
      animateValue('net-change', 0, netChange, 1000);

      setTimeout(() => {
        const netChangeEl = document.getElementById('net-change');
        const netInsightItem = netChangeEl.closest('.insight-item');
        if (netChange > 0) {
          netInsightItem.className = 'insight-item positive';
        } else if (netChange < 0) {
          netInsightItem.className = 'insight-item negative';
        } else {
          netInsightItem.className = 'insight-item neutral';
        }
      }, 500);
    }

    function animateValue(elementId, start, end, duration) {
      const element = document.getElementById(elementId);
      const startTime = performance.now();
      const isNegative = end < 0;
      const absEnd = Math.abs(end);

      function animate(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const easeOutCubic = 1 - Math.pow(1 - progress, 3);
        const current = Math.floor(easeOutCubic * absEnd);
        const sign = isNegative ? '-' : '+';
        element.textContent = current === 0 ? '0' : `${sign}${current.toLocaleString()}`;
        if (progress < 1) {
          requestAnimationFrame(animate);
        } else {
          element.textContent = end === 0 ? '0' : `${isNegative ? '-' : '+'}${absEnd.toLocaleString()}`;
        }
      }
      requestAnimationFrame(animate);
    }

    function updateChart(chartData) {
      if (chart) {
        chart.data.labels = chartData.labels;
        chart.data.datasets[0].data = chartData.data;
        chart.update('active');
        updateInsights(chartData);
      }
    }

    document.querySelectorAll('.btn-period').forEach(button => {
      button.addEventListener('click', function() {
        const period = this.dataset.period;
        fetch(`/inventory/public/dashboard/chart-data?period=${period}`)
          .then(response => response.json())
          .then(result => {
            if (result.success) {
              updateChart(result.data);
            }
          });
        document.querySelectorAll('.btn-period').forEach(btn => btn.classList.remove('active'));
        this.classList.add('active');
      });
    });

    // Modal Functions
    window.showTodaysActivity = function() {
      const modal = document.getElementById('todaysActivityModal');
      modal.style.display = 'flex';
      document.body.style.overflow = 'hidden';
      loadTodaysActivities();
    };

    window.closeTodaysActivity = function() {
      document.getElementById('todaysActivityModal').style.display = 'none';
      document.body.style.overflow = '';
    };

    function loadTodaysActivities() {
      const contentDiv = document.getElementById('todaysActivityContent');
      const today = new Date().toDateString();
      const todaysActivities = <?php echo json_encode($recentActivities); ?>.filter(activity => {
        return new Date(activity.timestamp).toDateString() === today;
      });

      setTimeout(() => {
        if (todaysActivities.length === 0) {
          contentDiv.innerHTML = `
            <div class="modal-empty-state">
              <div class="empty-icon"><i class="fas fa-calendar-day"></i></div>
              <h4>No Activity Today</h4>
              <p>No activities have been recorded for today yet.</p>
            </div>
          `;
          return;
        }

        let html = `<div class="modal-activity-count">${todaysActivities.length} activities today</div><div class="modal-activity-timeline">`;
        todaysActivities.forEach((activity, index) => {
          const isStockMovement = activity.item_type === 'stock movement';
          const isRemoval = isStockMovement && activity.item_name.includes('removed from');
          const iconClass = isStockMovement ? (isRemoval ? 'delete' : 'add') : (activity.action === 'updated' ? 'update' : activity.action === 'deleted' ? 'delete' : 'add');
          const actionText = isStockMovement ? (isRemoval ? 'Stock Removed' : 'Stock Added') : activity.action.charAt(0).toUpperCase() + activity.action.slice(1);
          const icon = activity.item_type === 'product' ? 'box' : activity.item_type === 'category' ? 'tags' : isStockMovement ? 'exchange-alt' : 'truck';
          const timeStr = new Date(activity.timestamp).toLocaleTimeString('en-US', {
            hour: 'numeric',
            minute: '2-digit',
            hour12: true
          });

          html += `
            <div class="modal-activity-item" style="animation-delay: ${index * 0.1}s">
              <div class="activity-icon ${iconClass}"><i class="fas fa-${icon}"></i></div>
              <div class="activity-content">
                <div class="activity-header">
                  <span class="activity-badge ${iconClass}">${actionText}</span>
                  <span class="activity-time"><i class="fas fa-clock"></i> ${timeStr}</span>
                </div>
                <p class="activity-text">${isStockMovement ? activity.item_name : `<span class="item-type">${activity.item_type}</span> <span class="item-name">"${activity.item_name}"</span>`}</p>
              </div>
            </div>
          `;
        });
        html += '</div>';
        contentDiv.innerHTML = html;
      }, 300);
    }

    let allActivities = <?php echo json_encode($recentActivities); ?>;
    let filteredActivities = [];
    let currentPage = 1;
    const itemsPerPage = 10;

    window.showCompleteHistory = function() {
      const modal = document.getElementById('completeHistoryModal');
      modal.style.display = 'flex';
      document.body.style.overflow = 'hidden';
      document.getElementById('activityTypeFilter').value = 'all';
      document.getElementById('activityActionFilter').value = 'all';
      document.getElementById('activityDateFilter').value = 'all';
      currentPage = 1;
      filterHistory();
    };

    window.closeCompleteHistory = function() {
      document.getElementById('completeHistoryModal').style.display = 'none';
      document.body.style.overflow = '';
    };

    window.filterHistory = function() {
      const typeFilter = document.getElementById('activityTypeFilter').value;
      const actionFilter = document.getElementById('activityActionFilter').value;
      const dateFilter = document.getElementById('activityDateFilter').value;

      filteredActivities = allActivities.filter(activity => {
        if (typeFilter !== 'all' && activity.item_type !== typeFilter) return false;
        if (actionFilter !== 'all') {
          if (activity.item_type === 'stock movement') {
            const isRemoval = activity.item_name.includes('removed from');
            if ((isRemoval ? 'deleted' : 'created') !== actionFilter) return false;
          } else if (activity.action !== actionFilter) return false;
        }
        if (dateFilter !== 'all') {
          const activityDate = new Date(activity.timestamp);
          const today = new Date();
          const yesterday = new Date(today);
          yesterday.setDate(yesterday.getDate() - 1);
          if (dateFilter === 'today' && activityDate.toDateString() !== today.toDateString()) return false;
          if (dateFilter === 'yesterday' && activityDate.toDateString() !== yesterday.toDateString()) return false;
          if (dateFilter === 'week') {
            const weekAgo = new Date(today);
            weekAgo.setDate(weekAgo.getDate() - 7);
            if (activityDate < weekAgo) return false;
          }
          if (dateFilter === 'month') {
            const monthAgo = new Date(today);
            monthAgo.setMonth(monthAgo.getMonth() - 1);
            if (activityDate < monthAgo) return false;
          }
        }
        return true;
      });
      currentPage = 1;
      renderCompleteHistory();
    };

    function renderCompleteHistory() {
      const contentDiv = document.getElementById('completeHistoryContent');
      const paginationDiv = document.getElementById('historyPagination');

      if (filteredActivities.length === 0) {
        contentDiv.innerHTML = `
          <div class="modal-empty-state">
            <div class="empty-icon"><i class="fas fa-search"></i></div>
            <h4>No Activities Found</h4>
            <p>Try adjusting the filters above.</p>
          </div>
        `;
        paginationDiv.style.display = 'none';
        return;
      }

      const totalPages = Math.ceil(filteredActivities.length / itemsPerPage);
      const startIndex = (currentPage - 1) * itemsPerPage;
      const pageActivities = filteredActivities.slice(startIndex, startIndex + itemsPerPage);

      let html = `<div class="modal-activity-count">${filteredActivities.length} activities found</div><div class="modal-activity-timeline">`;
      pageActivities.forEach((activity, index) => {
        const isStockMovement = activity.item_type === 'stock movement';
        const isRemoval = isStockMovement && activity.item_name.includes('removed from');
        const iconClass = isStockMovement ? (isRemoval ? 'delete' : 'add') : (activity.action === 'updated' ? 'update' : activity.action === 'deleted' ? 'delete' : 'add');
        const actionText = isStockMovement ? (isRemoval ? 'Stock Removed' : 'Stock Added') : activity.action.charAt(0).toUpperCase() + activity.action.slice(1);
        const icon = activity.item_type === 'product' ? 'box' : activity.item_type === 'category' ? 'tags' : isStockMovement ? 'exchange-alt' : 'truck';
        const timestamp = new Date(activity.timestamp);
        const timeDisplay = timestamp.toLocaleDateString('en-US', {
          month: 'short',
          day: 'numeric'
        }) + ' ' + timestamp.toLocaleTimeString('en-US', {
          hour: 'numeric',
          minute: '2-digit',
          hour12: true
        });

        html += `
          <div class="modal-activity-item" style="animation-delay: ${index * 0.05}s">
            <div class="activity-icon ${iconClass}"><i class="fas fa-${icon}"></i></div>
            <div class="activity-content">
              <div class="activity-header">
                <span class="activity-badge ${iconClass}">${actionText}</span>
                <span class="activity-time"><i class="fas fa-clock"></i> ${timeDisplay}</span>
              </div>
              <p class="activity-text">${isStockMovement ? activity.item_name : `<span class="item-type">${activity.item_type}</span> <span class="item-name">"${activity.item_name}"</span>`}</p>
            </div>
          </div>
        `;
      });
      html += '</div>';
      contentDiv.innerHTML = html;

      if (totalPages > 1) {
        document.getElementById('paginationInfo').textContent = `Page ${currentPage} of ${totalPages}`;
        document.getElementById('prevBtn').disabled = currentPage === 1;
        document.getElementById('nextBtn').disabled = currentPage === totalPages;
        paginationDiv.style.display = 'flex';
      } else {
        paginationDiv.style.display = 'none';
      }
    }

    window.changePage = function(direction) {
      const totalPages = Math.ceil(filteredActivities.length / itemsPerPage);
      const newPage = currentPage + direction;
      if (newPage >= 1 && newPage <= totalPages) {
        currentPage = newPage;
        renderCompleteHistory();
        document.getElementById('completeHistoryContent').scrollTop = 0;
      }
    };

    document.addEventListener('click', function(e) {
      if (e.target === document.getElementById('todaysActivityModal')) closeTodaysActivity();
      if (e.target === document.getElementById('completeHistoryModal')) closeCompleteHistory();
    });
  });
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>