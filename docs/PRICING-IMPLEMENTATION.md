# Tier Pricing & Extended Surcharge Implementation

## Overview

Complete implementation of tier-based pricing with extended size surcharges for the Size Matrix Ordering plugin. Supports both `one_line_weighted` and `split_lines` pricing modes with comprehensive debug logging.

---

## 🎯 Key Features

✅ **Tier-based pricing per SKU**  
✅ **Extended size surcharges**  
✅ **Weighted average calculations**  
✅ **Two pricing modes**  
✅ **Debug console logging**  
✅ **YITH/FPD compatibility**  

---

## 🔧 Implementation Details

### **1. Tier Parsing (Constructor)**

```php
// In __construct()
$this->parse_tiers();
```

**Purpose:** Parse `tiers_json` setting once on initialization  
**Output:** `$this->tier_map` - SKU-based tier map with descending thresholds

**Tier Structure:**
```json
{
  "PC54": [
    {"min": 24, "max": 47, "price": 7.50},
    {"min": 48, "max": 95, "price": 6.50},
    {"min": 96, "max": 143, "price": 5.75}
  ]
}
```

**Parsed Map:**
```php
[
  'PC54' => [
    ['min' => 288, 'max' => 999999, 'price' => 4.75],  // Sorted descending
    ['min' => 144, 'max' => 287, 'price' => 5.25],
    ['min' => 96, 'max' => 143, 'price' => 5.75],
    ['min' => 48, 'max' => 95, 'price' => 6.50],
    ['min' => 24, 'max' => 47, 'price' => 7.50],
  ]
]
```

---

### **2. Tier Discount Lookup**

```php
private function get_tier_discount( $sku, $quantity, $base_price )
```

**Purpose:** Find matching tier and calculate discount  
**Algorithm:**
1. Look up SKU in tier map
2. Find tier where `quantity >= min && quantity <= max`
3. Calculate: `discount = base_price - tier_price`

**Returns:**
```php
[
  'discount'      => 2.50,              // Base - tier price
  'tier_price'    => 6.50,              // Price from tier
  'matched_tier'  => ['min' => 48, ...] // Full tier data
]
```

---

### **3. Main Pricing Hook (Priority PHP_INT_MAX - 10)**

```php
add_action( 'woocommerce_before_calculate_totals', 
           array( $this, 'apply_tier_pricing' ), 
           PHP_INT_MAX - 10 );
```

**Why PHP_INT_MAX - 10?**
- Runs after all other pricing hooks
- After YITH/FPD adjustments (priority 50)
- Final pricing authority

---

## 💰 One Line Weighted Mode

### **Calculation Formula**

```php
// 1. Get tier discount based on TOTAL quantity
$tier_result = get_tier_discount( $sku, $total_qty, $base );
$discount = $tier_result['discount'];
$common_price = max( 0, $base - $discount );

// 2. Calculate charges
$std_charge = $common_price * $std_qty;
$ext_charge = ( $common_price + $extended_surcharge ) * $ext_qty;
$total_charge = $std_charge + $ext_charge;

// 3. Final unit price
$final_unit_price = round( $total_charge / $total_qty, 4 );

// 4. Set price and ensure quantity
$product->set_price( $final_unit_price );
$cart_item['quantity'] = $total_qty;
```

### **Example Calculation**

**Scenario:**
- SKU: PC54
- Base price: $9.00 (after YITH add-ons)
- Total quantity: 48 pieces
- Standard sizes: 40 pieces (S, M, L)
- Extended sizes: 8 pieces (2X, 3X)
- Extended surcharge: $5.00

**Step-by-Step:**

1. **Tier Lookup:**
   ```
   Quantity: 48
   Tier: {min: 48, max: 95, price: 6.50}
   Discount: $9.00 - $6.50 = $2.50
   Common price: $9.00 - $2.50 = $6.50
   ```

2. **Charge Calculation:**
   ```
   Std charge: $6.50 × 40 = $260.00
   Ext charge: ($6.50 + $5.00) × 8 = $92.00
   Total charge: $260.00 + $92.00 = $352.00
   ```

