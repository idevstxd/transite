# Endpoint Mapping for Functional Requirements

## Document Loader/Initial Page - Optional Loan Slider
**Status:** ⚠️ **PARTIAL**
- **Available:**
  - `/api/v1/Account/GetSummary` - Get account info, available credit, pre-approved amounts
  - `/api/v1/Applications` (GET) - Get existing applications
- **Missing:**
  - No specific endpoint for loan slider/amount selection
  - No endpoint to calculate loan amounts dynamically

## Login Page
**Status:** ✅ **AVAILABLE**
- `/api/v1/Auth/Login` - Customer login

## Create Password Page
**Status:** ✅ **AVAILABLE**
- `/api/v1/Auth/Register` - Create account/password

## 2FA on Account Creation - Optional
**Status:** ✅ **AVAILABLE**
- `/api/v1/Communications/SendSMSOTP` - Send OTP code
- `/api/v1/Communications/VerifySMSOTP` - Verify OTP code
- `/api/v1/Communications/PinDelivery` - Alternative PIN delivery
- `/api/v1/Auth/ValidateEmail` - Check if 2FA is enabled (returns `twoFactorAuthenticationEnabled`)

## Reset Password Page
**Status:** ✅ **AVAILABLE**
- `/api/v1/Auth/ResetPassword` - Initiate password reset
- `/api/v1/Auth/ValidateToken` - Validate reset token
- `/api/v1/Auth/UpdatePassword` or `/api/v1/Auth/ChangePassword` - Set new password

## 2FA on Password Reset - Optional
**Status:** ✅ **AVAILABLE**
- `/api/v1/Communications/SendSMSOTP` - Send OTP code
- `/api/v1/Communications/VerifySMSOTP` - Verify OTP code

## Esig Page
**Status:** ✅ **AVAILABLE**
- `/api/v1/Account/GetDocuments` - Get documents requiring signature
- `/api/v1/Account/SaveSignatures` - Save electronic signatures

## Electronic Consent Section
**Status:** ✅ **AVAILABLE**
- Part of `/api/v1/Account/SaveSignatures` request

## Marketing Preferences Section
**Status:** ✅ **AVAILABLE**
- `/api/v1/Account/UpdateProfile` - Update `preferences.allowMarketingEmails`, `allowMarketingCalls`, `allowMarketingTexts`

## Best Time To Call (BTTC) Section
**Status:** ❌ **MISSING**
- No endpoint found for storing/retrieving best time to call preferences

## Auto Origination Section - When Eligible
**Status:** ✅ **AVAILABLE**
- `/api/v1/Account/GetSummary` - Check eligibility (`preApprovedAmount`, `isEligibleForDraw`)
- `/api/v1/Account/ProcessExpressApplication` - Process application
- `/api/v1/Applications` (POST) - Update application with `requestedDrawAmount`

## VIP Auto Origination Eligible Process - Optional
**Status:** ✅ **AVAILABLE**
- `/api/v1/Account/GetSummary` - Check VIP status (`vipLevelCode`, `vipLevelDescription`)
- `/api/v1/Account/ProcessExpressApplication` - Process VIP application

## NEW Auto Origination Eligible Process - Optional
**Status:** ✅ **AVAILABLE**
- `/api/v1/Account/ProcessExpressApplication` - Process new application

## New AO Esig Process for Email Verification - Optional
**Status:** ✅ **AVAILABLE**
- `/api/v1/Auth/ValidateEmail` - Verify email
- `/api/v1/Communications/SendEmail` - Send verification email
- `/api/v1/Account/GetDocuments` - Get documents
- `/api/v1/Account/SaveSignatures` - Save signatures

## New AO Esig Process for SMS Verification - Optional
**Status:** ✅ **AVAILABLE**
- `/api/v1/Communications/SendSMSOTP` - Send SMS OTP
- `/api/v1/Communications/VerifySMSOTP` - Verify SMS OTP
- `/api/v1/Account/GetDocuments` - Get documents
- `/api/v1/Account/SaveSignatures` - Save signatures

## Disbursement Methods Section
**Status:** ⚠️ **PARTIAL**
- **Available:**
  - `/api/v1/Account/GetSummary` - Get bank account info (`bankAccountInfo`)
  - `/api/v1/Account/PostPayment` - Can specify payment method
