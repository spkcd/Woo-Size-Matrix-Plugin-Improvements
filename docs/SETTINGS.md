# Size Matrix for WooCommerce - Settings Documentation

## Overview

The Size Matrix plugin provides a comprehensive settings interface accessible via **WooCommerce → Settings → Size Matrix**.

All settings are stored in the WordPress options table under the key `smx_options`.

## Accessing Settings

### Via Admin Interface
Navigate to: **WooCommerce → Settings → Size Matrix**

### Programmatically

```php
// Get a specific setting
$min_total = SMX_Settings::get( 'min_total', 24 );

// Or using the global helper function
$min_total = smx_get_setting( 'min_total', 24 );

// Get all settings
$all_settings = smx()->settings->get_all_settings();
```

## Settings Tabs

### 1. General Tab
Basic configuration options for the size matrix functionality.

### 2. Pricing & Tiers Tab
Advanced pricing configuration including tier structures.

### 3. Advanced Tab
Developer and integration options.

---

## Available Settings

### General Settings

#### `min_total` (integer)
- **Default:** `24`
- **Description:** Minimum quantity required for orders
- **Validation:** Must be at least 1
- **Usage:**
  ```php
  $min_total = smx_get_setting( 'min_total', 24 );
  ```

#### `size_addon_title` (string)
- **Default:** `"Size"`
- **Description:** Title displayed for size addon
- **Validation:** Sanitized text field, cannot be empty
- **Usage:**
  ```php
  $title = smx_get_setting( 'size_addon_title', 'Size' );
  ```

#### `extended_sizes` (array)
- **Default:** `["2X", "3X", "4X", "5X", "6X"]`
- **Description:** Array of extended size options
- **Format:** One size per line in admin interface
- **Validation:** Trimmed, sanitized, and converted to uppercase
- **Usage:**
  ```php
  $extended_sizes = smx_get_setting( 'extended_sizes', array() );
  foreach ( $extended_sizes as $size ) {
      echo esc_html( $size );
  }
  ```

#### `extended_surcharge` (float)
- **Default:** `5.00`
- **Description:** Additional charge for extended sizes
- **Validation:** Must be >= 0, rounded to 2 decimal places
- **Usage:**
  ```php
  $surcharge = smx_get_setting( 'extended_surcharge', 5.00 );
  $surcharge = floatval( $surcharge );
  ```

---

### Pricing Settings

#### `pricing_mode` (string)
- **Default:** `"one_line_weighted"`
- **Options:**
  - `one_line_weighted` - Calculate weighted average price
  - `split_lines` - Create separate line items for each tier
- **Description:** How pricing is calculated in cart
- **Validation:** Must be one of the allowed modes
- **Usage:**
  ```php
  $mode = smx_get_setting( 'pricing_mode', 'one_line_weighted' );
  if ( 'split_lines' === $mode ) {
      // Handle split line pricing
  }
  ```

#### `tiers_json` (string/JSON)
- **Default:** See default tier structure below
- **Description:** Price tiers for each SKU in JSON format
- **Format:**
  ```json
  {
    "SKU": [
      {"min": 24, "max": 47, "price": 7.50},
      {"min": 48, "max": 95, "price": 6.50}
    ]
  }
  ```
- **Validation:**
  - Must be valid JSON
  - Must be an object/array
  - Each SKU must have array of tiers
  - Each tier must have `min`, `max`, and `price` fields
  - All values must be numeric
- **Usage:**
  ```php
  $tiers = smx()->settings->get_tiers();
  
  if ( isset( $tiers['PC54'] ) ) {
      foreach ( $tiers['PC54'] as $tier ) {
          $min = $tier['min'];
          $max = $tier['max'];
          $price = $tier['price'];
      }
  }
  ```

**Default Tier Structure:**

| SKU | Thresholds | Tier 1 (24-47) | Tier 2 (48-95) | Tier 3 (96-143) | Tier 4 (144-287) | Tier 5 (288+) |
|-----|------------|----------------|----------------|-----------------|------------------|---------------|
| PC54 | 24/48/96/144/288 | $7.50 | $6.50 | $5.75 | $5.25 | $4.75 |
| PC61 | 24/48/96/144/288 | $8.50 | $7.50 | $6.75 | $6.25 | $5.75 |
| PC55 | 24/48/96/144/288 | $9.00 | $8.00 | $7.25 | $6.75 | $6.25 |
| PC330 | 24/48/96/144/288 | $10.50 | $9.50 | $8.75 | $8.25 | $7.75 |
| PC450 | 24/48/96/144/288 | $12.00 | $11.00 | $10.25 | $9.75 | $9.25 |
| PC380 | 24/48/96/144/288 | $11.50 | $10.50 | $9.75 | $9.25 | $8.75 |
| PC54LS | 24/48/96/144/288 | $9.00 | $8.00 | $7.25 | $6.75 | $6.25 |
| PC380LS | 24/48/96/144/288 | $13.00 | $12.00 | $11.25 | $10.75 | $10.25 |
| PC78H | 24/48/96/144/288 | $16.00 | $15.00 | $14.25 | $13.75 | $13.25 |
| PC78 | 24/48/96/144/288 | $14.50 | $13.50 | $12.75 | $12.25 | $11.75 |
| PC54Y | 24/48/96/144/288 | $7.00 | $6.00 | $5.25 | $4.75 | $4.25 |
| PC380Y | 24/48/96/144/288 | $10.50 | $9.50 | $8.75 | $8.25 | $7.75 |

---

### Advanced Settings

