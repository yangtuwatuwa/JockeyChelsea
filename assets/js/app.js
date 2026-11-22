document.addEventListener('submit', function (event) {
  const form = event.target;
  if (form.matches('[data-confirm]') && !window.confirm(form.dataset.confirm)) event.preventDefault();
});
document.querySelectorAll('[data-stock-total]').forEach((input) => {
  input.addEventListener('input', () => {
    const available = document.querySelector('[name="available_stock"]');
    if (available) available.max = input.value;
  });
});
