<?php
/**
 * Plugin activation handler.
 *
 * @package ObydullahStoreInsights
 */

defined( 'ABSPATH' ) || exit;

class OSIWOO_Activator {

    public static function osiwoo_activate(): void {
        self::osiwoo_create_default_options();
        self::osiwoo_schedule_events();
        flush_rewrite_rules();
    }

    private static function osiwoo_create_default_options(): void {
        $defaults = array(
            'osiwoo_cache_ttl'        => 3600,
            'osiwoo_low_stock_days'   => 14,
            'osiwoo_dead_stock_days'  => 60,
            'osiwoo_anomaly_threshold'=> 2,
            'osiwoo_show_tabs'        => array( 'overview', 'sales', 'customers', 'inventory', 'products', 'insights' ),
        );

        foreach ( $defaults as $key => $value ) {
            if ( false === get_option( $key ) ) {
                add_option( $key, $value );
            }
        }
    }

    private static function osiwoo_schedule_events(): void {
        if ( ! function_exists( 'as_schedule_recurring_event' ) ) {
            return;
        }

        $timestamp = time() + HOUR_IN_SECONDS;

        if ( ! as_has_scheduled_event( 'osiwoo_cache_warm', array(), 'osiwoo_cache_warm' ) ) {
            as_schedule_recurring_event(
                $timestamp,
                HOUR_IN_SECONDS,
                'osiwoo_cache_warm',
                array(),
                'osiwoo_cache_warm'
            );
        }
    }
}
