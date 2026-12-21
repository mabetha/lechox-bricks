(() => {
  const form = document.querySelector('#counts');
  const rows = form.querySelectorAll('.count-row[id]');
  const format = number => number.toLocaleString('en-ZA', {maximumFractionDigits: 1});
  function update() {
    let total = 0;
    let hours = 0;
    for (const row of rows) {
      const entries = [...row.querySelectorAll('input[type=number]')]
        .filter(input => input.value !== '' && input.validity.valid);
      const sum = entries.reduce((n, input) => n + input.valueAsNumber, 0);
      row.querySelector('output').textContent = entries.length ? format(sum) : '—';
      if (entries.length) hours++;
      total += sum;
    }
    document.querySelector('#day-total').textContent = format(total);
    document.querySelector('#hour-average').textContent = hours
      ? hours + (hours === 1 ? ' hour' : ' hours') + ' · ' + format(total / hours) + ' units/hour'
      : 'No hours recorded';
  }
  // A sheet left open through a shift should unlock each new hour without a reload.
  const midnight = Date.parse(form.elements.production_date.value + 'T00:00:00+02:00');
  function refreshHours() {
    const current = Math.floor((Date.now() - midnight) / 3600000);
    const jump = document.querySelector('#jump-hour');
    rows.forEach(row => {
      const hour = Number(row.dataset.hour);
      if (hour === current || (row === rows[rows.length - 1] && current > hour)) {
        jump.href = '#' + row.id;
        jump.textContent = current === hour ? 'Jump to current hour' : 'Jump to last hour';
      }
      if (hour > current) return;
      row.classList.remove('upcoming');
      row.querySelectorAll('input:disabled').forEach(input => { input.disabled = false; });
      const label = row.querySelector('small');
      if (label) label.textContent = hour === current ? 'Current hour' : '';
    });
  }
  setInterval(refreshHours, 30000);
  document.addEventListener('visibilitychange', refreshHours);
  form.addEventListener('input', update);
  update();
})();
