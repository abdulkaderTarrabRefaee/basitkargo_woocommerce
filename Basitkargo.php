<?php
/*
Plugin Name: Basit Kargo WooCommerce Integration
Plugin URI: https://basitkargo.com
Description: Developed by Abdelkader Tarrab Refaee — Complete integration between WooCommerce and Basit Kargo API. Automatically create and manage shipments directly from WooCommerce.
Version: 3.1.0
Author: Abdelkader
Author URI: https://github.com/abdulkaderTarrabRefaee/basitkargo_woocommerce
Requires at least: 5.0
Requires PHP: 7.2
Text Domain: basit-kargo
Domain Path: /languages
License: GPL v2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
*/

defined( 'ABSPATH' ) || exit;

// Define constants
define( 'BASIT_KARGO_VERSION', '3.1.0' );
define( 'BASIT_KARGO_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'BASIT_KARGO_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'BASIT_KARGO_DEBUG', true ); // Set to false in production

/**
 * Check if WooCommerce is active
 */
add_action( 'plugins_loaded', 'basit_kargo_init' );

function basit_kargo_init() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', 'basit_kargo_wc_missing_notice' );
        return;
    }
    
    basit_kargo_setup_plugin();
}

function basit_kargo_wc_missing_notice() {
    ?>
    <div class="notice notice-error">
        <p><strong>Basit Kargo:</strong> This plugin requires WooCommerce to be installed and active.</p>
    </div>
    <?php
}

/**
 * Setup plugin hooks and filters
 */
function basit_kargo_setup_plugin() {
    // Admin menu
    add_action( 'admin_menu', 'basit_kargo_add_admin_menu' );
    add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'basit_kargo_add_settings_link' );
    
    // Order processing
    add_action( 'woocommerce_order_status_processing', 'basit_kargo_create_shipment', 10, 1 );
    add_action( 'woocommerce_order_status_completed', 'basit_kargo_mark_as_delivered', 10, 1 );
    
    // Meta box
    add_action( 'add_meta_boxes', 'basit_kargo_add_order_meta_box' );
    
    // Order columns
    add_filter( 'manage_edit-shop_order_columns', 'basit_kargo_add_order_column', 20 );
    add_action( 'manage_shop_order_posts_custom_column', 'basit_kargo_order_column_content', 20, 2 );
    
    // AJAX handlers
    add_action( 'wp_ajax_basit_kargo_create_shipment_manual', 'basit_kargo_ajax_create_shipment' );
    add_action( 'wp_ajax_basit_kargo_cancel_shipment', 'basit_kargo_ajax_cancel_shipment' );
    add_action( 'wp_ajax_basit_kargo_get_label', 'basit_kargo_ajax_get_label' );
    add_action( 'wp_ajax_basit_kargo_test_connection', 'basit_kargo_ajax_test_connection' );
    
    // REST API
    add_action( 'rest_api_init', 'basit_kargo_register_rest_routes' );
    
    // Customer tracking display
    add_action( 'woocommerce_order_details_after_order_table', 'basit_kargo_display_tracking_info', 10, 1 );
    
    // Admin scripts
    add_action( 'admin_enqueue_scripts', 'basit_kargo_enqueue_admin_scripts' );
}

/**
 * Add admin menu
 */
function basit_kargo_add_admin_menu() {
    add_submenu_page(
        'woocommerce',
        'Basit Kargo Settings',
        'Basit Kargo',
        'manage_woocommerce',
        'basit-kargo-settings',
        'basit_kargo_render_settings_page'
    );
}

function basit_kargo_add_settings_link( $links ) {
    $settings_link = '<a href="admin.php?page=basit-kargo-settings">Settings</a>';
    array_unshift( $links, $settings_link );
    return $links;
}

/**
 * Settings page
 */
