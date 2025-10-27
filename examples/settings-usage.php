<?php
/**
 * Settings Usage Examples
 *
 * This file demonstrates how to use the Size Matrix settings API
 * DO NOT include this file in production - it's for reference only
 *
 * @package SMatrix_Ordering
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Example 1: Get a single setting value
 */
function example_get_single_setting() {
    // Method 1: Using the SMX_Settings class directly
    $min_total = smx()->settings->get( 'min_total', 24 );
    
    // Method 2: Using the helper function (recommended)
    $min_total = smx_get_setting( 'min_total', 24 );
    
    echo 'Minimum total: ' . $min_total;
}

/**
 * Example 2: Get all settings
 */
function example_get_all_settings() {
    $all_settings = smx_get_setting();
    
    echo '<pre>';
    print_r( $all_settings );
    echo '</pre>';
}

/**
 * Example 3: Check if console logging is enabled
 */
function example_check_console_logging() {
    if ( 'yes' === smx_get_setting( 'log_to_console', 'no' ) ) {
        error_log( 'Console logging is enabled' );
    }
}

/**
 * Example 4: Get extended sizes
 */
function example_get_extended_sizes() {
    $extended_sizes = smx_get_setting( 'extended_sizes', array() );
    
    foreach ( $extended_sizes as $size ) {
        echo 'Extended size: ' . esc_html( $size ) . '<br>';
    }
}

/**
 * Example 5: Check if a size is extended and needs surcharge
 */
function example_check_extended_size( $size ) {
    $extended_sizes = smx_get_setting( 'extended_sizes', array() );
    $size_upper = strtoupper( $size );
    
    if ( in_array( $size_upper, $extended_sizes, true ) ) {
        $surcharge = smx_get_setting( 'extended_surcharge', 5.00 );
        return floatval( $surcharge );
    }
    
    return 0.00;
}

// Usage
$surcharge = example_check_extended_size( '3X' ); // Returns 5.00
$surcharge = example_check_extended_size( 'L' );  // Returns 0.00

/**
 * Example 6: Get pricing mode
 */
function example_get_pricing_mode() {
    $mode = smx_get_setting( 'pricing_mode', 'one_line_weighted' );
    
    if ( 'one_line_weighted' === $mode ) {
        // Calculate weighted average
        return 'Using weighted pricing';
    } else {
        // Split into multiple lines
        return 'Using split line pricing';
    }
}

/**
 * Example 7: Get price tiers for a SKU
 */
function example_get_sku_tiers( $sku ) {
    $tiers = smx()->settings->get_tiers();
    
    if ( isset( $tiers[ $sku ] ) ) {
        return $tiers[ $sku ];
    }
    
    return array();
}

// Usage
$pc54_tiers = example_get_sku_tiers( 'PC54' );
/*
Returns:
array(
    array( 'min' => 24, 'max' => 47, 'price' => 7.50 ),
    array( 'min' => 48, 'max' => 95, 'price' => 6.50 ),
    ...
)
*/

/**
 * Example 8: Get price for specific quantity
 */
function example_get_price_for_quantity( $sku, $quantity ) {
    $tiers = smx()->settings->get_tiers();
    
    if ( ! isset( $tiers[ $sku ] ) ) {
        return false;
    }
    
    foreach ( $tiers[ $sku ] as $tier ) {
        if ( $quantity >= $tier['min'] && $quantity <= $tier['max'] ) {
            return floatval( $tier['price'] );
        }
    }
    
    // If no tier found, return last tier price
    $last_tier = end( $tiers[ $sku ] );
    return floatval( $last_tier['price'] );
}

// Usage
$price_24 = example_get_price_for_quantity( 'PC54', 24 );   // Returns 7.50
$price_50 = example_get_price_for_quantity( 'PC54', 50 );   // Returns 6.50
$price_100 = example_get_price_for_quantity( 'PC54', 100 ); // Returns 5.75

/**
 * Example 9: Calculate total price with extended size surcharge
 */
function example_calculate_total_price( $sku, $size, $quantity ) {
    // Get base price for quantity
    $base_price = example_get_price_for_quantity( $sku, $quantity );
    
    if ( false === $base_price ) {
        return false;
    }
    
    // Check for extended size surcharge
    $surcharge = example_check_extended_size( $size );
    $unit_price = $base_price + $surcharge;
    
    // Calculate total
    $total = $unit_price * $quantity;
    
    return array(
        'base_price'  => $base_price,
        'surcharge'   => $surcharge,
        'unit_price'  => $unit_price,
        'quantity'    => $quantity,
        'total'       => $total,
    );
}

// Usage
$calculation = example_calculate_total_price( 'PC54', '3X', 50 );
/*
Returns:
array(
    'base_price'  => 6.50,
    'surcharge'   => 5.00,
    'unit_price'  => 11.50,
    'quantity'    => 50,
    'total'       => 575.00,
)
*/

/**
 * Example 10: Validate minimum order quantity
 */
function example_validate_minimum_quantity( $quantity ) {
    $min_total = smx_get_setting( 'min_total', 24 );
    
    if ( $quantity < $min_total ) {
        return new WP_Error(
            'smx_min_quantity',
            sprintf(
                __( 'Minimum order quantity is %d. You have %d.', 'smatrix-ordering' ),
                $min_total,
                $quantity
            )
        );
    }
    
    return true;
}

// Usage with WooCommerce validation hook
add_filter( 'woocommerce_add_to_cart_validation', function( $passed, $product_id, $quantity ) {
    $validation = example_validate_minimum_quantity( $quantity );
    
    if ( is_wp_error( $validation ) ) {
        wc_add_notice( $validation->get_error_message(), 'error' );
        return false;
    }
    
    return $passed;
}, 10, 3 );

