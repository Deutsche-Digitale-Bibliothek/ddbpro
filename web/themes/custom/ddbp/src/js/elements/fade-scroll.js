const fadeScroll = () => {
  const filters = document.querySelector('.view-ddb-glossary__filters');
  const container = document.querySelector('.view-ddb-glossary__filters-container');

  if (!filters || !container) return;

  filters.addEventListener('scroll', () => {
    if (filters.scrollLeft < 1) {
      container.classList.add('scroll--start');
      container.classList.remove('scroll--end');
    } else {
      if (filters.scrollWidth - filters.clientWidth - filters.scrollLeft <= 1) {
        container.classList.add('scroll--end');
        container.classList.remove('scroll--start');
      } else {
        container.classList.add('scroll--end', 'scroll--start');
      }
    }
  });
};

const scrollToActive = () => {
  const letter = document.querySelector('.view-ddb-glossary__filter-link--active');

  // scroll to active element
  if (letter) {
    letter.scrollIntoView({ block: 'nearest', inline: 'center' });
  }
};

(() => {
  fadeScroll();
  scrollToActive();
})();
