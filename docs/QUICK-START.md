# Size Matrix Plugin - Quick Start Guide

## 🎯 What Was Built

A complete WordPress plugin for WooCommerce with advanced size matrix ordering and tiered pricing.

## 📍 Settings Page Location

```
WordPress Admin → WooCommerce → Settings → Size Matrix
```

## ⚡ Quick Access to Settings

### Via Code:
```php
// Get any setting
$value = smx_get_setting( 'min_total', 24 );

// Get all settings
$all = smx()->settings->get_all_settings();

// Get decoded tiers
$tiers = smx()->settings->get_tiers();
```

### Via URL:
```
/wp-admin/admin.php?page=wc-settings&tab=smx_size_matrix
```

## 📋 All 8 Settings

| # | Setting | Type | Default | Tab |
|---|---------|------|---------|-----|
| 1 | **min_total** | Integer | 24 | General |
| 2 | **size_addon_title** | String | "Size" | General |
| 3 | **extended_sizes** | Array | ["2X","3X","4X","5X","6X"] | General |
| 4 | **extended_surcharge** | Float | 5.00 | General |
| 5 | **pricing_mode** | Select | one_line_weighted | Pricing |
| 6 | **tiers_json** | JSON | 12 SKUs × 5 tiers | Pricing |
| 7 | **log_to_console** | Checkbox | No | Advanced |
| 8 | **disable_barn2_hook** | Checkbox | No | Advanced |

## 🎨 Settings Interface

```
┌─────────────────────────────────────────────────┐
│ WooCommerce → Settings → Size Matrix            │
├─────────────────────────────────────────────────┤
│ [General] [Pricing & Tiers] [Advanced]          │
├─────────────────────────────────────────────────┤
│                                                  │
│  General Settings                                │
│  ─────────────────────────────────────────       │
│                                                  │
│  Minimum Total:        [24]                      │
│  Size Addon Title:     [Size]                    │
│  Extended Sizes:       [2X                ]      │
│                        [3X                ]      │
│                        [4X                ]      │
│  Extended Surcharge:   [$5.00]                   │
│                                                  │
│  [Restore Defaults]  [Save Changes]              │
│                                                  │
└─────────────────────────────────────────────────┘
```

## 💰 Default Pricing Tiers

### Quantity Thresholds: 24 / 48 / 96 / 144 / 288

| SKU | Description | Tier 1 | Tier 2 | Tier 3 | Tier 4 | Tier 5 |
|-----|-------------|--------|--------|--------|--------|--------|
| **PC54** | Basic Tee | $7.50 | $6.50 | $5.75 | $5.25 | $4.75 |
| **PC61** | Premium Tee | $8.50 | $7.50 | $6.75 | $6.25 | $5.75 |
| **PC55** | Heavyweight | $9.00 | $8.00 | $7.25 | $6.75 | $6.25 |
| **PC330** | Tri-Blend | $10.50 | $9.50 | $8.75 | $8.25 | $7.75 |
| **PC450** | Moisture-Wick | $12.00 | $11.00 | $10.25 | $9.75 | $9.25 |
| **PC380** | Performance | $11.50 | $10.50 | $9.75 | $9.25 | $8.75 |
| **PC54LS** | Long Sleeve | $9.00 | $8.00 | $7.25 | $6.75 | $6.25 |
| **PC380LS** | Perf LS | $13.00 | $12.00 | $11.25 | $10.75 | $10.25 |
| **PC78H** | Heavy Hoodie | $16.00 | $15.00 | $14.25 | $13.75 | $13.25 |
| **PC78** | Fleece Hoodie | $14.50 | $13.50 | $12.75 | $12.25 | $11.75 |
| **PC54Y** | Youth Tee | $7.00 | $6.00 | $5.25 | $4.75 | $4.25 |
| **PC380Y** | Youth Perf | $10.50 | $9.50 | $8.75 | $8.25 | $7.75 |

## 🔑 Key Features

### ✅ Settings Storage
- Stored in: `wp_options` table
- Option key: `smx_options`
- Format: Serialized array

### ✅ Getter Methods
```php
SMX_Settings::get( $key, $default = null )
SMX_Settings::get_all_settings()
SMX_Settings::get_tiers()
```

### ✅ Validation
- Integer fields → `absint()`
- Float fields → `floatval()` + `round()`
- String fields → `sanitize_text_field()`
- Arrays → element-by-element sanitization
- JSON → full structure validation
- Checkboxes → "yes" or "no"

### ✅ JSON Validation
- Syntax check (valid JSON)
- Structure check (must be object)
- SKU check (must be arrays)
- Tier check (min/max/price required)
- Type check (all numeric)
- Error messages for each failure
- Keeps previous valid config on error

