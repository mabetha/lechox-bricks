document.querySelectorAll('.selling-cards form').forEach(form => {
  const price = form.elements.selling_price;
  const effective = form.elements.effective_on;
  const output = form.querySelector('output');
  const {cost, day} = form.dataset;

  function preview() {
    const lines = [];
    if (effective.value && effective.value < effective.max) {
      lines.push('Backdating will update historical estimates.');
    }
    if (cost && price.validity.valid) {
      const value = price.valueAsNumber;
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
