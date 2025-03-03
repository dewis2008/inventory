/**
 * Updates the table view with new product data from AJAX request
 * @param {Array} products - The array of products to display
 */
function updateTableView(products) {
  const tableBody = document.querySelector(".products-table tbody");
  if (!tableBody) return;

  // Clear existing rows
  tableBody.innerHTML = "";

  // Add new rows
  products.forEach((product) => {
    const row = document.createElement("tr");
    row.dataset.productId = product.id;
    if ((product.status || "active") === "inactive") {
      row.classList.add("inactive");
    }

    // Create image cell
    const imageCell = document.createElement("td");
    imageCell.className = "product-image";

    // Add selection indicator
    const selectionIndicator = document.createElement("div");
    selectionIndicator.className = "selection-indicator";
    selectionIndicator.innerHTML = '<i class="fas fa-check"></i>';
    imageCell.appendChild(selectionIndicator);

    // Add product image
    const img = document.createElement("img");
    img.src = product.image || "https://placehold.co/300x300";
    img.alt = product.name;
    imageCell.appendChild(img);

    // Create name cell
    const nameCell = document.createElement("td");
    nameCell.textContent = product.name;

    // Create category cell
    const categoryCell = document.createElement("td");
    categoryCell.textContent = product.category_name;

    // Create SKU cell
    const skuCell = document.createElement("td");
    const skuSpan = document.createElement("span");
    skuSpan.className = "sku";
    skuSpan.textContent = product.sku;
    skuCell.appendChild(skuSpan);

    // Create supplier cell
    const supplierCell = document.createElement("td");
    supplierCell.textContent = product.supplier_name || "No Supplier";

    // Create price cell
    const priceCell = document.createElement("td");
    priceCell.className = "price";
    priceCell.textContent = `$${parseFloat(product.price).toFixed(2)}`;

    // Create stock cell
    const stockCell = document.createElement("td");
    stockCell.className = "stock-cell";

    const stockBadge = document.createElement("span");
    stockBadge.className = "stock-badge";
    if (product.stock <= 25) {
      stockBadge.classList.add("low-stock");
    } else if (product.stock <= 50) {
      stockBadge.classList.add("medium-stock");
    }

    stockBadge.innerHTML = `<i class="fas fa-box"></i> ${product.stock || 0}`;

    if (product.stock <= 25) {
      stockBadge.innerHTML += '<span class="reorder-warning">Low Stock</span>';
    } else if (product.stock <= 50) {
      stockBadge.innerHTML +=
        '<span class="medium-warning">Medium Stock</span>';
    } else {
      stockBadge.innerHTML += '<span class="instock-warning">In Stock</span>';
    }

    stockCell.appendChild(stockBadge);

    // Create status cell
    const statusCell = document.createElement("td");
    const statusBadge = document.createElement("span");
    statusBadge.className = `status-badge ${product.status}`;
    statusBadge.textContent =
      product.status.charAt(0).toUpperCase() + product.status.slice(1);
    statusCell.appendChild(statusBadge);

    // Create actions cell
    const actionsCell = document.createElement("td");
    actionsCell.innerHTML = `
      <a href="/inventory/public/products/edit/${product.id}" class="btn btn-small">
        <i class="fas fa-edit"></i> Edit
      </a>
    `;

    // Append all cells to row
    row.appendChild(imageCell);
    row.appendChild(nameCell);
    row.appendChild(categoryCell);
    row.appendChild(skuCell);
    row.appendChild(supplierCell);
    row.appendChild(priceCell);
    row.appendChild(stockCell);
    row.appendChild(statusCell);
    row.appendChild(actionsCell);

    // Add the row to table
    tableBody.appendChild(row);
  });

  // Re-initialize stock bars if needed
  if (typeof initializeStockBars === "function") {
    initializeStockBars();
  }

  // Re-apply selection if in selection mode
  if (
    window.selectionManager &&
    window.selectionManager.isSelectionMode &&
    window.selectionManager.isSelectionMode()
  ) {
    window.selectionManager.refreshSelectionUI();
  }
}

/**
 * Updates the grid view with new product data from AJAX request
 * @param {Array} products - The array of products to display
 */
function updateGridView(products) {
  const gridContainer = document.querySelector(".products-grid");
  if (!gridContainer) return;

  // Clear existing cards
  gridContainer.innerHTML = "";

  // Add new cards
  products.forEach((product) => {
    const card = document.createElement("div");
    card.className = "product-card";
    card.dataset.productId = product.id;

    if ((product.status || "active") === "inactive") {
      card.classList.add("inactive");
    }

    card.innerHTML = `
      <div class="selection-indicator">
        <i class="fas fa-check"></i>
      </div>
      <div class="product-image">
        <img src="${product.image || "https://placehold.co/300x300"}" alt="${
      product.name
    }">
      </div>
      <div class="product-info">
        <span class="product-category">${product.category_name}</span>
        <h3>${product.name}</h3>
        <div class="product-meta">
          <span class="sku">SKU: ${product.sku}</span>
          <span class="price">$${parseFloat(product.price).toFixed(2)}</span>
        </div>
        <p>${product.description || ""}</p>
        <div class="inventory-status">
          <div class="stock-bar">
            <div class="stock-level" data-stock="${product.stock}"></div>
          </div>
          <div class="stock-info">
            <span class="stock-count">${product.stock} in stock</span>
            <span class="stock-status-text"></span>
          </div>
        </div>
        <a href="/inventory/public/products/edit/${
          product.id
        }" class="btn btn-small">
          <i class="fas fa-edit"></i> Edit Product
        </a>
      </div>
    `;

    // Add the card to grid
    gridContainer.appendChild(card);
  });

  // Re-initialize stock bars
  if (typeof initializeStockBars === "function") {
    initializeStockBars();
  }

  // Re-apply selection if in selection mode
  if (
    window.selectionManager &&
    window.selectionManager.isSelectionMode &&
    window.selectionManager.isSelectionMode()
  ) {
    window.selectionManager.refreshSelectionUI();
  }
}
