<?php
session_start();
$pageTitle = "New Stock Movement";
include_once 'includes/header.php';
include 'includes/sidenav.php';
require_once __DIR__ . '/../config/database.php';
require_once 'includes/stock_movements_management.php';

// Include the CSS file for new-product page
echo '<link rel="stylesheet" href="styles/new-product.css">';

// Get all products for dropdown
$products = getAllProducts();

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $product_id = $_POST['product_id'] ?? '';
  $quantity = $_POST['quantity'] ?? '';
  $type = $_POST['type'] ?? '';
  $reference = $_POST['reference'] ?? '';
  $notes = $_POST['notes'] ?? '';

  // Validate inputs
  if (empty($product_id)) $errors[] = "Product is required";
  if (empty($quantity) || !is_numeric($quantity) || $quantity <= 0) {
    $errors[] = "Valid quantity is required";
  }
  if (!in_array($type, ['in', 'out'])) $errors[] = "Valid movement type is required";

  // If movement type is 'out', check if enough stock exists
  if ($type === 'out') {
    $currentStock = getProductStock($product_id);
    if ($quantity > $currentStock) {
      $errors[] = "Not enough stock available. Current stock: $currentStock";
    }
  }

  if (empty($errors)) {
    if (createStockMovement($product_id, $quantity, $type, $reference, $notes)) {
      $success = true;
      // Redirect after successful creation
      header("Location: stock-movements.php?success=1");
      exit;
    } else {
      $errors[] = "Failed to create movement";
    }
  }
}
?>

<div class="main">
  <h1>New Stock Movement</h1>
  <p>Record a new inventory movement</p>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
      <?php foreach ($errors as $error): ?>
        <p><?php echo htmlspecialchars($error); ?></p>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="form-container">
    <form method="POST" class="standard-form">
      <div class="form-group">
        <label for="product_id">Product *</label>
        <select name="product_id" id="product_id" required>
          <option value="">Select Product</option>
          <?php foreach ($products as $product): ?>
            <option value="<?php echo $product['id']; ?>">
              <?php echo htmlspecialchars($product['name']); ?>
              (Current Stock: <?php echo $product['stock']; ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="type">Movement Type *</label>
        <select name="type" id="type" required>
          <option value="in">Stock In</option>
          <option value="out">Stock Out</option>
        </select>
      </div>

      <div class="form-group">
        <label for="quantity">Quantity *</label>
        <input type="number" name="quantity" id="quantity"
          min="1" step="1" required>
      </div>

      <div class="form-group">
        <label for="reference">Reference</label>
        <input type="text" name="reference" id="reference"
          placeholder="Purchase order, invoice number, etc.">
      </div>

      <div class="form-group">
        <label for="notes">Notes</label>
        <textarea name="notes" id="notes" rows="3"
          placeholder="Additional information..."></textarea>
      </div>

      <div class="form-actions">
        <button type="button" class="btn btn-cancel" onclick="window.location.href='stock-movements.php'"><i class="fas fa-arrow-left"></i> Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Create Movement</button>
      </div>
    </form>
  </div>
</div>