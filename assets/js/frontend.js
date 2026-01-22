/**
 * Frontend JavaScript
 */

(function($) {
    'use strict';
    
    // Utility function to escape HTML - must be at top level for all functions to access
    /**
     * Validate email address
     */
    function isValidEmail(email) {
        var re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }
    
    function escapeHtml(text) {
        if (text === null || text === undefined) {
            return '';
        }
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
    }
    
    $(document).ready(function() {
        
        // Login form handler
        $('#wptran-login-form').on('submit', function(e) {
            e.preventDefault();
            
            var $form = $(this);
            var $message = $form.find('.wptran-message');
            var $submitBtn = $form.find('.wptran-submit-btn');
            
            // Disable submit button
            $submitBtn.prop('disabled', true).text(wptran.strings.loading);
            $message.removeClass('wptran-success wptran-error').html('');
            
            $.ajax({
                url: wptran.ajax_url,
                type: 'POST',
                data: {
                    action: 'wptran_customer_login',
                    nonce: wptran.nonce,
                    email: $('#wptran-email').val(),
                    password: $('#wptran-password').val()
                },
                success: function(response) {
                    if (response.success) {
                        $message.addClass('wptran-success').html(response.data.message);
                        if (response.data.redirect_url) {
                            setTimeout(function() {
                                window.location.href = response.data.redirect_url;
                            }, 1000);
                        } else {
                            setTimeout(function() {
                                location.reload();
                            }, 1000);
                        }
                    } else {
                        $message.addClass('wptran-error').html(response.data.message || wptran.strings.login_error);
                        $submitBtn.prop('disabled', false).text('Login');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('[WP_TRAN] Login AJAX Error:', {
                        status: status,
                        error: error,
                        statusCode: xhr.status,
                        responseText: xhr.responseText,
                        readyState: xhr.readyState
                    });
                    
                    // Try to parse error response
                    var errorMessage = wptran.strings.error;
                    try {
                        if (xhr.responseText) {
                            var response = JSON.parse(xhr.responseText);
                            if (response.data && response.data.message) {
                                errorMessage = response.data.message;
                            }
                        }
                    } catch (e) {
                        // If parsing fails, use default message
                    }
                    
                    $message.addClass('wptran-error').html(errorMessage);
                    $submitBtn.prop('disabled', false).text('Login');
                }
            });
        });
        
        // Logout handler
        $('.wptran-logout-btn, .wptran-logout').on('click', function(e) {
            e.preventDefault();
            
            if (!confirm('Are you sure you want to logout?')) {
                return;
            }
            
            var $btn = $(this);
            $btn.prop('disabled', true).text(wptran.strings.loading);
            
            $.ajax({
                url: wptran.ajax_url,
                type: 'POST',
                data: {
                    action: 'wptran_customer_logout',
                    nonce: wptran.nonce
                },
                success: function(response) {
                    if (response.success) {
                        if (response.data.redirect_url) {
                            window.location.href = response.data.redirect_url;
                        } else {
                            location.reload();
                        }
                    } else {
                        alert(response.data.message || wptran.strings.error);
                        $btn.prop('disabled', false).text('Logout');
                    }
                },
                error: function() {
                    alert(wptran.strings.error);
                    $btn.prop('disabled', false).text('Logout');
                }
            });
        });
        
        // Load dashboard
        if ($('.wptran-dashboard').length) {
            loadDashboard();
        }
        
        // Load customer summary (for both customer-summary and account-summary)
        if ($('.wptran-customer-summary').length || $('.wptran-account-summary').length) {
            loadCustomerSummary();
        }
        
        // Load account history if combined page or separate history page
        if ($('.wptran-account-combined').length || $('.wptran-account-history').length) {
            loadAccountHistory();
        }
        
        function loadCustomerSummary() {
            // Handle both customer-summary and account-summary containers
            var $containers = $('.wptran-customer-summary, .wptran-account-summary');
            
            // If no containers found, return
            if ($containers.length === 0) {
                return;
            }
            
            // Use the first container for the AJAX call
            var $firstContainer = $containers.first();
            var $loading = $firstContainer.find('.wptran-loading');
            var $content = $firstContainer.find('.wptran-summary-content');
            
            $.ajax({
                url: wptran.ajax_url,
                type: 'POST',
                data: {
                    action: 'wptran_get_customer_summary',
                    nonce: wptran.nonce
                },
                success: function(response) {
                    $loading.hide();
                    
                    if (response.success) {
                        // Debug: log the data we received
                        console.log('WP Tran: Customer summary data received', response.data);
                        var html = formatCustomerSummary(response.data);
                        
                        // Update all containers with the same content
                        $containers.each(function() {
                            var $container = $(this);
                            var $containerContent = $container.find('.wptran-summary-content');
                            $container.find('.wptran-loading').hide();
                            $containerContent.html(html).show();
                        });
                    } else {
                        var errorMsg = response.data && response.data.message 
                            ? response.data.message 
                            : (response.data && response.data.error 
                                ? response.data.error 
                                : wptran.strings.error);
                        
                        // Show error in all containers
                        $containers.each(function() {
                            var $container = $(this);
                            var $containerContent = $container.find('.wptran-summary-content');
                            $container.find('.wptran-loading').hide();
                            $containerContent.html('<p class="wptran-error">' + escapeHtml(errorMsg) + '</p>').show();
                        });
                        
                        console.error('WP Tran: Customer summary error', response);
                    }
                },
                error: function(xhr, status, error) {
                    var errorMsg = wptran.strings.error;
                    
                    // Try to get error message from response
                    if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
                        errorMsg = xhr.responseJSON.data.message;
                    } else if (xhr.responseText) {
                        try {
                            var response = JSON.parse(xhr.responseText);
                            if (response.data && response.data.message) {
                                errorMsg = response.data.message;
                            }
                        } catch(e) {
                            // Ignore parse errors
                        }
                    }
                    
                    // Show error in all containers
                    $containers.each(function() {
                        var $container = $(this);
                        var $containerContent = $container.find('.wptran-summary-content');
                        $container.find('.wptran-loading').hide();
                        $containerContent.html('<p class="wptran-error">' + escapeHtml(errorMsg) + '</p>').show();
                    });
                    
                    console.error('WP Tran: AJAX error', {
                        status: status,
                        error: error,
                        response: xhr.responseText,
                        statusCode: xhr.status
                    });
                }
            });
        }
        
        /**
         * Load dashboard data
         */
        function loadDashboard() {
            var $container = $('.wptran-dashboard');
            var $loading = $container.find('.wptran-loading');
            var $content = $container.find('.wptran-dashboard-content');
            
            // Load multiple data sources in parallel
            $.when(
                // Get account summary
                $.ajax({
                    url: wptran.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'wptran_get_customer_summary',
                        nonce: wptran.nonce
                    }
                }),
                // Get account history (for recent transactions)
                $.ajax({
                    url: wptran.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'wptran_get_account_history',
                        nonce: wptran.nonce,
                        include_loan_history: true,
                        include_payment_history: true
                    }
                }),
                // Get applications
                $.ajax({
                    url: wptran.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'wptran_get_applications',
                        nonce: wptran.nonce
                    }
                }),
                // Get notes count
                $.ajax({
                    url: wptran.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'wptran_get_notes',
                        nonce: wptran.nonce
                    }
                })
            ).done(function(summaryResponse, historyResponse, applicationsResponse, notesResponse) {
                $loading.hide();
                
                var summaryData = summaryResponse[0].success ? summaryResponse[0].data : null;
                var historyData = historyResponse[0].success ? historyResponse[0].data : null;
                var applicationsData = applicationsResponse[0].success ? applicationsResponse[0].data : null;
                var notesData = notesResponse[0].success ? notesResponse[0].data : null;
                
                var html = formatDashboard(summaryData, historyData, applicationsData, notesData);
                $content.html(html).show();
            }).fail(function() {
                $loading.hide();
                $content.html('<p class="wptran-error">Failed to load dashboard data. Please try again.</p>').show();
            });
        }
        
        /**
         * Format dashboard HTML with cards
         */
        function formatDashboard(summaryData, historyData, applicationsData, notesData) {
            var html = '<div class="wptran-dashboard-grid">';
            
            // Extract data
            var accountProfile = summaryData && summaryData.accountProfile ? summaryData.accountProfile : {};
            var accountHeader = summaryData && summaryData.accountHeader ? summaryData.accountHeader : {};
            var accountLoansHistory = historyData && historyData.accountLoansHistory ? historyData.accountLoansHistory : [];
            var applications = applicationsData && applicationsData.applications ? applicationsData.applications : [];
            var notes = notesData && notesData.notes ? notesData.notes : [];
            
            // Quick Stats Cards
            html += '<div class="wptran-dashboard-section">';
            html += '<h3 class="wptran-dashboard-section-title">Account Overview</h3>';
            html += '<div class="wptran-dashboard-cards">';
            
            // Account Balance Card
            if (accountHeader.accountBalance !== null && accountHeader.accountBalance !== undefined) {
                var balance = parseFloat(accountHeader.accountBalance);
                var balanceClass = balance < 0 ? 'wptran-badge-danger' : 'wptran-badge-success';
                html += '<div class="wptran-dashboard-card">';
                html += '<div class="wptran-card-header">';
                html += '<h4>Account Balance</h4>';
                html += '<span class="wptran-badge ' + balanceClass + '">' + (balance < 0 ? 'Overdue' : 'Current') + '</span>';
                html += '</div>';
                html += '<div class="wptran-card-content">';
                html += '<div class="wptran-card-value">$' + Math.abs(balance).toFixed(2) + '</div>';
                html += '</div>';
                html += '<div class="wptran-card-footer">';
                html += '<a href="' + getPageUrl('account_summary') + '" class="wptran-card-link">View Details →</a>';
                html += '</div>';
                html += '</div>';
            }
            
            // Available Credit Card
            if (accountHeader.availableCredit !== null && accountHeader.availableCredit !== undefined) {
                html += '<div class="wptran-dashboard-card">';
                html += '<div class="wptran-card-header">';
                html += '<h4>Available Credit</h4>';
                html += '</div>';
                html += '<div class="wptran-card-content">';
                html += '<div class="wptran-card-value">$' + parseFloat(accountHeader.availableCredit).toFixed(2) + '</div>';
                html += '</div>';
                html += '<div class="wptran-card-footer">';
                html += '<a href="' + getPageUrl('account_summary') + '" class="wptran-card-link">View Account →</a>';
                html += '</div>';
                html += '</div>';
            }
            
            // Recent Transactions Card
            var recentLoans = accountLoansHistory.slice(0, 3);
            html += '<div class="wptran-dashboard-card">';
            html += '<div class="wptran-card-header">';
            html += '<h4>Recent Loans</h4>';
            html += '<span class="wptran-badge wptran-badge-info">' + accountLoansHistory.length + '</span>';
            html += '</div>';
            html += '<div class="wptran-card-content">';
            if (recentLoans.length > 0) {
                html += '<ul class="wptran-card-list">';
                recentLoans.forEach(function(loan) {
                    html += '<li>';
                    html += '<span class="wptran-card-list-label">$' + formatCurrency(loan.loanAmount) + '</span>';
                    html += '<span class="wptran-card-list-value">' + formatDate(loan.originationDate) + '</span>';
                    html += '</li>';
                });
                html += '</ul>';
            } else {
                html += '<p class="wptran-card-empty">No loan history</p>';
            }
            html += '</div>';
            html += '<div class="wptran-card-footer">';
            html += '<a href="' + getPageUrl('account_summary') + '" class="wptran-card-link">View All →</a>';
            html += '</div>';
            html += '</div>';
            
            // Applications Card
            var pendingApps = applications.filter(function(app) {
                return !app.isOriginated && !app.hasOutStandingLoan;
            });
            html += '<div class="wptran-dashboard-card">';
            html += '<div class="wptran-card-header">';
            html += '<h4>Applications</h4>';
            if (pendingApps.length > 0) {
                html += '<span class="wptran-badge wptran-badge-warning">' + pendingApps.length + ' Pending</span>';
            }
            html += '</div>';
            html += '<div class="wptran-card-content">';
            html += '<div class="wptran-card-value">' + applications.length + ' Total</div>';
            if (pendingApps.length > 0) {
                html += '<p class="wptran-card-text">' + pendingApps.length + ' pending review</p>';
            }
            html += '</div>';
            html += '<div class="wptran-card-footer">';
            html += '<a href="' + getPageUrl('applications') + '" class="wptran-card-link">Manage →</a>';
            html += '</div>';
            html += '</div>';
            
            // Notes Card
            html += '<div class="wptran-dashboard-card">';
            html += '<div class="wptran-card-header">';
            html += '<h4>Notes</h4>';
            if (notes.length > 0) {
                var urgentNotes = notes.filter(function(note) { return note.is_urgent; });
                if (urgentNotes.length > 0) {
                    html += '<span class="wptran-badge wptran-badge-danger">' + urgentNotes.length + ' Urgent</span>';
                }
            }
            html += '</div>';
            html += '<div class="wptran-card-content">';
            html += '<div class="wptran-card-value">' + notes.length + ' Saved</div>';
            html += '</div>';
            html += '<div class="wptran-card-footer">';
            html += '<a href="' + getPageUrl('save_note') + '" class="wptran-card-link">View All →</a>';
            html += '</div>';
            html += '</div>';
            
            html += '</div>'; // End cards
            html += '</div>'; // End section
            
            // Quick Actions Section
            html += '<div class="wptran-dashboard-section">';
            html += '<h3 class="wptran-dashboard-section-title">Quick Actions</h3>';
            html += '<div class="wptran-dashboard-cards">';
            
            // Make Payment Card
            html += '<div class="wptran-dashboard-card wptran-action-card">';
            html += '<div class="wptran-card-content">';
            html += '<h4>Make Payment</h4>';
            html += '<p class="wptran-card-text">Pay your account balance</p>';
            html += '</div>';
            html += '<div class="wptran-card-footer">';
            html += '<a href="' + getPageUrl('payment') + '" class="wptran-card-button">Make Payment</a>';
            html += '</div>';
            html += '</div>';
            
            // Request Draw Card
            html += '<div class="wptran-dashboard-card wptran-action-card">';
            html += '<div class="wptran-card-content">';
            html += '<h4>Request Draw</h4>';
            html += '<p class="wptran-card-text">Request a loan draw</p>';
            html += '</div>';
            html += '<div class="wptran-card-footer">';
            html += '<a href="' + getPageUrl('post_transaction') + '" class="wptran-card-button">Request Draw</a>';
            html += '</div>';
            html += '</div>';
            
            // Documents Card
            html += '<div class="wptran-dashboard-card wptran-action-card">';
            html += '<div class="wptran-card-content">';
            html += '<h4>Documents</h4>';
            html += '<p class="wptran-card-text">View statements and documents</p>';
            html += '</div>';
            html += '<div class="wptran-card-footer">';
            html += '<a href="' + getPageUrl('documents') + '" class="wptran-card-button">View Documents</a>';
            html += '</div>';
            html += '</div>';
            
            // My Profile Card
            html += '<div class="wptran-dashboard-card wptran-action-card">';
            html += '<div class="wptran-card-content">';
            html += '<h4>My Profile</h4>';
            html += '<p class="wptran-card-text">Update your information</p>';
            html += '</div>';
            html += '<div class="wptran-card-footer">';
            html += '<a href="' + getPageUrl('update_profile') + '" class="wptran-card-button">Edit Profile</a>';
            html += '</div>';
            html += '</div>';
            
            html += '</div>'; // End cards
            html += '</div>'; // End section
            
            html += '</div>'; // End dashboard-grid
            return html;
        }
        
        /**
         * Helper function to get page URL by type
         */
        function getPageUrl(pageType) {
            if (wptran.page_urls && wptran.page_urls[pageType]) {
                return wptran.page_urls[pageType];
            }
            return '#';
        }
        
        function formatCustomerSummary(data) {
            if (!data || typeof data !== 'object') {
                return '<div class="wptran-summary-details"><p class="wptran-error">No account data available.</p></div>';
            }
            
            var html = '<div class="wptran-summary-details">';
            html += '<div class="wptran-summary-header">';
            html += '<h3 class="wptran-summary-title">Account Information</h3>';
            html += '</div>';
            html += '<div class="wptran-summary-grid">';
            
            // Extract nested data
            var accountProfile = data.accountProfile || {};
            var accountHeader = data.accountHeader || {};
            var bankAccountInfo = data.bankAccountInfo || {};
            var employerPayrollInfo = data.employerPayrollInfo || {};
            
            // Account Information Section (from accountHeader) - Read-only, non-editable
            html += '<div class="wptran-section-header">Account Information</div>';
            
            if (accountProfile.custId) {
                html += '<div class="wptran-summary-item wptran-readonly-field">';
                html += '<span class="wptran-summary-label">Customer ID:</span>';
                html += '<span class="wptran-summary-value">' + escapeHtml(String(accountProfile.custId)) + '</span>';
                html += '</div>';
            }
            
            if (accountHeader.accountNumber) {
                html += '<div class="wptran-summary-item wptran-readonly-field">';
                html += '<span class="wptran-summary-label">Account Number:</span>';
                html += '<span class="wptran-summary-value">' + escapeHtml(String(accountHeader.accountNumber)) + '</span>';
                html += '</div>';
            }
            
            if (accountHeader.accountBalance !== null && accountHeader.accountBalance !== undefined) {
                html += '<div class="wptran-summary-item wptran-readonly-field">';
                html += '<span class="wptran-summary-label">Account Balance:</span>';
                html += '<span class="wptran-summary-value">$' + parseFloat(accountHeader.accountBalance).toFixed(2) + '</span>';
                html += '</div>';
            }
            
            if (accountHeader.availableCredit !== null && accountHeader.availableCredit !== undefined) {
                html += '<div class="wptran-summary-item wptran-readonly-field">';
                html += '<span class="wptran-summary-label">Available Credit:</span>';
                html += '<span class="wptran-summary-value">$' + parseFloat(accountHeader.availableCredit).toFixed(2) + '</span>';
                html += '</div>';
            }
            
            // Transaction Information Section
            html += '<div class="wptran-section-header">Transaction Information</div>';
            
            if (data.transactionId) {
                html += '<div class="wptran-summary-item wptran-readonly-field">';
                html += '<span class="wptran-summary-label">Transaction ID:</span>';
                html += '<span class="wptran-summary-value">' + escapeHtml(String(data.transactionId)) + '</span>';
                html += '</div>';
            }
            
            if (data.transactionDate) {
                try {
                    var date = new Date(data.transactionDate);
                    if (!isNaN(date.getTime())) {
                        var formattedDate = date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
                        html += '<div class="wptran-summary-item wptran-readonly-field">';
                        html += '<span class="wptran-summary-label">Transaction Date:</span>';
                        html += '<span class="wptran-summary-value">' + escapeHtml(formattedDate) + '</span>';
                        html += '</div>';
                    }
                } catch(e) {}
            }
            
            html += '</div>'; // .wptran-summary-grid
            html += '</div>'; // .wptran-summary-details
            return html;
        }
        
        // Edit button handler - toggle edit mode
        $(document).on('click', '.wptran-edit-btn', function(e) {
            e.preventDefault();
            var $btn = $(this);
            var $form = $('#wptran-account-form');
            var $displayValues = $form.find('.wptran-display-value');
            var $inputs = $form.find('.wptran-summary-input');
            var $actions = $form.find('.wptran-form-actions');
            
            // Hide display values, show inputs, show form actions
            $displayValues.hide();
            $inputs.show();
            $actions.slideDown();
            $btn.hide();
        });
        
        // Cancel button handler - exit edit mode
        $(document).on('click', '.wptran-cancel-btn', function(e) {
            e.preventDefault();
            var $form = $('#wptran-account-form');
            var $displayValues = $form.find('.wptran-display-value');
            var $inputs = $form.find('.wptran-summary-input');
            var $editBtn = $('.wptran-edit-btn');
            var $actions = $form.find('.wptran-form-actions');
            var $message = $form.find('.wptran-save-message');
            
            // Reset form values to original display values
            $displayValues.each(function() {
                var $display = $(this);
                var $input = $display.siblings('.wptran-summary-input');
                $input.val($display.text());
            });
            
            // Show display values, hide inputs, hide form actions
            $displayValues.show();
            $inputs.hide();
            $actions.slideUp();
            $editBtn.show();
            $message.removeClass('wptran-success wptran-error').html('');
        });
        
        // Account form handler (for customer summary page)
        $(document).on('submit', '#wptran-account-form', function(e) {
            e.preventDefault();
            
            var $form = $(this);
            var $message = $form.find('.wptran-save-message');
            var $submitBtn = $form.find('.wptran-save-btn');
            var formData = {};
            
            // Collect form data from ALL inputs (including hidden fields)
            // This ensures email and other required fields are always included
            $form.find('input, select, textarea').each(function() {
                var $field = $(this);
                var fieldName = $field.attr('name');
                if (fieldName && fieldName !== 'action' && fieldName !== 'nonce') {
                    formData[fieldName] = $field.val();
                }
            });
            
            // Debug: log what we're sending
            console.log('WP Tran: Form data being sent', formData);
            
            // Validate that we have email
            if (!formData.custEmail && !formData.email) {
                console.error('WP Tran: Email field missing from form data');
                $message.addClass('wptran-error').html('Email is required. Please refresh the page and try again.');
                $submitBtn.prop('disabled', false).text('Save Changes');
                return;
            }
            
            // Disable submit button
            $submitBtn.prop('disabled', true).text('Saving...');
            $message.removeClass('wptran-success wptran-error').html('');
            
            // Add action and nonce
            formData.action = 'wptran_update_customer_profile';
            formData.nonce = wptran.nonce;
            
            $.ajax({
                url: wptran.ajax_url,
                type: 'POST',
                data: formData,
                success: function(response) {
                    console.log('WP Tran: Update profile response', response);
                    
                    if (response.success) {
                        $message.addClass('wptran-success').html(response.data.message || 'Account information updated successfully!');
                        
                        // Update display values with new input values
                        $form.find('.wptran-display-value').each(function() {
                            var $display = $(this);
                            var $input = $display.siblings('.wptran-summary-input');
                            $display.text($input.val());
                        });
                        
                        // Exit edit mode after a short delay
                        setTimeout(function() {
                            var $displayValues = $form.find('.wptran-display-value');
                            var $inputs = $form.find('.wptran-summary-input');
                            var $editBtn = $('.wptran-edit-btn');
                            var $actions = $form.find('.wptran-form-actions');
                            
                            $displayValues.show();
                            $inputs.hide();
                            $actions.slideUp();
                            $editBtn.show();
                            $message.removeClass('wptran-success wptran-error').html('');
                            
                            // Reload the summary to get any server-side updates
                            loadCustomerSummary();
                        }, 1500);
                    } else {
                        var errorMsg = response.data && response.data.message 
                            ? response.data.message 
                            : wptran.strings.error;
                        $message.addClass('wptran-error').html(errorMsg);
                        $submitBtn.prop('disabled', false).text('Save Changes');
                        console.error('WP Tran: Update profile error', response);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('WP Tran: Update profile AJAX error', {
                        status: status,
                        error: error,
                        response: xhr.responseText,
                        statusCode: xhr.status
                    });
                    
                    var errorMsg = wptran.strings.error;
                    
                    // Try to get error message from response
                    if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
                        errorMsg = xhr.responseJSON.data.message;
                    } else if (xhr.responseText) {
                        try {
                            var response = JSON.parse(xhr.responseText);
                            if (response.data && response.data.message) {
                                errorMsg = response.data.message;
                            }
                        } catch(e) {
                            // Ignore parse errors
                        }
                    }
                    
                    $message.addClass('wptran-error').html(errorMsg);
                    $submitBtn.prop('disabled', false).text('Save Changes');
                }
            });
        });
        
        // Profile update form handler
        $('#wptran-profile-form').on('submit', function(e) {
            e.preventDefault();
            
            var $form = $(this);
            var $message = $form.find('.wptran-message');
            var $submitBtn = $form.find('.wptran-submit-btn');
            var formData = {};
            
            // Collect form data
            $form.find('input, select, textarea').each(function() {
                var $field = $(this);
                if ($field.attr('name')) {
                    formData[$field.attr('name')] = $field.val();
                }
            });
            
            // Disable submit button
            $submitBtn.prop('disabled', true).text(wptran.strings.loading);
            $message.removeClass('wptran-success wptran-error').html('');
            
            // Add action and nonce
            formData.action = 'wptran_update_customer_profile';
            formData.nonce = wptran.nonce;
            
            $.ajax({
                url: wptran.ajax_url,
                type: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success) {
                        $message.addClass('wptran-success').html(response.data.message || 'Profile updated successfully!');
                    } else {
                        $message.addClass('wptran-error').html(response.data.message || wptran.strings.error);
                    }
                    $submitBtn.prop('disabled', false).text('Update Profile');
                },
                error: function() {
                    $message.addClass('wptran-error').html(wptran.strings.error);
                    $submitBtn.prop('disabled', false).text('Update Profile');
                }
            });
        });
        
        // Account History
        if ($('.wptran-account-history').length) {
            loadAccountHistory();
        }
        
        // Payment
        if ($('.wptran-payment').length) {
            loadPaymentInfo();
        }
        
        // Documents
        if ($('.wptran-documents').length) {
            loadDocuments();
        }
        
        // Post Transaction (Request Draw)
        if ($('.wptran-post-transaction').length) {
            loadPostTransaction();
        }
        
        // Applications
        if ($('.wptran-applications').length) {
            loadApplications();
        }
        
        // Save Note
        if ($('.wptran-save-note').length) {
            loadSaveNote();
        }
        
        // Contact Us
        if ($('.wptran-contact-us').length) {
            loadContactUs();
        }
        
        // E-Signature
        if ($('.wptran-esignature').length) {
            $('html, body').addClass('wptran-esignature-page');
            loadESignature();
        }
        
        // Update Profile
        if ($('.wptran-update-profile').length) {
            loadUpdateProfile();
        }
        
        // Ensure proper layout when navigation is left
        if ($('body').hasClass('wptran-nav-left')) {
            var $pageWrapper = $('.wptran-page-wrapper');
            var $pageContent = $('.wptran-page-content');
            
            if ($pageWrapper.length && $pageContent.length) {
                // Also ensure the wrapper is properly positioned
                // Find the main content container
                var $mainContent = $('.site-main, main, .content-area, #content, .entry-content').first();
                if ($mainContent.length) {
                    // Check if wrapper is a direct child or needs to be moved
                    var wrapperParent = $pageWrapper.parent();
                    if (!wrapperParent.is($mainContent) && !wrapperParent.closest($mainContent).length) {
                        // Move wrapper to main content
                        $mainContent.prepend($pageWrapper);
                    }
                }
                
                // Ensure wrapper has proper flex layout
                $pageWrapper.css({
                    'display': 'flex',
                    'align-items': 'flex-start',
                    'gap': '20px',
                    'width': '100%'
                });
            }
        }
        
        // Mobile dropdown navigation handler
        $('.wptran-nav-mobile-dropdown').on('change', function() {
            var $select = $(this);
            var selectedValue = $select.val();
            
            if (selectedValue === 'logout') {
                // Handle logout
                if (confirm('Are you sure you want to logout?')) {
                    $.ajax({
                        url: wptran.ajax_url,
                        type: 'POST',
                        data: {
                            action: 'wptran_customer_logout',
                            nonce: wptran.nonce
                        },
                        success: function(response) {
                            if (response.success) {
                                window.location.href = wptran.dashboard_url || '/portal/';
                            }
                        }
                    });
                } else {
                    // Reset dropdown to current page
                    var currentUrl = window.location.href;
                    $select.find('option').each(function() {
                        if ($(this).val() === currentUrl || $(this).val() === currentUrl.replace(/\/$/, '')) {
                            $select.val($(this).val());
                        }
                    });
                }
            } else if (selectedValue && selectedValue !== '') {
                // Navigate to selected page
                window.location.href = selectedValue;
            } else {
                // Reset to current page if empty option selected
                var currentUrl = window.location.href;
                $select.find('option').each(function() {
                    if ($(this).val() === currentUrl || $(this).val() === currentUrl.replace(/\/$/, '')) {
                        $select.val($(this).val());
                    }
                });
            }
        });
        
    });
    
    /**
     * Load account history
     */
    function loadAccountHistory() {
        // Handle both combined page and separate history page
        var $containers = $('.wptran-account-combined .wptran-account-history, .wptran-account-history');
        
        if ($containers.length === 0) {
            return;
        }
        
        // Use the first container for the AJAX call
        var $firstContainer = $containers.first();
        var $loading = $firstContainer.find('.wptran-loading');
        var $content = $firstContainer.find('.wptran-history-content');
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_get_account_history',
                nonce: wptran.nonce,
                include_loan_history: true,
                include_payment_history: true
            },
            success: function(response) {
                if (response.success) {
                    var html = formatAccountHistory(response.data);
                    
                    // Update all containers with the same content
                    $containers.each(function() {
                        var $container = $(this);
                        var $containerContent = $container.find('.wptran-history-content');
                        $container.find('.wptran-loading').hide();
                        $containerContent.html(html).show();
                    });
                } else {
                    var errorMsg = response.data && response.data.message 
                        ? response.data.message 
                        : 'Failed to load account history';
                    
                    // Show error in all containers
                    $containers.each(function() {
                        var $container = $(this);
                        var $containerContent = $container.find('.wptran-history-content');
                        $container.find('.wptran-loading').hide();
                        $containerContent.html('<p class="wptran-error">' + escapeHtml(errorMsg) + '</p>').show();
                    });
                }
            },
            error: function() {
                var errorMsg = wptran.strings.error || 'Failed to load account history';
                
                // Show error in all containers
                $containers.each(function() {
                    var $container = $(this);
                    var $containerContent = $container.find('.wptran-history-content');
                    $container.find('.wptran-loading').hide();
                    $containerContent.html('<p class="wptran-error">' + escapeHtml(errorMsg) + '</p>').show();
                });
            }
        });
    }
    
    /**
     * Format account history
     */
    function formatAccountHistory(data) {
        var html = '<div class="wptran-history-sections">';
        
        // Loan History
        if (data.accountLoansHistory && data.accountLoansHistory.length > 0) {
            html += '<div class="wptran-history-section"><h4>Loan History</h4><table class="wptran-table"><thead><tr><th>Loan Amount</th><th>Origination Date</th><th>Paid Off Date</th></tr></thead><tbody>';
            data.accountLoansHistory.forEach(function(loan) {
                html += '<tr>';
                html += '<td>$' + formatCurrency(loan.loanAmount) + '</td>';
                html += '<td>' + formatDate(loan.originationDate) + '</td>';
                html += '<td>' + (loan.paidOffDate ? formatDate(loan.paidOffDate) : 'Active') + '</td>';
                html += '</tr>';
            });
            html += '</tbody></table></div>';
        }
        
        html += '</div>';
        return html;
    }
    
    /**
     * Load payment information
     */
    function loadPaymentInfo() {
        var $container = $('.wptran-payment');
        var $loading = $container.find('.wptran-loading');
        var $content = $container.find('.wptran-payment-content');
        
        // Get payment date (default to today)
        var paymentDate = new Date().toISOString();
        var paymentModeCode = 'A'; // A = ACH, C = Card
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_get_payment',
                nonce: wptran.nonce,
                payment_date: paymentDate,
                payment_mode_code: paymentModeCode
            },
            success: function(response) {
                $loading.hide();
                if (response.success) {
                    $content.html(formatPaymentInfo(response.data)).show();
                } else {
                    $content.html('<p class="wptran-error">' + (response.data.message || 'Failed to load payment information') + '</p>').show();
                }
            },
            error: function() {
                $loading.hide();
                $content.html('<p class="wptran-error">' + wptran.strings.error + '</p>').show();
            }
        });
    }
    
    /**
     * Format payment information
     */
    function formatPaymentInfo(data) {
        var html = '<div class="wptran-payment-info">';
        html += '<div class="wptran-payment-summary">';
        html += '<div class="wptran-section-header">Payment Information</div>';
        html += '<div class="wptran-summary-grid">';
        
        // Payment amounts in card format
        if (data.totalCurrentAmountDue !== undefined) {
            html += '<div class="wptran-summary-item wptran-readonly-field">';
            html += '<span class="wptran-summary-label">Current Amount Due:</span>';
            html += '<span class="wptran-summary-value">$' + formatCurrency(data.totalCurrentAmountDue) + '</span>';
            html += '</div>';
        }
        
        if (data.totalPayoffAmount !== undefined) {
            html += '<div class="wptran-summary-item wptran-readonly-field">';
            html += '<span class="wptran-summary-label">Payoff Amount:</span>';
            html += '<span class="wptran-summary-value">$' + formatCurrency(data.totalPayoffAmount) + '</span>';
            html += '</div>';
        }
        
        if (data.totalPendingACHAmount !== undefined) {
            html += '<div class="wptran-summary-item wptran-readonly-field">';
            html += '<span class="wptran-summary-label">Pending ACH Amount:</span>';
            html += '<span class="wptran-summary-value">$' + formatCurrency(data.totalPendingACHAmount) + '</span>';
            html += '</div>';
        }
        
        html += '</div>'; // End summary-grid
        html += '</div>'; // End payment-summary
        
        // Payment form
        html += '<form id="wptran-payment-form" class="wptran-payment-form">';
        html += '<div class="wptran-form-group"><label>Payment Amount</label><input type="number" name="payment_amount" step="0.01" min="0" required></div>';
        html += '<div class="wptran-form-group"><label>Payment Date</label><input type="date" name="payment_date" required></div>';
        html += '<div class="wptran-form-group"><label>Payment Method</label><select name="payment_mode_code"><option value="A">ACH</option><option value="C">Card</option></select></div>';
        html += '<div class="wptran-form-group"><button type="submit" class="wptran-submit-btn">Submit Payment</button></div>';
        html += '<div class="wptran-message"></div>';
        html += '</form>';
        
        html += '</div>';
        return html;
    }
    
    /**
     * Handle payment form submission
     */
    $(document).on('submit', '#wptran-payment-form', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $message = $form.find('.wptran-message');
        var $submitBtn = $form.find('.wptran-submit-btn');
        
        $submitBtn.prop('disabled', true).text('Processing...');
        $message.removeClass('wptran-success wptran-error').html('');
        
        // Get applNo from account summary if available
        var applNo = $('.wptran-customer-summary').data('appl-no') || 0;
        
        var paymentData = {
            action: 'wptran_post_payment',
            nonce: wptran.nonce,
            payment_mode_code: $form.find('[name="payment_mode_code"]').val(),
            payment_type_code: 'F', // Full payment
            post_payments: [{
                appl_no: applNo,
                payment_date: $form.find('[name="payment_date"]').val(),
                payment_amount: parseFloat($form.find('[name="payment_amount"]').val())
            }]
        };
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: paymentData,
            success: function(response) {
                if (response.success) {
                    $message.addClass('wptran-success').html(response.data.message || 'Payment submitted successfully!');
                    $form[0].reset();
                    // Reload payment info
                    setTimeout(function() {
                        loadPaymentInfo();
                    }, 2000);
                } else {
                    var errorMsg = response.data.message || 'Payment failed';
                    if (response.data.errors && response.data.errors.length > 0) {
                        errorMsg += '<ul>';
                        response.data.errors.forEach(function(err) {
                            errorMsg += '<li>' + err + '</li>';
                        });
                        errorMsg += '</ul>';
                    }
                    $message.addClass('wptran-error').html(errorMsg);
                }
                $submitBtn.prop('disabled', false).text('Submit Payment');
            },
            error: function() {
                $message.addClass('wptran-error').html(wptran.strings.error);
                $submitBtn.prop('disabled', false).text('Submit Payment');
            }
        });
    });
    
    /**
     * Load documents
     */
    function loadDocuments() {
        var $container = $('.wptran-documents');
        if ($container.length === 0) {
            return;
        }
        
        // Add class to html and body immediately to trigger CSS rules
        $('html, body').addClass('wptran-documents-page');
        
        // Don't try to lock widths with JavaScript - let CSS handle it
        // The CSS rules with :has() should prevent any narrowing
        
        var $loading = $container.find('.wptran-loading');
        var $content = $container.find('.wptran-documents-content');
        
        var applNo = $container.data('appl-no');
        if (!applNo || applNo <= 0) {
            // Try to get from account summary on the page
            applNo = $('.wptran-customer-summary').data('appl-no') || $('.wptran-account-summary').data('appl-no') || 0;
        }
        
        // If still no application number, try to get it from multiple sources
        if (!applNo || applNo <= 0) {
            // First try customer summary
            $.ajax({
                url: wptran.ajax_url,
                type: 'POST',
                data: {
                    action: 'wptran_get_customer_summary',
                    nonce: wptran.nonce
                },
                success: function(summaryResponse) {
                    if (summaryResponse.success && summaryResponse.data) {
                        // Try multiple possible locations for application number
                        var data = summaryResponse.data;
                        
                        // Check accountHeader first (most common location)
                        if (data.accountHeader && data.accountHeader.applNo) {
                            applNo = data.accountHeader.applNo;
                        }
                        // Check accountProfile
                        else if (data.accountProfile && data.accountProfile.applicationNumber) {
                            applNo = data.accountProfile.applicationNumber;
                        }
                        // Check accountProfile.applNo
                        else if (data.accountProfile && data.accountProfile.applNo) {
                            applNo = data.accountProfile.applNo;
                        }
                        // Check at root level
                        else if (data.applicationNumber) {
                            applNo = data.applicationNumber;
                        }
                        else if (data.applNo) {
                            applNo = data.applNo;
                        }
                        
                        if (applNo && applNo > 0) {
                            $container.attr('data-appl-no', applNo);
                            loadDocumentsWithAppNo(applNo, $container, $loading, $content);
                            return;
                        }
                    }
                    
                    // If not found in summary, try getting from applications list
                    $.ajax({
                        url: wptran.ajax_url,
                        type: 'POST',
                        data: {
                            action: 'wptran_get_applications',
                            nonce: wptran.nonce
                        },
                        success: function(appsResponse) {
                            if (appsResponse.success && appsResponse.data && appsResponse.data.applications && appsResponse.data.applications.length > 0) {
                                // Use the first application number
                                applNo = appsResponse.data.applications[0].applNo;
                                if (applNo && applNo > 0) {
                                    $container.attr('data-appl-no', applNo);
                                    loadDocumentsWithAppNo(applNo, $container, $loading, $content);
                                    return;
                                }
                            }
                            
                            // If still no application number found
                            $loading.hide();
                            $content.html('<div class="wptran-error-message">' +
                                '<p><strong>No Application Found</strong></p>' +
                                '<p>This customer account does not have an active application number. Documents are only available for accounts with active applications.</p>' +
                                '<p>If you believe this is an error, please contact support.</p>' +
                                '</div>').show();
                        },
                        error: function() {
                            $loading.hide();
                            $content.html('<div class="wptran-error-message">' +
                                '<p><strong>Unable to Load Documents</strong></p>' +
                                '<p>We could not retrieve your application information. This may mean:</p>' +
                                '<ul>' +
                                '<li>Your account does not have an active application</li>' +
                                '<li>There was an error retrieving your account data</li>' +
                                '</ul>' +
                                '<p>Please try refreshing the page or contact support if the issue persists.</p>' +
                                '</div>').show();
                        }
                    });
                },
                error: function() {
                    // Try applications list as fallback
                    $.ajax({
                        url: wptran.ajax_url,
                        type: 'POST',
                        data: {
                            action: 'wptran_get_applications',
                            nonce: wptran.nonce
                        },
                        success: function(appsResponse) {
                            if (appsResponse.success && appsResponse.data && appsResponse.data.applications && appsResponse.data.applications.length > 0) {
                                applNo = appsResponse.data.applications[0].applNo;
                                if (applNo && applNo > 0) {
                                    $container.attr('data-appl-no', applNo);
                                    loadDocumentsWithAppNo(applNo, $container, $loading, $content);
                                    return;
                                }
                            }
                            
                            $loading.hide();
                            $content.html('<div class="wptran-error-message">' +
                                '<p><strong>Unable to Load Documents</strong></p>' +
                                '<p>We could not retrieve your application information. Please try refreshing the page or contact support.</p>' +
                                '</div>').show();
                        },
                        error: function() {
                            $loading.hide();
                            $content.html('<div class="wptran-error-message">' +
                                '<p><strong>Unable to Load Documents</strong></p>' +
                                '<p>There was an error retrieving your account information. Please try refreshing the page or contact support.</p>' +
                                '</div>').show();
                        }
                    });
                }
            });
            return;
        }
        
        loadDocumentsWithAppNo(applNo, $container, $loading, $content);
    }
    
    /**
     * Load documents with application number
     */
    function loadDocumentsWithAppNo(applNo, $container, $loading, $content) {
        
        var pdfOnly = $container.data('pdf-only') === 'true';
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_get_documents',
                nonce: wptran.nonce,
                appl_no: applNo,
                pdf_only: pdfOnly
            },
            success: function(response) {
                $loading.hide();
                if (response.success) {
                    // Insert content and then force width constraints
                    $content.html(formatDocuments(response.data)).show();
                    // CRITICAL: Force width constraints and remove problematic attributes
                    setTimeout(function() {
                        $content.find('.wptran-document-text-wrapper, .wptran-document-text').each(function() {
                            var $el = $(this);
                            // Force CSS
                            $el.css({
                                'width': '100%',
                                'max-width': '100%',
                                'min-width': '0',
                                'box-sizing': 'border-box'
                            });
                            // Remove width attributes from all child elements
                            $el.find('*').each(function() {
                                var $child = $(this);
                                // Remove width attribute
                                $child.removeAttr('width');
                                // Override inline width styles
                                var currentWidth = $child.css('width');
                                if (currentWidth && currentWidth !== 'auto' && currentWidth !== '100%') {
                                    $child.css('width', '100%');
                                }
                                // Force max-width
                                $child.css('max-width', '100%');
                                $child.css('box-sizing', 'border-box');
                            });
                        });
                    }, 100);
                } else {
                    $content.html('<p class="wptran-error">' + (response.data.message || 'Failed to load documents') + '</p>').show();
                }
            },
            error: function() {
                $loading.hide();
                $content.html('<p class="wptran-error">' + wptran.strings.error + '</p>').show();
            }
        });
    }
    
    /**
     * Format documents
     */
    function formatDocuments(data) {
        var html = '<div class="wptran-documents-list">';
        
        // eDocuments (statements)
        if (data.eDocumentsData && data.eDocumentsData.length > 0) {
            html += '<h4>Statements</h4><ul class="wptran-documents-list-items">';
            data.eDocumentsData.forEach(function(doc) {
                html += '<li>';
                html += '<a href="' + doc.eDocumentURL + '" target="_blank">';
                html += 'Statement - ' + formatDate(doc.eDocumentDate);
                html += '</a>';
                html += '</li>';
            });
            html += '</ul>';
        }
        
        // Documents
        if (data.documentsData && data.documentsData.length > 0) {
            html += '<h4>Documents</h4><ul class="wptran-documents-list-items">';
            data.documentsData.forEach(function(doc) {
                html += '<li>';
                html += '<strong>' + (doc.documentTitle || 'Document') + '</strong>';
                if (doc.documentText) {
                // Use iframe to completely isolate document HTML from page layout
                var iframeId = 'wptran-doc-' + doc.documentId;
                html += '<div class="wptran-document-text-wrapper" style="width: 100%; max-width: 100%; box-sizing: border-box; border: 1px solid #ddd; padding: 15px; margin: 15px 0; background: #fff;">';
                html += '<iframe id="' + iframeId + '" class="wptran-document-iframe" style="width: 100%; max-width: 100%; min-height: 400px; border: none; box-sizing: border-box;" sandbox="allow-same-origin"></iframe>';
                html += '</div>';
                // Write document content to iframe after it's created
                setTimeout(function() {
                    var iframe = document.getElementById(iframeId);
                    if (iframe && iframe.contentDocument) {
                        iframe.contentDocument.open();
                        iframe.contentDocument.write('<!DOCTYPE html><html><head><meta charset="UTF-8"><style>body{margin:0;padding:15px;font-family:sans-serif;}table{width:100%!important;max-width:100%!important;table-layout:fixed!important;}*{max-width:100%!important;box-sizing:border-box!important;word-wrap:break-word!important;}</style></head><body>' + doc.documentText + '</body></html>');
                        iframe.contentDocument.close();
                        // Adjust iframe height to content
                        setTimeout(function() {
                            if (iframe.contentDocument && iframe.contentDocument.body) {
                                iframe.style.height = (iframe.contentDocument.body.scrollHeight + 20) + 'px';
                            }
                        }, 100);
                    }
                }, 200);
            }
                html += '</li>';
            });
            html += '</ul>';
        }
        
        if ((!data.eDocumentsData || data.eDocumentsData.length === 0) && 
            (!data.documentsData || data.documentsData.length === 0)) {
            html += '<p>No documents available.</p>';
        }
        
        html += '</div>';
        return html;
    }
    
    /**
     * Format currency
     */
    function formatCurrency(amount) {
        if (amount === null || amount === undefined) return '0.00';
        return parseFloat(amount).toFixed(2);
    }
    
    /**
     * Format date
     */
    function formatDate(dateString) {
        if (!dateString) return 'N/A';
        var date = new Date(dateString);
        return date.toLocaleDateString();
    }
    
    /**
     * Load post transaction (Request Draw)
     */
    function loadPostTransaction() {
        var $container = $('.wptran-post-transaction');
        var $loading = $container.find('.wptran-loading');
        var $content = $container.find('.wptran-post-transaction-content');
        
        // Get account summary to get applNo and available credit
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_get_customer_summary',
                nonce: wptran.nonce
            },
            success: function(summaryResponse) {
                if (summaryResponse.success) {
                    var accountHeader = summaryResponse.data.accountHeader || {};
                    var accountConfig = summaryResponse.data.accountConfig || {};
                    var applNo = accountHeader.applNo || 0;
                    var availableCredit = accountHeader.availableCredit || 0;
                    var minDrawAmount = accountConfig.minimumDrawAmount || 0;
                    var incrementDrawAmount = accountConfig.incrementDrawAmount || 0;
                    var maxLoanAmount = accountConfig.maxloanAmount || 0;
                    
                    $loading.hide();
                    var html = formatPostTransaction(accountHeader, accountConfig);
                    $content.html(html).show();
                } else {
                    $loading.hide();
                    $content.html('<p class="wptran-error">' + (summaryResponse.data.message || 'Failed to load account information') + '</p>').show();
                }
            },
            error: function() {
                $loading.hide();
                $content.html('<p class="wptran-error">' + wptran.strings.error + '</p>').show();
            }
        });
    }
    
    /**
     * Format post transaction form
     */
    function formatPostTransaction(accountHeader, accountConfig) {
        var availableCredit = accountHeader.availableCredit || 0;
        var minDrawAmount = accountConfig.minimumDrawAmount || 0;
        var incrementDrawAmount = accountConfig.incrementDrawAmount || 0;
        var maxLoanAmount = accountConfig.maxloanAmount || 0;
        var isEligible = accountConfig.isEligibleForDraw || false;
        var drawMessage = accountConfig.drawMessage || '';
        
        var html = '<div class="wptran-post-transaction-info">';
        
        if (!isEligible && drawMessage) {
            html += '<div class="wptran-message wptran-error">' + escapeHtml(drawMessage) + '</div>';
        }
        
        html += '<div class="wptran-transaction-summary">';
        html += '<div class="wptran-section-header">Draw Information</div>';
        html += '<div class="wptran-summary-grid">';
        
        html += '<div class="wptran-summary-item wptran-readonly-field">';
        html += '<span class="wptran-summary-label">Available Credit:</span>';
        html += '<span class="wptran-summary-value">$' + formatCurrency(availableCredit) + '</span>';
        html += '</div>';
        
        if (minDrawAmount > 0) {
            html += '<div class="wptran-summary-item wptran-readonly-field">';
            html += '<span class="wptran-summary-label">Minimum Draw Amount:</span>';
            html += '<span class="wptran-summary-value">$' + formatCurrency(minDrawAmount) + '</span>';
            html += '</div>';
        }
        
        if (maxLoanAmount > 0) {
            html += '<div class="wptran-summary-item wptran-readonly-field">';
            html += '<span class="wptran-summary-label">Maximum Loan Amount:</span>';
            html += '<span class="wptran-summary-value">$' + formatCurrency(maxLoanAmount) + '</span>';
            html += '</div>';
        }
        
        html += '</div>'; // End summary-grid
        html += '</div>'; // End transaction-summary
        
        if (isEligible) {
            html += '<form id="wptran-post-transaction-form" class="wptran-post-transaction-form">';
            html += '<div class="wptran-form-group">';
            html += '<label>Transaction Amount</label>';
            html += '<input type="number" name="transaction_amount" step="0.01" min="' + minDrawAmount + '" max="' + (maxLoanAmount || availableCredit) + '" required>';
            html += '</div>';
            html += '<div class="wptran-form-group">';
            html += '<label>Transaction Date</label>';
            html += '<input type="date" name="transaction_date" required>';
            html += '</div>';
            html += '<div class="wptran-form-group">';
            html += '<label>Transaction Code</label>';
            html += '<select name="transaction_code" required>';
            html += '<option value="D">Draw</option>';
            html += '<option value="A">Advance</option>';
            html += '</select>';
            html += '</div>';
            html += '<div class="wptran-form-group">';
            html += '<label><input type="checkbox" name="is_same_day"> Same Day Processing</label>';
            html += '</div>';
            html += '<div class="wptran-form-group">';
            html += '<button type="submit" class="wptran-submit-btn">Request Draw</button>';
            html += '</div>';
            html += '<div class="wptran-message"></div>';
            html += '</form>';
        }
        
        html += '</div>';
        return html;
    }
    
    /**
     * Handle post transaction form submission
     */
    $(document).on('submit', '#wptran-post-transaction-form', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $message = $form.find('.wptran-message');
        var $submitBtn = $form.find('.wptran-submit-btn');
        
        $submitBtn.prop('disabled', true).text('Processing...');
        $message.removeClass('wptran-success wptran-error').html('');
        
        var transactionData = {
            action: 'wptran_post_transaction',
            nonce: wptran.nonce,
            transaction_amount: parseFloat($form.find('[name="transaction_amount"]').val()),
            transaction_date: $form.find('[name="transaction_date"]').val(),
            transaction_code: $form.find('[name="transaction_code"]').val(),
            is_same_day: $form.find('[name="is_same_day"]').is(':checked')
        };
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: transactionData,
            success: function(response) {
                if (response.success) {
                    $message.addClass('wptran-success').html(response.data.message || 'Transaction submitted successfully!');
                    $form[0].reset();
                    setTimeout(function() {
                        loadPostTransaction();
                    }, 2000);
                } else {
                    $message.addClass('wptran-error').html(response.data.message || 'Transaction failed');
                }
                $submitBtn.prop('disabled', false).text('Request Draw');
            },
            error: function() {
                $message.addClass('wptran-error').html(wptran.strings.error);
                $submitBtn.prop('disabled', false).text('Request Draw');
            }
        });
    });
    
    /**
     * Load applications
     */
    function loadApplications() {
        var $container = $('.wptran-applications');
        if ($container.length === 0) {
            return;
        }
        
        var $loading = $container.find('.wptran-loading');
        var $content = $container.find('.wptran-applications-content');
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_get_applications',
                nonce: wptran.nonce
            },
            success: function(response) {
                $loading.hide();
                
                if (response.success) {
                    // Check if the data indicates an error (status: false from API)
                    // Even if AJAX success is true, the API might return status: false
                    if (response.data && typeof response.data === 'object') {
                        // Check if API returned status: false
                        if (response.data.status === false) {
                            var errorMsg = response.data.statusDescription || 'Failed to load applications';
                            $content.html('<div class="wptran-error-message"><p><strong>Unable to Load Applications</strong></p><p>' + escapeHtml(errorMsg) + '</p></div>').show();
                            return;
                        }
                        
                        // Check if we have applications array (even if empty)
                        if (Array.isArray(response.data.applications)) {
                            $content.html(formatApplications(response.data)).show();
                            return;
                        }
                        
                        // Check if applications is null (might mean no applications exist)
                        if (response.data.applications === null) {
                            $content.html(formatApplications(response.data)).show();
                            return;
                        }
                    }
                    
                    // Try to format whatever data we have
                    $content.html(formatApplications(response.data)).show();
                } else {
                    // AJAX returned success: false
                    var errorMsg = 'Failed to load applications';
                    
                    if (response.data) {
                        if (response.data.error) {
                            errorMsg = response.data.error;
                        } else if (response.data.message) {
                            errorMsg = response.data.message;
                        } else if (response.data.statusDescription) {
                            errorMsg = response.data.statusDescription;
                        }
                    }
                    
                    $content.html('<div class="wptran-error-message"><p><strong>Unable to Load Applications</strong></p><p>' + escapeHtml(errorMsg) + '</p></div>').show();
                }
            },
            error: function(xhr, status, error) {
                $loading.hide();
                console.error('[WP_TRAN] Applications AJAX error:', {
                    status: status,
                    error: error,
                    statusCode: xhr.status,
                    responseText: xhr.responseText
                });
                $content.html('<p class="wptran-error">' + wptran.strings.error + '</p>').show();
            }
        });
    }
    
    /**
     * Format applications
     */
    function formatApplications(data) {
        var html = '<div class="wptran-applications-list">';
        
        // Handle different possible data structures
        var applications = null;
        
        if (Array.isArray(data)) {
            // Data is directly an array
            applications = data;
        } else if (data && Array.isArray(data.applications)) {
            // Data has applications property
            applications = data.applications;
        } else if (data && Array.isArray(data.data)) {
            // Data has data property with array
            applications = data.data;
        } else if (data && data.application) {
            // Single application object
            applications = [data.application];
        } else if (data && typeof data === 'object') {
            // Try to find any array property
            for (var key in data) {
                if (Array.isArray(data[key])) {
                    applications = data[key];
                    break;
                }
            }
        }
        
        if (applications && applications.length > 0) {
            html += '<table class="wptran-table"><thead><tr><th>Application #</th><th>Status</th><th>Pre-Approved Amount</th><th>Requested Amount</th><th>Actions</th></tr></thead><tbody>';
            applications.forEach(function(app) {
                html += '<tr>';
                html += '<td>' + escapeHtml(app.applNo || app.applicationNumber || 'N/A') + '</td>';
                html += '<td>' + escapeHtml(app.loanStatusCode || app.status || 'N/A') + '</td>';
                html += '<td>$' + formatCurrency(app.preApprovedAmount || app.preApproved || 0) + '</td>';
                html += '<td>$' + formatCurrency(app.requestedDrawAmount || app.requestedAmount || 0) + '</td>';
                html += '<td>';
                var applNo = app.applNo || app.applicationNumber || 0;
                if (!app.isOriginated && !app.hasOutStandingLoan) {
                    html += '<button type="button" class="wptran-update-app-btn" data-appl-no="' + applNo + '">Update</button> ';
                    html += '<button type="button" class="wptran-void-app-btn" data-appl-no="' + applNo + '">Void</button>';
                }
                html += '</td>';
                html += '</tr>';
            });
            html += '</tbody></table>';
        } else {
            html += '<p>No applications found.</p>';
        }
        
        html += '</div>';
        return html;
    }
    
    /**
     * Handle update application
     */
    $(document).on('click', '.wptran-update-app-btn', function() {
        var applNo = $(this).data('appl-no');
        var newAmount = prompt('Enter new requested draw amount:');
        if (newAmount && !isNaN(newAmount) && parseFloat(newAmount) > 0) {
            $.ajax({
                url: wptran.ajax_url,
                type: 'POST',
                data: {
                    action: 'wptran_update_application',
                    nonce: wptran.nonce,
                    requested_draw_amount: parseFloat(newAmount)
                },
                success: function(response) {
                    if (response.success) {
                        alert('Application updated successfully!');
                        loadApplications();
                    } else {
                        alert(response.data.message || 'Failed to update application');
                    }
                },
                error: function() {
                    alert(wptran.strings.error);
                }
            });
        }
    });
    
    /**
     * Handle void application
     */
    $(document).on('click', '.wptran-void-app-btn', function() {
        var applNo = $(this).data('appl-no');
        var voidReason = prompt('Enter reason for voiding this application:');
        if (voidReason) {
            $.ajax({
                url: wptran.ajax_url,
                type: 'POST',
                data: {
                    action: 'wptran_void_application',
                    nonce: wptran.nonce,
                    void_reason: voidReason
                },
                success: function(response) {
                    if (response.success) {
                        alert('Application voided successfully!');
                        loadApplications();
                    } else {
                        alert(response.data.message || 'Failed to void application');
                    }
                },
                error: function() {
                    alert(wptran.strings.error);
                }
            });
        }
    });
    
    /**
     * Load update profile form
     */
    function loadUpdateProfile() {
        var $container = $('.wptran-update-profile');
        var $loading = $container.find('.wptran-loading');
        var $content = $container.find('.wptran-profile-content');
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_get_customer_summary',
                nonce: wptran.nonce
            },
            success: function(response) {
                $loading.hide();
                if (response.success) {
                    var accountProfile = response.data.accountProfile || {};
                    var preferences = response.data.preferences || {};
                    
                    var html = formatUpdateProfile(accountProfile, preferences);
                    $content.html(html).show();
                } else {
                    $content.html('<p class="wptran-error">' + (response.data.message || 'Failed to load profile') + '</p>').show();
                }
            },
            error: function() {
                $loading.hide();
                $content.html('<p class="wptran-error">' + wptran.strings.error + '</p>').show();
            }
        });
    }
    
    /**
     * Format update profile form
     */
    function formatUpdateProfile(accountProfile, preferences) {
        var html = '<div class="wptran-profile-wrapper">';
        html += '<form id="wptran-update-profile-form" class="wptran-update-profile-form">';
        
        // Personal Information Section
        html += '<div class="wptran-profile-section">';
        html += '<h4 class="wptran-profile-section-title">Personal Information</h4>';
        
        html += '<div class="wptran-form-group">';
        html += '<label>First Name</label>';
        html += '<input type="text" name="firstName" value="' + escapeHtml(String(accountProfile.firstName || '')) + '">';
        html += '</div>';
        
        html += '<div class="wptran-form-group">';
        html += '<label>Last Name</label>';
        html += '<input type="text" name="lastName" value="' + escapeHtml(String(accountProfile.lastName || '')) + '">';
        html += '</div>';
        
        html += '<div class="wptran-form-group">';
        html += '<label>Email *</label>';
        html += '<input type="email" name="custEmail" value="' + escapeHtml(String(accountProfile.custEmail || '')) + '" required>';
        html += '</div>';
        
        html += '<div class="wptran-form-group">';
        html += '<label>Mobile Number</label>';
        html += '<input type="tel" name="mobileNumber" value="' + escapeHtml(String(accountProfile.mobileNumber || '')) + '" maxlength="10">';
        html += '</div>';
        
        html += '<div class="wptran-form-group">';
        html += '<label>Phone Number</label>';
        html += '<input type="tel" name="phoneNumber" value="' + escapeHtml(String(accountProfile.phoneNumber || '')) + '" maxlength="10">';
        html += '</div>';
        
        html += '</div>'; // End Personal Information Section
        
        // Address Information Section
        html += '<div class="wptran-profile-section">';
        html += '<h4 class="wptran-profile-section-title">Address Information</h4>';
        
        html += '<div class="wptran-form-group">';
        html += '<label>Address</label>';
        html += '<input type="text" name="address" value="' + escapeHtml(String(accountProfile.address || '')) + '">';
        html += '</div>';
        
        html += '<div class="wptran-form-group">';
        html += '<label>City</label>';
        html += '<input type="text" name="city" value="' + escapeHtml(String(accountProfile.city || '')) + '">';
        html += '</div>';
        
        html += '<div class="wptran-form-group">';
        html += '<label>State</label>';
        html += '<input type="text" name="state" value="' + escapeHtml(String(accountProfile.state || '')) + '">';
        html += '</div>';
        
        html += '<div class="wptran-form-group">';
        html += '<label>Zip Code</label>';
        html += '<input type="text" name="zipCode" value="' + escapeHtml(String(accountProfile.zipCode || '')) + '">';
        html += '</div>';
        
        html += '</div>'; // End Address Information Section
        
        // Communication Preferences Section
        html += '<div class="wptran-profile-section">';
        html += '<h4 class="wptran-profile-section-title">Communication Preferences</h4>';
        
        html += '<div class="wptran-form-group">';
        html += '<label><input type="checkbox" name="allowMarketingEmails" ' + (preferences.allowMarketingEmails ? 'checked' : '') + '> Allow Marketing Emails</label>';
        html += '</div>';
        
        html += '<div class="wptran-form-group">';
        html += '<label><input type="checkbox" name="allowMarketingCalls" ' + (preferences.allowMarketingCalls ? 'checked' : '') + '> Allow Marketing Calls</label>';
        html += '</div>';
        
        html += '<div class="wptran-form-group">';
        html += '<label><input type="checkbox" name="allowMarketingTexts" ' + (preferences.allowMarketingTexts ? 'checked' : '') + '> Allow Marketing Texts</label>';
        html += '</div>';
        
        html += '<div class="wptran-form-group">';
        html += '<label><input type="checkbox" name="allowServicingTexts" ' + (preferences.allowServicingTexts ? 'checked' : '') + '> Allow Servicing Texts</label>';
        html += '</div>';
        
        html += '</div>'; // End Communication Preferences Section
        
        html += '<div class="wptran-form-group">';
        html += '<button type="submit" class="wptran-submit-btn">Update Profile</button>';
        html += '</div>';
        html += '<div class="wptran-message"></div>';
        html += '</form>';
        html += '</div>'; // End profile-wrapper
        
        return html;
    }
    
    /**
     * Handle update profile form submission
     */
    $(document).on('submit', '#wptran-update-profile-form', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $message = $form.find('.wptran-message');
        var $submitBtn = $form.find('.wptran-submit-btn');
        
        $submitBtn.prop('disabled', true).text('Updating...');
        $message.removeClass('wptran-success wptran-error').html('');
        
        var formData = {
            action: 'wptran_update_customer_profile',
            nonce: wptran.nonce,
            firstName: $form.find('[name="firstName"]').val(),
            lastName: $form.find('[name="lastName"]').val(),
            custEmail: $form.find('[name="custEmail"]').val(),
            mobileNumber: $form.find('[name="mobileNumber"]').val(),
            phoneNumber: $form.find('[name="phoneNumber"]').val(),
            address: $form.find('[name="address"]').val(),
            city: $form.find('[name="city"]').val(),
            state: $form.find('[name="state"]').val(),
            zipCode: $form.find('[name="zipCode"]').val()
        };
        
        // Add preferences
        var preferences = {
            allowMarketingEmails: $form.find('[name="allowMarketingEmails"]').is(':checked'),
            allowMarketingCalls: $form.find('[name="allowMarketingCalls"]').is(':checked'),
            allowMarketingTexts: $form.find('[name="allowMarketingTexts"]').is(':checked'),
            allowServicingTexts: $form.find('[name="allowServicingTexts"]').is(':checked')
        };
        formData.preferences = preferences;
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    $message.addClass('wptran-success').html(response.data.message || 'Profile updated successfully!');
                    setTimeout(function() {
                        loadUpdateProfile();
                    }, 1500);
                } else {
                    $message.addClass('wptran-error').html(response.data.message || 'Failed to update profile');
                }
                $submitBtn.prop('disabled', false).text('Update Profile');
            },
            error: function() {
                $message.addClass('wptran-error').html(wptran.strings.error);
                $submitBtn.prop('disabled', false).text('Update Profile');
            }
        });
    });
    
    /**
     * Load save note form
     */
    function loadSaveNote() {
        var $container = $('.wptran-save-note');
        var $content = $container.find('.wptran-note-content');
        
        var html = '<div class="wptran-save-note-wrapper">';
        html += '<form id="wptran-save-note-form" class="wptran-save-note-form">';
        html += '<div class="wptran-form-group">';
        html += '<label>New Note</label>';
        html += '<textarea name="note" rows="5" required></textarea>';
        html += '</div>';
        html += '<div class="wptran-form-group">';
        html += '<label><input type="checkbox" name="is_urgent"> Mark as Urgent</label>';
        html += '</div>';
        html += '<div class="wptran-form-group">';
        html += '<button type="submit" class="wptran-submit-btn">Save Note</button>';
        html += '</div>';
        html += '<div class="wptran-message"></div>';
        html += '</form>';
        html += '<div class="wptran-saved-notes" style="margin-top: 30px;">';
        html += '<h4>Saved Notes</h4>';
        html += '<div class="wptran-notes-list"></div>';
        html += '</div>';
        html += '</div>';
        
        $content.html(html);
        
        // Load saved notes
        loadSavedNotes();
    }
    
    /**
     * Load saved notes
     */
    function loadSavedNotes() {
        var $notesList = $('.wptran-notes-list');
        if (!$notesList.length) {
            return; // Notes list container not found
        }
        
        $notesList.html('<div class="wptran-loading">Loading notes...</div>');
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_get_notes',
                nonce: wptran.nonce
            },
            success: function(response) {
                if (response.success) {
                    if (response.data && response.data.notes && response.data.notes.length > 0) {
                        var html = '<ul class="wptran-notes-items">';
                        response.data.notes.forEach(function(note) {
                            // Parse date - handle MySQL datetime format
                            var dateStr = 'Unknown date';
                            if (note.created_at) {
                                try {
                                    // MySQL datetime format: YYYY-MM-DD HH:MM:SS
                                    var date = new Date(note.created_at.replace(' ', 'T'));
                                    if (!isNaN(date.getTime())) {
                                        dateStr = date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
                                    } else {
                                        dateStr = note.created_at; // Fallback to raw value
                                    }
                                } catch (e) {
                                    dateStr = note.created_at; // Fallback to raw value
                                }
                            }
                            
                            html += '<li class="wptran-note-item' + (note.is_urgent ? ' wptran-note-urgent' : '') + '">';
                            if (note.is_urgent) {
                                html += '<span class="wptran-urgent-badge">Urgent</span>';
                            }
                            html += '<div class="wptran-note-text">' + escapeHtml(note.note) + '</div>';
                            html += '<div class="wptran-note-date">' + escapeHtml(dateStr) + '</div>';
                            html += '</li>';
                        });
                        html += '</ul>';
                        $notesList.html(html);
                    } else {
                        $notesList.html('<p class="wptran-info">No saved notes yet.</p>');
                    }
                } else {
                    $notesList.html('<p class="wptran-error">' + (response.data && response.data.message ? response.data.message : 'Failed to load notes.') + '</p>');
                }
            },
            error: function(xhr, status, error) {
                console.error('[WP_TRAN] Error loading notes:', status, error, xhr);
                $notesList.html('<p class="wptran-error">Failed to load notes. Please try again.</p>');
            }
        });
    }
    
    /**
     * Handle save note form submission
     */
    $(document).on('submit', '#wptran-save-note-form', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $message = $form.find('.wptran-message');
        var $submitBtn = $form.find('.wptran-submit-btn');
        
        $submitBtn.prop('disabled', true).text('Saving...');
        $message.removeClass('wptran-success wptran-error').html('');
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_save_note',
                nonce: wptran.nonce,
                note: $form.find('[name="note"]').val(),
                is_urgent: $form.find('[name="is_urgent"]').is(':checked')
            },
            success: function(response) {
                if (response.success) {
                    $message.addClass('wptran-success').html(response.data.message || 'Note saved successfully!');
                    $form[0].reset();
                    // Reload saved notes
                    setTimeout(function() {
                        loadSavedNotes();
                    }, 500);
                } else {
                    $message.addClass('wptran-error').html(response.data.message || 'Failed to save note');
                }
                $submitBtn.prop('disabled', false).text('Save Note');
            },
            error: function() {
                $message.addClass('wptran-error').html(wptran.strings.error);
                $submitBtn.prop('disabled', false).text('Save Note');
            }
        });
    });
    
    /**
     * Load contact us form
     */
    function loadContactUs() {
        var $container = $('.wptran-contact-us');
        var $content = $container.find('.wptran-contact-content');
        
        // Get customer info from account summary
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_get_customer_summary',
                nonce: wptran.nonce
            },
            success: function(response) {
                var accountProfile = (response.success && response.data.accountProfile) ? response.data.accountProfile : {};
                
                var html = '';
                
                // Add contact information cards at the top
                if (wptran.contact_info && (wptran.contact_info.phone || wptran.contact_info.email || wptran.contact_info.address)) {
                    html += '<div class="wptran-contact-info-cards">';
                    if (wptran.contact_info.phone) {
                        html += '<div class="wptran-contact-card">';
                        html += '<div class="wptran-contact-card-icon">📞</div>';
                        html += '<div class="wptran-contact-card-label">Phone</div>';
                        html += '<div class="wptran-contact-card-value">' + escapeHtml(wptran.contact_info.phone) + '</div>';
                        html += '</div>';
                    }
                    if (wptran.contact_info.email) {
                        html += '<div class="wptran-contact-card">';
                        html += '<div class="wptran-contact-card-icon">✉️</div>';
                        html += '<div class="wptran-contact-card-label">Email</div>';
                        html += '<div class="wptran-contact-card-value"><a href="mailto:' + escapeHtml(wptran.contact_info.email) + '">' + escapeHtml(wptran.contact_info.email) + '</a></div>';
                        html += '</div>';
                    }
                    if (wptran.contact_info.address) {
                        html += '<div class="wptran-contact-card">';
                        html += '<div class="wptran-contact-card-icon">📍</div>';
                        html += '<div class="wptran-contact-card-label">Address</div>';
                        html += '<div class="wptran-contact-card-value">' + escapeHtml(wptran.contact_info.address).replace(/\n/g, '<br>') + '</div>';
                        html += '</div>';
                    }
                    html += '</div>';
                }
                
                html += '<form id="wptran-contact-us-form" class="wptran-contact-us-form">';
                html += '<div class="wptran-form-group">';
                html += '<label>First Name *</label>';
                html += '<input type="text" name="first_name" value="' + (accountProfile.firstName || '') + '" required>';
                html += '</div>';
                html += '<div class="wptran-form-group">';
                html += '<label>Last Name *</label>';
                html += '<input type="text" name="last_name" value="' + (accountProfile.lastName || '') + '" required>';
                html += '</div>';
                html += '<div class="wptran-form-group">';
                html += '<label>Email *</label>';
                html += '<input type="email" name="contact_email" value="' + (accountProfile.custEmail || '') + '" required>';
                html += '</div>';
                html += '<div class="wptran-form-group">';
                html += '<label>Phone</label>';
                html += '<input type="tel" name="contact_phone" value="' + (accountProfile.mobileNumber || accountProfile.phoneNumber || '') + '">';
                html += '</div>';
                html += '<div class="wptran-form-group">';
                html += '<label>Category *</label>';
                html += '<select name="message_category" required>';
                html += '<option value="">Select Category</option>';
                html += '<option value="General">General Inquiry</option>';
                html += '<option value="Payment">Payment Question</option>';
                html += '<option value="Account">Account Question</option>';
                html += '<option value="Technical">Technical Support</option>';
                html += '<option value="Other">Other</option>';
                html += '</select>';
                html += '</div>';
                html += '<div class="wptran-form-group">';
                html += '<label>Message *</label>';
                html += '<textarea name="message_body" rows="6" required></textarea>';
                html += '</div>';
                html += '<div class="wptran-form-group">';
                html += '<button type="submit" class="wptran-submit-btn">Send Message</button>';
                html += '</div>';
                html += '<div class="wptran-message"></div>';
                html += '</form>';
                
                $content.html(html);
            },
            error: function() {
                var html = '';
                
                // Add contact information cards at the top
                if (wptran.contact_info && (wptran.contact_info.phone || wptran.contact_info.email || wptran.contact_info.address)) {
                    html += '<div class="wptran-contact-info-cards">';
                    if (wptran.contact_info.phone) {
                        html += '<div class="wptran-contact-card">';
                        html += '<div class="wptran-contact-card-icon">📞</div>';
                        html += '<div class="wptran-contact-card-label">Phone</div>';
                        html += '<div class="wptran-contact-card-value">' + escapeHtml(wptran.contact_info.phone) + '</div>';
                        html += '</div>';
                    }
                    if (wptran.contact_info.email) {
                        html += '<div class="wptran-contact-card">';
                        html += '<div class="wptran-contact-card-icon">✉️</div>';
                        html += '<div class="wptran-contact-card-label">Email</div>';
                        html += '<div class="wptran-contact-card-value"><a href="mailto:' + escapeHtml(wptran.contact_info.email) + '">' + escapeHtml(wptran.contact_info.email) + '</a></div>';
                        html += '</div>';
                    }
                    if (wptran.contact_info.address) {
                        html += '<div class="wptran-contact-card">';
                        html += '<div class="wptran-contact-card-icon">📍</div>';
                        html += '<div class="wptran-contact-card-label">Address</div>';
                        html += '<div class="wptran-contact-card-value">' + escapeHtml(wptran.contact_info.address).replace(/\n/g, '<br>') + '</div>';
                        html += '</div>';
                    }
                    html += '</div>';
                }
                
                html += '<form id="wptran-contact-us-form" class="wptran-contact-us-form">';
                html += '<div class="wptran-form-group"><label>First Name *</label><input type="text" name="first_name" required></div>';
                html += '<div class="wptran-form-group"><label>Last Name *</label><input type="text" name="last_name" required></div>';
                html += '<div class="wptran-form-group"><label>Email *</label><input type="email" name="contact_email" required></div>';
                html += '<div class="wptran-form-group"><label>Phone</label><input type="tel" name="contact_phone"></div>';
                html += '<div class="wptran-form-group"><label>Category *</label><select name="message_category" required><option value="">Select Category</option><option value="General">General Inquiry</option><option value="Payment">Payment Question</option><option value="Account">Account Question</option><option value="Technical">Technical Support</option><option value="Other">Other</option></select></div>';
                html += '<div class="wptran-form-group"><label>Message *</label><textarea name="message_body" rows="6" required></textarea></div>';
                html += '<div class="wptran-form-group"><button type="submit" class="wptran-submit-btn">Send Message</button></div>';
                html += '<div class="wptran-message"></div>';
                html += '</form>';
                
                $content.html(html);
            }
        });
    }
    
    /**
     * Handle contact us form submission
     */
    $(document).on('submit', '#wptran-contact-us-form', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $message = $form.find('.wptran-message');
        var $submitBtn = $form.find('.wptran-submit-btn');
        
        $submitBtn.prop('disabled', true).text('Sending...');
        $message.removeClass('wptran-success wptran-error').html('');
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_contact_us',
                nonce: wptran.nonce,
                first_name: $form.find('[name="first_name"]').val(),
                last_name: $form.find('[name="last_name"]').val(),
                contact_email: $form.find('[name="contact_email"]').val(),
                contact_phone: $form.find('[name="contact_phone"]').val(),
                message_category: $form.find('[name="message_category"]').val(),
                message_body: $form.find('[name="message_body"]').val()
            },
            success: function(response) {
                if (response.success) {
                    $message.addClass('wptran-success').html(response.data.message || 'Message sent successfully!');
                    $form[0].reset();
                } else {
                    $message.addClass('wptran-error').html(response.data.message || 'Failed to send message');
                }
                $submitBtn.prop('disabled', false).text('Send Message');
            },
            error: function() {
                $message.addClass('wptran-error').html(wptran.strings.error);
                $submitBtn.prop('disabled', false).text('Send Message');
            }
        });
    });
    
    // E-Signature handler
    $(document).on('submit', '#wptran-save-signatures-form', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $message = $form.find('.wptran-message');
        var $submitBtn = $form.find('.wptran-submit-btn');
        
        $submitBtn.prop('disabled', true).text('Saving...');
        $message.removeClass('wptran-success wptran-error').html('');
        
        // Collect all signatures
        var signaturesData = [];
        $form.find('.wptran-signature-document').each(function() {
            var $doc = $(this);
            var documentId = $doc.data('document-id');
            var signatureText = $doc.find('[name="signature_text"]').val();
            
            if (documentId && signatureText && signatureText.length >= 3) {
                signaturesData.push({
                    documentId: parseInt(documentId),
                    eSignatureText: signatureText,
                    eSignatureIPAddress: $doc.data('ip-address') || '',
                    eSignatureDate: new Date().toISOString()
                });
            }
        });
        
        if (signaturesData.length === 0) {
            $message.addClass('wptran-error').html('Please provide at least one signature.');
            $submitBtn.prop('disabled', false).text('Submit Signatures');
            return;
        }
        
        var paymentMethodId = $form.find('[name="payment_method_id"]').val() || null;
        var isMilitaryPersonnel = $form.find('[name="is_military_personnel"]').is(':checked');
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_save_signatures',
                nonce: wptran.nonce,
                signatures_data: signaturesData,
                payment_method_id: paymentMethodId,
                is_military_personnel: isMilitaryPersonnel
            },
            success: function(response) {
                if (response.success) {
                    $message.addClass('wptran-success').html(response.data.message || 'Signatures saved successfully!');
                    setTimeout(function() {
                        // Redirect to return URL if provided, otherwise reload
                        if (window.wptranReturnUrl) {
                            window.location.href = window.wptranReturnUrl;
                        } else {
                            location.reload();
                        }
                    }, 2000);
                } else {
                    $message.addClass('wptran-error').html(response.data.message || 'Failed to save signatures');
                    $submitBtn.prop('disabled', false).text('Submit Signatures');
                }
            },
            error: function() {
                $message.addClass('wptran-error').html(wptran.strings.error);
                $submitBtn.prop('disabled', false).text('Submit Signatures');
            }
        });
    });
    
    function loadESignature() {
        var $container = $('.wptran-esignature');
        var $content = $container.find('.wptran-esignature-content');
        
        // Check for URL parameters (from other plugins or direct links)
        var urlParams = new URLSearchParams(window.location.search);
        var urlApplNo = urlParams.get('appl_no');
        var urlDocumentId = urlParams.get('document_id');
        var urlReturnUrl = urlParams.get('return_url');
        var urlPaymentMethodId = urlParams.get('payment_method_id');
        
        // Store return URL for after signing
        if (urlReturnUrl) {
            window.wptranReturnUrl = urlReturnUrl;
        }
        
        // Get user's IP address
        var userIP = '';
        $.ajax({
            url: 'https://api.ipify.org?format=json',
            type: 'GET',
            async: false,
            success: function(data) {
                userIP = data.ip || '';
            }
        });
        
        // If application number provided in URL, use it directly
        if (urlApplNo && urlApplNo > 0) {
            loadDocumentsForSignature(parseInt(urlApplNo), userIP, $content, urlDocumentId ? parseInt(urlDocumentId) : null, urlPaymentMethodId ? parseInt(urlPaymentMethodId) : null);
            return;
        }
        
        // Get account summary to check if signatures are required
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_get_customer_summary',
                nonce: wptran.nonce
            },
            success: function(summaryResponse) {
                var requiresSignature = false;
                var applNo = null;
                
                if (summaryResponse.success && summaryResponse.data) {
                    var data = summaryResponse.data;
                    requiresSignature = data.accountHeader && data.accountHeader.requiresESignature;
                    
                    // Try multiple possible locations for application number (same logic as loadDocuments)
                    if (data.accountHeader && data.accountHeader.applNo) {
                        applNo = data.accountHeader.applNo;
                    }
                    else if (data.accountProfile && data.accountProfile.applicationNumber) {
                        applNo = data.accountProfile.applicationNumber;
                    }
                    else if (data.accountProfile && data.accountProfile.applNo) {
                        applNo = data.accountProfile.applNo;
                    }
                    else if (data.applicationNumber) {
                        applNo = data.applicationNumber;
                    }
                    else if (data.applNo) {
                        applNo = data.applNo;
                    }
                }
                
                if (!requiresSignature) {
                    $content.html('<div class="wptran-info-message"><p>No documents require signatures at this time.</p></div>');
                    return;
                }
                
                // If no application number found, try to get it from applications endpoint
                if (!applNo || applNo <= 0) {
                    $.ajax({
                        url: wptran.ajax_url,
                        type: 'POST',
                        data: {
                            action: 'wptran_get_applications',
                            nonce: wptran.nonce
                        },
                        success: function(appsResponse) {
                            if (appsResponse.success && appsResponse.data && appsResponse.data.applications && appsResponse.data.applications.length > 0) {
                                applNo = appsResponse.data.applications[0].applNo || appsResponse.data.applications[0].applicationNumber;
                            }
                            
                            if (applNo && applNo > 0) {
                                loadDocumentsForSignature(applNo, userIP, $content, urlDocumentId ? parseInt(urlDocumentId) : null, urlPaymentMethodId ? parseInt(urlPaymentMethodId) : null);
                            } else {
                                $content.html('<div class="wptran-error-message"><p>Application number is required to load documents for signature. Please ensure you have an active application.</p></div>');
                            }
                        },
                        error: function() {
                            $content.html('<div class="wptran-error-message"><p>Application number is required to load documents for signature. Please ensure you have an active application.</p></div>');
                        }
                    });
                } else {
                    loadDocumentsForSignature(applNo, userIP, $content, urlDocumentId ? parseInt(urlDocumentId) : null, urlPaymentMethodId ? parseInt(urlPaymentMethodId) : null);
                }
            },
            error: function() {
                $content.html('<div class="wptran-error-message"><p>Error loading account information. Please try again later.</p></div>');
            }
        });
    }
    
    function loadDocumentsForSignature(applNo, userIP, $content, specificDocumentId, paymentMethodId) {
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_get_documents',
                nonce: wptran.nonce,
                appl_no: applNo,
                pdf_only: false
            },
            success: function(docsResponse) {
                if (docsResponse.success && docsResponse.data && docsResponse.data.documentsData) {
                    var documents = docsResponse.data.documentsData;
                    var documentsNeedingSignature = documents.filter(function(doc) {
                        // If specific document ID provided, only show that document
                        if (specificDocumentId && doc.documentId !== specificDocumentId) {
                            return false;
                        }
                        return doc.eSigCount > 0 && (!doc.signaturesData || doc.signaturesData.length < doc.eSigCount);
                    });
                    
                    if (documentsNeedingSignature.length === 0) {
                        $content.html('<div class="wptran-info-message"><p>All documents have been signed.</p></div>');
                        return;
                    }
                    
                    formatESignature(documentsNeedingSignature, userIP, $content, paymentMethodId);
                } else {
                    $content.html('<div class="wptran-error-message"><p>Failed to load documents. Please try again later.</p></div>');
                }
            },
            error: function() {
                $content.html('<div class="wptran-error-message"><p>Error loading documents. Please try again later.</p></div>');
            }
        });
    }
    
    function formatESignature(documents, userIP, $content, paymentMethodId) {
        var html = '<form id="wptran-save-signatures-form" class="wptran-signatures-form">';
        html += '<h3>Documents Requiring Signature</h3>';
        html += '<p>Please review and sign the following documents:</p>';
        
        documents.forEach(function(doc, index) {
            var existingSignatures = doc.signaturesData || [];
            var signaturesNeeded = doc.eSigCount - existingSignatures.length;
            
            html += '<div class="wptran-signature-document" data-document-id="' + doc.documentId + '" data-ip-address="' + escapeHtml(userIP) + '">';
            html += '<div class="wptran-document-header">';
            html += '<h4>' + escapeHtml(doc.documentTitle || 'Document ' + doc.documentId) + '</h4>';
            html += '<p class="wptran-signature-status">Signatures needed: ' + signaturesNeeded + ' of ' + doc.eSigCount + '</p>';
            html += '</div>';
            
            if (doc.documentText) {
                // Use iframe to completely isolate document HTML from page layout
                var iframeId = 'wptran-esignature-doc-' + doc.documentId;
                html += '<div class="wptran-document-text-wrapper" style="width: 100%; max-width: 100%; box-sizing: border-box; border: 1px solid #ddd; padding: 15px; margin: 15px 0; background: #fff;">';
                html += '<iframe id="' + iframeId + '" class="wptran-document-iframe" style="width: 100%; max-width: 100%; min-height: 400px; border: none; box-sizing: border-box;" sandbox="allow-same-origin"></iframe>';
                html += '</div>';
                // Write document content to iframe after it's created
                setTimeout(function() {
                    var iframe = document.getElementById(iframeId);
                    if (iframe && iframe.contentDocument) {
                        iframe.contentDocument.open();
                        iframe.contentDocument.write('<!DOCTYPE html><html><head><meta charset="UTF-8"><style>body{margin:0;padding:15px;font-family:sans-serif;}table{width:100%!important;max-width:100%!important;table-layout:fixed!important;}*{max-width:100%!important;box-sizing:border-box!important;word-wrap:break-word!important;}</style></head><body>' + doc.documentText + '</body></html>');
                        iframe.contentDocument.close();
                        // Adjust iframe height to content
                        setTimeout(function() {
                            if (iframe.contentDocument && iframe.contentDocument.body) {
                                iframe.style.height = (iframe.contentDocument.body.scrollHeight + 20) + 'px';
                            }
                        }, 100);
                    }
                }, 200);
            }
            
            if (existingSignatures.length > 0) {
                html += '<div class="wptran-existing-signatures" style="margin: 15px 0; padding: 10px; background: #e8f5e9; border-left: 3px solid #4caf50;">';
                html += '<strong>Existing Signatures:</strong><ul>';
                existingSignatures.forEach(function(sig) {
                    html += '<li>' + escapeHtml(sig.eSignatureText) + ' - ' + (sig.eSignatureDate ? new Date(sig.eSignatureDate).toLocaleString() : '') + '</li>';
                });
                html += '</ul></div>';
            }
            
            if (signaturesNeeded > 0) {
                html += '<div class="wptran-form-group">';
                html += '<label>Your Full Name (Signature) *</label>';
                html += '<input type="text" name="signature_text" required minlength="3" placeholder="Type your full name to sign">';
                html += '<small>By typing your name, you are providing your electronic signature.</small>';
                html += '</div>';
            }
            
            html += '</div>';
        });
        
        html += '<div class="wptran-form-group">';
        html += '<label><input type="checkbox" name="is_military_personnel"> I am a military personnel</label>';
        html += '</div>';
        
        // Store payment method ID if provided
        if (paymentMethodId) {
            html += '<input type="hidden" name="payment_method_id" value="' + paymentMethodId + '">';
        }
        
        html += '<div class="wptran-form-group">';
        html += '<button type="submit" class="wptran-submit-btn">Submit Signatures</button>';
        html += '</div>';
        html += '<div class="wptran-message"></div>';
        html += '</form>';
        
        $content.html(html);
        
        // CRITICAL: Force width constraints and remove problematic attributes
        setTimeout(function() {
            $content.find('.wptran-document-text-wrapper, .wptran-document-text').each(function() {
                var $el = $(this);
                // Force CSS
                $el.css({
                    'width': '100%',
                    'max-width': '100%',
                    'min-width': '0',
                    'box-sizing': 'border-box'
                });
                // Remove width attributes from all child elements
                $el.find('*').each(function() {
                    var $child = $(this);
                    // Remove width attribute
                    $child.removeAttr('width');
                    // Override inline width styles
                    var currentWidth = $child.css('width');
                    if (currentWidth && currentWidth !== 'auto' && currentWidth !== '100%') {
                        $child.css('width', '100%');
                    }
                    // Force max-width
                    $child.css('max-width', '100%');
                    $child.css('box-sizing', 'border-box');
                });
            });
        }, 100);
    }
    
    /**
     * Create Password Form Handler
     */
    $(document).on('submit', '#wptran-create-password-form', function(e) {
        e.preventDefault();
        var $form = $(this);
        var $message = $form.find('.wptran-message');
        var $submitBtn = $form.find('.wptran-submit-btn');
        
        $submitBtn.prop('disabled', true).text('Creating Account...');
        $message.removeClass('wptran-success wptran-error').html('');
        
        var formData = {
            action: 'wptran_register',
            nonce: wptran.nonce,
            email: $form.find('[name="email"]').val(),
            password: $form.find('[name="password"]').val(),
            confirm_password: $form.find('[name="confirm_password"]').val(),
            first_name: $form.find('[name="first_name"]').val(),
            last_name: $form.find('[name="last_name"]').val()
        };
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    $message.addClass('wptran-success').html('Account created successfully! Redirecting...');
                    setTimeout(function() {
                        window.location.href = wptran.page_urls.dashboard;
                    }, 1500);
                } else {
                    $message.addClass('wptran-error').html(response.data.message || 'Failed to create account');
                }
                $submitBtn.prop('disabled', false).text('Create Account');
            },
            error: function() {
                $message.addClass('wptran-error').html('An error occurred. Please try again.');
                $submitBtn.prop('disabled', false).text('Create Account');
            }
        });
    });
    
    /**
     * Send OTP for Account Creation
     */
    $(document).on('click', '#wptran-send-otp-btn', function() {
        var $btn = $(this);
        var $form = $('#wptran-create-password-form');
        var phoneNumber = $form.find('[name="phone_number_2fa"]').val();
        
        if (!phoneNumber || phoneNumber.length !== 10) {
            alert('Please enter a valid 10-digit phone number');
            return;
        }
        
        $btn.prop('disabled', true).text('Sending...');
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_send_sms_otp',
                nonce: wptran.nonce,
                phone_number: phoneNumber
            },
            success: function(response) {
                if (response.success) {
                    $('#wptran-otp-verify-group').show();
                    $btn.text('OTP Sent!');
                } else {
                    alert(response.data.message || 'Failed to send OTP');
                    $btn.prop('disabled', false).text('Send OTP Code');
                }
            },
            error: function() {
                alert('An error occurred. Please try again.');
                $btn.prop('disabled', false).text('Send OTP Code');
            }
        });
    });
    
    /**
     * Verify OTP for Account Creation
     */
    $(document).on('click', '#wptran-verify-otp-btn', function() {
        var $btn = $(this);
        var $form = $('#wptran-create-password-form');
        var otpCode = $form.find('[name="otp_code"]').val();
        var phoneNumber = $form.find('[name="phone_number_2fa"]').val();
        
        if (!otpCode) {
            alert('Please enter the OTP code');
            return;
        }
        
        $btn.prop('disabled', true).text('Verifying...');
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_verify_sms_otp',
                nonce: wptran.nonce,
                pin: otpCode,
                mobile_number: phoneNumber
            },
            success: function(response) {
                if (response.success) {
                    $btn.text('Verified!').addClass('wptran-success');
                    $form.find('.wptran-2fa-section').addClass('wptran-verified');
                } else {
                    alert(response.data.message || 'Invalid OTP code');
                    $btn.prop('disabled', false).text('Verify OTP');
                }
            },
            error: function() {
                alert('An error occurred. Please try again.');
                $btn.prop('disabled', false).text('Verify OTP');
            }
        });
    });
    
    /**
     * Reset Password Form Handler
     */
    $(document).on('submit', '#wptran-reset-password-form', function(e) {
        e.preventDefault();
        var $form = $(this);
        var $message = $form.find('.wptran-message');
        var $submitBtn = $form.find('.wptran-submit-btn');
        
        $submitBtn.prop('disabled', true).text('Sending...');
        $message.removeClass('wptran-success wptran-error').html('');
        
        var formData = {
            action: 'wptran_reset_password',
            nonce: wptran.nonce,
            email: $form.find('[name="email"]').val(),
            last4_ssn: $form.find('[name="last4_ssn"]').val(),
            date_of_birth: $form.find('[name="date_of_birth"]').val()
        };
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    $message.addClass('wptran-success').html('Password reset email sent! Please check your inbox.');
                } else {
                    $message.addClass('wptran-error').html(response.data.message || 'Failed to send reset email');
                }
                $submitBtn.prop('disabled', false).text('Send Reset Link');
            },
            error: function() {
                $message.addClass('wptran-error').html('An error occurred. Please try again.');
                $submitBtn.prop('disabled', false).text('Send Reset Link');
            }
        });
    });
    
    /**
     * Send OTP for Password Reset
     */
    $(document).on('click', '#wptran-reset-send-otp-btn', function() {
        var $btn = $(this);
        var $form = $('#wptran-reset-password-form');
        var phoneNumber = $form.find('[name="phone_number_2fa"]').val();
        
        if (!phoneNumber || phoneNumber.length !== 10) {
            alert('Please enter a valid 10-digit phone number');
            return;
        }
        
        $btn.prop('disabled', true).text('Sending...');
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_send_sms_otp',
                nonce: wptran.nonce,
                phone_number: phoneNumber
            },
            success: function(response) {
                if (response.success) {
                    $('#wptran-reset-otp-verify-group').show();
                    $btn.text('OTP Sent!');
                } else {
                    alert(response.data.message || 'Failed to send OTP');
                    $btn.prop('disabled', false).text('Send OTP Code');
                }
            },
            error: function() {
                alert('An error occurred. Please try again.');
                $btn.prop('disabled', false).text('Send OTP Code');
            }
        });
    });
    
    /**
     * Verify OTP for Password Reset
     */
    $(document).on('click', '#wptran-reset-verify-otp-btn', function() {
        var $btn = $(this);
        var $form = $('#wptran-reset-password-form');
        var otpCode = $form.find('[name="otp_code"]').val();
        var phoneNumber = $form.find('[name="phone_number_2fa"]').val();
        
        if (!otpCode) {
            alert('Please enter the OTP code');
            return;
        }
        
        $btn.prop('disabled', true).text('Verifying...');
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_verify_sms_otp',
                nonce: wptran.nonce,
                pin: otpCode,
                mobile_number: phoneNumber
            },
            success: function(response) {
                if (response.success) {
                    $btn.text('Verified!').addClass('wptran-success');
                    $form.find('.wptran-2fa-section').addClass('wptran-verified');
                } else {
                    alert(response.data.message || 'Invalid OTP code');
                    $btn.prop('disabled', false).text('Verify OTP');
                }
            },
            error: function() {
                alert('An error occurred. Please try again.');
                $btn.prop('disabled', false).text('Verify OTP');
            }
        });
    });
    
    /**
     * Update Password Form Handler (after token validation)
     */
    $(document).on('submit', '#wptran-update-password-form', function(e) {
        e.preventDefault();
        var $form = $(this);
        var $message = $form.find('.wptran-message');
        var $submitBtn = $form.find('.wptran-submit-btn');
        
        $submitBtn.prop('disabled', true).text('Updating...');
        $message.removeClass('wptran-success wptran-error').html('');
        
        var formData = {
            action: 'wptran_update_password',
            nonce: wptran.nonce,
            token: $form.find('[name="token"]').val(),
            email: $form.find('[name="email"]').val(),
            password: $form.find('[name="password"]').val(),
            confirm_password: $form.find('[name="confirm_password"]').val()
        };
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    $message.addClass('wptran-success').html('Password updated successfully! Redirecting to login...');
                    setTimeout(function() {
                        window.location.href = wptran.page_urls.dashboard;
                    }, 2000);
                } else {
                    $message.addClass('wptran-error').html(response.data.message || 'Failed to update password');
                }
                $submitBtn.prop('disabled', false).text('Update Password');
            },
            error: function() {
                $message.addClass('wptran-error').html('An error occurred. Please try again.');
                $submitBtn.prop('disabled', false).text('Update Password');
            }
        });
    });
    
    /**
     * Validate token on page load (for validate-token page)
     */
    if ($('#wptran-update-password-form').length && $('#reset_token').length) {
        var token = $('#reset_token').val();
        if (token) {
            $.ajax({
                url: wptran.ajax_url,
                type: 'POST',
                data: {
                    action: 'wptran_validate_token',
                    nonce: wptran.nonce,
                    token: token
                },
                success: function(response) {
                    if (response.success && response.data.valid) {
                        // Pre-fill email if available
                        if (response.data.email) {
                            $('#update_email').val(response.data.email);
                        }
                    } else {
                        $('.wptran-update-password-form').html('<div class="wptran-error-message"><p>Invalid or expired token. Please request a new reset link.</p><a href="' + wptran.page_urls.reset_password + '" class="wptran-button">Request New Reset Link</a></div>');
                    }
                },
                error: function() {
                    console.error('Failed to validate token');
                }
            });
        }
    }
    
    /**
     * Check if 2FA is enabled and show 2FA section
     */
    $(document).on('blur', '#wptran-create-password-form [name="email"], #wptran-reset-password-form [name="email"]', function() {
        var email = $(this).val();
        if (!email || !isValidEmail(email)) {
            return;
        }
        
        var $form = $(this).closest('form');
        var $2faSection = $form.find('.wptran-2fa-section');
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_validate_email',
                nonce: wptran.nonce,
                email: email
            },
            success: function(response) {
                if (response.success && response.data.two_factor_enabled) {
                    $2faSection.show();
                }
            }
        });
    });
    
    /**
     * Loan Slider functionality (for document loader/initial page)
     */
    function initLoanSlider() {
        var $slider = $('.wptran-loan-slider');
        if (!$slider.length) {
            return;
        }
        
        // Get account summary to determine loan limits
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_get_customer_summary',
                nonce: wptran.nonce
            },
            success: function(response) {
                if (response.success && response.data.accountConfig) {
                    var config = response.data.accountConfig;
                    var minAmount = config.minLoanAmount || 0;
                    var maxAmount = config.maxloanAmount || 0;
                    var increment = config.incrementLoanAmount || 100;
                    var isEligible = config.isEligibleForDraw || false;
                    var preApproved = response.data.accountHeader ? response.data.accountHeader.preApprovedAmount : 0;
                    
                    if (isEligible && maxAmount > 0) {
                        $slider.attr('min', minAmount).attr('max', maxAmount).attr('step', increment);
                        $slider.val(preApproved || minAmount);
                        $('.wptran-loan-amount-display').text('$' + formatCurrency(preApproved || minAmount));
                        $slider.on('input', function() {
                            var amount = parseFloat($(this).val());
                            $('.wptran-loan-amount-display').text('$' + formatCurrency(amount));
                        });
                    } else {
                        $slider.closest('.wptran-loan-slider-section').hide();
                    }
                }
            }
        });
    }
    
    /**
     * Update application with loan amount (for loan slider)
     */
    $(document).on('change', '.wptran-loan-slider', function() {
        var amount = parseFloat($(this).val());
        if (!amount || amount <= 0) {
            return;
        }
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_update_application',
                nonce: wptran.nonce,
                requested_draw_amount: amount
            },
            success: function(response) {
                if (response.success) {
                    console.log('Loan amount updated:', amount);
                }
            }
        });
    });
    
    /**
     * VIP Loan Application Section
     */
    function loadVIPLoanApplication() {
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_get_customer_summary',
                nonce: wptran.nonce
            },
            success: function(response) {
                if (response.success && response.data.accountHeader) {
                    var header = response.data.accountHeader;
                    var vipLevel = header.vipLevelCode || 0;
                    var vipDescription = header.vipLevelDescription || '';
                    var isEligible = header.preApprovedAmount > 0;
                    
                    if (vipLevel > 0 || isEligible) {
                        var $container = $('.wptran-vip-loan-section');
                        if ($container.length) {
                            var html = '<div class="wptran-vip-info">';
                            if (vipLevel > 0) {
                                html += '<h3>VIP Status: ' + escapeHtml(vipDescription) + '</h3>';
                            }
                            if (isEligible) {
                                html += '<p>Pre-approved Amount: $' + formatCurrency(header.preApprovedAmount) + '</p>';
                                html += '<a href="' + getPageUrl('post_transaction') + '" class="wptran-button">Apply for VIP Loan</a>';
                            }
                            html += '</div>';
                            $container.html(html);
                        }
                    }
                }
            }
        });
    }
    
    /**
     * Pending Payment Arrangements Section
     */
    function loadPendingPaymentArrangements() {
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_get_payment',
                nonce: wptran.nonce,
                payment_date: new Date().toISOString(),
                payment_mode_code: 'A' // ACH
            },
            success: function(response) {
                if (response.success && response.data) {
                    var pendingACH = response.data.pendingACHTransactions || [];
                    var pendingCard = response.data.pendingCardTransactions || [];
                    var outstanding = response.data.outstandingPayments || [];
                    
                    if (pendingACH.length > 0 || pendingCard.length > 0 || outstanding.length > 0) {
                        var $container = $('.wptran-pending-payments-section');
                        if ($container.length) {
                            var html = '<h3>Pending Payment Arrangements</h3>';
                            
                            if (pendingACH.length > 0) {
                                html += '<div class="wptran-pending-ach"><h4>Pending ACH Payments</h4><ul>';
                                pendingACH.forEach(function(tran) {
                                    html += '<li>$' + formatCurrency(tran.amount) + ' - ' + formatDate(tran.effectiveDate) + '</li>';
                                });
                                html += '</ul></div>';
                            }
                            
                            if (pendingCard.length > 0) {
                                html += '<div class="wptran-pending-card"><h4>Pending Card Payments</h4><ul>';
                                pendingCard.forEach(function(tran) {
                                    html += '<li>$' + formatCurrency(tran.amount) + ' - ' + formatDate(tran.effectiveDate) + '</li>';
                                });
                                html += '</ul></div>';
                            }
                            
                            if (outstanding.length > 0) {
                                html += '<div class="wptran-outstanding-payments"><h4>Outstanding Payments</h4><ul>';
                                outstanding.forEach(function(payment) {
                                    html += '<li>Payment #' + payment.paymentNumber + ': $' + formatCurrency(payment.minPaymentDue) + ' due ' + formatDate(payment.paymentDueDate) + '</li>';
                                });
                                html += '</ul></div>';
                            }
                            
                            $container.html(html);
                        }
                    }
                }
            }
        });
    }
    
    /**
     * Bank Modification Section
     */
    function initBankModification() {
        var $form = $('#wptran-bank-modification-form');
        if (!$form.length) {
            return;
        }
        
        // Load current bank account info
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_get_customer_summary',
                nonce: wptran.nonce
            },
            success: function(response) {
                if (response.success && response.data.bankAccountInfo) {
                    var bank = response.data.bankAccountInfo;
                    $form.find('[name="routing_number"]').val(bank.routingNumber || '');
                    $form.find('[name="account_number"]').val(bank.accountNumber ? '****' + bank.accountNumber.slice(-4) : '');
                    $form.find('[name="account_type"]').val(bank.accountTypeCode || '');
                }
            }
        });
        
        // Handle form submission
        $form.on('submit', function(e) {
            e.preventDefault();
            var $submitBtn = $form.find('.wptran-submit-btn');
            var $message = $form.find('.wptran-message');
            
            $submitBtn.prop('disabled', true).text('Updating...');
            
            // Use PostPayment with updateBankAccount=true
            $.ajax({
                url: wptran.ajax_url,
                type: 'POST',
                data: {
                    action: 'wptran_post_payment',
                    nonce: wptran.nonce,
                    payment_mode_code: 'A',
                    payment_type_code: 'M', // Minimum payment
                    update_bank_account: true,
                    routing_number: $form.find('[name="routing_number"]').val(),
                    account_number: $form.find('[name="account_number"]').val(),
                    account_type_code: $form.find('[name="account_type"]').val(),
                    post_payments: [] // Empty array since we're just updating bank
                },
                success: function(response) {
                    if (response.success) {
                        $message.addClass('wptran-success').html('Bank account updated successfully!');
                    } else {
                        $message.addClass('wptran-error').html(response.data.message || 'Failed to update bank account');
                    }
                    $submitBtn.prop('disabled', false).text('Update Bank Account');
                },
                error: function() {
                    $message.addClass('wptran-error').html('An error occurred. Please try again.');
                    $submitBtn.prop('disabled', false).text('Update Bank Account');
                }
            });
        });
    }
    
    /**
     * Paper Check Repayment Option
     */
    function initPaperCheckOption() {
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_get_customer_summary',
                nonce: wptran.nonce
            },
            success: function(response) {
                if (response.success && response.data.applicationFlags) {
                    var isPaperCheckConfirmed = response.data.applicationFlags.isPaperCheckConfirmed || false;
                    var $checkbox = $('.wptran-paper-check-option input[type="checkbox"]');
                    if ($checkbox.length) {
                        $checkbox.prop('checked', isPaperCheckConfirmed);
                    }
                }
            }
        });
        
        $('.wptran-paper-check-option input[type="checkbox"]').on('change', function() {
            var isChecked = $(this).is(':checked');
            // Note: There's no direct endpoint to update this flag
            // This would need to be handled through the application process or admin
            console.log('Paper check option changed:', isChecked);
        });
    }
    
    /**
     * Same Day Funding Option
     */
    function initSameDayFunding() {
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_get_customer_summary',
                nonce: wptran.nonce
            },
            success: function(response) {
                if (response.success && response.data.accountConfig) {
                    var allowSameDay = response.data.accountConfig.allowSameDayACH || false;
                    var $checkbox = $('.wptran-same-day-funding input[type="checkbox"]');
                    if ($checkbox.length) {
                        $checkbox.prop('checked', allowSameDay);
                        if (!allowSameDay) {
                            $checkbox.closest('.wptran-same-day-funding').hide();
                        }
                    }
                }
            }
        });
    }
    
    /**
     * Initialize all new features on document ready
     */
    $(document).ready(function() {
        // Loan slider
        initLoanSlider();
        
        // VIP Loan Application
        if ($('.wptran-vip-loan-section').length) {
            loadVIPLoanApplication();
        }
        
        // Pending Payment Arrangements
        if ($('.wptran-pending-payments-section').length) {
            loadPendingPaymentArrangements();
        }
        
        // Bank Modification
        initBankModification();
        
        // Paper Check Option
        if ($('.wptran-paper-check-option').length) {
            initPaperCheckOption();
        }
        
        // Same Day Funding
        if ($('.wptran-same-day-funding').length) {
            initSameDayFunding();
        }
    });
    
})(jQuery);

