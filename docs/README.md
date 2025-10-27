# Size Matrix for WooCommerce

A powerful WordPress plugin that provides advanced size matrix ordering functionality for WooCommerce stores with tiered pricing, extended size surcharges, and comprehensive admin settings.

## 📋 Overview

**Plugin Name:** Size Matrix for WooCommerce  
**Slug:** `smatrix-ordering`  
**Text Domain:** `smatrix-ordering`  
**Version:** 1.0.0  
**Requires WordPress:** 5.8+  
**Requires PHP:** 7.4+  
**Requires WooCommerce:** 6.0+  

## 🗂️ Plugin Structure

```
smatrix-ordering/
├── smatrix-ordering.php          # Main plugin file
├── uninstall.php                  # Cleanup on uninstall
├── includes/
│   ├── class-smx-loader.php       # File loader class
│   ├── class-smx-settings.php     # WooCommerce settings integration
│   ├── class-smx-frontend.php     # Frontend display & product pages
│   ├── class-smx-cart.php         # Cart operations & AJAX
│   ├── class-smx-compat.php       # Plugin/theme compatibility
│   └── helpers.php                # Global helper functions
├── assets/
│   ├── js/
│   │   └── smx-frontend.js        # Frontend JavaScript
│   └── css/
│       └── smx-frontend.css       # Frontend styles
├── examples/
│   └── settings-usage.php         # 20 code examples
├── SETTINGS.md                    # Complete settings documentation
├── IMPLEMENTATION-SUMMARY.md      # Implementation details
└── README.md                      # This file
```

## ✨ Features

### Core Functionality
- ✅ Size matrix display on WooCommerce product pages
- ✅ Multiple layout options (grid, table, list)
- ✅ Color swatches for attribute selection
- ✅ Real-time stock information display
- ✅ AJAX add to cart functionality
- ✅ Dynamic price updates
- ✅ Quantity input controls
- ✅ Mobile-responsive design

### Pricing System
- ✅ Tiered pricing based on quantity thresholds
- ✅ Two pricing modes:
  - **One Line (Weighted):** Calculates weighted average price
  - **Split Lines:** Creates separate cart line items per tier
- ✅ Extended size surcharges (2X, 3X, 4X, 5X, 6X)
- ✅ 12 pre-configured SKU tier structures
- ✅ JSON-based tier configuration
- ✅ Real-time price calculations

### Admin Settings
- ✅ WooCommerce Settings integration (Settings → Size Matrix)
- ✅ Three-tab interface (General, Pricing & Tiers, Advanced)
- ✅ 8 configurable settings with validation
- ✅ Restore defaults functionality
- ✅ JSON tier editor with validation
- ✅ User-friendly error messages

### Compatibility
- ✅ WooCommerce High-Performance Order Storage (HPOS)
- ✅ WPML & Polylang multilingual support
- ✅ Elementor & Divi page builders
- ✅ YITH Quick View
- ✅ YITH Product Add-Ons (with extended surcharge configuration)
- ✅ Fancy Product Designer (FPD)
- ✅ WooCommerce Subscriptions
- ✅ Flatsome theme
- ✅ Barn2 Discount Manager (configurable hook removal)

**📘 See [COMPATIBILITY.md](COMPATIBILITY.md) for detailed integration guides**

## 🚀 Installation

1. Upload the `smatrix-ordering` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Ensure WooCommerce is installed and activated
4. Navigate to WooCommerce → Settings → Size Matrix to configure

## ⚙️ Configuration

### Settings Location
**WooCommerce → Settings → Size Matrix**

### Available Settings

#### General Tab
| Setting | Type | Default | Description |
|---------|------|---------|-------------|
| **min_total** | Integer | 24 | Minimum order quantity required |
| **size_addon_title** | String | "Size" | Title for size addon display |
| **extended_sizes** | Array | ["2X","3X","4X","5X","6X"] | Extended size options |
| **extended_surcharge** | Float | 5.00 | Additional charge for extended sizes |

#### Pricing & Tiers Tab
| Setting | Type | Default | Description |
|---------|------|---------|-------------|
| **pricing_mode** | Select | one_line_weighted | Pricing calculation method |
| **tiers_json** | JSON | Full tier structure | Price tiers for each SKU |

#### Advanced Tab
| Setting | Type | Default | Description |
|---------|------|---------|-------------|
| **log_to_console** | Checkbox | Off | Enable browser console debugging |
| **disable_barn2_hook** | Checkbox | Off | Disable Barn2 integration |

### Default Tier Structure

