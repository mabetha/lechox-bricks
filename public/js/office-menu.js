const toggle = document.getElementById('menu-toggle');
const sidebar = toggle.closest('aside');
const mobile = window.matchMedia('(max-width: 900px)');
toggle.hidden = false;

function setOpen(open) {
  sidebar.classList.toggle('open', open);
  toggle.setAttribute('aria-expanded', String(open));
}

toggle.addEventListener('click', () => setOpen(!sidebar.classList.contains('open')));
mobile.addEventListener('change', () => setOpen(false));
document.addEventListener('keydown', event => {
  if (event.key === 'Escape' && sidebar.classList.contains('open')) {
    setOpen(false);
    toggle.focus();
  }
});
document.addEventListener('click', event => {
  if (!sidebar.contains(event.target)) setOpen(false);
});
document.addEventListener('focusin', event => {
  if (!sidebar.contains(event.target)) setOpen(false);
});
