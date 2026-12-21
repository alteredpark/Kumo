'use strict';
/* globals context, openNotification */
// Share menu → KumoStash: POST to the extension (with FreshRSS's CSRF token) and show the result
document.addEventListener('click', function (ev) {
	const btn = ev.target.closest('.item.share > button[data-type="kumostash"]');
	if (!btn || typeof context === 'undefined') {
		return;
	}
	ev.preventDefault();
	if (btn.dataset.busy) {
		return;
	}
	btn.dataset.busy = '1';
	const notify = function (msg, status) {
		const div = document.createElement('div');
		div.textContent = msg;	// openNotification() uses innerHTML: escape first
		if (typeof openNotification === 'function') {
			openNotification(div.innerHTML, status);
		}
	};
	fetch(btn.dataset.url, {
		method: 'POST',
		body: new URLSearchParams({ _csrf: context.csrf, ajax: '1' }),
		credentials: 'same-origin',
	})
		.then(function (r) { return r.json(); })
		.then(function (d) { notify(d.message, d.good ? 'good' : 'bad'); })
		.catch(function () { notify('KumoStash: request failed', 'bad'); })
		.finally(function () { delete btn.dataset.busy; });
});
