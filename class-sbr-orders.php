<?php
defined( 'ABSPATH' ) || exit;

class SBR_Orders {

    public static function init() {
        add_filter( 'woocommerce_account_orders_columns',               array( __CLASS__, 'columns' ) );
        add_action( 'woocommerce_my_account_my_orders_column_order-products', array( __CLASS__, 'col_products' ) );
    }

    public static function columns( $cols ) {
        $new = array();
        foreach ( $cols as $k => $v ) {
            if ( $k === 'order-total' ) continue;
            $new[ $k ] = $v;
            if ( $k === 'order-status' ) {
                $new['order-products'] = 'পণ্য ও পরিমাণ';
            }
        }
        return $new;
    }

    public static function col_products( $order ) {
        $parts = array();
        foreach ( $order->get_items() as $item ) {
            $parts[] = esc_html( $item->get_name() ) . ' – ' . $item->get_quantity();
        }
        echo implode( '<br>', $parts );
    }

    public static function recent( $user_id, $limit = 5 ) {
        return wc_get_orders( array(
            'customer' => (int) $user_id,
            'limit'    => $limit,
            'orderby'  => 'date',
            'order'    => 'DESC',
        ) );
    }

    public static function product_summary( $order ) {
        $parts = array();
        foreach ( $order->get_items() as $item ) {
            $parts[] = esc_html( $item->get_name() ) . ' – ' . $item->get_quantity();
        }
        return ! empty( $parts ) ? implode( ', ', $parts ) : '—';
    }

    public static function status_badge( $status ) {
        $map = array(
            'completed'  => array( 'সম্পন্ন',   '#e6f4ea', '#1a7a1a' ),
            'processing' => array( 'প্রসেসিং',  '#fff3e0', '#e65100' ),
            'on-hold'    => array( 'অপেক্ষমাণ', '#e3f2fd', '#1565c0' ),
            'pending'    => array( 'পেন্ডিং',   '#f3e5f5', '#6a1b9a' ),
            'cancelled'  => array( 'বাতিল',     '#fce4ec', '#b71c1c' ),
            'refunded'   => array( 'রিফান্ড',   '#f5f5f5', '#616161' ),
        );
        return isset( $map[ $status ] ) ? $map[ $status ] : array( $status, '#f5f5f5', '#555' );
    }
}
