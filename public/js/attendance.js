(() => {
  const form = document.querySelector('#attendance');
  const rows = [...form.querySelectorAll('.attendance-row')];
  if (!rows.length) return;
  const search = document.querySelector('#attendance-search');
  const clear = document.querySelector('#attendance-clear');
  const filters = document.querySelectorAll('.attendance-filters button');
  let status = 'all';

  function filterRows() {
    const term = search.value.trim().toLowerCase();
    let visible = 0;
    for (const row of rows) {
      row.hidden = !row.dataset.search.toLowerCase().includes(term) ||
        (status !== 'all' && row.dataset.mark !== status);
      if (!row.hidden) visible++;
    }
    for (const button of filters) {
      button.setAttribute('aria-pressed', String(button.dataset.filter === status));
    }
    document.querySelector('#attendance-count').textContent = visible + ' of ' + rows.length +
      (rows.length === 1 ? ' employee' : ' employees');
    document.querySelector('#attendance-empty').hidden = visible > 0;
    clear.hidden = status === 'all' && !term;
  }

  function resetFilters() {
    status = 'all';
    search.value = '';
    filterRows();
  }

  for (const button of filters) {
    button.addEventListener('click', () => {
      status = button.dataset.filter;
      filterRows();
    });
  }
  search.addEventListener('input', filterRows);
  clear.addEventListener('click', resetFilters);
  // Reveal incomplete quantities so browser validation can focus the relevant input.
  form.addEventListener('invalid', resetFilters, true);
  const money = cents => 'R' + (cents / 100).toLocaleString('en-ZA', {minimumFractionDigits: 2, maximumFractionDigits: 2});
  function update(event) {
    let present = 0, absent = 0, total = 0, incomplete = false;
    for (const row of rows) {
      const checked = row.querySelector('input:checked');
      const working = checked && checked.value === 'present';
      row.dataset.mark = checked ? checked.value : 'unmarked';
      const day = row.querySelector('.day-quantity');
      if (day) day.textContent = working ? '1 day' : '—';
      const input = row.querySelector('input[type=number]');
      if (input) {
        input.disabled = !working;
        input.required = Boolean(working);
      }
      const output = row.querySelector('output');
      if (!checked) { output.value = '—'; continue; }
      if (!working) { absent++; output.value = money(0); continue; }
      present++;
      if (input && !input.validity.valid) {
        incomplete = true;
        output.value = 'Enter quantity';
        continue;
      }
      const rate = Math.round(Number(row.dataset.rate) * 100);
      const qty = input ? input.valueAsNumber : 1;
      let cost = rate;
      switch (row.dataset.basis) {
        case 'hour': cost = Math.round(rate * Math.round(qty * 100) / 100); break;
        case 'unit': cost = rate * qty; break;
        case 'week':
        case 'month': cost = Math.round(rate / qty); break;
      }
      total += cost;
      output.value = money(cost);
    }
    document.querySelector('#labour').textContent = incomplete || !present && !absent ? '—' : money(total);
    const counts = {all: rows.length, present, absent, unmarked: rows.length - present - absent};
    for (const button of filters) {
      button.querySelector('strong').textContent = counts[button.dataset.filter];
    }
    if (event && event.target.type === 'radio' && status !== 'all' && event.target.value !== status) {
      const quantity = event.target.closest('tr').querySelector('input[type=number]');
      if (quantity && !quantity.disabled) status = 'all';
    }
    filterRows();
  }
  form.addEventListener('input', update);
  update();
})();
