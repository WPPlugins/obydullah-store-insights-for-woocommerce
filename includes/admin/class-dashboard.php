<?php
/**
 * Dashboard rendering logic.
 *
 * @package ObydullahStoreInsights
 */

defined( 'ABSPATH' ) || exit;

class OSIWOO_Dashboard {

    public function osiwoo_get_overview_data( array $range ): array {
        $cached = OSIWOO_Cache::osiwoo_get( 'overview', $range );
        if ( null !== $cached ) {
            return $cached;
        }

        $sales     = OSIWOO_Sales_Analytics::osiwoo_get_summary( $range );
        $customers = OSIWOO_Customer_Analytics::osiwoo_get_summary( $range );

        $data = array(
            'sales'     => $sales,
            'customers' => $customers,
        );

        OSIWOO_Cache::osiwoo_set( 'overview', $range, $data );
        return $data;
    }

    public function osiwoo_get_tab_data( string $tab, array $range ): array {
        $cached = OSIWOO_Cache::osiwoo_get( $tab, $range );
        if ( null !== $cached ) {
            return $cached;
        }

        $data = match ( $tab ) {
            'overview'   => $this->osiwoo_get_overview_data( $range ),
            'sales'      => $this->osiwoo_get_sales_data( $range ),
            'customers'  => $this->osiwoo_get_customer_data( $range ),
            'inventory'  => $this->osiwoo_get_inventory_data( $range ),
            'products'   => $this->osiwoo_get_product_data( $range ),
            'insights'   => $this->osiwoo_get_insights_data( $range ),
            default      => array(),
        };

        OSIWOO_Cache::osiwoo_set( $tab, $range, $data );
        return $data;
    }

    private function osiwoo_get_sales_data( array $range ): array {
        return array(
            'summary'     => OSIWOO_Sales_Analytics::osiwoo_get_summary( $range ),
            'trend'       => OSIWOO_Sales_Analytics::osiwoo_get_trend( $range ),
            'comparison'  => OSIWOO_Sales_Analytics::osiwoo_get_comparison( $range ),
            'by_category' => OSIWOO_Sales_Analytics::osiwoo_get_by_category( $range ),
            'by_payment'  => OSIWOO_Sales_Analytics::osiwoo_get_by_payment( $range ),
        );
    }

    private function osiwoo_get_customer_data( array $range ): array {
        return array(
            'segments'    => OSIWOO_Customer_Analytics::osiwoo_get_segments( $range ),
            'ltv'         => OSIWOO_Customer_Analytics::osiwoo_get_ltv( $range ),
            'cohort'      => OSIWOO_Customer_Analytics::osiwoo_get_cohort( $range ),
            'geography'   => OSIWOO_Customer_Analytics::osiwoo_get_geography( $range ),
        );
    }

    private function osiwoo_get_inventory_data( array $range ): array {
        return array(
            'status'      => OSIWOO_Inventory_Analytics::osiwoo_get_status(),
            'reorder'     => OSIWOO_Inventory_Analytics::osiwoo_get_reorder_alerts(),
            'dead_stock'  => OSIWOO_Inventory_Analytics::osiwoo_get_dead_stock(),
            'velocity'    => OSIWOO_Inventory_Analytics::osiwoo_get_velocity( $range ),
        );
    }

    private function osiwoo_get_product_data( array $range ): array {
        return array(
            'performance' => OSIWOO_Product_Analytics::osiwoo_get_performance( $range ),
            'margins'     => OSIWOO_Product_Analytics::osiwoo_get_margins( $range ),
            'cross_sell'  => OSIWOO_Product_Analytics::osiwoo_get_cross_sell(),
            'abc'         => OSIWOO_Product_Analytics::osiwoo_get_abc_classification( $range ),
        );
    }

    private function osiwoo_get_insights_data( array $range ): array {
        return array(
            'insights' => OSIWOO_Business_Rules::osiwoo_evaluate_all( $range ),
        );
    }
}
