<?php
defined( 'ABSPATH' ) || exit;

class SBR_Dashboard {

    public static function init() {
        remove_action( 'woocommerce_account_dashboard', 'woocommerce_account_dashboard', 10 );
        add_action( 'woocommerce_account_dashboard', [ __CLASS__, 'render' ], 10 );

        // Endpoints
        add_action( 'init', [ __CLASS__, 'endpoints' ] );
        add_filter( 'woocommerce_account_menu_items', [ __CLASS__, 'menu_items' ] );
        add_action( 'woocommerce_account_sbr-rewards_endpoint',    [ __CLASS__, 'tab_rewards' ] );
        add_action( 'woocommerce_account_sbr-history_endpoint',    [ __CLASS__, 'tab_history' ] );
        add_action( 'woocommerce_account_sbr-membership_endpoint', [ __CLASS__, 'tab_membership' ] );

        // Custom sidebar — wraps WC nav
        add_action( 'woocommerce_before_account_navigation', [ __CLASS__, 'nav_open' ],  1 );
        add_action( 'woocommerce_after_account_navigation',  [ __CLASS__, 'nav_close' ], 999 );

        // Global CSS + font
        add_action( 'wp_head', [ __CLASS__, 'global_css' ] );
    }

    // ── Endpoints ─────────────────────────────────────────────────────────────
    public static function endpoints() {
        add_rewrite_endpoint( 'sbr-rewards',    EP_ROOT | EP_PAGES );
        add_rewrite_endpoint( 'sbr-history',    EP_ROOT | EP_PAGES );
        add_rewrite_endpoint( 'sbr-membership', EP_ROOT | EP_PAGES );
    }

    // ── Menu items — remove address, add password, rewards, membership ────────
    public static function menu_items( $items ) {
        unset( $items['downloads'] );
        unset( $items['edit-address'] ); // remove আমার ঠিকানা

        $new = [];
        foreach ( $items as $k => $v ) {
            $new[ $k ] = $v;
            if ( $k === 'orders' ) {
                $new['sbr-rewards']    = '🪙 রিওয়ার্ড';
                $new['sbr-history']    = '📋 পয়েন্ট ইতিহাস';
                $new['sbr-membership'] = '👑 মেম্বারশিপ';
            }
        }
        // Password change should already exist via edit-account — add explicit if missing
        if ( ! isset( $new['edit-account'] ) ) {
            $new['edit-account'] = '🔑 পাসওয়ার্ড পরিবর্তন';
        } else {
            $new['edit-account'] = '🔑 একাউন্ট ও পাসওয়ার্ড';
        }
        return $new;
    }

