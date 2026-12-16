import scrollLock from '@/js/helpers/scroll-lock';
import overlay from '@/js/helpers/overlay';

const $ = jQuery;

let activeMenu = null;

const resetSubmenus = () => {
  const submenus = $('.sub-menu-items');
  submenus.removeClass('sub-menu-items--active sub-menu-items--no-transition');
  submenus.find('a, button').attr('tabindex', -1);
  submenus.find('ul.menu-items').attr('aria-hidden', true);
  $('.main-menu button.menu-item__link').attr('aria-expanded', false);
  activeMenu = null;
};

export const closeSubmenu = () => {
  if (!activeMenu) return;

  resetSubmenus();
  $('.main-menu > .menu-items > .menu-item').removeClass('inactive');
  $('.main-menu__search-button').removeClass('inactive');
  $('#main-menu').removeClass('main-menu--open');
  overlay.fadeOut(closeSubmenu);
  scrollLock.unlock();
  Drupal.announce(Drupal.t('Menü geschlossen'));
};

$(() => {
  resetSubmenus();

  $(document).on('click', 'button.menu-item__link', (e) => {
    const button = $(e.currentTarget);
    const li = button.parent();
    const isAlreadyOpen = $('#main-menu').hasClass('main-menu--open');

    // close menu on click of opened menu link
    if (activeMenu?.is(li)) {
      e.preventDefault();
      closeSubmenu();
      return;
    }

    if (isAlreadyOpen) {
      resetSubmenus();
      $('.sub-menu-items').addClass('sub-menu-items--no-transition');
    }

    // set classes & aria
    $('.main-menu > .menu-items > .menu-item').addClass('inactive');
    li.removeClass('inactive');

    $('.main-menu__search-button').addClass('inactive');
    button.attr('aria-expanded', true);
    const submenu = li.find('.sub-menu-items');
    submenu.find('a, button').attr('tabindex', 0);
    submenu.find('ul.menu-items').attr('aria-hidden', false);
    submenu.addClass('sub-menu-items--active');

    // set active menu el
    activeMenu = li;

    // fade in overlay
    overlay.fadeIn(closeSubmenu);
    if (!isAlreadyOpen) scrollLock.lock();

    // focus first submenu link
    submenu.find('.menu-item__link').first().focus();

    Drupal.announce(
      Drupal.t('Menü geöffnet')
    );

    $('#main-menu').addClass('main-menu--open');
  });

  $(document).on('click', '.sub-menu-items__close-button', closeSubmenu);

  // -- keyboard nav --
  $(document).on('keyup', function (e) {
    if (!activeMenu) return;
    if (e.key === 'Esc' || e.key === 'Escape') {
      const trigger = activeMenu.children('button.menu-item__link');
      closeSubmenu();
      trigger.focus();
    } else if (e.key === 'Tab' && !activeMenu.find('.sub-menu-items :focus').length) {
      closeSubmenu();
    }
  });
});
