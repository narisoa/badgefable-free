<?php

/**
 * BadgeFable service bootstrap.
 *
 * Phase 1: core services (admin, welcome, notices).
 * Phase 2: Free badge manager + WooCommerce display.
 * Phase 3+: Pro rule engine (gated).
 *
 * @package BadgeFable
 */
namespace Inc;

defined( 'ABSPATH' ) || exit;
/**
 * Bootstraps the plugin services.
 */
final class Init {
    /**
     * Service class map.
     *
     * @return array
     */
    public static function getServices() {
        $services = array(
            Pages\Dashboard::class,
            Base\Enqueue::class,
            Base\SettingsLinks::class,
            Base\Welcome::class,
            Base\CheckoutNotice::class,
            Base\BadgeManager::class,
            Base\DisplayController::class,
            // Free global design (typography, colors, position, icon).
            Base\StyleController::class,
        );
        return $services;
    }

    /**
     * Instantiate and register services.
     *
     * @return void
     */
    public static function registerServices() {
        foreach ( self::getServices() as $class ) {
            $service = self::instantiate( $class );
            if ( method_exists( $service, 'register' ) ) {
                $service->register();
            }
        }
    }

    /**
     * Service factory.
     *
     * @param string $class_name Fully-qualified class name.
     * @return object
     */
    private static function instantiate( $class_name ) {
        $service = new $class_name();
        return $service;
    }

}
