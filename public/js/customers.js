(() => {
  const find = selector => document.querySelector(selector);
  const dialog = find('#customer-dialog');
  const form = find('#customer-form');
  const order = find('#order-form');
  const picker = find('#picker');
  const search = find('[data-search]');
  const rows = [...document.querySelectorAll('[data-person]')].map(element => ({
    element, person: JSON.parse(element.dataset.person)
  }));

  function filter() {
    const term = search.value.trim().toLowerCase();
    let visible = 0;
    rows.forEach(({element, person}) => {
      element.hidden = ![person.name, person.phone, person.email].some(value => value.toLowerCase().includes(term));
      if (!element.hidden) visible++;
    });
    find('[data-empty]').hidden = visible > 0;
  }

  function showEditor(person = {}) {
    if (picker) picker.hidden = true;
    form.hidden = false;
    find('#dialog-title').textContent = person.id ? 'Edit customer' : 'New customer';
    form.elements.customer_id.value = person.id || '';
    form.elements.customer.value = person.name || '';
    form.elements.phone.value = person.phone || '';
    form.elements.email.value = person.email || '';
    if (!dialog.open) dialog.showModal();
    form.elements.customer.focus();
  }

  function choose() {
    form.hidden = true;
    picker.hidden = false;
    find('#dialog-title').textContent = 'Choose a customer';
    search.value = '';
    filter();
    if (!dialog.open) dialog.showModal();
    search.focus();
  }

  function select(person) {
    order.elements.customer_id.value = person.id || '';
    order.elements.customer.value = person.name;
    order.elements.phone.value = person.phone;
    order.elements.email.value = person.email;
    find('#recipient').textContent = person.name;
    find('#contact').textContent = [person.phone, person.email, person.id ? '' : 'Saved with this order'].filter(Boolean).join(' · ');
    find('#choose').textContent = 'Change customer';
    if (dialog.open) dialog.close();
  }

  search.addEventListener('input', filter);
  filter();
  find('[data-add]').onclick = () => showEditor();
  find('[data-close]').onclick = () => dialog.close();
  find('[data-back]').onclick = picker ? choose : () => dialog.close();
  rows.forEach(({element, person}) => {
    if (order) element.onclick = () => select(person);
    else element.querySelector('[data-edit]').onclick = () => showEditor(person);
  });
  if (!order) return;

  find('#choose').onclick = choose;
  form.onsubmit = event => {
    event.preventDefault();
    select({name: form.elements.customer.value.trim(), phone: form.elements.phone.value.trim(), email: form.elements.email.value.trim()});
  };
  order.onsubmit = event => {
    if (!order.elements.customer.value) {
      event.preventDefault();
      choose();
    }
  };
  const id = new URLSearchParams(location.search).get('customer');
  const match = rows.find(row => String(row.person.id) === id);
  if (match) {
    select(match.person);
    find('#new-order').open = true;
  }

  function preview() {
    const option = order.elements.product.selectedOptions[0];
    const output = find('#availability');
    if (!option.value) {
      output.textContent = 'Stock leaves the yard only when a dispatch is recorded.';
      return;
    }
    const stock = Number(option.dataset.stock);
    const pending = Number(option.dataset.pending);
    const short = pending + Number(order.elements.units.value) - stock;
    output.textContent = [stock.toLocaleString() + ' finished', Number(option.dataset.curing).toLocaleString() + ' curing', pending.toLocaleString() + ' already ordered',
      short > 0 ? short.toLocaleString() + ' short of finished stock' : 'Enough stock for all orders'].join(' · ');
  }
  order.addEventListener('input', preview);
  preview();
})();
