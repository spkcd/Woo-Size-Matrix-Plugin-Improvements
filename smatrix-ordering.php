<?php
/**
 * Plugin Name: Size Matrix for WooCommerce
 * Plugin URI: https://sparkwebstudio.com
 * Description: Advanced size matrix ordering system for WooCommerce products with multiple size and color combinations.
 * Version: 1.2.1
 * Author: SPARKWEB Studio
 * Author URI: https://sparkwebstudio.com
 * Text Domain: smatrix-ordering
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 6.0
 * WC tested up to: 8.5
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

// Define plugin constants
define( 'SMX_VERSION', '1.2.1' );
define( 'SMX_SLUG', 'smatrix-ordering' );
define( 'SMX_PATH', plugin_dir_path( __FILE__ ) );
define( 'SMX_URL', plugin_dir_url( __FILE__ ) );
define( 'SMX_BASENAME', plugin_basename( __FILE__ ) );
define( 'SMX_FILE', __FILE__ );

/**
 * Main plugin class - Size Matrix for WooCommerce
 */
final class SMatrix_Ordering {

    /**
     * Plugin instance
     *
     * @var SMatrix_Ordering
     */
    private static $instance = null;

    /**
     * Loader instance
     *
     * @var SMX_Loader
     */
    public $loader;

    /**
     * Settings instance
     *
     * @var SMX_Settings
     */
    public $settings;

    /**
     * Frontend instance
     *
     * @var SMX_Frontend
     */
    public $frontend;

    /**
     * Cart instance
     *
     * @var SMX_Cart
     */
    public $cart;

    /**
     * Compatibility instance
     *
     * @var SMX_Compat
     */
    public $compat;

    /**
     * Get plugin instance
     *
     * @return SMatrix_Ordering
     */
    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->load_dependencies();
        $this->set_locale();
        $this->init_hooks();
    }

    /**
     * Load required dependencies
     */
    private function load_dependencies() {
        // Load the loader
        require_once SMX_PATH . 'includes/class-smx-loader.php';
        
        // Initialize loader
        $this->loader = new SMX_Loader();
    }

    /**
     * Load plugin textdomain
     */
    private function set_locale() {
        add_action( 'init', array( $this, 'load_textdomain' ) );
    }

    /**
     * Load plugin textdomain for translations
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'smatrix-ordering',
            false,
            dirname( SMX_BASENAME ) . '/languages/'
        );
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Check for WooCommerce dependency
        add_action( 'admin_init', array( $this, 'check_woocommerce_dependency' ) );
        add_action( 'admin_notices', array( $this, 'woocommerce_missing_notice' ) );
        
        // Declare HPOS compatibility
        add_action( 'before_woocommerce_init', array( $this, 'declare_hpos_compatibility' ) );
        
        // Initialize plugin
        add_action( 'plugins_loaded', array( $this, 'init' ), 20 );
    }

    /**
     * Declare HPOS compatibility
     */
    public function declare_hpos_compatibility() {
        if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', SMX_FILE, true );
        }
    }

    /**
     * Check if WooCommerce is active
     *
     * @return bool
     */
    public function is_woocommerce_active() {
        return class_exists( 'WooCommerce' );
    }

    /**
     * Check WooCommerce dependency
     */
    public function check_woocommerce_dependency() {
        if ( ! $this->is_woocommerce_active() ) {
            deactivate_plugins( SMX_BASENAME );
        }
    }

    /**
     * Display WooCommerce missing notice
     */
    public function woocommerce_missing_notice() {
        if ( ! $this->is_woocommerce_active() ) {
            ?>
            <div class="notice notice-error">
                <p>
                    <?php
                    echo wp_kses_post(
                        sprintf(
                            /* translators: %s: WooCommerce plugin link */
                            __( '<strong>Size Matrix for WooCommerce</strong> requires WooCommerce to be installed and activated. Please install %s first.', 'smatrix-ordering' ),
                            '<a href="' . esc_url( admin_url( 'plugin-install.php?s=woocommerce&tab=search&type=term' ) ) . '">WooCommerce</a>'
                        )
                    );
                    ?>
                </p>
            </div>
            <?php
        }
    }

    /**
     * Initialize the plugin
     */
    public function init() {
        // Don't initialize if WooCommerce is not active
        if ( ! $this->is_woocommerce_active() ) {
            return;
        }

        // Load helper functions
        require_once SMX_PATH . 'includes/helpers.php';

        // Load core classes
        require_once SMX_PATH . 'includes/class-smx-settings.php';
        require_once SMX_PATH . 'includes/class-smx-frontend.php';
        require_once SMX_PATH . 'includes/class-smx-cart.php';
        require_once SMX_PATH . 'includes/class-smx-compat.php';

        // Instantiate classes
        if ( class_exists( 'SMX_Settings' ) ) {
            $this->settings = new SMX_Settings();
        }
        $this->frontend = new SMX_Frontend();
        $this->cart     = new SMX_Cart();
        $this->compat   = new SMX_Compat();

        // Plugin is fully loaded
        do_action( 'smatrix_ordering_loaded' );
    }

    /**
     * Get plugin version
     *
     * @return string
     */
    public function get_version() {
        return SMX_VERSION;
    }

    /**
     * Get plugin path
     *
     * @return string
     */
    public function plugin_path() {
        return SMX_PATH;
    }

    /**
     * Get plugin URL
     *
     * @return string
     */
    public function plugin_url() {
        return SMX_URL;
    }
}

/**
 * Get main instance of the plugin
 *
 * @return SMatrix_Ordering
 */
function smx() {
    return SMatrix_Ordering::instance();
}

// Initialize the plugin
smx();