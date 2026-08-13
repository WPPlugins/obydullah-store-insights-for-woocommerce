<?php
/**
 * Individual report rendering.
 *
 * @package ObydullahStoreInsights
 */

defined( 'ABSPATH' ) || exit;

class OSIWOO_Reports {

    public function osiwoo_generate_csv( string $report, array $params ): void {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'Permission denied.', 'obydullah-store-insights-for-woocommerce' ) );
        }

        $range = array(
            'from' => isset( $params['date_from'] ) ? sanitize_text_field( wp_unslash( $params['date_from'] ) ) : gmdate( 'Y-m-d', strtotime( '-30 days' ) ),
            'to'   => isset( $params['date_to'] ) ? sanitize_text_field( wp_unslash( $params['date_to'] ) ) : gmdate( 'Y-m-d' ),
        );

        $data = $this->osiwoo_get_report_data( $report, $range );

        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename=osiwoo-' . sanitize_file_name( $report ) . '-' . $range['from'] . '-to-' . $range['to'] . '.csv' );

        $output = fopen( 'php://output', 'w' );

        if ( ! empty( $data['headers'] ) ) {
            fputcsv( $output, $data['headers'] );
        }

        if ( ! empty( $data['rows'] ) ) {
            foreach ( $data['rows'] as $row ) {
                fputcsv( $output, $row );
            }
        }

        fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
        exit;
    }

    private function osiwoo_get_report_data( string $report, array $range ): array {
        return match ( $report ) {
            'overview'  => $this->osiwoo_format_trend_csv( OSIWOO_Sales_Analytics::osiwoo_get_trend( $range ) ),
            'sales'     => $this->osiwoo_format_trend_csv( OSIWOO_Sales_Analytics::osiwoo_get_trend( $range ) ),
            'products'  => $this->osiwoo_format_csv_data( OSIWOO_Product_Analytics::osiwoo_get_performance( $range ) ),
            'customers' => $this->osiwoo_format_csv_data( OSIWOO_Customer_Analytics::osiwoo_get_segments( $range )['segments'] ),
            'inventory' => $this->osiwoo_format_csv_data( OSIWOO_Inventory_Analytics::osiwoo_get_reorder_alerts() ),
            'insights'  => $this->osiwoo_format_csv_data( OSIWOO_Business_Rules::osiwoo_evaluate_all( $range ) ),
            default     => array( 'headers' => array(), 'rows' => array() ),
        };
    }

    private function osiwoo_format_csv_data( array $items ): array {
        if ( empty( $items ) ) {
            return array( 'headers' => array(), 'rows' => array() );
        }

        $headers = array_keys( $items[0] );
        $rows    = array();

        foreach ( $items as $item ) {
            $row = array();
            foreach ( $headers as $header ) {
                $value = $item[ $header ] ?? '';
                $row[] = is_array( $value ) ? wp_json_encode( $value ) : $value;
            }
            $rows[] = $row;
        }

        return array(
            'headers' => $headers,
            'rows'    => $rows,
        );
    }

    private function osiwoo_format_trend_csv( array $trend ): array {
        if ( empty( $trend['labels'] ) ) {
            return array( 'headers' => array(), 'rows' => array() );
        }

        $rows    = array();
        $headers = array( 'date', 'revenue', 'orders', 'refunds', 'avg_order_value' );

        foreach ( $trend['labels'] as $i => $label ) {
            $rows[] = array(
                $label,
                $trend['revenues'][ $i ] ?? 0,
                $trend['orders'][ $i ] ?? 0,
                $trend['refunds'][ $i ] ?? 0,
                $trend['aov'][ $i ] ?? 0,
            );
        }

        return array(
            'headers' => $headers,
            'rows'    => $rows,
        );
    }
}
