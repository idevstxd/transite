# Transite Plugin Integration Guide

## Redirecting to E-Signature Page from Other Plugins

The Transite plugin provides a simple way for other plugins to redirect users to the e-signature page with optional parameters.

### Method 1: Using the Helper Function (Recommended)

```php
// Check if Transite plugin is active
if (class_exists('WP_Tran_Routes')) {
    // Get the e-signature URL with parameters
    $esignature_url = WP_Tran_Routes::get_esignature_url(array(
        'appl_no' => 12345,                    // Application number (optional)
        'document_id' => 678,                   // Specific document ID to sign (optional)
        'return_url' => 'https://yoursite.com/thank-you/',  // URL to redirect after signing (optional)
        'payment_method_id' => 5               // Payment method ID if applicable (optional)
    ));
    
    // Redirect to e-signature page
    wp_redirect($esignature_url);
    exit;
}
```

### Method 2: Using the Generic Route URL Function

```php
if (class_exists('WP_Tran_Routes')) {
    // Get base e-signature URL
    $base_url = WP_Tran_Routes::get_route_url('esignature');
    
    // Add query parameters
    $esignature_url = add_query_arg(array(
        'appl_no' => 12345,
        'document_id' => 678,
        'return_url' => urlencode('https://yoursite.com/thank-you/'),
        'payment_method_id' => 5
    ), $base_url);
    
    // Redirect
    wp_redirect($esignature_url);
    exit;
}
```

### Method 3: Direct URL Construction

```php
// If you know the base URL structure
$esignature_url = home_url('/portal/e-signature/');
$esignature_url = add_query_arg(array(
    'appl_no' => 12345,
    'document_id' => 678,
    'return_url' => urlencode('https://yoursite.com/thank-you/'),
    'payment_method_id' => 5
), $esignature_url);

wp_redirect($esignature_url);
exit;
```

### Example: After Form Submission

```php
// In your form submission handler
function my_plugin_handle_form_submission() {
    // Process your form data
    $form_data = $_POST;
    
    // Send to your endpoint
    $response = wp_remote_post('https://your-api-endpoint.com/submit', array(
        'body' => $form_data
    ));
    
    $response_body = json_decode(wp_remote_retrieve_body($response), true);
    
    // If your API returns a link to e-signature, or you want to redirect to it
    if (class_exists('WP_Tran_Routes')) {
        // Option 1: Use the application number from your API response
        $esignature_url = WP_Tran_Routes::get_esignature_url(array(
            'appl_no' => $response_body['application_number'],
            'return_url' => home_url('/thank-you/')
        ));
        
        // Option 2: If your API returns a document ID
        if (isset($response_body['document_id'])) {
            $esignature_url = WP_Tran_Routes::get_esignature_url(array(
                'appl_no' => $response_body['application_number'],
                'document_id' => $response_body['document_id'],
                'return_url' => home_url('/thank-you/')
            ));
        }
        
        wp_redirect($esignature_url);
        exit;
    }
}
add_action('wp_ajax_my_plugin_submit', 'my_plugin_handle_form_submission');
```

### Available Query Parameters

- **`appl_no`** (integer): Application number. If provided, the page will use this instead of auto-detecting from the account summary.
- **`document_id`** (integer): Specific document ID to sign. If provided, only that document will be shown.
- **`return_url`** (string): URL to redirect to after successful signing. Must be a valid URL.
- **`payment_method_id`** (integer): Payment method ID if signing payment-related documents.

### Notes

1. **Authentication Required**: The e-signature page requires the user to be logged in via the Transite authentication system. Make sure users are authenticated before redirecting.

2. **Auto-Detection**: If `appl_no` is not provided, the page will automatically try to detect the application number from the user's account summary.

3. **Return URL**: After successful signing, users will be redirected to the `return_url` if provided. Otherwise, the page will reload.

4. **Document Filtering**: If `document_id` is provided, only that specific document will be shown for signing. Otherwise, all documents requiring signatures will be displayed.

### Checking if Plugin is Active

```php
// Check if Transite plugin is active
if (class_exists('WP_Tran_Routes')) {
    // Plugin is active, safe to use
    $url = WP_Tran_Routes::get_esignature_url();
} else {
    // Plugin not active, handle gracefully
    // Maybe redirect to a fallback page or show an error
}
```

### Getting Other Route URLs

You can also get URLs for other portal pages:

```php
// Dashboard/Portal
$dashboard_url = WP_Tran_Routes::get_route_url('dashboard');

// My Account
$account_url = WP_Tran_Routes::get_route_url('account_summary');

// Documents
$documents_url = WP_Tran_Routes::get_route_url('documents', array('appl_no' => 12345));

// Make Payment
$payment_url = WP_Tran_Routes::get_route_url('payment');
```

### Available Route Types

- `dashboard` - Main portal/dashboard page
- `account_summary` - My Account page
- `payment` - Make a Payment page
- `post_transaction` - Request Draw page
- `applications` - My Applications page
- `documents` - Documents & Statements page
- `update_profile` - My Profile page
- `save_note` - Notes page
- `contact_us` - Contact Support page
- `esignature` - E-Signature page

