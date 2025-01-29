<?php
session_start();
$pageTitle = "Stock Movements";
include_once 'includes/header.php';
include 'includes/sidenav.php';
require_once __DIR__ . '/../config/database.php';
require_once 'includes/Pagination.php';
require_once 'includes/stock_movements_management.php';

// Get search term
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Get total count for pagination
$total_movements = $search
  ? count(searchStockMovements($search))
  : count(getAllStockMovements());

// Initialize pagination
$pagination = new Pagination($total_movements, 16);

// Fetch movements with search and pagination
$movements = $search
  ? searchStockMovements($search, $pagination->getLimit(), $pagination->getOffset())
  : getAllStockMovements($pagination->getLimit(), $pagination->getOffset());
?>

<div class="main">
  <h1>Stock Movements</h1>
  <p>Track your inventory changes</p>

  <div class="header-actions">
    <div class="search-wrapper">
      <form method="GET" class="search-form">
        <input type="text"
          name="search"
          value="<?php echo htmlspecialchars($search); ?>"
          placeholder="Search movements..."
          class="search-input">
        <i class="fas fa-search search-icon"></i>
      </form>
    </div>

    <div class="center-actions">
      <a href="new-movement.php" class="btn btn-primary">
        <i class="fas fa-plus"></i> Add Movement
      </a>
    </div>

    <div class="view-toggle">
      <button class="btn btn-icon active" onclick="toggleView('table')" id="table-view-btn">
        <i class="fas fa-table"></i>
      </button>
      <button class="btn btn-icon" onclick="toggleView('grid')" id="grid-view-btn">
        <i class="fas fa-th"></i>
      </button>
    </div>
  </div>

  <!-- Table View -->
  <div class="movements-table-wrapper" id="table-view">
    <table class="movements-table">
      <thead>
        <tr>
          <th>Product</th>
          <th>Type</th>
          <th>Quantity</th>
          <th>Reference</th>
          <th>Date</th>
          <th>Notes</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($movements as $movement): ?>
          <tr>
            <td><?php echo htmlspecialchars($movement['product_name']); ?></td>
            <td>
              <span class="movement-type <?php echo $movement['type']; ?>">
                <?php echo ucfirst($movement['type']); ?>
              </span>
            </td>
            <td><?php echo $movement['quantity']; ?></td>
            <td><?php echo htmlspecialchars($movement['reference']); ?></td>
            <td><?php echo date('M j, Y g:i A', strtotime($movement['created_at'])); ?></td>
            <td><?php echo htmlspecialchars($movement['notes']); ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Grid View -->
  <div class="movements-grid" id="grid-view" style="display: none;">
    <?php foreach ($movements as $movement): ?>
      <div class="movement-card">
        <div class="movement-header <?php echo $movement['type']; ?>">
          <span class="movement-type">
            <i class="fas fa-<?php echo $movement['type'] === 'in' ? 'arrow-down' : 'arrow-up'; ?>"></i>
            <?php echo ucfirst($movement['type']); ?>
          </span>
          <span class="movement-date">
            <?php echo date('M j, Y', strtotime($movement['created_at'])); ?>
          </span>
        </div>
        <div class="movement-content">
          <h3><?php echo htmlspecialchars($movement['product_name']); ?></h3>
          <p class="movement-quantity">
            <?php echo $movement['type'] === 'in' ? '+' : '-'; ?><?php echo $movement['quantity']; ?> units
          </p>
          <p class="movement-reference"><?php echo htmlspecialchars($movement['reference']); ?></p>
          <p class="movement-notes"><?php echo htmlspecialchars($movement['notes']); ?></p>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Pagination -->
  <?php echo $pagination->render(); ?>
</div>

<style>
  <?php include 'styles/stock-movements.css'; ?>
</style>

<script>
  function toggleView(viewType) {
    const tableView = document.getElementById('table-view');
    const gridView = document.getElementById('grid-view');
    const tableBtn = document.getElementById('table-view-btn');
    const gridBtn = document.getElementById('grid-view-btn');

    if (viewType === 'table') {
      tableView.style.display = 'block';
      gridView.style.display = 'none';
      tableBtn.classList.add('active');
      gridBtn.classList.remove('active');
      localStorage.setItem('movementsPreferredView', 'table');
    } else {
      tableView.style.display = 'none';
      gridView.style.display = 'grid';
      gridBtn.classList.add('active');
      tableBtn.classList.remove('active');
      localStorage.setItem('movementsPreferredView', 'grid');
    }
  }

  document.addEventListener('DOMContentLoaded', function() {
    const preferredView = localStorage.getItem('movementsPreferredView') || 'table';
    toggleView(preferredView);
  });
</script>