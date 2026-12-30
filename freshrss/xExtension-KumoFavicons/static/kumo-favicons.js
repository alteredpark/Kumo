'use strict';
/* KumoFavicons settings page: the bulk buttons go through the feeds one at a time (each search reads a feed and its website),
   showing the progress and then how many were found. The page is not reloaded: it may have been opened by sending a form,
   and the browser would ask to send it again. Based on Broad Site Icon Fetcher's script. */

(function () {
	function init() {
		const form = document.querySelector('form[data-kumo-favicons]');
		if (!form || form.dataset.kumoReady) {
			return;
		}
		form.dataset.kumoReady = '1';
		const status = form.querySelector('#kumo_favicons_status');
		const buttons = form.querySelectorAll('[data-icon-action]');
		const csrf = (window.context && window.context.csrf) || form.querySelector('input[name="_csrf"]').value;

		const post = async (action, args = {}) => {
			const response = await fetch(form.action, {
				method: 'POST',
				body: JSON.stringify(Object.assign({ _csrf: csrf, icon_action: action }, args)),
				headers: { 'Content-Type': 'application/json; charset=UTF-8' },
			});
			if (!response.ok) {
				throw new Error(`HTTP ${response.status}`);
			}
			return response.json();
		};

		const run = async (force) => {
			buttons.forEach((b) => { b.disabled = true; });
			status.textContent = '…';
			try {
				const feeds = await post('ajax_list_feeds');
				let done = 0, found = 0;
				const missed = [];
				for (const feed of feeds) {
					const result = await post('ajax_fetch_icon', { id: feed.id, force: force ? '1' : '0' });
					if (result && result.ok) {
						found++;
					} else {
						missed.push(feed.title);
					}
					done++;
					status.textContent = `${done}/${feeds.length} · ${feed.title}`;
				}
				const w = (form.dataset.strDone || '%1$d of %2$d feeds have an icon from KumoFavicons.').replace('%1$d', found).replace('%2$d', feeds.length);
				status.textContent = w + (missed.length ? ' ' + (form.dataset.strMissed || 'None found for:') + ' ' + missed.join(', ') + '.' : '');
				const count = form.querySelector('.kumo-count');
				if (count && form.dataset.strCount) {
					count.textContent = form.dataset.strCount.replace('%d', found);
				}
			} catch (error) {
				status.textContent = `Error: ${error.message}`;
			} finally {
				buttons.forEach((b) => { b.disabled = false; });
			}
		};

		form.querySelector('[data-icon-action="fetch_missing"]').addEventListener('click', () => run(false));
		form.querySelector('[data-icon-action="refresh_all"]').addEventListener('click', () => run(true));
		const reset = form.querySelector('[name="icon_action"][value="reset_icons"]');
		if (reset) {
			reset.addEventListener('click', (e) => {
				if (!window.confirm(reset.getAttribute('data-str-confirm') || '?')) {
					e.preventDefault();
				}
			});
		}
	}

	function start() {
		init();
		new MutationObserver(init).observe(document.body, { childList: true, subtree: true });	// the page opens in a panel
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
