# Third-Party Compatibility - Quick Reference

Quick guide to configure Size Matrix with other WooCommerce plugins.

---

## 🎯 Quick Decision Guide

### Using YITH Product Add-Ons?

**If YITH adds size surcharges (+$5 for 2X, 3X):**
```
✅ Keep YITH surcharges enabled
✅ Set SMX Extended Surcharge to: 0.00
```

**If YITH doesn't add size surcharges:**
```
✅ Keep YITH options at $0.00
✅ Set SMX Extended Surcharge to: 5.00
```

**⚠️ Never enable both!** This causes double-charging.

---

### Using Barn2 Discount Manager?

**Choose ONE:**

**Option A - Use SMX Tier Pricing:**
```
✅ Enable: WooCommerce → Settings → Size Matrix → Advanced
   ☑ Disable Barn2 Hook
✅ Configure tiers_json for your SKUs
✅ Barn2 discounts will NOT apply
```

**Option B - Use Barn2 Discounts:**
```
✅ Disable: Uncheck "Disable Barn2 Hook"
✅ Set tiers_json to: {}
✅ Use Barn2 for all discount logic
```

**⚠️ Don't use both!** They conflict at different hook priorities.

---

### Using Fancy Product Designer?

**FPD adds design fees, not size surcharges:**
```
✅ Leave FPD configuration as-is
✅ Enable SMX Extended Surcharge: 5.00
✅ Design fees included in base automatically
```

**No conflicts!** FPD and SMX work together perfectly.

---

## 📊 Hook Priority Order

```
Priority 10:    SMX custom base logic
Priority 20:    YITH/FPD add fees to base
Priority 50:    SMX captures adjusted base (acw_calc_base)
Priority 999:   Barn2 applies discounts (if enabled)
Priority MAX:   SMX tier pricing (final authority)
```

**Key Insight:** We snapshot the price at priority 50 (after YITH/FPD), then apply our tier discounts at the end.

---

## 🧪 Quick Test

### Test for Double-Charging

1. Add 2X size item to cart
2. Open browser DevTools (F12) → Console
3. Enable: **Log to Console** setting
4. Check debug output:

```javascript
base: 9.00           ✅ CORRECT (YITH didn't add $5)
ext_surcharge: 5.00  ✅ CORRECT (SMX adds $5)
final: 14.00         ✅ CORRECT

-- OR --

base: 14.00          ✅ CORRECT (YITH added $5)
ext_surcharge: 0.00  ✅ CORRECT (SMX doesn't add)
final: 14.00         ✅ CORRECT

-- WRONG --

base: 14.00          ❌ YITH added $5
ext_surcharge: 5.00  ❌ SMX also adds $5
final: 19.00         ❌ DOUBLE CHARGED!
```

**Fix:** Set SMX Extended Surcharge to 0.00

---

## ⚙️ Settings Quick Reference

### General Tab
```
Min Total: 24
Size Addon Title: Size
Extended Sizes: 2X, 3X, 4X, 5X, 6X
Extended Surcharge: 5.00 (or 0.00 if YITH handles it)
```

### Pricing Tab
```
Pricing Mode: One Line (Weighted) or Split Lines
Tiers JSON: {"PC54": [{"min": 24, "max": 47, "price": 7.50}, ...]}
```

### Advanced Tab
```
☐ Log to Console (enable for debugging)
☐ Disable Barn2 Hook (enable if using SMX tiers)
```

---

## 🔍 Troubleshooting Commands

### Enable Debug Console
```
WooCommerce → Settings → Size Matrix → Advanced
☑ Log to Console
```

Then open cart/checkout → F12 → Console tab

**You'll see**:
1. **📊 Pricing Table** - All calculations at a glance
2. **⚡ Hook Priority Map** - Execution order of all callbacks
3. **🔍 Detailed Data** - Per-item debug info (collapsed)

### Check Hook Priority Map
Use the hook map to identify conflicts:

```javascript
⚡ HOOK PRIORITY MAP: woocommerce_before_calculate_totals
Priority 50:    SMX_Cart::capture_adjusted_base_price     ✅ Snapshot
Priority 999:   Barn2\Cart::register_discounts            ⚠️ Check if conflict
Priority 9223...: SMX_Cart::apply_tier_pricing            ✅ Final pricing
```

**Red Flags**:
- ❌ Pricing plugins between 50 and PHP_INT_MAX-10
- ❌ Multiple callbacks at same priority
- ❌ `apply_tier_pricing` NOT at highest priority

### Check What's Detected
Add to functions.php temporarily:
```php
add_action('wp_footer', function() {
    if (current_user_can('manage_woocommerce')) {
        $detected = smx()->compat->get_detected();
        echo '<pre style="background:#000;color:#0f0;padding:20px;">';
        print_r($detected);
        echo '</pre>';
    }
});
```

### Force Settings Refresh
```php
// Clear settings cache
delete_option('woocommerce_smx_settings');
// Then resave in admin
```

---

## 📚 Full Documentation

For complete details, see **[COMPATIBILITY.md](COMPATIBILITY.md)**

Topics covered:
- Hook architecture explained
- Step-by-step YITH configuration
- Step-by-step FPD configuration  
- Step-by-step Barn2 configuration
- Complete troubleshooting guide
- Debug console tutorial
- Testing checklist

---

## ✅ Common Configurations

### E-commerce Store with YITH Add-Ons
```yaml
YITH:
  - Color options: $0.00
  - Size 2X option: +$5.00
  - Size 3X option: +$5.00

SMX Settings:
  extended_surcharge: 0.00
  tiers_json: {configured}
  disable_barn2_hook: no
```

### Print Shop with FPD
```yaml
FPD:
  - Design fee: +$3.00
  - Upload fee: +$2.00

SMX Settings:
  extended_surcharge: 5.00
  tiers_json: {configured}
  disable_barn2_hook: no
```

### Wholesale Store with Barn2
```yaml
Barn2:
  - 10% off at $100 cart
  - 20% off at $500 cart

SMX Settings:
  extended_surcharge: 5.00
  tiers_json: {}
  disable_barn2_hook: no
```

### Wholesale Store with SMX Tiers
```yaml
Barn2:
  - Not used (or can coexist for other products)

SMX Settings:
  extended_surcharge: 5.00
  tiers_json: {full tier structure}
  disable_barn2_hook: yes
```

---

## 🚨 Most Common Issues

### Issue: 2X costs $19 instead of $14
**Cause:** Double surcharge  
**Fix:** Set extended_surcharge to 0.00

### Issue: Tier discounts not applying
**Cause:** Barn2 running after SMX  
**Fix:** Enable "Disable Barn2 Hook"

### Issue: Base price wrong
**Cause:** YITH/FPD not detected  
**Fix:** Verify plugins are active and options selected

---

For questions, check the full [COMPATIBILITY.md](COMPATIBILITY.md) documentation.