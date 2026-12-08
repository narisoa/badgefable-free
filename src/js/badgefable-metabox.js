( function() {
	'use strict';

	var root = document.getElementById( 'badgefable-badge-metabox' );
	if ( ! root || ! window.badgefableMetaboxData ) {
		return;
	}

	var labels = window.badgefableMetaboxData.labels || {};
	var enabled = root.querySelector( '#badgefable_badge_enabled' );
	var typeField = root.querySelector( '#badgefable_badge_type' );
	var textField = root.querySelector( '#badgefable_badge_text' );
	var customRow = root.querySelector( '.badgefable-custom-text' );
	var saleHint = root.querySelector( '.badgefable-sale-hint' );
	var preview = root.querySelector( '#badgefable-badge-preview .badgefable-badge' );
	var empty = root.querySelector( '#badgefable-badge-preview .badgefable-badge-empty' );

	if ( ! enabled || ! typeField || ! preview || ! empty ) {
		return;
	}

	function currentText() {
		if ( 'custom' === typeField.value ) {
			return textField ? textField.value.trim() : '';
		}

		return labels[ typeField.value ] || '';
	}

	function sync() {
		var text = currentText();

		if ( customRow ) {
			customRow.hidden = 'custom' !== typeField.value;
		}

		if ( saleHint ) {
			saleHint.hidden = 'sale' !== typeField.value;
		}

		preview.textContent = text;
		preview.className = 'badgefable-badge badgefable-badge-' + typeField.value;

		var show = enabled.checked && '' !== text;
		preview.hidden = ! show;
		empty.hidden = show;
	}

	[ enabled, typeField, textField ].forEach( function( field ) {
		if ( ! field ) {
			return;
		}

		field.addEventListener( 'change', sync );
		field.addEventListener( 'input', sync );
	} );

	sync();
}() );
