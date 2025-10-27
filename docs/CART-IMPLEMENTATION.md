# Cart Implementation Guide

## Overview

The `SMX_Cart` class handles all cart operations for the Size Matrix plugin, including validation, custom data attachment, and support for both pricing modes (one_line_weighted and split_lines).

---

## Hook: `woocommerce_add_to_cart_validation`

### Purpose
Validates the size matrix submission before adding items to the cart.

### Implementation

**Method:** `validate_add_to_cart()`

**Steps:**

1. **Read Size Matrix JSON from POST**
   ```php
   $size_matrix_json = $_POST['smatrix_qty_json']; // e.g., '{"S":5,"M":10,"L":9}'
   ```

2. **Build Size Map**
   ```php
   $size_map = json_decode($size_matrix_json, true);
   // Result: ['S' => 5, 'M' => 10, 'L' => 9]
   ```

3. **Validate JSON Structure**
   - Must be valid JSON
   - Must be an array
   - Must not be empty
   - If invalid: show error and block add

4. **Calculate Total Quantity**
   ```php
   $total_qty = 0;
   foreach ($size_map as $size => $qty) {
       $total_qty += absint($qty);
   }
   // total_qty = 24
   ```

5. **Enforce Minimum Total**
   ```php
   $min_total = $this->settings->get('min_total', 24);
   
   if ($total_qty < $min_total) {
       wc_add_notice("Total quantity ($total_qty) is below minimum ($min_total)", 'error');
       return false; // Block add to cart
   }
   ```

6. **Preserve Variation Attributes**
   - WooCommerce automatically preserves `attribute_*` fields from POST
   - These are passed through the `$variations` parameter
   - No special handling needed - they're maintained automatically

7. **Handle Pricing Mode**

   **For `one_line_weighted` mode:**
   ```php
   if ($pricing_mode === 'one_line_weighted') {
       $_POST['quantity'] = $total_qty; // Force total quantity
       // Allow default single cart line
   }
   ```

   **For `split_lines` mode:**
   - Validation passes normally
   - Actual splitting happens in `woocommerce_add_to_cart` hook (see below)

8. **Store Data for Next Hook**
   ```php
   $_POST['_smx_size_map'] = $size_map;
   $_POST['_smx_total_qty'] = $total_qty;
   ```

9. **Stock Validation**
   - Checks if variation is in stock
   - Validates quantity against available stock
   - Uses `$total_qty` (not just single-size qty) for stock check

---

## Hook: `woocommerce_add_cart_item_data`

### Purpose
Attaches custom size matrix data to the cart item.

### Implementation

**Method:** `add_size_matrix_cart_data()`

**Data Attached:**

| Key | Type | Description | Example |
|-----|------|-------------|---------|
| `acw_size_mix` | array | Size to quantity map | `['S'=>5,'M'=>10,'L'=>9]` |
| `acw_std_qty` | int | Quantity of standard sizes | `20` |
| `acw_ext_qty` | int | Quantity of extended sizes | `4` |
| `acw_total_qty` | int | Total quantity (std + ext) | `24` |
| `acw_base_price` | float | Snapshot of product price at add time | `15.99` |
| `acw_size_mix_token` | string | MD5 hash of size map | `a3f2b8c...` |

### Why These Fields?

1. **`acw_size_mix`** - The complete size breakdown for order processing
2. **`acw_std_qty` / `acw_ext_qty`** - Needed for weighted pricing calculations (standard vs extended surcharge)
3. **`acw_total_qty`** - Quick reference for total without recalculating
4. **`acw_base_price`** - Price snapshot prevents issues if product price changes after adding to cart
5. **`acw_size_mix_token`** - **Critical:** Prevents WooCommerce from merging cart lines with different size mixes

### Token Mechanism

**Problem:** WooCommerce merges cart items if they have the same:
- Product ID
- Variation ID
- Variation attributes
- Cart item data

**Solution:** Add a unique token based on the size mix:
```php
$cart_item_data['acw_size_mix_token'] = md5(wp_json_encode($size_map));
```

**Result:** Each unique size combination gets its own cart line.