3. **Final Unit Price:**
   ```
   Unit price: $352.00 ÷ 48 = $7.3333
   ```

4. **Cart Display:**
   ```
   ┌────────────────────────────────┐
   │ T-Shirt PC54 - Black           │
   │ Quantity: 48                   │
   │ Unit Price: $7.33              │
   │ Subtotal: $352.00              │
   └────────────────────────────────┘
   ```

---

## 📦 Split Lines Mode

### **Calculation Formula**

```php
// 1. Get tier discount based on THIS LINE's quantity
$line_qty = $cart_item['quantity'];
$tier_result = get_tier_discount( $sku, $line_qty, $base );
$discount = $tier_result['discount'];
$line_price = max( 0, $base - $discount );

// 2. Add extended surcharge if applicable
$specific_size = $cart_item['acw_specific_size'];
$is_extended = in_array( $specific_size, $extended_sizes, true );

if ( $is_extended ) {
    $line_price += $extended_surcharge;
}

// 3. Set price
$line_price = round( $line_price, 4 );
$product->set_price( $line_price );
```

### **Example Calculation**

**Scenario:**
- SKU: PC54
- Base price: $9.00
- Size M: 10 pieces (standard)
- Size 2X: 5 pieces (extended)
- Extended surcharge: $5.00

**Line 1: Size M (Standard)**
```
Quantity: 10
Tier: {min: 24, max: 47, price: 7.50}  ← No match (qty too low)
Discount: $0.00
Line price: $9.00
```

**Line 2: Size 2X (Extended)**
```
Quantity: 5
Tier: No match
Discount: $0.00
Base: $9.00
+ Extended surcharge: $5.00
Line price: $14.00
```

**Cart Display:**
```
┌────────────────────────────────┐
│ T-Shirt PC54 - Black, M        │
│ Quantity: 10                   │
│ Unit Price: $9.00              │
│ Subtotal: $90.00               │
├────────────────────────────────┤
│ T-Shirt PC54 - Black, 2X       │
│ Quantity: 5                    │
│ Unit Price: $14.00             │
│ Subtotal: $70.00               │
└────────────────────────────────┘
Total: $160.00
```

---

## 🔍 Debug Console Logging

### **Enabling Debug Mode**

In WooCommerce Settings → Size Matrix:
```
☑ Enable Console Logging
```

### **Console Output**

When enabled, comprehensive pricing data appears in browser console (F12 → Console tab).

#### **📊 Consolidated Pricing Table**

All cart items displayed in a single table for easy comparison:

```javascript
🛒 SMX Cart Pricing Debug
  📊 PRICING CALCULATIONS
  ┌───┬──────┬──────────┬────────────┬─────┬───────┬──────────────────┬───────────────┬──────────────┬──────────────────┬────────────┐
  │ # │ SKU  │ Mode     │ Size(s)    │ Qty │ Base  │ Tier             │ Tier Discount │ Ext Surcharge│ Final Unit Price │ Line Total │
  ├───┼──────┼──────────┼────────────┼─────┼───────┼──────────────────┼───────────────┼──────────────┼──────────────────┼────────────┤
  │ 1 │ PC54 │ Weighted │ S×10,M×30  │ 48  │ $9.00 │ 48-95 @ $6.50    │ $2.50         │ $5.00        │ $7.3333          │ $352.00    │
  │   │      │          │ 2X×8       │     │       │                  │               │              │                  │            │
  ├───┼──────┼──────────┼────────────┼─────┼───────┼──────────────────┼───────────────┼──────────────┼──────────────────┼────────────┤
  │ 2 │ G500 │ Split    │ L          │ 12  │ $8.00 │ No tier          │ $0.00         │ $0.00        │ $8.0000          │ $96.00     │
  └───┴──────┴──────────┴────────────┴─────┴───────┴──────────────────┴───────────────┴──────────────┴──────────────────┴────────────┘
```

