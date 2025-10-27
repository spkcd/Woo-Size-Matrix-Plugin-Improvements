<?php
/**
 * Helper Functions
 *
 * Global helper functions for the plugin
 *
 * @package SMatrix_Ordering
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

/**
 * Get plugin settings
 *
 * @param string $key     Setting key
 * @param mixed  $default Default value
 * @return mixed
 */
function smx_get_setting( $key = '', $default = null ) {
    if ( ! smx() || ! smx()->settings ) {
        return $default;
    }

    if ( empty( $key ) ) {
        return smx()->settings->get_all_settings();
    }

    return smx()->settings->get( $key, $default );
}

/**
 * Check if size matrix is enabled
 *
 * @return bool
 */
function smx_is_enabled() {
    return 'yes' === smx_get_setting( 'enable_matrix', 'yes' );
}

/**
 * Get product variations as matrix data
 *
 * @param WC_Product_Variable $product Product object
 * @return array
 */
function smx_get_matrix_data( $product ) {
    if ( ! class_exists( 'WooCommerce' ) || ! $product || ! is_object( $product ) || ! method_exists( $product, 'is_type' ) || ! $product->is_type( 'variable' ) ) {
        return array();
    }

    $variations = $product->get_available_variations();
    $attributes = $product->get_variation_attributes();

    return array(
        'variations' => $variations,
        'attributes' => $attributes,
        'product_id' => $product->get_id(),
    );
}

/**
 * Format price with currency
 *
 * @param float  $price  Price value
 * @param array  $args   Additional arguments
 * @return string
 */
function smx_format_price( $price, $args = array() ) {
    if ( ! function_exists( 'wc_price' ) ) {
        return '$' . number_format( (float) $price, 2 );
    }
    return wc_price( $price, $args );
}

/**
 * Get stock status text
 *
 * @param WC_Product $product Product object
 * @return string
 */
function smx_get_stock_status_text( $product ) {
    if ( ! $product ) {
        return '';
    }

    $stock_status = $product->get_stock_status();

    switch ( $stock_status ) {
        case 'instock':
            return __( 'In stock', 'smatrix-ordering' );
        case 'outofstock':
            return __( 'Out of stock', 'smatrix-ordering' );
        case 'onbackorder':
            return __( 'On backorder', 'smatrix-ordering' );
        default:
            return '';
    }
}

/**
 * Get stock status class
 *
 * @param WC_Product $product Product object
 * @return string
 */
function smx_get_stock_status_class( $product ) {
    if ( ! $product ) {
        return '';
    }

    $stock_status = $product->get_stock_status();
    $threshold    = absint( smx_get_setting( 'stock_threshold', 5 ) );

    if ( 'instock' === $stock_status ) {
        $stock_quantity = $product->get_stock_quantity();
        if ( $stock_quantity && $stock_quantity <= $threshold ) {
            return 'smx-low-stock';
        }
        return 'smx-in-stock';
    }

    if ( 'outofstock' === $stock_status ) {
        return 'smx-out-of-stock';
    }

    if ( 'onbackorder' === $stock_status ) {
        return 'smx-backorder';
    }

    return '';
}

/**
 * Check if product has matrix-compatible variations
 *
 * @param WC_Product_Variable $product Product object
 * @return bool
 */
function smx_has_matrix_variations( $product ) {
    if ( ! $product || ! $product->is_type( 'variable' ) ) {
        return false;
    }

    $attributes = $product->get_variation_attributes();
    
    // Need at least 2 attributes for matrix
    return count( $attributes ) >= 2;
}

/**
 * Get variation by attributes
 *
 * @param WC_Product_Variable $product    Product object
 * @param array               $attributes Attributes array
 * @return WC_Product_Variation|false
 */
function smx_get_variation_by_attributes( $product, $attributes ) {
    if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'WC_Data_Store' ) || ! $product || ! is_object( $product ) || ! method_exists( $product, 'is_type' ) || ! $product->is_type( 'variable' ) ) {
        return false;
    }

    $data_store   = WC_Data_Store::load( 'product' );
    $variation_id = $data_store->find_matching_product_variation( $product, $attributes );

    if ( $variation_id && function_exists( 'wc_get_product' ) ) {
        return wc_get_product( $variation_id );
    }

    return false;
}

/**
 * Sanitize matrix input
 *
 * @param mixed $input Input value
 * @return mixed
 */
function smx_sanitize_input( $input ) {
    if ( is_array( $input ) ) {
        return array_map( 'smx_sanitize_input', $input );
    }

    return sanitize_text_field( $input );
}

/**
 * Log debug message
 *
 * @param string $message Message to log
 * @param string $level   Log level (debug, info, warning, error)
 */
