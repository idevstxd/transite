# Flush Rewrite Rules

## Quick Fix

The processing route is registered in code, but WordPress needs to regenerate its rewrite rules. To fix this:

### Option 1: WordPress Admin (Easiest)
1. Go to **WordPress Admin → Settings → Permalinks**
2. Click **"Save Changes"** (you don't need to change anything)
3. This will flush rewrite rules and register the new route

### Option 2: Deactivate/Reactivate Plugin
1. Go to **WordPress Admin → Plugins**
2. **Deactivate** the Transite plugin
3. **Reactivate** the Transite plugin
4. This will automatically flush rewrite rules

### Option 3: Programmatic (For Developers)
Add this to your theme's `functions.php` temporarily:
```php
add_action('init', function() {
    if (class_exists('WP_Tran_Routes')) {
        WP_Tran_Routes::flush_rewrite_rules();
    }
}, 999);
```
Then visit any page and remove the code.

## Verify It Works

After flushing, visit:
- `/portal/processing/` - Should show the processing page with spinner
- `/portal/e-signature/` - Should show the e-signature page

Both should work without needing actual WordPress pages.