**Columns Explained:**
- **#** - Row number
- **SKU** - Product SKU
- **Mode** - "Weighted" (one_line_weighted) or "Split" (split_lines)
- **Size(s)** - Size breakdown (e.g., "S×10, M×30, 2X×8")
- **Qty** - Total quantity for this line
- **Base** - Base price after YITH/FPD (from `acw_calc_base`)
- **Tier** - Matched tier threshold and price (e.g., "48-95 @ $6.50")
- **Tier Discount** - Discount applied from tier pricing
- **Ext Surcharge** - Extended size surcharge applied
- **Final Unit Price** - Calculated unit price (4 decimals)
- **Line Total** - Total charge for this line

---

#### **⚡ Hook Priority Map**

Shows all callbacks registered to `woocommerce_before_calculate_totals` to identify conflicts:

```javascript
  ⚡ HOOK PRIORITY MAP: woocommerce_before_calculate_totals
  ┌──────────┬──────────────────────────────────────────────┬──────────────┐
  │ Priority │ Callback                                     │ Accepted Args│
  ├──────────┼──────────────────────────────────────────────┼──────────────┤
  │ 10       │ SMX_Cart::update_cart_item_prices           │ 1            │
  ├──────────┼──────────────────────────────────────────────┼──────────────┤
  │ 20       │ YITH_WAPO_Cart_Checkout::update_price       │ 1            │
  ├──────────┼──────────────────────────────────────────────┼──────────────┤
  │ 20       │ Fancy_Product_Designer::calculate_price     │ 1            │
  ├──────────┼──────────────────────────────────────────────┼──────────────┤
  │ 50       │ SMX_Cart::capture_adjusted_base_price       │ 1            │
  ├──────────┼──────────────────────────────────────────────┼──────────────┤
  │ 999      │ Barn2\Plugin\Discount_Manager\Cart::        │ 1            │
  │          │ register_discounts                           │              │
  ├──────────┼──────────────────────────────────────────────┼──────────────┤
  │ 9223372  │ SMX_Cart::apply_tier_pricing                │ 1            │
  │ 036854   │                                              │              │
  │ 775797   │ (PHP_INT_MAX - 10)                          │              │
  └──────────┴──────────────────────────────────────────────┴──────────────┘
```

**What to Look For:**
- ✅ **SMX_Cart::capture_adjusted_base_price** at priority 50
- ✅ **SMX_Cart::apply_tier_pricing** at highest priority (PHP_INT_MAX - 10)
- ⚠️ **Discount plugins** between priority 50 and PHP_INT_MAX - 10 (potential conflicts)
- ⚠️ **Multiple pricing callbacks** at same priority (execution order undefined)

---

#### **🔍 Detailed Item Data**

Click to expand for full debug data per cart item (collapsed by default):

```javascript
  🔍 Detailed Item Data (click to expand)
    ▼ Item: abc123def456
      ┌─────────────────────────┬──────────┐
      │ sku                     │ PC54     │
      │ mode                    │ one_...  │
      │ base                    │ 9.00     │
      │ total_qty               │ 48       │
      │ std_qty                 │ 40       │
      │ ext_qty                 │ 8        │
      │ tier_discount           │ 2.50     │
      │ common_price            │ 6.50     │
      │ ext_surcharge           │ 5.00     │
      │ std_charge              │ 260.00   │
      │ ext_charge              │ 92.00    │
      │ total_charge            │ 352.00   │
      │ final_unit_price        │ 7.3333   │
      │ matched_tier            │ {…}      │
      │ size_mix                │ {…}      │
      └─────────────────────────┴──────────┘
```

---

### **Debug Data Structure**

**One Line Weighted:**
```php
[
  'sku'                => 'PC54',
  'mode'               => 'one_line_weighted',
  'base'               => 9.00,
  'size_mix'           => ['S' => 10, 'M' => 30, '2X' => 8],
  'std_qty'            => 40,
  'ext_qty'            => 8,
  'total_qty'          => 48,
  'tier_discount'      => 2.50,
  'matched_tier'       => ['min' => 48, 'max' => 95, 'price' => 6.50],
  'common_price'       => 6.50,
  'ext_surcharge'      => 5.00,
  'std_charge'         => 260.00,
  'ext_charge'         => 92.00,
  'total_charge'       => 352.00,
  'final_unit_price'   => 7.3333,
]
```

