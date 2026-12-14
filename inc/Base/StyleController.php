<?php
/**
 * Free global design settings (Free build, never stripped).
 *
 * Holds the global visual design shared by every badge: typography, spacing,
 * global colors, border/radius, positioning, and the badge icon (built-in or
 * custom upload). The Pro build extends this class with badge images and
 * per-type / per-text overrides.
 *
 * This file must NEVER be listed in the `@fs_premium_only` header of
 * badgefable.php, otherwise the Free build would lose all design settings.
 *
 * @package BadgeFable
 */

namespace Inc\Base;

defined( 'ABSPATH' ) || exit;

/**
 * Free global design settings (colors, typography, position, icon).
 */
class StyleController extends BaseController {

	/**
	 * Settings memoized for the current request (per instance).
	 *
	 * Style resolution runs once per badge (classes + media filters), so on a
	 * full product loop this is read hundreds of times. The option cannot
	 * change mid-request, so the merge with the defaults is cached. The AJAX
	 * live preview resets it because it injects a draft via `option_badgefable`.
	 *
	 * @var array|null
	 */
	protected $settings_cache = null;

	/**
	 * Register Free hooks (base CSS + global admin fields + sanitization).
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueueDesignCss' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueueAdminBadgeCss' ), 20 );
		add_action( 'admin_init', array( $this, 'registerAdminFields' ) );
		add_filter( 'sanitize_option_badgefable', array( $this, 'sanitizeBaseDesign' ), 10, 2 );
		add_filter( 'badgefable_badge_classes', array( $this, 'filterClasses' ), 10, 2 );
		add_filter( 'badgefable_badge_media_html', array( $this, 'filterMedia' ), 10, 2 );
		add_action( 'wp_ajax_badgefable_preview', array( $this, 'ajaxPreview' ) );
	}

	/**
	 * Global default design values (Free only).
	 *
	 * @return array
	 */
	public function defaults() {
		return array(
			'badgefable_design_font_size'           => 12,
			'badgefable_design_font_weight'         => 700,
			'badgefable_design_text_align'          => 'center',
			'badgefable_design_text_x'              => 0,
			'badgefable_design_text_y'              => 0,
			'badgefable_design_padding_y'           => 4,
			'badgefable_design_padding_x'           => 10,
			'badgefable_design_bg'                  => '',
			'badgefable_design_bg_mode'             => 'solid',
			'badgefable_design_bg_stops'            => array(),
			'badgefable_design_bg_angle'            => 90,
			'badgefable_design_bg_type'             => 'linear',
			'badgefable_design_text_color'          => '',
			'badgefable_design_border_width'        => 0,
			'badgefable_design_border_color'        => '',
			'badgefable_design_radius'              => 4,
			'badgefable_design_shadow_x'            => 0,
			'badgefable_design_shadow_y'            => 1,
			'badgefable_design_shadow_blur'         => 1,
			'badgefable_design_shadow_spread'       => 0,
			'badgefable_design_shadow_color'        => '',
			'badgefable_design_shadow_opacity'      => 80,
			'badgefable_design_position'            => 'top-left',
			'badgefable_design_offset_x'            => 8,
			'badgefable_design_offset_y'            => 8,
			// Single mobile lever: every internal size is multiplied by this
			// percentage on small screens (see buildBaseCss()). Per-type/per-text
			// groups may override the ratio via their own `mobile_scale` prop.
			'badgefable_design_mobile_proportional' => 1,
			'badgefable_design_mobile_scale'        => 70,
			'badgefable_design_icon'                => '',
			'badgefable_design_icon_image_id'       => 0,
			'badgefable_design_icon_size'           => 14,
			'badgefable_design_icon_only'           => 0,
			// Merchant-facing default badge texts (empty = translated default).
			'badgefable_label_sale'                 => '',
			'badgefable_label_new'                  => '',
			'badgefable_label_featured'             => '',
			'badgefable_label_bestseller'           => '',
		);
	}

	/**
	 * Built-in icon set (slug => label).
	 *
	 * @return array
	 */
	public function icons() {
		return array(
			''          => __( '— None —', 'badgefable' ),
			'star'      => __( 'Star', 'badgefable' ),
			'spark'     => __( 'Spark', 'badgefable' ),
			'fire'      => __( 'Fire', 'badgefable' ),
			'heart'     => __( 'Heart', 'badgefable' ),
			'check'     => __( 'Check', 'badgefable' ),
			'gift'      => __( 'Gift', 'badgefable' ),
			'bolt'      => __( 'Bolt', 'badgefable' ),
			'crown'     => __( 'Crown', 'badgefable' ),
			'trophy'    => __( 'Trophy', 'badgefable' ),
			'diamond'   => __( 'Diamond', 'badgefable' ),
			'rocket'    => __( 'Rocket', 'badgefable' ),
			'thumb'     => __( 'Thumbs up', 'badgefable' ),
			'tag'       => __( 'Tag', 'badgefable' ),
			'percent'   => __( 'Discount', 'badgefable' ),
			'money'     => __( 'Savings', 'badgefable' ),
			'cart'      => __( 'Cart', 'badgefable' ),
			'truck'     => __( 'Shipping', 'badgefable' ),
			'clock'     => __( 'Clock', 'badgefable' ),
			'calendar'  => __( 'Calendar', 'badgefable' ),
			'bell'      => __( 'Bell', 'badgefable' ),
			'sun'       => __( 'Sun', 'badgefable' ),
			'moon'      => __( 'Moon', 'badgefable' ),
			'snow'      => __( 'Snowflake', 'badgefable' ),
			'leaf'      => __( 'Eco', 'badgefable' ),
			'shield'    => __( 'Shield', 'badgefable' ),
			'lock'      => __( 'Lock', 'badgefable' ),
			'globe'     => __( 'Worldwide', 'badgefable' ),
			'music'     => __( 'Music', 'badgefable' ),
			'flag'      => __( 'Flag', 'badgefable' ),
			'sparkle'   => __( 'Sparkles', 'badgefable' ),
			'party'     => __( 'Party', 'badgefable' ),
			'medal'     => __( 'Medal', 'badgefable' ),
			'key'       => __( 'Key', 'badgefable' ),
			'cash'      => __( 'Cashback', 'badgefable' ),
			'card'      => __( 'Payment', 'badgefable' ),
			'package'   => __( 'Package', 'badgefable' ),
			'coupon'    => __( 'Coupon', 'badgefable' ),
			'hourglass' => __( 'Limited offer', 'badgefable' ),
			'target'    => __( 'Target', 'badgefable' ),
			'megaphone' => __( 'Announcement', 'badgefable' ),
			'verified'  => __( 'Verified', 'badgefable' ),
			'stop'      => __( 'Not allowed', 'badgefable' ),
			'warning'   => __( 'Warning', 'badgefable' ),
			'info'      => __( 'Info', 'badgefable' ),
			'new'       => __( 'New', 'badgefable' ),
			'free'      => __( 'Free', 'badgefable' ),
			'top'       => __( 'Top rated', 'badgefable' ),
			'perfect'   => __( 'Perfect', 'badgefable' ),
			'lucky'     => __( 'Lucky', 'badgefable' ),
			'recycle'   => __( 'Recycle', 'badgefable' ),
			'organic'   => __( 'Organic', 'badgefable' ),
			'water'     => __( 'Water', 'badgefable' ),
			'flower'    => __( 'Flower', 'badgefable' ),
			'christmas' => __( 'Christmas', 'badgefable' ),
			'pumpkin'   => __( 'Pumpkin', 'badgefable' ),
			'rainbow'   => __( 'Rainbow', 'badgefable' ),
			'fastship'  => __( 'Fast shipping', 'badgefable' ),
			'home'      => __( 'Home', 'badgefable' ),
			'gear'      => __( 'Settings', 'badgefable' ),
		);
	}

	/**
	 * Glyphs for the built-in icon set.
	 *
	 * @return array
	 */
	protected function iconGlyphs() {
		return array(
			'star'      => '★',
			'spark'     => '✦',
			'fire'      => '🔥',
			'heart'     => '♥',
			'check'     => '✓',
			'gift'      => '🎁',
			'bolt'      => '⚡',
			'crown'     => '♛',
			'trophy'    => '🏆',
			'diamond'   => '💎',
			'rocket'    => '🚀',
			'thumb'     => '👍',
			'tag'       => '🏷',
			'percent'   => '％',
			'money'     => '💰',
			'cart'      => '🛒',
			'truck'     => '🚚',
			'clock'     => '⏰',
			'calendar'  => '📅',
			'bell'      => '🔔',
			'sun'       => '☀',
			'moon'      => '🌙',
			'snow'      => '❄',
			'leaf'      => '🍃',
			'shield'    => '🛡',
			'lock'      => '🔒',
			'globe'     => '🌐',
			'music'     => '♪',
			'flag'      => '⚑',
			'sparkle'   => '✨',
			'party'     => '🎉',
			'medal'     => '🏅',
			'key'       => '🔑',
			'cash'      => '💸',
			'card'      => '💳',
			'package'   => '📦',
			'coupon'    => '🎟',
			'hourglass' => '⌛',
			'target'    => '🎯',
			'megaphone' => '📣',
			'verified'  => '✅',
			'stop'      => '🚫',
			'warning'   => '⚠',
			'info'      => 'ℹ',
			'new'       => '🆕',
			'free'      => '🆓',
			'top'       => '🔝',
			'perfect'   => '💯',
			'lucky'     => '🍀',
			'recycle'   => '♻',
			'organic'   => '🌱',
			'water'     => '💧',
			'flower'    => '🌸',
			'christmas' => '🎄',
			'pumpkin'   => '🎃',
			'rainbow'   => '🌈',
			'fastship'  => '✈',
			'home'      => '🏠',
			'gear'      => '⚙',
		);
	}

