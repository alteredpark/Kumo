'use strict';
/* KumoReader: published-date column in the article list, last column on the right, in the format chosen on the settings page
   (by default the time, then the day, month and year with no separator: "13:28 221126"). The column is as wide as its
   widest date, so every row's date starts on the same line. */

(function () {
	const DEFAULTS = { date: 'DDMMYY', time: 'HH:mm', order: 'time', sep: ' ' };
	let options = DEFAULTS;

	function addDates(root) {
		let added = false;
		root.querySelectorAll('.flux:not([data-kumo-date]) > .flux_header').forEach((header) => {
			header.parentElement.setAttribute('data-kumo-date', '');
			const source = header.querySelector('time[datetime]');	// needs the date shown in the article list (the default)
			const d = source ? new Date(source.getAttribute('datetime')) : null;
			if (!d || isNaN(d.getTime())) {
				return;
			}
			const li = document.createElement('li');
			li.className = 'item kumo-pubdate';
			const time = document.createElement('time');
			time.dateTime = source.getAttribute('datetime');
			time.textContent = window.kumoFormatDate(d, options);
			time.title = d.toLocaleString();
			li.appendChild(time);
			header.appendChild(li);
			added = true;
		});
		if (added) {
			fitColumn();
		}
	}

	/** One width for the whole column: the widest date, plus the column's own padding */
	function fitColumn() {
		let widest = 0;
		document.querySelectorAll('.kumo-pubdate > time').forEach((t) => { widest = Math.max(widest, t.getBoundingClientRect().width); });
		if (widest > 0) {	// on the page, so the global view's panel gets it too
			document.documentElement.style.setProperty('--kumo-date-width', `${Math.ceil(widest)}px`);
		}
	}

	function init() {
		const kumo = window.context && window.context.extensions && window.context.extensions.kumoreader;
		options = Object.assign({}, DEFAULTS, (kumo && kumo.dates) || {});
		addDates(document);
		const stream = document.body;	// the list, and the global view's panel, which sits outside #stream
		let pending = false;
		new MutationObserver(() => {
			if (!pending) {
				pending = true;
				requestAnimationFrame(() => { pending = false; addDates(document); });
			}
		}).observe(stream, { subtree: true, childList: true });
	}

	function start() {	// the format comes with FreshRSS's settings, read into its global context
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
