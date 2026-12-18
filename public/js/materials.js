const delivery = document.querySelector('#delivery');
const { material, loads, per_load: quantity, loss_pct: loss } = delivery.elements;
const label = document.querySelector('#load-label');
const hint = document.querySelector('#delivery-hint');
const onHand = document.querySelector('#on-hand');
const incoming = document.querySelector('#incoming');
const projected = document.querySelector('#projected');
const format = new Intl.NumberFormat('en-ZA', { maximumFractionDigits: 6 });

function previewDelivery() {
  const { balance, unit } = material.selectedOptions[0].dataset;
  const current = Number(balance);
  const isSand = material.value === 'sand';
  const percent = isSand ? Number(loss.value) : 0;
  onHand.textContent = format.format(current) + ' ' + unit;
  incoming.textContent = projected.textContent = '—';
  hint.textContent = isSand
    ? 'Enter raw sand volume. A ' + percent + '% sieving loss applies on receipt.'
    : 'Check the quantity per truck. Record different load sizes separately.';
  if (!loads.validity.valid || !quantity.validity.valid) return;

  const gross = loads.valueAsNumber * quantity.valueAsNumber;
  const net = Math.round(gross * (100 - percent) * 10000) / 1000000;
  incoming.textContent = '+' + format.format(net) + ' ' + unit;
  projected.textContent = format.format(current + net) + ' ' + unit;
  if (isSand) {
    hint.textContent = format.format(gross) + ' m³ raw sand − ' + percent +
      '% sieving loss = ' + format.format(net) + ' m³ usable sand.';
  }
}

function selectMaterial(reset) {
  const option = material.selectedOptions[0];
  label.textContent = option.dataset.label;
  if (reset) {
    quantity.value = option.dataset.default;
    loads.value = '1';
  }
  previewDelivery();
}

material.addEventListener('change', () => selectMaterial(true));
loads.addEventListener('input', previewDelivery);
quantity.addEventListener('input', previewDelivery);
selectMaterial(!quantity.value);