	/**
	 * Prefix an icon option label with its glyph so the native select shows a
	 * small visual preview next to the name (selects cannot contain <img>).
	 *
	 * @param string $value Icon slug.
	 * @param string $label Translated label.
	 * @return string
	 */
	protected function iconOptionLabel( $value, $label ) {
		$glyphs = $this->iconGlyphs();
		$value  = (string) $value;

		if ( '' === $value || ! isset( $glyphs[ $value ] ) ) {
			return (string) $label;
		}

		return $glyphs[ $value ] . ' ' . $label;
	}

	/**
	 * Render the live thumbnail shown next to an icon select.
	 *
	 * @param string $value Icon slug.
	 * @return void
	 */
	protected function iconThumb( $value ) {
		$glyphs = $this->iconGlyphs();
		$value  = (string) $value;
		$glyph  = isset( $glyphs[ $value ] ) ? $glyphs[ $value ] : '';

		echo '<span class="badgefable-icon-thumb" data-badgefable-icon-thumb' . ( '' === $glyph ? ' hidden' : '' ) . '>';
		echo '<span class="badgefable-icon-thumb__glyph" data-badgefable-icon-glyph data-glyph="' . esc_attr( $glyph ) . '"></span>';
		echo '</span>';
	}

	/**
	 * Badge types that can be styled.
	 *
	 * @return string[]
	 */
	protected function badgeTypes() {
		$manager = new BadgeManager();

		return array_keys( $manager->getTypes() );
	}

	/**
	 * Current settings merged with defaults.
	 *
	 * Uses `$this->defaults()` so the Pro subclass inherits the global keys.
	 *
	 * @return array
	 */
	public function getSettings() {
		if ( is_array( $this->settings_cache ) ) {
			return $this->settings_cache;
		}

		$option = get_option( 'badgefable', array() );

		if ( ! is_array( $option ) ) {
			$option = array();
		}

		$this->settings_cache = wp_parse_args( $option, $this->defaults() );

		return $this->settings_cache;
	}

	/**
	 * Whether a stored value actually overrides (empty / 0 image = inherit).
	 *
	 * Media properties are stored as `0` by the admin control when no image is
	 * chosen. Unlike colors or sizes, `0` cannot mean "none" here, so it must
	 * fall back to the parent group instead of hiding the inherited image.
	 *
	 * @param string $prop  Property name.
	 * @param mixed  $value Stored value.
	 * @return bool
	 */
	protected function hasOverrideValue( $prop, $value ) {
		$value = (string) $value;

		if ( 'image_id' === $prop || 'icon_image_id' === $prop ) {
			return '' !== $value && '0' !== $value;
		}

		return '' !== $value;
	}

	/**
	 * Resolve a global design property (Free: no type/text overrides).
	 *
	 * @param array  $args Badge args (unused in Free).
	 * @param string $prop Property name.
	 * @return mixed
	 */
	protected function resolveProp( $args, $prop ) {
		$s      = $this->getSettings();
		$global = 'badgefable_design_' . $prop;

		if ( isset( $s[ $global ] ) && $this->hasOverrideValue( $prop, $s[ $global ] ) ) {
			return $s[ $global ];
		}

		return '';
	}

	/**
	 * Resolve a boolean flag (icon_only).
	 *
	 * @param array  $args Badge args.
	 * @param string $prop Property name.
	 * @return bool
	 */
	protected function resolveFlag( $args, $prop ) {
		return '1' === (string) $this->resolveProp( $args, $prop );
	}

	/**
	 * Resolve the effective icon slug (empty = no icon).
	 *
	 * @param array $args Badge args.
	 * @return string
	 */
	protected function resolveIcon( $args ) {
		$icon = (string) $this->resolveProp( $args, 'icon' );

		if ( 'none' === $icon ) {
			return '';
		}

		$glyphs = $this->iconGlyphs();

		return ( '' !== $icon && isset( $glyphs[ $icon ] ) ) ? $icon : '';
	}

	/**
	 * Resolve the effective custom icon image ID (0 = none).
	 *
	 * @param array $args Badge args.
	 * @return int
	 */
	protected function resolveIconImage( $args ) {
		if ( '' !== $this->resolveIcon( $args ) ) {
			return 0;
		}

		return (int) $this->resolveProp( $args, 'icon_image_id' );
	}

	/**
	 * Add base design classes to the badge span (Free global icon only).
	 *
	 * @param array $classes Badge classes.
	 * @param array $args    Badge args.
	 * @return array
	 */
	public function filterClasses( $classes, $args = array() ) {
		$has_icon = ( '' !== $this->resolveIcon( $args ) || $this->resolveIconImage( $args ) > 0 );

		if ( $has_icon ) {
			$classes[] = 'badgefable-badge-has-icon';
		}

		if ( $has_icon && $this->resolveFlag( $args, 'icon_only' ) ) {
			$classes[] = 'badgefable-badge-icon-only';
		}

		return $classes;
	}

	/**
	 * Media markup printed before the badge text (global icon only).
	 *
	 * @param string $html Existing media HTML.
	 * @param array  $args Badge args.
	 * @return string
	 */
	public function filterMedia( $html = '', $args = array() ) {
		$out = '';

		$icon_image = $this->resolveIconImage( $args );

		if ( $icon_image > 0 ) {
			$out .= $this->attachmentImage( $icon_image, 'badgefable-badge-icon-img', '', true );
		} else {
			$icon = $this->resolveIcon( $args );
			if ( '' !== $icon ) {
				$glyphs = $this->iconGlyphs();
				$out   .= '<span class="badgefable-badge-icon" data-badgefable-icon="' . esc_attr( $glyphs[ $icon ] ) . '" aria-hidden="true"></span>';
			}
		}

		return (string) $html . $out;
	}

	/**
	 * Build an attachment <img> that keeps the original aspect ratio.
	 *
	 * `wp_get_attachment_image()` defaults to the cropped `thumbnail` size and
	 * emits a `srcset` that can make the browser pick that cropped file, which
	 * made badge images look cut into a square. We use the non-cropped `medium`
	 * size and no srcset so the natural ratio is preserved.
	 *
	 * @param int    $id           Attachment ID.
	 * @param string $css_class    CSS class.
	 * @param string $alt          Alt text (empty for decorative icons).
	 * @param bool   $aria_hidden  Whether to mark the image as decorative.
	 * @return string
	 */
	protected function attachmentImage( $id, $css_class, $alt = '', $aria_hidden = false ) {
		$id = (int) $id;

		if ( $id <= 0 || ! function_exists( 'wp_get_attachment_image_src' ) ) {
			return '';
		}

		$src = wp_get_attachment_image_src( $id, 'medium' );

		if ( ! is_array( $src ) || empty( $src[0] ) ) {
			$src = wp_get_attachment_image_src( $id, 'full' );
		}

		if ( ! is_array( $src ) || empty( $src[0] ) ) {
			return '';
		}

		$attrs = array(
			'class'    => $css_class,
			'src'      => $src[0],
			'alt'      => (string) $alt,
			'loading'  => 'lazy',
			'decoding' => 'async',
		);

		if ( ! empty( $src[1] ) && ! empty( $src[2] ) ) {
			$attrs['width']  = (int) $src[1];
			$attrs['height'] = (int) $src[2];
		}

		if ( $aria_hidden ) {
			$attrs['aria-hidden'] = 'true';
		}

		$html = '<img';

		foreach ( $attrs as $name => $value ) {
			$html .= ' ' . $name . '="' . esc_attr( (string) $value ) . '"';
		}

		return $html . ' />';
	}

	/**
	 * Front: append the base design CSS to the badges stylesheet.
	 *
	 * @return void
	 */
	public function enqueueDesignCss() {
		if ( ! $this->activated( 'badgefable_badges_manager' ) ) {
			return;
		}

		if ( ! wp_style_is( 'badgefable-badges', 'registered' ) && ! wp_style_is( 'badgefable-badges', 'enqueued' ) ) {
			$this->enqueueBadgeAssets();
		}

		$css = $this->buildBaseCss();

		if ( '' !== $css ) {
			wp_add_inline_style( 'badgefable-badges', $css );
		}
	}

