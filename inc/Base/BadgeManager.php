<?php

/**
 * Badge definitions, product assignment and admin metabox.
 *
 * Free edition: one manual badge per product. Sale depends on the
 * WooCommerce promotion state; New/Featured/Best Seller are manual.
 *
 * @package BadgeFable
 */
namespace Inc\Base;

defined( 'ABSPATH' ) || exit;
/**
 * Badge types, per-product assignment and the admin metabox.
 */
class BadgeManager extends BaseController {
    const META_ENABLED = '_badgefable_badge_enabled';

    const META_TYPE = '_badgefable_badge_type';

    const META_TEXT = '_badgefable_badge_text';

    const NONCE_ACTION = 'badgefable_save_badge';

    const NONCE_NAME = 'badgefable_badge_nonce';

    const MAX_TEXT_LENGTH = 40;

    /**
     * Rule engine shared by every badge lookup in the request.
     *
     * @var RuleEngine|null
     */
    protected $rule_engine;

    /**
     * Cache of the translated default labels for this request (shared by
     * every instance so the locale is resolved at most once).
     *
     * @var array|null
     */
    protected static $default_labels;

    /**
     * Register the metabox and save hooks.
     *
     * @return void
     */
    public function register() {
        add_action( 'add_meta_boxes', array($this, 'addMetabox') );
        add_action(
            'save_post_product',
            array($this, 'saveBadge'),
            10,
            2
        );
        add_action( 'admin_enqueue_scripts', array($this, 'enqueueMetaboxAssets') );
    }

    /**
     * Available badge types. The `label` is the text actually rendered on the
     * badge (stored override or translated default); `option` is the UI string.
     *
     * @return array
     */
    public function getTypes() {
        $labels = $this->getLabels();
        return array(
            'sale'       => array(
                'label'  => $labels['sale'],
                'option' => __( 'Sale (WooCommerce promotion)', 'badgefable' ),
            ),
            'new'        => array(
                'label'  => $labels['new'],
                'option' => __( 'New', 'badgefable' ),
            ),
            'featured'   => array(
                'label'  => $labels['featured'],
                'option' => __( 'Featured', 'badgefable' ),
            ),
            'bestseller' => array(
                'label'  => $labels['bestseller'],
                'option' => __( 'Best Seller', 'badgefable' ),
            ),
            'custom'     => array(
                'label'  => '',
                'option' => __( 'Custom text', 'badgefable' ),
            ),
        );
    }

    /**
     * Effective badge text per type: the merchant's override when set, else the
     * translated default. This is the single source of truth used by manual
     * badges, automatic rules and the admin preview.
     *
     * @return array
     */
    public function getLabels() {
        $defaults = $this->getDefaultLabels();
        $stored = $this->storedLabels();
        $labels = array();
        foreach ( $defaults as $type => $default ) {
            $labels[$type] = ( isset( $stored[$type] ) && '' !== $stored[$type] ? $stored[$type] : $default );
        }
        return $labels;
    }

    /**
     * Translatable default texts, resolved in the site locale (never the admin
     * user locale) so the settings preview matches the storefront.
     *
     * @return array
     */
    public function getDefaultLabels() {
        if ( is_array( self::$default_labels ) ) {
            return self::$default_labels;
        }
        $switched = false;
        if ( function_exists( 'get_user_locale' ) && function_exists( 'switch_to_locale' ) ) {
            $site_locale = ( function_exists( 'get_locale' ) ? get_locale() : '' );
            if ( '' !== $site_locale && get_user_locale() !== $site_locale ) {
                $switched = switch_to_locale( $site_locale );
            }
        }
        self::$default_labels = array(
            'sale'       => _x( 'SALE', 'badge default text', 'badgefable' ),
            'new'        => _x( 'NEW', 'badge default text', 'badgefable' ),
            'featured'   => _x( 'FEATURED', 'badge default text', 'badgefable' ),
            'bestseller' => _x( 'BEST SELLER', 'badge default text', 'badgefable' ),
            'custom'     => '',
        );
        if ( $switched ) {
            restore_previous_locale();
        }
        return self::$default_labels;
    }

