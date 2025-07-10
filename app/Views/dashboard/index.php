<?php
$pageTitle = "Dashboard";
include __DIR__ . '/../layouts/header.php';
?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/dashboard.css">

<div class="main">
  <div class="dashboard-container">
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

    <div class="dashboard-content">
      <div class="chart-section">
        <div class="chart-container">
          <div class="chart-header">
            <h3>Stock Movement Overview</h3>
            <div class="chart-actions">
              <button class="btn-period active" data-period="6"><span>6 Months</span></button>
              <button class="btn-period" data-period="12"><span>12 Months</span></button>
            </div>
          </div>

          <!-- Chart Insights -->
          <div class="chart-insights">
            <div class="insight-item positive">
              <div class="insight-icon">📈</div>
              <div class="insight-content">
                <span class="insight-label">Stock Additions</span>
                <span class="insight-value" id="total-additions">-</span>
              </div>
            </div>
            <div class="insight-item negative">
              <div class="insight-icon">📉</div>
              <div class="insight-content">
                <span class="insight-label">Stock Removals</span>
                <span class="insight-value" id="total-removals">-</span>
              </div>
            </div>
            <div class="insight-item neutral">
              <div class="insight-icon">📊</div>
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
      </div>

      <div class="activity-section">
        <div class="recent-activity">
          <div class="section-header">
            <h3>Recent Activity</h3>
            <div class="activity-summary">
              <span class="activity-count">
                <?php echo count($recentActivities); ?> total
                <?php if (count($recentActivities) > 3): ?>
                  • Showing 3 recent
                <?php endif; ?>
              </span>
            </div>
          </div>

          <?php if (!empty($recentActivities)): ?>
            <div class="activity-timeline">
              <?php
              $displayActivities = array_slice($recentActivities, 0, 3); // Show only 3 activities
              foreach ($displayActivities as $index => $activity):
              ?>
                <div class="activity-item" style="animation-delay: <?php echo $index * 0.1; ?>s">
                  <div class="activity-icon-wrapper">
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
                    <?php if ($index < count($displayActivities) - 1): ?>
                      <div class="timeline-connector"></div>
                    <?php endif; ?>
                  </div>

                  <div class="activity-content">
                    <div class="activity-header">
                      <div class="activity-action-badge <?php
                                                        if ($activity['item_type'] === 'stock movement' && strpos($activity['item_name'], 'removed from') !== false) {
                                                          echo 'badge-delete';
                                                        } else {
                                                          echo $activity['action'] === 'updated' ? 'badge-update' : ($activity['action'] === 'deleted' ? 'badge-delete' : 'badge-add');
                                                        }
                                                        ?>">
                        <?php
                        if ($activity['item_type'] === 'stock movement') {
                          echo strpos($activity['item_name'], 'removed from') !== false ? 'Stock Removed' : 'Stock Added';
                        } else {
                          echo ucfirst($activity['action']);
                        }
                        ?>
                      </div>
                      <div class="activity-time">
                        <i class="fas fa-clock"></i>
                        <?php
                        $timestamp = strtotime($activity['timestamp']);
                        $now = time();
                        $diff = $now - $timestamp;

                        if ($diff < 60) {
                          echo 'Just now';
                        } elseif ($diff < 3600) {
                          echo floor($diff / 60) . 'm ago';
                        } elseif ($diff < 86400) {
                          echo floor($diff / 3600) . 'h ago';
                        } elseif ($diff < 604800) {
                          echo floor($diff / 86400) . 'd ago';
                        } else {
                          echo date('M j, Y', $timestamp);
                        }
                        ?>
                      </div>
                    </div>

                    <div class="activity-details">
                      <?php if ($activity['item_type'] === 'stock movement'): ?>
                        <p class="activity-description"><?php echo htmlspecialchars($activity['item_name']); ?></p>
                      <?php else: ?>
                        <p class="activity-description">
                          <span class="item-type"><?php echo ucfirst($activity['item_type']); ?></span>
                          <span class="item-name">"<?php echo htmlspecialchars($activity['item_name']); ?>"</span>
                        </p>
                      <?php endif; ?>

                      <div class="activity-meta">
                        <span class="activity-type">
                          <i class="fas fa-<?php
                                            echo $activity['item_type'] === 'product' ? 'box' : ($activity['item_type'] === 'category' ? 'tags' : ($activity['item_type'] === 'stock movement' ? 'exchange-alt' : 'truck'));
                                            ?>"></i>
                          <?php echo ucfirst(str_replace('_', ' ', $activity['item_type'])); ?>
                        </span>
                        <span class="full-timestamp"><?php echo date('M j, Y \a\t g:i A', strtotime($activity['timestamp'])); ?></span>
                      </div>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>

            <div class="activity-footer">
              <div class="activity-actions">
                <button class="view-todays-activity" onclick="showTodaysActivity()">
                  <i class="fas fa-calendar-day"></i>
                  Today's Activity
                </button>
                <button class="view-all-activity" onclick="showCompleteHistory()">
                  <i class="fas fa-history"></i>
                  View Complete History
                </button>
              </div>
            </div>
          <?php else: ?>
            <div class="no-activities">
              <div class="empty-state">
                <div class="empty-icon">
                  <i class="fas fa-history"></i>
                </div>
                <h4>No Recent Activity</h4>
                <p>When you start managing your inventory, recent activities will appear here.</p>
              </div>
            </div>
          <?php endif; ?>
        </div>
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
          <i class="fas fa-chevron-left"></i>
          Previous
        </button>
        <span class="pagination-info" id="paginationInfo">Page 1 of 1</span>
        <button class="pagination-btn" id="nextBtn" onclick="changePage(1)">
          Next
          <i class="fas fa-chevron-right"></i>
        </button>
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
      const initialData = <?php echo json_encode($salesData); ?>;
      initChart(initialData);

      // Add window resize listener for responsive chart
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
    };

    function initChart(data) {
      // Create enhanced gradient for the line
      const gradient = ctx.createLinearGradient(0, 0, 0, 400);
      gradient.addColorStop(0, 'rgba(59, 130, 246, 0.9)');
      gradient.addColorStop(0.3, 'rgba(16, 185, 129, 0.8)');
      gradient.addColorStop(0.6, 'rgba(139, 92, 246, 0.7)');
      gradient.addColorStop(1, 'rgba(245, 158, 11, 0.6)');

      // Create gradients for fill areas
      const positiveGradient = ctx.createLinearGradient(0, 0, 0, 300);
      positiveGradient.addColorStop(0, 'rgba(16, 185, 129, 0.3)');
      positiveGradient.addColorStop(1, 'rgba(16, 185, 129, 0.05)');

      const negativeGradient = ctx.createLinearGradient(0, 0, 0, 300);
      negativeGradient.addColorStop(0, 'rgba(239, 68, 68, 0.3)');
      negativeGradient.addColorStop(1, 'rgba(239, 68, 68, 0.05)');

      chart = new Chart(ctx, {
        type: 'line',
        data: {
          labels: data.labels,
          datasets: [{
            label: 'Net Stock Movement',
            data: data.data,
            borderColor: gradient,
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
            pointHoverBackgroundColor: function(context) {
              const value = context.raw;
              return value >= 0 ? '#059669' : '#dc2626';
            },
            pointHoverBorderColor: '#ffffff',
            pointHoverBorderWidth: 4,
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
          aspectRatio: 2,
          animation: {
            duration: 2000,
            easing: 'easeInOutQuart',
            onComplete: function() {
              // Add subtle glow effect after animation
              this.canvas.style.filter = 'drop-shadow(0 0 20px rgba(59, 130, 246, 0.1))';
            }
          },
          onResize: function(chart, size) {
            // Responsive height based on screen size
            const wrapper = chart.canvas.parentNode;
            const container = wrapper.parentNode;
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

            // Ensure canvas fills container properly
            chart.resize();
          },
          plugins: {
            legend: {
              display: true,
              position: 'top',
              align: 'start',
              labels: {
                usePointStyle: true,
                pointStyle: 'circle',
                font: {
                  family: "'Open Sans', sans-serif",
                  size: 14,
                  weight: '600'
                },
                color: '#475569',
                padding: 20,
                generateLabels: function(chart) {
                  return [{
                    text: 'Net Stock Movement',
                    fillStyle: '#3b82f6',
                    strokeStyle: '#3b82f6',
                    pointStyle: 'circle',
                    hidden: false
                  }];
                }
              }
            },
            tooltip: {
              backgroundColor: 'rgba(255, 255, 255, 0.95)',
              titleColor: '#1e293b',
              bodyColor: '#475569',
              borderColor: 'rgba(59, 130, 246, 0.2)',
              borderWidth: 1,
              cornerRadius: 12,
              padding: 16,
              displayColors: false,
              titleFont: {
                family: "'Open Sans', sans-serif",
                size: 14,
                weight: '600'
              },
              bodyFont: {
                family: "'Open Sans', sans-serif",
                size: 13,
                weight: '500'
              },
              mode: 'index',
              intersect: false,
              callbacks: {
                title: function(context) {
                  return `${context[0].label} Movement`;
                },
                label: function(context) {
                  const value = context.parsed.y;
                  const sign = value >= 0 ? '+' : '';
                  const trend = value >= 0 ? '📈' : '📉';
                  const action = value >= 0 ? 'added to' : 'removed from';
                  return [
                    `${trend} ${sign}${Math.abs(value)} units ${action} inventory`,
                    `Impact: ${value >= 0 ? 'Stock Increase' : 'Stock Decrease'}`
                  ];
                },
                afterLabel: function(context) {
                  const value = context.parsed.y;
                  const percentage = Math.abs(value) > 0 ?
                    `${Math.abs(value) > 100 ? 'High' : Math.abs(value) > 50 ? 'Medium' : 'Low'} Volume` : '';
                  return percentage;
                }
              },
              external: function(context) {
                const tooltip = context.tooltip;
                if (tooltip.opacity === 0) {
                  return;
                }
                // Add subtle shadow to tooltip
                context.tooltip.options.boxShadow = '0 8px 32px rgba(0, 0, 0, 0.12)';
              }
            }
          },
          scales: {
            y: {
              beginAtZero: true,
              suggestedMin: -50,
              suggestedMax: 100,
              grace: '5%',
              grid: {
                color: function(context) {
                  if (context.tick.value === 0) {
                    return 'rgba(59, 130, 246, 0.3)'; // Highlight zero line
                  }
                  return 'rgba(148, 163, 184, 0.1)';
                },
                lineWidth: function(context) {
                  return context.tick.value === 0 ? 2 : 1;
                },
                drawBorder: false,
                drawTicks: false
              },
              border: {
                display: false
              },
              ticks: {
                font: {
                  family: "'Open Sans', sans-serif",
                  size: 12,
                  weight: '500'
                },
                color: '#64748b',
                padding: 12,
                callback: function(value) {
                  const sign = value >= 0 ? '+' : '';
                  return `${sign}${value}`;
                },
                maxTicksLimit: 8,
                stepSize: 25
              },
              title: {
                display: true,
                text: 'Units',
                font: {
                  family: "'Open Sans', sans-serif",
                  size: 13,
                  weight: '600'
                },
                color: '#475569',
                padding: {
                  bottom: 10
                }
              }
            },
            x: {
              grid: {
                display: false
              },
              border: {
                display: false
              },
              ticks: {
                font: {
                  family: "'Open Sans', sans-serif",
                  size: 12,
                  weight: '500'
                },
                color: '#64748b',
                padding: 8,
                maxRotation: 0
              },
              title: {
                display: true,
                text: 'Month',
                font: {
                  family: "'Open Sans', sans-serif",
                  size: 13,
                  weight: '600'
                },
                color: '#475569',
                padding: {
                  top: 10
                }
              }
            }
          },
          interaction: {
            intersect: false,
            mode: 'index'
          },
          layout: {
            padding: {
              top: 20,
              right: 20,
              bottom: 20,
              left: 20
            }
          },
          elements: {
            line: {
              borderCapStyle: 'round',
              borderJoinStyle: 'round'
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
        // Add loading animation
        chart.options.animation.duration = 1500;
        chart.options.animation.easing = 'easeInOutCubic';

        // Update data with smooth transition
        chart.data.labels = chartData.labels;
        chart.data.datasets[0].data = chartData.data;

        // Update fill colors for new data
        chart.data.datasets[0].fill = {
          target: 'origin',
          above: 'rgba(16, 185, 129, 0.1)',
          below: 'rgba(239, 68, 68, 0.1)'
        };

        // Update Y-axis scale based on data range
        const dataValues = chartData.data.filter(val => val !== null && val !== undefined);
        if (dataValues.length > 0) {
          const minValue = Math.min(...dataValues);
          const maxValue = Math.max(...dataValues);
          const range = maxValue - minValue;
          const padding = Math.max(range * 0.1, 10);

          chart.options.scales.y.suggestedMin = Math.floor(minValue - padding);
          chart.options.scales.y.suggestedMax = Math.ceil(maxValue + padding);
        }

        // Add subtle chart container animation
        const chartContainer = document.querySelector('.chart-container');
        chartContainer.style.transform = 'scale(0.98)';
        chartContainer.style.transition = 'transform 0.3s ease';

        setTimeout(() => {
          chartContainer.style.transform = 'scale(1)';
        }, 150);

        chart.update('active');

        // Update insights with new data
        updateInsights(chartData);

        // Add pulse effect to active button
        const activeButton = document.querySelector('.btn-period.active');
        if (activeButton) {
          activeButton.style.animation = 'pulse 0.5s ease-in-out';
          setTimeout(() => {
            activeButton.style.animation = '';
          }, 500);
        }
      }
    }

    function updateInsights(data) {
      const totalAdditions = data.data.filter(val => val > 0).reduce((sum, val) => sum + val, 0);
      const totalRemovals = Math.abs(data.data.filter(val => val < 0).reduce((sum, val) => sum + val, 0));
      const netChange = data.data.reduce((sum, val) => sum + val, 0);

      // Update DOM with smooth number animation
      animateValue('total-additions', 0, totalAdditions, 1000);
      animateValue('total-removals', 0, totalRemovals, 1000);
      animateValue('net-change', 0, netChange, 1000);

      // Update colors based on values
      setTimeout(() => {
        const netChangeEl = document.getElementById('net-change');
        const netInsightItem = netChangeEl.closest('.insight-item');

        if (netChange > 0) {
          netInsightItem.className = 'insight-item positive';
          netInsightItem.style.setProperty('--insight-color', '#10b981');
        } else if (netChange < 0) {
          netInsightItem.className = 'insight-item negative';
          netInsightItem.style.setProperty('--insight-color', '#ef4444');
        } else {
          netInsightItem.className = 'insight-item neutral';
          netInsightItem.style.setProperty('--insight-color', '#64748b');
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

        // Use easing function for smooth animation
        const easeOutCubic = 1 - Math.pow(1 - progress, 3);
        const current = Math.floor(easeOutCubic * absEnd);

        const sign = isNegative ? '-' : '+';
        element.textContent = current === 0 ? '0' : `${sign}${current.toLocaleString()}`;

        if (progress < 1) {
          requestAnimationFrame(animate);
        } else {
          // Final value
          if (end === 0) {
            element.textContent = '0';
          } else {
            element.textContent = `${isNegative ? '-' : '+'}${absEnd.toLocaleString()}`;
          }
        }
      }

      requestAnimationFrame(animate);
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

              // Update insights
              updateInsights(result.data);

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

    // Today's Activity Modal Functions
    window.showTodaysActivity = function() {
      const modal = document.getElementById('todaysActivityModal');
      modal.style.display = 'flex';
      document.body.style.overflow = 'hidden';

      // Load today's activities
      loadTodaysActivities();
    };

    window.closeTodaysActivity = function() {
      const modal = document.getElementById('todaysActivityModal');
      modal.style.display = 'none';
      document.body.style.overflow = 'auto';
    };

    function loadTodaysActivities() {
      const contentDiv = document.getElementById('todaysActivityContent');

      // Show loading spinner
      contentDiv.innerHTML = `
        <div class="loading-spinner">
          <i class="fas fa-spinner fa-spin"></i>
          Loading today's activities...
        </div>
      `;

      // Filter today's activities from the existing data
      const today = new Date().toDateString();
      const todaysActivities = <?php echo json_encode($recentActivities); ?>.filter(activity => {
        const activityDate = new Date(activity.timestamp).toDateString();
        return activityDate === today;
      });

      // Simulate a brief loading time for better UX
      setTimeout(() => {
        renderTodaysActivities(todaysActivities);
      }, 500);
    }

    function renderTodaysActivities(activities) {
      const contentDiv = document.getElementById('todaysActivityContent');

      if (activities.length === 0) {
        contentDiv.innerHTML = `
          <div class="modal-empty-state">
            <div class="empty-icon">
              <i class="fas fa-calendar-day"></i>
            </div>
            <h4>No Activity Today</h4>
            <p>No activities have been recorded for today yet.</p>
          </div>
        `;
        return;
      }

      let html = `
        <div class="modal-activity-summary">
          <span class="modal-activity-count">${activities.length} activities today</span>
        </div>
        <div class="modal-activity-timeline">
      `;

      activities.forEach((activity, index) => {
        const isStockMovement = activity.item_type === 'stock movement';
        const isRemoval = isStockMovement && activity.item_name.includes('removed from');

        let iconClass, badgeClass, actionText;

        if (isStockMovement) {
          iconClass = isRemoval ? 'bg-delete' : 'bg-add';
          badgeClass = isRemoval ? 'badge-delete' : 'badge-add';
          actionText = isRemoval ? 'Stock Removed' : 'Stock Added';
        } else {
          iconClass = activity.action === 'updated' ? 'bg-update' :
            activity.action === 'deleted' ? 'bg-delete' : 'bg-add';
          badgeClass = activity.action === 'updated' ? 'badge-update' :
            activity.action === 'deleted' ? 'badge-delete' : 'badge-add';
          actionText = activity.action.charAt(0).toUpperCase() + activity.action.slice(1);
        }

        const icon = activity.item_type === 'product' ? 'box' :
          activity.item_type === 'category' ? 'tags' :
          activity.item_type === 'stock movement' ? 'exchange-alt' : 'truck';

        const timestamp = new Date(activity.timestamp);
        const timeStr = timestamp.toLocaleTimeString('en-US', {
          hour: 'numeric',
          minute: '2-digit',
          hour12: true
        });

        html += `
          <div class="modal-activity-item" style="animation-delay: ${index * 0.1}s">
            <div class="modal-activity-icon-wrapper">
              <div class="activity-icon ${iconClass}">
                <i class="fas fa-${icon}"></i>
              </div>
              ${index < activities.length - 1 ? '<div class="timeline-connector"></div>' : ''}
            </div>
            <div class="modal-activity-content">
              <div class="modal-activity-header">
                <div class="activity-action-badge ${badgeClass}">
                  ${actionText}
                </div>
                <div class="modal-activity-time">
                  <i class="fas fa-clock"></i>
                  ${timeStr}
                </div>
              </div>
              <div class="modal-activity-details">
                ${isStockMovement ? 
                  `<p class="activity-description">${activity.item_name}</p>` :
                  `<p class="activity-description">
                    <span class="item-type">${activity.item_type.charAt(0).toUpperCase() + activity.item_type.slice(1)}</span>
                    <span class="item-name">"${activity.item_name}"</span>
                  </p>`
                }
                <div class="modal-activity-meta">
                  <span class="activity-type">
                    <i class="fas fa-${icon}"></i>
                    ${activity.item_type.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase())}
                  </span>
                </div>
              </div>
            </div>
          </div>
        `;
      });

      html += '</div>';
      contentDiv.innerHTML = html;
    }

    // Complete History Modal Functions
    let allActivities = <?php echo json_encode($recentActivities); ?>;
    let filteredActivities = [];
    let currentPage = 1;
    const itemsPerPage = 10;

    window.showCompleteHistory = function() {
      const modal = document.getElementById('completeHistoryModal');
      modal.style.display = 'flex';
      document.body.style.overflow = 'hidden';

      // Reset filters and load complete history
      document.getElementById('activityTypeFilter').value = 'all';
      document.getElementById('activityActionFilter').value = 'all';
      document.getElementById('activityDateFilter').value = 'all';
      currentPage = 1;

      loadCompleteHistory();
    };

    window.closeCompleteHistory = function() {
      const modal = document.getElementById('completeHistoryModal');
      modal.style.display = 'none';
      document.body.style.overflow = 'auto';
    };

    function loadCompleteHistory() {
      const contentDiv = document.getElementById('completeHistoryContent');

      // Show loading spinner
      contentDiv.innerHTML = `
        <div class="loading-spinner">
          <i class="fas fa-spinner fa-spin"></i>
          Loading complete history...
        </div>
      `;

      // Apply current filters
      filterHistory();
    }

    window.filterHistory = function() {
      const typeFilter = document.getElementById('activityTypeFilter').value;
      const actionFilter = document.getElementById('activityActionFilter').value;
      const dateFilter = document.getElementById('activityDateFilter').value;

      filteredActivities = allActivities.filter(activity => {
        // Type filter
        if (typeFilter !== 'all' && activity.item_type !== typeFilter) {
          return false;
        }

        // Action filter
        if (actionFilter !== 'all') {
          if (activity.item_type === 'stock movement') {
            const isRemoval = activity.item_name.includes('removed from');
            const actionType = isRemoval ? 'deleted' : 'created';
            if (actionType !== actionFilter) return false;
          } else if (activity.action !== actionFilter) {
            return false;
          }
        }

        // Date filter
        if (dateFilter !== 'all') {
          const activityDate = new Date(activity.timestamp);
          const today = new Date();
          const yesterday = new Date(today);
          yesterday.setDate(yesterday.getDate() - 1);

          switch (dateFilter) {
            case 'today':
              if (activityDate.toDateString() !== today.toDateString()) {
                return false;
              }
              break;
            case 'yesterday':
              if (activityDate.toDateString() !== yesterday.toDateString()) {
                return false;
              }
              break;
            case 'week':
              const weekAgo = new Date(today);
              weekAgo.setDate(weekAgo.getDate() - 7);
              if (activityDate < weekAgo) {
                return false;
              }
              break;
            case 'month':
              const monthAgo = new Date(today);
              monthAgo.setMonth(monthAgo.getMonth() - 1);
              if (activityDate < monthAgo) {
                return false;
              }
              break;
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
            <div class="empty-icon">
              <i class="fas fa-search"></i>
            </div>
            <h4>No Activities Found</h4>
            <p>No activities match your current filter criteria. Try adjusting the filters above.</p>
          </div>
        `;
        paginationDiv.style.display = 'none';
        return;
      }

      // Calculate pagination
      const totalPages = Math.ceil(filteredActivities.length / itemsPerPage);
      const startIndex = (currentPage - 1) * itemsPerPage;
      const endIndex = startIndex + itemsPerPage;
      const pageActivities = filteredActivities.slice(startIndex, endIndex);

      // Render activities
      let html = `
        <div class="modal-activity-summary">
          <span class="modal-activity-count">${filteredActivities.length} activities found</span>
        </div>
        <div class="modal-activity-timeline">
      `;

      pageActivities.forEach((activity, index) => {
        const isStockMovement = activity.item_type === 'stock movement';
        const isRemoval = isStockMovement && activity.item_name.includes('removed from');

        let iconClass, badgeClass, actionText;

        if (isStockMovement) {
          iconClass = isRemoval ? 'bg-delete' : 'bg-add';
          badgeClass = isRemoval ? 'badge-delete' : 'badge-add';
          actionText = isRemoval ? 'Stock Removed' : 'Stock Added';
        } else {
          iconClass = activity.action === 'updated' ? 'bg-update' :
            activity.action === 'deleted' ? 'bg-delete' : 'bg-add';
          badgeClass = activity.action === 'updated' ? 'badge-update' :
            activity.action === 'deleted' ? 'badge-delete' : 'badge-add';
          actionText = activity.action.charAt(0).toUpperCase() + activity.action.slice(1);
        }

        const icon = activity.item_type === 'product' ? 'box' :
          activity.item_type === 'category' ? 'tags' :
          activity.item_type === 'stock movement' ? 'exchange-alt' : 'truck';

        const timestamp = new Date(activity.timestamp);
        const now = new Date();
        const diffTime = now - timestamp;
        const diffDays = Math.floor(diffTime / (1000 * 60 * 60 * 24));

        let timeDisplay;
        if (diffDays === 0) {
          timeDisplay = timestamp.toLocaleTimeString('en-US', {
            hour: 'numeric',
            minute: '2-digit',
            hour12: true
          });
        } else if (diffDays === 1) {
          timeDisplay = 'Yesterday ' + timestamp.toLocaleTimeString('en-US', {
            hour: 'numeric',
            minute: '2-digit',
            hour12: true
          });
        } else {
          timeDisplay = timestamp.toLocaleDateString('en-US', {
            month: 'short',
            day: 'numeric',
            year: diffDays > 365 ? 'numeric' : undefined
          }) + ' ' + timestamp.toLocaleTimeString('en-US', {
            hour: 'numeric',
            minute: '2-digit',
            hour12: true
          });
        }

        html += `
          <div class="modal-activity-item" style="animation-delay: ${index * 0.05}s">
            <div class="modal-activity-icon-wrapper">
              <div class="activity-icon ${iconClass}">
                <i class="fas fa-${icon}"></i>
              </div>
              ${index < pageActivities.length - 1 ? '<div class="timeline-connector"></div>' : ''}
            </div>
            <div class="modal-activity-content">
              <div class="modal-activity-header">
                <div class="activity-action-badge ${badgeClass}">
                  ${actionText}
                </div>
                <div class="modal-activity-time">
                  <i class="fas fa-clock"></i>
                  ${timeDisplay}
                </div>
              </div>
              <div class="modal-activity-details">
                ${isStockMovement ? 
                  `<p class="activity-description">${activity.item_name}</p>` :
                  `<p class="activity-description">
                    <span class="item-type">${activity.item_type.charAt(0).toUpperCase() + activity.item_type.slice(1)}</span>
                    <span class="item-name">"${activity.item_name}"</span>
                  </p>`
                }
                <div class="modal-activity-meta">
                  <span class="activity-type">
                    <i class="fas fa-${icon}"></i>
                    ${activity.item_type.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase())}
                  </span>
                  <span class="activity-full-date">${timestamp.toLocaleDateString('en-US', { 
                    weekday: 'long',
                    year: 'numeric', 
                    month: 'long', 
                    day: 'numeric'
                  })}</span>
                </div>
              </div>
            </div>
          </div>
        `;
      });

      html += '</div>';
      contentDiv.innerHTML = html;

      // Update pagination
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

        // Scroll to top of content
        document.getElementById('completeHistoryContent').scrollTop = 0;
      }
    };

    // Close modal when clicking outside
    document.addEventListener('click', function(e) {
      const todaysModal = document.getElementById('todaysActivityModal');
      const historyModal = document.getElementById('completeHistoryModal');

      if (e.target === todaysModal) {
        closeTodaysActivity();
      }

      if (e.target === historyModal) {
        closeCompleteHistory();
      }
    });
  });
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>