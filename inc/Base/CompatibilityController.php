<?php
/**
 * WooCommerce compatibility helpers.
 *
 * Guards every badge feature so the plugin degrades gracefully when
 * WooCommerce is missing, and resolves parent products for variations.
 *
 * @package BadgeFable
 */

namespace Inc\Base;

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce compatibility helpers.
 */
class CompatibilityController {

	/**
	 * Whether WooCommerce is loaded and its product post type exists.
	 *
	 * @return bool
	 */
	public static function isWoocommerceActive() {
		return class_exists( 'WooCommerce' ) && post_type_exists( 'product' );
	}

	/**
	 * Resolve a product-like input to a WC_Product instance.
	 *
	 * @param mixed $product WC_Product, product ID, or null for the global product.
	 * @return \WC_Product|null
	 */
	public static function resolveProduct( $product = null ) {
		if ( ! self::isWoocommerceActive() || ! function_exists( 'wc_get_product' ) ) {
			return null;
		}

		if ( is_object( $product ) && is_a( $product, 'WC_Product' ) ) {
			return $product;
		}

		if ( is_numeric( $product ) ) {
			$loaded = wc_get_product( (int) $product );
			return $loaded ? $loaded : null;
		}

		if ( function_exists( 'get_the_ID' ) ) {
			$loaded = wc_get_product( get_the_ID() );
			return $loaded ? $loaded : null;
		}

		return null;
	}

	/**
	 * Badge owner ID: variations inherit their parent product badge.
	 *
	 * @param mixed $product WC_Product, product ID, or null.
	 * @return int
	 */
	public static function getBadgeOwnerId( $product = null ) {
		$product = self::resolveProduct( $product );
		if ( ! $product ) {
			return 0;
		}

		if ( $product->is_type( 'variation' ) ) {
			return (int) $product->get_parent_id();
		}

		return (int) $product->get_id();
	}
}
