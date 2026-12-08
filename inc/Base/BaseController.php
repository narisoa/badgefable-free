<?php
/**
 * Shared controller: paths, feature toggles and badge renderer.
 *
 * One renderer powers shop loops and single product pages
 * so the front-end stays identical everywhere.
 *
 * @package BadgeFable
 */

namespace Inc\Base;

defined( 'ABSPATH' ) || exit;

/**
 * Shared controller base: paths, feature toggles and the badge renderer.
 */
class BaseController {

	/**
	 * Absolute path to the plugin directory (trailing slash).
	 *
	 * @var string
	 */
	public $plugin_path;

	/**
	 * URL to the plugin directory (trailing slash).
	 *
	 * @var string
	 */
	public $plugin_url;

	/**
	 * Plugin basename (folder/file.php).
	 *
	 * @var string
	 */
	public $plugin;

	/**
	 * Feature toggle labels keyed by option name.
	 *
	 * @var array
	 */
	public $managers = array();

	/**
	 * Rendered badge markup keyed by `type|text` (per request).
	 *
	 * A product loop renders the same badge (identical text) on many products,
	 * so the template include and its filters are memoized. The badge filters
	 * only receive `array( type, text )`, so an identical key always produces
	 * identical markup within a request.
	 *
	 * @var array<string,string>
	 */
	protected $badge_markup_cache = array();

	/**
	 * Set up paths and feature toggle labels.
	 */
	public function __construct() {
		$this->plugin_path = plugin_dir_path( dirname( __DIR__, 1 ) );
		$this->plugin_url  = plugin_dir_url( dirname( __DIR__, 1 ) );
		$this->plugin      = plugin_basename( dirname( __DIR__, 2 ) ) . '/badgefable.php';

		$this->managers = array(
			'badgefable_badges_manager'    => __( 'Activate BadgeFable Badges', 'badgefable' ),
			'badgefable_hide_theme_badges' => __( 'Hide theme &amp; WooCommerce sale badges', 'badgefable' ),
		);
	}

	/**
	 * Whether a feature toggle is enabled (defaults to true).
	 *
	 * @param string $key Option key.
	 * @return bool
	 */
	public function activated( string $key ) {
		$option = get_option( 'badgefable' );

		if ( ! is_array( $option ) ) {
			return true;
		}

		return isset( $option[ $key ] ) ? $option[ $key ] : true;
	}

	/**
	 * Enqueue front badge styles (safe to call from admin preview too).
	 *
	 * @return void
	 */
	public function enqueueBadgeAssets() {
		$relative = 'assets/css/badgefable-badges.css';
		$path     = $this->plugin_path . $relative;

		if ( ! file_exists( $path ) ) {
			return;
		}

		wp_enqueue_style( 'badgefable-badges', $this->plugin_url . $relative, array(), filemtime( $path ) );
	}

	/**
	 * Render a single badge through the shared template.
	 *
	 * @param array $atts Badge settings: type, text, enabled.
	 * @return string
	 */
	protected function buildBadgeMarkup( array $atts ) {
		$atts = wp_parse_args(
			$atts,
			array(
				'type'    => 'custom',
				'text'    => '',
				'enabled' => 1,
			)
		);

		if ( empty( $atts['enabled'] ) || '' === trim( (string) $atts['text'] ) ) {
			return '';
		}

		$type = sanitize_html_class( (string) $atts['type'] );
		if ( '' === $type ) {
			$type = 'custom';
		}

		$args = array(
			'type' => $type,
			'text' => (string) $atts['text'],
		);

		/*
		 * Memoize before touching the filesystem: the template existence check
		 * (file_exists) is a stat per call and, on slower filesystems, costs
		 * more than the render itself. A loop renders the same badge (same text)
		 * on many products, so the cache removes both the stat and the include.
		 */
		$cache_key = $type . '|' . $args['text'];
		$use_cache = apply_filters( 'badgefable_cache_badge_markup', true );

		if ( $use_cache && isset( $this->badge_markup_cache[ $cache_key ] ) ) {
			return $this->badge_markup_cache[ $cache_key ];
		}

		$template = $this->plugin_path . 'templates/badge.php';
		if ( ! file_exists( $template ) ) {
			return '';
		}

		ob_start();
		include $template;
		$markup = (string) ob_get_clean();

		if ( $use_cache ) {
			$this->badge_markup_cache[ $cache_key ] = $markup;
		}

		return $markup;
	}
}
