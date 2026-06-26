<?php
defined( 'ABSPATH' ) || exit;

class SBR_Membership {

    // PHP 7.4 compatible — no typed properties
    private static $order_cache = array();
    private static $level_cache = array();

    public static function init() {}

    public static function tiers() {
        return array(
            'free' => array(
                'label'  => 'ফ্রি',
                'emoji'  => '🆓',
                'color'  => '#6c757d',
                'price'  => 0,
                'have'   => array(),
                'locked' => array(),
            ),
            'silver' => array(
                'label'  => 'সিলভার',
                'emoji'  => '🥈',
                'color'  => '#2e8b2e',
                'header' => '#2e8b2e',
                'price'  => (int) get_option( 'sbr_silver_price', 150 ),
                'have'   => array(
                    'ডেলিভারি চার্জ ফ্রি (মাসে ৪ বার পর্যন্ত)',
                    'প্রতি ১০০ টাকা কেনাকাটায় ২ পয়েন্ট',
                    'পয়েন্ট রিডিম: ৫ পয়েন্ট = ১ টাকা',
                    'সফল রেফারে ২০ পয়েন্ট',
                    'নির্দিষ্ট কেনাকাটায় বিশেষ উপহার',
                    'নতুন পণ্যের আপডেট ও নোটিফিকেশন',
                    'সীমিত স্টকে অগ্রাধিকার',
                ),
                'locked' => array(
                    'দিনে একাধিক অর্ডারের সুবিধা',
                    'Member Only এক্সক্লুসিভ অফার',
                    'বাজার লিস্ট রিমাইন্ডার',
                    'এক্সট্রা পয়েন্ট বুস্টার সুবিধা',
                ),
            ),
            'gold' => array(
                'label'  => 'গোল্ড',
                'emoji'  => '🏅',
                'color'  => '#c8080a',
                'header' => '#c8080a',
                'price'  => (int) get_option( 'sbr_gold_price', 250 ),
                'have'   => array(
                    'আনলিমিটেড ফ্রি ডেলিভারি চার্জ',
                    'দিনে একাধিক অর্ডারের সুবিধা',
                    'প্রতি ১০০ টাকা কেনাকাটায় ৩ পয়েন্ট',
                    'পয়েন্ট রিডিম: ৪ পয়েন্ট = ১ টাকা',
                    'সফল রেফারে ৩০ পয়েন্ট',
                    'Member Only এক্সক্লুসিভ অফার',
                    'বাজার লিস্ট রিমাইন্ডার',
                    'নির্দিষ্ট কেনাকাটায় বিশেষ উপহার',
                    'নতুন পণ্যের আপডেট ও নোটিফিকেশন',
                    'সীমিত স্টকে অগ্রাধিকার',
                    'এক্সট্রা পয়েন্ট বুস্টার সুবিধা',
                ),
                'locked' => array(),
            ),
        );
    }

    public static function tier( $level ) {
        $tiers = self::tiers();
        return isset( $tiers[ $level ] ) ? $tiers[ $level ] : $tiers['free'];
    }

    public static function get_level( $user_id ) {
        $user_id = (int) $user_id;
        if ( isset( self::$level_cache[ $user_id ] ) ) {
            return self::$level_cache[ $user_id ];
        }
        $sub = SBR_Subscription::get_active( $user_id );
        if ( $sub ) {
            self::$level_cache[ $user_id ] = $sub->plan;
            return $sub->plan;
        }
        $count = self::completed_orders( $user_id );
        $limit = (int) get_option( 'sbr_free_order_limit', 15 );
        $level = ( $count >= $limit ) ? 'needs_sub' : 'free';
        self::$level_cache[ $user_id ] = $level;
        return $level;
    }

    public static function completed_orders( $user_id ) {
        $user_id = (int) $user_id;
        if ( isset( self::$order_cache[ $user_id ] ) ) {
            return self::$order_cache[ $user_id ];
        }
        global $wpdb;
        $count = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(DISTINCT p.ID)
             FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID
             WHERE p.post_type   = 'shop_order'
               AND p.post_status = 'wc-completed'
               AND pm.meta_key   = '_customer_user'
               AND pm.meta_value = %d",
            $user_id
        ) );
        self::$order_cache[ $user_id ] = $count;
        return $count;
    }
}