#### `log_to_console` (checkbox)
- **Default:** `"no"`
- **Options:** `"yes"` or `"no"`
- **Description:** Enable debug logging to browser console
- **Usage:**
  ```php
  if ( 'yes' === smx_get_setting( 'log_to_console', 'no' ) ) {
      // Add console logging
  }
  ```

#### `disable_barn2_hook` (checkbox)
- **Default:** `"no"`
- **Options:** `"yes"` or `"no"`
- **Description:** Disable Barn2 plugin integration hook
- **Usage:**
  ```php
  if ( 'yes' !== smx_get_setting( 'disable_barn2_hook', 'no' ) ) {
      // Enable Barn2 integration
  }
  ```

---

## Restore Defaults

A **"Restore Defaults"** button is available on the General settings tab. This will:

1. Reset all settings to their default values
2. Overwrite the entire `smx_options` option
3. Show a confirmation dialog before proceeding
4. Cannot be undone

### Programmatically Restore Defaults

```php
// Get default settings
$defaults = array(
    'min_total'           => 24,
    'size_addon_title'    => 'Size',
    'extended_sizes'      => array( '2X', '3X', '4X', '5X', '6X' ),
    'extended_surcharge'  => 5.00,
    'pricing_mode'        => 'one_line_weighted',
    'tiers_json'          => '...', // Full JSON string
    'log_to_console'      => 'no',
    'disable_barn2_hook'  => 'no',
);

update_option( 'smx_options', $defaults );
```

---

## Validation & Sanitization

All settings go through strict validation:

### Integer Fields
- Converted using `absint()`
- Minimum values enforced
- Invalid values revert to defaults

### Float/Decimal Fields
- Converted using `floatval()`
- Rounded to 2 decimal places
- Negative values converted to 0

### String Fields
- Sanitized using `sanitize_text_field()`
- Empty values revert to defaults

### Array Fields
- Each element sanitized individually
- Empty values removed
- Converted to uppercase (for sizes)

### JSON Fields
- Validated using `json_decode()`
- Structure validation performed
- Invalid JSON keeps previous valid value
- Error messages displayed in admin

---

## Error Handling

The settings page provides user-friendly error messages:

- **Invalid JSON:** Displays JSON error message and keeps previous valid config
- **Invalid Structure:** Specifies which SKU or field has issues
- **Out of Range:** Shows which value is out of acceptable range
- **Missing Required:** Indicates which required fields are empty

All errors are displayed using WooCommerce admin notices.

---

## Hooks & Filters

### Save Settings
```php
// Before settings are saved
do_action( 'smx_before_save_settings', $settings );

// After settings are saved
do_action( 'smx_after_save_settings', $settings );
```

### Modify Defaults
```php
add_filter( 'smx_default_settings', function( $defaults ) {
    $defaults['min_total'] = 48;
    return $defaults;
});
```

### Modify Tiers
```php
add_filter( 'smx_tier_data', function( $tiers ) {
    // Add or modify tiers
    $tiers['CUSTOM_SKU'] = array(
        array( 'min' => 24, 'max' => 47, 'price' => 10.00 ),
        array( 'min' => 48, 'max' => 999999, 'price' => 8.00 ),
    );
    return $tiers;
});
```

---

## Database Storage

Settings are stored as a serialized array in `wp_options`:

```sql
SELECT * FROM wp_options WHERE option_name = 'smx_options';
```

**Structure:**
```php
array(
    'min_total' => 24,
    'size_addon_title' => 'Size',
    'extended_sizes' => array( '2X', '3X', '4X', '5X', '6X' ),
    'extended_surcharge' => 5.00,
    'pricing_mode' => 'one_line_weighted',
    'tiers_json' => '{...}',
    'log_to_console' => 'no',
    'disable_barn2_hook' => 'no',
)
```

---

## Developer Examples

### Get Tier Price for Quantity

```php
function get_price_for_quantity( $sku, $quantity ) {
    $tiers = smx()->settings->get_tiers();
    
    if ( ! isset( $tiers[ $sku ] ) ) {
        return false;
    }
    
    foreach ( $tiers[ $sku ] as $tier ) {
        if ( $quantity >= $tier['min'] && $quantity <= $tier['max'] ) {
            return $tier['price'];
        }
    }
    
    return false;
}

$price = get_price_for_quantity( 'PC54', 50 ); // Returns 6.50
```

### Check if Size is Extended

```php
function is_extended_size( $size ) {
    $extended_sizes = smx_get_setting( 'extended_sizes', array() );
    return in_array( strtoupper( $size ), $extended_sizes, true );
}

if ( is_extended_size( '3X' ) ) {
    $surcharge = smx_get_setting( 'extended_surcharge', 5.00 );
    // Apply surcharge
}
```

### Apply Minimum Total Validation

```php
add_filter( 'woocommerce_add_to_cart_validation', function( $passed, $product_id, $quantity ) {
    $min_total = smx_get_setting( 'min_total', 24 );
    
    if ( $quantity < $min_total ) {
        wc_add_notice(
            sprintf(
                __( 'Minimum order quantity is %d items.', 'smatrix-ordering' ),
                $min_total
            ),
            'error'
        );
        return false;
    }
    
    return $passed;
}, 10, 3 );
```

---

## Support

For issues or questions regarding settings:
1. Check validation messages in WP Admin
2. Review error log for PHP errors
3. Ensure WooCommerce is active and up-to-date
4. Test with default settings first

---

## Changelog

### Version 1.0.0
- Initial settings implementation
- All 8 settings fields with validation
- JSON tier configuration
- Restore defaults functionality
- Three-tab settings interface