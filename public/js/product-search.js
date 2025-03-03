document.addEventListener("DOMContentLoaded", function () {
  // Initialize the search handler
  window.searchHandler = new SearchHandler({
    formId: "searchForm",
    inputId: "searchProducts",
    // Fix the search endpoint to use the full path:
    searchEndpoint: "/inventory/public/products/search-ajax", // Use full path
    updateCallback: function (data) {
      // Update the table view with search results
      if (typeof updateTableView === "function") {
        updateTableView(data.products);
      }

      // Update the grid view with search results
      if (typeof updateGridView === "function") {
        updateGridView(data.products);
      }

      // Update pagination
      if (data.pagination) {
        const paginationContainer = document.querySelector(".pagination");
        if (paginationContainer) {
          paginationContainer.innerHTML = data.pagination;
          // Rebind pagination events after updating
          if (window.filterManager) {
            window.filterManager.bindPaginationEvents();
          }
        }
      }
    },
    // Preserve these parameters in search queries
    preserveParams: [
      "per_page",
      "show_active",
      "show_inactive",
      "stock_status",
    ],
  });
});

function updateTableView(products) {
  const tbody = document.querySelector(".products-table tbody");
  if (!tbody) return;

  tbody.innerHTML = products
    .map(
      (product) => `
        <tr class="${
          product.status === "inactive" ? "inactive" : ""
        }" data-product-id="${product.id}">
            <td class="product-image">
                <img src="${SearchHandler.escapeHtml(
                  product.image || "https://placehold.co/300x300"
                )}" 
                     alt="${SearchHandler.escapeHtml(product.name)}">
            </td>
            <td>${SearchHandler.escapeHtml(product.name)}</td>
            <td>${SearchHandler.escapeHtml(product.category_name)}</td>
            <td><span class="sku">${SearchHandler.escapeHtml(
              product.sku
            )}</span></td>
            <td>${SearchHandler.escapeHtml(
              product.supplier_name || "No Supplier"
            )}</td>
            <td class="price">$${Number(product.price).toFixed(2)}</td>
            <td class="stock-cell">
                <span class="stock-badge ${
                  product.stock <= 25
                    ? "low-stock"
                    : product.stock <= 50
                    ? "medium-stock"
                    : ""
                }">
                    <i class="fas fa-box"></i> ${product.stock}
                    ${
                      product.stock <= 25
                        ? '<span class="reorder-warning">Low Stock</span>'
                        : product.stock <= 50
                        ? '<span class="medium-warning">Medium Stock</span>'
                        : '<span class="instock-warning">In Stock</span>'
                    }
                </span>
            </td>
            <td>
                <span class="status-badge ${SearchHandler.escapeHtml(
                  product.status
                )}">
                    ${SearchHandler.escapeHtml(
                      product.status.charAt(0).toUpperCase() +
                        product.status.slice(1)
                    )}
                </span>
            </td>
            <td>
                <a href="/inventory/public/products/edit/${
                  product.id
                }" class="btn btn-small">
                    <i class="fas fa-edit"></i> Edit
                </a>
            </td>
        </tr>
    `
    )
    .join("");

  updateStockBars();
}

function updateGridView(products) {
  const grid = document.querySelector(".products-grid");
  if (!grid) return;

  grid.innerHTML = products
    .map(
      (product) => `
        <div class="product-card ${
          product.status === "inactive" ? "inactive" : ""
        }" data-product-id="${product.id}">
          <div class="checkmark"></div>
          <div class="product-image">
            <img src="${SearchHandler.escapeHtml(
              product.image || "https://placehold.co/300x300"
            )}" 
              alt="${SearchHandler.escapeHtml(product.name)}">
          </div>
          <div class="product-info">
            <span class="product-category">${SearchHandler.escapeHtml(
              product.category_name
            )}</span>
            <h3>${SearchHandler.escapeHtml(product.name)}</h3>
            <div class="product-meta">
              <span class="sku">SKU: ${SearchHandler.escapeHtml(
                product.sku
              )}</span>
              <span class="price">$${Number(product.price).toFixed(2)}</span>
            </div>
            <p>${SearchHandler.escapeHtml(product.description || "")}</p>
            <div class="inventory-status">
              <div class="stock-bar">
                <div class="stock-level" data-stock="${product.stock}"></div>
              </div>
              <div class="stock-info">
                <span class="stock-count">${product.stock} in stock</span>
                <span class="stock-status-text">
                  ${
                    product.stock <= 25
                      ? '<span class="reorder-warning">Low Stock</span>'
                      : product.stock <= 50
                      ? '<span class="medium-warning">Medium Stock</span>'
                      : '<span class="instock-warning">In Stock</span>'
                  }
                </span>
              </div>
            </div>
            <a href="/inventory/public/products/edit/${
              product.id
            }" class="btn btn-small">
              <i class="fas fa-edit"></i> Edit Product
            </a>
          </div>
        </div>
      `
    )
    .join("");

  // Update stock bars after grid is updated
  updateStockBars();
}

// Update checkbox handlers to work with both views
function initCheckboxHandlers() {
  const selectAll = document.getElementById("select-all");
  const productCheckboxes = document.getElementsByClassName("product-checkbox");
  const bulkDeleteBtn = document.getElementById("bulk-delete");

  // Toggle all checkboxes
  if (selectAll) {
    selectAll.addEventListener("change", function () {
      Array.from(productCheckboxes).forEach((checkbox) => {
        checkbox.checked = this.checked;
      });
      updateBulkDeleteButton();
    });
  }

  // Handle individual checkbox changes
  Array.from(productCheckboxes).forEach((checkbox) => {
    checkbox.addEventListener("change", function () {
      updateBulkDeleteButton();
      if (selectAll) {
        selectAll.checked = Array.from(productCheckboxes).every(
          (cb) => cb.checked
        );
      }
    });
  });
}

function updatePagination(paginationHtml) {
  const paginationContainer = document.querySelector(".pagination");
  if (paginationContainer) {
    paginationContainer.innerHTML = paginationHtml;
  }
}
