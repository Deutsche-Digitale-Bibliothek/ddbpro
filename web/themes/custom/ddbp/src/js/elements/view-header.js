const viewHeaderLinkWrapper = document.querySelector('.view-header__link-wrapper');
const viewHeaderLink = document.querySelector('.view-header__link');
const viewHeaderButton = viewHeaderLink && viewHeaderLink.querySelector('button');
const viewHeaderSelect = viewHeaderLink && viewHeaderLink.querySelector('.view-header__link-select');
const viewHeaderSelectLink = viewHeaderSelect && viewHeaderSelect.querySelector('a');
const viewHeaderTitle = document.querySelector('.view-header__header-wrapper h1');

const linkOpenClass = 'view-header__link--open';
let open = false;

const toggleDisplay = () => {
  if (open) {
    hide();
  } else {
    show();
  }
};

const hide = () => {
  viewHeaderLink.style.height = `${viewHeaderSelect.scrollHeight}px`;

  viewHeaderButton.setAttribute('aria-expanded', false);
  viewHeaderSelect.setAttribute('aria-hidden', true);
  viewHeaderLink.classList.remove(linkOpenClass);

  viewHeaderSelectLink.setAttribute('tabindex', -1);
  open = false;
};

const show = () => {
  viewHeaderLink.style.height = `${viewHeaderSelect.scrollHeight * 2}px`;

  viewHeaderButton.setAttribute('aria-expanded', true);
  viewHeaderSelect.setAttribute('aria-hidden', false);
  viewHeaderLink.classList.add(linkOpenClass);

  viewHeaderSelectLink.setAttribute('tabindex', 0);
  open = true;
};

if (viewHeaderLinkWrapper && viewHeaderButton && viewHeaderSelectLink && viewHeaderTitle) {
  viewHeaderLinkWrapper.addEventListener('focusout', (event) => {
    if (open && !viewHeaderLinkWrapper.contains(event.relatedTarget)) {
      hide();
    }
  });

  viewHeaderSelectLink.setAttribute('tabindex', -1);

  const newSpan = document.createElement('span');
  newSpan.classList.add('visually-hidden');
  newSpan.textContent = viewHeaderButton.textContent;
  viewHeaderTitle.appendChild(newSpan);

  viewHeaderButton.addEventListener('click', toggleDisplay);

  window.addEventListener('keydown', ({ key }) => {
    if (open && (key === 'Escape' || key === 'Esc')) {
      hide();
      viewHeaderButton.focus();
    }
  });

  document.addEventListener('click', ({ target }) => {
    if (open && !viewHeaderLinkWrapper.contains(target)) {
      hide();
    }
  });
}
