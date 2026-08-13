<?php
/**
 * Helper utilities.
 *
 * @package ObydullahStoreInsights
 */

defined( 'ABSPATH' ) || exit;

class OSIWOO_Helpers {

    public static function osiwoo_format_currency( float $amount ): string {
        return wc_price( $amount );
    }

    public static function osiwoo_format_number( int|float $number, int $decimals = 0 ): string {
        return number_format( $number, $decimals, '.', ',' );
    }

    public static function osiwoo_format_percentage( float $value, int $decimals = 1 ): string {
        return number_format( $value, $decimals, '.', '' ) . '%';
    }

    public static function osiwoo_format_date( string $date, string $format = '' ): string {
        if ( empty( $format ) ) {
            $format = get_option( 'date_format', 'Y-m-d' );
        }
        return wp_date( $format, strtotime( $date ) );
    }

    public static function osiwoo_get_date_range( string $period = '30d' ): array {
        $today = current_time( 'mysql', false );

        return match ( $period ) {
            'today' => array(
                'from' => gmdate( 'Y-m-d', strtotime( $today ) ),
                'to'   => $today,
            ),
            '7d' => array(
                'from' => gmdate( 'Y-m-d', strtotime( '-7 days', strtotime( $today ) ) ),
                'to'   => $today,
            ),
            '30d' => array(
                'from' => gmdate( 'Y-m-d', strtotime( '-30 days', strtotime( $today ) ) ),
                'to'   => $today,
            ),
            '90d' => array(
                'from' => gmdate( 'Y-m-d', strtotime( '-90 days', strtotime( $today ) ) ),
                'to'   => $today,
            ),
            'this_month' => array(
                'from' => gmdate( 'Y-m-01', strtotime( $today ) ),
                'to'   => $today,
            ),
            'last_month' => array(
                'from' => gmdate( 'Y-m-01', strtotime( '-1 month', strtotime( $today ) ) ),
                'to'   => gmdate( 'Y-m-t', strtotime( '-1 month', strtotime( $today ) ) ),
            ),
            'this_year' => array(
                'from' => gmdate( 'Y-01-01', strtotime( $today ) ),
                'to'   => $today,
            ),
            default => array(
                'from' => gmdate( 'Y-m-d', strtotime( '-30 days', strtotime( $today ) ) ),
                'to'   => $today,
            ),
        };
    }

    public static function osiwoo_get_wc_tables(): array {
        global $wpdb;
        return array(
            'order_stats'        => $wpdb->prefix . 'wc_order_stats',
            'order_product'      => $wpdb->prefix . 'wc_order_product_lookup',
            'order_tax'          => $wpdb->prefix . 'wc_order_tax_lookup',
            'order_coupon'       => $wpdb->prefix . 'wc_order_coupon_lookup',
            'customer_lookup'    => $wpdb->prefix . 'wc_customer_lookup',
        );
    }

    public static function osiwoo_get_store_currency(): string {
        return get_woocommerce_currency();
    }

    public static function osiwoo_compute_stddev( array $values ): float {
        $count = count( $values );
        if ( $count < 2 ) {
            return 0.0;
        }
        $mean    = array_sum( $values ) / $count;
        $variance = array_sum( array_map( fn( $v ) => ( $v - $mean ) ** 2, $values ) ) / $count;
        return sqrt( $variance );
    }

    public static function osiwoo_compute_moving_average( array $values, int $window = 7 ): array {
        $result = array();
        $count  = count( $values );
        for ( $i = 0; $i < $count; $i++ ) {
            $start = max( 0, $i - $window + 1 );
            $slice = array_slice( $values, $start, $i - $start + 1 );
            $result[] = array_sum( $slice ) / count( $slice );
        }
        return $result;
    }

    public static function osiwoo_detect_anomalies( array $daily_values, float $threshold = 2.0 ): array {
        $count = count( $daily_values );
        if ( $count < 2 ) {
            return array();
        }
        $mean   = array_sum( $daily_values ) / $count;
        $stddev = self::osiwoo_compute_stddev( $daily_values );

        if ( $stddev == 0 ) {
            return array();
        }

        $anomalies = array();
        foreach ( $daily_values as $index => $value ) {
            $score = abs( $value - $mean ) / $stddev;
            if ( $score > $threshold ) {
                $anomalies[] = array(
                    'index' => $index,
                    'value' => $value,
                    'score' => $score,
                    'type'  => $value > $mean ? 'high' : 'low',
                );
            }
        }
        return $anomalies;
    }
}
