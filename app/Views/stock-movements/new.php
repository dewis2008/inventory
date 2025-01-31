<?php include __DIR__ . '/../layouts/header.php'; ?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/new-product.css">

<div class="main">
  <h1>New Stock Movement</h1>
  <p>Record a new inventory movement</p>

  <form method="POST" action="/inventory/public/stock-movements/create" class="standard-form">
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
      <input type="number" name="quantity" id="quantity" min="1" step="1" required>
    </div>

    <div class="form-group">
      <label for="reference">Reference</label>
      <input type="text" name="reference" id="reference" placeholder="Purchase order, invoice number, etc.">
    </div>

    <div class="form-group">
      <label for="notes">Notes</label>
      <textarea name="notes" id="notes" rows="3" placeholder="Additional information..."></textarea>
    </div>

    <div class="form-actions">
      <button type="button" class="btn btn-cancel" onclick="window.location.href='/inventory/public/stock-movements'">
        <i class="fas fa-arrow-left"></i> Cancel
      </button>
      <button type="submit" class="btn btn-primary">
        <i class="fas fa-plus"></i> Create Movement
      </button>
    </div>
  </form>
</div>

<?php
require_once __DIR__ . '/../../Helpers/SweetAlert.php';
?>
<script>
  <?php echo SweetAlert::render(); ?>
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>