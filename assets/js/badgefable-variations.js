(function ($) {
	'use strict';

	$(function () {
		var wrap = document.querySelector('.badgefable-badge-wrap-single');
		var $form = $('.variations_form');

		if (!wrap) {
			return;
		}

		function refreshPosition() {
			window.dispatchEvent(new Event('resize'));
		}

		/*
		 * Keep the badge inside the picture: it is rendered inside the first
		 * gallery image and must follow the active slide so the design offsets
		 * stay measured against the image (not the whole gallery). Flexslider
		 * does not clone slides (animation loop is off), so moving the wrapper
		 * between slides is safe.
		 */
		function activeImageContainer() {
			var active = document.querySelector('.woocommerce-product-gallery .flex-active-slide[data-badgefable-image-id]');
			var inner;
			var first;

			if (active && active.classList.contains('woocommerce-product-gallery__image')) {
				return active;
			}

			if (active) {
				inner = active.querySelector('.woocommerce-product-gallery__image');
				if (inner) {
					return inner;
				}
			}

			first = document.querySelector('.woocommerce-product-gallery .woocommerce-product-gallery__image[data-badgefable-image-id]');

			return first || null;
		}

		function attachInsideImage() {
			var container = activeImageContainer();

			if (container && wrap.parentElement !== container) {
				container.appendChild(wrap);
			}

			window.setTimeout(refreshPosition, 0);
		}

		attachInsideImage();

		if (!$form.length) {
			return;
		}

		var original = wrap.innerHTML;
		var originalDisplay = wrap.style.display;

		function getVariations() {
			var raw = $form.attr('data-product_variations');

			try {
				return raw ? JSON.parse(raw) : [];
			} catch (error) {
				return [];
			}
		}

		function apply(variation) {
			var html = variation && variation.badgefable_badges_html
				? String(variation.badgefable_badges_html)
				: '';

			if (html) {
				wrap.innerHTML = html;
				wrap.style.display = '';
			} else {
				wrap.innerHTML = '';
				wrap.style.display = 'none';
			}

			attachInsideImage();
			refreshPosition();
		}

		function restore() {
			wrap.innerHTML = original;
			wrap.style.display = originalDisplay;
			attachInsideImage();
			refreshPosition();
		}

		/*
		 * Attachment ID of the image currently displayed: the active slide,
		 * or the first slide as a fallback before flexslider marks one.
		 */
		function activeImageId() {
			var active = document.querySelector('.woocommerce-product-gallery .flex-active-slide[data-badgefable-image-id]');
			var first = document.querySelector('.woocommerce-product-gallery [data-badgefable-image-id]');

			if (active) {
				return parseInt(active.getAttribute('data-badgefable-image-id'), 10) || 0;
			}

			return first ? (parseInt(first.getAttribute('data-badgefable-image-id'), 10) || 0) : 0;
		}

		/*
		 * With no variation selected the wrapper keeps the parent aggregate
		 * badge (e.g. LOW STOCK from the lowest variation). Align it with the
		 * image actually displayed instead, so the badge never contradicts
		 * the picture on screen. Falls back to the parent badge when the
		 * displayed image belongs to no variation.
		 */
		function applyFromActiveSlide() {
			var imageId = activeImageId();
			var variation = imageId ? findByImageId(imageId) : null;

			if (variation) {
				apply(variation);
				return;
			}

			restore();
		}

		function findVariation(id) {
			var variations = getVariations();
			var i;

			for (i = 0; i < variations.length; i += 1) {
				if (parseInt(variations[i].variation_id, 10) === id) {
					return variations[i];
				}
			}

			return null;
		}

		function findByImageId(imageId) {
			var variations = getVariations();
			var i;

			for (i = 0; i < variations.length; i += 1) {
				if (parseInt(variations[i].image_id, 10) === imageId) {
					return variations[i];
				}
			}

			return null;
		}

		/*
		 * Gallery thumbnails (flexslider) do not carry the slide attribute:
		 * read the slide at the same index, which flexslider keeps aligned
		 * with its `flex-control-thumbs` list.
		 */
		function thumbImageId(thumb) {
			var item = thumb.closest ? thumb.closest('li') : null;
			var slides = document.querySelectorAll('[data-badgefable-image-id]');
			var index;

			if (!item || !item.parentElement) {
				return 0;
			}

			index = Array.prototype.indexOf.call(item.parentElement.children, item);

			if (index < 0 || !slides[index]) {
				return 0;
			}

			return parseInt(slides[index].getAttribute('data-badgefable-image-id'), 10) || 0;
		}

		function applyCurrent() {
			var id = parseInt($form.find('input.variation_id').val(), 10) || 0;
			var variation = id ? findVariation(id) : null;

			if (variation) {
				apply(variation);
				return;
			}

			applyFromActiveSlide();
		}

		$form.on('found_variation', function (event, variation) {
			apply(variation);
		});

		$form.on('reset_data', function () {
			// Let flexslider restore the first slide before reading it.
			window.setTimeout(applyFromActiveSlide, 50);
		});

		$form.on('wc_variation_form', applyCurrent);

		window.setTimeout(applyCurrent, 200);

		/*
		 * WooCommerce does not fire `found_variation` on a gallery click, so
		 * map the clicked image to its variation and keep the badge in sync
		 * with the image the visitor is looking at. Works both on the main
		 * slide (carries `data-badgefable-image-id`) and on a thumbnail.
		 */
		document.addEventListener('click', function (event) {
			var target = event.target;
			var imageId = 0;
			var variation;
			var slide;

			if (!target || !target.closest) {
				return;
			}

			slide = target.closest('[data-badgefable-image-id]');

			if (slide) {
				imageId = parseInt(slide.getAttribute('data-badgefable-image-id'), 10) || 0;
			} else if (target.closest('.flex-control-thumbs li')) {
				imageId = thumbImageId(target);
			}

			if (!imageId) {
				return;
			}

			// The slide may only become active after flexslider's transition.
			window.setTimeout(attachInsideImage, 80);

			variation = findByImageId(imageId);

			if (variation) {
				apply(variation);
			}
		}, true);
	});
}(jQuery));
