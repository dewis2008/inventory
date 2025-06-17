<?php include __DIR__ . '/../layouts/header.php'; ?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/new-product.css">

<div class="main">
  <h1>New Stock Movement</h1>
  <p>Record a new inventory movement</p>

  <form method="POST" action="/inventory/public/stock-movements/create" class="standard-form" onsubmit="return handleFormSubmit(event)">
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

  function handleFormSubmit(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);

    // Show loading state
    Swal.fire({
      title: 'Processing...',
      text: 'Please wait while we process your request',
      allowOutsideClick: false,
      allowEscapeKey: false,
      showConfirmButton: false,
      willOpen: () => {
        Swal.showLoading();
      }
    });

    // Add minimum delay
    const minDelay = new Promise(resolve => setTimeout(resolve, 1000));

    Promise.all([
        fetch(form.action, {
          method: 'POST',
          body: formData
        }),
        minDelay
      ])
      .then(([response]) => response.text())
      .then(html => {
        // Look for success message pattern: text: 'message content'
        const successMatch = html.match(/icon:\s*'success'[\s\S]*?text:\s*'([^']+)'/);
        // Look for error message pattern: text: 'message content'  
        const errorMatch = html.match(/icon:\s*'error'[\s\S]*?text:\s*'([^']+)'/);

        if (successMatch) {
          Swal.fire({
            icon: 'success',
            title: 'Success',
            text: successMatch[1],
            timer: 8000,
            timerProgressBar: true,
            showConfirmButton: true,
            allowOutsideClick: false
          }).then(() => {
            sessionStorage.setItem('suppressNextAlert', 'true');
            window.location.href = '/inventory/public/stock-movements';
          });
        } else if (errorMatch) {
          Swal.fire({
            icon: 'error',
            title: 'Error',
            text: errorMatch[1],
            showConfirmButton: true
          });
        } else {
          throw new Error('Unexpected response');
        }
      })
      .catch(error => {
        console.error('Error:', error);
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: 'An error occurred while saving. Please try again.',
          showConfirmButton: true
        });
      });

    return false;
  }
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>