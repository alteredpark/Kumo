'use strict';
/* KumoReader: KumoVision extras. A click on the category you are viewing opens or closes it, the FreshRSS version at the foot of the sidebar (like Karakeep's), linked to the About page,
   a tooltip on the toolbar's mark-all-as-read button, which KumoVision draws as an icon, and the Favourites count on the
   right like the other counts. */

(function () {
	function init() {
		// FreshRSS reads the page's settings into its global context (and removes them from the page) before this runs
		const kumo = window.context && window.context.extensions && window.context.extensions.kumoreader;
		if (!kumo) {
			return;
		}

		const aside = document.getElementById('aside_feed');

		// Categories: KumoVision has no open/close arrows. A category's name opens it (FreshRSS shows it expanded); clicking
		// the category you are already viewing opens or closes it in place instead of loading it again.
		if (aside && !aside.dataset.kumoToggle) {
			aside.dataset.kumoToggle = '1';
			aside.addEventListener('click', (e) => {
				const title = e.target.closest('.category[id^="c_"].active > .tree-folder-title');
				if (!title || e.target.closest('.dropdown-toggle') || e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) {
					return;
				}
				const toggle = title.querySelector('.dropdown-toggle');
				if (toggle) {
					e.preventDefault();
					toggle.click();
				}
			});
		}
		if (aside && kumo.version && !aside.querySelector('.kumo-version')) {
			const footer = document.createElement('div');
			footer.className = 'kumo-version';
			const link = document.createElement('a');
			link.href = './?a=about';
			link.textContent = 'FreshRSS ' + kumo.version;
			footer.appendChild(link);
			aside.appendChild(footer);
		}

		// Favourites: FreshRSS writes its count into the name ("Favourites (5)") and rewrites it when you star or unstar.
		// The text stays as it is (hidden by KumoVision); its name and number are copied into attributes that the theme
		// draws, the number on the right like the other counts.
		const favourites = document.querySelector('#aside_feed .favorites .title');
		if (favourites) {
			const split = () => {
				const m = favourites.textContent.match(/^\s*(.*?)\s*\(([\s0-9.,]+)\)\s*$/);
				favourites.dataset.kumoName = m ? m[1] : favourites.textContent.trim();
				favourites.dataset.kumoCount = m ? m[2].trim() : '';
			};
			split();
			new MutationObserver(split).observe(favourites, { childList: true, characterData: true, subtree: true });
		}

		if (kumo.markAllRead) {
			document.querySelectorAll('.nav_menu .read_all:not([title])').forEach((button) => {
				button.title = kumo.markAllRead;
			});
		}
	}

	// Statistics: FreshRSS's charts have their colours written into its script. Chart.js is hooked as it loads and every
	// chart takes the Kumo colours: bars in Volt, the average as a dashed Zest line, pies in the Kumo colours (blues taking
	// turns with Zest, Amber, Emerald and Red, so neighbouring slices never look alike), and the theme's text, line and card
	// colours, in Inter. Category names reach the charts HTML-escaped ("Security &amp; Privacy"): they are decoded.
	const SLICES = ['#4682FA', '#AFF03C', '#0D41AA', '#F59E0B', '#BED5FE', '#10B981', '#2561DC', '#EF4444', '#7FA8FC', '#FCD34D', '#A7AFC4', '#022F8C'];
	const decode = (text) => {
		const t = document.createElement('textarea');
		t.innerHTML = String(text);
		return t.value;
	};

	function kumoColours() {
		const css = getComputedStyle(document.documentElement);
		const v = (name, fallback) => css.getPropertyValue(name).trim() || fallback;
		return { text: v('--kumo-text-soft', '#A7AFC4'), line: v('--kumo-line', '#2A3450'), card: v('--kumo-frame', '#0E121C') };
	}

	function restyle(chart) {
		const c = kumoColours();
		const cfg = chart.config;
		const type = cfg.type || (cfg._config && cfg._config.type);
		(cfg.data.datasets || []).forEach((set) => {
			if (type === 'doughnut') {
				set.backgroundColor = set.data.map((_, i) => SLICES[i % SLICES.length]);
				set.borderColor = c.card;
				set.borderWidth = 2;
			} else if (set.type === 'line') {
				set.borderColor = '#AFF03C';
				set.borderWidth = 2;
				set.borderDash = [4, 4];
				set.pointRadius = 0;
			} else {
				set.backgroundColor = '#4682FA';
				set.borderColor = '#4682FA';
				set.borderRadius = 3;
			}
		});
		if (Array.isArray(cfg.data.labels)) {
			cfg.data.labels = cfg.data.labels.map(decode);
		}
		const scales = (cfg.options && cfg.options.scales) || {};
		Object.values(scales).forEach((scale) => {
			scale.ticks = Object.assign(scale.ticks || {}, { color: c.text });
			scale.grid = Object.assign(scale.grid || {}, { color: c.line });
			scale.border = Object.assign(scale.border || {}, { color: c.line, dash: [4, 4] });
		});
		const legend = cfg.options && cfg.options.plugins && cfg.options.plugins.legend;
		if (legend) {
			legend.labels = Object.assign(legend.labels || {}, { color: c.text, boxWidth: 12, boxHeight: 12, useBorderRadius: true, borderRadius: 3 });
		}
	}

	function hookCharts(Chart) {
		if (!Chart || Chart.kumoHooked) {
			return;
		}
		Chart.kumoHooked = true;
		Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
		Chart.defaults.color = kumoColours().text;
		Chart.register({ id: 'kumo', beforeInit: restyle });
		Object.values(Chart.instances || {}).forEach((chart) => { restyle(chart); chart.update(); });	// drawn already
	}

	if (window.Chart) {
		hookCharts(window.Chart);
	} else if (document.querySelector('.jsonData-stats') || /[?&]c=stats/.test(location.search)) {
		let chart;	// FreshRSS waits for window.Chart: the hook goes in as Chart.js sets it, before any chart is made
		Object.defineProperty(window, 'Chart', {
			configurable: true,
			get: () => chart,
			set: (value) => { chart = value; hookCharts(value); },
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
