/**
 * Variable Product Manager
 * Handles WooCommerce-style variable products with attributes and variations
 */

class VariableProductManager {
  constructor() {
    this.productTypeSelector = null;
    this.attributesTab = null;
    this.attributesTabButton = null;
    this.variationsTab = null;
    this.variationsTabButton = null;
    this.attributeCounter = 0;
    this.variationCounter = 0;
    this.attributes = [];
    this.variations = [];
    this.init();
  }

  init() {
    // Wait for DOM to be ready
    if (document.readyState === "loading") {
      document.addEventListener("DOMContentLoaded", () => this.setup());
    } else {
      this.setup();
    }
  }

  setup() {
    console.log("Variable Product Manager setup started");

    // Always show the Attributes tab
    this.showAttributesTab();
    // Create Variations tab but hide it initially
    this.showVariationsTab();
    this.hideVariationsTab();

    // Find the product type selector (works for both WooCommerce and Regular mode)
    this.productTypeSelector = document.querySelector(
      'select[name="woo_type"], select[name="reg_type"]'
    );

    if (this.productTypeSelector) {
      console.log(
        "Product type selector found:",
        this.productTypeSelector.name,
        "Value:",
        this.productTypeSelector.value
      );

      // Listen for product type changes to show/hide variations tab
      this.productTypeSelector.addEventListener("change", (e) => {
        console.log("Product type changed to:", e.target.value);
        this.handleProductTypeChange(e.target.value);
      });

      // Check initial state
      const initialType = this.productTypeSelector.value;
      console.log("Initial product type:", initialType);

      // Load existing attributes for all product types
      this.loadExistingData();

      if (initialType === "variable") {
        console.log("Variable product - showing variations tab");
        this.showVariationsTab();
        this.showVariationsSection();
        this.showVariationCheckboxes();
      } else {
        // Hide variation checkboxes for non-variable products
        this.hideVariationCheckboxes();
      }
    } else {
      console.log("Product type selector not found");
      // Still load existing data even if no product type selector
      this.loadExistingData();
      // Hide variation checkboxes by default if no selector
      this.hideVariationCheckboxes();
    }

    // Add form submit listener to expand variations with errors
    this.setupFormValidation();
  }

  setupFormValidation() {
    const form = document.querySelector("form");
    if (!form) return;

    form.addEventListener("submit", () => {
      // Give a small delay to allow HTML5 validation to mark invalid fields
      setTimeout(() => {
        this.expandVariationsWithErrors();
      }, 10);
    });

    // Also listen for invalid events on the form to catch HTML5 validation failures
    form.addEventListener("invalid", () => {
      setTimeout(() => {
        this.expandVariationsWithErrors();
      }, 10);
    }, true);
  }

  expandVariationsWithErrors() {
    const variationItems = document.querySelectorAll(".variation-item");

    variationItems.forEach((variation) => {
      // Check for validation errors in this variation
      const hasInvalidField = variation.querySelector(".invalid, .error, .has-error, :invalid");

      // Check if any error messages are visible
      const errorDivs = variation.querySelectorAll(
        ".variation-sale-price-error, .variation-regular-price-error"
      );
      let hasError = false;
      errorDivs.forEach((errorDiv) => {
        if (errorDiv.style.display === "block" && errorDiv.textContent.trim() !== "") {
          hasError = true;
        }
      });

      // If there's an error, expand the variation
      if (hasInvalidField || hasError) {
        const content = variation.querySelector(".variation-content");
        const icon = variation.querySelector(".toggle-icon");

        if (content && content.style.display === "none") {
          content.style.display = "block";
          if (icon) {
            icon.classList.remove("fa-chevron-down");
            icon.classList.add("fa-chevron-up");
          }
        }
      }
    });
  }

  loadExistingData() {
    // Check if we have existing product attributes and variations (from PHP)
    if (
      typeof window.productAttributes !== "undefined" &&
      window.productAttributes.length > 0
    ) {
      this.loadExistingAttributes(window.productAttributes);
    }

    if (
      typeof window.productVariations !== "undefined" &&
      window.productVariations.length > 0
    ) {
      this.loadExistingVariations(window.productVariations);
    }
  }

  loadExistingAttributes(attributes) {
    attributes.forEach((attr) => {
      this.addAttribute();

      // Populate the last added attribute with data
      const attributeItems = document.querySelectorAll(".attribute-item");
      const lastAttribute = attributeItems[attributeItems.length - 1];

      if (lastAttribute) {
        const nameInput = lastAttribute.querySelector(".attribute-name-input");
        const valuesInput = lastAttribute.querySelector(
          ".attribute-values-input"
        );
        const visibleCheckbox = lastAttribute.querySelector(
          'input[name*="[visible]"]'
        );
        const variationCheckbox = lastAttribute.querySelector(
          'input[name*="[variation]"]'
        );

        if (nameInput) nameInput.value = attr.name;
        if (valuesInput && attr.terms) {
          const values = attr.terms.map((t) => t.name).join(" | ");
          valuesInput.value = values;

          // Validate the loaded values
          const attributeId = lastAttribute.dataset.attributeId;
          if (attributeId) {
            this.validateAttributeValues(attributeId);
          }
        }
        if (visibleCheckbox) visibleCheckbox.checked = attr.is_visible == 1;
        if (variationCheckbox)
          variationCheckbox.checked = attr.is_variation == 1;
      }
    });
  }

