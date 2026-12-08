<?php
/**
 * Deactivation tasks.
 *
 * @package BadgeFable
 */

namespace Inc\Base;

defined( 'ABSPATH' ) || exit;

/**
 * Runs deactivation tasks.
 */
class Deactivate {

	/**
	 * Flush rewrite rules on deactivation.
	 *
	 * @return void
	 */
	public static function deactivate() {
		flush_rewrite_rules();
	}
}
