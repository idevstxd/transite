# Gravity Forms Integration Guide

The Transite plugin includes a Gravity Forms integration that automatically processes form submissions and redirects users to the e-signature page when an application is approved.

## How It Works

1. **Form Submission**: When a Gravity Forms form is submitted, the plugin intercepts the submission
2. **Data Mapping**: Form fields are mapped to the API request format
3. **API Call**: The application is submitted to `/api/v1/Account/ProcessExpressApplication`
4. **Response Handling**: 
   - If approved with `documentID`: Redirects to e-signature page
   - If approved without `documentID`: Redirects to dashboard
   - If denied: Redirects to denial page with reasons

## Configuration

### 1. Set the Form ID

By default, the plugin hooks into Gravity Forms form ID `4`. To change this, add to your theme's `functions.php` or a custom plugin:

```php
update_option('wptran_application_form_id', YOUR_FORM_ID);
```

### 2. Map Form Fields

The plugin currently maps fields based on the FirstLook form structure. You'll need to adjust the field IDs in `includes/class-wptran-gravity-forms.php` to match your form.

**Current Field Mapping (based on FirstLook form):**
- Field 1: First Name
- Field 2: Last Name
- Field 3: Date of Birth
- Field 5.1: Address Line 1
- Field 5.2: Address Line 2
- Field 5.3: City
- Field 5.4: State
- Field 5.5: ZIP
- Field 6: Home Phone
- Field 9: Employment Type
- Field 11: Work Phone
- Field 14: Pay Frequency
- Field 16: Last Pay Date
- Field 17: Next Pay Date
- Field 18: Second Pay Date
- Field 25: Email
- Field 29: SSN (last 4 only)
- Field 31: Requested Loan Amount
- Field 34: Mobile Phone
- Field 36: Employer Name
- Field 37: Monthly Income
- Field 39: Bank Routing Number
- Field 40: Bank Account Number
- Field 48: Pay Type (Direct Deposit/Paper Check)
- Field 57: Account Type (Checking/Savings)

**To customize:** Edit the `map_entry_to_application_data()` method in `includes/class-wptran-gravity-forms.php` and change the field IDs (e.g., `$get_field('1')` to `$get_field('YOUR_FIELD_ID')`).

## Authentication

**Important:** The `/api/v1/Account/ProcessExpressApplication` endpoint requires authentication. The plugin will:

1. Check if the user is already authenticated via Transite
2. If authenticated, use their existing token
3. If not authenticated, the API call may fail

**Options:**
- Require users to log in before submitting the form
- Or modify the integration to authenticate users first (using email/SSN validation)

## Response Handling

### Approved Application with Document ID

If the API returns `documentID`, the user is redirected to:
```
/portal/e-signature/?appl_no=12345&document_id=678&return_url=/thank-you/
```

### Approved Application without Document ID

If `isApproved: true` but no `documentID`, redirects to dashboard.

### Denied Application

If the API returns `denialReasons`, denial reasons are stored in session and user is redirected to `/application-denied/`.

## Customization

### Change Return URL After Signing

Edit line 93 in `includes/class-wptran-gravity-forms.php`:

```php
'return_url' => home_url('/your-custom-page/')
```

### Handle Denial Page

Create a page at `/application-denied/` and display denial reasons:

```php
$denial_reasons = WP_Tran_Session::get('application_denial_reasons');
if ($denial_reasons) {
    foreach ($denial_reasons as $reason) {
        echo '<p>' . esc_html($reason['description']) . '</p>';
    }
}
```

## Testing

1. Ensure Gravity Forms is active
2. Ensure Transite plugin is configured with API credentials
3. Submit a test form
4. Check WordPress debug log for any errors
5. Verify redirect to e-signature page

## Troubleshooting

- **No redirect happening**: Check that form ID matches `wptran_application_form_id` setting
- **API errors**: Check WordPress debug log and API logs in Transite admin
- **Field mapping issues**: Verify field IDs in `map_entry_to_application_data()` match your form
- **Authentication errors**: Ensure user is logged in or modify to handle unauthenticated submissions