    /**
     * Merchant overrides stored in the `badgefable` option (empty = default).
     *
     * @return array
     */
    protected function storedLabels() {
        $option = get_option( 'badgefable', array() );
        if ( !is_array( $option ) ) {
            return array();
        }
        $labels = array();
        foreach ( array(
            'sale',
            'new',
            'featured',
            'bestseller'
        ) as $type ) {
            $key = 'badgefable_label_' . $type;
            if ( isset( $option[$key] ) ) {
                $labels[$type] = trim( (string) $option[$key] );
            }
        }
        return $labels;
    }

    /**
     * Register the product metabox (only when WooCommerce is active).
     *
     * @return void
     */
    public function addMetabox() {
        if ( !CompatibilityController::isWoocommerceActive() ) {
            return;
        }
        add_meta_box(
            'badgefable-badge',
            __( 'BadgeFable badge', 'badgefable' ),
            array($this, 'renderMetabox'),
            'product',
            'side',
            'default'
        );
    }

    /**
     * Render the product metabox.
     *
     * @param \WP_Post $post Current product.
     * @return void
     */
    public function renderMetabox( $post ) {
        $post_id = ( $post instanceof \WP_Post ? (int) $post->ID : (int) $post );
        $enabled = '1' === get_post_meta( $post_id, self::META_ENABLED, true );
        $type = (string) get_post_meta( $post_id, self::META_TYPE, true );
        $text = (string) get_post_meta( $post_id, self::META_TEXT, true );
        $types = $this->getTypes();
        if ( !isset( $types[$type] ) ) {
            $type = 'new';
        }
        $labels = $this->getLabels();
        $label = ( 'custom' === $type ? $text : $labels[$type] );
        $meta_enabled = self::META_ENABLED;
        $meta_type = self::META_TYPE;
        $meta_text = self::META_TEXT;
        $nonce_action = self::NONCE_ACTION;
        $nonce_name = self::NONCE_NAME;
        $max_length = self::MAX_TEXT_LENGTH;
        $global_enabled = $this->activated( 'badgefable_badges_manager' );
        $settings_url = admin_url( 'admin.php?page=badgefable' );
        include $this->plugin_path . 'templates/badgefable-metabox.php';
    }

    /**
     * Persist the badge meta.
     *
     * @param int      $post_id Product ID.
     * @param \WP_Post $post    Product object.
     * @return void
     */
    public function saveBadge( $post_id, $post ) {
        if ( !isset( $_POST[self::NONCE_NAME] ) ) {
            return;
        }
        $nonce = sanitize_text_field( wp_unslash( $_POST[self::NONCE_NAME] ) );
        if ( !wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
            return;
        }
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( wp_is_post_revision( $post_id ) ) {
            return;
        }
        if ( !$post instanceof \WP_Post || 'product' !== $post->post_type ) {
            return;
        }
        if ( !current_user_can( 'edit_post', $post_id ) ) {
            return;
        }
        $enabled = ( isset( $_POST[self::META_ENABLED] ) ? '1' : '0' );
        update_post_meta( $post_id, self::META_ENABLED, $enabled );
        $type = ( isset( $_POST[self::META_TYPE] ) ? sanitize_key( wp_unslash( $_POST[self::META_TYPE] ) ) : '' );
        $types = $this->getTypes();
        if ( !isset( $types[$type] ) ) {
            $type = 'new';
        }
        update_post_meta( $post_id, self::META_TYPE, $type );
        $text = ( isset( $_POST[self::META_TEXT] ) ? sanitize_text_field( wp_unslash( $_POST[self::META_TEXT] ) ) : '' );
        $text = trim( $text );
        $text = ( function_exists( 'mb_substr' ) ? mb_substr( $text, 0, self::MAX_TEXT_LENGTH ) : substr( $text, 0, self::MAX_TEXT_LENGTH ) );
        update_post_meta( $post_id, self::META_TEXT, $text );
    }

