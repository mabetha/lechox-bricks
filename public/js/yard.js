(() => {
  for (const dialog of document.querySelectorAll('.form-dialog')) {
    const trigger = document.querySelector('[aria-controls="' + dialog.id + '"]');
    trigger.addEventListener('click', () => dialog.showModal());
    for (const button of dialog.querySelectorAll('[data-dismiss]')) {
      button.addEventListener('click', () => dialog.close());
    }
    dialog.addEventListener('close', () => {
      if (location.hash === '#' + dialog.id) {
        history.replaceState(history.state, '', location.pathname + location.search);
      }
      trigger.focus({preventScroll: true});
    });
  }

  // Existing dashboard and mixture planner shortcuts target this fragment.
  function openProduction() {
    const dialog = document.getElementById('record-production');
    if (location.hash === '#record-production' && dialog && !dialog.open) dialog.showModal();
  }
  window.addEventListener('hashchange', openProduction);
  openProduction();
})();

for (const button of document.querySelectorAll('[data-print-card]')) {
  button.addEventListener('click', () => {
    const card = button.closest('.cost-card');
    card.classList.add('printing');
    window.addEventListener('afterprint', () => card.classList.remove('printing'), {once: true});
    window.print();
  });
}
