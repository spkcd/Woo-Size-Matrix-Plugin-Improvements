<?php
/**
 * Cart Class
 *
 * Handles cart functionality and AJAX operations
 *
 * @package SMatrix_Ordering
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

/**
 * SMX_Cart class
 */
class SMX_Cart {

    /**
     * Settings instance
     *
     * @var SMX_Settings
     */
    private $settings;

    /**
     * Parsed tier map per SKU
     *
     * @var array
     */
    private $tier_map = array();

    /**
     * Debug log data
     *
     * @var array
     */
    private $debug_log = array();

    /**
     * Constructor
     */
    public function __construct() {
        // Defensive check: Ensure WooCommerce is active
        if ( ! class_exists( 'WooCommerce' ) ) {
            return;
        }

        // Defensive check: Ensure settings are available
        if ( ! isset( smx()->settings ) ) {
            return;
        }

        $this->settings = smx()->settings;
        $this->parse_tiers();
        $this->init_hooks();
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_action( 'wp_ajax_smx_add_to_cart', array( $this, 'ajax_add_to_cart' ) );
        add_action( 'wp_ajax_nopriv_smx_add_to_cart', array( $this, 'ajax_add_to_cart' ) );
        add_action( 'wp_ajax_smx_update_cart', array( $this, 'ajax_update_cart' ) );
        add_action( 'wp_ajax_nopriv_smx_update_cart', array( $this, 'ajax_update_cart' ) );
        add_action( 'wp_ajax_smx_get_variation_data', array( $this, 'ajax_get_variation_data' ) );
        add_action( 'wp_ajax_nopriv_smx_get_variation_data', array( $this, 'ajax_get_variation_data' ) );
        
        // Intercept size matrix JSON submission (priority 5 - before default validation)
        add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_size_matrix_json' ), 5, 3 );
        
        add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_add_to_cart' ), 10, 6 );
        add_filter( 'woocommerce_add_cart_item_data', array( $this, 'add_size_matrix_cart_data' ), 10, 3 );
        add_filter( 'woocommerce_cart_item_name', array( $this, 'customize_cart_item_name' ), 10, 3 );
        add_filter( 'woocommerce_get_item_data', array( $this, 'add_cart_item_data' ), 10, 2 );
        add_action( 'woocommerce_before_calculate_totals', array( $this, 'update_cart_item_prices' ), 10, 1 );
        
        // Capture adjusted base price after YITH/FPD add-ons (priority 50)
        add_action( 'woocommerce_before_calculate_totals', array( $this, 'capture_adjusted_base_price' ), 50, 1 );
        
        // Apply tier pricing and extended surcharges (priority 1000)
        add_action( 'woocommerce_before_calculate_totals', array( $this, 'apply_tier_pricing' ), PHP_INT_MAX - 10, 1 );
        
        // Handle split-lines mode - intercept add to cart
        add_action( 'woocommerce_add_to_cart', array( $this, 'handle_split_lines_mode' ), 10, 6 );
        
        // Debug console output
        add_action( 'wp_footer', array( $this, 'output_debug_console' ), 999 );
    }

    /**
     * Parse tiers JSON into structured map
     * 
     * Converts tiers_json setting into a map of SKU => array of tiers
     * with descending thresholds for efficient lookup.
     */
    private function parse_tiers() {
        $tiers_json = $this->settings->get( 'tiers_json', '' );
        
        if ( empty( $tiers_json ) ) {
            return;
        }
        
        // Parse JSON
        $tiers = json_decode( $tiers_json, true );
        
        if ( ! is_array( $tiers ) ) {
            return;
        }
        
        // Build tier map with descending thresholds
        foreach ( $tiers as $sku => $tier_array ) {
            if ( ! is_array( $tier_array ) ) {
                continue;
            }
            
            // Sort by min quantity descending for efficient lookup
            usort( $tier_array, function( $a, $b ) {
                return ( $b['min'] ?? 0 ) <=> ( $a['min'] ?? 0 );
            });
            
            $this->tier_map[ $sku ] = $tier_array;
        }
    }

    /**
     * Get discount for a given SKU and quantity
     * 
     * @param string $sku Product SKU
     * @param int    $quantity Total quantity
     * @param float  $base_price Base price before discount
     * @return array Array with 'discount', 'tier_price', and 'matched_tier'
     */
    private function get_tier_discount( $sku, $quantity, $base_price ) {
        $result = array(
            'discount'      => 0,
            'tier_price'    => $base_price,
            'matched_tier'  => null,
        );
        
        if ( ! isset( $this->tier_map[ $sku ] ) ) {
            return $result;
        }
        
        // Find matching tier (already sorted descending by min)
        foreach ( $this->tier_map[ $sku ] as $tier ) {
            $min = isset( $tier['min'] ) ? absint( $tier['min'] ) : 0;
            $max = isset( $tier['max'] ) ? absint( $tier['max'] ) : PHP_INT_MAX;
            
            if ( $quantity >= $min && $quantity <= $max ) {
                $tier_price = isset( $tier['price'] ) ? floatval( $tier['price'] ) : $base_price;
                $result['tier_price'] = $tier_price;
                $result['discount'] = max( 0, $base_price - $tier_price );
                $result['matched_tier'] = $tier;
                break;
            }
        }
        
        return $result;
    }