/**
 * Example 11: Get size addon title
 */
function example_get_size_addon_title() {
    return smx_get_setting( 'size_addon_title', 'Size' );
}

// Usage in template
echo '<h3>' . esc_html( example_get_size_addon_title() ) . '</h3>';

/**
 * Example 12: Check if debug console is enabled
 */
function example_is_debug_enabled() {
    return 'yes' === smx_get_setting( 'log_to_console', 'no' );
}

// Usage in theme or plugin
if ( example_is_debug_enabled() ) {
    // Debug logging is enabled
    error_log( 'SMX Debug mode is active' );
}

/**
 * Example 13: Display all tiers for a product in admin
 */
function example_display_product_tiers( $sku ) {
    $tiers = example_get_sku_tiers( $sku );
    
    if ( empty( $tiers ) ) {
        echo '<p>No tiers configured for ' . esc_html( $sku ) . '</p>';
        return;
    }
    
    echo '<h4>Price Tiers for ' . esc_html( $sku ) . '</h4>';
    echo '<table>';
    echo '<tr><th>Quantity Range</th><th>Price</th></tr>';
    
    foreach ( $tiers as $tier ) {
        $range = $tier['min'] . ' - ' . $tier['max'];
        $price = wc_price( $tier['price'] );
        echo '<tr><td>' . esc_html( $range ) . '</td><td>' . $price . '</td></tr>';
    }
    
    echo '</table>';
}

/**
 * Example 14: Create a cart item with dynamic pricing
 */
function example_add_to_cart_with_dynamic_pricing( $product_id, $sku, $size, $quantity ) {
    // Validate minimum quantity
    $validation = example_validate_minimum_quantity( $quantity );
    if ( is_wp_error( $validation ) ) {
        return $validation;
    }
    
    // Calculate price
    $pricing = example_calculate_total_price( $sku, $size, $quantity );
    
    if ( false === $pricing ) {
        return new WP_Error( 'invalid_sku', __( 'Invalid SKU', 'smatrix-ordering' ) );
    }
    
    // Add to cart with custom data
    $cart_item_data = array(
        'smx_sku'        => $sku,
        'smx_size'       => $size,
        'smx_base_price' => $pricing['base_price'],
        'smx_surcharge'  => $pricing['surcharge'],
        'smx_unit_price' => $pricing['unit_price'],
    );
    
    WC()->cart->add_to_cart( $product_id, $quantity, 0, array(), $cart_item_data );
    
    return true;
}

/**
 * Example 15: Filter to modify cart item price
 */
add_filter( 'woocommerce_add_cart_item_data', function( $cart_item_data, $product_id, $variation_id ) {
    if ( isset( $cart_item_data['smx_unit_price'] ) ) {
        // Price will be set in another hook
        $cart_item_data['smx_custom_price'] = true;
    }
    return $cart_item_data;
}, 10, 3 );

add_action( 'woocommerce_before_calculate_totals', function( $cart ) {
    foreach ( $cart->get_cart() as $cart_item ) {
        if ( isset( $cart_item['smx_unit_price'] ) ) {
            $cart_item['data']->set_price( $cart_item['smx_unit_price'] );
        }
    }
});

/**
 * Example 16: Export settings as JSON (for backup)
 */
function example_export_settings() {
    $settings = smx_get_setting();
    return wp_json_encode( $settings, JSON_PRETTY_PRINT );
}

/**
 * Example 17: Import settings from JSON (for restore)
 */
function example_import_settings( $json ) {
    $settings = json_decode( $json, true );
    
    if ( json_last_error() !== JSON_ERROR_NONE ) {
        return new WP_Error( 'invalid_json', 'Invalid JSON format' );
    }
    
    update_option( 'smx_options', $settings );
    return true;
}

/**
 * Example 18: Get tier breakdown for cart display
 */
function example_get_tier_breakdown( $sku, $quantities ) {
    $tiers = example_get_sku_tiers( $sku );
    $breakdown = array();
    
    foreach ( $quantities as $qty ) {
        $price = example_get_price_for_quantity( $sku, $qty );
        $breakdown[] = array(
            'quantity' => $qty,
            'price'    => $price,
            'total'    => $price * $qty,
        );
    }
    
    return $breakdown;
}

/**
 * Example 19: Check if pricing mode is weighted
 */
function example_is_weighted_pricing() {
    return 'one_line_weighted' === smx_get_setting( 'pricing_mode', 'one_line_weighted' );
}

/**
 * Example 20: Calculate weighted average price for mixed quantities
 */
function example_calculate_weighted_price( $sku, $size_quantities ) {
    if ( ! example_is_weighted_pricing() ) {
        return false; // Not using weighted pricing
    }
    
    $total_quantity = array_sum( $size_quantities );
    $total_cost = 0;
    
    foreach ( $size_quantities as $size => $quantity ) {
        if ( $quantity <= 0 ) {
            continue;
        }
        
        $base_price = example_get_price_for_quantity( $sku, $total_quantity );
        $surcharge = example_check_extended_size( $size );
        $unit_price = $base_price + $surcharge;
        
        $total_cost += $unit_price * $quantity;
    }
    
    $weighted_average = $total_cost / $total_quantity;
    
    return array(
        'total_quantity'    => $total_quantity,
        'total_cost'        => $total_cost,
        'weighted_average'  => $weighted_average,
    );
}

// Usage
$size_quantities = array(
    'S'  => 10,
    'M'  => 20,
    'L'  => 15,
    '2X' => 5,
);

$result = example_calculate_weighted_price( 'PC54', $size_quantities );
/*
Returns:
array(
    'total_quantity'   => 50,
    'total_cost'       => 375.00,
    'weighted_average' => 7.50,
)
*/