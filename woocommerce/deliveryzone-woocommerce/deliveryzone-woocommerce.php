<?php
/**
 * Plugin Name: Delivery Zone Bahrain & GCC Shipping
 * Plugin URI: https://deliveryzone.bh/api/v1/documentation
 * Description: Live Bahrain same-day/express/next-day courier delivery rates (starting from 0.8 BHD), GCC & worldwide multi-carrier shipping, automatic order dispatch, and live tracking sync for WooCommerce.
 * Version: 1.0.0
 * Author: Delivery Zone Bahrain
 * Author URI: https://deliveryzone.bh
 * Text Domain: deliveryzone-woocommerce
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * WC requires at least: 7.0
 * WC tested up to: 9.4
 * License: MIT
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'DZ_WC_VERSION', '1.0.0' );
define( 'DZ_WC_API_BASE', 'https://deliveryzone.bh/woocommerce' );
define( 'DZ_WC_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );

// Declare WooCommerce HPOS (High-Performance Order Storage) compatibility
add_action( 'before_woocommerce_init', function () {
    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
    }
} );

add_action( 'plugins_loaded', function () {
    if ( ! class_exists( 'WooCommerce' ) ) {
        return;
    }

    require_once DZ_WC_PLUGIN_PATH . 'includes/class-wc-shipping-deliveryzone.php';
    require_once DZ_WC_PLUGIN_PATH . 'includes/class-dz-order-sync.php';

    add_filter( 'woocommerce_shipping_methods', function ( $methods ) {
        $methods['deliveryzone'] = 'WC_Shipping_DeliveryZone';
        return $methods;
    } );

    DZ_WC_Order_Sync::init();
} );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
    $url = admin_url( 'admin.php?page=wc-settings&tab=shipping&section=deliveryzone' );
    array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'deliveryzone-woocommerce' ) . '</a>' );
    return $links;
} );
