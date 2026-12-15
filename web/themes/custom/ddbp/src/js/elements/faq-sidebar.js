import { throttle } from '../helpers/throttle';
import { resolveTarget } from '../helpers/smooth-scroll';

const $ = jQuery;
const $window = $(window);
const $htmlBody = $('html, body');

const anchorActiveClass = 'view-faq__nav-link--active';
const anchorClass = 'view-faq__nav-link';

const $anchorItems = $('.view-faq__nav');
const anchors = $(`.${anchorClass}`);

const $anchorsSections = $('.view-content__item');

const scrollingOffset = 200;
const justifyOffset = 30;
const speed = 800;

const scrollSpy = () => {
  const currentSection = getActiveSections();
  if (currentSection) {
    setActive(currentSection);
  }
};

function getActiveSections() {
  let current = -1;
  const sections = [];
  $anchorsSections.each((index) => {
    const scrollTop = $window.scrollTop();
    const sectionOffsetTop =
        $anchorsSections[index].offsetTop -
        scrollingOffset -
        justifyOffset;
    const sectionIsDefined = $anchorsSections[index].id !== '';

    if (scrollTop >= sectionOffsetTop && sectionIsDefined) {
      current++;
      sections[current] = $anchorsSections[index].id;
    }
  });

  return sections[current];
}

function setActive(key) {
  const $activeAnchor = anchors.filter((_, anchor) => resolveTarget(anchor.hash)?.id === key);
  if (!$activeAnchor.hasClass(anchorActiveClass)) {
    anchors.removeClass(anchorActiveClass);
    $activeAnchor.addClass(anchorActiveClass);
  }
}

function enableSmoothScrollingAnchors() {
  anchors.on('click', (e) => {
    const anchor = e.currentTarget;
    if (e.isDefaultPrevented() || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey ||
      anchor.origin !== location.origin || anchor.pathname !== location.pathname || anchor.search !== location.search) {
      return;
    }
    const target = resolveTarget(anchor.hash);
    if (!target) return;

    e.preventDefault();
    $htmlBody.stop().animate({
      scrollTop: $(target).offset().top - 100
    }, speed).promise().done(() => {
      target.setAttribute('tabindex', '-1');
      target.focus({preventScroll: true});
    });
  });
}

if ($anchorItems.length > 0) {
  enableSmoothScrollingAnchors();
  // Throttle scroll event for better performance.
  $window.scroll(() => {
    throttle(scrollSpy, 250);
  });
}
