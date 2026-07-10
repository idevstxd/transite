# Where `wptran.page_urls` (including `update_profile`) is set

There is **no** separate admin “configuration” for these URLs. They are built in code when the frontend script is loaded.

## 1. PHP: pass URLs to the script

**File:** `includes/class-wptran-frontend.php`  
**Method:** `enqueue_scripts()` (around lines 997–1033)

```php
$page_urls = array(
    'dashboard' => WP_Tran_Routes::get_route_url('dashboard'),
    'update_profile' => WP_Tran_Routes::get_route_url('update_profile'),
    // ... other routes
);
wp_localize_script('wptran-frontend', 'wptran', array(
    'page_urls' => $page_urls,
    // ...
));
```

So **`wptran.page_urls.update_profile`** is set to whatever **`WP_Tran_Routes::get_route_url('update_profile')`** returns.

## 2. How the URL is built (no database page)

**File:** `includes/class-wptran-routes.php`

- The route is defined in code (around line 53):
  - `'update_profile' => array('slug' => 'my-profile', 'title' => 'My Profile', ...)`
- **`get_route_url('update_profile')`** (around lines 366–386) returns:
  - `home_url("/portal/my-profile/")`
- So the value is always something like: **`https://yoursite.com/portal/my-profile/`**

No WordPress page or option is used for this URL; it comes only from the route definition and `home_url()`.

## 3. Frontend usage

**File:** `assets/js/frontend.js`

- **`getPageUrl('update_profile')`** (around line 582) returns:
  - `wptran.page_urls.update_profile` if it exists,
  - otherwise `'#'`.
- So in normal setups, **`wptran.page_urls.update_profile`** is always set to the `/portal/my-profile/` URL.

## Summary

| What              | Where it’s set                                      |
|-------------------|-----------------------------------------------------|
| The URL value     | `class-wptran-frontend.php` → `$page_urls['update_profile']` |
| How the URL is built | `class-wptran-routes.php` → `get_route_url('update_profile')` → `home_url("/portal/my-profile/")` |
| “Configuration”   | None. No My Profile “page” is configured in admin; the route is virtual. |

If “Add bank account (My Profile)” or “Add debit card (My Profile)” don’t do what you expect, it’s not because the URL is unset; it’s because the **My Profile page content** (shortcode + JS) does not yet implement bank/card sections or a way to add payment methods.
