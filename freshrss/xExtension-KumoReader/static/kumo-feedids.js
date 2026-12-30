'use strict';
/* KumoReader: a "Show IDs" button on the Subscription management page: each feed and category shows its FreshRSS ID
   (for the API, the command line and filters such as f:12), and a second click hides them again. The same idea as the
   ShowFeedID extension. */

(function () {
	function init() {
		const kumo = window.context && window.context.extensions && window.context.extensions.kumoreader;
		const w = (kumo && kumo.feedids) || {};
		const heading = document.querySelector('main.post h1');
		if (!heading || !document.querySelector('.box .box-content[data-cat-id]') || document.getElementById('kumo-show-ids')) {
			return;
		}
		const button = document.createElement('button');
		button.type = 'button';
		button.id = 'kumo-show-ids';
		button.className = 'btn';
		button.textContent = w.show || 'Show IDs';
		const bar = document.createElement('div');
		bar.className = 'kumo-show-ids';
		bar.appendChild(button);
		heading.after(bar);

		button.addEventListener('click', () => {
			const showing = document.querySelector('.kumo-id') !== null;
			document.querySelectorAll('.kumo-id').forEach((el) => el.remove());
			button.textContent = showing ? (w.show || 'Show IDs') : (w.hide || 'Hide IDs');
			if (showing) {
				return;
			}
			const tag = (id) => {
				const span = document.createElement('span');
				span.className = 'kumo-id';
				span.textContent = `ID ${id}`;
				return span;
			};
			document.querySelectorAll('li.item.feed[data-feed-id]').forEach((feed) => {
				const name = feed.querySelector('.item-title');
				if (name) name.appendChild(tag(feed.dataset.feedId));
			});
			document.querySelectorAll('.box > .box-content[data-cat-id]').forEach((list) => {
				const name = list.parentElement.querySelector('.box-title h2, .box-title .title');
				if (name) name.appendChild(tag(list.dataset.catId));
			});
		});
	}

	function start() {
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
