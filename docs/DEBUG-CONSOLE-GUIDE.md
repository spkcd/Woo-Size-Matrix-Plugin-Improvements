# Debug Console Guide

Complete guide to using the enhanced debug console for troubleshooting pricing and plugin conflicts.

---

## 🎯 Quick Start

### Enable Debug Mode

1. Go to **WooCommerce → Settings → Size Matrix → Advanced**
2. Check **☑ Enable Console Logging**
3. Click **Save Changes**

### View Debug Output

1. Add items to cart (or open cart page)
2. Press **F12** to open DevTools
3. Click **Console** tab
4. Look for: `🛒 SMX Cart Pricing Debug`

---

## 📊 Console Output Sections

### 1. Consolidated Pricing Table

Shows all cart items in a single table for easy comparison:

```javascript
📊 PRICING CALCULATIONS
┌───┬──────┬──────────┬────────────┬─────┬───────┬──────────────────┬───────────────┬──────────────┬──────────────────┬────────────┐
│ # │ SKU  │ Mode     │ Size(s)    │ Qty │ Base  │ Tier             │ Tier Discount │ Ext Surcharge│ Final Unit Price │ Line Total │
├───┼──────┼──────────┼────────────┼─────┼───────┼──────────────────┼───────────────┼──────────────┼──────────────────┼────────────┤
│ 1 │ PC54 │ Weighted │ S×10,M×30, │ 48  │ $9.00 │ 48-95 @ $6.50    │ $2.50         │ $5.00        │ $7.3333          │ $352.00    │
│   │      │          │ 2X×8       │     │       │                  │               │              │                  │            │
└───┴──────┴──────────┴────────────┴─────┴───────┴──────────────────┴───────────────┴──────────────┴──────────────────┴────────────┘
```

**Columns Explained:**
- **#** - Row number
- **SKU** - Product SKU
- **Mode** - "Weighted" or "Split"
- **Size(s)** - Size breakdown (e.g., "S×10, M×30, 2X×8")
- **Qty** - Total quantity
- **Base** - Base price after YITH/FPD adjustments
- **Tier** - Matched tier (e.g., "48-95 @ $6.50") or "No tier"
- **Tier Discount** - Discount from tier pricing
- **Ext Surcharge** - Extended size surcharge applied
- **Final Unit Price** - Calculated unit price (4 decimals)
- **Line Total** - Total charge for this line

---

### 2. Hook Priority Map

Shows all callbacks registered to `woocommerce_before_calculate_totals`:

```javascript
⚡ HOOK PRIORITY MAP: woocommerce_before_calculate_totals
┌──────────┬──────────────────────────────────────────────┬──────────────┐
│ Priority │ Callback                                     │ Accepted Args│
├──────────┼──────────────────────────────────────────────┼──────────────┤
│ 10       │ SMX_Cart::update_cart_item_prices           │ 1            │
│ 20       │ YITH_WAPO_Cart_Checkout::update_price       │ 1            │
│ 50       │ SMX_Cart::capture_adjusted_base_price       │ 1            │
│ 9223372  │ SMX_Cart::apply_tier_pricing                │ 1            │
│ 036854   │                                              │              │
│ 775797   │ (PHP_INT_MAX - 10)                          │              │
└──────────┴──────────────────────────────────────────────┴──────────────┘
```

**What to Check:**
- ✅ `capture_adjusted_base_price` at priority 50
- ✅ `apply_tier_pricing` at highest priority
- ⚠️ Any pricing plugins between 50 and PHP_INT_MAX-10

---

### 3. Detailed Item Data (Collapsed)

Click to expand for full debug data per cart item:

```javascript
🔍 Detailed Item Data (click to expand)
  ▼ Item: abc123def456
    sku: "PC54"
    mode: "one_line_weighted"
    base: 9.00
    size_mix: {S: 10, M: 30, 2X: 8}
    std_qty: 40
    ext_qty: 8
    total_qty: 48
    tier_discount: 2.50
    matched_tier: {min: 48, max: 95, price: 6.50}
    common_price: 6.50
    ext_surcharge: 5.00
    std_charge: 260.00
    ext_charge: 92.00
    total_charge: 352.00
    final_unit_price: 7.3333
```

---

## 🔍 Troubleshooting Scenarios

### Scenario 1: Double Charging (Extended Sizes)

**Symptoms:**
```javascript
│ Ext Surcharge│ $5.00        │
│ Base         │ $14.00       │  ← Already includes +$5 from YITH
```

**Diagnosis:** YITH added $5, SMX also adding $5 = double charge

**Fix:** Set `extended_surcharge` to `0.00` in settings

---

### Scenario 2: Barn2 Conflict

**Symptoms in Hook Map:**
```javascript
│ 50       │ SMX_Cart::capture_adjusted_base_price       │  ← Snapshot
│ 999      │ Barn2\Cart::register_discounts              │  ⚠️ Runs AFTER snapshot
│ 9223...  │ SMX_Cart::apply_tier_pricing                │  ← Uses stale base
```

**Diagnosis:** Barn2 applies discounts after we capture base price at priority 50

**Fix:** Enable **Disable Barn2 Hook** in settings

**After Fix:**
```javascript
│ 50       │ SMX_Cart::capture_adjusted_base_price       │  ← Snapshot
│ 9223...  │ SMX_Cart::apply_tier_pricing                │  ← Final pricing
                                                             (No Barn2 between!)
```

---

### Scenario 3: Tier Not Matching

