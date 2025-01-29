function updateStockBars() {
  const stockBars = document.querySelectorAll(".inventory-status");

  stockBars.forEach((container) => {
    const stockLevel = container.querySelector(".stock-level");
    const stockCount = parseInt(
      container.querySelector(".stock-count").textContent
    );
    const stockText = container.querySelector(".stock-status-text");
    const percentage = Math.min(100, (stockCount / 100) * 100);

    // Set width and determine status
    let color, status;
    if (stockCount <= 25) {
      color = "#e74c3c";
      status = "LOW STOCK";
    } else if (stockCount <= 50) {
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
