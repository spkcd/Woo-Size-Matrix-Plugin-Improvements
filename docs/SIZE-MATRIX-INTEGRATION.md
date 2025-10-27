# Size Matrix Integration Complete

## What Was Implemented

Your working JavaScript code has been fully integrated into the Size Matrix plugin with enhanced functionality.

---

## Frontend JavaScript Enhancement

**File**: `includes/class-smx-frontend.php` (new method: `output_size_matrix_script()`)

### Features Added:

1. **Plugin Settings Integration**
   - `MIN_TOTAL` - From plugin settings (WooCommerce → Settings → Size Matrix → Min Total)
   - `SIZE_ADDON_TITLE` - From plugin settings (default: "Size")
   - `LOG_TO_CONSOLE` - Controlled by "Enable console logging" setting

2. **Enhanced UI/UX**
   - Smooth slide animations for quantity inputs
   - Color-coded total display:
     - 🟡 Yellow: No sizes selected
     - 🔴 Red: Below minimum (shows how many more needed)
     - 🟢 Green: Minimum met
   - Better styling for quantity inputs with labels and hints
   - Quantity inputs hidden until checkbox is checked

3. **Console Logging** (when enabled)
   ```javascript
   [Size Matrix] Initializing Size Matrix enhancement
   [Size Matrix] Found size addon block {title: "size", type: "checkbox"}
   [Size Matrix] Adding quantity input for size option {label: "S"}
   [Size Matrix] Total updated {map: {S: 25, M: 30}, total: 55, minimum: 24}
   ```

4. **Event Handling**
   - Automatically reinitializes on YITH addon changes
   - Retry logic (10 attempts × 400ms) for async-loaded YITH blocks
   - Prevents duplicate initialization with `smatrix-inited` flag

---

## Backend Validation & Cart Processing

**File**: `includes/class-smx-cart.php` (new method: `validate_size_matrix_json()`)

### Features:

1. **Size Map Processing**
   - Reads `smatrix_qty_json` POST data: `{"S": 25, "M": 30, "L": 20}`
   - Creates **ONE single cart line** with all sizes combined
   - Size breakdown stored in `acw_size_mix` array

2. **Minimum Quantity Validation**
   - Enforces plugin setting `min_total` (default: 24)
   - Shows error if total < minimum
   - Sums all sizes to check total

3. **Extended Size Surcharges**
   - Reads `extended_sizes` setting (2X, 3X, 4X, 5X, 6X)
   - Reads `extended_surcharge` setting ($5.00 default)
   - Automatically calculates `acw_std_qty` (standard sizes) and `acw_ext_qty` (extended sizes)
   - Applied automatically by existing `apply_tier_pricing()` method

4. **Cart Item Data** (stored for the single cart line):
   ```php
   array(
       'acw_base_price'  => 8.50,                    // Product base price
       'acw_product_sku' => 'PC54',                  // For tier lookup
       'acw_size_mix'    => ['S'=>25, 'M'=>30],      // Size breakdown
       'acw_std_qty'     => 45,                      // Total standard sizes
       'acw_ext_qty'     => 10,                      // Total extended sizes
       'acw_total_qty'   => 55,                      // Total quantity
   )
   ```

5. **Tiered Pricing Support**
   - Works with existing `apply_tier_pricing()` method
   - Uses `one_line_weighted` mode for proper calculation
   - Tier discount based on total quantity
   - Weighted price calculation:
     - Standard sizes get tier price
     - Extended sizes get tier price + $5.00 surcharge
     - Final unit price = weighted average

6. **Custom Success Message**
   ```
   "Product Name (S×25, M×30 - 55 pieces total) has been added to your cart."
   ```

---

## How It Works

### User Flow:

1. **Customer visits product page**
   - JavaScript finds YITH "Size" addon block
   - Hides native WooCommerce quantity box
   - Ready to add quantity inputs

2. **Customer selects size "M"**
   - Quantity input appears with smooth slide animation
   - Default quantity set to MIN_TOTAL (24)
   - Total display updates: "Total pieces selected: 24 (minimum 24) ✓"

3. **Customer adjusts quantities**
   - Checks "S", enters 25
   - Checks "L", enters 30
   - Total updates: "Total pieces selected: 79 (minimum 24) ✓"
   - Hidden field created: `<input name="smatrix_qty_json" value='{"S":25,"M":24,"L":30}'>`

4. **Customer clicks "Add to Cart"**
   - Form submits with `smatrix_qty_json` data
   - `validate_size_matrix_json()` intercepts (priority 5)
   - Validates minimum total (79 ≥ 24 ✓)
   - Creates **ONE single cart line**:
     - Product (Sizes: S×25, M×24, L×30) - Total: 79 pieces
   - Stores complete size breakdown in `acw_size_mix`
   - Calculates standard vs extended quantities

5. **Tiered pricing applies**
   - `apply_tier_pricing()` runs on cart calculation
   - Looks up SKU in tier map (e.g., "PC54")
   - Calculates tier discount based on total quantity (79 pieces)
   - Applies weighted pricing:
     - Gets tier price for 79 pieces
     - Standard sizes (S, M, L) get tier price
     - Extended sizes (2X-6X) get tier price + $5.00
     - Calculates weighted average unit price
   - Sets single unit price for the entire cart line

---

## Plugin Settings

**WooCommerce → Settings → Size Matrix**

### General Tab:
- **Minimum Order Quantity**: 24 (controls frontend + backend validation)
- **Size Addon Title**: "Size" (must match YITH addon title)
- **Extended Sizes**: 2X, 3X, 4X, 5X, 6X (one per line)
- **Extended Size Surcharge**: $5.00 (added per item for extended sizes)

