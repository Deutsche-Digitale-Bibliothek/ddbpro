// A tab can stay open or be restored from the browser cache after the event.
const calendar = document.querySelector('.event__calendar[data-end]');
if (calendar) {
  const end = Number(calendar.dataset.end) * 1000;
  const checkEnd = () => {
    const remaining = end - Date.now();
    if (remaining > 0) {
      // Avoid overflowing the browser's signed 32-bit timeout for distant events.
      window.setTimeout(checkEnd, Math.min(remaining, 2147483647));
    }
    else {
      calendar.remove();
    }
  };
  checkEnd();
}
