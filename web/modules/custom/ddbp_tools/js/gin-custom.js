(() => {
  // Keep the end date of a multi-day event unless the new start is later.
  const startDate = document.querySelector('.form-item--field-date-0-value-date input');
  const endDate = document.querySelector('.form-item--field-date-0-end-value-date input');

  if (startDate && endDate) {
    startDate.addEventListener('change', () => {
      if (startDate.value && (!endDate.value || endDate.value < startDate.value)) {
        endDate.value = startDate.value;
      }
    });
  }
})();
