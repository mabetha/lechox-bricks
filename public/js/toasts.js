(() => {
  for (const toast of document.querySelectorAll('.toast-stack .toast')) {
    const close = toast.querySelector('button');
    const delay = toast.matches('.toast-error, .toast-warning') ? 8000 : 5000;
    let timer;
    function dismiss() {
      clearTimeout(timer);
      toast.remove();
    }
    function schedule() {
      clearTimeout(timer);
      if (!toast.matches(':hover, :focus-within')) timer = setTimeout(dismiss, delay);
    }
    close.hidden = false;
    close.addEventListener('click', dismiss);
    toast.addEventListener('mouseenter', () => clearTimeout(timer));
    toast.addEventListener('mouseleave', schedule);
    toast.addEventListener('focusin', () => clearTimeout(timer));
    toast.addEventListener('focusout', schedule);
    schedule();
  }
})();
