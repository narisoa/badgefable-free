<?php
/**
 * Plugin action links.
 *
 * @package BadgeFable
 */

namespace Inc\Base;

use Inc\Base\BaseController;

defined( 'ABSPATH' ) || exit;

/**
 * Adds a Settings link on the Plugins screen.
 */
class SettingsLinks extends BaseController {

	/**
	 * Register the plugin action link filter.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( "plugin_action_links_$this->plugin", array( $this, 'settings_link' ) );
	}

	/**
	 * Append the Settings link.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function settings_link( $links ) {
		$settings_link = '<a href="admin.php?page=badgefable">' . esc_html__( 'Settings', 'badgefable' ) . '</a>';
		array_push( $links, $settings_link );
		return $links;
	}
}
