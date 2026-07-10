<?php
/**
 * Frontend Handler
 * Handles frontend display, shortcodes, and scripts
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_Tran_Frontend {
    
    /**
     * Track processed page IDs to prevent duplicate injections
     */
    private static $processed_pages = array();
    
    /**
     * Constructor
     */
    public function __construct() {
        // Store instance globally for layout system to access
        global $wp_tran_frontend_instance;
        $wp_tran_frontend_instance = $this;
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_shortcode('wptran_login', array($this, 'login_shortcode'));
        add_shortcode('wptran_customer_summary', array($this, 'customer_summary_shortcode'));
        add_shortcode('wptran_customer_profile', array($this, 'customer_profile_shortcode'));
        add_shortcode('wptran_logout', array($this, 'logout_shortcode'));
        
        // Dashboard shortcodes
        add_shortcode('wptran_account_history', array($this, 'account_history_shortcode'));
        add_shortcode('wptran_payment', array($this, 'payment_shortcode'));
        add_shortcode('wptran_documents', array($this, 'documents_shortcode'));
        add_shortcode('wptran_account_summary', array($this, 'account_summary_shortcode'));
        add_shortcode('wptran_post_transaction', array($this, 'post_transaction_shortcode'));
        add_shortcode('wptran_applications', array($this, 'applications_shortcode'));
        add_shortcode('wptran_update_profile', array($this, 'update_profile_shortcode'));
        add_shortcode('wptran_contact_us', array($this, 'contact_us_shortcode'));
        
        // Navigation shortcode
        add_shortcode('wptran_navigation', array($this, 'navigation_shortcode'));
        add_shortcode('wptran_apply_lead', array($this, 'apply_lead_shortcode'));
        
        // Automatically inject login form on login page
        add_filter('the_content', array($this, 'maybe_inject_login_form'), 20);
        
        // Main dashboard layout system - replaces all shortcode-based injection
        add_filter('the_content', array($this, 'apply_dashboard_layout'), 5);
        
        // Add body class for navigation positioning
        add_filter('body_class', array($this, 'add_navigation_body_class'));
        add_filter('body_class', array($this, 'add_portal_test_mode_body_class'));
    }
    
    /**
     * Add body class when navigation is left-aligned
     */
    public function add_navigation_body_class($classes) {
        // Only on single pages
        if (!is_page()) {
            return $classes;
        }
        
        // Only if user is authenticated
        if (!WP_Tran_Session::is_authenticated()) {
            return $classes;
        }
        
        // Check if auto-navigation is enabled
        if (get_option('wptran_auto_navigation', '1') !== '1') {
            return $classes;
        }
        
        $position_raw = get_option('wptran_navigation_position', 'left');
        $position = is_string($position_raw) ? strtolower(trim($position_raw)) : 'left';
        if ($position !== 'left') {
            return $classes;
        }
        
        // Add class when on a portal route (virtual URL like /portal/my-profile)
        $portal_route = get_query_var('wptran_route');
        if (!empty($portal_route) && $portal_route !== 'apply') {
            $classes[] = 'wptran-nav-left';
            return $classes;
        }
        
        // Get all dashboard page IDs
        $dashboard_page_ids = array(
            get_option('wptran_dashboard_page_id'),
            get_option('wptran_account_summary_page_id'),
            get_option('wptran_account_history_page_id'),
            get_option('wptran_payment_page_id'),
            get_option('wptran_post_transaction_page_id'),
            get_option('wptran_applications_page_id'),
            get_option('wptran_documents_page_id'),
            get_option('wptran_update_profile_page_id'),
            get_option('wptran_contact_us_page_id')
        );
        $dashboard_page_ids = array_filter($dashboard_page_ids);
        
        $current_page_id = get_queried_object_id();
        
        // Only add class on dashboard pages
        if (in_array($current_page_id, $dashboard_page_ids)) {
            $classes[] = 'wptran-nav-left';
        }
        
        return $classes;
    }

    /**
     * Add body class for portal nav mode (production vs test).
     */
    public function add_portal_test_mode_body_class($classes) {
        if (!WP_Tran_Routes::is_portal_route() || get_query_var('wptran_route') === 'apply') {
            return $classes;
        }

        if (!WP_Tran_Session::is_authenticated()) {
            return $classes;
        }

        $classes[] = WP_Tran_Layout::is_test_mode()
            ? 'wptran-portal-test-nav'
            : 'wptran-portal-production-nav';

        return $classes;
    }
    
    /**
     * Automatically inject login form on login page if shortcode not present
     * NOTE: Login is now handled by dashboard page, but keeping this for backward compatibility
     */
    public function maybe_inject_login_form($content) {
        // Only on single pages
        if (!is_page()) {
            return $content;
        }
        
        // Check if this is the dashboard page (which now serves as login)
        $dashboard_page_id = get_option('wptran_dashboard_page_id');
        if ($dashboard_page_id && get_queried_object_id() == $dashboard_page_id) {
            // Dashboard page handles login via render_dashboard_content, so skip here
            return $content;
        }
        
        // Check if this is the old login page (for backward compatibility)
        $login_page_id = get_option('wptran_login_page_id');
        if (!$login_page_id || get_queried_object_id() != $login_page_id) {
            return $content;
        }
        
        // Check if shortcode is already in content
        if (has_shortcode($content, 'wptran_login')) {
            return $content;
        }
        
        // Inject login form at the end of content
        $login_form = $this->login_shortcode(array());
        return $content . $login_form;
    }
    
    /**
     * Automatically inject customer summary on protected pages if shortcode not present
     * NOTE: This is disabled - dashboard pages have their own specific shortcodes
     */
    public function maybe_inject_customer_summary($content) {
        // DISABLED: Dashboard pages have their own specific shortcodes
        // This was causing duplication with dashboard shortcodes
        return $content;
        
        // Only on single pages
        if (!is_page()) {
            return $content;
        }
        
        // Only if user is authenticated
        if (!WP_Tran_Session::is_authenticated()) {
            return $content;
        }
        
        // Get all dashboard page IDs to exclude them
        $dashboard_page_ids = array(
            get_option('wptran_account_summary_page_id'),
            get_option('wptran_account_history_page_id'),
            get_option('wptran_payment_page_id'),
            get_option('wptran_post_transaction_page_id'),
            get_option('wptran_applications_page_id'),
            get_option('wptran_documents_page_id'),
            get_option('wptran_update_profile_page_id'),
            get_option('wptran_contact_us_page_id')
        );
        $dashboard_page_ids = array_filter($dashboard_page_ids); // Remove empty values
        
        $current_page_id = get_queried_object_id();
        
        // Don't inject on dashboard pages - they have their own shortcodes
        if (in_array($current_page_id, $dashboard_page_ids)) {
            return $content;
        }
        
        // Check if this is a protected page
        $protected_pages = get_option('wptran_protected_pages', array());
        
        if (empty($protected_pages) || !in_array($current_page_id, $protected_pages)) {
            return $content;
        }
        
        // Check if shortcode is already in content
        if (has_shortcode($content, 'wptran_customer_summary')) {
            return $content;
        }
        
        // Check if any dashboard shortcode is already present (don't duplicate)
        $dashboard_shortcodes = array(
            'wptran_account_summary',
            'wptran_account_history',
            'wptran_payment',
            'wptran_post_transaction',
            'wptran_applications',
            'wptran_documents',
            'wptran_update_profile',
            'wptran_contact_us'
        );
        
        foreach ($dashboard_shortcodes as $shortcode) {
            if (has_shortcode($content, $shortcode)) {
                return $content; // Don't inject if dashboard shortcode is present
            }
        }
        
        // Inject customer summary at the end of content
        $summary = $this->customer_summary_shortcode(array());
        return $content . $summary;
    }
    
    /**
     * Apply dashboard layout - unified system that replaces shortcode injection
     */
    public function apply_dashboard_layout($content) {
        return WP_Tran_Layout::apply_layout($content);
    }
    
    /**
     * Render methods for direct HTML output (no shortcodes)
     */
    public function render_dashboard_content() {
        // If not authenticated, show login form instead
        if (!WP_Tran_Session::is_authenticated()) {
            return $this->login_shortcode(array());
        }
        
        ob_start();
        ?>
        <div class="wptran-dashboard">
            <div class="wptran-loading"><?php _e('Loading dashboard...', 'wptran'); ?></div>
            <div class="wptran-dashboard-content" style="display: none;"></div>
            
            <!-- Loan Slider Section (Optional) -->
            <div class="wptran-loan-slider-section" style="display: none;">
                <h3><?php _e('Adjust Loan Amount', 'wptran'); ?></h3>
                <div class="wptran-loan-slider-wrapper">
                    <input type="range" class="wptran-loan-slider" min="0" max="0" step="100" value="0">
                    <div class="wptran-loan-amount-display">$0</div>
                </div>
            </div>
            
            <!-- VIP Loan Application Section -->
            <div class="wptran-vip-loan-section"></div>
            
            <!-- Pending Payment Arrangements Section -->
            <div class="wptran-pending-payments-section"></div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function render_account_summary_content() {
        if (!WP_Tran_Auth::require_auth()) {
            return '<p>' . __('You must be logged in to view account summary.', 'wptran') . '</p>';
        }
        
        ob_start();
        ?>
        <div class="wptran-account-combined">
            <!-- Account Summary Section -->
            <div class="wptran-account-summary-section">
                <div class="wptran-account-summary">
                    <div class="wptran-loading"><?php _e('Loading account summary...', 'wptran'); ?></div>
                    <div class="wptran-summary-content" style="display: none;"></div>
                </div>
            </div>
            
            <!-- Account History Section -->
            <div class="wptran-account-history-section">
                <div class="wptran-account-history">
                    <div class="wptran-loading"><?php _e('Loading account history...', 'wptran'); ?></div>
                    <div class="wptran-history-content" style="display: none;"></div>
                </div>
            </div>
            
            <!-- VIP Loan Application Section -->
            <div class="wptran-vip-loan-section"></div>
            
            <!-- Pending Payment Arrangements Section -->
            <div class="wptran-pending-payments-section"></div>
            
            <!-- Bank Modification Section -->
            <div class="wptran-bank-modification-section">
                <h3><?php _e('Bank Account Information', 'wptran'); ?></h3>
                <form id="wptran-bank-modification-form" class="wptran-form">
                    <div class="wptran-form-group">
                        <label for="routing_number"><?php _e('Routing Number', 'wptran'); ?> *</label>
                        <input type="text" id="routing_number" name="routing_number" maxlength="9" pattern="[0-9]{9}" required>
                    </div>
                    <div class="wptran-form-group">
                        <label for="account_number"><?php _e('Account Number', 'wptran'); ?> *</label>
                        <input type="text" id="account_number" name="account_number" maxlength="17" required>
                    </div>
                    <div class="wptran-form-group">
                        <label for="account_type"><?php _e('Account Type', 'wptran'); ?> *</label>
                        <select id="account_type" name="account_type" required>
                            <option value=""><?php _e('Select Account Type', 'wptran'); ?></option>
                            <option value="C"><?php _e('Checking', 'wptran'); ?></option>
                            <option value="S"><?php _e('Savings', 'wptran'); ?></option>
                        </select>
                    </div>
                    <div class="wptran-message"></div>
                    <button type="submit" class="wptran-submit-btn"><?php _e('Update Bank Account', 'wptran'); ?></button>
                </form>
            </div>
            
            <!-- Reset Password Section -->
            <div class="wptran-reset-password-section">
                <h3><?php _e('Password Management', 'wptran'); ?></h3>
                <p><?php _e('Need to change your password? Click the button below to reset it.', 'wptran'); ?></p>
                <a href="<?php echo esc_url(WP_Tran_Routes::get_route_url('reset_password')); ?>" class="wptran-button wptran-reset-password-btn"><?php _e('Reset Password', 'wptran'); ?></a>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function render_account_history_content() {
        // Account history removed - redirect to account summary
        return $this->render_account_summary_content();
    }
    
    public function render_payment_content() {
        if (!WP_Tran_Auth::require_auth()) {
            return '<p>' . __('You must be logged in to make a payment.', 'wptran') . '</p>';
        }
        
        ob_start();
        ?>
        <div class="wptran-payment">
            <div class="wptran-loading"><?php _e('Loading payment form...', 'wptran'); ?></div>
            <div class="wptran-payment-content" style="display: none;"></div>
            
            <!-- Paper Check Repayment Option -->
            <div class="wptran-paper-check-option" style="display: none;">
                <label>
                    <input type="checkbox" name="paper_check_confirmed">
                    <?php _e('I would like to receive paper checks as a repayment option', 'wptran'); ?>
                </label>
            </div>
            
            <!-- Same Day Funding Option -->
            <div class="wptran-same-day-funding" style="display: none;">
                <label>
                    <input type="checkbox" name="same_day_funding">
                    <?php _e('Enable Same Day Funding (if available)', 'wptran'); ?>
                </label>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function render_post_transaction_content() {
        if (!WP_Tran_Auth::require_auth()) {
            return '<p>' . __('You must be logged in to request a draw.', 'wptran') . '</p>';
        }
        
        ob_start();
        ?>
        <div class="wptran-post-transaction">
            <div class="wptran-loading"><?php _e('Loading...', 'wptran'); ?></div>
            <div class="wptran-post-transaction-content" style="display: none;"></div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function render_applications_content() {
        if (!WP_Tran_Auth::require_auth()) {
            return '<p>' . __('You must be logged in to view applications.', 'wptran') . '</p>';
        }
        
        ob_start();
        ?>
        <div class="wptran-applications">
            <div class="wptran-loading"><?php _e('Loading applications...', 'wptran'); ?></div>
            <div class="wptran-applications-content" style="display: none;"></div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function render_documents_content() {
        if (!WP_Tran_Auth::require_auth()) {
            return '<p>' . __('You must be logged in to view documents.', 'wptran') . '</p>';
        }
        
        // Try to get application number from session or account summary
        $appl_no = '';
        $customer_data = WP_Tran_Session::get('customer_data');
        if ($customer_data) {
            // Try multiple possible locations
            if (isset($customer_data['applicationNumber'])) {
                $appl_no = $customer_data['applicationNumber'];
            } elseif (isset($customer_data['applNo'])) {
                $appl_no = $customer_data['applNo'];
            }
        }
        
        ob_start();
        ?>
        <div class="wptran-documents" data-applNo="<?php echo esc_attr($appl_no); ?>" data-pdf-only="false">
            <div class="wptran-loading"><?php _e('Loading documents...', 'wptran'); ?></div>
            <div class="wptran-documents-content" style="display: none;"></div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function render_update_profile_content() {
        if (!WP_Tran_Auth::require_auth()) {
            return '<p>' . __('You must be logged in to update your profile.', 'wptran') . '</p>';
        }
        
        ob_start();
        ?>
        <div class="wptran-update-profile">
            <div class="wptran-loading"><?php _e('Loading profile...', 'wptran'); ?></div>
            <div class="wptran-profile-content" style="display: none;"></div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function render_save_note_content() {
        if (!WP_Tran_Auth::require_auth()) {
            return '<p>' . __('You must be logged in to save notes.', 'wptran') . '</p>';
        }
        
        ob_start();
        ?>
        <div class="wptran-save-note">
            <div class="wptran-note-content"></div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function render_contact_us_content() {
        if (!WP_Tran_Auth::require_auth()) {
            return '<p>' . __('You must be logged in to contact support.', 'wptran') . '</p>';
        }
        
        ob_start();
        ?>
        <div class="wptran-contact-us">
            <div class="wptran-contact-content"></div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render eSignature content
     */
    public function render_esignature_content() {
        // E-signature is public - users sign before creating account
        // No auth check needed
        
        ob_start();
        ?>
        <div class="wptran-esignature">
            <div class="wptran-esignature-content">
                <div class="wptran-loading"><?php _e('Loading...', 'wptran'); ?></div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render loan details page content
     */
    public function render_loan_details_content() {
        if (!WP_Tran_Auth::require_auth()) {
            return '<p>' . __('You must be logged in to view loan details.', 'wptran') . '</p>';
        }
        
        ob_start();
        ?>
        <div class="wptran-loan-details">
            <div class="wptran-loan-details-header">
                <h2><?php _e('Loan Details', 'wptran'); ?></h2>
            </div>
            
            <!-- Current Loan Document Section -->
            <div class="wptran-loan-document-section">
                <h3><?php _e('Current Loan Document', 'wptran'); ?></h3>
                <div class="wptran-documents" data-pdf-only="true">
                    <div class="wptran-loading"><?php _e('Loading loan documents...', 'wptran'); ?></div>
                    <div class="wptran-documents-content" style="display: none;"></div>
                </div>
            </div>
            
            <!-- Payment Portal Section (based on loan status) -->
            <div class="wptran-loan-payment-portal-section">
                <div class="wptran-loading"><?php _e('Loading payment information...', 'wptran'); ?></div>
                <div class="wptran-payment-portal-content" style="display: none;"></div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render processing page content
     */
    public function render_processing_content() {
        // Processing page doesn't require auth (user might not be logged in yet)
        ob_start();
        ?>
        <div class="wptran-processing-container">
            <div class="wptran-spinner"></div>
            <p class="wptran-processing-message">Processing your application...</p>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render document loader page content (loan amount adjustment)
     */
    public function render_document_loader_content() {
        // Document loader is public - users adjust loan amount before signing
        // No auth check needed
        $pending_appl_no = WP_Tran_Session::get('pending_applNo');
        $pending_document_id = WP_Tran_Session::get('pending_document_id');
        $data_attrs = '';
        if ( ! empty( $pending_appl_no ) ) {
            $data_attrs .= ' data-appl-no="' . esc_attr( $pending_appl_no ) . '"';
        }
        if ( ! empty( $pending_document_id ) ) {
            $data_attrs .= ' data-document-id="' . esc_attr( $pending_document_id ) . '"';
        }
        
        ob_start();
        ?>
        <div class="wptran-document-loader">
            <div class="wptran-document-loader-content">
                <div class="wptran-loading"><?php _e('Loading...', 'wptran'); ?></div>
                <div class="wptran-loan-slider-section" style="display: none;"<?php echo $data_attrs; ?>>
                    <div class="wptran-pre-approval-message"></div>
                    <div class="wptran-slider-instructions">
                        <p><?php _e('Use the slider to adjust your requested loan amount.', 'wptran'); ?></p>
                        <p><?php _e('If you don\'t want to make any changes, just tap to proceed.', 'wptran'); ?></p>
                    </div>
                    <div class="wptran-loan-slider-wrapper">
                        <div class="wptran-slider-labels">
                            <span class="wptran-slider-min">$0</span>
                            <span class="wptran-slider-max">$0</span>
                        </div>
                        <input type="range" class="wptran-loan-slider" min="0" max="0" step="100" value="0">
                        <div class="wptran-loan-amount-display">
                            <span class="wptran-label"><?php _e('Requested Loan Amount:', 'wptran'); ?></span>
                            <span class="wptran-amount">$0</span>
                        </div>
                    </div>
                    <div class="wptran-proceed-button-wrapper">
                        <button type="button" class="wptran-proceed-btn wptran-submit-btn"><?php _e('Proceed With This Amount', 'wptran'); ?></button>
                    </div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render application error page content
     */
    public function render_application_error_content() {
        ob_start();
        ?>
        <div class="wptran-error-page">
            <div class="wptran-error-icon">⚠️</div>
            <h2>Application Error</h2>
            <p>We encountered an error processing your application. Please try again or contact support for assistance.</p>
            <div class="wptran-error-actions">
                <a href="<?php echo esc_url(home_url('/')); ?>" class="wptran-button">Return to Home</a>
                <a href="<?php echo esc_url(WP_Tran_Routes::get_route_url('contact_us')); ?>" class="wptran-button">Contact Support</a>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render application denied page content
     */
    public function render_application_denied_content() {
        $denial_reasons = WP_Tran_Session::get('application_denial_reasons');
        
        ob_start();
        ?>
        <div class="wptran-denied-page">
            <div class="wptran-denied-icon">❌</div>
            <h2>Application Denied</h2>
            <p>We're sorry, but your application could not be approved at this time.</p>
            
            <?php if ($denial_reasons && is_array($denial_reasons) && !empty($denial_reasons)) : ?>
                <div class="wptran-denial-reasons">
                    <h3>Reason(s):</h3>
                    <ul>
                        <?php foreach ($denial_reasons as $reason) : ?>
                            <li><?php echo esc_html(isset($reason['description']) ? $reason['description'] : (is_string($reason) ? $reason : 'Unknown reason')); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <div class="wptran-denied-actions">
                <a href="<?php echo esc_url(home_url('/')); ?>" class="wptran-button">Return to Home</a>
                <a href="<?php echo esc_url(WP_Tran_Routes::get_route_url('contact_us')); ?>" class="wptran-button">Contact Support</a>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render create password page content
     */
    public function render_create_password_content() {
        // Public page - no auth required
        ob_start();
        ?>
        <div class="wptran-create-password">
            <div class="wptran-create-password-form">
                <form id="wptran-create-password-form" class="wptran-form">
                    <div class="wptran-form-group">
                        <label for="email"><?php _e('Email Address', 'wptran'); ?> *</label>
                        <input type="email" id="email" name="email" required>
                    </div>

                    <div class="wptran-form-group">
                        <label for="dob"><?php _e('Date of Birth', 'wptran'); ?> *</label>
                        <input type="date" id="dob" name="dob" required>
                    </div>

                    <div class="wptran-form-group">
                        <label for="cust_ssn"><?php _e('Last 4 of SSN', 'wptran'); ?> *</label>
                        <input type="text" id="cust_ssn" name="cust_ssn" maxlength="4" pattern="[0-9]{4}" inputmode="numeric" required>
                    </div>
                    
                    <div class="wptran-form-group">
                        <label for="password"><?php _e('Password', 'wptran'); ?> *</label>
                        <input type="password" id="password" name="password" required minlength="8" maxlength="20">
                        <small><?php _e('8-20 chars, with uppercase, lowercase, number, and special character. No spaces.', 'wptran'); ?></small>
                    </div>
                    
                    <div class="wptran-form-group">
                        <label for="confirm_password"><?php _e('Confirm Password', 'wptran'); ?> *</label>
                        <input type="password" id="confirm_password" name="confirm_password" required minlength="8">
                    </div>
                    
                    <div class="wptran-form-group">
                        <label for="first_name"><?php _e('First Name', 'wptran'); ?></label>
                        <input type="text" id="first_name" name="first_name">
                    </div>
                    
                    <div class="wptran-form-group">
                        <label for="last_name"><?php _e('Last Name', 'wptran'); ?></label>
                        <input type="text" id="last_name" name="last_name">
                    </div>
                    
                    <div class="wptran-2fa-section" style="display: none;">
                        <h4><?php _e('Two-Factor Authentication', 'wptran'); ?></h4>
                        <div class="wptran-form-group">
                            <label for="phone_number_2fa"><?php _e('Phone Number', 'wptran'); ?></label>
                            <input type="tel" id="phone_number_2fa" name="phone_number_2fa" maxlength="10">
                        </div>
                        <button type="button" id="wptran-send-otp-btn" class="wptran-button"><?php _e('Send OTP Code', 'wptran'); ?></button>
                        <div class="wptran-form-group" style="display: none;" id="wptran-otp-verify-group">
                            <label for="otp_code"><?php _e('Enter OTP Code', 'wptran'); ?></label>
                            <input type="text" id="otp_code" name="otp_code" maxlength="6">
                            <button type="button" id="wptran-verify-otp-btn" class="wptran-button"><?php _e('Verify OTP', 'wptran'); ?></button>
                        </div>
                    </div>
                    
                    <div class="wptran-message"></div>
                    <button type="submit" class="wptran-submit-btn"><?php _e('Create Account', 'wptran'); ?></button>
                </form>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render reset password page content
     */
    public function render_reset_password_content() {
        // Public page - no auth required
        ob_start();
        ?>
        <div class="wptran-reset-password">
            <div class="wptran-reset-password-form">
                <form id="wptran-reset-password-form" class="wptran-form">
                    <div class="wptran-form-group">
                        <label for="reset_email"><?php _e('Email Address', 'wptran'); ?> *</label>
                        <input type="email" id="reset_email" name="email" required>
                    </div>
                    
                    <div class="wptran-form-group">
                        <label for="last4_ssn"><?php _e('Last 4 digits of SSN (optional)', 'wptran'); ?></label>
                        <input type="text" id="last4_ssn" name="last4_ssn" maxlength="4" pattern="[0-9]{4}">
                    </div>
                    
                    <div class="wptran-form-group">
                        <label for="date_of_birth"><?php _e('Date of Birth (optional)', 'wptran'); ?></label>
                        <input type="date" id="date_of_birth" name="date_of_birth">
                    </div>
                    
                    <div class="wptran-2fa-section" style="display: none;">
                        <h4><?php _e('Two-Factor Authentication', 'wptran'); ?></h4>
                        <div class="wptran-form-group">
                            <label for="reset_phone_number_2fa"><?php _e('Phone Number', 'wptran'); ?></label>
                            <input type="tel" id="reset_phone_number_2fa" name="phone_number_2fa" maxlength="10">
                        </div>
                        <button type="button" id="wptran-reset-send-otp-btn" class="wptran-button"><?php _e('Send OTP Code', 'wptran'); ?></button>
                        <div class="wptran-form-group" style="display: none;" id="wptran-reset-otp-verify-group">
                            <label for="reset_otp_code"><?php _e('Enter OTP Code', 'wptran'); ?></label>
                            <input type="text" id="reset_otp_code" name="otp_code" maxlength="6">
                            <button type="button" id="wptran-reset-verify-otp-btn" class="wptran-button"><?php _e('Verify OTP', 'wptran'); ?></button>
                        </div>
                    </div>
                    
                    <div class="wptran-message"></div>
                    <button type="submit" class="wptran-submit-btn"><?php _e('Send Reset Link', 'wptran'); ?></button>
                </form>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render validate token page content (for password reset)
     */
    public function render_validate_token_content() {
        // Public page - no auth required
        $token = isset($_GET['token']) ? sanitize_text_field($_GET['token']) : '';
        
        ob_start();
        ?>
        <div class="wptran-validate-token">
            <?php if (empty($token)) : ?>
                <div class="wptran-error-message">
                    <p><?php _e('No token provided. Please use the link from your email.', 'wptran'); ?></p>
                    <a href="<?php echo esc_url(WP_Tran_Routes::get_route_url('reset_password')); ?>" class="wptran-button"><?php _e('Request New Reset Link', 'wptran'); ?></a>
                </div>
            <?php else : ?>
                <div class="wptran-update-password-form">
                    <form id="wptran-update-password-form" class="wptran-form">
                        <input type="hidden" id="reset_token" name="token" value="<?php echo esc_attr($token); ?>">
                        
                        <div class="wptran-form-group">
                            <label for="update_email"><?php _e('Email Address', 'wptran'); ?> *</label>
                            <input type="email" id="update_email" name="email" required>
                        </div>
                        
                        <div class="wptran-form-group">
                            <label for="new_password"><?php _e('New Password', 'wptran'); ?> *</label>
                            <input type="password" id="new_password" name="password" required minlength="6">
                            <small><?php _e('Password must be at least 6 characters long.', 'wptran'); ?></small>
                        </div>
                        
                        <div class="wptran-form-group">
                            <label for="confirm_new_password"><?php _e('Confirm New Password', 'wptran'); ?> *</label>
                            <input type="password" id="confirm_new_password" name="confirm_password" required minlength="6">
                        </div>
                        
                        <div class="wptran-message"></div>
                        <button type="submit" class="wptran-submit-btn"><?php _e('Update Password', 'wptran'); ?></button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * OLD METHOD - Kept for backward compatibility but replaced by apply_dashboard_layout
     * @deprecated
     */
    public function maybe_inject_navigation($content) {
        // Only on single pages
        if (!is_page()) {
            return $content;
        }
        
        // Only if user is authenticated
        if (!WP_Tran_Session::is_authenticated()) {
            return $content;
        }
        
        // Check if auto-navigation is enabled
        if (get_option('wptran_auto_navigation', '1') !== '1') {
            return $content;
        }
        
        $current_page_id = get_queried_object_id();
        
        // Get all dashboard page IDs
        $dashboard_page_ids = array(
            get_option('wptran_account_summary_page_id'),
            get_option('wptran_account_history_page_id'),
            get_option('wptran_payment_page_id'),
            get_option('wptran_post_transaction_page_id'),
            get_option('wptran_applications_page_id'),
            get_option('wptran_documents_page_id'),
            get_option('wptran_update_profile_page_id'),
            get_option('wptran_contact_us_page_id')
        );
        $dashboard_page_ids = array_filter($dashboard_page_ids); // Remove empty values
        
        // Only inject on dashboard pages
        if (!in_array($current_page_id, $dashboard_page_ids)) {
            return $content;
        }
        
        // Check if navigation shortcode is already in content
        global $post;
        $raw_content = '';
        if ($post && isset($post->post_content)) {
            $raw_content = $post->post_content;
        }
        
        // If navigation shortcode is already present, don't inject
        if (stripos($raw_content, '[wptran_navigation]') !== false || has_shortcode($raw_content, 'wptran_navigation')) {
            return $content;
        }
        
        // Inject navigation at the beginning
        $navigation = $this->navigation_shortcode(array());
        $position = get_option('wptran_navigation_position', 'top');
        
        // If left position, wrap content in a container
        // The wrapper will be positioned via CSS using body class
        if ($position === 'left') {
            return '<div class="wptran-page-wrapper">' . $navigation . '<div class="wptran-page-content">' . $content . '</div></div>';
        } else {
            // Top position - just prepend navigation
            return $navigation . $content;
        }
    }
    
    /**
     * Automatically inject dashboard content on their respective pages
     * Only injects if shortcode is not already present in page content
     */
    public function maybe_inject_dashboard_shortcodes($content) {
        // Only on single pages
        if (!is_page()) {
            return $content;
        }
        
        // Only if user is authenticated
        if (!WP_Tran_Session::is_authenticated()) {
            return $content;
        }
        
        $current_page_id = get_queried_object_id();
        
        // Prevent processing the same page multiple times
        if (in_array($current_page_id, self::$processed_pages)) {
            return $content;
        }
        
        // Get the raw post content to check if shortcode is already present
        global $post;
        $raw_content = '';
        if ($post && isset($post->post_content)) {
            $raw_content = $post->post_content;
        }
        
        // Mark this page as processed
        self::$processed_pages[] = $current_page_id;
        
        // Account History Page
        $account_history_page_id = get_option('wptran_account_history_page_id');
        if ($account_history_page_id && $current_page_id == $account_history_page_id) {
            // Only inject if shortcode is not in raw content
            if (stripos($raw_content, '[wptran_account_history]') === false && !has_shortcode($raw_content, 'wptran_account_history')) {
                $content .= $this->account_history_shortcode(array());
            }
        }
        
        // Payment Page
        $payment_page_id = get_option('wptran_payment_page_id');
        if ($payment_page_id && $current_page_id == $payment_page_id) {
            // Only inject if shortcode is not in raw content
            if (stripos($raw_content, '[wptran_payment]') === false && !has_shortcode($raw_content, 'wptran_payment')) {
                $content .= $this->payment_shortcode(array());
            }
        }
        
        // Documents Page
        $documents_page_id = get_option('wptran_documents_page_id');
        if ($documents_page_id && $current_page_id == $documents_page_id) {
            // Only inject if shortcode is not in raw content
            if (stripos($raw_content, '[wptran_documents]') === false && !has_shortcode($raw_content, 'wptran_documents')) {
                $content .= $this->documents_shortcode(array());
            }
        }
        
        // Account Summary Page
        $account_summary_page_id = get_option('wptran_account_summary_page_id');
        if ($account_summary_page_id && $current_page_id == $account_summary_page_id) {
            // Only inject if shortcode is not in raw content
            if (stripos($raw_content, '[wptran_account_summary]') === false && !has_shortcode($raw_content, 'wptran_account_summary')) {
                $content .= $this->account_summary_shortcode(array());
            }
        }
        
        // Post Transaction Page
        $post_transaction_page_id = get_option('wptran_post_transaction_page_id');
        if ($post_transaction_page_id && $current_page_id == $post_transaction_page_id) {
            // Only inject if shortcode is not in raw content
            if (stripos($raw_content, '[wptran_post_transaction]') === false && !has_shortcode($raw_content, 'wptran_post_transaction')) {
                $content .= $this->post_transaction_shortcode(array());
            }
        }
        
        // Applications Page
        $applications_page_id = get_option('wptran_applications_page_id');
        if ($applications_page_id && $current_page_id == $applications_page_id) {
            // Only inject if shortcode is not in raw content
            if (stripos($raw_content, '[wptran_applications]') === false && !has_shortcode($raw_content, 'wptran_applications')) {
                $content .= $this->applications_shortcode(array());
            }
        }
        
        // Update Profile Page
        $update_profile_page_id = get_option('wptran_update_profile_page_id');
        if ($update_profile_page_id && $current_page_id == $update_profile_page_id) {
            // Only inject if shortcode is not in raw content
            if (stripos($raw_content, '[wptran_update_profile]') === false && !has_shortcode($raw_content, 'wptran_update_profile')) {
                $content .= $this->update_profile_shortcode(array());
            }
        }
        
        // Contact Us Page
        $contact_us_page_id = get_option('wptran_contact_us_page_id');
        if ($contact_us_page_id && $current_page_id == $contact_us_page_id) {
            // Only inject if shortcode is not in raw content
            if (stripos($raw_content, '[wptran_contact_us]') === false && !has_shortcode($raw_content, 'wptran_contact_us')) {
                $content .= $this->contact_us_shortcode(array());
            }
        }
        
        return $content;
    }
    
    /**
     * Enqueue scripts and styles
     */
    public function enqueue_scripts() {
        if (WP_Tran_Routes::get_current_route_type() === 'apply') {
            return;
        }
        wp_enqueue_script(
            'wptran-frontend',
            WPTRAN_PLUGIN_URL . 'assets/js/frontend.js',
            array('jquery'),
            WPTRAN_VERSION,
            true
        );
        
        wp_enqueue_style(
            'wptran-frontend',
            WPTRAN_PLUGIN_URL . 'assets/css/frontend.css',
            array(),
            WPTRAN_VERSION
        );
        
        // Add inline CSS for portal max-width
        $portal_max_width = get_option('wptran_portal_max_width', '1400px');
        $inline_root = WP_Tran_Theme_Colors::get_root_css();
        if (!empty($portal_max_width)) {
            $inline_root .= "\n:root { --wptran-portal-max-width: " . esc_attr($portal_max_width) . "; }";
        }
        wp_add_inline_style('wptran-frontend', $inline_root);
        
        // Localize script
        // Get page URLs from routes (append ?test=1 when test mode is on)
        $test_mode = WP_Tran_Layout::is_test_mode();
        $page_urls = array(
            'dashboard' => WP_Tran_Routes::get_route_url('dashboard'),
            'account_summary' => WP_Tran_Routes::get_route_url('account_summary'),
            'payment' => WP_Tran_Routes::get_route_url('payment'),
            'post_transaction' => WP_Tran_Routes::get_route_url('post_transaction'),
            'applications' => WP_Tran_Routes::get_route_url('applications'),
            'documents' => WP_Tran_Routes::get_route_url('documents'),
            'update_profile' => WP_Tran_Routes::get_route_url('update_profile'),
            'contact_us' => WP_Tran_Routes::get_route_url('contact_us'),
            'esignature' => WP_Tran_Routes::get_route_url('esignature'),
            'processing' => WP_Tran_Routes::get_route_url('processing'),
            'application_error' => WP_Tran_Routes::get_route_url('application_error'),
            'application_denied' => WP_Tran_Routes::get_route_url('application_denied'),
            'create_password' => WP_Tran_Routes::get_route_url('create_password'),
            'reset_password' => WP_Tran_Routes::get_route_url('reset_password'),
            'validate_token' => WP_Tran_Routes::get_route_url('validate_token'),
            'loan_details' => WP_Tran_Routes::get_route_url('loan_details')
        );
        if ($test_mode) {
            foreach ($page_urls as $key => $url) {
                $page_urls[$key] = add_query_arg('test', '1', $url);
            }
        }
        
        wp_localize_script('wptran-frontend', 'wptran', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wptran_nonce'),
            'test_mode' => $test_mode,
            'production_nav_routes' => WP_Tran_Layout::get_production_navigation_route_types(),
            'is_authenticated' => WP_Tran_Session::is_authenticated(),
            'contact_info' => array(
                'phone' => get_option('wptran_contact_phone', ''),
                'email' => get_option('wptran_contact_email', ''),
                'address' => get_option('wptran_contact_address', '')
            ),
            'strings' => array(
                'login_success' => __('Login successful!', 'wptran'),
                'login_error' => __('Login failed. Please try again.', 'wptran'),
                'logout_success' => __('Logged out successfully.', 'wptran'),
                'loading' => __('Loading...', 'wptran'),
                'error' => __('An error occurred.', 'wptran')
            ),
            'page_urls' => $page_urls,
            'routes' => $page_urls, // Also provide as 'routes' for backward compatibility
            // Document loader: pass from session so Proceed button always has applNo/document_id
            'document_loader_appl_no' => (string) (WP_Tran_Session::get('pending_applNo') ?? ''),
            'document_loader_document_id' => (string) (WP_Tran_Session::get('pending_document_id') ?? '')
        ));
    }
    
    /**
     * Login shortcode
     */
    public function login_shortcode($atts) {
        // If already logged in, show logout option
        if (WP_Tran_Session::is_authenticated()) {
            $customer_data = WP_Tran_Session::get_customer_data();
            $customer_name = isset($customer_data['name']) ? $customer_data['name'] : __('Customer', 'wptran');
            
            ob_start();
            ?>
            <div class="wptran-login-form wptran-already-logged-in">
                <p><?php printf(__('You are logged in as %s.', 'wptran'), esc_html($customer_name)); ?></p>
                <button type="button" class="wptran-logout-btn"><?php _e('Logout', 'wptran'); ?></button>
            </div>
            <?php
            return ob_get_clean();
        }
        
        ob_start();
        ?>
        <div class="wptran-login-form">
            <form id="wptran-login-form">
                <div class="wptran-form-group">
                    <label for="wptran-email"><?php _e('Email', 'wptran'); ?></label>
                    <input type="email" id="wptran-email" name="email" required>
                </div>
                
                <div class="wptran-form-group">
                    <label for="wptran-password"><?php _e('Password', 'wptran'); ?></label>
                    <input type="password" id="wptran-password" name="password" required>
                    <div class="wptran-forgot-password-link">
                        <a href="<?php echo esc_url(WP_Tran_Routes::get_route_url('reset_password')); ?>"><?php _e('Forgot password?', 'wptran'); ?></a>
                    </div>
                </div>
                
                <div class="wptran-form-group">
                    <button type="submit" class="wptran-submit-btn"><?php _e('Login', 'wptran'); ?></button>
                </div>
                
                <div class="wptran-message"></div>
            </form>
            
            <div class="wptran-login-footer">
                <p><?php _e("Don't have an account?", 'wptran'); ?> <a href="<?php echo esc_url(WP_Tran_Routes::get_route_url('create_password')); ?>"><?php _e('Create Password', 'wptran'); ?></a></p>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Hero-style lead capture: email + loan amount, then full /apply/ with pre-filled fields.
     *
     * @param array<string, string>|string $atts Shortcode attributes.
     * @return string
     */
    public function apply_lead_shortcode($atts) {
        static $form_index = 0;
        $form_index++;

        $atts = shortcode_atts(
            array(
                'class' => '',
                'default_amount' => '1500',
                'button_text' => '',
                'signin_url' => '',
            ),
            $atts,
            'wptran_apply_lead'
        );

        $default_amount = absint($atts['default_amount']);
        $default_amount = max(500, min(5000, $default_amount));

        $apply_url = WP_Tran_Routes::get_route_url('apply');
        if (WP_Tran_Layout::is_test_mode()) {
            $apply_url = add_query_arg('test', '1', $apply_url);
        }
        $apply_url = apply_filters('wptran_apply_lead_action_url', $apply_url, $atts);

        if ($atts['signin_url'] !== '') {
            $signin_url = esc_url_raw($atts['signin_url']);
        } else {
            $signin_url = WP_Tran_Routes::get_route_url('dashboard');
            if (WP_Tran_Layout::is_test_mode()) {
                $signin_url = add_query_arg('test', '1', $signin_url);
            }
        }
        $signin_url = apply_filters('wptran_apply_lead_signin_url', $signin_url, $atts);

        $button_label = $atts['button_text'] !== ''
            ? $atts['button_text']
            : __('Start my application', 'wptran');

        $wrap_classes = array('wptran-apply-lead');
        $extra = trim($atts['class']);
        if ($extra !== '') {
            foreach (preg_split('/\s+/', $extra) as $cls) {
                if ($cls === '') {
                    continue;
                }
                $wrap_classes[] = sanitize_html_class($cls);
            }
        }
        $wrap_class_attr = implode(' ', array_unique($wrap_classes));

        $id_email = 'wptran-apply-lead-email-' . $form_index;
        $id_amount = 'wptran-apply-lead-amount-' . $form_index;

        ob_start();
        ?>
        <div class="<?php echo esc_attr($wrap_class_attr); ?>">
            <form class="wptran-apply-lead-form" method="get" action="<?php echo esc_url($apply_url); ?>">
                <div class="wptran-apply-lead-fields">
                    <div class="wptran-apply-lead-field">
                        <label for="<?php echo esc_attr($id_email); ?>"><?php esc_html_e('Email address', 'wptran'); ?></label>
                        <input
                            type="email"
                            name="wptran_email"
                            id="<?php echo esc_attr($id_email); ?>"
                            required
                            autocomplete="email"
                            maxlength="320"
                            placeholder="<?php esc_attr_e('your@email.com', 'wptran'); ?>"
                        />
                    </div>
                    <div class="wptran-apply-lead-field">
                        <label for="<?php echo esc_attr($id_amount); ?>"><?php esc_html_e('Loan amount', 'wptran'); ?></label>
                        <div class="wptran-apply-lead-input-wrap">
                            <span class="wptran-apply-lead-prefix" aria-hidden="true">$</span>
                            <input
                                type="number"
                                class="wptran-apply-lead-input--prefixed"
                                name="wptran_amount"
                                id="<?php echo esc_attr($id_amount); ?>"
                                required
                                min="500"
                                max="5000"
                                step="100"
                                value="<?php echo esc_attr((string) $default_amount); ?>"
                            />
                        </div>
                        <p class="wptran-apply-lead-hint"><?php esc_html_e('Amount between $500 and $5,000', 'wptran'); ?></p>
                    </div>
                </div>
                <button type="submit" class="wptran-apply-lead-submit">
                    <?php echo esc_html($button_label); ?>
                    <span aria-hidden="true">→</span>
                </button>
            </form>
            <a class="wptran-apply-lead-signin" href="<?php echo esc_url($signin_url); ?>">
                <?php esc_html_e('Already have an account? Sign in.', 'wptran'); ?>
            </a>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Customer summary shortcode
     */
    public function customer_summary_shortcode($atts) {
        if (!WP_Tran_Auth::require_auth()) {
            return '<p>' . __('You must be logged in to view this content.', 'wptran') . '</p>';
        }
        
        ob_start();
        ?>
        <div class="wptran-customer-summary">
            <div class="wptran-loading"><?php _e('Loading customer summary...', 'wptran'); ?></div>
            <div class="wptran-summary-content" style="display: none;"></div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Customer profile shortcode
     */
    public function customer_profile_shortcode($atts) {
        if (!WP_Tran_Auth::require_auth()) {
            return '<p>' . __('You must be logged in to view this content.', 'wptran') . '</p>';
        }
        
        $customer_data = WP_Tran_Session::get_customer_data();
        
        ob_start();
        ?>
        <div class="wptran-customer-profile">
            <form id="wptran-profile-form">
                <div class="wptran-form-group">
                    <label for="wptran-first-name"><?php _e('First Name', 'wptran'); ?></label>
                    <input type="text" id="wptran-first-name" name="firstName" 
                           value="<?php echo isset($customer_data['firstName']) ? esc_attr($customer_data['firstName']) : ''; ?>">
                </div>
                
                <div class="wptran-form-group">
                    <label for="wptran-last-name"><?php _e('Last Name', 'wptran'); ?></label>
                    <input type="text" id="wptran-last-name" name="lastName" 
                           value="<?php echo isset($customer_data['lastName']) ? esc_attr($customer_data['lastName']) : ''; ?>">
                </div>
                
                <div class="wptran-form-group">
                    <label for="wptran-phone"><?php _e('Phone', 'wptran'); ?></label>
                    <input type="tel" id="wptran-phone" name="phone" 
                           value="<?php echo isset($customer_data['phone']) ? esc_attr($customer_data['phone']) : ''; ?>">
                </div>
                
                <div class="wptran-form-group">
                    <label for="wptran-address"><?php _e('Address', 'wptran'); ?></label>
                    <input type="text" id="wptran-address" name="address" 
                           value="<?php echo isset($customer_data['address']) ? esc_attr($customer_data['address']) : ''; ?>">
                </div>
                
                <div class="wptran-form-group">
                    <label for="wptran-city"><?php _e('City', 'wptran'); ?></label>
                    <input type="text" id="wptran-city" name="city" 
                           value="<?php echo isset($customer_data['city']) ? esc_attr($customer_data['city']) : ''; ?>">
                </div>
                
                <div class="wptran-form-group">
                    <label for="wptran-state"><?php _e('State', 'wptran'); ?></label>
                    <input type="text" id="wptran-state" name="state" 
                           value="<?php echo isset($customer_data['state']) ? esc_attr($customer_data['state']) : ''; ?>">
                </div>
                
                <div class="wptran-form-group">
                    <label for="wptran-zip"><?php _e('Zip Code', 'wptran'); ?></label>
                    <input type="text" id="wptran-zip" name="zipCode" 
                           value="<?php echo isset($customer_data['zipCode']) ? esc_attr($customer_data['zipCode']) : ''; ?>">
                </div>
                
                <div class="wptran-form-group">
                    <label for="wptran-country"><?php _e('Country', 'wptran'); ?></label>
                    <input type="text" id="wptran-country" name="country" 
                           value="<?php echo isset($customer_data['country']) ? esc_attr($customer_data['country']) : ''; ?>">
                </div>
                
                <div class="wptran-form-group">
                    <button type="submit" class="wptran-submit-btn"><?php _e('Update Profile', 'wptran'); ?></button>
                </div>
                
                <div class="wptran-message"></div>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Logout shortcode
     */
    public function logout_shortcode($atts) {
        if (!WP_Tran_Session::is_authenticated()) {
            return '<p>' . __('You are not logged in.', 'wptran') . '</p>';
        }
        
        ob_start();
        ?>
        <div class="wptran-logout">
            <button type="button" class="wptran-logout-btn"><?php _e('Logout', 'wptran'); ?></button>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Account history shortcode
     */
    public function account_history_shortcode($atts) {
        if (!WP_Tran_Auth::require_auth()) {
            return '<p>' . __('You must be logged in to view account history.', 'wptran') . '</p>';
        }
        
        $atts = shortcode_atts(array(
            'include_loan_history' => 'true',
            'include_payment_history' => 'true'
        ), $atts);
        
        $atts = shortcode_atts(array(
            'show_title' => 'false'
        ), $atts);
        
        ob_start();
        ?>
        <div class="wptran-account-history">
            <?php if ($atts['show_title'] === 'true') : ?>
                <h3><?php _e('Account History', 'wptran'); ?></h3>
            <?php endif; ?>
            <div class="wptran-loading"><?php _e('Loading account history...', 'wptran'); ?></div>
            <div class="wptran-history-content" style="display: none;"></div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Payment shortcode
     */
    public function payment_shortcode($atts) {
        if (!WP_Tran_Auth::require_auth()) {
            return '<p>' . __('You must be logged in to make a payment.', 'wptran') . '</p>';
        }
        
        $atts = shortcode_atts(array(
            'show_title' => 'false'
        ), $atts);
        
        ob_start();
        ?>
        <div class="wptran-payment">
            <?php if ($atts['show_title'] === 'true') : ?>
                <h3><?php _e('Make a Payment', 'wptran'); ?></h3>
            <?php endif; ?>
            <div class="wptran-loading"><?php _e('Loading payment information...', 'wptran'); ?></div>
            <div class="wptran-payment-content" style="display: none;"></div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Documents shortcode
     */
    public function documents_shortcode($atts) {
        if (!WP_Tran_Auth::require_auth()) {
            return '<p>' . __('You must be logged in to view documents.', 'wptran') . '</p>';
        }
        
        $atts = shortcode_atts(array(
            'applNo' => '',
            'pdf_only' => 'false',
            'show_title' => 'false'
        ), $atts);
        
        ob_start();
        ?>
        <div class="wptran-documents" data-applNo="<?php echo esc_attr($atts['applNo']); ?>" data-pdf-only="<?php echo esc_attr($atts['pdf_only']); ?>">
            <?php if ($atts['show_title'] === 'true') : ?>
                <h3><?php _e('Documents & Statements', 'wptran'); ?></h3>
            <?php endif; ?>
            <div class="wptran-loading"><?php _e('Loading documents...', 'wptran'); ?></div>
            <div class="wptran-documents-content" style="display: none;"></div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Account Summary shortcode
     */
    public function account_summary_shortcode($atts) {
        if (!WP_Tran_Auth::require_auth()) {
            return '<p>' . __('You must be logged in to view account summary.', 'wptran') . '</p>';
        }
        
        $atts = shortcode_atts(array(
            'show_title' => 'false' // Allow title to be shown if needed
        ), $atts);
        
        ob_start();
        ?>
        <div class="wptran-account-summary">
            <?php if ($atts['show_title'] === 'true') : ?>
                <h3><?php _e('My Account', 'wptran'); ?></h3>
            <?php endif; ?>
            <div class="wptran-loading"><?php _e('Loading account summary...', 'wptran'); ?></div>
            <div class="wptran-summary-content" style="display: none;"></div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Post Transaction (Request Draw) shortcode
     */
    public function post_transaction_shortcode($atts) {
        if (!WP_Tran_Auth::require_auth()) {
            return '<p>' . __('You must be logged in to request a draw.', 'wptran') . '</p>';
        }
        
        $atts = shortcode_atts(array(
            'show_title' => 'false'
        ), $atts);
        
        ob_start();
        ?>
        <div class="wptran-post-transaction">
            <?php if ($atts['show_title'] === 'true') : ?>
                <h3><?php _e('Request Draw', 'wptran'); ?></h3>
            <?php endif; ?>
            <div class="wptran-loading"><?php _e('Loading...', 'wptran'); ?></div>
            <div class="wptran-post-transaction-content" style="display: none;"></div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Applications shortcode
     */
    public function applications_shortcode($atts) {
        if (!WP_Tran_Auth::require_auth()) {
            return '<p>' . __('You must be logged in to view applications.', 'wptran') . '</p>';
        }
        
        $atts = shortcode_atts(array(
            'show_title' => 'false'
        ), $atts);
        
        ob_start();
        ?>
        <div class="wptran-applications">
            <?php if ($atts['show_title'] === 'true') : ?>
                <h3><?php _e('My Applications', 'wptran'); ?></h3>
            <?php endif; ?>
            <div class="wptran-loading"><?php _e('Loading applications...', 'wptran'); ?></div>
            <div class="wptran-applications-content" style="display: none;"></div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Update Profile shortcode
     */
    public function update_profile_shortcode($atts) {
        if (!WP_Tran_Auth::require_auth()) {
            return '<p>' . __('You must be logged in to update your profile.', 'wptran') . '</p>';
        }
        
        $atts = shortcode_atts(array(
            'show_title' => 'false'
        ), $atts);
        
        ob_start();
        ?>
        <div class="wptran-update-profile">
            <?php if ($atts['show_title'] === 'true') : ?>
                <h3><?php _e('My Profile', 'wptran'); ?></h3>
            <?php endif; ?>
            <div class="wptran-loading"><?php _e('Loading profile...', 'wptran'); ?></div>
            <div class="wptran-profile-content" style="display: none;"></div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Save Note shortcode
     */
    public function save_note_shortcode($atts) {
        if (!WP_Tran_Auth::require_auth()) {
            return '<p>' . __('You must be logged in to save notes.', 'wptran') . '</p>';
        }
        
        $atts = shortcode_atts(array(
            'show_title' => 'false'
        ), $atts);
        
        ob_start();
        ?>
        <div class="wptran-save-note">
            <?php if ($atts['show_title'] === 'true') : ?>
                <h3><?php _e('Notes', 'wptran'); ?></h3>
            <?php endif; ?>
            <div class="wptran-note-content"></div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Contact Us shortcode
     */
    public function contact_us_shortcode($atts) {
        if (!WP_Tran_Auth::require_auth()) {
            return '<p>' . __('You must be logged in to contact support.', 'wptran') . '</p>';
        }
        
        $atts = shortcode_atts(array(
            'show_title' => 'false'
        ), $atts);
        
        ob_start();
        ?>
        <div class="wptran-contact-us">
            <?php if ($atts['show_title'] === 'true') : ?>
                <h3><?php _e('Contact Support', 'wptran'); ?></h3>
            <?php endif; ?>
            <div class="wptran-contact-content"></div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Navigation shortcode - displays dashboard menu
     */
    public function navigation_shortcode($atts) {
        if (!WP_Tran_Session::is_authenticated()) {
            return ''; // Don't show navigation if not logged in
        }
        
        // Get settings from admin, allow shortcode to override
        $default_position = get_option('wptran_navigation_position', 'top');
        $default_show_logout = get_option('wptran_navigation_show_logout', '1') === '1' ? 'true' : 'false';
        
        $atts = shortcode_atts(array(
            'position' => $default_position, // 'top' or 'left'
            'show_logout' => $default_show_logout
        ), $atts);

        $dashboard_pages = WP_Tran_Layout::get_navigation_pages();
        $current_page_type = WP_Tran_Layout::get_current_page_type();
        $position = $atts['position']; // 'top' or 'left'
        
        ob_start();
        ?>
        <nav class="wptran-navigation wptran-navigation-<?php echo esc_attr($position); ?>">
            <ul class="wptran-nav-menu">
                <?php foreach ($dashboard_pages as $route_type => $page) :
                    $is_active = ($current_page_type === $route_type);
                ?>
                    <li class="wptran-nav-item <?php echo $is_active ? 'wptran-active' : ''; ?>" data-route-type="<?php echo esc_attr($route_type); ?>" data-production="<?php echo !empty($page['production']) ? '1' : '0'; ?>">
                        <a href="<?php echo esc_url($page['url']); ?>" class="wptran-nav-link">
                            <?php echo esc_html($page['label']); ?>
                        </a>
                    </li>
                <?php endforeach; ?>
                
                <?php if ($atts['show_logout'] === 'true') : ?>
                    <li class="wptran-nav-item wptran-nav-logout">
                        <a href="#" class="wptran-nav-link wptran-logout-btn">
                            <?php _e('Logout', 'wptran'); ?>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
        <?php
        return ob_get_clean();
    }
}

