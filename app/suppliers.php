<?php
session_start();
$pageTitle = "Suppliers";
?>
<link rel="stylesheet" href="styles/suppliers.css">
<?php
include_once 'includes/header.php';
include 'includes/sidenav.php';
require_once __DIR__ . '/../config/database.php';
require_once 'includes/supplier_management.php';
require_once 'includes/Pagination.php';

// Initialize SupplierManager first
$supplierManager = new SupplierManager($conn);

// Get search term
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Get total count for pagination
$total_suppliers = $search
  ? count($supplierManager->searchSuppliers($search))
  : count($supplierManager->getAllSuppliers());

// Initialize pagination
$pagination = new Pagination($total_suppliers, 16);

// Get suppliers with pagination
$suppliers = $search ?
  $supplierManager->searchSuppliers($search, $pagination->getLimit(), $pagination->getOffset()) :
  $supplierManager->getAllSuppliers($pagination->getLimit(), $pagination->getOffset());

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  if (isset($_POST['action'])) {
    switch ($_POST['action']) {
      case 'delete':
        if (isset($_POST['supplier_id'])) {
          $result = $supplierManager->deleteSupplier($_POST['supplier_id']);
          if ($result) {
            $_SESSION['toast_message'] = 'Supplier deleted successfully.';
            $_SESSION['toast_type'] = 'success';
          } else {
            $_SESSION['toast_message'] = 'Failed to delete supplier.';
            $_SESSION['toast_type'] = 'error';
          }
        }
        break;
      case 'update':
        if (isset($_POST['supplier_id'], $_POST['name'], $_POST['email'])) {
          $supplier_id = intval($_POST['supplier_id']);
          $name = $_POST['name'];
          $email = $_POST['email'];
          $phone = $_POST['phone'] ?? '';
          $status = $_POST['status'] ?? 'active';

          $result = $supplierManager->updateSupplier($supplier_id, $name, $email, $phone, null, $status);

          if ($result['success']) {
            $_SESSION['toast_message'] = 'Supplier updated successfully.';
            $_SESSION['toast_type'] = 'success';
          } else {
            $_SESSION['toast_message'] = 'Failed to update supplier: ' . $result['message'];
            $_SESSION['toast_type'] = 'error';
          }
        } else {
          $_SESSION['toast_message'] = 'Missing required fields for supplier update.';
          $_SESSION['toast_type'] = 'error';
        }
        break;
    }
  }
  // Redirect to prevent form resubmission
  header("Location: " . $_SERVER['PHP_SELF']);
  exit();
}
?>

<div class="main">
  <h1>Suppliers</h1>
  <p>Manage your suppliers here</p>

  <div class="header-actions">
    <div class="search-wrapper">
      <form method="GET" class="search-form">
        <div class="search-wrapper">
          <input type="text"
            name="search"
            id="searchSuppliers"
            value="<?php echo htmlspecialchars($search); ?>"
            placeholder="Search suppliers..."
            class="search-input">
          <i class="fas fa-search search-icon"></i>
        </div>
      </form>
    </div>

    <div class="center-actions">
      <a href="new-supplier.php" class="btn btn-primary">
        <i class="fas fa-plus"></i> Add Supplier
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

  <div class="content-wrapper">
    <!-- Table View -->
    <div class="suppliers-table-wrapper" id="table-view">
      <table class="suppliers-table">
        <thead>
          <tr>
            <th>Logo</th>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th class="products-header">Products</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($suppliers as $supplier): ?>
            <tr class="<?php echo ($supplier['status'] ?? 'active') === 'inactive' ? 'inactive' : ''; ?>">
              <td class="supplier-logo">
                <img src="<?php echo htmlspecialchars($supplier['logo'] ?: 'https://placehold.co/300x300'); ?>"
                  alt="<?php echo htmlspecialchars($supplier['name']); ?>">
              </td>
              <td><?php echo htmlspecialchars($supplier['name']); ?></td>
              <td><?php echo htmlspecialchars($supplier['email']); ?></td>
              <td><?php echo htmlspecialchars($supplier['phone']); ?></td>
              <td class="product-count-cell">
                <span class="product-count">
                  <i class="fas fa-box"></i> <?php echo $supplier['product_count']; ?>
                </span>
              </td>
              <td>
                <span class="status-badge <?php echo htmlspecialchars($supplier['status']); ?>">
                  <?php echo ucfirst(htmlspecialchars($supplier['status'])); ?>
                </span>
              </td>
              <td>
                <a href="edit-supplier.php?id=<?php echo $supplier['id']; ?>" class="btn btn-small">
                  <i class="fas fa-edit"></i> Edit
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Grid View -->
    <div class="suppliers-grid" id="grid-view" style="display: none;">
      <?php foreach ($suppliers as $supplier): ?>
        <div class="supplier-card <?php echo ($supplier['status'] ?? 'active') === 'inactive' ? 'inactive' : ''; ?>">
          <div class="supplier-logo">
            <img src="<?php echo htmlspecialchars($supplier['logo'] ?: 'https://placehold.co/300x300'); ?>"
              alt="<?php echo htmlspecialchars($supplier['name']); ?>">
          </div>
          <div class="supplier-info">
            <h3><?php echo htmlspecialchars($supplier['name']); ?></h3>
            <div class="supplier-details">
              <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($supplier['email']); ?></p>
              <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($supplier['phone']); ?></p>
            </div>
            <div class="supplier-meta">
              <span class="product-count">
                <i class="fas fa-box"></i> <?php echo $supplier['product_count']; ?>
              </span>
              <span class="status-badge <?php echo htmlspecialchars($supplier['status']); ?>">
                <?php echo ucfirst(htmlspecialchars($supplier['status'])); ?>
              </span>
            </div>
            <a href="edit-supplier.php?id=<?php echo $supplier['id']; ?>" class="btn btn-small suppliers-btn">
              <i class="fas fa-edit"></i> Edit Supplier
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php echo $pagination->render(); ?>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
  // SweetAlert2 message handling
  <?php
  if (isset($_SESSION['toast_message'])) {
    echo "Swal.fire({
    icon: '" . ($_SESSION['toast_type'] ?? 'success') . "',
    title: '" . ($_SESSION['toast_type'] === 'success' ? 'Success' : 'Error') . "',
    text: '" . addslashes($_SESSION['toast_message']) . "',
    confirmButtonColor: '" . ($_SESSION['toast_type'] === 'success' ? '#4CAF50' : '#d33') . "'
  });";
    unset($_SESSION['toast_message']);
    unset($_SESSION['toast_type']);
  }
  ?>
</script>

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
      localStorage.setItem('suppliersPreferredView', 'table');
    } else {
      tableView.style.display = 'none';
      gridView.style.display = 'grid';
      gridBtn.classList.add('active');
      tableBtn.classList.remove('active');
      localStorage.setItem('suppliersPreferredView', 'grid');
    }
  }

  document.addEventListener('DOMContentLoaded', function() {
    const preferredView = localStorage.getItem('suppliersPreferredView') || 'table';
    toggleView(preferredView);
  });
</script>

<?php
// Close the database connection
if (isset($conn) && $conn instanceof mysqli) {
  mysqli_close($conn);
}
?>