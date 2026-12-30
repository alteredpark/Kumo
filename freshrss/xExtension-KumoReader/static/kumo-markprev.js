'use strict';
/* KumoReader: "Mark above as read" at the foot of an open article marks it and every unread article above it as read
   (in the list as it is now; FreshRSS sends them in one batch). */

(function () {
	const words = () => (window.context && window.context.extensions && window.context.extensions.kumoreader
		&& window.context.extensions.kumoreader.markprev) || {};

	function add(root) {
		(root || document).querySelectorAll('.flux .flux_content:not([data-kumo-markprev])').forEach((content) => {
			content.dataset.kumoMarkprev = '1';
			const bar = document.createElement('div');
			bar.className = 'kumo-markprev';
			const button = document.createElement('button');
			button.type = 'button';
			button.className = 'btn';
			button.textContent = words().button || 'Mark this and everything above as read';
			bar.appendChild(button);
			const footer = content.querySelector(':scope > footer, :scope > .bottom');
			content.insertBefore(bar, footer);
		});
	}

	document.addEventListener('click', (ev) => {
		const button = ev.target.closest('.kumo-markprev button');
		if (!button || typeof window.mark_read !== 'function') {
			return;
		}
		ev.preventDefault();
		let count = 0;
		for (let div = button.closest('.flux'); div; div = div.previousElementSibling) {
			if (div.classList.contains('flux') && div.classList.contains('not_read')) {
				window.mark_read(div, true, true);
				count++;
			}
		}
		const label = button.textContent;
		button.textContent = count ? (words().done || '%d marked as read').replace('%d', count) : (words().none || 'Nothing to mark');
		button.disabled = true;
		window.setTimeout(() => { button.textContent = label; button.disabled = false; }, 2000);
	});

	function start() {
		add();
		document.addEventListener('freshrss:load-more', () => add());
	}

	if (window.context && window.context.extensions) {
		start();
	} else {
		document.addEventListener('freshrss:globalContextLoaded', start, { once: true });
	}
})();
