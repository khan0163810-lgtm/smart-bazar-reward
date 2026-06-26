<?php
/**
 * Plugin Name: Smart Bazar Rewards & Membership
 * Plugin URI:  https://smartbazar.site
 * Description: Complete Rewards, Membership & myCred Integration for Smart Bazar
 * Version:     3.0.0
 * Author:      Smart Bazar
 * Text Domain: sbr
 * Requires PHP: 7.4
 * Requires at least: 5.8
 */
defined( 'ABSPATH' ) || exit;

define( 'SBR_VER',        '3.0.0' );
define( 'SBR_PATH',       plugin_dir_path( __FILE__ ) );
define( 'SBR_URL',        plugin_dir_url( __FILE__ ) );
define( 'SBR_FREE_LIMIT', 15 );

// Autoload all classes
$sbr_files = array(
    'includes/class-sbr-db.php',
    'includes/class-sbr-membership.php',
    'includes/class-sbr-subscription.php',
    'includes/class-sbr-points.php',
    'includes/class-sbr-orders.php',
    'includes/class-sbr-popup.php',
    'includes/class-sbr-email.php',
    'includes/class-sbr-dashboard.php',
    'includes/class-sbr-checkout.php',
    'admin/class-sbr-admin.php',
);
foreach ( $sbr_files as $file ) {
    require_once SBR_PATH . $file;
}

register_activation_hook( __FILE__, array( 'SBR_DB', 'install' ) );

add_action( 'plugins_loaded', 'sbr_init_plugin' );
function sbr_init_plugin() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', 'sbr_wc_missing_notice' );
        return;
    }
    SBR_Membership::init();
    SBR_Subscription::init();
    SBR_Points::init();
    SBR_Orders::init();
    SBR_Popup::init();
    SBR_Email::init();
    SBR_Dashboard::init();
    SBR_Checkout::init();
    SBR_Admin::init();
}

function sbr_wc_missing_notice() {
    echo '<div class="error"><p><strong>Smart Bazar Rewards:</strong> WooCommerce প্রয়োজন।</p></div>';
}
