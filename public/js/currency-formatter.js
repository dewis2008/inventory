/**
 * Currency Formatter
 * Handles dynamic currency formatting throughout the application
 */

(function () {
  "use strict";

  // Currency configuration
  const currencyConfig = {
    // Currencies where symbol goes after the amount
    symbolAfter: ["TRY", "SEK", "NOK"],

    // Currency symbols
    symbols: {
      USD: "$",
      EUR: "€",
      GBP: "£",
      JPY: "¥",
      CNY: "¥",
      INR: "₹",
      AUD: "A$",
      CAD: "C$",
      CHF: "CHF",
      SEK: "kr",
      NZD: "NZ$",
      MXN: "MX$",
      SGD: "S$",
      HKD: "HK$",
      NOK: "kr",
      KRW: "₩",
      TRY: "₺",
      RUB: "₽",
      BRL: "R$",
      ZAR: "R",
    },
  };

  /**
   * Get current currency code
   */
  function getCurrencyCode() {
    return window.appConfig?.currency?.code || "USD";
  }

  /**
   * Get current currency symbol
   */
  function getCurrencySymbol() {
    return window.appConfig?.currency?.symbol || "$";
  }

  /**
   * Format price with currency symbol
   */
  function formatPrice(amount, decimals = 2) {
    const code = getCurrencyCode();
    const symbol = getCurrencySymbol();
    const formattedAmount = Number(amount).toFixed(decimals);

    // Check if symbol goes after amount
    if (currencyConfig.symbolAfter.includes(code)) {
      return `${formattedAmount} ${symbol}`;
    }

    return `${symbol}${formattedAmount}`;
  }

  /**
   * Update all price elements on the page
   */
  function updateAllPrices() {
    // Update table prices
    document.querySelectorAll("td.price").forEach((el) => {
      const priceMatch = el.textContent.match(/[\d,]+\.?\d*/);
      if (priceMatch) {
        const amount = priceMatch[0].replace(/,/g, "");
        el.textContent = formatPrice(amount);
      }
    });

    // Update grid view prices
    document
      .querySelectorAll(".product-meta .price, span.price")
      .forEach((el) => {
        const priceMatch = el.textContent.match(/[\d,]+\.?\d*/);
        if (priceMatch) {
          const amount = priceMatch[0].replace(/,/g, "");
          el.textContent = formatPrice(amount);
        }
      });

    // Update modal prices
    document.querySelectorAll(".price-value").forEach((el) => {
      const priceMatch = el.textContent.match(/[\d,]+\.?\d*/);
      if (priceMatch) {
        const amount = priceMatch[0].replace(/,/g, "");
        el.textContent = formatPrice(amount);
      }
    });
  }

  /**
   * Initialize currency formatter on page load
   */
  function init() {
    // Update prices when DOM is ready
    if (document.readyState === "loading") {
      document.addEventListener("DOMContentLoaded", updateAllPrices);
    } else {
      updateAllPrices();
    }

    // Listen for currency changes (if settings are updated)
    window.addEventListener("currencyChanged", function (e) {
      if (e.detail) {
        window.appConfig.currency.code = e.detail.code;
        window.appConfig.currency.symbol = e.detail.symbol;
      }
      updateAllPrices();
    });
  }

  // Expose functions globally
  window.CurrencyFormatter = {
    format: formatPrice,
    getCurrencyCode: getCurrencyCode,
    getCurrencySymbol: getCurrencySymbol,
    updateAll: updateAllPrices,
  };

  // Auto-initialize
  init();
})();
