# Transite

Bring the entire Tran LMS customer experience to Wordpress.

A WordPress plugin that integrates with the Dev Platform API (https://dev-platform-webapi.tdcapp.com) using JWT-based authentication. This plugin provides a proof of concept for WordPress capabilities in handling secured REST APIs, authenticated user sessions, and dynamic API-driven content.

## Features

### Core Functionality

1. **JWT Token Management**
   - Secure token storage using WordPress encryption
   - Token expiration handling
   - Automatic token refresh capabilities

2. **API Flows Implemented**
   - Create Merchant Token
   - Customer Login
   - Get Customer Summary
   - Update Customer Profile
   - Customer Logout

3. **Session Management**
   - WordPress-native session handling
   - Session validation and expiration checks
   - Secure session storage

4. **Access Control**
   - Protected page functionality
   - Authentication checks
   - Unauthorized access prevention

5. **Database Tables**
   - Custom configuration table for merchant-specific settings
   - Logging table for sensitive and non-sensitive logs
   - Token storage table with encryption

## Installation

1. Upload the `wptran` folder to `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Navigate to **Transite > Settings** to configure the plugin

## Configuration

### Required Settings

1. **API Base URL**: Set to `https://dev-platform-webapi.tdcapp.com` (default)
2. **Default Merchant ID**: Your merchant ID from the Dev Platform
3. **Merchant Secret**: (Optional) Your merchant secret for token creation - **check API documentation** to confirm if this is required for your API configuration
4. **Login Page**: Select a page where the login form will be displayed
5. **Protected Pages**: Select pages that require authentication

**Note**: The merchant secret may not be required depending on your API configuration. Please refer to the Dev Platform API Swagger documentation (https://dev-platform-webapi.tdcapp.com/swagger/index.html) to confirm the exact requirements for the `/api/merchant/token` endpoint.

### Optional Settings

- **Redirect After Login**: URL to redirect users after successful login (defaults to home page)

## Usage

### Shortcodes

#### Login Form
```
[wptran_login]
```
Displays a login form. If user is already logged in, shows logout option.

#### Customer Summary
```
[wptran_customer_summary]
```
Displays customer summary information (requires authentication).

#### Customer Profile
```
[wptran_customer_profile]
```
Displays a form to update customer profile (requires authentication).

#### Logout Button
```
[wptran_logout]
```
Displays a logout button (only visible when logged in).

### Protected Pages

1. Go to **Transite > Settings**
2. Select pages that should require authentication
3. Unauthorized users will be redirected to the login page

## Database Tables

The plugin creates three custom database tables:

1. **wp_wptran_config**: Stores merchant-specific configuration
2. **wp_wptran_logs**: Stores API requests, responses, and errors
3. **wp_wptran_tokens**: Stores encrypted JWT tokens

## Security Considerations

### Token Storage
- Tokens are encrypted using WordPress salts
- Tokens are stored in both database (hashed) and transients (encrypted) for performance
- Expired tokens are automatically cleaned up

### Session Lifecycle
- Sessions are validated on each protected page access
- Token expiration is checked before API requests
- Sessions are cleared on logout

### API Error Handling
- All API errors are logged to the database
- User-friendly error messages are displayed
- Sensitive information is not exposed in error messages

## Logging

The plugin logs all API requests and responses:

- **Log Types**: `api_request`, `api_response`, `api_error`
- **Log Levels**: `info`, `error`, `warning`, `success`
- **Sensitive Logs**: Can be marked as sensitive for additional protection

View logs in **Transite > Logs**

## Validation Questions Answered

### Can WordPress maintain its own database tables?

**Yes.** The plugin creates custom database tables for:
- **Configuration**: Lightweight merchant-specific configuration storage
- **Logging**: Both sensitive and non-sensitive logs per merchant site

### What constraints or risks exist?

**Token Storage:**
- Tokens are encrypted but stored in database and transients
- Consider using WordPress object cache for production
- Tokens expire based on API response

**Session Lifecycle:**
- WordPress doesn't have built-in session management
- Plugin uses PHP sessions which may not scale well for high-traffic sites
- Consider implementing WordPress user meta or custom session handlers for production

**API Error Handling:**
- All errors are logged for debugging
- User-facing errors are sanitized
- Network timeouts are handled gracefully

## Development Notes

### File Structure
```
wptran/
├── wptran.php (Main plugin file)
├── includes/
│   ├── class-wptran-database.php
│   ├── class-wptran-api-client.php
│   ├── class-wptran-session.php
│   ├── class-wptran-auth.php
│   ├── class-wptran-admin.php
│   ├── class-wptran-frontend.php
│   └── class-wptran-ajax.php
├── assets/
│   ├── js/
│   │   ├── frontend.js
│   │   └── admin.js
│   └── css/
│       ├── frontend.css
│       └── admin.css
└── README.md
```

### API Endpoints Used

Based on the Dev Platform API Swagger documentation:

- `POST /api/merchant/token` - Create merchant token (merchant secret may be optional - check API docs)
- `POST /api/customer/login` - Customer login
- `GET /api/customer/summary` - Get customer summary
- `PUT /api/customer/profile` - Update customer profile
- `POST /api/customer/logout` - Customer logout

**Important**: Please refer to the actual API documentation at https://dev-platform-webapi.tdcapp.com/swagger/index.html to confirm:
- Whether merchant secret is required for token creation
- Exact request/response formats
- Required authentication headers
- Token expiration times

## Requirements

- WordPress 5.0 or higher
- PHP 7.2 or higher
- OpenSSL extension (recommended for token encryption)

## License

GPL v2 or later

## Support

For issues or questions, please refer to the Dev Platform API documentation:
https://dev-platform-webapi.tdcapp.com/swagger/index.html

