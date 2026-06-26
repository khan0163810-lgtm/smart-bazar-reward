<?php
defined( 'ABSPATH' ) || exit;

class SBR_Points {

    public static function init() {
        add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'earn_on_complete' ) );
        add_action( 'woocommerce_order_status_refunded',  array( __CLASS__, 'deduct_on_refund' ) );
        add_action( 'woocommerce_order_status_cancelled', array( __CLASS__, 'deduct_on_refund' ) );
    }

    public static function balance( $user_id ) {
        $user_id = (int) $user_id;
        if ( function_exists( 'mycred_get_users_balance' ) ) {
            return (int) mycred_get_users_balance( $user_id );
        }
        if ( class_exists( 'WC_Points_Rewards_Manager' ) ) {
            return (int) WC_Points_Rewards_Manager::get_users_points( $user_id );
        }
        $pts = get_user_meta( $user_id, '_wc_points_balance', true );
        if ( $pts !== '' && $pts !== false ) return (int) $pts;
        return self::_fallback_balance( $user_id );
    }

    public static function add( $user_id, $points, $ref = 'sbr_order', $order_id = 0, $note = '' ) {
        $user_id = (int) $user_id;
        $points  = (int) $points;
        if ( $points <= 0 ) return;
        if ( function_exists( 'mycred_add' ) ) {
            mycred_add( $ref, $user_id, $points, $note, $order_id );
        } else {
            self::_fallback_insert( $user_id, $points, $ref, $order_id, $note );
        }
    }

    public static function deduct( $user_id, $points, $ref = 'sbr_refund', $order_id = 0, $note = '' ) {
        $user_id = (int) $user_id;
        $points  = (int) $points;
        if ( $points <= 0 ) return;
        $bal = self::balance( $user_id );
        $pts = min( $points, $bal );
        if ( $pts <= 0 ) return;
        if ( function_exists( 'mycred_subtract' ) ) {
            mycred_subtract( $ref, $user_id, $pts, $note, $order_id );
        } else {
            self::_fallback_insert( $user_id, -$pts, $ref, $order_id, $note );
        }
    }

    public static function calculate( $total, $level ) {
        $total = (float) $total;
        if ( $level === 'gold' ) {
            $per100 = (int) get_option( 'sbr_earn_gold_per100', 3 );
            $base   = (int) floor( $total / 100 ) * $per100;
            $bonus  = ( $total >= 500 ) ? (int) floor( $total / 500 ) * (int) get_option( 'sbr_earn_gold_bonus500', 8 ) : 0;
        } elseif ( $level === 'silver' ) {
            $per100 = (int) get_option( 'sbr_earn_silver_per100', 2 );
            $base   = (int) floor( $total / 100 ) * $per100;
            $bonus  = ( $total >= 500 ) ? (int) floor( $total / 500 ) * (int) get_option( 'sbr_earn_silver_bonus500', 5 ) : 0;
        } else {
            $per100 = (int) get_option( 'sbr_earn_free_per100', 1 );
            $base   = (int) floor( $total / 100 ) * $per100;
            $bonus  = 0;
        }
        return $base + $bonus;
    }

    public static function pts_per_tk( $level ) {
        if ( $level === 'gold' )   return (int) get_option( 'sbr_redeem_gold_pts_per_tk',   4 );
        if ( $level === 'silver' ) return (int) get_option( 'sbr_redeem_silver_pts_per_tk', 5 );
        return (int) get_option( 'sbr_redeem_free_pts_per_tk', 10 );
    }

    public static function points_to_taka( $points, $level ) {
        $rate = self::pts_per_tk( $level );
        return $rate > 0 ? round( (int) $points / $rate, 2 ) : 0;
    }

    public static function min_redeem( $level ) {
        return self::pts_per_tk( $level );
    }

    public static function earn_on_complete( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) return;
        if ( $order->get_meta( '_sbr_pts_earned' ) ) return;
        $uid   = (int) $order->get_customer_id();
        if ( ! $uid ) return;
        $level = SBR_Membership::get_level( $uid );
        if ( $level === 'needs_sub' ) $level = 'free';
        $pts   = self::calculate( (float) $order->get_total(), $level );
        if ( $pts <= 0 ) return;
        self::add( $uid, $pts, 'sbr_order', (int) $order_id, 'Order #' . $order_id . ' সম্পন্ন' );
        $order->update_meta_data( '_sbr_pts_earned', $pts );
        $order->save();
        do_action( 'sbr_after_order_complete', $uid );
    }

    public static function deduct_on_refund( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) return;
        $uid    = (int) $order->get_customer_id();
        $earned = (int) $order->get_meta( '_sbr_pts_earned' );
        if ( $uid && $earned > 0 ) {
            self::deduct( $uid, $earned, 'sbr_refund', (int) $order_id, 'Refund Order #' . $order_id );
            $order->update_meta_data( '_sbr_pts_earned', 0 );
            $order->save();
        }
    }

    public static function to_words( $n ) {
        $n = (int) $n;
        if ( $n === 0 ) return 'শূন্য';
        $ones = array( '', 'এক', 'দুই', 'তিন', 'চার', 'পাঁচ', 'ছয়', 'সাত', 'আট', 'নয়',
                       'দশ', 'এগারো', 'বারো', 'তেরো', 'চৌদ্দ', 'পনেরো', 'ষোলো', 'সতেরো', 'আঠারো', 'উনিশ' );
        $tens = array( '', '', 'বিশ', 'ত্রিশ', 'চল্লিশ', 'পঞ্চাশ', 'ষাট', 'সত্তর', 'আশি', 'নব্বই' );
        $h    = array( '', 'একশত', 'দুইশত', 'তিনশত', 'চারশত', 'পাঁচশত', 'ছয়শত', 'সাতশত', 'আটশত', 'নয়শত' );
        $r = '';
        if ( $n >= 1000 ) { $r .= self::to_words( (int)( $n / 1000 ) ) . ' হাজার '; $n %= 1000; }
        if ( $n >= 100  ) { $r .= $h[ (int)( $n / 100 ) ] . ' '; $n %= 100; }
        if ( $n >= 20   ) { $r .= $tens[ (int)( $n / 10 ) ] . ' '; $n %= 10; }
        if ( $n > 0     ) $r .= $ones[ $n ];
        return trim( $r );
    }

    public static function history( $user_id, $limit = 20 ) {
        $user_id = (int) $user_id;
        if ( function_exists( 'mycred_get_users_history' ) ) {
            $log = mycred_get_users_history( $user_id, array( 'number' => $limit, 'order' => 'DESC' ) );
            if ( ! empty( $log->results ) ) return $log->results;
        }
        return self::_fallback_history( $user_id, $limit );
    }

    private static function _fallback_balance( $user_id ) {
        global $wpdb;
        $table = $wpdb->prefix . 'sbr_points';
        if ( $wpdb->get_var( "SHOW TABLES LIKE '$table'" ) !== $table ) return 0;
        return max( 0, (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COALESCE(SUM(points),0) FROM $table WHERE user_id=%d", $user_id
        ) ) );
    }

    private static function _fallback_insert( $uid, $pts, $src, $oid, $note ) {
        global $wpdb;
        $table = $wpdb->prefix . 'sbr_points';
        if ( $wpdb->get_var( "SHOW TABLES LIKE '$table'" ) !== $table ) {
            $wpdb->query( "CREATE TABLE IF NOT EXISTS $table (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT UNSIGNED NOT NULL,
                points INT NOT NULL DEFAULT 0,
                type VARCHAR(30) NOT NULL DEFAULT 'earn',
                source VARCHAR(50) NOT NULL DEFAULT 'order',
                order_id BIGINT UNSIGNED DEFAULT NULL,
                note VARCHAR(255) DEFAULT '',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY user_id (user_id)
            ) " . $wpdb->get_charset_collate() );
        }
        $wpdb->insert( $table, array(
            'user_id'  => $uid,
            'points'   => $pts,
            'type'     => $pts > 0 ? 'earn' : 'deduct',
            'source'   => $src,
            'order_id' => $oid ? $oid : null,
            'note'     => $note,
        ), array( '%d', '%d', '%s', '%s', '%d', '%s' ) );
    }

    private static function _fallback_history( $user_id, $limit ) {
        global $wpdb;
        $table = $wpdb->prefix . 'sbr_points';
        if ( $wpdb->get_var( "SHOW TABLES LIKE '$table'" ) !== $table ) return array();
        $results = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM $table WHERE user_id=%d ORDER BY created_at DESC LIMIT %d",
            $user_id, $limit
        ) );
        return $results ? $results : array();
    }
}
