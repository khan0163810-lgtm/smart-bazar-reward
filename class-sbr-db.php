<?php
defined( 'ABSPATH' ) || exit;

class SBR_DB {
    public static function install() {
        global $wpdb;
        $c = $wpdb->get_charset_collate();
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        dbDelta( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}sbr_subscriptions (
            id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id    BIGINT UNSIGNED NOT NULL,
            plan       VARCHAR(20) NOT NULL DEFAULT 'silver',
            status     VARCHAR(20) NOT NULL DEFAULT 'active',
            order_id   BIGINT UNSIGNED DEFAULT NULL,
            starts_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            expires_at DATETIME DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY status (status)
        ) $c;" );

        dbDelta( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}sbr_email_log (
            id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id    BIGINT UNSIGNED NOT NULL,
            type       VARCHAR(50) NOT NULL,
            sent_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id)
        ) $c;" );

        // Default options
        $defaults = [
            'sbr_free_order_limit'        => 15,
            'sbr_silver_price'            => 150,
            'sbr_gold_price'              => 250,
            // myCred point earning multipliers per 100tk
            'sbr_earn_free_per100'        => 1,
            'sbr_earn_silver_per100'      => 2,
            'sbr_earn_gold_per100'        => 3,
            // myCred point bonus per 500tk bracket
            'sbr_earn_silver_bonus500'    => 5,
            'sbr_earn_gold_bonus500'      => 8,
            // Redemption: points needed per 1tk discount
            'sbr_redeem_free_pts_per_tk'  => 10,
            'sbr_redeem_silver_pts_per_tk'=> 5,
            'sbr_redeem_gold_pts_per_tk'  => 4,
            // Popup / email content
            'sbr_popup_msg'               => 'আপনার ফ্রি সার্ভিস পিরিয়ড শেষ হয়েছে! Smart Bazar-এর সুবিধা উপভোগ করতে থাকুন মাত্র ১৫০–২৫০ টাকায়।',
            'sbr_email_subject'           => 'Smart Bazar পরিষেবা উপভোগ অব্যাহত রাখুন',
        ];
        foreach ( $defaults as $k => $v ) {
            if ( get_option( $k ) === false ) add_option( $k, $v );
        }
        update_option( 'sbr_db_version', SBR_VER );
    }
}
