# Testing Guide - Version 1.1.1 Fixes

## 🎯 What Was Fixed

### Issue #1: Settings Not Saving ✅
**Root Cause:** The save method was looking for `$_POST['smx_options[pricing_mode]']` but WooCommerce sends data as `$_POST['smx_options']['pricing_mode']`.

**Fix:** Updated to read from `$_POST['smx_options']` array properly.

### Issue #2: Product Selector ✅
**Before:** Manual SKU text field (prone to typos)
**After:** Dropdown showing "Product Name (SKU)" from all WooCommerce products

### Issue #3: Tier Formatting ✅
**Added:** Persistent column headers showing "Min Quantity", "Max Quantity", "Price"

---

## 🧪 How to Test

### Test 1: Settings Save Correctly

1. Go to **WooCommerce → Settings → Size Matrix**

2. **General Tab Test:**
   - Change "Minimum Order Quantity" to `48`
   - Change "Extended Size Surcharge" to `7.00`
   - Click "Save changes"
   - ✅ You should see **"Settings saved successfully"** message
   - Refresh the page
   - ✅ Values should still be `48` and `7.00`

3. **Pricing Tab Test:**
   - Change "Pricing Mode" from "One Line (Weighted)" to "Split Lines"
   - Click "Save changes"
   - ✅ Should see success message
   - Refresh the page
   - ✅ "Split Lines" should still be selected

4. **Advanced Tab Test:**
   - Check the "Enable Debug Console" checkbox
   - Click "Save changes"
   - ✅ Should see success message
   - Refresh the page
   - ✅ Checkbox should still be checked

### Test 2: Product Selector Works

1. Go to **WooCommerce → Settings → Size Matrix → Pricing & Tiers**

2. Click **"Add SKU"** button

3. **You should now see:**
   - A dropdown labeled "Product" instead of a text field
   - Dropdown lists all your products as "Product Name (SKU)"
   - Example: "Gildan 5000 (PC54)"

4. **Select a product** from the dropdown
   - The SKU value is automatically set
   - No manual typing needed

5. **Add some tiers:**
   - Min: 24, Max: 47, Price: 7.50
   - Min: 48, Max: 95, Price: 6.50

6. Click "Save changes"
   - ✅ Settings should save with selected product
   - Refresh and verify product is still selected

### Test 3: Column Headers Display

1. Add or view an existing SKU with tiers

2. **You should see clear headers:**
   ```
   Min Quantity | Max Quantity | Price
   24           | 47           | 7.50
   48           | 95           | 6.50
   ```

3. Headers are:
   - ✅ Bold and easy to read
   - ✅ Aligned with input fields
   - ✅ Visible at all times

---

## ✅ Success Criteria

All tests should pass:
- [ ] Settings save and persist after page refresh
- [ ] Pricing mode dropdown saves correctly
- [ ] Checkboxes save correctly (checked and unchecked states)
- [ ] Product selector shows all WooCommerce products
- [ ] Selected products save correctly
- [ ] Tier data saves and displays properly
- [ ] Column headers are visible and formatted
- [ ] Success message appears on save
- [ ] No JavaScript errors in browser console

---

## 🐛 If Something Doesn't Work

### Settings Still Not Saving?
1. Check browser console for JavaScript errors (F12 → Console)
2. Verify PHP error logs for server-side issues
3. Make sure WooCommerce is version 3.0 or higher
4. Try disabling other plugins to check for conflicts

### Product Dropdown Not Showing?
1. Make sure you have products in WooCommerce
2. Verify products have SKUs assigned (WooCommerce → Products → Edit Product → SKU field)
3. If no products with SKUs, the field falls back to text input

### Column Headers Not Appearing?
1. Clear browser cache
2. Hard refresh the page (Ctrl+F5 or Cmd+Shift+R)
3. Check if admin.css is loading properly in browser DevTools

---

## 📝 Technical Details

### Files Changed:
- `/includes/class-smx-settings.php` - Fixed save method, added product selector
- `/assets/js/admin.js` - Added 'change' event for dropdown support
- `/CHANGELOG.md` - Documented all changes

### Key Code Changes:
```php
// OLD (WRONG):
$raw_value = isset( $_POST[ $setting['id'] ] ) ? $_POST[ $setting['id'] ] : null;

// NEW (CORRECT):
$posted_data = isset( $_POST[ $this->option_key ] ) ? $_POST[ $this->option_key ] : array();
$raw_value = isset( $posted_data[ $key ] ) ? wp_unslash( $posted_data[ $key ] ) : null;
```

### WooCommerce Settings API:
- Field IDs: `smx_options[field_name]`
- POST data structure: `$_POST['smx_options']['field_name']`
- This is WooCommerce's standard array-based settings approach

---

**Version:** 1.1.1  
**Date:** Today  
**Status:** ✅ All Critical Issues Fixed