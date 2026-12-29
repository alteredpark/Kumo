/* Kumo theme for Immich, by alteredpark: https://github.com/alteredpark/Kumo
   Sidebar, with the arrows hidden by kumo.css:
   - Albums (a row with a list under it) works like a FreshRSS category: clicking it from another page shows the albums
     page and opens the list; clicking it on the albums page opens or closes the list.
   - A section heading (LIBRARY) folds and unfolds the rows under it, and the browser remembers it.
   Ctrl, Shift and middle clicks are left alone. */
(() => {
  if (window.__kumoImmich) return;
  window.__kumoImmich = true;
  const KEY = 'kumo-folded-sections';
  const folded = () => { try { return JSON.parse(localStorage.getItem(KEY)) || []; } catch { return []; } };
  const isHeading = (el) => el && el.matches && el.matches('div.ps-6') && el.querySelector(':scope > p.text-xs');
  const apply = () => {
    const f = folded();
    document.querySelectorAll('.immich-scrollbar div.ps-6 > p.text-xs').forEach((p) => {
      const head = p.parentElement, name = p.textContent.trim(), shut = f.includes(name);
      head.dataset.kumoFolded = shut ? 'true' : 'false';
      for (let n = head.nextElementSibling; n && !isHeading(n); n = n.nextElementSibling) n.style.display = shut ? 'none' : '';
    });
  };
  document.addEventListener('click', (e) => {
    if (e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || !(e.target instanceof Element)) return;
    const head = e.target.closest('.immich-scrollbar div.ps-6');
    if (isHeading(head)) {
      const name = head.querySelector(':scope > p').textContent.trim(), f = folded(), i = f.indexOf(name);
      i < 0 ? f.push(name) : f.splice(i, 1);
      localStorage.setItem(KEY, JSON.stringify(f)); apply(); return;
    }
    const link = e.target.closest('.immich-scrollbar div.relative.flex.items-center > a[href]');
    const btn = link && link.parentElement.querySelector(':scope > button');
    if (!btn) return;
    const open = !!link.parentElement.nextElementSibling?.querySelector('a[href]');
    if (location.pathname === link.getAttribute('href')) { e.preventDefault(); btn.click(); }   // on its page: open or close
    else if (!open) setTimeout(() => btn.click(), 0);   // from elsewhere: go there and open the list
  }, true);
  new MutationObserver(() => { clearTimeout(window.__kumoT); window.__kumoT = setTimeout(apply, 50); })
    .observe(document.documentElement, { childList: true, subtree: true });
})();
