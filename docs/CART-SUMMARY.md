# Cart Implementation Quick Reference

## ✅ Implementation Complete

All cart validation and data handling features have been implemented in `includes/class-smx-cart.php`.

---

## Three Main Hooks

### 1. `woocommerce_add_to_cart_validation`
**Method:** `validate_add_to_cart()`

**What It Does:**
- ✅ Reads `smatrix_qty_json` from POST
- ✅ Decodes JSON to size => quantity map
- ✅ Calculates total quantity
- ✅ Validates against minimum total setting
- ✅ Shows error if below minimum
- ✅ Blocks cart add if validation fails
- ✅ Validates stock availability
- ✅ Preserves variation attributes (automatic)

**Pricing Mode Handling:**
- `one_line_weighted`: Forces `$_POST['quantity'] = total`
- `split_lines`: Allows normal flow (splitting happens in next hook)

**Example Flow:**
```
Input: {"S":5, "M":10, "L":9}
Total: 24
Minimum: 24
Result: ✓ Validation passes
```

---

### 2. `woocommerce_add_cart_item_data`
**Method:** `add_size_matrix_cart_data()`

**What It Does:**
- ✅ Attaches size matrix data to cart item
- ✅ Calculates standard vs extended quantities
- ✅ Takes product price snapshot
- ✅ Creates unique token for cart line

**Data Attached:**

| Key | Example | Purpose |
|-----|---------|---------|
| `acw_size_mix` | `['S'=>5,'M'=>10,'L'=>9]` | Complete size breakdown |
| `acw_std_qty` | `20` | Standard sizes total |
| `acw_ext_qty` | `4` | Extended sizes total |
| `acw_total_qty` | `24` | All sizes total |
| `acw_base_price` | `15.99` | Price at add time |
| `acw_size_mix_token` | `a3f2b8c...` | Unique identifier |

**Why Token?**
Prevents WooCommerce from merging different size combinations:
```
Cart Line 1: {"S":5, "M":10} → token: abc123
Cart Line 2: {"L":9, "XL":5} → token: def456
Result: Two separate lines ✓
```

---

### 3. `woocommerce_add_to_cart` (Split Lines Only)
**Method:** `handle_split_lines_mode()`

**What It Does (split_lines mode only):**
1. ✅ Checks if pricing mode is `split_lines`
2. ✅ Removes the initial cart item
3. ✅ Loops through size map
4. ✅ Adds one cart line per size
5. ✅ Each line gets its size-specific quantity
6. ✅ Each line gets unique token
7. ✅ Variation attributes preserved on all lines

**Example:**
```
Input: {"S":5, "M":10, "L":9}

Result in Cart:
- T-Shirt (Black, S) × 5
- T-Shirt (Black, M) × 10  
- T-Shirt (Black, L) × 9
```

---

## Pricing Mode Comparison

### One Line Weighted
```
Frontend: {"S":5, "M":10, "L":9}
         ↓
Validation: $_POST['quantity'] = 24
         ↓
Cart: Single line with qty 24
         ↓
Later: Price calculated as weighted average
```

**Cart Display:**
```
T-Shirt - Color: Black
Quantity: 24
Size Mix: S(5), M(10), L(9)
```

### Split Lines
```
Frontend: {"S":5, "M":10, "L":9}
         ↓
Validation: Pass through normally
         ↓
Cart: Initial line added (qty 24)
         ↓
Split Handler: Remove + Add 3 lines
         ↓
Cart: 3 separate lines
```

**Cart Display:**
```
T-Shirt - Color: Black, Size: S
Quantity: 5

T-Shirt - Color: Black, Size: M
Quantity: 10

T-Shirt - Color: Black, Size: L
Quantity: 9
```

---

## Error Messages

### Below Minimum
```
Input: 15 pieces (minimum: 24)
Error: "Total quantity (15) is below the minimum required (24). Please add more items."
Action: Cart add blocked ❌
```

### Invalid JSON
```
Input: smatrix_qty_json = "invalid"
Error: "Invalid size selection. Please select at least one size."
Action: Cart add blocked ❌
```

### Out of Stock
```
Input: 24 pieces (stock: 20)
Error: "Only 20 items available in stock."
Action: Cart add blocked ❌
```

---

## Variation Attributes

**Important:** Variation attributes (color, style, etc.) are automatically preserved by WooCommerce.

**How:**
1. Form submits `attribute_pa_color=black`
2. WooCommerce captures in `$variations` parameter
3. Our plugin passes through to `add_to_cart()`
4. Result: All cart lines maintain correct attributes

