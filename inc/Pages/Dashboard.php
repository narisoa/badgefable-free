<?php
/**
 * Admin settings screen (BadgeFable → Settings).
 * License/Account/Pricing are native Freemius submenus (no custom License page).
 *
 * @package BadgeFable
 */

namespace Inc\Pages;

use Inc\Api\SettingsApi;
use Inc\Base\BaseController;
use Inc\Api\Callbacks\AdminCallbacks;
use Inc\Api\Callbacks\ManagerCallbacks;

defined( 'ABSPATH' ) || exit;

/**
 * Admin settings screen (BadgeFable → Settings).
 */
class Dashboard extends BaseController {

	/**
	 * Settings API wrapper.
	 *
	 * @var SettingsApi
	 */
	public $settings;

	/**
	 * Admin render callbacks.
	 *
	 * @var AdminCallbacks
	 */
	public $callbacks;

	/**
	 * Settings field callbacks.
	 *
	 * @var ManagerCallbacks
	 */
	public $callbacks_mngr;

	/**
	 * Registered admin pages.
	 *
	 * @var array
	 */
	public $pages = array();

	/**
	 * Register the settings screen.
	 *
	 * @return void
	 */
	public function register() {
		$this->settings = new SettingsApi();

		$this->callbacks = new AdminCallbacks();

		$this->callbacks_mngr = new ManagerCallbacks();

		$this->setPages();

		$this->setSettings();
		$this->setSections();
		$this->setFields();

		$this->settings->addPages( $this->pages )->withSubPage( __( 'Dashboard', 'badgefable' ) )->register();
	}

	/**
	 * Define the admin page.
	 *
	 * @return void
	 */
	public function setPages() {
		$this->pages = array(
			array(
				'page_title' => __( 'BadgeFable', 'badgefable' ),
				'menu_title' => __( 'BadgeFable', 'badgefable' ),
				'capability' => 'manage_options',
				'menu_slug'  => 'badgefable',
				'callback'   => array( $this->callbacks, 'adminDashboard' ),
				'icon_url'   => $this->plugin_url . 'assets/images/admin-icon.svg',
				'position'   => 110,
			),
		);
	}

	/**
	 * Register the settings definition.
	 *
	 * @return void
	 */
	public function setSettings() {
		$args = array(
			array(
				'option_group' => 'badgefable_settings',
				'option_name'  => 'badgefable',
				'type'         => 'array',
				'callback'     => array( $this->callbacks_mngr, 'checkboxSanitize' ),
			),
		);

		$this->settings->setSettings( $args );
	}

	/**
	 * Register the settings sections.
	 *
	 * @return void
	 */
	public function setSections() {
		$args = array(
			array(
				'id'    => 'badgefable_index',
				'title' => '',
				'page'  => 'badgefable',
			),
		);

		$this->settings->setSections( $args );
	}

	/**
	 * Register the settings fields.
	 *
	 * @return void
	 */
	public function setFields() {
		$args = array();

		$descs = array(
			'badgefable_badges_manager'    => __( 'Display badges on WooCommerce products.', 'badgefable' ),
			'badgefable_hide_theme_badges' => __( 'Hide the badges added by the theme/WooCommerce so only BadgeFable badges show. Targets: .onsale, .wc-block-grid__product-onsale, .product-sale-badge, .sale-badge, .badge-sale (extendable with the <code>badgefable_theme_badge_selectors</code> filter).', 'badgefable' ),
		);

		foreach ( $this->managers as $key => $value ) {
			$title = $value;
			if ( isset( $descs[ $key ] ) ) {
				$title .= '<span class="badgefable-toggle-desc">' . $descs[ $key ] . '</span>';
			}

			$args[] = array(
				'id'       => $key,
				'title'    => $title,
				'callback' => array( $this->callbacks_mngr, 'checkboxField' ),
				'page'     => 'badgefable',
				'section'  => 'badgefable_index',
				'args'     => array(
					'option_name' => 'badgefable',
					'label_for'   => $key,
					'class'       => 'ui-toggle',
				),
			);
		}

		$args[] = array(
			'id'       => 'badgefable_theme_badge_extra_selectors',
			'title'    => __( 'Extra theme badge selectors to hide', 'badgefable' ) . '<span class="badgefable-toggle-desc">' . __( 'Optional. Add CSS selectors for any other badge added by your theme (one per line or comma-separated). Only used when "Hide theme &amp; WooCommerce sale badges" is enabled.', 'badgefable' ) . '</span>',
			'callback' => array( $this->callbacks_mngr, 'selectorField' ),
			'page'     => 'badgefable',
			'section'  => 'badgefable_index',
			'args'     => array(
				'option_name' => 'badgefable',
				'label_for'   => 'badgefable_theme_badge_extra_selectors',
			),
		);

		$this->settings->setFields( $args );
	}
}
