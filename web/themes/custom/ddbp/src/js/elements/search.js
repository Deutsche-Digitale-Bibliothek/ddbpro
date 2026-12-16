import scrollLock from '../helpers/scroll-lock';
import overlay from '../helpers/overlay';
import { closeSubmenu } from './navigation';

const $ = jQuery;
const searchForms = '.search-toggle + .search-form';

const openSearch = (trigger) => {
  const input = trigger.nextElementSibling?.querySelector('input[type="search"]');
  if (!input) return;

  // Release the previous submenu's keyboard and overlay handlers before switching.
  closeSubmenu();
  $('.main-menu > .menu-items > .menu-item:not(.menu-item__search)').addClass('inactive');
  $('#main-menu').addClass('main-menu--open');
  $('.content-main').addClass('content-main--search-open');
  $(searchForms).addClass('search-form--open');
  overlay.fadeIn();
  scrollLock.lock();
  input.focus();
};

const closeSearch = (keepMenuOpen = false) => {
  $(searchForms).removeClass('search-form--open');
  $('.content-main').removeClass('content-main--search-open');
  if (keepMenuOpen) return;

  $('#main-menu > .menu-items > .menu-item').removeClass('inactive');
  $('#main-menu').removeClass('main-menu--open');
  overlay.fadeOut();
  scrollLock.unlock();
  $('.search-toggle:visible').first().focus();
};

// Resolve the current button and form even when Drupal replaces the menu.
$(document).on('click', '.search-toggle', (event) => {
  if ($('.content-main--search-open').length) {
    closeSearch();
  } else {
    openSearch(event.currentTarget);
  }
});

$(document).on('input', `${searchForms} input`, ({ currentTarget: input }) => {
  $(input).siblings('.search-form__icon--reset').toggle(input.value !== '');
});

$(document).on('reset', `${searchForms} form`, ({ currentTarget: form }) => {
  $(form).find('.search-form__icon--reset').hide();
  form.querySelector('input').focus();
});

window.addEventListener('keyup', ({ key }) => {
  if (!$('.content-main--search-open').length) return;
  if (key === 'Escape' || key === 'Esc' || (key === 'Tab' && !document.activeElement.closest(searchForms))) {
    closeSearch();
  }
});

window.addEventListener('click', ({ target }) => {
  if (!$('.content-main--search-open').length || target.closest('.search-toggle, .menu-item__search, .header__content-bottom')) return;
  closeSearch(!!target.closest('button.menu-item__link'));
});
