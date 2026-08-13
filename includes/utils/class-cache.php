<?php
/**
 * Transient-based caching utility.
 *
 * @package ObydullahStoreInsights
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Deliberate direct DB cleanup of transients; not cacheable data
class OSIWOO_Cache {

    public static function osiwoo_get( string $key, array $params = array() ): mixed {
        $cache_key = self::osiwoo_build_key( $key, $params );
        $cached    = get_transient( $cache_key );
        return false !== $cached ? $cached : null;
    }

    public static function osiwoo_set( string $key, array $params, mixed $data ): void {
        if ( is_array( $data ) && empty( $data ) ) {
            return;
        }
        $cache_key = self::osiwoo_build_key( $key, $params );
        set_transient( $cache_key, $data, self::osiwoo_get_ttl() );
    }

    public static function osiwoo_invalidate_all(): void {
        global $wpdb;
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
                $wpdb->esc_like( '_transient_osiwoo_' ) . '%',
                $wpdb->esc_like( '_transient_timeout_osiwoo_' ) . '%'
            )
        );
    }

    public static function osiwoo_invalidate_inventory(): void {
        self::osiwoo_invalidate_by_prefix( 'inventory' );
    }

    public static function osiwoo_invalidate_by_prefix( string $prefix ): void {
        global $wpdb;
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
                $wpdb->esc_like( '_transient_osiwoo_' . $prefix ) . '%',
                $wpdb->esc_like( '_transient_timeout_osiwoo_' . $prefix ) . '%'
            )
        );
    }

    public static function osiwoo_warm_cache(): void {
        $ranges = array(
            '7d'  => OSIWOO_Helpers::osiwoo_get_date_range( '7d' ),
            '30d' => OSIWOO_Helpers::osiwoo_get_date_range( '30d' ),
            '90d' => OSIWOO_Helpers::osiwoo_get_date_range( '90d' ),
        );

        foreach ( $ranges as $period => $range ) {
            OSIWOO_Sales_Analytics::osiwoo_get_summary( $range );
            OSIWOO_Sales_Analytics::osiwoo_get_trend( $range );
            OSIWOO_Customer_Analytics::osiwoo_get_segments( $range );
            OSIWOO_Product_Analytics::osiwoo_get_performance( $range );
            OSIWOO_Inventory_Analytics::osiwoo_get_status();
        }

        OSIWOO_Business_Rules::osiwoo_evaluate_all( OSIWOO_Helpers::osiwoo_get_date_range( '30d' ) );
        update_option( 'osiwoo_last_cache_warm', current_time( 'mysql' ) );
    }

    private static function osiwoo_build_key( string $key, array $params ): string {
        $sorted = array();
        ksort( $params );
        foreach ( $params as $k => $v ) {
            if ( is_array( $v ) ) {
                ksort( $v );
            }
            $sorted[ $k ] = $v;
        }
        return 'osiwoo_' . $key . '_' . md5( wp_json_encode( $sorted ) );
    }

    private static function osiwoo_get_ttl(): int {
        return (int) get_option( 'osiwoo_cache_ttl', 3600 );
    }
}