Includes pricing for 12 SKUs with 5 tiers each (24/48/96/144/288 thresholds):

- **PC54** - Basic T-Shirt
- **PC61** - Premium T-Shirt
- **PC55** - Heavyweight T-Shirt
- **PC330** - Tri-Blend T-Shirt
- **PC450** - Moisture-Wicking T-Shirt
- **PC380** - Performance T-Shirt
- **PC54LS** - Long Sleeve T-Shirt
- **PC380LS** - Performance Long Sleeve
- **PC78H** - Heavyweight Hoodie
- **PC78** - Fleece Hoodie
- **PC54Y** - Youth T-Shirt
- **PC380Y** - Youth Performance T-Shirt

## 💻 Usage Examples

### Get a Setting
```php
$min_total = smx_get_setting( 'min_total', 24 );
```

### Check Extended Size
```php
$extended_sizes = smx_get_setting( 'extended_sizes' );
if ( in_array( '3X', $extended_sizes ) ) {
    $surcharge = smx_get_setting( 'extended_surcharge' );
}
```

### Get Price for Quantity
```php
$tiers = smx()->settings->get_tiers();
$pc54_tiers = $tiers['PC54'];

foreach ( $pc54_tiers as $tier ) {
    if ( $quantity >= $tier['min'] && $quantity <= $tier['max'] ) {
        $price = $tier['price'];
    }
}
```

### Calculate Total with Surcharge
```php
function calculate_price( $sku, $size, $quantity ) {
    $tiers = smx()->settings->get_tiers();
    $base_price = 0;
    
    foreach ( $tiers[$sku] as $tier ) {
        if ( $quantity >= $tier['min'] && $quantity <= $tier['max'] ) {
            $base_price = $tier['price'];
            break;
        }
    }
    
    $extended_sizes = smx_get_setting( 'extended_sizes' );
    $surcharge = in_array( $size, $extended_sizes ) 
        ? smx_get_setting( 'extended_surcharge' ) 
        : 0;
    
    return ( $base_price + $surcharge ) * $quantity;
}
```

## 🔧 Developer API

### Main Functions

```php
// Get plugin instance
smx();

// Access settings
smx()->settings->get( 'key', 'default' );
smx()->settings->get_all_settings();
smx()->settings->get_tiers();

// Helper function
smx_get_setting( 'key', 'default' );
```

### Hooks & Filters

```php
// Modify default settings
add_filter( 'smx_default_settings', function( $defaults ) {
    $defaults['min_total'] = 48;
    return $defaults;
});

// Modify tiers
add_filter( 'smx_tier_data', function( $tiers ) {
    $tiers['CUSTOM_SKU'] = array(
        array( 'min' => 24, 'max' => 47, 'price' => 10.00 ),
    );
    return $tiers;
});

// After settings saved
do_action( 'smx_after_save_settings', $settings );
```

### Constants

```php
SMX_VERSION    // Plugin version
SMX_SLUG       // Plugin slug
SMX_PATH       // Plugin directory path
SMX_URL        // Plugin URL
SMX_BASENAME   // Plugin basename
SMX_FILE       // Main plugin file
```

## 📝 Documentation Files

### Core Documentation
- **README.md** - This file (plugin overview and installation)
- **QUICK-START.md** - Quick setup guide for new users
- **SETTINGS.md** - Complete settings reference guide
- **TESTING.md** - Complete testing scenarios with step-by-step test cases

### Implementation Guides
- **IMPLEMENTATION-SUMMARY.md** - Overall technical implementation details
- **FRONTEND-IMPLEMENTATION.md** - Frontend display and JavaScript details
- **CART-IMPLEMENTATION.md** - Cart operations and AJAX functionality
- **PRICING-IMPLEMENTATION.md** - Tier pricing and extended surcharge system

### Quick Reference
- **FRONTEND-SUMMARY.md** - Frontend quick reference
- **CART-SUMMARY.md** - Cart operations quick reference
- **PRICING-SUMMARY.md** - Pricing calculations quick reference

### Compatibility & Troubleshooting
- **COMPATIBILITY.md** - Third-party plugin compatibility guide
  - YITH Product Add-Ons integration
  - Fancy Product Designer integration
  - Barn2 Discount Manager configuration
  - Hook priority architecture
  - Avoiding double-charge issues
- **COMPAT-SUMMARY.md** - Quick compatibility reference

### Security Documentation
- **SECURITY.md** - Complete security guide
- **SECURITY-IMPLEMENTATION.md** - Technical security details
- **SECURITY-CHANGELOG.md** - Security improvements changelog
- **SECURITY-QUICK-REFERENCE.md** - Security quick reference

