/**
 * AI Description Generator
 * Handles generating product descriptions via the AI endpoint.
 * Works for both WooCommerce mode (prefix: woo) and Regular mode (prefix: reg).
 */
function generateAiDescription(mode) {
  const btn = document.getElementById(mode + '-ai-generate-btn');
  if (!btn) return;

  const nameField = document.querySelector('[name="' + mode + '_name"]');
  const categoryField = document.querySelector('[name="' + mode + '_category"]');
  const skuField = document.querySelector('[name="' + mode + '_sku"]');

  // WooCommerce uses woo_regular_price, regular uses reg_price
  const priceField = document.querySelector('[name="' + mode + '_regular_price"]') ||
    document.querySelector('[name="' + mode + '_price"]');

  // WooCommerce has a select for brand; regular has a text input
  const brandField = (mode === 'woo')
    ? document.getElementById('woo_brand_select')
    : document.querySelector('[name="reg_brand"]');

  const weightField = document.querySelector('[name="' + mode + '_weight"]');
  const tagsSelect = document.getElementById('woo_tags_select');

  if (!nameField || !nameField.value.trim()) {
    Swal.fire({
      icon: 'warning',
      title: 'Product Name Required',
      text: 'Please fill in the product name before generating descriptions.',
    });
    return;
  }

  // Collect available context
  const categoryName = (categoryField && categoryField.selectedIndex > 0)
    ? categoryField.options[categoryField.selectedIndex].text
    : '';

  const brandValue = (brandField && brandField.value && brandField.value !== '__add_new__')
    ? brandField.value
    : '';

  let tagsValue = '';
  if (tagsSelect) {
    tagsValue = Array.from(tagsSelect.selectedOptions)
      .map(opt => opt.value)
      .filter(v => v !== '__add_new__')
      .join(', ');
  }

  const payload = {
    name: nameField.value.trim(),
    category: categoryName,
    brand: brandValue,
    sku: skuField ? skuField.value.trim() : '',
    price: priceField ? priceField.value : '',
    weight: weightField ? weightField.value : '',
    tags: tagsValue,
  };

  const originalHTML = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Generating';

  fetch('/inventory/public/products/generate-description', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        const shortDescField = document.querySelector('[name="' + mode + '_short_description"]');
        const descField = document.querySelector('[name="' + mode + '_description"]');

        if (shortDescField && data.data.short_description) {
          shortDescField.value = data.data.short_description;
        }
        if (descField && data.data.description) {
          descField.value = data.data.description;
        }

        Swal.fire({
          icon: 'success',
          title: 'Descriptions Generated!',
          text: 'AI has written your product descriptions. Feel free to review and edit them.',
          timer: 3000,
          showConfirmButton: false
        });
      } else {
        if (data.rate_limited) {
          const resetTime = Math.ceil(data.reset_in || 60);
          const timeLabel = resetTime < 60
            ? resetTime + ' second' + (resetTime !== 1 ? 's' : '')
            : Math.ceil(resetTime / 60) + ' minute' + (Math.ceil(resetTime / 60) !== 1 ? 's' : '');

          Swal.fire({
            icon: 'warning',
            title: 'Rate Limit Reached',
            html: '<p>' + (data.message || 'Too many requests.') + '</p><p>Please try again in <strong>' + timeLabel + '</strong>.</p>',
          });
        } else {
          Swal.fire({
            icon: 'error',
            title: 'Generation Failed',
            text: data.message || 'Failed to generate descriptions. Please try again.',
          });
        }
      }
    })
    .catch(err => {
      console.error('AI description error:', err);
      Swal.fire({
        icon: 'error',
        title: 'Network Error',
        text: 'Could not reach the AI service. Please check your connection and try again.',
      });
    })
    .finally(() => {
      btn.disabled = false;
      btn.innerHTML = originalHTML;
    });
}
