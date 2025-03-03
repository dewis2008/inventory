document.addEventListener("DOMContentLoaded", function () {
  new SearchHandler({
    formId: "searchForm",
    inputId: "searchSuppliers",
    searchEndpoint: "/inventory/public/suppliers/search-ajax", // Use full path
    updateCallback: function (data) {
      updateTableView(data.suppliers);
      updateGridView(data.suppliers);
      updatePagination(data.pagination);
    },
  });

  // Initialize rows per page separately to ensure proper order
  new RowsPerPage({
    storagePrefix: "supplier",
    onChange: function () {
      const searchInput = document.getElementById("searchSuppliers");
      if (searchInput) {
        const event = new Event("input");
        searchInput.dispatchEvent(event);
      }
    },
  });
});

function updateTableView(suppliers) {
  const tbody = document.querySelector(".suppliers-table tbody");
  if (!tbody) return;

  tbody.innerHTML = suppliers
    .map(
      (supplier) => `
        <tr class="${supplier.status === "inactive" ? "inactive" : ""}">
            <td class="supplier-logo">
                <img src="${SearchHandler.escapeHtml(
                  supplier.logo || "https://placehold.co/300x300"
                )}" 
                     alt="${SearchHandler.escapeHtml(supplier.name)}">
            </td>
            <td>${SearchHandler.escapeHtml(supplier.name)}</td>
            <td>${SearchHandler.escapeHtml(supplier.email)}</td>
            <td>${SearchHandler.escapeHtml(supplier.phone)}</td>
            <td class="product-count-cell">
                <span class="product-count">
                    <i class="fas fa-box"></i> ${supplier.product_count}
                </span>
            </td>
            <td>
                <span class="status-badge ${SearchHandler.escapeHtml(
                  supplier.status
                )}">
                    ${SearchHandler.escapeHtml(
                      supplier.status.charAt(0).toUpperCase() +
                        supplier.status.slice(1)
                    )}
                </span>
            </td>
            <td>
                <a href="/inventory/public/suppliers/edit/${
                  supplier.id
                }" class="btn btn-small">
                    <i class="fas fa-edit"></i> Edit
                </a>
            </td>
        </tr>
    `
    )
    .join("");
}

function updateGridView(suppliers) {
  const grid = document.querySelector(".suppliers-grid");
  if (!grid) return;

  grid.innerHTML = suppliers
    .map(
      (supplier) => `
        <div class="supplier-card ${
          supplier.status === "inactive" ? "inactive" : ""
        }">
            <div class="supplier-logo">
                <img src="${SearchHandler.escapeHtml(
                  supplier.logo || "https://placehold.co/300x300"
                )}" 
                     alt="${SearchHandler.escapeHtml(supplier.name)}">
            </div>
            <div class="supplier-info">
                <h3>${SearchHandler.escapeHtml(supplier.name)}</h3>
                <div class="supplier-details">
                    <p><i class="fas fa-envelope"></i> ${SearchHandler.escapeHtml(
                      supplier.email
                    )}</p>
                    <p><i class="fas fa-phone"></i> ${SearchHandler.escapeHtml(
                      supplier.phone
                    )}</p>
                </div>
                <div class="supplier-meta">
                    <span class="product-count">
                        <i class="fas fa-box"></i> ${supplier.product_count}
                    </span>
                    <span class="status-badge ${SearchHandler.escapeHtml(
                      supplier.status
                    )}">
                        ${SearchHandler.escapeHtml(
                          supplier.status.charAt(0).toUpperCase() +
                            supplier.status.slice(1)
                        )}
                    </span>
                </div>
                <a href="/inventory/public/suppliers/edit/${
                  supplier.id
                }" class="btn btn-small suppliers-btn">
                    <i class="fas fa-edit"></i> Edit Supplier
                </a>
            </div>
        </div>
    `
    )
    .join("");
}

function updatePagination(paginationHtml) {
  const paginationContainer = document.querySelector(".pagination");
  if (paginationContainer) {
    paginationContainer.innerHTML = paginationHtml;
  }
}