	/**
	 * Enqueue the badge styles on the settings screen so the floating live
	 * preview uses the exact same CSS as the storefront.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueueAdminBadgeCss( $hook ) {
		if ( 'toplevel_page_badgefable' !== $hook ) {
			return;
		}

		if ( ! $this->activated( 'badgefable_badges_manager' ) ) {
			return;
		}

		// Only the static baseline here: the live preview injects its own
		// base + override CSS (built from the current form values) so it can
		// reflect unsaved edits without leaving stale saved rules behind.
		if ( ! wp_style_is( 'badgefable-badges', 'registered' ) && ! wp_style_is( 'badgefable-badges', 'enqueued' ) ) {
			$this->enqueueBadgeAssets();
		}
	}

	/**
	 * AJAX: render the live preview badge + CSS from the current (unsaved)
	 * form values, so the floating preview updates before saving.
	 *
	 * @return void
	 */
	public function ajaxPreview() {
		check_ajax_referer( 'badgefable_preview', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
		}

		$serialized = isset( $_POST['form'] ) ? wp_unslash( (string) $_POST['form'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- parsed then sanitized by sanitizeBaseDesign()/sanitizeProDesign().
		$type       = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( (string) $_POST['type'] ) ) : 'sale';
		$text       = isset( $_POST['text'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['text'] ) ) : '';

		$parsed = array();
		if ( '' !== $serialized ) {
			parse_str( $serialized, $parsed );
		}

		$draft = ( isset( $parsed['badgefable'] ) && is_array( $parsed['badgefable'] ) ) ? $parsed['badgefable'] : array();

		// Normalize with the exact same sanitizers used on save.
		$draft = $this->sanitizeBaseDesign( $draft, 'badgefable' );

		$pro = null;
		if ( class_exists( 'Inc\\Base\\DesignController' ) ) {
			$pro   = new \Inc\Base\DesignController();
			$draft = $pro->sanitizeProDesign( $draft, 'badgefable' );
		}

		// Make getSettings() (used by the CSS builders and the badge filters)
		// resolve to the draft for the duration of this request.
		$override = static function () use ( $draft ) {
			return $draft;
		};
		add_filter( 'option_badgefable', $override, 1 );

		// Drop any settings memoized before the draft filter was attached.
		$this->settings_cache = null;

		if ( '' === $type ) {
			$type = 'sale';
		}

		if ( '' === $text ) {
			$manager = new BadgeManager();
			$labels  = $manager->getLabels();
			$text    = isset( $labels[ $type ] ) ? $labels[ $type ] : strtoupper( $type );
		}

		$html = $this->buildBadgeMarkup(
			array(
				'type' => $type,
				'text' => $text,
			)
		);

		$css = $this->buildBaseCss();
		if ( is_object( $pro ) ) {
			$css .= $pro->buildOverrideCss();
		}

		remove_filter( 'option_badgefable', $override, 1 );

		wp_send_json_success(
			array(
				'html' => $html,
				'css'  => $css,
			)
		);
	}

	/**
	 * Build the Free base CSS from the global settings.
	 *
	 * No badge image, background theme or per-type/text rule belongs here: the
	 * Pro DesignController appends those in a later stylesheet block.
	 *
	 * @return string
	 */
	public function buildBaseCss() {
		$s = $this->getSettings();

		$font_size   = $this->clampInt( $s['badgefable_design_font_size'], 8, 32, 12 );
		$font_weight = in_array( (int) $s['badgefable_design_font_weight'], array( 400, 600, 700 ), true ) ? (int) $s['badgefable_design_font_weight'] : 700;
		$align       = in_array( $s['badgefable_design_text_align'], array( 'left', 'center', 'right' ), true ) ? $s['badgefable_design_text_align'] : 'center';
		$text_x      = $this->clampInt( $s['badgefable_design_text_x'], -100, 100, 0 );
		$text_y      = $this->clampInt( $s['badgefable_design_text_y'], -100, 100, 0 );
		$pad_y       = $this->clampInt( $s['badgefable_design_padding_y'], 0, 30, 4 );
		$pad_x       = $this->clampInt( $s['badgefable_design_padding_x'], 0, 40, 10 );
		$radius      = $this->clampInt( $s['badgefable_design_radius'], 0, 30, 4 );
		$border_w    = $this->clampInt( $s['badgefable_design_border_width'], 0, 10, 0 );
		$off_x       = $this->clampInt( $s['badgefable_design_offset_x'], 0, 100, 8 );
		$off_y       = $this->clampInt( $s['badgefable_design_offset_y'], 0, 100, 8 );
		$icon_size   = $this->clampInt( $s['badgefable_design_icon_size'], 8, 40, 14 );

		/*
		 * One mobile lever: a scale percentage multiplies every badge dimension
		 * through the --badge-scale custom property, so the mobile layout stays a
		 * proportional zoom-out of the desktop one. When "Proportional to
		 * desktop" is off, the scale is forced to 1 (no override on mobile).
		 * Per-type / per-text groups may override --badge-scale individually.
		 */
		$scale_pct = $this->clampInt( $s['badgefable_design_mobile_scale'], 10, 200, 70 );
		$scale     = $scale_pct / 100;
		$scale_str = rtrim( rtrim( number_format( $scale, 3, '.', '' ), '0' ), '.' );
		if ( '' === $scale_str || '.' === $scale_str ) {
			$scale_str = '1';
		}
		$sc           = 'var(--badge-scale,1)';
		$proportional = ! empty( $s['badgefable_design_mobile_proportional'] );

		$position = in_array( $s['badgefable_design_position'], array( 'top-left', 'top-right', 'bottom-left', 'bottom-right' ), true )
			? $s['badgefable_design_position']
			: 'top-left';

		$vertical   = 0 === strpos( $position, 'bottom' ) ? 'bottom' : 'top';
		$horizontal = ( false !== strpos( $position, '-right' ) ) ? 'right' : 'left';

		$border_color = $this->hexOrEmpty( $s['badgefable_design_border_color'] );
		if ( '' === $border_color ) {
			$border_color = '#000000';
		}

		$base = array(
			'font-size:calc(' . $font_size . 'px * ' . $sc . ')',
			'font-weight:' . $font_weight,
			'text-align:' . $align,
			// Text offset from its centered default (0 = centered). Exposed as
			// custom properties so per-type/text groups can override them.
			'--badge-text-x:calc(' . $text_x . 'px * ' . $sc . ')',
			'--badge-text-y:calc(' . $text_y . 'px * ' . $sc . ')',
			'padding:calc(' . $pad_y . 'px * ' . $sc . ') calc(' . $pad_x . 'px * ' . $sc . ')',
			'border-style:solid',
			'border-width:calc(' . $border_w . 'px * ' . $sc . ')',
			'border-color:' . $border_color,
			'border-radius:calc(' . $radius . 'px * ' . $sc . ')',
			// Shadow is exposed as a custom property so per-type/text groups
			// can override it; the fallback keeps the built-in default look
			// (and scales so the default shadow also follows the mobile ratio).
			'box-shadow:var(--badge-shadow,0 calc(1px * ' . $sc . ') calc(3px * ' . $sc . ') rgba(0,0,0,.25))',
			// Cancel the Free base offsets so the wrapper owns positioning.
			'top:0',
			'left:0',
		);

		$global_text = $this->hexOrEmpty( $s['badgefable_design_text_color'] );
		if ( '' !== $global_text ) {
			$base[] = 'color:' . $global_text;
		}

		$bg = $this->resolveBackground(
			$s['badgefable_design_bg_mode'] ?? 'solid',
			$s['badgefable_design_bg'] ?? '',
			$s['badgefable_design_bg_stops'] ?? array(),
			$s['badgefable_design_bg_angle'] ?? 90,
			$s['badgefable_design_bg_type'] ?? 'linear'
		);
		if ( '' !== $bg['color'] ) {
			$base[] = 'background-color:' . $bg['color'];
			// Shape templates are filled by this color (see DesignController).
			$base[] = '--badge-bg:' . $bg['color'];
		}
		if ( '' !== $bg['image'] ) {
			$base[] = 'background-image:' . $bg['image'];
			// Shape templates are filled by this image too (see DesignController).
			$base[] = '--badge-bg-image:' . $bg['image'];
		}

		foreach ( $this->shadowDeclarations(
			$s['badgefable_design_shadow_x'],
			$s['badgefable_design_shadow_y'],
			$s['badgefable_design_shadow_blur'],
			$s['badgefable_design_shadow_spread'],
			$s['badgefable_design_shadow_color'],
			$s['badgefable_design_shadow_opacity']
		) as $declaration ) {
			$base[] = $declaration;
		}

		$css = '.badgefable-badge{' . implode( ';', $base ) . ';}';

		/*
		 * Text position: the label is centered by default (0, 0). A transform
		 * shifts it without affecting the badge box; inline-block is required
		 * for transform to apply to the (otherwise inline) text span. The
		 * per-type/per-text groups override the two custom properties.
		 */
		$css .= '.badgefable-badge-text{display:inline-block;transform:translate(var(--badge-text-x,0px),var(--badge-text-y,0px));}';

		// --badge-scale is owned by the wrapper (default 1 = desktop) and
		// inherited by the badge, so one media query rescales everything.
		$css .= '.badgefable-badge-wrap{--badge-scale:1;gap:calc(6px * ' . $sc . ');top:auto;right:auto;bottom:auto;left:auto;'
			. $vertical . ':calc(' . $off_y . 'px * ' . $sc . ');'
			. $horizontal . ':calc(' . $off_x . 'px * ' . $sc . ');}';

		$css .= '.badgefable-badge-has-icon{display:inline-flex;align-items:center;gap:calc(6px * var(--badge-scale,1));}';
		$css .= '.badgefable-badge-icon{font-size:calc(' . $icon_size . 'px * ' . $sc . ');line-height:1;}';
		$css .= '.badgefable-badge-icon-img{display:block!important;height:calc(' . $icon_size . 'px * ' . $sc . ')!important;width:auto!important;max-width:none!important;max-height:none!important;object-fit:contain!important;}';
		$css .= '.badgefable-badge-icon-only .badgefable-badge-text{display:none!important;}';

		/*
		 * Mobile: the whole badge is scaled by --badge-scale (a single ratio),
		 * so on small screens it is exactly the desktop design zoomed out.
		 * "Proportional to desktop" off = no scaling (same size as desktop).
		 * Per-type / per-text groups can override --badge-scale in their own
		 * media rule (see DesignController::mobileScaleMediaCss()).
		 */
		$mobile_scale_str = $proportional ? $scale_str : '1';
		$css             .= '@media (max-width:768px){.badgefable-badge-wrap{--badge-scale:' . $mobile_scale_str . ';}}';

		return $css;
	}

	/**
	 * Sanitize the global Free design keys when the `badgefable` option is saved.
	 *
	 * Only the Free keys are refined; unknown/Pro keys are preserved so a
	 * downgrade never destroys the Pro configuration.
	 *
	 * @param mixed  $value  Option value.
	 * @param string $option Option name.
	 * @return mixed
	 */
	public function sanitizeBaseDesign( $value, $option ) {
		if ( 'badgefable' !== $option || ! is_array( $value ) ) {
			return $value;
		}

		$d = $this->defaults();

		$value['badgefable_design_font_size']           = $this->clampInt( $value['badgefable_design_font_size'] ?? $d['badgefable_design_font_size'], 8, 32, 12 );
		$value['badgefable_design_font_weight']         = in_array( (int) ( $value['badgefable_design_font_weight'] ?? 700 ), array( 400, 600, 700 ), true ) ? (int) ( $value['badgefable_design_font_weight'] ?? 700 ) : 700;
		$value['badgefable_design_text_align']          = in_array( $value['badgefable_design_text_align'] ?? '', array( 'left', 'center', 'right' ), true ) ? $value['badgefable_design_text_align'] : 'center';
		$value['badgefable_design_text_x']              = $this->clampInt( $value['badgefable_design_text_x'] ?? $d['badgefable_design_text_x'], -100, 100, 0 );
		$value['badgefable_design_text_y']              = $this->clampInt( $value['badgefable_design_text_y'] ?? $d['badgefable_design_text_y'], -100, 100, 0 );
		$value['badgefable_design_padding_y']           = $this->clampInt( $value['badgefable_design_padding_y'] ?? $d['badgefable_design_padding_y'], 0, 30, 4 );
		$value['badgefable_design_padding_x']           = $this->clampInt( $value['badgefable_design_padding_x'] ?? $d['badgefable_design_padding_x'], 0, 40, 10 );
		$value['badgefable_design_border_width']        = $this->clampInt( $value['badgefable_design_border_width'] ?? 0, 0, 10, 0 );
		$value['badgefable_design_radius']              = $this->clampInt( $value['badgefable_design_radius'] ?? $d['badgefable_design_radius'], 0, 30, 4 );
		$value['badgefable_design_shadow_x']            = $this->clampInt( $value['badgefable_design_shadow_x'] ?? $d['badgefable_design_shadow_x'], -100, 100, 0 );
		$value['badgefable_design_shadow_y']            = $this->clampInt( $value['badgefable_design_shadow_y'] ?? $d['badgefable_design_shadow_y'], -100, 100, 1 );
		$value['badgefable_design_shadow_blur']         = $this->clampInt( $value['badgefable_design_shadow_blur'] ?? $d['badgefable_design_shadow_blur'], 0, 200, 1 );
		$value['badgefable_design_shadow_spread']       = $this->clampInt( $value['badgefable_design_shadow_spread'] ?? $d['badgefable_design_shadow_spread'], -100, 100, 0 );
		$value['badgefable_design_shadow_opacity']      = $this->clampInt( $value['badgefable_design_shadow_opacity'] ?? $d['badgefable_design_shadow_opacity'], 0, 100, 80 );
		$value['badgefable_design_offset_x']            = $this->clampInt( $value['badgefable_design_offset_x'] ?? $d['badgefable_design_offset_x'], 0, 100, 8 );
		$value['badgefable_design_offset_y']            = $this->clampInt( $value['badgefable_design_offset_y'] ?? $d['badgefable_design_offset_y'], 0, 100, 8 );
		$value['badgefable_design_mobile_proportional'] = empty( $value['badgefable_design_mobile_proportional'] ) ? 0 : 1;
		$value['badgefable_design_mobile_scale']        = $this->clampInt( $value['badgefable_design_mobile_scale'] ?? $d['badgefable_design_mobile_scale'], 10, 200, 70 );

		$value['badgefable_design_icon_image_id'] = absint( $value['badgefable_design_icon_image_id'] ?? 0 );
		$value['badgefable_design_icon_size']     = $this->clampInt( $value['badgefable_design_icon_size'] ?? $d['badgefable_design_icon_size'], 8, 40, 14 );
		$value['badgefable_design_icon_only']     = empty( $value['badgefable_design_icon_only'] ) ? 0 : 1;

		$glyphs                          = $this->iconGlyphs();
		$icon                            = isset( $value['badgefable_design_icon'] ) ? sanitize_key( (string) $value['badgefable_design_icon'] ) : '';
		$value['badgefable_design_icon'] = ( '' === $icon || isset( $glyphs[ $icon ] ) ) ? $icon : '';

		// Default badge texts: text only, trimmed and capped like custom text.
		foreach ( array( 'sale', 'new', 'featured', 'bestseller' ) as $badgefable_label_type ) {
			$badgefable_label_key = 'badgefable_label_' . $badgefable_label_type;
			if ( array_key_exists( $badgefable_label_key, $value ) ) {
				$badgefable_label               = trim( sanitize_text_field( (string) $value[ $badgefable_label_key ] ) );
				$value[ $badgefable_label_key ] = function_exists( 'mb_substr' )
					? mb_substr( $badgefable_label, 0, BadgeManager::MAX_TEXT_LENGTH )
					: substr( $badgefable_label, 0, BadgeManager::MAX_TEXT_LENGTH );
			}
		}

		$value['badgefable_design_position'] = in_array( $value['badgefable_design_position'] ?? '', array( 'top-left', 'top-right', 'bottom-left', 'bottom-right' ), true )
			? $value['badgefable_design_position']
			: 'top-left';

		$value['badgefable_design_bg']       = $this->hexOrEmpty( $value['badgefable_design_bg'] ?? '' );
		$value['badgefable_design_bg_mode']  = ( 'gradient' === strtolower( (string) ( $value['badgefable_design_bg_mode'] ?? '' ) ) ) ? 'gradient' : 'solid';
		$value['badgefable_design_bg_stops'] = $this->sanitizeStops( $value['badgefable_design_bg_stops'] ?? array() );
		$value['badgefable_design_bg_angle'] = $this->clampInt( $value['badgefable_design_bg_angle'] ?? $d['badgefable_design_bg_angle'], 0, 360, 90 );
		$value['badgefable_design_bg_type']  = ( 'radial' === strtolower( (string) ( $value['badgefable_design_bg_type'] ?? '' ) ) ) ? 'radial' : 'linear';
		unset( $value['badgefable_design_bg2'] );
		$value['badgefable_design_text_color']   = $this->hexOrEmpty( $value['badgefable_design_text_color'] ?? '' );
		$value['badgefable_design_border_color'] = $this->hexOrEmpty( $value['badgefable_design_border_color'] ?? '' );
		$value['badgefable_design_shadow_color'] = $this->hexOrEmpty( $value['badgefable_design_shadow_color'] ?? '' );

		return $value;
	}

	/**
	 * Register the Free global design sections on the settings screen.
	 *
	 * @return void
	 */
	public function registerAdminFields() {
		$sections = array(
			'badgefable_badge_texts'       => array(
				'title' => __( 'Badge texts', 'badgefable' ),
				'desc'  => __( 'Default text shown on each badge type. Leave a field empty to use the translated default, which follows the site language.', 'badgefable' ),
			),
			'badgefable_design_typography' => array(
				'title' => __( 'Typography', 'badgefable' ),
				'desc'  => __( 'Desktop badge text size, weight and alignment.', 'badgefable' ),
			),
			'badgefable_design_spacing'    => array(
				'title' => __( 'Spacing', 'badgefable' ),
				'desc'  => __( 'Inner padding of the badge.', 'badgefable' ),
			),
			'badgefable_design_colors'     => array(
				'title' => __( 'Colors', 'badgefable' ),
				'desc'  => __( 'Default colors applied to every badge type. A global background color applies to all badges; Pro lets you style each type separately.', 'badgefable' ),
			),
			'badgefable_design_appearance' => array(
				'title' => __( 'Appearance', 'badgefable' ),
				'desc'  => __( 'Default border and corner radius applied to every badge type.', 'badgefable' ),
			),
			'badgefable_design_shadow'     => array(
				'title'    => __( 'Shadow', 'badgefable' ),
				'desc'     => __( 'Drop shadow applied to every badge (and to the badge image / shape, following its outline). Pick a shadow color to enable it; the offset, blur and opacity fields then refine it.', 'badgefable' ),
				'callback' => array( $this, 'renderShadowSection' ),
			),
			'badgefable_design_icon'       => array(
				'title'    => __( 'Badge icon', 'badgefable' ),
				'desc'     => __( 'Small inline icon shown before the badge text. Use a built-in icon or upload your own image (the custom image replaces the built-in icon).', 'badgefable' ),
				'callback' => array( $this, 'renderIconSection' ),
			),
			'badgefable_design_position'   => array(
				'title' => __( 'Position', 'badgefable' ),
				'desc'  => __( 'Where badges sit on product images. Fine-tune small screens in the Mobile section.', 'badgefable' ),
			),
			'badgefable_design_mobile'     => array(
				'title'    => __( 'Mobile', 'badgefable' ),
				'desc'     => __( 'On screens up to 768px wide, every badge dimension is scaled automatically from the mobile size below, so there is nothing to repeat. Only use the advanced overrides if the automatic scaling is not what you want.', 'badgefable' ),
				'callback' => array( $this, 'renderMobileSection' ),
			),
		);

		foreach ( $sections as $section_id => $section ) {
			$callback = isset( $section['callback'] ) ? $section['callback'] : null;
			$desc     = isset( $section['desc'] ) ? $section['desc'] : '';

			add_settings_section(
				$section_id,
				$section['title'],
				$callback ? $callback : static function () use ( $desc ) {
					echo '<p class="badgefable-section-desc">' . esc_html( $desc ) . '</p>';
				},
				'badgefable'
			);
		}

		$fields = array(
			'badgefable_design_font_size'    => array( __( 'Font size (px)', 'badgefable' ), 'number', array( 8, 32 ), 'badgefable_design_typography' ),
			'badgefable_design_font_weight'  => array( __( 'Font weight', 'badgefable' ), 'weight', array(), 'badgefable_design_typography' ),
			'badgefable_design_text_align'   => array( __( 'Text alignment', 'badgefable' ), 'align', array(), 'badgefable_design_typography' ),
			'badgefable_design_text_x'       => array( __( 'Text horizontal offset (px)', 'badgefable' ), 'number', array( -100, 100 ), 'badgefable_design_typography' ),
			'badgefable_design_text_y'       => array( __( 'Text vertical offset (px)', 'badgefable' ), 'number', array( -100, 100 ), 'badgefable_design_typography' ),
			'badgefable_design_padding_y'    => array( __( 'Padding top/bottom (px)', 'badgefable' ), 'number', array( 0, 30 ), 'badgefable_design_spacing' ),
			'badgefable_design_padding_x'    => array( __( 'Padding left/right (px)', 'badgefable' ), 'number', array( 0, 40 ), 'badgefable_design_spacing' ),
			'badgefable_design_bg'           => array( __( 'Badge background', 'badgefable' ), 'background_control', array(), 'badgefable_design_colors' ),
			'badgefable_design_text_color'   => array( __( 'Badge text color', 'badgefable' ), 'color', array(), 'badgefable_design_colors' ),
			'badgefable_design_border_width' => array( __( 'Badge border width (px)', 'badgefable' ), 'number', array( 0, 10 ), 'badgefable_design_appearance' ),
			'badgefable_design_border_color' => array( __( 'Badge border color', 'badgefable' ), 'color', array(), 'badgefable_design_appearance' ),
			'badgefable_design_radius'       => array( __( 'Badge corner radius (px)', 'badgefable' ), 'number', array( 0, 30 ), 'badgefable_design_appearance' ),
			'badgefable_design_position'     => array( __( 'Position', 'badgefable' ), 'position', array(), 'badgefable_design_position' ),
			'badgefable_design_offset_x'     => array( __( 'Horizontal offset (px)', 'badgefable' ), 'number', array( 0, 100 ), 'badgefable_design_position' ),
			'badgefable_design_offset_y'     => array( __( 'Vertical offset (px)', 'badgefable' ), 'number', array( 0, 100 ), 'badgefable_design_position' ),
			'badgefable_label_sale'          => array( __( 'Sale badge text', 'badgefable' ), 'text', array(), 'badgefable_badge_texts' ),
			'badgefable_label_new'           => array( __( 'New badge text', 'badgefable' ), 'text', array(), 'badgefable_badge_texts' ),
			'badgefable_label_featured'      => array( __( 'Featured badge text', 'badgefable' ), 'text', array(), 'badgefable_badge_texts' ),
			'badgefable_label_bestseller'    => array( __( 'Best Seller badge text', 'badgefable' ), 'text', array(), 'badgefable_badge_texts' ),
		);

		foreach ( $fields as $key => $field ) {
			$args = array(
				'key'       => $key,
				'type'      => $field[1],
				'range'     => $field[2],
				'label_for' => $key,
			);

			// The background control spans the full two-column grid, like the Shadow panel.
			if ( 'background_control' === $field[1] ) {
				$args['class'] = 'badgefable-row--full';
			}

			add_settings_field(
				$key,
				$field[0],
				array( $this, 'renderField' ),
				'badgefable',
				$field[3],
				$args
			);
		}
	}

	/**
	 * Render the "Badge icon" section (built-in icon next to a custom upload).
	 *
	 * @return void
	 */
	public function renderIconSection() {
		$s = $this->getSettings();

		echo '<p class="badgefable-section-desc">' . esc_html__( 'Custom icon format: PNG or WebP with transparency, square, 128 x 128 px, optimized under 20 KB. SVG is reserved for the built-in icons.', 'badgefable' ) . '</p>';

		echo '<div class="badgefable-field-pair">';

		echo '<div class="badgefable-field-pair__item">';
		echo '<label for="badgefable_design_icon">' . esc_html__( 'Built-in icon', 'badgefable' ) . '</label>';
		echo '<div class="badgefable-icon-select-wrap wp-exclude-emoji">';
		echo '<select id="badgefable_design_icon" name="badgefable[badgefable_design_icon]" class="badgefable-icon-select">';
		$glyphs = $this->iconGlyphs();
		foreach ( $this->icons() as $value => $label ) {
			$glyph = isset( $glyphs[ $value ] ) ? $glyphs[ $value ] : '';
			echo '<option value="' . esc_attr( (string) $value ) . '" data-glyph="' . esc_attr( $glyph ) . '"' . selected( (string) $s['badgefable_design_icon'], (string) $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		$this->iconThumb( $s['badgefable_design_icon'] );
		echo '</div>';
		echo '</div>';

		echo '<div class="badgefable-field-pair__item">';
		echo '<span class="badgefable-field-pair__label">' . esc_html__( 'Custom icon image', 'badgefable' ) . '</span>';
		$this->mediaControl( 'badgefable_design_icon_image_id', $s['badgefable_design_icon_image_id'] );
		echo '<p class="description">' . esc_html__( 'Replaces the built-in icon when set.', 'badgefable' ) . '</p>';
		echo '</div>';

		echo '</div>';

		echo '<div class="badgefable-field-pair badgefable-field-pair--compact">';

		echo '<div class="badgefable-field-pair__item">';
		echo '<label for="badgefable_design_icon_size">' . esc_html__( 'Icon size (px)', 'badgefable' ) . '</label>';
		printf(
			'<input type="number" id="badgefable_design_icon_size" name="badgefable[badgefable_design_icon_size]" value="%1$s" min="8" max="40" step="1" />',
			esc_attr( (string) $s['badgefable_design_icon_size'] )
		);
		echo '</div>';

		echo '<div class="badgefable-field-pair__item badgefable-field-pair__item--check">';
		echo '<label><input type="checkbox" id="badgefable_design_icon_only" name="badgefable[badgefable_design_icon_only]" value="1"' . checked( ! empty( $s['badgefable_design_icon_only'] ), true, false ) . ' /> ' . esc_html__( 'Icon only (hide text)', 'badgefable' ) . '</label>';
		echo '</div>';

		echo '</div>';
	}

	/**
	 * Render the Mobile section: a "Proportional to desktop" toggle and the
	 * global size ratio that scales the whole badge on phones. Individual badge
	 * types / custom texts can override the ratio in their own group.
	 *
	 * @return void
	 */
	public function renderMobileSection() {
		$s            = $this->getSettings();
		$proportional = ! empty( $s['badgefable_design_mobile_proportional'] );
		$scale        = $this->clampInt( $s['badgefable_design_mobile_scale'], 10, 200, 70 );

		echo '<p class="badgefable-section-desc">' . esc_html__( 'On phones the badge is a proportional copy of the desktop design, so it is exactly the same but smaller. Set the ratio below; a specific badge type or custom text can override it in its own group.', 'badgefable' ) . '</p>';

		echo '<div class="badgefable-mobile" data-badgefable-mobile>';

		echo '<p class="badgefable-mobile-mode"><label><input type="checkbox" data-badgefable-mobile-proportional name="badgefable[badgefable_design_mobile_proportional]" value="1"' . checked( $proportional, true, false ) . ' /> <strong>' . esc_html__( 'Proportional to desktop', 'badgefable' ) . '</strong></label> <span class="description">' . esc_html__( 'Scale every dimension automatically from the desktop design. Uncheck to keep the desktop size on phones.', 'badgefable' ) . '</span></p>';

		echo '<div class="badgefable-mobile-scale' . ( $proportional ? '' : ' is-disabled' ) . '" data-badgefable-mobile-ratio>';
		echo '<label for="badgefable_design_mobile_scale">' . esc_html__( 'Size ratio (%)', 'badgefable' ) . '</label>';
		$this->renderSlider( 'badgefable_design_mobile_scale', 'badgefable[badgefable_design_mobile_scale]', $scale, array( 10, 200 ), array( 'default' => 70 ) );
		echo '<p class="description">' . esc_html__( 'Percentage of the desktop size applied on screens up to 768px (100% = same size).', 'badgefable' ) . '</p>';
		echo '</div>';

		echo '</div>';
	}

	/**
	 * Render the Shadow section as one compact panel.
	 *
	 * Groups the shadow color and the five draggable values in a single card
	 * (small internal grid) instead of six full-height rows, to save vertical
	 * space.
	 *
	 * @return void
	 */
	public function renderShadowSection() {
		$s = $this->getSettings();

		echo '<p class="badgefable-section-desc">' . esc_html__( 'Drop shadow applied to every badge (and to the badge image / shape, following its outline). Pick a shadow color to enable it; the offset, blur and opacity fields then refine it.', 'badgefable' ) . '</p>';

		$fields = array(
			'x'       => array( 'badgefable_design_shadow_x', __( 'Shadow offset X (px)', 'badgefable' ), array( -100, 100 ) ),
			'y'       => array( 'badgefable_design_shadow_y', __( 'Shadow offset Y (px)', 'badgefable' ), array( -100, 100 ) ),
			'blur'    => array( 'badgefable_design_shadow_blur', __( 'Shadow blur (px)', 'badgefable' ), array( 0, 200 ) ),
			'spread'  => array( 'badgefable_design_shadow_spread', __( 'Shadow spread (px)', 'badgefable' ), array( -100, 100 ) ),
			'opacity' => array( 'badgefable_design_shadow_opacity', __( 'Shadow opacity (%)', 'badgefable' ), array( 0, 100 ) ),
		);

		echo '<div class="badgefable-shadow-panel">';

		echo '<div class="badgefable-shadow-panel__controls">';

		echo '<div class="badgefable-shadow-panel__field badgefable-shadow-panel__field--color">';
		echo '<label for="badgefable_design_shadow_color">' . esc_html__( 'Shadow color', 'badgefable' ) . '</label>';
		printf(
			'<input type="text" class="badgefable-color-field" id="%1$s" name="%2$s" value="%3$s" />',
			'badgefable_design_shadow_color',
			'badgefable[badgefable_design_shadow_color]',
			esc_attr( (string) $s['badgefable_design_shadow_color'] )
		);
		echo '</div>';

		echo '<div class="badgefable-shadow-panel__grid">';
		foreach ( $fields as $prop => $field ) {
			$key = $field[0];
			echo '<div class="badgefable-shadow-panel__field" data-badgefable-shadow-prop="' . esc_attr( $prop ) . '">';
			echo '<label for="' . esc_attr( $key ) . '">' . esc_html( $field[1] ) . '</label>';
			$this->renderSlider( $key, 'badgefable[' . $key . ']', isset( $s[ $key ] ) ? $s[ $key ] : '', $field[2] );
			echo '</div>';
		}
		echo '</div>';

		echo '</div>';

		echo '</div>';
	}

	/**
	 * Render a media (attachment) control with a non-cropped preview.
	 *
	 * @param string $key   Settings key (without the badgefable[...] wrapper).
	 * @param mixed  $value Attachment ID.
	 * @param array  $args  Optional: preview_size (default "medium").
	 * @return void
	 */
	protected function mediaControl( $key, $value, $args = array() ) {
		$value        = (int) $value;
		$name         = 'badgefable[' . $key . ']';
		$preview_size = isset( $args['preview_size'] ) ? $args['preview_size'] : 'medium';
		$preview      = ( $value > 0 && function_exists( 'wp_get_attachment_image' ) )
			? wp_get_attachment_image( $value, $preview_size, false, array( 'class' => 'badgefable-media-preview-img' ) )
			: '';

		echo '<div class="badgefable-media-field">';
		echo '<input type="hidden" id="' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" class="badgefable-media-id" />';
		echo '<button type="button" class="button badgefable-media-upload"' . ( $value > 0 ? ' hidden' : '' ) . '>' . esc_html__( 'Select image', 'badgefable' ) . '</button> ';
		echo '<button type="button" class="button badgefable-media-remove"' . ( $value > 0 ? '' : ' hidden' ) . '>' . esc_html__( 'Remove', 'badgefable' ) . '</button>';
		echo '<div class="badgefable-media-preview">' . wp_kses_post( $preview ) . '</div>';
		echo '</div>';
	}

	/**
	 * Render one global design field.
	 *
	 * @param array $args Field args.
	 * @return void
	 */
	public function renderField( $args ) {
		$s     = $this->getSettings();
		$key   = $args['key'];
		$type  = $args['type'];
		$range = $args['range'];
		$value = $s[ $key ] ?? '';
		$name  = 'badgefable[' . $key . ']';

		if ( 'background_control' === $type ) {
			$this->renderBackgroundControl(
				array(
					'mode'  => 'badgefable_design_bg_mode',
					'bg'    => 'badgefable_design_bg',
					'stops' => 'badgefable_design_bg_stops',
					'angle' => 'badgefable_design_bg_angle',
					'type'  => 'badgefable_design_bg_type',
				),
				$s,
				false
			);
			return;
		}

		if ( 'number' === $type ) {
			printf(
				'<input type="number" id="%1$s" name="%2$s" value="%3$s" min="%4$d" max="%5$d" step="1" />',
				esc_attr( $key ),
				esc_attr( $name ),
				esc_attr( (string) $value ),
				(int) ( $range[0] ?? 0 ),
				(int) ( $range[1] ?? 100 )
			);

			if ( 'badgefable_design_text_x' === $key ) {
				echo '<p class="description">' . esc_html__( 'The text is centered by default (0). Negative moves it left, positive moves it right.', 'badgefable' ) . '</p>';
			}

			if ( 'badgefable_design_text_y' === $key ) {
				echo '<p class="description">' . esc_html__( 'The text is centered by default (0). Negative moves it up, positive moves it down.', 'badgefable' ) . '</p>';
			}
			return;
		}

		if ( 'slider' === $type ) {
			$this->renderSlider( $key, $name, $value, $range );
			return;
		}

		if ( 'color' === $type ) {
			printf(
				'<input type="text" class="badgefable-color-field" id="%1$s" name="%2$s" value="%3$s" />',
				esc_attr( $key ),
				esc_attr( $name ),
				esc_attr( (string) $value )
			);

			if ( 'badgefable_design_shadow_color' === $key ) {
				echo '<p class="description">' . esc_html__( 'Leave empty for no shadow (the built-in default shadow is kept). Pick a color to enable the shadow above.', 'badgefable' ) . '</p>';
			}

			if ( 'badgefable_design_border_color' === $key ) {
				echo '<p class="description">' . esc_html__( 'Border drawn around the badge box, not around the text or the image.', 'badgefable' ) . '</p>';
			}
			return;
		}

		if ( 'checkbox' === $type ) {
			printf(
				'<input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s />',
				esc_attr( $key ),
				esc_attr( $name ),
				checked( ! empty( $value ), true, false )
			);
			return;
		}

		if ( 'media' === $type ) {
			$this->mediaControl( $key, $value );
			return;
		}

		if ( 'text' === $type ) {
			$placeholder = isset( $args['placeholder'] ) ? (string) $args['placeholder'] : '';

			// Default badge texts: hint with the translated default value.
			if ( '' === $placeholder && 0 === strpos( $key, 'badgefable_label_' ) ) {
				$label_defaults = ( new BadgeManager() )->getDefaultLabels();
				$label_type     = substr( $key, strlen( 'badgefable_label_' ) );
				$placeholder    = isset( $label_defaults[ $label_type ] ) ? $label_defaults[ $label_type ] : '';
			}

			printf(
				'<input type="text" id="%1$s" name="%2$s" value="%3$s" maxlength="%5$d" class="regular-text" placeholder="%4$s" />',
				esc_attr( $key ),
				esc_attr( $name ),
				esc_attr( (string) $value ),
				esc_attr( $placeholder ),
				(int) BadgeManager::MAX_TEXT_LENGTH
			);
			return;
		}

		$choices = array();
		if ( 'icon' === $type ) {
			$choices = $this->icons();
		} elseif ( 'weight' === $type ) {
			$choices = array(
				400 => 'Normal',
				600 => 'Semi-bold',
				700 => 'Bold',
			);
		} elseif ( 'align' === $type ) {
			$choices = array(
				'left'   => __( 'Left', 'badgefable' ),
				'center' => __( 'Center', 'badgefable' ),
				'right'  => __( 'Right', 'badgefable' ),
			);
		} elseif ( 'position' === $type ) {
			$choices = array(
				'top-left'     => __( 'Top left', 'badgefable' ),
				'top-right'    => __( 'Top right', 'badgefable' ),
				'bottom-left'  => __( 'Bottom left', 'badgefable' ),
				'bottom-right' => __( 'Bottom right', 'badgefable' ),
			);
		}

		echo '<select id="' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '">';
		foreach ( $choices as $choice_value => $choice_label ) {
			echo '<option value="' . esc_attr( (string) $choice_value ) . '"' . selected( (string) $value, (string) $choice_value, false ) . '>' . esc_html( $choice_label ) . '</option>';
		}
		echo '</select>';

		if ( 'align' === $type ) {
			echo '<p class="description">' . esc_html__( 'Only visible when the badge text wraps onto several lines or has a constrained width; a single-line badge shrinks to fit its text.', 'badgefable' ) . '</p>';
		}
	}

	/**
	 * Render a draggable slider (Elementor-like) with a numeric readout.
	 *
	 * The `<input type="range">` is the real, named field (works without JS).
	 * The `<input type="number">` is a synced readout (no name, so it never
	 * double-submits). In override mode, an "Inherit" checkbox is added: when
	 * checked the server drops the override (empty = inherit), so a range alone
	 * can still represent the "no value" state.
	 *
	 * @param string $key   Settings key (id).
	 * @param string $name  Field name (badgefable[key]).
	 * @param mixed  $value Stored value.
	 * @param array  $range [ min, max ].
	 * @param array  $args  Optional: inherit (bool), default (int).
	 * @return void
	 */
	protected function renderSlider( $key, $name, $value, $range, $args = array() ) {
		$min     = (int) ( $range[0] ?? 0 );
		$max     = (int) ( $range[1] ?? 100 );
		$over    = ! empty( $args['inherit'] );
		$default = isset( $args['default'] ) ? (int) $args['default'] : 0;
		$has     = ( '' !== (string) $value && is_numeric( $value ) );
		$current = $has ? (int) $value : $default;
		$current = max( $min, min( $max, $current ) );

		$classes = 'badgefable-slider';
		if ( $over ) {
			$classes .= ' badgefable-slider--override' . ( $has ? '' : ' is-inherited' );
		}

		echo '<div class="' . esc_attr( $classes ) . '" data-badgefable-slider>';

		if ( $over ) {
			printf(
				'<label class="badgefable-slider__inherit"><input type="checkbox" class="badgefable-slider__inherit-box" name="%1$s" value="1"%2$s /> %3$s</label>',
				esc_attr( 'badgefable[' . $key . '__inherit]' ),
				checked( ! $has, true, false ),
				esc_html__( 'Inherit', 'badgefable' )
			);
		}

		printf(
			'<input type="range" class="badgefable-slider__range" id="%1$s" name="%2$s" min="%3$d" max="%4$d" step="1" value="%5$d" />',
			esc_attr( $key ),
			esc_attr( $name ),
			(int) $min,
			(int) $max,
			(int) $current
		);

		printf(
			'<input type="number" class="badgefable-slider__number" min="%1$d" max="%2$d" step="1" value="%3$d" aria-label="%4$s" />',
			(int) $min,
			(int) $max,
			(int) $current,
			esc_attr__( 'Value', 'badgefable' )
		);

		echo '</div>';
	}

	/**
	 * Clamp an integer to a range.
	 *
	 * @param mixed $value    Raw value.
	 * @param int   $min      Minimum.
	 * @param int   $max      Maximum.
	 * @param int   $fallback Fallback when not numeric.
	 * @return int
	 */
	protected function clampInt( $value, $min, $max, $fallback ) {
		if ( ! is_numeric( $value ) ) {
			return (int) $fallback;
		}

		return max( $min, min( $max, (int) $value ) );
	}

	/**
	 * Clamp an integer, returning null when empty (inherit).
	 *
	 * @param mixed $value Raw value.
	 * @param int   $min   Minimum.
	 * @param int   $max   Maximum.
	 * @return int|null
	 */
	protected function nullableInt( $value, $min, $max ) {
		if ( ! is_numeric( $value ) ) {
			return null;
		}

		return max( $min, min( $max, (int) $value ) );
	}

	/**
	 * Clamp an integer for storage, returning an empty string when empty.
	 *
	 * @param mixed $value Raw value.
	 * @param int   $min   Minimum.
	 * @param int   $max   Maximum.
	 * @return int|string
	 */
	protected function nullableIntOrEmpty( $value, $min, $max ) {
		if ( '' === (string) $value ) {
			return '';
		}

		$int = $this->nullableInt( $value, $min, $max );

		return null === $int ? '' : $int;
	}

	/**
	 * Return a valid hex color or an empty string.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	protected function hexOrEmpty( $value ) {
		$hex = function_exists( 'sanitize_hex_color' ) ? sanitize_hex_color( (string) $value ) : '';

		return is_string( $hex ) ? $hex : '';
	}

	/**
	 * Sanitize a list of gradient color stops (valid hex only, max 8).
	 *
	 * @param mixed $raw Raw value (array or single color).
	 * @return string[]
	 */
	protected function sanitizeStops( $raw ) {
		if ( ! is_array( $raw ) ) {
			$raw = ( '' === (string) $raw ) ? array() : array( $raw );
		}

		$stops = array();

		foreach ( $raw as $color ) {
			$color = $this->hexOrEmpty( $color );

			if ( '' !== $color ) {
				$stops[] = $color;
			}

			if ( count( $stops ) >= 4 ) {
				break;
			}
		}

		return array_values( $stops );
	}

	/**
	 * Resolve the badge background for a mode.
	 *
	 * Returns `['color' => base, 'image' => gradient|'']`. In Solid mode this
	 * is the solid color. In Gradient mode the gradient is `[bg, ...stops]`
	 * (the "Start color" followed by the additional colors); fewer than two
	 * colors fall back to a solid color. The gradient is a background image so
	 * it also fills the masked SVG shapes (see DesignController), the first
	 * color remaining as the fallback.
	 *
	 * @param string $mode  solid|gradient.
	 * @param mixed  $bg    Start / solid color.
	 * @param mixed  $stops Additional gradient colors.
	 * @param mixed  $angle Angle in degrees (linear only).
	 * @param mixed  $type  Gradient type: linear|radial.
	 * @return array{color:string,image:string}
	 */
	protected function resolveBackground( $mode, $bg, $stops, $angle, $type = 'linear' ) {
		$bg    = $this->hexOrEmpty( $bg );
		$stops = $this->sanitizeStops( $stops );

		if ( 'gradient' !== $mode ) {
			return array(
				'color' => $bg,
				'image' => '',
			);
		}

		$colors = $stops;
		if ( '' !== $bg ) {
			array_unshift( $colors, $bg );
		}

		if ( count( $colors ) >= 2 ) {
			if ( 'radial' === strtolower( (string) $type ) ) {
				$image = 'radial-gradient(circle,' . implode( ',', $colors ) . ')';
			} else {
				$angle = $this->clampInt( $angle, 0, 360, 90 );
				$image = 'linear-gradient(' . $angle . 'deg,' . implode( ',', $colors ) . ')';
			}

			return array(
				'color' => $colors[0],
				'image' => $image,
			);
		}

		if ( count( $colors ) === 1 ) {
			return array(
				'color' => $colors[0],
				'image' => '',
			);
		}

		return array(
			'color' => $bg,
			'image' => '',
		);
	}

	/**
	 * Render the full badge-background control (one compact container).
	 *
	 * Segmented Solid / Gradient (plus Inherit for overrides), a shared color
	 * field (Solid color or Gradient start color), a repeatable "additional
	 * colors" list (gradient only) and a compact angle field. Order is the DOM
	 * order, so drag-and-drop reordering is enough.
	 *
	 * @param array $keys    {mode, bg, stops, angle, type} settings keys.
	 * @param array $s       Settings.
	 * @param bool  $inherit Whether to offer an "Inherit" option (overrides).
	 * @return void
	 */
	public function renderBackgroundControl( array $keys, array $s, $inherit = false ) {
		$mode_key  = $keys['mode'];
		$bg_key    = $keys['bg'];
		$stops_key = $keys['stops'];
		$angle_key = $keys['angle'];
		$type_key  = isset( $keys['type'] ) ? (string) $keys['type'] : '';

		$mode = isset( $s[ $mode_key ] ) ? (string) $s[ $mode_key ] : ( $inherit ? '' : 'solid' );

		if ( $inherit ) {
			if ( ! in_array( $mode, array( '', 'solid', 'gradient' ), true ) ) {
				$mode = '';
			}
		} else {
			$mode = ( 'gradient' === $mode ) ? 'gradient' : 'solid';
		}

		$bg    = isset( $s[ $bg_key ] ) ? (string) $s[ $bg_key ] : '';
		$stops = isset( $s[ $stops_key ] ) && is_array( $s[ $stops_key ] ) ? array_values( $s[ $stops_key ] ) : array();
		$stops = array_slice( $stops, 0, 4 );
		if ( empty( $stops ) ) {
			$stops = array( '' );
		}

		$angle = isset( $s[ $angle_key ] ) && '' !== (string) $s[ $angle_key ] ? (int) $s[ $angle_key ] : ( $inherit ? '' : 90 );

		$bg_type = ( '' !== $type_key && isset( $s[ $type_key ] ) && 'radial' === strtolower( (string) $s[ $type_key ] ) ) ? 'radial' : 'linear';

		$bg_id     = 'bf-' . substr( md5( $bg_key ), 0, 10 );
		$angle_id  = 'bf-' . substr( md5( $angle_key ), 0, 10 );
		$type_name = 'badgefable[' . $type_key . ']';

		$mode_name  = 'badgefable[' . $mode_key . ']';
		$bg_name    = 'badgefable[' . $bg_key . ']';
		$stops_name = 'badgefable[' . $stops_key . ']';
		$angle_name = 'badgefable[' . $angle_key . ']';

		$is_gradient = ( 'gradient' === $mode );

		$options = array();
		if ( $inherit ) {
			$options[''] = __( 'Inherit', 'badgefable' );
		}
		$options['solid']    = __( 'Solid', 'badgefable' );
		$options['gradient'] = __( 'Gradient', 'badgefable' );

		$label_solid    = __( 'Badge background color', 'badgefable' );
		$label_gradient = __( 'Start color', 'badgefable' );

		echo '<div class="badgefable-bgfield" data-badgefable-bgfield>';

		echo '<div class="badgefable-bgfield__modes" role="radiogroup">';
		foreach ( $options as $value => $label ) {
			echo '<label class="badgefable-seg">';
			echo '<input type="radio" class="screen-reader-text" name="' . esc_attr( $mode_name ) . '" value="' . esc_attr( $value ) . '"' . checked( (string) $mode, (string) $value, false ) . ' data-badgefable-bg-mode />';
			echo '<span class="badgefable-seg__label">' . esc_html( $label ) . '</span>';
			echo '</label>';
		}
		echo '</div>';

		echo '<div class="badgefable-bgfield__body" data-badgefable-bg-body>';
		echo '<div class="badgefable-bgfield__row">';
		echo '<label class="badgefable-bgfield__label" for="' . esc_attr( $bg_id ) . '" data-badgefable-bg-start-label data-label-solid="' . esc_attr( $label_solid ) . '" data-label-gradient="' . esc_attr( $label_gradient ) . '">' . esc_html( $is_gradient ? $label_gradient : $label_solid ) . '</label>';
		echo '<input type="text" class="badgefable-color-field badgefable-bgfield__color" id="' . esc_attr( $bg_id ) . '" name="' . esc_attr( $bg_name ) . '" value="' . esc_attr( $bg ) . '" />';
		echo '</div>';

		echo '<div class="badgefable-bgfield__gradient" data-badgefable-bg-gradient' . ( $is_gradient ? '' : ' hidden' ) . '>';
		echo '<div class="badgefable-bgfield__row badgefable-bgfield__row--top">';
		echo '<span class="badgefable-bgfield__label">' . esc_html__( 'Additional colors', 'badgefable' ) . '</span>';
		echo '<div class="badgefable-stops" data-badgefable-stops data-max="4">';
		foreach ( $stops as $color ) {
			$this->renderStopRow( $stops_name, $color );
		}
		echo '<div class="badgefable-stops__add-row"><button type="button" class="badgefable-stops__add" data-badgefable-stop-add aria-label="' . esc_attr__( 'Add color', 'badgefable' ) . '"' . ( count( $stops ) >= 4 ? ' disabled aria-disabled="true"' : '' ) . '><span class="dashicons dashicons-plus" aria-hidden="true"></span></button></div>';
		echo '</div>';
		echo '</div>';

		if ( '' !== $type_key ) {
			echo '<div class="badgefable-bgfield__row">';
			echo '<span class="badgefable-bgfield__label">' . esc_html__( 'Gradient type', 'badgefable' ) . '</span>';
			echo '<div class="badgefable-bgfield__types" role="radiogroup">';
			$type_options = array(
				'linear' => __( 'Linear', 'badgefable' ),
				'radial' => __( 'Radial', 'badgefable' ),
			);
			foreach ( $type_options as $type_value => $type_label ) {
				echo '<label class="badgefable-seg">';
				echo '<input type="radio" class="screen-reader-text" name="' . esc_attr( $type_name ) . '" value="' . esc_attr( $type_value ) . '"' . checked( $bg_type, $type_value, false ) . ' data-badgefable-bg-type />';
				echo '<span class="badgefable-seg__label">' . esc_html( $type_label ) . '</span>';
				echo '</label>';
			}
			echo '</div>';
			echo '</div>';
		}

		echo '<div class="badgefable-bgfield__row" data-badgefable-bg-angle-row' . ( 'radial' === $bg_type ? ' hidden' : '' ) . '>';
		echo '<label class="badgefable-bgfield__label" for="' . esc_attr( $angle_id ) . '">' . esc_html__( 'Gradient angle (°)', 'badgefable' ) . '</label>';
		echo '<input type="number" class="badgefable-bgfield__angle" id="' . esc_attr( $angle_id ) . '" name="' . esc_attr( $angle_name ) . '" min="0" max="360" step="1" value="' . esc_attr( (string) $angle ) . '" />';
		echo '</div>';
		echo '</div>';

		echo '</div></div>';
	}

	/**
	 * Render one additional gradient color row (drag handle + color + remove).
	 *
	 * @param string $stops_name Field name (without []).
	 * @param mixed  $color      Stored color.
	 * @return void
	 */
	protected function renderStopRow( $stops_name, $color ) {
		echo '<div class="badgefable-stops__row" data-badgefable-stop>';
		echo '<span class="badgefable-stops__handle" data-badgefable-stop-handle draggable="true" aria-hidden="true"><span class="dashicons dashicons-menu"></span></span>';
		echo '<input type="text" class="badgefable-color-field" data-badgefable-stop-input name="' . esc_attr( $stops_name ) . '[]" value="' . esc_attr( (string) $color ) . '" />';
		echo '<button type="button" class="badgefable-stops__remove" data-badgefable-stop-remove aria-label="' . esc_attr__( 'Remove color', 'badgefable' ) . '"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>';
		echo '</div>';
	}

	/**
	 * Alpha (0–1) for a shadow opacity (0–100). Empty/non-numeric = default.
	 *
	 * @param mixed $opacity Opacity percentage.
	 * @return string
	 */
	protected function shadowAlpha( $opacity ) {
		if ( '' === (string) $opacity || ! is_numeric( $opacity ) ) {
			return '0.8';
		}

		$value = max( 0, min( 100, (int) $opacity ) );

		return rtrim( rtrim( number_format( $value / 100, 2, '.', '' ), '0' ), '.' );
	}

	/**
	 * Convert a hex color + alpha into an `rgba()` string.
	 *
	 * @param string $hex   Hex color (#rgb or #rrggbb).
	 * @param string $alpha Alpha (0–1) as a string.
	 * @return string
	 */
	protected function hexToRgba( $hex, $alpha ) {
		$hex = ltrim( (string) $hex, '#' );

		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}

		if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
			return 'rgba(0,0,0,' . $alpha . ')';
		}

		$r = hexdec( substr( $hex, 0, 2 ) );
		$g = hexdec( substr( $hex, 2, 2 ) );
		$b = hexdec( substr( $hex, 4, 2 ) );

		return 'rgba(' . (int) $r . ',' . (int) $g . ',' . (int) $b . ',' . $alpha . ')';
	}

	/**
	 * Custom-property declarations for the badge shadow.
	 *
	 * Returns an empty array when no shadow color is set ("inherit"). When a
	 * color is set, emits `--badge-shadow` (box-shadow, used by the rectangular
	 * badge) and `--badge-filter` (drop-shadow, used by badge images and SVG
	 * shapes so the shadow follows the outline). Missing numeric parts fall back
	 * to a soft default so setting only a colour still produces a shadow.
	 *
	 * @param mixed $x       Horizontal offset (px).
	 * @param mixed $y       Vertical offset (px).
	 * @param mixed $blur    Blur radius (px).
	 * @param mixed $spread  Spread radius (px).
	 * @param mixed $color   Hex color (required to activate the shadow).
	 * @param mixed $opacity Opacity percentage (0–100).
	 * @return string[]
	 */
	protected function shadowDeclarations( $x, $y, $blur, $spread, $color, $opacity ) {
		$color = $this->hexOrEmpty( $color );

		if ( '' === $color ) {
			return array();
		}

		$x      = $this->nullableInt( $x, -100, 100 );
		$y      = $this->nullableInt( $y, -100, 100 );
		$blur   = $this->nullableInt( $blur, 0, 200 );
		$spread = $this->nullableInt( $spread, -100, 100 );

		$x      = ( null === $x ) ? 0 : $x;
		$y      = ( null === $y ) ? 2 : $y;
		$blur   = ( null === $blur ) ? 1 : $blur;
		$spread = ( null === $spread ) ? 0 : $spread;

		$rgba = $this->hexToRgba( $color, $this->shadowAlpha( $opacity ) );

		// Scale every length so the shadow follows the badge on mobile too.
		$sx = 'calc(' . $x . 'px * var(--badge-scale,1))';
		$sy = 'calc(' . $y . 'px * var(--badge-scale,1))';
		$sb = 'calc(' . $blur . 'px * var(--badge-scale,1))';
		$ss = 'calc(' . $spread . 'px * var(--badge-scale,1))';

		return array(
			'--badge-shadow:' . $sx . ' ' . $sy . ' ' . $sb . ' ' . $ss . ' ' . $rgba,
			'--badge-filter:drop-shadow(' . $sx . ' ' . $sy . ' ' . $sb . ' ' . $rgba . ')',
		);
	}
}