### Pricing & Tiers Tab:
- **Pricing Mode**: 
  - One Line (Weighted Average) ← Recommended
  - Split Lines (Separate Per Tier)
- **Price Tiers**: JSON configuration for each SKU

### Advanced Tab:
- **Enable Console Logging**: Yes/No (controls frontend logging)

---

## Testing Checklist

### Frontend Testing:

- [ ] Visit a product page with YITH "Size" addon
- [ ] Verify native WooCommerce quantity box is hidden
- [ ] Check a size checkbox
- [ ] Verify quantity input appears with slide animation
- [ ] Verify default quantity is set to MIN_TOTAL (24)
- [ ] Change quantity and verify total updates
- [ ] Uncheck size and verify quantity input disappears
- [ ] Check multiple sizes with different quantities
- [ ] Verify total display shows correct sum
- [ ] Verify color changes (yellow → red → green)
- [ ] Try total < 24 and verify red warning
- [ ] Try total ≥ 24 and verify green success

### Backend Testing:

- [ ] Add sizes totaling < 24 pieces
- [ ] Verify error: "Minimum total order is 24 pieces"
- [ ] Add sizes totaling ≥ 24 pieces
- [ ] Verify success message shows size breakdown (e.g., "S×25, M×30 - 55 pieces total")
- [ ] Check cart - verify **ONE cart line** with all sizes combined
- [ ] Verify size breakdown displays below product name (e.g., "Sizes: S×25, M×30")
- [ ] Check extended sizes (2X–6X) are included in weighted price calculation
- [ ] Verify tiered pricing applies correctly based on total quantity
- [ ] Test with different quantities to hit different tiers
- [ ] Verify pricing mode setting affects display

### Console Logging Testing:

- [ ] Enable console logging in plugin settings
- [ ] Open browser console (F12)
- [ ] Visit product page
- [ ] Verify initialization logs appear
- [ ] Check/uncheck sizes and verify logs
- [ ] Change quantities and verify update logs
- [ ] Verify retry attempt logs (10 attempts)

---

## Compatibility

### Works With:
- ✅ YITH WooCommerce Product Add-Ons (required for size selection)
- ✅ Variable products (captures variation_id and attributes)
- ✅ Simple products
- ✅ Themes that hide quantity box (creates hidden input)
- ✅ Other YITH addons (Print Method, Imprint Location, etc.)

### Requires:
- YITH addon titled "Size" (configurable in settings)
- Checkbox-type YITH addon
- jQuery 1.7+

---

## Key Differences from Standalone Code

| Feature | Original Code | Plugin Integration |
|---------|--------------|-------------------|
| MIN_TOTAL | Hardcoded `24` | From plugin settings |
| SIZE_ADDON_TITLE | Hardcoded `'Size'` | From plugin settings |
| Extended sizes | Hardcoded array | From plugin settings |
| Extended surcharge | Commented out | Applied from settings |
| Console logging | Always on | Controlled by setting |
| UI styling | Basic | Enhanced with animations |
| Error messages | Generic | Translated with i18n |
| Success message | None | Custom with total count |
| Tiered pricing | Not included | Fully integrated |
| Cart item data | Basic | Complete with SKU, base price |

---

## Troubleshooting

### Size addon not detected
1. Enable console logging in settings
2. Check console for: `[Size Matrix] Size addon block not found`
3. Verify YITH addon title matches plugin setting exactly
4. Verify addon type is "checkbox" (not radio/select)

### Quantity inputs not appearing
1. Check console for JavaScript errors
2. Verify jQuery is loaded
3. Check that YITH blocks have class `.yith-wapo-addon`
4. Wait 3-4 seconds for retry attempts to complete

### Minimum validation not working
1. Check plugin setting: WooCommerce → Settings → Size Matrix → Min Total
2. Verify frontend shows same minimum in total display
3. Check browser console for total calculation logs
4. Verify `smatrix_qty_json` hidden input has correct JSON

### Tiered pricing not applying
1. Verify product SKU exists in Price Tiers configuration
2. Check pricing mode setting (One Line vs Split Lines)
3. Enable console logging and check cart/checkout pages
4. Verify cart item data includes `acw_product_sku`

### Extended surcharge not applying
1. Check Extended Sizes setting includes the size (e.g., "2X")
2. Verify Extended Size Surcharge is > 0
3. Check cart item data includes `acw_ext_surcharge`
4. Verify size label matches exactly (case-insensitive)

---

## Next Steps

1. **Test the complete flow** on your site
2. **Configure tiers** for your product SKUs
3. **Adjust styling** if needed via theme CSS (classes: `.smatrix-qty-wrap`, `.smatrix-total`)
4. **Test with real orders** to verify pricing calculations
5. **Enable console logging** during testing, disable in production

---

## Custom Styling

Add to your theme's CSS to customize appearance:

```css
/* Quantity input wrapper */
.smatrix-qty-wrap {
    margin-top: 10px !important;
    padding: 8px !important;
    background: #f5f5f5 !important;
    border: 1px solid #ddd !important;
}

/* Quantity input field */
.smatrix-qty {
    width: 120px !important;
    font-size: 16px !important;
    font-weight: bold !important;
}

/* Total display */
.smatrix-total {
    font-size: 1.1em !important;
    padding: 15px !important;
    margin: 15px 0 !important;
}
```

---

## Support

If you encounter issues:
1. Enable console logging in plugin settings
2. Check browser console for errors
3. Verify YITH addon configuration matches plugin settings
4. Test with default WooCommerce theme to rule out theme conflicts