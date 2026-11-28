document.querySelectorAll('[data-page-back]').forEach(link => {
  if (!document.referrer || history.length < 2) return;

  const previous = new URL(document.referrer);
  const app = new URL(link.dataset.appBase, location.origin);
  const allowedPaths = ['', 'index.php', 'admin', 'admin/', 'admin/index.php'];
  if (previous.origin !== app.origin || !allowedPaths.some(path => previous.pathname === app.pathname + path)) return;
  if (previous.pathname === location.pathname && previous.search === location.search) return;
  if (previous.searchParams.get('page') === 'logout') return;

  if (!link.hasAttribute('href')) {
    link.href = previous.href;
    link.removeAttribute('aria-disabled');
  }
  link.addEventListener('click', event => {
    if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    history.back();
  });
});
