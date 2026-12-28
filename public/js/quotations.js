(() => {
  const form = document.querySelector('#quote-form');
  const {product, units, unit_price: price} = form.elements;
  const rate = Number(form.dataset.vat);
  const money = cents => 'R' + (cents / 100).toLocaleString('en-ZA', {minimumFractionDigits: 2, maximumFractionDigits: 2});
  const preview = () => {
    const total = units.valueAsNumber * Math.round(price.valueAsNumber * 100);
    const vat = Math.round(total * rate / (100 + rate));
    form.querySelector('output').textContent = units.validity.valid && price.validity.valid ?
      'Total ' + money(total) + (rate ? ' · Includes ' + money(vat) + ' VAT' : ' · No VAT charged') :
      'Enter units and price to see the total.';
  };
  product.addEventListener('change', () => {
    price.value = product.selectedOptions[0].dataset.price || '';
    preview();
  });
  form.addEventListener('input', preview);
  preview();
})();
