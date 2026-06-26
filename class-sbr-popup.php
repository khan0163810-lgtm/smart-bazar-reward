<?php
defined( 'ABSPATH' ) || exit;

class SBR_Popup {

    public static function init() {
        add_action( 'wp_footer',           [ __CLASS__, 'render' ] );
        add_action( 'wp_enqueue_scripts',  [ __CLASS__, 'enqueue' ] );
    }

    public static function render() {
        if ( ! is_user_logged_in() ) return;
        $uid   = get_current_user_id();
        $level = SBR_Membership::get_level( $uid );
        if ( $level !== 'needs_sub' ) return;

        $tiers       = SBR_Membership::tiers();
        $silver_url  = SBR_Subscription::checkout_url( 'silver' );
        $gold_url    = SBR_Subscription::checkout_url( 'gold' );
        $plans_url   = SBR_Subscription::plans_url();
        $custom_msg  = get_option( 'sbr_popup_msg', '' );
        ?>
        <style>
        #sbr-popup-ov{display:flex;position:fixed;inset:0;background:rgba(0,0,0,.65);z-index:999999;align-items:center;justify-content:center;padding:16px;animation:sbrFI .3s ease}
        @keyframes sbrFI{from{opacity:0}to{opacity:1}}
        #sbr-popup-box{background:#fff;border-radius:20px;max-width:560px;width:100%;position:relative;max-height:92vh;overflow-y:auto;font-family:'Hind Siliguri',sans-serif;box-shadow:0 20px 60px rgba(0,0,0,.3);animation:sbrSU .3s ease}
        @keyframes sbrSU{from{transform:translateY(28px);opacity:0}to{transform:translateY(0);opacity:1}}
        .sbr-pop-hdr{background:linear-gradient(135deg,#1a5c1a,#2e8b2e);border-radius:20px 20px 0 0;padding:26px 24px 22px;text-align:center;color:#fff}
        .sbr-pop-hdr .em{font-size:42px;margin-bottom:10px}
        .sbr-pop-hdr h2{font-size:19px;font-weight:800;margin:0 0 10px;font-family:'Hind Siliguri',sans-serif;color:#fff}
        .sbr-pop-hdr p{font-size:13px;color:rgba(255,255,255,.88);line-height:1.7;margin:0;font-family:'Hind Siliguri',sans-serif}
        .sbr-pop-body{padding:20px}
        .sbr-pop-plans{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px}
        .sbr-ppc{border-radius:14px;overflow:hidden;border:2px solid #eee;transition:transform .2s,box-shadow .2s;font-family:'Hind Siliguri',sans-serif}
        .sbr-ppc:hover{transform:translateY(-3px);box-shadow:0 8px 20px rgba(0,0,0,.12)}
        .sbr-ppc-h{padding:14px;text-align:center;color:#fff}
        .sbr-ppc-h h3{font-size:15px;font-weight:800;margin:0 0 4px;font-family:'Hind Siliguri',sans-serif;color:#fff!important}
        .sbr-ppc-h .sbr-pr{font-size:26px;font-weight:800;font-family:'Hind Siliguri',sans-serif;color:#fff!important}
        .sbr-ppc-h .sbr-dr{font-size:11px;opacity:.82;font-family:'Hind Siliguri',sans-serif}
        .sbr-ppc-b{background:#fff;padding:12px}
        .sbr-ppc-b ul{list-style:none;margin:0 0 12px;padding:0}
        .sbr-ppc-b ul li{font-size:12px;padding:4px 0;color:#444;display:flex;gap:6px;align-items:flex-start;border-bottom:1px solid #f5f5f5;font-family:'Hind Siliguri',sans-serif;line-height:1.4}
        .sbr-ppc-b ul li:last-child{border-bottom:none}
        .sbr-ppc-b ul li.lk{color:#ccc}
        .sbr-ppc-btn{display:block;width:100%;padding:10px;text-align:center;border-radius:10px;font-size:14px;font-weight:700;text-decoration:none;color:#fff!important;border:none;cursor:pointer;font-family:'Hind Siliguri',sans-serif;transition:opacity .15s}
        .sbr-ppc-btn:hover{opacity:.88;color:#fff!important}
        .sbr-pop-actions{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-bottom:6px}
        .sbr-pop-btn1{background:#1a7a1a;color:#fff;border:none;padding:11px 22px;border-radius:10px;font-size:14px;font-weight:700;cursor:pointer;font-family:'Hind Siliguri',sans-serif;text-decoration:none;display:inline-block;transition:opacity .15s}
        .sbr-pop-btn1:hover{opacity:.88;color:#fff}
        .sbr-pop-btn2{background:#fff;color:#1a7a1a;border:2px solid #1a7a1a;padding:9px 22px;border-radius:10px;font-size:14px;font-weight:700;cursor:pointer;font-family:'Hind Siliguri',sans-serif;text-decoration:none;display:inline-block;transition:all .15s}
        .sbr-pop-btn2:hover{background:#f0fff0;color:#1a7a1a}
        .sbr-pop-skip{text-align:center;padding-top:8px}
        .sbr-pop-skip button{background:none;border:none;color:#bbb;font-size:12px;cursor:pointer;font-family:'Hind Siliguri',sans-serif;text-decoration:underline}
        .sbr-pop-skip button:hover{color:#666}
        #sbr-popup-close{position:absolute;top:12px;right:14px;background:rgba(255,255,255,.2);border:none;border-radius:50%;width:30px;height:30px;font-size:16px;cursor:pointer;color:#fff;display:flex;align-items:center;justify-content:center}
        #sbr-popup-close:hover{background:rgba(255,255,255,.35)}
        @media(max-width:480px){.sbr-pop-plans{grid-template-columns:1fr}#sbr-popup-box{border-radius:14px}.sbr-pop-hdr{border-radius:14px 14px 0 0}}
        </style>

        <div id="sbr-popup-ov">
          <div id="sbr-popup-box">
            <button id="sbr-popup-close" onclick="document.getElementById('sbr-popup-ov').style.display='none'" title="বন্ধ করুন">✕</button>
            <div class="sbr-pop-hdr">
              <div class="em">🛒</div>
              <h2>Smart Bazar মেম্বারশিপ নিন!</h2>
              <p><?php echo $custom_msg ? esc_html( $custom_msg ) : 'আপনার বাজার করার প্রতিটি ঝামেলা এখন থেকে মাত্র <strong>১৫০–২৫০ টাকায়</strong> সমাধান করুন। ফ্রি ডেলিভারি, এক্সক্লুসিভ অফার ও পয়েন্ট বোনাস — সবকিছু একটি মেম্বারশিপে।'; ?></p>
            </div>
            <div class="sbr-pop-body">
              <div class="sbr-pop-plans">
                <?php
                $popup_plans = [
                    'silver' => [
                        'title'  => '🥈 সিলভার',
                        'price'  => '৳' . number_format( (int) get_option( 'sbr_silver_price', 150 ) ),
                        'color'  => '#2e8b2e',
                        'url'    => $silver_url,
                        'have'   => [ 'ডেলিভারি ফ্রি (মাসে ৪ বার)', '১০০ টাকায় ২ পয়েন্ট', '৫ পয়েন্ট = ১ টাকা', 'রেফারে ২০ পয়েন্ট', 'নির্দিষ্ট কেনাকাটায় উপহার' ],
                        'locked' => [ 'Member Only অফার', 'বাজার লিস্ট রিমাইন্ডার', 'পয়েন্ট বুস্টার' ],
                    ],
                    'gold' => [
                        'title'  => '🏅 গোল্ড',
                        'price'  => '৳' . number_format( (int) get_option( 'sbr_gold_price', 250 ) ),
                        'color'  => '#c8080a',
                        'url'    => $gold_url,
                        'have'   => [ 'আনলিমিটেড ফ্রি ডেলিভারি', '১০০ টাকায় ৩ পয়েন্ট', '৪ পয়েন্ট = ১ টাকা', 'রেফারে ৩০ পয়েন্ট', 'Member Only অফার', 'বাজার লিস্ট রিমাইন্ডার', 'পয়েন্ট বুস্টার' ],
                        'locked' => [],
                    ],
                ];
                foreach ( $popup_plans as $pp ) : ?>
                <div class="sbr-ppc">
                  <div class="sbr-ppc-h" style="background:<?php echo esc_attr( $pp['color'] )?>">
                    <h3><?php echo $pp['title']?></h3>
                    <div class="sbr-pr"><?php echo $pp['price']?></div>
                    <div class="sbr-dr">/ মাস</div>
                  </div>
                  <div class="sbr-ppc-b">
                    <ul>
                    <?php foreach ( $pp['have'] as $f ) : ?>
                    <li><span style="color:#1a7a1a;font-weight:700;flex-shrink:0">✓</span><span><?php echo esc_html( $f )?></span></li>
                    <?php endforeach ?>
                    <?php foreach ( $pp['locked'] as $f ) : ?>
                    <li class="lk"><span style="color:#ddd;font-weight:700;flex-shrink:0">✕</span><span style="text-decoration:line-through"><?php echo esc_html( $f )?></span></li>
                    <?php endforeach ?>
                    </ul>
                    <a href="<?php echo esc_url( $pp['url'] )?>" class="sbr-ppc-btn" style="background:<?php echo esc_attr( $pp['color'] )?>">নিন</a>
                  </div>
                </div>
                <?php endforeach ?>
              </div>
              <div class="sbr-pop-actions">
                <a href="<?php echo esc_url( $plans_url )?>" class="sbr-pop-btn2">📋 প্যাকেজ দেখুন</a>
                <a href="<?php echo esc_url( SBR_Subscription::checkout_url( 'gold' ) )?>" class="sbr-pop-btn1">⚡ এখনই সাবস্ক্রাইব করুন</a>
              </div>
              <div class="sbr-pop-skip">
                <button onclick="document.getElementById('sbr-popup-ov').style.display='none'">এখন না, পরে নেব</button>
              </div>
            </div>
          </div>
        </div>
        <?php
    }

    public static function enqueue() {
        if ( ! is_user_logged_in() ) return;
        $uid   = get_current_user_id();
        $level = SBR_Membership::get_level( $uid );
        if ( $level !== 'needs_sub' ) return;
        // Font
        wp_enqueue_style( 'sbr-hind', 'https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700;800&display=swap' );
    }
}
