<?php
/**
 * Settings field sanitizers and renderers.
 *
 * @package BadgeFable
 */

namespace Inc\Api\Callbacks;

use Inc\Base\BaseController;

defined( 'ABSPATH' ) || exit;

/**
 * Sanitizes the settings option and renders the manager fields.
 */
class ManagerCallbacks extends BaseController {

	/**
	 * Sanitize the `badgefable` option on save.
	 *
	 * @param mixed $input Raw submitted values.
	 * @return array Sanitized option values.
	 */
	public function checkboxSanitize( $input ) {
		$existing = get_option( 'badgefable', array() );

		if ( ! is_array( $existing ) ) {
			$existing = array();
		}

		if ( ! is_array( $input ) ) {
			$input = array();
		}

		// Keep Pro-only settings and let the current request override them.
		$output = $existing;

		foreach ( $this->managers as $key => $value ) {
			$output[ $key ] = isset( $input[ $key ] );
		}

		// Free-text: extra theme badge selectors to hide (General).
		if ( isset( $input['badgefable_theme_badge_extra_selectors'] ) ) {
			$output['badgefable_theme_badge_extra_selectors'] = $this->sanitizeBadgeSelectors( $input['badgefable_theme_badge_extra_selectors'] );
		}

		/*
		 * Design keys. This file ships in both builds, so keep the pass-through
		 * generic: StyleController refines the Free/global values, then
		 * DesignController refines the Pro image/override values (numbers,
		 * hex colors, whitelists) via `sanitize_option_badgefable`.
		 */
		foreach ( $input as $key => $value ) {
			if ( 0 === strpos( (string) $key, 'badgefable_design_' ) ) {
				if ( is_array( $value ) ) {
					/*
					 * Repeatable design fields (e.g. gradient color stops). The
					 * array is passed through here and each item is refined by
					 * StyleController/DesignController below.
					 */
					$output[ $key ] = $value;
				} else {
					$output[ $key ] = is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
				}
			}
		}

		// Saved from the Rules tab, not from the Manage Settings form.
		if ( isset( $input['badgefable_rules_max_badges'] ) ) {
			$output['badgefable_rules_max_badges'] = max( 0, min( 20, (int) $input['badgefable_rules_max_badges'] ) );
		}

		// Merchant-facing default badge texts (Badge texts section).
		foreach ( $input as $key => $value ) {
			if ( 0 === strpos( (string) $key, 'badgefable_label_' ) ) {
				$output[ $key ] = is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
			}
		}

		return $output;
	}

	/**
	 * Render a toggle checkbox field.
	 *
	 * @param array $args Field arguments.
	 * @return void
	 */
	public function checkboxField( $args ) {
		$name        = $args['label_for'];
		$classes     = $args['class'];
		$option_name = $args['option_name'];
		$checkbox    = get_option( $option_name );
		$checked     = isset( $checkbox[ $name ] ) ? ( $checkbox[ $name ] ? true : false ) : true;

		echo '<div class="' . esc_attr( $classes ) . '"><input type="checkbox" id="' . esc_attr( $name ) . '" name="' . esc_attr( $option_name ) . '[' . esc_attr( $name ) . ']" value="1" class="" ' . ( $checked ? 'checked' : '' ) . '><label for="' . esc_attr( $name ) . '"><div></div></label></div>';
	}

	/**
	 * Sanitize a free-text list of CSS selectors: keep selector-safe characters
	 * only (no braces/tags/quotes-breaking characters), split on commas/newlines.
	 *
	 * @param mixed $value Raw textarea value.
	 * @return string Comma-separated selectors.
	 */
	public function sanitizeBadgeSelectors( $value ) {
		$value = is_string( $value ) ? $value : '';
		$parts = preg_split( '/[\r\n,]+/', $value );
		$clean = array();

		foreach ( (array) $parts as $selector ) {
			$selector = trim( (string) $selector );
			// Allow only CSS selector characters; strip < > { } ; ` \ / ! @ etc.
			$selector = preg_replace( '/[^A-Za-z0-9 _.#>+~\[\]="\':*()-]/', '', $selector );
			if ( '' !== $selector ) {
				$clean[] = $selector;
			}
		}

		return implode( ', ', array_unique( $clean ) );
	}

	/**
	 * Textarea for extra theme badge selectors.
	 *
	 * @param array $args Field args.
	 * @return void
	 */
	public function selectorField( $args ) {
		$name        = $args['label_for'];
		$option_name = $args['option_name'];
		$option      = get_option( $option_name );
		$value       = ( is_array( $option ) && isset( $option[ $name ] ) ) ? (string) $option[ $name ] : '';

		echo '<textarea id="' . esc_attr( $name ) . '" name="' . esc_attr( $option_name ) . '[' . esc_attr( $name ) . ']" rows="3" class="large-text code" placeholder=".my-theme-badge, .another-badge">' . esc_textarea( $value ) . '</textarea>';
	}
}
