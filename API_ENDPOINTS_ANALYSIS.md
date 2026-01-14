# API Endpoints Analysis for Loan & Payments Dashboard

## Overview
This document analyzes the Merchant Platform API endpoints and recommends which functions should be included in a comprehensive loan and payments dashboard for users.

## Current Implementation Status

### ✅ Already Implemented
- **Account History** (`/api/v1/Account/GetAccountHistory`) - Page exists
- **Payment** (`/api/v1/Account/GetPayment`, `/api/v1/Account/PostPayment`) - Page exists
- **Documents** (`/api/v1/Account/GetDocuments`) - Page exists
- **Get Summary** (`/api/v1/Account/GetSummary`) - API method exists, but no dedicated page
- **Update Profile** (`/api/v1/Account/UpdateProfile`) - API method exists, but no dedicated page

---

## Recommended Endpoints for Dashboard

### 🔴 HIGH PRIORITY - Core Dashboard Features

#### 1. **Account Summary Dashboard** (`/api/v1/Account/GetSummary`)
**Status:** API method exists, needs page
**Purpose:** Main dashboard overview page
**Data Provided:**
- Account profile (name, email, phone, address)
- Account header (balance, credit limit, available credit, next payment date, min payment)
- Bank account info
- Employer/payroll info
- Recent transactions
- Recent statements
- Account configuration (loan limits, draw amounts)
- Pending transactions
- Payment schedule information

**Recommended Page:** "My Account" or "Dashboard"
**Shortcode:** `[wptran_account_summary]`

---

#### 2. **Post Transaction (Draw/Advance)** (`/api/v1/Account/PostTransaction`)
**Status:** Not implemented
**Purpose:** Allow users to request a loan draw/advance
**Request Parameters:**
- `transactionAmount` (required)
- `transactionDate` (required)
- `transactionCode` (required)
- `isSameDay` (optional boolean)

**Recommended Page:** "Request Draw" or "Get Cash Advance"
**Shortcode:** `[wptran_post_transaction]`
**Integration:** Can be added to Account Summary page as a quick action

---

#### 3. **Get Transaction Details** (`/api/v1/Account/GetTransaction`)
**Status:** Not implemented
**Purpose:** View detailed information about a specific transaction
**Request Parameters:**
- `transactinId` (UUID, required)

**Recommended Page:** Transaction detail modal/page
**Shortcode:** `[wptran_transaction_detail]`
**Integration:** Click on transaction in history to view details

---

#### 4. **Applications Management** (`/api/v1/Applications`)
**Status:** Not implemented
**Purpose:** View and manage loan applications
**Endpoints:**
- `GET /api/v1/Applications` - Get all applications
- `POST /api/v1/Applications` - Update application (change requested draw amount)
- `POST /api/v1/Applications/void` - Void an application

**Recommended Page:** "My Applications"
**Shortcode:** `[wptran_applications]`
**Features:**
- List all applications with status
- View application details
- Update requested amount
- Void applications (with reason)

---

#### 5. **Update Profile** (`/api/v1/Account/UpdateProfile`)
**Status:** API method exists, needs dedicated page
**Purpose:** Allow users to update their profile information
**Updateable Fields:**
- Email (required)
- Mobile number
- Phone number
- Preferences (marketing opt-ins, etc.)

**Recommended Page:** "My Profile" or "Account Settings"
**Shortcode:** `[wptran_update_profile]`
**Note:** Currently only email, phone, and preferences can be updated via API

---

### 🟡 MEDIUM PRIORITY - Enhanced Features

#### 6. **Save Note** (`/api/v1/Account/SaveNote`)
**Status:** Not implemented
**Purpose:** Allow users to save notes about their account
**Request Parameters:**
- `note` (required, min 3 characters)
- `isUrgent` (optional boolean)

**Recommended Page:** "Notes" or integrated into Account Summary
**Shortcode:** `[wptran_save_note]`
**Integration:** Can be a widget on dashboard or a dedicated page

---

#### 7. **Contact Us** (`/api/v1/Account/ContactUs`)
**Status:** Not implemented
**Purpose:** Allow users to contact support
**Request Parameters:**
- `firstName` (required)
- `lastName` (required)
- `contactEmail` (required)
- `contactPhone` (optional)
- `messageCategory` (required)
- `messageBody` (required)

**Recommended Page:** "Contact Support" or "Help"
**Shortcode:** `[wptran_contact_us]`

---

#### 8. **Save Signatures** (`/api/v1/Account/SaveSignatures`)
**Status:** Not implemented
**Purpose:** E-signature functionality for documents
**Request Parameters:**
- `signaturesData` (array of signature objects)
- `paymentMethodID` (integer)
- `isMilitaryPersonnel` (boolean)

**Recommended Page:** Integrated into Documents or Payment flow
**Shortcode:** `[wptran_save_signatures]`
**Integration:** Typically used during document signing or payment setup

---

### 🟢 LOW PRIORITY - Advanced Features

