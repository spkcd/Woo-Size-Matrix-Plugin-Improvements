# Third-Party Plugin Compatibility

This document explains how Size Matrix Ordering integrates with other WooCommerce plugins and how to avoid conflicts.

---

## 📋 Table of Contents

- [Hook Priority Architecture](#hook-priority-architecture)
- [YITH Product Add-Ons](#yith-product-add-ons)
- [Fancy Product Designer (FPD)](#fancy-product-designer-fpd)
- [Barn2 Discount Manager](#barn2-discount-manager)
- [Other Detected Plugins](#other-detected-plugins)
- [Troubleshooting](#troubleshooting)

---

## Hook Priority Architecture

Size Matrix Ordering uses a three-tier hook system on `woocommerce_before_calculate_totals`:

```
Priority 10:   update_cart_item_prices()
               - Custom base pricing logic (if any)
               
Priority 20:   YITH Product Add-Ons (typical)
               - Adds option surcharges to base price
               
Priority 20:   Fancy Product Designer (typical)
               - Adds design fees to base price
               
Priority 50:   capture_adjusted_base_price()
               - Snapshots the price after YITH/FPD
               - Stores as acw_calc_base
               
Priority 999:  Barn2 Discount Manager (if active)
               - Applies percentage/fixed discounts
               
Priority PHP_INT_MAX - 10:  apply_tier_pricing()
               - FINAL PRICING AUTHORITY
               - Applies tier discounts
               - Adds extended size surcharges
               - Calculates weighted averages
```

### Why This Works

1. **Priority 10**: Our custom base price logic runs first (currently empty)
2. **Priority 20**: YITH and FPD add their surcharges
3. **Priority 50**: We capture the adjusted base price (includes YITH/FPD)
4. **Priority 999**: Barn2 would apply discounts (if enabled)
5. **Priority PHP_INT_MAX - 10**: Our tier pricing runs last as final authority

---

## YITH Product Add-Ons

**Plugin**: YITH WooCommerce Product Add-Ons  
**Detected**: Automatically via form selectors  
**Hook Priority**: ~20 (typical)

### How It Works

YITH adds option-based surcharges to products (colors, add-ons, size upgrades). Our plugin:

1. **Reads YITH form data** at add-to-cart time
2. **Waits for YITH** to adjust prices at priority 20
3. **Captures adjusted price** at priority 50 as `acw_calc_base`
4. **Uses that base** for tier discount calculations

### ⚠️ Extended Size Surcharges - IMPORTANT

**Problem**: If YITH already charges +$5.00 for extended sizes (2X, 3X, etc.), and you also configure `extended_surcharge` in Size Matrix settings, **customers will be double-charged**.

**Example of Double-Charging**:
```
Base price:           $9.00
YITH adds (2X size):  +$5.00 → $14.00  ← captured at priority 50
SMX adds (extended):  +$5.00 → $19.00  ← WRONG! Double charge!
```

### ✅ Solution Options

Choose **ONE** of these approaches:

#### Option A: Use YITH for Extended Surcharges (Recommended)
1. Configure YITH size options with correct pricing:
   - S, M, L: $0.00 (no surcharge)
   - 2X, 3X, 4X: +$5.00
2. Set Size Matrix settings:
   ```
   Extended Size Surcharge: 0.00
   ```
3. Result: YITH handles all size pricing, SMX only applies tier discounts

#### Option B: Use Size Matrix for Extended Surcharges
1. Configure YITH size options with uniform pricing:
   - All sizes (S through 6X): $0.00
2. Set Size Matrix settings:
   ```
   Extended Sizes: 2X, 3X, 4X, 5X, 6X
   Extended Size Surcharge: 5.00
   ```
3. Result: SMX handles all size pricing and tier discounts

### Verification

Add a 2X size item to cart and check the debug console:

```javascript
🛒 SMX Cart Pricing Debug
  ▼ Item: abc123
    base: 9.00          ← Should NOT already include +$5 if using Option B
    ext_surcharge: 5.00 ← Only added by SMX
    final_unit_price: 14.00
```

If `base` is 14.00 and `ext_surcharge` is 5.00, you have double-charging enabled.

---

## Fancy Product Designer (FPD)

**Plugin**: Fancy Product Designer  
**Detected**: Via price adjustment patterns  
**Hook Priority**: ~20 (typical)

### How It Works

FPD adds design/customization fees to products. Our plugin:

1. **Waits for FPD** to add design fees at priority 20
2. **Captures adjusted price** at priority 50 as `acw_calc_base`
3. **Uses that base** for tier discount calculations

### Extended Surcharges

FPD typically adds **flat design fees**, not size-based surcharges. You should:

✅ Enable `extended_surcharge` in Size Matrix settings  
✅ FPD fees will be included in base, extended surcharges added on top

**Example**:
```
Base price:            $9.00
FPD adds (design):     +$3.00 → $12.00  ← captured at priority 50
SMX tier discount:     -$2.00 → $10.00
SMX extended (2X):     +$5.00 → $15.00  ← Correct!
```

---

## Barn2 Discount Manager

**Plugin**: Barn2 WooCommerce Discount Manager  
**Detected**: `\Barn2\Plugin\Discount_Manager\Cart` class  
**Hook Priority**: 999

### The Problem

Barn2 applies percentage or fixed discounts at priority 999. This conflicts with our tier pricing system because:

1. Our tier pricing at `PHP_INT_MAX - 10` runs AFTER Barn2
2. We calculate tier discounts based on `acw_calc_base` (captured at priority 50)
3. Barn2's discount at 999 modifies the price BETWEEN our capture and final calculation
4. This can cause incorrect tier discount calculations or double discounts

**Example of Conflict**:
```
Priority 50:  Base captured → $9.00
Priority 999: Barn2 applies 10% off → $8.10
Priority PHP_INT_MAX - 10: SMX tier uses $9.00 (old base) → Wrong calculation!
```

### ✅ Solution: Disable Barn2 Hook

Navigate to **WooCommerce → Settings → Size Matrix → Advanced**:

```
☑ Disable Barn2 Hook
```

This removes Barn2's `register_discounts` callback from priority 999, allowing SMX tier pricing to be the sole discount authority.

### Code Implementation

```php
// In SMX_Compat::handle_barn2_discount_manager()
if ( 'yes' === $disable_barn2 && class_exists( '\Barn2\Plugin\Discount_Manager\Cart' ) ) {
    $barn2_cart = \Barn2\Plugin\Discount_Manager\Cart::instance();
    
    if ( has_action( 'woocommerce_before_calculate_totals', 
                     array( $barn2_cart, 'register_discounts' ) ) ) {
        remove_action( 'woocommerce_before_calculate_totals', 
                       array( $barn2_cart, 'register_discounts' ), 999 );
    }
}
```

### Verification

When enabled and logging is on, check HTML source for:
```html
<!-- SMX: Barn2 Discount Manager hook removed (priority 999) -->
```

### Alternative: Use Barn2 Alone

If you prefer Barn2's discount system:

1. **Disable** Size Matrix tier pricing:
   - Set `tiers_json` to `{}`
2. **Keep** Barn2 Hook enabled (uncheck the setting)
3. **Keep** Extended surcharges if needed

---

## Other Detected Plugins

### WPML (WordPress Multilingual)
**Status**: ✅ Compatible  
**Feature**: Translates product IDs automatically  

### Polylang
**Status**: ✅ Compatible  
**Feature**: Translates product IDs automatically  

### WooCommerce Subscriptions
**Status**: ✅ Compatible  
**Feature**: Adds subscription product types  

### WooCommerce Product Bundles
**Status**: ⚠️ Not Recommended  
**Reason**: Size matrix works per product, not bundles  

### WooCommerce Composite Products
**Status**: ⚠️ Not Recommended  
**Reason**: Size matrix works per product, not composites  

### YITH Quick View
**Status**: ✅ Compatible  
**Feature**: Size matrix displays in quick view modal  

### Elementor
**Status**: ✅ Compatible  
**Feature**: Scripts load in Elementor preview  

### Divi Builder
**Status**: ✅ Compatible  
**Feature**: Script dependencies handled  

### Flatsome Theme
**Status**: ✅ Compatible  
**Feature**: Custom CSS for layout  

---

## Troubleshooting

### Issue: Prices Too High (Double Charging)

**Symptoms**: 2X size costs $19 instead of $14

**Cause**: YITH adds +$5, SMX also adds +$5

**Fix**: Choose Option A or B from [YITH Extended Surcharges](#yith-extended-size-surcharges---important)

---

### Issue: Tier Discounts Not Applying

**Symptoms**: Items show base price, no tier discount

**Possible Causes**:

1. **No SKU**: Products need SKUs to match tiers
   - **Fix**: Add SKU to product (e.g., "PC54")

2. **Quantity Below Minimum**: Order doesn't meet tier threshold
   - **Fix**: Check `tiers_json`, ensure min quantity is reachable

3. **Barn2 Overriding**: Barn2 running after tier pricing
   - **Fix**: Enable "Disable Barn2 Hook" setting

4. **Invalid JSON**: Tier configuration malformed
   - **Fix**: Validate JSON syntax in settings

---

### Issue: Wrong Base Price Used

**Symptoms**: Debug shows unexpected `acw_calc_base`

**Possible Causes**:

1. **YITH/FPD Not Running**: Plugins disabled or misconfigured
   - **Fix**: Verify YITH/FPD are active and working

2. **Hook Priority Conflict**: Another plugin at priority 50
   - **Fix**: Check other plugins' hook priorities

3. **No Add-Ons Selected**: Customer didn't select YITH options
   - **Fix**: This is expected, base = product price

---

### Issue: Barn2 Still Applying Discounts

**Symptoms**: Discount applies even with setting enabled

**Possible Causes**:

1. **Setting Not Saved**: Changes not persisted
   - **Fix**: Click "Save Changes" in settings

2. **Cache Issue**: Old settings cached
   - **Fix**: Clear WooCommerce cache, refresh page

3. **Barn2 Updated**: New version uses different callback
   - **Fix**: Check class name still `\Barn2\Plugin\Discount_Manager\Cart`

---

### Issue: Unknown Plugin Conflicts

**Symptoms**: Unexpected pricing, calculations seem wrong

**Diagnosis**: Use the **Hook Priority Map** to identify conflicts

**Steps**:
1. Enable **Log to Console** in settings
2. Open cart/checkout page
3. Open DevTools (F12) → Console tab
4. Look for: `⚡ HOOK PRIORITY MAP: woocommerce_before_calculate_totals`
5. Check execution order:
   - ✅ `SMX_Cart::capture_adjusted_base_price` at priority 50
   - ✅ `SMX_Cart::apply_tier_pricing` at highest priority (PHP_INT_MAX-10)
   - ⚠️ Any pricing plugins between 50 and PHP_INT_MAX-10 may conflict

**Example Conflict Detection**:
```javascript
Priority 50:    SMX_Cart::capture_adjusted_base_price     ← Snapshot
Priority 999:   SomePlugin::apply_discounts               ⚠️ CONFLICT!
Priority 9223...: SMX_Cart::apply_tier_pricing            ← Uses stale base
```

**Fix**: Contact plugin author or use `disable_barn2_hook` pattern to remove conflicting callback

---

## Debug Console Commands

Enable **Log to Console** setting to see detailed pricing:

### **📊 Consolidated Pricing Table**

Shows all cart items in one view:

```javascript
// In browser DevTools (F12), Console tab
🛒 SMX Cart Pricing Debug
  📊 PRICING CALCULATIONS
  ┌───┬──────┬──────────┬──────────┬─────┬───────┬──────────────┬───────────────┬──────────────┬──────────────────┬────────────┐
  │ # │ SKU  │ Mode     │ Size(s)  │ Qty │ Base  │ Tier         │ Tier Discount │ Ext Surcharge│ Final Unit Price │ Line Total │
  ├───┼──────┼──────────┼──────────┼─────┼───────┼──────────────┼───────────────┼──────────────┼──────────────────┼────────────┤
  │ 1 │ PC54 │ Weighted │ S×10,M×30│ 48  │ $9.00 │ 48-95 @$6.50 │ $2.50         │ $5.00        │ $7.3333          │ $352.00    │
  │   │      │          │ 2X×8     │     │       │              │               │              │                  │            │
  └───┴──────┴──────────┴──────────┴─────┴───────┴──────────────┴───────────────┴──────────────┴──────────────────┴────────────┘
```

### **⚡ Hook Priority Map**

Shows all callbacks and their execution order:

```javascript
  ⚡ HOOK PRIORITY MAP: woocommerce_before_calculate_totals
  ┌──────────┬──────────────────────────────────────────┬──────────────┐
  │ Priority │ Callback                                 │ Accepted Args│
  ├──────────┼──────────────────────────────────────────┼──────────────┤
  │ 10       │ SMX_Cart::update_cart_item_prices       │ 1            │
  │ 20       │ YITH_WAPO_Cart_Checkout::update_price   │ 1            │
  │ 50       │ SMX_Cart::capture_adjusted_base_price   │ 1            │
  │ 9223372  │ SMX_Cart::apply_tier_pricing            │ 1            │
  │ 036854   │                                          │              │
  │ 775797   │ (PHP_INT_MAX - 10)                      │              │
  └──────────┴──────────────────────────────────────────┴──────────────┘
```

**Use this to**:
- Verify hook execution order
- Identify conflicting plugins
- Debug priority issues
- Ensure SMX runs last

### **🔍 Detailed Item Data**

Expand for full debug data per item:

```javascript
  🔍 Detailed Item Data (click to expand)
    ▼ Item: abc123def456
    ┌───────────────────┬──────────┐
    │ acw_calc_base     │ 12.00    │ ← After YITH/FPD
    │ tier_discount     │ 2.50     │ ← From tier match
    │ common_price      │ 9.50     │ ← Base - discount
    │ ext_surcharge     │ 5.00     │ ← Extended size add
    │ final_unit_price  │ 11.00    │ ← Final price
    └───────────────────┴──────────┘
```

**Key Fields to Check**:

- `acw_calc_base`: Should include YITH/FPD fees
- `tier_discount`: Should be > 0 if tier matched
- `ext_surcharge`: Should match settings (or 0)
- `final_unit_price`: Final calculated price

---

## Testing Checklist

### ✅ YITH Compatibility
- [ ] Add item with YITH option (+$3.00)
- [ ] Check `acw_calc_base` = base + $3.00
- [ ] Add 2X size, check no double surcharge
- [ ] Verify tier discount applies to adjusted base

### ✅ FPD Compatibility
- [ ] Add item with design fee (+$5.00)
- [ ] Check `acw_calc_base` = base + $5.00
- [ ] Verify tier discount applies to adjusted base
- [ ] Extended surcharge still added on top

### ✅ Barn2 Compatibility
- [ ] Enable "Disable Barn2 Hook"
- [ ] Check HTML for removal comment
- [ ] Verify Barn2 discount NOT applied
- [ ] Verify SMX tier discount IS applied
- [ ] Try disabling setting, check Barn2 works

---

## Best Practices

### 1. Choose One Discount System
❌ Don't use Barn2 + SMX tiers together  
✅ Use SMX tiers OR Barn2, not both

### 2. Choose One Surcharge System
❌ Don't set +$5 in YITH AND SMX  
✅ Set surcharges in YITH OR SMX, not both

### 3. Use Debug Console
✅ Enable logging during setup  
✅ Verify `acw_calc_base` is correct  
✅ Check tier matching works  
✅ Disable logging in production

### 4. Test Edge Cases
✅ Test minimum tier boundary (exactly 24)  
✅ Test maximum tier boundary (exactly 47)  
✅ Test between tiers (48 should jump to tier 2)  
✅ Test with no YITH options selected  
✅ Test with all extended sizes

---

## Summary

**The Golden Rules**:

1. **Don't override YITH/FPD** - We rely on snapshot at priority 50
2. **Don't double-charge** - Use YITH surcharges OR ours, not both
3. **Don't mix discounts** - Use Barn2 OR our tiers, not both
4. **Do enable debug** - Console logging reveals all issues
5. **Do test thoroughly** - Verify pricing in all configurations

**Hook Priority Order**:
```
10 → 20 (YITH/FPD) → 50 (snapshot) → 999 (Barn2, optional) → PHP_INT_MAX-10 (final)
```

**When in Doubt**:
1. Enable "Log to Console"
2. Add to cart
3. Open DevTools (F12)
4. Check debug output
5. Verify `acw_calc_base` and `final_unit_price`

---

For implementation details, see [PRICING-IMPLEMENTATION.md](PRICING-IMPLEMENTATION.md).