  loadExistingVariations(variations) {
    variations.forEach((variation) => {
      // Build attribute values object
      const attributeValues = {};
      if (variation.attributes) {
        variation.attributes.forEach((attr) => {
          attributeValues[attr.attribute_name] = attr.value;
        });
      }

      this.addVariation(attributeValues, variation.id);

      // Populate the last added variation with data
      const variationItems = document.querySelectorAll(".variation-item");
      const lastVariation = variationItems[variationItems.length - 1];

      if (lastVariation) {
        const variationId = lastVariation.dataset.variationId;

        // Fill in the fields
        const fields = {
          sku: variation.sku,
          regular_price: variation.regular_price,
          sale_price: variation.sale_price,
          stock_quantity: variation.stock_quantity,
          stock_status: variation.stock_status,
          backorders: variation.backorders,
          low_stock_amount: variation.low_stock_amount,
          weight: variation.weight,
          length: variation.length,
          width: variation.width,
          height: variation.height,
          shipping_class: variation.shipping_class,
          tax_class: variation.tax_class,
          image: variation.image,
          description: variation.description,
        };

        Object.keys(fields).forEach((field) => {
          const input = lastVariation.querySelector(
            `[name="variations[${variationId}][${field}]"]`
          );
          if (input && fields[field] !== null && fields[field] !== undefined) {
            input.value = fields[field];
          }
        });

        // Set enable_low_stock_alert checkbox
        const lowStockAlertCheckbox = lastVariation.querySelector(
          `[name="variations[${variationId}][enable_low_stock_alert]"]`
        );
        if (lowStockAlertCheckbox) {
          lowStockAlertCheckbox.checked = variation.enable_low_stock_alert == 1;
        }

        // Set enabled checkbox
        const enabledCheckbox = lastVariation.querySelector(
          `[name="variations[${variationId}][enabled]"]`
        );
        if (enabledCheckbox) {
          enabledCheckbox.checked = variation.enabled == 1;
        }

        // Set WooCommerce variation ID if available
        const wooVariationIdInput = lastVariation.querySelector(
          `[name="variations[${variationId}][woocommerce_variation_id]"]`
        );
        if (wooVariationIdInput && variation.woocommerce_variation_id) {
          wooVariationIdInput.value = variation.woocommerce_variation_id;
        }

        // Show existing image preview if available
        if (variation.image) {
          const preview = lastVariation.querySelector(
            ".variation-image-preview"
          );
          if (preview) {
            // Get base URL from window.APP_CONFIG or construct it
            const baseUrl = window.APP_CONFIG?.baseUrl || "/inventory/public";

            // Build the full image URL
            let imageUrl = variation.image;
            // If it's not already a full URL (doesn't start with http or /), prepend baseUrl
            if (!imageUrl.startsWith("http") && !imageUrl.startsWith("/")) {
              imageUrl = `${baseUrl}/${imageUrl}`;
            }

            preview.innerHTML = `
              <img src="${imageUrl}" style="max-width: 100px; max-height: 100px; border-radius: 4px; border: 1px solid #e2e8f0;">
              <button type="button" onclick="variableProductManager.clearVariationImage(${variationId})" class="btn-sm" style="margin-left: 0.5rem; background: #ef4444; color: white;">
                <i class="fas fa-times"></i>
              </button>
            `;
          }
        }

        // Add event listeners to attribute selects
        const attributeSelects = lastVariation.querySelectorAll(
          ".variation-attribute-select"
        );
        attributeSelects.forEach((select) => {
          select.addEventListener("change", () => {
            this.updateVariationDescription(variationId);
          });
        });

        // Add image upload handler
        const imageUpload = lastVariation.querySelector(
          ".variation-image-upload"
        );
        if (imageUpload) {
          imageUpload.addEventListener("change", (e) =>
            this.handleVariationImageUpload(e, variationId)
          );
        }

        // Update description
        this.updateVariationDescription(variationId);
      }
    });
  }

  handleProductTypeChange(type) {
    if (type === "variable") {
      this.showVariationsTab();
      this.showVariationsSection();
      this.showVariationCheckboxes();
    } else {
      this.hideVariationsTab();
      this.hideVariationsSection();
      this.hideVariationCheckboxes();
    }
  }

  showVariationCheckboxes() {
    const checkboxes = document.querySelectorAll(
      ".attribute-variation-checkbox"
    );
    checkboxes.forEach((checkbox) => {
      checkbox.style.display = "block";
    });
  }

  hideVariationCheckboxes() {
    const checkboxes = document.querySelectorAll(
      ".attribute-variation-checkbox"
    );
    checkboxes.forEach((checkbox) => {
      checkbox.style.display = "none";
      // Uncheck the checkbox when hiding
      const input = checkbox.querySelector('input[type="checkbox"]');
      if (input) {
        input.checked = false;
      }
    });
  }

  showVariationsSection() {
    const variationsSection = document.getElementById("variations-section");
    if (variationsSection) {
      variationsSection.style.display = "block";
    }
  }

  hideVariationsSection() {
    const variationsSection = document.getElementById("variations-section");
    if (variationsSection) {
      variationsSection.style.display = "none";
    }
  }

  showAttributesTab() {
    console.log("showAttributesTab called");

    // Check if tab already exists
    if (this.attributesTabButton) {
      console.log("Attributes tab button already exists");
      return;
    }

    console.log("Creating attributes tab button and content");

    // Create the tab button
    this.createAttributesTabButton();

    // Create the tab content
    this.createAttributesTabContent();
  }

  showVariationsTab() {
    console.log("showVariationsTab called");

    // Check if tab already exists
    if (this.variationsTabButton) {
      console.log("Variations tab button already exists - showing it");
      this.variationsTabButton.style.display = "flex";
      return;
    }

    console.log("Creating variations tab button and content");

    // Create the tab button
    this.createVariationsTabButton();

    // Create the tab content
    this.createVariationsTabContent();
  }

