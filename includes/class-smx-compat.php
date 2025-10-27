<?php
/**
 * Compatibility Class
 *
 * Handles compatibility with other plugins and themes
 *
 * @package SMatrix_Ordering
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

/**
 * SMX_Compat class
 */
class SMX_Compat {

    /**
     * Detected plugins and themes
     *
     * @var array
     */
    private $detected = array();

    /**
     * Constructor
     */
    public function __construct() {
        // Defensive check: Ensure WooCommerce is active
        if ( ! class_exists( 'WooCommerce' ) ) {
            return;
        }

        $this->detect_environment();
        $this->init_hooks();
    }

    /**
     * Detect active plugins and theme
     */
    private function detect_environment() {
        // Detect common WooCommerce plugins
        $this->detected['wpml']              = defined( 'ICL_SITEPRESS_VERSION' );
        $this->detected['polylang']          = defined( 'POLYLANG_VERSION' );
        $this->detected['wc_subscriptions']  = class_exists( 'WC_Subscriptions' );
        $this->detected['wc_composite']      = class_exists( 'WC_Composite_Products' );
        $this->detected['wc_product_bundles'] = class_exists( 'WC_Bundles' );
        $this->detected['wc_bookings']       = class_exists( 'WC_Bookings' );
        $this->detected['yith_quick_view']   = defined( 'YITH_WCQV' );
        $this->detected['elementor']         = defined( 'ELEMENTOR_VERSION' );
        $this->detected['divi']              = defined( 'ET_BUILDER_VERSION' );
        $this->detected['flatsome']          = ( 'Flatsome' === wp_get_theme()->get( 'Name' ) );

        // Allow filtering
        $this->detected = apply_filters( 'smx_detected_environment', $this->detected );
    }

    /**
     * Initialize hooks based on detected environment
     */
    private function init_hooks() {
        // WPML Compatibility
        if ( $this->detected['wpml'] ) {
            add_filter( 'smx_product_id', array( $this, 'wpml_product_id' ) );
            add_filter( 'smx_variation_id', array( $this, 'wpml_variation_id' ) );
        }

        // Polylang Compatibility
        if ( $this->detected['polylang'] ) {
            add_filter( 'smx_product_id', array( $this, 'polylang_product_id' ) );
        }

        // WooCommerce Subscriptions
        if ( $this->detected['wc_subscriptions'] ) {
            add_filter( 'smx_product_types', array( $this, 'add_subscription_product_types' ) );
        }

        // YITH Quick View
        if ( $this->detected['yith_quick_view'] ) {
            add_action( 'yith_wcqv_product_summary', array( $this, 'init_quick_view_support' ) );
        }

        // Elementor
        if ( $this->detected['elementor'] ) {
            add_action( 'elementor/preview/enqueue_scripts', array( $this, 'elementor_preview_scripts' ) );
        }

        // Divi
        if ( $this->detected['divi'] ) {
            add_filter( 'smx_frontend_scripts', array( $this, 'divi_script_compatibility' ) );
        }

        // Flatsome Theme
        if ( $this->detected['flatsome'] ) {
            add_action( 'wp_enqueue_scripts', array( $this, 'flatsome_compatibility' ), 20 );
        }

        // General compatibility hooks
        add_filter( 'smx_is_ajax_request', array( $this, 'detect_ajax_request' ) );
    }

    /**
     * Get translated product ID (WPML)
     *
     * @param int $product_id Product ID
     * @return int
     */
    public function wpml_product_id( $product_id ) {
        if ( function_exists( 'wpml_object_id_filter' ) ) {
            return wpml_object_id_filter( $product_id, 'product', true );
        }
        return $product_id;
    }

    /**
     * Get translated variation ID (WPML)
     *
     * @param int $variation_id Variation ID
     * @return int
     */
    public function wpml_variation_id( $variation_id ) {
        if ( function_exists( 'wpml_object_id_filter' ) ) {
            return wpml_object_id_filter( $variation_id, 'product_variation', true );
        }
        return $variation_id;
    }

    /**
     * Get translated product ID (Polylang)
     *
     * @param int $product_id Product ID
     * @return int
     */
    public function polylang_product_id( $product_id ) {
        if ( function_exists( 'pll_get_post' ) ) {
            $translated_id = pll_get_post( $product_id );
            if ( $translated_id ) {
                return $translated_id;
            }
        }
        return $product_id;
    }

    /**
     * Add subscription product types
     *
     * @param array $types Product types
     * @return array
     */
    public function add_subscription_product_types( $types ) {
        $types[] = 'variable-subscription';
        $types[] = 'subscription_variation';
        return $types;
    }

    /**
     * Initialize quick view support
     */
    public function init_quick_view_support() {
        if ( ! did_action( 'smx_quick_view_init' ) ) {
            smx()->frontend->display_size_matrix();
            do_action( 'smx_quick_view_init' );
        }
    }

    /**
     * Enqueue scripts for Elementor preview
     */
    public function elementor_preview_scripts() {
        wp_enqueue_script( 'smx-frontend' );
        wp_enqueue_style( 'smx-frontend' );
    }

    /**
     * Divi script compatibility
     *
     * @param array $scripts Scripts array
     * @return array
     */
    public function divi_script_compatibility( $scripts ) {
        $scripts['dependencies'][] = 'divi-custom-script';
        return $scripts;
    }

    /**
     * Flatsome theme compatibility
     */
    public function flatsome_compatibility() {
        wp_add_inline_style( 'smx-frontend', '
            .smx-size-matrix { 
                margin-bottom: 20px; 
            }
            .flatsome-product .smx-matrix-wrapper {
                clear: both;
            }
        ' );
    }

    /**
     * Detect AJAX request
     *
     * @param bool $is_ajax Current detection status
     * @return bool
     */
    public function detect_ajax_request( $is_ajax ) {
        // WooCommerce AJAX
        if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
            return true;
        }

        // Divi AJAX
        if ( isset( $_POST['et_pb_ajax'] ) ) {
            return true;
        }

        // Elementor AJAX
        if ( isset( $_POST['elementor_ajax'] ) ) {
            return true;
        }

        return $is_ajax;
    }

    /**
     * Check if a plugin is detected
     *
     * @param string $plugin Plugin key
     * @return bool
     */
    public function is_detected( $plugin ) {
        return isset( $this->detected[ $plugin ] ) && $this->detected[ $plugin ];
    }

    /**
     * Get all detected plugins and themes
     *
     * @return array
     */
    public function get_detected() {
        return $this->detected;
    }

    /**
     * Get compatibility report
     *
     * @return array
     */
    public function get_compatibility_report() {
        return array(
            'wordpress_version' => get_bloginfo( 'version' ),
            'php_version'       => phpversion(),
            'woocommerce_version' => defined( 'WC_VERSION' ) ? WC_VERSION : 'Not installed',
            'theme'             => wp_get_theme()->get( 'Name' ) . ' ' . wp_get_theme()->get( 'Version' ),
            'detected_plugins'  => array_keys( array_filter( $this->detected ) ),
            'server_info'       => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
        );
    }
}