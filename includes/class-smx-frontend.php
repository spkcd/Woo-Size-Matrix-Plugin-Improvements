<?php
/**
 * Frontend Class
 *
 * Handles frontend display and functionality
 *
 * @package SMatrix_Ordering
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

/**
 * SMX_Frontend class
 */
class SMX_Frontend {

    /**
     * Settings instance
     *
     * @var SMX_Settings
     */
    private $settings;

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
        $this->init_hooks();
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
        add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'display_size_matrix' ), 20 );
        add_filter( 'woocommerce_product_add_to_cart_text', array( $this, 'customize_add_to_cart_text' ), 10, 2 );
        add_action( 'woocommerce_before_single_product', array( $this, 'setup_product_hooks' ) );
        add_filter( 'woocommerce_available_variation', array( $this, 'add_variation_data' ), 10, 3 );
        add_action( 'wp_footer', array( $this, 'output_size_matrix_script' ) );
    }

    /**
     * Enqueue frontend scripts and styles
     */
    public function enqueue_scripts() {
        // Defensive check: Ensure WooCommerce is active
        if ( ! class_exists( 'WooCommerce' ) ) {
            return;
        }

        // Only enqueue on single product pages
        if ( ! is_product() ) {
            return;
        }

        // Enqueue styles
        wp_enqueue_style(
            'smx-frontend',
            SMX_URL . 'assets/css/smx-frontend.css',
            array(),
            SMX_VERSION
        );

        // Enqueue scripts
        wp_enqueue_script(
            'smx-frontend',
            SMX_URL . 'assets/js/smx-frontend.js',
            array( 'jquery', 'wc-add-to-cart-variation' ),
            SMX_VERSION,
            true
        );

        // Localize script with all required data
        wp_localize_script(
            'smx-frontend',
            'smxVars',
            array(
                // Core settings
                'minTotal'         => absint( $this->settings->get( 'min_total', 24 ) ),
                'sizeAddonTitle'   => sanitize_text_field( $this->settings->get( 'size_addon_title', 'Size' ) ),
                'extendedSizes'    => $this->settings->get( 'extended_sizes', array( '2X', '3X', '4X', '5X', '6X' ) ),
                'extendedSurcharge' => floatval( $this->settings->get( 'extended_surcharge', 5.00 ) ),
                'pricingMode'      => sanitize_text_field( $this->settings->get( 'pricing_mode', 'one_line_weighted' ) ),
                'logToConsole'     => ( 'yes' === $this->settings->get( 'log_to_console', 'no' ) ),
                
                // YITH add-on selectors
                'selectors'        => array(
                    'yithAddonBlock'     => '.yith-wapo-addon',
                    'yithAddonTitle'     => '.wapo-addon-title span',
                    'yithAddonOptions'   => '.yith-wapo-option',
                    'yithAddonContainer' => '.yith-wapo-block',
                    'yithRadioInput'     => 'input[type="radio"].ywapo_input_value',
                    'yithCheckboxInput'  => 'input[type="checkbox"].ywapo_input_value',
                    'addToCartButton'    => 'button.single_add_to_cart_button',
                    'priceDisplay'       => '.product .price',
                    'variationForm'      => 'form.variations_form',
                ),
                
                // Message strings for validation and UI
                'messages'         => array(
                    'minTotalRequired'   => sprintf(
                        /* translators: %d: minimum total quantity required */
                        __( 'Minimum order quantity is %d items.', 'smatrix-ordering' ),
                        absint( $this->settings->get( 'min_total', 24 ) )
                    ),
                    'selectSize'         => __( 'Please select a size.', 'smatrix-ordering' ),
                    'quantityInvalid'    => __( 'Please enter a valid quantity.', 'smatrix-ordering' ),
                    'totalBelowMin'      => sprintf(
                        /* translators: %d: minimum total quantity required */
                        __( 'Total quantity must be at least %d.', 'smatrix-ordering' ),
                        absint( $this->settings->get( 'min_total', 24 ) )
                    ),
                    'outOfStock'         => __( 'Out of stock', 'smatrix-ordering' ),
                    'inStock'            => __( 'In stock', 'smatrix-ordering' ),
                    'lowStock'           => __( 'Low stock', 'smatrix-ordering' ),
                    'addToCart'          => __( 'Add to Cart', 'smatrix-ordering' ),
                    'addedToCart'        => __( 'Added to cart', 'smatrix-ordering' ),
                    'addingToCart'       => __( 'Adding...', 'smatrix-ordering' ),
                    'selectOptions'      => __( 'Please select options', 'smatrix-ordering' ),
                    'errorOccurred'      => __( 'An error occurred. Please try again.', 'smatrix-ordering' ),
                    'extendedSizeNote'   => sprintf(
                        /* translators: %s: additional surcharge amount */
                        __( 'Extended sizes include an additional $%s surcharge per item.', 'smatrix-ordering' ),
                        number_format( floatval( $this->settings->get( 'extended_surcharge', 5.00 ) ), 2 )
                    ),
                ),
                
                // AJAX settings
                'ajax_url'         => admin_url( 'admin-ajax.php' ),
                'nonce'            => wp_create_nonce( 'smx_nonce' ),
            )
        );
    }

    /**
     * Display size matrix on product page
     */
    public function display_size_matrix() {
        global $product;

        if ( ! $product || 'yes' !== $this->settings->get( 'enable_matrix', 'yes' ) ) {
            return;
        }

        // Only show for variable products
        if ( ! $product->is_type( 'variable' ) ) {
            return;
        }

        $this->render_matrix( $product );
    }

    /**
     * Render the size matrix
     *
     * @param WC_Product_Variable $product Product object
     */
    private function render_matrix( $product ) {
        $variations = $product->get_available_variations();
        
        if ( empty( $variations ) ) {
            return;
        }

        $attributes     = $product->get_variation_attributes();
        $matrix_layout  = $this->settings->get( 'matrix_layout', 'grid' );
        $show_stock     = $this->settings->get( 'show_stock_info', 'yes' );

        // Get attributes for matrix axes
        $size_attr  = $this->get_size_attribute( $attributes );
        $color_attr = $this->get_color_attribute( $attributes );

        if ( ! $size_attr || ! $color_attr ) {
            return; // Need both size and color for matrix
        }

        include $this->get_template_path( 'size-matrix' );
    }

    /**
     * Get size attribute from attributes array
     *
     * @param array $attributes Variation attributes
     * @return string|false
     */
    private function get_size_attribute( $attributes ) {
        $size_keywords = array( 'size', 'sizes', 'pa_size' );
        
        foreach ( $attributes as $name => $options ) {
            $sanitized = strtolower( $name );
            if ( in_array( $sanitized, $size_keywords, true ) || strpos( $sanitized, 'size' ) !== false ) {
                return $name;
            }
        }
        
        return false;
    }

    /**
     * Get color attribute from attributes array
     *
     * @param array $attributes Variation attributes
     * @return string|false
     */
    private function get_color_attribute( $attributes ) {
        $color_keywords = array( 'color', 'colour', 'colors', 'colours', 'pa_color', 'pa_colour' );
        
        foreach ( $attributes as $name => $options ) {
            $sanitized = strtolower( $name );
            if ( in_array( $sanitized, $color_keywords, true ) || strpos( $sanitized, 'color' ) !== false || strpos( $sanitized, 'colour' ) !== false ) {
                return $name;
            }
        }
        
        return false;
    }

    /**
     * Get template path
     *
     * @param string $template Template name
     * @return string
     */
    private function get_template_path( $template ) {
        // Allow theme override
        $theme_template = locate_template( array(
            'smatrix-ordering/' . $template . '.php',
            'woocommerce/smatrix-ordering/' . $template . '.php',
        ) );

        if ( $theme_template ) {
            return $theme_template;
        }

        return SMX_PATH . 'templates/' . $template . '.php';
    }

    /**
     * Customize add to cart text
     *
     * @param string     $text Add to cart text
     * @param WC_Product $product Product object
     * @return string
     */
    public function customize_add_to_cart_text( $text, $product ) {
        if ( $product->is_type( 'variable' ) && 'yes' === $this->settings->get( 'enable_matrix', 'yes' ) ) {
            $custom_text = $this->settings->get( 'add_to_cart_text' );
            if ( $custom_text ) {
                return $custom_text;
            }
        }
        
        return $text;
    }

    /**
     * Setup product-specific hooks
     */
    public function setup_product_hooks() {
        global $product;

        if ( ! $product || ! $product->is_type( 'variable' ) ) {
            return;
        }

        add_filter( 'woocommerce_dropdown_variation_attribute_options_html', array( $this, 'customize_variation_dropdown' ), 10, 2 );
    }

    /**
     * Customize variation dropdown
     *
     * @param string $html Dropdown HTML
     * @param array  $args Dropdown arguments
     * @return string
     */
    public function customize_variation_dropdown( $html, $args ) {
        if ( 'yes' === $this->settings->get( 'enable_color_swatches', 'yes' ) ) {
            // Transform to swatches if this is a color attribute
            $attribute_name = strtolower( $args['attribute'] );
            if ( strpos( $attribute_name, 'color' ) !== false || strpos( $attribute_name, 'colour' ) !== false ) {
                return $this->generate_color_swatches( $args );
            }
        }
        
        return $html;
    }

    /**
     * Generate color swatches HTML
     *
     * @param array $args Dropdown arguments
     * @return string
     */
    private function generate_color_swatches( $args ) {
        $options = $args['options'];
        $product = $args['product'];
        $attribute = $args['attribute'];
        $name = $args['name'] ? $args['name'] : 'attribute_' . sanitize_title( $attribute );
        $id = $args['id'] ? $args['id'] : sanitize_title( $attribute );

        if ( empty( $options ) && ! empty( $product ) && ! empty( $attribute ) ) {
            $attributes = $product->get_variation_attributes();
            $options = $attributes[ $attribute ];
        }

        $html = '<div class="smx-color-swatches" data-attribute="' . esc_attr( $attribute ) . '">';
        
        if ( ! empty( $options ) ) {
            foreach ( $options as $option ) {
                $selected = checked( $args['selected'], $option, false );
                $html .= sprintf(
                    '<span class="smx-swatch %s" data-value="%s" title="%s"><span class="smx-swatch-inner" style="background-color:%s;"></span></span>',
                    $selected ? 'selected' : '',
                    esc_attr( $option ),
                    esc_attr( $option ),
                    esc_attr( $this->get_color_value( $option ) )
                );
            }
        }
        
        $html .= '<input type="hidden" name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '" value="' . esc_attr( $args['selected'] ) . '" data-attribute_name="attribute_' . esc_attr( sanitize_title( $attribute ) ) . '">';
        $html .= '</div>';

        return $html;
    }

    /**
     * Get color value from option name
     *
     * @param string $option Option name
     * @return string
     */
    private function get_color_value( $option ) {
        // Check if it's already a hex color
        if ( preg_match( '/^#[a-f0-9]{6}$/i', $option ) ) {
            return $option;
        }

        // Try to get term meta if it's a taxonomy term
        $term = get_term_by( 'slug', $option, 'pa_color' );
        if ( $term ) {
            $color = get_term_meta( $term->term_id, 'color', true );
            if ( $color ) {
                return $color;
            }
        }

        // Return a default color based on the name
        return $this->generate_color_from_name( $option );
    }

    /**
     * Generate a color from a name
     *
     * @param string $name Color name
     * @return string
     */
    private function generate_color_from_name( $name ) {
        $colors = array(
            'red'    => '#ff0000',
            'blue'   => '#0000ff',
            'green'  => '#00ff00',
            'yellow' => '#ffff00',
            'black'  => '#000000',
            'white'  => '#ffffff',
            'gray'   => '#808080',
            'grey'   => '#808080',
            'orange' => '#ffa500',
            'purple' => '#800080',
            'pink'   => '#ffc0cb',
            'brown'  => '#a52a2a',
        );

        $name_lower = strtolower( $name );
        
        foreach ( $colors as $color_name => $hex ) {
            if ( strpos( $name_lower, $color_name ) !== false ) {
                return $hex;
            }
        }

        // Generate a color from string hash
        $hash = md5( $name );
        return '#' . substr( $hash, 0, 6 );
    }

    /**
     * Add custom data to variation
     *
     * @param array                $variation_data Variation data
     * @param WC_Product           $product Product object
     * @param WC_Product_Variation $variation Variation object
     * @return array
     */
    public function add_variation_data( $variation_data, $product, $variation ) {
        $variation_data['smx_stock_status'] = $variation->get_stock_status();
        $variation_data['smx_stock_quantity'] = $variation->get_stock_quantity();
        $variation_data['smx_is_in_stock'] = $variation->is_in_stock();
        
        return $variation_data;
    }

    /**
     * Output size matrix JavaScript for YITH enhancement
     * 
     * This script finds YITH size addon blocks and adds quantity inputs
     * next to each checkbox, with live total calculation and validation.
     */
    public function output_size_matrix_script() {
        // Only on product pages
        if ( ! is_product() ) {
            return;
        }

        // Get settings
        $min_total = (int) $this->settings->get( 'min_total', 24 );
        $size_addon_title = esc_js( $this->settings->get( 'size_addon_title', 'Size' ) );
        $log_to_console = $this->settings->get( 'log_to_console', 'no' ) === 'yes';
        
        ?>
<script>
(function($){
    'use strict';
    
    // Config from plugin settings
    var MIN_TOTAL = <?php echo $min_total; ?>;
    var SIZE_ADDON_TITLE = '<?php echo $size_addon_title; ?>';
    var LOG_TO_CONSOLE = <?php echo $log_to_console ? 'true' : 'false'; ?>;
    
    function log(message, data) {
        if (LOG_TO_CONSOLE) {
            if (data !== undefined) {
                console.log('[Size Matrix] ' + message, data);
            } else {
                console.log('[Size Matrix] ' + message);
            }
        }
    }
    
    function findSizeAddon(){
        var $boxes = $('.yith-wapo-addon');
        var found = null;
        $boxes.each(function(){
            var $box = $(this);
            var title = $.trim($box.find('.wapo-addon-title span').first().text()).toLowerCase();
            var type  = $box.attr('data-addon-type') || '';
            if (title === SIZE_ADDON_TITLE.toLowerCase() && (type.indexOf('checkbox') !== -1 || type.indexOf('labels') !== -1 || type.indexOf('label') !== -1)) {
                found = $box;
                log('Found size addon block', {title: title, type: type});
                return false;
            }
        });
        if (!found) {
            log('Size addon block not found. Looking for title: ' + SIZE_ADDON_TITLE);
        }
        return found;
    }
    
    function ensureQtyUI($box){
        log('Setting up quantity UI for size options');
        
        // Add a qty input next to each checkbox option (hidden until checked)
        $box.find('.options .option, .options .yith-wapo-option, .options .select-option, .options .checkbox-option').each(function(){
            var $opt = $(this);
            if ($opt.data('smatrix-inited')) return;
            $opt.data('smatrix-inited', true);
            
            // Try to locate the checkbox + label text
            var $cb = $opt.find('input[type="checkbox"]').first();
            var labelText = $.trim($opt.text()).replace(/\s+/g,' ');
            if (!$cb.length) return;
            
            log('Adding quantity input for size option', {label: labelText});
            
            // Build qty input with better styling
            var $wrap = $('<div class="smatrix-qty-wrap" style="margin-top:8px;display:none;padding:6px;background:#f9f9f9;border-radius:3px"></div>');
            var $label = $('<label style="display:block;font-size:0.85em;color:#555;margin-bottom:4px">Quantity:</label>');
            var $qty  = $('<input type="number" class="smatrix-qty" min="0" step="1" value="0" style="width:100px;padding:6px;text-align:center;border:1px solid #ddd;border-radius:3px">');
            $wrap.append($label).append($qty);
            $opt.append($wrap);
            
            // Toggle visibility with checkbox
            function toggle(){
                if ($cb.is(':checked')) {
                    $wrap.slideDown(200);
                    if (parseInt($qty.val(),10) === 0) {
                        $qty.val(MIN_TOTAL); // start at min when first checked
                        log('Checkbox checked, setting default quantity', {size: labelText, qty: MIN_TOTAL});
                    }
                } else {
                    $wrap.slideUp(200);
                    $qty.val(0);
                    log('Checkbox unchecked, clearing quantity', {size: labelText});
                }
                updateTotal();
            }
            $cb.on('change', toggle);
            $qty.on('input change', updateTotal);
            toggle();
        });
        
        // Live total display + hide native qty
        if (!$box.next('.smatrix-total').length) {
            var $totalDisplay = $('<p class="smatrix-total" style="margin:12px 0;padding:10px;font-size:1em;color:#333;background:#f0f8ff;border-left:4px solid #2196F3;border-radius:3px"></p>');
            $totalDisplay.insertAfter($box);
            log('Created total display element');
        }
        
        // Hide native WooCommerce quantity box
        $('.single-product form.cart .quantity').hide();
        log('Hidden native WooCommerce quantity box');
    }
    
    function collectSizeMap($box){
        // Build { "S": 25, "M": 30, ... } from checked options
        var map = {};
        $box.find('.options .option, .options .yith-wapo-option, .options .select-option, .options .checkbox-option').each(function(){
            var $opt = $(this);
            var $cb  = $opt.find('input[type="checkbox"]').first();
            var $qty = $opt.find('input.smatrix-qty').first();
            if (!$cb.length || !$qty.length) return;
            
            if ($cb.is(':checked')) {
                var label = $.trim($opt.text()).replace(/\(\+.*?\)$/,'').replace(/\s+/g,' ');
                // Try better label from data if present
                var dataLabel = $opt.find('label, .label, .option-label').first().text();
                if (dataLabel) label = $.trim(dataLabel);
                var val = parseInt($qty.val(),10) || 0;
                if (val > 0) {
                    map[label.toUpperCase()] = val;
                }
            }
        });
        return map;
    }
    
    function updateTotal(){
        var $box = findSizeAddon();
        if (!$box) return;
        
        var map   = collectSizeMap($box);
        var keys  = Object.keys(map);
        var total = 0;
        keys.forEach(function(k){ total += (parseInt(map[k],10)||0); });
        
        log('Total updated', {map: map, total: total, minimum: MIN_TOTAL});
        
        // Mirror to a hidden field we'll read server-side
        var $form = $('form.cart');
        if ($form.find('input[name="smatrix_qty_json"]').length === 0){
            $form.append('<input type="hidden" name="smatrix_qty_json" />');
        }
        $form.find('input[name="smatrix_qty_json"]').val(JSON.stringify(map));
        
        // Mirror to Woo qty for price previews, etc.
        var $qty = $form.find('.quantity input.qty');
        if (!$qty.length){
            // Create a hidden qty input if theme removes it
            $form.append('<input type="hidden" class="qty" name="quantity" />');
            $qty = $form.find('input.qty');
        }
        $qty.val(total > 0 ? total : 0).trigger('change');
        
        // Update text with better formatting
        var $display = $box.next('.smatrix-total');
        if (total === 0) {
            $display.html('<strong>No sizes selected</strong> - Select sizes and enter quantities (minimum ' + MIN_TOTAL + ' pieces total)');
            $display.css({'background': '#fff3cd', 'border-left-color': '#ffc107'});
        } else if (total < MIN_TOTAL) {
            var needed = MIN_TOTAL - total;
            $display.html('<strong>Total pieces selected: ' + total + '</strong> (minimum ' + MIN_TOTAL + ')<br><span style="color:#d32f2f">⚠️ Add ' + needed + ' more to meet minimum</span>');
            $display.css({'background': '#ffebee', 'border-left-color': '#f44336'});
        } else {
            $display.html('<strong>Total pieces selected: ' + total + '</strong> (minimum ' + MIN_TOTAL + ')<br><span style="color:#388e3c">✓ Minimum requirement met</span>');
            $display.css({'background': '#e8f5e9', 'border-left-color': '#4caf50'});
        }
    }
    
    function init() {
        log('Initializing Size Matrix enhancement');
        var $box = findSizeAddon();
        if (!$box){
            log('Size addon not found, initialization stopped');
            return;
        }
        ensureQtyUI($box);
        updateTotal();
        
        // If YITH toggles or loads async, re-check periodically for a moment
        var tries = 0;
        var iv = setInterval(function(){
            tries++;
            log('Retry attempt ' + tries + ' - checking for new elements');
            ensureQtyUI($box);
            updateTotal();
            if (tries > 10) {
                clearInterval(iv);
                log('Retry attempts completed');
            }
        }, 400);
    }
    
    // Initialize when DOM is ready
    $(document).ready(function(){
        init();
    });
    
    // Re-initialize on YITH events if they exist
    $(document).on('yith_wapo_init_addons', function(){
        log('YITH addon reinitialized, refreshing Size Matrix');
        init();
    });
    
})(jQuery);
</script>
        <?php
    }
}