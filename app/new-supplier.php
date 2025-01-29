<?php
session_start();
$pageTitle = "Add New Supplier";
require_once 'includes/header.php';
require_once 'includes/sidenav.php';

// Include the CSS file for new-product page
echo '<link rel="stylesheet" href="styles/new-product.css">';
?>

<div class="main">
  <h1>Add New Supplier</h1>
  <form action="api/create_supplier.php" method="POST" enctype="multipart/form-data">
    <div class="form-group">
      <label>Name</label>
      <input type="text" name="name" required>
    </div>
    <div class="form-group">
      <label>Email</label>
      <input type="email" name="email" required>
    </div>
    <div class="form-group">
      <label>Phone</label>
      <input type="tel" name="phone">
    </div>
    <div class="form-group">
      <label>Logo</label>
      <input type="file" name="logo" accept="image/*">
    </div>
    <div class="form-group">
      <label>Status</label>
      <select name="status">
        <option value="active">Active</option>
        <option value="inactive">Inactive</option>
      </select>
    </div>
    <div class="form-actions">
      <button type="button" class="btn btn-cancel" onclick="window.location.href='suppliers.php'">
        <i class="fas fa-arrow-left"></i> Cancel
      </button>
      <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Create Supplier</button>
    </div>
  </form>
</div>