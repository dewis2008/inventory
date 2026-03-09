<?php include __DIR__ . '/../layouts/header.php'; ?>

<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/products.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/form-modern.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/validation.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/variable-products.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/details-modal.css">
<link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/ai-description.css">

<div class="main">
  <div class="header">
    <div class="header-title">
      <h1><i class="fas fa-box"></i> Edit Product</h1>
      <p>Update product information</p>
    </div>
  </div>

  <form method="POST" action="/inventory/public/products/edit/<?php echo $product['id']; ?>" enctype="multipart/form-data" onsubmit="return handleFormSubmit(event)" novalidate>
    <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product['id']); ?>">

    <?php if (isset($_SESSION['form_error'])): ?>
      <div class="alert alert-error" style="margin-bottom: 1.5rem; padding: 1rem; background: #fee2e2; border: 1px solid #ef4444; border-radius: 8px; color: #991b1b;">
        <strong>Error:</strong> <?= htmlspecialchars($_SESSION['form_error']) ?>
      </div>
      <?php unset($_SESSION['form_error']); ?>
    <?php endif; ?>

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
              <div style="display: flex; gap: 8px; align-items: flex-start;">
                <div style="flex: 1;">
                  <select id="woo_brand_select" name="woo_brand" data-woo-field="true" style="width: 100%;">
                    <option value="">No brand</option>
                    <?php if (!empty($brands)): ?>
                      <?php foreach ($brands as $brand): ?>
                        <option value="<?php echo htmlspecialchars($brand); ?>" <?php echo ($product['brand'] ?? '') === $brand ? 'selected' : ''; ?>>
                          <?php echo htmlspecialchars($brand); ?>
                        </option>
                      <?php endforeach; ?>
                    <?php endif; ?>
                    <option value="__add_new__">+ Add New Brand</option>
                  </select>
                </div>
              </div>
              <small class="form-text">
                Product brand (optional)<?php if (!empty($brands)): ?> (<?php echo count($brands); ?> configured)<?php endif; ?>
                <a href="javascript:void(0)" onclick="refreshBrands()" style="margin-left: 10px; color: #1976d2;">
                  <i class="fas fa-sync-alt"></i> Refresh from WooCommerce
                </a>
              </small>
            </div>
          </div>

          <div class="form-group">
            <div class="ai-generate-row">
              <div class="ai-generate-row__left">
                <span class="ai-generate-row__badge"><i class="fas fa-magic"></i></span>
                <div>
                  <span class="ai-generate-row__title">Generate with AI</span>
                  <span class="ai-generate-row__sub">Regenerate descriptions from current product details</span>
                </div>
              </div>
              <button type="button" id="woo-ai-generate-btn" class="btn-ai-generate" onclick="generateAiDescription('woo')">
                <i class="fas fa-magic"></i> Generate
              </button>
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
              <label class="checkbox-wrapper">
                <input type="checkbox" name="woo_enable_low_stock_alert" value="1" <?php echo (!empty($product['enable_low_stock_alert'])) ? 'checked' : ''; ?> data-woo-field="true">
                <span class="checkbox-label">Enable Low Stock Email Alert</span>
              </label>
              <small class="form-text">Send email when this product reaches low stock threshold</small>
            </div>
            <div class="form-group">
              <label class="checkbox-wrapper">
                <input type="checkbox" name="woo_sold_individually" value="1" <?php echo (!empty($product['sold_individually'])) ? 'checked' : ''; ?> data-woo-field="true">
                <span class="checkbox-label">Sold Individually</span>
              </label>
              <small class="form-text">Limit purchases to 1 item per order</small>
            </div>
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
          <h3><i class="fas fa-shipping-fast"></i> Shipping Configuration</h3>
          <p class="help-text">Configure shipping details, dimensions, and methods</p>

          <div class="form-row">
            <div class="form-group">
              <label>Weight (kg)</label>
              <input type="number" step="0.001" name="woo_weight" value="<?php echo htmlspecialchars($product['weight'] ?? ''); ?>" min="0" max="999999.999" placeholder="0.000" data-woo-field="true">
              <small class="form-text">Product weight in kilograms</small>
            </div>
            <div class="form-group">
              <label>Shipping Class</label>
              <div style="display: flex; gap: 8px; align-items: flex-start;">
                <div style="flex: 1;">
                  <select id="woo_shipping_class" name="woo_shipping_class" data-woo-field="true" style="width: 100%;">
                    <option value="" <?php echo empty($product['shipping_class']) ? 'selected' : ''; ?>>No shipping class</option>
                    <?php if (!empty($shippingClasses)): ?>
                      <?php foreach ($shippingClasses as $class): ?>
                        <option value="<?php echo htmlspecialchars($class['slug']); ?>" <?php echo ($product['shipping_class'] ?? '') === $class['slug'] ? 'selected' : ''; ?>>
                          <?php echo htmlspecialchars($class['name']); ?>
                        </option>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </select>
                </div>
              </div>
              <small class="form-text">
                Shipping class for rate calculation<?php if (!empty($shippingClasses)): ?> (<?php echo count($shippingClasses); ?> configured)<?php endif; ?>
                <a href="javascript:void(0)" onclick="refreshShippingData()" style="margin-left: 10px; color: #1976d2;">
                  <i class="fas fa-sync-alt"></i> Refresh from WooCommerce
                </a>
              </small>
            </div>
          </div>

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

          <div class="form-row">
            <?php if (!empty($shippingMethods)): ?>
              <div class="form-group">
                <label>Shipping Methods</label>
                <div style="display: flex; gap: 8px; align-items: flex-start;">
                  <div style="flex: 1;">
                    <select id="shippingMethodsSelect" class="form-control" onchange="showShippingMethodDetails(this.value)" style="width: 100%;">
                      <option value="">Select to view method details...</option>
                      <?php foreach ($shippingMethods as $idx => $method): ?>
                        <option value="<?php echo $idx; ?>"
                          data-zone="<?php echo htmlspecialchars($method['zone_name'] ?? 'Unknown Zone'); ?>"
                          data-title="<?php echo htmlspecialchars($method['title'] ?? $method['method_title'] ?? 'Untitled Method'); ?>"
                          data-method-id="<?php echo htmlspecialchars($method['method_id'] ?? ''); ?>"
                          data-instance-id="<?php echo htmlspecialchars($method['instance_id'] ?? ''); ?>"
                          data-enabled="<?php echo isset($method['enabled']) ? ($method['enabled'] ? '1' : '0') : '1'; ?>">
                          <?php echo htmlspecialchars($method['zone_name'] ?? 'Unknown Zone'); ?> -
                          <?php echo htmlspecialchars($method['title'] ?? $method['method_title'] ?? 'Untitled Method'); ?>
                          <?php if (isset($method['enabled']) && !$method['enabled']): ?> (Disabled)<?php endif; ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
                <small class="form-text">
                  Available shipping methods (<?php echo count($shippingMethods); ?> configured)
                  <a href="javascript:void(0)" onclick="refreshShippingData()" style="margin-left: 10px; color: #1976d2;">
                    <i class="fas fa-sync-alt"></i> Refresh from WooCommerce
                  </a>
                </small>
              </div>
            <?php endif; ?>
            <div class="form-group"></div>
          </div>

          <!-- Method Details Display -->
          <?php if (!empty($shippingMethods)): ?>
            <div id="shippingMethodDetails" style="display: none; margin-bottom: 20px; background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%); border: 2px solid #1976d2; border-radius: 12px; padding: 20px;">
              <h5 style="margin: 0 0 15px 0; color: #0d47a1; font-size: 15px;">
                <i class="fas fa-info-circle"></i> Shipping Method Details
              </h5>
              <div style="display: grid; grid-template-columns: 140px 1fr; gap: 10px; font-size: 14px;">
                <strong style="color: #475569;">Zone:</strong>
                <span id="detailZone" style="color: #1e293b;"></span>

                <strong style="color: #475569;">Method Name:</strong>
                <span id="detailTitle" style="color: #1e293b;"></span>

                <strong style="color: #475569;">Method Type:</strong>
                <span id="detailMethodId" style="color: #1e293b;"></span>

                <strong style="color: #475569;">Instance ID:</strong>
                <span id="detailInstanceId" style="color: #1e293b; font-family: monospace;"></span>

                <strong style="color: #475569;">Status:</strong>
                <span id="detailEnabled"></span>
              </div>
            </div>

            <script>
              function showShippingMethodDetails(index) {
                const detailsDiv = document.getElementById('shippingMethodDetails');
                const select = document.getElementById('shippingMethodsSelect');

                if (!index) {
                  detailsDiv.style.display = 'none';
                  return;
                }

                const option = select.options[select.selectedIndex];
                document.getElementById('detailZone').textContent = option.getAttribute('data-zone');
                document.getElementById('detailTitle').textContent = option.getAttribute('data-title');
                document.getElementById('detailMethodId').textContent = option.getAttribute('data-method-id') || 'N/A';
                document.getElementById('detailInstanceId').textContent = option.getAttribute('data-instance-id') || 'N/A';

                const enabled = option.getAttribute('data-enabled') === '1';
                const statusSpan = document.getElementById('detailEnabled');
                statusSpan.innerHTML = enabled ?
                  '<span style="color: #10b981; font-weight: 600;"><i class="fas fa-check-circle"></i> Enabled</span>' :
                  '<span style="color: #ef4444; font-weight: 600;"><i class="fas fa-times-circle"></i> Disabled</span>';

                detailsDiv.style.display = 'block';
              }
            </script>
          <?php endif; ?>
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
            <select id="woo_tags_select" name="woo_tags" data-woo-field="true" multiple size="5">
              <?php if (!empty($tags)): ?>
                <?php foreach ($tags as $tag): ?>
                  <?php
                  $productTags = !empty($product['tags']) ? array_map('trim', explode(',', $product['tags'])) : [];
                  $isSelected = in_array($tag, $productTags);
                  ?>
                  <option value="<?php echo htmlspecialchars($tag); ?>" <?php echo $isSelected ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($tag); ?>
                  </option>
                <?php endforeach; ?>
              <?php endif; ?>
              <option value="__add_new__">+ Add New Tag</option>
            </select>
            <small class="form-text">Hold Ctrl/Cmd to select multiple tags</small>
          </div>
        </div>

        <div class="settings-group">
          <h3><i class="fas fa-toggle-on"></i> Product Options</h3>
          <p class="help-text">Additional product features and capabilities</p>

          <div class="form-row">
            <div class="form-group">
              <label class="checkbox-wrapper">
                <input type="checkbox" name="woo_featured" value="1" <?php echo (!empty($product['featured'])) ? 'checked' : ''; ?> data-woo-field="true">
                <span class="checkbox-label">Featured Product</span>
              </label>
              <small class="form-text">Mark as featured in WooCommerce</small>
            </div>
            <div class="form-group">
              <label class="checkbox-wrapper">
                <input type="checkbox" name="woo_reviews_allowed" value="1" <?php echo ($product['reviews_allowed'] ?? 1) ? 'checked' : ''; ?> data-woo-field="true">
                <span class="checkbox-label">Enable Reviews</span>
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
              <label class="checkbox-wrapper">
                <input type="checkbox" name="reg_enable_low_stock_alert" value="1" <?php echo (!empty($product['enable_low_stock_alert'])) ? 'checked' : ''; ?> data-regular-field="true">
                <span class="checkbox-label">Enable Low Stock Email Alert</span>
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
            <div class="ai-generate-row">
              <div class="ai-generate-row__left">
                <span class="ai-generate-row__badge"><i class="fas fa-magic"></i></span>
                <div>
                  <span class="ai-generate-row__title">Generate with AI</span>
                  <span class="ai-generate-row__sub">Regenerate descriptions from current product details</span>
                </div>
              </div>
              <button type="button" id="reg-ai-generate-btn" class="btn-ai-generate" onclick="generateAiDescription('reg')">
                <i class="fas fa-magic"></i> Generate
              </button>
            </div>
          </div>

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

  <?php if (!empty($taxClasses)): ?>
    window.taxClasses = <?php echo json_encode($taxClasses); ?>;
  <?php endif; ?>

  <?php if (!empty($suppliers)): ?>
    window.suppliers = <?php echo json_encode($suppliers); ?>;
  <?php endif; ?>
