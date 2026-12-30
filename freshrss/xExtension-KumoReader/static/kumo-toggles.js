'use strict';
/* KumoReader: the toolbar's four state buttons become two three-way buttons. One cycles unread -> read -> both,
   the other favourites -> non-favourites -> both; each shows the icon of what it is showing now. The view buttons (list,
   grid, reader, and any an extension adds) become one button the same way: it shows the view you are in and opens the next. FreshRSS keeps the
   state in the address (state=, a sum of read 1, unread 2, favourite 4, non-favourite 8), so each button is a link to
   the next state, like the buttons it replaces. */

(function () {
	const READ = 1, UNREAD = 2, FAV = 4, NONFAV = 8;
	const words = () => ((window.context && window.context.extensions && window.context.extensions.kumoreader) || {}).toggles || {};

	function icon(link) {
		return link ? link.querySelector('img.icon, svg, .icon') : null;
	}

	function on(link) {
		return !!link && link.getAttribute('aria-checked') === 'true';
	}

	/** 'a' only, 'b' only or both, from the two buttons FreshRSS drew */
	function mode(a, b) {
		const x = on(a), y = on(b);
		return x === y ? 'both' : (x ? 'a' : 'b');
	}

	function bits(m, a, b) {
		return m === 'a' ? a : (m === 'b' ? b : a | b);
	}

	function init() {
		const read = document.getElementById('toggle-read');
		const unread = document.getElementById('toggle-unread');
		const fav = document.getElementById('toggle-starred');
		const nonfav = document.getElementById('toggle-non-starred');
		if (!read || !unread || !fav || !nonfav || read.dataset.kumoToggle) {
			return;
		}
		const w = words();
		const readMode = mode(unread, read);	// a = unread, b = read
		const favMode = mode(fav, nonfav);	// a = favourites, b = non-favourites
		const pairs = [
			{ keep: unread, drop: read, m: readMode, next: { a: 'b', b: 'both', both: 'a' }, icons: { a: icon(unread), b: icon(read) },
				both: w.readBothIcon, label: { a: w.unread, b: w.read, both: w.readBoth },
				short: { a: w.unreadShort, b: w.readShort, both: w.readBothShort }, set: (m) => bits(m, UNREAD, READ) },
			{ keep: fav, drop: nonfav, m: favMode, next: { a: 'b', b: 'both', both: 'a' }, icons: { a: icon(fav), b: icon(nonfav) },
				both: w.favBothIcon, label: { a: w.fav, b: w.nonfav, both: w.favBoth },
				short: { a: w.favShort, b: w.nonfavShort, both: w.favBothShort }, set: (m) => bits(m, FAV, NONFAV) },
		];
		const url = new URL(read.href, location.href);
		const stateOf = (r, f) => pairs[0].set(r) | pairs[1].set(f);

		pairs.forEach((p, i) => {
			const iconA = p.icons.a && p.icons.a.cloneNode(true);
			const iconB = p.icons.b && p.icons.b.cloneNode(true);
			const shown = p.m === 'a' ? iconA : (p.m === 'b' ? iconB : null);
			p.keep.textContent = '';
			if (shown) {
				p.keep.appendChild(shown);
			} else {
				const img = document.createElement('img');
				img.className = 'icon';
				img.alt = '';
				img.src = p.both;
				p.keep.appendChild(img);
			}
			const next = p.next[p.m];
			const target = new URL(url);
			target.searchParams.set('state', String(i === 0 ? stateOf(next, favMode) : stateOf(readMode, next)));
			p.keep.href = target.pathname + target.search + target.hash;
			p.keep.classList.toggle('active', p.m !== 'both');
			p.keep.setAttribute('aria-checked', p.m === 'both' ? 'false' : 'true');
			p.keep.removeAttribute('role');
			p.keep.title = (p.label[p.m] || '') + (w.click && p.short[next] ? ' · ' + w.click + ' ' + p.short[next] : '');
			p.keep.dataset.kumoToggle = p.m;
			p.drop.hidden = true;
			p.drop.style.display = 'none';
		});
		read.dataset.kumoToggle = 'hidden';
		views(w);
		sidebarButton(w);
	}

	/** The global view has no sidebar, so FreshRSS draws no sidebar button: a greyed-out one keeps the toolbar's shape */
	function sidebarButton(w) {
		const menu = document.querySelector('.nav_menu');
		const first = menu && menu.querySelector('#nav_menu_actions');
		if (!first || document.getElementById('nav_menu_toggle_aside') || !document.body.classList.contains('global')) {
			return;
		}
		const sample = menu.querySelector('img.icon[src*="/icons/"]');
		const group = document.createElement('div');
		group.id = 'nav_menu_toggle_aside';
		group.className = 'group kumo-no-sidebar';
		const button = document.createElement('button');
		button.type = 'button';
		button.className = 'btn';
		button.disabled = true;
		button.title = w.noSidebar || '';
		if (sample) {
			const img = document.createElement('img');
			img.className = 'icon';
			img.alt = '';
			img.src = sample.getAttribute('src').replace(/[^/]+$/, 'category.svg');
			button.appendChild(img);
		}
		group.appendChild(button);
		menu.insertBefore(group, first);
	}

	/** The view buttons: the one for the current view stays, showing its icon, and links to the next view */
	function views(w) {
		const group = document.getElementById('nav_menu_views');
		const links = group ? [...group.querySelectorAll(':scope > a.btn')] : [];
		const current = links.findIndex((a) => a.classList.contains('active'));
		if (links.length < 2 || current < 0 || group.dataset.kumoViews) {
			return;
		}
		group.dataset.kumoViews = '1';
		const here = links[current];
		const next = links[(current + 1) % links.length];
		here.href = next.getAttribute('href');
		here.title = (here.title || '') + (w.click && next.title ? ' · ' + w.click + ' ' + next.title.toLowerCase() : '');	// "Normal view · click for global view"
		links.forEach((a) => {
			if (a !== here) {
				a.hidden = true;
				a.style.display = 'none';
			}
		});
	}

	function start() {	// the words come with FreshRSS's settings, read into its global context
		if (window.context && window.context.extensions) {
			init();
		} else {
			document.addEventListener('freshrss:globalContextLoaded', init, { once: true });
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
