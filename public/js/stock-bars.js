function updateStockBars() {
  const stockBars = document.querySelectorAll(".inventory-status");

  // Get global low stock threshold from config, default to 25
  const globalLowThreshold = window.appConfig?.inventory?.lowStockThreshold || 25;

  stockBars.forEach((container) => {
    const stockLevel = container.querySelector(".stock-level");
    const stockCount = parseInt(
      container.querySelector(".stock-count").textContent
    );
    const stockText = container.querySelector(".stock-status-text");

    // Use product-specific threshold if available, otherwise use global
    const productThreshold = stockLevel.dataset.threshold
      ? parseInt(stockLevel.dataset.threshold)
      : globalLowThreshold;

    const lowThreshold = productThreshold;
    const mediumThreshold = lowThreshold * 2; // Medium is 2x the low threshold

    const percentage = Math.min(100, (stockCount / 100) * 100);

    // Set width and determine status based on configured threshold
    let color, status;
    if (stockCount <= lowThreshold) {
      color = "#e74c3c";
      status = "LOW STOCK";
    } else if (stockCount <= mediumThreshold) {
      color = "#f1c40f";
      status = "MEDIUM STOCK";
    } else {
      color = "#2ecc71";
      status = "IN STOCK";
    }

    // Apply styles
    stockLevel.style.setProperty("--stock-percent", `${percentage}%`);
    stockLevel.style.backgroundColor = color;
    stockText.textContent = status;
    stockText.style.color = color;
    container.querySelector(".stock-count").style.color = color;
  });
}

// Make function globally accessible
window.updateStockBars = updateStockBars;

// Run on page load
document.addEventListener("DOMContentLoaded", updateStockBars);
