# Cart Single Line Implementation

## What Changed

The cart processing has been modified to create **ONE single cart line** with all sizes combined, instead of separate lines for each size.

---

## Before vs After

### Before (Multiple Lines):
```
Cart:
├─ Product Name (Size: S) × 25    $212.50
├─ Product Name (Size: M) × 30    $255.00
└─ Product Name (Size: L) × 20    $170.00
   Total: $637.50
```

### After (Single Line):
```
Cart:
└─ Product Name × 75              $637.50
   Sizes: S×25, M×30, L×20
```

---

## How It Works

### 1. Frontend (No Changes Required)
The JavaScript still works exactly the same:
- Collects size selections: `{"S": 25, "M": 30, "L": 20}`
- Sends as `smatrix_qty_json` in form POST
- Frontend validation still enforces minimum

### 2. Backend Processing (`class-smx-cart.php`)

**Modified Method**: `validate_size_matrix_json()`

**New Behavior**:
```php
// Build size mix array
$size_mix = ['S' => 25, 'M' => 30, 'L' => 20];

// Calculate quantities by type
$std_qty = 55;  // S + M + L
$ext_qty = 20;  // Any 2X-6X sizes

// Add to cart ONCE with total quantity
WC()->cart->add_to_cart(
    $product_id,
    75,  // Total quantity
    $variation_id,
    $variation,
    array(
        'acw_base_price'  => 8.50,
        'acw_product_sku' => 'PC54',
        'acw_size_mix'    => $size_mix,     // Complete breakdown
        'acw_std_qty'     => 55,
        'acw_ext_qty'     => 20,
        'acw_total_qty'   => 75,
    )
);
```

### 3. Cart Display (`customize_cart_item_name()`)

Already existed in the plugin! The method checks for `acw_size_mix` and displays:

```html
Product Name × 75
<small>Sizes: S×25, M×30, L×20</small>
```

### 4. Tiered Pricing (`apply_tier_pricing()`)

Already fully supports `acw_size_mix`! In **One Line Weighted** mode:

1. Gets tier discount based on **total quantity** (75)
2. Calculates weighted price:
   - Standard sizes (55): `tier_price × 55`
   - Extended sizes (20): `(tier_price + $5) × 20`
3. Divides total charge by total quantity (75)
4. Sets single unit price on cart line

**Example Calculation**:
```
Total qty: 75 pieces
Tier for 75: $8.50 → $7.50 (tier discount: $1.00)
Extended surcharge: $5.00

Calculation:
- Standard (55 pcs): $7.50 × 55 = $412.50
- Extended (20 pcs): ($7.50 + $5.00) × 20 = $250.00
- Total charge: $662.50
- Unit price: $662.50 ÷ 75 = $8.8333

Cart shows: Product × 75 @ $8.8333 = $662.50
```

---

## Success Message

**Before**:
```
Product Name (55 pieces across multiple sizes) has been added to your cart.
```

**After**:
```
Product Name (S×25, M×30 - 55 pieces total) has been added to your cart.
```

---

## Cart Item Data Structure

### What Gets Stored:

```php
$cart_item = array(
    'product_id'      => 123,
    'variation_id'    => 456,
    'quantity'        => 75,  // Total quantity
    
    // Size Matrix Data
    'acw_base_price'  => 8.50,
    'acw_product_sku' => 'PC54',
    'acw_size_mix'    => ['S' => 25, 'M' => 30, 'L' => 20],
    'acw_std_qty'     => 55,
    'acw_ext_qty'     => 20,
    'acw_total_qty'   => 75,
    
    // Product object
    'data'            => WC_Product instance
);
```

### What Gets Displayed:

**Cart Page**:
```
Product Name
Sizes: S×25, M×30, L×20
Qty: 75
Price: $662.50
```

**Mini Cart**:
```
Product Name
S×25, M×30, L×20
75 × $8.83 = $662.50
```

---

## Benefits