**Symptoms in Pricing Table:**
```javascript
│ Tier             │ No tier          │
│ Tier Discount    │ $0.00            │
```

**Check in Detailed Data:**
```javascript
sku: "PC54"
total_qty: 20
matched_tier: null
```

**Possible Causes:**
1. **Quantity below minimum** - Check `tiers_json` min threshold
2. **SKU not in tiers** - Verify SKU matches exactly (case-sensitive)
3. **Invalid tier JSON** - Validate JSON syntax

**Fix:** Check settings → `tiers_json` configuration

---

### Scenario 4: Unknown Plugin Conflict

**Symptoms:** Unexpected pricing, calculations wrong

**Steps:**
1. Check Hook Priority Map for unfamiliar callbacks
2. Look for callbacks between priority 50 and PHP_INT_MAX-10
3. Note callback name and priority

**Example Conflict:**
```javascript
│ 50       │ SMX_Cart::capture_adjusted_base_price       │
│ 1000     │ SomePlugin_Pricing::adjust_prices           │  ⚠️ Unknown plugin!
│ 9223...  │ SMX_Cart::apply_tier_pricing                │
```

**Fix:**
1. Identify the plugin (search for callback class name)
2. Check if plugin has priority/order settings
3. Contact plugin author if necessary
4. Consider adding removal logic like Barn2 pattern

---

## 📋 Debug Checklist

### Verify YITH Integration
- [ ] Console shows `acw_calc_base` includes YITH surcharges
- [ ] Base price higher than product price when add-ons selected
- [ ] `ext_surcharge` is 0.00 if YITH handles extended sizes
- [ ] Hook map shows YITH callback before priority 50

### Verify Tier Pricing
- [ ] Console shows `matched_tier` data when quantity meets threshold
- [ ] `tier_discount` reflects price difference
- [ ] `final_unit_price` is base minus discount plus extended surcharge
- [ ] SKU matches exactly (check capitalization)

### Verify Extended Surcharges
- [ ] Console shows correct `ext_qty` count
- [ ] `ext_charge` calculated correctly
- [ ] `ext_surcharge` setting matches expected value
- [ ] No double-charging with YITH size options

### Verify Hook Execution
- [ ] `capture_adjusted_base_price` at priority 50
- [ ] `apply_tier_pricing` at highest priority (PHP_INT_MAX-10)
- [ ] No pricing plugins between 50 and PHP_INT_MAX-10
- [ ] Barn2 removed if `disable_barn2_hook` enabled

---

## 🎓 Advanced Usage

### Compare One Line Weighted vs Split Lines

**One Line Weighted:**
```javascript
│ Mode     │ Weighted     │
│ Qty      │ 48           │  ← Total quantity used for tier
│ Tier     │ 48-95 @$6.50 │  ← Single tier lookup
```

**Split Lines:**
```javascript
│ Mode     │ Split        │
│ Qty      │ 10           │  ← Per-line quantity
│ Tier     │ No tier      │  ← Individual tier lookup (may not match)
```

### Verify Base Price Cascade

Check `base` value in detailed data:

```javascript
base: 12.00  → Using acw_calc_base (includes YITH/FPD) ✅ Preferred
base: 9.00   → Using acw_base_price (snapshot at add-to-cart) ⚠️ Acceptable
base: 9.00   → Using get_price() (no cart data) ⚠️ Fallback
```

### Monitor Multiple Cart Items

Compare pricing across different products/variations:

```javascript
│ 1 │ PC54 │ Weighted │ S×10,M×30  │ 48 │ $9.00  │ 48-95 @$6.50 │ ← Tier matched
│ 2 │ G500 │ Weighted │ L×12       │ 12 │ $8.00  │ No tier      │ ← Below minimum
│ 3 │ PC54 │ Split    │ 2X         │ 8  │ $9.00  │ No tier      │ ← Split line, low qty
```

---

## 🚨 Common Pitfalls

### Pitfall 1: Viewing Console Before Cart Load
❌ Console is empty  
✅ Refresh cart page after enabling logging

### Pitfall 2: Wrong Page
❌ Debug only outputs on cart/checkout pages  
✅ Navigate to cart or checkout to see output

### Pitfall 3: Cache Issues
❌ Old debug data shown  
✅ Hard refresh (Ctrl+Shift+R / Cmd+Shift+R)

### Pitfall 4: Console Errors
❌ JavaScript errors hide debug output  
✅ Fix console errors first, then check SMX output

### Pitfall 5: Forgetting to Save Settings
❌ Changes not reflected  
✅ Always click "Save Changes" after modifying settings

---

## 📚 Related Documentation

- **[PRICING-IMPLEMENTATION.md](PRICING-IMPLEMENTATION.md)** - Complete pricing architecture
- **[COMPATIBILITY.md](COMPATIBILITY.md)** - Full plugin compatibility guide
- **[COMPAT-SUMMARY.md](COMPAT-SUMMARY.md)** - Quick compatibility reference

---

## 💡 Pro Tips

1. **Keep Console Open** - Monitor pricing changes as you update cart
2. **Use Network Tab** - Check AJAX requests if pricing doesn't update
3. **Compare Cart Totals** - Verify console calculations match cart display
4. **Screenshot Issues** - Capture console output when reporting bugs
5. **Check Mobile** - Test responsive pricing with DevTools device emulation

---

**Need Help?** See [COMPATIBILITY.md](COMPATIBILITY.md) troubleshooting section for more assistance.