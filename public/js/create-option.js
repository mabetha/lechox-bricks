(() => {
  const dialog = document.querySelector('.picker-dialog');
  const form = dialog.querySelector('form');
  const error = form.querySelector('[role="alert"]');
  const submit = form.querySelector('[type="submit"]');
  const cancel = form.querySelector('[data-dismiss]');
  let chooseOption;

  const selects = [...document.querySelectorAll('.option-picker select')];
  dialog.addEventListener('create-option', event => {
    chooseOption = event.detail.choose;
    form.querySelector('[autofocus]').value = event.detail.name;
    error.hidden = true;
    dialog.showModal();
  });
  cancel.onclick = () => dialog.close();
  dialog.oncancel = event => {
    if (submit.disabled) event.preventDefault();
  };
  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (submit.disabled) return;
    error.hidden = true;
    submit.disabled = cancel.disabled = true;
    try {
      const response = await fetch(location.href, {
        method: 'POST', headers: {Accept: 'application/json'}, body: new FormData(form)
      });
      if (response.status === 403) {
        error.textContent = 'Your session expired. Reload the page and sign in again.';
        error.hidden = false;
        return;
      }
      const result = await response.json();
      if (!response.ok) {
        error.textContent = result.error;
        error.hidden = false;
        return;
      }
      document.querySelectorAll('input[name="token"]').forEach(input => input.value = result.token);
      const {name, id} = result.role ?? {name: result.category, id: result.category};
      for (const select of selects) {
        const before = [...select.options].find(option => option.value && option.text.localeCompare(name) > 0);
        select.add(new Option(name, id), before || null);
      }
      chooseOption(String(id));
      dialog.close();
    } catch {
      error.textContent = 'Could not confirm the new option. Check your connection and try again.';
      error.hidden = false;
    } finally {
      submit.disabled = cancel.disabled = false;
    }
  });
})();
