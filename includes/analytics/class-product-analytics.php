<?php
/**
 * Product performance — rankings, margins, cross-sell, ABC classification.
 *
 * @package ObydullahStoreInsights
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Caching via OSIWOO_Cache (transients)
class OSIWOO_Product_Analytics {

    /**
     * Get product performance rankings.
     */
    public static function osiwoo_get_performance( array $range, string $sort_by = 'revenue', string $order = 'desc', int $limit = 20 ): array {
        $cache_params = compact( 'range', 'sort_by', 'order', 'limit' );
        $cached = OSIWOO_Cache::osiwoo_get( 'product_performance', $cache_params );
        if ( null !== $cached ) {
            return $cached;
        }

        global $wpdb;
        $tables = OSIWOO_Helpers::osiwoo_get_wc_tables();

        $valid_sorts = array( 'revenue', 'units', 'orders', 'product_name' );
        $sort_by     = in_array( $sort_by, $valid_sorts, true ) ? $sort_by : 'revenue';
        $order       = 'asc' === strtolower( $order ) ? 'ASC' : 'DESC';

        $allowed_columns = array( 'revenue', 'units', 'orders', 'product_name' );
        if ( ! in_array( $sort_by, $allowed_columns, true ) ) {
            $sort_by = 'revenue';
        }

        // phpcs:disable WordPress.DB.PreparedSQL.NotPrepared -- ORDER BY cannot be parameterized; values are whitelisted and escaped
        $results = $wpdb->get_results(
            $wpdb->prepare(
                'SELECT
                    opl.product_id,
                    p.post_title as product_name,
                    COUNT(DISTINCT opl.order_id) as order_count,
                    COALESCE(SUM(opl.product_qty), 0) as units_sold,
                    COALESCE(SUM(opl.product_net_revenue), 0) as revenue,
                    COALESCE(AVG(opl.product_net_revenue / GREATEST(opl.product_qty, 1)), 0) as avg_price
                FROM ' . esc_sql( $tables['order_product'] ) . ' opl
                JOIN ' . esc_sql( $wpdb->posts ) . ' p ON opl.product_id = p.ID
                JOIN ' . esc_sql( $tables['order_stats'] ) . ' os ON opl.order_id = os.order_id
                WHERE os.date_created >= %s AND os.date_created <= %s
                AND os.status IN (\'wc-completed\', \'wc-processing\')
                GROUP BY opl.product_id, p.post_title
                ORDER BY ' . esc_sql( $sort_by ) . ' ' . esc_sql( $order ) . '
                LIMIT %d',
                $range['from'] . ' 00:00:00',
                $range['to'] . ' 23:59:59',
                $limit
            ),
            ARRAY_A
        );
        // phpcs:enable WordPress.DB.PreparedSQL.NotPrepared

        $total_revenue = array_sum( array_column( $results, 'revenue' ) );

        $data = array();
        foreach ( $results as $row ) {
            $row['revenue']     = (float) $row['revenue'];
            $row['units_sold']  = (int) $row['units_sold'];
            $row['order_count'] = (int) $row['order_count'];
            $row['avg_price']   = (float) $row['avg_price'];
            $row['revenue_pct'] = $total_revenue > 0 ? round( ( $row['revenue'] / $total_revenue ) * 100, 1 ) : 0;
            $data[] = $row;
        }

        OSIWOO_Cache::osiwoo_set( 'product_performance', $cache_params, $data );
        return $data;
    }

    /**
     * Get profit margins for products.
     */
    public static function osiwoo_get_margins( array $range ): array {
        $cached = OSIWOO_Cache::osiwoo_get( 'product_margins', $range );
        if ( null !== $cached ) {
            return $cached;
        }

        global $wpdb;
        $tables = OSIWOO_Helpers::osiwoo_get_wc_tables();

        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT
                    opl.product_id,
                    p.post_title as product_name,
                    COALESCE(SUM(opl.product_qty), 0) as units_sold,
                    COALESCE(SUM(opl.product_net_revenue), 0) as revenue
                FROM " . esc_sql($tables['order_product']) . " opl
                JOIN {$wpdb->posts} p ON opl.product_id = p.ID
                JOIN " . esc_sql($tables['order_stats']) . " os ON opl.order_id = os.order_id
                WHERE os.date_created >= %s AND os.date_created <= %s
                AND os.status IN ('wc-completed', 'wc-processing')
                GROUP BY opl.product_id, p.post_title
                HAVING revenue > 0
                ORDER BY revenue DESC
                LIMIT 30",
                $range['from'] . ' 00:00:00',
                $range['to'] . ' 23:59:59'
            ),
            ARRAY_A
        );

        $data = array();
        foreach ( $results as $row ) {
            $product = wc_get_product( (int) $row['product_id'] );
            $cost    = 0.0;

            if ( $product ) {
                $cost = (float) $product->get_meta( '_osiwoo_cost' );
                if ( 0 === $cost ) {
                    $cost = (float) $product->get_meta( '_wc_cog_cost' );
                }
            }

            $revenue = (float) $row['revenue'];
            $total_cost   = $cost * (int) $row['units_sold'];
            $profit       = $revenue - $total_cost;
            $margin_pct   = $revenue > 0 ? ( $profit / $revenue ) * 100 : 0;

            $data[] = array(
                'product_id'   => (int) $row['product_id'],
                'product_name' => $row['product_name'],
                'revenue'      => $revenue,
                'cost_per_unit'=> $cost,
                'total_cost'   => $total_cost,
                'profit'       => $profit,
                'margin_pct'   => round( $margin_pct, 1 ),
                'units_sold'   => (int) $row['units_sold'],
            );
        }

        OSIWOO_Cache::osiwoo_set( 'product_margins', $range, $data );
        return $data;
    }

    /**
     * Get cross-sell / frequently bought together data.
     */
    public static function osiwoo_get_cross_sell( int $product_id = 0, int $limit = 20 ): array {
        $cache_params = compact( 'product_id', 'limit' );
        $cached = OSIWOO_Cache::osiwoo_get( 'product_cross_sell', $cache_params );
        if ( null !== $cached ) {
            return $cached;
        }

        global $wpdb;
        $tables = OSIWOO_Helpers::osiwoo_get_wc_tables();

        $order_items = $wpdb->get_results(
            "SELECT opl.order_id, opl.product_id
            FROM " . esc_sql($tables['order_product']) . " opl
            JOIN " . esc_sql($tables['order_stats']) . " os ON opl.order_id = os.order_id
            WHERE os.status IN ('wc-completed', 'wc-processing')
            AND opl.order_id IN (
                SELECT opl2.order_id
                FROM " . esc_sql($tables['order_product']) . " opl2
                JOIN " . esc_sql($tables['order_stats']) . " os2 ON opl2.order_id = os2.order_id
                WHERE os2.status IN ('wc-completed', 'wc-processing')
                GROUP BY opl2.order_id
                HAVING COUNT(*) >= 2
            )",
            ARRAY_A
        );

        $order_products = array();
        foreach ( $order_items as $item ) {
            $oid = (int) $item['order_id'];
            $pid = (int) $item['product_id'];
            if ( ! isset( $order_products[ $oid ] ) ) {
                $order_products[ $oid ] = array();
            }
            $order_products[ $oid ][] = $pid;
        }

        $pairs = array();
        foreach ( $order_products as $products ) {
            $unique = array_unique( $products );
            $count  = count( $unique );
            for ( $i = 0; $i < $count; $i++ ) {
                for ( $j = $i + 1; $j < $count; $j++ ) {
                    $pair = array( min( $unique[ $i ], $unique[ $j ] ), max( $unique[ $i ], $unique[ $j ] ) );
                    $key  = $pair[0] . '-' . $pair[1];
                    if ( ! isset( $pairs[ $key ] ) ) {
                        $pairs[ $key ] = array(
                            'product_ids' => $pair,
                            'count'       => 0,
                        );
                    }
                    $pairs[ $key ]['count']++;
                }
            }
        }

        uasort( $pairs, fn( $a, $b ) => $b['count'] <=> $a['count'] );
        $pairs = array_slice( $pairs, 0, $limit, true );

        $product_names = array();
        $data = array();
        foreach ( $pairs as $pair ) {
            foreach ( $pair['product_ids'] as $pid ) {
                if ( ! isset( $product_names[ $pid ] ) ) {
                    $product_names[ $pid ] = get_the_title( $pid );
                }
            }

            if ( $product_id > 0 && ! in_array( $product_id, $pair['product_ids'], true ) ) {
                continue;
            }

            $data[] = array(
                'product_1_id'   => $pair['product_ids'][0],
                'product_1_name' => $product_names[ $pair['product_ids'][0] ] ?? '',
                'product_2_id'   => $pair['product_ids'][1],
                'product_2_name' => $product_names[ $pair['product_ids'][1] ] ?? '',
                'times_bought'   => $pair['count'],
            );
        }

        OSIWOO_Cache::osiwoo_set( 'product_cross_sell', $cache_params, $data );
        return $data;
    }

    /**
     * Get ABC classification — products by revenue contribution.
     */
    public static function osiwoo_get_abc_classification( array $range ): array {
        $cached = OSIWOO_Cache::osiwoo_get( 'product_abc', $range );
        if ( null !== $cached ) {
            return $cached;
        }

        $products = self::osiwoo_get_performance( $range, 'revenue', 'desc', 500 );

        $total_revenue = array_sum( array_column( $products, 'revenue' ) );
        $cumulative    = 0.0;

        $data = array(
            'A' => array( 'products' => array(), 'revenue' => 0, 'count' => 0 ),
            'B' => array( 'products' => array(), 'revenue' => 0, 'count' => 0 ),
            'C' => array( 'products' => array(), 'revenue' => 0, 'count' => 0 ),
        );

        foreach ( $products as $product ) {
            $cumulative += $product['revenue'];
            $pct = $total_revenue > 0 ? ( $cumulative / $total_revenue ) * 100 : 100;

            $class = 'C';
            if ( $pct <= 80 ) {
                $class = 'A';
            } elseif ( $pct <= 95 ) {
                $class = 'B';
            }

            $data[ $class ]['products'][] = array(
                'product_id'   => $product['product_id'],
                'product_name' => $product['product_name'],
                'revenue'      => $product['revenue'],
                'cumulative_pct' => round( $pct, 1 ),
            );
            $data[ $class ]['revenue'] += $product['revenue'];
            $data[ $class ]['count']++;
        }

        foreach ( $data as $class => &$info ) {
            $info['revenue_pct'] = $total_revenue > 0 ? round( ( $info['revenue'] / $total_revenue ) * 100, 1 ) : 0;
        }

        OSIWOO_Cache::osiwoo_set( 'product_abc', $range, $data );
        return $data;
    }
}
