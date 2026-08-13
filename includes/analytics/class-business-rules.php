<?php
/**
 * Business rules engine — automated insights and anomaly detection.
 *
 * @package ObydullahStoreInsights
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Caching via OSIWOO_Cache (transients)
class OSIWOO_Business_Rules {

    /**
     * Evaluate all rules and return insights.
     */
    public static function osiwoo_evaluate_all( array $range ): array {
        $cached = OSIWOO_Cache::osiwoo_get( 'business_insights', $range );
        if ( null !== $cached ) {
            return $cached;
        }

        $insights = array();
        $insights[] = self::osiwoo_rule_revenue_concentration( $range );
        $insights[] = self::osiwoo_rule_discount_dependency( $range );
        $insights[] = self::osiwoo_rule_dead_stock();
        $insights[] = self::osiwoo_rule_low_stock();
        $insights[] = self::osiwoo_rule_refund_spike( $range );
        $insights[] = self::osiwoo_rule_geographic_concentration( $range );
        $insights[] = self::osiwoo_rule_growth_deceleration( $range );
        $insights[] = self::osiwoo_rule_new_customer_decline( $range );
        $insights[] = self::osiwoo_rule_payment_gap( $range );
        $insights[] = self::osiwoo_rule_seasonal_trend( $range );

        $insights = array_filter( $insights, fn( $i ) => null !== $i );
        $insights = array_values( $insights );

        usort( $insights, function ( $a, $b ) {
            $order = array( 'critical' => 0, 'warning' => 1, 'info' => 2 );
            return $order[ $a['severity'] ] <=> $order[ $b['severity'] ];
        } );

        OSIWOO_Cache::osiwoo_set( 'business_insights', $range, $insights );
        return $insights;
    }

    /* ----------------------------------------------------------------
     * Rules
     * --------------------------------------------------------------- */

    private static function osiwoo_rule_revenue_concentration( array $range ): ?array {
        $products = OSIWOO_Product_Analytics::osiwoo_get_performance( $range, 'revenue', 'desc', 10 );
        $total    = array_sum( array_column( $products, 'revenue' ) );

        if ( $total <= 0 || count( $products ) < 3 ) {
            return null;
        }

        $top_3_revenue = $products[0]['revenue'] + $products[1]['revenue'] + $products[2]['revenue'];
        $concentration = ( $top_3_revenue / $total ) * 100;

        if ( $concentration < 50 ) {
            return null;
        }

        $severity = $concentration > 70 ? 'critical' : 'warning';

        return array(
            'rule_id'     => 'revenue_concentration',
            'severity'    => $severity,
            'title'       => __( 'Revenue Concentration Risk', 'obydullah-store-insights-for-woocommerce' ),
            'description' => sprintf(
                /* translators: 1: percentage, 2: product names */
                __( 'Your top 3 products account for %1$s%% of revenue. Top sellers: %2$s.', 'obydullah-store-insights-for-woocommerce' ),
                round( $concentration, 1 ),
                implode( ', ', array_slice( array_column( $products, 'product_name' ), 0, 3 ) )
            ),
            'action'      => __( 'Diversify your product offerings to reduce dependency on a few products.', 'obydullah-store-insights-for-woocommerce' ),
            'data'        => array(
                'concentration' => round( $concentration, 1 ),
                'top_products'  => array_slice( $products, 0, 3 ),
            ),
        );
    }

    private static function osiwoo_rule_discount_dependency( array $range ): ?array {
        global $wpdb;
        $tables = OSIWOO_Helpers::osiwoo_get_wc_tables();

        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT
                    opl.product_id,
                    p.post_title as product_name,
                    COUNT(DISTINCT opl.order_id) as total_orders,
                    COUNT(DISTINCT CASE WHEN ocp.coupon_id > 0 THEN opl.order_id END) as coupon_orders
                FROM " . esc_sql($tables['order_product']) . " opl
                JOIN {$wpdb->posts} p ON opl.product_id = p.ID
                JOIN " . esc_sql($tables['order_stats']) . " os ON opl.order_id = os.order_id
                LEFT JOIN " . esc_sql($tables['order_coupon']) . " ocp ON opl.order_id = ocp.order_id
                WHERE os.date_created >= %s AND os.date_created <= %s
                AND os.status IN ('wc-completed', 'wc-processing')
                GROUP BY opl.product_id, p.post_title
                HAVING total_orders >= 10
                ORDER BY (coupon_orders / total_orders) DESC
                LIMIT 5",
                $range['from'] . ' 00:00:00',
                $range['to'] . ' 23:59:59'
            ),
            ARRAY_A
        );

        $high_coupon = array();
        foreach ( $results as $row ) {
            $total   = (int) $row['total_orders'];
            $coupons = (int) $row['coupon_orders'];
            $rate    = $total > 0 ? ( $coupons / $total ) * 100 : 0;

            if ( $rate > 40 ) {
                $high_coupon[] = array(
                    'product_name' => $row['product_name'],
                    'coupon_rate'  => round( $rate, 1 ),
                );
            }
        }

        if ( empty( $high_coupon ) ) {
            return null;
        }

        $names = wp_list_pluck( $high_coupon, 'product_name' );

        return array(
            'rule_id'     => 'discount_dependency',
            'severity'    => 'warning',
            'title'       => __( 'High Discount Dependency', 'obydullah-store-insights-for-woocommerce' ),
            'description' => sprintf(
                /* translators: %s: product names */
                __( 'These products are heavily dependent on coupons: %s.', 'obydullah-store-insights-for-woocommerce' ),
                implode( ', ', $names )
            ),
            'action'      => __( 'Consider reducing coupon dependency to improve margins.', 'obydullah-store-insights-for-woocommerce' ),
            'data'        => $high_coupon,
        );
    }

    private static function osiwoo_rule_dead_stock(): ?array {
        $dead = OSIWOO_Inventory_Analytics::osiwoo_get_dead_stock( 60 );

        if ( empty( $dead ) ) {
            return null;
        }

        $total_value = array_sum( array_column( $dead, 'value_at_risk' ) );
        $count       = count( $dead );

        return array(
            'rule_id'     => 'dead_stock',
            'severity'    => $count > 10 ? 'critical' : 'warning',
            'title'       => __( 'Dead Stock Detected', 'obydullah-store-insights-for-woocommerce' ),
            'description' => sprintf(
                /* translators: 1: product count, 2: total value */
                __( '%1$d products have had no sales in 60+ days, with %2$s in stock value at risk.', 'obydullah-store-insights-for-woocommerce' ),
                $count,
                wc_price( $total_value )
            ),
            'action'      => __( 'Consider running a promotion or clearance for these products.', 'obydullah-store-insights-for-woocommerce' ),
            'data'        => array(
                'count'      => $count,
                'total_value'=> $total_value,
                'products'   => array_slice( $dead, 0, 10 ),
            ),
        );
    }

    private static function osiwoo_rule_low_stock(): ?array {
        $alerts = OSIWOO_Inventory_Analytics::osiwoo_get_reorder_alerts();

        if ( empty( $alerts ) ) {
            return null;
        }

        $critical = array_filter( $alerts, fn( $a ) => 'critical' === $a['severity'] );
        $count    = count( $critical );

        if ( 0 === $count ) {
            return null;
        }

        $names = wp_list_pluck( array_slice( $critical, 0, 5 ), 'product_name' );

        return array(
            'rule_id'     => 'low_stock',
            'severity'    => 'critical',
            'title'       => __( 'Critical Low Stock', 'obydullah-store-insights-for-woocommerce' ),
            'description' => sprintf(
                /* translators: 1: count, 2: product names */
                __( '%1$d products have less than 7 days of supply remaining: %2$s.', 'obydullah-store-insights-for-woocommerce' ),
                $count,
                implode( ', ', $names )
            ),
            'action'      => __( 'Reorder immediately to avoid stockouts.', 'obydullah-store-insights-for-woocommerce' ),
            'data'        => $critical,
        );
    }

    private static function osiwoo_rule_refund_spike( array $range ): ?array {
        global $wpdb;
        $tables = OSIWOO_Helpers::osiwoo_get_wc_tables();

        $current = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT
                    COUNT(*) as total_orders,
                    COALESCE(SUM(0), 0) as total_refunds
                FROM " . esc_sql($tables['order_stats']) . "
                WHERE date_created >= %s AND date_created <= %s
                AND status IN ('wc-completed', 'wc-processing', 'wc-refunded')",
                $range['from'] . ' 00:00:00',
                $range['to'] . ' 23:59:59'
            ),
            ARRAY_A
        );

        $prev = self::osiwoo_get_prev_range_data( $range );

        $current_rate = ( (int) $current['total_orders'] > 0 )
            ? ( (float) $current['total_refunds'] / ( (float) $current['total_refunds'] + (float) $current['total_orders'] ) ) * 100
            : 0;
        $prev_rate = $prev['refund_rate'];

        if ( $prev_rate <= 0 || $current_rate <= $prev_rate ) {
            return null;
        }

        $spike = ( ( $current_rate - $prev_rate ) / $prev_rate ) * 100;

        if ( $spike < 100 ) {
            return null;
        }

        return array(
            'rule_id'     => 'refund_spike',
            'severity'    => 'warning',
            'title'       => __( 'Refund Rate Spike', 'obydullah-store-insights-for-woocommerce' ),
            'description' => sprintf(
                /* translators: 1: current rate, 2: previous rate */
                __( 'Refund rate increased to %1$s%% (was %2$s%% in previous period).', 'obydullah-store-insights-for-woocommerce' ),
                round( $current_rate, 1 ),
                round( $prev_rate, 1 )
            ),
            'action'      => __( 'Investigate recent orders for quality or fulfillment issues.', 'obydullah-store-insights-for-woocommerce' ),
            'data'        => array(
                'current_rate' => round( $current_rate, 1 ),
                'prev_rate'    => round( $prev_rate, 1 ),
                'spike_pct'    => round( $spike, 1 ),
            ),
        );
    }

    private static function osiwoo_rule_geographic_concentration( array $range ): ?array {
        $geo = OSIWOO_Customer_Analytics::osiwoo_get_geography( $range );

        if ( empty( $geo ) ) {
            return null;
        }

        $top = $geo[0];
        if ( $top['percentage'] < 60 ) {
            return null;
        }

        return array(
            'rule_id'     => 'geographic_concentration',
            'severity'    => 'warning',
            'title'       => __( 'Geographic Concentration', 'obydullah-store-insights-for-woocommerce' ),
            'description' => sprintf(
                /* translators: 1: country, 2: percentage */
                __( '%1$s accounts for %2$s%% of revenue. Consider expanding to other markets.', 'obydullah-store-insights-for-woocommerce' ),
                $top['country'],
                $top['percentage']
            ),
            'action'      => __( 'Diversify into new geographic markets to reduce risk.', 'obydullah-store-insights-for-woocommerce' ),
            'data'        => array(
                'top_country'    => $top['country'],
                'top_percentage' => $top['percentage'],
                'geography'      => array_slice( $geo, 0, 5 ),
            ),
        );
    }

    private static function osiwoo_rule_growth_deceleration( array $range ): ?array {
        global $wpdb;
        $tables = OSIWOO_Helpers::osiwoo_get_wc_tables();

        $monthly = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT
                    DATE_FORMAT(date_created, '%%Y-%%m') as month,
                    COALESCE(SUM(net_total), 0) as revenue
                FROM " . esc_sql($tables['order_stats']) . "
                WHERE date_created >= DATE_SUB(%s, INTERVAL 6 MONTH)
                AND date_created <= %s
                AND status IN ('wc-completed', 'wc-processing')
                GROUP BY DATE_FORMAT(date_created, '%%Y-%%m')
                ORDER BY month ASC",
                $range['to'] . ' 00:00:00',
                $range['to'] . ' 23:59:59'
            ),
            ARRAY_A
        );

        if ( count( $monthly ) < 4 ) {
            return null;
        }

        $growth_rates = array();
        for ( $i = 1; $i < count( $monthly ); $i++ ) {
            $prev_rev = (float) $monthly[ $i - 1 ]['revenue'];
            $curr_rev = (float) $monthly[ $i ]['revenue'];
            if ( $prev_rev > 0 ) {
                $growth_rates[] = ( ( $curr_rev - $prev_rev ) / $prev_rev ) * 100;
            }
        }

        $last_3 = array_slice( $growth_rates, -3 );
        if ( count( $last_3 ) < 3 ) {
            return null;
        }

        $declining = $last_3[0] > $last_3[1] && $last_3[1] > $last_3[2] && $last_3[2] < 0;

        if ( ! $declining ) {
            return null;
        }

        return array(
            'rule_id'     => 'growth_deceleration',
            'severity'    => 'warning',
            'title'       => __( 'Revenue Growth Declining', 'obydullah-store-insights-for-woocommerce' ),
            'description' => sprintf(
                /* translators: %s: growth rates */
                __( 'Revenue growth has been declining for 3 consecutive months (%s%%).', 'obydullah-store-insights-for-woocommerce' ),
                implode( ', ', array_map( fn( $r ) => round( $r, 1 ) . '%', $last_3 ) )
            ),
            'action'      => __( 'Review marketing strategies and customer acquisition channels.', 'obydullah-store-insights-for-woocommerce' ),
            'data'        => array(
                'growth_rates' => array_map( 'floatval', $growth_rates ),
                'months'       => wp_list_pluck( $monthly, 'month' ),
            ),
        );
    }

    private static function osiwoo_rule_new_customer_decline( array $range ): ?array {
        global $wpdb;
        $tables = OSIWOO_Helpers::osiwoo_get_wc_tables();

        $monthly = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT
                    DATE_FORMAT(first_order, '%%Y-%%m') as month,
                    COUNT(DISTINCT customer_id) as new_customers
                FROM " . esc_sql($tables['customer_lookup']) . "
                WHERE first_order >= DATE_SUB(%s, INTERVAL 4 MONTH)
                AND first_order <= %s
                AND customer_id > 0
                GROUP BY DATE_FORMAT(first_order, '%%Y-%%m')
                ORDER BY month ASC",
                $range['to'],
                $range['to']
            ),
            ARRAY_A
        );

        if ( count( $monthly ) < 3 ) {
            return null;
        }

        $counts = array_column( $monthly, 'new_customers' );
        $last_3 = array_slice( $counts, -3 );
        $declining = $last_3[0] > $last_3[1] && $last_3[1] > $last_3[2];

        if ( ! $declining ) {
            return null;
        }

        $decline_pct = $last_3[0] > 0
            ? round( ( ( $last_3[2] - $last_3[0] ) / $last_3[0] ) * 100, 1 )
            : 0;

        return array(
            'rule_id'     => 'new_customer_decline',
            'severity'    => 'warning',
            'title'       => __( 'Declining New Customers', 'obydullah-store-insights-for-woocommerce' ),
            'description' => sprintf(
                /* translators: 1: decline percentage, 2: monthly counts */
                __( 'New customer acquisition has declined by %1$s%% over the last 3 months (%2$s).', 'obydullah-store-insights-for-woocommerce' ),
                abs( $decline_pct ),
                implode( ' > ', $last_3 )
            ),
            'action'      => __( 'Review marketing spend and customer acquisition channels.', 'obydullah-store-insights-for-woocommerce' ),
            'data'        => array(
                'months'         => wp_list_pluck( $monthly, 'month' ),
                'new_customers'  => $counts,
                'decline_pct'    => $decline_pct,
            ),
        );
    }

    private static function osiwoo_rule_payment_gap( array $range ): ?array {
        $payment = OSIWOO_Sales_Analytics::osiwoo_get_by_payment( $range );

        if ( count( $payment ) < 2 ) {
            return null;
        }

        global $wpdb;
        $tables = OSIWOO_Helpers::osiwoo_get_wc_tables();

        $gaps = array();
        foreach ( $payment as $method ) {
            $completed = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT COUNT(*)
                    FROM " . esc_sql($tables['order_stats']) . " os
                    LEFT JOIN {$wpdb->prefix}postmeta pm ON os.order_id = pm.post_id AND pm.meta_key = '_payment_method'
                    WHERE os.date_created >= %s AND os.date_created <= %s
                        AND pm.meta_value = %s
                    AND os.status IN ('wc-completed', 'wc-processing')",
                    $range['from'] . ' 00:00:00',
                    $range['to'] . ' 23:59:59',
                    $method['payment_method']
                )
            );

            $total = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT COUNT(*)
                    FROM " . esc_sql($tables['order_stats']) . " os
                    LEFT JOIN {$wpdb->prefix}postmeta pm ON os.order_id = pm.post_id AND pm.meta_key = '_payment_method'
                    WHERE os.date_created >= %s AND os.date_created <= %s
                        AND pm.meta_value = %s",
                    $range['from'] . ' 00:00:00',
                    $range['to'] . ' 23:59:59',
                    $method['payment_method']
                )
            );

            $rate = $total > 0 ? ( (int) $completed / (int) $total ) * 100 : 0;
            if ( $rate < 50 && (int) $total >= 5 ) {
                $gaps[] = array(
                    'payment_method'    => $method['payment_method'],
                    'completion_rate'   => round( $rate, 1 ),
                    'total_orders'      => (int) $total,
                );
            }
        }

        if ( empty( $gaps ) ) {
            return null;
        }

        return array(
            'rule_id'     => 'payment_gap',
            'severity'    => 'info',
            'title'       => __( 'Payment Method Completion Gap', 'obydullah-store-insights-for-woocommerce' ),
            'description' => sprintf(
                /* translators: %s: payment methods */
                __( 'Some payment methods have low completion rates: %s.', 'obydullah-store-insights-for-woocommerce' ),
                implode( ', ', wp_list_pluck( $gaps, 'payment_method' ) )
            ),
            'action'      => __( 'Review payment gateway configuration and test checkout flow.', 'obydullah-store-insights-for-woocommerce' ),
            'data'        => $gaps,
        );
    }

    private static function osiwoo_rule_seasonal_trend( array $range ): ?array {
        global $wpdb;
        $tables = OSIWOO_Helpers::osiwoo_get_wc_tables();

        $monthly = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT
                    opl.product_id,
                    p.post_title as product_name,
                    DATE_FORMAT(os.date_created, '%%Y-%%m') as month,
                    SUM(opl.product_qty) as units
                FROM " . esc_sql($tables['order_product']) . " opl
                JOIN {$wpdb->posts} p ON opl.product_id = p.ID
                JOIN " . esc_sql($tables['order_stats']) . " os ON opl.order_id = os.order_id
                WHERE os.date_created >= DATE_SUB(%s, INTERVAL 12 MONTH)
                AND os.date_created <= %s
                AND os.status IN ('wc-completed', 'wc-processing')
                GROUP BY opl.product_id, p.post_title, DATE_FORMAT(os.date_created, '%%Y-%%m')
                HAVING units > 0",
                $range['from'] . ' 00:00:00',
                $range['to'] . ' 23:59:59'
            ),
            ARRAY_A
        );

        $product_monthly = array();
        foreach ( $monthly as $row ) {
            $pid = (int) $row['product_id'];
            if ( ! isset( $product_monthly[ $pid ] ) ) {
                $product_monthly[ $pid ] = array(
                    'product_name' => $row['product_name'],
                    'months'       => array(),
                );
            }
            $product_monthly[ $pid ]['months'][ $row['month'] ] = (int) $row['units'];
        }

        $seasonal = array();
        foreach ( $product_monthly as $pid => $data ) {
            if ( count( $data['months'] ) < 4 ) {
                continue;
            }
            $values = array_values( $data['months'] );
            $mean   = array_sum( $values ) / count( $values );
            $stddev = OSIWOO_Helpers::osiwoo_compute_stddev( $values );

            if ( $stddev > 0 && ( $stddev / max( $mean, 1 ) ) > 0.5 ) {
                $seasonal[] = array(
                    'product_id'    => $pid,
                    'product_name'  => $data['product_name'],
                    'monthly_data'  => $data['months'],
                    'cv'            => round( ( $stddev / max( $mean, 1 ) ) * 100, 1 ),
                );
            }
        }

        if ( empty( $seasonal ) ) {
            return null;
        }

        usort( $seasonal, fn( $a, $b ) => $b['cv'] <=> $a['cv'] );

        $names = wp_list_pluck( array_slice( $seasonal, 0, 3 ), 'product_name' );

        return array(
            'rule_id'     => 'seasonal_trend',
            'severity'    => 'info',
            'title'       => __( 'Seasonal Demand Patterns', 'obydullah-store-insights-for-woocommerce' ),
            'description' => sprintf(
                /* translators: %s: product names */
                __( 'Products with seasonal demand patterns detected: %s. Consider planning inventory accordingly.', 'obydullah-store-insights-for-woocommerce' ),
                implode( ', ', $names )
            ),
            'action'      => __( 'Plan marketing campaigns and inventory around seasonal peaks.', 'obydullah-store-insights-for-woocommerce' ),
            'data'        => array_slice( $seasonal, 0, 5 ),
        );
    }

    /* ----------------------------------------------------------------
     * Helpers
     * --------------------------------------------------------------- */

    private static function osiwoo_get_prev_range_data( array $range ): array {
        global $wpdb;
        $tables = OSIWOO_Helpers::osiwoo_get_wc_tables();

        $prev_from = gmdate( 'Y-m-d', strtotime( $range['from'] ) - ( strtotime( $range['to'] ) - strtotime( $range['from'] ) ) - DAY_IN_SECONDS );
        $prev_to   = gmdate( 'Y-m-d', strtotime( $range['from'] ) - DAY_IN_SECONDS );

        $result = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT
                    COUNT(*) as total_orders,
                    COALESCE(SUM(0), 0) as total_refunds
                FROM " . esc_sql($tables['order_stats']) . "
                WHERE date_created >= %s AND date_created <= %s
                AND status IN ('wc-completed', 'wc-processing', 'wc-refunded')",
                $prev_from . ' 00:00:00',
                $prev_to . ' 23:59:59'
            ),
            ARRAY_A
        );

        $total  = (int) $result['total_orders'] + (float) $result['total_refunds'];
        $refund = (float) $result['total_refunds'];

        return array(
            'total_orders' => $total,
            'refund_rate'  => $total > 0 ? ( $refund / $total ) * 100 : 0,
        );
    }
}
