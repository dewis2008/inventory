<?php include __DIR__ . '/../layouts/header.php'; ?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/new-product.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/validation.css">

<style>
  .woo-fields {
    border-left: 3px solid #7f54b3;
    padding-left: 20px;
    margin: 20px 0;
    background: #f9f7fc;
    padding: 15px 20px;
    border-radius: 4px;
  }

  .woo-notice {
    background: #e8f4f8;
    border-left: 4px solid #0073aa;
    padding: 12px 15px;
    margin: 20px 0;
    border-radius: 4px;
  }

  .woo-notice p {
    margin: 0;
    color: #0073aa;
    font-size: 14px;
  }

  .woo-notice a {
    color: #0073aa;
    font-weight: 600;
    text-decoration: underline;
  }
</style>

<div class="main">
  <h1>Edit Product</h1>

  <?php if (empty($hasWooCommerce)): ?>
    <div class="woo-notice">
      <p><strong>📦 Basic Mode:</strong> WooCommerce integration is not configured or inactive. Only basic product fields are shown. <a href="/inventory/public/settings">Configure and activate WooCommerce API</a> to enable advanced e-commerce features.</p>
    </div>
  <?php endif; ?>
  <form method="POST" action="/inventory/public/products/edit/<?php echo $product['id']; ?>" enctype="multipart/form-data" onsubmit="return handleFormSubmit(event)" novalidate>
    <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product['id']); ?>">

    <?php if (empty($hasWooCommerce)): ?>
      <!-- BASIC PRODUCT INFORMATION -->
      <h3 style="margin-top: 20px; margin-bottom: 15px; color: #333; border-bottom: 2px solid #4a90e2; padding-bottom: 10px;">Basic Product Information</h3>

      <div class="form-group">
        <label>Product Name *</label>
        <input
          type="text"
          name="name"
          value="<?php echo htmlspecialchars($product['name']); ?>"
          required
          maxlength="50"
          minlength="2"
          pattern="[a-zA-Z0-9\s\-'\.&]+"
          title="Only letters, numbers, spaces, hyphens, apostrophes, periods, and & are allowed"
          placeholder="Enter product name">
        <small class="form-text">Product name is required (2-50 characters)</small>
      </div>

      <div class="form-group">
        <label>SKU *</label>
        <input
          type="text"
          name="sku"
          value="<?php echo htmlspecialchars($product['sku']); ?>"
          required
          maxlength="16"
          minlength="2"
          pattern="[A-Z0-9\-_]+"
          title="Only uppercase letters, numbers, hyphens, and underscores are allowed"
          placeholder="Enter SKU (e.g., PROD-001)"
          style="text-transform: uppercase;">
        <small class="form-text">SKU is required (2-16 characters, uppercase letters, numbers, hyphens, underscores)</small>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="category">Category *</label>
          <select id="category" name="category" required>
            <option value="">Select a category</option>
            <?php foreach ($categories as $category): ?>
              <option value="<?php echo htmlspecialchars($category['id']); ?>"
                <?php echo ($category['id'] == $product['category_id']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($category['name']); ?>
              </option>
            <?php endforeach; ?>
          </select>
          <small class="form-text">Please select a category</small>
        </div>
        <div class="form-group">
          <label for="supplier">Supplier *</label>
          <select id="supplier" name="supplier" required>
            <option value="">Select a supplier</option>
            <?php foreach ($suppliers as $supplier): ?>
              <option value="<?php echo htmlspecialchars($supplier['id']); ?>"
                <?php echo ($supplier['id'] == $product['supplier_id']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($supplier['name']); ?>
              </option>
            <?php endforeach; ?>
          </select>
          <small class="form-text">Please select a supplier</small>
        </div>
      </div>

      <div class="form-group">
        <label>Brand</label>
        <input
          type="text"
          name="brand"
          value="<?php echo htmlspecialchars($product['brand'] ?? ''); ?>"
          maxlength="100"
          placeholder="Enter brand name (optional)">
        <small class="form-text">Brand name (optional, maximum 100 characters)</small>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Regular Price * <span class="currency-indicator">(<?php echo $currencySymbol; ?>)</span></label>
          <input
            type="number"
            step="0.01"
            name="price"
            value="<?php echo htmlspecialchars($product['price']); ?>"
            required
            min="0.01"
            max="999999.99"
            placeholder="0.00">
          <small class="form-text">Regular price (minimum <?php echo $currencySymbol; ?>0.01, maximum <?php echo $currencySymbol; ?>999,999.99)</small>
        </div>
        <div class="form-group">
          <label>Stock *</label>
          <input
            type="number"
            name="stock"
            value="<?php echo htmlspecialchars($product['stock']); ?>"
            required
            min="0"
            max="999999"
            placeholder="0">
          <small class="form-text">Stock quantity is required (0-999,999)</small>
        </div>
      </div>

      <div class="form-group">
        <label>Short Description</label>
        <textarea
          name="short_description"
          rows="2"
          maxlength="500"
          placeholder="Enter product short description (optional)"><?php echo htmlspecialchars($product['short_description'] ?? ''); ?></textarea>
        <small class="form-text">Short description shown in product listings (maximum 500 characters)</small>
      </div>

      <div class="form-group">
        <label>Full Description</label>
        <textarea
          name="description"
          rows="4"
          maxlength="1000"
          placeholder="Enter product full description (optional)"><?php echo htmlspecialchars($product['description']); ?></textarea>
        <small class="form-text">Full description shown on product page (maximum 1000 characters)</small>
      </div>

      <div class="form-group">
        <label>Image</label>
        <?php if ($product['image']): ?>
          <div class="current-image">
            <img src="<?php echo $baseUrl . '/' . htmlspecialchars($product['image']); ?>" alt="Current product image" style="max-width: 200px; height: auto;">
            <div class="image-delete-option">
              <label class="checkbox-wrapper">
                <input type="checkbox" name="remove_image" value="1">
                <span class="checkbox-label">Remove current image</span>
              </label>
            </div>
          </div>
        <?php endif; ?>
        <input
          type="file"
          name="image"
          accept="image/jpeg,image/jpg,image/png,image/gif"
          title="Upload a product image (JPG, PNG, GIF - max 5MB)">
        <small class="form-text">Supported formats: JPG, JPEG, PNG, GIF</small>
        <small class="form-text">Max file size: 5MB, Min dimensions: 50x50px</small>
      </div>

      <div class="form-group">
        <label>Status</label>
        <select name="status" required>
          <option value="active" <?php echo ($product['status'] == 'active') ? 'selected' : ''; ?>>Active (Published)</option>
          <option value="inactive" <?php echo ($product['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive (Draft)</option>
        </select>
        <small class="form-text">Set product status</small>
      </div>
    <?php endif; ?>

    <?php if (!empty($hasWooCommerce)): ?>
      <!-- Hidden fields for non-WooCommerce data -->
      <input type="hidden" name="category" value="<?php echo htmlspecialchars($product['category_id']); ?>">
      <input type="hidden" name="supplier" value="<?php echo htmlspecialchars($product['supplier_id']); ?>">
      <input type="hidden" name="brand" value="<?php echo htmlspecialchars($product['brand'] ?? ''); ?>">
      <input type="hidden" name="status" value="<?php echo htmlspecialchars($product['status']); ?>">

      <!-- WOOCOMMERCE FIELDS -->
      <h3 style="margin-top: 30px; margin-bottom: 15px; color: #7f54b3; border-bottom: 2px solid #7f54b3; padding-bottom: 10px;"><i class="fab fa-woocommerce"></i> WooCommerce Product</h3>

      <div class="woo-fields">
        <h4 style="margin-top: 0; color: #7f54b3; font-size: 16px;">Basic Information</h4>
        <div class="form-group">
          <label>Product Name *</label>
          <input
            type="text"
            name="name"
            value="<?php echo htmlspecialchars($product['name']); ?>"
            required
            maxlength="50"
            minlength="2"
            pattern="[a-zA-Z0-9\s\-'\.&]+"
            title="Only letters, numbers, spaces, hyphens, apostrophes, periods, and & are allowed"
            placeholder="Enter product name">
          <small class="form-text">Product name is required (2-50 characters)</small>
        </div>

        <div class="form-group">
          <label>SKU *</label>
          <input
            type="text"
            name="sku"
            value="<?php echo htmlspecialchars($product['sku']); ?>"
            required
            maxlength="16"
            minlength="2"
            pattern="[A-Z0-9\-_]+"
            title="Only uppercase letters, numbers, hyphens, and underscores are allowed"
            placeholder="Enter SKU (e.g., PROD-001)"
            style="text-transform: uppercase;">
          <small class="form-text">SKU is required (2-16 characters, uppercase letters, numbers, hyphens, underscores)</small>
        </div>

        <div class="form-group">
          <label>Short Description</label>
          <textarea
            name="short_description"
            rows="2"
            maxlength="500"
            placeholder="Enter product short description (optional)"><?php echo htmlspecialchars($product['short_description'] ?? ''); ?></textarea>
          <small class="form-text">Short description shown in product listings (maximum 500 characters)</small>
        </div>

        <div class="form-group">
          <label>Full Description</label>
          <textarea
            name="description"
            rows="4"
            maxlength="1000"
            placeholder="Enter product full description (optional)"><?php echo htmlspecialchars($product['description']); ?></textarea>
          <small class="form-text">Full description shown on product page (maximum 1000 characters)</small>
        </div>

        <div class="form-group">
          <label>Image</label>
          <?php if ($product['image']): ?>
            <div class="current-image">
              <img src="<?php echo $baseUrl . '/' . htmlspecialchars($product['image']); ?>" alt="Current product image" style="max-width: 200px; height: auto;">
              <div class="image-delete-option">
                <label class="checkbox-wrapper">
                  <input type="checkbox" name="remove_image" value="1">
                  <span class="checkbox-label">Remove current image</span>
                </label>
              </div>
            </div>
          <?php endif; ?>
          <input
            type="file"
            name="image"
            accept="image/jpeg,image/jpg,image/png,image/gif"
            title="Upload a product image (JPG, PNG, GIF - max 5MB)">
          <small class="form-text">Supported formats: JPG, JPEG, PNG, GIF</small>
          <small class="form-text">Max file size: 5MB, Min dimensions: 50x50px</small>
        </div>
      </div>

      <div class="woo-fields">
        <h4 style="margin-top: 0; color: #7f54b3; font-size: 16px;">Pricing & Stock</h4>
        <div class="form-row">
          <div class="form-group">
            <label>Regular Price * <span class="currency-indicator">(<?php echo $currencySymbol; ?>)</span></label>
            <input
              type="number"
              step="0.01"
              name="price"
              value="<?php echo htmlspecialchars($product['price']); ?>"
              required
              min="0.01"
              max="999999.99"
              placeholder="0.00">
            <small class="form-text">Regular price (minimum <?php echo $currencySymbol; ?>0.01, maximum <?php echo $currencySymbol; ?>999,999.99)</small>
          </div>
          <div class="form-group">
            <label>Sale Price <span class="currency-indicator">(<?php echo $currencySymbol; ?>)</span></label>
            <input
              type="number"
              step="0.01"
              name="sale_price"
              value="<?php echo htmlspecialchars($product['sale_price'] ?? ''); ?>"
              min="0.01"
              max="999999.99"
              placeholder="0.00">
            <small class="form-text">Sale price (optional)</small>
          </div>
          <div class="form-group">
            <label>Stock Quantity *</label>
            <input
              type="number"
              name="stock_qty"
              value="<?php echo htmlspecialchars($product['stock']); ?>"
              required
              min="0"
              max="999999"
              placeholder="0">
            <small class="form-text">Current stock quantity</small>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>Low Stock Threshold</label>
            <input
              type="number"
              name="low_stock_amount"
              value="<?php echo htmlspecialchars($product['low_stock_amount'] ?? ''); ?>"
              min="0"
              max="999999"
              placeholder="Leave blank to use store default">
            <small class="form-text">When stock reaches this amount, you'll be notified</small>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>Sale Start Date</label>
            <input
              type="date"
              name="sale_date_from"
              value="<?php echo htmlspecialchars($product['sale_date_from'] ?? ''); ?>"
              placeholder="YYYY-MM-DD">
            <small class="form-text">Start date of sale (optional)</small>
          </div>
          <div class="form-group">
            <label>Sale End Date</label>
            <input
              type="date"
              name="sale_date_to"
              value="<?php echo htmlspecialchars($product['sale_date_to'] ?? ''); ?>"
              placeholder="YYYY-MM-DD">
            <small class="form-text">End date of sale (optional)</small>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>Tax Status</label>
            <select name="tax_status">
              <option value="taxable" <?php echo ($product['tax_status'] ?? 'taxable') === 'taxable' ? 'selected' : ''; ?>>Taxable</option>
              <option value="shipping" <?php echo ($product['tax_status'] ?? '') === 'shipping' ? 'selected' : ''; ?>>Shipping only</option>
              <option value="none" <?php echo ($product['tax_status'] ?? '') === 'none' ? 'selected' : ''; ?>>None</option>
            </select>
            <small class="form-text">Tax status for this product</small>
          </div>
          <div class="form-group">
            <label>Tax Class</label>
            <select name="tax_class">
              <option value="" <?php echo empty($product['tax_class']) ? 'selected' : ''; ?>>Standard</option>
              <option value="reduced-rate" <?php echo ($product['tax_class'] ?? '') === 'reduced-rate' ? 'selected' : ''; ?>>Reduced rate</option>
              <option value="zero-rate" <?php echo ($product['tax_class'] ?? '') === 'zero-rate' ? 'selected' : ''; ?>>Zero rate</option>
            </select>
            <small class="form-text">Tax class for this product</small>
          </div>
        </div>
      </div>

      <div class="woo-fields">
        <h4 style="margin-top: 0; color: #7f54b3; font-size: 16px;">Shipping & Dimensions</h4>
        <div class="form-row">
          <div class="form-group">
            <label>Weight <span class="currency-indicator">(kg)</span></label>
            <input
              type="number"
              step="0.01"
              name="weight"
              value="<?php echo htmlspecialchars($product['weight'] ?? ''); ?>"
              min="0"
              max="999999"
              placeholder="0.00">
            <small class="form-text">Product weight in kilograms (optional)</small>
          </div>
          <div class="form-group">
            <label>Shipping Class</label>
            <select name="shipping_class">
              <option value="" <?php echo empty($product['shipping_class']) ? 'selected' : ''; ?>>No shipping class</option>
              <option value="standard" <?php echo ($product['shipping_class'] ?? '') === 'standard' ? 'selected' : ''; ?>>Standard</option>
              <option value="express" <?php echo ($product['shipping_class'] ?? '') === 'express' ? 'selected' : ''; ?>>Express</option>
              <option value="priority" <?php echo ($product['shipping_class'] ?? '') === 'priority' ? 'selected' : ''; ?>>Priority</option>
            </select>
            <small class="form-text">Shipping class for this product</small>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>Length <span class="currency-indicator">(cm)</span></label>
            <input
              type="number"
              step="0.01"
              name="length"
              value="<?php echo htmlspecialchars($product['length'] ?? ''); ?>"
              min="0"
              max="999999"
              placeholder="0.00">
            <small class="form-text">Product length in centimeters (optional)</small>
          </div>
          <div class="form-group">
            <label>Width <span class="currency-indicator">(cm)</span></label>
            <input
              type="number"
              step="0.01"
              name="width"
              value="<?php echo htmlspecialchars($product['width'] ?? ''); ?>"
              min="0"
              max="999999"
              placeholder="0.00">
            <small class="form-text">Product width in centimeters (optional)</small>
          </div>
          <div class="form-group">
            <label>Height <span class="currency-indicator">(cm)</span></label>
            <input
              type="number"
              step="0.01"
              name="height"
              value="<?php echo htmlspecialchars($product['height'] ?? ''); ?>"
              min="0"
              max="999999"
              placeholder="0.00">
            <small class="form-text">Product height in centimeters (optional)</small>
          </div>
        </div>

        <div class="form-group">
          <label>Purchase Note</label>
          <textarea
            name="purchase_note"
            rows="2"
            maxlength="500"
            placeholder="Note sent to customer after purchase (optional)"><?php echo htmlspecialchars($product['purchase_note'] ?? ''); ?></textarea>
          <small class="form-text">Optional note sent to customer after purchase</small>
        </div>

        <div class="form-group">
          <label>Product Tags</label>
          <input
            type="text"
            name="tags"
            value="<?php echo htmlspecialchars($product['tags'] ?? ''); ?>"
            placeholder="Enter tags separated by commas (e.g., leather, shoes, oxford)">
          <small class="form-text">Tags help customers find products (optional)</small>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>
              <input type="checkbox" name="reviews_allowed" value="1" <?php echo ($product['reviews_allowed'] ?? 1) ? 'checked' : ''; ?>>
              Enable Product Reviews
            </label>
            <small class="form-text">Allow customers to review this product</small>
          </div>
          <div class="form-group">
            <label>
              <input type="checkbox" name="sold_individually" value="1" <?php echo (!empty($product['sold_individually'])) ? 'checked' : ''; ?>>
              Sold Individually
            </label>
            <small class="form-text">Only allow one of this item per order</small>
          </div>
        </div>
      </div>

      <div class="woo-fields">
        <h4 style="margin-top: 0; color: #7f54b3; font-size: 16px;">Product Options</h4>
        <div class="form-row">
          <div class="form-group">
            <label>Product Type</label>
            <select name="product_type">
              <option value="simple" <?php echo ($product['product_type'] ?? 'simple') === 'simple' ? 'selected' : ''; ?>>Simple Product</option>
              <option value="variable" <?php echo ($product['product_type'] ?? '') === 'variable' ? 'selected' : ''; ?>>Variable Product</option>
              <option value="grouped" <?php echo ($product['product_type'] ?? '') === 'grouped' ? 'selected' : ''; ?>>Grouped Product</option>
              <option value="external" <?php echo ($product['product_type'] ?? '') === 'external' ? 'selected' : ''; ?>>External/Affiliate Product</option>
            </select>
            <small class="form-text">Select the product type</small>
          </div>
          <div class="form-group">
            <label>Catalog Visibility</label>
            <select name="catalog_visibility">
              <option value="visible" <?php echo ($product['catalog_visibility'] ?? 'visible') === 'visible' ? 'selected' : ''; ?>>Shop and search results</option>
              <option value="catalog" <?php echo ($product['catalog_visibility'] ?? '') === 'catalog' ? 'selected' : ''; ?>>Shop only</option>
              <option value="search" <?php echo ($product['catalog_visibility'] ?? '') === 'search' ? 'selected' : ''; ?>>Search results only</option>
              <option value="hidden" <?php echo ($product['catalog_visibility'] ?? '') === 'hidden' ? 'selected' : ''; ?>>Hidden</option>
            </select>
            <small class="form-text">Where should this product be visible?</small>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>
              <input type="checkbox" name="featured" value="1" <?php echo (!empty($product['featured'])) ? 'checked' : ''; ?>>
              Featured Product
            </label>
            <small class="form-text">Mark this product as featured</small>
          </div>
          <div class="form-group">
            <label>
              <input type="checkbox" name="virtual" value="1" <?php echo (!empty($product['virtual'])) ? 'checked' : ''; ?>>
              Virtual Product
            </label>
            <small class="form-text">Virtual products don't require shipping</small>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <div class="form-actions">
      <button type="button" class="btn btn-cancel" onclick="window.location.href='/inventory/public/products'">
        <i class="fas fa-arrow-left"></i> Cancel
      </button>
      <button type="submit" class="update">
        <i class="fas fa-save"></i> Update Product
      </button>
      <button type="button" class="btn btn-secondary" onclick="deleteProduct(<?php echo $product['id']; ?>)">
        <i class="fas fa-trash"></i> Delete
      </button>
    </div>
  </form>
</div>

<script src="<?php echo $baseUrl; ?>/js/delete-handler.js"></script>
<script>
  function deleteProduct(productId) {
    handleDelete({
      itemId: productId,
      itemType: 'Product',
      deleteUrl: `/inventory/public/products/delete/${productId}`,
      redirectUrl: '/inventory/public/products',
      customErrorMessage: 'Cannot delete this product'
    });
  }

  function handleFormSubmit(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);

    // Clear all previous error states
    clearAllErrors();

    const productId = formData.get('product_id');

    <?php if (empty($hasWooCommerce)): ?>
      // Client-side validation (only when WooCommerce is not active)
      const name = formData.get('name')?.trim();
      const sku = formData.get('sku')?.trim();
      const category = formData.get('category');
      const supplier = formData.get('supplier');
      const price = formData.get('price');
      const stock = formData.get('stock');
      const description = formData.get('description')?.trim();
      const image = formData.get('image');

      // Validate product name
      if (!name) {
        showValidationError('Product name is required', 'name');
        return false;
      }

      if (name.length < 2) {
        showValidationError('Product name must be at least 2 characters long', 'name');
        return false;
      }

      if (name.length > 50) {
        showValidationError('Product name must not exceed 50 characters', 'name');
        return false;
      }

      // Check for valid name characters
      const nameRegex = /^[a-zA-Z0-9\s\-'\.&]+$/;
      if (!nameRegex.test(name)) {
        showValidationError('Product name contains invalid characters. Only letters, numbers, spaces, hyphens, apostrophes, periods, and & are allowed', 'name');
        return false;
      }

      // Validate SKU
      if (!sku) {
        showValidationError('SKU is required', 'sku');
        return false;
      }

      if (sku.length < 2) {
        showValidationError('SKU must be at least 2 characters long', 'sku');
        return false;
      }

      if (sku.length > 16) {
        showValidationError('SKU must not exceed 16 characters', 'sku');
        return false;
      }

      // SKU validation - only uppercase letters, numbers, hyphens, underscores
      const skuRegex = /^[A-Z0-9\-_]+$/;
      if (!skuRegex.test(sku)) {
        showValidationError('SKU must contain only uppercase letters, numbers, hyphens, and underscores', 'sku');
        return false;
      }

      // Validate category
      if (!category) {
        showValidationError('Please select a category', 'category');
        return false;
      }

      // Validate supplier
      if (!supplier) {
        showValidationError('Please select a supplier', 'supplier');
        return false;
      }

      // Validate price
      if (!price || price === '') {
        showValidationError('Price is required', 'price');
        return false;
      }

      const priceNum = parseFloat(price);
      if (isNaN(priceNum) || priceNum < 0.01) {
        showValidationError('Price must be at least $0.01', 'price');
        return false;
      }

      if (priceNum > 999999.99) {
        showValidationError('Price must not exceed $999,999.99', 'price');
        return false;
      }

      // Validate stock
      if (stock === '' || stock === null) {
        showValidationError('Stock quantity is required', 'stock');
        return false;
      }

      const stockNum = parseInt(stock);
      if (isNaN(stockNum) || stockNum < 0) {
        showValidationError('Stock must be a non-negative number', 'stock');
        return false;
      }

      if (stockNum > 999999) {
        showValidationError('Stock must not exceed 999,999', 'stock');
        return false;
      }

      // Validate description length
      if (description && description.length > 1000) {
        showValidationError('Description must not exceed 1000 characters', 'description');
        return false;
      }

      // Validate image file (if provided)
      if (image && image.size > 0) {
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        const maxSize = 5 * 1024 * 1024; // 5MB

        if (!allowedTypes.includes(image.type)) {
          showValidationError('Image must be a valid image file (JPG, JPEG, PNG, or GIF)', 'image');
          return false;
        }

        if (image.size > maxSize) {
          showValidationError('Image file size must not exceed 5MB', 'image');
          return false;
        }

        // Check minimum dimensions (optional)
        const img = new Image();
        img.onload = function() {
          if (this.width < 50 || this.height < 50) {
            showValidationError('Image must be at least 50x50 pixels', 'image');
            return false;
          }
        };
        img.src = URL.createObjectURL(image);
      }

      // Check for duplicate product information (excluding current product)
      checkDuplicateProduct(name, sku, productId)
        .then(duplicates => {
          if (Object.keys(duplicates).length > 0) {
            // Highlight duplicate fields in red
            if (duplicates.name) {
              const nameField = document.querySelector('input[name="name"]');
              if (nameField) {
                nameField.classList.add('error', 'has-error');
                showFieldError(nameField, duplicates.name);
              }
            }

            if (duplicates.sku) {
              const skuField = document.querySelector('input[name="sku"]');
              if (skuField) {
                skuField.classList.add('error', 'has-error');
                showFieldError(skuField, duplicates.sku);
              }
            }

            showValidationError('A product with this information already exists. Please check the highlighted fields above.');
            return false;
          }

          // All validations passed, proceed with submission
          submitForm(form, formData);
        })
        .catch(error => {
          console.error('Duplicate check error:', error);
          // If duplicate check fails, proceed anyway (server will validate)
          submitForm(form, formData);
        });
    <?php else: ?>
      // WooCommerce mode - validate WooCommerce-specific fields
      const name = formData.get('name')?.trim();
      const sku = formData.get('sku')?.trim();
      const price = formData.get('price');
      const stock_qty = formData.get('stock_qty');

      // Validate product name
      if (!name) {
        showValidationError('Product name is required', 'name');
        return false;
      }

      if (name.length < 2) {
        showValidationError('Product name must be at least 2 characters long', 'name');
        return false;
      }

      if (name.length > 50) {
        showValidationError('Product name must not exceed 50 characters', 'name');
        return false;
      }

      const nameRegex = /^[a-zA-Z0-9\s\-'\.&]+$/;
      if (!nameRegex.test(name)) {
        showValidationError('Product name contains invalid characters. Only letters, numbers, spaces, hyphens, apostrophes, periods, and & are allowed', 'name');
        return false;
      }

      // Validate SKU
      if (!sku) {
        showValidationError('SKU is required', 'sku');
        return false;
      }

      if (sku.length < 2) {
        showValidationError('SKU must be at least 2 characters long', 'sku');
        return false;
      }

      if (sku.length > 16) {
        showValidationError('SKU must not exceed 16 characters', 'sku');
        return false;
      }

      const skuRegex = /^[A-Z0-9\-_]+$/;
      if (!skuRegex.test(sku)) {
        showValidationError('SKU must contain only uppercase letters, numbers, hyphens, and underscores', 'sku');
        return false;
      }

      // Validate price
      if (!price || price === '') {
        showValidationError('Price is required', 'price');
        return false;
      }

      const priceNum = parseFloat(price);
      if (isNaN(priceNum) || priceNum < 0.01) {
        showValidationError('Price must be at least $0.01', 'price');
        return false;
      }

      if (priceNum > 999999.99) {
        showValidationError('Price must not exceed $999,999.99', 'price');
        return false;
      }

      // Validate stock
      if (stock_qty === '' || stock_qty === null) {
        showValidationError('Stock quantity is required', 'stock_qty');
        return false;
      }

      const stockNum = parseInt(stock_qty);
      if (isNaN(stockNum) || stockNum < 0) {
        showValidationError('Stock must be a non-negative number', 'stock_qty');
        return false;
      }

      if (stockNum > 999999) {
        showValidationError('Stock must not exceed 999,999', 'stock_qty');
        return false;
      }

      // Check for duplicate product information (excluding current product)
      checkDuplicateProduct(name, sku, productId)
        .then(duplicates => {
          if (Object.keys(duplicates).length > 0) {
            if (duplicates.name) {
              const nameField = document.querySelector('input[name="name"]');
              if (nameField) {
                nameField.classList.add('error', 'has-error');
                showFieldError(nameField, duplicates.name);
              }
            }

            if (duplicates.sku) {
              const skuField = document.querySelector('input[name="sku"]');
              if (skuField) {
                skuField.classList.add('error', 'has-error');
                showFieldError(skuField, duplicates.sku);
              }
            }

            showValidationError('A product with this information already exists. Please check the highlighted fields above.');
            return false;
          }

          // All validations passed, proceed with submission
          submitForm(form, formData);
        })
        .catch(error => {
          console.error('Duplicate check error:', error);
          submitForm(form, formData);
        });
    <?php endif; ?>

    return false; // Prevent default form submission
  }

  // Function to check for duplicate products
  async function checkDuplicateProduct(name, sku, excludeId = null) {
    try {
      const response = await fetch('/inventory/public/products/check-duplicate', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
          name: name,
          sku: sku,
          excludeId: excludeId
        })
      });

      // Check if response is ok
      if (!response.ok) {
        if (response.status === 401) {
          // Authentication required - redirect to login
          window.location.href = '/inventory/public/login';
          return {};
        }
        throw new Error(`HTTP error! status: ${response.status}`);
      }

      const data = await response.json();

      // Check for authentication requirement
      if (data.requireLogin) {
        window.location.href = '/inventory/public/login';
        return {};
      }

      if (data.success) {
        return data.duplicates || {};
      } else {
        throw new Error(data.message || 'Failed to check duplicates');
      }
    } catch (error) {
      console.error('Error checking duplicates:', error);
      return {}; // Return empty object on error
    }
  }

  async function submitForm(form, formData) {
    try {
      // Use the universal processing notification system
      await processingNotification.processFormSubmission(form, 'update', 'product', {
        itemName: formData.get('name') || 'Product'
      });

      // Redirect with cache busting
      processingNotification.redirectWithCacheBusting('/inventory/public/products');

    } catch (error) {
      console.error('Error updating product:', error);
      // Error notification is already handled by processFormSubmission
    }

    return false;
  }

  // Add real-time validation feedback
  document.addEventListener('DOMContentLoaded', function() {
    const nameInput = document.querySelector('input[name="name"]');
    const skuInput = document.querySelector('input[name="sku"]');
    const priceInput = document.querySelector('input[name="price"]');
    const stockInput = document.querySelector('input[name="stock"]');
    const descriptionInput = document.querySelector('textarea[name="description"]');
    const productId = document.querySelector('input[name="product_id"]').value;

    // Auto-uppercase SKU input
    if (skuInput) {
      skuInput.addEventListener('input', function() {
        this.value = this.value.toUpperCase();
        if (this.classList.contains('error') || this.classList.contains('has-error')) {
          this.classList.remove('error', 'has-error');
          const errorElement = this.parentElement.querySelector('.validation-error');
          if (errorElement) {
            errorElement.remove();
          }
        }
      });

      skuInput.addEventListener('blur', function() {
        validateSkuField(this, productId);
      });
    }

    // Real-time name validation
    if (nameInput) {
      nameInput.addEventListener('blur', function() {
        validateNameField(this, productId);
      });

      nameInput.addEventListener('input', function() {
        if (this.classList.contains('error') || this.classList.contains('has-error')) {
          this.classList.remove('error', 'has-error');
          const errorElement = this.parentElement.querySelector('.validation-error');
          if (errorElement) {
            errorElement.remove();
          }
        }
      });
    }

    // Real-time price validation
    if (priceInput) {
      priceInput.addEventListener('blur', function() {
        validatePriceField(this);
      });

      priceInput.addEventListener('input', function() {
        if (this.classList.contains('error') || this.classList.contains('has-error')) {
          this.classList.remove('error', 'has-error');
          const errorElement = this.parentElement.querySelector('.validation-error');
          if (errorElement) {
            errorElement.remove();
          }
        }
      });
    }

    // Real-time stock validation
    if (stockInput) {
      stockInput.addEventListener('blur', function() {
        validateStockField(this);
      });

      stockInput.addEventListener('input', function() {
        if (this.classList.contains('error') || this.classList.contains('has-error')) {
          this.classList.remove('error', 'has-error');
          const errorElement = this.parentElement.querySelector('.validation-error');
          if (errorElement) {
            errorElement.remove();
          }
        }
      });
    }

    // Real-time description validation
    if (descriptionInput) {
      descriptionInput.addEventListener('input', function() {
        const maxLength = 1000;
        const currentLength = this.value.length;

        // Update character count
        let counter = this.parentElement.querySelector('.char-counter');
        if (!counter) {
          counter = document.createElement('small');
          counter.className = 'char-counter form-text';
          this.parentElement.appendChild(counter);
        }
        counter.textContent = `${currentLength}/${maxLength} characters`;

        if (currentLength > maxLength) {
          this.classList.add('error', 'has-error');
          counter.style.color = 'red';
        } else {
          this.classList.remove('error', 'has-error');
          counter.style.color = '';
        }
      });
    }
  });

  function validateNameField(input, excludeId) {
    const value = input.value.trim();
    const errorElement = input.parentElement.querySelector('.validation-error');

    // Remove existing error
    if (errorElement) {
      errorElement.remove();
    }

    // Remove error classes
    input.classList.remove('error', 'has-error', 'valid', 'has-success');

    if (!value) {
      return true; // Empty is handled by required validation
    }

    if (value.length < 2 || value.length > 50) {
      showFieldError(input, 'Name must be between 2 and 50 characters');
      input.classList.add('error', 'has-error');
      return false;
    }

    if (!/^[a-zA-Z0-9\s\-'\.&]+$/.test(value)) {
      showFieldError(input, 'Name contains invalid characters');
      input.classList.add('error', 'has-error');
      return false;
    }

    // Check for duplicate name
    checkDuplicateProduct(value, '', excludeId)
      .then(duplicates => {
        if (duplicates.name) {
          showFieldError(input, duplicates.name);
          input.classList.add('error', 'has-error');
          input.classList.remove('valid', 'has-success');
        } else if (!input.classList.contains('error')) {
          input.classList.add('valid', 'has-success');
          input.classList.remove('error', 'has-error');
        }
      })
      .catch(error => {
        console.error('Error checking name duplicate:', error);
        if (!input.classList.contains('error')) {
          input.classList.add('valid', 'has-success');
        }
      });

    return true;
  }

  function validateSkuField(input, excludeId) {
    const value = input.value.trim();
    const errorElement = input.parentElement.querySelector('.validation-error');

    // Remove existing error
    if (errorElement) {
      errorElement.remove();
    }

    // Remove error classes
    input.classList.remove('error', 'has-error', 'valid', 'has-success');

    if (!value) {
      return true; // Empty is handled by required validation
    }

    if (value.length < 2 || value.length > 16) {
      showFieldError(input, 'SKU must be between 2 and 16 characters');
      input.classList.add('error', 'has-error');
      return false;
    }

    if (!/^[A-Z0-9\-_]+$/.test(value)) {
      showFieldError(input, 'SKU must contain only uppercase letters, numbers, hyphens, and underscores');
      input.classList.add('error', 'has-error');
      return false;
    }

    // Check for duplicate SKU
    checkDuplicateProduct('', value, excludeId)
      .then(duplicates => {
        if (duplicates.sku) {
          showFieldError(input, duplicates.sku);
          input.classList.add('error', 'has-error');
          input.classList.remove('valid', 'has-success');
        } else if (!input.classList.contains('error')) {
          input.classList.add('valid', 'has-success');
          input.classList.remove('error', 'has-error');
        }
      })
      .catch(error => {
        console.error('Error checking SKU duplicate:', error);
        if (!input.classList.contains('error')) {
          input.classList.add('valid', 'has-success');
        }
      });

    return true;
  }

  function validatePriceField(input) {
    const value = input.value;
    const errorElement = input.parentElement.querySelector('.validation-error');

    // Remove existing error
    if (errorElement) {
      errorElement.remove();
    }

    // Remove error classes
    input.classList.remove('error', 'has-error', 'valid', 'has-success');

    if (!value || value === '') {
      return true; // Empty is handled by required validation
    }

    const priceNum = parseFloat(value);
    if (isNaN(priceNum) || priceNum < 0.01) {
      showFieldError(input, 'Price must be at least $0.01');
      input.classList.add('error', 'has-error');
      return false;
    }

    if (priceNum > 999999.99) {
      showFieldError(input, 'Price must not exceed $999,999.99');
      input.classList.add('error', 'has-error');
      return false;
    }

    input.classList.add('valid', 'has-success');
    return true;
  }

  function validateStockField(input) {
    const value = input.value;
    const errorElement = input.parentElement.querySelector('.validation-error');

    // Remove existing error
    if (errorElement) {
      errorElement.remove();
    }

    // Remove error classes
    input.classList.remove('error', 'has-error', 'valid', 'has-success');

    if (!value || value === '') {
      return true; // Empty is handled by required validation
    }

    const stockNum = parseInt(value);
    if (isNaN(stockNum) || stockNum < 0) {
      showFieldError(input, 'Stock must be a non-negative number');
      input.classList.add('error', 'has-error');
      return false;
    }

    if (stockNum > 999999) {
      showFieldError(input, 'Stock must not exceed 999,999');
      input.classList.add('error', 'has-error');
      return false;
    }

    input.classList.add('valid', 'has-success');
    return true;
  }

  function showFieldError(input, message) {
    const errorElement = document.createElement('small');
    errorElement.className = 'validation-error';
    errorElement.style.color = 'red';
    errorElement.textContent = message;
    input.parentElement.appendChild(errorElement);
  }
</script>

<?php
require_once __DIR__ . '/../../Helpers/SweetAlert.php';
?>
<script src="<?php echo $baseUrl; ?>/js/form-validation-helpers.js"></script>
<script>
  <?php echo SweetAlert::render(); ?>
</script>

<script src="<?php echo $baseUrl; ?>/js/image-validation.js"></script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>