# E-Signature and Related Endpoints Analysis

## E-Signature Endpoints

### 1. `/api/v1/Account/SaveSignatures` (POST)
**Status:** ✅ API method exists in `class-wptran-api-client.php`
**Purpose:** Save electronic signatures for documents
**Request Parameters:**
- `signaturesData` (array of eSignatureData objects) - **REQUIRED**
  - `documentId` (integer, required)
  - `eSignatureText` (string, min 3 chars, required) - The signature text/name
  - `eSignatureIPAddress` (string, required) - User's IP address
  - `eSignatureDate` (datetime, required) - When signature was made
  - `eSignatureId` (integer, optional) - If updating existing signature
  - `eSignatureOrderNo` (integer, optional) - Order of signature if multiple
- `paymentMethodID` (integer, optional) - Payment method ID if signing payment-related docs
- `isMilitaryPersonnel` (boolean, optional) - Military status flag

**Response:**
- Standard response with status, transactionId, etc.

**Usage:** Typically called after user views documents and needs to sign them.

---

### 2. `/api/v1/Account/GetDocuments` (POST)
**Status:** ✅ Already implemented
**Purpose:** Get documents that may require signatures
**Returns:**
- `documentsData` array with `DocumentData` objects containing:
  - `documentId` (integer)
  - `documentTitle` (string)
  - `documentText` (string) - Full document text
  - `eSigCount` (integer) - Number of signatures required
  - `signaturesData` (array) - Existing signatures if any
  - `languageCode` (string)

**Key Field:** `requiresESignature` in `AccountHeaderData` indicates if account needs signatures

---

## Payment Types & Bank Account Endpoints

### 3. `/api/v1/Account/GetPayment` (POST)
**Status:** ✅ Already implemented
**Purpose:** Get payment information including available payment methods
**Request Parameters:**
- `paymentDate` (datetime, required)
- `paymentModeCode` (string, 1 char, required) - 'A' for ACH, 'C' for Card
- `deletePendingTransactions` (boolean, optional)

**Returns:**
- `bankAccounts` array with `BankAccountData`:
  - `accountID` (integer)
  - `accountNumber` (string) - Masked account number
  - `routingNumber` (string) - Bank routing number
  - `accountTypeCode` (string) - 'C' for Checking, 'S' for Savings
  - `accountTypeDescription` (string) - Human-readable type
- `pendingACHTransactions` array
- `pendingCardTransactions` array
- Payment amounts, dates, limits, etc.

---

### 4. `/api/v1/Account/PostPayment` (POST)
**Status:** ✅ Already implemented
**Purpose:** Submit a payment
**Request Parameters:**
- `paymentModeCode` (string, 1 char, required) - 'A' for ACH, 'C' for Card
- `paymentTypeCode` (string, 1 char, required)
- `postPayments` (array, required) - Payment details
- **For Bank Account:**
  - `routingNumber` (string, max 9 chars, optional)
  - `accountNumber` (string, max 17 chars, optional)
  - `accountTypeCode` (string, 1 char, optional) - 'C' or 'S'
- **For Card:**
  - `cardNumber` (string, max 19 chars, optional)
  - `cardExpirationDate` (datetime, optional)
  - `cardVerificationCode` (string, max 4 chars, optional)
- `updateBankAccount` (boolean, optional) - Save bank account for future use
- `customerInfo` (AccountProfileData, optional)

---

## Military Information

### 5. `AccountPreferenceData` Schema
**Used in:** UpdateProfile, GetSummary response
**Fields:**
- `isMilitaryPersonnel` (boolean, nullable) - Military status
- `allowMarketingEmails` (boolean, nullable)
- `allowMarketingCalls` (boolean, nullable)
- `allowMarketingTexts` (boolean, nullable)
- `allowServicingTexts` (boolean, nullable)

**Endpoint:** `/api/v1/Account/UpdateProfile` (POST)
**Status:** ✅ Already implemented
**Usage:** Can update `preferences.isMilitaryPersonnel` via UpdateProfile

---

## Applications Endpoint Status

### 6. `/api/v1/Applications` (GET)
**Status:** ⚠️ Endpoint exists but backend returns "Not Yet Implemented"
**Note:** The endpoint is defined in the API spec, but the backend implementation may not be complete. The response shows:
```json
{
  "status": false,
  "statusDescription": "Not Yet Implemented.",
  "applications": null
}
```

This suggests the endpoint exists but the backend feature is not yet active.

---

## E-Signature Page Requirements

Based on the API spec, an eSignature page should:

1. **Get Documents** that require signatures
   - Check `accountHeader.requiresESignature` flag
   - Call `GetDocuments` to get documents needing signatures
   - Display documents with `eSigCount` showing how many signatures needed

2. **Display Document Text**
   - Show full `documentText` from `DocumentData`
   - Show existing signatures if any in `signaturesData` array

3. **Collect Signatures**
   - For each document requiring signature:
     - Collect signature text (user's name)
     - Capture IP address
     - Set signature date
     - Include documentId

4. **Handle Payment Method** (if applicable)
   - If signing payment-related documents, may need `paymentMethodID`
   - Can get from `GetPayment` response

5. **Handle Military Status**
   - Check/update `isMilitaryPersonnel` flag
   - Can be part of signature submission

6. **Submit Signatures**
   - Call `SaveSignatures` with array of signature objects
   - Handle response and show success/error

---

## Implementation Plan for E-Signature Page

1. **Create eSignature page** in admin settings
2. **Add API method** (already exists: `save_signatures`)
3. **Add AJAX handler** for `wptran_save_signatures`
4. **Create frontend page** that:
   - Checks if signatures are required
   - Fetches documents needing signatures
   - Displays document text
   - Provides signature input fields
   - Collects IP address automatically
   - Submits signatures
5. **Integrate with Documents page** - Link to eSignature page when signatures needed
6. **Handle payment method selection** if needed
7. **Handle military status** checkbox

