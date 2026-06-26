<?php
defined( 'ABSPATH' ) || exit;

class SBR_Email {

    public static function init() {
        add_action( 'sbr_after_order_complete', array( __CLASS__, 'maybe_send' ) );
    }

    public static function maybe_send( $user_id ) {
        $user_id = (int) $user_id;
        $level   = SBR_Membership::get_level( $user_id );
        if ( $level !== 'needs_sub' ) return;

        global $wpdb;
        $already = $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}sbr_email_log WHERE user_id=%d AND type='limit_reached' LIMIT 1",
            $user_id
        ) );
        if ( $already ) return;

        $user    = get_user_by( 'id', $user_id );
        if ( ! $user ) return;
        $subject = get_option( 'sbr_email_subject', 'Smart Bazar পরিষেবা উপভোগ অব্যাহত রাখুন' );
        $body    = self::email_html( $user->display_name, SBR_Subscription::plans_url() );
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: Smart Bazar <noreply@smartbazar.site>',
        );
        wp_mail( $user->user_email, $subject, $body, $headers );
        $wpdb->insert(
            "{$wpdb->prefix}sbr_email_log",
            array( 'user_id' => $user_id, 'type' => 'limit_reached', 'sent_at' => current_time( 'mysql' ) ),
            array( '%d', '%s', '%s' )
        );
    }

    private static function email_html( $name, $url ) {
        return '<!DOCTYPE html><html><head><meta charset="UTF-8">
        <style>
        body{margin:0;padding:0;background:#f4f6f8;font-family:Arial,sans-serif}
        .wrap{max-width:560px;margin:30px auto;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.08)}
        .hdr{background:linear-gradient(135deg,#1a5c1a,#2e8b2e);padding:36px 30px;text-align:center}
        .hdr h1{color:#fff;font-size:22px;font-weight:800;margin:0}
        .hdr p{color:rgba(255,255,255,.85);font-size:13px;margin:8px 0 0}
        .body{padding:32px 30px}
        .body p{font-size:14px;color:#444;line-height:1.8;margin:0 0 16px}
        .cta{text-align:center;margin:28px 0 20px}
        .cta a{background:#1a7a1a;color:#fff;padding:14px 32px;border-radius:10px;font-size:15px;font-weight:700;text-decoration:none;display:inline-block}
        .ftr{background:#f8f8f8;padding:20px 30px;text-align:center;border-top:1px solid #eee}
        .ftr p{font-size:12px;color:#aaa;margin:0}
        </style></head><body>
        <div class="wrap">
          <div class="hdr"><h1>&#x1F6D2; Smart Bazar</h1><p>আপনার বিশ্বস্ত অনলাইন গ্রোসারি প্ল্যাটফর্ম</p></div>
          <div class="body">
            <p>প্রিয় <strong>' . esc_html( $name ) . '</strong>,</p>
            <p>Smart Bazar-এ আপনার বিশ্বাস ও পৃষ্ঠপোষকতার জন্য আন্তরিক ধন্যবাদ। আপনি আমাদের বিনামূল্যে সেবা সফলভাবে ব্যবহার করেছেন।</p>
            <p>আপনার <strong>ফ্রি অর্ডার সীমা পূর্ণ হয়েছে।</strong> Smart Bazar-এর অবিরাম সেবা, একচেটিয়া সদস্য সুবিধা উপভোগ করতে থাকুন।</p>
            <div class="cta"><a href="' . esc_url( $url ) . '">এখনই সাবস্ক্রাইব করুন</a></div>
            <p>আপনার অব্যাহত সমর্থনের জন্য ধন্যবাদ।<br><strong>Smart Bazar টিম</strong></p>
          </div>
          <div class="ftr"><p>&copy; ' . date( 'Y' ) . ' Smart Bazar. সর্বস্বত্ব সংরক্ষিত।</p></div>
        </div></body></html>';
    }
}