function smx_log( $message, $level = 'debug' ) {
    if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
        return;
    }

    if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_logger' ) ) {
        error_log( '[SMX ' . strtoupper( $level ) . '] ' . $message );
        return;
    }

    $logger = wc_get_logger();
    $logger->log( $level, $message, array( 'source' => 'smatrix-ordering' ) );
}

/**
 * Get attribute label
 *
 * @param string $attribute_name Attribute name
 * @return string
 */
function smx_get_attribute_label( $attribute_name ) {
    if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_attribute_taxonomy_name' ) ) {
        return ucwords( str_replace( array( 'pa_', '_', '-' ), ' ', $attribute_name ) );
    }

    if ( strpos( $attribute_name, 'pa_' ) === 0 ) {
        $taxonomy = $attribute_name;
    } else {
        $taxonomy = wc_attribute_taxonomy_name( $attribute_name );
    }

    if ( function_exists( 'wc_get_attribute' ) && function_exists( 'wc_attribute_taxonomy_id_by_name' ) ) {
        $attribute_taxonomy = wc_get_attribute( wc_attribute_taxonomy_id_by_name( $taxonomy ) );

        if ( $attribute_taxonomy ) {
            return $attribute_taxonomy->name;
        }
    }

    if ( function_exists( 'wc_attribute_label' ) ) {
        return wc_attribute_label( $attribute_name );
    }

    return ucwords( str_replace( array( 'pa_', '_', '-' ), ' ', $attribute_name ) );
}

/**
 * Check if current request is AJAX
 *
 * @return bool
 */
function smx_is_ajax() {
    return apply_filters( 'smx_is_ajax_request', wp_doing_ajax() );
}

/**
 * Get template
 *
 * @param string $template_name Template name
 * @param array  $args          Template arguments
 * @param string $template_path Template path
 * @param string $default_path  Default path
 */
function smx_get_template( $template_name, $args = array(), $template_path = '', $default_path = '' ) {
    if ( ! empty( $args ) && is_array( $args ) ) {
        extract( $args );
    }

    $located = smx_locate_template( $template_name, $template_path, $default_path );

    if ( ! file_exists( $located ) ) {
        return;
    }

    do_action( 'smx_before_template_part', $template_name, $template_path, $located, $args );

    include $located;

    do_action( 'smx_after_template_part', $template_name, $template_path, $located, $args );
}

/**
 * Locate template
 *
 * @param string $template_name Template name
 * @param string $template_path Template path
 * @param string $default_path  Default path
 * @return string
 */
function smx_locate_template( $template_name, $template_path = '', $default_path = '' ) {
    if ( ! $template_path ) {
        $template_path = 'smatrix-ordering/';
    }

    if ( ! $default_path ) {
        $default_path = SMX_PATH . 'templates/';
    }

    // Look within passed path within the theme
    $template = locate_template(
        array(
            trailingslashit( $template_path ) . $template_name,
            $template_name,
        )
    );

    // Get default template
    if ( ! $template ) {
        $template = $default_path . $template_name;
    }

    return apply_filters( 'smx_locate_template', $template, $template_name, $template_path );
}

/**
 * Get variation stock HTML
 *
 * @param WC_Product_Variation $variation Variation object
 * @return string
 */
function smx_get_variation_stock_html( $variation ) {
    if ( ! $variation ) {
        return '';
    }

    $stock_html = '';

    if ( $variation->is_in_stock() ) {
        $stock_quantity = $variation->get_stock_quantity();
        
        if ( $stock_quantity ) {
            $threshold = absint( smx_get_setting( 'stock_threshold', 5 ) );
            
            if ( $stock_quantity <= $threshold ) {
                /* translators: %d: stock quantity */
                $stock_html = sprintf(
                    '<span class="smx-stock smx-low-stock">%s</span>',
                    sprintf( __( 'Only %d left', 'smatrix-ordering' ), $stock_quantity )
                );
            } else {
                $stock_html = '<span class="smx-stock smx-in-stock">' . __( 'In stock', 'smatrix-ordering' ) . '</span>';
            }
        } else {
            $stock_html = '<span class="smx-stock smx-in-stock">' . __( 'In stock', 'smatrix-ordering' ) . '</span>';
        }
    } else {
        $stock_html = '<span class="smx-stock smx-out-of-stock">' . __( 'Out of stock', 'smatrix-ordering' ) . '</span>';
    }

    return apply_filters( 'smx_variation_stock_html', $stock_html, $variation );
}

/**
 * Generate unique cache key
 *
 * @param string $prefix Key prefix
 * @param array  $args   Arguments to include in key
 * @return string
 */
function smx_generate_cache_key( $prefix, $args = array() ) {
    $key = $prefix . '_' . md5( serialize( $args ) );
    return apply_filters( 'smx_cache_key', $key, $prefix, $args );
}

/**
 * Check if WooCommerce is active
 *
 * @return bool
 */
function smx_is_woocommerce_active() {
    return class_exists( 'WooCommerce' );
}