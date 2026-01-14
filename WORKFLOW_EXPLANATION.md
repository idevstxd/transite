# Application Submission Workflow

## ✅ Current Implementation: Processing Page Pattern (Like FirstLook)

**What happens now:**

1. **User submits form** → Gravity Forms processes submission
2. **Immediate redirect** → Redirects to `/processing/?entry_id=X` (form data saved to transient)
3. **Processing page loads** → Shows "Processing your application..." with spinner
4. **JavaScript polls** → Makes AJAX call to process application
5. **API call happens** → In background via AJAX to `ProcessExpressApplication`
6. **Redirect when ready** → Based on response:
   - ✅ **Approved with documentID** → Redirects to `/portal/e-signature/?appl_no=X&document_id=Y`
   - ✅ **Approved without documentID** → Redirects to `/portal/` (dashboard)
   - ❌ **Denied** → Redirects to `/application-denied/` (with denial reasons in session)
   - ⚠️ **Error** → Redirects to `/application-error/`

**Pros:**
- ✅ Better user experience with loading indicator
- ✅ Non-blocking (doesn't freeze browser)
- ✅ Can handle timeouts gracefully
- ✅ Shows progress to user
- ✅ Matches FirstLook pattern you're familiar with

**Setup Required:**
- Create a WordPress page with slug `processing` (or update the code to use a different slug)


## What Happens for Each Scenario

### ✅ Approved Application

**If `documentID` is returned:**
```
Redirect → /portal/e-signature/?appl_no=12345&document_id=678&return_url=/thank-you/
```
- User signs documents
- After signing, redirects to `/thank-you/`

**If approved but no `documentID`:**
```
Redirect → /portal/ (dashboard)
```
- Application approved, no signatures needed
- User sees dashboard

### ❌ Denied Application

```
Redirect → /application-denied/
```
- Denial reasons stored in session
- Display them on the denial page

### ⚠️ Error

```
Redirect → /application-error/
```
- API call failed
- Show error message

---

## Testing Steps

1. **Submit a test form** with valid data
2. **Watch the redirect** - should go to e-signature if approved
3. **Check browser console** for any JavaScript errors
4. **Check WordPress debug log** for API errors
5. **Check Transite admin logs** for API request/response details

---

## Setup Instructions

### 1. Create Processing Page

Create a WordPress page with:
- **Title**: "Processing"
- **Slug**: `processing` (must match exactly)
- **Content**: Can be empty - JavaScript will inject the status message

### 2. Create Denial Page (Optional)

Create a page at `/application-denied/` to display denial reasons:

```php
<?php
$denial_reasons = WP_Tran_Session::get('application_denial_reasons');
if ($denial_reasons) {
    echo '<h2>Application Denied</h2>';
    echo '<ul>';
    foreach ($denial_reasons as $reason) {
        echo '<li>' . esc_html($reason['description']) . '</li>';
    }
    echo '</ul>';
}
?>
```

### 3. Create Error Page (Optional)

Create a page at `/application-error/` for error handling.

### 4. Test the Flow

1. Submit a test form
2. Should redirect to `/processing/`
3. See "Processing your application..." message
4. Wait for API response
5. Get redirected based on result

## What Happens for Each Scenario

### ✅ Approved Application

**If `documentID` is returned:**
```
Redirect → /portal/e-signature/?appl_no=12345&document_id=678&return_url=/thank-you/
```
- User signs documents
- After signing, redirects to `/thank-you/`

**If approved but no `documentID`:**
```
Redirect → /portal/ (dashboard)
```
- Application approved, no signatures needed
- User sees dashboard

### ❌ Denied Application

```
Redirect → /application-denied/
```
- Denial reasons stored in session
- Display them on the denial page

### ⚠️ Error

```
Redirect → /application-error/
```
- API call failed
- Show error message