**Split Lines:**
```php
[
  'sku'                    => 'PC54',
  'mode'                   => 'split_lines',
  'base'                   => 9.00,
  'size_mix'               => ['2X' => 5],
  'line_qty'               => 5,
  'specific_size'          => '2X',
  'is_extended'            => true,
  'tier_discount'          => 0.00,
  'matched_tier'           => null,
  'line_price'             => 14.00,
  'ext_surcharge_applied'  => 5.00,
]
```

---

## 🔄 Hook Execution Timeline

```
Cart Page Load / AJAX Update
  ↓
woocommerce_before_calculate_totals
  ↓
┌─────────────────────────────────────────┐
│ Priority 10: update_cart_item_prices    │ ← Your custom pricing (if any)
├─────────────────────────────────────────┤
│ Priority 10-20: YITH/FPD Add-Ons        │ ← Add-on adjustments
├─────────────────────────────────────────┤
│ Priority 50: capture_adjusted_base      │ ← Capture acw_calc_base
├─────────────────────────────────────────┤
│ Priority PHP_INT_MAX-10: apply_tiers    │ ← FINAL PRICING ✨
│   ├─ Parse tier map                     │
│   ├─ Calculate discounts                │
│   ├─ Apply extended surcharges          │
│   ├─ Set final prices                   │
│   └─ Log debug data                     │
└─────────────────────────────────────────┘
  ↓
wp_footer
  ↓
Priority 999: output_debug_console        │ ← Console.log output
```

---

## 📊 Data Dependencies

### **Required Cart Item Data**

| Key | Source | Purpose |
|-----|--------|---------|
| `acw_size_mix` | `add_size_matrix_cart_data()` | Size breakdown |
| `acw_std_qty` | `add_size_matrix_cart_data()` | Standard sizes total |
| `acw_ext_qty` | `add_size_matrix_cart_data()` | Extended sizes total |
| `acw_total_qty` | `add_size_matrix_cart_data()` | Total quantity |
| `acw_base_price` | `add_size_matrix_cart_data()` | Original product price |
| `acw_calc_base` | `capture_adjusted_base_price()` | Price after YITH/FPD |
| `acw_specific_size` | `handle_split_lines_mode()` | Size for split line |

### **Base Price Selection Logic**

```php
$base = isset( $cart_item['acw_calc_base'] ) 
    ? $cart_item['acw_calc_base']      // Priority 1: After add-ons
    : $cart_item['acw_base_price']     // Priority 2: At add-to-cart
    ?? $product->get_price();          // Priority 3: Current price
```

**Why this order?**
1. **acw_calc_base** - Most accurate (includes YITH/FPD)
2. **acw_base_price** - Snapshot from add-to-cart
3. **get_price()** - Last resort fallback

---

## 🎓 Key Design Decisions

### **1. PHP_INT_MAX - 10 Priority**

```php
add_action( 'woocommerce_before_calculate_totals', 
           [...], 
           PHP_INT_MAX - 10 );
```

**Why?**
- Ensures this runs absolutely last
- After all third-party plugins
- Leaves room for emergency overrides (PHP_INT_MAX - 9 to PHP_INT_MAX)

### **2. Tier Map Pre-parsing**

```php
// Constructor
$this->parse_tiers();
```

**Benefits:**
- Parse JSON once, not on every cart calculation
- Sorted descending for O(n) tier lookup
- Cached in object property

### **3. Session-based Debug Storage**

```php
WC()->session->set( 'smx_debug_log', $this->debug_log );
```

**Why session?**
- Persists across AJAX requests
- Available in wp_footer
- Automatically cleared on new calculation

