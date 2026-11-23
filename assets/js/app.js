document.addEventListener('submit', function (event) {
  const form = event.target;
  if (form.matches('[data-confirm]') && !window.confirm(form.dataset.confirm)) event.preventDefault();
  if (form.matches('[data-confirm-payment]')) {
    const status = form.querySelector('[name="status"]');
    if (status.value === 'sudah_dibayar' && status.value !== status.dataset.originalStatus && !window.confirm(form.dataset.confirmPayment)) event.preventDefault();
  }
});
const currentNavigation = document.querySelector('.sidebar a[aria-current="page"]');
if (currentNavigation && window.matchMedia('(max-width: 850px)').matches) {
  const navigation = currentNavigation.closest('.sidebar-nav');
  navigation.scrollLeft = currentNavigation.offsetLeft - navigation.offsetLeft - 12;
}
document.querySelectorAll('[data-print]').forEach((button) => {
  button.addEventListener('click', () => window.print());
});
document.querySelectorAll('[data-stock-total]').forEach((input) => {
  input.addEventListener('input', () => {
    const available = document.querySelector('[name="available_stock"]');
    if (available) available.max = input.value;
  });
});