  hideVariationsTab() {
    console.log("hideVariationsTab called");

    if (this.variationsTabButton) {
      console.log("Hiding variations tab button");
      this.variationsTabButton.style.display = "none";

      // If the variations tab is currently active, switch to another tab
      if (this.variationsTabButton.classList.contains("active")) {
        const firstVisibleTab = document.querySelector(
          '.tabs-nav .tab-btn:not([style*="display: none"])'
        );
        if (firstVisibleTab && typeof switchTab === "function") {
          const tabId = firstVisibleTab.onclick
            .toString()
            .match(/['\"]([^'\"]*-tab)['\"]/)?.[1];
          if (tabId) {
            switchTab(tabId, firstVisibleTab);
          }
        }
      }
    }
  }

  createAttributesTabButton() {
    const tabsNav = document.querySelector(".tabs-nav");
    if (!tabsNav) {
      console.error("Tabs navigation not found");
      return;
    }

    // Create tab button
    this.attributesTabButton = document.createElement("button");
    this.attributesTabButton.type = "button";
    this.attributesTabButton.className = "tab-btn";
    this.attributesTabButton.innerHTML =
      '<i class="fas fa-layer-group"></i> Attributes';

    // Use inline function to avoid issues with switchTab not being defined
    this.attributesTabButton.onclick = (e) => {
      e.preventDefault();
      // Check if switchTab function exists
      if (typeof switchTab === "function") {
        switchTab("attributes-tab", this.attributesTabButton);
      } else {
        // Fallback: manually switch tabs
        this.manualSwitchTab("attributes-tab", this.attributesTabButton);
      }
    };

    // Insert before the last tab (Advanced/Details)
    const lastTab = tabsNav.lastElementChild;
    if (lastTab) {
      tabsNav.insertBefore(this.attributesTabButton, lastTab);
    } else {
      tabsNav.appendChild(this.attributesTabButton);
    }

    console.log("Attributes tab button created");
  }

  createVariationsTabButton() {
    const tabsNav = document.querySelector(".tabs-nav");
    if (!tabsNav) {
      console.error("Tabs navigation not found");
      return;
    }

    // Create tab button
    this.variationsTabButton = document.createElement("button");
    this.variationsTabButton.type = "button";
    this.variationsTabButton.className = "tab-btn";
    this.variationsTabButton.innerHTML =
      '<i class="fas fa-th-large"></i> Variations';

    // Use inline function to avoid issues with switchTab not being defined
    this.variationsTabButton.onclick = (e) => {
      e.preventDefault();
      // Check if switchTab function exists
      if (typeof switchTab === "function") {
        switchTab("variations-tab", this.variationsTabButton);
      } else {
        // Fallback: manually switch tabs
        this.manualSwitchTab("variations-tab", this.variationsTabButton);
      }
    };

    // Insert before the last tab (Advanced/Details)
    const lastTab = tabsNav.lastElementChild;
    if (lastTab) {
      tabsNav.insertBefore(this.variationsTabButton, lastTab);
    } else {
      tabsNav.appendChild(this.variationsTabButton);
    }

    console.log("Variations tab button created");
  }

  manualSwitchTab(tabId, btn) {
    const nav = btn.closest(".tabs-nav");
    if (nav) {
      nav
        .querySelectorAll(".tab-btn")
        .forEach((b) => b.classList.remove("active"));
      btn.classList.add("active");
    }

    const form = nav ? nav.closest("form") : document.querySelector("form");
    if (form) {
      form
        .querySelectorAll(".tab-pane")
        .forEach((p) => p.classList.remove("active"));
    }

    const pane = document.getElementById(tabId);
    if (pane) {
      pane.classList.add("active");
    }
  }

  createAttributesTabContent() {
    // Find where to insert the tab content
    const form = document.querySelector("form");
    if (!form) {
      console.error("Form not found for tab content");
      return;
    }

    const allTabPanes = form.querySelectorAll(".tab-pane");
    console.log("Found tab panes:", allTabPanes.length);

    const lastTabPane = allTabPanes[allTabPanes.length - 1];

    // Create the Attributes tab content
    this.attributesTab = document.createElement("div");
    this.attributesTab.id = "attributes-tab";
    this.attributesTab.className = "tab-pane";

    const htmlContent = this.getAttributesTabHTML();
    console.log(
      "Generated Attributes HTML content length:",
      htmlContent.length
    );

    this.attributesTab.innerHTML = htmlContent;

    // Insert after the last tab pane
    if (lastTabPane && lastTabPane.parentNode) {
      console.log("Inserting attributes tab after last tab pane");
      lastTabPane.parentNode.insertBefore(
        this.attributesTab,
        lastTabPane.nextSibling
      );
    } else {
      console.log("Appending attributes tab to form");
      form.appendChild(this.attributesTab);
    }

    console.log("Attributes tab element:", this.attributesTab);
    console.log(
      "Attributes tab in DOM:",
      document.getElementById("attributes-tab")
    );

    // Bind event listeners after a short delay to ensure DOM is ready
    setTimeout(() => {
      this.bindAttributesTabEvents();
      console.log("Attributes event listeners bound");
    }, 100);

    console.log("Attributes tab content created");
  }

  createVariationsTabContent() {
    // Find where to insert the tab content
    const form = document.querySelector("form");
    if (!form) {
      console.error("Form not found for tab content");
      return;
    }

    const allTabPanes = form.querySelectorAll(".tab-pane");
    console.log("Found tab panes:", allTabPanes.length);

    const lastTabPane = allTabPanes[allTabPanes.length - 1];

    // Create the Variations tab content
    this.variationsTab = document.createElement("div");
    this.variationsTab.id = "variations-tab";
    this.variationsTab.className = "tab-pane";

    const htmlContent = this.getVariationsTabHTML();
    console.log(
      "Generated Variations HTML content length:",
      htmlContent.length
    );

    this.variationsTab.innerHTML = htmlContent;

    // Insert after the last tab pane
    if (lastTabPane && lastTabPane.parentNode) {
      console.log("Inserting variations tab after last tab pane");
      lastTabPane.parentNode.insertBefore(
        this.variationsTab,
        lastTabPane.nextSibling
      );
    } else {
      console.log("Appending variations tab to form");
      form.appendChild(this.variationsTab);
    }

    console.log("Variations tab element:", this.variationsTab);
    console.log(
      "Variations tab in DOM:",
      document.getElementById("variations-tab")
    );

    // Bind event listeners after a short delay to ensure DOM is ready
    setTimeout(() => {
      this.bindVariationsTabEvents();
      console.log("Variations event listeners bound");
    }, 100);

    console.log("Variations tab content created");
  }

  getAttributesTabHTML() {
    return `
      <div class="settings-group">
        <h3><i class="fas fa-layer-group"></i> Product Attributes</h3>
        <p class="help-text">Add attributes like Size, Color, Material that can be used to create variations</p>
        
        <div id="attributes-container">
          <!-- Attributes will be added here dynamically -->
        </div>
        
        <button type="button" class="btn btn-secondary" id="add-attribute-btn">
          <i class="fas fa-plus"></i> Add Attribute
        </button>
      </div>

      <div id="variations-section" class="settings-group" style="margin-top: 2rem; display: none;">
        <div style="padding: 1rem; background: #dbeafe; border: 1px solid #3b82f6; border-radius: 8px; margin-bottom: 1rem; color: #1e40af;">
          <i class="fas fa-info-circle"></i> <strong>Note:</strong> Variations are only available for Variable products. Select "Variable Product" type in the Advanced tab.
        </div>
      </div>
    `;
  }

  getVariationsTabHTML() {
    return `
      <div class="settings-group">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
          <div>
            <h3><i class="fas fa-th-large"></i> Product Variations</h3>
            <p class="help-text">Create individual variations for each combination of attributes</p>
          </div>
          <div style="display: flex; gap: 0.5rem;">
            <button type="button" class="btn btn-secondary" id="generate-variations-btn">
              <i class="fas fa-magic"></i> Generate Variations
            </button>
            <button type="button" class="btn btn-secondary" id="add-variation-btn">
              <i class="fas fa-plus"></i> Add Variation
            </button>
          </div>
        </div>
        
        <div id="variations-container">
          <!-- Variations will be added here dynamically -->
          <div class="empty-state" style="padding: 3rem; text-align: center; color: #64748b;">
            <i class="fas fa-cubes" style="font-size: 3rem; opacity: 0.3; margin-bottom: 1rem;"></i>
            <p>No variations yet. Add attributes first, then generate or add variations manually.</p>
          </div>
        </div>
      </div>
    `;
  }

  bindAttributesTabEvents() {
    // Add attribute button
    const addAttributeBtn = document.getElementById("add-attribute-btn");
    if (addAttributeBtn) {
      addAttributeBtn.addEventListener("click", () => this.addAttribute());
    }
  }

  bindVariationsTabEvents() {
    // Add variation button
    const addVariationBtn = document.getElementById("add-variation-btn");
    if (addVariationBtn) {
      addVariationBtn.addEventListener("click", () => this.addVariation());
    }

    // Generate variations button
    const generateVariationsBtn = document.getElementById(
      "generate-variations-btn"
    );
    if (generateVariationsBtn) {
      generateVariationsBtn.addEventListener("click", () =>
        this.generateVariations()
      );
    }
  }

  addAttribute() {
    const container = document.getElementById("attributes-container");
    if (!container) return;

    const attributeId = ++this.attributeCounter;
    const attributeHTML = `
      <div class="attribute-item" data-attribute-id="${attributeId}" style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 1rem; margin-bottom: 1rem; background: #f8fafc;">
        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
          <h4 style="margin: 0; color: #1e293b;">
            <i class="fas fa-tag"></i> Attribute #${attributeId}
          </h4>
          <button type="button" class="btn btn-danger btn-sm" onclick="variableProductManager.removeAttribute(${attributeId})">
            <i class="fas fa-trash"></i> Remove
          </button>
        </div>
        
        <div class="form-row">
          <div class="form-group">
            <label>Attribute Name *</label>
            <input type="text" name="attributes[${attributeId}][name]" placeholder="e.g., Color, Size" required class="attribute-name-input" data-attribute-id="${attributeId}">
            <small class="form-text">Give this attribute a name (e.g., Size, Color, Material)</small>
            <div class="attribute-name-error" style="color: #ef4444; font-size: 0.875rem; margin-top: 0.25rem; display: none;"></div>
          </div>
        </div>

        <div class="form-group">
          <label>Values *</label>
          <input type="text" name="attributes[${attributeId}][values]" placeholder="Enter values separated by | (e.g., Small | Medium | Large)" required class="attribute-values-input" data-attribute-id="${attributeId}">
          <small class="form-text">Separate values with | (e.g., Red | Blue | Green)</small>
          <div class="attribute-values-error" style="color: #ef4444; font-size: 0.875rem; margin-top: 0.25rem; display: none;"></div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>
              <input type="checkbox" name="attributes[${attributeId}][visible]" value="1" checked>
              Visible on product page
            </label>
          </div>
          <div class="form-group attribute-variation-checkbox" data-attribute-id="${attributeId}">
            <label>
              <input type="checkbox" name="attributes[${attributeId}][variation]" value="1" checked>
              Used for variations
            </label>
          </div>
        </div>
      </div>
    `;

    container.insertAdjacentHTML("beforeend", attributeHTML);

    // Check current product type and show/hide variation checkbox accordingly
    const currentProductType = this.productTypeSelector
      ? this.productTypeSelector.value
      : "";
    if (currentProductType !== "variable") {
      const newCheckbox = container.querySelector(
        `.attribute-variation-checkbox[data-attribute-id="${attributeId}"]`
      );
      if (newCheckbox) {
        newCheckbox.style.display = "none";
        const input = newCheckbox.querySelector('input[type="checkbox"]');
        if (input) {
          input.checked = false;
        }
      }
    }

    // Listen to attribute changes to update variation UI
    const nameInput = container.querySelector(
      `input[data-attribute-id="${attributeId}"].attribute-name-input`
    );
    const valuesInput = container.querySelector(
      `input[data-attribute-id="${attributeId}"].attribute-values-input`
    );

    if (nameInput) {
      nameInput.addEventListener("input", () =>
        this.validateAttributeName(attributeId)
      );
      nameInput.addEventListener("change", () => this.updateVariationForms());
    }
    if (valuesInput) {
      valuesInput.addEventListener("input", () =>
        this.validateAttributeValues(attributeId)
      );
      valuesInput.addEventListener("change", () => this.updateVariationForms());
    }
  }

  validateAttributeName(attributeId) {
    const nameInput = document.querySelector(
      `input[data-attribute-id="${attributeId}"].attribute-name-input`
    );
    if (!nameInput) return true;

    const errorDiv = nameInput.parentElement.querySelector(
      ".attribute-name-error"
    );
    if (!errorDiv) return true;

    const value = nameInput.value.trim();

    // Check if name is empty
    if (!value || value === "") {
      errorDiv.textContent =
        "Attribute name cannot be empty. Please provide a name for this attribute.";
      errorDiv.style.display = "block";
      nameInput.style.borderColor = "#ef4444";
      nameInput.setCustomValidity("Attribute name cannot be empty");
      return false;
    }

    // Clear error if validation passes
    errorDiv.textContent = "";
    errorDiv.style.display = "none";
    nameInput.style.borderColor = "";
    nameInput.setCustomValidity("");
    return true;
  }

  validateAttributeValues(attributeId) {
    const valuesInput = document.querySelector(
      `input[data-attribute-id="${attributeId}"].attribute-values-input`
    );
    if (!valuesInput) return true;

    const errorDiv = valuesInput.parentElement.querySelector(
      ".attribute-values-error"
    );
    if (!errorDiv) return true;

    const value = valuesInput.value;

    // Check if value is empty
    if (!value || value.trim() === "") {
      errorDiv.textContent =
        "Attribute values cannot be empty. Please provide at least one value.";
      errorDiv.style.display = "block";
      valuesInput.style.borderColor = "#ef4444";
      valuesInput.setCustomValidity("Attribute values cannot be empty");
      return false;
    }

    // List of invalid separators - only pipe (|) is allowed
    const invalidSeparators = [
      { char: ",", name: "comma" },
      { char: ";", name: "semicolon" },
      { char: ":", name: "colon" },
      { char: "/", name: "forward slash" },
      { char: "\\", name: "backslash" },
      { char: "&", name: "ampersand" },
      { char: "+", name: "plus sign" },
      { char: "~", name: "tilde" },
      { char: "`", name: "backtick" },
      { char: "#", name: "hash" },
      { char: "@", name: "at sign" },
      { char: "!", name: "exclamation mark" },
      { char: "$", name: "dollar sign" },
      { char: "%", name: "percent sign" },
      { char: "^", name: "caret" },
      { char: "*", name: "asterisk" },
      { char: "(", name: "opening parenthesis" },
      { char: ")", name: "closing parenthesis" },
      { char: "[", name: "opening bracket" },
      { char: "]", name: "closing bracket" },
      { char: "{", name: "opening brace" },
      { char: "}", name: "closing brace" },
      { char: "<", name: "less than" },
      { char: ">", name: "greater than" },
      { char: "?", name: "question mark" },
      { char: '"', name: "double quote" },
      { char: "'", name: "single quote" },
    ];

    // Check for invalid separators
    for (const sep of invalidSeparators) {
      if (value.includes(sep.char)) {
        errorDiv.textContent = `Invalid separator '${sep.char}' (${sep.name}) found. Only pipe (|) is allowed to separate attribute values.`;
        errorDiv.style.display = "block";
        valuesInput.style.borderColor = "#ef4444";
        valuesInput.setCustomValidity("Invalid separator found");
        return false;
      }
    }

    // Check for empty values after splitting (e.g., "||" or "Red||Blue")
    const values = value
      .split("|")
      .map((v) => v.trim())
      .filter((v) => v);
    if (values.length === 0) {
      errorDiv.textContent =
        "Attribute contains only empty values. Please provide valid attribute values.";
      errorDiv.style.display = "block";
      valuesInput.style.borderColor = "#ef4444";
      valuesInput.setCustomValidity("Only empty values found");
      return false;
    }

    // Clear error if validation passes
    errorDiv.textContent = "";
    errorDiv.style.display = "none";
    valuesInput.style.borderColor = "";
    valuesInput.setCustomValidity("");
    return true;
  }

  removeAttribute(attributeId) {
    const attribute = document.querySelector(
      `.attribute-item[data-attribute-id="${attributeId}"]`
    );
    if (attribute) {
      attribute.remove();
      this.updateVariationForms();
    }
  }

  addVariation(attributeValues = {}, dbVariationId = null) {
    const container = document.getElementById("variations-container");
    if (!container) return;

    // Remove empty state if exists
    const emptyState = container.querySelector(".empty-state");
    if (emptyState) {
      emptyState.remove();
    }

    const variationId = ++this.variationCounter;
    const attributes = this.getAttributesData();

    // If no attributes exist, show a message in the variation
    const hasAttributes = attributes.length > 0;

    let attributeFieldsHTML = "";
    if (hasAttributes) {
      attributes.forEach((attr) => {
        const selectedValue = attributeValues[attr.name] || "";
        let optionsHTML = '<option value="">Any ' + attr.name + "</option>";
        attr.values.forEach((val) => {
          const selected = val === selectedValue ? "selected" : "";
          optionsHTML += `<option value="${val}" ${selected}>${val}</option>`;
        });

        attributeFieldsHTML += `
          <div class="form-group">
            <label>${attr.name}</label>
            <select name="variations[${variationId}][attributes][${attr.name}]" class="variation-attribute-select">
              ${optionsHTML}
            </select>
          </div>
        `;
      });
    } else {
      attributeFieldsHTML = `
        <div class="form-group" style="grid-column: 1 / -1;">
          <div style="padding: 1rem; background: #fef3c7; border: 1px solid #fbbf24; border-radius: 6px; color: #92400e;">
            <i class="fas fa-info-circle"></i> <strong>Note:</strong> Add attributes first to define what makes each variation unique (e.g., Size, Color). Or leave blank to create a generic variation.
          </div>
        </div>
      `;
    }

    const variationHTML = `
      <div class="variation-item" data-variation-id="${variationId}" ${
      dbVariationId ? `data-db-variation-id="${dbVariationId}"` : ""
    } style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 1rem; margin-bottom: 1rem; background: #ffffff;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; cursor: pointer;" onclick="variableProductManager.toggleVariation(${variationId})">
          <h4 style="margin: 0; color: #1e293b;">
            <i class="fas fa-cube"></i> Variation #${variationId}
            <small class="variation-description" style="color: #64748b; font-weight: normal;"></small>
          </h4>
          <div style="display: flex; gap: 0.5rem; align-items: center;">
            <label style="margin: 0;">
              <input type="checkbox" name="variations[${variationId}][enabled]" value="1" checked>
              Enabled
            </label>
            ${dbVariationId ? `<button type="button" class="btn btn-primary btn-sm" onclick="event.stopPropagation(); variableProductManager.showVariationDetails(${dbVariationId})">
              <i class="fas fa-info-circle"></i> Details
            </button>` : ''}
            <button type="button" class="btn btn-danger btn-sm" onclick="event.stopPropagation(); variableProductManager.removeVariation(${variationId})">
              <i class="fas fa-trash"></i> Remove
            </button>
            <i class="fas fa-chevron-down toggle-icon"></i>
          </div>
        </div>

        <div class="variation-content" style="display: none;">
          ${
            dbVariationId
              ? `<input type="hidden" name="variations[${variationId}][id]" value="${dbVariationId}">`
              : ""
          }
          <input type="hidden" name="variations[${variationId}][woocommerce_variation_id]" class="woocommerce-variation-id" value="">
          ${
            attributeFieldsHTML
              ? '<div class="form-row">' + attributeFieldsHTML + "</div>"
              : ""
          }

          <div class="form-row">
            <div class="form-group">
              <label>SKU</label>
              <input type="text" name="variations[${variationId}][sku]" placeholder="Variation SKU">
            </div>
            <div class="form-group">
              <label>Regular Price</label>
              <input type="number" step="0.01" name="variations[${variationId}][regular_price]" placeholder="0.00" class="variation-regular-price">
              <div class="variation-regular-price-error" style="color: #ef4444; font-size: 0.875rem; margin-top: 0.25rem; display: none;"></div>
            </div>
            <div class="form-group">
              <label>Sale Price</label>
              <input type="number" step="0.01" name="variations[${variationId}][sale_price]" placeholder="0.00" class="variation-sale-price">
              <small class="form-text">Must be less than regular price. Sale schedule inherited from parent product.</small>
              <div class="variation-sale-price-error" style="color: #ef4444; font-size: 0.875rem; margin-top: 0.25rem; display: none;"></div>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Stock Quantity *</label>
              <input type="number" name="variations[${variationId}][stock_quantity]" value="0" required>
            </div>
            <div class="form-group">
              <label>Stock Status</label>
              <select name="variations[${variationId}][stock_status]">
                <option value="instock">In Stock</option>
                <option value="outofstock">Out of Stock</option>
                <option value="onbackorder">On Backorder</option>
              </select>
            </div>
            <div class="form-group">
              <label>Allow Backorders</label>
              <select name="variations[${variationId}][backorders]">
                <option value="no">Do not allow</option>
                <option value="notify">Allow, but notify customer</option>
                <option value="yes">Allow</option>
              </select>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Low Stock Threshold</label>
              <input type="number" name="variations[${variationId}][low_stock_amount]" min="0" max="999999" placeholder="Leave empty for default">
              <small class="form-text">Set a custom low stock threshold for this variation</small>
            </div>
            <div class="form-group" style="display: flex; align-items: center; padding-top: 1.5rem;">
              <label style="margin: 0;">
                <input type="checkbox" name="variations[${variationId}][enable_low_stock_alert]" value="1">
                Enable low stock alerts for this variation
              </label>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Weight (kg)</label>
              <input type="number" step="0.01" name="variations[${variationId}][weight]" placeholder="0.00">
            </div>
            <div class="form-group">
              <label>Length (cm)</label>
              <input type="number" step="0.01" name="variations[${variationId}][length]" placeholder="0.00">
            </div>
            <div class="form-group">
              <label>Width (cm)</label>
              <input type="number" step="0.01" name="variations[${variationId}][width]" placeholder="0.00">
            </div>
            <div class="form-group">
              <label>Height (cm)</label>
              <input type="number" step="0.01" name="variations[${variationId}][height]" placeholder="0.00">
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Shipping Class</label>
              ${this.renderShippingClassSelect(variationId)}
            </div>
            <div class="form-group">
              <label>Tax Class</label>
              ${this.renderTaxClassSelect(variationId)}
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Variation Image</label>
              <input type="file" name="variations[${variationId}][image_file]" accept="image/*" class="variation-image-upload" data-variation-id="${variationId}">
              <input type="hidden" name="variations[${variationId}][image]" class="variation-image-url">
              <div class="variation-image-preview" style="margin-top: 0.5rem;"></div>
            </div>
            <div class="form-group"></div>
          </div>

          <div class="form-group">
            <label>Description</label>
            <textarea name="variations[${variationId}][description]" rows="2" placeholder="Optional variation description"></textarea>
          </div>
        </div>
      </div>
    `;

    container.insertAdjacentHTML("beforeend", variationHTML);

    // Add event listeners to attribute selects to update description
    const variation = document.querySelector(
      `.variation-item[data-variation-id="${variationId}"]`
    );
    if (variation) {
      const attributeSelects = variation.querySelectorAll(
        ".variation-attribute-select"
      );
      attributeSelects.forEach((select) => {
        select.addEventListener("change", () => {
          this.updateVariationDescription(variationId);
        });
      });
    }

    this.updateVariationDescription(variationId);

    // Add image upload handler
    const imageUpload = variation.querySelector(".variation-image-upload");
    if (imageUpload) {
      imageUpload.addEventListener("change", (e) =>
        this.handleVariationImageUpload(e, variationId)
      );
    }

    // Add price validation
    const salePriceInput = variation.querySelector(
      `[name="variations[${variationId}][sale_price]"]`
    );
    const regularPriceInput = variation.querySelector(
      `[name="variations[${variationId}][regular_price]"]`
    );
    const salePriceError = variation.querySelector(
      ".variation-sale-price-error"
    );
    const regularPriceError = variation.querySelector(
      ".variation-regular-price-error"
    );

    if (salePriceInput && regularPriceInput) {
      // Validate regular price
      const validateRegularPrice = () => {
        const regularPrice = parseFloat(regularPriceInput.value);

        // Clear all validation states (both error and valid)
        regularPriceInput.classList.remove("invalid", "error", "has-error", "valid", "has-success");
        regularPriceInput.setCustomValidity("");
        if (regularPriceError) {
          regularPriceError.textContent = "";
          regularPriceError.style.display = "none";
        }

        // Validate that regular price is provided and greater than 0
        if (
          !regularPriceInput.value ||
          regularPriceInput.value.trim() === "" ||
          isNaN(regularPrice) ||
          regularPrice <= 0
        ) {
          const errorMsg =
            "Regular price is required and must be greater than 0";
          regularPriceInput.classList.add("invalid", "error", "has-error");
          regularPriceInput.setCustomValidity(errorMsg);
          if (regularPriceError) {
            regularPriceError.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${errorMsg}`;
            regularPriceError.style.display = "block";
          }
          return false;
        }

        return true;
      };

      // Validate sale price is less than regular price
      const validateSalePrice = () => {
        const salePrice = parseFloat(salePriceInput.value);
        const regularPrice = parseFloat(regularPriceInput.value);

        // Clear all validation states (both error and valid)
        salePriceInput.classList.remove("invalid", "error", "has-error", "valid", "has-success");
        salePriceInput.setCustomValidity("");
        if (salePriceError) {
          salePriceError.textContent = "";
          salePriceError.style.display = "none";
        }

        // Validate sale price is less than regular price (only if both have values)
        if (salePrice && regularPrice && salePrice >= regularPrice) {
          const errorMsg = "Sale price must be less than regular price";
          salePriceInput.classList.add("invalid", "error", "has-error");
          salePriceInput.setCustomValidity(errorMsg);
          if (salePriceError) {
            salePriceError.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${errorMsg}`;
            salePriceError.style.display = "block";
          }
          return false;
        }

        return true;
      };

      const validateAllPrices = () => {
        validateRegularPrice();
        validateSalePrice();
      };

      regularPriceInput.addEventListener("input", validateAllPrices);
      regularPriceInput.addEventListener("blur", validateRegularPrice);
      salePriceInput.addEventListener("input", validateSalePrice);

      // Trigger validation immediately if field already has a value
      if (regularPriceInput.value || salePriceInput.value) {
        validateAllPrices();
      }
    }
  }

  handleVariationImageUpload(event, variationId) {
    const file = event.target.files[0];
    if (!file) return;

    const variation = document.querySelector(
      `.variation-item[data-variation-id="${variationId}"]`
    );
    if (!variation) return;

    const preview = variation.querySelector(".variation-image-preview");
    const hiddenInput = variation.querySelector(".variation-image-url");

    // Show preview
    const reader = new FileReader();
    reader.onload = function (e) {
      preview.innerHTML = `
        <img src="${e.target.result}" style="max-width: 100px; max-height: 100px; border-radius: 4px; border: 1px solid #e2e8f0;">
        <button type="button" onclick="variableProductManager.clearVariationImage(${variationId})" class="btn-sm" style="margin-left: 0.5rem; background: #ef4444; color: white;">
          <i class="fas fa-times"></i>
        </button>
      `;
    };
    reader.readAsDataURL(file);
  }

  clearVariationImage(variationId) {
    const variation = document.querySelector(
      `.variation-item[data-variation-id="${variationId}"]`
    );
    if (!variation) return;

    const fileInput = variation.querySelector(".variation-image-upload");
    const preview = variation.querySelector(".variation-image-preview");
    const hiddenInput = variation.querySelector(".variation-image-url");

    if (fileInput) fileInput.value = "";
    if (preview) preview.innerHTML = "";
    if (hiddenInput) hiddenInput.value = "";
  }

  removeVariation(variationId) {
    const variation = document.querySelector(
      `.variation-item[data-variation-id="${variationId}"]`
    );
    if (variation) {
      variation.remove();
    }

    // Show empty state if no variations left
    const container = document.getElementById("variations-container");
    if (container && container.children.length === 0) {
      container.innerHTML = `
        <div class="empty-state" style="padding: 3rem; text-align: center; color: #64748b;">
          <i class="fas fa-cubes" style="font-size: 3rem; opacity: 0.3; margin-bottom: 1rem;"></i>
          <p>No variations yet. Add attributes first, then generate or add variations manually.</p>
        </div>
      `;
    }
  }

  renderShippingClassSelect(variationId) {
    // Check if shipping classes are available from the backend
    if (
      typeof window.shippingClasses !== "undefined" &&
      window.shippingClasses.length > 0
    ) {
      let optionsHTML = '<option value="">No shipping class</option>';
      window.shippingClasses.forEach((shippingClass) => {
        // Handle both object and string formats
        const value =
          typeof shippingClass === "object"
            ? shippingClass.slug || shippingClass.id
            : shippingClass;
        const label =
          typeof shippingClass === "object"
            ? shippingClass.name || shippingClass.slug
            : shippingClass;
        optionsHTML += `<option value="${value}">${label}</option>`;
      });
      return `<select name="variations[${variationId}][shipping_class]">${optionsHTML}</select>`;
    } else {
      // Fallback to text input if no shipping classes available
      return `<input type="text" name="variations[${variationId}][shipping_class]" placeholder="e.g., standard, express">`;
    }
  }

  renderTaxClassSelect(variationId) {
    if (
      typeof window.taxClasses !== "undefined" &&
      window.taxClasses &&
      window.taxClasses.length > 0
    ) {
      let optionsHTML =
        '<option value="">Standard (inherits from parent)</option>';
      window.taxClasses.forEach((taxClass) => {
        // Handle both object and string formats
        const value =
          typeof taxClass === "object" ? taxClass.slug || "" : taxClass;
        const label =
          typeof taxClass === "object"
            ? taxClass.name || taxClass.slug
            : taxClass;
        // Skip "Standard" if it's explicitly in the list since we already added it
        if (value === "" && label === "Standard") return;
        optionsHTML += `<option value="${value}">${label}</option>`;
      });
      return `<select name="variations[${variationId}][tax_class]">${optionsHTML}</select>`;
    } else {
      // Fallback to select with just standard option
      return `<select name="variations[${variationId}][tax_class]"><option value="">Standard (inherits from parent)</option></select>`;
    }
  }

  renderSupplierSelect(variationId) {
    if (typeof window.suppliers === "undefined" || !window.suppliers) {
      return (
        '<select name="variations[' +
        variationId +
        '][supplier_id]"><option value="">No suppliers available</option></select>'
      );
    }

    let options = '<option value="">Select Supplier</option>';
    window.suppliers.forEach((supplier) => {
      options += `<option value="${supplier.id}">${supplier.name}</option>`;
    });

    return `<select name="variations[${variationId}][supplier_id]" class="variation-supplier-select">${options}</select>`;
  }

  toggleVariation(variationId) {
    const variation = document.querySelector(
      `.variation-item[data-variation-id="${variationId}"]`
    );
    if (!variation) return;

    const content = variation.querySelector(".variation-content");
    const icon = variation.querySelector(".toggle-icon");

    if (content.style.display === "none" || content.style.display === "") {
      content.style.display = "block";
      icon.classList.remove("fa-chevron-down");
      icon.classList.add("fa-chevron-up");
    } else {
      content.style.display = "none";
      icon.classList.remove("fa-chevron-up");
      icon.classList.add("fa-chevron-down");
    }
  }

  updateVariationDescription(variationId) {
    const variation = document.querySelector(
      `.variation-item[data-variation-id="${variationId}"]`
    );
    if (!variation) return;

    const descriptionElement = variation.querySelector(
      ".variation-description"
    );
    const attributeSelects = variation.querySelectorAll(
      ".variation-attribute-select"
    );

    let description = [];
    attributeSelects.forEach((select) => {
      if (select.value && select.value !== "") {
        // Extract attribute name from the select's name attribute
        const match = select.name.match(/\[attributes\]\[([^\]]+)\]/);
        if (match) {
          const attrName = match[1];
          description.push(`${attrName}: ${select.value}`);
        }
      }
    });

    if (descriptionElement) {
      descriptionElement.innerHTML =
        description.length > 0
          ? " - " + description.join(" | ")
          : " - Configure attributes below";
    }
  }

  getAttributesData() {
    const attributes = [];
    const attributeItems = document.querySelectorAll(".attribute-item");

    attributeItems.forEach((item) => {
      const nameInput = item.querySelector(".attribute-name-input");
      const valuesInput = item.querySelector(".attribute-values-input");
      const variationCheckbox = item.querySelector(
        'input[name*="[variation]"]'
      );

      if (
        nameInput &&
        valuesInput &&
        variationCheckbox &&
        variationCheckbox.checked
      ) {
        const name = nameInput.value.trim();
        const valuesStr = valuesInput.value.trim();

        if (name && valuesStr) {
          const values = valuesStr
            .split("|")
            .map((v) => v.trim())
            .filter((v) => v);
          if (values.length > 0) {
            attributes.push({ name, values });
          }
        }
      }
    });

    return attributes;
  }

  async generateVariations() {
    const attributes = this.getAttributesData();

    if (attributes.length === 0) {
      Swal.fire({
        title: "No Attributes Found",
        text: 'Please add at least one attribute marked as "Used for variations" before generating variations.',
        icon: "warning",
        confirmButtonText: "OK",
      });
      return;
    }

    // Confirm with user
    const totalCombinations = attributes.reduce(
      (total, attr) => total * attr.values.length,
      1
    );

    if (totalCombinations > 50) {
      const result = await Swal.fire({
        title: "Large Number of Variations",
        text: `This will generate ${totalCombinations} variations. This might take a moment. Continue?`,
        icon: "question",
        showCancelButton: true,
        confirmButtonText: "Yes, continue",
        cancelButtonText: "Cancel",
        reverseButtons: true,
      });

      if (!result.isConfirmed) {
        return;
      }
    }

    // Clear existing variations
    const container = document.getElementById("variations-container");
    if (container) {
      container.innerHTML = "";
    }

    // Generate all combinations
    const combinations = this.generateCombinations(attributes);
    combinations.forEach((combo) => {
      this.addVariation(combo);
    });

    // Show success message with SweetAlert
    Swal.fire({
      title: "Success!",
      text: `Successfully generated ${combinations.length} variation${
        combinations.length !== 1 ? "s" : ""
      }!`,
      icon: "success",
      confirmButtonText: "OK",
      timer: 3000,
      timerProgressBar: true,
    });
  }

  generateCombinations(attributes, index = 0, current = {}) {
    if (index === attributes.length) {
      return [{ ...current }];
    }

    const combinations = [];
    const attr = attributes[index];

    attr.values.forEach((value) => {
      const next = { ...current, [attr.name]: value };
      const results = this.generateCombinations(attributes, index + 1, next);
      combinations.push(...results);
    });

    return combinations;
  }

  updateVariationForms() {
    // Update all existing variations with new attribute fields
    const variations = document.querySelectorAll(".variation-item");
    variations.forEach((variation) => {
      const variationId = variation.dataset.variationId;
      // You could refresh the variation form here if needed
    });
  }

  showVariationDetails(variationId) {
    // Open the variation details modal
    if (window.openVariationDetails) {
      window.openVariationDetails(variationId);
    }
  }
}

// Initialize the manager
let variableProductManager;
if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", () => {
    variableProductManager = new VariableProductManager();
  });
} else {
  variableProductManager = new VariableProductManager();
}