    // ── Global CSS ────────────────────────────────────────────────────────────
    public static function global_css() {
        if ( ! is_account_page() ) return;
        ?>
        <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700;800&display=swap" rel="stylesheet">
        <style>
        /* ── Font & base ── */
        body.woocommerce-account{background:#f2f4f7}
        .woocommerce-account *{font-family:'Hind Siliguri',sans-serif!important}

        /* ── Hide WC default nav + English welcome paragraphs ── */
        .woocommerce-MyAccount-navigation{display:none!important}
        .woocommerce-MyAccount-content>p:first-child,
        .woocommerce-MyAccount-content>p:nth-child(2),
        .woocommerce-message.woocommerce-message--info{display:none!important}

        /* ── Layout fix: sidebar left, content right, NO gap ── */
        .sbr-wrap{
            display:flex!important;
            flex-direction:row!important;
            align-items:flex-start!important;
            gap:16px!important;
            width:100%!important;
            margin:0!important;
            padding:0!important;
        }
        .sbr-sidebar{
            width:210px!important;
            flex-shrink:0!important;
            background:#fff;
            border-radius:14px;
            box-shadow:0 2px 14px rgba(0,0,0,.08);
            overflow:hidden;
            position:sticky;
            top:70px;
            align-self:flex-start;
            margin:0!important;
        }
        .sbr-content{
            flex:1!important;
            min-width:0!important;
            margin:0!important;
            padding:0!important;
        }
        /* WC content wrapper override */
        .woocommerce-MyAccount-content{padding:0!important;margin:0!important;width:100%!important}
        .woocommerce-account .woocommerce{display:block}

        /* ── Sidebar links ── */
        .sbr-sidebar a{
            display:flex!important;align-items:center;gap:10px;
            padding:13px 16px;font-size:13px;font-weight:600;
            color:#444;text-decoration:none;border-bottom:1px solid #f0f0f0;
            transition:all .15s;font-family:'Hind Siliguri',sans-serif!important;
        }
        .sbr-sidebar a:last-child{border-bottom:none}
        .sbr-sidebar a:hover{background:#f0fff0;color:#1a7a1a;padding-left:20px}
        .sbr-sidebar a.sbr-on{background:#1a5c1a!important;color:#fff!important}
        .sbr-sidebar a.sbr-on:hover{padding-left:16px}
        .sbr-icon{font-size:15px;flex-shrink:0}

        /* ── Mobile sticky horizontal nav ── */
        @media(max-width:768px){
            .sbr-wrap{flex-direction:column!important;gap:10px!important}
            .sbr-sidebar{width:100%!important;position:sticky;top:0;z-index:998;border-radius:0;display:flex;flex-wrap:nowrap;overflow-x:auto}
            .sbr-sidebar a{flex-direction:column;gap:4px;padding:10px 12px;font-size:11px;border-bottom:none;border-right:1px solid #f0f0f0;white-space:nowrap;flex-shrink:0}
            .sbr-sidebar a:hover,.sbr-sidebar a.sbr-on:hover{padding-left:12px}
            .sbr-icon{font-size:18px}
        }

        /* ── Card ── */
        .sbr-card{background:#fff;border-radius:14px;box-shadow:0 2px 10px rgba(0,0,0,.06);overflow:hidden}

        /* ── Form fields ── */
        .woocommerce-account .woocommerce-MyAccount-content input[type=text],
        .woocommerce-account .woocommerce-MyAccount-content input[type=email],
        .woocommerce-account .woocommerce-MyAccount-content input[type=password],
        .woocommerce-account .woocommerce-MyAccount-content input[type=tel],
        .woocommerce-account .woocommerce-MyAccount-content select,
        .woocommerce-account .woocommerce-MyAccount-content textarea{
            border:2px solid #e0e0e0!important;border-radius:8px!important;
            padding:10px 14px!important;font-size:14px!important;transition:border .2s!important;
        }
        .woocommerce-account .woocommerce-MyAccount-content input:focus{border-color:#1a7a1a!important;outline:none!important}
        .woocommerce-account .woocommerce-MyAccount-content button[type=submit],
        .woocommerce-account .woocommerce-MyAccount-content input[type=submit]{
            background:#1a7a1a!important;color:#fff!important;border:none!important;
            border-radius:8px!important;padding:11px 24px!important;
            font-size:14px!important;font-weight:700!important;cursor:pointer!important;
        }

        /* ── Orders table (My Account orders page) ── */
        .woocommerce-orders-table thead th{background:#1a5c1a!important;color:#fff!important;font-family:'Hind Siliguri',sans-serif!important}
        .woocommerce-orders-table{border-radius:12px!important;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.06)}
        .woocommerce-orders-table tbody tr:hover{background:#f0fff0!important}

        /* ── Dashboard inner ── */
        .sbd{font-family:'Hind Siliguri',sans-serif}
        .sbd-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:16px}
        .sbd-sc{background:#fff;border-radius:14px;padding:16px 12px;text-align:center;box-shadow:0 2px 10px rgba(0,0,0,.06)}
        .sbd-sc .sl{font-size:12px;color:#888;margin-bottom:4px;font-weight:600}
        .sbd-sc .sn{font-size:26px;font-weight:800;color:#1a7a1a;line-height:1.1}
        .sbd-sc .ss{font-size:11px;color:#bbb;margin-top:3px}
        .sbd-sh{display:flex;align-items:center;justify-content:space-between;margin:16px 0 10px}
        .sbd-sh h3{font-size:14px;font-weight:700;margin:0;color:#1a1a1a}
        .sbd-sh a{font-size:13px;color:#1a7a1a;text-decoration:none;font-weight:700}
        .sbd-ow{background:#fff;border-radius:14px;overflow:hidden;margin-bottom:18px;box-shadow:0 2px 10px rgba(0,0,0,.06)}
        .sbd-ot{width:100%;border-collapse:collapse;font-size:12px}
        .sbd-ot thead tr{background:#1a5c1a}
        .sbd-ot th{padding:11px 12px;text-align:left;font-weight:700;color:#fff;font-size:12px}
        .sbd-ot td{padding:10px 12px;border-bottom:1px solid #f5f5f5;vertical-align:middle}
        .sbd-ot tbody tr:last-child td{border-bottom:none}
        .sbd-ot tbody tr:hover{background:#f9fff9}
        .sbdg{display:inline-block;padding:2px 9px;border-radius:20px;font-size:11px;font-weight:700}
        .sbd-ol{color:#1a7a1a;font-weight:700;text-decoration:none}
        .sbd-empty{text-align:center;padding:32px;color:#bbb;font-size:14px}

        /* ── Plans ── */
        .sbd-plans{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:18px}
        .sbd-plan{border-radius:14px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.08);border:2px solid transparent;transition:transform .2s,box-shadow .2s}
        .sbd-plan:hover{transform:translateY(-3px);box-shadow:0 8px 24px rgba(0,0,0,.12)}
        .sbd-plan.sbr-on-plan{border-color:#1a7a1a}
        .sbd-ph{padding:16px;text-align:center;color:#fff}
        /* FIX: h4 and price text must be white and visible */
        .sbd-ph h4{font-size:15px;font-weight:800;margin:0 0 6px;color:#fff!important;font-family:'Hind Siliguri',sans-serif!important}
        .sbd-ph .pr{font-size:22px;font-weight:800;color:#fff!important;font-family:'Hind Siliguri',sans-serif!important}
        .sbd-ph .du{font-size:11px;opacity:.82;color:#fff!important}
        .sbd-pb{background:#fff;padding:12px 14px}
        .sbd-pb ul{list-style:none;padding:0;margin:0}
        /* FIX: li text must NOT be empty — ensure color and font */
        .sbd-pb ul li{
            font-size:12.5px;padding:5px 0;
            display:flex;gap:7px;
            border-bottom:1px solid #f5f5f5;
            align-items:flex-start;line-height:1.4;
            color:#333!important;
            font-family:'Hind Siliguri',sans-serif!important;
        }
        .sbd-pb ul li:last-child{border-bottom:none}
        .sbd-pb ul li span{display:inline!important;visibility:visible!important;color:#333!important;font-family:'Hind Siliguri',sans-serif!important}
        .sbd-pb ul li.lk span:last-child{text-decoration:line-through;color:#ccc!important}
        .sbd-pb ul li .chk{color:#1a7a1a!important;font-weight:700;flex-shrink:0;margin-top:1px}
        .sbd-pb ul li .xmk{color:#e0e0e0!important;font-weight:700;flex-shrink:0;margin-top:1px}
        .sbd-pf{padding:12px 14px;background:#fff;border-top:1px solid #f0f0f0}
        .sbd-pbtn{display:block;width:100%;padding:10px;text-align:center;border-radius:10px;font-size:14px;font-weight:700;text-decoration:none;border:none;cursor:pointer;color:#fff!important;font-family:'Hind Siliguri',sans-serif;transition:opacity .15s}
        .sbd-pbtn:hover{opacity:.88;color:#fff!important}
        .sbd-pbtn.cur{background:#e8f5e9!important;color:#1a7a1a!important;cursor:default;border:1px solid #c8e6c9;pointer-events:none}
        .sbd-warn{background:linear-gradient(135deg,#fff3e0,#ffe8cc);border-left:4px solid #e65100;border-radius:10px;padding:12px 16px;margin-bottom:14px;font-size:13px;color:#e65100;font-weight:600}
        @media(max-width:600px){
            .sbd-stats{grid-template-columns:1fr 1fr}
            .sbd-plans{grid-template-columns:1fr}
            .sbd-ot th:nth-child(2),.sbd-ot td:nth-child(2){display:none}
        }
        </style>
        <?php
    }

    // ── Sidebar nav wrapper ───────────────────────────────────────────────────
    public static function nav_open() {
        if ( ! is_account_page() ) return;
        $cur = self::current_ep();
        $uid = get_current_user_id();

        $nav = [
            ''               => [ '👤', 'ড্যাশবোর্ড' ],
            'orders'         => [ '📦', 'অর্ডার সমূহ' ],
            'edit-account'   => [ '🔑', 'একাউন্ট ও পাসওয়ার্ড' ],
            'sbr-rewards'    => [ '🪙', 'রিওয়ার্ড' ],
            'sbr-history'    => [ '📋', 'পয়েন্ট ইতিহাস' ],
            'sbr-membership' => [ '👑', 'মেম্বারশিপ' ],
            'customer-logout'=> [ '🚪', 'লগআউট' ],
        ];

        echo '<div class="sbr-wrap">';
        echo '<nav class="sbr-sidebar">';
        foreach ( $nav as $ep => $data ) {
            if ( $ep === 'customer-logout' ) {
                $url = wp_logout_url( home_url() );
            } elseif ( $ep === '' ) {
                $url = wc_get_page_permalink( 'myaccount' );
            } else {
                $url = wc_get_account_endpoint_url( $ep );
            }
            $active = $cur === $ep ? ' sbr-on' : '';
            printf(
                '<a href="%s" class="%s"><span class="sbr-icon">%s</span><span>%s</span></a>',
                esc_url( $url ), $active, $data[0], esc_html( $data[1] )
            );
        }
        echo '</nav>';
        echo '<div class="sbr-content">';
    }

    public static function nav_close() {
        if ( ! is_account_page() ) return;
        echo '</div></div>'; // close sbr-content + sbr-wrap
    }

    private static function current_ep() {
        global $wp;
        foreach ( array( 'orders', 'edit-address', 'edit-account', 'downloads', 'sbr-rewards', 'sbr-history', 'sbr-membership', 'customer-logout' ) as $ep ) {
            if ( isset( $wp->query_vars[ $ep ] ) ) return $ep;
        }
        return '';
    }

    // ── MAIN DASHBOARD ────────────────────────────────────────────────────────
    public static function render() {
        $user       = wp_get_current_user();
        $uid        = (int) $user->ID;
        $orders_cnt = SBR_Membership::completed_orders( $uid );  // FIX #9
        $points     = SBR_Points::balance( $uid );
        $level      = SBR_Membership::get_level( $uid );
        $tier       = SBR_Membership::tier( $level );
        $sub        = SBR_Subscription::get_active( $uid );
        $free_limit = (int) get_option( 'sbr_free_order_limit', 15 );
        $free_left  = max( 0, $free_limit - $orders_cnt );
        $recent     = SBR_Orders::recent( $uid, 5 );
        $pts_words  = SBR_Points::to_words( $points );
        $tiers      = SBR_Membership::tiers();
        $p_colors = array( 'silver' => '#2e8b2e', 'gold' => '#c8080a' );

        if ( $level === 'silver' ) {
            $level_label = '🥈 সিলভার মেম্বার';
        } elseif ( $level === 'gold' ) {
            $level_label = '🏅 গোল্ড মেম্বার';
        } elseif ( $level === 'needs_sub' ) {
            $level_label = '⚠️ সদস্য নন';
        } else {
            $level_label = '🆓 ফ্রি';
        }
        ?>
        <div class="sbd">

        <!-- FIX #13: Premium welcome banner — badge = plain text, no box -->
        <div style="background:linear-gradient(135deg,#1a5c1a,#2e8b2e);border-radius:14px;padding:16px 20px;margin-bottom:16px;display:flex;align-items:center;justify-content:space-between;gap:12px;box-shadow:0 4px 16px rgba(26,92,26,.2)">
            <div style="line-height:1.3">
                <div style="font-size:11px;color:rgba(255,255,255,.7);font-weight:600;margin-bottom:2px">স্বাগতম 👋</div>
                <div style="font-size:19px;font-weight:800;color:#fff;margin-bottom:2px"><?php echo esc_html( $user->display_name )?></div>
                <div style="font-size:11px;color:rgba(255,255,255,.82)">
                <?php if ( $level === 'needs_sub' ) echo 'মেম্বারশিপ নিন, অর্ডার চালিয়ে যান';
                elseif ( $level === 'free' ) echo 'আরো ' . $free_left . ' অর্ডারে মেম্বারশিপ পাবেন';
                elseif ( $sub ) echo 'মেয়াদ: ' . date_i18n( 'j M Y', strtotime( $sub->expires_at ) );
                ?>
                </div>
            </div>
            <!-- No box — plain text badge -->
            <div style="text-align:center;flex-shrink:0">
                <div style="font-size:28px;line-height:1"><?php echo $level==='gold'?'🏅':($level==='silver'?'🥈':($level==='needs_sub'?'⚠️':'🆓'))?></div>
                <div style="font-size:10px;font-weight:800;color:rgba(255,255,255,.9);margin-top:3px;white-space:nowrap;font-family:'Hind Siliguri',sans-serif"><?php echo esc_html( $level_label )?></div>
            </div>
        </div>

        <?php if ( $level === 'needs_sub' ) : ?>
        <div class="sbd-warn">⚠️ আপনার <?php echo $free_limit?>টি ফ্রি অর্ডার শেষ। <a href="<?php echo esc_url( SBR_Subscription::plans_url() )?>" style="color:#1a7a1a;font-weight:700">মেম্বারশিপ নিন →</a></div>
        <?php elseif ( $sub && strtotime( $sub->expires_at ) < strtotime( '+3 days' ) ) : ?>
        <div class="sbd-warn">⚠️ মেম্বারশিপ মেয়াদ শেষ হচ্ছে <?php echo date_i18n( 'j M Y', strtotime( $sub->expires_at ) ?>।</div>
        <?php endif ?>

        <!-- FIX #9: Stats — correct order count, points, membership -->
        <div class="sbd-stats">
            <div class="sbd-sc">
                <div class="sl">মোট পয়েন্ট</div>
                <div class="sn"><?php echo number_format( $points )?></div>
                <div class="ss"><?php echo esc_html( $pts_words )?></div>
            </div>
            <div class="sbd-sc">
                <div class="sl">সম্পন্ন অর্ডার</div>
                <div class="sn"><?php echo $orders_cnt?></div>
                <div class="ss">মোট অর্ডার</div>
            </div>
            <div class="sbd-sc">
                <div class="sl">মেম্বারশিপ</div>
                <?php if ( $level === 'needs_sub' ) : ?>
                <div class="sn" style="font-size:12px;color:#c8080a">সদস্য নন</div>
                <div class="ss"><a href="<?php echo esc_url( SBR_Subscription::plans_url() )?>" style="color:#1a7a1a;font-weight:700;font-size:12px">নিন →</a></div>
                <?php elseif ( $level === 'free' ) : ?>
                <div class="sn" style="font-size:12px;color:#888">ফ্রি</div>
                <div class="ss"><?php echo $free_left?> অর্ডার বাকি</div>
                <?php else : ?>
                <div class="sn" style="font-size:12px;color:<?php echo esc_attr( $p_colors[$level] ?? '#888' )?>"><?php echo esc_html( $tier['emoji'] . ' ' . $tier['label'] )?></div>
                <div class="ss"><?php echo $sub ? date_i18n( 'j M Y', strtotime( $sub->expires_at ) ) : ''?></div>
                <?php endif ?>
            </div>
        </div>

        <!-- FIX #5: Recent orders — product name + qty, no total column -->
        <div class="sbd-sh">
            <h3>📋 সাম্প্রতিক অর্ডার</h3>
            <a href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) )?>">সব দেখুন →</a>
        </div>
        <div class="sbd-ow">
            <?php if ( ! empty( $recent ) ) : ?>
            <table class="sbd-ot">
                <thead><tr>
                    <th>অর্ডার ID</th>
                    <th>তারিখ</th>
                    <th>পণ্য ও পরিমাণ</th>
                    <th>অবস্থা</th>
                </tr></thead>
                <tbody>
                <?php foreach ( $recent as $o ) :
                    $st  = $o->get_status();
                    $si  = SBR_Orders::status_badge( $st );
                    $ep  = (int) $o->get_meta( '_sbr_pts_earned' );
                    $prod = SBR_Orders::product_summary( $o );
                ?>
                <tr>
                    <td><a class="sbd-ol" href="<?php echo esc_url( $o->get_view_order_url() )?>">#<?php echo $o->get_id()?></a></td>
                    <td><?php echo $o->get_date_created()->date_i18n( 'j M, Y' )?></td>
                    <td style="font-size:12px"><?php echo $prod?></td>
                    <td><span class="sbdg" style="background:<?php echo esc_attr( $si[1] )?>;color:<?php echo esc_attr( $si[2] )?>"><?php echo esc_html( $si[0] )?></span></td>
                </tr>
                <?php endforeach ?>
                </tbody>
            </table>
            <?php else : ?>
            <div class="sbd-empty">🛒 এখনো কোনো অর্ডার নেই। <a href="<?php echo esc_url( home_url( '/shop' ) )?>" style="color:#1a7a1a">কেনাকাটা শুরু করুন →</a></div>
            <?php endif ?>
        </div>

        <!-- FIX #6: Subscription plans — text visible, correct Bengali -->
        <div id="sbr-plans" style="font-size:14px;font-weight:700;margin-bottom:12px;color:#1a1a1a">
            মেম্বারশিপ নিন এবং আরো সুবিধা উপভোগ করুন
        </div>
        <div class="sbd-plans">
        <?php foreach ( [ 'silver', 'gold' ] as $plan ) :
            $t         = $tiers[ $plan ] ?? [];
            $is_active = $level === $plan;
            $url       = SBR_Subscription::checkout_url( $plan );
            $hdr       = $p_colors[ $plan ] ?? '#2e8b2e';
        ?>
        <div class="sbd-plan <?php echo $is_active ? 'sbr-on-plan' : ''?>">
            <div class="sbd-ph" style="background:<?php echo esc_attr( $hdr )?>">
                <h4><?php echo $plan === 'gold' ? 'GOLD (সর্বোচ্চ)' : 'SILVER'?></h4>
                <div class="pr">৳<?php echo number_format( $t['price'] ?? 0 )?> / ১ মাস</div>
            </div>
            <div class="sbd-pb">
                <ul>
                <?php foreach ( $t['have'] ?? [] as $b ) : ?>
                <li>
                    <span class="chk">✓</span>
                    <span><?php echo esc_html( $b )?></span>
                </li>
                <?php endforeach ?>
                <?php foreach ( $t['locked'] ?? [] as $b ) : ?>
                <li class="lk">
                    <span class="xmk">✕</span>
                    <span><?php echo esc_html( $b )?></span>
                </li>
                <?php endforeach ?>
                </ul>
            </div>
            <div class="sbd-pf">
                <?php if ( $is_active ) : ?>
                <button class="sbd-pbtn cur">✓ বর্তমান প্ল্যান</button>
                <?php else : ?>
                <a href="<?php echo esc_url( $url )?>" class="sbd-pbtn" style="background:<?php echo esc_attr( $hdr )?>">নিন</a>
                <?php endif ?>
            </div>
        </div>
        <?php endforeach ?>
        </div>

        </div><!-- .sbd -->
        <?php
    }

    // ── Rewards Tab ───────────────────────────────────────────────────────────
    public static function tab_rewards() {
        $uid   = get_current_user_id();
        $bal   = SBR_Points::balance( $uid );
        $words = SBR_Points::to_words( $bal );
        // myCred notice if not active
        $has_mycred = function_exists( 'mycred_get_users_balance' );
        ?>
        <div class="sbr-card" style="padding:24px;text-align:center;margin-bottom:18px">
            <div style="font-size:12px;color:#888;font-weight:600;margin-bottom:8px">বর্তমান পয়েন্ট ব্যালেন্স</div>
            <div style="font-size:52px;font-weight:800;color:#d4a017;line-height:1"><?php echo number_format( $bal )?></div>
            <div style="font-size:12px;color:#aaa;margin-top:6px">(<?php echo esc_html( $words )?>)&nbsp;পয়েন্ট</div>
        </div>
        <?php if ( ! $has_mycred ) : ?>
        <div style="background:#fff3e0;border:1px solid #ffe082;border-radius:10px;padding:14px 16px;margin-bottom:16px;font-size:13px;color:#e65100">
            💡 <strong>myCred plugin সক্রিয় নেই।</strong> WordPress Plugins → Add New থেকে <strong>"myCred"</strong> install করুন এবং activate করুন — তারপর পয়েন্ট সিস্টেম সম্পূর্ণরূপে কাজ করবে।
        </div>
        <?php endif ?>
        <h3 style="font-size:14px;font-weight:700;margin:0 0 10px">📋 সাম্প্রতিক লেনদেন</h3>
        <?php self::history_table( SBR_Points::history( $uid, 10 ) );
    }

    // ── History Tab ───────────────────────────────────────────────────────────
    public static function tab_history() {
        echo '<h3 style="font-size:14px;font-weight:700;margin:0 0 10px">📋 পয়েন্ট ইতিহাস</h3>';
        self::history_table( SBR_Points::history( get_current_user_id(), 50 ) );
    }

    private static function history_table( $rows ) {
        if ( empty( $rows ) ) {
            echo '<div class="sbr-card" style="padding:36px;text-align:center;color:#bbb">কোনো লেনদেন নেই।</div>';
            return;
        }
        echo '<div class="sbr-card"><table style="width:100%;border-collapse:collapse;font-size:13px">';
        echo '<thead><tr style="background:#1a5c1a"><th style="padding:11px 13px;text-align:left;color:#fff;font-weight:700">তারিখ</th><th style="padding:11px 13px;text-align:left;color:#fff;font-weight:700">বিবরণ</th><th style="padding:11px 13px;text-align:right;color:#fff;font-weight:700">পয়েন্ট</th></tr></thead><tbody>';
        foreach ( $rows as $h ) {
            // Support both myCred log object and our fallback table
            $pts   = isset( $h->creds ) ? (int) $h->creds : (int) ( $h->points ?? 0 );
            $date  = isset( $h->time ) ? date_i18n( 'j M, Y', $h->time ) : date_i18n( 'j M, Y', strtotime( $h->created_at ?? 'now' ) );
            $note  = $h->entry ?? ( $h->note ?? '' );
            $color = $pts >= 0 ? '#1a7a1a' : '#c8080a';
            $sign  = $pts >= 0 ? '+' : '';
            echo '<tr style="border-bottom:1px solid #f5f5f5">';
            echo '<td style="padding:10px 13px;color:#777">' . esc_html( $date ) . '</td>';
            echo '<td style="padding:10px 13px">' . esc_html( $note ) . '</td>';
            echo '<td style="padding:10px 13px;text-align:right;font-weight:800;color:' . $color . '">' . $sign . number_format( $pts ) . '</td>';
            echo '</tr>';
        }
        echo '</tbody></table></div>';
    }

    // ── Membership Tab ────────────────────────────────────────────────────────
    public static function tab_membership() {
        $uid    = get_current_user_id();
        $level  = SBR_Membership::get_level( $uid );
        $sub    = SBR_Subscription::get_active( $uid );
        $tiers  = SBR_Membership::tiers();
        $colors = [ 'silver' => '#2e8b2e', 'gold' => '#c8080a' ];

        echo '<h3 style="font-size:14px;font-weight:700;margin:0 0 14px">👑 মেম্বারশিপ প্ল্যান</h3>';

        if ( $sub ) {
            $t = SBR_Membership::tier( $level );
            echo '<div class="sbr-card" style="padding:18px;text-align:center;margin-bottom:16px;border:2px solid #1a7a1a">';
            echo '<div style="font-size:22px;font-weight:800;color:#1a7a1a">' . esc_html( $t['emoji'] . ' ' . $t['label'] ) . '</div>';
            echo '<div style="font-size:13px;color:#555;margin-top:4px">মেয়াদ শেষ: <strong>' . date_i18n( 'j M Y', strtotime( $sub->expires_at ) ) . '</strong></div>';
            echo '</div>';
        }

        echo '<div class="sbd-plans">';
        foreach ( [ 'silver', 'gold' ] as $plan ) {
            $t  = $tiers[ $plan ] ?? [];
            $hdr = $colors[ $plan ] ?? '#2e8b2e';
            $is  = $level === $plan;
            $url = SBR_Subscription::checkout_url( $plan );
            echo '<div class="sbd-plan ' . ( $is ? 'sbr-on-plan' : '' ) . '">';
            echo '<div class="sbd-ph" style="background:' . esc_attr( $hdr ) . '"><h4>' . ( $plan === 'gold' ? 'GOLD (সর্বোচ্চ)' : 'SILVER' ) . '</h4><div class="pr">৳' . number_format( $t['price'] ?? 0 ) . ' / ১ মাস</div></div>';
            echo '<div class="sbd-pb"><ul>';
            foreach ( $t['have'] ?? [] as $b ) echo '<li><span class="chk">✓</span><span>' . esc_html( $b ) . '</span></li>';
            foreach ( $t['locked'] ?? [] as $b ) echo '<li class="lk"><span class="xmk">✕</span><span>' . esc_html( $b ) . '</span></li>';
            echo '</ul></div>';
            echo '<div class="sbd-pf">';
            if ( $is ) echo '<button class="sbd-pbtn cur">✓ বর্তমান প্ল্যান</button>';
            else echo '<a href="' . esc_url( $url ) . '" class="sbd-pbtn" style="background:' . esc_attr( $hdr ) . '">নিন</a>';
            echo '</div></div>';
        }
        echo '</div>';
    }
}
