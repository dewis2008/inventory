<?php
$pageTitle = "Categories";
include __DIR__ . '/../layouts/header.php';
?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/categories.css">

<div class="main">
  <div class="header">
    <h1>Categories</h1>
    <p>Manage your categories here</p>
    <div class="header-actions">
      <div class="search-wrapper">
        <form method="GET" class="search-form">
          <div class="search-wrapper">
            <input type="text"
              name="search"
              id="searchCategories"
              value="<?php echo htmlspecialchars($search ?? ''); ?>"
              placeholder="Search categories..."
              class="search-input">
            <i class="fas fa-search search-icon"></i>
          </div>
        </form>
      </div>
      <div class="center-actions">
        <a href="/inventory/public/categories/new" class="btn btn-primary">
          <i class="fas fa-plus"></i> Add Category
        </a>
      </div>
      <div class="view-toggle">
        <button class="btn btn-icon" onclick="toggleView('table')" id="table-view-btn">
          <i class="fas fa-table"></i>
        </button>
        <button class="btn btn-icon" onclick="toggleView('grid')" id="grid-view-btn">
          <i class="fas fa-th"></i>
        </button>
      </div>
    </div>
  </div>

  <div class="content-wrapper">
    <!-- Table View -->
    <div class="categories-table-wrapper" id="table-view">
      <table class="categories-table">
        <thead>
          <tr>
            <th>Image</th>
            <th>Name</th>
            <th>Description</th>
            <th>Products</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($categories as $category): ?>
            <tr class="<?php echo ($category['status'] ?? 'active') === 'inactive' ? 'inactive' : ''; ?>">
              <td class="category-image">
                <img src="<?php echo htmlspecialchars($category['image'] ?: 'https://placehold.co/300x300'); ?>"
                  alt="<?php echo htmlspecialchars($category['name']); ?>">
              </td>
              <td><?php echo htmlspecialchars($category['name']); ?></td>
              <td class="description"><?php echo htmlspecialchars($category['description']); ?></td>
              <td class="product-count-cell">
                <span class="product-count">
                  <i class="fas fa-box"></i> <?php echo $category['product_count']; ?>
                </span>
              </td>
              <td>
                <span class="status-badge <?php echo htmlspecialchars($category['status'] ?? 'active'); ?>">
                  <?php echo ucfirst(htmlspecialchars($category['status'] ?? 'active')); ?>
                </span>
              </td>
              <td>
                <a href="/inventory/public/categories/edit/<?php echo $category['id']; ?>" class="btn btn-small">
                  <i class="fas fa-edit"></i> Edit
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Grid View -->
    <div class="categories-grid" id="grid-view" style="display: none;">
      <?php foreach ($categories as $category): ?>
        <div class="category-card <?php echo ($category['status'] ?? 'active') === 'inactive' ? 'inactive' : ''; ?>">
          <div class="category-image">
            <img src="<?php echo htmlspecialchars($category['image'] ?: 'https://placehold.co/300x300'); ?>"
              alt="<?php echo htmlspecialchars($category['name']); ?>">
          </div>
          <div class="category-info">
            <h3><?php echo htmlspecialchars($category['name']); ?></h3>
            <p><?php echo htmlspecialchars($category['description']); ?></p>
            <div class="category-meta">
              <span class="status-badge <?php echo htmlspecialchars($category['status'] ?? 'active'); ?>">
                <?php echo ucfirst(htmlspecialchars($category['status'] ?? 'active')); ?>
              </span>
            </div>
            <p class="product-count">Products: <?php echo htmlspecialchars($category['product_count']); ?></p>
            <a href="/inventory/public/categories/edit/<?php echo $category['id']; ?>" class="btn btn-small">
              <i class="fas fa-edit"></i> Edit Category
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if (isset($pagination)): ?>
      <?php echo $pagination->render(); ?>
    <?php endif; ?>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
  // SweetAlert2 message handling
  <?php if (isset($_SESSION['swal_success']) && isset($_SESSION['swal_message'])): ?>
    Swal.fire({
      icon: 'success',
      title: 'Success',
      text: '<?php echo addslashes($_SESSION['swal_message']); ?>',
      confirmButtonColor: '#4CAF50'
    });
    <?php
    unset($_SESSION['swal_success']);
    unset($_SESSION['swal_message']);
    ?>
  <?php endif; ?>

  <?php if (isset($_SESSION['error'])): ?>
    Swal.fire({
      icon: 'error',
      title: 'Error',
      text: '<?php echo addslashes($_SESSION['error']); ?>',
      confirmButtonColor: '#d33'
    });
    <?php unset($_SESSION['error']); ?>
  <?php endif; ?>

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
      localStorage.setItem('categoriesPreferredView', 'table');
    } else {
      tableView.style.display = 'none';
      gridView.style.display = 'grid';
      gridBtn.classList.add('active');
      tableBtn.classList.remove('active');
      localStorage.setItem('categoriesPreferredView', 'grid');
    }
  }

  // Load preferred view from localStorage
  document.addEventListener('DOMContentLoaded', function() {
    const preferredView = localStorage.getItem('categoriesPreferredView') || 'table';
    toggleView(preferredView);
  });
</script>