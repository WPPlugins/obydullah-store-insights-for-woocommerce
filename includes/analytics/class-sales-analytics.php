<?php
/**
 * Sales analytics — revenue, trends, comparisons, breakdowns.
 *
 * @package ObydullahStoreInsights
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Caching via OSIWOO_Cache (transients)
class OSIWOO_Sales_Analytics {

    /**
     * Get summary metrics for a date range.
     */
    public static function osiwoo_get_summary( array $range ): array {
        $cached = OSIWOO_Cache::osiwoo_get( 'sales_summary', $range );
        if ( null !== $cached ) {
            return $cached;
        }

        global $wpdb;
        $tables = OSIWOO_Helpers::osiwoo_get_wc_tables();

        $result = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT
                    COUNT(*) as total_orders,
                    COALESCE(SUM(net_total), 0) as total_revenue,
                    COALESCE(AVG(net_total), 0) as avg_order_value,
                    COALESCE(SUM(0), 0) as total_refunds,
                    COALESCE(SUM(tax_total), 0) as tax_total,
                    COALESCE(SUM(shipping_total), 0) as shipping_total,
                    COUNT(DISTINCT customer_id) as unique_customers
                FROM " . esc_sql($tables['order_stats']) . "
                WHERE date_created >= %s AND date_created <= %s
                AND status IN ('wc-completed', 'wc-processing')",
                $range['from'] . ' 00:00:00',
                $range['to'] . ' 23:59:59'
            ),
            ARRAY_A
        );

        $total_orders     = (int) ( $result['total_orders'] ?? 0 );
        $total_revenue    = (float) ( $result['total_revenue'] ?? 0 );
        $total_refunds    = (float) ( $result['total_refunds'] ?? 0 );
        $net_revenue      = $total_revenue - $total_refunds;

        $prev_range     = self::osiwoo_get_previous_range( $range );
        $prev_result    = self::osiwoo_get_summary_raw( $prev_range );
        $prev_revenue   = $prev_result['total_revenue'] ?? 0;
        $prev_orders    = $prev_result['total_orders'] ?? 0;

        $revenue_change = $prev_revenue > 0
            ? ( ( $net_revenue - $prev_revenue ) / $prev_revenue ) * 100
            : 0;
        $orders_change  = $prev_orders > 0
            ? ( ( $total_orders - $prev_orders ) / $prev_orders ) * 100
            : 0;

        $refund_rate = $total_revenue > 0
            ? ( $total_refunds / $total_revenue ) * 100
            : 0;

        $days = max( 1, ( strtotime( $range['to'] ) - strtotime( $range['from'] ) ) / 86400 );
        $orders_per_day = $total_orders / $days;

        $data = array(
            'total_orders'     => $total_orders,
            'total_revenue'    => (float) $total_revenue,
            'net_revenue'      => (float) $net_revenue,
            'avg_order_value'  => (float) $total_orders > 0 ? $total_revenue / $total_orders : 0,
            'total_refunds'    => (float) $total_refunds,
            'refund_rate'      => (float) $refund_rate,
            'tax_total'        => (float) ( $result['tax_total'] ?? 0 ),
            'shipping_total'   => (float) ( $result['shipping_total'] ?? 0 ),
            'unique_customers' => (int) ( $result['unique_customers'] ?? 0 ),
            'orders_per_day'   => (float) $orders_per_day,
            'revenue_change'   => (float) $revenue_change,
            'orders_change'    => (float) $orders_change,
            'period_from'      => $range['from'],
            'period_to'        => $range['to'],
        );

        OSIWOO_Cache::osiwoo_set( 'sales_summary', $range, $data );
        return $data;
    }

    /**
     * Get revenue trend data (daily/weekly aggregation).
     */
    public static function osiwoo_get_trend( array $range ): array {
        $cached = OSIWOO_Cache::osiwoo_get( 'sales_trend', $range );
        if ( null !== $cached ) {
            return $cached;
        }

        global $wpdb;
        $tables = OSIWOO_Helpers::osiwoo_get_wc_tables();

        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT
                    DATE(date_created) as date,
                    COUNT(*) as order_count,
                    COALESCE(SUM(net_total), 0) as revenue,
                    COALESCE(SUM(0), 0) as refunds,
                    COALESCE(AVG(net_total), 0) as avg_order_value
                FROM " . esc_sql($tables['order_stats']) . "
                WHERE date_created >= %s AND date_created <= %s
                AND status IN ('wc-completed', 'wc-processing')
                GROUP BY DATE(date_created)
                ORDER BY date ASC",
                $range['from'] . ' 00:00:00',
                $range['to'] . ' 23:59:59'
            ),
            ARRAY_A
        );

        $dates      = array();
        $revenues   = array();
        $orders     = array();
        $refunds    = array();
        $aov        = array();

        foreach ( $results as $row ) {
            $dates[]    = $row['date'];
            $revenues[] = (float) $row['revenue'];
            $orders[]   = (int) $row['order_count'];
            $refunds[]  = (float) $row['refunds'];
            $aov[]      = (float) $row['avg_order_value'];
        }

        $moving_avg = OSIWOO_Helpers::osiwoo_compute_moving_average( $revenues, 7 );
        $anomalies  = OSIWOO_Helpers::osiwoo_detect_anomalies( $revenues, (float) get_option( 'osiwoo_anomaly_threshold', 2 ) );

        $data = array(
            'labels'     => $dates,
            'revenues'   => $revenues,
            'orders'     => $orders,
            'refunds'    => $refunds,
            'aov'        => $aov,
            'moving_avg' => $moving_avg,
            'anomalies'  => $anomalies,
        );

        OSIWOO_Cache::osiwoo_set( 'sales_trend', $range, $data );
        return $data;
    }

    /**
     * Get period-over-period comparison.
     */
    public static function osiwoo_get_comparison( array $range ): array {
        $cached = OSIWOO_Cache::osiwoo_get( 'sales_comparison', $range );
        if ( null !== $cached ) {
            return $cached;
        }

        $current  = self::osiwoo_get_trend( $range );
        $prev     = self::osiwoo_get_trend( self::osiwoo_get_previous_range( $range ) );

        $data = array(
            'current' => $current,
            'previous' => $prev,
        );

        OSIWOO_Cache::osiwoo_set( 'sales_comparison', $range, $data );
        return $data;
    }

    /**
     * Get sales breakdown by product category.
     */
    public static function osiwoo_get_by_category( array $range ): array {
        $cached = OSIWOO_Cache::osiwoo_get( 'sales_by_category', $range );
        if ( null !== $cached ) {
            return $cached;
        }

        global $wpdb;
        $tables = OSIWOO_Helpers::osiwoo_get_wc_tables();

        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT
                    t.name as category_name,
                    COUNT(DISTINCT os.order_id) as order_count,
                    COALESCE(SUM(opl.product_qty), 0) as units_sold,
                    COALESCE(SUM(opl.product_net_revenue), 0) as revenue
                FROM " . esc_sql($tables['order_product']) . " opl
                JOIN " . esc_sql($tables['order_stats']) . " os ON opl.order_id = os.order_id
                JOIN {$wpdb->prefix}term_relationships tr ON opl.product_id = tr.object_id
                JOIN {$wpdb->prefix}term_taxonomy tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
                JOIN {$wpdb->prefix}terms t ON tt.term_id = t.term_id
                WHERE tt.taxonomy = 'product_cat'
                AND os.date_created >= %s AND os.date_created <= %s
                AND os.status IN ('wc-completed', 'wc-processing')
                GROUP BY t.term_id, t.name
                ORDER BY revenue DESC",
                $range['from'] . ' 00:00:00',
                $range['to'] . ' 23:59:59'
            ),
            ARRAY_A
        );

        $total = array_sum( array_column( $results, 'revenue' ) );

        $data = array();
        foreach ( $results as $row ) {
            $row['revenue']   = (float) $row['revenue'];
            $row['percentage'] = $total > 0 ? round( ( $row['revenue'] / $total ) * 100, 1 ) : 0;
            $data[] = $row;
        }

        OSIWOO_Cache::osiwoo_set( 'sales_by_category', $range, $data );
        return $data;
    }

    /**
     * Get sales breakdown by payment method.
     */
    public static function osiwoo_get_by_payment( array $range ): array {
        $cached = OSIWOO_Cache::osiwoo_get( 'sales_by_payment', $range );
        if ( null !== $cached ) {
            return $cached;
        }

        global $wpdb;
        $tables = OSIWOO_Helpers::osiwoo_get_wc_tables();

        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT
                    COALESCE(pm.meta_value, 'unknown') as payment_method,
                    COUNT(*) as order_count,
                    COALESCE(SUM(os.net_total), 0) as revenue
                FROM " . esc_sql($tables['order_stats']) . " os
                LEFT JOIN {$wpdb->prefix}postmeta pm ON os.order_id = pm.post_id AND pm.meta_key = '_payment_method'
                WHERE os.date_created >= %s AND os.date_created <= %s
                AND os.status IN ('wc-completed', 'wc-processing')
                GROUP BY pm.meta_value
                ORDER BY revenue DESC",
                $range['from'] . ' 00:00:00',
                $range['to'] . ' 23:59:59'
            ),
            ARRAY_A
        );

        $total = array_sum( array_column( $results, 'revenue' ) );

        $data = array();
        foreach ( $results as $row ) {
            $row['revenue']    = (float) $row['revenue'];
            $row['percentage'] = $total > 0 ? round( ( $row['revenue'] / $total ) * 100, 1 ) : 0;
            $data[] = $row;
        }

        OSIWOO_Cache::osiwoo_set( 'sales_by_payment', $range, $data );
        return $data;
    }

    /* ----------------------------------------------------------------
     * Internal Helpers
     * --------------------------------------------------------------- */

    private static function osiwoo_get_previous_range( array $range ): array {
        $from = strtotime( $range['from'] );
        $to   = strtotime( $range['to'] );
        $diff = $to - $from;

        return array(
            'from' => gmdate( 'Y-m-d', $from - $diff - DAY_IN_SECONDS ),
            'to'   => gmdate( 'Y-m-d', $from - DAY_IN_SECONDS ),
        );
    }

    private static function osiwoo_get_summary_raw( array $range ): array {
        global $wpdb;
        $tables = OSIWOO_Helpers::osiwoo_get_wc_tables();

        $result = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT
                    COUNT(*) as total_orders,
                    COALESCE(SUM(net_total), 0) as total_revenue
                FROM " . esc_sql($tables['order_stats']) . "
                WHERE date_created >= %s AND date_created <= %s
                AND status IN ('wc-completed', 'wc-processing')",
                $range['from'] . ' 00:00:00',
                $range['to'] . ' 23:59:59'
            ),
            ARRAY_A
        );

        return array(
            'total_orders'  => (int) ( $result['total_orders'] ?? 0 ),
            'total_revenue' => (float) ( $result['total_revenue'] ?? 0 ),
        );
    }
}
