const header = document.querySelector('header');
const menu = document.querySelector('#menu');
const nav = document.querySelector('nav');
const links = [...nav.querySelectorAll('a')];

function setMenu(open) {
  nav.classList.toggle('open', open);
  menu.setAttribute('aria-expanded', String(open));
}

menu.onclick = () => setMenu(!nav.classList.contains('open'));
document.addEventListener('click', event => {
  if (!menu.contains(event.target)) setMenu(false);
});
document.addEventListener('keydown', event => {
  if (event.key === 'Escape' && nav.classList.contains('open')) {
    setMenu(false);
    menu.focus();
  }
});
header.addEventListener('focusout', event => {
  if (!header.contains(event.relatedTarget)) setMenu(false);
});

function updateHeader() {
  header.classList.toggle('dark', window.scrollY > 20);
  const atEnd = window.scrollY + innerHeight >= document.documentElement.scrollHeight - 2;
  let active = links[0];
  for (const link of links) {
    if (atEnd || document.querySelector(link.hash).getBoundingClientRect().top <= header.offsetHeight + 30) {
      active = link;
    }
  }
  for (const link of links) {
    if (link === active) link.setAttribute('aria-current', 'location');
    else link.removeAttribute('aria-current');
  }
}

window.addEventListener('scroll', updateHeader, { passive: true });
window.addEventListener('resize', updateHeader);
updateHeader();
