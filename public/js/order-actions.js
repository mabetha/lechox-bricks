(() => {
  const triggers = document.querySelectorAll('.page-heading [aria-controls="new-order"], .order-actions > button[aria-controls]');
  for (const trigger of triggers) {
    const dialog = document.getElementById(trigger.getAttribute('aria-controls'));
    trigger.addEventListener('click', () => dialog.showModal());
    for (const button of dialog.querySelectorAll('[data-dismiss]')) {
      button.addEventListener('click', () => dialog.close());
    }
    const fill = dialog.querySelector('[data-fill]');
    if (!fill) continue;
    const units = dialog.querySelector('[name="units"]');
    const output = dialog.querySelector('.dispatch-preview');
    const initial = output.textContent;
    const preview = () => {
      if (!units.value || !units.validity.valid) {
        output.textContent = initial;
        return;
      }
      const remaining = Number(output.dataset.remaining) - units.valueAsNumber;
      output.textContent = remaining === 0 ? 'This dispatch completes the order.'
        : remaining.toLocaleString() + ' units will remain outstanding.';
    };
    units.addEventListener('input', preview);
    fill.addEventListener('click', () => {
      units.value = units.max;
      preview();
      dialog.querySelector('[name="reference"]').focus();
    });
  }
})();