### **4. Four Decimal Precision**

```php
round( $total_charge / $total_qty, 4 )
```

**Why 4 decimals?**
- WooCommerce internal standard
- Prevents rounding errors in calculations
- Display rounds to 2 for user

---

## 🧪 Testing Scenarios

### **One Line Weighted - Tier Progression**

```
Test 1: Below minimum (24 pieces)
├─ Expected: No tier match, use base price
└─ Debug: tier_discount = 0

Test 2: Tier 1 (24-47 pieces)
├─ Expected: First tier applied
└─ Debug: matched_tier.min = 24

Test 3: Tier 2 (48-95 pieces)
├─ Expected: Second tier applied
└─ Debug: matched_tier.min = 48

Test 4: Boundary (exactly 48)
├─ Expected: Second tier (48-95)
└─ Debug: matched_tier.max = 95
```

### **Extended Surcharge Application**

```
Test 5: All standard sizes
├─ Size mix: S(10), M(10), L(10)
├─ Expected: std_charge only
└─ Debug: ext_charge = 0

Test 6: Mix of standard and extended
├─ Size mix: M(20), 2X(10)
├─ Expected: Surcharge on 10 pieces
└─ Debug: ext_qty = 10, ext_charge = (common + 5) × 10

Test 7: All extended sizes
├─ Size mix: 2X(15), 3X(15)
├─ Expected: Surcharge on all 30 pieces
└─ Debug: std_qty = 0, ext_qty = 30
```

### **Split Lines - Per-Line Pricing**

```
Test 8: Multiple standard sizes
├─ S × 5, M × 10, L × 15
├─ Expected: Each gets own tier (or no tier)
└─ Debug: Each line has unique line_qty

Test 9: Extended size line
├─ 2X × 8
├─ Expected: Base + extended surcharge
└─ Debug: is_extended = true, ext_surcharge_applied = 5

Test 10: Large single-size order
├─ M × 100
├─ Expected: High tier discount
└─ Debug: matched_tier.min = 96
```

### **YITH/FPD Compatibility**

```
Test 11: With YITH add-ons
├─ Base: $9.00
├─ YITH adds: $3.00
├─ Expected: Tier discount from $12.00 base
└─ Debug: base = 12.00 (from acw_calc_base)

Test 12: Without add-ons
├─ Expected: Tier discount from product price
└─ Debug: base = acw_base_price
```

---

## 🐛 Debugging Tips

### **1. Enable Console Logging**

WooCommerce → Settings → Size Matrix → ☑ Enable Console Logging

### **2. Check Browser Console**

Open DevTools (F12) → Console tab → Look for:
```
🛒 SMX Cart Pricing Debug
```

### **3. Verify Tier Matching**

```javascript
// In console output
matched_tier: {min: 48, max: 95, price: 6.50}
// ✓ Good - tier found

matched_tier: null
// ⚠ No tier matched (check SKU or quantity)
```

### **4. Common Issues**

**Issue:** Tier not matching
```
Checklist:
□ Product has SKU?
□ SKU in tiers_json?
□ Quantity in tier range?
□ tiers_json valid JSON?
```

**Issue:** Extended surcharge not applied
```
Checklist:
□ Size in extended_sizes setting?
□ Case-sensitive match?
□ Split lines mode: acw_specific_size set?
```

**Issue:** Wrong base price
```
Check debug log:
- base = 9.00 → Using acw_calc_base ✓
- base = 15.00 → Using acw_base_price
- base = 0.00 → Missing both, using get_price()
```

**Issue:** Conflicting plugins
```
Check Hook Priority Map in console:
1. Look for callbacks between priority 50 and PHP_INT_MAX-10
2. Check if discount plugins run at priority 999+
3. Verify SMX_Cart::apply_tier_pricing is highest priority
4. Enable "Disable Barn2 Hook" if Barn2 is detected
```

### **5. Using Hook Priority Map**

The hook map shows **execution order** for `woocommerce_before_calculate_totals`:

