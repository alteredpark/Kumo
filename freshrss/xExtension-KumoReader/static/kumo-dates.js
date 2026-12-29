'use strict';
/* KumoReader: published-date column in the article list, last column on the right: the time, then the day, month and year with no separator, "13:28 221126" */

(function () {
	const pad = (n) => String(n).padStart(2, '0');
	const formatDate = (d) => `${pad(d.getHours())}:${pad(d.getMinutes())} ${pad(d.getDate())}${pad(d.getMonth() + 1)}${pad(d.getFullYear() % 100)}`;

	function addDates(root) {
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
			time.textContent = formatDate(d);
			time.title = d.toLocaleString();
			li.appendChild(time);
			header.appendChild(li);
		});
	}

	function init() {
		addDates(document);
		const stream = document.getElementById('stream') || document.body;
		let pending = false;
		new MutationObserver(() => {
			if (!pending) {
				pending = true;
				requestAnimationFrame(() => { pending = false; addDates(document); });
			}
		}).observe(stream, { subtree: true, childList: true });
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