</script>
<script src="<?php echo $baseUrl; ?>/js/form-validation-helpers.js"></script>
<script src="<?php echo $baseUrl; ?>/js/delete-handler.js"></script>
<script>
  <?php echo SweetAlert::render(); ?>

  function refreshShippingData() {
    const button = event.target;
    const originalText = button.innerHTML;

    // Disable button and show loading
    button.disabled = true;
    button.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Refreshing';

    fetch('<?php echo $baseUrl; ?>/products/refresh-shipping-data', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          Swal.fire({
            icon: 'success',
            title: 'Success!',
            text: `Shipping data refreshed successfully (${data.classes_count || 0} classes, ${data.methods_count || 0} methods)`,
            timer: 2000,
            showConfirmButton: false
          });

          // Update dropdowns without page reload
          if (data.shipping_classes || data.shipping_methods) {
            reloadShippingDropdowns(data.shipping_classes, data.shipping_methods);
          }
        } else {
          // Check if it's a rate limit error
          if (data.rate_limited) {
            const resetTime = Math.ceil(data.reset_in);
            let timeMessage;

            if (resetTime <= 1) {
              timeMessage = 'a few seconds';
            } else if (resetTime < 60) {
              timeMessage = `${resetTime} second${resetTime !== 1 ? 's' : ''}`;
            } else {
              const minutes = Math.ceil(resetTime / 60);
              timeMessage = `${minutes} minute${minutes !== 1 ? 's' : ''}`;
            }

            Swal.fire({
              icon: 'warning',
              title: 'Rate Limit Exceeded',
              html: `<p>${data.error}</p><p>Please try again in <strong>${timeMessage}</strong>.</p>`,
              confirmButtonText: 'OK'
            });
          } else {
            Swal.fire({
              icon: 'error',
              title: 'Error',
              text: data.error || 'Failed to refresh shipping data'
            });
          }
        }
      })
      .catch(error => {
        console.error('Error:', error);
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: 'Network error occurred. Please try again.'
        });
      })
      .finally(() => {
        // Re-enable button and restore original text
        button.disabled = false;
        button.innerHTML = originalText;
      });
  }

  function reloadShippingDropdowns(shippingClasses = null, shippingMethods = null) {
    if (shippingClasses !== null) {
      // Update the shipping class dropdown with new data
      const shippingClassSelect = document.getElementById('woo_shipping_class');
      if (shippingClassSelect) {
        // Clear existing options except the first one
        while (shippingClassSelect.options.length > 1) {
          shippingClassSelect.remove(1);
        }

        // Add new shipping classes
        shippingClasses.forEach(shippingClass => {
          const option = document.createElement('option');
          option.value = shippingClass.slug;
          option.textContent = shippingClass.name;
          shippingClassSelect.appendChild(option);
        });

        // Update the global window.shippingClasses variable
        window.shippingClasses = shippingClasses;
      }
    }

    if (shippingMethods !== null) {
      // Update the shipping methods dropdown with new data
      const shippingMethodsSelect = document.getElementById('shippingMethodsSelect');
      if (shippingMethodsSelect) {
        // Clear existing options except the first one
        while (shippingMethodsSelect.options.length > 1) {
          shippingMethodsSelect.remove(1);
        }

        // Add new shipping methods
        shippingMethods.forEach((method, idx) => {
          const option = document.createElement('option');
          option.value = idx;
          option.setAttribute('data-zone', method.zone_name || 'Unknown Zone');
          option.setAttribute('data-title', method.title || method.method_title || 'Untitled Method');
          option.setAttribute('data-method-id', method.method_id || '');
          option.setAttribute('data-instance-id', method.instance_id || '');
          option.setAttribute('data-enabled', method.enabled ? '1' : '0');
          option.textContent = (method.zone_name || 'Unknown Zone') + ' - ' + (method.title || method.method_title || 'Untitled Method');
          if (!method.enabled) {
            option.textContent += ' (Disabled)';
          }
          shippingMethodsSelect.appendChild(option);
        });

        // Update the global window.shippingMethods variable
        window.shippingMethods = shippingMethods;
      }
    }

    if (shippingClasses === null && shippingMethods === null) {
      // Fallback: Reload the page to get fresh data from cache
      location.reload();
    }
  }

  function refreshBrands() {
    const button = event.target.closest('a');
    const originalHTML = button.innerHTML;

    // Disable button and show loading
    button.style.pointerEvents = 'none';
    button.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Refreshing';

    fetch('<?php echo $baseUrl; ?>/products/refresh-brands', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          Swal.fire({
            icon: 'success',
            title: 'Success!',
            text: `Brands refreshed successfully (${data.count} brands)`,
            timer: 2000,
            showConfirmButton: false
          });

          // Update the brand dropdown
          const brandSelect = document.getElementById('woo_brand_select');
          if (brandSelect && data.brands) {
            const currentValue = brandSelect.value;

            // Clear existing options except "No brand" and "Add New Brand"
            while (brandSelect.options.length > 1) {
              if (brandSelect.options[1].value === '__add_new__') break;
              brandSelect.remove(1);
            }

            // Add new brands before the "Add New Brand" option
            const addNewOption = brandSelect.querySelector('option[value="__add_new__"]');
            data.brands.forEach(brand => {
              const option = document.createElement('option');
              option.value = brand;
              option.textContent = brand;
              brandSelect.insertBefore(option, addNewOption);
            });

            // Restore previous selection if it still exists
            if (currentValue && currentValue !== '__add_new__') {
              const optionExists = Array.from(brandSelect.options).some(opt => opt.value === currentValue);
              if (optionExists) {
                brandSelect.value = currentValue;
              }
            }

            // Update the count in the help text
            const helpText = button.closest('.form-text');
            if (helpText) {
              const countText = data.count > 0 ? ` (${data.count} configured)` : '';
              helpText.childNodes[0].textContent = `Product brand (optional)${countText}`;
            }
          }
        } else {
          // Check if it's a rate limit error
          if (data.rate_limited) {
            const resetTime = Math.ceil(data.reset_in);
            let timeMessage;

            if (resetTime <= 1) {
              timeMessage = 'a few seconds';
            } else if (resetTime < 60) {
              timeMessage = `${resetTime} second${resetTime !== 1 ? 's' : ''}`;
            } else {
              const minutes = Math.ceil(resetTime / 60);
              timeMessage = `${minutes} minute${minutes !== 1 ? 's' : ''}`;
            }

            Swal.fire({
              icon: 'warning',
              title: 'Rate Limit Exceeded',
              html: `<p>${data.error}</p><p>Please try again in <strong>${timeMessage}</strong>.</p>`,
              confirmButtonText: 'OK'
            });
          } else {
            Swal.fire({
              icon: 'error',
              title: 'Error',
              text: data.error || 'Failed to refresh brands'
            });
          }
        }
      })
      .catch(error => {
        console.error('Error refreshing brands:', error);
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: 'Failed to refresh brands. Please try again.'
        });
      })
      .finally(() => {
        // Re-enable button and restore original HTML
        button.style.pointerEvents = 'auto';
        button.innerHTML = originalHTML;
      });
  }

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

  // Restore tab after refresh
  window.addEventListener('DOMContentLoaded', function() {
    const returnToTab = sessionStorage.getItem('returnToTab');
    if (returnToTab) {
      sessionStorage.removeItem('returnToTab');
      const tabButton = document.querySelector(`button[onclick*="'${returnToTab}'"]`);
      if (tabButton) {
        switchTab(returnToTab, tabButton);
      }
    }
  });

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

      // Validate sale price if provided (only for simple products, not variable)
      if (wooProductType !== 'variable' && wooSalePrice && parseFloat(wooSalePrice) > 0) {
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

    // Validate attributes if they exist
    if (typeof variableProductManager !== 'undefined') {
      const attributeItems = document.querySelectorAll('.attribute-item');
      let hasAttributeError = false;

      attributeItems.forEach((item) => {
        const attributeId = item.dataset.attributeId;
        if (attributeId) {
          // Validate attribute name
          const nameValid = variableProductManager.validateAttributeName(attributeId);
          // Validate attribute values
          const valuesValid = variableProductManager.validateAttributeValues(attributeId);

          if (!nameValid || !valuesValid) {
            hasAttributeError = true;
          }
        }
      });

      if (hasAttributeError) {
        // Switch to attributes tab to show errors
        const attributesTabBtn = Array.from(document.querySelectorAll('.tab-btn')).find(btn =>
          btn.textContent.trim().includes('Attributes'));
        if (attributesTabBtn) {
          attributesTabBtn.click();
        }

        // Scroll to first error
        setTimeout(() => {
          const firstError = document.querySelector('.attribute-name-error[style*="display: block"], .attribute-values-error[style*="display: block"]');
          if (firstError) {
            firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
          }
        }, 100);

        return false;
      }

      // Validate variations if they exist
      const variationItems = document.querySelectorAll('.variation-item');
      let hasVariationError = false;
      let firstErrorInput = null;

      variationItems.forEach((item) => {
        const variationId = item.dataset.variationId;
        if (variationId) {
          const regularPriceInput = item.querySelector(`[name="variations[${variationId}][regular_price]"]`);
          const salePriceInput = item.querySelector(`[name="variations[${variationId}][sale_price]"]`);
          const salePriceError = item.querySelector('.variation-sale-price-error');
          const regularPriceError = item.querySelector('.variation-regular-price-error');
          const enabledCheckbox = item.querySelector(`[name="variations[${variationId}][enabled]"]`);

          // Only validate if variation is enabled
          const isEnabled = enabledCheckbox ? enabledCheckbox.checked : true;
          if (!isEnabled) return;

          // Clear previous errors
          if (regularPriceError) {
            regularPriceError.textContent = '';
            regularPriceError.style.display = 'none';
          }
          if (regularPriceInput) {
            regularPriceInput.classList.remove('invalid', 'error', 'has-error', 'valid', 'has-success');
          }
          if (salePriceError) {
            salePriceError.textContent = '';
            salePriceError.style.display = 'none';
          }
          if (salePriceInput) {
            salePriceInput.classList.remove('invalid', 'error', 'has-error', 'valid', 'has-success');
          }

          // Validate that regular price is provided and greater than 0
          if (regularPriceInput) {
            const regularPrice = parseFloat(regularPriceInput.value);

            if (!regularPriceInput.value || regularPriceInput.value.trim() === '' || isNaN(regularPrice) || regularPrice <= 0) {
              const errorMsg = 'Regular price is required and must be greater than 0';
              if (regularPriceError) {
                regularPriceError.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${errorMsg}`;
                regularPriceError.style.display = 'block';
              }
              regularPriceInput.classList.add('invalid', 'error', 'has-error');
              hasVariationError = true;
              if (!firstErrorInput) firstErrorInput = regularPriceInput;
            }
          }

          // Validate that sale price is less than regular price (only if both have values)
          if (regularPriceInput && salePriceInput && salePriceInput.value && regularPriceInput.value) {
            const regularPrice = parseFloat(regularPriceInput.value);
            const salePrice = parseFloat(salePriceInput.value);

            if (!isNaN(salePrice) && !isNaN(regularPrice) && salePrice >= regularPrice) {
              const errorMsg = 'Sale price must be less than regular price';
              if (salePriceError) {
                salePriceError.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${errorMsg}`;
                salePriceError.style.display = 'block';
              }
              salePriceInput.classList.add('invalid', 'error', 'has-error');
              hasVariationError = true;
              if (!firstErrorInput) firstErrorInput = salePriceInput;
            }
          }
        }
      });

      if (hasVariationError) {
        // Switch to variations tab to show errors
        const variationsTabBtn = Array.from(document.querySelectorAll('.tab-btn')).find(btn =>
          btn.textContent.trim().includes('Variations'));
        if (variationsTabBtn) {
          variationsTabBtn.click();
        }

        // Scroll to first error
        setTimeout(() => {
          if (firstErrorInput) {
            firstErrorInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
          }
        }, 100);

        return false;
      }
    }

    // If all validations pass, show simple loading and submit the form
    // Clear any suppress flags to ensure success message shows
    sessionStorage.removeItem('suppressNextAlert');

    Swal.fire({
      title: 'Updating Product',
      html: '<div style="padding: 30px;"><i class="fas fa-circle-notch fa-spin fa-3x" style="color: #3498db;"></i></div>',
      showConfirmButton: false,
      allowOutsideClick: false,
      allowEscapeKey: false
    });

    // Convert multi-select tags to comma-separated string
    const tagsSelect = document.getElementById('woo_tags_select');
    if (tagsSelect) {
      const selectedTags = Array.from(tagsSelect.selectedOptions)
        .map(opt => opt.value)
        .filter(val => val !== '__add_new__')
        .join(', ');

      // Create or update hidden input with comma-separated tags
      let tagsInput = form.querySelector('input[name="woo_tags"]');
      if (!tagsInput) {
        tagsInput = document.createElement('input');
        tagsInput.type = 'hidden';
        tagsInput.name = 'woo_tags';
        form.appendChild(tagsInput);
      }
      tagsInput.value = selectedTags;

      // Remove the select from form submission
      tagsSelect.removeAttribute('name');
    }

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
              }
            }, 800);
          }
        } else {
        }
      }, 1000);
    }
  });



  // Handle brand creation
  const brandSelect = document.getElementById('woo_brand_select');

  if (brandSelect) {
    brandSelect.addEventListener('change', async function() {
      if (this.value === '__add_new__') {
        const result = await Swal.fire({
          title: 'Add New Brand',
          html: `
          <div style="text-align: left; margin: 20px 0;">
            <div style="margin-bottom: 15px;">
              <label style="display: block; margin-bottom: 5px; font-weight: 600;">Brand Name *</label>
              <input type="text" id="brand_name" class="swal2-input" placeholder="e.g., Nike, Apple, Samsung" style="margin: 0; width: 100%;">
              <small style="color: #666; font-size: 12px;">The name of the brand</small>
            </div>
            <div>
              <label style="display: block; margin-bottom: 5px; font-weight: 600;">Slug (optional)</label>
              <input type="text" id="brand_slug" class="swal2-input" placeholder="e.g., nike, apple" style="margin: 0; width: 100%;">
              <small style="color: #666; font-size: 12px;">URL-friendly version (auto-generated if empty)</small>
            </div>
          </div>
        `,
          showCancelButton: true,
          confirmButtonText: 'Create & Sync to WooCommerce',
          cancelButtonText: 'Cancel',
          width: '600px',
          preConfirm: () => {
            const name = document.getElementById('brand_name').value.trim();
            const slug = document.getElementById('brand_slug').value.trim();

            if (!name) {
              Swal.showValidationMessage('Please enter a brand name');
              return false;
            }

            return {
              name,
              slug
            };
          }
        });

        if (result.isConfirmed) {
          const {
            name,
            slug
          } = result.value;

          try {
            Swal.fire({
              title: 'Creating Brand...',
              html: 'Please wait while we sync to WooCommerce',
              allowOutsideClick: false,
              didOpen: () => {
                Swal.showLoading();
              }
            });

            const response = await fetch('/inventory/public/woocommerce/brand/create', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json'
              },
              body: JSON.stringify({
                name: name,
                slug: slug || null
              })
            });

            const data = await response.json();

            if (data.success) {
              Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: data.message || 'Brand created and synced to WooCommerce',
                timer: 2000,
                showConfirmButton: false
              });

              // Add the new brand to the dropdown and select it
              const newOption = new Option(name, name, true, true);
              brandSelect.insertBefore(newOption, brandSelect.lastElementChild);
            } else {
              Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message || 'Failed to create brand'
              });

              // Reset to previous selection
              this.value = '';
            }
          } catch (error) {
            console.error('Error creating brand:', error);
            Swal.fire({
              icon: 'error',
              title: 'Error',
              text: 'An error occurred while creating the brand'
            });

            // Reset to previous selection
            this.value = '';
          }
        } else {
          // User cancelled, reset selection
          this.value = '';
        }
      }
    });
  }

  // Handle tag creation
  const tagsSelect = document.getElementById('woo_tags_select');

  if (tagsSelect) {
    tagsSelect.addEventListener('change', async function(e) {
      const selectedOptions = Array.from(this.selectedOptions);
      const hasAddNew = selectedOptions.some(opt => opt.value === '__add_new__');

      if (hasAddNew) {
        // Deselect the __add_new__ option
        selectedOptions.forEach(opt => {
          if (opt.value === '__add_new__') {
            opt.selected = false;
          }
        });

        const result = await Swal.fire({
          title: 'Add New Tag',
          html: `
            <div style="text-align: left; margin: 20px 0;">
              <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600;">Tag Name *</label>
                <input type="text" id="tag_name" class="swal2-input" placeholder="e.g., leather, vintage, summer" style="margin: 0; width: 100%;">
                <small style="color: #666; font-size: 12px;">The tag name to add</small>
              </div>
              <div>
                <label style="display: block; margin-bottom: 5px; font-weight: 600;">Slug (optional)</label>
                <input type="text" id="tag_slug" class="swal2-input" placeholder="e.g., leather, vintage" style="margin: 0; width: 100%;">
                <small style="color: #666; font-size: 12px;">URL-friendly version (auto-generated if empty)</small>
              </div>
              <div style="margin-top: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600;">Description (optional)</label>
                <textarea id="tag_description" class="swal2-textarea" placeholder="Description of this tag" style="margin: 0; width: 100%; min-height: 60px;"></textarea>
              </div>
            </div>
          `,
          showCancelButton: true,
          confirmButtonText: 'Create & Sync to WooCommerce',
          cancelButtonText: 'Cancel',
          width: '600px',
          preConfirm: () => {
            const name = document.getElementById('tag_name').value.trim();
            const slug = document.getElementById('tag_slug').value.trim();
            const description = document.getElementById('tag_description').value.trim();

            if (!name) {
              Swal.showValidationMessage('Please enter a tag name');
              return false;
            }

            return {
              name,
              slug,
              description
            };
          }
        });

        if (result.isConfirmed) {
          const {
            name,
            slug,
            description
          } = result.value;

          try {
            Swal.fire({
              title: 'Creating Tag...',
              html: 'Please wait while we sync to WooCommerce',
              allowOutsideClick: false,
              didOpen: () => {
                Swal.showLoading();
              }
            });

            const response = await fetch('/inventory/public/woocommerce/tag/create', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json'
              },
              body: JSON.stringify({
                name: name,
                slug: slug || null,
                description: description || null
              })
            });

            const data = await response.json();

            if (data.success) {
              Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: data.message || 'Tag created and synced to WooCommerce',
                timer: 2000,
                showConfirmButton: false
              });

              // Add the new tag to the dropdown and select it
              const newOption = new Option(name, name, true, true);
              tagsSelect.insertBefore(newOption, tagsSelect.lastElementChild);
            } else {
              Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message || 'Failed to create tag'
              });
            }
          } catch (error) {
            console.error('Error creating tag:', error);
            Swal.fire({
              icon: 'error',
              title: 'Error',
              text: 'An error occurred while creating the tag'
            });
          }
        }
      }
    });
  }