**Example:**
```
Cart Line 1: {"S":5, "M":10}  → token: abc123...
Cart Line 2: {"L":9, "XL":5}  → token: def456...
```
These won't merge because tokens differ.

---

## Pricing Mode: `one_line_weighted`

### Behavior
Creates a **single cart line** with the total quantity, allowing WooCommerce's default add-to-cart flow.

### Implementation Flow

1. **Validation Hook:**
   ```php
   $_POST['quantity'] = $total_qty; // Force quantity = 24
   ```

2. **WooCommerce adds single line:**
   ```
   Product: T-Shirt
   Quantity: 24
   Price: $15.99 (base price)
   ```

3. **Cart Item Data Hook:**
   Attaches all size matrix data:
   ```php
   [
       'acw_size_mix' => ['S'=>5, 'M'=>10, 'L'=>9],
       'acw_std_qty' => 20,
       'acw_ext_qty' => 4,
       'acw_total_qty' => 24,
       'acw_base_price' => 15.99,
       'acw_size_mix_token' => 'abc123...'
   ]
   ```

4. **Price Calculation (Later Hook):**
   - Weighted average calculation based on std/ext quantities
   - Applied in `woocommerce_before_calculate_totals` hook
   - Uses `acw_std_qty`, `acw_ext_qty`, and `acw_base_price`

### Display in Cart

```
T-Shirt - Color: Black
Quantity: 24
Size Mix: S(5), M(10), L(9)
Price: $16.45 (weighted average)
Total: $394.80
```

---

## Pricing Mode: `split_lines`

### Behavior
Creates **one cart line per size** with its individual quantity.

### Implementation Flow

1. **Validation Hook:**
   - Allows validation to pass normally
   - `$_POST['quantity']` remains as submitted
   - Stores `$_smx_size_map` for next hook

2. **WooCommerce adds initial line:**
   ```
   Product: T-Shirt
   Quantity: 24
   ```

3. **`woocommerce_add_to_cart` Action Hook:**
   **Method:** `handle_split_lines_mode()`
   
   **Steps:**
   
   a. **Check for Size Matrix Data:**
   ```php
   if (!isset($cart_item_data['acw_size_mix'])) {
       return; // Not a size matrix item
   }
   ```
   
   b. **Check Pricing Mode:**
   ```php
   if ($pricing_mode !== 'split_lines') {
       return; // Wrong mode
   }
   ```
   
   c. **Check if Multiple Sizes:**
   ```php
   if (count($size_map) <= 1) {
       return; // Only one size, no need to split
   }
   ```
   
   d. **Remove Original Cart Item:**
   ```php
   WC()->cart->remove_cart_item($cart_item_key);
   ```
   
   e. **Add One Line Per Size:**
   ```php
   foreach ($size_map as $size => $size_qty) {
       if ($size_qty <= 0) continue;
       
       $size_cart_data = [
           'acw_size_mix' => [$size => $size_qty], // Only this size
           'acw_std_qty' => ...,
           'acw_ext_qty' => ...,
           'acw_total_qty' => $size_qty, // Line-specific quantity
           'acw_base_price' => ...,
           'acw_size_mix_token' => md5([$size => $size_qty]), // Unique per size
           'acw_specific_size' => $size // Mark as specific size line
       ];
       
       WC()->cart->add_to_cart(
           $product_id,
           $size_qty,
           $variation_id,
           $variation, // Variation attributes preserved
           $size_cart_data
       );
   }
   ```

### Display in Cart

```
T-Shirt - Color: Black, Size: S
Quantity: 5
Price: $15.99
Total: $79.95

T-Shirt - Color: Black, Size: M
Quantity: 10
Price: $15.99
Total: $159.90

T-Shirt - Color: Black, Size: L
Quantity: 9
Price: $15.99
Total: $143.91
```

---

## Variation Attributes Preservation

### How It Works

**Variation attributes are automatically preserved by WooCommerce:**

1. **Form Submission:**
   ```html
   <input name="attribute_pa_color" value="black">
   <input name="attribute_pa_style" value="v-neck">
   ```

2. **WooCommerce Reads These:**
   - Captured in `$_POST['attribute_*']`
   - Passed to validation hook as `$variations` array
   - Included in cart item automatically

