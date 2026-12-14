<?php
/**
 * Front-office badge rendering.
 *
 * One renderer for shop loops (shop, category, search) and the single
 * product page, so the badge markup stays identical everywhere.
 *
 * @package BadgeFable
 */

namespace Inc\Base;

defined( 'ABSPATH' ) || exit;

/**
 * Front-office badge rendering for loops and single product pages.
 */
class DisplayController extends BaseController {

	/**
	 * Badge manager.
	 *
	 * @var BadgeManager
	 */
	protected $badges;

	/**
	 * Prevent duplicate single-product badges (gallery has many images).
	 *
	 * @var bool
	 */
	protected $single_rendered = false;

	/**
	 * Badges cached between the loop wrapper open/close hooks.
	 *
	 * @var array
	 */
	protected $loop_badges = array();

	/**
	 * Whether the loop image wrapper was opened for the current product.
	 *
	 * @var bool
	 */
	protected $loop_wrap_open = false;

	/**
	 * Set up the badge manager reference.
	 */
	public function __construct() {
		parent::__construct();

		$this->badges = new BadgeManager();
	}

	/**
	 * Register the front-office hooks.
	 *
	 * @return void
	 */
	public function register() {
		/*
		 * Only check that WooCommerce is loaded: services register on
		 * `init` priority 5, before WooCommerce registers the `product`
		 * post type (also on `init` priority 5). Requiring
		 * post_type_exists('product') here would silently drop every
		 * front hook. Callbacks re-check full Woo availability at runtime.
		 */
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );

