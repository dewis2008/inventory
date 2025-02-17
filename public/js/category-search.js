document.addEventListener("DOMContentLoaded", function () {
  new SearchHandler({
    formId: "searchForm",
    inputId: "searchCategories",
    searchEndpoint: "categories/search-ajax",
    updateCallback: function (data) {
      updateTableView(data.categories);
      updateGridView(data.categories);
      updatePagination(data.pagination);
    },
  });
});

function updateTableView(categories) {
  const tbody = document.querySelector(".categories-table tbody");
  if (!tbody) return;

  tbody.innerHTML = categories
    .map(
      (category) => `
        <tr class="${category.status === "inactive" ? "inactive" : ""}">
            <td><input type="checkbox" class="category-checkbox" value="${SearchHandler.escapeHtml(
              category.id
            )}"></td>
            <td class="category-image">
                <img src="${SearchHandler.escapeHtml(
                  category.image || "https://placehold.co/300x300"
                )}" 
                     alt="${SearchHandler.escapeHtml(category.name)}">
            </td>
            <td>${SearchHandler.escapeHtml(category.name)}</td>
            <td class="description">${SearchHandler.escapeHtml(
              category.description
            )}</td>
            <td class="product-count-cell">
                <span class="product-count">
                    <i class="fas fa-box"></i> ${category.product_count}
                </span>
            </td>
            <td>
                <span class="status-badge ${SearchHandler.escapeHtml(
                  category.status
                )}">
                    ${SearchHandler.escapeHtml(
                      category.status.charAt(0).toUpperCase() +
                        category.status.slice(1)
                    )}
                </span>
            </td>
            <td>
                <a href="/inventory/public/categories/edit/${
                  category.id
                }" class="btn btn-small">
                    <i class="fas fa-edit"></i> Edit
                </a>
            </td>
        </tr>
    `
    )
    .join("");
}

function updateGridView(categories) {
  const grid = document.querySelector(".categories-grid");
  if (!grid) return;

  grid.innerHTML = categories
    .map(
      (category) => `
        <div class="category-card ${
          category.status === "inactive" ? "inactive" : ""
        }">
            <div class="category-image">
                <img src="${SearchHandler.escapeHtml(
                  category.image || "https://placehold.co/300x300"
                )}" 
                     alt="${SearchHandler.escapeHtml(category.name)}">
            </div>
            <div class="category-info">
                <h3>${SearchHandler.escapeHtml(category.name)}</h3>
                <p>${SearchHandler.escapeHtml(category.description)}</p>
                <div class="category-meta">
                    <span class="status-badge ${SearchHandler.escapeHtml(
                      category.status
                    )}">
                        ${SearchHandler.escapeHtml(
                          category.status.charAt(0).toUpperCase() +
                            category.status.slice(1)
                        )}
                    </span>
                </div>
                <p class="product-count">Products: ${category.product_count}</p>
                <a href="/inventory/public/categories/edit/${
                  category.id
                }" class="btn btn-small">
                    <i class="fas fa-edit"></i> Edit Category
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
