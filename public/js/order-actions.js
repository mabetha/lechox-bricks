document.querySelector('.order-register').addEventListener('click', event => {
  const button = event.target.closest('button');
  if (!button) return;
  if (button.hasAttribute('data-dismiss')) {
    button.closest('dialog').close();
  } else if (button.hasAttribute('aria-controls')) {
    document.getElementById(button.getAttribute('aria-controls')).showModal();
  }
});
