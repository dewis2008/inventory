document.addEventListener("DOMContentLoaded", function () {
  new SearchHandler({
    formId: "searchForm",
    inputId: "searchMovements",
    searchEndpoint: "/inventory/public/stock-movements/search-ajax", // Use full path
    updateCallback: function (data) {
      updateTableView(data.movements);
      updateGridView(data.movements);
      updatePagination(data.pagination);
    },
  });
});

function updateTableView(movements) {
  const tbody = document.querySelector(".movements-table tbody");
  if (!tbody) return;

  tbody.innerHTML = movements
    .map(
      (movement) => `
        <tr>
            <td>${SearchHandler.escapeHtml(movement.product_name)}</td>
            <td>
                <span class="movement-type ${movement.type}">
                    ${SearchHandler.escapeHtml(
                      movement.type.charAt(0).toUpperCase() +
                        movement.type.slice(1)
                    )}
                </span>
            </td>
            <td>${movement.quantity}</td>
            <td>${SearchHandler.escapeHtml(movement.reference || "")}</td>
            <td>${new Date(movement.created_at).toLocaleString()}</td>
            <td>${SearchHandler.escapeHtml(movement.notes || "")}</td>
        </tr>
    `
    )
    .join("");
}

function updateGridView(movements) {
  const grid = document.querySelector(".movements-grid");
  if (!grid) return;

  grid.innerHTML = movements
    .map(
      (movement) => `
        <div class="movement-card">
            <div class="movement-header ${movement.type}">
                <span class="movement-type">
                    <i class="fas fa-${
                      movement.type === "in" ? "arrow-down" : "arrow-up"
                    }"></i>
                    ${SearchHandler.escapeHtml(
                      movement.type.charAt(0).toUpperCase() +
                        movement.type.slice(1)
                    )}
                </span>
                <span class="movement-date">
                    ${new Date(movement.created_at).toLocaleDateString()}
                </span>
            </div>
            <div class="movement-content">
                <h3>${SearchHandler.escapeHtml(movement.product_name)}</h3>
                <p class="movement-quantity">
                    ${movement.type === "in" ? "+" : "-"}${
        movement.quantity
      } units
                </p>
                <p class="movement-reference">${SearchHandler.escapeHtml(
                  movement.reference || ""
                )}</p>
                <p class="movement-notes">${SearchHandler.escapeHtml(
                  movement.notes || ""
                )}</p>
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
