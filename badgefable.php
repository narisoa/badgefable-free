<?php
/**
 * BadgeFable - Product Badges for WooCommerce.
 *
 * Premium badge suite for WooCommerce: manual badges (Free) + automatic
 * rules, scheduling and advanced styling (Pro via Freemius, badgefable-pro).
 *
 * @package BadgeFable
 */

/*
Plugin Name: BadgeFable - Product Badges for WooCommerce
Plugin URI: https://i-naridigit.com/products/badgefable/
Description: Smart badges for WooCommerce products (Sale, New, Featured, Best Seller + custom). Manual badges in Free, automatic rules in Pro.
Version: 1.0.0
Requires at least: 6.8
Requires PHP: 7.4
Requires Plugins: woocommerce
Author: i-NariDigit
Author URI: https://i-naridigit.com/
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: badgefable
Domain Path: /languages
WC tested up to: 11.3
*/

/*
This program is free software; you can redistribute it and/or
modify it under the terms of the GNU General Public License
as published by the Free Software Foundation; either version 2
of the License, or (at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with this program; if not, write to the Free Software
Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA  02110-1301, USA.
*/

// If this file is called directly, abort.
defined( 'ABSPATH' ) || exit;

/**
 * Declare compatibility with the active WooCommerce features.
 *
 * BadgeFable only renders product badges (display only): it never reads or
 * writes orders and does not alter the cart/checkout flow, so it is compatible
 * with HPOS (custom order tables) and the Cart/Checkout blocks. Without this
 * declaration WooCommerce flags the plugin as "untested/incompatible".
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

// Freemius bootstrap (Free + Pro). Handles Free/Pro coexistence:
// if the other version is already loaded, register this file and stop here
// to avoid a fatal redeclaration on activation.
if ( function_exists( 'badgefable_fs' ) ) {
	badgefable_fs()->set_basename( false, __FILE__ );
} else {
	/**
	 * DO NOT REMOVE THIS IF, IT IS ESSENTIAL FOR THE
	 * `function_exists` CALL ABOVE TO PROPERLY WORK.
	 */
	require_once __DIR__ . '/inc/FreemiusIntegration.php';

	/**
	 * Plugin activation. Default settings are created once.
	 */
	function badgefable_activate() {
		Inc\Base\Activate::activate();
	}
	register_activation_hook( __FILE__, 'badgefable_activate' );

	/**
	 * Plugin deactivation.
	 */
	function badgefable_deactivate() {
		flush_rewrite_rules();
	}
	register_deactivation_hook( __FILE__, 'badgefable_deactivate' );

	// Composer autoloader with built-in fallback.
	if ( file_exists( __DIR__ . '/vendor/autoload.php' ) ) {
		require_once __DIR__ . '/vendor/autoload.php';
	} else {
		// Fallback PSR-4 autoloader (no Composer required).
		spl_autoload_register(
			function ( $class_name ) {
				$prefix   = 'Inc\\';
				$base_dir = __DIR__ . '/inc/';

				if ( strpos( $class_name, $prefix ) !== 0 ) {
					return;
				}

				$relative_class = substr( $class_name, strlen( $prefix ) );
				$file           = $base_dir . str_replace( '\\', '/', $relative_class ) . '.php';

				if ( file_exists( $file ) ) {
					require $file;
				}
			}
		);
	}

	/**
	 * Variant fallback: use the base language file when the exact locale file
	 * is missing (fr_BE/fr_CH/... -> fr_FR, de_AT/de_CH/... -> de_DE,
	 * es_MX/... -> es_ES, it_CH/... -> it_IT, pt_AO/... -> pt_PT).
	 *
	 * @param string $locale Locale like 'fr_BE'.
	 * @return string Base locale like 'fr_FR'.
	 */
	function badgefable_variant_base( $locale ) {
		if ( 0 === strpos( $locale, 'pt_' ) && 'pt_BR' !== $locale ) {
			return 'pt_PT';
		}
		$map  = array(
			'fr' => 'fr_FR',
			'de' => 'de_DE',
			'es' => 'es_ES',
			'it' => 'it_IT',
		);
		$lang = substr( $locale, 0, 2 );
		if ( isset( $map[ $lang ] ) && $map[ $lang ] !== $locale ) {
			return $map[ $lang ];
		}
		return $locale;
	}

	/**
	 * Redirect missing .mo files to the base language file (PHP strings).
	 *
	 * @param string $mofile Translation file path.
	 * @param string $domain Text domain.
	 * @return string
	 */
	function badgefable_mofile_fallback( $mofile, $domain ) {
		if ( 'badgefable' !== $domain || ! is_string( $mofile ) || file_exists( $mofile ) ) {
			return $mofile;
		}
		if ( preg_match( '/badgefable-([a-zA-Z_]+)\.mo$/', $mofile, $matches ) ) {
			$base      = badgefable_variant_base( $matches[1] );
			$candidate = preg_replace( '/badgefable-[a-zA-Z_]+\.mo$/', 'badgefable-' . $base . '.mo', $mofile );
			if ( $base !== $matches[1] && file_exists( $candidate ) ) {
				return $candidate;
			}
		}
		return $mofile;
	}
	add_filter( 'load_textdomain_mofile', 'badgefable_mofile_fallback', 10, 2 );

	/**
	 * Redirect missing script translation files to the base language file.
	 *
	 * @param string $file   Translation file path.
	 * @param string $handle Script handle.
	 * @param string $domain Text domain.
	 * @return string
	 */
	function badgefable_script_fallback( $file, $handle, $domain ) {
		if ( 'badgefable' !== $domain || ! is_string( $file ) || '' === $file || file_exists( $file ) ) {
			return $file;
		}
		if ( preg_match( '/badgefable-([a-zA-Z_]+)-(.+)\.json$/', $file, $matches ) ) {
			$base      = badgefable_variant_base( $matches[1] );
			$candidate = str_replace( 'badgefable-' . $matches[1] . '-', 'badgefable-' . $base . '-', $file );
			if ( $base !== $matches[1] && file_exists( $candidate ) ) {
				return $candidate;
			}
		}
		return $file;
	}
	add_filter( 'load_script_translation_file', 'badgefable_script_fallback', 10, 3 );

	/**
	 * Boot plugin services.
	 *
	 * Deferred to `init` (priority 5) so no translated string is loaded
	 * before WordPress text domains are ready (WordPress.org norm).
	 */
	add_action(
		'init',
		function () {
			if ( class_exists( 'Inc\\Init' ) ) {
				Inc\Init::registerServices();
			}
		},
		5
	);
}
