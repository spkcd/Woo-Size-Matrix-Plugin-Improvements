# Debug Guide: Tiers Not Saving

## Issue
When clicking "Add SKU" and filling in product tiers, the data doesn't persist after saving.

## Debug Steps

### Step 1: Hard Refresh the Page
Browser cache might be serving old JavaScript:
- **Chrome/Edge**: Cmd+Shift+R (Mac) or Ctrl+Shift+F5 (Windows)
- **Firefox**: Cmd+Shift+R (Mac) or Ctrl+F5 (Windows)
- **Safari**: Cmd+Option+R

### Step 2: Open Developer Console
- Press **F12** or **Right-click → Inspect**
- Go to the **Console** tab
- Keep it open during testing

### Step 3: Test Adding a SKU

1. Go to **WooCommerce → Settings → Size Matrix → Pricing & Tiers**
2. Click the **"Add SKU"** button
3. **Check Console** - You should see:
   ```
   SMX: Synced tiers to hidden input
   ```

4. Select a product from the dropdown
5. Fill in at least one tier with valid data:
   - Min Quantity: 24
   - Max Quantity: 47
   - Price: 7.50

6. **Check Console** - After each input change, you should see:
   ```
   SMX: Synced tiers to hidden input {
     hiddenInputName: "smx_options[tiers_json]",
     hiddenInputId: "smx_options[tiers_json]",
     tiersData: {...},
     tiersJSON: "{...}"
   }
   ```

7. **Verify** the console shows your product SKU in the `tiersData` object

### Step 4: Test Saving

1. Click the **"Save changes"** button
2. **Check Console** - You should see:
   ```
   SMX: Save button clicked, syncing tiers...
   SMX: Synced tiers to hidden input {...}
   SMX: Form submit detected, syncing tiers...
   SMX: Synced tiers to hidden input {...}
   ```

3. After page refresh, verify your tier data is still there

### Step 5: Check PHP Debug Logs

The server is now logging what it receives. Check your PHP error log:

**Where to find error logs:**
- **Local development**: Usually in `wp-content/debug.log` (if WP_DEBUG_LOG is enabled)
- **cPanel**: Look in `/home/username/public_html/error_log`
- **Plesk**: Check Logs section in panel
- **Command line**: `tail -f /path/to/error_log`

**What to look for:**
```
SMX Debug: tiers_json POST data: {"PC54":[{"min":24,"max":47,"price":7.5}]}
```

OR

```
SMX Debug: tiers_json NOT found in POST data
SMX Debug: Posted data keys: Array ( [0] => pricing_mode [1] => ... )
```

---

## Common Issues & Fixes

### Issue 1: Console shows "Hidden tiers_json input not found"

**Cause:** JavaScript can't find the hidden input field

**Fix:** Check if you're on the correct settings tab (Pricing & Tiers)

---

### Issue 2: Console doesn't show sync messages

**Cause:** JavaScript file not loaded or cached old version

**Fix:**
1. Hard refresh the page (Cmd+Shift+R)
2. Clear browser cache completely
3. Check browser console for JavaScript errors

---

### Issue 3: Console shows sync but data still doesn't save

**Cause:** Form submission not capturing the hidden field, or PHP validation failing

**Check:**
1. Look at PHP error logs for SMX Debug messages
2. If logs show "tiers_json NOT found in POST data" → hidden input name attribute is wrong
3. If logs show JSON but with error → validation is rejecting the data

**Fix for validation errors:**
- Check console log to see exactly what JSON is being sent
- Ensure all tiers have min > 0, max > 0, price > 0
- Ensure product SKU is selected (not empty)

---

### Issue 4: Empty SKU in dropdown

**Cause:** No products have SKUs assigned in WooCommerce

**Fix:**
1. Go to **Products** in WordPress admin
2. Edit each product
3. Scroll to **Product data** section
4. Enter a **SKU** value (e.g., PC54, PC61, etc.)
5. Click **Update**
6. Return to Size Matrix settings and refresh

---

### Issue 5: Data saves but shows empty after refresh

**Cause:** Settings are being overwritten by default values or another process

**Check PHP logs for:**
```
SMX Debug: tiers_json POST data: {}
```

If the JSON is empty (`{}`), the JavaScript is syncing empty data.

**Fix:** Ensure you fill in at least one complete tier before saving

---

## Manual Verification

### Check the Hidden Input Field

After adding tiers, inspect the hidden field:

1. Right-click the page → **Inspect Element**
2. Press **Cmd+F** (Mac) or **Ctrl+F** (Windows)
3. Search for: `tiers_json`
4. Find the hidden input: `<input type="hidden" name="smx_options[tiers_json]" ...>`
5. Check the `value` attribute - it should contain your JSON data

**Example:**
```html
<input type="hidden" 
       name="smx_options[tiers_json]" 
       id="smx_options[tiers_json]" 
       value='{
  "PC54": [
    {
      "min": 24,
      "max": 47,
      "price": 7.5
    }
  ]
}' />
```

If the value is empty or doesn't match what you entered, JavaScript isn't syncing properly.

---

## Quick Test Checklist

- [ ] Hard refreshed the page
- [ ] Opened developer console (F12)
- [ ] Clicked "Add SKU" button
- [ ] Selected a product from dropdown
- [ ] Filled in at least one complete tier
- [ ] Saw "Synced tiers" messages in console
- [ ] Clicked "Save changes"
- [ ] Saw both "Save button clicked" and "Form submit" messages
- [ ] Checked PHP error logs for "SMX Debug" messages
- [ ] Verified hidden input has correct JSON value
- [ ] Page refreshed and data persisted

---

## If Still Not Working

Please provide:
1. **Screenshot** of the browser console after clicking Save
2. **PHP error log** lines with "SMX Debug"
3. **Inspect Element** screenshot of the hidden input field
4. What product you selected
5. What tier values you entered

This will help identify exactly where the issue is occurring.