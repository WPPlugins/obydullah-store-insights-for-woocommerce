<?php
/**
 * Inventory analytics — stock status, reorder alerts, dead stock, velocity.
 *
 * @package ObydullahStoreInsights
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Caching via OSIWOO_Cache (transients)
class OSIWOO_Inventory_Analytics {

    /**
     * Get overall stock status.
     */
    public static function osiwoo_get_status(): array {
        $cached = OSIWOO_Cache::osiwoo_get( 'inventory_status', array() );
        if ( null !== $cached ) {
            return $cached;
        }

        global $wpdb;

        $in_stock = (int) $wpdb->get_var(
            "SELECT COUNT(DISTINCT p.ID)
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
            WHERE p.post_type = 'product'
            AND p.post_status = 'publish'
            AND pm.meta_key = '_stock_status'
            AND pm.meta_value = 'instock'"
        );

        $out_of_stock = (int) $wpdb->get_var(
            "SELECT COUNT(DISTINCT p.ID)
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
            WHERE p.post_type = 'product'
            AND p.post_status = 'publish'
            AND pm.meta_key = '_stock_status'
            AND pm.meta_value = 'outofstock'"
        );

        $low_stock_threshold = self::osiwoo_get_low_stock_threshold();
        $low_stock = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(DISTINCT p.ID)
                FROM {$wpdb->posts} p
                INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
                INNER JOIN {$wpdb->postmeta} pm2 ON p.ID = pm2.post_id
                WHERE p.post_type = 'product'
                AND p.post_status = 'publish'
                AND pm.meta_key = '_stock_status'
                AND pm.meta_value = 'instock'
                AND pm2.meta_key = '_stock'
                AND pm2.meta_value > 0
                AND pm2.meta_value <= %d",
                $low_stock_threshold
            )
        );

        $total_products = $in_stock + $out_of_stock + $low_stock;

        $data = array(
            'in_stock'      => $in_stock,
            'out_of_stock'  => $out_of_stock,
            'low_stock'     => $low_stock,
            'total'         => $total_products,
            'in_stock_pct'  => $total_products > 0 ? round( ( $in_stock / $total_products ) * 100, 1 ) : 0,
            'out_of_stock_pct' => $total_products > 0 ? round( ( $out_of_stock / $total_products ) * 100, 1 ) : 0,
            'low_stock_pct' => $total_products > 0 ? round( ( $low_stock / $total_products ) * 100, 1 ) : 0,
        );

        OSIWOO_Cache::osiwoo_set( 'inventory_status', array(), $data );
        return $data;
    }

    /**
     * Get products that need reordering.
     */
    public static function osiwoo_get_reorder_alerts( int $threshold_days = 0 ): array {
        if ( $threshold_days <= 0 ) {
            $threshold_days = (int) get_option( 'osiwoo_low_stock_days', 14 );
        }

        $cached = OSIWOO_Cache::osiwoo_get( 'inventory_reorder', array( 'threshold' => $threshold_days ) );
        if ( null !== $cached ) {
            return $cached;
        }

        global $wpdb;
        $tables = OSIWOO_Helpers::osiwoo_get_wc_tables();

        $results = $wpdb->get_results(
            "SELECT
                opl.product_id,
                p.post_title as product_name,
                COALESCE(SUM(opl.product_qty), 0) as units_sold,
                COALESCE(SUM(opl.product_net_revenue), 0) as revenue
            FROM " . esc_sql($tables['order_product']) . " opl
            JOIN {$wpdb->posts} p ON opl.product_id = p.ID
            JOIN " . esc_sql($tables['order_stats']) . " os ON opl.order_id = os.order_id
            WHERE os.date_created >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            AND os.status IN ('wc-completed', 'wc-processing')
            GROUP BY opl.product_id, p.post_title
            HAVING units_sold > 0
            ORDER BY units_sold DESC",
            ARRAY_A
        );

        $alerts = array();

        foreach ( $results as $row ) {
            $product_id    = (int) $row['product_id'];
            $current_stock = self::osiwoo_get_product_stock( $product_id );
            $units_sold    = (int) $row['units_sold'];
            $avg_daily     = $units_sold / 30;
            $days_supply   = $avg_daily > 0 ? round( $current_stock / $avg_daily, 1 ) : 999;

            if ( $days_supply <= $threshold_days ) {
                $alerts[] = array(
                    'product_id'    => $product_id,
                    'product_name'  => $row['product_name'],
                    'current_stock' => $current_stock,
                    'units_sold_30d'=> $units_sold,
                    'avg_daily_sales'=> round( $avg_daily, 2 ),
                    'days_of_supply'=> $days_supply,
                    'revenue_30d'   => (float) $row['revenue'],
                    'severity'      => $days_supply <= 7 ? 'critical' : 'warning',
                );
            }
        }

        usort( $alerts, fn( $a, $b ) => $a['days_of_supply'] <=> $b['days_of_supply'] );

        OSIWOO_Cache::osiwoo_set( 'inventory_reorder', array( 'threshold' => $threshold_days ), $alerts );
        return $alerts;
    }

    /**
     * Get dead stock products.
     */
    public static function osiwoo_get_dead_stock( int $days = 0 ): array {
        if ( $days <= 0 ) {
            $days = (int) get_option( 'osiwoo_dead_stock_days', 60 );
        }

        $cached = OSIWOO_Cache::osiwoo_get( 'inventory_dead_stock', array( 'days' => $days ) );
        if ( null !== $cached ) {
            return $cached;
        }

        global $wpdb;
        $tables = OSIWOO_Helpers::osiwoo_get_wc_tables();

        $sold_products = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT DISTINCT opl.product_id
                FROM " . esc_sql($tables['order_product']) . " opl
                JOIN " . esc_sql($tables['order_stats']) . " os ON opl.order_id = os.order_id
                WHERE os.date_created >= DATE_SUB(NOW(), INTERVAL %d DAY)
                AND os.status IN ('wc-completed', 'wc-processing')",
                $days
            )
        );

        if ( empty( $sold_products ) ) {
            $sold_products = array( 0 );
        }

        $ph    = array_fill( 0, count( $sold_products ), '%d' );
        $in_sql = implode( ',', $ph );

        // phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Dynamic IN() clause with known-safe placeholders
        $dead_products = $wpdb->get_results(
            $wpdb->prepare(
                'SELECT
                    p.ID as product_id,
                    p.post_title as product_name,
                    COALESCE(pml.min_price, 0) as price,
                    COALESCE(pml.stock_quantity, 0) as stock_quantity
                FROM ' . esc_sql( $wpdb->posts ) . ' p
                JOIN ' . esc_sql( $wpdb->prefix . 'wc_product_meta_lookup' ) . ' pml ON p.ID = pml.product_id
                WHERE p.post_type = \'product\'
                AND p.post_status = \'publish\'
                AND p.ID NOT IN (' . $in_sql . ')
                AND pml.stock_quantity > 0
                ORDER BY pml.stock_quantity DESC
                LIMIT 50',
                $sold_products
            ),
            ARRAY_A
        );
        // phpcs:enable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare

        $data = array();
        foreach ( $dead_products as $product ) {
            $data[] = array(
                'product_id'   => (int) $product['product_id'],
                'product_name' => $product['product_name'],
                'price'        => (float) $product['price'],
                'stock'        => (int) $product['stock_quantity'],
                'value_at_risk'=> (float) $product['price'] * (int) $product['stock_quantity'],
            );
        }

        OSIWOO_Cache::osiwoo_set( 'inventory_dead_stock', array( 'days' => $days ), $data );
        return $data;
    }

    /**
     * Get sales velocity for products.
     */
    public static function osiwoo_get_velocity( array $range, int $product_id = 0 ): array {
        $cache_params = array_merge( $range, array( 'product_id' => $product_id ) );
        $cached = OSIWOO_Cache::osiwoo_get( 'inventory_velocity', $cache_params );
        if ( null !== $cached ) {
            return $cached;
        }

        global $wpdb;
        $tables = OSIWOO_Helpers::osiwoo_get_wc_tables();

        if ( $product_id > 0 ) {
            $results = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT
                        opl.product_id,
                        p.post_title as product_name,
                        DATE(os.date_created) as date,
                        SUM(opl.product_qty) as units
                    FROM " . esc_sql( $tables['order_product'] ) . " opl
                    JOIN " . esc_sql( $tables['order_stats'] ) . " os ON opl.order_id = os.order_id
                    JOIN {$wpdb->posts} p ON opl.product_id = p.ID
                    WHERE os.date_created >= %s AND os.date_created <= %s
                    AND os.status IN ('wc-completed', 'wc-processing')
                    AND opl.product_id = %d
                    GROUP BY opl.product_id, p.post_title, DATE(os.date_created)
                    ORDER BY date ASC",
                    $range['from'] . ' 00:00:00',
                    $range['to'] . ' 23:59:59',
                    $product_id
                ),
                ARRAY_A
            );
        } else {
            $results = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT
                        opl.product_id,
                        p.post_title as product_name,
                        DATE(os.date_created) as date,
                        SUM(opl.product_qty) as units
                    FROM " . esc_sql( $tables['order_product'] ) . " opl
                    JOIN " . esc_sql( $tables['order_stats'] ) . " os ON opl.order_id = os.order_id
                    JOIN {$wpdb->posts} p ON opl.product_id = p.ID
                    WHERE os.date_created >= %s AND os.date_created <= %s
                    AND os.status IN ('wc-completed', 'wc-processing')
                    GROUP BY opl.product_id, p.post_title, DATE(os.date_created)
                    ORDER BY date ASC",
                    $range['from'] . ' 00:00:00',
                    $range['to'] . ' 23:59:59'
                ),
                ARRAY_A
            );
        }

        $grouped = array();
        foreach ( $results as $row ) {
            $pid = (int) $row['product_id'];
            if ( ! isset( $grouped[ $pid ] ) ) {
                $grouped[ $pid ] = array(
                    'product_id'   => $pid,
                    'product_name' => $row['product_name'],
                    'dates'        => array(),
                    'units'        => array(),
                );
            }
            $grouped[ $pid ]['dates'][] = $row['date'];
            $grouped[ $pid ]['units'][] = (int) $row['units'];
        }

        $data = array();
        foreach ( $grouped as $product ) {
            $total_units = array_sum( $product['units'] );
            $days        = max( 1, count( $product['dates'] ) );
            $avg_daily   = $total_units / max( 1, ( strtotime( $range['to'] ) - strtotime( $range['from'] ) ) / DAY_IN_SECONDS );
            $current_stock = self::osiwoo_get_product_stock( $product['product_id'] );

            $trend = 'steady';
            if ( count( $product['units'] ) >= 7 ) {
                $first_half  = array_slice( $product['units'], 0, (int) ( count( $product['units'] ) / 2 ) );
                $second_half = array_slice( $product['units'], (int) ( count( $product['units'] ) / 2 ) );
                $first_avg   = array_sum( $first_half ) / max( 1, count( $first_half ) );
                $second_avg  = array_sum( $second_half ) / max( 1, count( $second_half ) );
                $change      = $first_avg > 0 ? ( ( $second_avg - $first_avg ) / $first_avg ) * 100 : 0;

                if ( $change > 15 ) {
                    $trend = 'accelerating';
                } elseif ( $change < -15 ) {
                    $trend = 'decelerating';
                }
            }

            $data[] = array(
                'product_id'     => $product['product_id'],
                'product_name'   => $product['product_name'],
                'total_units'    => $total_units,
                'avg_daily'      => round( $avg_daily, 2 ),
                'current_stock'  => $current_stock,
                'days_of_supply' => $avg_daily > 0 ? round( $current_stock / $avg_daily, 1 ) : 0,
                'trend'          => $trend,
            );
        }

        OSIWOO_Cache::osiwoo_set( 'inventory_velocity', $cache_params, $data );
        return $data;
    }

    /* ----------------------------------------------------------------
     * Helpers
     * --------------------------------------------------------------- */

    private static function osiwoo_get_product_stock( int $product_id ): int {
        $product = wc_get_product( $product_id );
        return $product ? (int) $product->get_stock_quantity() : 0;
    }

    private static function osiwoo_get_low_stock_threshold(): int {
        return (int) get_option( 'woocommerce_notify_low_stock_amount', 2 );
    }
}
