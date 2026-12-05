<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class DZ_WC_Order_Sync {
    public static function init() {
        add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'maybe_dispatch_order' ), 20, 1 );
        add_action( 'woocommerce_checkout_order_processed', array( __CLASS__, 'maybe_dispatch_cod_order' ), 20, 1 );
        add_action( 'add_meta_boxes', array( __CLASS__, 'register_meta_box' ) );
        add_action( 'admin_post_dz_wc_manual_dispatch', array( __CLASS__, 'handle_manual_dispatch' ) );
        add_action( 'admin_post_dz_wc_sandbox_test', array( __CLASS__, 'handle_sandbox_test' ) );
    }

    public static function maybe_dispatch_cod_order( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return;
        }
        if ( 'cod' === $order->get_payment_method() ) {
            self::maybe_dispatch_order( $order_id );
        }
    }

    public static function maybe_dispatch_order( $order_id, $force = false ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return;
        }
        if ( $order->get_meta( '_deliveryzone_tracking_number' ) ) {
            return;
        }

        $opts    = get_option( 'woocommerce_deliveryzone_settings', array() );
        $api_key = isset( $opts['api_key'] ) ? trim( $opts['api_key'] ) : '';
        if ( ! $api_key ) {
            return;
        }
        if ( ! $force && 'yes' !== ( $opts['auto_dispatch'] ?? 'yes' ) ) {
            return;
        }

        $delivery_type = 'normal';
        foreach ( $order->get_shipping_methods() as $sm ) {
            $mid = method_exists( $sm, 'get_method_id' ) ? $sm->get_method_id() : '';
            if ( 'deliveryzone' === $mid ) {
                $dt = $sm->get_meta( 'delivery_type' );
                if ( $dt ) {
                    $delivery_type = $dt;
                }
            }
        }

        $weight_kg = 0.0;
        foreach ( $order->get_items() as $item ) {
            $prod = is_callable( array( $item, 'get_product' ) ) ? $item->get_product() : null;
            if ( $prod && method_exists( $prod, 'get_weight' ) ) {
                $w = floatval( $prod->get_weight() );
                if ( $w > 0 ) {
                    $weight_kg += wc_get_weight( $w * intval( $item->get_quantity() ), 'kg' );
                }
            }
        }
        if ( $weight_kg <= 0 ) {
            $weight_kg = 1.0;
        }

        $country = strtoupper( $order->get_shipping_country() ?: $order->get_billing_country() ?: 'BH' );
        $city    = $order->get_shipping_city() ?: $order->get_billing_city() ?: 'Manama';
        $a1      = $order->get_shipping_address_1() ?: $order->get_billing_address_1();
        $a2      = $order->get_shipping_address_2() ?: $order->get_billing_address_2();
        $post    = $order->get_shipping_postcode() ?: $order->get_billing_postcode();
        $name    = trim( ( $order->get_shipping_first_name() ?: $order->get_billing_first_name() ) . ' ' . ( $order->get_shipping_last_name() ?: $order->get_billing_last_name() ) );
        $phone   = $order->get_shipping_phone() ?: $order->get_billing_phone();

        $resp = wp_remote_post(
            DZ_WC_API_BASE . '/orders',
            array(
                'timeout' => 15,
                'headers' => array(
                    'Content-Type' => 'application/json',
                    'X-API-Key'    => $api_key,
                ),
                'body'    => wp_json_encode( array(
                    'order_id'        => $order->get_id(),
                    'order_number'    => $order->get_order_number(),
                    'site_url'        => home_url(),
                    'country'         => $country,
                    'city'            => $city,
                    'address_1'       => $a1,
                    'address_2'       => $a2,
                    'postcode'        => $post,
                    'customer_name'   => $name ?: 'Customer',
                    'customer_phone'  => $phone ?: '+97300000000',
                    'delivery_type'   => $delivery_type,
                    'vehicle_type'    => $opts['vehicle_type'] ?? 'bike',
                    'weight_kg'       => $weight_kg,
                    'is_cod'          => ( 'cod' === $order->get_payment_method() ),
                    'order_total'     => floatval( $order->get_total() ),
                    'pickup_city'     => $opts['pickup_city'] ?? 'Manama',
                    'pickup_block'    => $opts['pickup_block'] ?? '301',
                    'pickup_road'     => $opts['pickup_road'] ?? '1',
                    'pickup_building' => $opts['pickup_building'] ?? '1',
                    'pickup_phone'    => $opts['pickup_phone'] ?? '',
                ) ),
            )
        );

        if ( is_wp_error( $resp ) ) {
            $order->add_order_note( 'Delivery Zone dispatch error: ' . $resp->get_error_message() );
            return;
        }
        $data = json_decode( wp_remote_retrieve_body( $resp ), true );
        if ( ! empty( $data['ok'] ) && ! empty( $data['tracking_number'] ) ) {
            $order->update_meta_data( '_deliveryzone_tracking_number', sanitize_text_field( $data['tracking_number'] ) );
            $order->update_meta_data( '_deliveryzone_tracking_url', esc_url_raw( $data['tracking_url'] ?? '' ) );
            $order->update_meta_data( '_deliveryzone_order_kind', sanitize_text_field( $data['order_kind'] ?? 'delivery' ) );
            $order->save();
            $order->add_order_note( sprintf( 'Dispatched via Delivery Zone (%s). Tracking: %s — %s', $data['order_kind'] ?? 'delivery', $data['tracking_number'], $data['tracking_url'] ?? '' ) );
        } else {
            $order->add_order_note( 'Delivery Zone dispatch failed: ' . wp_remote_retrieve_body( $resp ) );
        }
    }

    public static function register_meta_box() {
        $screens = array( 'shop_order', 'woocommerce_page_wc-orders' );
        foreach ( $screens as $screen ) {
            add_meta_box(
                'dz_wc_tracking_box',
                __( 'Delivery Zone Tracking', 'deliveryzone-woocommerce' ),
                array( __CLASS__, 'render_meta_box' ),
                $screen,
                'side',
                'high'
            );
        }
    }

    public static function render_meta_box( $post_or_order ) {
        $order = is_a( $post_or_order, 'WC_Order' ) ? $post_or_order : wc_get_order( $post_or_order->ID );
        if ( ! $order ) {
            return;
        }
        $trk  = $order->get_meta( '_deliveryzone_tracking_number' );
        $url  = $order->get_meta( '_deliveryzone_tracking_url' );
        $kind = $order->get_meta( '_deliveryzone_order_kind' );
        if ( $trk ) {
            echo '<p><strong>Type:</strong> ' . esc_html( ucfirst( $kind ?: 'delivery' ) ) . '</p>';
            echo '<p><strong>Tracking:</strong> <code>' . esc_html( $trk ) . '</code></p>';
            if ( $url ) {
                echo '<p><a class="button button-primary" target="_blank" href="' . esc_url( $url ) . '">Track Live</a></p>';
            }
        } else {
            $action_url = wp_nonce_url(
                admin_url( 'admin-post.php?action=dz_wc_manual_dispatch&order_id=' . $order->get_id() ),
                'dz_wc_manual_dispatch_' . $order->get_id()
            );
            echo '<p>Not dispatched to Delivery Zone yet.</p>';
            echo '<p><a class="button button-primary" href="' . esc_url( $action_url ) . '">Send to Delivery Zone</a></p>';
        }
    }

    public static function handle_manual_dispatch() {
        $order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
        if ( ! $order_id || ! current_user_can( 'edit_shop_orders' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'dz_wc_manual_dispatch_' . $order_id );
        self::maybe_dispatch_order( $order_id, true );
        wp_safe_redirect( wp_get_referer() ?: admin_url( 'edit.php?post_type=shop_order' ) );
        exit;
    }

    public static function handle_sandbox_test() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'dz_wc_sandbox_test' );
        $kind    = isset( $_GET['kind'] ) && 'shipping' === $_GET['kind'] ? 'shipping' : 'delivery';
        $opts    = get_option( 'woocommerce_deliveryzone_settings', array() );
        $api_key = isset( $opts['api_key'] ) ? trim( $opts['api_key'] ) : '';
        $back    = admin_url( 'admin.php?page=wc-settings&tab=shipping&section=deliveryzone' );

        if ( ! $api_key ) {
            wp_safe_redirect( add_query_arg( 'dz_test_err', 'Missing API Key', $back ) );
            exit;
        }
        $resp = wp_remote_post(
            DZ_WC_API_BASE . '/test-order',
            array(
                'timeout' => 15,
                'headers' => array(
                    'Content-Type' => 'application/json',
                    'X-API-Key'    => $api_key,
                ),
                'body'    => wp_json_encode( array(
                    'kind'            => $kind,
                    'site_url'        => home_url(),
                    'vehicle_type'    => $opts['vehicle_type'] ?? 'bike',
                    'pickup_city'     => $opts['pickup_city'] ?? 'Manama',
                    'pickup_block'    => $opts['pickup_block'] ?? '301',
                    'pickup_road'     => $opts['pickup_road'] ?? '1',
                    'pickup_building' => $opts['pickup_building'] ?? '1',
                    'pickup_phone'    => $opts['pickup_phone'] ?? '',
                ) ),
            )
        );
        if ( is_wp_error( $resp ) ) {
            wp_safe_redirect( add_query_arg( 'dz_test_err', $resp->get_error_message(), $back ) );
            exit;
        }
        $data = json_decode( wp_remote_retrieve_body( $resp ), true );
        if ( ! empty( $data['ok'] ) && ! empty( $data['tracking_number'] ) ) {
            wp_safe_redirect( add_query_arg( array( 'dz_test_ok' => $data['tracking_number'], 'dz_test_kind' => $kind ), $back ) );
            exit;
        }
        wp_safe_redirect( add_query_arg( 'dz_test_err', $data['detail'] ?? 'Sandbox test failed', $back ) );
        exit;
    }
}
