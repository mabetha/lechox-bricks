(() => {
  const money = cents => 'R' + (cents / 100).toLocaleString('en-ZA', {minimumFractionDigits: 2, maximumFractionDigits: 2});
  for (const form of document.querySelectorAll('#order-form, #full-payment')) {
    const {unit_price: price, transport_cost: transport, received, product} = form.elements;
    const units = form.elements.bill_units || form.elements.units;
    const output = form.querySelector('[data-pricing]');
    const rate = Number(form.dataset.vat);
    const paid = Number(form.dataset.paid || 0);
    const settle = form.querySelector('[data-settle]');
    let balance = 0;
    if (settle) {
      settle.hidden = false;
      settle.addEventListener('click', () => {
        received.value = (balance / 100).toFixed(2);
        preview();
        received.focus();
      });
    }
    function preview() {
      const charge = Math.round(transport.valueAsNumber * 100);
      const unitTotal = Math.round(price.valueAsNumber * 100) + charge;
      transport.setCustomValidity(unitTotal > 99999999 ? 'Price including transport cannot exceed R999,999.99 per unit.' : '');
      if (received) {
        received.setCustomValidity('');
        settle.disabled = true;
        for (const field of form.querySelectorAll('[data-total],[data-balance],[data-remaining]')) field.textContent = '—';
      }
      if (!price.validity.valid || !transport.validity.valid || !units.validity.valid) {
        output.textContent = unitTotal > 99999999 ? transport.validationMessage : 'Enter quantity, selling price and transport per brick.';
        return;
      }
      const total = unitTotal * Number(units.value);
      output.textContent = money(unitTotal) + ' per brick · Transport added ' + money(charge * Number(units.value)) + ' · Order total ' + money(total);
      if (received) {
        balance = total - paid;
        const amount = received.value ? Math.round(received.valueAsNumber * 100) : 0;
        settle.disabled = balance <= 0;
        form.querySelector('[data-total]').textContent = money(total);
        form.querySelector('[data-balance]').textContent = money(balance);
        if (amount > balance) received.setCustomValidity('Payment exceeds the outstanding balance of ' + money(balance));
        form.querySelector('[data-remaining]').textContent = amount > balance ? 'Overpayment' :
          received.validity.valid ? money(balance - amount) : '—';
        const vat = Math.round(total * rate / (100 + rate));
        output.textContent += rate ? ' · Includes ' + money(vat) + ' VAT (' + rate + '%)' : ' · No VAT charged';
        if (received.validity.valid && amount === balance) output.textContent += ' · Paid in full after confirmation';
      }
    }
    if (product) {
      product.addEventListener('change', () => {
        price.value = product.selectedOptions[0]?.dataset.price || '';
        transport.value = product.selectedOptions[0]?.dataset.transport || '0.00';
        preview();
      });
    }
    form.addEventListener('input', preview);
    preview();
  }
})();
