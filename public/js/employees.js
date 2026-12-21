(() => {
  for (const trigger of document.querySelectorAll('[data-employee-dialog]')) {
    const dialog = document.getElementById(trigger.getAttribute('aria-controls'));
    trigger.addEventListener('click', () => dialog.showModal());
    for (const button of dialog.querySelectorAll('[data-dismiss]')) {
      button.addEventListener('click', () => dialog.close());
    }
    dialog.addEventListener('close', () => {
      const form = dialog.querySelector('.employee-form');
      if (form) form.reset();
    });
  }

  const rows = [...document.querySelectorAll('.employee-register [data-status]')];
  const search = document.querySelector('#employee-search');
  const filters = document.querySelectorAll('.employee-filters [data-filter]');
  const clear = document.querySelector('#clear-employees');
  const empty = document.querySelector('#no-employees');
  const count = document.querySelector('#employee-count');
  let status = 'all';

  function filterEmployees() {
    const term = search.value.trim().toLowerCase();
    let visible = 0;
    for (const row of rows) {
      row.hidden = !row.dataset.search.toLowerCase().includes(term) ||
        (status !== 'all' && row.dataset.status !== status);
      if (!row.hidden) visible++;
    }
    for (const button of filters) {
      button.setAttribute('aria-pressed', String(button.dataset.filter === status));
    }
    empty.hidden = visible > 0;
    clear.hidden = status === 'all' && !term;
    count.textContent = visible + ' of ' + rows.length + (rows.length === 1 ? ' employee' : ' employees');
  }

  if (!rows.length) {
    search.disabled = true;
    for (const button of filters) button.disabled = true;
    return;
  }
  for (const button of filters) {
    button.addEventListener('click', () => {
      status = button.dataset.filter;
      filterEmployees();
    });
  }
  search.addEventListener('input', filterEmployees);
  clear.addEventListener('click', () => {
    status = 'all';
    search.value = '';
    filterEmployees();
    search.focus();
  });
  filterEmployees();
})();
