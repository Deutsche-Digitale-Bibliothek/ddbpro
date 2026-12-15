Drupal.behaviors.ddbpLinkWrap = {
  attach(context) {
    const links = context.querySelectorAll('.text-formatted a[href], .link-cta, .copyright__item a[href]');
    links.forEach((link) => {
      // Preserve nested markup, including any <wbr> elements already added.
      if (link.childElementCount || link.matches('.button, .document-teaser__download-link')) return;

      // A trailing space (including &nbsp;) can leave the arrow on its own line.
      const text = link.textContent;
      const label = text.trimEnd();
      if (!label) return;
      if (label !== text) {
        link.textContent = label;
        link.after(text.slice(label.length));
      }

      // Prefer breaks at URL separators, keeping the protocol and host together.
      // <wbr> adds no characters to the copied URL.
      if (!/^https?:\/\/\S+$/i.test(label.trimStart())) return;
      const parts = label.split(/(?<=[^/][/?&#])(?=[^/])/);
      if (parts.length > 1) {
        link.replaceChildren(...parts.flatMap((part, i) => i ? [document.createElement('wbr'), part] : [part]));
      }
    });
  },
};
