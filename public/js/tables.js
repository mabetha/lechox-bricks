(() => {
  function addSearch(wrapper, rows, title) {
    const toolbar = document.createElement('div');
    toolbar.className = 'table-tools';
    const search = document.createElement('input');
    search.type = 'search';
    search.placeholder = 'Search this page';
    search.setAttribute('aria-label', 'Search ' + title + ' on this page');
    const count = document.createElement('small');
    count.setAttribute('role', 'status');
    toolbar.append(search, count);
    wrapper.before(toolbar);

    // Exclude action dialogs and their hidden fields from the searchable text.
    const entries = rows.map(row => {
      const copy = row.cloneNode(true);
      copy.querySelectorAll('dialog, button, .cell-label').forEach(node => node.remove());
      return {row, text: [...copy.cells].map(cell => cell.textContent).join(' ').toLowerCase().replace(/\s+/g, ' ')};
    });
    function filter() {
      const terms = search.value.trim().toLowerCase().split(/\s+/);
      let visible = 0;
      for (const {row, text} of entries) {
        row.hidden = !terms.every(term => text.includes(term));
        if (!row.hidden) visible++;
      }
      count.textContent = visible ? visible + ' of ' + rows.length + ' rows' : 'No matching rows';
    }
    search.addEventListener('input', filter);
    filter();
  }

  for (const table of document.querySelectorAll('.table > table')) {
    const wrapper = table.parentElement;
    const title = table.getAttribute('aria-label');
    const headings = [...table.tHead.rows[0].cells].map(cell => cell.textContent.trim());
    const rows = [...table.tBodies[0].rows].filter(row => row.cells.length === headings.length);
    wrapper.setAttribute('role', 'region');
    wrapper.setAttribute('aria-label', title);
    wrapper.tabIndex = 0;
    if (rows.length >= 6 && !table.matches('.margins, .order-log, .employee-register, .attendance-register')) addSearch(wrapper, rows, title);

    // Preserve table semantics when narrow screens use a grid for each row.
    table.setAttribute('role', 'table');
    for (const group of [table.tHead, table.tBodies[0]]) {
      group.setAttribute('role', 'rowgroup');
      for (const row of group.rows) row.setAttribute('role', 'row');
    }
    for (const cell of table.tHead.rows[0].cells) cell.setAttribute('role', 'columnheader');
    for (const row of rows) {
      for (const cell of row.cells) {
        cell.setAttribute('role', 'cell');
        const label = document.createElement('span');
        label.className = 'cell-label';
        label.setAttribute('aria-hidden', 'true');
        label.textContent = headings[cell.cellIndex];
        cell.prepend(label);
      }
    }
    if (rows.length) table.classList.add('responsive');
  }
})();