- **Missing:**
  - No specific endpoint to configure/update disbursement methods
  - No endpoint to get available disbursement options

## Real Time Funding - Optional
**Status:** ❌ **MISSING**
- No endpoint found for real-time funding configuration or status

## Same Day Funding
**Status:** ⚠️ **PARTIAL**
- `/api/v1/Account/PostTransaction` - Has `isSameDay` parameter
- `/api/v1/Account/GetSummary` - Returns `accountConfig.allowSameDayACH`
- **Missing:**
  - No specific endpoint to configure same-day funding preferences

## Payment Methods Section
**Status:** ✅ **AVAILABLE**
- `/api/v1/Account/GetPayment` - Get payment options and bank accounts
- `/api/v1/Account/PostPayment` - Submit payment with method selection
- `/api/v1/Account/GetSummary` - Get bank account info

## 2nd Repayment Option - Paper Check
**Status:** ⚠️ **PARTIAL**
- `/api/v1/Account/GetSummary` - Returns `applicationFlags.isPaperCheckConfirmed`
- **Missing:**
  - No specific endpoint to enable/configure paper check as repayment option

## Military Service Section
**Status:** ✅ **AVAILABLE**
- `/api/v1/Account/SaveSignatures` - Has `isMilitaryPersonnel` parameter
- `/api/v1/Account/UpdateProfile` - Can update `preferences.isMilitaryPersonnel` (via `additionalFields`)

## Electronic Signature Box
**Status:** ✅ **AVAILABLE**
- `/api/v1/Account/SaveSignatures` - Save signature with `eSignatureText`, `eSignatureIPAddress`, `eSignatureDate`

## Accepts Esig Page
**Status:** ✅ **AVAILABLE**
- `/api/v1/Account/SaveSignatures` - Save signatures
- `/api/v1/Account/GetDocuments` - Get documents that need signatures

## My Account Page
**Status:** ✅ **AVAILABLE**
- `/api/v1/Account/GetSummary` - Get all account information
- Content based on customer status available in response (`accountHeader.loanStatusCode`, `isDelinquent`, `isChargeoff`, etc.)

## VIP Loan Application Section
**Status:** ✅ **AVAILABLE**
- `/api/v1/Account/GetSummary` - Check VIP status
- `/api/v1/Account/ProcessExpressApplication` - Process VIP application

## Pending Payment Arrangements on Past Due Accounts Section
**Status:** ✅ **AVAILABLE**
- `/api/v1/Account/GetPayment` - Returns `pendingACHTransactions`, `pendingCardTransactions`, `outstandingPayments`
- `/api/v1/Account/GetSummary` - Returns `pendingETransactions`

## Bank Modification Section
**Status:** ⚠️ **PARTIAL**
- `/api/v1/Account/PostPayment` - Has `updateBankAccount` parameter and bank account fields
- **Missing:**
  - No dedicated endpoint for bank account modification outside of payment context

## Loan Modification Section
**Status:** ❌ **MISSING**
- No endpoint found for loan modification requests

## Settlement Payment Portal
**Status:** ❌ **MISSING**
- No endpoint found for settlement payment processing

## Loan Details Page
**Status:** ✅ **AVAILABLE**
- `/api/v1/Account/GetSummary` - Get loan details
- `/api/v1/Account/GetAccountHistory` - Get loan history
- `/api/v1/Account/GetDocuments` - Get current loan documents

## Current Loan Document
**Status:** ✅ **AVAILABLE**
- `/api/v1/Account/GetDocuments` - Get documents with `pdfOnly` parameter

## Good Standing: N Status Payment Portal
**Status:** ✅ **AVAILABLE**
- `/api/v1/Account/GetPayment` - Get payment options
- `/api/v1/Account/PostPayment` - Submit payment
- Payment type, method, date all supported

## Review and Authorize Screen
**Status:** ✅ **AVAILABLE**
- `/api/v1/Account/GetPayment` - Get payment details for review
- `/api/v1/Account/PostPayment` - Submit authorized payment

## Payment Confirmation Screen
**Status:** ✅ **AVAILABLE**
- `/api/v1/Account/PostPayment` - Returns `postedPayments` with confirmation details

