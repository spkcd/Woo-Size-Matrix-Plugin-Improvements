# Pricing Calculation Fix

## Problem

The plugin was applying tier discounts to the **combined price** (product base + addons), which resulted in incorrect calculations. According to the proper pricing logic, tier discounts should only apply to the **original product base price**, and addon costs should be added separately.

## Solution

Modified the pricing calculation to:
1. Separate the original product base price from addon costs
2. Apply tier discount **only** to the original base price
3. Add addon costs back to the tier price
4. Calculate final price: `(tier_price + addon_costs + extended_surcharge) × quantity`

---

## Example 1: With Addons and Extended Sizes

**Product:** PC54  
**Original Base Price:** $12.90  
**Addons:**
- Embroidery method: +$8.00
- Print on front & back (2nd location): +$4.00
- 2 colors print: +$3.00
- **Total addon costs:** $15.00

**Size Selection:**
- S: 20 pieces (standard)
- M: 10 pieces (standard)
- 2X: 10 pieces (extended, +$5.00 surcharge)
- **Total quantity:** 40 pieces

**Tier Configuration:** 24-47 pieces @ $12.90 (or whatever tier price is configured)

### Calculation:

**Tier Price:** $12.90 (based on 40 pieces falling in 24-47 range)

**Standard Sizes (S + M = 30 pieces):**
```
(Tier Price + Addon Costs) × Quantity
($12.90 + $15.00) × 30 = $27.90 × 30 = $837.00
```

**Extended Sizes (2X = 10 pieces):**
```
(Tier Price + Addon Costs + Extended Surcharge) × Quantity
($12.90 + $15.00 + $5.00) × 10 = $32.90 × 10 = $329.00
```

**Total Product Price:** $837.00 + $329.00 = **$1,166.00** ✅

---

## Example 2: No Addons, Standard Sizes Only

**Product:** PC54  
**Original Base Price:** $12.90  
**Addons:**
- Print on front: $0.00 (free)
- 1 color print: $0.00 (free)
- **Total addon costs:** $0.00

**Size Selection:**
- S: 10 pieces (standard)
- M: 20 pieces (standard)
- **Total quantity:** 30 pieces

**Tier Configuration:** 24-47 pieces @ $12.90

### Calculation:

**Tier Price:** $12.90 (based on 30 pieces falling in 24-47 range)

**Standard Sizes (S + M = 30 pieces):**
```
(Tier Price + Addon Costs) × Quantity
($12.90 + $0.00) × 30 = $12.90 × 30 = $387.00
```

**Total Product Price:** **$387.00** ✅

---

## How It Works Now

### 1. **Capture Base Price**
When adding to cart, the plugin captures:
- `acw_base_price`: Original product price (before any addons)

### 2. **Capture Addon Costs**
At priority 50 (after YITH addons apply), the plugin captures:
- `acw_calc_base`: Product price after YITH addons
- `addon_costs = acw_calc_base - acw_base_price`

### 3. **Apply Tier Discount**
At PHP_INT_MAX - 10, the plugin:
- Looks up the tier price based on **total quantity** and **SKU**
- Applies discount **only** to `acw_base_price` → `tier_price`
- Calculates: `(tier_price + addon_costs + extended_surcharge)`

### 4. **Calculate Final Price**

**One Line Weighted Mode:**
```php
$std_charge = ( $tier_price + $addon_costs ) * $std_qty;
$ext_charge = ( $tier_price + $addon_costs + $extended_surcharge ) * $ext_qty;
$total_charge = $std_charge + $ext_charge;
$final_unit_price = round( $total_charge / $total_qty, 4 );
```

**Split Lines Mode:**
```php
$line_price = $tier_price + $addon_costs;
if ( $is_extended ) {
    $line_price += $extended_surcharge;
}
```

---

## Changes Made

### File: `includes/class-smx-cart.php`

#### Method: `apply_tier_pricing()`

**Before:**
```php
// Get base price (includes addons already)
$base = isset( $cart_item['acw_calc_base'] ) ? ... : ...;

// Apply tier discount to combined price
$tier_result = $this->get_tier_discount( $sku, $total_qty, $base );
$common_price = max( 0, $base - $discount );

// Calculate charges
$std_charge = $common_price * $std_qty;
$ext_charge = ( $common_price + $extended_surcharge ) * $ext_qty;
```

**After:**
```php
// Separate base price and addon costs
$original_base = floatval( $cart_item['acw_base_price'] ?? ... );
$price_with_addons = isset( $cart_item['acw_calc_base'] ) ? ... : $original_base;
$addon_costs = max( 0, $price_with_addons - $original_base );

// Apply tier discount ONLY to original base
$tier_result = $this->get_tier_discount( $sku, $total_qty, $original_base );
$tier_price = max( 0, $original_base - $discount );

// Calculate charges with separated components
$std_charge = ( $tier_price + $addon_costs ) * $std_qty;
$ext_charge = ( $tier_price + $addon_costs + $extended_surcharge ) * $ext_qty;
```

#### Debug Console Output

Updated to show:
- **Original Base:** Product base price before addons
- **Addon Costs:** Total cost of YITH addons
- **Tier Price:** Price after tier discount (applied to base only)
- **Ext Surcharge:** Extended size surcharge per item
- **Final Unit Price:** Weighted average unit price

---

## Testing

### Enable Console Logging
1. Go to **WooCommerce → Settings → Size Matrix → Advanced**
2. Enable **"Enable Console Logging"**
3. Save changes

### Test on Cart/Checkout
1. Add a product with size matrix and addons
2. Open browser console (F12)
3. View the pricing debug table:

```
🛒 SMX Cart Pricing Debug
📊 PRICING CALCULATIONS

# | SKU  | Mode     | Original Base | Addon Costs | Tier Price | Ext Surcharge | Final Unit Price
--|------|----------|---------------|-------------|------------|---------------|------------------
1 | PC54 | Weighted | $12.90        | $15.00      | $12.90     | $5.00         | $27.90
```

### Verify Calculations
Compare the console output with your expected totals to ensure accuracy.

---

## Benefits

✅ **Accurate Tier Discounts** - Only applied to base price, not addons  
✅ **Transparent Pricing** - Clear separation of base, addons, tiers, and surcharges  
✅ **Better Debugging** - Console shows all pricing components  
✅ **Flexible Configuration** - Works with any tier structure and addon costs  
✅ **Consistent Logic** - Same calculation for both pricing modes

---

## Configuration Notes

### Tier Prices
Make sure your tier configuration in **WooCommerce → Settings → Size Matrix → Pricing & Tiers** matches your desired pricing structure.

**Example PC54 Tiers:**
```json
{
  "PC54": [
    { "min": 24, "max": 47, "price": 12.90 },
    { "min": 48, "max": 95, "price": 11.50 },
    { "min": 96, "max": 143, "price": 10.75 }
  ]
}
```

### YITH Addons
The plugin automatically detects and separates YITH addon costs. Make sure your YITH Product Add-Ons are configured correctly:
- Embroidery methods
- Print locations (front/back)
- Color counts
- Any other custom options

The addon costs will be **added after** the tier discount is applied to the base price.

---

## Support

If pricing calculations are not matching expectations:
1. Enable console logging
2. Check the debug table for base price, addon costs, and tier price
3. Verify tier configuration matches your SKU
4. Ensure YITH addons are applying correctly before Size Matrix plugin runs