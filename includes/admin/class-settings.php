<?php
/**
 * Plugin settings registration.
 *
 * @package ObydullahStoreInsights
 */

defined( 'ABSPATH' ) || exit;

class OSIWOO_Settings {

    public function osiwoo_register_settings(): void {
        register_setting( 'osiwoo_settings', 'osiwoo_cache_ttl', array(
            'type'              => 'integer',
            'sanitize_callback' => 'absint',
            'default'           => 3600,
        ) );

        register_setting( 'osiwoo_settings', 'osiwoo_low_stock_days', array(
            'type'              => 'integer',
            'sanitize_callback' => 'absint',
            'default'           => 14,
        ) );

        register_setting( 'osiwoo_settings', 'osiwoo_dead_stock_days', array(
            'type'              => 'integer',
            'sanitize_callback' => 'absint',
            'default'           => 60,
        ) );

        register_setting( 'osiwoo_settings', 'osiwoo_anomaly_threshold', array(
            'type'              => 'number',
            'sanitize_callback' => 'floatval',
            'default'           => 2.0,
        ) );

        register_setting( 'osiwoo_settings', 'osiwoo_show_tabs', array(
            'type'              => 'array',
            'sanitize_callback' => array( $this, 'osiwoo_sanitize_tabs' ),
            'default'           => array( 'overview', 'sales', 'customers', 'inventory', 'products', 'insights' ),
        ) );
    }

    public function osiwoo_sanitize_tabs( $input ): array {
        $valid   = array( 'overview', 'sales', 'customers', 'inventory', 'products', 'insights' );
        $cleaned = array();

        if ( is_array( $input ) ) {
            foreach ( $input as $tab ) {
                if ( in_array( $tab, $valid, true ) ) {
                    $cleaned[] = $tab;
                }
            }
        }

        return empty( $cleaned ) ? $valid : $cleaned;
    }
}
