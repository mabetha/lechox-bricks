(() => {
  const form = document.querySelector('#purchasing');
  const inputs = [...form.querySelectorAll('input[type="number"]')];
  const reset = form.querySelector('[type="reset"]');
  const save = form.querySelector('[type="submit"]');
  const status = form.querySelector('#price-status');
  const attachments = [...form.querySelectorAll('.material-attachment')];
  const count = form.querySelector('#receipt-count');
  function updateReceipts() {
    let total = 0;
    for (const panel of attachments) {
      const state = panel.querySelector('.receipt-photo').dataset.state;
      if (state === 'ready') total++;
      panel.querySelector('[data-attachment-label]').textContent =
        state === 'ready' ? 'Receipt attached' : state === 'blocked' ? 'Check receipt' : 'Attach receipt';
    }
    count.hidden = !total;
    count.textContent = total === 1 ? '1 receipt attached' : total + ' receipts attached';
    updateRates();
  }
  const format = new Intl.NumberFormat('en-ZA', {minimumFractionDigits: 2, maximumFractionDigits: 2});
  const money = value => value === null ? '—' : 'R' + format.format(value);

  function read(name) {
    const input = form.elements.namedItem(name);
    return input.validity.valid ? input.valueAsNumber : null;
  }

  function display(key, value) {
    form.querySelector('[data-cost="' + key + '"]').textContent = value;
  }

  function updateRates() {
    const crusher = read('crusher_price');
    const transport = read('transport_price');
    const tonnes = read('load_tonnes');
    const sand = read('sand_price');
    const loss = read('sieve_loss');
    const delivery = transport === null || !tonnes ? null : transport / tonnes;
    const volume = loss === null ? null : 10 * (1 - loss / 100);

    display('cement', money(read('bag_price')));
    display('crusher', money(crusher && delivery !== null ? crusher + delivery : null));
    display('delivery', delivery === null ? 'Enter transport and load weight' :
      delivery === 0 ? 'Delivery included' : 'Includes ' + money(delivery) + ' transport per tonne');
    display('sand', money(sand && volume ? sand / volume : null));
    display('volume', volume ? Number(volume.toFixed(3)) + ' m³ usable per truck' : 'Enter sieving loss');

    const changed = inputs.filter(input => input.validity.badInput ||
      (input.value === '' || input.defaultValue === '' ? input.value !== input.defaultValue :
        input.valueAsNumber !== Number(input.defaultValue))).length;
    const complete = inputs.every(input => input.validity.valid);
    const receipt = form.dataset.receipt;
    reset.hidden = !changed && !receipt;
    save.disabled = receipt === 'blocked' || (complete && !changed && !receipt);
    status.textContent = !complete ? 'Complete all six fields to save prices.' :
      !changed && receipt === 'ready' ? 'Saving creates a new list at the current prices.' :
      !changed ? 'Current prices' : changed + (changed === 1 ? ' field changed' : ' fields changed');
  }

  form.addEventListener('receiptchange', updateReceipts);
  form.addEventListener('input', updateRates);
  form.addEventListener('reset', () => requestAnimationFrame(updateRates));
  updateRates();
  form.querySelector('.price-preview').hidden = false;
})();