</script>
<!-- Variation Details Modal -->
<div id="variation-details-modal" class="details-modal">
  <div class="modal-content">
    <div class="modal-header">
      <h2><i class="fas fa-cube"></i> Variation Details</h2>
      <span class="close">&times;</span>
    </div>
    <div class="modal-body" id="variation-details-content">
      <!-- Content will be loaded here -->
    </div>
  </div>
</div>

<script>
  // Variation Details Modal Functions
  window.openVariationDetails = function(variationId) {
    const modal = document.getElementById('variation-details-modal');
    const modalContent = document.getElementById('variation-details-content');

    // Show modal
    modal.classList.add('show');
    document.body.classList.add('no-scroll');

    // Show loading state
    modalContent.innerHTML = '<div class="modal-loading"><i class="fas fa-spinner fa-spin"></i><p>Loading variation details...</p></div>';

    // Fetch variation details
    fetch(`<?php echo $baseUrl; ?>/products/variations/${variationId}`)
      .then(response => response.json())
      .then(data => {
        if (data.success && data.variation) {
          displayVariationDetails(data.variation);
        } else {
          modalContent.innerHTML = '<div class="modal-error"><i class="fas fa-exclamation-triangle"></i><p>Failed to load variation details</p></div>';
        }
      })
      .catch(error => {
        console.error('Error fetching variation details:', error);
        modalContent.innerHTML = '<div class="modal-error"><i class="fas fa-exclamation-triangle"></i><p>Error loading variation details</p></div>';
      });
  };

  function displayVariationDetails(variation) {
    const modalContent = document.getElementById('variation-details-content');

    // Build attributes display
    let attributesHTML = '';
    if (variation.attributes && variation.attributes.length > 0) {
      attributesHTML = '<div class="meta-item full-width"><label>Attributes:</label><div class="attribute-badges">';
      variation.attributes.forEach(attr => {
        const termValue = attr.term_name || attr.term_value || attr.value || '';
        attributesHTML += `<span class="attribute-badge"><strong>${attr.attribute_name}:</strong> ${termValue}</span>`;
      });
      attributesHTML += '</div></div>';
    }

    modalContent.innerHTML = `
      <div class="product-details-grid">
        <div class="product-image-section">
          <img src="${variation.image || 'https://placehold.co/300x300'}"
               alt="Variation Image"
               class="product-detail-image">
        </div>
        <div class="product-info-section">
          <div class="product-header">
            <h3>Variation #${variation.id}</h3>
            <span class="status-badge ${variation.enabled == 1 ? 'published' : 'draft'}">
              ${variation.enabled == 1 ? 'Enabled' : 'Disabled'}
            </span>
          </div>

          <div class="product-meta-grid">
            ${attributesHTML}

            <div class="meta-item">
              <label>SKU:</label>
              <span>${variation.sku || 'N/A'}</span>
            </div>
            <div class="meta-item">
              <label>Regular Price:</label>
              <span class="price-value">${window.CurrencyFormatter ? window.CurrencyFormatter.format(variation.regular_price || 0) : '$' + Number(variation.regular_price || 0).toFixed(2)}</span>
            </div>
            ${variation.sale_price ? `
              <div class="meta-item">
                <label>Sale Price:</label>
                <span class="price-value sale-price">${window.CurrencyFormatter ? window.CurrencyFormatter.format(variation.sale_price) : '$' + Number(variation.sale_price).toFixed(2)}</span>
              </div>
            ` : ''}
            <div class="meta-item">
              <label>Stock Quantity:</label>
              <span><i class="fas fa-box"></i> ${variation.stock_quantity || 0} units</span>
            </div>
            <div class="meta-item">
              <label>Stock Status:</label>
              <span class="${variation.stock_status === 'instock' ? 'text-success' : 'text-danger'}">
                ${variation.stock_status === 'instock' ? 'In Stock' : variation.stock_status === 'outofstock' ? 'Out of Stock' : 'On Backorder'}
              </span>
            </div>
            ${variation.manage_stock == 1 ? `
              <div class="meta-item">
                <label>Manage Stock:</label>
                <span class="text-success"><i class="fas fa-check-circle"></i> Yes</span>
              </div>
            ` : ''}
            ${variation.low_stock_amount ? `
              <div class="meta-item">
                <label>Low Stock Threshold:</label>
                <span>${variation.low_stock_amount} units</span>
              </div>
            ` : ''}
            ${variation.enable_low_stock_alert == 1 ? `
              <div class="meta-item">
                <label>Low Stock Alert:</label>
                <span class="text-success"><i class="fas fa-check-circle"></i> Enabled</span>
              </div>
            ` : ''}
            ${variation.backorders ? `
              <div class="meta-item">
                <label>Backorders:</label>
                <span>${variation.backorders === 'no' ? 'Not Allowed' : variation.backorders === 'notify' ? 'Allowed with Notification' : 'Allowed'}</span>
              </div>
            ` : ''}
            ${variation.weight || variation.length || variation.width || variation.height ? `
              <div class="meta-item full-width">
                <label>Dimensions & Weight:</label>
                <span>
                  ${variation.weight ? `Weight: ${variation.weight} kg` : ''}
                  ${variation.length || variation.width || variation.height ? ` | Size: ${variation.length || '?'} × ${variation.width || '?'} × ${variation.height || '?'} cm` : ''}
                </span>
              </div>
            ` : ''}
            ${variation.shipping_class ? `
              <div class="meta-item">
                <label>Shipping Class:</label>
                <span>${variation.shipping_class}</span>
              </div>
            ` : ''}
            ${variation.tax_class ? `
              <div class="meta-item">
                <label>Tax Class:</label>
                <span>${variation.tax_class}</span>
              </div>
            ` : ''}
            ${variation.woocommerce_variation_id ? `
              <div class="meta-item">
                <label>WooCommerce ID:</label>
                <span>${variation.woocommerce_variation_id}</span>
              </div>
            ` : ''}
          </div>

          ${variation.description ? `
            <div class="product-description">
              <label>Description:</label>
              <p>${variation.description}</p>
            </div>
          ` : ''}

          <div class="modal-actions">
            <button class="btn btn-primary" onclick="window.location.href='<?php echo $baseUrl; ?>/products/edit/${variation.parent_id}?tab=variations&variation_id=${variation.id}'">
              <i class="fas fa-edit"></i> Edit
            </button>
            <button class="btn btn-secondary" onclick="closeVariationDetailsModal()">
              <i class="fas fa-times"></i> Close
            </button>
          </div>
        </div>
      </div>
    `;
  }

  window.closeVariationDetailsModal = function() {
    const modal = document.getElementById('variation-details-modal');
    modal.classList.remove('show');
    document.body.classList.remove('no-scroll');
  };

  // Event listeners for modal
  document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('variation-details-modal');
    const closeBtn = modal.querySelector('.close');

    closeBtn.addEventListener('click', closeVariationDetailsModal);

    // Close modal when clicking outside
    modal.addEventListener('click', function(e) {
      if (e.target === modal) {
        closeVariationDetailsModal();
      }
    });

    // Close modal with Escape key
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape' && modal.classList.contains('show')) {
        closeVariationDetailsModal();
      }
    });
  });
</script>

<script src="<?php echo $baseUrl; ?>/js/main-image-manager.js?v=<?php echo time(); ?>"></script>
<script src="<?php echo $baseUrl; ?>/js/gallery-manager.js"></script>
<script src="<?php echo $baseUrl; ?>/js/variable-product-manager.js"></script>
<script src="<?php echo $baseUrl; ?>/js/ai-description.js"></script>
<?php include __DIR__ . '/../layouts/footer.php'; ?>