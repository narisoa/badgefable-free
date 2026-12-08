<?php
/**
 * Activation defaults.
 *
 * @package BadgeFable
 */

namespace Inc\Base;

defined( 'ABSPATH' ) || exit;

/**
 * Seeds default options on activation.
 */
class Activate {

	/**
	 * Run activation tasks.
	 *
	 * @return void
	 */
	public static function activate() {
		flush_rewrite_rules();

		$default = array(
			'badgefable_badges_manager'    => true,
			'badgefable_hide_theme_badges' => true,
		);

		if ( ! get_option( 'badgefable' ) ) {
			update_option( 'badgefable', $default );
		}

		set_transient( 'badgefable_welcome_notice', 1, WEEK_IN_SECONDS );
	}
}
