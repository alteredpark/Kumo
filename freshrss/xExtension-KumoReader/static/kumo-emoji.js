'use strict';
/* KumoReader: no emojis in feed (channel) names and article titles - in the article list, an opened article's heading,
   the sidebar and the global view. Only the shown text changes; the feeds and articles keep their names.
   Removed: emoji shown as pictures (and their skin tones, joiners and flags); symbols such as (c) (R) TM stay. */

(function () {
	const EMOJI = /(?:\p{Emoji_Presentation}|\p{Extended_Pictographic}\uFE0F|\p{Regional_Indicator})(?:[\uFE0F\u20E3\u200D]|[\u{1F3FB}-\u{1F3FF}]|\p{Extended_Pictographic}|\p{Regional_Indicator})*|[\uFE0F\u20E3]/gu;
	const TARGETS = [
		'.flux_header .title',
		'.flux_header .websiteName',
		'.flux .flux_content .title',
		'.flux .flux_content .website',
		'#sidebar .item-title',
		'.box .box-title .title',
		'.box .item.feed .item-title',
	].join(',');

	function clean(el) {
		const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
		const nodes = [];
		for (let n; (n = walker.nextNode());) {
			nodes.push(n);
		}
		nodes.forEach((n) => {
			EMOJI.lastIndex = 0;
			if (EMOJI.test(n.nodeValue)) {
				n.nodeValue = n.nodeValue.replace(EMOJI, '').replace(/[ \u00A0]{2,}/g, ' ');
			}
		});
		const first = nodes.find((n) => n.nodeValue.trim() !== '');
		const last = [...nodes].reverse().find((n) => n.nodeValue.trim() !== '');
		if (first) first.nodeValue = first.nodeValue.replace(/^[ \u00A0]+/, '');
		if (last) last.nodeValue = last.nodeValue.replace(/[ \u00A0]+$/, '');
	}

	function run(root) {
		root.querySelectorAll(TARGETS).forEach((el) => {
			if (!el.dataset.kumoEmoji) {
				el.dataset.kumoEmoji = '1';
				clean(el);
			}
		});
	}

	function init() {
		run(document);
		let pending = false;
		new MutationObserver(() => {
			if (!pending) {
				pending = true;
				requestAnimationFrame(() => { pending = false; run(document); });
			}
		}).observe(document.body, { subtree: true, childList: true });
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