### ✅ Restore Defaults
- Button on General tab
- Confirmation dialog
- Security: Nonce + capability check
- Resets all 8 settings
- Success message

## 📖 Common Use Cases

### 1. Get Minimum Order Quantity
```php
$min = smx_get_setting( 'min_total', 24 );
```

### 2. Check if Size is Extended
```php
$extended_sizes = smx_get_setting( 'extended_sizes' );
$is_extended = in_array( '3X', $extended_sizes );
```

### 3. Get Surcharge Amount
```php
$surcharge = smx_get_setting( 'extended_surcharge', 5.00 );
```

### 4. Get Price for Quantity
```php
$tiers = smx()->settings->get_tiers();
foreach ( $tiers['PC54'] as $tier ) {
    if ( $qty >= $tier['min'] && $qty <= $tier['max'] ) {
        $price = $tier['price'];
    }
}
```

### 5. Calculate Total Price
```php
$base_price = 6.50; // from tier
$surcharge = 5.00;  // for 3X
$quantity = 50;
$total = ( $base_price + $surcharge ) * $quantity;
// Result: $575.00
```

## 🎯 Testing Your Setup

### Step 1: Verify Settings Page
```
✓ Navigate to WooCommerce → Settings
✓ Click "Size Matrix" tab
✓ Verify three sub-tabs appear
✓ Check all 8 fields are visible
```

### Step 2: Test Saving
```
✓ Change min_total to 48
✓ Click "Save Changes"
✓ Verify success message
✓ Reload page
✓ Verify value persists
```

### Step 3: Test Validation
```
✓ Enter invalid JSON in tiers_json
✓ Click "Save Changes"
✓ Verify error message appears
✓ Verify old config is kept
```

### Step 4: Test Restore Defaults
```
✓ Change some settings
✓ Click "Restore Defaults"
✓ Confirm dialog
✓ Verify all reset to defaults
```

### Step 5: Test Code Access
```php
// Add to functions.php temporarily
add_action( 'init', function() {
    if ( current_user_can( 'manage_options' ) ) {
        $min = smx_get_setting( 'min_total' );
        error_log( 'Min Total: ' . $min );
    }
});
```

## 📚 Documentation Files

### For Users:
- **README.md** - Plugin overview
- **QUICK-START.md** - This file

### For Developers:
- **SETTINGS.md** - Complete settings reference
- **examples/settings-usage.php** - 20 code examples
- **IMPLEMENTATION-SUMMARY.md** - Technical details

## 🚦 Next Steps

### For Development:
1. Review `examples/settings-usage.php` for integration patterns
2. Read `SETTINGS.md` for complete API reference
3. Check `IMPLEMENTATION-SUMMARY.md` for architecture

### For Testing:
1. Install in WordPress + WooCommerce environment
2. Activate plugin
3. Navigate to settings page
4. Configure as needed
5. Test frontend matrix display

### For Customization:
1. Modify default values in `set_defaults()` method
2. Add custom validation in `sanitize_settings()` method
3. Add new fields following existing pattern
4. Use hooks/filters for external modifications

## ⚠️ Important Notes

### Requirements:
- WordPress 5.8+
- WooCommerce 6.0+
- PHP 7.4+

### Storage:
- Option name: `smx_options`
- Autoload: Yes (by default)
- Data type: Serialized array

### Permissions:
- `manage_woocommerce` capability required
- No additional user roles created

### Performance:
- Single database query for all settings
- Cached by WordPress
- No heavy operations on frontend

## 🆘 Troubleshooting

### Settings Not Showing?
→ Ensure WooCommerce is active

### Can't Save Settings?
→ Check user has `manage_woocommerce` capability

### JSON Errors?
→ Validate JSON syntax online first
→ Check all tiers have min/max/price
→ Ensure all values are numeric

### Code Not Working?
→ Verify plugin is activated
→ Check for PHP errors in debug.log
→ Enable WP_DEBUG in wp-config.php

## 📞 Quick Reference

```php
// Option Key
'smx_options'

// Main Getter
smx_get_setting( 'key', 'default' )

// Class Method
smx()->settings->get( 'key', 'default' )

// Get Tiers
smx()->settings->get_tiers()

// Settings URL
admin_url( 'admin.php?page=wc-settings&tab=smx_size_matrix' )
```

---

## ✨ You're All Set!

Your Size Matrix plugin is ready to use. Navigate to the settings page and configure your pricing tiers!

**Settings Page:** WooCommerce → Settings → Size Matrix

---

*For detailed documentation, see SETTINGS.md*  
*For code examples, see examples/settings-usage.php*  
*For implementation details, see IMPLEMENTATION-SUMMARY.md*