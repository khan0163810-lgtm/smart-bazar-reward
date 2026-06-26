<?php
defined( 'ABSPATH' ) || exit;

class SBR_Admin {

    public static function init() {
        add_action( 'admin_menu',                       [ __CLASS__, 'menu' ] );
        add_action( 'admin_post_sbr_save_settings',     [ __CLASS__, 'save_settings' ] );
        add_action( 'admin_post_sbr_manual_points',     [ __CLASS__, 'manual_points' ] );
        add_action( 'admin_post_sbr_manual_sub',        [ __CLASS__, 'manual_sub' ] );
    }

    public static function menu() {
        add_menu_page(
            'SB Rewards', 'SB Rewards', 'manage_options',
            'sbr', [ __CLASS__, 'page_dash' ],
            'dashicons-star-filled', 56
        );
        add_submenu_page( 'sbr', 'সেটিংস', '⚙️ সেটিংস', 'manage_options', 'sbr-settings', [ __CLASS__, 'page_settings' ] );
        add_submenu_page( 'sbr', 'ব্যবহারকারী', '👥 ব্যবহারকারী', 'manage_options', 'sbr-users', [ __CLASS__, 'page_users' ] );
        add_submenu_page( 'sbr', 'ইতিহাস', '📋 ইতিহাস', 'manage_options', 'sbr-log', [ __CLASS__, 'page_log' ] );
    }

