<?php
/**
 * Customer analytics — RFM, LTV, cohorts, geography.
 *
 * @package ObydullahStoreInsights
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Caching via OSIWOO_Cache (transients)
class OSIWOO_Customer_Analytics {

    /**
     * Get summary metrics.
     */
    public static function osiwoo_get_summary( array $range ): array {
        global $wpdb;
        $tables = OSIWOO_Helpers::osiwoo_get_wc_tables();

        $result = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT
                    COUNT(DISTINCT customer_id) as total_customers,
                    COUNT(DISTINCT CASE WHEN total_orders > 1 THEN customer_id END) as repeat_customers,
                    COALESCE(AVG(total_spend), 0) as avg_ltv
                FROM " . esc_sql($tables['customer_lookup']) . "
                WHERE last_order >= %s AND last_order <= %s",
                $range['from'],
                $range['to']
            ),
            ARRAY_A
        );

        $total_customers  = (int) ( $result['total_customers'] ?? 0 );
        $repeat_customers = (int) ( $result['repeat_customers'] ?? 0 );
        $repeat_rate      = $total_customers > 0
            ? ( $repeat_customers / $total_customers ) * 100
            : 0;

        return array(
            'total_customers'  => $total_customers,
            'repeat_customers' => $repeat_customers,
            'repeat_rate'      => (float) $repeat_rate,
            'avg_ltv'          => (float) $result['avg_ltv'],
        );
    }

    /**
     * RFM segmentation — Recency, Frequency, Monetary.
     */
    public static function osiwoo_get_segments( array $range ): array {
        $cached = OSIWOO_Cache::osiwoo_get( 'customer_segments', $range );
        if ( null !== $cached ) {
            return $cached;
        }

        global $wpdb;
        $tables = OSIWOO_Helpers::osiwoo_get_wc_tables();
        $now    = current_time( 'mysql' );

        $customers = $wpdb->get_results(
            "SELECT
                customer_id,
                COALESCE(total_orders, 0) as order_count,
                COALESCE(total_spend, 0) as total_spend,
                last_order
            FROM " . esc_sql($tables['customer_lookup']) . "
            WHERE customer_id > 0",
            ARRAY_A
        );

        $segment_counts = array(
            'Champions'      => 0,
            'Loyal'          => 0,
            'Promising'      => 0,
            'New'            => 0,
            'At Risk'        => 0,
            'Need Attention' => 0,
            'Hibernating'    => 0,
            'Lost'           => 0,
        );

        $total_customers = count( $customers );

        foreach ( $customers as $customer ) {
            $recency_days = $customer['last_order']
                ? (int) ( ( strtotime( $now ) - strtotime( $customer['last_order'] ) ) / DAY_IN_SECONDS )
                : 9999;
            $frequency = (int) $customer['order_count'];
            $monetary  = (float) $customer['total_spend'];

            $r_score = self::osiwoo_score_recency( $recency_days );
            $f_score = self::osiwoo_score_frequency( $frequency );
            $m_score = self::osiwoo_score_monetary( $monetary );

            $segment = self::osiwoo_assign_segment( $r_score, $f_score, $m_score );
            $segment_counts[ $segment ]++;
        }

        $data = array(
            'total_customers' => $total_customers,
            'segments'        => array(),
        );

        foreach ( $segment_counts as $name => $count ) {
            $data['segments'][] = array(
                'segment'    => $name,
                'count'      => $count,
                'percentage' => $total_customers > 0 ? round( ( $count / $total_customers ) * 100, 1 ) : 0,
            );
        }

        $new_customers = 0;
        $returning_customers = 0;
        foreach ( $customers as $customer ) {
            if ( (int) $customer['order_count'] <= 1 ) {
                $new_customers++;
            } else {
                $returning_customers++;
            }
        }

        $data['new_vs_returning'] = array(
            array( 'type' => 'New',          'count' => $new_customers ),
            array( 'type' => 'Returning',    'count' => $returning_customers ),
        );

        OSIWOO_Cache::osiwoo_set( 'customer_segments', $range, $data );
        return $data;
    }

    /**
     * Customer Lifetime Value analysis.
     */
    public static function osiwoo_get_ltv( array $range ): array {
        $cached = OSIWOO_Cache::osiwoo_get( 'customer_ltv', $range );
        if ( null !== $cached ) {
            return $cached;
        }

        global $wpdb;
        $tables = OSIWOO_Helpers::osiwoo_get_wc_tables();

        $result = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT
                    COUNT(DISTINCT cl.customer_id) as total_customers,
                    COALESCE(AVG(cl.total_spend), 0) as avg_ltv,
                    COALESCE(AVG(cl.total_orders), 0) as avg_orders,
                    COALESCE(AVG(cl.total_spend / GREATEST(cl.total_orders, 1)), 0) as avg_order_value,
                    COALESCE(MIN(cl.total_spend), 0) as min_ltv,
                    COALESCE(MAX(cl.total_spend), 0) as max_ltv,
                    COALESCE(SUM(cl.total_spend), 0) as total_revenue
                FROM " . esc_sql($tables['customer_lookup']) . " cl
                WHERE cl.last_order >= %s AND cl.last_order <= %s
                AND cl.customer_id > 0",
                $range['from'],
                $range['to']
            ),
            ARRAY_A
        );

        $ltv_ranges = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT
                    CASE
                        WHEN total_spend < 50 THEN 'Under $50'
                        WHEN total_spend < 100 THEN '$50-$100'
                        WHEN total_spend < 250 THEN '$100-$250'
                        WHEN total_spend < 500 THEN '$250-$500'
                        WHEN total_spend < 1000 THEN '$500-$1000'
                        ELSE '$1000+'
                    END as ltv_range,
                    COUNT(*) as customer_count
                FROM " . esc_sql($tables['customer_lookup']) . "
                WHERE last_order >= %s AND last_order <= %s
                AND customer_id > 0
                GROUP BY ltv_range
                ORDER BY MIN(total_spend) ASC",
                $range['from'],
                $range['to']
            ),
            ARRAY_A
        );

        $data = array(
            'summary' => array(
                'total_customers' => (int) ( $result['total_customers'] ?? 0 ),
                'avg_ltv'         => (float) ( $result['avg_ltv'] ?? 0 ),
                'avg_orders'      => (float) ( $result['avg_orders'] ?? 0 ),
                'avg_order_value' => (float) ( $result['avg_order_value'] ?? 0 ),
                'min_ltv'         => (float) ( $result['min_ltv'] ?? 0 ),
                'max_ltv'         => (float) ( $result['max_ltv'] ?? 0 ),
                'total_revenue'   => (float) ( $result['total_revenue'] ?? 0 ),
            ),
            'distribution' => $ltv_ranges,
        );

        OSIWOO_Cache::osiwoo_set( 'customer_ltv', $range, $data );
        return $data;
    }

    /**
     * Cohort retention analysis.
     */
    public static function osiwoo_get_cohort(): array {
        $cached = OSIWOO_Cache::osiwoo_get( 'customer_cohort', array() );
        if ( null !== $cached ) {
            return $cached;
        }

        global $wpdb;
        $tables = OSIWOO_Helpers::osiwoo_get_wc_tables();

        $customers = $wpdb->get_results(
            "SELECT
                customer_id,
                DATE_FORMAT(first_order, '%Y-%m') as cohort_month,
                DATE_FORMAT(last_order, '%Y-%m') as last_order_month
            FROM " . esc_sql($tables['customer_lookup']) . "
            WHERE customer_id > 0
            AND first_order IS NOT NULL",
            ARRAY_A
        );

        $cohorts = array();
        foreach ( $customers as $customer ) {
            $cohort = $customer['cohort_month'];
            if ( ! isset( $cohorts[ $cohort ] ) ) {
                $cohorts[ $cohort ] = array(
                    'customers' => array(),
                );
            }
            $cohorts[ $cohort ]['customers'][] = $customer['customer_id'];
        }

        krsort( $cohorts );

        $max_months = 12;
        $output     = array();

        foreach ( $cohorts as $cohort_month => $data ) {
            $cohort_size = count( $data['customers'] );

            $sql_params  = array();
            $ph_parts    = array();
            foreach ( $data['customers'] as $cid ) {
                $ph_parts[]    = '%d';
                $sql_params[]  = $cid;
            }
            $in_sql      = ! empty( $ph_parts ) ? implode( ',', $ph_parts ) : '0';
            $retention   = array();

            for ( $m = 0; $m <= $max_months; $m++ ) {
                $month_start = gmdate( 'Y-m-d', strtotime( $cohort_month . '-01 +' . $m . ' months' ) );
                $month_end   = gmdate( 'Y-m-d', strtotime( $month_start . ' +1 month' ) );

                $sql_params[] = $month_start;
                $sql_params[] = $month_end;

                // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Dynamic IN() placeholders built at runtime
                $active = (int) $wpdb->get_var(
                    $wpdb->prepare(
                        "SELECT COUNT(DISTINCT customer_id)
                        FROM " . esc_sql($tables['order_stats']) . "
                        WHERE customer_id IN ($in_sql)
                        AND date_created >= %s AND date_created < %s
                        AND status IN ('wc-completed', 'wc-processing')",
                        $sql_params
                    )
                );
                // phpcs:enable
                $retention[ $m ] = $cohort_size > 0 ? round( ( $active / $cohort_size ) * 100, 1 ) : 0;

                array_pop( $sql_params );
                array_pop( $sql_params );
            }

            $output[] = array(
                'cohort_month' => $cohort_month,
                'size'         => $cohort_size,
                'retention'    => $retention,
            );
        }

        OSIWOO_Cache::osiwoo_set( 'customer_cohort', array(), $output );
        return $output;
    }

    /**
     * Geographic breakdown.
     */
    public static function osiwoo_get_geography( array $range ): array {
        $cached = OSIWOO_Cache::osiwoo_get( 'customer_geography', $range );
        if ( null !== $cached ) {
            return $cached;
        }

        global $wpdb;
        $tables = OSIWOO_Helpers::osiwoo_get_wc_tables();

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Cached via OSIWOO_Cache above
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT
                    COALESCE(cl.country, 'unknown') as country,
                    COUNT(DISTINCT os.order_id) as order_count,
                    COALESCE(SUM(os.net_total), 0) as revenue,
                    COUNT(DISTINCT cl.customer_id) as customer_count
                FROM " . esc_sql($tables['order_stats']) . " os
                JOIN " . esc_sql($tables['customer_lookup']) . " cl ON os.customer_id = cl.customer_id
                WHERE os.date_created >= %s AND os.date_created <= %s
                AND os.status IN ('wc-completed', 'wc-processing')
                AND os.customer_id > 0
                GROUP BY cl.country
                ORDER BY revenue DESC
                LIMIT 20",
                $range['from'] . ' 00:00:00',
                $range['to'] . ' 23:59:59'
            ),
            ARRAY_A
        );

        $total_revenue = array_sum( array_column( $results, 'revenue' ) );

        $data = array();
        foreach ( $results as $row ) {
            $row['revenue']    = (float) $row['revenue'];
            $row['percentage'] = $total_revenue > 0 ? round( ( $row['revenue'] / $total_revenue ) * 100, 1 ) : 0;
            $data[] = $row;
        }

        OSIWOO_Cache::osiwoo_set( 'customer_geography', $range, $data );
        return $data;
    }

    /* ----------------------------------------------------------------
     * RFM Scoring Helpers
     * --------------------------------------------------------------- */

    private static function osiwoo_score_recency( int $days ): int {
        if ( $days <= 30 ) {
            return 5;
        }
        if ( $days <= 90 ) {
            return 4;
        }
        if ( $days <= 180 ) {
            return 3;
        }
        if ( $days <= 365 ) {
            return 2;
        }
        return 1;
    }

    private static function osiwoo_score_frequency( int $orders ): int {
        if ( $orders >= 10 ) {
            return 5;
        }
        if ( $orders >= 5 ) {
            return 4;
        }
        if ( $orders >= 3 ) {
            return 3;
        }
        if ( $orders >= 2 ) {
            return 2;
        }
        return 1;
    }

    private static function osiwoo_score_monetary( float $spend ): int {
        if ( $spend >= 1000 ) {
            return 5;
        }
        if ( $spend >= 500 ) {
            return 4;
        }
        if ( $spend >= 200 ) {
            return 3;
        }
        if ( $spend >= 50 ) {
            return 2;
        }
        return 1;
    }

    private static function osiwoo_assign_segment( int $r, int $f, int $m ): string {
        if ( $r >= 4 && $f >= 4 && $m >= 4 ) {
            return 'Champions';
        }
        if ( $r >= 3 && $f >= 3 && $m >= 3 ) {
            return 'Loyal';
        }
        if ( $r >= 4 && $f <= 1 && $m >= 2 ) {
            return 'Promising';
        }
        if ( $r >= 4 && $f <= 1 ) {
            return 'New';
        }
        if ( $r <= 2 && $f >= 3 && $m >= 3 ) {
            return 'At Risk';
        }
        if ( $r == 3 && $f >= 2 ) {
            return 'Need Attention';
        }
        if ( $r <= 2 && $f >= 1 ) {
            return 'Hibernating';
        }
        return 'Lost';
    }
}
