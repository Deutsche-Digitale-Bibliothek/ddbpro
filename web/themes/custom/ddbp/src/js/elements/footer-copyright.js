const allImages = [...document.querySelectorAll('.main-content .responsive-image__copyright')];

const copyFooter = document.querySelector('.footer__copyright');
const copySection = copyFooter && copyFooter.querySelector('.copyright__items');
const copy = document.querySelector('.copyright');
const copyHeader = copy && copy.querySelector('.copyright__header');
const copyContent = copy && copy.querySelector('.copyright__content');

const copyOpenClass = 'copyright--open';
// Copyright markup can be inside an image link. Create its links only here.
const createLink = (span, href) => {
  const link = document.createElement('a');
  link.href = href;
  link.target = '_blank';
  link.rel = 'noopener';
  link.append(...span.childNodes);
  return link;
};

const appendToFooter = (image) => {
  const title = image.querySelector('.responsive-image__copyright-text-title');
  if (image.dataset.link && title) {
    const link = createLink(title, image.dataset.link);
    link.className = 'responsive-image__copyright-link';
    title.replaceWith(link);
  }

  image.querySelectorAll('.responsive-image__copyright-text span[data-link]').forEach((span) => {
    if (span.dataset.link) {
      span.appendChild(createLink(span, span.dataset.link));
    }
  });

  image.classList.add('copyright__item');
  copySection.appendChild(image);
};

if (copyHeader && copyContent && copySection && allImages.length) {
  const images = new Map();
  allImages.forEach((image) => {
    const url = image.querySelector('.responsive-image__copyright-image')?.style.backgroundImage;
    images.set(url || image, image);
  });
  images.forEach(appendToFooter);
  copyFooter.style.display = 'block';

  const anchors = copySection.querySelectorAll('a');
  const setOpen = (open) => {
    copy.classList.toggle(copyOpenClass, open);
    copyHeader.setAttribute('aria-expanded', open);
    copyContent.setAttribute('aria-hidden', !open);
    copyContent.inert = !open;
    anchors.forEach((a) => open ? a.removeAttribute('tabindex') : a.setAttribute('tabindex', '-1'));
    copyContent.style.maxHeight = open ? copyContent.scrollHeight + 'px' : '0px';
  };

  setOpen(false);
  copyHeader.addEventListener('click', () => setOpen(!copy.classList.contains(copyOpenClass)));
}