### Debug & Troubleshooting
- **DEBUG-CONSOLE-GUIDE.md** - Browser console debugging guide

### Code Examples
- **examples/settings-usage.php** - 20 practical code examples

## 🔒 Security Features

- ✅ Nonce verification for admin actions
- ✅ Capability checks (`manage_woocommerce`)
- ✅ Input sanitization on all fields
- ✅ Output escaping for XSS prevention
- ✅ JSON validation with error handling
- ✅ Type validation on all inputs
- ✅ WordPress Options API for secure storage

## 🎨 Frontend Features

### Matrix Layouts
- **Grid Layout** - Responsive grid of size/color combinations
- **Table Layout** - Traditional table view
- **List Layout** - Vertical list format

### Interactive Elements
- Color swatches with visual feedback
- Quantity inputs with validation
- Real-time stock indicators
- Dynamic price updates
- AJAX add to cart
- Loading states and animations

### Responsive Design
- Mobile-first approach
- Touch-friendly interface
- Breakpoints: 768px, 480px
- Fluid typography
- Flexible grids

## 🧪 Testing

### Comprehensive Test Guide
**See [TESTING.md](TESTING.md) for complete test scenarios including:**
- ✅ One-line weighted pricing mode tests
- ✅ Split-lines pricing mode tests
- ✅ Minimum total enforcement tests
- ✅ YITH Product Add-Ons integration tests
- ✅ Barn2 Discount Manager toggle tests
- ✅ Console logging verification tests
- ✅ Variation attributes preservation tests
- ✅ Complete default `tiers_json` configuration

### Quick Testing Checklist
- [ ] WooCommerce dependency check
- [ ] Settings page accessible
- [ ] All fields save correctly
- [ ] JSON validation working
- [ ] Restore defaults functioning
- [ ] Frontend matrix displays
- [ ] AJAX add to cart works
- [ ] Mobile responsive
- [ ] Stock indicators accurate
- [ ] Price calculations correct
- [ ] Tier pricing applies correctly
- [ ] Extended surcharges work
- [ ] Min total enforced
- [ ] YITH integration (no double-charging)
- [ ] Barn2 toggle functions
- [ ] Console logs display
- [ ] Variation attributes preserved

### Browser Compatibility
- Chrome/Edge (latest)
- Firefox (latest)
- Safari (latest)
- Mobile browsers

## 📊 Performance

- Single database option for all settings
- Cached by WordPress options API
- Lazy loading of tier data
- Minified assets ready (not included in base)
- Conditional script loading

## 🐛 Troubleshooting

### WooCommerce Not Active
The plugin will show an admin notice and deactivate if WooCommerce is not installed.

### Settings Not Saving
- Check user has `manage_woocommerce` capability
- Verify no PHP errors in debug log
- Check WordPress memory limit

### JSON Validation Errors
- Ensure valid JSON syntax
- Verify all tiers have min, max, price
- Check all values are numeric
- Use online JSON validator

### Matrix Not Displaying
- Verify product is variable type
- Check product has 2+ attributes
- Ensure 'enable_matrix' setting is on
- Check for JavaScript console errors

## 🤝 Compatibility

### Tested With
- WordPress 5.8 - 6.4
- WooCommerce 6.0 - 8.5
- PHP 7.4 - 8.2
- MySQL 5.6+

### Compatible Plugins
- WPML / Polylang
- Elementor / Divi
- YITH Quick View
- WooCommerce Subscriptions
- Barn2 Product Table

## 📄 License

GPL v2 or later

## 🔄 Changelog

### Version 1.0.0
- Initial release
- Complete settings implementation
- Frontend matrix display
- Tiered pricing system
- Extended size surcharges
- JSON tier configuration
- Multi-layout support
- AJAX cart integration
- Compatibility layer

## 👨‍💻 Author

Your Name - [your-website.com](https://your-website.com)

## 🆘 Support

For support questions:
1. Check the **[TESTING.md](TESTING.md)** for test scenarios
2. Review **[SETTINGS.md](SETTINGS.md)** documentation
3. Check **[COMPATIBILITY.md](COMPATIBILITY.md)** for third-party plugins
4. Review **examples/settings-usage.php** code examples
5. Enable 'log_to_console' for debugging (see **[DEBUG-CONSOLE-GUIDE.md](DEBUG-CONSOLE-GUIDE.md)**)
6. Check WordPress debug.log

---

**Made with ❤️ for WooCommerce**