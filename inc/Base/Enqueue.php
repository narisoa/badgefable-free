<?php

/**
 * Admin asset enqueue.
 *
 * @package BadgeFable
 */
namespace Inc\Base;

use Inc\Base\BaseController;
defined( 'ABSPATH' ) || exit;
/**
 * Enqueues the admin dashboard assets.
 */
class Enqueue extends BaseController {
    /**
     * Register the admin enqueue hook.
     *
     * @return void
     */
    public function register() {
        add_action( 'admin_enqueue_scripts', array($this, 'enqueue') );
    }

    /**
     * Enqueue assets on the plugin settings and welcome screens.
     *
     * @param string $hook Current admin page hook.
     * @return void
     */
    public function enqueue( $hook ) {
        // Only load the assets on the plugin settings and welcome pages.
        if ( 'toplevel_page_badgefable' !== $hook && 'toplevel_page_badgefable_welcome' !== $hook ) {
            return;
        }
        wp_enqueue_media();
        $style_version = ( file_exists( $this->plugin_path . 'assets/css/badgefable-admin.css' ) ? filemtime( $this->plugin_path . 'assets/css/badgefable-admin.css' ) : null );
        $script_version = ( file_exists( $this->plugin_path . 'assets/js/badgefable-admin.js' ) ? filemtime( $this->plugin_path . 'assets/js/badgefable-admin.js' ) : null );
        if ( file_exists( $this->plugin_path . 'assets/css/badgefable-admin.css' ) ) {
            wp_enqueue_style(
                'badgefable-admin',
                $this->plugin_url . 'assets/css/badgefable-admin.css',
                array(),
                $style_version
            );
        }
        if ( file_exists( $this->plugin_path . 'assets/js/badgefable-admin.js' ) ) {
            wp_enqueue_script(
                'badgefable-admin',
                $this->plugin_url . 'assets/js/badgefable-admin.js',
                array('jquery', 'wp-i18n', 'wp-color-picker'),
                $script_version,
                true
            );
            wp_set_script_translations( 'badgefable-admin', 'badgefable', $this->plugin_path . 'languages/' );
            wp_localize_script( 'badgefable-admin', 'badgefablePreviewData', array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => wp_create_nonce( 'badgefable_preview' ),
            ) );
        }
        wp_enqueue_style( 'wp-color-picker' );
    }

}
