<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package ObydullahStoreInsights
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin uninstall; bulk cleanup
$osiwoo_options = array(
    'osiwoo_cache_ttl',
    'osiwoo_low_stock_days',
    'osiwoo_dead_stock_days',
    'osiwoo_anomaly_threshold',
    'osiwoo_show_tabs',
    'osiwoo_last_cache_warm',
);

foreach ( $osiwoo_options as $osiwoo_option ) {
    delete_option( $osiwoo_option );
}

global $wpdb;

$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
        $wpdb->esc_like( 'osiwoo_' ) . '%'
    )
);

$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
        $wpdb->esc_like( '_transient_osiwoo_' ) . '%'
    )
);

$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
        $wpdb->esc_like( '_transient_timeout_osiwoo_' ) . '%'
    )
);
