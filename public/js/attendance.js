(() => {
  const form = document.querySelector('#attendance');
  const target = Number(form.dataset.target);
  const maxiUnits = Number(form.dataset.maxi);
  const pieceLabel = duty => Number(duty.quantity).toLocaleString() + ' Maxi Bricks × ≈ R' +
    (Number(duty.rate) / target).toFixed(6) + ' each';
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
      row.hidden = !(row.dataset.search + ' ' + row.querySelector('.duty-summary').textContent).toLowerCase().includes(term) ||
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
  function costCents({basis, rate, quantity}) {
    const cents = Math.round(Number(rate) * 100);
    switch (basis) {
      case 'maxi': return Math.round(cents * Number(quantity) / target);
      case 'hour': return Math.round(cents * Math.round(quantity * 100) / 100);
      case 'unit': return cents * quantity;
      case 'week':
      case 'month': return Math.round(cents / quantity);
      default: return cents;
    }
  }

  const dialog = document.querySelector('#duty-template').content.firstElementChild.cloneNode(true);
  document.body.append(dialog);
  const editor = dialog.querySelector('form');
  const groups = [...dialog.querySelectorAll('.duty')].map(panel => ({
    key: panel.dataset.key, title: panel.querySelector('.duty-toggle').textContent.trim(),
    enabled: panel.querySelector('input'), fields: panel.querySelector('fieldset'),
    role: panel.querySelector('[data-role]'), rate: panel.querySelector('[data-rate]'),
    basis: panel.querySelector('select'), qty: panel.querySelector('[data-quantity]')
  }));
  let selected;
  function preview() {
    let total = 0, hours = 0, valid = true;
    const duties = {};
    for (const {key,enabled,fields,basis,role,rate,qty} of groups) {
      fields.hidden = fields.disabled = !enabled.checked;
      if (!enabled.checked) continue;
      const option = basis.selectedOptions[0];
      const maxi = basis.value === 'maxi';
      rate.previousElementSibling.textContent = maxi ? 'Full pay for 7,000 bricks (R)' : 'Rate (R)';
      qty.parentElement.hidden = qty.disabled = basis.value === 'day' || maxi;
      qty.previousElementSibling.textContent = basis.value === 'unit' ?
        {production: 'Bricks produced', stacking: 'Bricks stacked', delivery: 'Bricks delivered', sieving: 'Units of sand sieved', sales: 'Number of sales'}[key] : option.dataset.label;
      qty.max = option.dataset.max;
      qty.min = qty.step = basis.value === 'hour' ? '0.01' : '1';
      role.setCustomValidity(role.value.trim() ? '' : 'Enter a job role.');
      if (![role,rate,qty].every(input => input.validity.valid)) valid = false;
      const quantity = maxi ? String(maxiUnits) : qty.disabled ? '1' : qty.value;
      if (basis.value === 'hour') hours += Math.round(Number(quantity) * 100);
      duties[key] = {role: role.value.trim(), rate: rate.value, basis: basis.value, quantity};
      total += costCents(duties[key]);
    }
    const empty = !Object.keys(duties).length;
    editor.querySelector('output').value = empty ? 'Select at least one duty.' : hours > 2400 ?
      'Combined hours cannot exceed 24.' : valid ? 'Daily pay · ' + money(total) : 'Complete the selected duties.';
    const piece = duties.production?.basis === 'maxi' ? duties.production : null;
    if (piece && valid && hours <= 2400) {
      editor.querySelector('output').value += ' · ' + pieceLabel(piece) + ' · Production pay ' + money(costCents(piece));
    }
    editor.querySelector('button[type=submit]').disabled = empty || hours > 2400 || Boolean(piece && !maxiUnits);
    return duties;
  }
  const productionGroup = groups.find(group => group.key === 'production');
  productionGroup.basis.addEventListener('input', () => {
    if (productionGroup.basis.value === 'maxi' && selected.dataset.basis !== 'day') productionGroup.rate.value = '';
  });
  for (const row of rows) {
    row.querySelector('.set-duties').addEventListener('click', () => {
      selected = row;
      const saved = JSON.parse(row.querySelector('.duty-data').value);
      dialog.querySelector('h2').textContent = row.querySelector('strong').textContent + ' · Duties';
      for (const {key,title,enabled,role,rate,basis,qty} of groups) {
        const production = key === 'production';
        const item = saved[key];
        enabled.checked = Boolean(item);
        role.value = item ? item.role : production ? row.dataset.role : title;
        rate.value = item ? item.rate : production ? row.dataset.rate : '';
        basis.value = item ? item.basis : production ? row.dataset.basis : 'day';
        const standard = row.querySelector('input[type=number]');
        qty.value = item && item.basis !== 'day' ? item.quantity : production && standard ? standard.value : '';
      }
      preview();
      dialog.showModal();
    });
  }
  function apply(duties) {
    selected.querySelector('.duty-data').value = JSON.stringify(duties);
    selected.querySelector('[value=present]').checked = true;
    dialog.close();
    status = 'all';
    update();
  }
  editor.addEventListener('input', preview);
  editor.addEventListener('submit', event => {
    event.preventDefault();
    const duties = preview();
    if (!editor.querySelector('button[type=submit]').disabled && editor.reportValidity()) apply(duties);
  });
  dialog.querySelector('[data-close]').onclick = () => dialog.close();
  dialog.querySelector('[data-default]').onclick = () => apply({});

  function update(event) {
    let present = 0, absent = 0, total = 0, production = 0, incomplete = false;
    for (const row of rows) {
      const checked = row.querySelector('input:checked');
      const working = checked && checked.value === 'present';
      row.dataset.mark = checked ? checked.value : 'unmarked';
      const duties = JSON.parse(row.querySelector('.duty-data').value);
      const active = groups.filter(group => duties[group.key]);
      const custom = Boolean(working && active.length);
      row.querySelector('.standard-work').hidden = Boolean(custom);
      row.querySelector('.set-duties').textContent = custom ? 'Edit duties' : 'Set duties';
      row.querySelector('.duty-summary').textContent = custom ? active.map(({key,title}) =>
        title + ' · ' + duties[key].role + ' · ' + money(costCents(duties[key])) +
        (duties[key].basis === 'maxi' ? ' · ' + pieceLabel(duties[key]) +
          (Number(duties[key].quantity) !== maxiUnits ? ' · Output changed. Edit duties to recalculate.' : '') : '')).join('\n') : '';
      const day = row.querySelector('.day-quantity');
      if (day) day.textContent = working ? '1 day' : '—';
      const input = row.querySelector('input[type=number]');
      if (input) {
        input.disabled = !working || custom;
        input.required = Boolean(working && !custom);
      }
      const output = row.querySelector('output');
      if (!checked) { output.value = '—'; continue; }
      if (!working) { absent++; output.value = money(0); continue; }
      present++;
      if (!custom && input && !input.validity.valid) {
        incomplete = true;
        output.value = 'Enter quantity';
        continue;
      }
      const cost = custom ? active.reduce((sum, group) => sum + costCents(duties[group.key]), 0)
        : costCents({rate: row.dataset.rate, basis: row.dataset.basis, quantity: input ? input.valueAsNumber : 1});
      total += cost;
      production += custom ? (duties.production ? costCents(duties.production) : 0) : cost;
      output.value = money(cost);
    }
    const pending = incomplete || (!present && !absent);
    document.querySelector('#labour').textContent = pending ? '—' : money(total);
    document.querySelector('#production-labour').textContent = pending ? '—' : money(production);
    const counts = {all: rows.length, present, absent, unmarked: rows.length - present - absent};
    for (const button of filters) {
      button.querySelector('strong').textContent = counts[button.dataset.filter];
    }
    if (event && event.target.type === 'radio' && status !== 'all' && event.target.value !== status) {
      if (event.target.value === 'present') status = 'all';
    }
    filterRows();
  }
  form.addEventListener('input', update);
  update();
})();
