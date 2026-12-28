document.querySelectorAll('.selling-cards form').forEach(form => {
  const price = form.elements.selling_price;
  const transport = form.elements.transport_cost;
  const effective = form.elements.effective_on;
  const output = form.querySelector('output');
  const {cost, day} = form.dataset;

  function preview() {
    const lines = [];
    if (effective.value && effective.value < effective.max) {
      lines.push('Backdating will update historical estimates.');
    }
    const cents = Math.round(price.valueAsNumber * 100) + Math.round(transport.valueAsNumber * 100);
    transport.setCustomValidity(cents > 99999999 ? 'Price including transport cannot exceed R999,999.99 per unit.' : '');
    const valid = price.validity.valid && transport.validity.valid;
    const value = cents / 100;
    if (cents > 99999999) lines.push(transport.validationMessage);
    if (valid) lines.push('Price including transport R' + value.toFixed(2) + ' per unit.');
    if (cost && valid) {
      const profit = value - Number(cost);
      const margin = 100 * profit / value;
      lines.push('At ' + day + ' costs, this price would give ' +
        'R' + Math.abs(profit).toFixed(4) + (profit < 0 ? ' loss' : ' profit') +
        ' per unit (' + margin.toFixed(2) + '% margin).');
    }
    output.hidden = !lines.length;
    output.textContent = lines.join(' ');
  }

  form.addEventListener('input', preview);
  preview();
});
