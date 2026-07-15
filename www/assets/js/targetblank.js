document.querySelectorAll('a[href]').forEach(link => {
  const href = link.getAttribute('href');
  const url = new URL(link.href, window.location.href);
  if (
    url.origin !== window.location.origin ||
    href.startsWith('/-/')
  ) {
    link.target = '_blank';
    link.rel = 'noopener noreferrer';
  }
});
