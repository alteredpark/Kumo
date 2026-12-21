'use strict';
/* KumoReader: chapter links under a YouTube player seek the video (the link itself opens YouTube at that time
   as a fallback). Uses the player's iframe API via postMessage; KumoReader adds enablejsapi=1 to the embed URL. */

(function () {
	const YT_EMBED = /^https:\/\/www\.youtube(?:-nocookie)?\.com\/embed\//;

	function command(iframe, func, args) {
		try {
			// Only to the YouTube player itself (youtube.com or youtube-nocookie.com)
			iframe.contentWindow.postMessage(JSON.stringify({ event: 'command', func: func, args: args || [] }),
				new URL(iframe.src).origin);
		} catch (e) {
			// iframe not ready
		}
	}

	document.addEventListener('click', (e) => {
		const a = e.target.closest ? e.target.closest('a.kumo-seek') : null;
		if (!a) {
			return;
		}
		const scope = a.closest('.flux') || a.closest('article') || document;
		const iframe = Array.from(scope.querySelectorAll('iframe.youtube-plugin-video')).find((f) => YT_EMBED.test(f.src));
		if (!iframe) {
			return;
		}
		e.preventDefault();
		e.stopPropagation();
		command(iframe, 'seekTo', [parseInt(a.getAttribute('data-kumo-seek'), 10) || 0, true]);
		command(iframe, 'playVideo');
	}, true);
})();
