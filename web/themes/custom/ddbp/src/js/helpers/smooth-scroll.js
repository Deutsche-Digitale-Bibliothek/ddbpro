const $ = jQuery;
const $bodyHtml = $('body, html');

export const resolveTarget = (hash) => {
  if (!hash) return null;
  let name = hash.slice(1);
  try {
    name = decodeURIComponent(name);
  } catch {
    // A literal percent sign can also be part of an element ID.
  }
  return document.getElementById(name) || document.getElementsByName(name)[0];
};

const smoothScroll = (target) => {
  target.focus({preventScroll: true});
  if (document.activeElement !== target) {
    target.setAttribute('tabindex', '-1');
    target.focus({preventScroll: true});
  }
  $bodyHtml.stop().animate({scrollTop: $(target).offset().top - 100}, 200);
};

$('a[href*="#"]:not([href="#"]):not(.view-faq__nav-link)')
  .on('click', function (event) {
    if (event.isDefaultPrevented() || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ||
      this.target === '_blank' || this.hasAttribute('download') ||
      this.origin !== location.origin || this.pathname !== location.pathname || this.search !== location.search) {
      return;
    }
    const target = resolveTarget(this.hash);
    if (!target) return;
    event.preventDefault();
    if (location.hash !== this.hash) history.pushState(history.state, '', this.hash);
    smoothScroll(target);
  });

$(window).on('load', () => {
  const target = resolveTarget(location.hash);
  if (target) smoothScroll(target);
});
