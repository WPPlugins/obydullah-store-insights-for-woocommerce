<?php
/**
 * Plugin deactivation handler.
 *
 * @package ObydullahStoreInsights
 */

defined( 'ABSPATH' ) || exit;

class OSIWOO_Deactivator {

    public static function osiwoo_deactivate(): void {
        self::osiwoo_clear_scheduled_events();
        OSIWOO_Cache::osiwoo_invalidate_all();
        flush_rewrite_rules();
    }

    private static function osiwoo_clear_scheduled_events(): void {
        if ( function_exists( 'as_unschedule_all_events' ) ) {
            as_unschedule_all_events( 'osiwoo_cache_warm', array(), 'osiwoo_cache_warm' );
        }
    }
}