3. **Our Plugin's Role:**
   - We don't need to manually preserve them
   - They're part of WooCommerce's standard flow
   - They're included when we call `add_to_cart()`

4. **Split Lines Mode:**
   ```php
   WC()->cart->add_to_cart(
       $product_id,
       $size_qty,
       $variation_id,
       $variation, // ← Attributes passed here automatically
       $size_cart_data
   );
   ```

---

## Data Flow Diagram

### One Line Weighted Mode

```
Frontend Form Submission
  ↓
smatrix_qty_json: {"S":5,"M":10,"L":9}
attribute_pa_color: "black"
  ↓
validate_add_to_cart()
  ├─ Read JSON
  ├─ Build size map
  ├─ Calculate total = 24
  ├─ Check minimum (24 >= 24) ✓
  ├─ Set $_POST['quantity'] = 24
  └─ Store $_POST['_smx_size_map']
  ↓
WooCommerce add_to_cart()
  └─ Creates 1 cart line (qty: 24)
  ↓
add_size_matrix_cart_data()
  ├─ Calculate std_qty = 20
  ├─ Calculate ext_qty = 4
  ├─ Snapshot base_price = 15.99
  └─ Attach all data to cart item
  ↓
Cart Item Created
  ├─ Product: T-Shirt
  ├─ Variation: Color = Black
  ├─ Quantity: 24
  └─ Custom Data: [acw_size_mix, acw_std_qty, acw_ext_qty, ...]
```

### Split Lines Mode

```
Frontend Form Submission
  ↓
smatrix_qty_json: {"S":5,"M":10,"L":9}
attribute_pa_color: "black"
  ↓
validate_add_to_cart()
  ├─ Read JSON
  ├─ Build size map
  ├─ Calculate total = 24
  ├─ Check minimum (24 >= 24) ✓
  └─ Store $_POST['_smx_size_map']
  ↓
WooCommerce add_to_cart()
  └─ Creates 1 cart line (temporary)
  ↓
add_size_matrix_cart_data()
  └─ Attach size data
  ↓
handle_split_lines_mode() [woocommerce_add_to_cart hook]
  ├─ Check mode = split_lines
  ├─ Remove original cart line
  └─ Loop sizes:
      ├─ Add line: S, qty 5, color black
      ├─ Add line: M, qty 10, color black
      └─ Add line: L, qty 9, color black
  ↓
3 Cart Items Created
  ├─ T-Shirt (S) × 5
  ├─ T-Shirt (M) × 10
  └─ T-Shirt (L) × 9
```

---

## Error Handling

### Invalid JSON
```
Input: smatrix_qty_json = "invalid"
Error: "Invalid size selection. Please select at least one size."
Result: Cart add blocked
```

### Empty Size Map
```
Input: smatrix_qty_json = "{}"
Error: "Invalid size selection. Please select at least one size."
Result: Cart add blocked
```

### Below Minimum
```
Input: {"S":5, "M":10} = 15 total
Minimum: 24
Error: "Total quantity (15) is below the minimum required (24). Please add more items."
Result: Cart add blocked
```

### Out of Stock
```
Input: {"S":5, "M":10, "L":9} = 24 total
Stock Available: 20
Error: "Only 20 items available in stock."
Result: Cart add blocked
```

---

## Cart Item Data Structure

### Example Cart Item

```php
Array (
    [product_id] => 123
    [variation_id] => 456
    [variation] => Array (
        [attribute_pa_color] => black
    )
    [quantity] => 24
    [data] => WC_Product_Variation Object
    [line_total] => 394.80
    [line_tax] => 0
    
    // Our custom data:
    [acw_size_mix] => Array (
        [S] => 5
        [M] => 10
        [L] => 9
    )
    [acw_std_qty] => 20
    [acw_ext_qty] => 4
    [acw_total_qty] => 24
    [acw_base_price] => 15.99
    [acw_size_mix_token] => a3f2b8c9d4e5f6a7b8c9d0e1f2a3b4c5
)
```

---

## Hook Priority and Order

1. **Priority 10:** `woocommerce_add_to_cart_validation`
   - Validates size matrix
   - Sets quantity for one_line_weighted mode
   - Stores data in `$_POST`

