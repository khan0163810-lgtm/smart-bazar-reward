<?php
defined( 'ABSPATH' ) || exit;

class SBR_Checkout {

    public static function init() {
        add_action( 'woocommerce_before_order_notes',          array( __CLASS__, 'redeem_box' ) );
        add_action( 'woocommerce_cart_calculate_fees',         array( __CLASS__, 'apply_discount' ) );
        add_action( 'woocommerce_thankyou',                    array( __CLASS__, 'clear_session' ) );
        add_action( 'woocommerce_checkout_order_processed',    array( __CLASS__, 'deduct_redeemed' ), 10, 3 );
        add_action( 'wp_ajax_sbr_redeem',                      array( __CLASS__, 'ajax_redeem' ) );
        add_action( 'wp_ajax_sbr_remove_redeem',               array( __CLASS__, 'ajax_remove' ) );
        add_action( 'wp_enqueue_scripts',                      array( __CLASS__, 'enqueue' ) );
    }

    public static function clear_session( $oid = 0 ) {
        if ( WC()->session ) {
            WC()->session->set( 'sbr_redeem', 0 );
            WC()->session->__unset( 'sbr_redeem' );
        }
    }

    public static function redeem_box() {
        $uid = get_current_user_id();
        if ( ! $uid ) return;
        $bal   = SBR_Points::balance( $uid );
        $level = SBR_Membership::get_level( $uid );
        $min   = SBR_Points::min_redeem( $level );
        $red   = (int) WC()->session->get( 'sbr_redeem' );
        if ( $bal < $min ) return;
        ?>
        <div id="sbr-redeem-box" style="background:#fff8e1;border:1px solid #ffe082;border-radius:10px;padding:16px;margin-bottom:20px;font-family:'Hind Siliguri',sans-serif">
          <h4 style="margin:0 0 8px;color:#b8860b;font-size:15px">🪙 পয়েন্ট দিয়ে ছাড় নিন</h4>
          <p style="font-size:13px;color:#666;margin:0 0 10px">ব্যালেন্স: <strong><?php echo number_format( $bal ) ?> পয়েন্ট</strong></p>
          <?php if ( $red > 0 ) :
            $disc = SBR_Points::points_to_taka( $red, $level ); ?>
          <p style="color:#1a7a1a;font-size:13px;font-weight:700;margin:0 0 8px">✅ <?php echo $red ?> পয়েন্ট প্রযোগ (৳<?php echo $disc ?> ছাড়)</p>
          <button type="button" id="sbr-rm-redeem" style="background:#fce4ec;color:#b71c1c;border:none;padding:6px 14px;border-radius:6px;font-size:12px;cursor:pointer">বাতিল করুন</button>
          <?php else : ?>
          <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
            <input type="number" id="sbr-pts-val" min="<?php echo $min ?>" max="<?php echo $bal ?>" value="<?php echo $bal ?>" style="width:110px;padding:7px;border:1px solid #ddd;border-radius:6px;font-size:13px">
            <button type="button" id="sbr-apply-redeem" style="background:#1a7a1a;color:#fff;border:none;padding:8px 16px;border-radius:6px;font-size:13px;font-weight:700;cursor:pointer">ব্যবহার করুন</button>
          </div>
          <?php endif ?>
        </div>
        <?php
    }

    public static function apply_discount( $cart ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return;
        $uid = get_current_user_id();
        $red = (int) WC()->session->get( 'sbr_redeem' );
        if ( $red > 0 ) {
            $level = SBR_Membership::get_level( $uid );
            $disc  = SBR_Points::points_to_taka( $red, $level );
            $cart->add_fee( '🪙 পয়েন্ট ছাড় (' . $red . ' pts)', -$disc );
        }
    }

    public static function deduct_redeemed( $oid, $posted, $order ) {
        $uid = (int) $order->get_customer_id();
        $red = (int) WC()->session->get( 'sbr_redeem' );
        if ( $uid && $red > 0 ) {
            SBR_Points::deduct( $uid, $red, 'sbr_redeem', (int) $oid, 'Checkout Redeem #' . $oid );
            $order->update_meta_data( '_sbr_pts_redeemed', $red );
            $order->save();
            self::clear_session();
        }
    }

    public static function ajax_redeem() {
        if ( function_exists( 'wc_load_cart' ) ) wc_load_cart();
        check_ajax_referer( 'sbr_nonce', 'nonce' );
        $uid  = get_current_user_id();
        $pts  = absint( isset( $_POST['points'] ) ? $_POST['points'] : 0 );
        $lv   = SBR_Membership::get_level( $uid );
        $min  = SBR_Points::min_redeem( $lv );
        $bal  = SBR_Points::balance( $uid );
        if ( $pts < $min ) wp_send_json_error( array( 'message' => 'সর্বনিম্ন ' . $min . ' পয়েন্ট ব্যবহার করুন।' ) );
        if ( $pts > $bal ) wp_send_json_error( array( 'message' => 'পর্যাপ্ত পয়েন্ট নেই।' ) );
        WC()->session->set( 'sbr_redeem', $pts );
        wp_send_json_success();
    }

    public static function ajax_remove() {
        if ( function_exists( 'wc_load_cart' ) ) wc_load_cart();
        check_ajax_referer( 'sbr_nonce', 'nonce' );
        self::clear_session();
        wp_send_json_success();
    }

    public static function enqueue() {
        $ajax = admin_url( 'admin-ajax.php' );
        if ( is_ssl() || strpos( get_option( 'siteurl' ), 'https' ) === 0 ) {
            $ajax = set_url_scheme( $ajax, 'https' );
        }
        wp_localize_script( 'jquery', 'sbr_vars', array(
            'nonce'    => wp_create_nonce( 'sbr_nonce' ),
            'ajax_url' => $ajax,
        ) );
        wp_add_inline_script( 'jquery', "
        document.addEventListener('DOMContentLoaded',function(){
            var a=document.getElementById('sbr-apply-redeem');
            var r=document.getElementById('sbr-rm-redeem');
            function post(action,extra,cb){
                fetch(sbr_vars.ajax_url,{method:'POST',
                headers:{'Content-Type':'application/x-www-form-urlencoded'},
                body:'action='+action+'&nonce='+sbr_vars.nonce+(extra||'')})
                .then(function(x){return x.json();}).then(cb);
            }
            if(a) a.addEventListener('click',function(){
                var pts=document.getElementById('sbr-pts-val').value;
                post('sbr_redeem','&points='+pts,function(d){
                    if(d.success) location.reload();
                    else alert(d.data&&d.data.message?d.data.message:'Error');
                });
            });
            if(r) r.addEventListener('click',function(){
                post('sbr_remove_redeem','',function(d){ if(d.success) location.reload(); });
            });
        });
        " );
    }
}