    /**
     * Apply tier pricing and extended surcharges
     * 
     * Final pricing calculation that runs after all add-ons.
     * Handles both one_line_weighted and split_lines modes.
     *
     * @param WC_Cart $cart Cart object
     */
    public function apply_tier_pricing( $cart ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
            return;
        }

        // Clear debug log for this calculation
        $this->debug_log = array();
        
        $pricing_mode = $this->settings->get( 'pricing_mode', 'one_line_weighted' );
        $extended_sizes = $this->settings->get( 'extended_sizes', array() );
        $extended_surcharge = floatval( $this->settings->get( 'extended_surcharge', 0 ) );
        $log_to_console = $this->settings->get( 'log_to_console', 'no' ) === 'yes';

        foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
            // Only process items with size matrix data
            if ( ! isset( $cart_item['acw_size_mix'] ) ) {
                continue;
            }

            $product = $cart_item['data'];
            $sku = $product->get_sku();
            
            // Get ORIGINAL base price (before any addons)
            $original_base = floatval( $cart_item['acw_base_price'] ?? $product->get_price() );
            
            // Get price after YITH addons have been applied
            $price_with_addons = isset( $cart_item['acw_calc_base'] ) ? floatval( $cart_item['acw_calc_base'] ) : $original_base;
            
            // Calculate addon costs separately (addons = price_with_addons - original_base)
            $addon_costs = max( 0, $price_with_addons - $original_base );
            
            $size_mix = $cart_item['acw_size_mix'];
            $std_qty = absint( $cart_item['acw_std_qty'] ?? 0 );
            $ext_qty = absint( $cart_item['acw_ext_qty'] ?? 0 );
            $total_qty = absint( $cart_item['acw_total_qty'] ?? array_sum( array_map( 'absint', $size_mix ) ) );
            
            $debug_entry = array(
                'sku'            => $sku,
                'mode'           => $pricing_mode,
                'original_base'  => $original_base,
                'addon_costs'    => $addon_costs,
                'size_mix'       => $size_mix,
                'std_qty'        => $std_qty,
                'ext_qty'        => $ext_qty,
                'total_qty'      => $total_qty,
            );

            if ( 'one_line_weighted' === $pricing_mode ) {
                // ONE LINE WEIGHTED MODE
                // Apply tier discount ONLY to the original base price
                $tier_result = $this->get_tier_discount( $sku, $total_qty, $original_base );
                $discount = $tier_result['discount'];
                $tier_price = max( 0, $original_base - $discount );
                
                // Calculate total charge
                // Standard sizes: (tier_price + addon_costs) * std_qty
                // Extended sizes: (tier_price + addon_costs + extended_surcharge) * ext_qty
                $std_charge = ( $tier_price + $addon_costs ) * $std_qty;
                $ext_charge = ( $tier_price + $addon_costs + $extended_surcharge ) * $ext_qty;
                $total_charge = $std_charge + $ext_charge;
                
                // Final unit price with 4 decimals
                $final_unit_price = $total_qty > 0 ? round( $total_charge / $total_qty, 4 ) : ( $tier_price + $addon_costs );
                
                // Set the price on the product
                $product->set_price( $final_unit_price );
                
                // Ensure cart item quantity equals total_qty
                if ( $cart_item['quantity'] !== $total_qty ) {
                    WC()->cart->cart_contents[ $cart_item_key ]['quantity'] = $total_qty;
                }
                
                $debug_entry['tier_discount'] = $discount;
                $debug_entry['matched_tier'] = $tier_result['matched_tier'];
                $debug_entry['tier_price'] = $tier_price;
                $debug_entry['ext_surcharge'] = $extended_surcharge;
                $debug_entry['std_charge'] = $std_charge;
                $debug_entry['ext_charge'] = $ext_charge;
                $debug_entry['total_charge'] = $total_charge;
                $debug_entry['final_unit_price'] = $final_unit_price;
                
            } else {
                // SPLIT LINES MODE
                // Each line has its own quantity and pricing
                $line_qty = $cart_item['quantity'];
                
                // Apply tier discount ONLY to the original base price
                $tier_result = $this->get_tier_discount( $sku, $line_qty, $original_base );
                $discount = $tier_result['discount'];
                $tier_price = max( 0, $original_base - $discount );
                
                // Add addon costs to tier price
                $line_price = $tier_price + $addon_costs;
                
                // Check if this line is for an extended size
                $specific_size = $cart_item['acw_specific_size'] ?? '';
                $is_extended = in_array( $specific_size, $extended_sizes, true );
                
                if ( $is_extended ) {
                    $line_price += $extended_surcharge;
                }
                
                // Round to 4 decimals
                $line_price = round( $line_price, 4 );
                
                // Set the price on the product
                $product->set_price( $line_price );
                
                $debug_entry['line_qty'] = $line_qty;
                $debug_entry['specific_size'] = $specific_size;
                $debug_entry['is_extended'] = $is_extended;
                $debug_entry['tier_discount'] = $discount;
                $debug_entry['matched_tier'] = $tier_result['matched_tier'];
                $debug_entry['tier_price'] = $tier_price;
                $debug_entry['line_price'] = $line_price;
                $debug_entry['ext_surcharge_applied'] = $is_extended ? $extended_surcharge : 0;
            }