#### 9. **Process Express Application** (`/api/v1/Account/ProcessExpressApplication`)
**Status:** Not implemented
**Purpose:** Quick application processing
**Request Parameters:**
- `customerInfo` (AccountProfileData)
- `bankAccountInfo` (BankAccountData)
- `payrollInfo` (EmployerPayrollData)
- `applicationInfo` (NewApplicationData)

**Recommended Page:** "Apply Now" or "Quick Application"
**Shortcode:** `[wptran_express_application]`
**Note:** This is for new customers applying for loans

---

#### 10. **Process Application** (`/api/v1/Account/ProcessApplication`)
**Status:** Not implemented
**Purpose:** Full application processing with extensive data
**Request Parameters:**
- Complex `DOSvcRequest` object with customer, bank, employer, references, and application data

**Recommended Page:** "Full Application"
**Shortcode:** `[wptran_process_application]`
**Note:** This is a comprehensive application form for new customers

---

#### 11. **Validate Account** (`/api/v1/Account/Validate`)
**Status:** Not implemented
**Purpose:** Validate customer SSN before registration/login
**Request Parameters:**
- `custSSN` (query parameter)

**Recommended Page:** Integrated into registration/login flow
**Shortcode:** Not needed (backend validation)

---

## Recommended Dashboard Structure

### Main Dashboard (Account Summary)
- **Page:** "My Account" or "Dashboard"
- **Endpoint:** `/api/v1/Account/GetSummary`
- **Features:**
  - Account overview (balance, credit limit, available credit)
  - Next payment information
  - Quick actions (Make Payment, Request Draw)
  - Recent transactions
  - Recent statements
  - Payment schedule preview

### Navigation Menu Structure
1. **Dashboard** (Account Summary)
2. **My Applications** (Applications management)
3. **Make Payment** (Payment page - exists)
4. **Request Draw** (Post Transaction)
5. **Account History** (Account History - exists)
6. **Documents** (Documents - exists)
7. **My Profile** (Update Profile)
8. **Contact Support** (Contact Us)

---

## Implementation Recommendations

### Phase 1: Essential Dashboard Features
1. ✅ Account Summary page (GetSummary)
2. ✅ Post Transaction page (Request Draw)
3. ✅ Applications page (View/Manage applications)
4. ✅ Update Profile page (Profile management)

### Phase 2: Enhanced User Experience
5. ✅ Save Note functionality
6. ✅ Contact Us page
7. ✅ Transaction detail view

### Phase 3: Advanced Features
8. ✅ Express Application (for new customers)
9. ✅ Full Application (for new customers)
10. ✅ E-signature integration

---

## Configuration Requirements

Each endpoint should be:
1. **Automatically configured** with page creation
2. **Configurable page dropdowns** in admin settings
3. **Shortcode-based** for flexibility
4. **Protected pages** requiring authentication
5. **Responsive design** for mobile/desktop

---

## API Endpoints Summary Table

| Endpoint | Method | Priority | Status | Page Needed | Shortcode |
|----------|--------|----------|--------|-------------|-----------|
| `/api/v1/Account/GetSummary` | POST | HIGH | ✅ API Exists | ✅ Yes | `[wptran_account_summary]` |
| `/api/v1/Account/PostTransaction` | POST | HIGH | ❌ Missing | ✅ Yes | `[wptran_post_transaction]` |
| `/api/v1/Account/GetTransaction` | POST | HIGH | ❌ Missing | ⚠️ Modal | `[wptran_transaction_detail]` |
| `/api/v1/Applications` | GET | HIGH | ❌ Missing | ✅ Yes | `[wptran_applications]` |
| `/api/v1/Applications` | POST | HIGH | ❌ Missing | ✅ Yes | (same page) |
| `/api/v1/Applications/void` | POST | HIGH | ❌ Missing | ✅ Yes | (same page) |
| `/api/v1/Account/UpdateProfile` | POST | HIGH | ✅ API Exists | ✅ Yes | `[wptran_update_profile]` |
| `/api/v1/Account/SaveNote` | POST | MEDIUM | ❌ Missing | ✅ Yes | `[wptran_save_note]` |
| `/api/v1/Account/ContactUs` | POST | MEDIUM | ❌ Missing | ✅ Yes | `[wptran_contact_us]` |
| `/api/v1/Account/SaveSignatures` | POST | MEDIUM | ❌ Missing | ⚠️ Integrated | `[wptran_save_signatures]` |
| `/api/v1/Account/ProcessExpressApplication` | POST | LOW | ❌ Missing | ✅ Yes | `[wptran_express_application]` |
| `/api/v1/Account/ProcessApplication` | POST | LOW | ❌ Missing | ✅ Yes | `[wptran_process_application]` |
| `/api/v1/Account/Validate` | POST | LOW | ❌ Missing | ❌ No | (backend only) |

---

## Next Steps

1. **Implement missing API methods** in `class-wptran-api-client.php`
2. **Create admin settings** for new page configurations
3. **Add shortcodes** in `class-wptran-frontend.php`
4. **Create frontend JavaScript** handlers in `assets/js/frontend.js`
5. **Style pages** in `assets/css/frontend.css`
6. **Add AJAX handlers** in `class-wptran-ajax.php`

