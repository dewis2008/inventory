<?php

/**
 * LEGACY FILE - NOT INTEGRATED WITH CURRENT APPLICATION
 * 
 * This file appears to be a prototype/placeholder from an earlier version.
 * It references non-existent includes (includes/header.php, includes/sidenav.php)
 * that are not part of the current application structure.
 * 
 * Consider:
 * 1. Converting to a proper ReportsController if reports functionality is needed
 * 2. Deleting if no longer required
 */

$pageTitle = "Reports";
include 'includes/header.php';
include 'includes/sidenav.php';
?>

<div class="main">
  <h1>Reports Dashboard</h1>

  <div class="filters">
    <select class="filter-select" id="timeRange">
      <option value="7">Last 7 days</option>
      <option value="30" selected>Last 30 days</option>
      <option value="90">Last 90 days</option>
      <option value="365">Last year</option>
    </select>

    <div class="date-range">
      <input type="date" id="startDate" class="filter-select">
      <span>to</span>
      <input type="date" id="endDate" class="filter-select">
    </div>
  </div>

  <div class="report-grid">
    <div class="report-card">
      <h3>Total Sales</h3>
      <p class="card-value">$24,500</p>
      <p class="card-trend">
        <i class="fas fa-arrow-up"></i> +12.5% vs last period
      </p>
    </div>
    <div class="report-card">
      <h3>Monthly Orders</h3>
      <p class="card-value">156</p>
      <p class="card-trend">
        <i class="fas fa-arrow-up"></i> +4% vs last period
      </p>
    </div>
    <div class="report-card">
      <h3>Average Order Value</h3>
      <p class="card-value">$157.05</p>
      <p class="card-trend">
        <i class="fas fa-arrow-up"></i> +8.3% vs last period
      </p>
    </div>
    <div class="report-card">
      <h3>Customer Satisfaction</h3>
      <p class="card-value">4.8/5.0</p>
      <p class="card-trend">
        <i class="fas fa-arrow-up"></i> +0.2 vs last period
      </p>
    </div>

    <div class="chart-container">
      <canvas id="salesChart"></canvas>
    </div>
    <div class="chart-container">
      <canvas id="ordersChart"></canvas>
    </div>

    <div class="stats-grid">
      <div class="stat-item">
        <div class="stat-label">Top Product</div>
        <div class="stat-value">Product A</div>
      </div>
      <div class="stat-item">
        <div class="stat-label">Best Selling Category</div>
        <div class="stat-value">Electronics</div>
      </div>
      <div class="stat-item">
        <div class="stat-label">Return Rate</div>
        <div class="stat-value">2.3%</div>
      </div>
    </div>
  </div>
</div>

<style>
  <?php include 'styles/reports.css'; ?>
</style>


<!-- Add required CDNs -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://kit.fontawesome.com/your-kit-code.js"></script>

<script>
  const updateCharts = (startDate, endDate) => {
    // Sample data - Replace with actual API call
    const salesData = {
      labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
      datasets: [{
        label: 'Monthly Sales',
        data: [12000, 19000, 15000, 25000, 22000, 24500],
        backgroundColor: 'rgba(54, 162, 235, 0.2)',
        borderColor: 'rgba(54, 162, 235, 1)',
        borderWidth: 1,
        tension: 0.4
      }]
    };

    const ordersData = {
      labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
      datasets: [{
        label: 'Monthly Orders',
        data: [120, 145, 132, 148, 150, 156],
        backgroundColor: 'rgba(255, 99, 132, 0.2)',
        borderColor: 'rgba(255, 99, 132, 1)',
        borderWidth: 1
      }]
    };

    return {
      salesData,
      ordersData
    };
  };

  window.addEventListener('DOMContentLoaded', () => {
    let salesChart, ordersChart;

    const initializeCharts = () => {
      const {
        salesData,
        ordersData
      } = updateCharts();

      salesChart = new Chart(document.getElementById('salesChart'), {
        type: 'line',
        data: salesData,
        options: {
          responsive: true,
          plugins: {
            title: {
              display: true,
              text: 'Monthly Sales Trend'
            },
            tooltip: {
              callbacks: {
                label: (context) => `$${context.parsed.y.toLocaleString()}`
              }
            }
          },
          interaction: {
            intersect: false,
            mode: 'index'
          }
        }
      });

      ordersChart = new Chart(document.getElementById('ordersChart'), {
        type: 'bar',
        data: ordersData,
        options: {
          responsive: true,
          plugins: {
            title: {
              display: true,
              text: 'Monthly Orders'
            }
          }
        }
      });
    };

    // Initialize charts
    initializeCharts();

    // Handle time range changes
    document.getElementById('timeRange').addEventListener('change', (e) => {
      const days = parseInt(e.target.value);
      const endDate = new Date();
      const startDate = new Date();
      startDate.setDate(startDate.getDate() - days);

      // Update date inputs
      document.getElementById('startDate').value = startDate.toISOString().split('T')[0];
      document.getElementById('endDate').value = endDate.toISOString().split('T')[0];

      // Update charts
      const {
        salesData,
        ordersData
      } = updateCharts(startDate, endDate);
      salesChart.data = salesData;
      ordersChart.data = ordersData;
      salesChart.update();
      ordersChart.update();
    });

    // Set initial dates
    const today = new Date();
    const thirtyDaysAgo = new Date();
    thirtyDaysAgo.setDate(thirtyDaysAgo.getDate() - 30);
    document.getElementById('startDate').value = thirtyDaysAgo.toISOString().split('T')[0];
    document.getElementById('endDate').value = today.toISOString().split('T')[0];
  });
</script>