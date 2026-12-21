'use strict';
/* KumoReader: pause YouTube videos in articles you leave, and when another video starts.
   Uses the player's iframe API via postMessage; KumoReader adds enablejsapi=1 to the embed URL. */

(function () {
	const YT_EMBED = /^https:\/\/www\.youtube(?:-nocookie)?\.com\/embed\//;
	const YT_ORIGIN = /^https:\/\/www\.youtube(?:-nocookie)?\.com$/;

	const players = (root) => Array.from((root || document).querySelectorAll('iframe.youtube-plugin-video'))
		.filter((f) => YT_EMBED.test(f.src));

	function send(iframe, message) {
		try {
			// Only to the YouTube player itself (youtube.com or youtube-nocookie.com)
			iframe.contentWindow.postMessage(JSON.stringify(message), new URL(iframe.src).origin);
		} catch (e) {
			// iframe not ready
		}
	}
	const command = (iframe, func) => send(iframe, { event: 'command', func: func, args: [] });

	function pauseOthers(keep) {
		players().forEach((f) => {
			if (!keep || (keep !== f && !(keep.contains && keep.contains(f)))) {
				command(f, 'pauseVideo');
			}
		});
	}

	// Ask each player to report its state, so starting one video pauses the others
	function hookPlayers(root) {
		root.querySelectorAll('iframe.youtube-plugin-video:not([data-kumo-hooked])').forEach((iframe, i) => {
			iframe.setAttribute('data-kumo-hooked', '');
			const listen = () => {
				if (YT_EMBED.test(iframe.src)) {
					send(iframe, { event: 'listening', id: 'kumo' + i, channel: 'widget' });
				}
			};
			iframe.addEventListener('load', listen);
			listen();
		});
	}

	window.addEventListener('message', (e) => {
		if (!YT_ORIGIN.test(e.origin)) {
			return;
		}
		let data;
		try {
			data = typeof e.data === 'string' ? JSON.parse(e.data) : e.data;
		} catch (err) {
			return;
		}
		if (!data) {
			return;
		}
		let state;
		if (data.event === 'onStateChange') {
			state = data.info;
		} else if (data.event === 'infoDelivery' && data.info) {
			state = data.info.playerState;
		}
		if (state !== 1) {	// 1 = playing
			return;
		}
		const playing = players().find((f) => f.contentWindow === e.source);
		if (playing) {
			pauseOthers(playing);
		}
	});

	// Opening another article pauses the videos everywhere else
	document.addEventListener('freshrss:openArticle', (e) => pauseOthers(e.target));

	// Collapsing an article (or FreshRSS moving "active" to the next one) pauses its video
	function onClassChange(mutations) {
		for (const m of mutations) {
			const el = m.target;
			if (el.classList && el.classList.contains('flux') && !el.classList.contains('active') &&
				(m.oldValue || '').split(/\s+/).includes('active')) {
				players(el).forEach((f) => command(f, 'pauseVideo'));
			}
		}
	}

	function init() {
		hookPlayers(document);
		const stream = document.getElementById('stream') || document.body;
		new MutationObserver(onClassChange).observe(stream, {
			subtree: true, attributes: true, attributeFilter: ['class'], attributeOldValue: true,
		});
		let pending = false;
		new MutationObserver(() => {
			if (!pending) {
				pending = true;
				requestAnimationFrame(() => { pending = false; hookPlayers(document); });
			}
		}).observe(stream, { subtree: true, childList: true, attributes: true, attributeFilter: ['src'] });
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
