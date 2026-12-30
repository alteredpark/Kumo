'use strict';
/* KumoReader: minutes to read each article, in a column before the date. Counted from the article text in the page
   (what the feed gives: a feed with only summaries shows short times); empty for videos. */

(function () {
	const VIDEO = /^https?:\/\/(?:(?:(?:www|m|music)\.)?youtube\.com\/(?:watch\?|shorts\/|live\/)|youtu\.be\/|[^?#]+\/videos\/watch\/)/i;

	function opts() {
		const k = (window.context && window.context.extensions && window.context.extensions.kumoreader) || {};
		return k.readtime || { wpm: 230, unit: 'min' };
	}

	function minutes(flux, wpm) {
		const content = flux.querySelector('.flux_content .content');
		if (!content) {
			return '';
		}
		// CJK text has no spaces between words: count its characters (about two a word) as well as the spaced words
		const text = content.textContent || '';
		const cjk = (text.match(/[\u3040-\u30ff\u3400-\u9fff\uac00-\ud7af]/g) || []).length;
		const words = (text.replace(/[\u3040-\u30ff\u3400-\u9fff\uac00-\ud7af]/g, ' ').match(/\S+/g) || []).length + cjk / 2;
		const n = Math.round(words / wpm);
		return n < 1 ? '<1' : String(n);
	}

	function add(root) {
		const o = opts();
		(root || document).querySelectorAll('.flux:not([data-kumo-readtime])').forEach((flux) => {
			const header = flux.querySelector(':scope > .flux_header');
			if (!header) {
				return;
			}
			const link = flux.dataset.link || flux.querySelector('.flux_header .title a, .go_website')?.getAttribute('href') || '';
			const value = VIDEO.test(link) ? '' : minutes(flux, o.wpm);
			flux.dataset.kumoReadtime = value;
			const cell = document.createElement('div');
			cell.className = 'item kumo-readtime';
			if (value !== '') {
				cell.textContent = value + '\u2009' + o.unit;
				if (o.title) {
					cell.title = o.title.replace('%s', value);
				}
			}
			// Before the date (KumoReader's date column, or FreshRSS's own), else at the end
			const date = header.querySelector(':scope > .kumo-pubdate, :scope > .item.date, :scope > .item.link');
			header.insertBefore(cell, date);
		});
	}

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
