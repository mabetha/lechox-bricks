(() => {
  const toggle = document.getElementById('menu-toggle');
  const sidebar = toggle.closest('aside');
  const desktop = document.getElementById('sidebar-toggle');
  const mobile = window.matchMedia('(max-width: 900px)');
  const groups = [...sidebar.querySelectorAll('.nav-group')];
  const preference = 'lechox.office.compact';
  let compact = false;
  try { compact = localStorage.getItem(preference) === '1'; } catch { /* Storage is optional. */ }

  // An icon strip needs all links visible. Restore the user's expanded groups
  // when returning to labelled navigation or switching to a mobile screen.
  const expanded = new Set(groups.filter(group => group.open));
  function updateSidebar() {
    const strip = compact && !mobile.matches;
    document.body.classList.toggle('compact-menu', strip);
    desktop.setAttribute('aria-expanded', String(!strip));
    desktop.title = strip ? 'Expand sidebar' : 'Collapse sidebar';
    desktop.setAttribute('aria-label', desktop.title);
    for (const group of groups) group.open = strip || expanded.has(group);
  }
  for (const group of groups) {
    group.addEventListener('toggle', () => {
      if (document.body.classList.contains('compact-menu')) return;
      if (group.open) expanded.add(group);
      else expanded.delete(group);
    });
  }
  desktop.addEventListener('click', () => {
    compact = !compact;
    try { localStorage.setItem(preference, compact ? '1' : '0'); } catch { /* Use in-memory state. */ }
    updateSidebar();
  });

  function setOpen(open) {
    sidebar.classList.toggle('open', open);
    toggle.setAttribute('aria-expanded', String(open));
  }
  toggle.hidden = desktop.hidden = false;
  updateSidebar();
  toggle.addEventListener('click', () => setOpen(!sidebar.classList.contains('open')));
  mobile.addEventListener('change', () => {
    setOpen(false);
    updateSidebar();
  });
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && sidebar.classList.contains('open')) {
      setOpen(false);
      toggle.focus();
    }
  });
  for (const type of ['click', 'focusin']) {
    document.addEventListener(type, event => {
      if (!sidebar.contains(event.target)) setOpen(false);
    });
  }
})();
