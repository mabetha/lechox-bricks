(() => {
  const form = document.querySelector('#purchasing');
  const inputs = [...form.querySelectorAll('input[type="number"]')];
  const reset = form.querySelector('[type="reset"]');
  const save = form.querySelector('[type="submit"]');
  const status = form.querySelector('#price-status');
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
    reset.hidden = !changed;
    save.disabled = complete && !changed;
    status.textContent = !complete ? 'Complete all six fields to save prices.' :
      !changed ? 'Current prices' : changed + (changed === 1 ? ' field changed' : ' fields changed');
  }

  form.addEventListener('input', updateRates);
  form.addEventListener('reset', () => requestAnimationFrame(updateRates));
  updateRates();
  form.querySelector('.price-preview').hidden = false;
})();
