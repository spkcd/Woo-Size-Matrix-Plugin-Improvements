# Size Matrix Testing Guide

Complete test scenarios for Size Matrix for WooCommerce plugin functionality.

---

## 🎯 Prerequisites

Before testing, ensure:
- ✅ WooCommerce is installed and activated
- ✅ Size Matrix plugin is activated
- ✅ At least one variable product exists with Size attribute (S, M, L, XL, 2X, 3X)
- ✅ Product has a SKU (e.g., "PC54")
- ✅ Settings configured at: **WooCommerce → Settings → Size Matrix**

---

## 📋 Test Scenario 1: One Line Weighted Pricing Mode

### Setup
1. Navigate to: **WooCommerce → Settings → Size Matrix → Pricing & Tiers**
2. Set **Pricing Mode**: `One Line (Weighted)`
3. Ensure `tiers_json` includes your product SKU (see [Default Configuration](#-default-configuration))
4. Save changes

### Test Case 1.1: Basic Tier Pricing
**Given:** Product SKU "PC54" with default tiers  
**When:** Add to cart:
- Size S: 10 units
- Size M: 14 units
- **Total:** 24 units

**Expected Results:**
- ✅ **Cart shows:** 1 line item
- ✅ **Product name:** "Your Product - Size: S, M"
- ✅ **Quantity:** 24
- ✅ **Unit price:** $7.50 (Tier 1: 24-47 units)
- ✅ **Subtotal:** $180.00 (24 × $7.50)

---

### Test Case 1.2: Tier Upgrade (48-95 range)
**Given:** Product SKU "PC54" with default tiers  
**When:** Add to cart:
- Size S: 20 units
- Size M: 20 units
- Size L: 8 units
- **Total:** 48 units

**Expected Results:**
- ✅ **Cart shows:** 1 line item
- ✅ **Quantity:** 48
- ✅ **Unit price:** $6.50 (Tier 2: 48-95 units)
- ✅ **Subtotal:** $312.00 (48 × $6.50)

---

### Test Case 1.3: Extended Size Surcharge (Weighted)
**Given:** Product SKU "PC54" with default tiers  
**Settings:** `extended_surcharge = 5.00`

**When:** Add to cart:
- Size S: 10 units
- Size M: 30 units
- Size 2X: 8 units ← Extended size
- **Total:** 48 units

**Expected Results:**
- ✅ **Cart shows:** 1 line item
- ✅ **Quantity:** 48
- ✅ **Base price:** $6.50 (Tier 2: 48-95 units)
- ✅ **Weighted surcharge:** $(8/48) × $5.00 = $0.833 per unit
- ✅ **Weighted unit price:** $7.33 (rounded)
- ✅ **Subtotal:** $352.00
  - Regular sizes (40 units): 40 × $6.50 = $260.00
  - Extended sizes (8 units): 8 × ($6.50 + $5.00) = $92.00
  - **Total:** $352.00

**Debug Console Output:**
```
📊 SIZE MATRIX PRICING TABLE
┌──────┬──────┬──────────┬───────────┬─────┬────────┬──────────────────┬───────────────┬──────────────┬──────────────────┬────────────┐
│ Line │ SKU  │ Mode     │ Breakdown │ Qty │ Base   │ Tier Applied     │ Ext Surcharge │ Ext Qty      │ Weighted Price   │ Subtotal   │
├──────┼──────┼──────────┼───────────┼─────┼────────┼──────────────────┼───────────────┼──────────────┼──────────────────┼────────────┤
│ 1    │ PC54 │ Weighted │ S×10,M×30 │ 48  │ $6.50  │ 48-95 @ $6.50    │ $5.00         │ 8            │ $7.33            │ $352.00    │
│      │      │          │ 2X×8      │     │        │                  │               │              │                  │            │
└──────┴──────┴──────────┴───────────┴─────┴────────┴──────────────────┴───────────────┴──────────────┴──────────────────┴────────────┘
```

---

## 📋 Test Scenario 2: Split Lines Pricing Mode

### Setup
1. Navigate to: **WooCommerce → Settings → Size Matrix → Pricing & Tiers**
2. Set **Pricing Mode**: `Split Lines`
3. Save changes

### Test Case 2.1: Multiple Lines Per Size
**Given:** Product SKU "PC54" with default tiers  
**When:** Add to cart:
- Size S: 30 units
- Size M: 18 units
- **Total:** 48 units

**Expected Results:**
- ✅ **Cart shows:** 2 separate line items

**Line 1:**
- Product: "Your Product - Size: S"
- Quantity: 30
- Unit price: $7.50 (Tier 1: 24-47 units)
- Subtotal: $225.00

**Line 2:**
- Product: "Your Product - Size: M"
- Quantity: 18
- Unit price: $9.00 (no tier - below minimum 24)
- Subtotal: $162.00

**Cart Total:** $387.00

---

### Test Case 2.2: Extended Surcharge Per Line
**Given:** Product SKU "PC54" with default tiers  
**Settings:** `extended_surcharge = 5.00`

**When:** Add to cart:
- Size M: 24 units
- Size 2X: 24 units ← Extended size
- **Total:** 48 units

**Expected Results:**
- ✅ **Cart shows:** 2 separate line items

**Line 1 (Regular Size):**
- Product: "Your Product - Size: M"
- Quantity: 24
- Unit price: $7.50 (Tier 1: 24-47)
- Subtotal: $180.00

**Line 2 (Extended Size):**
- Product: "Your Product - Size: 2X"
- Quantity: 24
- Unit price: $12.50 ($7.50 + $5.00 surcharge)
- Subtotal: $300.00

**Cart Total:** $480.00

**Debug Console Output:**
```
📊 SIZE MATRIX PRICING TABLE
┌──────┬──────┬──────────┬───────────┬─────┬────────┬──────────────────┬───────────────┬──────────────┬──────────────────┬────────────┐
│ Line │ SKU  │ Mode     │ Breakdown │ Qty │ Base   │ Tier Applied     │ Ext Surcharge │ Ext Qty      │ Weighted Price   │ Subtotal   │
├──────┼──────┼──────────┼───────────┼─────┼────────┼──────────────────┼───────────────┼──────────────┼──────────────────┼────────────┤
│ 1    │ PC54 │ Split    │ M×24      │ 24  │ $7.50  │ 24-47 @ $7.50    │ $0.00         │ 0            │ $7.50            │ $180.00    │
├──────┼──────┼──────────┼───────────┼─────┼────────┼──────────────────┼───────────────┼──────────────┼──────────────────┼────────────┤
│ 2    │ PC54 │ Split    │ 2X×24     │ 24  │ $7.50  │ 24-47 @ $7.50    │ $5.00         │ 24           │ $12.50           │ $300.00    │
└──────┴──────┴──────────┴───────────┴─────┴────────┴──────────────────┴───────────────┴──────────────┴──────────────────┴────────────┘
```

---

## 📋 Test Scenario 3: Minimum Total Enforcement

### Setup
1. Navigate to: **WooCommerce → Settings → Size Matrix → General**
2. Set **Minimum Total:** `24`
3. Save changes

### Test Case 3.1: Below Minimum (Should Fail)
**Given:** `min_total = 24`  
**When:** Try to add to cart:
- Size M: 12 units
- **Total:** 12 units (below minimum)

**Expected Results:**
- ❌ **Error message displayed:** "Minimum order quantity is 24 units. You selected 12 units."
- ❌ **Not added to cart**
- ✅ **Matrix remains visible**
- ✅ **Previous quantities remain in inputs**

---

### Test Case 3.2: Exactly at Minimum (Should Succeed)
**Given:** `min_total = 24`  
**When:** Add to cart:
- Size M: 24 units
- **Total:** 24 units (exactly at minimum)

**Expected Results:**
- ✅ **Success message:** "Added to cart"
- ✅ **Cart contains 1 item with quantity 24**
- ✅ **Pricing applied correctly**

---

### Test Case 3.3: Above Minimum (Should Succeed)
**Given:** `min_total = 24`  
**When:** Add to cart:
- Size S: 15 units
- Size M: 20 units
- **Total:** 35 units (above minimum)

**Expected Results:**
- ✅ **Success message:** "Added to cart"
- ✅ **Cart contains item(s)**
- ✅ **Tier pricing correctly applied**

---

## 📋 Test Scenario 4: YITH Product Add-Ons Integration

### Setup
1. Install and activate: **YITH WooCommerce Product Add-Ons**
2. Navigate to: **WooCommerce → Settings → Size Matrix → General**
3. Configure `extended_surcharge` based on YITH configuration (see below)

### Test Case 4.1: YITH Handles Size Surcharges
**Given:**
- YITH Add-On "Size" with options:
  - S, M, L, XL: $0.00
  - 2X: +$5.00
  - 3X: +$5.00
- Size Matrix Settings: `extended_surcharge = 0.00` ← **Important!**

**When:** Add to cart:
- Size M: 24 units
- Size 2X: 24 units
- **Total:** 48 units

**Expected Results:**
- ✅ **YITH adds $5.00 to base price for 2X items**
- ✅ **Size Matrix does NOT add additional surcharge**
- ✅ **No double-charging occurs**

**Debug Console Check:**
```javascript
Line 1 (Size M):
  base: 7.50           ← From tier
  ext_surcharge: 0.00  ← SMX doesn't add
  yith_fee: 0.00       ← YITH doesn't add for M
  final: 7.50

Line 2 (Size 2X):
  base: 12.50          ← YITH added $5 to tier base
  ext_surcharge: 0.00  ← SMX doesn't add (setting = 0.00)
  final: 12.50         ← CORRECT (not $17.50!)
```

---

### Test Case 4.2: Size Matrix Handles Size Surcharges
**Given:**
- YITH Add-On "Size" with options:
  - All sizes: $0.00 ← **Important!**
- Size Matrix Settings: `extended_surcharge = 5.00`

**When:** Add to cart:
- Size M: 24 units
- Size 2X: 24 units
- **Total:** 48 units

**Expected Results:**
- ✅ **YITH does NOT add surcharge**
- ✅ **Size Matrix adds $5.00 for 2X items**
- ✅ **Correct pricing applied**

**Debug Console Check:**
```javascript
Line 1 (Size M):
  base: 7.50           ← From tier
  ext_surcharge: 0.00  ← Not an extended size
  final: 7.50

Line 2 (Size 2X):
  base: 7.50           ← From tier (YITH didn't modify)
  ext_surcharge: 5.00  ← SMX adds surcharge
  final: 12.50         ← CORRECT
```

---

### Test Case 4.3: Double-Charging Detection (Error State)
**Given:**
- YITH Add-On "Size" with 2X: +$5.00
- Size Matrix Settings: `extended_surcharge = 5.00` ← **Wrong configuration!**

**When:** Add to cart:
- Size 2X: 24 units

**Expected Results (Wrong):**
- ❌ **Base price:** $12.50 (YITH added $5)
- ❌ **SMX surcharge:** $5.00 (SMX also adds $5)
- ❌ **Final price:** $17.50 ← **DOUBLE CHARGED!**

**How to Fix:**
1. Enable debug console: **Advanced → Log to Console**
2. Check base price in console output
3. If base already includes surcharge → Set `extended_surcharge = 0.00`
4. Clear cart and re-test

---

## 📋 Test Scenario 5: Barn2 Discount Manager Toggle

### Setup
1. Install and activate: **Barn2 Discount Manager**
2. Configure Barn2 discount rules (e.g., 10% off cart total > $500)

### Test Case 5.1: Barn2 Disabled (SMX Tier Pricing Active)
**Given:**
- Navigate to: **WooCommerce → Settings → Size Matrix → Advanced**
- ☑️ **Enable:** "Disable Barn2 Hook"
- Save changes

**When:** Add to cart:
- SKU PC54: 96 units (triggers Tier 3 @ $5.75)
- Cart subtotal: $552.00

**Expected Results:**
- ✅ **SMX tier pricing applied:** $5.75/unit
- ✅ **Barn2 discount NOT applied** (hook disabled)
- ✅ **Cart total:** $552.00 (no additional discount)

**Debug Console Check:**
```javascript
⚡ HOOK PRIORITY MAP: woocommerce_before_calculate_totals
Priority 50:    SMX_Cart::capture_adjusted_base_price
Priority 999:   ❌ Barn2\Cart::register_discounts (SKIPPED)
Priority MAX:   SMX_Cart::apply_tier_pricing ✅ Final authority
```

---

### Test Case 5.2: Barn2 Enabled (SMX Tier Pricing Inactive)
**Given:**
- Navigate to: **WooCommerce → Settings → Size Matrix → Advanced**
- ☐ **Disable:** "Disable Barn2 Hook" (unchecked)
- Set `tiers_json = {}` (empty) to disable SMX tier pricing
- Save changes

**When:** Add to cart:
- SKU PC54: 96 units @ base price $9.00
- Cart subtotal: $864.00

**Expected Results:**
- ✅ **SMX tier pricing NOT applied** (tiers_json empty)
- ✅ **Barn2 discount applied:** 10% off = $86.40
- ✅ **Cart total:** $777.60

**Debug Console Check:**
```javascript
⚡ HOOK PRIORITY MAP: woocommerce_before_calculate_totals
Priority 50:    SMX_Cart::capture_adjusted_base_price
Priority 999:   ✅ Barn2\Cart::register_discounts (ACTIVE)
Priority MAX:   SMX_Cart::apply_tier_pricing (no tiers, skipped)
```

---

### Test Case 5.3: Conflict Detection (Both Active - Wrong)
**Given:**
- Barn2 Hook: ☐ Disabled (unchecked)
- SMX `tiers_json`: {configured with tiers} ← **Conflict!**

**When:** Add to cart:
- SKU PC54: 96 units

**Expected Results (Wrong):**
- ⚠️ **SMX applies tier pricing:** $5.75/unit
- ⚠️ **Barn2 tries to apply discount:** 10% off
- ⚠️ **Pricing conflict:** Unpredictable results

**How to Fix:**
Choose ONE pricing system:
- **Option A:** Enable "Disable Barn2 Hook" + Use `tiers_json`
- **Option B:** Disable "Disable Barn2 Hook" + Set `tiers_json = {}`

---

## 📋 Test Scenario 6: Console Logging Verification

### Setup
1. Navigate to: **WooCommerce → Settings → Size Matrix → Advanced**
2. ☑️ **Enable:** "Log to Console"
3. Save changes

### Test Case 6.1: Pricing Table Output
**When:**
1. Open browser DevTools (F12)
2. Navigate to **Console** tab
3. Add items to cart (any quantity/size combination)

**Expected Output:**
```javascript
📊 SIZE MATRIX PRICING TABLE
┌──────┬──────┬──────────┬───────────┬─────┬────────┬──────────────────┬───────────────┬──────────────┬──────────────────┬────────────┐
│ Line │ SKU  │ Mode     │ Breakdown │ Qty │ Base   │ Tier Applied     │ Ext Surcharge │ Ext Qty      │ Weighted Price   │ Subtotal   │
├──────┼──────┼──────────┼───────────┼─────┼────────┼──────────────────┼───────────────┼──────────────┼──────────────────┼────────────┤
│ 1    │ PC54 │ Weighted │ S×10,M×30 │ 48  │ $6.50  │ 48-95 @ $6.50    │ $5.00         │ 8            │ $7.33            │ $352.00    │
│      │      │          │ 2X×8      │     │        │                  │               │              │                  │            │
└──────┴──────┴──────────┴───────────┴─────┴────────┴──────────────────┴───────────────┴──────────────┴──────────────────┴────────────┘
```

**Verify:**
- ✅ Table displays immediately after adding to cart
- ✅ All columns populated correctly
- ✅ Pricing calculations match cart display
- ✅ Extended surcharges shown when applicable

---

### Test Case 6.2: Hook Priority Map
**When:**
1. Console logging enabled
2. Add items to cart

**Expected Output:**
```javascript
⚡ HOOK PRIORITY MAP: woocommerce_before_calculate_totals
Priority 10:    SMX_Cart::custom_base_price
Priority 20:    YITH_WCQV::add_fee (if active)
Priority 50:    SMX_Cart::capture_adjusted_base_price
Priority 999:   Barn2\Cart::register_discounts (if active)
Priority 9223372036854775797: SMX_Cart::apply_tier_pricing
```

**Verify:**
- ✅ SMX hooks at correct priorities
- ✅ Third-party plugins detected
- ✅ No unexpected hooks between priority 50 and MAX
- ✅ `apply_tier_pricing` always highest priority

---

### Test Case 6.3: Detailed Debug Data
**When:**
1. Console logging enabled
2. Add items to cart
3. Expand collapsed debug sections in console

**Expected Output:**
```javascript
🔍 Detailed Pricing Data (Cart Item #1)
{
  product_id: 123,
  variation_id: 456,
  sku: "PC54",
  quantity: 48,
  pricing_mode: "one_line_weighted",
  base_price: 6.50,
  extended_sizes_qty: 8,
  extended_surcharge: 5.00,
  weighted_surcharge: 0.833,
  final_unit_price: 7.33,
  subtotal: 352.00,
  tier_matched: {min: 48, max: 95, price: 6.50},
  size_breakdown: {S: 10, M: 30, "2X": 8}
}
```

**Verify:**
- ✅ All data fields populated
- ✅ Calculations match pricing table
- ✅ Tier matched correctly
- ✅ Size breakdown accurate

---

## 📋 Test Scenario 7: Variation Attributes Preserved

### Test Case 7.1: Attributes Stored Correctly
**Given:** Variable product with attributes:
- Size: S, M, L, XL, 2X, 3X
- Color: Red, Blue, Black

**When:** Add to cart:
- Size: M, Color: Red, Quantity: 24

**Expected Results:**
- ✅ **Cart displays:** "Product Name - Size: M, Color: Red"
- ✅ **Variation ID stored correctly**
- ✅ **Attributes preserved in cart meta**

**Verify in Database:**
```sql
SELECT meta_key, meta_value 
FROM wp_woocommerce_order_itemmeta 
WHERE order_item_id = [item_id];
```

**Should show:**
```
attribute_pa_size: m
attribute_pa_color: red
```

---

### Test Case 7.2: Attributes Visible in Orders
**Given:** Order created with variation attributes

**When:** View order in admin:
**WooCommerce → Orders → [Order #]**

**Expected Results:**
- ✅ **Line item shows:** "Product Name - Size: M, Color: Red"
- ✅ **All attributes visible**
- ✅ **Variation thumbnail displayed**
- ✅ **Correct SKU shown**

---

### Test Case 7.3: Attributes in Emails
**Given:** Order confirmation email sent

**When:** Check email content

**Expected Results:**
- ✅ **Product line includes:** "Size: M, Color: Red"
- ✅ **Formatted correctly**
- ✅ **All selected attributes present**

---

## 🧪 Quick Test Checklist

Use this for rapid testing of core functionality:

### Pricing Tests
- [ ] One-line weighted mode calculates correctly
- [ ] Split-lines mode creates separate cart items
- [ ] Tier pricing applies at correct thresholds
- [ ] Extended surcharge applies to 2X, 3X, etc.
- [ ] Weighted surcharge calculated correctly
- [ ] Base price captured from YITH/FPD if present

### Enforcement Tests
- [ ] Min total blocks orders below threshold
- [ ] Min total allows orders at/above threshold
- [ ] Error message displays correctly

### Compatibility Tests
- [ ] YITH surcharges don't double-charge
- [ ] Barn2 toggle works both ways
- [ ] Console logging shows correct data
- [ ] Hook priority map shows correct order

### Attribute Tests
- [ ] Variation attributes preserved in cart
- [ ] Attributes shown in orders
- [ ] Attributes shown in emails
- [ ] Variation thumbnails display

### Settings Tests
- [ ] All settings save correctly
- [ ] Restore defaults works
- [ ] JSON validation catches errors
- [ ] Changes reflect on frontend immediately

---

## ⚙️ Default Configuration

### Complete Default `tiers_json`

```json
{
  "PC54": [
    {"min": 24, "max": 47, "price": 7.50},
    {"min": 48, "max": 95, "price": 6.50},
    {"min": 96, "max": 143, "price": 5.75},
    {"min": 144, "max": 287, "price": 5.25},
    {"min": 288, "max": 999999, "price": 4.75}
  ],
  "PC61": [
    {"min": 24, "max": 47, "price": 8.50},
    {"min": 48, "max": 95, "price": 7.50},
    {"min": 96, "max": 143, "price": 6.75},
    {"min": 144, "max": 287, "price": 6.25},
    {"min": 288, "max": 999999, "price": 5.75}
  ],
  "PC55": [
    {"min": 24, "max": 47, "price": 9.00},
    {"min": 48, "max": 95, "price": 8.00},
    {"min": 96, "max": 143, "price": 7.25},
    {"min": 144, "max": 287, "price": 6.75},
    {"min": 288, "max": 999999, "price": 6.25}
  ],
  "PC330": [
    {"min": 24, "max": 47, "price": 10.50},
    {"min": 48, "max": 95, "price": 9.50},
    {"min": 96, "max": 143, "price": 8.75},
    {"min": 144, "max": 287, "price": 8.25},
    {"min": 288, "max": 999999, "price": 7.75}
  ],
  "PC450": [
    {"min": 24, "max": 47, "price": 12.00},
    {"min": 48, "max": 95, "price": 11.00},
    {"min": 96, "max": 143, "price": 10.25},
    {"min": 144, "max": 287, "price": 9.75},
    {"min": 288, "max": 999999, "price": 9.25}
  ],
  "PC380": [
    {"min": 24, "max": 47, "price": 11.50},
    {"min": 48, "max": 95, "price": 10.50},
    {"min": 96, "max": 143, "price": 9.75},
    {"min": 144, "max": 287, "price": 9.25},
    {"min": 288, "max": 999999, "price": 8.75}
  ],
  "PC54LS": [
    {"min": 24, "max": 47, "price": 9.00},
    {"min": 48, "max": 95, "price": 8.00},
    {"min": 96, "max": 143, "price": 7.25},
    {"min": 144, "max": 287, "price": 6.75},
    {"min": 288, "max": 999999, "price": 6.25}
  ],
  "PC380LS": [
    {"min": 24, "max": 47, "price": 13.00},
    {"min": 48, "max": 95, "price": 12.00},
    {"min": 96, "max": 143, "price": 11.25},
    {"min": 144, "max": 287, "price": 10.75},
    {"min": 288, "max": 999999, "price": 10.25}
  ],
  "PC78H": [
    {"min": 24, "max": 47, "price": 16.00},
    {"min": 48, "max": 95, "price": 15.00},
    {"min": 96, "max": 143, "price": 14.25},
    {"min": 144, "max": 287, "price": 13.75},
    {"min": 288, "max": 999999, "price": 13.25}
  ],
  "PC78": [
    {"min": 24, "max": 47, "price": 14.50},
    {"min": 48, "max": 95, "price": 13.50},
    {"min": 96, "max": 143, "price": 12.75},
    {"min": 144, "max": 287, "price": 12.25},
    {"min": 288, "max": 999999, "price": 11.75}
  ],
  "PC54Y": [
    {"min": 24, "max": 47, "price": 7.00},
    {"min": 48, "max": 95, "price": 6.00},
    {"min": 96, "max": 143, "price": 5.25},
    {"min": 144, "max": 287, "price": 4.75},
    {"min": 288, "max": 999999, "price": 4.25}
  ],
  "PC380Y": [
    {"min": 24, "max": 47, "price": 10.50},
    {"min": 48, "max": 95, "price": 9.50},
    {"min": 96, "max": 143, "price": 8.75},
    {"min": 144, "max": 287, "price": 8.25},
    {"min": 288, "max": 999999, "price": 7.75}
  ]
}
```

---

### SKU Reference Table

| SKU | Description | Tier 1 (24-47) | Tier 2 (48-95) | Tier 3 (96-143) | Tier 4 (144-287) | Tier 5 (288+) |
|-----|-------------|----------------|----------------|-----------------|------------------|---------------|
| **PC54** | Basic T-Shirt | $7.50 | $6.50 | $5.75 | $5.25 | $4.75 |
| **PC61** | Premium T-Shirt | $8.50 | $7.50 | $6.75 | $6.25 | $5.75 |
| **PC55** | Heavyweight T-Shirt | $9.00 | $8.00 | $7.25 | $6.75 | $6.25 |
| **PC330** | Tri-Blend T-Shirt | $10.50 | $9.50 | $8.75 | $8.25 | $7.75 |
| **PC450** | Moisture-Wicking | $12.00 | $11.00 | $10.25 | $9.75 | $9.25 |
| **PC380** | Performance T-Shirt | $11.50 | $10.50 | $9.75 | $9.25 | $8.75 |
| **PC54LS** | Long Sleeve | $9.00 | $8.00 | $7.25 | $6.75 | $6.25 |
| **PC380LS** | Performance LS | $13.00 | $12.00 | $11.25 | $10.75 | $10.25 |
| **PC78H** | Heavyweight Hoodie | $16.00 | $15.00 | $14.25 | $13.75 | $13.25 |
| **PC78** | Fleece Hoodie | $14.50 | $13.50 | $12.75 | $12.25 | $11.75 |
| **PC54Y** | Youth T-Shirt | $7.00 | $6.00 | $5.25 | $4.75 | $4.25 |
| **PC380Y** | Youth Performance | $10.50 | $9.50 | $8.75 | $8.25 | $7.75 |

---

### Default Settings Summary

```php
// General Tab
'min_total'          => 24,
'size_addon_title'   => 'Size',
'extended_sizes'     => ['2X', '3X', '4X', '5X', '6X'],
'extended_surcharge' => 5.00,

// Pricing Tab
'pricing_mode'       => 'one_line_weighted',
'tiers_json'         => [/* full structure above */],

// Advanced Tab
'log_to_console'     => false,
'disable_barn2_hook' => false,
```

---

## 🔍 Troubleshooting During Testing

### Issue: Prices Don't Match Expected Results
**Check:**
1. Product has correct SKU assigned
2. SKU exists in `tiers_json`
3. Quantity falls within a tier range
4. Extended surcharge setting correct
5. Console logging enabled to see calculations

---

### Issue: Console Logs Not Appearing
**Check:**
1. **Advanced → Log to Console** is enabled
2. Browser DevTools open (F12)
3. Console tab selected (not Elements or Network)
4. No JavaScript errors blocking execution
5. Cache cleared after enabling setting

---

### Issue: YITH Double-Charging
**Fix:**
1. Check YITH add-on prices for size options
2. If YITH adds surcharge → Set SMX `extended_surcharge = 0.00`
3. If YITH doesn't add surcharge → Set YITH prices to $0.00, SMX to $5.00
4. **Never enable both!**

---

### Issue: Barn2 Conflicts with Tiers
**Fix:**
Choose ONE pricing system:
- **Use SMX Tiers:** Enable "Disable Barn2 Hook" + Configure `tiers_json`
- **Use Barn2:** Disable "Disable Barn2 Hook" + Set `tiers_json = {}`

---

### Issue: Attributes Not Showing in Cart
**Check:**
1. Product type is "Variable"
2. Variations created for all attribute combinations
3. Variation IDs correctly passed in AJAX
4. WooCommerce variation settings correct
5. Theme compatibility with WooCommerce cart

---

## 📚 Related Documentation

- **[SETTINGS.md](SETTINGS.md)** - Complete settings reference
- **[COMPATIBILITY.md](COMPATIBILITY.md)** - Third-party integration guide
- **[DEBUG-CONSOLE-GUIDE.md](DEBUG-CONSOLE-GUIDE.md)** - Console logging details
- **[PRICING-IMPLEMENTATION.md](PRICING-IMPLEMENTATION.md)** - Pricing system details
- **[QUICK-START.md](QUICK-START.md)** - Getting started guide

---

## ✅ Test Sign-Off

### Tested By: ___________________
### Date: ___________________
### Environment:
- WordPress Version: ___________________
- WooCommerce Version: ___________________
- PHP Version: ___________________
- Theme: ___________________

### Test Results:
- [ ] All pricing modes work correctly
- [ ] Min total enforcement works
- [ ] YITH integration no double-charging
- [ ] Barn2 toggle functions properly
- [ ] Console logs display correctly
- [ ] Variation attributes preserved
- [ ] All test cases pass

### Notes:
```
_______________________________________________
_______________________________________________
_______________________________________________
```

---

**Ready for production deployment!** 🚀