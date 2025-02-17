document.addEventListener("DOMContentLoaded", function () {
  new SearchHandler({
    formId: "searchForm",
    inputId: "searchProducts",
    searchEndpoint: "products/search-ajax",
    updateCallback: function (data) {
      updateTableView(data.products);
      updateGridView(data.products);
      updatePagination(data.pagination);
    },
  });
});

function updateTableView(products) {
  const tbody = document.querySelector(".products-table tbody");
  if (!tbody) return;

  tbody.innerHTML = products
    .map(
      (product) => `
        <tr class="${product.status === "inactive" ? "inactive" : ""}">
            <td><input type="checkbox" class="product-checkbox" value="${SearchHandler.escapeHtml(
              product.id
            )}"></td>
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
        }">
          <div class="product-checkbox-wrapper">
            <input type="checkbox" class="product-checkbox" value="${SearchHandler.escapeHtml(
              product.id
            )}" 
              onchange="updateBulkDeleteButton()">
          </div>
          <div class="product-image">
            <img src="${SearchHandler.escapeHtml(
              product.image || "https://placehold.co/300x300"
            )}" 
              alt="${SearchHandler.escapeHtml(product.name)}">
          </div>
          <!-- Rest of your card content -->
        </div>
      `
    )
    .join("");

  // Reinitialize checkbox handlers
  initCheckboxHandlers();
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