2. **WooCommerce Internal:** Creates cart item

3. **Priority 10:** `woocommerce_add_cart_item_data`
   - Reads from `$_POST['_smx_size_map']`
   - Attaches custom data to cart item

4. **Priority 10:** `woocommerce_add_to_cart`
   - Runs AFTER item is added
   - For split_lines mode: removes and recreates

---

## Testing Checklist

### One Line Weighted Mode

- [ ] Submit with minimum quantity → Single cart line created
- [ ] Submit below minimum → Error shown, cart add blocked
- [ ] Submit with extended sizes → Correct std/ext quantities stored
- [ ] Variation attributes preserved → Color/size visible in cart
- [ ] Token prevents merging → Two different mixes = two lines
- [ ] Stock validation → Blocks if total exceeds stock

### Split Lines Mode

- [ ] Submit multiple sizes → One line per size created
- [ ] Submit single size → No splitting (single line)
- [ ] Variation attributes preserved → Each line shows correct color
- [ ] Each line has correct quantity → S=5, M=10, L=9
- [ ] Each line has unique token → Lines don't merge
- [ ] Stock validation → Blocks if total exceeds stock

### Both Modes

- [ ] Invalid JSON → Error shown
- [ ] Empty size map → Error shown
- [ ] Size map with zero quantities → Ignored
- [ ] Minimum quantity validation → Works correctly
- [ ] Variation product → Attributes preserved
- [ ] Simple product → Works without variation data

---

## Debugging

### Enable WooCommerce Logging

```php
add_action('woocommerce_add_to_cart_validation', function($passed, $product_id, $quantity, $variation_id, $variations, $cart_item_data) {
    error_log('SMX Validation: ' . print_r($_POST['smatrix_qty_json'], true));
    error_log('SMX Total: ' . $_POST['_smx_total_qty']);
    return $passed;
}, 5, 6);
```

### Check Cart Item Data

```php
add_action('woocommerce_add_to_cart', function($cart_item_key) {
    $cart_item = WC()->cart->get_cart_item($cart_item_key);
    error_log('Cart Item Data: ' . print_r($cart_item, true));
}, 20);
```

### Verify Size Mix Token

```php
foreach (WC()->cart->get_cart() as $key => $item) {
    echo "Cart Key: $key\n";
    echo "Token: " . $item['acw_size_mix_token'] . "\n";
    echo "Mix: " . print_r($item['acw_size_mix'], true) . "\n";
}
```

---

## Performance Considerations

1. **Token Generation:** MD5 is fast but runs on every add-to-cart
2. **Split Lines:** Creates N cart items (N = number of sizes)
3. **Validation:** JSON decode runs once per add-to-cart
4. **Stock Check:** Only validates if product manages stock

---

## Security Notes

1. **Nonce Verification:** WooCommerce handles this automatically
2. **Input Sanitization:** `sanitize_text_field()` on JSON string
3. **Quantity Sanitization:** `absint()` on all quantities
4. **Array Validation:** Type checking with `is_array()`
5. **Product Validation:** Checks product exists before processing

---

## Future Enhancements

1. **Partial Stock:** Allow add if some sizes available
2. **Size-Specific Stock:** Validate stock per size (if using YITH stock)
3. **Surcharge Display:** Show extended size surcharge in cart
4. **Bulk Discounts:** Apply tiered pricing based on total quantity
5. **Min Per Size:** Enforce minimum quantity per individual size

---

## Summary

✅ **Validation:** Reads `smatrix_qty_json`, enforces minimum, blocks invalid submissions  
✅ **Data Attachment:** Stores size mix, quantities, price snapshot, unique token  
✅ **Variation Preservation:** WooCommerce automatically maintains `attribute_*` fields  
✅ **One Line Weighted:** Forces `$_POST['quantity']` to total, allows default flow  
✅ **Split Lines:** Removes initial item, adds one line per size with preserved attributes  
✅ **Token Mechanism:** Prevents unwanted cart line merging  
✅ **Stock Validation:** Checks total quantity against available stock  
✅ **Error Handling:** User-friendly messages for all validation failures  

**Ready for pricing calculation implementation!**