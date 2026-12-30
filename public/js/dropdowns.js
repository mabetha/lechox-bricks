(() => {
  // Keep native selects for form submission and existing page-specific events.
  function buildPicker(select, index) {
    const label = select.closest('label');
    const container = document.createElement('div');
    container.className = 'dropdown';
    const id = 'office-dropdown-' + index;
    const title = label.firstChild.textContent.trim();
    container.innerHTML = '<input type="search" autocomplete="off" role="combobox" aria-expanded="false" aria-autocomplete="list">' +
      '<div class="dropdown-popup" hidden><div role="status" hidden>No matches</div><div role="listbox"></div></div>';
    const search = container.querySelector('input');
    const list = container.querySelector('[role="listbox"]');
    list.id = id + '-list';
    list.setAttribute('aria-label', title);
    search.setAttribute('aria-controls', list.id);
    search.placeholder = select.required && !select.options[0].value ? select.options[0].text : 'Search options';
    select.id = select.id || id;
    label.before(container);
    container.prepend(label, select);
    return container;
  }

  function enhance(select, number) {
    const container = select.closest('.dropdown') || buildPicker(select, number);
    const search = container.querySelector('input');
    const popup = container.querySelector('.dropdown-popup');
    const list = popup.querySelector('[role="listbox"]');
    const empty = popup.querySelector('[role="status"]');
    const village = select.hasAttribute('data-village');
    if (village) {
      container.classList.add('village-picker');
      search.placeholder = 'Search villages';
      search.maxLength = 100;
    }
    const create = popup.querySelector('.create-option');
    let index = -1;
    let filtering = false;

    search.id = select.id + '-search';
    container.querySelector('label').htmlFor = search.id;
    search.required = select.required;
    select.hidden = true;
    select.required = false;
    search.hidden = false;

    function close() {
      popup.hidden = true;
      search.setAttribute('aria-expanded', 'false');
      search.removeAttribute('aria-activedescendant');
      index = -1;
    }

    function sync() {
      const selected = select.selectedOptions[0];
      search.value = selected && (selected.value || !search.required) ? selected.text : '';
      search.setCustomValidity('');
      filtering = false;
      close();
    }

    function choose(value) {
      const changed = value !== select.value;
      select.value = value;
      sync();
      if (changed) {
        select.dispatchEvent(new Event('input', {bubbles: true}));
        select.dispatchEvent(new Event('change', {bubbles: true}));
      }
    }

    function highlight(next) {
      if (index >= 0) list.children[index].setAttribute('aria-selected', 'false');
      index = next;
      const item = list.children[index];
      item.setAttribute('aria-selected', 'true');
      search.setAttribute('aria-activedescendant', item.id);
      item.scrollIntoView({block: 'nearest'});
    }

    function show() {
      const term = filtering ? search.value.trim().toLowerCase() : '';
      close();
      list.replaceChildren();
      for (const option of select.options) {
        if (option.disabled || (!option.value && search.required) || !option.text.toLowerCase().includes(term)) continue;
        const item = document.createElement('div');
        item.id = list.id + '-' + option.index;
        item.setAttribute('role', 'option');
        item.setAttribute('aria-selected', 'false');
        item.classList.toggle('current', option.selected);
        item.textContent = option.text;
        item.dataset.id = option.value;
        list.append(item);
      }
      if (village && term && ![...select.options].some(option => option.text.toLowerCase() === term)) {
        const action = document.createElement('div');
        action.id = list.id + '-create';
        action.className = 'create-village';
        action.setAttribute('role', 'option');
        action.setAttribute('aria-selected', 'false');
        action.textContent = '＋ Create and select “' + search.value.trim() + '”';
        list.append(action);
      }
      empty.hidden = list.children.length > 0;
      if (create) {
        create.setAttribute('aria-selected', 'false');
        list.append(create);
      }
      const rect = search.getBoundingClientRect();
      popup.classList.toggle('above', !village && innerHeight - rect.bottom < 250 && rect.top > innerHeight - rect.bottom);
      popup.hidden = false;
      popup.scrollTop = 0;
      search.setAttribute('aria-expanded', 'true');
    }

    sync();
    select.addEventListener('change', sync);
    if (select.form) select.form.addEventListener('reset', () => requestAnimationFrame(sync));
    search.addEventListener('focus', () => {
      search.select();
      show();
    });
    search.addEventListener('click', () => {
      if (!filtering) search.select();
      show();
    });
    search.addEventListener('input', event => {
      event.stopPropagation();
      filtering = true;
      search.setCustomValidity('Choose an option from the list.');
      show();
    });
    search.addEventListener('change', event => event.stopPropagation());
    search.addEventListener('blur', () => {
      const exact = [...select.options].find(option => !option.disabled &&
        option.text.toLowerCase() === search.value.trim().toLowerCase());
      if (village && filtering && !search.value.trim()) choose('');
      else if (filtering && exact) choose(exact.value);
      else sync();
    });
    search.addEventListener('keydown', event => {
      if (event.key === 'Escape') {
        event.preventDefault();
        sync();
      } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        if (popup.hidden) show();
        const count = list.children.length;
        if (count) highlight(event.key === 'ArrowDown' ? (index + 1) % count : (index <= 0 ? count - 1 : index - 1));
      } else if (event.key === 'Enter' && !popup.hidden) {
        event.preventDefault();
        const item = index >= 0 ? list.children[index] : list.querySelector('.current') || list.firstElementChild;
        if (item) item.click();
      }
    });
    list.addEventListener('mousedown', event => event.preventDefault());
    list.addEventListener('click', event => {
      if (event.target.dataset.id !== undefined) choose(event.target.dataset.id);
      else if (village && event.target.classList.contains('create-village')) {
        const name = search.value.trim();
        const option = new Option(name, name);
        option.dataset.new = '1';
        select.add(option);
        choose(name);
      } else if (event.target === create) {
        const name = filtering ? search.value.trim() : '';
        sync();
        document.getElementById(create.getAttribute('aria-controls')).dispatchEvent(new CustomEvent('create-option', {detail: {name, choose}}));
      }
    });
  }

  document.querySelectorAll('main select:not([multiple])').forEach(enhance);
})();
