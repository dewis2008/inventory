<?php include __DIR__ . '/../layouts/header.php'; ?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/products.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/form-modern.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/validation.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/variable-products.css">

<div class="main">
  <div class="header">
    <div class="header-title">
      <h1><i class="fas fa-box"></i> Edit Product</h1>
      <p>Update product information</p>
    </div>
  </div>

  <form method="POST" action="/inventory/public/products/edit/<?php echo $product['id']; ?>" enctype="multipart/form-data" onsubmit="return handleFormSubmit(event)" novalidate>
    <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product['id']); ?>">

    <?php if (!empty($hasWooCommerce)): ?>
      <!-- ========================================
           WOOCOMMERCE MODE
           All WooCommerce products use API
           ======================================== -->
      <div class="mode-indicator woo-mode">
        <i class="fab fa-woocommerce"></i>
        <span><strong>WooCommerce Mode:</strong> This product will be updated via WooCommerce API and synced to your store.</span>
      </div>

      <div class="tabs-nav">
        <button type="button" class="tab-btn active" onclick="switchTab('woo-general', this)">
          <i class="fas fa-info-circle"></i> General
        </button>
        <button type="button" class="tab-btn" onclick="switchTab('woo-pricing', this)">
          <i class="fas fa-dollar-sign"></i> Pricing
        </button>
        <button type="button" class="tab-btn" onclick="switchTab('woo-inventory', this)">
          <i class="fas fa-warehouse"></i> Inventory
        </button>
        <button type="button" class="tab-btn" onclick="switchTab('woo-shipping', this)">
          <i class="fas fa-shipping-fast"></i> Shipping
        </button>
        <button type="button" class="tab-btn" onclick="switchTab('woo-advanced', this)">
          <i class="fas fa-cogs"></i> Advanced
        </button>
      </div>

      <!-- General Tab -->
      <div id="woo-general" class="tab-pane active">
        <div class="settings-group">
          <h3><i class="fas fa-tag"></i> Product Information</h3>
          <p class="help-text">Basic product details and descriptions</p>

          <div class="form-row">
            <div class="form-group">
              <label>Product Name *</label>
              <input type="text" name="woo_name" value="<?php echo htmlspecialchars($product['name']); ?>" required maxlength="200" minlength="2" placeholder="Enter WooCommerce product name" data-woo-field="true">
              <small class="form-text">Product name for WooCommerce (2-200 characters)</small>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Status *</label>
              <select name="woo_status" required data-woo-field="true">
                <option value="draft" <?php echo ($product['status'] == 'draft') ? 'selected' : ''; ?>>Draft</option>
                <option value="pending" <?php echo ($product['status'] == 'pending') ? 'selected' : ''; ?>>Pending Review</option>
                <option value="published" <?php echo ($product['status'] == 'published') ? 'selected' : ''; ?>>Published</option>
              </select>
              <small class="form-text">Product publication status</small>
            </div>
            <div class="form-group">
              <label>Category</label>
              <select name="woo_category" data-woo-field="true">
                <option value="">Select Category</option>
                <?php foreach ($categories as $category): ?>
                  <option value="<?php echo htmlspecialchars($category['id']); ?>" <?php echo ($category['id'] == $product['category_id']) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($category['name']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <small class="form-text">Product category</small>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Brand</label>
              <input type="text" name="woo_brand" value="<?php echo htmlspecialchars($product['brand'] ?? ''); ?>" maxlength="100" placeholder="Enter brand name (e.g., Nike, Apple)" data-woo-field="true">
              <small class="form-text">Product brand (optional, will be synced to WooCommerce)</small>
            </div>
          </div>

          <div class="form-group">
            <label>Short Description</label>
            <textarea name="woo_short_description" rows="3" maxlength="1000" placeholder="Brief description for product listings" data-woo-field="true"><?php echo htmlspecialchars($product['short_description'] ?? ''); ?></textarea>
            <small class="form-text">Appears in product listings (max 1000 characters)</small>
          </div>

          <div class="form-group">
            <label>Full Description</label>
            <textarea name="woo_description" rows="6" maxlength="5000" placeholder="Detailed product description" data-woo-field="true"><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
            <small class="form-text">Full product description (max 5000 characters)</small>
          </div>

          <div class="form-group">
            <label>Main Product Image</label>
            <div class="main-image-upload-area">
              <?php if ($product['image']): ?>
                <div id="main-image-preview" class="main-image-preview">
                  <div class="main-image-item">
                    <img src="<?php echo $baseUrl . '/' . htmlspecialchars($product['image']); ?>" alt="Current product image">
                    <input type="hidden" name="existing_main_image" value="<?php echo htmlspecialchars($product['image']); ?>">
                    <button type="button" class="main-image-remove" onclick="removeMainImage(this)">
                      <i class="fas fa-times"></i>
                    </button>
                  </div>
                </div>
              <?php endif; ?>
              <small class="form-text">Main product image. Supported: JPG, PNG, GIF, WebP. Max 5MB.</small>
              <div class="main-image-upload-button">
                <input type="file" id="main_image_input" name="woo_image" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" data-woo-field="true" style="display: none;">
                <button type="button" class="btn btn-primary" onclick="document.getElementById('main_image_input').click()">
                  <i class="fas fa-image"></i> Choose Main Image
                </button>
              </div>

            </div>
          </div>

          <div class="form-group">
            <label>Product Gallery <span class="optional-label">(Optional)</span></label>
            <div class="gallery-upload-area">
              <?php if (!empty($product['gallery_images'])): ?>
                <div class="gallery-preview" id="gallery-preview">
                  <div class="gallery-grid" id="gallery-grid">
                    <?php
                    $galleryImages = is_string($product['gallery_images']) ? json_decode($product['gallery_images'], true) : $product['gallery_images'];
                    if (is_array($galleryImages)):
                      foreach ($galleryImages as $index => $galleryImage): ?>
                        <div class="gallery-item" data-index="<?php echo $index; ?>">
                          <img src="<?php echo $baseUrl . '/' . htmlspecialchars($galleryImage); ?>" alt="Gallery image">
                          <button type="button" class="gallery-item-remove" onclick="removeExistingGalleryImage(this)">
                            <i class="fas fa-times"></i>
                          </button>
                          <input type="hidden" name="existing_gallery[]" value="<?php echo htmlspecialchars($galleryImage); ?>">
                        </div>
                    <?php endforeach;
                    endif; ?>
                  </div>
                </div>
              <?php else: ?>
                <div class="gallery-preview" id="gallery-preview" style="display: none;">
                  <div class="gallery-grid" id="gallery-grid"></div>
                </div>
              <?php endif; ?>
              <div class="gallery-upload-button">
                <input type="file" name="woo_gallery[]" id="woo_gallery" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" multiple data-woo-field="true" style="display: none;">
                <small class="form-text">Add multiple images for the product gallery. Click on image to remove. Max 5MB per image.</small>
                <div class="gallery-image-upload-button">
                  <button type="button" class="btn btn-primary" onclick="document.getElementById('woo_gallery').click()">
                    <i class="fas fa-images"></i> Add Gallery Images
                  </button>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>

      <!-- Pricing Tab -->
      <div id="woo-pricing" class="tab-pane">
        <div class="settings-group">
          <h3><i class="fas fa-dollar-sign"></i> Pricing</h3>
          <p class="help-text">Set product prices and sale schedules</p>

          <div class="form-row">
            <div class="form-group">
              <label>Regular Price * <span class="currency-indicator">(<?php echo $currencySymbol; ?>)</span></label>
              <input type="number" step="0.01" name="woo_regular_price" value="<?php echo htmlspecialchars($product['price']); ?>" required min="0" max="99999" placeholder="0.00" data-woo-field="true">
              <small class="form-text"><i class="fas fa-info-circle"></i> Must be greater than 0, maximum 99,999</small>
            </div>
            <div class="form-group">
              <label>Sale Price <span class="currency-indicator">(<?php echo $currencySymbol; ?>)</span></label>
              <input type="number" step="0.01" name="woo_sale_price" value="<?php echo htmlspecialchars($product['sale_price'] ?? ''); ?>" min="0" max="99999" placeholder="0.00" data-woo-field="true">
              <small class="form-text">Optional discounted price</small>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Sale Start Date</label>
              <input type="date" name="woo_date_on_sale_from" value="<?php echo isset($product['sale_date_from']) ? date('Y-m-d', strtotime($product['sale_date_from'])) : ''; ?>" data-woo-field="true">
              <small class="form-text">When sale pricing begins</small>
            </div>
            <div class="form-group">
              <label>Sale End Date</label>
              <input type="date" name="woo_date_on_sale_to" value="<?php echo isset($product['sale_date_to']) ? date('Y-m-d', strtotime($product['sale_date_to'])) : ''; ?>" data-woo-field="true">
              <small class="form-text">When sale pricing ends</small>
            </div>
          </div>
        </div>

        <div class="settings-group">
          <h3><i class="fas fa-receipt"></i> Tax Settings</h3>
          <p class="help-text">Configure tax options for this product</p>

          <div class="form-row">
            <div class="form-group">
              <label>Tax Status</label>
              <select name="woo_tax_status" data-woo-field="true">
                <option value="taxable" <?php echo ($product['tax_status'] ?? 'taxable') === 'taxable' ? 'selected' : ''; ?>>Taxable</option>
                <option value="shipping" <?php echo ($product['tax_status'] ?? '') === 'shipping' ? 'selected' : ''; ?>>Shipping only</option>
                <option value="none" <?php echo ($product['tax_status'] ?? '') === 'none' ? 'selected' : ''; ?>>None</option>
              </select>
              <small class="form-text">Product tax status</small>
            </div>
            <div class="form-group">
              <label>Tax Class</label>
              <select name="woo_tax_class" data-woo-field="true">
                <option value="" <?php echo empty($product['tax_class']) ? 'selected' : ''; ?>>Standard</option>
                <option value="reduced-rate" <?php echo ($product['tax_class'] ?? '') === 'reduced-rate' ? 'selected' : ''; ?>>Reduced rate</option>
                <option value="zero-rate" <?php echo ($product['tax_class'] ?? '') === 'zero-rate' ? 'selected' : ''; ?>>Zero rate</option>
              </select>
              <small class="form-text">Product tax class</small>
            </div>
          </div>
        </div>
      </div>

      <!-- Inventory Tab -->
      <div id="woo-inventory" class="tab-pane">
        <div class="settings-group">
          <h3><i class="fas fa-warehouse"></i> Stock Management</h3>
          <p class="help-text">Manage inventory and stock levels</p>

          <div class="form-row">
            <div class="form-group">
              <label>SKU *</label>
              <input type="text" name="woo_sku" value="<?php echo htmlspecialchars($product['sku']); ?>" required maxlength="100" minlength="2" placeholder="Enter SKU (e.g., PROD-WOO-001)" data-woo-field="true">
              <small class="form-text">Unique product identifier for WooCommerce (2-100 characters)</small>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Stock Quantity *</label>
              <input type="number" name="woo_stock_quantity" value="<?php echo htmlspecialchars($product['stock']); ?>" required min="0" max="999999999" placeholder="0" data-woo-field="true">
              <small class="form-text">Current stock quantity in WooCommerce</small>
            </div>
            <div class="form-group">
              <label>Stock Status</label>
              <select name="woo_stock_status" data-woo-field="true">
                <option value="instock" <?php echo ($product['stock_status'] ?? 'instock') === 'instock' ? 'selected' : ''; ?>>In Stock</option>
                <option value="outofstock" <?php echo ($product['stock_status'] ?? '') === 'outofstock' ? 'selected' : ''; ?>>Out of Stock</option>
                <option value="onbackorder" <?php echo ($product['stock_status'] ?? '') === 'onbackorder' ? 'selected' : ''; ?>>On Backorder</option>
              </select>
              <small class="form-text">Stock availability status</small>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Low Stock Threshold</label>
              <input type="number" name="woo_low_stock_amount" value="<?php echo htmlspecialchars($product['low_stock_amount'] ?? ''); ?>" min="0" max="999999" placeholder="Leave empty for default" data-woo-field="true">
              <small class="form-text">Alert when stock falls below this number (overrides global setting)</small>
            </div>
            <div class="form-group">
              <label>Supplier</label>
              <select name="woo_supplier" data-woo-field="true">
                <option value="">Select Supplier</option>
                <?php foreach ($suppliers as $supplier): ?>
                  <option value="<?php echo htmlspecialchars($supplier['id']); ?>" <?php echo ($supplier['id'] == $product['supplier_id']) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($supplier['name']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <small class="form-text">Product supplier (optional)</small>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>
                <input type="checkbox" name="woo_enable_low_stock_alert" value="1" <?php echo (!empty($product['enable_low_stock_alert'])) ? 'checked' : ''; ?> data-woo-field="true">
                Enable Low Stock Email Alert
              </label>
              <small class="form-text">Send email when this product reaches low stock threshold</small>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>
                <input type="checkbox" name="woo_sold_individually" value="1" <?php echo (!empty($product['sold_individually'])) ? 'checked' : ''; ?> data-woo-field="true">
                Sold Individually
              </label>
              <small class="form-text">Limit purchases to 1 item per order</small>
            </div>
            <div class="form-group"></div>
          </div>

          <div class="form-group">
            <label>Backorders</label>
            <select name="woo_backorders" data-woo-field="true">
              <option value="no" <?php echo ($product['backorders'] ?? 'no') === 'no' ? 'selected' : ''; ?>>Do not allow</option>
              <option value="notify" <?php echo ($product['backorders'] ?? '') === 'notify' ? 'selected' : ''; ?>>Allow, but notify customer</option>
              <option value="yes" <?php echo ($product['backorders'] ?? '') === 'yes' ? 'selected' : ''; ?>>Allow</option>
            </select>
            <small class="form-text">Allow backorders when out of stock</small>
          </div>
        </div>
      </div>

      <!-- Shipping Tab -->
      <div id="woo-shipping" class="tab-pane">
        <div class="settings-group">
          <h3><i class="fas fa-shipping-fast"></i> Shipping Details</h3>
          <p class="help-text">Configure shipping information and weight</p>

          <div class="form-row">
            <div class="form-group">
              <label>Weight (kg)</label>
              <input type="number" step="0.001" name="woo_weight" value="<?php echo htmlspecialchars($product['weight'] ?? ''); ?>" min="0" max="999999.999" placeholder="0.000" data-woo-field="true">
              <small class="form-text">Product weight in kilograms</small>
            </div>
            <div class="form-group">
              <label>Shipping Class</label>
              <select name="woo_shipping_class" data-woo-field="true">
                <option value="" <?php echo empty($product['shipping_class']) ? 'selected' : ''; ?>>No shipping class</option>
                <?php if (!empty($shippingClasses)): ?>
                  <?php foreach ($shippingClasses as $class): ?>
                    <option value="<?php echo htmlspecialchars($class['slug']); ?>" <?php echo ($product['shipping_class'] ?? '') === $class['slug'] ? 'selected' : ''; ?>>
                      <?php echo htmlspecialchars($class['name']); ?>
                    </option>
                  <?php endforeach; ?>
                <?php endif; ?>
              </select>
              <small class="form-text">Shipping class for rate calculation</small>
            </div>
          </div>
        </div>

        <div class="settings-group">
          <h3><i class="fas fa-ruler-combined"></i> Dimensions</h3>
          <p class="help-text">Product measurements for shipping calculations</p>

          <div class="form-row">
            <div class="form-group">
              <label>Length (cm)</label>
              <input type="number" step="0.01" name="woo_length" value="<?php echo htmlspecialchars($product['length'] ?? ''); ?>" min="0" max="999999.99" placeholder="0.00" data-woo-field="true">
              <small class="form-text">Product length in centimeters</small>
            </div>
            <div class="form-group">
              <label>Width (cm)</label>
              <input type="number" step="0.01" name="woo_width" value="<?php echo htmlspecialchars($product['width'] ?? ''); ?>" min="0" max="999999.99" placeholder="0.00" data-woo-field="true">
              <small class="form-text">Product width in centimeters</small>
            </div>
            <div class="form-group">
              <label>Height (cm)</label>
              <input type="number" step="0.01" name="woo_height" value="<?php echo htmlspecialchars($product['height'] ?? ''); ?>" min="0" max="999999.99" placeholder="0.00" data-woo-field="true">
              <small class="form-text">Product height in centimeters</small>
            </div>
          </div>
        </div>
      </div>

      <!-- Advanced Tab -->
      <div id="woo-advanced" class="tab-pane">
        <div class="settings-group">
          <h3><i class="fas fa-cogs"></i> Product Settings</h3>
          <p class="help-text">Advanced product configuration options</p>

          <div class="form-row">
            <div class="form-group">
              <label>Product Type</label>
              <select name="woo_type" data-woo-field="true">
                <option value="simple" <?php echo ($product['product_type'] ?? 'simple') === 'simple' ? 'selected' : ''; ?>>Simple Product</option>
                <option value="variable" <?php echo ($product['product_type'] ?? '') === 'variable' ? 'selected' : ''; ?>>Variable Product</option>
              </select>
              <small class="form-text">Type of WooCommerce product</small>
            </div>
          </div>

          <div class="form-group">
            <label>Purchase Note</label>
            <textarea name="woo_purchase_note" rows="3" maxlength="1000" placeholder="Note sent to customer after purchase" data-woo-field="true"><?php echo htmlspecialchars($product['purchase_note'] ?? ''); ?></textarea>
            <small class="form-text">Custom note for customers (max 1000 characters)</small>
          </div>

          <div class="form-group">
            <label>Product Tags</label>
            <input type="text" name="woo_tags" value="<?php echo htmlspecialchars($product['tags'] ?? ''); ?>" maxlength="500" placeholder="Enter tags separated by commas" data-woo-field="true">
            <small class="form-text">Example: leather, shoes, oxford</small>
          </div>
        </div>

        <div class="settings-group">
          <h3><i class="fas fa-toggle-on"></i> Product Options</h3>
          <p class="help-text">Additional product features and capabilities</p>

          <div class="form-row">
            <div class="form-group">
              <label>
                <input type="checkbox" name="woo_featured" value="1" <?php echo (!empty($product['featured'])) ? 'checked' : ''; ?> data-woo-field="true">
                Featured Product
              </label>
              <small class="form-text">Mark as featured in WooCommerce</small>
            </div>
            <div class="form-group">
              <label>
                <input type="checkbox" name="woo_reviews_allowed" value="1" <?php echo ($product['reviews_allowed'] ?? 1) ? 'checked' : ''; ?> data-woo-field="true">
                Enable Reviews
              </label>
              <small class="form-text">Allow customer reviews</small>
            </div>
          </div>


        </div>
      </div>

    <?php else: ?>
      <!-- ========================================
           REGULAR MODE (Database Only)
           No WooCommerce - stores only in local DB
           ======================================== -->
      <div class="mode-indicator regular-mode">
        <i class="fas fa-database"></i>
        <span><strong>Regular Mode:</strong> This product is stored in your local database only. <a href="/inventory/public/settings">Enable WooCommerce</a> for e-commerce features.</span>
      </div>

      <div class="tabs-nav">
        <button type="button" class="tab-btn active" onclick="switchTab('reg-general', this)">
          <i class="fas fa-info-circle"></i> General
        </button>
        <button type="button" class="tab-btn" onclick="switchTab('reg-inventory', this)">
          <i class="fas fa-warehouse"></i> Inventory & Pricing
        </button>
        <button type="button" class="tab-btn" onclick="switchTab('reg-details', this)">
          <i class="fas fa-list-alt"></i> Additional Details
        </button>
      </div>

      <!-- General Tab -->
      <div id="reg-general" class="tab-pane active">
        <div class="settings-group">
          <h3><i class="fas fa-tag"></i> Basic Information</h3>
          <p class="help-text">Essential product details and identification</p>

          <div class="form-row">
            <div class="form-group">
              <label>Product Name *</label>
              <input type="text" name="reg_name" value="<?php echo htmlspecialchars($product['name']); ?>" required maxlength="200" minlength="2" placeholder="Enter product name" data-regular-field="true">
              <small class="form-text">Product name (2-200 characters, required)</small>
            </div>
            <div class="form-group">
              <label>Status *</label>
              <select name="reg_status" required data-regular-field="true">
                <option value="active" <?php echo ($product['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                <option value="inactive" <?php echo ($product['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
              </select>
              <small class="form-text">Product status</small>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Category *</label>
              <select name="reg_category" required data-regular-field="true">
                <option value="">Select Category</option>
                <?php foreach ($categories as $category): ?>
                  <option value="<?php echo htmlspecialchars($category['id']); ?>" <?php echo ($category['id'] == $product['category_id']) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($category['name']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <small class="form-text">Product category (required)</small>
            </div>
            <div class="form-group">
              <label>Supplier</label>
              <select name="reg_supplier" data-regular-field="true">
                <option value="">Select Supplier</option>
                <?php foreach ($suppliers as $supplier): ?>
                  <option value="<?php echo htmlspecialchars($supplier['id']); ?>" <?php echo ($supplier['id'] == $product['supplier_id']) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($supplier['name']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <small class="form-text">Product supplier (optional)</small>
            </div>
          </div>

          <div class="form-group">
            <label>Brand</label>
            <input type="text" name="reg_brand" value="<?php echo htmlspecialchars($product['brand'] ?? ''); ?>" maxlength="100" placeholder="Enter brand name (optional)" data-regular-field="true">
            <small class="form-text">Product brand (optional, max 100 characters)</small>
          </div>

          <div class="form-group">
            <label>Product Image</label>
            <?php if ($product['image']): ?>
              <div class="current-image" style="margin-bottom: 1rem;">
                <img src="<?php echo $baseUrl . '/' . htmlspecialchars($product['image']); ?>" alt="Current product image" style="max-width: 200px; height: auto; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                <div class="image-delete-option" style="margin-top: 0.5rem;">
                  <label class="checkbox-wrapper">
                    <input type="checkbox" name="remove_image" value="1">
                    <span class="checkbox-label">Remove current image</span>
                  </label>
                </div>
              </div>
            <?php endif; ?>
            <input type="file" name="reg_image" accept="image/jpeg,image/jpg,image/png,image/gif" data-regular-field="true">
            <small class="form-text">Supported: JPG, PNG, GIF. Max 5MB.</small>
          </div>
        </div>
      </div>

      <!-- Inventory & Pricing Tab -->
      <div id="reg-inventory" class="tab-pane">
        <div class="settings-group">
          <h3><i class="fas fa-barcode"></i> SKU & Stock</h3>
          <p class="help-text">Product identification and inventory levels</p>

          <div class="form-row">
            <div class="form-group">
              <label>SKU *</label>
              <input type="text" name="reg_sku" value="<?php echo htmlspecialchars($product['sku']); ?>" required maxlength="50" minlength="2" placeholder="Enter SKU (e.g., PROD-001)" data-regular-field="true">
              <small class="form-text">Unique product identifier (2-50 characters, required)</small>
            </div>
            <div class="form-group">
              <label>Stock Quantity *</label>
              <input type="number" name="reg_stock" value="<?php echo htmlspecialchars($product['stock']); ?>" required min="0" max="999999" placeholder="0" data-regular-field="true">
              <small class="form-text">Current stock quantity (required)</small>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Low Stock Threshold</label>
              <input type="number" name="reg_low_stock_amount" value="<?php echo htmlspecialchars($product['low_stock_amount'] ?? ''); ?>" min="0" max="999999" placeholder="Leave empty for default" data-regular-field="true">
              <small class="form-text">Alert when stock falls below this number (overrides global setting)</small>
            </div>
            <div class="form-group">
              <label>
                <input type="checkbox" name="reg_enable_low_stock_alert" value="1" <?php echo (!empty($product['enable_low_stock_alert'])) ? 'checked' : ''; ?> data-regular-field="true">
                Enable Low Stock Email Alert
              </label>
              <small class="form-text">Send email when this product reaches low stock threshold</small>
            </div>
          </div>
        </div>

        <div class="settings-group">
          <h3><i class="fas fa-dollar-sign"></i> Pricing</h3>
          <p class="help-text">Set product price</p>

          <div class="form-group">
            <label>Regular Price * <span class="currency-indicator">(<?php echo $currencySymbol; ?>)</span></label>
            <input type="number" step="0.01" name="reg_price" value="<?php echo htmlspecialchars($product['price']); ?>" required min="0.01" max="999999.99" placeholder="0.00" data-regular-field="true">
            <small class="form-text">Product price (minimum <?php echo $currencySymbol; ?>0.01, required)</small>
          </div>
        </div>
      </div>

      <!-- Additional Details Tab -->
      <div id="reg-details" class="tab-pane">
        <div class="settings-group">
          <h3><i class="fas fa-align-left"></i> Descriptions</h3>
          <p class="help-text">Add product descriptions and additional information</p>

          <div class="form-group">
            <label>Short Description</label>
            <textarea name="reg_short_description" rows="3" maxlength="500" placeholder="Brief product description (optional)" data-regular-field="true"><?php echo htmlspecialchars($product['short_description'] ?? ''); ?></textarea>
            <small class="form-text">Short description for listings (max 500 characters)</small>
          </div>

          <div class="form-group">
            <label>Full Description</label>
            <textarea name="reg_description" rows="6" maxlength="2000" placeholder="Detailed product description (optional)" data-regular-field="true"><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
            <small class="form-text">Full product description (max 2000 characters)</small>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <div class="form-actions">
      <button type="button" class="btn btn-secondary" onclick="window.location.href='/inventory/public/products'">
        <i class="fas fa-times"></i> Cancel
      </button>
      <button type="submit" class="btn btn-primary">
        <i class="fas fa-save"></i> Update Product
      </button>
      <button type="button" class="btn btn-danger" onclick="deleteProduct(<?php echo $product['id']; ?>)" style="margin-left: auto;">
        <i class="fas fa-trash"></i> Delete
      </button>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../../Helpers/SweetAlert.php'; ?>
<script>
  // Pass existing product data to JavaScript for variable products
  <?php if (!empty($productAttributes)): ?>
    window.productAttributes = <?php echo json_encode($productAttributes); ?>;
  <?php endif; ?>

  <?php if (!empty($productVariations)): ?>
    window.productVariations = <?php echo json_encode($productVariations); ?>;
  <?php endif; ?>

  <?php if (!empty($shippingClasses)): ?>
    window.shippingClasses = <?php echo json_encode($shippingClasses); ?>;
  <?php endif; ?>

  <?php if (!empty($suppliers)): ?>
    window.suppliers = <?php echo json_encode($suppliers); ?>;
  <?php endif; ?>
</script>
<script src="<?php echo $baseUrl; ?>/js/form-validation-helpers.js"></script>
<script src="<?php echo $baseUrl; ?>/js/delete-handler.js"></script>
<script>
  <?php echo SweetAlert::render(); ?>

  function switchTab(tabId, btn) {
    const nav = btn.closest('.tabs-nav');
    nav.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');

    const form = nav.closest('form');
    form.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));

    const pane = document.getElementById(tabId);
    if (pane) {
      pane.classList.add('active');
    }
  }

  function deleteProduct(productId) {
    handleDelete({
      itemId: productId,
      itemType: 'Product',
      deleteUrl: `/inventory/public/products/delete/${productId}`,
      redirectUrl: '/inventory/public/products',
      customErrorMessage: 'Cannot delete this product',
      isWooCommerceProduct: <?php echo !empty($hasWooCommerce) ? 'true' : 'false'; ?>
    });
  }

  function handleFormSubmit(e) {
    e.preventDefault();
    clearAllErrors();

    const form = e.target;
    const formData = new FormData(form);
    const productId = formData.get('product_id');

    <?php if (!empty($hasWooCommerce)): ?>
      // WooCommerce Mode Validation
      const wooName = formData.get('woo_name')?.trim();
      const wooSku = formData.get('woo_sku')?.trim();
      const wooRegularPrice = formData.get('woo_regular_price');
      const wooStockQty = formData.get('woo_stock_quantity');
      const wooSalePrice = formData.get('woo_sale_price');
      const wooProductType = formData.get('woo_type');

      // Validate product name
      if (!wooName || wooName.length < 2) {
        showValidationError('Product name is required (minimum 2 characters)', 'woo_name');
        return false;
      }
      if (wooName.length > 200) {
        showValidationError('Product name must not exceed 200 characters', 'woo_name');
        return false;
      }

      // Validate SKU
      if (!wooSku || wooSku.length < 2) {
        showValidationError('SKU is required (minimum 2 characters)', 'woo_sku');
        return false;
      }
      if (wooSku.length > 100) {
        showValidationError('SKU must not exceed 100 characters', 'woo_sku');
        return false;
      }

      // Validate regular price only for simple products (not for variable products)
      if (wooProductType !== 'variable') {
        if (!wooRegularPrice || parseFloat(wooRegularPrice) <= 0) {
          showValidationError('Regular price is required and must be greater than 0', 'woo_regular_price');
          return false;
        }
        if (parseFloat(wooRegularPrice) > 99999) {
          showValidationError('Regular price must not exceed 99,999', 'woo_regular_price');
          return false;
        }
      }

      // Validate sale price if provided
      if (wooSalePrice && parseFloat(wooSalePrice) > 0) {
        if (parseFloat(wooSalePrice) >= parseFloat(wooRegularPrice)) {
          showValidationError('Sale price must be less than regular price', 'woo_sale_price');
          return false;
        }
      }

      // Validate sale dates
      const saleDateFrom = formData.get('woo_date_on_sale_from');
      const saleDateTo = formData.get('woo_date_on_sale_to');

      if (saleDateFrom && saleDateTo) {
        const startDate = new Date(saleDateFrom);
        const endDate = new Date(saleDateTo);

        if (endDate < startDate) {
          showValidationError('Sale end date cannot be before start date', 'woo_date_on_sale_to');
          return false;
        }
      }

      // Validate stock quantity
      if (!wooStockQty || parseFloat(wooStockQty) < 0) {
        showValidationError('Stock quantity is required and must be 0 or greater', 'woo_stock_quantity');
        return false;
      }

    <?php else: ?>
      // Regular Mode Validation
      const regName = formData.get('reg_name')?.trim();
      const regSku = formData.get('reg_sku')?.trim();
      const regCategory = formData.get('reg_category');
      const regSupplier = formData.get('reg_supplier');
      const regPrice = formData.get('reg_price');
      const regStock = formData.get('reg_stock');

      // Validate product name
      if (!regName || regName.length < 2) {
        showValidationError('Product name is required (minimum 2 characters)', 'reg_name');
        return false;
      }
      if (regName.length > 200) {
        showValidationError('Product name must not exceed 200 characters)', 'reg_name');
        return false;
      }

      // Validate SKU
      if (!regSku || regSku.length < 2) {
        showValidationError('SKU is required (minimum 2 characters)', 'reg_sku');
        return false;
      }
      if (regSku.length > 50) {
        showValidationError('SKU must not exceed 50 characters', 'reg_sku');
        return false;
      }

      // Validate category
      if (!regCategory) {
        showValidationError('Please select a category', 'reg_category');
        return false;
      }

      // Validate price
      if (!regPrice || parseFloat(regPrice) < 0.01) {
        showValidationError('Price is required and must be at least 0.01', 'reg_price');
        return false;
      }
      if (parseFloat(regPrice) > 999999.99) {
        showValidationError('Price must not exceed 999,999.99', 'reg_price');
        return false;
      }

      // Validate stock
      if (regStock === null || regStock === '' || parseFloat(regStock) < 0) {
        showValidationError('Stock quantity is required and must be 0 or greater', 'reg_stock');
        return false;
      }
    <?php endif; ?>

    // If all validations pass, show simple loading and submit the form
    // Clear any suppress flags to ensure success message shows
    sessionStorage.removeItem('suppressNextAlert');

    Swal.fire({
      title: 'Updating Product...',
      html: '<div style="padding: 20px;"><i class="fas fa-spinner fa-spin fa-3x"></i></div>',
      showConfirmButton: false,
      allowOutsideClick: false,
      allowEscapeKey: false
    });

    // Submit the form
    form.submit();
    return false;
  }

  // Handle URL parameters for auto-opening tabs
  document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    const tab = urlParams.get('tab');
    const variationId = urlParams.get('variation_id');

    // Handle product type change to show/hide pricing tab
    const productTypeSelect = document.querySelector('select[name="woo_type"]');
    const pricingTabBtn = Array.from(document.querySelectorAll('.tab-btn')).find(btn =>
      btn.textContent.trim().includes('Pricing'));
    const pricingTab = document.getElementById('woo-pricing');
    const regularPriceInput = document.querySelector('input[name="woo_regular_price"]');

    function handleProductTypeChange(productType) {
      if (productType === 'variable') {
        // Hide pricing tab for variable products
        if (pricingTabBtn) {
          pricingTabBtn.style.display = 'none';
        }
        // If pricing tab is active, switch to general tab
        if (pricingTab && pricingTab.classList.contains('active')) {
          const generalTabBtn = document.querySelector('[onclick*="woo-general"]');
          if (generalTabBtn) {
            generalTabBtn.click();
          }
        }
        // Remove required attribute and set default value for pricing fields
        if (regularPriceInput) {
          regularPriceInput.removeAttribute('required');
          if (!regularPriceInput.value || regularPriceInput.value === '0') {
            regularPriceInput.value = '0';
          }
        }
      } else {
        // Show pricing tab for simple products
        if (pricingTabBtn) {
          pricingTabBtn.style.display = '';
        }
        // Restore required attribute for pricing fields
        if (regularPriceInput) {
          regularPriceInput.setAttribute('required', 'required');
        }
      }
    }

    // Listen for product type changes
    if (productTypeSelect) {
      // Check initial state
      handleProductTypeChange(productTypeSelect.value);

      // Add change listener
      productTypeSelect.addEventListener('change', function() {
        handleProductTypeChange(this.value);
      });
    }

    if (tab === 'variations') {
      // Wait for variable product manager to initialize
      setTimeout(function() {
        // Find the variations tab button (it has "Variations" text and tab-btn class)
        const variationsTabBtn = document.querySelector('.tab-btn[onclick*="variations-tab"]') ||
          Array.from(document.querySelectorAll('.tab-btn')).find(btn =>
            btn.textContent.trim().includes('Variations'));

        if (variationsTabBtn) {
          console.log('Found variations tab button, clicking it');
          variationsTabBtn.click();

          // If a specific variation ID is provided, scroll to and highlight it
          if (variationId) {
            setTimeout(function() {
              // Try both data-db-variation-id and data-variation-id
              let variationRow = document.querySelector(`[data-db-variation-id="${variationId}"]`);
              if (!variationRow) {
                variationRow = document.querySelector(`[data-variation-id="${variationId}"]`);
              }

              if (variationRow) {
                variationRow.scrollIntoView({
                  behavior: 'smooth',
                  block: 'center'
                });
                variationRow.style.backgroundColor = '#fff3cd';
                variationRow.style.border = '2px solid #ffc107';
                setTimeout(() => {
                  variationRow.style.transition = 'all 2s ease';
                  variationRow.style.backgroundColor = '';
                  variationRow.style.border = '1px solid #e2e8f0';
                }, 1500);
              } else {
                console.log('Variation row not found for ID:', variationId);
              }
            }, 800);
          }
        } else {
          console.log('Variations tab button not found');
        }
      }, 1000);
    }
  });
</script>
<script src="<?php echo $baseUrl; ?>/js/main-image-manager.js?v=<?php echo time(); ?>"></script>
<script src="<?php echo $baseUrl; ?>/js/gallery-manager.js"></script>
<script src="<?php echo $baseUrl; ?>/js/variable-product-manager.js"></script>
<?php include __DIR__ . '/../layouts/footer.php'; ?>