**Healthy Configuration:**
```javascript
Priority 10:        SMX_Cart::update_cart_item_prices          ← Custom pricing
Priority 20:        YITH_WAPO_Cart::update_price              ← Add-ons
Priority 50:        SMX_Cart::capture_adjusted_base_price     ← Snapshot
Priority 9223...    SMX_Cart::apply_tier_pricing              ← Final pricing
```

**Problematic Configuration:**
```javascript
Priority 50:        SMX_Cart::capture_adjusted_base_price     ← Snapshot
Priority 999:       Barn2\Cart::register_discounts            ⚠️ CONFLICT!
Priority 9223...    SMX_Cart::apply_tier_pricing              ← Uses stale base
```

**How to Fix:**
- Enable **Advanced → Disable Barn2 Hook**
- Or configure Barn2 to run before priority 50
- Or use Barn2 instead of SMX tier pricing (disable tiers_json)

**Red Flags in Hook Map:**
- ⚠️ Multiple callbacks at **same priority** (undefined order)
- ⚠️ Discount/pricing plugins **after priority 50** but **before PHP_INT_MAX-10**
- ⚠️ Custom pricing callbacks at **priority > 1000** (will override SMX)

---

## 📈 Performance Considerations

### **Optimization Techniques**

1. **One-time Tier Parsing**
   ```php
   // Constructor: parse once
   $this->parse_tiers();
   
   // Not per-item: ✗
   // foreach ($items) { parse_tiers(); }
   ```

2. **Descending Sort**
   ```php
   // Tier map sorted highest-first
   // Enables early exit in lookup
   usort( $tier_array, function( $a, $b ) {
       return ( $b['min'] ?? 0 ) <=> ( $a['min'] ?? 0 );
   });
   ```

3. **Conditional Debug Logging**
   ```php
   if ( $log_to_console ) {
       $this->debug_log[ $key ] = $entry;
   }
   // Only collects data when needed
   ```

4. **Single Session Write**
   ```php
   // After all items calculated
   WC()->session->set( 'smx_debug_log', $this->debug_log );
   // Not per-item
   ```

### **Complexity Analysis**

- **Tier Parsing:** O(n log n) - Once per page load
- **Tier Lookup:** O(t) where t = tiers per SKU (typically ≤ 5)
- **Per-Item Calculation:** O(1) constant time
- **Total:** O(items × tiers) ≈ O(n) linear

---

## 🚀 Summary

### **What Was Implemented**

✅ **Three new properties**
- `$tier_map` - Parsed tier structure
- `$debug_log` - Debug data collection

✅ **Four new methods**
- `parse_tiers()` - JSON to structured map
- `get_tier_discount()` - Tier lookup and discount calculation
- `apply_tier_pricing()` - Main pricing engine
- `output_debug_console()` - Browser console debugging

✅ **Two new hooks**
- Priority PHP_INT_MAX - 10: Final pricing
- wp_footer priority 999: Debug output

### **Pricing Modes**

**One Line Weighted:**
- Tier discount on total quantity
- Weighted average unit price
- Single cart line with blended price

**Split Lines:**
- Tier discount per line quantity
- Extended surcharge per line
- Multiple cart lines (one per size)

### **Debug Features**

- Console.table() output
- Grouped by cart item
- Complete calculation breakdown
- Session persistence

---

## 📝 Next Steps

**Potential Enhancements:**

1. **Tier caching** - Transient API for tier map
2. **Visual tier display** - Show customer which tier they're in
3. **Quantity nudging** - "Add 2 more for next tier discount"
4. **Admin tier manager** - UI for tier configuration
5. **SKU wildcards** - Pattern matching for tier application
6. **Per-color tiers** - Variant-level pricing
7. **Dynamic surcharges** - Percentage-based extended fees

**Ready For:**
- Production deployment
- Real-world testing
- Order processing (cart data persists to order meta)
- Receipt generation (prices finalized)

---

## 🎯 Status: COMPLETE

All tier pricing and extended surcharge functionality has been fully implemented with comprehensive debugging support.