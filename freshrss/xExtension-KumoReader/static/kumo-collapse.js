'use strict';
/* KumoReader: a fold button beside the sort button (normal view): shows every article folded to its title line, or open,
   without going to the settings. The same idea as the Quick Collapse extension, and the same markup, so themes that
   style that button style this one. */

(function () {
	function words() {
		const kumo = window.context && window.context.extensions && window.context.extensions.kumoreader;
		return (kumo && kumo.collapse) || {};
	}

	function loadImagesIfOpen(stream) {	// folded articles are drawn with lazy pictures, loaded once they open
		if (window.context && window.context.does_lazyload && !stream.classList.contains('hide_posts') && typeof window.loadLazyImages === 'function') {
			window.loadLazyImages(stream);
		}
	}

	function init() {
		const stream = document.getElementById('stream');
		const order = document.getElementById('toggle-order');
		if (!stream || !stream.classList.contains('normal') || !order || document.getElementById('toggle-collapse')) {
			return;
		}
		const w = words();
		const button = document.createElement('button');
		button.type = 'button';
		button.id = 'toggle-collapse';
		button.className = 'btn';
		button.title = w.title || '';
		const icon = (cls, src, alt) => {
			const img = document.createElement('img');
			img.className = 'icon ' + cls;
			img.src = src || '';
			img.alt = alt;
			return img;
		};
		button.append(icon('uncollapse', w.iconOut, '↕'), icon('collapse', w.iconIn, '✖'));
		const sync = () => button.classList.toggle('collapsed', stream.classList.contains('hide_posts'));
		button.addEventListener('click', () => {
			stream.classList.toggle('hide_posts');
			sync();
			loadImagesIfOpen(stream);
		});
		document.body.addEventListener('freshrss:load-more', () => loadImagesIfOpen(stream));

		const stick = document.createElement('div');	// the sort and fold buttons as one joined pair
		stick.className = 'stick';
		order.parentNode.insertBefore(stick, order);
		stick.append(order, button);
		sync();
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
