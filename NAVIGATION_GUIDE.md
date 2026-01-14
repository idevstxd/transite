# Dashboard Navigation Guide

## Overview

The WP Tran plugin now includes a comprehensive navigation system for the loan and payments dashboard. All pages are automatically created and configured through the WordPress admin area.

## Navigation Component

### Shortcode
Use `[wptran_navigation]` to display the dashboard menu on any page.

### Options
- `style` - Navigation style: `menu` (default), `tabs`, or `sidebar`
- `show_logout` - Show logout button: `true` (default) or `false`

### Examples
```
[wptran_navigation]
[wptran_navigation style="tabs"]
[wptran_navigation style="sidebar" show_logout="false"]
```

## Admin Configuration

### Accessing Settings
1. Go to **WP Tran > Settings** in WordPress admin
2. Scroll to **Dashboard Pages** section

### Available Pages

All dashboard pages can be configured with:
- **Page Dropdown**: Select an existing page or create a new one
- **Create Page Button**: Automatically creates a page with the correct shortcode
- **View Page Link**: Opens the page in a new tab

#### Dashboard Pages:

1. **Account Summary Page** (`[wptran_account_summary]`)
   - Main dashboard showing account overview
   - Displays balance, credit limit, recent transactions, statements
   - Default slug: `my-account`

2. **Account History Page** (`[wptran_account_history]`)
   - Loan and payment history
   - Default slug: `account-history`

3. **Payment Page** (`[wptran_payment]`)
   - Make payments
   - Default slug: `make-payment`

4. **Request Draw Page** (`[wptran_post_transaction]`)
   - Request loan draws/advances
   - Default slug: `request-draw`

5. **Applications Page** (`[wptran_applications]`)
   - View and manage loan applications
   - Default slug: `my-applications`

6. **Documents Page** (`[wptran_documents]`)
   - View documents and statements
   - Default slug: `documents`

7. **Update Profile Page** (`[wptran_update_profile]`)
   - Update customer profile information
   - Default slug: `my-profile`

8. **Notes Page** (`[wptran_save_note]`)
   - Save notes about the account
   - Default slug: `notes`

9. **Contact Support Page** (`[wptran_contact_us]`)
   - Contact support
   - Default slug: `contact-support`

### Quick Actions

**Create All Dashboard Pages**: Creates all 9 dashboard pages at once with proper shortcodes and slugs.

**Flush Permalinks**: Refreshes WordPress permalinks if pages are not accessible.

## Navigation Menu Structure

The navigation automatically displays all configured pages in this order:

1. My Account (Account Summary)
2. Account History
3. Make Payment
4. Request Draw
5. My Applications
6. Documents
7. My Profile
8. Notes
9. Contact Support
10. Logout (if enabled)

## How Navigation Works

1. **Automatic Detection**: Navigation only shows pages that have been configured in admin settings
2. **Active State**: The current page is automatically highlighted
3. **Icon Support**: Each menu item includes a Dashicons icon
4. **Responsive**: Navigation adapts to different screen sizes
5. **Protected**: All dashboard pages require authentication

## Implementation Details

### Page Creation
- Pages are created with proper slugs and shortcodes
- Automatically added to protected pages list
- Permalinks are flushed after creation

### Shortcode Injection
- Shortcodes are automatically injected on their respective pages
- Can also be manually added to any page

### Authentication
- All dashboard pages require user authentication
- Unauthenticated users are redirected to login page
- Navigation only displays when user is logged in

## Customization

### CSS Classes
Navigation uses these CSS classes for styling:
- `.wptran-navigation` - Main navigation container
- `.wptran-navigation-menu` - Menu style
- `.wptran-navigation-tabs` - Tabs style
- `.wptran-navigation-sidebar` - Sidebar style
- `.wptran-nav-item` - Individual menu item
- `.wptran-nav-item.wptran-active` - Active page
- `.wptran-nav-link` - Menu link
- `.wptran-nav-icon` - Icon container
- `.wptran-nav-label` - Menu label

### Styling
Add custom CSS to `assets/css/frontend.css` or your theme's stylesheet to customize the navigation appearance.

## Best Practices

1. **Create All Pages**: Use "Create All Dashboard Pages" button for quick setup
2. **Add Navigation**: Add `[wptran_navigation]` to your main dashboard page or theme header
3. **Protect Pages**: Ensure all dashboard pages are in the protected pages list
4. **Test Navigation**: Verify all links work after page creation
5. **Customize Style**: Choose navigation style that matches your theme

## Troubleshooting

### Pages Not Showing in Navigation
- Ensure pages are created and configured in admin settings
- Check that pages are published (not draft)
- Verify user is logged in

### Navigation Not Displaying
- Check that `[wptran_navigation]` shortcode is added to page
- Verify user is authenticated
- Check for JavaScript errors in browser console

### Permalink Issues
- Click "Flush Permalinks" button in admin settings
- Go to Settings > Permalinks and click Save Changes