**No special handling needed!** ✓

---

## Data Flow Diagram

```
┌─────────────────────────────────────┐
│  Customer Submits Form              │
│  - smatrix_qty_json: {"S":5,"M":10} │
│  - attribute_pa_color: black        │
└──────────────┬──────────────────────┘
               ↓
┌─────────────────────────────────────┐
│  validate_add_to_cart()             │
│  ✓ Decode JSON                      │
│  ✓ Calculate total = 15             │
│  ✓ Check minimum                    │
│  ✓ Set quantity (one_line_weighted) │
└──────────────┬──────────────────────┘
               ↓
┌─────────────────────────────────────┐
│  WooCommerce add_to_cart()          │
│  Creates cart item                  │
└──────────────┬──────────────────────┘
               ↓
┌─────────────────────────────────────┐
│  add_size_matrix_cart_data()        │
│  ✓ Attach acw_size_mix              │
│  ✓ Calculate std/ext quantities     │
│  ✓ Snapshot price                   │
│  ✓ Generate token                   │
└──────────────┬──────────────────────┘
               ↓
        ┌──────┴──────┐
        ↓             ↓
┌──────────────┐  ┌────────────────────┐
│ One Line     │  │ Split Lines        │
│ Keep single  │  │ handle_split_...() │
│ cart item    │  │ ✓ Remove original  │
│              │  │ ✓ Add per size     │
└──────────────┘  └────────────────────┘
```

---

## Testing Checklist

### Basic Validation
- [ ] Submit with exact minimum → Passes ✓
- [ ] Submit below minimum → Error shown, blocked ❌
- [ ] Submit above minimum → Passes ✓
- [ ] Submit invalid JSON → Error shown, blocked ❌
- [ ] Submit empty sizes → Error shown, blocked ❌

### One Line Weighted
- [ ] Submit multiple sizes → Single cart line created
- [ ] Cart shows total quantity → qty = 24
- [ ] Size mix data attached → acw_size_mix present
- [ ] Token prevents merging → Different mixes = different lines

### Split Lines
- [ ] Submit multiple sizes → Multiple cart lines created
- [ ] One line per size → 3 sizes = 3 lines
- [ ] Each line has correct qty → S=5, M=10, L=9
- [ ] Submit single size → No splitting (1 line only)

### Variation Attributes
- [ ] Color preserved on one line → Shows "Color: Black"
- [ ] Color preserved on all split lines → Each shows "Color: Black"
- [ ] Multiple attributes preserved → Color + Style both show

### Stock Validation
- [ ] Below stock → Error shown, blocked ❌
- [ ] Exact stock → Passes ✓
- [ ] Stock not managed → Skips validation ✓

---

## Code Examples

### Check Cart Item Data
```php
// In cart or checkout template
foreach (WC()->cart->get_cart() as $cart_item) {
    if (isset($cart_item['acw_size_mix'])) {
        echo "Size Mix: ";
        foreach ($cart_item['acw_size_mix'] as $size => $qty) {
            echo "$size($qty) ";
        }
    }
}
```

### Debug Validation
```php
add_action('woocommerce_add_to_cart_validation', function($passed) {
    error_log('Size JSON: ' . $_POST['smatrix_qty_json']);
    error_log('Total: ' . $_POST['_smx_total_qty']);
    return $passed;
}, 5);
```

### Display Size Mix in Cart
```php
add_filter('woocommerce_get_item_data', function($item_data, $cart_item) {
    if (isset($cart_item['acw_size_mix'])) {
        $sizes = [];
        foreach ($cart_item['acw_size_mix'] as $size => $qty) {
            $sizes[] = "$size($qty)";
        }
        $item_data[] = [
            'name' => 'Sizes',
            'value' => implode(', ', $sizes)
        ];
    }
    return $item_data;
}, 10, 2);
```

---

## Summary

✅ **3 hooks implemented**
- Validation with minimum enforcement
- Custom data attachment with unique tokens
- Split lines mode with per-size cart items

✅ **Both pricing modes supported**
- One line weighted: Single cart item
- Split lines: Multiple cart items

✅ **Automatic features**
- Variation attribute preservation
- Stock validation
- Token-based merge prevention
- Error handling with user-friendly messages

✅ **Data structure**
- Size mix map for order processing
- Standard vs extended quantity tracking
- Price snapshot for consistency
- Unique token per combination

**Ready for:** Price calculation implementation (weighted average and extended surcharges)

**See:** `CART-IMPLEMENTATION.md` for detailed documentation