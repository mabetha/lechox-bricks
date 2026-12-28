const password = document.getElementById('login-password');
const toggle = document.querySelector('[aria-controls="login-password"]');
toggle.hidden = false;
toggle.addEventListener('click', () => {
  const reveal = password.type === 'password';
  password.type = reveal ? 'text' : 'password';
  toggle.textContent = reveal ? 'Hide password' : 'Show password';
});
