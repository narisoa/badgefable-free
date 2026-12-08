<?php
/**
 * Small settings API wrapper around the WordPress Settings API.
 *
 * @package BadgeFable
 */

namespace Inc\Api;

defined( 'ABSPATH' ) || exit;

/**
 * Registers admin pages, sub-pages, settings, sections and fields.
 */
class SettingsApi {

	/**
	 * Top-level admin pages.
	 *
	 * @var array
	 */
	public $admin_pages = array();

	/**
	 * Admin sub-pages.
	 *
	 * @var array
	 */
	public $admin_subpages = array();

	/**
	 * Settings definitions.
	 *
	 * @var array
	 */
	public $settings = array();

	/**
	 * Settings sections.
	 *
	 * @var array
	 */
	public $sections = array();

	/**
	 * Settings fields.
	 *
	 * @var array
	 */
	public $fields = array();

	/**
	 * Register the relevant WordPress hooks.
	 *
	 * @return void
	 */
	public function register() {
		if ( ! empty( $this->admin_pages ) || ! empty( $this->admin_subpages ) ) {
			add_action( 'admin_menu', array( $this, 'addAdminMenu' ) );
		}

		if ( ! empty( $this->settings ) ) {
			add_action( 'admin_init', array( $this, 'registerCustomFields' ) );
		}
	}

	/**
	 * Set the top-level pages.
	 *
	 * @param array $pages Page definitions.
	 * @return $this
	 */
	public function addPages( array $pages ) {
		$this->admin_pages = $pages;

		return $this;
	}

	/**
	 * Add a first sub-page matching the first top-level page.
	 *
	 * @param string|null $title Optional sub-page title.
	 * @return $this
	 */
	public function withSubPage( ?string $title = null ) {
		if ( empty( $this->admin_pages ) ) {
			return $this;
		}

		$admin_page = $this->admin_pages[0];

		$subpage = array(
			array(
				'parent_slug' => $admin_page['menu_slug'],
				'page_title'  => $admin_page['page_title'],
				'menu_title'  => ( $title ) ? $title : $admin_page['menu_title'],
				'capability'  => $admin_page['capability'],
				'menu_slug'   => $admin_page['menu_slug'],
				'callback'    => $admin_page['callback'],
			),
		);

		$this->admin_subpages = $subpage;

		return $this;
	}

	/**
	 * Append sub-pages.
	 *
	 * @param array $pages Sub-page definitions.
	 * @return $this
	 */
	public function addSubPages( array $pages ) {
		$this->admin_subpages = array_merge( $this->admin_subpages, $pages );

		return $this;
	}

	/**
	 * Register the top-level and sub-pages with WordPress.
	 *
	 * @return void
	 */
	public function addAdminMenu() {
		foreach ( $this->admin_pages as $page ) {
			add_menu_page( $page['page_title'], $page['menu_title'], $page['capability'], $page['menu_slug'], $page['callback'], $page['icon_url'], $page['position'] );
		}

		foreach ( $this->admin_subpages as $page ) {
			add_submenu_page( $page['parent_slug'], $page['page_title'], $page['menu_title'], $page['capability'], $page['menu_slug'], $page['callback'] );
		}
	}

	/**
	 * Set the settings definitions.
	 *
	 * @param array $settings Settings definitions.
	 * @return $this
	 */
	public function setSettings( array $settings ) {
		$this->settings = $settings;

		return $this;
	}

	/**
	 * Set the sections.
	 *
	 * @param array $sections Section definitions.
	 * @return $this
	 */
	public function setSections( array $sections ) {
		$this->sections = $sections;

		return $this;
	}

	/**
	 * Set the fields.
	 *
	 * @param array $fields Field definitions.
	 * @return $this
	 */
	public function setFields( array $fields ) {
		$this->fields = $fields;

		return $this;
	}

	/**
	 * Register settings, sections and fields with WordPress.
	 *
	 * @return void
	 */
	public function registerCustomFields() {
		foreach ( $this->settings as $setting ) {
			/*
			 * Always pass an array with `type` and a callable
			 * `sanitize_callback` (WordPress.org norm): a bare callback or an
			 * empty array is rejected. Fall back to `sanitize_text_field`.
			 */
			$args = array(
				'type'              => isset( $setting['type'] ) && '' !== $setting['type'] ? $setting['type'] : 'string',
				'sanitize_callback' => isset( $setting['callback'] ) && is_callable( $setting['callback'] )
					? $setting['callback']
					: 'sanitize_text_field',
			);

			register_setting( $setting['option_group'], $setting['option_name'], $args );
		}

		foreach ( $this->sections as $section ) {
			add_settings_section( $section['id'], $section['title'], ( isset( $section['callback'] ) ? $section['callback'] : '' ), $section['page'] );
		}

		foreach ( $this->fields as $field ) {
			add_settings_field( $field['id'], $field['title'], ( isset( $field['callback'] ) ? $field['callback'] : '' ), $field['page'], $field['section'], ( isset( $field['args'] ) ? $field['args'] : '' ) );
		}
	}
}
