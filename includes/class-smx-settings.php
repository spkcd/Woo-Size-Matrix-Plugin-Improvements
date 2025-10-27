<?php
/**
 * Settings Class
 *
 * Handles plugin settings and admin configuration
 *
 * @package SMatrix_Ordering
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

// Ensure WC_Settings_Page is loaded
if ( ! class_exists( 'WC_Settings_Page' ) && class_exists( 'WooCommerce' ) ) {
    include_once WC()->plugin_path() . '/includes/admin/settings/class-wc-settings-page.php';
}

// Only define the class if WC_Settings_Page is available
if ( ! class_exists( 'WC_Settings_Page' ) ) {
    return;
}

/**
 * SMX_Settings class
 */
class SMX_Settings extends WC_Settings_Page {

    /**
     * Settings option key
     *
     * @var string
     */
    private $option_key = 'smx_options';

    /**
     * Default settings
     *
     * @var array
     */
    private $defaults = array();

    /**
     * Constructor
     */
    public function __construct() {
        // Defensive check: Ensure WooCommerce is active
        if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'WC_Settings_Page' ) ) {
            return;
        }

        $this->id    = 'smx_size_matrix';
        $this->label = __( 'Size Matrix', 'smatrix-ordering' );

        $this->set_defaults();
        parent::__construct();
        $this->init_hooks();
    }

    /**
     * Set default settings
     */
    private function set_defaults() {
        $this->defaults = array(
            'min_total'           => 24,
            'size_addon_title'    => 'Size',
            'extended_sizes'      => array( '2X', '3X', '4X', '5X', '6X' ),
            'extended_surcharge'  => 5.00,
            'pricing_mode'        => 'one_line_weighted',
            'tiers_json'          => $this->get_default_tiers_json(),
            'log_to_console'      => 'no',
        );
    }

    /**
     * Get default tiers JSON
     *
     * @return string
     */
    private function get_default_tiers_json() {
        $default_tiers = array(
            'PC54' => array(
                array( 'min' => 24, 'max' => 47, 'price' => 7.50 ),
                array( 'min' => 48, 'max' => 95, 'price' => 6.50 ),
                array( 'min' => 96, 'max' => 143, 'price' => 5.75 ),
                array( 'min' => 144, 'max' => 287, 'price' => 5.25 ),
                array( 'min' => 288, 'max' => 999999, 'price' => 4.75 ),
            ),
            'PC61' => array(
                array( 'min' => 24, 'max' => 47, 'price' => 8.50 ),
                array( 'min' => 48, 'max' => 95, 'price' => 7.50 ),
                array( 'min' => 96, 'max' => 143, 'price' => 6.75 ),
                array( 'min' => 144, 'max' => 287, 'price' => 6.25 ),
                array( 'min' => 288, 'max' => 999999, 'price' => 5.75 ),
            ),
            'PC55' => array(
                array( 'min' => 24, 'max' => 47, 'price' => 9.00 ),
                array( 'min' => 48, 'max' => 95, 'price' => 8.00 ),
                array( 'min' => 96, 'max' => 143, 'price' => 7.25 ),
                array( 'min' => 144, 'max' => 287, 'price' => 6.75 ),
                array( 'min' => 288, 'max' => 999999, 'price' => 6.25 ),
            ),
            'PC330' => array(
                array( 'min' => 24, 'max' => 47, 'price' => 10.50 ),
                array( 'min' => 48, 'max' => 95, 'price' => 9.50 ),
                array( 'min' => 96, 'max' => 143, 'price' => 8.75 ),
                array( 'min' => 144, 'max' => 287, 'price' => 8.25 ),
                array( 'min' => 288, 'max' => 999999, 'price' => 7.75 ),
            ),
            'PC450' => array(
                array( 'min' => 24, 'max' => 47, 'price' => 12.00 ),
                array( 'min' => 48, 'max' => 95, 'price' => 11.00 ),
                array( 'min' => 96, 'max' => 143, 'price' => 10.25 ),
                array( 'min' => 144, 'max' => 287, 'price' => 9.75 ),
                array( 'min' => 288, 'max' => 999999, 'price' => 9.25 ),
            ),
            'PC380' => array(
                array( 'min' => 24, 'max' => 47, 'price' => 11.50 ),
                array( 'min' => 48, 'max' => 95, 'price' => 10.50 ),
                array( 'min' => 96, 'max' => 143, 'price' => 9.75 ),
                array( 'min' => 144, 'max' => 287, 'price' => 9.25 ),
                array( 'min' => 288, 'max' => 999999, 'price' => 8.75 ),
            ),
            'PC54LS' => array(
                array( 'min' => 24, 'max' => 47, 'price' => 9.00 ),
                array( 'min' => 48, 'max' => 95, 'price' => 8.00 ),
                array( 'min' => 96, 'max' => 143, 'price' => 7.25 ),
                array( 'min' => 144, 'max' => 287, 'price' => 6.75 ),
                array( 'min' => 288, 'max' => 999999, 'price' => 6.25 ),
            ),
            'PC380LS' => array(
                array( 'min' => 24, 'max' => 47, 'price' => 13.00 ),
                array( 'min' => 48, 'max' => 95, 'price' => 12.00 ),
                array( 'min' => 96, 'max' => 143, 'price' => 11.25 ),
                array( 'min' => 144, 'max' => 287, 'price' => 10.75 ),
                array( 'min' => 288, 'max' => 999999, 'price' => 10.25 ),
            ),
            'PC78H' => array(
                array( 'min' => 24, 'max' => 47, 'price' => 16.00 ),
                array( 'min' => 48, 'max' => 95, 'price' => 15.00 ),
                array( 'min' => 96, 'max' => 143, 'price' => 14.25 ),
                array( 'min' => 144, 'max' => 287, 'price' => 13.75 ),
                array( 'min' => 288, 'max' => 999999, 'price' => 13.25 ),
            ),
            'PC78' => array(
                array( 'min' => 24, 'max' => 47, 'price' => 14.50 ),
                array( 'min' => 48, 'max' => 95, 'price' => 13.50 ),
                array( 'min' => 96, 'max' => 143, 'price' => 12.75 ),
                array( 'min' => 144, 'max' => 287, 'price' => 12.25 ),
                array( 'min' => 288, 'max' => 999999, 'price' => 11.75 ),
            ),
            'PC54Y' => array(
                array( 'min' => 24, 'max' => 47, 'price' => 7.00 ),
                array( 'min' => 48, 'max' => 95, 'price' => 6.00 ),
                array( 'min' => 96, 'max' => 143, 'price' => 5.25 ),
                array( 'min' => 144, 'max' => 287, 'price' => 4.75 ),
                array( 'min' => 288, 'max' => 999999, 'price' => 4.25 ),
            ),
            'PC380Y' => array(
                array( 'min' => 24, 'max' => 47, 'price' => 10.50 ),
                array( 'min' => 48, 'max' => 95, 'price' => 9.50 ),
                array( 'min' => 96, 'max' => 143, 'price' => 8.75 ),
                array( 'min' => 144, 'max' => 287, 'price' => 8.25 ),
                array( 'min' => 288, 'max' => 999999, 'price' => 7.75 ),
            ),
        );

        return wp_json_encode( $default_tiers, JSON_PRETTY_PRINT );
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_filter( 'woocommerce_settings_tabs_array', array( $this, 'add_settings_page' ), 50 );
        add_action( 'woocommerce_settings_' . $this->id, array( $this, 'output' ) );
        add_action( 'woocommerce_settings_save_' . $this->id, array( $this, 'save' ) );
        add_action( 'woocommerce_admin_field_extended_sizes', array( $this, 'output_extended_sizes_field' ) );
        add_action( 'woocommerce_admin_field_tiers_manager', array( $this, 'output_tiers_manager_field' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
        add_filter( 'plugin_action_links_' . SMX_BASENAME, array( $this, 'add_action_links' ) );
        
        // Handle restore defaults
        add_action( 'admin_init', array( $this, 'handle_restore_defaults' ) );
    }

    /**
     * Get sections
     *
     * @return array
     */
    public function get_sections() {
        return array(
            ''         => __( 'General', 'smatrix-ordering' ),
            'pricing'  => __( 'Pricing & Tiers', 'smatrix-ordering' ),
            'advanced' => __( 'Advanced', 'smatrix-ordering' ),
        );
    }

    /**
     * Get settings array
     *
     * @param string $current_section Current section
     * @return array
     */
    public function get_settings( $current_section = '' ) {
        if ( 'pricing' === $current_section ) {
            return $this->get_pricing_settings();
        } elseif ( 'advanced' === $current_section ) {
            return $this->get_advanced_settings();
        } else {
            return $this->get_general_settings();
        }
    }

    /**
     * Get general settings
     *
     * @return array
     */
    private function get_general_settings() {
        return array(
            array(
                'title' => __( 'Size Matrix Configuration', 'smatrix-ordering' ),
                'type'  => 'title',
                'desc'  => __( 'Configure general size matrix options for your WooCommerce store.', 'smatrix-ordering' ),
                'id'    => 'smx_general_options',
            ),
            array(
                'title'    => __( 'Minimum Order Quantity', 'smatrix-ordering' ),
                'desc'     => __( 'The minimum total quantity required for orders.', 'smatrix-ordering' ),
                'id'       => $this->option_key . '[min_total]',
                'type'     => 'number',
                'default'  => $this->defaults['min_total'],
                'css'      => 'width: 100px;',
                'desc_tip' => __( 'Customers must order at least this many items.', 'smatrix-ordering' ),
                'custom_attributes' => array(
                    'min'  => 1,
                    'step' => 1,
                ),
            ),
            array(
                'title'    => __( 'Size Addon Title', 'smatrix-ordering' ),
                'desc'     => __( 'The title displayed for the size addon in the cart and checkout.', 'smatrix-ordering' ),
                'id'       => $this->option_key . '[size_addon_title]',
                'type'     => 'text',
                'default'  => $this->defaults['size_addon_title'],
                'css'      => 'width: 300px;',
                'desc_tip' => __( 'Example: "Size", "T-Shirt Size", etc.', 'smatrix-ordering' ),
            ),
            array(
                'title'    => __( 'Extended Sizes', 'smatrix-ordering' ),
                'desc'     => __( 'Enter extended sizes (one per line) that will have an additional surcharge.', 'smatrix-ordering' ),
                'id'       => $this->option_key . '[extended_sizes]',
                'type'     => 'extended_sizes',
                'default'  => $this->defaults['extended_sizes'],
                'desc_tip' => __( 'Common extended sizes: 2X, 3X, 4X, 5X, 6X', 'smatrix-ordering' ),
            ),
            array(
                'title'    => __( 'Extended Size Surcharge', 'smatrix-ordering' ),
                'desc'     => __( 'Additional charge per item for extended sizes. Set to 0 if using YITH Add-Ons for size surcharges.', 'smatrix-ordering' ),
                'id'       => $this->option_key . '[extended_surcharge]',
                'type'     => 'decimal',
                'default'  => $this->defaults['extended_surcharge'],
                'css'      => 'width: 100px;',
                'desc_tip' => __( 'Example: 5.00 adds $5 to each extended size item.', 'smatrix-ordering' ),
                'custom_attributes' => array(
                    'min'  => 0,
                    'step' => 0.01,
                ),
            ),
            array(
                'type' => 'sectionend',
                'id'   => 'smx_general_options',
            ),
        );
    }

    /**
     * Get pricing settings
     *
     * @return array
     */
    private function get_pricing_settings() {
        return array(
            array(
                'title' => __( 'Pricing Configuration', 'smatrix-ordering' ),
                'type'  => 'title',
                'desc'  => __( 'Configure how prices are calculated and displayed in the cart.', 'smatrix-ordering' ),
                'id'    => 'smx_pricing_options',
            ),
            array(
                'title'    => __( 'Pricing Mode', 'smatrix-ordering' ),
                'desc'     => __( 'Choose how pricing is calculated and displayed in the cart.', 'smatrix-ordering' ),
                'id'       => $this->option_key . '[pricing_mode]',
                'type'     => 'select',
                'default'  => $this->defaults['pricing_mode'],
                'class'    => 'wc-enhanced-select',
                'desc_tip' => __( '"One Line (Weighted)" shows a single line with weighted average price. "Split Lines" shows separate lines for each price tier.', 'smatrix-ordering' ),
                'options'  => array(
                    'one_line_weighted' => __( 'One Line (Weighted Average)', 'smatrix-ordering' ),
                    'split_lines'       => __( 'Split Lines (Separate Per Tier)', 'smatrix-ordering' ),
                ),
            ),
            array(
                'title'    => __( 'Price Tiers', 'smatrix-ordering' ),
                'desc'     => __( 'Manage price tiers for each product SKU. Define quantity ranges and corresponding prices.', 'smatrix-ordering' ),
                'id'       => $this->option_key . '[tiers_json]',
                'type'     => 'tiers_manager',
                'default'  => $this->defaults['tiers_json'],
            ),
            array(
                'type' => 'sectionend',
                'id'   => 'smx_pricing_options',
            ),
        );
    }

    /**
     * Get advanced settings
     *
     * @return array
     */
    private function get_advanced_settings() {
        return array(
            array(
                'title' => __( 'Advanced Options', 'smatrix-ordering' ),
                'type'  => 'title',
                'desc'  => __( 'Advanced configuration options for debugging and troubleshooting.', 'smatrix-ordering' ),
                'id'    => 'smx_advanced_options',
            ),
            array(
                'title'    => __( 'Enable Debug Console', 'smatrix-ordering' ),
                'desc'     => __( 'Log pricing calculations to browser console (F12)', 'smatrix-ordering' ),
                'id'       => $this->option_key . '[log_to_console]',
                'type'     => 'checkbox',
                'default'  => $this->defaults['log_to_console'],
                'desc_tip' => __( 'Enable this to see detailed pricing calculations in the browser console. Useful for debugging.', 'smatrix-ordering' ),
            ),
            array(
                'type' => 'sectionend',
                'id'   => 'smx_advanced_options',
            ),
        );
    }

    /**
     * Output extended sizes field
     *
     * @param array $value Field value
     */
    public function output_extended_sizes_field( $value ) {
        $option_value = $this->get( 'extended_sizes', $this->defaults['extended_sizes'] );
        $field_value = is_array( $option_value ) ? implode( "\n", $option_value ) : '';
        ?>
        <tr valign="top">
            <th scope="row" class="titledesc">
                <label for="<?php echo esc_attr( $value['id'] ); ?>">
                    <?php echo esc_html( $value['title'] ); ?>
                    <?php if ( ! empty( $value['desc_tip'] ) ) : ?>
                        <?php echo wc_help_tip( $value['desc_tip'] ); ?>
                    <?php endif; ?>
                </label>
            </th>
            <td class="forminp forminp-<?php echo esc_attr( sanitize_title( $value['type'] ) ); ?>">
                <textarea
                    name="<?php echo esc_attr( $value['id'] ); ?>"
                    id="<?php echo esc_attr( $value['id'] ); ?>"
                    style="width: 300px; min-height: 120px; font-family: monospace;"
                    placeholder="2X&#10;3X&#10;4X&#10;5X&#10;6X"
                ><?php echo esc_textarea( $field_value ); ?></textarea>
                <?php if ( ! empty( $value['desc'] ) ) : ?>
                    <p class="description"><?php echo wp_kses_post( $value['desc'] ); ?></p>
                <?php endif; ?>
            </td>
        </tr>
        <?php
    }

    /**
     * Output tiers manager field
     *
     * @param array $value Field value
     */
    public function output_tiers_manager_field( $value ) {
        $option_value = $this->get( 'tiers_json', $this->defaults['tiers_json'] );
        $tiers = json_decode( $option_value, true );
        if ( ! is_array( $tiers ) ) {
            $tiers = array();
        }
        ?>
        <tr valign="top">
            <th scope="row" class="titledesc">
                <label for="<?php echo esc_attr( $value['id'] ); ?>">
                    <?php echo esc_html( $value['title'] ); ?>
                </label>
            </th>
            <td class="forminp forminp-<?php echo esc_attr( sanitize_title( $value['type'] ) ); ?>">
                <div id="smx-tiers-manager" class="smx-tiers-manager">
                    <div class="smx-tiers-container">
                        <?php foreach ( $tiers as $sku => $sku_tiers ) : ?>
                            <?php $this->render_sku_tiers( $sku, $sku_tiers ); ?>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="button smx-add-sku" style="margin-top: 15px;">
                        <span class="dashicons dashicons-plus-alt" style="vertical-align: middle; margin-top: 3px;"></span>
                        <?php esc_html_e( 'Add SKU', 'smatrix-ordering' ); ?>
                    </button>
                </div>
                <input type="hidden" name="<?php echo esc_attr( $value['id'] ); ?>" id="<?php echo esc_attr( $value['id'] ); ?>" value="<?php echo esc_attr( $option_value ); ?>" />
                <?php if ( ! empty( $value['desc'] ) ) : ?>
                    <p class="description" style="margin-top: 15px;"><?php echo wp_kses_post( $value['desc'] ); ?></p>
                <?php endif; ?>
            </td>
        </tr>

        <!-- SKU Template -->
        <script type="text/template" id="smx-sku-template">
            <?php $this->render_sku_tiers( '', array( array( 'min' => '', 'max' => '', 'price' => '' ) ) ); ?>
        </script>

        <!-- Tier Template -->
        <script type="text/template" id="smx-tier-template">
            <?php $this->render_tier_row( '', '', '' ); ?>
        </script>
        <?php
    }

    /**
     * Get all products as options for select dropdown
     *
     * @return array Array of product options [sku => 'Product Name (SKU)']
     */
    private function get_product_options() {
        $products = wc_get_products( array(
            'limit'  => -1,
            'status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC',
        ) );

        $options = array();
        foreach ( $products as $product ) {
            $sku = $product->get_sku();
            if ( ! empty( $sku ) ) {
                $options[ $sku ] = sprintf( '%s (%s)', $product->get_name(), $sku );
            }
        }
        
        return $options;
    }

    /**
     * Render SKU tiers
     *
     * @param string $sku SKU name
     * @param array  $sku_tiers Tiers for the SKU
     */
    private function render_sku_tiers( $sku, $sku_tiers ) {
        $product_options = $this->get_product_options();
        ?>
        <div class="smx-sku-group" style="background: #f9f9f9; border: 1px solid #ddd; border-radius: 4px; padding: 20px; margin-bottom: 20px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <div style="flex: 1;">
                    <label style="font-weight: 600; font-size: 14px; margin-bottom: 5px; display: block;">
                        <?php esc_html_e( 'Product', 'smatrix-ordering' ); ?>
                    </label>
                    <?php if ( ! empty( $product_options ) ) : ?>
                        <select class="smx-sku-name regular-text" style="font-weight: 600; min-width: 300px;">
                            <option value=""><?php esc_html_e( 'Select a product...', 'smatrix-ordering' ); ?></option>
                            <?php foreach ( $product_options as $product_sku => $product_label ) : ?>
                                <option value="<?php echo esc_attr( $product_sku ); ?>" <?php selected( $product_sku, $sku ); ?>>
                                    <?php echo esc_html( $product_label ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php else : ?>
                        <p class="description" style="color: #d63638;">
                            <?php esc_html_e( 'No products with SKUs found. Please add SKUs to your products first.', 'smatrix-ordering' ); ?>
                        </p>
                        <input type="text" class="smx-sku-name regular-text" value="<?php echo esc_attr( $sku ); ?>" placeholder="<?php esc_attr_e( 'e.g., PC54', 'smatrix-ordering' ); ?>" style="font-family: monospace; font-weight: 600;" />
                    <?php endif; ?>
                </div>
                <button type="button" class="button smx-remove-sku" style="background: #dc3232; color: white; border-color: #dc3232; margin-left: 15px;" title="<?php esc_attr_e( 'Remove Product', 'smatrix-ordering' ); ?>">
                    <span class="dashicons dashicons-trash" style="vertical-align: middle; margin-top: 3px;"></span>
                </button>
            </div>
            
            <div class="smx-tiers-list" style="overflow: hidden;">
                <div style="display: grid; grid-template-columns: minmax(80px, 1fr) minmax(80px, 1fr) minmax(80px, 1fr) 100px; gap: 10px; margin-bottom: 10px; padding: 0 10px; font-weight: 600; font-size: 12px; color: #666;">
                    <div><?php esc_html_e( 'Min Quantity', 'smatrix-ordering' ); ?></div>
                    <div><?php esc_html_e( 'Max Quantity', 'smatrix-ordering' ); ?></div>
                    <div><?php esc_html_e( 'Price', 'smatrix-ordering' ); ?></div>
                    <div></div>
                </div>
                <?php foreach ( $sku_tiers as $tier ) : ?>
                    <?php $this->render_tier_row( $tier['min'], $tier['max'], $tier['price'] ); ?>
                <?php endforeach; ?>
            </div>
            
            <button type="button" class="button smx-add-tier" style="margin-top: 10px;">
                <span class="dashicons dashicons-plus" style="vertical-align: middle; margin-top: 3px;"></span>
                <?php esc_html_e( 'Add Tier', 'smatrix-ordering' ); ?>
            </button>
        </div>
        <?php
    }

    /**
     * Render tier row
     *
     * @param string|int $min Min quantity
     * @param string|int $max Max quantity
     * @param string|float $price Price
     */
    private function render_tier_row( $min, $max, $price ) {
        ?>
        <div class="smx-tier-row" style="display: grid; grid-template-columns: minmax(80px, 1fr) minmax(80px, 1fr) minmax(80px, 1fr) 100px; gap: 10px; margin-bottom: 10px;">
            <input type="number" class="smx-tier-min" value="<?php echo esc_attr( $min ); ?>" placeholder="24" min="1" step="1" />
            <input type="number" class="smx-tier-max" value="<?php echo esc_attr( $max ); ?>" placeholder="47" min="1" step="1" />
            <input type="number" class="smx-tier-price" value="<?php echo esc_attr( $price ); ?>" placeholder="7.50" min="0" step="0.01" />
            <div style="display: flex; gap: 5px;">
                <button type="button" class="button smx-duplicate-tier" style="padding: 0 8px;" title="<?php esc_attr_e( 'Duplicate tier', 'smatrix-ordering' ); ?>">
                    <span class="dashicons dashicons-admin-page" style="vertical-align: middle; margin-top: 3px;"></span>
                </button>
                <button type="button" class="button smx-remove-tier" style="padding: 0 8px;" title="<?php esc_attr_e( 'Remove tier', 'smatrix-ordering' ); ?>">
                    <span class="dashicons dashicons-minus" style="vertical-align: middle; margin-top: 3px;"></span>
                </button>
            </div>
        </div>
        <?php
    }

    /**
     * Output settings
     */
    public function output() {
        global $current_section;

        $settings = $this->get_settings( $current_section );
        
        // Add restore defaults button
        if ( empty( $current_section ) ) {
            echo '<div style="margin: 20px 0;">';
            echo '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin.php?page=wc-settings&tab=' . $this->id . '&restore_defaults=1' ), 'smx_restore_defaults' ) ) . '" class="button" onclick="return confirm(\'' . esc_js( __( 'Are you sure you want to restore all settings to defaults? This cannot be undone.', 'smatrix-ordering' ) ) . '\');">' . esc_html__( 'Restore Defaults', 'smatrix-ordering' ) . '</a>';
            echo '</div>';
        }
        
        WC_Admin_Settings::output_fields( $settings );
    }

    /**
     * Save settings
     */
    public function save() {
        global $current_section;

        // Get settings for current section
        $settings = $this->get_settings( $current_section );
        
        // Get current options
        $current_options = get_option( $this->option_key, array() );
        $options = wp_parse_args( $current_options, $this->defaults );

        // Get posted data - WooCommerce posts data as an array under the option key
        $posted_data = isset( $_POST[ $this->option_key ] ) ? $_POST[ $this->option_key ] : array();
        
        // Debug: Log what we received for tiers_json
        if ( isset( $posted_data['tiers_json'] ) ) {
            error_log( 'SMX Debug: tiers_json POST data: ' . $posted_data['tiers_json'] );
        } else {
            error_log( 'SMX Debug: tiers_json NOT found in POST data' );
            error_log( 'SMX Debug: Posted data keys: ' . print_r( array_keys( $posted_data ), true ) );
        }

        // Process each setting
        foreach ( $settings as $setting ) {
            if ( ! isset( $setting['id'] ) || strpos( $setting['id'], $this->option_key ) !== 0 ) {
                continue;
            }

            // Extract the key from the full ID (e.g., smx_options[pricing_mode] -> pricing_mode)
            $key = str_replace( array( $this->option_key . '[', ']' ), '', $setting['id'] );
            
            // Get the posted value from the array
            $raw_value = isset( $posted_data[ $key ] ) ? wp_unslash( $posted_data[ $key ] ) : null;

            // Handle checkboxes (not present in POST when unchecked)
            if ( isset( $setting['type'] ) && 'checkbox' === $setting['type'] ) {
                $options[ $key ] = ! is_null( $raw_value ) ? 'yes' : 'no';
                continue;
            }

            // Skip if not set (but don't skip empty strings for some fields)
            if ( is_null( $raw_value ) ) {
                continue;
            }

            // Sanitize based on field type/key
            switch ( $key ) {
                case 'min_total':
                    $options[ $key ] = max( 1, absint( $raw_value ) );
                    break;

                case 'size_addon_title':
                    $options[ $key ] = sanitize_text_field( $raw_value );
                    if ( empty( $options[ $key ] ) ) {
                        $options[ $key ] = $this->defaults[ $key ];
                    }
                    break;

                case 'extended_sizes':
                    $lines = explode( "\n", $raw_value );
                    $sizes = array();
                    foreach ( $lines as $line ) {
                        $size = trim( sanitize_text_field( $line ) );
                        if ( ! empty( $size ) ) {
                            $sizes[] = strtoupper( $size );
                        }
                    }
                    $options[ $key ] = ! empty( $sizes ) ? $sizes : $this->defaults[ $key ];
                    break;

                case 'extended_surcharge':
                    $options[ $key ] = max( 0, round( floatval( $raw_value ), 2 ) );
                    break;

                case 'pricing_mode':
                    $allowed_modes = array( 'one_line_weighted', 'split_lines' );
                    $options[ $key ] = in_array( $raw_value, $allowed_modes, true ) ? $raw_value : $this->defaults[ $key ];
                    break;

                case 'tiers_json':
                    $options[ $key ] = $this->validate_tiers_json( $raw_value );
                    break;

                default:
                    $options[ $key ] = sanitize_text_field( $raw_value );
                    break;
            }
        }

        // Save options
        update_option( $this->option_key, $options );
        
        // Add success message
        WC_Admin_Settings::add_message( __( 'Settings saved successfully.', 'smatrix-ordering' ) );
    }

    /**
     * Validate tiers JSON
     *
     * @param string $json JSON string
     * @return string Valid JSON string
     */
    private function validate_tiers_json( $json ) {
        // Try to decode
        $decoded = json_decode( $json, true );

        if ( json_last_error() !== JSON_ERROR_NONE ) {
            WC_Admin_Settings::add_error(
                sprintf(
                    /* translators: %s: JSON error message */
                    __( 'Invalid JSON in tiers configuration: %s. Previous valid configuration has been kept.', 'smatrix-ordering' ),
                    json_last_error_msg()
                )
            );
            return $this->get( 'tiers_json', $this->defaults['tiers_json'] );
        }

        // Validate structure
        if ( ! is_array( $decoded ) ) {
            WC_Admin_Settings::add_error( __( 'Tiers JSON must be an object. Previous valid configuration has been kept.', 'smatrix-ordering' ) );
            return $this->get( 'tiers_json', $this->defaults['tiers_json'] );
        }

        // Validate each SKU's tiers
        foreach ( $decoded as $sku => $tiers ) {
            if ( ! is_array( $tiers ) ) {
                WC_Admin_Settings::add_error(
                    sprintf(
                        /* translators: %s: SKU name */
                        __( 'Tiers for SKU "%s" must be an array.', 'smatrix-ordering' ),
                        $sku
                    )
                );
                return $this->get( 'tiers_json', $this->defaults['tiers_json'] );
            }

            foreach ( $tiers as $tier ) {
                if ( ! isset( $tier['min'] ) || ! isset( $tier['max'] ) || ! isset( $tier['price'] ) ) {
                    WC_Admin_Settings::add_error(
                        sprintf(
                            /* translators: %s: SKU name */
                            __( 'Each tier for SKU "%s" must have min, max, and price fields.', 'smatrix-ordering' ),
                            $sku
                        )
                    );
                    return $this->get( 'tiers_json', $this->defaults['tiers_json'] );
                }

                if ( ! is_numeric( $tier['min'] ) || ! is_numeric( $tier['max'] ) || ! is_numeric( $tier['price'] ) ) {
                    WC_Admin_Settings::add_error(
                        sprintf(
                            /* translators: %s: SKU name */
                            __( 'Min, max, and price must be numeric for SKU "%s".', 'smatrix-ordering' ),
                            $sku
                        )
                    );
                    return $this->get( 'tiers_json', $this->defaults['tiers_json'] );
                }
            }
        }

        // Return prettified JSON
        return wp_json_encode( $decoded, JSON_PRETTY_PRINT );
    }

    /**
     * Handle restore defaults
     */
    public function handle_restore_defaults() {
        if ( ! isset( $_GET['restore_defaults'] ) || '1' !== $_GET['restore_defaults'] ) {
            return;
        }

        if ( ! isset( $_GET['page'] ) || 'wc-settings' !== $_GET['page'] ) {
            return;
        }

        if ( ! isset( $_GET['tab'] ) || $this->id !== $_GET['tab'] ) {
            return;
        }

        if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( $_GET['_wpnonce'], 'smx_restore_defaults' ) ) {
            wp_die( __( 'Invalid security token.', 'smatrix-ordering' ) );
        }

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( __( 'You do not have permission to perform this action.', 'smatrix-ordering' ) );
        }

        // Restore defaults
        update_option( $this->option_key, $this->defaults );

        // Redirect with success message
        wp_safe_redirect(
            add_query_arg(
                array(
                    'page'              => 'wc-settings',
                    'tab'               => $this->id,
                    'settings-updated' => 'true',
                ),
                admin_url( 'admin.php' )
            )
        );
        exit;
    }

    /**
     * Get all settings
     *
     * @return array
     */
    public function get_all_settings() {
        $settings = get_option( $this->option_key, array() );
        return wp_parse_args( $settings, $this->defaults );
    }

    /**
     * Get a specific setting
     *
     * @param string $key Setting key
     * @param mixed  $default Default value
     * @return mixed
     */
    public function get( $key, $default = null ) {
        $settings = $this->get_all_settings();
        
        if ( isset( $settings[ $key ] ) ) {
            return $settings[ $key ];
        }
        
        if ( null !== $default ) {
            return $default;
        }
        
        return isset( $this->defaults[ $key ] ) ? $this->defaults[ $key ] : null;
    }

    /**
     * Get decoded tiers
     *
     * @return array
     */
    public function get_tiers() {
        $tiers_json = $this->get( 'tiers_json' );
        $tiers = json_decode( $tiers_json, true );
        
        if ( json_last_error() === JSON_ERROR_NONE && is_array( $tiers ) ) {
            return $tiers;
        }
        
        return array();
    }

    /**
     * Add plugin action links
     *
     * @param array $links Existing links
     * @return array
     */
    public function add_action_links( $links ) {
        $settings_link = '<a href="' . admin_url( 'admin.php?page=wc-settings&tab=' . $this->id ) . '">' . __( 'Settings', 'smatrix-ordering' ) . '</a>';
        array_unshift( $links, $settings_link );
        return $links;
    }

    /**
     * Enqueue admin scripts
     *
     * @param string $hook Current admin page hook
     */
    public function enqueue_admin_scripts( $hook ) {
        // Defensive check: Ensure WooCommerce is active
        if ( ! class_exists( 'WooCommerce' ) ) {
            return;
        }

        if ( 'woocommerce_page_wc-settings' !== $hook ) {
            return;
        }

        // Security check: Sanitize and validate GET parameter
        if ( ! isset( $_GET['tab'] ) || $this->id !== sanitize_text_field( wp_unslash( $_GET['tab'] ) ) ) {
            return;
        }

        // Capability check
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        // Enqueue styles
        wp_enqueue_style(
            'smx-admin',
            SMX_URL . 'assets/css/admin.css',
            array(),
            SMX_VERSION
        );

        // Enqueue scripts
        wp_enqueue_script(
            'smx-admin',
            SMX_URL . 'assets/js/admin.js',
            array( 'jquery' ),
            SMX_VERSION,
            true
        );

        // Localize script
        wp_localize_script(
            'smx-admin',
            'smxAdmin',
            array(
                'confirmRemoveSKU'  => __( 'Are you sure you want to remove this SKU and all its tiers?', 'smatrix-ordering' ),
                'confirmRemoveTier' => __( 'Are you sure you want to remove this tier?', 'smatrix-ordering' ),
            )
        );
    }
}