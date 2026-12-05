<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'WC_Shipping_DeliveryZone' ) ) {
    class WC_Shipping_DeliveryZone extends WC_Shipping_Method {
        public function __construct( $instance_id = 0 ) {
            $this->id                 = 'deliveryzone';
            $this->instance_id        = absint( $instance_id );
            $this->method_title       = __( 'Delivery Zone (Bahrain & GCC)', 'deliveryzone-woocommerce' );
            $this->method_description = __( 'Live Bahrain courier delivery & GCC/International shipping rates from Delivery Zone.', 'deliveryzone-woocommerce' );
            $this->supports           = array(
                'shipping-zones',
                'instance-settings',
                'settings',
            );

            $this->init();
        }

        public function init() {
            $this->init_form_fields();
            $this->init_settings();
            $this->enabled = $this->get_option( 'enabled', 'yes' );
            $this->title   = $this->get_option( 'title', 'Delivery Zone' );

            add_action( 'woocommerce_update_options_shipping_' . $this->id, array( $this, 'process_admin_options' ) );
        }

        public function init_form_fields() {
            $this->form_fields = array(
                'enabled' => array(
                    'title'   => __( 'Enable / Disable', 'deliveryzone-woocommerce' ),
                    'type'    => 'checkbox',
                    'label'   => __( 'Enable Delivery Zone live rates & auto-dispatch', 'deliveryzone-woocommerce' ),
                    'default' => 'yes',
                ),
                'api_key' => array(
                    'title'       => __( 'Delivery Zone API Key', 'deliveryzone-woocommerce' ),
                    'type'        => 'text',
                    'description' => __( 'Enter your wsl_live_... (Production) or wsl_test_... (Sandbox) API key from deliveryzone.bh.', 'deliveryzone-woocommerce' ),
                    'default'     => '',
                ),
                'vehicle_type' => array(
                    'title'   => __( 'Default Bahrain Vehicle', 'deliveryzone-woocommerce' ),
                    'type'    => 'select',
                    'default' => 'bike',
                    'options' => array(
                        'bike' => __( 'Bike', 'deliveryzone-woocommerce' ),
                        'car'  => __( 'Car', 'deliveryzone-woocommerce' ),
                    ),
                ),
                'enable_local_delivery' => array(
                    'title'   => __( 'Local Bahrain Delivery', 'deliveryzone-woocommerce' ),
                    'type'    => 'checkbox',
                    'label'   => __( 'Show Same-Day, Express Instant & Next-Day rates for Bahrain', 'deliveryzone-woocommerce' ),
                    'default' => 'yes',
                ),
                'enable_intl_shipping' => array(
                    'title'   => __( 'GCC & International Shipping', 'deliveryzone-woocommerce' ),
                    'type'    => 'checkbox',
                    'label'   => __( 'Show live multi-carrier shipping rates outside Bahrain', 'deliveryzone-woocommerce' ),
                    'default' => 'yes',
                ),
                'auto_dispatch' => array(
                    'title'   => __( 'Auto-Dispatch Orders', 'deliveryzone-woocommerce' ),
                    'type'    => 'checkbox',
                    'label'   => __( 'Automatically send orders to Delivery Zone on checkout/processing', 'deliveryzone-woocommerce' ),
                    'default' => 'yes',
                ),
                'pickup_city' => array(
                    'title'   => __( 'Store Pickup City (Bahrain)', 'deliveryzone-woocommerce' ),
                    'type'    => 'text',
                    'default' => 'Manama',
                ),
                'pickup_block' => array(
                    'title'   => __( 'Store Pickup Block', 'deliveryzone-woocommerce' ),
                    'type'    => 'text',
                    'default' => '301',
                ),
                'pickup_road' => array(
                    'title'   => __( 'Store Pickup Road', 'deliveryzone-woocommerce' ),
                    'type'    => 'text',
                    'default' => '1',
                ),
                'pickup_building' => array(
                    'title'   => __( 'Store Pickup Building', 'deliveryzone-woocommerce' ),
                    'type'    => 'text',
                    'default' => '1',
                ),
                'pickup_phone' => array(
                    'title'   => __( 'Store Contact Phone', 'deliveryzone-woocommerce' ),
                    'type'    => 'text',
                    'default' => '+973',
                ),
            );
        }

        public function admin_options() {
            parent::admin_options();
            $opts    = get_option( 'woocommerce_deliveryzone_settings', array() );
            $api_key = isset( $opts['api_key'] ) ? trim( $opts['api_key'] ) : '';
            $vehicle = isset( $opts['vehicle_type'] ) ? $opts['vehicle_type'] : 'bike';

            if ( isset( $_GET['dz_test_ok'] ) ) {
                echo '<div class="notice notice-success is-dismissible"><p><strong>Sandbox Test Created:</strong> Tracking <code>' . esc_html( sanitize_text_field( wp_unslash( $_GET['dz_test_ok'] ) ) ) . '</code> (' . esc_html( sanitize_text_field( wp_unslash( $_GET['dz_test_kind'] ?? 'delivery' ) ) ) . '). Isolated in Delivery Zone Sandbox.</p></div>';
            } elseif ( isset( $_GET['dz_test_err'] ) ) {
                echo '<div class="notice notice-error is-dismissible"><p><strong>Sandbox Test Error:</strong> ' . esc_html( sanitize_text_field( wp_unslash( $_GET['dz_test_err'] ) ) ) . '</p></div>';
            }

            if ( ! $api_key ) {
                return;
            }

            $resp = wp_remote_get(
                add_query_arg( array( 'vehicle_type' => $vehicle ), DZ_WC_API_BASE . '/health' ),
                array(
                    'timeout' => 12,
                    'headers' => array( 'X-API-Key' => $api_key ),
                )
            );
            if ( is_wp_error( $resp ) ) {
                echo '<div class="notice notice-error inline" style="padding:12px 16px;margin-top:16px;"><strong>Delivery Zone Connection Error:</strong> ' . esc_html( $resp->get_error_message() ) . '</div>';
                return;
            }
            $body = json_decode( wp_remote_retrieve_body( $resp ), true );
            if ( empty( $body['ok'] ) ) {
                echo '<div class="notice notice-error inline" style="padding:12px 16px;margin-top:16px;"><strong>Delivery Zone Auth Error:</strong> ' . esc_html( $body['detail'] ?? 'Invalid API Key' ) . '</div>';
                return;
            }

            $rates    = ! empty( $body['bahrain_rates'] ) && is_array( $body['bahrain_rates'] ) ? $body['bahrain_rates'] : array();
            $test_del = wp_nonce_url( admin_url( 'admin-post.php?action=dz_wc_sandbox_test&kind=delivery' ), 'dz_wc_sandbox_test' );
            $test_shp = wp_nonce_url( admin_url( 'admin-post.php?action=dz_wc_sandbox_test&kind=shipping' ), 'dz_wc_sandbox_test' );
            ?>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px;margin-top:20px;max-width:1050px;">
                <div style="background:#fff;border:1px solid #ccd0d4;border-radius:8px;padding:16px;">
                    <h3 style="margin-top:0;">Connected Account &amp; Bahrain Rates (<?php echo esc_html( ucfirst( $vehicle ) ); ?>)</h3>
                    <p style="margin:0 0 10px;">
                        <strong>Merchant:</strong> <?php echo esc_html( $body['merchant_name'] ); ?>
                        &nbsp;|&nbsp;
                        <strong>Mode:</strong> <span style="color:#047857;font-weight:700;"><?php echo esc_html( strtoupper( $body['mode'] ) ); ?></span>
                        &nbsp;|&nbsp;
                        <strong>Wallet:</strong> <?php echo esc_html( number_format( floatval( $body['wallet_balance_bhd'] ?? 0 ), 3 ) ); ?> BHD
                    </p>
                    <table class="widefat striped" style="margin-bottom:12px;">
                        <thead><tr><th>Service</th><th>ETA</th><th>Price (BHD)</th></tr></thead>
                        <tbody>
                        <?php foreach ( $rates as $r ) :
                            $is_dyn = ! empty( $r['is_dynamic'] ) && floatval( $r['min_price_bhd'] ) !== floatval( $r['max_price_bhd'] );
                            $price_str = $is_dyn
                                ? number_format( floatval( $r['min_price_bhd'] ), 3 ) . ' – ' . number_format( floatval( $r['max_price_bhd'] ), 3 ) . ' BHD'
                                : number_format( floatval( $r['price_bhd'] ), 3 ) . ' BHD';
                        ?>
                            <tr>
                                <td><strong><?php echo esc_html( $r['label'] ); ?></strong></td>
                                <td><?php echo esc_html( ( $is_dyn ? 'Distance-based · ' : '' ) . $r['eta'] ); ?></td>
                                <td><strong style="color:#D9541E;"><?php echo esc_html( $price_str ); ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <a class="button button-secondary" href="<?php echo esc_url( $test_del ); ?>">+ Test Bahrain Delivery (Sandbox)</a>
                        <a class="button button-secondary" href="<?php echo esc_url( $test_shp ); ?>">+ Test GCC Shipping (Sandbox)</a>
                    </div>
                </div>

                <div style="background:#fff;border:1px solid #ccd0d4;border-radius:8px;padding:16px;">
                    <h3 style="margin-top:0;">International Shipping Calculator</h3>
                    <p style="margin:0 0 10px;color:#50575e;">Preview live GCC &amp; worldwide carrier rates from Bahrain.</p>
                    <div style="display:grid;grid-template-columns:1fr 1fr 80px;gap:8px;margin-bottom:10px;">
                        <select id="dzWcCountry">
                            <option value="SA">Saudi Arabia (SA)</option>
                            <option value="AE">UAE (AE)</option>
                            <option value="KW">Kuwait (KW)</option>
                            <option value="QA">Qatar (QA)</option>
                            <option value="OM">Oman (OM)</option>
                            <option value="GB">UK (GB)</option>
                            <option value="US">US (US)</option>
                        </select>
                        <input type="text" id="dzWcCity" value="Riyadh" placeholder="City">
                        <input type="number" id="dzWcWeight" value="1.0" step="0.5" min="0.5">
                    </div>
                    <button type="button" class="button button-primary" onclick="dzWcCheckRates()">Check Live Shipping Rates</button>
                    <div id="dzWcResults" style="margin-top:12px;"></div>
                </div>
            </div>
            <script>
            async function dzWcCheckRates() {
                const c = document.getElementById('dzWcCountry').value;
                const city = document.getElementById('dzWcCity').value || c;
                const w = document.getElementById('dzWcWeight').value || '1.0';
                const box = document.getElementById('dzWcResults');
                box.innerHTML = '<em>Loading live carrier quotes...</em>';
                try {
                    const r = await fetch('https://deliveryzone.bh/shopify/quote-preview?country=' + encodeURIComponent(c) + '&city=' + encodeURIComponent(city) + '&weight_kg=' + encodeURIComponent(w));
                    const d = await r.json();
                    if (!d.quotes || !d.quotes.length) { box.innerHTML = '<em>No carrier quotes returned.</em>'; return; }
                    box.innerHTML = '<table class="widefat striped"><tbody>' + d.quotes.map(q =>
                        '<tr><td><strong>' + q.carrier + '</strong> — ' + q.service + '</td><td style="text-align:right;"><strong style="color:#D9541E;">' + Number(q.price_bhd).toFixed(3) + ' BHD</strong></td></tr>'
                    ).join('') + '</tbody></table>';
                } catch (e) {
                    box.innerHTML = '<span style="color:#b91c1c;">Failed to fetch quotes.</span>';
                }
            }
            </script>
            <?php
        }

        public function calculate_shipping( $package = array() ) {
            $opts    = get_option( 'woocommerce_deliveryzone_settings', array() );
            $api_key = isset( $opts['api_key'] ) ? trim( $opts['api_key'] ) : '';
            if ( ! $api_key || 'yes' !== ( $opts['enabled'] ?? 'yes' ) ) {
                return;
            }

            $dest       = isset( $package['destination'] ) ? $package['destination'] : array();
            $country    = ! empty( $dest['country'] ) ? strtoupper( $dest['country'] ) : 'BH';
            $city       = ! empty( $dest['city'] ) ? $dest['city'] : 'Manama';
            $postcode   = ! empty( $dest['postcode'] ) ? $dest['postcode'] : '';
            $weight_kg  = 0.0;
            $cart_total = isset( $package['contents_cost'] ) ? floatval( $package['contents_cost'] ) : 10.0;

            if ( ! empty( $package['contents'] ) && is_array( $package['contents'] ) ) {
                foreach ( $package['contents'] as $item ) {
                    if ( isset( $item['data'] ) && is_object( $item['data'] ) && method_exists( $item['data'], 'get_weight' ) ) {
                        $w = floatval( $item['data']->get_weight() );
                        $q = isset( $item['quantity'] ) ? intval( $item['quantity'] ) : 1;
                        if ( $w > 0 ) {
                            $weight_kg += wc_get_weight( $w * $q, 'kg' );
                        }
                    }
                }
            }
            if ( $weight_kg <= 0 ) {
                $weight_kg = 1.0;
            }

            $resp = wp_remote_post(
                DZ_WC_API_BASE . '/rates',
                array(
                    'timeout' => 12,
                    'headers' => array(
                        'Content-Type' => 'application/json',
                        'X-API-Key'    => $api_key,
                    ),
                    'body'    => wp_json_encode( array(
                        'country'               => $country,
                        'city'                  => $city,
                        'postcode'              => $postcode,
                        'weight_kg'             => $weight_kg,
                        'declared_value'        => $cart_total,
                        'vehicle_type'          => $opts['vehicle_type'] ?? 'bike',
                        'enable_local_delivery' => ( $opts['enable_local_delivery'] ?? 'yes' ) === 'yes',
                        'enable_intl_shipping'  => ( $opts['enable_intl_shipping'] ?? 'yes' ) === 'yes',
                        'origin_city'           => $opts['pickup_city'] ?? 'Manama',
                        'origin_block'          => $opts['pickup_block'] ?? '301',
                    ) ),
                )
            );

            if ( is_wp_error( $resp ) ) {
                return;
            }
            $data = json_decode( wp_remote_retrieve_body( $resp ), true );
            if ( empty( $data['rates'] ) || ! is_array( $data['rates'] ) ) {
                return;
            }

            foreach ( $data['rates'] as $rate ) {
                $this->add_rate( array(
                    'id'        => sanitize_key( $rate['id'] ),
                    'label'     => sanitize_text_field( $rate['label'] ),
                    'cost'      => floatval( $rate['cost_bhd'] ),
                    'meta_data' => array(
                        'delivery_type' => $rate['delivery_type'] ?? 'normal',
                    ),
                ) );
            }
        }
    }
}
