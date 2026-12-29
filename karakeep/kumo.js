/* Kumo theme for Karakeep, by alteredpark: https://github.com/alteredpark/Kumo
   Sidebar lists with sub-lists: the theme stretches the expand button over the whole row, so clicking the row only opened
   and closed it. This makes the row work like a FreshRSS category: clicking a list that isn't open shows its bookmarks
   and expands it; clicking the list that is already open, or a heading with no page of its own (Shared lists), expands or
   collapses it. Ctrl, Shift and middle clicks are left alone. */
(() => {
  if (window.__kumoLists) return;
  window.__kumoLists = true;
  document.addEventListener('click', (e) => {
    if (e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
    const btn = e.target instanceof Element && e.target.closest('ul.sidebar-scrollbar li > div > button.shrink-0[aria-expanded]');
    if (!btn) return;
    const link = btn.parentElement.querySelector(':scope > a[href]');
    const href = link && link.getAttribute('href');
    if (!href || href === '#' || location.pathname === href) return;   // a heading with no page (Shared lists), or already open: just expand or collapse
    if (btn.getAttribute('aria-expanded') === 'true') { e.preventDefault(); e.stopPropagation(); }   // open, and stay expanded
    setTimeout(() => link.click(), 0);
  }, true);
})();