## Past Due: N+R Status or C Status
**Status:** ✅ **AVAILABLE**
- `/api/v1/Account/GetPayment` - Returns payment info including past due amounts
- `/api/v1/Account/GetSummary` - Returns `accountHeader.pastDueAmount`, `isDelinquent`
- `/api/v1/Account/PostPayment` - Submit payment for past due accounts

## Preferences Page
**Status:** ✅ **AVAILABLE**
- `/api/v1/Account/UpdateProfile` - Update all preference fields

## Email Address Section
**Status:** ✅ **AVAILABLE**
- `/api/v1/Account/UpdateProfile` - Update `custEmail`

## Marketing Emails Section
**Status:** ✅ **AVAILABLE**
- `/api/v1/Account/UpdateProfile` - Update `preferences.allowMarketingEmails`

## Phone Number(s) Section
**Status:** ✅ **AVAILABLE**
- `/api/v1/Account/UpdateProfile` - Update `mobileNumber`, `phoneNumber`

## Electronic Consent
**Status:** ✅ **AVAILABLE**
- Part of `/api/v1/Account/SaveSignatures` process

## SMS Agreement
**Status:** ⚠️ **PARTIAL**
- `/api/v1/Account/UpdateProfile` - Update `preferences.allowServicingTexts`
- **Missing:**
  - No specific endpoint for SMS agreement terms/acceptance

## Privacy Policy
**Status:** ❌ **MISSING**
- No endpoint found for privacy policy acceptance/acknowledgment

## Marketing Calls & Text Messaging Section
**Status:** ✅ **AVAILABLE**
- `/api/v1/Account/UpdateProfile` - Update `preferences.allowMarketingCalls`, `preferences.allowMarketingTexts`

## Limit Privacy Sharing Section
**Status:** ❌ **MISSING**
- No endpoint found for privacy sharing preferences/limits

---

## Summary

### ✅ Fully Available (28 requirements)
- Login, Create Password, 2FA, Reset Password, Esig, Marketing Preferences, Auto Origination, VIP Processes, Email/SMS Verification, Military Service, Electronic Signature, My Account, VIP Loan Application, Pending Payments, Loan Details, Payment Portal, Review/Authorize, Payment Confirmation, Preferences, Email, Phone Numbers, Marketing Calls/Texts

### ⚠️ Partially Available (7 requirements)
- Document Loader/Loan Slider (needs amount calculation)
- Disbursement Methods (can view, but limited configuration)
- Same Day Funding (can use, but no dedicated config)
- Paper Check (flag exists, but no enable endpoint)
- Bank Modification (only via payment context)
- SMS Agreement (preference exists, but no terms endpoint)
- Current Loan Document (available, but may need filtering)

### ❌ Missing Endpoints (5 requirements)
1. **Best Time To Call (BTTC)** - No endpoint for storing/retrieving preferred call times
2. **Real Time Funding** - No endpoint for real-time funding configuration
3. **Loan Modification** - No endpoint for loan modification requests
4. **Settlement Payment Portal** - No endpoint for settlement payment processing
5. **Privacy Policy** - No endpoint for privacy policy acceptance
6. **Limit Privacy Sharing** - No endpoint for privacy sharing limits

---

## Recommendations

1. **For Missing Endpoints:** These may need to be added to the API or handled through:
   - Client-side storage (for BTTC)
   - Admin configuration (for Privacy Policy)
   - Contact/Support flow (for Loan Modification, Settlement)

2. **For Partially Available:** Consider:
   - Using `GetSummary` and `GetPayment` responses to build loan slider
   - Using `PostPayment` with `updateBankAccount=true` for bank modifications
   - Using `applicationFlags.isPaperCheckConfirmed` to track paper check preference

3. **Additional Useful Endpoints:**
   - `/api/v1/Account/ContactUs` - For support/help
   - `/api/v1/Account/Validate` - To check if customer exists before registration
   - `/api/v1/Auth/VerifyIdentity` - For identity verification
   - `/api/v1/Communications/Trust` - For phone number trust/verification
   - `/api/v1/Iovations/Config` and `/api/v1/Iovations/Process` - For fraud detection