    // ── Dashboard ─────────────────────────────────────────────────────────────
    public static function page_dash() {
        global $wpdb;
        $subs   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}sbr_subscriptions WHERE status='active' AND (expires_at IS NULL OR expires_at > NOW())" );
        $silver = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}sbr_subscriptions WHERE status='active' AND plan='silver' AND (expires_at IS NULL OR expires_at > NOW())" );
        $gold   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}sbr_subscriptions WHERE status='active' AND plan='gold' AND (expires_at IS NULL OR expires_at > NOW())" );
        $emails = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}sbr_email_log WHERE type='limit_reached'" );
        ?>
        <div class="wrap">
        <h1>🏆 Smart Bazar Rewards Dashboard</h1>
        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin:20px 0">
        <?php
        foreach ( [
            [ 'সক্রিয় সদস্যপদ', $subs,   '#1a7a1a' ],
            [ 'সিলভার সদস্য',    $silver, '#2e8b2e' ],
            [ 'গোল্ড সদস্য',     $gold,   '#c8080a' ],
            [ 'ইমেইল পাঠানো',   $emails, '#7c5cbf' ],
        ] as $s ) {
            echo '<div style="background:#fff;border:1px solid #ddd;border-radius:10px;padding:20px;text-align:center;border-top:4px solid '.$s[2].'">';
            echo '<div style="font-size:30px;font-weight:800;color:'.$s[2].'">'.$s[1].'</div>';
            echo '<div style="font-size:13px;color:#666;margin-top:6px">'.$s[0].'</div>';
            echo '</div>';
        }
        ?>
        </div>
        </div>
        <?php
    }

    // ── Settings ──────────────────────────────────────────────────────────────
    public static function page_settings() {
        if ( isset( $_GET['saved'] ) ) echo '<div class="updated notice is-dismissible"><p>✅ সেটিংস সেভ হয়েছে।</p></div>';
        ?>
        <div class="wrap"><h1>⚙️ Smart Bazar Rewards সেটিংস</h1>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) )?>">
        <?php wp_nonce_field( 'sbr_settings', 'sbr_nonce' )?>
        <input type="hidden" name="action" value="sbr_save_settings">

        <h2 class="title">📋 সাধারণ সেটিংস</h2>
        <table class="form-table">
            <tr><th>ফ্রি অর্ডার লিমিট</th><td>
                <input type="number" name="sbr_free_order_limit" value="<?php echo (int)get_option('sbr_free_order_limit',15)?>" class="small-text">
                <p class="description">এই সংখ্যার পর subscription প্রয়োজন হবে</p>
            </td></tr>
            <tr><th>Popup বার্তা</th><td>
                <textarea name="sbr_popup_msg" rows="3" style="width:400px"><?php echo esc_textarea(get_option('sbr_popup_msg',''))?></textarea>
            </td></tr>
            <tr><th>Email Subject</th><td>
                <input type="text" name="sbr_email_subject" value="<?php echo esc_attr(get_option('sbr_email_subject','Smart Bazar পরিষেবা উপভোগ অব্যাহত রাখুন'))?>" style="width:400px">
            </td></tr>
        </table>

        <h2 class="title">💰 Subscription মূল্য</h2>
        <table class="form-table">
            <tr><th>Silver মূল্য (মাসিক)</th><td>৳<input type="number" name="sbr_silver_price" value="<?php echo (int)get_option('sbr_silver_price',150)?>" class="small-text"></td></tr>
            <tr><th>Gold মূল্য (মাসিক)</th><td>৳<input type="number" name="sbr_gold_price" value="<?php echo (int)get_option('sbr_gold_price',250)?>" class="small-text"></td></tr>
        </table>

        <h2 class="title">🪙 myCred পয়েন্ট আর্নিং রেট</h2>
        <table class="form-table">
            <tr><th>ফ্রি: প্রতি ১০০ টাকায়</th><td><input type="number" name="sbr_earn_free_per100" value="<?php echo (int)get_option('sbr_earn_free_per100',1)?>" class="small-text"> পয়েন্ট</td></tr>
            <tr><th>Silver: প্রতি ১০০ টাকায়</th><td><input type="number" name="sbr_earn_silver_per100" value="<?php echo (int)get_option('sbr_earn_silver_per100',2)?>" class="small-text"> পয়েন্ট</td></tr>
            <tr><th>Silver: ৫০০ টাকায় অতিরিক্ত</th><td>+<input type="number" name="sbr_earn_silver_bonus500" value="<?php echo (int)get_option('sbr_earn_silver_bonus500',5)?>" class="small-text"> পয়েন্ট (প্রতি ৫০০ ব্র্যাকেট)</td></tr>
            <tr><th>Gold: প্রতি ১০০ টাকায়</th><td><input type="number" name="sbr_earn_gold_per100" value="<?php echo (int)get_option('sbr_earn_gold_per100',3)?>" class="small-text"> পয়েন্ট</td></tr>
            <tr><th>Gold: ৫০০ টাকায় অতিরিক্ত</th><td>+<input type="number" name="sbr_earn_gold_bonus500" value="<?php echo (int)get_option('sbr_earn_gold_bonus500',8)?>" class="small-text"> পয়েন্ট (প্রতি ৫০০ ব্র্যাকেট)</td></tr>
        </table>

        <h2 class="title">💸 পয়েন্ট রিডিম রেট</h2>
        <table class="form-table">
            <tr><th>ফ্রি: কত পয়েন্ট = ১ টাকা</th><td><input type="number" name="sbr_redeem_free_pts_per_tk" value="<?php echo (int)get_option('sbr_redeem_free_pts_per_tk',10)?>" class="small-text"> পয়েন্ট = ১ টাকা</td></tr>
            <tr><th>Silver: কত পয়েন্ট = ১ টাকা</th><td><input type="number" name="sbr_redeem_silver_pts_per_tk" value="<?php echo (int)get_option('sbr_redeem_silver_pts_per_tk',5)?>" class="small-text"> পয়েন্ট = ১ টাকা</td></tr>
            <tr><th>Gold: কত পয়েন্ট = ১ টাকা</th><td><input type="number" name="sbr_redeem_gold_pts_per_tk" value="<?php echo (int)get_option('sbr_redeem_gold_pts_per_tk',4)?>" class="small-text"> পয়েন্ট = ১ টাকা</td></tr>
        </table>

        <?php submit_button( '💾 সেটিংস সেভ করুন' )?>
        </form></div>
        <?php
    }

    public static function save_settings() {
        check_admin_referer( 'sbr_settings', 'sbr_nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );

        $fields = [
            'sbr_free_order_limit', 'sbr_popup_msg', 'sbr_email_subject',
            'sbr_silver_price', 'sbr_gold_price',
            'sbr_earn_free_per100', 'sbr_earn_silver_per100', 'sbr_earn_silver_bonus500',
            'sbr_earn_gold_per100', 'sbr_earn_gold_bonus500',
            'sbr_redeem_free_pts_per_tk', 'sbr_redeem_silver_pts_per_tk', 'sbr_redeem_gold_pts_per_tk',
        ];
        foreach ( $fields as $f ) {
            if ( isset( $_POST[ $f ] ) ) {
                update_option( $f, sanitize_text_field( $_POST[ $f ] ) );
            }
        }
        wp_redirect( add_query_arg( 'saved', '1', admin_url( 'admin.php?page=sbr-settings' ) ) );
        exit;
    }

    // ── Users ─────────────────────────────────────────────────────────────────
    public static function page_users() {
        global $wpdb;
        if ( isset( $_GET['msg'] ) ) echo '<div class="updated notice is-dismissible"><p>✅ আপডেট হয়েছে।</p></div>';

        $subs = $wpdb->get_results(
            "SELECT s.*, u.display_name, u.user_email
             FROM {$wpdb->prefix}sbr_subscriptions s
             LEFT JOIN {$wpdb->users} u ON u.ID = s.user_id
             WHERE s.status = 'active'
             ORDER BY s.created_at DESC LIMIT 100"
        );
        ?>
        <div class="wrap"><h1>👥 সক্রিয় সদস্যগণ</h1>

        <h2>Manual Subscription দিন</h2>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) )?>" style="margin-bottom:20px">
            <?php wp_nonce_field( 'sbr_manual_sub', 'sbr_ms_nonce' )?>
            <input type="hidden" name="action" value="sbr_manual_sub">
            <label>User ID: <input type="number" name="user_id" style="width:80px;padding:4px 6px"></label>
            <label>Plan:
                <select name="plan">
                    <option value="silver">Silver</option>
                    <option value="gold">Gold</option>
                </select>
            </label>
            <button type="submit" class="button button-primary">দিন</button>
        </form>

        <table class="widefat striped">
            <thead><tr><th>User</th><th>Email</th><th>Plan</th><th>শুরু</th><th>শেষ</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ( $subs as $s ) :
                $exp = strtotime( $s->expires_at );
                $badge = $s->plan === 'gold' ? '🏅 গোল্ড' : '🥈 সিলভার';
                $color = $s->plan === 'gold' ? '#c8080a' : '#2e8b2e';
            ?>
            <tr>
                <td><?php echo esc_html( $s->display_name )?></td>
                <td><?php echo esc_html( $s->user_email )?></td>
                <td style="color:<?php echo $color?>;font-weight:700"><?php echo $badge?></td>
                <td><?php echo date_i18n( 'j M Y', strtotime( $s->starts_at ) )?></td>
                <td><?php echo date_i18n( 'j M Y', $exp )?></td>
                <td><?php echo $exp > time() ? '<span style="color:green;font-weight:700">সক্রিয়</span>' : '<span style="color:red">মেয়াদোত্তীর্ণ</span>'?></td>
            </tr>
            <?php endforeach ?>
            <?php if ( empty( $subs ) ) echo '<tr><td colspan="6" style="text-align:center;color:#aaa;padding:30px">কোনো সক্রিয় সদস্য নেই।</td></tr>'?>
            </tbody>
        </table>
        </div>
        <?php
    }

    public static function manual_sub() {
        check_admin_referer( 'sbr_manual_sub', 'sbr_ms_nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );
        $uid  = absint( $_POST['user_id'] ?? 0 );
        $plan = sanitize_text_field( $_POST['plan'] ?? 'silver' );
        if ( $uid && in_array( $plan, [ 'silver', 'gold' ], true ) ) {
            SBR_Subscription::activate( $uid, $plan );
        }
        wp_redirect( add_query_arg( 'msg', '1', admin_url( 'admin.php?page=sbr-users' ) ) );
        exit;
    }

    public static function manual_points() {
        check_admin_referer( 'sbr_mp', 'sbr_mp_nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );
        $uid  = absint( $_POST['user_id'] ?? 0 );
        $pts  = absint( $_POST['points'] ?? 0 );
        $type = sanitize_text_field( $_POST['type'] ?? 'add' );
        if ( $type === 'add' ) SBR_Points::add( $uid, $pts, 'sbr_admin', 0, 'Admin যোগ করেছে' );
        else                   SBR_Points::deduct( $uid, $pts, 'sbr_admin', 0, 'Admin কেটেছে' );
        wp_redirect( add_query_arg( 'msg', '1', admin_url( 'admin.php?page=sbr-log' ) ) );
        exit;
    }

    // ── Log ───────────────────────────────────────────────────────────────────
    public static function page_log() {
        if ( isset( $_GET['msg'] ) ) echo '<div class="updated notice is-dismissible"><p>✅ পয়েন্ট আপডেট হয়েছে।</p></div>';
        ?>
        <div class="wrap"><h1>📋 পয়েন্ট লগ</h1>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) )?>" style="margin-bottom:20px;display:flex;gap:8px;align-items:center">
            <?php wp_nonce_field( 'sbr_mp', 'sbr_mp_nonce' )?>
            <input type="hidden" name="action" value="sbr_manual_points">
            <label>User ID: <input type="number" name="user_id" style="width:80px;padding:4px 6px"></label>
            <label>পয়েন্ট: <input type="number" name="points" style="width:80px;padding:4px 6px"></label>
            <select name="type"><option value="add">যোগ</option><option value="deduct">বাদ</option></select>
            <button type="submit" class="button button-primary">OK</button>
        </form>

        <?php
        // Show myCred log if available, else show nothing
        if ( function_exists( 'mycred_get_users_history' ) ) {
            echo '<p style="color:#2e7d32;font-weight:600">✅ myCred সক্রিয় — পয়েন্ট লগ myCred থেকে দেখুন: <a href="' . esc_url( admin_url( 'admin.php?page=myCRED_log' ) ) . '">myCred Log →</a></p>';
        } else {
            echo '<p style="color:#e65100">⚠️ myCred সক্রিয় নেই। পয়েন্ট লগ দেখতে myCred install করুন।</p>';
        }
        ?>
        </div>
        <?php
    }
}
