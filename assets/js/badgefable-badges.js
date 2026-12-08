(function () {
	'use strict';

	var WRAP_SELECTOR = '.badgefable-badge-wrap';
	var THEME_BADGE_SELECTOR = [
		'.onsale',
		'.wc-block-grid__product-onsale',
		'.product-sale-badge',
		'.sale-badge',
		'.badge-sale'
	].join(',');
	var PRODUCT_SELECTOR = '.product, .wc-block-grid__product, li.product';
	var GAP = 8;

	function intersects(a, b) {
		return a.left < b.right && a.right > b.left && a.top < b.bottom && a.bottom > b.top;
	}

	function collectThemeBadges(scope) {
		var badges = [];
		var nodes = scope.querySelectorAll(THEME_BADGE_SELECTOR);
		var i;

		for (i = 0; i < nodes.length; i += 1) {
			if (!nodes[i].closest(WRAP_SELECTOR)) {
				badges.push(nodes[i]);
			}
		}

		return badges;
	}

	function resetWrap(wrap) {
		wrap.style.top = '';
		wrap.removeAttribute('data-badgefable-offset');
	}

	function placeWrap(wrap) {
		var scope = wrap.closest(PRODUCT_SELECTOR);

		if (!scope) {
			return;
		}

		/*
		 * Bottom-anchored badges (design offset at the bottom of the image)
		 * must not receive a `top` offset: setting top on an element that
		 * already has `bottom` stretches it. They are positioned by CSS.
		 */
		var computed = window.getComputedStyle(wrap);
		if (computed.bottom && 'auto' !== computed.bottom) {
			return;
		}

		var badges = collectThemeBadges(scope);
		if (!badges.length) {
			return;
		}

		var wrapRect = wrap.getBoundingClientRect();
		var lowest = null;
		var i;
		var rect;

		for (i = 0; i < badges.length; i += 1) {
			rect = badges[i].getBoundingClientRect();

			if (0 === rect.width && 0 === rect.height) {
				continue;
			}

			if (intersects(wrapRect, rect) && (!lowest || rect.bottom > lowest.bottom)) {
				lowest = rect;
			}
		}

		if (!lowest) {
			return;
		}

		var parent = wrap.offsetParent || wrap.parentElement;
		if (!parent) {
			return;
		}

		var parentRect = parent.getBoundingClientRect();
		var inner = wrap.querySelector('.badgefable-badge');
		var innerTop = inner ? (parseFloat(window.getComputedStyle(inner).top) || 0) : 0;
		var top = lowest.bottom - parentRect.top + GAP - innerTop;

		wrap.style.top = Math.max(0, top) + 'px';
		wrap.setAttribute('data-badgefable-offset', '1');
	}

	function refresh() {
		var wraps = document.querySelectorAll(WRAP_SELECTOR);
		var i;

		for (i = 0; i < wraps.length; i += 1) {
			resetWrap(wraps[i]);
		}

		for (i = 0; i < wraps.length; i += 1) {
			placeWrap(wraps[i]);
		}
	}

	var scheduled = false;

	function schedule() {
		if (scheduled) {
			return;
		}

		scheduled = true;

		window.requestAnimationFrame(function () {
			scheduled = false;
			refresh();
		});
	}

	if ('loading' === document.readyState) {
		document.addEventListener('DOMContentLoaded', schedule);
	} else {
		schedule();
	}

	window.addEventListener('load', schedule);
	window.addEventListener('resize', schedule);
}());