    /**
     * Load metabox assets on product edit screens only.
     *
     * @param string $hook Current admin page hook.
     * @return void
     */
    public function enqueueMetaboxAssets( $hook ) {
        if ( !in_array( $hook, array('post.php', 'post-new.php'), true ) ) {
            return;
        }
        $screen = ( function_exists( 'get_current_screen' ) ? get_current_screen() : null );
        if ( !$screen || 'product' !== $screen->post_type ) {
            return;
        }
        $this->enqueueBadgeAssets();
        $admin_css = $this->plugin_path . 'assets/css/badgefable-admin.css';
        if ( file_exists( $admin_css ) ) {
            wp_enqueue_style(
                'badgefable-admin',
                $this->plugin_url . 'assets/css/badgefable-admin.css',
                array('badgefable-badges'),
                filemtime( $admin_css )
            );
        }
        $script = $this->plugin_path . 'assets/js/badgefable-metabox.js';
        if ( !file_exists( $script ) ) {
            return;
        }
        wp_enqueue_script(
            'badgefable-metabox',
            $this->plugin_url . 'assets/js/badgefable-metabox.js',
            array('jquery', 'wp-i18n'),
            filemtime( $script ),
            true
        );
        wp_set_script_translations( 'badgefable-metabox', 'badgefable', $this->plugin_path . 'languages/' );
        wp_localize_script( 'badgefable-metabox', 'badgefableMetaboxData', array(
            'labels' => $this->getLabels(),
        ) );
    }

    /**
     * Badges assigned to a product (manual badge wins over automatic rules).
     *
     * @param mixed            $product       WC_Product, product ID, or null for global product.
     * @param \WC_Product|null $stock_context Variation used for stock checks.
     * @return array
     */
    public function getBadges( $product = null, $stock_context = null ) {
        if ( !CompatibilityController::isWoocommerceActive() ) {
            return array();
        }
        $product = CompatibilityController::resolveProduct( $product );
        if ( !$product ) {
            return array();
        }
        $owner_id = CompatibilityController::getBadgeOwnerId( $product );
        if ( !$owner_id ) {
            return array();
        }
        // 1. Manual badge (Free): when valid it wins over every automatic rule.
        if ( '1' === get_post_meta( $owner_id, self::META_ENABLED, true ) ) {
            $type = (string) get_post_meta( $owner_id, self::META_TYPE, true );
            $labels = $this->getLabels();
            if ( isset( $labels[$type] ) && ('sale' !== $type || $product->is_on_sale()) ) {
                $text = ( 'custom' === $type ? trim( (string) get_post_meta( $owner_id, self::META_TEXT, true ) ) : $labels[$type] );
                if ( '' !== $text ) {
                    return array(array(
                        'type'    => $type,
                        'text'    => $text,
                        'enabled' => 1,
                        'source'  => 'manual',
                    ));
                }
            }
        }
        return array();
    }

    /**
     * Backward-compatible single-badge accessor.
     *
     * @param mixed $product WC_Product, product ID, or null for global product.
     * @return array|null
     */
    public function getBadge( $product = null ) {
        $badges = $this->getBadges( $product );
        return ( !empty( $badges ) ? $badges[0] : null );
    }

    /**
     * Ensure automatic rules always return displayable badge arrays.
     *
     * @param mixed $badges Rule engine output.
     * @return array
     */
    protected function normalizeAutomaticBadges( $badges ) {
        if ( !is_array( $badges ) ) {
            return array();
        }
        $labels = $this->getLabels();
        $clean = array();
        foreach ( $badges as $badge ) {
            if ( is_string( $badge ) ) {
                $type = sanitize_key( $badge );
                $text = ( isset( $labels[$type] ) ? $labels[$type] : strtoupper( $type ) );
                if ( '' === $type || '' === $text ) {
                    continue;
                }
                $clean[] = array(
                    'type'    => $type,
                    'text'    => $text,
                    'enabled' => 1,
                    'source'  => 'auto',
                );
                continue;
            }
            if ( !is_array( $badge ) || empty( $badge['type'] ) ) {
                continue;
            }
            $type = sanitize_key( (string) $badge['type'] );
            $text = ( isset( $badge['text'] ) ? trim( (string) $badge['text'] ) : '' );
            if ( '' === $type || '' === $text ) {
                continue;
            }
            $badge['type'] = $type;
            $badge['text'] = $text;
            $badge['enabled'] = 1;
            $badge['source'] = 'auto';
            $clean[] = $badge;
        }
        return $clean;
    }

}
