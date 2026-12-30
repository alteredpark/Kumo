'use strict';
/* KumoReader settings page: the date options show only while the date column is ticked, the order and separator only when
   both a date and a time are chosen, the separator box only for "Your own…", and a preview of the result. The page opens
   in a panel that FreshRSS loads into the page, so this watches for it. */

(function () {
	function init() {
		const box = document.getElementById('kumo-date-options');
		if (!box || box.dataset.kumoReady) {
			return;
		}
		box.dataset.kumoReady = '1';
		const $ = (id) => document.getElementById(id);
		const tick = $('dates'), date = $('date_format'), time = $('time_format'), order = $('date_order'), sep = $('date_sep');
		const custom = $('date_sep_custom'), preview = $('kumo-date-preview');
		const sample = new Date();
		sample.setSeconds(7);

		function update() {
			const show = (el, yes) => { el.style.display = yes ? '' : 'none'; };	// themes may set display on inputs, beating [hidden]
			show(box, tick.checked);
			const both = date.value !== '' && date.value !== 'relative' && time.value !== '';
			box.querySelectorAll('.kumo-both').forEach((el) => show(el, both));
			show(custom, sep.value === 'custom');
			time.disabled = date.value === 'relative';
			const text = window.kumoFormatDate(sample, {
				date: date.value, time: date.value === 'relative' ? '' : time.value, order: order.value,
				sep: sep.value === 'custom' ? custom.value : sep.value,
			});
			preview.textContent = text || '—';
		}

		[tick, date, time, order, sep].forEach((el) => el.addEventListener('change', update));
		custom.addEventListener('input', update);
		update();
	}

	/* Other option boxes: shown while their switch is ticked; [data-kumo-hide-if] parts hidden while that box is ticked */
	function subOptions() {
		document.querySelectorAll('[data-kumo-for]:not([data-kumo-ready])').forEach((box) => {
			box.dataset.kumoReady = '1';
			const tick = document.getElementById(box.dataset.kumoFor);
			if (!tick) {
				return;
			}
			const update = () => {
				box.style.display = tick.checked ? '' : 'none';
				box.querySelectorAll('[data-kumo-hide-if]').forEach((el) => {
					const other = document.getElementById(el.dataset.kumoHideIf);
					el.style.display = other && other.checked ? 'none' : '';
				});
			};
			tick.addEventListener('change', update);
			box.querySelectorAll('input[type="checkbox"]').forEach((c) => c.addEventListener('change', update));
			update();
		});
	}

	function start() {
		init();
		subOptions();
		new MutationObserver(() => { init(); subOptions(); }).observe(document.body, { childList: true, subtree: true });
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