### ✅ Cleaner Cart Display
- One line instead of multiple
- Clear size breakdown
- Easier to understand total

### ✅ Correct Tiered Pricing
- Tier discount based on total quantity
- Extended sizes properly weighted
- Single unit price calculation

### ✅ Better User Experience
- Less cluttered cart page
- Faster checkout
- Clear quantity totals

### ✅ Simpler Order Management
- One line item in WooCommerce orders
- Size breakdown stored in order meta
- Easier inventory tracking

---

## Testing

### Quick Test:

1. Add product with multiple sizes:
   - S: 25
   - M: 30
   - L: 20
   
2. Click "Add to Cart"

3. Check cart - should see:
   ```
   Product Name × 75
   Sizes: S×25, M×30, L×20
   ```

4. Check price calculation:
   - Should use tier for 75 pieces
   - Extended sizes should add $5/piece
   - Unit price should be weighted average

### Console Logging:

Enable in WooCommerce → Settings → Size Matrix → Advanced

Check browser console for:
```javascript
[Size Matrix] Total updated {map: {S: 25, M: 30, L: 20}, total: 75}
```

Check PHP debug in cart calculation for:
```php
mode: "one_line_weighted"
size_mix: {S: 25, M: 30, L: 20}
std_qty: 75
ext_qty: 0
total_qty: 75
tier_discount: 1.00
final_unit_price: 7.50
```

---

## Troubleshooting

### Issue: Multiple Cart Lines Still Appearing

**Cause**: Cache or old cart data

**Fix**:
1. Clear WooCommerce cart
2. Clear browser cache
3. Test with fresh add to cart

### Issue: Price Calculation Wrong

**Cause**: Pricing mode setting

**Fix**:
1. Go to WooCommerce → Settings → Size Matrix → Pricing & Tiers
2. Set to "One Line (Weighted Average)"
3. Clear cart and re-add

### Issue: Size Breakdown Not Showing

**Cause**: Theme override of cart template

**Fix**:
1. Check if theme has `cart.php` template
2. Ensure it uses `woocommerce_get_item_data` hook
3. Or add custom CSS to style `.smx-size-breakdown`

---

## Files Modified

### `/includes/class-smx-cart.php`

**Method**: `validate_size_matrix_json()` (lines 605-742)

**Changes**:
- Builds `$size_mix` array instead of looping
- Calculates `$std_qty` and `$ext_qty` totals
- Calls `add_to_cart()` ONCE with total quantity
- Stores all data in `acw_size_mix` structure
- Updated success message to show size breakdown

### `/SIZE-MATRIX-INTEGRATION.md`

**Changes**:
- Updated all references from "separate lines" to "single line"
- Updated cart item data structure examples
- Updated testing checklist
- Updated flow diagrams

---

## No Changes Required

These components already supported single-line mode:

- ✅ `customize_cart_item_name()` - Already checks for `acw_size_mix`
- ✅ `add_cart_item_data()` - Already displays size breakdown
- ✅ `apply_tier_pricing()` - Already handles weighted calculation
- ✅ Frontend JavaScript - Still sends same JSON format
- ✅ Settings - All work the same way

---

## Compatibility

### Works With:
- ✅ Tiered pricing (all tiers)
- ✅ Extended size surcharges
- ✅ Variable products
- ✅ Simple products
- ✅ YITH Product Add-Ons
- ✅ Both pricing modes (though One Line Weighted recommended)
- ✅ Console logging
- ✅ Cart/Mini Cart/Checkout

### Plugin Requirements:
- WooCommerce 3.0+
- WordPress 5.0+
- YITH WooCommerce Product Add-Ons (for size selection UI)

---

## Summary

The cart now creates **ONE line** with all sizes combined as `acw_size_mix`. This provides cleaner cart display, accurate tiered pricing based on total quantity, and better user experience. All existing features (tiered pricing, extended surcharges, validation) work seamlessly with this structure.