            if ( $log_to_console ) {
                $this->debug_log[ $cart_item_key ] = $debug_entry;
            }
        }
        
        // Store debug log in session if logging is enabled
        if ( $log_to_console && ! empty( $this->debug_log ) ) {
            WC()->session->set( 'smx_debug_log', $this->debug_log );
        }
    }

    /**
     * Output debug information to console
     * 
     * Outputs pricing calculation details to browser console for debugging.
     * Includes consolidated table view and hook priority map.
     */
    public function output_debug_console() {
        // Only output on cart/checkout pages
        if ( ! is_cart() && ! is_checkout() ) {
            return;
        }
        
        if ( ! function_exists( 'WC' ) || ! WC()->session ) {
            return;
        }
        
        $log_to_console = $this->settings->get( 'log_to_console', 'no' ) === 'yes';
        
        if ( ! $log_to_console ) {
            return;
        }
        
        $debug_log = WC()->session->get( 'smx_debug_log', array() );
        
        if ( empty( $debug_log ) ) {
            return;
        }
        
        // Build consolidated table data
        $table_data = array();
        $index = 0;
        
        foreach ( $debug_log as $item_key => $entry ) {
            $index++;
            
            // Format size display
            $size_display = '';
            if ( ! empty( $entry['size_mix'] ) && is_array( $entry['size_mix'] ) ) {
                $size_parts = array();
                foreach ( $entry['size_mix'] as $size => $qty ) {
                    if ( $qty > 0 ) {
                        $size_parts[] = $size . '×' . $qty;
                    }
                }
                $size_display = implode( ', ', $size_parts );
            } elseif ( ! empty( $entry['specific_size'] ) ) {
                $size_display = $entry['specific_size'];
            }
            
            // Get tier threshold info
            $tier_info = 'No tier';
            if ( ! empty( $entry['matched_tier'] ) && is_array( $entry['matched_tier'] ) ) {
                $tier_info = $entry['matched_tier']['min'] . '-' . $entry['matched_tier']['max'] . ' @ $' . number_format( $entry['matched_tier']['price'], 2 );
            }
            
            // Calculate line total
            $line_total = 0;
            if ( 'one_line_weighted' === $entry['mode'] ) {
                $line_total = isset( $entry['total_charge'] ) ? $entry['total_charge'] : 0;
            } else {
                $qty = isset( $entry['line_qty'] ) ? $entry['line_qty'] : 0;
                $price = isset( $entry['line_price'] ) ? $entry['line_price'] : 0;
                $line_total = $qty * $price;
            }
            
            $row = array(
                '#'                 => $index,
                'SKU'               => $entry['sku'] ?? 'N/A',
                'Mode'              => $entry['mode'] === 'one_line_weighted' ? 'Weighted' : 'Split',
                'Size(s)'           => $size_display,
                'Qty'               => $entry['total_qty'] ?? $entry['line_qty'] ?? 0,
                'Original Base'     => '$' . number_format( $entry['original_base'] ?? 0, 2 ),
                'Addon Costs'       => '$' . number_format( $entry['addon_costs'] ?? 0, 2 ),
                'Tier'              => $tier_info,
                'Tier Price'        => '$' . number_format( $entry['tier_price'] ?? 0, 2 ),
                'Ext Surcharge'     => '$' . number_format( $entry['ext_surcharge'] ?? $entry['ext_surcharge_applied'] ?? 0, 2 ),
                'Final Unit Price'  => '$' . number_format( $entry['final_unit_price'] ?? $entry['line_price'] ?? 0, 4 ),
                'Line Total'        => '$' . number_format( $line_total, 2 ),
            );
            
            $table_data[] = $row;
        }
        
        // Get hook map for woocommerce_before_calculate_totals
        $hook_map = $this->get_hook_priority_map( 'woocommerce_before_calculate_totals' );
        
        ?>
        <script type="text/javascript">
        if (typeof console !== 'undefined' && console.log) {
            console.group('🛒 SMX Cart Pricing Debug');
            
            // Consolidated pricing table
            console.log('📊 PRICING CALCULATIONS');
            console.table(<?php echo wp_json_encode( $table_data ); ?>);
            
            // Hook priority map
            console.log('\n⚡ HOOK PRIORITY MAP: woocommerce_before_calculate_totals');
            console.table(<?php echo wp_json_encode( $hook_map ); ?>);
            
            // Detailed per-item data (collapsed)
            console.groupCollapsed('🔍 Detailed Item Data (click to expand)');
            <?php foreach ( $debug_log as $item_key => $entry ) : ?>
            console.groupCollapsed('Item: <?php echo esc_js( $item_key ); ?>');
            console.table(<?php echo wp_json_encode( $entry, JSON_PRETTY_PRINT ); ?>);
            console.groupEnd();
            <?php endforeach; ?>
            console.groupEnd();
            
            console.groupEnd();
        }
        </script>
        <?php
    }
    
    /**
     * Get hook priority map for debugging
     * 
     * Retrieves all callbacks registered to a hook with their priorities.
     * 
     * @param string $hook_name Hook name to inspect.
     * @return array Hook map data.
     */
    private function get_hook_priority_map( $hook_name ) {
        global $wp_filter;
        
        $hook_map = array();
        
        if ( ! isset( $wp_filter[ $hook_name ] ) ) {
            return array(
                array(
                    'Priority' => 'N/A',
                    'Callback' => 'Hook not registered',
                    'Accepted Args' => 'N/A',
                )
            );
        }
        
        $hook_obj = $wp_filter[ $hook_name ];
        
        // Get all callbacks sorted by priority
        foreach ( $hook_obj->callbacks as $priority => $callbacks ) {
            foreach ( $callbacks as $callback_data ) {
                $callback_name = $this->format_callback_name( $callback_data['function'] );
                
                $hook_map[] = array(
                    'Priority'       => $priority,
                    'Callback'       => $callback_name,
                    'Accepted Args'  => $callback_data['accepted_args'],
                );
            }
        }
        
        return $hook_map;
    }
    
    /**
     * Format callback name for display
     * 
     * Converts callback function/method to readable string.
     * 
     * @param callable $callback Callback function.
     * @return string Formatted callback name.
     */
    private function format_callback_name( $callback ) {
        if ( is_string( $callback ) ) {
            return $callback;
        }
        
        if ( is_array( $callback ) ) {
            $class = is_object( $callback[0] ) ? get_class( $callback[0] ) : $callback[0];
            $method = $callback[1];
            return $class . '::' . $method;
        }
        
        if ( is_object( $callback ) && ( $callback instanceof Closure ) ) {
            return 'Closure';
        }
        
        if ( is_object( $callback ) ) {
            return get_class( $callback ) . '::__invoke';
        }
        
        return 'Unknown callback';
    }

    /**
     * AJAX: Add to cart
     */
    public function ajax_add_to_cart() {
        // Defensive check: Ensure WooCommerce is active
        if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'WC' ) ) {
            wp_send_json_error( array(
                'message' => __( 'WooCommerce is not active.', 'smatrix-ordering' ),
            ) );
        }

        check_ajax_referer( 'smx_nonce', 'nonce' );

        $product_id     = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
        $variation_id   = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;
        $quantity       = isset( $_POST['quantity'] ) ? absint( $_POST['quantity'] ) : 1;
        $variation_data = isset( $_POST['variation'] ) ? (array) $_POST['variation'] : array();

        if ( ! $product_id ) {
            wp_send_json_error( array(
                'message' => __( 'Invalid product.', 'smatrix-ordering' ),
            ) );
        }

        // Sanitize variation data
        $variation = array();
        foreach ( $variation_data as $key => $value ) {
            $variation[ sanitize_text_field( wp_unslash( $key ) ) ] = sanitize_text_field( wp_unslash( $value ) );
        }

        // Add to cart
        $cart_item_key = WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $variation );

        if ( $cart_item_key ) {
            do_action( 'woocommerce_ajax_added_to_cart', $product_id );

            wp_send_json_success( array(
                'message'       => __( 'Product added to cart successfully.', 'smatrix-ordering' ),
                'cart_hash'     => WC()->cart->get_cart_hash(),
                'cart_count'    => WC()->cart->get_cart_contents_count(),
                'cart_subtotal' => WC()->cart->get_cart_subtotal(),
            ) );
        } else {
            wp_send_json_error( array(
                'message' => __( 'Could not add product to cart.', 'smatrix-ordering' ),
            ) );
        }
    }

    /**
     * AJAX: Update cart
     */
    public function ajax_update_cart() {
        // Defensive check: Ensure WooCommerce is active
        if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'WC' ) ) {
            wp_send_json_error( array(
                'message' => __( 'WooCommerce is not active.', 'smatrix-ordering' ),
            ) );
        }

        check_ajax_referer( 'smx_nonce', 'nonce' );

        $cart_item_key = isset( $_POST['cart_item_key'] ) ? sanitize_text_field( wp_unslash( $_POST['cart_item_key'] ) ) : '';
        $quantity      = isset( $_POST['quantity'] ) ? absint( $_POST['quantity'] ) : 0;

        if ( ! $cart_item_key ) {
            wp_send_json_error( array(
                'message' => __( 'Invalid cart item.', 'smatrix-ordering' ),
            ) );
        }

        if ( $quantity === 0 ) {
            WC()->cart->remove_cart_item( $cart_item_key );
        } else {
            WC()->cart->set_quantity( $cart_item_key, $quantity );
        }

        WC()->cart->calculate_totals();

        wp_send_json_success( array(
            'message'       => __( 'Cart updated successfully.', 'smatrix-ordering' ),
            'cart_hash'     => WC()->cart->get_cart_hash(),
            'cart_count'    => WC()->cart->get_cart_contents_count(),
            'cart_subtotal' => WC()->cart->get_cart_subtotal(),
        ) );
    }

    /**
     * AJAX: Get variation data
     */
    public function ajax_get_variation_data() {
        // Defensive check: Ensure WooCommerce is active
        if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'WC' ) ) {
            wp_send_json_error( array(
                'message' => __( 'WooCommerce is not active.', 'smatrix-ordering' ),
            ) );
        }

        check_ajax_referer( 'smx_nonce', 'nonce' );

        $product_id   = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
        $variation_id = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;

        if ( ! $product_id || ! $variation_id ) {
            wp_send_json_error( array(
                'message' => __( 'Invalid product or variation.', 'smatrix-ordering' ),
            ) );
        }

        $variation = wc_get_product( $variation_id );

        if ( ! $variation || ! $variation->exists() ) {
            wp_send_json_error( array(
                'message' => __( 'Variation not found.', 'smatrix-ordering' ),
            ) );
        }

        $data = array(
            'variation_id'     => $variation_id,
            'is_in_stock'      => $variation->is_in_stock(),
            'stock_quantity'   => $variation->get_stock_quantity(),
            'stock_status'     => $variation->get_stock_status(),
            'price_html'       => $variation->get_price_html(),
            'display_price'    => wc_get_price_to_display( $variation ),
            'display_regular_price' => wc_get_price_to_display( $variation, array( 'price' => $variation->get_regular_price() ) ),
            'attributes'       => $variation->get_variation_attributes(),
            'image'            => wp_get_attachment_image_src( $variation->get_image_id(), 'woocommerce_single' ),
        );

        wp_send_json_success( $data );
    }

    /**
     * Validate and process size matrix JSON submission
     * 
     * This intercepts add-to-cart when smatrix_qty_json is present and creates
     * ONE cart line with all sizes combined in acw_size_mix.
     *
     * @param bool $passed Validation status
     * @param int  $product_id Product ID
     * @param int  $qty Quantity
     * @return bool
     */
    public function validate_size_matrix_json( $passed, $product_id, $qty ) {
        // Only process if smatrix_qty_json is present
        if ( empty( $_POST['smatrix_qty_json'] ) ) {
            return $passed;
        }

        // Decode the size map
        $json = wp_unslash( $_POST['smatrix_qty_json'] );
        $map  = json_decode( $json, true );
        
        if ( ! is_array( $map ) ) {
            wc_add_notice( __( 'Could not read size quantities. Please try again.', 'smatrix-ordering' ), 'error' );
            return false;
        }

        // Calculate total and enforce minimum
        $min_total = (int) $this->settings->get( 'min_total', 24 );
        $total = 0;
        $size_mix = array();
        
        foreach ( $map as $size => $q ) {
            $v = max( 0, (int) $q );
            if ( $v > 0 ) {
                $size_label = strtoupper( sanitize_text_field( $size ) );
                $size_mix[ $size_label ] = $v;
                $total += $v;
            }
        }
        
        if ( $total < $min_total ) {
            /* translators: %d: minimum total quantity required */
            wc_add_notice( 
                sprintf( 
                    __( 'Minimum total order is %d pieces across all sizes.', 'smatrix-ordering' ), 
                    $min_total 
                ), 
                'error' 
            );
            return false;
        }

        // Get variation data if this is a variable product
        $variation_id = ! empty( $_POST['variation_id'] ) ? (int) $_POST['variation_id'] : 0;
        $variation    = array();
        
        foreach ( $_POST as $k => $v ) {
            if ( strpos( $k, 'attribute_' ) === 0 ) {
                $variation[ $k ] = wc_clean( wp_unslash( $v ) );
            }
        }

        // Get the product and capture base price
        $product_obj = wc_get_product( $variation_id ? $variation_id : $product_id );
        if ( ! $product_obj ) {
            wc_add_notice( __( 'Product not found.', 'smatrix-ordering' ), 'error' );
            return false;
        }
        
        $base_price = (float) $product_obj->get_price();
        $sku = $product_obj->get_sku();

        // Get extended size settings
        $ext_sizes = $this->settings->get( 'extended_sizes', array( '2X', '3X', '4X', '5X', '6X' ) );
        $ext_surcharge = (float) $this->settings->get( 'extended_surcharge', 5.00 );

        // Calculate standard vs extended quantities
        $std_qty = 0;
        $ext_qty = 0;
        
        foreach ( $size_mix as $size_label => $q ) {
            $is_extended = in_array( $size_label, array_map( 'strtoupper', $ext_sizes ), true );
            if ( $is_extended ) {
                $ext_qty += $q;
            } else {
                $std_qty += $q;
            }
        }

        // Build cart item data with size mix for ONE line
        $cart_item_data = array(
            'acw_base_price' => $base_price,
            'acw_product_sku' => $sku,
            'acw_size_mix' => $size_mix,
            'acw_std_qty' => $std_qty,
            'acw_ext_qty' => $ext_qty,
            'acw_total_qty' => $total,
        );

        // Add to cart as ONE line with total quantity
        $added = WC()->cart->add_to_cart( 
            $product_id, 
            $total, 
            $variation_id, 
            $variation, 
            $cart_item_data 
        );

        if ( ! $added ) {
            wc_add_notice( 
                __( 'Could not add product to cart. Please try again.', 'smatrix-ordering' ), 
                'error' 
            );
            return false;
        }

        // Success! Cancel WooCommerce's default single-line add
        // Show custom success message
        $product_name = $product_obj->get_name();
        
        // Build size breakdown for message
        $size_parts = array();
        foreach ( $size_mix as $size => $q ) {
            $size_parts[] = $size . '×' . $q;
        }
        
        wc_add_notice( 
            /* translators: 1: product name, 2: size breakdown, 3: total quantity */
            sprintf( 
                __( '%1$s (%2$s - %3$d pieces total) has been added to your cart.', 'smatrix-ordering' ), 
                $product_name,
                implode( ', ', $size_parts ),
                $total
            ), 
            'success' 
        );
        
        return false; // Return false to prevent WooCommerce's default add-to-cart
    }

    /**
     * Validate add to cart
     *
     * @param bool   $passed Validation status
     * @param int    $product_id Product ID
     * @param int    $quantity Quantity
     * @param int    $variation_id Variation ID
     * @param array  $variations Variation data
     * @param array  $cart_item_data Cart item data
     * @return bool
     */
    public function validate_add_to_cart( $passed, $product_id, $quantity, $variation_id = 0, $variations = array(), $cart_item_data = array() ) {
        if ( ! $passed ) {
            return $passed;
        }

        // Check if size matrix data is present
        $size_matrix_json = isset( $_POST['smatrix_qty_json'] ) ? sanitize_text_field( wp_unslash( $_POST['smatrix_qty_json'] ) ) : '';
        
        if ( ! empty( $size_matrix_json ) ) {
            // Decode the JSON
            $size_map = json_decode( $size_matrix_json, true );
            
            if ( ! is_array( $size_map ) || empty( $size_map ) ) {
                wc_add_notice( __( 'Invalid size selection. Please select at least one size.', 'smatrix-ordering' ), 'error' );
                return false;
            }
            
            // Calculate total quantity from all sizes
            $total_qty = 0;
            foreach ( $size_map as $size => $qty ) {
                $total_qty += absint( $qty );
            }
            
            // Get minimum total setting
            $min_total = $this->settings->get( 'min_total', 24 );
            
            // Validate minimum total
            if ( $total_qty < $min_total ) {
                /* translators: 1: total quantity selected, 2: minimum required quantity */
                wc_add_notice( 
                    sprintf( 
                        __( 'Total quantity (%1$d) is below the minimum required (%2$d). Please add more items.', 'smatrix-ordering' ), 
                        $total_qty, 
                        $min_total 
                    ), 
                    'error' 
                );
                return false;
            }
            
            // Get pricing mode
            $pricing_mode = $this->settings->get( 'pricing_mode', 'one_line_weighted' );
            
            // For one_line_weighted mode: update quantity in POST to the total
            if ( 'one_line_weighted' === $pricing_mode ) {
                $_POST['quantity'] = $total_qty;
            }
            
            // Store size map for later use
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce handles nonce
            $_POST['_smx_size_map'] = $size_map;
            $_POST['_smx_total_qty'] = $total_qty;
        }

        // Standard stock validation for variations
        if ( $variation_id ) {
            $variation = wc_get_product( $variation_id );
            
            if ( ! $variation || ! $variation->is_in_stock() ) {
                wc_add_notice( __( 'This product variation is out of stock.', 'smatrix-ordering' ), 'error' );
                return false;
            }

            // Check stock quantity
            if ( $variation->managing_stock() ) {
                $stock_quantity = $variation->get_stock_quantity();
                $check_qty = isset( $_POST['_smx_total_qty'] ) ? absint( $_POST['_smx_total_qty'] ) : $quantity;
                
                if ( $stock_quantity < $check_qty ) {
                    /* translators: %d: available stock quantity */
                    wc_add_notice( sprintf( __( 'Only %d items available in stock.', 'smatrix-ordering' ), $stock_quantity ), 'error' );
                    return false;
                }
            }
        }

        return $passed;
    }

    /**
     * Add size matrix data to cart item
     *
     * @param array $cart_item_data Cart item data
     * @param int   $product_id Product ID
     * @param int   $variation_id Variation ID
     * @return array
     */
    public function add_size_matrix_cart_data( $cart_item_data, $product_id, $variation_id ) {
        // Check if size matrix data is present
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce handles nonce
        $size_map = isset( $_POST['_smx_size_map'] ) ? $_POST['_smx_size_map'] : array();
        
        if ( empty( $size_map ) ) {
            return $cart_item_data;
        }
        
        // Get product for pricing
        $product = wc_get_product( $variation_id ? $variation_id : $product_id );
        if ( ! $product ) {
            return $cart_item_data;
        }
        
        // Get extended sizes
        $extended_sizes = $this->settings->get( 'extended_sizes', array() );
        
        // Calculate standard and extended quantities
        $std_qty = 0;
        $ext_qty = 0;
        
        foreach ( $size_map as $size => $qty ) {
            $qty = absint( $qty );
            if ( in_array( $size, $extended_sizes, true ) ) {
                $ext_qty += $qty;
            } else {
                $std_qty += $qty;
            }
        }
        
        $total_qty = $std_qty + $ext_qty;
        
        // Store size matrix data
        $cart_item_data['acw_size_mix'] = $size_map;
        $cart_item_data['acw_std_qty'] = $std_qty;
        $cart_item_data['acw_ext_qty'] = $ext_qty;
        $cart_item_data['acw_total_qty'] = $total_qty;
        $cart_item_data['acw_base_price'] = (float) $product->get_price();
        
        // Create unique token to prevent WooCommerce from merging cart lines
        // Use md5 hash of serialized size map
        $cart_item_data['acw_size_mix_token'] = md5( wp_json_encode( $size_map ) );
        
        return $cart_item_data;
    }

    /**
     * Customize cart item name
     *
     * @param string $name Item name
     * @param array  $cart_item Cart item data
     * @param string $cart_item_key Cart item key
     * @return string
     */
    public function customize_cart_item_name( $name, $cart_item, $cart_item_key ) {
        // Add size breakdown to cart item name (mini-cart, cart page)
        if ( isset( $cart_item['acw_size_mix'] ) && is_array( $cart_item['acw_size_mix'] ) ) {
            $size_parts = array();
            foreach ( $cart_item['acw_size_mix'] as $size => $qty ) {
                if ( $qty > 0 ) {
                    $size_parts[] = esc_html( $size ) . '×' . absint( $qty );
                }
            }
            
            if ( ! empty( $size_parts ) ) {
                $name .= '<br><small class="smx-size-breakdown" style="color: #666; font-weight: normal;">';
                $name .= implode( ', ', $size_parts );
                $name .= '</small>';
            }
        }
        
        // Add custom data to cart item name if needed
        if ( isset( $cart_item['smx_data'] ) ) {
            $name .= '<div class="smx-cart-meta">';
            foreach ( $cart_item['smx_data'] as $key => $value ) {
                $name .= '<div>' . esc_html( $key ) . ': ' . esc_html( $value ) . '</div>';
            }
            $name .= '</div>';
        }

        return $name;
    }

    /**
     * Add custom data to cart item
     *
     * @param array $item_data Item data
     * @param array $cart_item Cart item
     * @return array
     */
    public function add_cart_item_data( $item_data, $cart_item ) {
        // Remove default Size variation attribute to avoid duplicate display
        if ( isset( $cart_item['acw_size_mix'] ) ) {
            foreach ( $item_data as $key => $data ) {
                // Check if this is a size attribute (case-insensitive)
                if ( isset( $data['key'] ) ) {
                    $attr_key = strtolower( $data['key'] );
                    if ( strpos( $attr_key, 'size' ) !== false || $attr_key === 'pa_size' ) {
                        unset( $item_data[ $key ] );
                    }
                }
            }
        }
        
        // Add size breakdown to cart item data (shown below product name in cart)
        if ( isset( $cart_item['acw_size_mix'] ) && is_array( $cart_item['acw_size_mix'] ) ) {
            $size_parts = array();
            foreach ( $cart_item['acw_size_mix'] as $size => $qty ) {
                if ( $qty > 0 ) {
                    $size_parts[] = $size . '×' . $qty;
                }
            }
            
            if ( ! empty( $size_parts ) ) {
                $item_data[] = array(
                    'name'  => __( 'Sizes', 'smatrix-ordering' ),
                    'value' => implode( ', ', $size_parts ),
                );
            }
        }
        
        if ( isset( $cart_item['smx_data'] ) ) {
            foreach ( $cart_item['smx_data'] as $key => $value ) {
                $item_data[] = array(
                    'name'  => $key,
                    'value' => $value,
                );
            }
        }

        return $item_data;
    }

    /**
     * Update cart item prices
     *
     * @param WC_Cart $cart Cart object
     */
    public function update_cart_item_prices( $cart ) {
        foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
            if ( isset( $cart_item['smx_custom_price'] ) ) {
                $cart_item['data']->set_price( $cart_item['smx_custom_price'] );
            }
        }
    }

    /**
     * Capture adjusted base price after YITH/FPD add-ons
     * 
     * This runs at priority 50, after YITH Product Add-Ons and Fancy Product Designer
     * have applied their adjustments. It captures the current unit price as acw_calc_base
     * for use in weighted average pricing calculations.
     *
     * @param WC_Cart $cart Cart object
     */
    public function capture_adjusted_base_price( $cart ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
            return;
        }

        foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
            // Only capture for items with size matrix data
            if ( ! isset( $cart_item['acw_size_mix'] ) ) {
                continue;
            }

            // Get the current price (after YITH/FPD adjustments)
            $adjusted_price = (float) $cart_item['data']->get_price();

            // Store as acw_calc_base if not already set or if it changed
            if ( ! isset( $cart_item['acw_calc_base'] ) || $cart_item['acw_calc_base'] !== $adjusted_price ) {
                $cart_item['acw_calc_base'] = $adjusted_price;
                
                // Update the cart item in the cart
                WC()->cart->cart_contents[ $cart_item_key ]['acw_calc_base'] = $adjusted_price;
            }
        }
    }

    /**
     * Handle split-lines pricing mode
     * 
     * For split_lines mode, this removes the initial cart item and adds 
     * one separate line per size with its quantity
     *
     * @param string $cart_item_key Cart item key
     * @param int    $product_id Product ID
     * @param int    $quantity Quantity
     * @param int    $variation_id Variation ID
     * @param array  $variation Variation attributes
     * @param array  $cart_item_data Cart item data
     */
    public function handle_split_lines_mode( $cart_item_key, $product_id, $quantity, $variation_id, $variation, $cart_item_data ) {
        // Only proceed if we have size matrix data and split_lines mode
        if ( ! isset( $cart_item_data['acw_size_mix'] ) ) {
            return;
        }
        
        $pricing_mode = $this->settings->get( 'pricing_mode', 'one_line_weighted' );
        
        if ( 'split_lines' !== $pricing_mode ) {
            return;
        }
        
        // Get the size map
        $size_map = $cart_item_data['acw_size_mix'];
        
        if ( empty( $size_map ) || count( $size_map ) <= 1 ) {
            // If only one size, no need to split
            return;
        }
        
        // Remove the original cart item (it was for total quantity)
        WC()->cart->remove_cart_item( $cart_item_key );
        
        // Add one cart line per size
        foreach ( $size_map as $size => $size_qty ) {
            $size_qty = absint( $size_qty );
            
            if ( $size_qty <= 0 ) {
                continue;
            }
            
            // Create new cart item data for this specific size
            $size_cart_data = array(
                'acw_size_mix' => array( $size => $size_qty ),
                'acw_std_qty' => $cart_item_data['acw_std_qty'],
                'acw_ext_qty' => $cart_item_data['acw_ext_qty'],
                'acw_total_qty' => $size_qty, // This line only has this size's quantity
                'acw_base_price' => $cart_item_data['acw_base_price'],
                'acw_size_mix_token' => md5( wp_json_encode( array( $size => $size_qty ) ) ),
                'acw_specific_size' => $size, // Mark this as a specific size line
            );
            
            // Add to cart with this size's quantity
            WC()->cart->add_to_cart(
                $product_id,
                $size_qty,
                $variation_id,
                $variation,
                $size_cart_data
            );
        }
    }

    /**
     * Add multiple items to cart
     *
     * @param array $items Array of items to add
     * @return array Results
     */
    public function add_multiple_to_cart( $items ) {
        $results = array(
            'success' => array(),
            'errors'  => array(),
        );

        foreach ( $items as $item ) {
            $product_id   = isset( $item['product_id'] ) ? absint( $item['product_id'] ) : 0;
            $variation_id = isset( $item['variation_id'] ) ? absint( $item['variation_id'] ) : 0;
            $quantity     = isset( $item['quantity'] ) ? absint( $item['quantity'] ) : 1;
            $variation    = isset( $item['variation'] ) ? $item['variation'] : array();

            if ( ! $product_id ) {
                $results['errors'][] = __( 'Invalid product ID.', 'smatrix-ordering' );
                continue;
            }

            $cart_item_key = WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $variation );

            if ( $cart_item_key ) {
                $results['success'][] = $cart_item_key;
            } else {
                /* translators: %d: product ID */
                $results['errors'][] = sprintf( __( 'Could not add product %d to cart.', 'smatrix-ordering' ), $product_id );
            }
        }

        return $results;
    }
}