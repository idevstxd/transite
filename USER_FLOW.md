# User Flow Documentation

## Complete Application Flow

Based on the user journey, here's the complete flow we're implementing:

### 1. **Apply** (Gravity Forms Submission)
- User fills out application form
- Form includes: Personal info, Income, Banking info
- **Status**: ✅ Implemented
- **Location**: Gravity Forms (external)
- **Action**: Submits to `/portal/processing/?entry_id=X`

### 2. **Processing Page** (Public - No Auth Required)
- Shows spinner and "Processing your application..." message
- JavaScript automatically processes application via AJAX
- Calls `ProcessExpressApplication` API endpoint
- **Status**: ✅ Implemented
- **Location**: `/portal/processing/`
- **Next**: Redirects based on API response

### 3. **Loan Amount Adjustment** (To Be Built)
- If approved, show pre-approval screen with loan amount slider
- User can adjust requested loan amount
- **Status**: ⚠️ **TODO - Not Yet Implemented**
- **Location**: New route `/portal/adjust-loan-amount/` (or similar)
- **Next**: After adjustment, proceed to e-signature

### 4. **E-Signature Page** (Public - No Auth Required)
- User signs loan documents electronically
- Documents loaded via `appl_no` and `document_id` from URL
- **Status**: ✅ Implemented (public access enabled)
- **Location**: `/portal/e-signature/?appl_no=X&document_id=Y`
- **Next**: After signing, redirect to account creation

### 5. **Create Account** (To Be Built)
- User creates password for their account
- Requires: Email, DOB, Last 4 of SSN, Password
- **Status**: ⚠️ **TODO - Not Yet Implemented**
- **Location**: New route `/portal/create-account/` (or similar)
- **Next**: After account creation, redirect to login

### 6. **Login** (Existing)
- User logs in with email and password
- **Status**: ✅ Implemented
- **Location**: `/portal/` (dashboard - shows login if not authenticated)
- **Next**: After login, redirect to dashboard

### 7. **Dashboard** (Authenticated)
- User sees their account dashboard
- Can access: My Account, Payments, Documents, etc.
- **Status**: ✅ Implemented
- **Location**: `/portal/`

---

## Current Implementation Status

### ✅ Completed
- [x] Processing page (public, virtual route)
- [x] E-signature page (public, virtual route)
- [x] Gravity Forms integration
- [x] Application submission API call
- [x] Public access for processing and e-signature
- [x] Spinner/loader animation on processing page

### ⚠️ To Be Built
- [ ] Loan amount adjustment slider/page
- [ ] Account creation page
- [ ] Flow integration between steps

---

## Public vs Authenticated Routes

### Public Routes (No Auth Required)
- `/portal/` - Dashboard (shows login form if not authenticated)
- `/portal/processing/` - Processing page
- `/portal/e-signature/` - E-signature page

### Authenticated Routes (Auth Required)
- `/portal/my-account/` - Account summary
- `/portal/make-payment/` - Make payment
- `/portal/request-draw/` - Request draw
- `/portal/my-applications/` - Applications
- `/portal/documents/` - Documents
- `/portal/my-profile/` - Profile
- `/portal/notes/` - Notes
- `/portal/contact-support/` - Contact support

---

## API Endpoints Used

### Public Flow (No Auth)
1. `ProcessExpressApplication` - Submit application (may work without auth for new customers)
2. `GetDocuments` - Get documents for signature (may require auth - needs testing)
3. `SaveSignatures` - Save e-signatures (may require auth - needs testing)

### Authenticated Flow
- All other endpoints require authentication

---

## Next Steps

1. **Test public flow** - Verify processing and e-signature work without authentication
2. **Build loan adjustment page** - Create slider interface for adjusting loan amount
3. **Build account creation page** - Create password setup form
4. **Integrate flow** - Connect all steps together
5. **Handle API auth requirements** - If API requires auth for public endpoints, we may need to:
   - Create temporary session tokens
   - Or modify API calls to work without auth
   - Or authenticate users automatically after application submission

