<?php

/**
 * BadgeFable licensing (Freemius).
 *
 * Free + Pro, quotas enforced by Freemius, never in code.
 * Provides billing vs. feature gates and uninstall cleanup.
 *
 * @package BadgeFable
 */
defined( 'ABSPATH' ) || exit;
/**
 * Pro demo URL (single source of truth, Free + Pro builds).
 */
if ( !defined( 'BADGEFABLE_DEMO_URL' ) ) {
    define( 'BADGEFABLE_DEMO_URL', 'https://i-naridigit.com/demo/badgefable/' );
}
if ( !function_exists( 'badgefable_get_demo_url' ) ) {
    /**
     * Filterable Pro demo URL.
     *
     * @return string
     */
    function badgefable_get_demo_url() {
        return apply_filters( 'badgefable_demo_url', BADGEFABLE_DEMO_URL );
    }

}
if ( !function_exists( 'badgefable_fs' ) ) {
    /**
     * Freemius SDK accessor.
     *
     * @return \Freemius
     */
    function badgefable_fs() {
        global $badgefable_fs;
        if ( !isset( $badgefable_fs ) ) {
            // Include Freemius SDK.
            require_once __DIR__ . '/../vendor/freemius/start.php';
            $badgefable_fs = fs_dynamic_init( array(
                'id'               => '42912',
                'slug'             => 'badgefable',
                'premium_slug'     => 'badgefable-pro',
                'type'             => 'plugin',
                'public_key'       => 'pk_080dcddc1e1753d104c23180c6cea',
                'is_premium'       => false,
                'premium_suffix'   => 'Pro',
                'has_addons'       => false,
                'has_paid_plans'   => true,
                'is_org_compliant' => true,
                'menu'             => array(
                    'slug'    => 'badgefable',
                    'support' => false,
                ),
                'is_live'          => true,
            ) );
        }
        return $badgefable_fs;
    }

    // Init Freemius.
    badgefable_fs();
    // Signal that SDK was initiated.
    do_action( 'badgefable_fs_loaded' );
}
if ( !function_exists( 'badgefable_is_pro' ) ) {
    /**
     * Licensed for Pro (billing). True with an active license, even on
     * the Free build before Pro is installed. Billing only — never gates features.
     *
     * @return bool
     */
    function badgefable_is_pro() {
        if ( !function_exists( 'badgefable_fs' ) ) {
            return false;
        }
        $fs = badgefable_fs();
        return $fs && $fs->can_use_premium_code();
    }

}
if ( !function_exists( 'badgefable_has_premium_code' ) ) {
    /**
     * Whether the active build is the premium package.
     *
     * @return bool
     */
    function badgefable_has_premium_code() {
        if ( !function_exists( 'badgefable_fs' ) ) {
            return false;
        }
        $fs = badgefable_fs();
        return $fs && $fs->is_premium();
    }

}
if ( !function_exists( 'badgefable_can_use_pro' ) ) {
    /**
     * Pro features available (active license + premium code).
     * Single source of truth for feature gating.
     *
     * @return bool
     */
    function badgefable_can_use_pro() {
        if ( !function_exists( 'badgefable_fs' ) ) {
            return false;
        }
        $fs = badgefable_fs();
        if ( !$fs ) {
            return false;
        }
        if ( is_callable( array($fs, 'can_use_premium_code__premium_only') ) ) {
            return (bool) $fs->can_use_premium_code__premium_only();
        }
        return (bool) ($fs->is_premium() && $fs->can_use_premium_code());
    }

}
if ( !function_exists( 'badgefable_needs_premium_install' ) ) {
    /**
     * Licensed but still on the Free build: Pro install required.
     *
     * @return bool
     */
    function badgefable_needs_premium_install() {
        if ( !function_exists( 'badgefable_is_pro' ) || !function_exists( 'badgefable_has_premium_code' ) ) {
            return false;
        }
        return badgefable_is_pro() && !badgefable_has_premium_code();
    }

}
if ( !function_exists( 'badgefable_get_plan' ) ) {
    /**
     * Current plan: 'pro' when Pro features are usable, 'free' otherwise.
     *
     * @return string
     */
    function badgefable_get_plan() {
        if ( function_exists( 'badgefable_can_use_pro' ) ) {
            return ( badgefable_can_use_pro() ? 'pro' : 'free' );
        }
        return ( badgefable_is_pro() ? 'pro' : 'free' );
    }

}
if ( function_exists( 'badgefable_fs' ) && is_callable( array(badgefable_fs(), 'add_filter') ) ) {
    badgefable_fs()->add_filter(
        'is_submenu_visible',
        function ( $is_visible, $submenu_id ) {
            if ( 'contact' === $submenu_id || 'support' === $submenu_id ) {
                return false;
            }
            return $is_visible;
        },
        10,
        2
    );
}
/**
 * Uninstall cleanup via Freemius (replaces uninstall.php).
 */
function badgefable_after_uninstall_cleanup() {
    delete_option( 'badgefable' );
    delete_option( 'badgefable_rules' );
    delete_metadata(
        'user',
        0,
        'badgefable_welcome_dismissed',
        '',
        true
    );
    delete_transient( 'badgefable_welcome_notice' );
    // Product badge assignments (options/meta must not be orphaned).
    delete_post_meta_by_key( '_badgefable_badge_enabled' );
    delete_post_meta_by_key( '_badgefable_badge_type' );
    delete_post_meta_by_key( '_badgefable_badge_text' );
}

if ( function_exists( 'badgefable_fs' ) && is_callable( array(badgefable_fs(), 'add_action') ) ) {
    badgefable_fs()->add_action( 'after_uninstall', 'badgefable_after_uninstall_cleanup' );
}
/**
 * Remove the Freemius Contact/Support submenus.
 *
 * @return void
 */
function badgefable_force_remove_contact_menu() {
    global $submenu;
    $parent_slug = 'badgefable';
    if ( isset( $submenu[$parent_slug] ) ) {
        foreach ( $submenu[$parent_slug] as $key => $item ) {
            if ( isset( $item[2] ) && (false !== strpos( $item[2], 'contact' ) || false !== strpos( $item[2], 'support' )) ) {
                unset($submenu[$parent_slug][$key]);
            }
        }
    }
}

add_action( 'admin_menu', 'badgefable_force_remove_contact_menu', 999999 );