		/*
		 * Wrap the real product image (loop) so the badge is positioned against
		 * the picture, not the whole card. Using the `woocommerce_product_get_image`
		 * filter instead of opening/closing around a loop hook makes it work on
		 * ANY theme — including themes that render their own product card and
		 * remove `woocommerce_template_loop_product_thumbnail` (e.g. Blocksy).
		 */
		add_filter( 'woocommerce_product_get_image', array( $this, 'wrapLoopProductImage' ), 100, 6 );
		add_filter( 'woocommerce_single_product_image_thumbnail_html', array( $this, 'addSingleBadge' ), 10, 2 );
		add_action( 'woocommerce_before_single_product_summary', array( $this, 'renderSingleFallback' ), 5 );
		add_filter( 'woocommerce_available_variation', array( $this, 'addVariationBadges' ), 10, 3 );
	}

	/**
	 * Load front badge styles.
	 *
	 * @return void
	 */
	public function enqueue() {
		if ( ! $this->activated( 'badgefable_badges_manager' ) ) {
			return;
		}

		$this->enqueueBadgeAssets();
		$this->maybeHideThemeBadges();

		$script = $this->plugin_path . 'assets/js/badgefable-badges.js';

		if ( file_exists( $script ) && apply_filters( 'badgefable_avoid_theme_badge_overlap', true ) ) {
			wp_enqueue_script( 'badgefable-badges', $this->plugin_url . 'assets/js/badgefable-badges.js', array(), filemtime( $script ), true );
		}

		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}

		$variation_script = $this->plugin_path . 'assets/js/badgefable-variations.js';

		if ( file_exists( $variation_script ) ) {
			wp_enqueue_script( 'badgefable-variations', $this->plugin_url . 'assets/js/badgefable-variations.js', array( 'jquery' ), filemtime( $variation_script ), true );
		}
	}

	/**
	 * Hide the sale badges added by the theme/WooCommerce so only BadgeFable
	 * badges remain (General → "Hide theme & WooCommerce sale badges", on by
	 * default). Uses CSS only: the plugin badge (.badgefable-badge) is never
	 * targeted, and store owners can extend the selector list with the
	 * `badgefable_theme_badge_selectors` filter.
	 *
	 * @return void
	 */
	public function maybeHideThemeBadges() {
		if ( ! $this->activated( 'badgefable_hide_theme_badges' ) ) {
			return;
		}

		$selectors = array(
			'.woocommerce span.onsale',
			'.woocommerce ul.products li.product .onsale',
			'.wc-block-grid__product-onsale',
			'.product-sale-badge',
			'.sale-badge',
			'.badge-sale',
		);

		// Extra selectors entered in General (covers any other theme badge).
		$option = get_option( 'badgefable' );
		if ( is_array( $option ) && ! empty( $option['badgefable_theme_badge_extra_selectors'] ) ) {
			$extra     = preg_split( '/[\r\n,]+/', (string) $option['badgefable_theme_badge_extra_selectors'] );
			$selectors = array_merge( $selectors, array_filter( array_map( 'trim', (array) $extra ) ) );
		}

		$selectors = apply_filters( 'badgefable_theme_badge_selectors', $selectors );

		// Hardening: never allow CSS/tag injection through the selector list.
		$selectors = array_filter(
			array_map(
				static function ( $selector ) {
					return trim( str_replace( array( '<', '{', '}', ';', '`', '\\' ), '', (string) $selector ) );
				},
				(array) $selectors
			)
		);

		if ( empty( $selectors ) ) {
			return;
		}

		wp_add_inline_style( 'badgefable-badges', implode( ',', array_unique( $selectors ) ) . '{display:none !important;}' );
	}

	/**
	 * Open a positioning container around the loop product image.
	 *
	 * The wrapper must wrap the image (not the whole card) so the design
	 * offsets (top/bottom/left/right) keep badges inside the picture.
	 * Runs before the sale flash and the thumbnail (priority 10).
	 *
	 * @return void
	 */
	public function openLoopImageWrap() {
		$this->loop_wrap_open = false;
		$this->loop_badges    = array();

		if ( ! $this->activated( 'badgefable_badges_manager' ) ) {
			return;
		}

		global $product;

		$badges = $this->badges->getBadges( $product );
		if ( empty( $badges ) ) {
			return;
		}

		$this->loop_badges    = $badges;
		$this->loop_wrap_open = true;

		echo '<div class="badgefable-image-wrap">';
	}

	/**
	 * Badge on product cards (shop, categories, search results).
	 *
	 * Closes the image wrapper opened in openLoopImageWrap().
	 *
	 * @return void
	 */
	public function renderLoopBadge() {
		if ( ! $this->activated( 'badgefable_badges_manager' ) || ! $this->loop_wrap_open ) {
			return;
		}

		$this->outputBadges( $this->loop_badges, 'badgefable-badge-wrap' );

		echo '</div>';

		$this->loop_wrap_open = false;
		$this->loop_badges    = array();
	}

	/**
	 * Wrap the loop product image with the badge container.
	 *
	 * Hooked on `woocommerce_product_get_image`: it receives the final image
	 * HTML whatever the theme (standard WooCommerce or a custom product card),
	 * so `.badgefable-image-wrap` always contains the picture and the design
	 * offsets (corners + mobile) are measured against the image, not the card.
	 *
	 * @param string      $image    Image HTML.
	 * @param \WC_Product $product  Product object.
	 * @param string      $size     Image size.
	 * @param array       $attr     Image attributes.
	 * @param string|bool $placeholder Placeholder flag.
	 * @param string      $original Original image HTML.
	 * @return string
	 */
	public function wrapLoopProductImage( $image, $product, $size = '', $attr = array(), $placeholder = '', $original = '' ) {
		if ( is_admin() || ! $this->activated( 'badgefable_badges_manager' ) ) {
			return $image;
		}

		if ( ! $product instanceof \WC_Product ) {
			return $image;
		}

		if ( '' === trim( (string) $image ) ) {
			return $image;
		}

		/*
		 * Loop only (shop, product taxonomy, search, `[products]` shortcodes,
		 * related products...). Everywhere else (single product main image, cart,
		 * emails...) the image is left untouched. The single product badge is
		 * injected by addSingleBadge() through the gallery image filter.
		 *
		 * The main shop loop does not set `name`, so we combine the conditional
		 * tags with the loop props (is_shortcode / name) used by shortcodes.
		 */
		$in_loop = false;

		if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) {
			$in_loop = true;
		} elseif ( function_exists( 'is_search' ) && is_search() ) {
			$in_loop = true;
		} elseif ( function_exists( 'wc_get_loop_prop' ) ) {
			$in_loop = (bool) wc_get_loop_prop( 'is_shortcode' ) || '' !== (string) wc_get_loop_prop( 'name' );
		}

		if ( ! $in_loop ) {
			return $image;
		}

		$badges = $this->badges->getBadges( $product );
		if ( empty( $badges ) ) {
			return $image;
		}

		$markup = $this->badgeWrapper( $badges, 'badgefable-badge-wrap' );
		if ( '' === $markup ) {
			return $image;
		}

		return '<div class="badgefable-image-wrap">' . $image . $markup . '</div>';
	}

	/**
	 * Badge inside the single product gallery image.
	 *
	 * @param string $html            Image HTML.
	 * @param int    $post_thumbnail_id Attachment ID.
	 * @return string
	 */
	public function addSingleBadge( $html, $post_thumbnail_id ) {
		if ( ! $this->activated( 'badgefable_badges_manager' ) ) {
			return $html;
		}

		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return $html;
		}

		/*
		 * Expose the attachment ID on every gallery slide so the variation
		 * script can map a thumbnail click to its variation.
		 */
		if ( $post_thumbnail_id ) {
			$html = $this->addGalleryImageId( $html, (int) $post_thumbnail_id );
		}

		if ( $this->single_rendered ) {
			return $html;
		}

		global $product;

		if ( ! $product instanceof \WC_Product ) {
			return $html;
		}

		$badges      = $this->badges->getBadges( $product );
		$is_variable = $product->is_type( 'variable' );

		if ( empty( $badges ) && ! $is_variable ) {
			return $html;
		}

		$this->single_rendered = true;

		$markup = $this->badgeWrapper( $badges, 'badgefable-badge-wrap badgefable-badge-wrap-single' );

		/*
		 * Keep an empty wrapper on variable products: the variation script
		 * fills it when the selected variation owns the low stock.
		 */
		if ( '' === $markup && $is_variable ) {
			$markup = '<div class="badgefable-badge-wrap badgefable-badge-wrap-single" data-badgefable-variation-badges="1"></div>';
		}

		return $this->injectIntoGalleryImage( $html, $markup );
	}

	/**
	 * Place the badge wrapper inside the gallery image container.
	 *
	 * WooCommerce wraps the main image in
	 * `<div class="woocommerce-product-gallery__image"><a>...</a></div>`;
	 * the badge must be a sibling of the link inside that div so the design
	 * offsets are measured against the picture, not the whole gallery.
	 *
	 * @param string $html   Gallery image HTML.
	 * @param string $markup Badge wrapper markup.
	 * @return string
	 */
	protected function injectIntoGalleryImage( $html, $markup ) {
		if ( '' === $markup || '' === $html ) {
			return $html . $markup;
		}

		$pos = strrpos( $html, '</a>' );

		if ( false !== $pos ) {
			$insert = $pos + strlen( '</a>' );

			return substr( $html, 0, $insert ) . $markup . substr( $html, $insert );
		}

		// Placeholder image (no link): insert before the container closing tag.
		$pos = strrpos( $html, '</div>' );

		if ( false !== $pos ) {
			return substr( $html, 0, $pos ) . $markup . substr( $html, $pos );
		}

		return $html . $markup;
	}

	/**
	 * Stamp a gallery slide with its attachment ID.
	 *
	 * The variation script matches this ID against the `image_id` of each
	 * variation so clicking a variation thumbnail keeps the badge in sync
	 * (WooCommerce does not trigger `found_variation` on a gallery click).
	 *
	 * @param string $html              Gallery slide HTML.
	 * @param int    $post_thumbnail_id Attachment ID.
	 * @return string
	 */
	protected function addGalleryImageId( $html, $post_thumbnail_id ) {
		if ( '' === $html || false !== strpos( $html, 'data-badgefable-image-id' ) ) {
			return $html;
		}

		$attribute = 'data-badgefable-image-id="' . esc_attr( (int) $post_thumbnail_id ) . '"';
		$updated   = preg_replace( '/<([a-zA-Z][a-zA-Z0-9]*)\b/', '<$1 ' . $attribute, $html, 1 );

		return is_string( $updated ) ? $updated : $html;
	}

	/**
	 * Fallback for products without a featured image: gallery filter never runs.
	 *
	 * @return void
	 */
	public function renderSingleFallback() {
		if ( ! $this->activated( 'badgefable_badges_manager' ) || $this->single_rendered ) {
			return;
		}

		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}

		global $product;

		if ( ! $product instanceof \WC_Product || ! method_exists( $product, 'get_image_id' ) || $product->get_image_id() ) {
			return;
		}

		$badges      = $this->badges->getBadges( $product );
		$is_variable = $product->is_type( 'variable' );

		if ( empty( $badges ) && ! $is_variable ) {
			return;
		}

		$this->single_rendered = true;

		$markup = $this->badgeWrapper( $badges, 'badgefable-badge-wrap badgefable-badge-wrap-single badgefable-badge-wrap-static' );

		if ( '' === $markup && $is_variable ) {
			$markup = '<div class="badgefable-badge-wrap badgefable-badge-wrap-single badgefable-badge-wrap-static" data-badgefable-variation-badges="1"></div>';
		}

		echo wp_kses( $markup, $this->badgeHtmlAllowedTags() );
	}

	/**
	 * Allowed HTML for the rendered badge wrapper (text badges plus the Pro
	 * custom image / icon media). Must stay in sync with templates/badge.php.
	 *
	 * @return array
	 */
	protected function badgeHtmlAllowedTags() {
		return array(
			'div'  => array(
				'class'                            => true,
				'data-badgefable-variation-badges' => true,
			),
			'span' => array(
				'class'                => true,
				'aria-hidden'          => true,
				'data-badgefable-icon' => true,
			),
			'img'  => array(
				'src'           => true,
				'alt'           => true,
				'width'         => true,
				'height'        => true,
				'class'         => true,
				'loading'       => true,
				'decoding'      => true,
				'srcset'        => true,
				'sizes'         => true,
				'fetchpriority' => true,
			),
		);
	}

	/**
	 * Attach the badge HTML of each variation to WooCommerce's JS data.
	 *
	 * @param array                 $data      Variation data.
	 * @param \WC_Product           $product   Parent product.
	 * @param \WC_Product_Variation $variation Variation instance.
	 * @return array
	 */
	public function addVariationBadges( $data, $product, $variation ) {
		if ( ! $this->activated( 'badgefable_badges_manager' ) ) {
			return $data;
		}

		if ( ! is_array( $data ) || ! $product instanceof \WC_Product || ! $variation instanceof \WC_Product ) {
			return $data;
		}

		$badges = $this->badges->getBadges( $product, $variation );

		$data['badgefable_badges_html'] = $this->badgeInnerMarkup( $badges );

		return $data;
	}

	/**
	 * Build the wrapper + all badge markup.
	 *
	 * @param array  $badges  Badge list.
	 * @param string $classes Wrapper classes.
	 * @return string
	 */
	protected function badgeWrapper( array $badges, $classes ) {
		$markup = $this->badgeInnerMarkup( $badges );

		if ( '' === $markup ) {
			return '';
		}

		return '<div class="' . esc_attr( $classes ) . '">' . $markup . '</div>';
	}

	/**
	 * Badge spans only, without the wrapper (used for variation payloads).
	 *
	 * @param array $badges Badge list.
	 * @return string
	 */
	protected function badgeInnerMarkup( array $badges ) {
		$markup = '';

		foreach ( $badges as $badge ) {
			$markup .= $this->buildBadgeMarkup( $badge );
		}

		return $markup;
	}

	/**
	 * Echo escaped badge markup.
	 *
	 * @param array  $badges  Badge list.
	 * @param string $classes Wrapper classes.
	 * @return void
	 */
	protected function outputBadges( array $badges, $classes ) {
		$html = $this->badgeWrapper( $badges, $classes );
		if ( '' === $html ) {
			return;
		}

		echo wp_kses( $html, $this->badgeHtmlAllowedTags() );
	}
}
