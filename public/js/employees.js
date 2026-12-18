const filters = document.querySelector('.employee-filters');
const search = document.querySelector('#employee-search');
const statusFilter = document.querySelector('#employee-status');
const employees = [...document.querySelectorAll('.employee')];

function filterEmployees() {
  const term = search.value.trim().toLowerCase();
  for (const employee of employees) {
    const text = employee.querySelector('.employee-heading div').textContent.toLowerCase();
    employee.hidden = !text.includes(term) ||
      (statusFilter.value !== '' && employee.dataset.status !== statusFilter.value);
  }
  document.querySelector('#no-employees').hidden = employees.some(employee => !employee.hidden);
}

filters.hidden = false;
filters.addEventListener('input', filterEmployees);
filterEmployees();