function basit_kargo_render_settings_page() {
    // Save settings
    if ( isset( $_POST['basit_kargo_save'] ) && check_admin_referer( 'basit_kargo_settings', 'basit_kargo_nonce' ) ) {
        update_option( 'basit_kargo_api_token', sanitize_text_field( $_POST['api_token'] ) );
        update_option( 'basit_kargo_default_handler', sanitize_text_field( $_POST['default_handler'] ) );
        update_option( 'basit_kargo_auto_create', isset( $_POST['auto_create'] ) ? '1' : '0' );
        update_option( 'basit_kargo_sender_name', sanitize_text_field( $_POST['sender_name'] ) );
        update_option( 'basit_kargo_sender_phone', sanitize_text_field( $_POST['sender_phone'] ) );
        update_option( 'basit_kargo_debug_mode', isset( $_POST['debug_mode'] ) ? '1' : '0' );
        
        echo '<div class="notice notice-success"><p>Settings saved successfully!</p></div>';
    }
    
    $api_token = get_option( 'basit_kargo_api_token', '' );
    $default_handler = get_option( 'basit_kargo_default_handler', 'FAST' );
    $auto_create = get_option( 'basit_kargo_auto_create', '1' );
    $sender_name = get_option( 'basit_kargo_sender_name', '' );
    $sender_phone = get_option( 'basit_kargo_sender_phone', '' );
    $debug_mode = get_option( 'basit_kargo_debug_mode', '0' );
    
    // Get handlers list
    $handlers = basit_kargo_get_handlers();
    
    ?>
    <div class="wrap basit-kargo-settings">
        <h1>⚙️ Basit Kargo Settings</h1>
        
        <form method="post" action="">
            <?php wp_nonce_field( 'basit_kargo_settings', 'basit_kargo_nonce' ); ?>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="api_token">🔑 API Token *</label>
                    </th>
                    <td>
                        <input type="text" 
                               name="api_token" 
                               id="api_token" 
                               value="<?php echo esc_attr( $api_token ); ?>" 
                               class="regular-text"
                               required />
                        <p class="description">
                            Get your token from 
                            <a href="https://basitkargo.com/panel/settings/api" target="_blank">Basit Kargo Panel</a>
                        </p>
                        <button type="button" id="test-connection" class="button button-secondary" style="margin-top: 5px;">
                            🔌 Test Connection
                        </button>
                        <span id="test-result" style="margin-left: 10px;"></span>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="sender_name">👤 Sender Name *</label>
                    </th>
                    <td>
                        <input type="text" 
                               name="sender_name" 
                               id="sender_name" 
                               value="<?php echo esc_attr( $sender_name ); ?>" 
                               class="regular-text"
                               required />
                        <p class="description">Your store or company name</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="sender_phone">📱 Sender Phone *</label>
                    </th>
                    <td>
                        <input type="text" 
                               name="sender_phone" 
                               id="sender_phone" 
                               value="<?php echo esc_attr( $sender_phone ); ?>" 
                               class="regular-text"
                               required />
                        <p class="description">10 digits without leading zero (e.g., 5551234567)</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="default_handler">🚚 Default Shipping Company</label>
                    </th>
                    <td>
                        <select name="default_handler" id="default_handler" class="regular-text">
                            <option value="FAST" <?php selected( $default_handler, 'FAST' ); ?>>
                                💰 Cheapest (FAST)
                            </option>
                            <option value="ECONOMIC" <?php selected( $default_handler, 'ECONOMIC' ); ?>>
                                ⚡ Fastest (ECONOMIC)
                            </option>
                            <?php if ( ! empty( $handlers ) ): ?>
                                <optgroup label="Specific Companies">
                                    <?php foreach ( $handlers as $handler ): ?>
                                        <option value="<?php echo esc_attr( $handler['code'] ); ?>" 
                                                <?php selected( $default_handler, $handler['code'] ); ?>>
                                            <?php echo esc_html( $handler['name'] ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                        </select>
                        <p class="description">
                            Select the shipping company to use by default<br>
                            • FAST = Automatically chooses cheapest price<br>
                            • ECONOMIC = Automatically chooses fastest delivery
                        </p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="auto_create">⚙️ Auto-create Shipment</label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" 
                                   name="auto_create" 
                                   id="auto_create" 
                                   value="1" 
                                   <?php checked( $auto_create, '1' ); ?> />
                            Automatically create shipment when order status changes to "Processing"
                        </label>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="debug_mode">🐛 Debug Mode</label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" 
                                   name="debug_mode" 
                                   id="debug_mode" 
                                   value="1" 
                                   <?php checked( $debug_mode, '1' ); ?> />
                            Enable detailed logging (check WooCommerce → Status → Logs)
                        </label>
                        <p class="description">Enable this to troubleshoot issues. Disable in production.</p>
                    </td>
                </tr>
            </table>
            
            <p class="submit">
                <button type="submit" name="basit_kargo_save" class="button button-primary">
                    💾 Save Settings
                </button>
            </p>
        </form>
        
        <?php if ( ! empty( $api_token ) ): ?>
            <hr>
            <h2>📊 Account Information</h2>
            <?php
            $balance = basit_kargo_get_balance();
            if ( $balance !== false ) {
                echo '<p><strong>Current Balance:</strong> ' . number_format( $balance, 2 ) . ' TL</p>';
            } else {
                echo '<p style="color: #d63638;">Unable to fetch balance. Please check your API token.</p>';
            }
            ?>
        <?php endif; ?>
        
        <hr>
        <h2>📖 Quick Guide</h2>
        <ol>
            <li>Enter your API Token from Basit Kargo panel</li>
            <li>Enter sender information (store name and phone)</li>
            <li>Choose default shipping company</li>
            <li>Enable/disable automatic shipment creation</li>
            <li>When you create a new order, a shipment will be created automatically (if enabled)</li>
            <li>You can create/cancel shipments manually from the order page</li>
        </ol>
        
        <hr>
        <h2>🔍 Debug Log</h2>
        <p>
            View logs at: <strong>WooCommerce → Status → Logs → Select "basit-kargo"</strong><br>
            <?php if ( $debug_mode === '1' ): ?>
                <span style="color: #46b450;">✅ Debug mode is enabled</span>
            <?php else: ?>
                <span style="color: #999;">Debug mode is disabled. Enable it above to see detailed logs.</span>
            <?php endif; ?>
        </p>
        
        <?php if ( $debug_mode === '1' ): ?>
            <h3>📄 Separate Log File</h3>
            <p>
                All API calls are also saved to: <br>
                <code style="background: #f0f0f1; padding: 5px 10px; display: inline-block; border-radius: 3px; margin: 10px 0;">
                    <?php echo WP_CONTENT_DIR . '/basit-kargo-debug.log'; ?>
                </code>
            </p>
            
            <?php 
            $log_file = WP_CONTENT_DIR . '/basit-kargo-debug.log';
            if ( file_exists( $log_file ) ): 
                $log_size = size_format( filesize( $log_file ) );
            ?>
                <p>
                    <strong>Log file size:</strong> <?php echo $log_size; ?><br>
                    <strong>Last modified:</strong> <?php echo date( 'Y-m-d H:i:s', filemtime( $log_file ) ); ?>
                </p>
                
                <p>
                    <a href="<?php echo add_query_arg( 'basit_kargo_view_log', '1' ); ?>" 
                       class="button button-secondary" 
                       target="_blank">
                        📖 View Log File
                    </a>
                    
                    <a href="<?php echo add_query_arg( 'basit_kargo_download_log', '1' ); ?>" 
                       class="button button-secondary">
                        💾 Download Log File
                    </a>
                    
                    <button type="button" 
                            id="clear-log" 
                            class="button button-secondary">
                        🗑️ Clear Log File
                    </button>
                </p>
                
                <h3>📋 Recent Log Entries (Last 50 lines):</h3>
                <div style="background: #1e1e1e; color: #d4d4d4; padding: 15px; border-radius: 5px; max-height: 400px; overflow-y: auto; font-family: 'Courier New', monospace; font-size: 12px; line-height: 1.5;">
                    <?php
                    $log_content = file_get_contents( $log_file );
                    $log_lines = explode( "\n", $log_content );
                    $recent_lines = array_slice( $log_lines, -50 );
                    echo esc_html( implode( "\n", $recent_lines ) );
                    ?>
                </div>
            <?php else: ?>
                <p style="color: #999;">
                    📝 Log file will be created after the first API call when debug mode is enabled.
                </p>
            <?php endif; ?>
            
            <h3>🔍 How to Access via FTP/cPanel:</h3>
            <ol>
                <li>Connect to your server via FTP or cPanel File Manager</li>
                <li>Navigate to: <code>wp-content/</code></li>
                <li>Find file: <code>basit-kargo-debug.log</code></li>
                <li>Download or view the file</li>
            </ol>
            
            <div style="background: #fff3cd; border: 1px solid #ffc107; padding: 10px; border-radius: 5px; margin-top: 15px;">
                <strong>⚠️ Important:</strong> The log file contains sensitive information including API tokens. 
                Keep it secure and delete it when debugging is complete.
            </div>
        <?php endif; ?>
    </div>
    
    <style>
        .basit-kargo-settings h1 {
            font-size: 23px;
            padding: 9px 0;
            line-height: 1.3;
        }
        .basit-kargo-settings .form-table th {
            padding: 20px 10px 20px 0;
            font-weight: 600;
        }
        .basit-kargo-settings .form-table td {
            padding: 15px 10px;
        }
        .basit-kargo-settings .description {
            color: #646970;
            font-style: italic;
        }
    </style>
    <?php
}

/**
 * Add meta box to order edit page
 */
function basit_kargo_add_order_meta_box() {
    add_meta_box(
        'basit_kargo_shipment_info',
        '📦 Basit Kargo Shipment Information',
        'basit_kargo_render_order_meta_box',
        'shop_order',
        'side',
        'high'
    );
}

function basit_kargo_render_order_meta_box( $post ) {
    $order = wc_get_order( $post->ID );
    $shipment_id = $order->get_meta( '_basit_kargo_shipment_id' );
    $barcode = $order->get_meta( '_basit_kargo_barcode' );
    $tracking_link = $order->get_meta( '_basit_kargo_tracking_link' );
    $handler_name = $order->get_meta( '_basit_kargo_handler_name' );
    $status = $order->get_meta( '_basit_kargo_status' );
    $shipment_cost = $order->get_meta( '_basit_kargo_shipment_cost' );
    $error_message = $order->get_meta( '_basit_kargo_last_error' );
    
    ?>
    <div class="basit-kargo-meta-box">
        <?php if ( ! empty( $shipment_id ) ): ?>
            <!-- Existing shipment info -->
            <div class="shipment-info">
                <p><strong>Status:</strong> 
                    <span class="status-badge status-<?php echo esc_attr( strtolower( $status ) ); ?>">
                        <?php echo basit_kargo_translate_status( $status ); ?>
                    </span>
                </p>
                
                <?php if ( ! empty( $handler_name ) ): ?>
                    <p><strong>Carrier:</strong> <?php echo esc_html( $handler_name ); ?></p>
                <?php endif; ?>
                
                <?php if ( ! empty( $barcode ) ): ?>
                    <p><strong>Tracking Number:</strong> 
                        <code style="background: #f0f0f1; padding: 3px 6px; border-radius: 3px;">
                            <?php echo esc_html( $barcode ); ?>
                        </code>
                    </p>
                <?php endif; ?>
                
                <?php if ( ! empty( $tracking_link ) ): ?>
                    <p>
                        <a href="<?php echo esc_url( $tracking_link ); ?>" 
                           target="_blank" 
                           class="button button-secondary">
                            🔍 Track Shipment
                        </a>
                    </p>
                <?php endif; ?>
                
                <?php if ( ! empty( $shipment_cost ) ): ?>
                    <p><strong>Shipping Cost:</strong> <?php echo number_format( $shipment_cost, 2 ); ?> TL</p>
                <?php endif; ?>
                
                <hr>
                
                <!-- Action buttons -->
                <p>
                    <button type="button" 
                            class="button button-primary basit-kargo-get-label" 
                            data-order-id="<?php echo esc_attr( $post->ID ); ?>"
                            data-shipment-id="<?php echo esc_attr( $shipment_id ); ?>">
                        🏷️ Download Label
                    </button>
                </p>
                
                <p>
                    <button type="button" 
                            class="button button-secondary basit-kargo-refresh-status" 
                            data-order-id="<?php echo esc_attr( $post->ID ); ?>"
                            data-shipment-id="<?php echo esc_attr( $shipment_id ); ?>">
                        🔄 Refresh Status
                    </button>
                </p>
                
                <?php if ( in_array( $status, [ 'NEW', 'READY_TO_SHIP' ] ) ): ?>
                    <p>
                        <button type="button" 
                                class="button button-link-delete basit-kargo-cancel-shipment" 
                                data-order-id="<?php echo esc_attr( $post->ID ); ?>"
                                data-shipment-id="<?php echo esc_attr( $shipment_id ); ?>">
                            ❌ Cancel Shipment
                        </button>
                    </p>
                <?php endif; ?>
            </div>
            
        <?php else: ?>
            <!-- No shipment - show create button -->
            <div class="no-shipment">
                <?php if ( ! empty( $error_message ) ): ?>
                    <div class="error-message" style="background: #ffebe9; border: 1px solid #d63638; padding: 10px; margin-bottom: 10px; border-radius: 3px;">
                        <p style="margin: 0; color: #d63638; font-size: 12px;">
                            <strong>❌ Last Error:</strong><br>
                            <?php echo esc_html( $error_message ); ?>
                        </p>
                        <button type="button" class="button-link" onclick="jQuery(this).parent().remove();" style="margin-top: 5px; color: #d63638;">
                            Clear error
                        </button>
                    </div>
                <?php else: ?>
                    <p style="color: #d63638;">⚠️ No shipment created for this order</p>
                <?php endif; ?>
                
                <p>
                    <button type="button" 
                            class="button button-primary basit-kargo-create-shipment" 
                            data-order-id="<?php echo esc_attr( $post->ID ); ?>">
                        📦 Create Shipment
                    </button>
                </p>
            </div>
        <?php endif; ?>
        
        <div class="basit-kargo-message" style="display:none; margin-top: 10px;"></div>
    </div>
    
    <style>
        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-new { background: #f0f6fc; color: #0969da; }
        .status-ready_to_ship { background: #fff8c5; color: #7d4e00; }
        .status-shipped { background: #ddf4ff; color: #0969da; }
        .status-completed { background: #dafbe1; color: #116329; }
        .status-needs_support { background: #ffebe9; color: #d1242f; }
        .basit-kargo-meta-box .button { width: 100%; margin-bottom: 5px; }
    </style>
    <?php
}

/**
 * Add column to orders list
 */
function basit_kargo_add_order_column( $columns ) {
    $new_columns = array();
    
    foreach ( $columns as $key => $value ) {
        $new_columns[ $key ] = $value;
        
        if ( $key === 'order_status' ) {
            $new_columns['basit_kargo_tracking'] = '📦 Basit Kargo';
        }
    }
    
    return $new_columns;
}

function basit_kargo_order_column_content( $column, $post_id ) {
    if ( $column === 'basit_kargo_tracking' ) {
        $order = wc_get_order( $post_id );
        $barcode = $order->get_meta( '_basit_kargo_barcode' );
        $status = $order->get_meta( '_basit_kargo_status' );
        
        if ( ! empty( $barcode ) ) {
            echo '<span class="basit-kargo-status ' . esc_attr( strtolower( $status ) ) . '">';
            echo basit_kargo_translate_status( $status );
            echo '</span><br>';
            echo '<small>' . esc_html( $barcode ) . '</small>';
        } else {
            echo '<span style="color: #999;">—</span>';
        }
    }
}

/**
 * Create shipment automatically
 */
function basit_kargo_create_shipment( $order_id ) {
    // Check if auto-create is enabled
    if ( get_option( 'basit_kargo_auto_create', '1' ) !== '1' ) {
        return;
    }
    
    $order = wc_get_order( $order_id );
    
    // Check if shipment already exists
    if ( ! empty( $order->get_meta( '_basit_kargo_shipment_id' ) ) ) {
        return;
    }
    
    $result = basit_kargo_process_create_shipment( $order );
    
    if ( $result['success'] ) {
        $note = 'Basit Kargo shipment created with ID: ' . $result['shipment_id'];
        if ( ! empty( $result['barcode'] ) ) {
            $note .= ', tracking number: ' . $result['barcode'];
        }
        $order->add_order_note( $note );
    } else {
        $order->add_order_note( 'Basit Kargo shipment creation failed: ' . $result['message'] );
    }
}

/**
 * Process shipment creation
 */
function basit_kargo_process_create_shipment( $order ) {
    $api_token = get_option( 'basit_kargo_api_token', '' );
    
    if ( empty( $api_token ) ) {
        return [
            'success' => false,
            'message' => 'API Token not configured. Please check settings.'
        ];
    }
    
    // Prepare data
    $order_id = $order->get_id();
    $handler_code = get_option( 'basit_kargo_default_handler', 'FAST' );
    
    // Product items
    $items = [];
    $packages = [];
    $total_weight = 0;
    
    foreach ( $order->get_items() as $item ) {
        $product = $item->get_product();
        
        if ( $product ) {
            $items[] = [
                'name' => $item->get_name(),
                'code' => $product->get_sku() ?: 'PROD-' . $product->get_id(),
                'quantity' => (string) $item->get_quantity()
            ];
            
            // Calculate weight and dimensions
            $weight = $product->get_weight() ?: 1;
            $total_weight += $weight * $item->get_quantity();
            
            $packages[] = [
                'height' => (int) ( $product->get_height() ?: 10 ),
                'width' => (int) ( $product->get_width() ?: 15 ),
                'depth' => (int) ( $product->get_length() ?: 5 ),
                'weight' => (float) $weight
            ];
        }
    }
    
    // Use default package if no product dimensions
    if ( empty( $packages ) ) {
        $packages[] = [
            'height' => 10,
            'width' => 15,
            'depth' => 5,
            'weight' => max( $total_weight, 1 )
        ];
    }
    
    // COD payment
    $payment_method = $order->get_payment_method();
    $collect = 0;
    $collect_type = 'CASH';
    
    if ( $payment_method === 'cod' ) {
        $collect = (float) $order->get_total();
        $collect_type = 'CASH';
    }
    
    // Prepare payload
    // IMPORTANT: In WooCommerce for Turkey:
    // - get_shipping_state() returns state CODE like "TR34" (not city name!)
    // - get_shipping_city() returns the district (İlçe) like "Kağıthane"
    // But Basit Kargo API expects:
    // - city = main city NAME (İstanbul, not TR34)
    // - town = district (Kağıthane)
    
    $wc_city = $order->get_shipping_city(); // This is the district (İlçe)
    $wc_state = $order->get_shipping_state(); // This is the state CODE (TR34)
    
    // Convert state code to city name
    $api_city = basit_kargo_get_city_name( $wc_state );
    $api_town = ! empty( $wc_city ) ? $wc_city : 'Merkez';
    
    // If city is empty, use town as city
    if ( empty( $api_city ) || $api_city === $wc_state ) {
        $api_city = $wc_city;
        $api_town = 'Merkez';
    }
    
    $payload = [
        'handlerCode' => $handler_code,
        'content' => [
            'name' => 'Order #' . $order->get_order_number(),
            'code' => '#' . $order->get_order_number(),
            'items' => $items,
            'packages' => $packages
        ],
        'client' => [
            'name' => trim( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() ),
            'phone' => basit_kargo_format_phone( $order->get_billing_phone() ),
            'city' => $api_city,
            'town' => $api_town,
            'address' => trim( $order->get_shipping_address_1() . ' ' . $order->get_shipping_address_2() )
        ]
    ];
    
    // Add COD if applicable
    if ( $collect > 0 ) {
        $payload['collect'] = $collect;
        $payload['collectOnDeliveryType'] = $collect_type;
    }
    
    // Log the request if debug mode is enabled
    basit_kargo_log( 'Creating shipment for order #' . $order_id );
    basit_kargo_log( 'WooCommerce Data:', [
        'wc_city (district)' => $wc_city,
        'wc_state (code)' => $wc_state,
        'api_city (converted)' => $api_city,
        'api_town (district)' => $api_town,
        'billing_phone' => $order->get_billing_phone(),
        'formatted_phone' => basit_kargo_format_phone( $order->get_billing_phone() ),
        'customer_name' => trim( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() ),
        'address_1' => $order->get_shipping_address_1(),
        'address_2' => $order->get_shipping_address_2()
    ] );
    basit_kargo_log( 'Payload to be sent:', $payload );
    
    // Prepare request headers
    $request_headers = [
        'Content-Type' => 'application/json',
        'Authorization' => 'Bearer ' . $api_token
    ];
    
    // Send request to API
    $api_url = 'https://basitkargo.com/api/v2/order';
    
    $response = wp_remote_post( $api_url, [
        'headers' => $request_headers,
        'body' => json_encode( $payload ),
        'timeout' => 30
    ] );
    
    // Log the complete API call
    basit_kargo_log_api_call(
        $api_url,
        'POST',
        $request_headers,
        json_encode( $payload, JSON_PRETTY_PRINT ),
        $response
    );
    
    if ( is_wp_error( $response ) ) {
        $error_msg = 'Connection error: ' . $response->get_error_message();
        basit_kargo_log( 'ERROR: ' . $error_msg );
        
        $order->update_meta_data( '_basit_kargo_last_error', $error_msg );
        $order->save();
        
        return [
            'success' => false,
            'message' => $error_msg
        ];
    }
    
    $body = wp_remote_retrieve_body( $response );
    $data = json_decode( $body, true );
    $status_code = wp_remote_retrieve_response_code( $response );
    
    // Log the response
    basit_kargo_log( 'Response status: ' . $status_code );
    basit_kargo_log( 'Response body: ' . $body );
    
    if ( $status_code !== 200 || empty( $data['id'] ) ) {
        $error_message = '';
        
        // Try to get detailed error message
        if ( ! empty( $data['validationFailedMessage'] ) ) {
            $error_message = $data['validationFailedMessage'];
        } elseif ( ! empty( $data['message'] ) ) {
            $error_message = $data['message'];
        } elseif ( ! empty( $data['error'] ) ) {
            $error_message = $data['error'];
        } else {
            $error_message = 'API returned status ' . $status_code . '. Response: ' . substr( $body, 0, 200 );
        }
        
        basit_kargo_log( 'ERROR: ' . $error_message );
        
        // Save error to order meta
        $order->update_meta_data( '_basit_kargo_last_error', $error_message );
        $order->save();
        
        return [
            'success' => false,
            'message' => $error_message,
            'response' => $data,
            'status_code' => $status_code
        ];
    }
    
    // Save shipment information
    $order->update_meta_data( '_basit_kargo_shipment_id', $data['id'] );
    $order->update_meta_data( '_basit_kargo_status', $data['status'] );
    $order->delete_meta_data( '_basit_kargo_last_error' ); // Clear previous error
    
    // Barcode might be null initially, save if available
    if ( ! empty( $data['barcode'] ) ) {
        $order->update_meta_data( '_basit_kargo_barcode', $data['barcode'] );
    } else {
        basit_kargo_log( 'Note: Barcode not available yet. Shipment ID: ' . $data['id'] );
    }
    
    // Save handler info if available
    if ( ! empty( $data['shipmentInfo']['handler']['name'] ) ) {
        $order->update_meta_data( '_basit_kargo_handler_name', $data['shipmentInfo']['handler']['name'] );
        $order->update_meta_data( '_basit_kargo_handler_code', $data['shipmentInfo']['handler']['code'] );
    }
    
    // Save tracking link if available
    if ( ! empty( $data['shipmentInfo']['handlerShipmentTrackingLink'] ) ) {
        $order->update_meta_data( '_basit_kargo_tracking_link', $data['shipmentInfo']['handlerShipmentTrackingLink'] );
    }
    
    // Save cost if available
    if ( ! empty( $data['priceInfo']['totalCost'] ) && $data['priceInfo']['totalCost'] > 0 ) {
        $order->update_meta_data( '_basit_kargo_shipment_cost', $data['priceInfo']['totalCost'] );
    }
    
    $order->save();
    
    basit_kargo_log( 'SUCCESS: Shipment created with ID: ' . $data['id'] );
    if ( ! empty( $data['barcode'] ) ) {
        basit_kargo_log( 'Barcode: ' . $data['barcode'] );
    }
    
    $result = [
        'success' => true,
        'message' => 'Shipment created successfully',
        'shipment_id' => $data['id'],
        'data' => $data
    ];
    
    // Add barcode to result if available
    if ( ! empty( $data['barcode'] ) ) {
        $result['barcode'] = $data['barcode'];
    }
    
    return $result;
}

/**
 * Cancel shipment
 */
function basit_kargo_cancel_shipment( $order_id, $shipment_id ) {
    $api_token = get_option( 'basit_kargo_api_token', '' );
    
    if ( empty( $api_token ) ) {
        return [
            'success' => false,
            'message' => 'API Token not configured'
        ];
    }
    
    basit_kargo_log( 'Cancelling shipment with ID: ' . $shipment_id );
    
    $request_headers = [
        'Authorization' => 'Bearer ' . $api_token
    ];
    
    $response = wp_remote_request( 'https://basitkargo.com/api/v2/order/' . $shipment_id, [
        'method' => 'DELETE',
        'headers' => $request_headers,
        'timeout' => 15
    ] );
    
    // Log the API call
    basit_kargo_log_api_call(
        'https://basitkargo.com/api/v2/order/' . $shipment_id,
        'DELETE',
        $request_headers,
        '',
        $response
    );
    
    if ( is_wp_error( $response ) ) {
        basit_kargo_log( 'ERROR: ' . $response->get_error_message() );
        return [
            'success' => false,
            'message' => 'Connection error: ' . $response->get_error_message()
        ];
    }
    
    $status_code = wp_remote_retrieve_response_code( $response );
    basit_kargo_log( 'Cancel response status: ' . $status_code );
    
    if ( $status_code === 200 || $status_code === 204 ) {
        // Delete shipment information
        $order = wc_get_order( $order_id );
        $order->delete_meta_data( '_basit_kargo_shipment_id' );
        $order->delete_meta_data( '_basit_kargo_barcode' );
        $order->delete_meta_data( '_basit_kargo_status' );
        $order->delete_meta_data( '_basit_kargo_handler_name' );
        $order->delete_meta_data( '_basit_kargo_handler_code' );
        $order->delete_meta_data( '_basit_kargo_tracking_link' );
        $order->delete_meta_data( '_basit_kargo_shipment_cost' );
        $order->delete_meta_data( '_basit_kargo_last_error' );
        $order->save();
        
        $order->add_order_note( 'Basit Kargo shipment cancelled' );
        
        basit_kargo_log( 'SUCCESS: Shipment cancelled' );
        
        return [
            'success' => true,
            'message' => 'Shipment cancelled successfully'
        ];
    }
    
    basit_kargo_log( 'ERROR: Failed to cancel shipment' );
    
    return [
        'success' => false,
        'message' => 'Failed to cancel shipment'
    ];
}

/**
 * Update shipment status
 */
function basit_kargo_update_shipment_status( $order_id, $shipment_id ) {
    $api_token = get_option( 'basit_kargo_api_token', '' );
    
    if ( empty( $api_token ) ) {
        return false;
    }
    
    basit_kargo_log( 'Updating shipment status for shipment ID: ' . $shipment_id );
    
    $request_headers = [
        'Authorization' => 'Bearer ' . $api_token
    ];
    
    $response = wp_remote_get( 'https://basitkargo.com/api/v2/order/' . $shipment_id, [
        'headers' => $request_headers,
        'timeout' => 15
    ] );
    
    // Log the API call
    basit_kargo_log_api_call(
        'https://basitkargo.com/api/v2/order/' . $shipment_id,
        'GET',
        $request_headers,
        '',
        $response
    );
    
    if ( is_wp_error( $response ) ) {
        return false;
    }
    
    $body = wp_remote_retrieve_body( $response );
    $data = json_decode( $body, true );
    
    if ( empty( $data['id'] ) ) {
        return false;
    }
    
    $order = wc_get_order( $order_id );
    $order->update_meta_data( '_basit_kargo_status', $data['status'] );
    
    // Update tracking link if available
    if ( ! empty( $data['shipmentInfo']['handlerShipmentTrackingLink'] ) ) {
        $order->update_meta_data( '_basit_kargo_tracking_link', $data['shipmentInfo']['handlerShipmentTrackingLink'] );
    }
    
    $order->save();
    
    basit_kargo_log( 'Status updated successfully to: ' . $data['status'] );
    
    return true;
}

/**
 * AJAX: Create shipment manually
 */
function basit_kargo_ajax_create_shipment() {
    check_ajax_referer( 'basit-kargo-ajax', 'nonce' );
    
    if ( ! current_user_can( 'edit_shop_orders' ) ) {
        wp_send_json_error( [ 'message' => 'Unauthorized' ] );
    }
    
    $order_id = isset( $_POST['order_id'] ) ? intval( $_POST['order_id'] ) : 0;
    
    if ( ! $order_id ) {
        wp_send_json_error( [ 'message' => 'Invalid order ID' ] );
    }
    
    $order = wc_get_order( $order_id );
    
    if ( ! $order ) {
        wp_send_json_error( [ 'message' => 'Order not found' ] );
    }
    
    $result = basit_kargo_process_create_shipment( $order );
    
    if ( $result['success'] ) {
        wp_send_json_success( $result );
    } else {
        wp_send_json_error( $result );
    }
}

/**
 * AJAX: Cancel shipment
 */
function basit_kargo_ajax_cancel_shipment() {
    check_ajax_referer( 'basit-kargo-ajax', 'nonce' );
    
    if ( ! current_user_can( 'edit_shop_orders' ) ) {
        wp_send_json_error( [ 'message' => 'Unauthorized' ] );
    }
    
    $order_id = isset( $_POST['order_id'] ) ? intval( $_POST['order_id'] ) : 0;
    $shipment_id = isset( $_POST['shipment_id'] ) ? sanitize_text_field( $_POST['shipment_id'] ) : '';
    
    if ( ! $order_id || ! $shipment_id ) {
        wp_send_json_error( [ 'message' => 'Invalid data' ] );
    }
    
    $result = basit_kargo_cancel_shipment( $order_id, $shipment_id );
    
    if ( $result['success'] ) {
        wp_send_json_success( $result );
    } else {
        wp_send_json_error( $result );
    }
}

/**
 * AJAX: Get shipping label
 */
function basit_kargo_ajax_get_label() {
    check_ajax_referer( 'basit-kargo-ajax', 'nonce' );
    
    if ( ! current_user_can( 'edit_shop_orders' ) ) {
        wp_send_json_error( [ 'message' => 'Unauthorized' ] );
    }
    
    $shipment_id = isset( $_POST['shipment_id'] ) ? sanitize_text_field( $_POST['shipment_id'] ) : '';
    
    if ( ! $shipment_id ) {
        wp_send_json_error( [ 'message' => 'Invalid shipment ID' ] );
    }
    
    $api_token = get_option( 'basit_kargo_api_token', '' );
    
    $label_url = 'https://basitkargo.com/api/label/svg/' . $shipment_id . '?token=' . $api_token;
    
    wp_send_json_success( [
        'url' => $label_url,
        'message' => 'Label URL generated'
    ] );
}

/**
 * AJAX: Test API connection
 */
function basit_kargo_ajax_test_connection() {
    check_ajax_referer( 'basit-kargo-ajax', 'nonce' );
    
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_send_json_error( [ 'message' => 'Unauthorized' ] );
    }
    
    $api_token = isset( $_POST['api_token'] ) ? sanitize_text_field( $_POST['api_token'] ) : '';
    
    if ( empty( $api_token ) ) {
        wp_send_json_error( [ 'message' => 'Please enter an API token first' ] );
    }
    
    basit_kargo_log( 'Testing connection with provided API token' );
    
    // Test by fetching balance
    $request_headers = [
        'Authorization' => 'Bearer ' . $api_token
    ];
    
    $response = wp_remote_get( 'https://basitkargo.com/api/user/balance', [
        'headers' => $request_headers,
        'timeout' => 10
    ] );
    
    // Log the API call
    basit_kargo_log_api_call(
        'https://basitkargo.com/api/user/balance',
        'GET',
        $request_headers,
        '',
        $response
    );
    
    if ( is_wp_error( $response ) ) {
        basit_kargo_log( 'Connection test failed: ' . $response->get_error_message() );
        wp_send_json_error( [
            'message' => 'Connection failed: ' . $response->get_error_message()
        ] );
    }
    
    $status_code = wp_remote_retrieve_response_code( $response );
    
    if ( $status_code === 200 ) {
        $body = wp_remote_retrieve_body( $response );
        $balance = floatval( $body );
        
        basit_kargo_log( 'Connection test successful. Balance: ' . $balance . ' TL' );
        
        wp_send_json_success( [
            'message' => 'Connection successful! Balance: ' . number_format( $balance, 2 ) . ' TL'
        ] );
    } elseif ( $status_code === 401 ) {
        basit_kargo_log( 'Connection test failed: Invalid API token (401)' );
        wp_send_json_error( [
            'message' => 'Invalid API token. Please check your token.'
        ] );
    } else {
        basit_kargo_log( 'Connection test failed: API returned status ' . $status_code );
        wp_send_json_error( [
            'message' => 'API returned status ' . $status_code
        ] );
    }
}

/**
 * Display tracking info for customer
 */
function basit_kargo_display_tracking_info( $order ) {
    $barcode = $order->get_meta( '_basit_kargo_barcode' );
    $tracking_link = $order->get_meta( '_basit_kargo_tracking_link' );
    $handler_name = $order->get_meta( '_basit_kargo_handler_name' );
    
    if ( empty( $barcode ) ) {
        return;
    }
    
    ?>
    <section class="woocommerce-basit-kargo-tracking">
        <h2 class="woocommerce-column__title">📦 Shipping Information</h2>
        <table class="woocommerce-table">
            <?php if ( ! empty( $handler_name ) ): ?>
                <tr>
                    <th>Carrier:</th>
                    <td><?php echo esc_html( $handler_name ); ?></td>
                </tr>
            <?php endif; ?>
            <tr>
                <th>Tracking Number:</th>
                <td><strong><?php echo esc_html( $barcode ); ?></strong></td>
            </tr>
            <?php if ( ! empty( $tracking_link ) ): ?>
                <tr>
                    <td colspan="2">
                        <a href="<?php echo esc_url( $tracking_link ); ?>" 
                           target="_blank" 
                           class="button"
                           style="width: 100%; text-align: center;">
                            🔍 Track Shipment
                        </a>
                    </td>
                </tr>
            <?php endif; ?>
        </table>
    </section>
    <?php
}

/**
 * REST API Endpoints
 */
function basit_kargo_register_rest_routes() {
    // Webhook endpoint
    register_rest_route( 'basit-kargo/v1', '/webhook', [
        'methods' => 'POST',
        'callback' => 'basit_kargo_handle_webhook',
        'permission_callback' => 'basit_kargo_verify_webhook'
    ] );
}

function basit_kargo_verify_webhook( $request ) {
    $token = $request->get_header( 'X-Basit-Kargo-Token' );
    $saved_token = get_option( 'basit_kargo_api_token', '' );
    
    return ! empty( $token ) && $token === $saved_token;
}

function basit_kargo_handle_webhook( $request ) {
    $data = $request->get_json_params();
    
    basit_kargo_log( 'Webhook received: ' . json_encode( $data ) );
    
    if ( empty( $data['order_id'] ) ) {
        return new WP_Error( 'invalid_data', 'Order ID is required', [ 'status' => 400 ] );
    }
    
    $order_id = intval( $data['order_id'] );
    $order = wc_get_order( $order_id );
    
    if ( ! $order ) {
        return new WP_Error( 'order_not_found', 'Order not found', [ 'status' => 404 ] );
    }
    
    // Update shipment information
    if ( isset( $data['status'] ) ) {
        $order->update_meta_data( '_basit_kargo_status', sanitize_text_field( $data['status'] ) );
    }
    
    if ( isset( $data['tracking_link'] ) ) {
        $order->update_meta_data( '_basit_kargo_tracking_link', esc_url_raw( $data['tracking_link'] ) );
    }
    
    // Update order status based on shipment status
    if ( isset( $data['status'] ) ) {
        switch ( $data['status'] ) {
            case 'SHIPPED':
            case 'OUT_FOR_DELIVERY':
                $order->update_status( 'wc-processing', 'Order shipped - Basit Kargo' );
                break;
            case 'COMPLETED':
                $order->update_status( 'completed', 'Order delivered - Basit Kargo' );
                break;
            case 'RETURNED':
                $order->update_status( 'refunded', 'Order returned - Basit Kargo' );
                break;
        }
    }
    
    $order->save();
    
    basit_kargo_log( 'Webhook processed successfully for order #' . $order_id );
    
    return new WP_REST_Response( [
        'success' => true,
        'message' => 'Webhook processed successfully'
    ], 200 );
}

/**
 * Helper Functions
 */

// Get handlers list
function basit_kargo_get_handlers() {
    $api_token = get_option( 'basit_kargo_api_token', '' );
    
    if ( empty( $api_token ) ) {
        return [];
    }
    
    $transient_key = 'basit_kargo_handlers';
    $handlers = get_transient( $transient_key );
    
    if ( $handlers !== false ) {
        return $handlers;
    }
    
    basit_kargo_log( 'Fetching handlers list from API' );
    
    $request_headers = [
        'Authorization' => 'Bearer ' . $api_token
    ];
    
    $response = wp_remote_get( 'https://basitkargo.com/api/handlers', [
        'headers' => $request_headers,
        'timeout' => 10
    ] );
    
    // Log the API call
    basit_kargo_log_api_call(
        'https://basitkargo.com/api/handlers',
        'GET',
        $request_headers,
        '',
        $response
    );
    
    if ( is_wp_error( $response ) ) {
        return [];
    }
    
    $body = wp_remote_retrieve_body( $response );
    $handlers = json_decode( $body, true );
    
    if ( is_array( $handlers ) ) {
        set_transient( $transient_key, $handlers, HOUR_IN_SECONDS );
        basit_kargo_log( 'Handlers list cached successfully. Count: ' . count( $handlers ) );
        return $handlers;
    }
    
    return [];
}

// Get balance
function basit_kargo_get_balance() {
    $api_token = get_option( 'basit_kargo_api_token', '' );
    
    if ( empty( $api_token ) ) {
        return false;
    }
    
    basit_kargo_log( 'Fetching account balance' );
    
    $request_headers = [
        'Authorization' => 'Bearer ' . $api_token
    ];
    
    $response = wp_remote_get( 'https://basitkargo.com/api/user/balance', [
        'headers' => $request_headers,
        'timeout' => 10
    ] );
    
    // Log the API call
    basit_kargo_log_api_call(
        'https://basitkargo.com/api/user/balance',
        'GET',
        $request_headers,
        '',
        $response
    );
    
    if ( is_wp_error( $response ) ) {
        return false;
    }
    
    $status_code = wp_remote_retrieve_response_code( $response );
    
    if ( $status_code !== 200 ) {
        return false;
    }
    
    $body = wp_remote_retrieve_body( $response );
    $balance = floatval( $body );
    
    basit_kargo_log( 'Balance fetched successfully: ' . $balance . ' TL' );
    
    return $balance;
}

// Format phone number
function basit_kargo_format_phone( $phone ) {
    $phone = preg_replace( '/[^0-9]/', '', $phone );
    
    // Remove leading zero
    if ( substr( $phone, 0, 1 ) === '0' ) {
        $phone = substr( $phone, 1 );
    }
    
    // Remove Turkey country code
    if ( substr( $phone, 0, 2 ) === '90' ) {
        $phone = substr( $phone, 2 );
    }
    
    return $phone;
}

// Convert Turkish state code to city name
function basit_kargo_get_city_name( $state_code ) {
    // Turkish state codes to city names mapping
    $cities = [
        'TR01' => 'Adana',
        'TR02' => 'Adıyaman',
        'TR03' => 'Afyonkarahisar',
        'TR04' => 'Ağrı',
        'TR05' => 'Amasya',
        'TR06' => 'Ankara',
        'TR07' => 'Antalya',
        'TR08' => 'Artvin',
        'TR09' => 'Aydın',
        'TR10' => 'Balıkesir',
        'TR11' => 'Bilecik',
        'TR12' => 'Bingöl',
        'TR13' => 'Bitlis',
        'TR14' => 'Bolu',
        'TR15' => 'Burdur',
        'TR16' => 'Bursa',
        'TR17' => 'Çanakkale',
        'TR18' => 'Çankırı',
        'TR19' => 'Çorum',
        'TR20' => 'Denizli',
        'TR21' => 'Diyarbakır',
        'TR22' => 'Edirne',
        'TR23' => 'Elazığ',
        'TR24' => 'Erzincan',
        'TR25' => 'Erzurum',
        'TR26' => 'Eskişehir',
        'TR27' => 'Gaziantep',
        'TR28' => 'Giresun',
        'TR29' => 'Gümüşhane',
        'TR30' => 'Hakkari',
        'TR31' => 'Hatay',
        'TR32' => 'Isparta',
        'TR33' => 'Mersin',
        'TR34' => 'İstanbul',
        'TR35' => 'İzmir',
        'TR36' => 'Kars',
        'TR37' => 'Kastamonu',
        'TR38' => 'Kayseri',
        'TR39' => 'Kırklareli',
        'TR40' => 'Kırşehir',
        'TR41' => 'Kocaeli',
        'TR42' => 'Konya',
        'TR43' => 'Kütahya',
        'TR44' => 'Malatya',
        'TR45' => 'Manisa',
        'TR46' => 'Kahramanmaraş',
        'TR47' => 'Mardin',
        'TR48' => 'Muğla',
        'TR49' => 'Muş',
        'TR50' => 'Nevşehir',
        'TR51' => 'Niğde',
        'TR52' => 'Ordu',
        'TR53' => 'Rize',
        'TR54' => 'Sakarya',
        'TR55' => 'Samsun',
        'TR56' => 'Siirt',
        'TR57' => 'Sinop',
        'TR58' => 'Sivas',
        'TR59' => 'Tekirdağ',
        'TR60' => 'Tokat',
        'TR61' => 'Trabzon',
        'TR62' => 'Tunceli',
        'TR63' => 'Şanlıurfa',
        'TR64' => 'Uşak',
        'TR65' => 'Van',
        'TR66' => 'Yozgat',
        'TR67' => 'Zonguldak',
        'TR68' => 'Aksaray',
        'TR69' => 'Bayburt',
        'TR70' => 'Karaman',
        'TR71' => 'Kırıkkale',
        'TR72' => 'Batman',
        'TR73' => 'Şırnak',
        'TR74' => 'Bartın',
        'TR75' => 'Ardahan',
        'TR76' => 'Iğdır',
        'TR77' => 'Yalova',
        'TR78' => 'Karabük',
        'TR79' => 'Kilis',
        'TR80' => 'Osmaniye',
        'TR81' => 'Düzce'
    ];
    
    // Check if it's a code
    if ( isset( $cities[ $state_code ] ) ) {
        return $cities[ $state_code ];
    }
    
    // If not a code, return as is (might be city name already)
    return $state_code;
}

// Translate status
function basit_kargo_translate_status( $status ) {
    $statuses = [
        'NEW' => '🆕 New',
        'READY_TO_SHIP' => '📦 Ready to Ship',
        'SHIPPED' => '🚚 Shipped',
        'OUT_FOR_DELIVERY' => '🚗 Out for Delivery',
        'COMPLETED' => '✅ Delivered',
        'NEEDS_SUPPORT' => '⚠️ Needs Support',
        'RETURNING' => '🔄 Returning',
        'RETURNED' => '↩️ Returned',
        'DELAYED' => '⏰ Delayed',
        'LOST' => '❌ Lost'
    ];
    
    return isset( $statuses[ $status ] ) ? $statuses[ $status ] : $status;
}

// Mark as delivered
function basit_kargo_mark_as_delivered( $order_id ) {
    $order = wc_get_order( $order_id );
    $shipment_id = $order->get_meta( '_basit_kargo_shipment_id' );
    
    if ( ! empty( $shipment_id ) ) {
        basit_kargo_update_shipment_status( $order_id, $shipment_id );
    }
}

// Logging function
function basit_kargo_log( $message, $data = null ) {
    // Only log if debug mode is enabled
    if ( get_option( 'basit_kargo_debug_mode', '0' ) !== '1' ) {
        return;
    }
    
    // Log to WooCommerce logger
    if ( function_exists( 'wc_get_logger' ) ) {
        $logger = wc_get_logger();
        $log_message = $message;
        
        if ( $data !== null ) {
            $log_message .= "\n" . print_r( $data, true );
        }
        
        $logger->info( $log_message, [ 'source' => 'basit-kargo' ] );
    }
    
    // Also log to separate file for easier access
    $log_file = WP_CONTENT_DIR . '/basit-kargo-debug.log';
    $timestamp = current_time( 'Y-m-d H:i:s' );
    $log_entry = "[{$timestamp}] {$message}";
    
    if ( $data !== null ) {
        $log_entry .= "\n" . print_r( $data, true );
    }
    
    $log_entry .= "\n" . str_repeat( '-', 80 ) . "\n\n";
    
    error_log( $log_entry, 3, $log_file );
}

// Function to log API calls with full details
function basit_kargo_log_api_call( $url, $method, $headers, $body, $response ) {
    if ( get_option( 'basit_kargo_debug_mode', '0' ) !== '1' ) {
        return;
    }
    
    $log_data = [
        'API_URL' => $url,
        'METHOD' => $method,
        'HEADERS' => $headers,
        'REQUEST_BODY' => $body,
        'RESPONSE' => [
            'status_code' => is_wp_error( $response ) ? 'ERROR' : wp_remote_retrieve_response_code( $response ),
            'headers' => is_wp_error( $response ) ? [] : wp_remote_retrieve_headers( $response )->getAll(),
            'body' => is_wp_error( $response ) ? $response->get_error_message() : wp_remote_retrieve_body( $response )
        ]
    ];
    
    basit_kargo_log( '========== API CALL DETAILS ==========', $log_data );
}

/**
 * Enqueue admin scripts
 */
function basit_kargo_enqueue_admin_scripts( $hook ) {
    if ( $hook !== 'post.php' && $hook !== 'post-new.php' && $hook !== 'woocommerce_page_basit-kargo-settings' ) {
        return;
    }
    
    global $post_type;
    
    if ( $hook === 'woocommerce_page_basit-kargo-settings' || $post_type === 'shop_order' ) {
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            var ajaxUrl = '<?php echo admin_url( 'admin-ajax.php' ); ?>';
            var nonce = '<?php echo wp_create_nonce( 'basit-kargo-ajax' ); ?>';
            
            // Test connection
            $('#test-connection').on('click', function() {
                var button = $(this);
                var apiToken = $('#api_token').val();
                var resultSpan = $('#test-result');
                
                if (!apiToken) {
                    resultSpan.html('<span style="color: #d63638;">Please enter an API token first</span>');
                    return;
                }
                
                button.prop('disabled', true).text('⏳ Testing...');
                resultSpan.html('');
                
                $.ajax({
                    url: ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'basit_kargo_test_connection',
                        nonce: nonce,
                        api_token: apiToken
                    },
                    success: function(response) {
                        button.prop('disabled', false).text('🔌 Test Connection');
                        
                        if (response.success) {
                            resultSpan.html('<span style="color: #46b450;">✅ ' + response.data.message + '</span>');
                        } else {
                            resultSpan.html('<span style="color: #d63638;">❌ ' + response.data.message + '</span>');
                        }
                    },
                    error: function() {
                        button.prop('disabled', false).text('🔌 Test Connection');
                        resultSpan.html('<span style="color: #d63638;">❌ Connection failed</span>');
                    }
                });
            });
            
            // Create shipment
            $('.basit-kargo-create-shipment').on('click', function() {
                var button = $(this);
                var orderId = button.data('order-id');
                var messageBox = $('.basit-kargo-message');
                
                button.prop('disabled', true).text('⏳ Creating...');
                messageBox.hide();
                
                $.ajax({
                    url: ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'basit_kargo_create_shipment_manual',
                        nonce: nonce,
                        order_id: orderId
                    },
                    success: function(response) {
                        if (response.success) {
                            messageBox.html('<div class="notice notice-success"><p>' + response.data.message + '</p></div>').show();
                            setTimeout(function() {
                                location.reload();
                            }, 1500);
                        } else {
                            messageBox.html('<div class="notice notice-error"><p>' + response.data.message + '</p></div>').show();
                            button.prop('disabled', false).text('📦 Create Shipment');
                        }
                    },
                    error: function() {
                        messageBox.html('<div class="notice notice-error"><p>Connection error</p></div>').show();
                        button.prop('disabled', false).text('📦 Create Shipment');
                    }
                });
            });
            
            // Cancel shipment
            $('.basit-kargo-cancel-shipment').on('click', function() {
                if (!confirm('Are you sure you want to cancel this shipment?')) {
                    return;
                }
                
                var button = $(this);
                var orderId = button.data('order-id');
                var shipmentId = button.data('shipment-id');
                var messageBox = $('.basit-kargo-message');
                
                button.prop('disabled', true).text('⏳ Cancelling...');
                messageBox.hide();
                
                $.ajax({
                    url: ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'basit_kargo_cancel_shipment',
                        nonce: nonce,
                        order_id: orderId,
                        shipment_id: shipmentId
                    },
                    success: function(response) {
                        if (response.success) {
                            messageBox.html('<div class="notice notice-success"><p>' + response.data.message + '</p></div>').show();
                            setTimeout(function() {
                                location.reload();
                            }, 1500);
                        } else {
                            messageBox.html('<div class="notice notice-error"><p>' + response.data.message + '</p></div>').show();
                            button.prop('disabled', false).text('❌ Cancel Shipment');
                        }
                    },
                    error: function() {
                        messageBox.html('<div class="notice notice-error"><p>Connection error</p></div>').show();
                        button.prop('disabled', false).text('❌ Cancel Shipment');
                    }
                });
            });
            
            // Get label
            $('.basit-kargo-get-label').on('click', function() {
                var button = $(this);
                var orderId = button.data('order-id');
                var shipmentId = button.data('shipment-id');
                
                button.prop('disabled', true).text('⏳ Loading...');
                
                $.ajax({
                    url: ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'basit_kargo_get_label',
                        nonce: nonce,
                        order_id: orderId,
                        shipment_id: shipmentId
                    },
                    success: function(response) {
                        button.prop('disabled', false).text('🏷️ Download Label');
                        
                        if (response.success) {
                            window.open(response.data.url, '_blank');
                        } else {
                            alert('Failed to get label');
                        }
                    },
                    error: function() {
                        button.prop('disabled', false).text('🏷️ Download Label');
                        alert('Connection error');
                    }
                });
            });
            
            // Refresh status
            $('.basit-kargo-refresh-status').on('click', function() {
                var button = $(this);
                button.prop('disabled', true).text('⏳ Updating...');
                
                setTimeout(function() {
                    location.reload();
                }, 1000);
            });
        });
        </script>
        <?php
    }
}