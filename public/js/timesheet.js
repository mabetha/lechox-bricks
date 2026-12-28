(() => {
  const form = document.querySelector('#counts');
  const rows = [...form.querySelectorAll('[data-hour]')];
  const format = number => number.toLocaleString('en-ZA', {maximumFractionDigits: 1});
  const midnight = Date.parse(form.elements.production_date.value + 'T00:00:00+02:00');
  const jump = document.querySelector('#jump-hour');
  let dirty = false;

  function update() {
    let total = 0;
    let hours = 0;
    let peak = 1;
    dirty = false;
    for (const row of rows) {
      const input = row.querySelector('input[type=number]');
      const changed = input.value !== input.defaultValue;
      const recorded = !input.disabled && input.value !== '' && input.validity.valid;
      const count = recorded ? input.valueAsNumber : 0;
      if (recorded) hours++;
      total += count;
      peak = Math.max(peak, count);
      dirty ||= changed;
      row.classList.toggle('changed', changed);
      row.classList.toggle('recorded', recorded && !changed);
      row.querySelector('.count-state').textContent = input.disabled ? 'Upcoming'
        : !input.validity.valid ? 'Check count' : changed ? 'Unsaved'
        : !recorded ? 'Pending' : count === 0 ? 'Stopped' : 'Saved';
      row.querySelector('progress').value = count;
    }
    for (const row of rows) row.querySelector('progress').max = peak;
    document.querySelector('#day-total').textContent = format(total);
    document.querySelector('#logged').textContent = hours;
    document.querySelector('#hour-average').textContent = hours ? format(total / hours) : '—';
    form.querySelector('button').disabled = !dirty;
  }

  function refreshHours() {
    const current = Math.floor((Date.now() - midnight) / 3600000);
    const first = Number(rows[0].dataset.hour);
    const last = Number(rows[rows.length - 1].dataset.hour);
    jump.href = '#slot-' + Math.max(first, Math.min(current, last));
    jump.textContent = current < first ? 'First hour ↓' : current > last ? 'Last hour ↓' : 'Current hour ↓';
    for (const row of rows) {
      const hour = Number(row.dataset.hour);
      row.classList.toggle('current', hour === current);
      row.classList.toggle('upcoming', hour > current);
      row.querySelector('input').disabled = hour > current;
      row.querySelector('small').textContent = hour === current ? 'Current hour' : '';
    }
    update();
  }
  window.addEventListener('beforeunload', event => {
    if (dirty) {
      event.preventDefault();
      event.returnValue = '';
    }
  });
  form.addEventListener('submit', () => { dirty = false; });
  form.addEventListener('input', update);
  setInterval(refreshHours, 30000);
  document.addEventListener('visibilitychange', refreshHours);
  window.addEventListener('pageshow', refreshHours);
  refreshHours();
})();
