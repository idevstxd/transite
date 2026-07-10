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
    
    function applyPortalNavigationMode() {
        if (typeof wptran === 'undefined' || !wptran.production_nav_routes) {
            return;
        }

        var productionRoutes = {};
        wptran.production_nav_routes.forEach(function(routeType) {
            productionRoutes[routeType] = true;
        });
        var testMode = !!wptran.test_mode;

        function isProductionRoute(routeType) {
            return !!productionRoutes[routeType];
        }

        $('.wptran-nav-menu .wptran-nav-item[data-route-type]').each(function() {
            var routeType = $(this).data('route-type');
            if (!testMode && !isProductionRoute(routeType)) {
                $(this).remove();
            }
        });

        $('.wptran-nav-mobile-dropdown option[data-route-type]').each(function() {
            var routeType = $(this).data('route-type');
            if (!testMode && !isProductionRoute(routeType)) {
                $(this).remove();
            }
        });
    }

    $(document).ready(function() {
        applyPortalNavigationMode();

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
                })
            ).done(function(summaryResponse, historyResponse, applicationsResponse) {
                $loading.hide();
                
                var summaryData = summaryResponse[0].success ? summaryResponse[0].data : null;
                var historyData = historyResponse[0].success ? historyResponse[0].data : null;
                var applicationsData = applicationsResponse[0].success ? applicationsResponse[0].data : null;
                
                // Merge payment history from summary if available (GetSummary sometimes includes recent transactions)
                if (summaryData && summaryData.recentTransactions && !historyData.accountPaymentsHistory) {
                    if (!historyData) historyData = {};
                    if (!historyData.accountPaymentsHistory) historyData.accountPaymentsHistory = [];
                    historyData.accountPaymentsHistory = historyData.accountPaymentsHistory.concat(summaryData.recentTransactions);
                }
                
                var html = formatDashboard(summaryData, historyData, applicationsData);
                $content.html(html).show();
            }).fail(function() {
                $loading.hide();
                $content.html('<p class="wptran-error">Failed to load dashboard data. Please try again.</p>').show();
            });
        }
        
        /**
         * Format dashboard HTML with cards
         */
        function formatDashboard(summaryData, historyData, applicationsData) {
            var html = '<div class="wptran-dashboard-grid">';
            
            // Extract data
            var accountProfile = summaryData && summaryData.accountProfile ? summaryData.accountProfile : {};
            var accountHeader = summaryData && summaryData.accountHeader ? summaryData.accountHeader : {};
            var accountLoansHistory = historyData && historyData.accountLoansHistory ? historyData.accountLoansHistory : [];
            var applications = applicationsData && applicationsData.applications ? applicationsData.applications : [];
            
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
            
            // Recent Transactions Card (show payments first, then loans)
            var accountPaymentsHistory = historyData && historyData.accountPaymentsHistory ? historyData.accountPaymentsHistory : [];
            var recentTransactions = [];
            
            // Also check GetSummary for recentTransactions (if available)
            var summaryRecentTransactions = summaryData && summaryData.recentTransactions ? summaryData.recentTransactions : [];
            
            // Add recent payments from account history
            if (accountPaymentsHistory.length > 0) {
                accountPaymentsHistory.slice(0, 5).forEach(function(payment) {
                    recentTransactions.push({
                        type: 'Payment',
                        amount: payment.paymentAmount || payment.amount || 0,
                        date: payment.transactionDate || payment.paymentDate || null,
                        description: payment.paymentType || payment.paymentTypeCode || 'Payment',
                        transactionType: payment.paymentType || payment.paymentTypeCode || 'Payment',
                        transactionId: payment.transactionId || payment.id || payment.transactionID || null
                    });
                });
            }
            
            // Add recent transactions from GetSummary (might include payments)
            if (summaryRecentTransactions.length > 0) {
                summaryRecentTransactions.forEach(function(transaction) {
                    // Check if it's a payment (negative amount or payment type)
                    var isPayment = transaction.transactionType === 'Payment' || 
                                   transaction.transactionType === 'P' ||
                                   (transaction.amount && transaction.amount < 0) ||
                                   transaction.paymentAmount !== undefined;
                    
                    if (isPayment) {
                        recentTransactions.push({
                            type: 'Payment',
                            amount: Math.abs(transaction.paymentAmount || transaction.amount || 0),
                            date: transaction.transactionDate || transaction.date || null,
                            description: transaction.paymentType || transaction.transactionType || 'Payment',
                            transactionType: transaction.paymentType || transaction.transactionType || 'Payment',
                            transactionId: transaction.transactionId || transaction.id || transaction.transactionID || null
                        });
                    } else {
                        recentTransactions.push({
                            type: 'Loan',
                            amount: transaction.loanAmount || transaction.amount || 0,
                            date: transaction.transactionDate || transaction.date || transaction.originationDate || null,
                            description: transaction.transactionType || transaction.loanType || 'Loan',
                            transactionType: transaction.transactionType || transaction.loanType || 'Loan',
                            transactionId: transaction.transactionId || transaction.id || transaction.transactionID || null
                        });
                    }
                });
            }
            
            // Add recent loans from account history
            if (accountLoansHistory.length > 0) {
                accountLoansHistory.slice(0, 3).forEach(function(loan) {
                    recentTransactions.push({
                        type: 'Loan',
                        amount: loan.loanAmount || 0,
                        date: loan.originationDate || null,
                        description: 'Loan',
                        transactionType: loan.transactionType || loan.loanType || 'Loan',
                        transactionId: loan.transactionId || loan.id || loan.applNo || null
                    });
                });
            }
            
            // Remove duplicates based on transactionId or date+amount
            var seen = {};
            recentTransactions = recentTransactions.filter(function(t) {
                var key = t.transactionId || (t.date + '_' + t.amount);
                if (seen[key]) return false;
                seen[key] = true;
                return true;
            });
            
            // Sort by date (most recent first)
            recentTransactions.sort(function(a, b) {
                if (!a.date) return 1;
                if (!b.date) return -1;
                return new Date(b.date) - new Date(a.date);
            });
            
            // Take top 5 most recent
            recentTransactions = recentTransactions.slice(0, 5);
            
            html += '<div class="wptran-dashboard-card">';
            html += '<div class="wptran-card-header">';
            html += '<h4>Recent Transactions</h4>';
            var totalTransactions = accountPaymentsHistory.length + accountLoansHistory.length;
            if (totalTransactions > 0) {
                html += '<span class="wptran-badge wptran-badge-info">' + totalTransactions + '</span>';
            }
            html += '</div>';
            html += '<div class="wptran-card-content">';
            if (recentTransactions.length > 0) {
                html += '<ul class="wptran-card-list">';
                recentTransactions.forEach(function(transaction) {
                    html += '<li>';
                    var amountLabel = transaction.type === 'Payment' ? '-$' : '$';
                    var transactionType = transaction.transactionType || transaction.type || transaction.description || 'Transaction';
                    html += '<span class="wptran-card-list-label">' + amountLabel + formatCurrency(Math.abs(transaction.amount)) + ' ' + transactionType + '</span>';
                    html += '<span class="wptran-card-list-value">' + (transaction.date ? formatDate(transaction.date) : 'N/A') + '</span>';
                    if (transaction.transactionId) {
                        html += '<span class="wptran-card-list-meta" style="font-size: 11px; color: #666; display: block; margin-top: 2px;">ID: ' + transaction.transactionId + '</span>';
                    }
                    html += '</li>';
                });
                html += '</ul>';
            } else {
                html += '<p class="wptran-card-empty">No transaction history</p>';
            }
            html += '</div>';
            html += '<div class="wptran-card-footer">';
            html += '<a href="' + getPageUrl('account_summary') + '" class="wptran-card-link">View Full History →</a>';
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
            
            // Transaction Information section removed
            // Transaction details should be viewed in the Account History section below
            // This prevents showing stale transaction data from payment submissions
            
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
        
        // Fetch both GetAccountHistory and GetSummary to get complete transaction data
        // GetAccountHistory may not include payment history, so we also need GetSummary
        $.when(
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
            $.ajax({
                url: wptran.ajax_url,
                type: 'POST',
                data: {
                    action: 'wptran_get_customer_summary',
                    nonce: wptran.nonce
                }
            })
        ).done(function(historyResponse, summaryResponse) {
            var historyData = historyResponse[0].success ? historyResponse[0].data : {};
            var summaryData = summaryResponse[0].success ? summaryResponse[0].data : {};
            
            // Debug: Log the response structures
            console.log('Account History API Response:', historyResponse[0]);
            console.log('Account History Data:', historyData);
            console.log('GetSummary API Response:', summaryResponse[0]);
            console.log('GetSummary Data:', summaryData);
            
            // Merge transaction data from GetSummary into history data
            // GetSummary may have recentTransactions, allTransactions, or other transaction arrays
            if (summaryData.recentTransactions && Array.isArray(summaryData.recentTransactions) && summaryData.recentTransactions.length > 0) {
                // Add recentTransactions to history data as accountPaymentsHistory if not already present
                if (!historyData.accountPaymentsHistory) {
                    historyData.accountPaymentsHistory = [];
                }
                // Merge recentTransactions into accountPaymentsHistory (avoid duplicates)
                summaryData.recentTransactions.forEach(function(trans) {
                    var exists = historyData.accountPaymentsHistory.some(function(existing) {
                        return (existing.transactionId && trans.transactionId && existing.transactionId === trans.transactionId) ||
                               (existing.date === trans.date && existing.amount === trans.amount);
                    });
                    if (!exists) {
                        historyData.accountPaymentsHistory.push(trans);
                    }
                });
            }
            
            // Also check for allTransactions in GetSummary
            if (summaryData.allTransactions && Array.isArray(summaryData.allTransactions) && summaryData.allTransactions.length > 0) {
                if (!historyData.accountPaymentsHistory) {
                    historyData.accountPaymentsHistory = [];
                }
                summaryData.allTransactions.forEach(function(trans) {
                    // Only add if it's a payment transaction
                    if (trans.paymentAmount || trans.type === 'Payment' || trans.transactionType === 'Payment') {
                        var exists = historyData.accountPaymentsHistory.some(function(existing) {
                            return (existing.transactionId && trans.transactionId && existing.transactionId === trans.transactionId) ||
                                   (existing.date === trans.date && existing.amount === (trans.paymentAmount || trans.amount));
                        });
                        if (!exists) {
                            historyData.accountPaymentsHistory.push(trans);
                        }
                    }
                });
            }
            
            // Check currentFullScheduleInfo and recentScheduleInfo for payment transactions
            // These might contain payment history data
            if (summaryData.currentFullScheduleInfo && Array.isArray(summaryData.currentFullScheduleInfo) && summaryData.currentFullScheduleInfo.length > 0) {
                if (!historyData.accountPaymentsHistory) {
                    historyData.accountPaymentsHistory = [];
                }
                summaryData.currentFullScheduleInfo.forEach(function(schedule) {
                    // Check if this schedule item represents a payment
                    if (schedule.paymentAmount || schedule.paymentDate || schedule.transactionType === 'Payment') {
                        var exists = historyData.accountPaymentsHistory.some(function(existing) {
                            return (existing.transactionId && schedule.transactionId && existing.transactionId === schedule.transactionId) ||
                                   (existing.date === (schedule.paymentDate || schedule.transactionDate) && 
                                    existing.amount === (schedule.paymentAmount || schedule.amount));
                        });
                        if (!exists) {
                            historyData.accountPaymentsHistory.push({
                                applNo: schedule.applNo || schedule.applicationNumber || null,
                                transactionDate: schedule.paymentDate || schedule.transactionDate || schedule.date || null,
                                paymentAmount: schedule.paymentAmount || schedule.amount || 0,
                                paymentType: schedule.paymentType || schedule.transactionType || 'Payment',
                                status: schedule.status || 'Processed',
                                transactionId: schedule.transactionId || schedule.id || null
                            });
                        }
                    }
                });
            }
            
            // Check recentScheduleInfo as well
            if (summaryData.recentScheduleInfo && Array.isArray(summaryData.recentScheduleInfo) && summaryData.recentScheduleInfo.length > 0) {
                if (!historyData.accountPaymentsHistory) {
                    historyData.accountPaymentsHistory = [];
                }
                summaryData.recentScheduleInfo.forEach(function(schedule) {
                    if (schedule.paymentAmount || schedule.paymentDate || schedule.transactionType === 'Payment') {
                        var exists = historyData.accountPaymentsHistory.some(function(existing) {
                            return (existing.transactionId && schedule.transactionId && existing.transactionId === schedule.transactionId) ||
                                   (existing.date === (schedule.paymentDate || schedule.transactionDate) && 
                                    existing.amount === (schedule.paymentAmount || schedule.amount));
                        });
                        if (!exists) {
                            historyData.accountPaymentsHistory.push({
                                applNo: schedule.applNo || schedule.applicationNumber || null,
                                transactionDate: schedule.paymentDate || schedule.transactionDate || schedule.date || null,
                                paymentAmount: schedule.paymentAmount || schedule.amount || 0,
                                paymentType: schedule.paymentType || schedule.transactionType || 'Payment',
                                status: schedule.status || 'Processed',
                                transactionId: schedule.transactionId || schedule.id || null
                            });
                        }
                    }
                });
            }
            
            // Also check sessionStorage for recently submitted payments (not yet in API)
            try {
                var recentPayments = JSON.parse(sessionStorage.getItem('wptran_recent_payments') || '[]');
                console.log('Reading from sessionStorage - found', recentPayments.length, 'payments');
                if (Array.isArray(recentPayments) && recentPayments.length > 0) {
                    if (!historyData.accountPaymentsHistory) {
                        historyData.accountPaymentsHistory = [];
                    }
                    var addedCount = 0;
                    recentPayments.forEach(function(payment) {
                        // Normalize payment data
                        var paymentDate = payment.transactionDate || payment.paymentDate || payment.date || null;
                        var paymentAmount = payment.paymentAmount || payment.amount || 0;
                        
                        // Check if this payment already exists in the history
                        var exists = historyData.accountPaymentsHistory.some(function(existing) {
                            var existingDate = existing.transactionDate || existing.paymentDate || existing.date || null;
                            var existingAmount = existing.paymentAmount || existing.amount || 0;
                            return (existing.transactionId && payment.transactionId && existing.transactionId === payment.transactionId) ||
                                   (existingDate === paymentDate && 
                                    Math.abs(existingAmount - paymentAmount) < 0.01);
                        });
                        if (!exists) {
                            // Add the payment from sessionStorage
                            historyData.accountPaymentsHistory.push({
                                applNo: payment.applNo || payment.applicationNumber || null,
                                transactionDate: paymentDate,
                                paymentDate: paymentDate, // Also include as paymentDate for compatibility
                                paymentAmount: paymentAmount,
                                amount: paymentAmount, // Also include as amount for compatibility
                                paymentType: payment.paymentType || payment.paymentTypeCode || payment.transactionType || 'Payment',
                                paymentTypeCode: payment.paymentTypeCode || payment.paymentType || 'F',
                                status: payment.status || payment.paymentStatus || 'Pending',
                                paymentStatus: payment.paymentStatus || payment.status || 'Pending',
                                transactionId: payment.transactionId || payment.id || null
                            });
                            addedCount++;
                            console.log('Added payment from sessionStorage:', {
                                date: paymentDate,
                                amount: paymentAmount,
                                applNo: payment.applNo
                            });
                        } else {
                            console.log('Payment already exists in history, skipping:', {
                                date: paymentDate,
                                amount: paymentAmount
                            });
                        }
                    });
                    console.log('Added', addedCount, 'of', recentPayments.length, 'recent payments from sessionStorage to history');
                } else {
                    console.log('No payments found in sessionStorage');
                }
            } catch(e) {
                console.error('Error reading payments from sessionStorage:', e);
            }
            
            // Debug: Log merged data
            console.log('Merged History Data (after combining GetAccountHistory + GetSummary):', historyData);
            console.log('Payment History Count:', historyData.accountPaymentsHistory ? historyData.accountPaymentsHistory.length : 0);
            console.log('Loan History Count:', historyData.accountLoansHistory ? historyData.accountLoansHistory.length : 0);
            
            var html = formatAccountHistory(historyData);
            
            // Update all containers with the same content
            $containers.each(function() {
                var $container = $(this);
                var $containerContent = $container.find('.wptran-history-content');
                $container.find('.wptran-loading').hide();
                $containerContent.html(html).show();
            });
        }).fail(function(historyResponse, summaryResponse) {
            // If one fails, try to use the other
            var historyData = {};
            var summaryData = {};
            
            if (historyResponse && historyResponse[0] && historyResponse[0].success) {
                historyData = historyResponse[0].data;
            }
            if (summaryResponse && summaryResponse[0] && summaryResponse[0].success) {
                summaryData = summaryResponse[0].data;
            }
            
            if (Object.keys(historyData).length > 0 || Object.keys(summaryData).length > 0) {
                // Merge data as above
                if (summaryData.recentTransactions && Array.isArray(summaryData.recentTransactions) && summaryData.recentTransactions.length > 0) {
                    if (!historyData.accountPaymentsHistory) {
                        historyData.accountPaymentsHistory = [];
                    }
                    summaryData.recentTransactions.forEach(function(trans) {
                        var exists = historyData.accountPaymentsHistory.some(function(existing) {
                            return (existing.transactionId && trans.transactionId && existing.transactionId === trans.transactionId) ||
                                   (existing.date === trans.date && existing.amount === trans.amount);
                        });
                        if (!exists) {
                            historyData.accountPaymentsHistory.push(trans);
                        }
                    });
                }
                
                var html = formatAccountHistory(historyData);
                $containers.each(function() {
                    var $container = $(this);
                    var $containerContent = $container.find('.wptran-history-content');
                    $container.find('.wptran-loading').hide();
                    $containerContent.html(html).show();
                });
            } else {
                var errorMsg = 'Failed to load account history';
                
                // Show error in all containers
                $containers.each(function() {
                    var $container = $(this);
                    var $containerContent = $container.find('.wptran-history-content');
                    $container.find('.wptran-loading').hide();
                    $containerContent.html('<p class="wptran-error">' + escapeHtml(errorMsg) + '</p>').show();
                });
            }
        });
        
        // Keep the old single AJAX call as fallback (commented out for now, but can be used if needed)
        /*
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
                    // Debug: Log the response structure
                    console.log('Account History API Response:', response);
                    console.log('Account History Data:', response.data);
                    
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
        */
    }
    
    /**
     * Format account history - Combined unified transaction history
     */
    function formatAccountHistory(data) {
        // Debug: Log the data structure
        console.log('formatAccountHistory - Input data:', data);
        console.log('formatAccountHistory - accountPaymentsHistory:', data.accountPaymentsHistory);
        console.log('formatAccountHistory - postedPayments:', data.postedPayments);
        console.log('formatAccountHistory - accountLoansHistory:', data.accountLoansHistory);
        console.log('formatAccountHistory - All data keys:', Object.keys(data || {}));
        
        var html = '<div class="wptran-history-sections">';
        
        // Build combined transaction history (all transactions together, sorted by date)
        var allTransactions = [];
        
        // Check for various possible field names and structures
        // Some APIs might return data nested differently
        
        // Add payments from accountPaymentsHistory (various possible field names)
        var paymentHistory = data.accountPaymentsHistory || data.paymentHistory || data.payments || data.paymentsHistory || [];
        if (Array.isArray(paymentHistory) && paymentHistory.length > 0) {
            paymentHistory.forEach(function(payment) {
                allTransactions.push({
                    type: 'Payment',
                    applNo: payment.applNo || payment.applicationNumber || payment.applNumber || null,
                    date: payment.transactionDate || payment.paymentDate || payment.date || payment.postedDate || null,
                    amount: payment.paymentAmount || payment.amount || payment.transactionAmount || 0,
                    transactionType: payment.paymentType || payment.paymentTypeCode || payment.transactionType || payment.type || 'Payment',
                    status: payment.status || payment.paymentStatus || payment.transactionStatus || 'Processed',
                    transactionId: payment.transactionId || payment.id || payment.transactionID || null
                });
            });
        }
        
        // Add posted payments (from PostPayment response or account history)
        var postedPayments = data.postedPayments || data.postedPaymentHistory || [];
        if (Array.isArray(postedPayments) && postedPayments.length > 0) {
            postedPayments.forEach(function(payment) {
                allTransactions.push({
                    type: 'Payment',
                    applNo: payment.applNo || payment.applicationNumber || payment.applNumber || null,
                    date: payment.transactionDate || payment.paymentDate || payment.date || payment.postedDate || null,
                    amount: payment.paymentAmount || payment.amount || payment.transactionAmount || 0,
                    transactionType: payment.paymentType || payment.paymentTypeCode || payment.transactionType || payment.type || 'Payment',
                    status: payment.status || payment.paymentStatus || payment.transactionStatus || 'Posted',
                    transactionId: payment.transactionId || payment.id || payment.transactionID || null
                });
            });
        }
        
        // Add loans (various possible field names)
        var loanHistory = data.accountLoansHistory || data.loanHistory || data.loans || data.loansHistory || [];
        if (Array.isArray(loanHistory) && loanHistory.length > 0) {
            loanHistory.forEach(function(loan) {
                allTransactions.push({
                    type: 'Loan',
                    applNo: loan.applNo || loan.applicationNumber || loan.applNumber || null,
                    date: loan.originationDate || loan.transactionDate || loan.date || loan.createdDate || null,
                    amount: loan.loanAmount || loan.amount || loan.transactionAmount || 0,
                    transactionType: loan.transactionType || loan.loanType || loan.type || 'Loan',
                    status: loan.status || loan.loanStatus || (loan.paidOffDate ? 'Paid Off' : 'Active'),
                    transactionId: loan.transactionId || loan.id || loan.transactionID || null
                });
            });
        }
        
        // Also check for a general transactions array
        var transactions = data.transactions || data.transactionHistory || [];
        if (Array.isArray(transactions) && transactions.length > 0) {
            transactions.forEach(function(transaction) {
                // Determine type from transaction data
                var transType = transaction.type || transaction.transactionType || 
                               (transaction.paymentAmount ? 'Payment' : 'Loan');
                
                allTransactions.push({
                    type: transType,
                    applNo: transaction.applNo || transaction.applicationNumber || transaction.applNumber || null,
                    date: transaction.transactionDate || transaction.date || transaction.paymentDate || transaction.originationDate || null,
                    amount: transaction.amount || transaction.paymentAmount || transaction.loanAmount || transaction.transactionAmount || 0,
                    transactionType: transaction.transactionType || transaction.paymentType || transaction.loanType || transaction.type || transType,
                    status: transaction.status || transaction.paymentStatus || transaction.loanStatus || 'Processed',
                    transactionId: transaction.transactionId || transaction.id || transaction.transactionID || null
                });
            });
        }
        
        // Remove duplicates based on applNo+date+amount+type
        var seen = {};
        allTransactions = allTransactions.filter(function(t) {
            var key = (t.applNo || '') + '_' + (t.date || '') + '_' + t.amount + '_' + t.type;
            if (seen[key]) return false;
            seen[key] = true;
            return true;
        });
        
        // Sort by date (most recent first)
        allTransactions.sort(function(a, b) {
            if (!a.date) return 1;
            if (!b.date) return -1;
            return new Date(b.date) - new Date(a.date);
        });
        
        // Display unified combined transaction history
        if (allTransactions.length > 0) {
            html += '<div class="wptran-history-section"><h4>Transaction History (' + allTransactions.length + ' transactions)</h4><table class="wptran-table"><thead><tr><th>Application #</th><th>Amount</th><th>Type</th><th>Date</th><th>Status</th></tr></thead><tbody>';
            allTransactions.forEach(function(transaction) {
                html += '<tr>';
                html += '<td>' + escapeHtml(transaction.applNo || 'N/A') + '</td>';
                var amountPrefix = transaction.type === 'Payment' ? '-$' : '$';
                html += '<td>' + amountPrefix + formatCurrency(Math.abs(transaction.amount)) + '</td>';
                html += '<td><span class="wptran-badge wptran-badge-' + (transaction.type === 'Payment' ? 'success' : 'info') + '">' + escapeHtml(transaction.transactionType) + '</span></td>';
                html += '<td>' + (transaction.date ? formatDate(transaction.date) : 'N/A') + '</td>';
                html += '<td>' + escapeHtml(transaction.status) + '</td>';
                html += '</tr>';
            });
            html += '</tbody></table></div>';
        } else {
            html += '<div class="wptran-history-section"><p class="wptran-card-empty">No transaction history available.</p></div>';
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
        
        // First, get account summary to retrieve ApplNo
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_get_customer_summary',
                nonce: wptran.nonce
            },
            success: function(summaryResponse) {
                if (summaryResponse.success && summaryResponse.data) {
                    var data = summaryResponse.data;
                    var applNo = 0;
                    
                    // Try multiple possible locations for application number
                    if (data.accountHeader && data.accountHeader.applNo) {
                        applNo = parseInt(data.accountHeader.applNo) || 0;
                    } else if (data.accountHeader && data.accountHeader.originalApplNo) {
                        applNo = parseInt(data.accountHeader.originalApplNo) || 0;
                    } else if (data.accountProfile && data.accountProfile.applicationNumber) {
                        applNo = parseInt(data.accountProfile.applicationNumber) || 0;
                    } else if (data.accountProfile && data.accountProfile.applNo) {
                        applNo = parseInt(data.accountProfile.applNo) || 0;
                    } else if (data.applicationNumber) {
                        applNo = parseInt(data.applicationNumber) || 0;
                    } else if (data.applNo) {
                        applNo = parseInt(data.applNo) || 0;
                    }
                    
                    // Debug: Log the applNo retrieval
                    console.log('Payment page - Retrieved applNo:', applNo);
                    console.log('Payment page - accountHeader:', data.accountHeader);
                    console.log('Payment page - accountProfile:', data.accountProfile);
                    
                    if (!applNo || applNo <= 0) {
                        console.error('Payment page - No valid applNo found!');
                        $loading.hide();
                        $content.html('<p class="wptran-error">Unable to retrieve application number. Please contact support.</p>').show();
                        return;
                    }
                    
                    // Store applNo in container for later use
                    $container.data('applNo', applNo);
                    
                    // Use GetSummary data as primary source for payment amounts
                    // GetSummary has accountHeader with balance, credit, and payment info
                    var accountHeader = summaryResponse.data.accountHeader || {};
                    var accountProfile = summaryResponse.data.accountProfile || {};
                    var paymentData = {
                        // Primary source: accountHeader from GetSummary
                        accountBalance: accountHeader.accountBalance,
                        availableCredit: accountHeader.availableCredit,
                        currentAmountDue: accountHeader.currentAmountDue,
                        minPaymentAmount: accountHeader.minPaymentAmount,
                        payoffAmount: accountHeader.payoffAmount,
                        pendingACHAmount: accountHeader.pendingACHAmount,
                        nextPaymentDate: accountHeader.nextPaymentDate,
                        accountHeader: accountHeader,
                        accountProfile: accountProfile
                    };
                    
                    // Get payment date (default to today)
                    var paymentDate = new Date().toISOString();
                    // Fetch both ACH (bank) and Card payment data for modal
                    $.when(
                        $.post(wptran.ajax_url, {
                            action: 'wptran_get_payment',
                            nonce: wptran.nonce,
                            payment_date: paymentDate,
                            payment_mode_code: 'A'
                        }),
                        $.post(wptran.ajax_url, {
                            action: 'wptran_get_payment',
                            nonce: wptran.nonce,
                            payment_date: paymentDate,
                            payment_mode_code: 'C'
                        })
                    ).done(function(achResponse, cardResponse) {
                        $loading.hide();
                        var getPaymentA = (achResponse && achResponse[0] && achResponse[0].success && achResponse[0].data) ? achResponse[0].data : {};
                        var getPaymentC = (cardResponse && cardResponse[0] && cardResponse[0].success && cardResponse[0].data) ? cardResponse[0].data : {};
                        paymentData.bankAccounts = getPaymentA.bankAccounts || [];
                        paymentData.cardAccounts = getPaymentC.cardAccounts || getPaymentC.savedCards || [];
                        paymentData.pendingACHTransactions = getPaymentA.pendingACHTransactions;
                        paymentData.pendingCardTransactions = getPaymentC.pendingCardTransactions || getPaymentA.pendingCardTransactions;
                        if (!paymentData.totalCurrentAmountDue && getPaymentA.totalCurrentAmountDue !== undefined) {
                            paymentData.totalCurrentAmountDue = getPaymentA.totalCurrentAmountDue;
                        }
                        if (!paymentData.totalPayoffAmount && getPaymentA.totalPayoffAmount !== undefined) {
                            paymentData.totalPayoffAmount = getPaymentA.totalPayoffAmount;
                        }
                        if (!paymentData.totalPendingACHAmount && getPaymentA.totalPendingACHAmount !== undefined) {
                            paymentData.totalPendingACHAmount = getPaymentA.totalPendingACHAmount;
                        }
                        $content.html(formatMakePaymentWizard(paymentData, applNo)).show();
                        initMakePaymentWizard(paymentData, applNo);
                    }).fail(function() {
                        $loading.hide();
                        paymentData.bankAccounts = paymentData.bankAccounts || [];
                        paymentData.cardAccounts = paymentData.cardAccounts || [];
                        $content.html(formatMakePaymentWizard(paymentData, applNo)).show();
                        initMakePaymentWizard(paymentData, applNo);
                    });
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
     * Format payment information
     */
    function formatPaymentInfo(data, applNo) {
        var html = '<div class="wptran-payment-info">';
        html += '<div class="wptran-payment-summary">';
        html += '<div class="wptran-section-header">Payment Information</div>';
        html += '<div class="wptran-summary-grid">';
        
        // Payment amounts in card format - prioritize GetSummary accountHeader data
        // Current Amount Due: use accountBalance if negative, or minPaymentAmount, or currentAmountDue
        var currentAmountDue = 0;
        if (data.accountBalance !== undefined && data.accountBalance < 0) {
            // If balance is negative, that's the amount due
            currentAmountDue = Math.abs(data.accountBalance);
        } else if (data.currentAmountDue !== undefined) {
            currentAmountDue = data.currentAmountDue;
        } else if (data.minPaymentAmount !== undefined) {
            currentAmountDue = data.minPaymentAmount;
        } else if (data.totalCurrentAmountDue !== undefined) {
            currentAmountDue = data.totalCurrentAmountDue;
        }
        
        // Always show current amount due
        html += '<div class="wptran-summary-item wptran-readonly-field">';
        html += '<span class="wptran-summary-label">Current Amount Due:</span>';
        html += '<span class="wptran-summary-value">$' + formatCurrency(currentAmountDue) + '</span>';
        html += '</div>';
        
        // Payoff Amount: use payoffAmount from accountHeader
        var payoffAmount = data.payoffAmount !== undefined ? data.payoffAmount : 
                          (data.totalPayoffAmount !== undefined ? data.totalPayoffAmount : 0);
        
        // Always show payoff amount
        html += '<div class="wptran-summary-item wptran-readonly-field">';
        html += '<span class="wptran-summary-label">Payoff Amount:</span>';
        html += '<span class="wptran-summary-value">$' + formatCurrency(payoffAmount) + '</span>';
        html += '</div>';
        
        // Pending ACH Amount: calculate from pending transactions or use pendingACHAmount
        var pendingACHAmount = 0;
        if (data.pendingACHAmount !== undefined) {
            pendingACHAmount = data.pendingACHAmount;
        } else if (data.totalPendingACHAmount !== undefined) {
            pendingACHAmount = data.totalPendingACHAmount;
        } else if (data.pendingACHTransactions && data.pendingACHTransactions.length > 0) {
            pendingACHAmount = data.pendingACHTransactions.reduce(function(sum, t) { 
                return sum + (parseFloat(t.amount || t.paymentAmount) || 0); 
            }, 0);
        }
        
        // Always show pending ACH amount
        html += '<div class="wptran-summary-item wptran-readonly-field">';
        html += '<span class="wptran-summary-label">Pending ACH Amount:</span>';
        html += '<span class="wptran-summary-value">$' + formatCurrency(pendingACHAmount) + '</span>';
        html += '</div>';
        
        html += '</div>'; // End summary-grid
        html += '</div>'; // End payment-summary
        
        // Payment form - include hidden applNo field
        var today = new Date();
        var todayStr = today.toISOString().split('T')[0]; // Format: YYYY-MM-DD
        
        // Debug: Log applNo when creating form
        console.log('formatPaymentInfo - Creating form with applNo:', applNo);
        
        html += '<form id="wptran-payment-form" class="wptran-payment-form">';
        // Always include applNo field - it's required
        if (applNo && applNo > 0) {
            html += '<input type="hidden" name="applNo" value="' + parseInt(applNo) + '">';
            console.log('formatPaymentInfo - Added hidden applNo field with value:', parseInt(applNo));
        } else {
            console.error('formatPaymentInfo - WARNING: No valid applNo provided to form!');
            html += '<input type="hidden" name="applNo" value="">';
            html += '<div class="wptran-message wptran-error">Warning: Application number not found. Please refresh the page.</div>';
        }
        html += '<div class="wptran-form-group"><label>Payment Amount</label><input type="number" name="payment_amount" step="0.01" min="0" required></div>';
        html += '<div class="wptran-form-group"><label>Payment Date</label><input type="date" name="payment_date" value="' + todayStr + '" required></div>';
        html += '<div class="wptran-form-group"><label>Payment Method</label><select name="payment_mode_code"><option value="A">ACH</option><option value="C">Card</option></select></div>';
        html += '<div class="wptran-form-group"><button type="submit" class="wptran-submit-btn">Submit Payment</button></div>';
        html += '<div class="wptran-message"></div>';
        html += '</form>';
        
        html += '</div>';
        return html;
    }
    
    /**
     * Payment type options for Make a Payment wizard (Step 1)
     * Special Payment only offered to New and Platinum level customers
     */
    var MAKE_PAYMENT_TYPES = [
        { value: 'N', code: 'N', label: 'Next Payment' },
        { value: 'P', code: 'P', label: 'Payment Plus' },
        { value: 'F', code: 'F', label: 'Pay Off Loan' },
        { value: 'S', code: 'S', label: 'Special Payment' }
    ];
    
    /**
     * Format 4-step Make a Payment wizard (Step 1: Type, Step 2: Method modal, Step 3: Date, Step 4: Review & Authorize)
     */
    function formatMakePaymentWizard(data, applNo) {
        var accountHeader = data.accountHeader || {};
        var accountProfile = data.accountProfile || {};
        var vipLevel = (accountHeader.vipLevelCode || accountProfile.vipLevelCode || '').toString().toLowerCase();
        var showSpecialPayment = (vipLevel === 'new' || vipLevel === 'platinum');
        
        var currentAmountDue = 0;
        if (data.accountBalance !== undefined && data.accountBalance < 0) {
            currentAmountDue = Math.abs(data.accountBalance);
        } else if (data.currentAmountDue !== undefined) {
            currentAmountDue = data.currentAmountDue;
        } else if (data.minPaymentAmount !== undefined) {
            currentAmountDue = data.minPaymentAmount;
        } else if (data.totalCurrentAmountDue !== undefined) {
            currentAmountDue = data.totalCurrentAmountDue;
        }
        var payoffAmount = data.payoffAmount !== undefined ? data.payoffAmount : (data.totalPayoffAmount !== undefined ? data.totalPayoffAmount : 0);
        
        var today = new Date();
        var todayStr = today.toISOString().split('T')[0];
        
        var html = '<div class="wptran-make-payment-wizard" data-appl-no="' + parseInt(applNo) + '">';
        html += '<div class="wptran-wizard-stack">';
        
        // Step 1: Payment Type (stacked card, first expanded and current)
        html += '<div class="wptran-wizard-step-card wptran-wizard-step-1 wptran-step-current" data-step="1">';
        html += '<div class="wptran-wizard-step-header" aria-expanded="true" tabindex="0" role="button">';
        html += '<span class="wptran-step-num">1</span>';
        html += '<span class="wptran-step-title">Payment Type</span>';
        html += '<span class="wptran-step-summary"></span>';
        html += '<span class="wptran-step-chevron" aria-hidden="true"></span>';
        html += '</div>';
        html += '<div class="wptran-wizard-step-body">';
        html += '<div class="wptran-form-group">';
        html += '<label for="wptran-payment-type">Select payment type</label>';
        html += '<select id="wptran-payment-type" class="wptran-payment-type-select" name="payment_type_code">';
        html += '<option value="">— Select —</option>';
        MAKE_PAYMENT_TYPES.forEach(function(opt) {
            if (opt.value === 'S' && !showSpecialPayment) return;
            html += '<option value="' + opt.code + '">' + escapeHtml(opt.label) + '</option>';
        });
        html += '</select>';
        if (showSpecialPayment) {
            html += '<p class="wptran-wizard-hint">Special Payment is available for New and Platinum level customers.</p>';
        }
        html += '</div>';
        html += '<div class="wptran-wizard-actions"><button type="button" class="wptran-button wptran-wizard-next" data-next="2">Next</button></div>';
        html += '</div></div>';
        
        // Step 2: Payment Method (locked, collapsed)
        html += '<div class="wptran-wizard-step-card wptran-wizard-step-2 wptran-step-locked" data-step="2">';
        html += '<div class="wptran-wizard-step-header" aria-expanded="false" tabindex="-1" role="button">';
        html += '<span class="wptran-step-num">2</span>';
        html += '<span class="wptran-step-title">Payment Method</span>';
        html += '<span class="wptran-step-summary"></span>';
        html += '<span class="wptran-step-chevron" aria-hidden="true"></span>';
        html += '</div>';
        html += '<div class="wptran-wizard-step-body" style="display:none;">';
        html += '<div class="wptran-form-group">';
        html += '<label>Payment method</label>';
        html += '<div class="wptran-payment-method-display"><span class="wptran-payment-method-summary">No method selected</span> <button type="button" class="wptran-button wptran-button-secondary wptran-open-payment-method-modal">Select or add</button></div>';
        html += '</div>';
        html += '<div class="wptran-wizard-actions"><button type="button" class="wptran-button wptran-wizard-back" data-back="1">Back</button> <button type="button" class="wptran-button wptran-wizard-next" data-next="3">Next</button></div>';
        html += '</div></div>';
        
        // Step 3: Payment Date (locked, collapsed)
        html += '<div class="wptran-wizard-step-card wptran-wizard-step-3 wptran-step-locked" data-step="3">';
        html += '<div class="wptran-wizard-step-header" aria-expanded="false" tabindex="-1" role="button">';
        html += '<span class="wptran-step-num">3</span>';
        html += '<span class="wptran-step-title">Payment Date</span>';
        html += '<span class="wptran-step-summary"></span>';
        html += '<span class="wptran-step-chevron" aria-hidden="true"></span>';
        html += '</div>';
        html += '<div class="wptran-wizard-step-body" style="display:none;">';
        html += '<div class="wptran-form-group">';
        html += '<label for="wptran-payment-date">Payment date</label>';
        html += '<input type="date" id="wptran-payment-date" class="wptran-payment-date-input" value="' + todayStr + '" min="' + todayStr + '">';
        html += '</div>';
        html += '<div class="wptran-wizard-actions"><button type="button" class="wptran-button wptran-wizard-back" data-back="2">Back</button> <button type="button" class="wptran-button wptran-wizard-next" data-next="4">Next</button></div>';
        html += '</div></div>';
        
        // Step 4: Review and Authorize (locked, collapsed)
        html += '<div class="wptran-wizard-step-card wptran-wizard-step-4 wptran-step-locked" data-step="4">';
        html += '<div class="wptran-wizard-step-header" aria-expanded="false" tabindex="-1" role="button">';
        html += '<span class="wptran-step-num">4</span>';
        html += '<span class="wptran-step-title">Review & Authorize</span>';
        html += '<span class="wptran-step-summary"></span>';
        html += '<span class="wptran-step-chevron" aria-hidden="true"></span>';
        html += '</div>';
        html += '<div class="wptran-wizard-step-body" style="display:none;">';
        html += '<div class="wptran-review-summary">';
        html += '<div class="wptran-review-row"><span class="wptran-review-label">Payment type:</span><span class="wptran-review-value" data-review="payment-type">—</span></div>';
        html += '<div class="wptran-review-row"><span class="wptran-review-label">Payment method:</span><span class="wptran-review-value" data-review="payment-method">—</span></div>';
        html += '<div class="wptran-review-row"><span class="wptran-review-label">Payment date:</span><span class="wptran-review-value" data-review="payment-date">—</span></div>';
        html += '<div class="wptran-review-row"><span class="wptran-review-label">Amount:</span><span class="wptran-review-value" data-review="payment-amount">—</span></div>';
        html += '</div>';
        html += '<div class="wptran-wizard-actions"><button type="button" class="wptran-button wptran-wizard-back" data-back="3">Back</button> <button type="button" class="wptran-button wptran-wizard-authorize">Authorize Payment</button></div>';
        html += '<div class="wptran-payment-wizard-message"></div>';
        html += '</div></div>';
        
        html += '</div>';
        
        // Hidden form for submission (filled by wizard, submitted on Authorize)
        html += '<form id="wptran-payment-form" class="wptran-payment-form" style="display:none;">';
        html += '<input type="hidden" name="applNo" value="' + parseInt(applNo) + '">';
        html += '<input type="hidden" name="payment_type_code" value="">';
        html += '<input type="hidden" name="payment_date" value="">';
        html += '<input type="hidden" name="payment_mode_code" value="A">';
        html += '<input type="hidden" name="payment_amount" value="">';
        html += '<input type="hidden" name="account_id" value="">';
        html += '</form>';
        
        // Payment method modal: PCI compliant – select saved method only; add bank/card via profile
        html += '<div id="wptran-payment-method-modal" class="wptran-modal" role="dialog" aria-labelledby="wptran-payment-method-modal-title" aria-modal="true" style="display:none;">';
        html += '<div class="wptran-modal-backdrop"></div>';
        html += '<div class="wptran-modal-content wptran-payment-method-modal-content">';
        html += '<div class="wptran-modal-header"><h3 id="wptran-payment-method-modal-title">Payment method</h3><button type="button" class="wptran-modal-close" aria-label="Close">&times;</button></div>';
        html += '<div class="wptran-modal-body">';
        html += '<p class="wptran-pci-notice">Choose a saved bank account or debit card. To add a new method, use the link below or My Profile. Card details are not entered on this page (PCI compliant).</p>';
        html += '<div class="wptran-payment-method-list-section">';
        html += '<h4 class="wptran-payment-method-section-title">Your payment methods</h4>';
        html += '<div class="wptran-payment-method-list"></div>';
        html += '<p class="wptran-no-methods" style="display:none;">No saved payment methods.</p>';
        html += '</div>';
        html += '<div class="wptran-payment-method-add-links">';
        html += '<button type="button" class="wptran-button wptran-button-secondary wptran-add-test-method-btn" style="display:none;">+ Add a test payment method</button>';
        var profileUrl = (typeof getPageUrl !== 'undefined' && getPageUrl('update_profile') && getPageUrl('update_profile') !== '#') ? getPageUrl('update_profile') : '#';
        html += '<a href="' + escapeHtml(profileUrl) + '" class="wptran-button wptran-button-secondary wptran-add-profile-link">Go to My Profile</a>';
        html += '<p class="wptran-payment-method-add-message" style="display:none; margin-top:12px; padding:12px; background:#f8f9fa; border-radius:4px; font-size:15px;"></p>';
        html += '</div>';
        html += '</div>';
        html += '<div class="wptran-modal-footer"><button type="button" class="wptran-button wptran-modal-cancel">Cancel</button></div>';
        html += '</div></div></div>';
        
        html += '</div>';
        return html;
    }
    
    /**
     * Initialize Make a Payment wizard: step navigation, modal, and authorize
     */
    function initMakePaymentWizard(paymentData, applNo) {
        var $wizard = $('.wptran-make-payment-wizard');
        if (!$wizard.length) return;
        
        var currentAmountDue = 0;
        if (paymentData.accountBalance !== undefined && paymentData.accountBalance < 0) {
            currentAmountDue = Math.abs(paymentData.accountBalance);
        } else if (paymentData.currentAmountDue !== undefined) {
            currentAmountDue = paymentData.currentAmountDue;
        } else if (paymentData.minPaymentAmount !== undefined) {
            currentAmountDue = paymentData.minPaymentAmount;
        } else if (paymentData.totalCurrentAmountDue !== undefined) {
            currentAmountDue = paymentData.totalCurrentAmountDue;
        }
        var payoffAmount = paymentData.payoffAmount !== undefined ? paymentData.payoffAmount : (paymentData.totalPayoffAmount !== undefined ? paymentData.totalPayoffAmount : 0);
        var bankAccounts = paymentData.bankAccounts || [];
        
        var paymentTypeLabels = {};
        MAKE_PAYMENT_TYPES.forEach(function(opt) { paymentTypeLabels[opt.code] = opt.label; });
        
        function getAmountForType(code) {
            if (code === 'F') return payoffAmount;
            if (code === 'N' || code === 'P' || code === 'S') return currentAmountDue;
            return currentAmountDue;
        }
        
        // Helpers: step cards and headers
        function $stepCard(n) { return $wizard.find('.wptran-wizard-step-card[data-step="' + n + '"]'); }
        function $stepHeader(n) { return $stepCard(n).find('.wptran-wizard-step-header'); }
        function $stepBody(n) { return $stepCard(n).find('.wptran-wizard-step-body'); }
        function expandStep(n) {
            $stepBody(n).show();
            $stepHeader(n).attr('aria-expanded', 'true').addClass('wptran-step-expanded');
        }
        function collapseStep(n) {
            $stepBody(n).hide();
            $stepHeader(n).attr('aria-expanded', 'false').removeClass('wptran-step-expanded');
        }
        function setStepComplete(n, summaryText) {
            var $card = $stepCard(n);
            $card.addClass('wptran-step-complete').removeClass('wptran-step-current wptran-step-locked');
            $card.find('.wptran-step-summary').text(summaryText || '').toggle(!!summaryText);
        }
        function setStepCurrent(n) {
            $stepCard(n).addClass('wptran-step-current').removeClass('wptran-step-locked');
            $stepHeader(n).attr('tabindex', '0');
            expandStep(n);
        }
        function setStepLocked(n) {
            $stepCard(n).addClass('wptran-step-locked').removeClass('wptran-step-current');
            $stepHeader(n).attr('tabindex', '-1');
            collapseStep(n);
            $stepCard(n).find('.wptran-step-summary').text('').hide();
        }
        
        // Header click: expand/collapse only if step is current or complete (not locked)
        $wizard.on('click', '.wptran-wizard-step-header', function() {
            var $card = $(this).closest('.wptran-wizard-step-card');
            if ($card.hasClass('wptran-step-locked')) return;
            var n = parseInt($card.data('step'), 10);
            var expanded = $(this).attr('aria-expanded') === 'true';
            if (expanded) { collapseStep(n); } else { expandStep(n); }
        });
        $wizard.on('keydown', '.wptran-wizard-step-header', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                $(this).click();
            }
        });
        
        $wizard.find('.wptran-wizard-next').on('click', function() {
            var next = parseInt($(this).data('next'), 10);
            var current = next - 1;
            if (next === 2) {
                var typeVal = $wizard.find('#wptran-payment-type').val();
                if (!typeVal) {
                    $wizard.find('#wptran-payment-type').focus();
                    return;
                }
                setStepComplete(1, $wizard.find('#wptran-payment-type option:selected').text());
                collapseStep(1);
            }
            if (next === 3) {
                var $summary = $wizard.find('.wptran-payment-method-summary');
                if (!$summary.length || $summary.text() === 'No method selected') {
                    $wizard.find('.wptran-open-payment-method-modal').focus();
                    return;
                }
                setStepComplete(2, $summary.text());
                collapseStep(2);
            }
            if (next === 4) {
                var typeCode = $wizard.find('#wptran-payment-type').val();
                var typeLabel = paymentTypeLabels[typeCode] || typeCode;
                var dateVal = $wizard.find('#wptran-payment-date').val();
                var amount = getAmountForType(typeCode);
                $wizard.find('[data-review="payment-type"]').text(typeLabel);
                $wizard.find('[data-review="payment-method"]').text($wizard.find('.wptran-payment-method-summary').text());
                $wizard.find('[data-review="payment-date"]').text(dateVal);
                $wizard.find('[data-review="payment-amount"]').text('$' + formatCurrency(amount));
                setStepComplete(3, dateVal);
                collapseStep(3);
            }
            setStepCurrent(next);
        });
        
        $wizard.find('.wptran-wizard-back').on('click', function() {
            var back = parseInt($(this).data('back'), 10);
            $stepCard(back + 1).removeClass('wptran-step-current').addClass('wptran-step-locked');
            collapseStep(back + 1);
            setStepCurrent(back);
        });
        
        // Payment method modal: populate list (banks + cards), add bank/card forms
        var $modal = $('#wptran-payment-method-modal');
        var $list = $modal.find('.wptran-payment-method-list');
        var $noMethods = $modal.find('.wptran-no-methods');
        var cardAccounts = paymentData.cardAccounts || [];
        var $form = $('#wptran-payment-form');
        
        $list.empty();
        bankAccounts.forEach(function(bank) {
            var last4 = (bank.accountNumber && bank.accountNumber.slice(-4)) || '****';
            var typeLabel = bank.accountTypeDescription || 'Checking';
            var desc = typeLabel + ' ending in ' + last4;
            $list.append('<label class="wptran-payment-method-option"><input type="radio" name="wptran_selected_payment_method" value="A" data-mode="A" data-account-id="' + (bank.accountID || '') + '" data-description="' + escapeHtml(desc) + '"> <span class="wptran-payment-method-label">' + escapeHtml(desc) + '</span></label>');
        });
        cardAccounts.forEach(function(card) {
            var last4 = (card.lastFour || (card.cardNumber && card.cardNumber.slice(-4))) || '****';
            var typeLabel = card.cardType || card.brand || 'Debit card';
            var desc = typeLabel + ' ending in ' + last4;
            var cardId = card.cardID || card.accountID || '';
            $list.append('<label class="wptran-payment-method-option"><input type="radio" name="wptran_selected_payment_method" value="C" data-mode="C" data-account-id="' + cardId + '" data-description="' + escapeHtml(desc) + '"> <span class="wptran-payment-method-label">' + escapeHtml(desc) + '</span></label>');
        });
        $noMethods.toggle(bankAccounts.length === 0 && cardAccounts.length === 0);
        
        var testableMode = (typeof window !== 'undefined' && window.location && window.location.search.indexOf('wptran_test_payment=1') !== -1) || (typeof wptran !== 'undefined' && wptran.test_payment);
        if (testableMode) {
            $modal.find('.wptran-add-test-method-btn').show();
        }
        
        $wizard.find('.wptran-open-payment-method-modal').on('click', function() {
            $modal.show();
        });
        $modal.find('.wptran-modal-backdrop, .wptran-modal-close, .wptran-modal-cancel').on('click', function() {
            $modal.hide();
        });
        $modal.find('.wptran-modal-content').on('click', function(e) { e.stopPropagation(); });
        $modal.find('.wptran-modal-backdrop').on('click', function() { $modal.hide(); });
        
        // Select saved method: update form and summary so Next (step 3) works
        $wizard.on('change', 'input[name="wptran_selected_payment_method"]', function() {
            var $rad = $(this);
            var desc = $rad.attr('data-description') || $rad.data('description') || '';
            var mode = $rad.val();
            var accountId = $rad.attr('data-account-id') || $rad.data('account-id') || '';
            var $formEl = $('#wptran-payment-form');
            $formEl.find('[name="payment_mode_code"]').val(mode);
            $formEl.find('[name="account_id"]').val(accountId);
            $wizard.find('.wptran-payment-method-summary').text(desc);
            $modal.hide();
        });
        
        // Click label (option row) also triggers selection and close
        $list.on('click', 'label.wptran-payment-method-option', function(e) {
            var $lab = $(this);
            var $rad = $lab.find('input[name="wptran_selected_payment_method"]');
            if ($rad.length && !$rad.is(':checked')) {
                $rad.prop('checked', true);
                var desc = $rad.attr('data-description') || $rad.data('description') || '';
                var mode = $rad.val();
                var accountId = $rad.attr('data-account-id') || $rad.data('account-id') || '';
                $('#wptran-payment-form').find('[name="payment_mode_code"]').val(mode);
                $('#wptran-payment-form').find('[name="account_id"]').val(accountId);
                $wizard.find('.wptran-payment-method-summary').text(desc);
                $modal.hide();
            }
        });
        
        // Go to My Profile (to add bank/card there). If profile URL not set, show message.
        $modal.on('click', '.wptran-add-profile-link', function(e) {
            e.preventDefault();
            var href = $(this).attr('href') || '';
            var $msg = $modal.find('.wptran-payment-method-add-message');
            if (href && href !== '#' && href.length > 2) {
                window.location.href = href;
                return;
            }
            $msg.text('My Profile URL is not available. Use the main menu to open My Profile, add a bank account or debit card there, then return here and refresh.').show();
        });
        
        // Add test payment method (testable mode): adds a fake option so you can proceed to step 3
        // Bind on modal content so the handler runs before the content's stopPropagation (clicks inside content don't bubble to document)
        $modal.find('.wptran-modal-content').off('click.wptranTestPayment', '.wptran-add-test-method-btn').on('click.wptranTestPayment', '.wptran-add-test-method-btn', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var $modalEl = $('#wptran-payment-method-modal');
            var $listEl = $modalEl.find('.wptran-payment-method-list');
            var $wizardEl = $('.wptran-make-payment-wizard');
            var $formEl = $('#wptran-payment-form');
            var testId = 'test-' + Date.now();
            var desc = 'Test card ending in 4242';
            $modalEl.find('.wptran-no-methods').hide();
            $listEl.append('<label class="wptran-payment-method-option"><input type="radio" name="wptran_selected_payment_method" value="C" data-mode="C" data-account-id="' + testId + '" data-description="' + escapeHtml(desc) + '"> <span class="wptran-payment-method-label">' + escapeHtml(desc) + '</span></label>');
            var $rad = $listEl.find('input[data-account-id="' + testId + '"]');
            $rad.prop('checked', true);
            $formEl.find('[name="payment_mode_code"]').val('C');
            $formEl.find('[name="account_id"]').val(testId);
            $wizardEl.find('.wptran-payment-method-summary').text(desc);
            $modalEl.hide();
        });
        
        // Auto-select first (primary) payment method when we have any on file
        var totalMethods = bankAccounts.length + cardAccounts.length;
        if (totalMethods >= 1) {
            var firstBank = bankAccounts[0];
            var firstCard = cardAccounts[0];
            var desc, mode, accountId;
            if (firstBank) {
                var last4 = (firstBank.accountNumber && firstBank.accountNumber.slice(-4)) || '****';
                desc = (firstBank.accountTypeDescription || 'Checking') + ' ending in ' + last4;
                mode = 'A';
                accountId = firstBank.accountID || '';
            } else {
                var last4 = (firstCard.lastFour || (firstCard.cardNumber && firstCard.cardNumber.slice(-4))) || '****';
                desc = (firstCard.cardType || firstCard.brand || 'Debit card') + ' ending in ' + last4;
                mode = 'C';
                accountId = firstCard.cardID || firstCard.accountID || '';
            }
            $wizard.find('.wptran-payment-method-summary').text(desc);
            $form.find('[name="payment_mode_code"]').val(mode);
            $form.find('[name="account_id"]').val(accountId);
            $list.find('input[name="wptran_selected_payment_method"]').first().prop('checked', true);
        }
        
        // Authorize: fill hidden form and submit
        $wizard.find('.wptran-wizard-authorize').on('click', function() {
            var $msg = $wizard.find('.wptran-payment-wizard-message');
            $msg.removeClass('wptran-success wptran-error').html('');
            var typeCode = $wizard.find('#wptran-payment-type').val();
            var dateVal = $wizard.find('#wptran-payment-date').val();
            var amount = getAmountForType(typeCode);
            var $form = $('#wptran-payment-form');
            $form.find('[name="applNo"]').val(applNo);
            $form.find('[name="payment_type_code"]').val(typeCode);
            $form.find('[name="payment_date"]').val(dateVal);
            /* keep existing payment_mode_code (A or C) set by modal selection */
            $form.find('[name="payment_amount"]').val(amount);
            $form.find('.wptran-message').remove();
            var $message = $('<div class="wptran-message"></div>');
            $form.append($message);
            $(this).prop('disabled', true).text('Processing...');
            $msg.removeClass('wptran-success wptran-error').html('Processing...');
            submitPaymentWithApplNo(applNo);
        });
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
        
        // Get applNo from form (hidden field) or container data attribute
        var applNo = parseInt($form.find('[name="applNo"]').val()) || parseInt($('.wptran-payment').data('applNo')) || 0;
        
        // Debug: Log applNo retrieval
        console.log('Payment submission - applNo from form hidden field:', $form.find('[name="applNo"]').val());
        console.log('Payment submission - applNo from container data:', $('.wptran-payment').data('applNo'));
        console.log('Payment submission - Initial applNo:', applNo);
        
        // If applNo is missing, try to fetch it from customer summary
        if (!applNo || applNo <= 0) {
            console.warn('Payment submission - applNo missing, attempting to fetch from customer summary...');
            $message.removeClass('wptran-success wptran-error').html('Retrieving application number...');
            
            $.ajax({
                url: wptran.ajax_url,
                type: 'POST',
                data: {
                    action: 'wptran_get_customer_summary',
                    nonce: wptran.nonce
                },
                success: function(summaryResponse) {
                    if (summaryResponse.success && summaryResponse.data) {
                        var data = summaryResponse.data;
                        // Try multiple possible locations for application number
                        if (data.accountHeader && data.accountHeader.applNo) {
                            applNo = parseInt(data.accountHeader.applNo) || 0;
                        } else if (data.accountHeader && data.accountHeader.originalApplNo) {
                            applNo = parseInt(data.accountHeader.originalApplNo) || 0;
                        } else if (data.accountProfile && data.accountProfile.applicationNumber) {
                            applNo = parseInt(data.accountProfile.applicationNumber) || 0;
                        } else if (data.accountProfile && data.accountProfile.applNo) {
                            applNo = parseInt(data.accountProfile.applNo) || 0;
                        }
                        
                        console.log('Payment submission - Retrieved applNo from summary:', applNo);
                        
                        if (applNo && applNo > 0) {
                            // Store it in the container and form for future use
                            $('.wptran-payment').data('applNo', applNo);
                            $form.find('[name="applNo"]').val(applNo);
                            // Continue with payment submission
                            submitPaymentWithApplNo(applNo);
                        } else {
                            var errorMsg = 'Unable to retrieve application number. Please contact support.';
                            console.error('Payment submission failed - No valid applNo after fetch:', data);
                            $message.addClass('wptran-error').html(errorMsg);
                            $submitBtn.prop('disabled', false).text('Submit Payment');
                        }
                    } else {
                        var errorMsg = 'Unable to retrieve account information. Please refresh the page and try again.';
                        console.error('Payment submission failed - Customer summary fetch failed:', summaryResponse);
                        $message.addClass('wptran-error').html(errorMsg);
                        $submitBtn.prop('disabled', false).text('Submit Payment');
                    }
                },
                error: function() {
                    var errorMsg = 'Unable to retrieve application number. Please refresh the page and try again.';
                    console.error('Payment submission failed - Customer summary fetch error');
                    $message.addClass('wptran-error').html(errorMsg);
                    $submitBtn.prop('disabled', false).text('Submit Payment');
                }
            });
            return; // Exit early, will continue in the AJAX success callback
        }
        
        // If we have applNo, proceed with submission
        submitPaymentWithApplNo(applNo);
    });
    
    /**
     * Submit payment with application number (extracted to allow retry after fetching applNo)
     */
    function submitPaymentWithApplNo(applNo) {
        var $form = $('#wptran-payment-form');
        var $message = $form.find('.wptran-message');
        var $submitBtn = $form.find('.wptran-submit-btn');
        var $wizard = $('.wptran-make-payment-wizard');
        var isWizard = $wizard.length > 0;
        if (isWizard) {
            $submitBtn = $wizard.find('.wptran-wizard-authorize');
            $message = $wizard.find('.wptran-payment-wizard-message');
        }
        
        $submitBtn.prop('disabled', true);
        if (!$submitBtn.hasClass('wptran-wizard-authorize')) $submitBtn.text('Processing...');
        else $message.removeClass('wptran-success wptran-error').html('Processing...');
        $message.removeClass('wptran-success wptran-error').html('');
        
        // Capture form values (wizard or legacy form)
        var paymentAmount = parseFloat($form.find('[name="payment_amount"]').val()) || 0;
        var paymentDate = $form.find('[name="payment_date"]').val();
        var paymentModeCode = $form.find('[name="payment_mode_code"]').val() || 'A';
        var paymentTypeCode = $form.find('[name="payment_type_code"]').val() || 'F';
        
        console.log('submitPaymentWithApplNo - Using applNo:', applNo);
        
        // Validate applNo one more time before sending
        if (!applNo || applNo <= 0 || isNaN(applNo)) {
            var errorMsg = 'Invalid application number. Please refresh the page and try again.';
            console.error('Payment submission failed - Invalid applNo before sending:', applNo);
            $message.addClass('wptran-error').html(errorMsg);
            $submitBtn.prop('disabled', false).text($submitBtn.hasClass('wptran-wizard-authorize') ? 'Authorize Payment' : 'Submit Payment');
            return;
        }
        
        // Build payment data - use bracket notation for WordPress/PHP array handling
        var paymentData = {
            action: 'wptran_post_payment',
            nonce: wptran.nonce,
            payment_mode_code: paymentModeCode,
            payment_type_code: paymentTypeCode,
            applNo: parseInt(applNo), // Include at root level as fallback
            'post_payments[0][applNo]': parseInt(applNo),
            'post_payments[0][payment_date]': paymentDate,
            'post_payments[0][payment_amount]': paymentAmount
        };
        var accountId = $form.find('[name="account_id"]').val();
        if (accountId) paymentData.account_id = accountId;
        
        console.log('Payment submission - Sending payment data:', paymentData);
        console.log('Payment submission - applNo at root level:', paymentData.applNo);
        console.log('Payment submission - applNo in post_payments[0]:', paymentData['post_payments[0][applNo]']);
        console.log('Payment submission - payment_amount:', paymentData['post_payments[0][payment_amount]']);
        console.log('Payment submission - payment_date:', paymentData['post_payments[0][payment_date]']);
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: paymentData,
            success: function(response) {
                // Debug: Log the payment response to see its structure
                console.log('Payment submission response:', response);
                console.log('Payment response data:', response.data);
                
                // Check if the API call actually succeeded (not just the AJAX call)
                var apiSuccess = false;
                var apiData = null;
                var errorMessage = null;
                
                if (response.success && response.data) {
                    // Check if response.data has a nested data object (from API)
                    if (response.data.data) {
                        apiData = response.data.data;
                        // API succeeded if status is true or if postedPayments exists
                        apiSuccess = (apiData.status === true) || (apiData.postedPayments && apiData.postedPayments.length > 0);
                        if (!apiSuccess && apiData.statusDescription) {
                            errorMessage = apiData.statusDescription;
                        }
                    } else {
                        apiData = response.data;
                        apiSuccess = (apiData.status === true) || (apiData.postedPayments && apiData.postedPayments.length > 0);
                        if (!apiSuccess && apiData.statusDescription) {
                            errorMessage = apiData.statusDescription;
                        }
                    }
                }
                
                if (apiSuccess) {
                    $message.addClass('wptran-success').html(response.data.message || 'Payment submitted successfully!');
                    if ($form[0]) $form[0].reset();
                    
                    // Capture the postedPayments from the response to show immediately
                    var postedPayments = [];
                    if (response.data && response.data.data && response.data.data.postedPayments) {
                        postedPayments = response.data.data.postedPayments;
                    } else if (response.data && response.data.postedPayments) {
                        postedPayments = response.data.postedPayments;
                    } else if (response.data && response.data.data) {
                        // Check if the entire data object is the payment data
                        if (Array.isArray(response.data.data)) {
                            postedPayments = response.data.data;
                        } else if (response.data.data.postedPayments) {
                            postedPayments = response.data.data.postedPayments;
                        }
                    }
                    
                    // If no postedPayments in response but API succeeded, create one from form data
                    if ((!postedPayments || postedPayments.length === 0) && paymentAmount && paymentDate) {
                        console.log('No postedPayments in response but API succeeded, creating from form data');
                        postedPayments = [{
                            applNo: applNo,
                            paymentAmount: paymentAmount,
                            paymentDate: paymentDate,
                            paymentTypeCode: 'F', // Full payment
                            paymentModeCode: paymentModeCode,
                            status: 'Processed',
                            transactionId: null
                        }];
                    }
                    
                    console.log('Extracted/created postedPayments:', postedPayments);
                    
                    // Store the payment in sessionStorage so it can be included in history immediately
                    if (postedPayments && postedPayments.length > 0) {
                        try {
                            var recentPayments = JSON.parse(sessionStorage.getItem('wptran_recent_payments') || '[]');
                            // Add new payments to the array
                            postedPayments.forEach(function(payment) {
                                // Ensure payment has required fields
                                if (!payment.applNo) payment.applNo = applNo;
                                if (!payment.paymentAmount) payment.paymentAmount = paymentAmount;
                                if (!payment.paymentDate) payment.paymentDate = paymentDate;
                                
                                // Check if this payment already exists
                                var exists = recentPayments.some(function(existing) {
                                    return (existing.transactionId && payment.transactionId && existing.transactionId === payment.transactionId) ||
                                           (existing.paymentDate === payment.paymentDate && 
                                            Math.abs((existing.paymentAmount || existing.amount || 0) - (payment.paymentAmount || payment.amount || 0)) < 0.01);
                                });
                                if (!exists) {
                                    recentPayments.push(payment);
                                    console.log('Adding payment to sessionStorage:', payment);
                                } else {
                                    console.log('Payment already exists in sessionStorage, skipping');
                                }
                            });
                            // Keep only the last 50 payments
                            if (recentPayments.length > 50) {
                                recentPayments = recentPayments.slice(-50);
                            }
                            sessionStorage.setItem('wptran_recent_payments', JSON.stringify(recentPayments));
                            console.log('Stored', postedPayments.length, 'payment(s) in sessionStorage. Total stored:', recentPayments.length);
                        } catch(e) {
                            console.error('Error storing payment in sessionStorage:', e);
                        }
                    } else {
                        console.warn('No payment data to store in sessionStorage');
                    }
                    
                    // Reload payment info
                    setTimeout(function() {
                        loadPaymentInfo();
                    }, 2000);
                    
                    // Refresh dashboard if it's on the page
                    if ($('.wptran-dashboard').length) {
                        setTimeout(function() {
                            loadDashboard();
                        }, 2000);
                    }
                    
                    // Refresh account summary if it's on the page
                    if ($('.wptran-customer-summary').length || $('.wptran-account-summary').length) {
                        setTimeout(function() {
                            loadCustomerSummary();
                        }, 2000);
                    }
                    
                    // Refresh account history immediately to show the new payment
                    if ($('.wptran-account-history').length || $('.wptran-account-combined').length) {
                        // Refresh immediately to show the payment from sessionStorage
                        setTimeout(function() {
                            loadAccountHistory();
                        }, 500);
                        // Also refresh after delays to get updated data from API
                        setTimeout(function() {
                            loadAccountHistory();
                        }, 2000);
                        setTimeout(function() {
                            loadAccountHistory();
                        }, 5000);
                    }
                } else {
                    // API call failed - show error message
                    var errorMsg = 'Payment failed';
                    if (apiData && apiData.statusDescription) {
                        errorMsg = apiData.statusDescription;
                    } else if (response.data && response.data.message) {
                        errorMsg = response.data.message;
                    } else if (response.data && response.data.data && response.data.data.statusDescription) {
                        errorMsg = response.data.data.statusDescription;
                    }
                    
                    if (response.data && response.data.errors && response.data.errors.length > 0) {
                        errorMsg += '<ul>';
                        response.data.errors.forEach(function(err) {
                            errorMsg += '<li>' + err + '</li>';
                        });
                        errorMsg += '</ul>';
                    } else if (apiData && apiData.errorMessages && Array.isArray(apiData.errorMessages) && apiData.errorMessages.length > 0) {
                        errorMsg += '<ul>';
                        apiData.errorMessages.forEach(function(err) {
                            errorMsg += '<li>' + err + '</li>';
                        });
                        errorMsg += '</ul>';
                    }
                    
                    $message.addClass('wptran-error').html(errorMsg);
                    console.error('Payment failed:', errorMsg, apiData);
                }
                if (isWizard) {
                    $submitBtn.prop('disabled', false).text('Authorize Payment');
                } else {
                    $submitBtn.prop('disabled', false).text('Submit Payment');
                }
            },
            error: function() {
                $message.addClass('wptran-error').html(wptran.strings.error);
                if (isWizard) {
                    $submitBtn.prop('disabled', false).text('Authorize Payment');
                } else {
                    $submitBtn.prop('disabled', false).text('Submit Payment');
                }
            }
        });
    }
    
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
        
        var applNo = $container.data('applNo');
        if (!applNo || applNo <= 0) {
            // Try to get from account summary on the page
            applNo = $('.wptran-customer-summary').data('applNo') || $('.wptran-account-summary').data('applNo') || 0;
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
                            $container.attr('data-applNo', applNo);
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
                                    $container.attr('data-applNo', applNo);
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
                                    $container.attr('data-applNo', applNo);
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
                applNo: applNo,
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
                    var data = summaryResponse.data;
                    
                    // Try multiple possible locations for application number
                    var applNo = 0;
                    if (accountHeader.applNo) {
                        applNo = accountHeader.applNo;
                    } else if (data.accountProfile && data.accountProfile.applicationNumber) {
                        applNo = data.accountProfile.applicationNumber;
                    } else if (data.accountProfile && data.accountProfile.applNo) {
                        applNo = data.accountProfile.applNo;
                    } else if (data.applicationNumber) {
                        applNo = data.applicationNumber;
                    } else if (data.applNo) {
                        applNo = data.applNo;
                    }
                    
                    // Store applNo in container for later use
                    $container.data('applNo', applNo);
                    
                    var availableCredit = accountHeader.availableCredit || 0;
                    var minDrawAmount = accountConfig.minimumDrawAmount || 0;
                    var incrementDrawAmount = accountConfig.incrementDrawAmount || 0;
                    var maxLoanAmount = accountConfig.maxloanAmount || 0;
                    
                    $loading.hide();
                    var html = formatPostTransaction(accountHeader, accountConfig, applNo);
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
    function formatPostTransaction(accountHeader, accountConfig, applNo) {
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
        
        // Display Application Number if available
        if (applNo && applNo > 0) {
            html += '<div class="wptran-summary-item wptran-readonly-field">';
            html += '<span class="wptran-summary-label">Application Number:</span>';
            html += '<span class="wptran-summary-value">' + applNo + '</span>';
            html += '</div>';
        }
        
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
        
        if (incrementDrawAmount > 0) {
            html += '<div class="wptran-summary-item wptran-readonly-field">';
            html += '<span class="wptran-summary-label">Draw Increment:</span>';
            html += '<span class="wptran-summary-value">$' + formatCurrency(incrementDrawAmount) + '</span>';
            html += '</div>';
        }
        
        html += '</div>'; // End summary-grid
        html += '</div>'; // End transaction-summary
        
        // Show form if eligible OR if there's available credit (allow draw requests even if not explicitly eligible)
        if (isEligible || (availableCredit > 0 && applNo > 0)) {
            // Set default date to today
            var today = new Date();
            var todayStr = today.toISOString().split('T')[0]; // Format: YYYY-MM-DD
            
            html += '<form id="wptran-post-transaction-form" class="wptran-post-transaction-form">';
            // Always include hidden applNo field if available
            if (applNo && applNo > 0) {
                html += '<input type="hidden" name="applNo" value="' + parseInt(applNo) + '">';
            } else {
                // Warn if applNo is missing
                html += '<div class="wptran-message wptran-error">Warning: Application number not found. Please contact support.</div>';
            }
            html += '<div class="wptran-form-group">';
            html += '<label>Transaction Amount</label>';
            html += '<input type="number" name="transaction_amount" step="0.01" min="' + minDrawAmount + '" max="' + (maxLoanAmount || availableCredit) + '" required>';
            html += '</div>';
            html += '<div class="wptran-form-group">';
            html += '<label>Transaction Date</label>';
            html += '<input type="date" name="transaction_date" value="' + todayStr + '" required>';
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
        
        // Get applNo from form (hidden field) or container data attribute
        var applNo = parseInt($form.find('[name="applNo"]').val()) || $('.wptran-post-transaction').data('applNo') || 0;
        
        var transactionData = {
            action: 'wptran_post_transaction',
            nonce: wptran.nonce,
            transaction_amount: parseFloat($form.find('[name="transaction_amount"]').val()),
            transaction_date: $form.find('[name="transaction_date"]').val(),
            transaction_code: $form.find('[name="transaction_code"]').val(),
            is_same_day: $form.find('[name="is_same_day"]').is(':checked')
        };
        
        // Include applNo if available
        if (applNo && applNo > 0) {
            transactionData.applNo = applNo;
        }
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: transactionData,
            success: function(response) {
                if (response.success) {
                    $message.addClass('wptran-success').html(response.data.message || 'Transaction submitted successfully!');
                    $form[0].reset();
                    
                    // Reload post transaction info
                    setTimeout(function() {
                        loadPostTransaction();
                    }, 2000);
                    
                    // Refresh dashboard if it's on the page
                    if ($('.wptran-dashboard').length) {
                        setTimeout(function() {
                            loadDashboard();
                        }, 2000);
                    }
                    
                    // Refresh account summary if it's on the page
                    if ($('.wptran-customer-summary').length || $('.wptran-account-summary').length) {
                        setTimeout(function() {
                            loadCustomerSummary();
                        }, 2000);
                    }
                    
                    // Refresh account history if it's on the page
                    if ($('.wptran-account-history').length || $('.wptran-account-combined').length) {
                        setTimeout(function() {
                            loadAccountHistory();
                        }, 2000);
                    }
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
                    html += '<button type="button" class="wptran-update-app-btn" data-applNo="' + applNo + '">Update</button> ';
                    html += '<button type="button" class="wptran-void-app-btn" data-applNo="' + applNo + '">Void</button>';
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
        var applNo = $(this).data('applNo');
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
        var applNo = $(this).data('applNo');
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
                    var msg = response.data && response.data.message ? response.data.message : 'Failed to get customer summary';
                    var code = response.data && response.data.code;
                    var isAuthError = code === 401 || code === 403 || (msg && /session|login|unauthorized|expired/i.test(msg));
                    if (isAuthError) {
                        msg = 'Your session may have expired. Please <a href="' + (wptran.dashboard_url || getPageUrl('dashboard') || '/portal/') + '">log in again</a>.';
                    }
                    $content.html('<p class="wptran-error">' + msg + '</p>').show();
                }
            },
            error: function(xhr) {
                $loading.hide();
                var msg = wptran.strings.error || 'Something went wrong.';
                if (xhr && xhr.status === 401) {
                    msg = 'Your session may have expired. Please <a href="' + (wptran.dashboard_url || getPageUrl('dashboard') || '/portal/') + '">log in again</a>.';
                }
                $content.html('<p class="wptran-error">' + msg + '</p>').show();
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
        // API returns address1/address2 and zip or zipCode - normalize for display
        var addressValue = accountProfile.address1 || accountProfile.address || '';
        if (accountProfile.address2) {
            addressValue = addressValue ? (addressValue + ' ' + accountProfile.address2) : accountProfile.address2;
        }
        var zipValue = accountProfile.zipCode || accountProfile.zip || '';
        
        html += '<div class="wptran-profile-section">';
        html += '<h4 class="wptran-profile-section-title">Address Information</h4>';
        
        html += '<div class="wptran-form-group">';
        html += '<label>Address</label>';
        html += '<input type="text" name="address" value="' + escapeHtml(String(addressValue)) + '">';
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
        html += '<input type="text" name="zipCode" value="' + escapeHtml(String(zipValue)) + '">';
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
        var electronicConsent = $form.find('[name="electronic_consent"]').is(':checked');
        var allowMarketingEmails = $form.find('[name="allow_marketing_emails"]').is(':checked');
        var allowMarketingCalls = $form.find('[name="allow_marketing_calls"]').is(':checked');
        var allowMarketingTexts = $form.find('[name="allow_marketing_texts"]').is(':checked');
        var requestedDrawAmount = $form.find('[name="requested_draw_amount"]').val() || null;
        var sameDayFunding = $form.find('[name="same_day_funding"]').is(':checked');
        var paperCheckConfirmed = $form.find('[name="paper_check_confirmed"]').is(':checked');
        
        // Validate electronic consent
        if (!electronicConsent) {
            $message.addClass('wptran-error').html('Electronic consent is required to proceed.');
            $submitBtn.prop('disabled', false).text('Submit Signatures and Preferences');
            return;
        }
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_save_signatures',
                nonce: wptran.nonce,
                signatures_data: signaturesData,
                payment_method_id: paymentMethodId,
                is_military_personnel: isMilitaryPersonnel,
                allow_marketing_emails: allowMarketingEmails,
                allow_marketing_calls: allowMarketingCalls,
                allow_marketing_texts: allowMarketingTexts,
                requested_draw_amount: requestedDrawAmount,
                same_day_funding: sameDayFunding,
                paper_check_confirmed: paperCheckConfirmed
            },
            success: function(response) {
                if (response.success) {
                    $message.addClass('wptran-success').html(response.data.message || 'Signatures and preferences saved successfully!');
                    setTimeout(function() {
                        // Redirect to return URL if provided, otherwise continue to account creation
                        if (window.wptranReturnUrl) {
                            window.location.href = window.wptranReturnUrl;
                        } else {
                            var createPasswordUrl = (wptran.page_urls && wptran.page_urls.create_password)
                                ? wptran.page_urls.create_password
                                : '/portal/create-password/';
                            window.location.href = createPasswordUrl;
                        }
                    }, 2000);
                } else {
                    $message.addClass('wptran-error').html(response.data.message || 'Failed to save signatures');
                    $submitBtn.prop('disabled', false).text('Submit Signatures and Preferences');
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
        var urlApplNo = urlParams.get('applNo');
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
                applNo: applNo,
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
        // First, get account summary to check eligibility for various sections
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_get_customer_summary',
                nonce: wptran.nonce
            },
            success: function(summaryResponse) {
                var accountData = summaryResponse.success && summaryResponse.data ? summaryResponse.data : {};
                var accountHeader = accountData.accountHeader || {};
                var accountProfile = accountData.accountProfile || {};
                var bankAccountInfo = accountData.bankAccountInfo || {};
                var preferences = accountData.preferences || {};
                
                var html = '<form id="wptran-save-signatures-form" class="wptran-signatures-form">';
                html += '<h2>E-Signature and Account Setup</h2>';
                
                // Electronic Consent Section
                html += '<div class="wptran-esignature-section wptran-electronic-consent-section">';
                html += '<h3>Electronic Consent</h3>';
                html += '<div class="wptran-form-group">';
                html += '<label><input type="checkbox" name="electronic_consent" required> I consent to receive electronic communications and documents electronically. *</label>';
                html += '</div>';
                html += '</div>';
                
                // Marketing Preferences Section
                html += '<div class="wptran-esignature-section wptran-marketing-preferences-section">';
                html += '<h3>Marketing Preferences</h3>';
                html += '<div class="wptran-form-group">';
                html += '<label><input type="checkbox" name="allow_marketing_emails" ' + (preferences.allowMarketingEmails ? 'checked' : '') + '> I would like to receive marketing emails</label>';
                html += '</div>';
                html += '<div class="wptran-form-group">';
                html += '<label><input type="checkbox" name="allow_marketing_calls" ' + (preferences.allowMarketingCalls ? 'checked' : '') + '> I would like to receive marketing calls</label>';
                html += '</div>';
                html += '<div class="wptran-form-group">';
                html += '<label><input type="checkbox" name="allow_marketing_texts" ' + (preferences.allowMarketingTexts ? 'checked' : '') + '> I would like to receive marketing text messages</label>';
                html += '</div>';
                html += '</div>';
                
                // Auto Origination Section (when eligible)
                var isEligibleForDraw = accountData.accountConfig && accountData.accountConfig.isEligibleForDraw;
                var preApprovedAmount = accountHeader.preApprovedAmount || 0;
                var vipLevelCode = accountHeader.vipLevelCode || 0;
                var isVIP = vipLevelCode > 0;
                
                if (isEligibleForDraw && preApprovedAmount > 0) {
                    html += '<div class="wptran-esignature-section wptran-auto-origination-section">';
                    html += '<h3>Auto Origination</h3>';
                    html += '<p>You are eligible for a loan of up to $' + parseFloat(preApprovedAmount).toFixed(2) + '</p>';
                    
                    if (isVIP) {
                        html += '<div class="wptran-vip-notice">';
                        html += '<p><strong>VIP Status:</strong> ' + (accountHeader.vipLevelDescription || 'VIP Member') + '</p>';
                        html += '</div>';
                    }
                    
                    html += '<div class="wptran-form-group">';
                    html += '<label for="requested_draw_amount">Requested Loan Amount *</label>';
                    html += '<input type="number" id="requested_draw_amount" name="requested_draw_amount" min="0" max="' + preApprovedAmount + '" step="100" value="' + preApprovedAmount + '" required>';
                    html += '<small>Maximum: $' + parseFloat(preApprovedAmount).toFixed(2) + '</small>';
                    html += '</div>';
                    html += '</div>';
                }
                
                // Disbursement Methods Section
                html += '<div class="wptran-esignature-section wptran-disbursement-methods-section">';
                html += '<h3>Disbursement Methods</h3>';
                if (bankAccountInfo && bankAccountInfo.accountNumber) {
                    html += '<div class="wptran-form-group">';
                    html += '<label>Current Bank Account</label>';
                    html += '<p>' + (bankAccountInfo.accountTypeDescription || 'Checking') + ' - ****' + (bankAccountInfo.accountNumber ? bankAccountInfo.accountNumber.slice(-4) : '') + '</p>';
                    html += '</div>';
                }
                html += '<div class="wptran-form-group">';
                html += '<label><input type="checkbox" name="same_day_funding"> Enable Same Day Funding (if available)</label>';
                html += '</div>';
                html += '</div>';
                
                // Payment Methods Section
                html += '<div class="wptran-esignature-section wptran-payment-methods-section">';
                html += '<h3>Payment Methods</h3>';
                if (bankAccountInfo && bankAccountInfo.accountNumber) {
                    html += '<div class="wptran-form-group">';
                    html += '<label>Primary Payment Method</label>';
                    html += '<p>ACH - ' + (bankAccountInfo.accountTypeDescription || 'Checking') + ' (****' + (bankAccountInfo.accountNumber ? bankAccountInfo.accountNumber.slice(-4) : '') + ')</p>';
                    html += '</div>';
                }
                html += '<div class="wptran-form-group">';
                html += '<label><input type="checkbox" name="paper_check_confirmed"> I would like to receive paper checks as a repayment option</label>';
                html += '</div>';
                html += '</div>';
                
                // Military Service Section
                html += '<div class="wptran-esignature-section wptran-military-service-section">';
                html += '<h3>Military Service</h3>';
                html += '<div class="wptran-form-group">';
                html += '<label><input type="checkbox" name="is_military_personnel"> I am a military personnel</label>';
                html += '</div>';
                html += '</div>';
                
                // Documents Requiring Signature Section
                html += '<div class="wptran-esignature-section wptran-documents-section">';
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
        html += '</div>'; // Close documents section
        
        // Electronic Signature Box
        html += '<div class="wptran-esignature-section wptran-signature-box-section">';
        html += '<h3>Electronic Signature</h3>';
        html += '<p>By submitting this form, you are providing your electronic signature for all documents above.</p>';
        html += '</div>';
        
        // Store payment method ID if provided
        if (paymentMethodId) {
            html += '<input type="hidden" name="payment_method_id" value="' + paymentMethodId + '">';
        }
        
                html += '<div class="wptran-form-group">';
                html += '<button type="submit" class="wptran-submit-btn">Submit Signatures and Preferences</button>';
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
            },
            error: function() {
                $content.html('<div class="wptran-error-message"><p>Error loading account information. Please try again later.</p></div>');
            }
        });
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
            dob: $form.find('[name="dob"]').val(),
            cust_ssn: $form.find('[name="cust_ssn"]').val(),
            password: $form.find('[name="password"]').val(),
            confirm_password: $form.find('[name="confirm_password"]').val(),
            first_name: $form.find('[name="first_name"]').val(),
            last_name: $form.find('[name="last_name"]').val()
        };

        // Client-side validation to match API expectations
        var passwordValue = formData.password || '';
        var passwordPolicy = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9])[^\s]{8,20}$/;
        if (!formData.dob) {
            $message.addClass('wptran-error').html('Date of birth is required.');
            $submitBtn.prop('disabled', false).text('Create Account');
            return;
        }
        if (!/^\d{4}$/.test(formData.cust_ssn || '')) {
            $message.addClass('wptran-error').html('Last 4 of SSN must be exactly 4 digits.');
            $submitBtn.prop('disabled', false).text('Create Account');
            return;
        }
        if (!passwordPolicy.test(passwordValue)) {
            $message.addClass('wptran-error').html('Password must be 8-20 characters with uppercase, lowercase, number, special character, and no spaces.');
            $submitBtn.prop('disabled', false).text('Create Account');
            return;
        }
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    $message.addClass('wptran-success').html('Account created successfully! Redirecting to login...');
                    setTimeout(function() {
                        // Dashboard route acts as login page when user is unauthenticated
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
     * Load Document Loader Page (loan amount adjustment)
     */
    function loadDocumentLoader() {
        var $container = $('.wptran-document-loader');
        if (!$container.length) {
            return;
        }
        
        var $content = $container.find('.wptran-document-loader-content');
        var $loading = $content.find('.wptran-loading');
        var $sliderSection = $content.find('.wptran-loan-slider-section');
        
        // Get applNo and document_id: URL, section data (PHP/session), then global (session from wp_localize_script)
        var urlParams = new URLSearchParams(window.location.search);
        var applNo = urlParams.get('applNo') || urlParams.get('appl_no') || $sliderSection.data('appl-no') || $sliderSection.data('applNo') || '';
        var documentId = urlParams.get('document_id') || $sliderSection.data('document-id') || $sliderSection.data('documentId') || '';
        if (!applNo && typeof wptran !== 'undefined' && wptran.document_loader_appl_no) { applNo = wptran.document_loader_appl_no; }
        if (!documentId && typeof wptran !== 'undefined' && wptran.document_loader_document_id) { documentId = wptran.document_loader_document_id; }
        
        // Get account summary to determine loan limits and customer name
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_get_customer_summary',
                nonce: wptran.nonce
            },
            success: function(response) {
                $loading.hide();
                
                if (response.success && response.data) {
                    var accountConfig = response.data.accountConfig || {};
                    var accountHeader = response.data.accountHeader || {};
                    var accountProfile = response.data.accountProfile || {};
                    
                    // Pre-approved amount is the maximum the user can request
                    var preApproved = accountHeader.preApprovedAmount || accountConfig.maxloanAmount || 0;
                    var configMin = parseFloat(accountConfig.minLoanAmount) || 0;
                    var configMax = parseFloat(accountConfig.maxloanAmount) || 0;
                    var increment = parseFloat(accountConfig.incrementLoanAmount) || 100;
                    var isEligible = accountConfig.isEligibleForDraw || (preApproved > 0);
                    
                    // Slider: minimum on LEFT, maximum on RIGHT (min < max required for range input)
                    var effectiveMin = 100;
                    if (configMin > 0 && configMin < preApproved) {
                        effectiveMin = configMin;
                    }
                    var effectiveMax = preApproved;
                    if (effectiveMin >= effectiveMax) {
                        effectiveMin = Math.max(100, effectiveMax - 500);
                    }
                    
                    // Get customer name
                    var customerName = '';
                    if (accountProfile.firstName) {
                        customerName = accountProfile.firstName.toUpperCase();
                    }
                    
                    if (isEligible && effectiveMax > 0) {
                        // Update pre-approval message
                        var preApprovalMsg = '';
                        if (customerName) {
                            preApprovalMsg = customerName + ', you\'re pre-approved for up to $' + formatCurrency(effectiveMax) + '.';
                        } else {
                            preApprovalMsg = 'You\'re pre-approved for up to $' + formatCurrency(effectiveMax) + '.';
                        }
                        $sliderSection.find('.wptran-pre-approval-message').text(preApprovalMsg);
                        
                        // Labels: min on left, max on right
                        $sliderSection.find('.wptran-slider-min').text('$' + formatCurrency(effectiveMin));
                        $sliderSection.find('.wptran-slider-max').text('$' + formatCurrency(effectiveMax));
                        
                        // Configure range input (min must be less than max for slider to work)
                        var $slider = $sliderSection.find('.wptran-loan-slider');
                        $slider.attr('min', effectiveMin).attr('max', effectiveMax).attr('step', increment);
                        var initialValue = Math.min(effectiveMax, Math.max(effectiveMin, preApproved));
                        $slider.val(initialValue);
                        
                        // Update amount display to match slider position
                        var $amountDisplay = $sliderSection.find('.wptran-amount');
                        $amountDisplay.text('$' + formatCurrency(initialValue));
                        
                        // Make slider interactive: update "Requested Loan Amount" on input and change
                        $slider.off('input change').on('input change', function() {
                            var amount = parseFloat($(this).val(), 10);
                            if (!isNaN(amount)) {
                                $amountDisplay.text('$' + formatCurrency(amount));
                            }
                        });
                        
                        // Store document ID and applNo for proceed button (only set when truthy to avoid overwriting PHP/session values)
                        if (documentId) { $sliderSection.data('document-id', documentId); }
                        if (applNo) { $sliderSection.data('appl-no', applNo); }
                        
                        // Show slider section
                        $sliderSection.show();
                    } else {
                        // Not eligible, proceed directly to e-signature
                        if (documentId && applNo) {
                            var esigUrl = (wptran.page_urls && wptran.page_urls.esignature) 
                                ? wptran.page_urls.esignature 
                                : '/portal/e-signature/';
                            esigUrl += '?applNo=' + applNo + '&document_id=' + documentId;
                            window.location.href = esigUrl;
                        } else {
                            $content.html('<p class="wptran-error">Unable to load loan information. Please contact support.</p>');
                        }
                    }
                } else {
                    // No summary data: if we have applNo/documentId, show slider with defaults or redirect to e-signature
                    if (documentId && applNo) {
                        showDocumentLoaderFallback($content, $sliderSection, $loading, documentId, applNo);
                    } else {
                        $content.html('<p class="wptran-error">Unable to load loan information. Please contact support.</p>');
                    }
                }
            },
            error: function() {
                $loading.hide();
                if (documentId && applNo) {
                    showDocumentLoaderFallback($content, $sliderSection, $loading, documentId, applNo);
                } else {
                    $content.html('<p class="wptran-error">An error occurred. Please try again or contact support.</p>');
                }
            }
        });
    }
    
    /**
     * Show document loader with default slider when summary API fails but we have applNo/documentId
     */
    function showDocumentLoaderFallback($content, $sliderSection, $loading, documentId, applNo) {
        $loading.hide();
        var effectiveMin = 100;
        var effectiveMax = 5000;
        var initialValue = 2500;
        $sliderSection.find('.wptran-pre-approval-message').text('Choose your requested loan amount below, then proceed to sign your documents.');
        $sliderSection.find('.wptran-slider-min').text('$' + formatCurrency(effectiveMin));
        $sliderSection.find('.wptran-slider-max').text('$' + formatCurrency(effectiveMax));
        var $slider = $sliderSection.find('.wptran-loan-slider');
        $slider.attr('min', effectiveMin).attr('max', effectiveMax).attr('step', 100).val(initialValue);
        $sliderSection.find('.wptran-amount').text('$' + formatCurrency(initialValue));
        $slider.off('input change').on('input change', function() {
            var amount = parseFloat($(this).val(), 10);
            if (!isNaN(amount)) {
                $sliderSection.find('.wptran-amount').text('$' + formatCurrency(amount));
            }
        });
        $sliderSection.data('document-id', documentId);
        $sliderSection.data('appl-no', applNo);
        $sliderSection.show();
    }
    
    /**
     * Loan Slider functionality (for document loader/initial page)
     */
    function initLoanSlider() {
        var $slider = $('.wptran-loan-slider');
        if (!$slider.length) {
            return;
        }
        
        // Skip if we're on document loader page (handled by loadDocumentLoader)
        if ($('.wptran-document-loader').length) {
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
     * Handle "Proceed With This Amount" button on document loader page
     */
    $(document).on('click', '.wptran-proceed-btn', function() {
        var $btn = $(this);
        var $sliderSection = $btn.closest('.wptran-loan-slider-section');
        var $slider = $sliderSection.find('.wptran-loan-slider');
        // Get documentId and applNo: section .data(), then URL params, then global (session from PHP)
        var documentId = $sliderSection.data('document-id') || $sliderSection.data('documentId') || '';
        var applNo = $sliderSection.data('appl-no') || $sliderSection.data('applNo') || '';
        if (!documentId || !applNo) {
            var urlParams = new URLSearchParams(window.location.search);
            documentId = documentId || urlParams.get('document_id') || '';
            applNo = applNo || urlParams.get('applNo') || urlParams.get('appl_no') || '';
        }
        if (!documentId || !applNo) {
            documentId = documentId || (typeof wptran !== 'undefined' && wptran.document_loader_document_id) || '';
            applNo = applNo || (typeof wptran !== 'undefined' && wptran.document_loader_appl_no) || '';
        }
        
        // Get current slider value
        var requestedAmount = parseFloat($slider.val());
        
        if (!requestedAmount || requestedAmount <= 0) {
            alert('Please select a valid loan amount.');
            return;
        }
        
        // Disable button
        $btn.prop('disabled', true).text('Processing...');
        
        // Update application with requested amount
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_update_application',
                nonce: wptran.nonce,
                requested_draw_amount: requestedAmount
            },
            success: function(response) {
                if (response.success) {
                    // Redirect to e-signature page
                    if (documentId && applNo) {
                        // Use route URL from localized data or construct it
                        var esigUrl = (wptran.page_urls && wptran.page_urls.esignature) 
                            ? wptran.page_urls.esignature 
                            : '/portal/e-signature/';
                        esigUrl += '?applNo=' + applNo + '&document_id=' + documentId;
                        window.location.href = esigUrl;
                    } else {
                        alert('Missing required information. Please contact support.');
                        $btn.prop('disabled', false).text('Proceed With This Amount');
                    }
                } else {
                    // Even if update fails, proceed to e-signature (amount might already be set)
                    if (documentId && applNo) {
                        var esigUrl = (wptran.page_urls && wptran.page_urls.esignature) 
                            ? wptran.page_urls.esignature 
                            : '/portal/e-signature/';
                        esigUrl += '?applNo=' + applNo + '&document_id=' + documentId;
                        window.location.href = esigUrl;
                    } else {
                        alert('An error occurred. Please try again or contact support.');
                        $btn.prop('disabled', false).text('Proceed With This Amount');
                    }
                }
            },
            error: function() {
                // Even on error, proceed to e-signature (amount might already be set)
                if (documentId && applNo) {
                    var esigUrl = (wptran.page_urls && wptran.page_urls.esignature) 
                        ? wptran.page_urls.esignature 
                        : '/portal/e-signature/';
                    esigUrl += '?applNo=' + applNo + '&document_id=' + documentId;
                    window.location.href = esigUrl;
                } else {
                    alert('An error occurred. Please try again or contact support.');
                    $btn.prop('disabled', false).text('Proceed With This Amount');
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
        // Document Loader Page
        if ($('.wptran-document-loader').length) {
            loadDocumentLoader();
        }
        
        // Loan slider (for other pages)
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
        
        // Loan Details Page
        if ($('.wptran-loan-details').length) {
            loadLoanDetails();
        }
    });
    
    /**
     * Load Loan Details Page
     */
    function loadLoanDetails() {
        var $container = $('.wptran-loan-details');
        if (!$container.length) {
            return;
        }
        
        // Load account summary to get loan status
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_get_customer_summary',
                nonce: wptran.nonce
            },
            success: function(response) {
                if (response.success && response.data) {
                    var accountHeader = response.data.accountHeader || {};
                    var loanStatusCode = accountHeader.loanStatusCode || '';
                    var isDelinquent = accountHeader.isDelinquent || false;
                    var isChargeoff = accountHeader.isChargeoff || false;
                    
                    // Load documents
                    loadLoanDocuments();
                    
                    // Load payment portal based on status
                    if (loanStatusCode === 'N' && !isDelinquent && !isChargeoff) {
                        loadGoodStandingPaymentPortal(accountHeader);
                    } else if ((loanStatusCode === 'N+R' || loanStatusCode === 'C') || isDelinquent || isChargeoff) {
                        loadPastDuePaymentPortal(accountHeader);
                    }
                }
            }
        });
    }
    
    /**
     * Load Loan Documents
     */
    function loadLoanDocuments() {
        var $docSection = $('.wptran-loan-document-section .wptran-documents');
        if (!$docSection.length) {
            return;
        }
        
        var applNo = $docSection.data('applNo') || '';
        var pdfOnly = $docSection.data('pdf-only') === 'true' || $docSection.data('pdf-only') === true;
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_get_documents',
                nonce: wptran.nonce,
                applNo: applNo,
                pdf_only: pdfOnly
            },
            success: function(response) {
                var $loading = $docSection.find('.wptran-loading');
                var $content = $docSection.find('.wptran-documents-content');
                
                $loading.hide();
                
                if (response.success && response.data && response.data.documentsData) {
                    var html = formatDocuments(response.data);
                    $content.html(html).show();
                } else {
                    $content.html('<p>No loan documents available.</p>').show();
                }
            },
            error: function() {
                var $loading = $docSection.find('.wptran-loading');
                var $content = $docSection.find('.wptran-documents-content');
                $loading.hide();
                $content.html('<p class="wptran-error">Error loading loan documents.</p>').show();
            }
        });
    }
    
    /**
     * Load Good Standing Payment Portal
     */
    function loadGoodStandingPaymentPortal(accountHeader) {
        var $portalSection = $('.wptran-loan-payment-portal-section');
        if (!$portalSection.length) {
            return;
        }
        
        var $loading = $portalSection.find('.wptran-loading');
        var $content = $portalSection.find('.wptran-payment-portal-content');
        
        var paymentDate = new Date().toISOString().split('T')[0];
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_get_payment',
                nonce: wptran.nonce,
                payment_date: paymentDate,
                payment_mode_code: 'A'
            },
            success: function(response) {
                $loading.hide();
                if (response.success && response.data) {
                    var html = formatGoodStandingPaymentPortal(response.data, accountHeader);
                    $content.html(html).show();
                } else {
                    $content.html('<p>Unable to load payment information.</p>').show();
                }
            },
            error: function() {
                $loading.hide();
                $content.html('<p class="wptran-error">Error loading payment information.</p>').show();
            }
        });
    }
    
    /**
     * Load Past Due Payment Portal
     */
    function loadPastDuePaymentPortal(accountHeader) {
        var $portalSection = $('.wptran-loan-payment-portal-section');
        if (!$portalSection.length) {
            return;
        }
        
        var $loading = $portalSection.find('.wptran-loading');
        var $content = $portalSection.find('.wptran-payment-portal-content');
        
        var paymentDate = new Date().toISOString().split('T')[0];
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: {
                action: 'wptran_get_payment',
                nonce: wptran.nonce,
                payment_date: paymentDate,
                payment_mode_code: 'A'
            },
            success: function(response) {
                $loading.hide();
                if (response.success && response.data) {
                    var html = formatPastDuePaymentPortal(response.data, accountHeader);
                    $content.html(html).show();
                } else {
                    $content.html('<p>Unable to load payment information.</p>').show();
                }
            },
            error: function() {
                $loading.hide();
                $content.html('<p class="wptran-error">Error loading payment information.</p>').show();
            }
        });
    }
    
    /**
     * Format Good Standing Payment Portal
     */
    function formatGoodStandingPaymentPortal(data, accountHeader) {
        var html = '<div class="wptran-good-standing-payment-portal">';
        html += '<h3>Make a Payment</h3>';
        html += '<p>Your account is in good standing. You can make a payment below.</p>';
        html += '<form id="wptran-loan-payment-form" class="wptran-form">';
        html += '<div class="wptran-form-group">';
        html += '<label for="payment_type">Payment Type *</label>';
        html += '<select id="payment_type" name="payment_type_code" required>';
        html += '<option value="F">Full Payment</option>';
        html += '<option value="P">Partial Payment</option>';
        html += '<option value="M">Minimum Payment</option>';
        html += '</select>';
        html += '</div>';
        html += '<div class="wptran-form-group">';
        html += '<label for="payment_method">Payment Method *</label>';
        html += '<select id="payment_method" name="payment_mode_code" required>';
        if (data.bankAccounts && data.bankAccounts.length > 0) {
            data.bankAccounts.forEach(function(bank) {
                html += '<option value="A" data-account-id="' + bank.accountID + '">ACH - ' + (bank.accountTypeDescription || 'Checking') + ' (****' + (bank.accountNumber ? bank.accountNumber.slice(-4) : '') + ')</option>';
            });
        }
        html += '</select>';
        html += '</div>';
        html += '<div class="wptran-form-group">';
        html += '<label for="payment_date">Payment Date *</label>';
        html += '<input type="date" id="payment_date" name="payment_date" required>';
        html += '</div>';
        html += '<div class="wptran-form-group">';
        html += '<button type="button" class="wptran-review-btn">Review and Authorize</button>';
        html += '</div>';
        html += '</form>';
        html += '<div id="wptran-review-authorize-screen" style="display: none;">';
        html += '<h4>Review and Authorize</h4>';
        html += '<div id="wptran-review-details"></div>';
        html += '<div class="wptran-form-group">';
        html += '<button type="button" class="wptran-authorize-btn">Authorize Payment</button>';
        html += '<button type="button" class="wptran-cancel-review-btn">Cancel</button>';
        html += '</div>';
        html += '</div>';
        html += '<div id="wptran-payment-confirmation-screen" style="display: none;">';
        html += '<h4>Payment Confirmation</h4>';
        html += '<div id="wptran-confirmation-details"></div>';
        html += '</div>';
        html += '</div>';
        return html;
    }
    
    /**
     * Format Past Due Payment Portal
     */
    function formatPastDuePaymentPortal(data, accountHeader) {
        var pastDueAmount = accountHeader.pastDueAmount || 0;
        var html = '<div class="wptran-past-due-payment-portal">';
        html += '<h3>Past Due Payment</h3>';
        html += '<p>Your account has a past due amount of <strong>$' + parseFloat(pastDueAmount).toFixed(2) + '</strong>.</p>';
        html += '<form id="wptran-loan-payment-form" class="wptran-form">';
        html += '<div class="wptran-form-group">';
        html += '<label for="payment_method">Payment Method *</label>';
        html += '<select id="payment_method" name="payment_mode_code" required>';
        if (data.bankAccounts && data.bankAccounts.length > 0) {
            data.bankAccounts.forEach(function(bank) {
                html += '<option value="A" data-account-id="' + bank.accountID + '">ACH - ' + (bank.accountTypeDescription || 'Checking') + ' (****' + (bank.accountNumber ? bank.accountNumber.slice(-4) : '') + ')</option>';
            });
        }
        html += '</select>';
        html += '</div>';
        html += '<div class="wptran-form-group">';
        html += '<label for="payment_amount">Payment Amount *</label>';
        html += '<input type="number" id="payment_amount" name="payment_amount" step="0.01" min="0.01" value="' + parseFloat(pastDueAmount).toFixed(2) + '" required>';
        html += '<small>Minimum payment: $' + parseFloat(pastDueAmount).toFixed(2) + '</small>';
        html += '</div>';
        html += '<div class="wptran-form-group">';
        html += '<button type="button" class="wptran-review-btn">Review and Authorize</button>';
        html += '</div>';
        html += '</form>';
        html += '<div id="wptran-review-authorize-screen" style="display: none;">';
        html += '<h4>Review and Authorize</h4>';
        html += '<div id="wptran-review-details"></div>';
        html += '<div class="wptran-form-group">';
        html += '<button type="button" class="wptran-authorize-btn">Authorize Payment</button>';
        html += '<button type="button" class="wptran-cancel-review-btn">Cancel</button>';
        html += '</div>';
        html += '</div>';
        html += '<div id="wptran-payment-confirmation-screen" style="display: none;">';
        html += '<h4>Payment Confirmation</h4>';
        html += '<div id="wptran-confirmation-details"></div>';
        html += '</div>';
        html += '</div>';
        return html;
    }
    
    // Loan Details Page - Review and Authorize handlers
    $(document).on('click', '.wptran-review-btn', function() {
        var $form = $('#wptran-loan-payment-form');
        var $reviewScreen = $('#wptran-review-authorize-screen');
        var $reviewDetails = $('#wptran-review-details');
        
        var formData = {};
        $form.find('input, select').each(function() {
            var $field = $(this);
            var name = $field.attr('name');
            var value = $field.val();
            if (name && value) {
                formData[name] = value;
            }
        });
        
        var reviewHtml = '<div class="wptran-review-summary">';
        reviewHtml += '<h5>Payment Summary</h5>';
        reviewHtml += '<ul>';
        for (var key in formData) {
            if (formData.hasOwnProperty(key)) {
                var label = key.replace(/_/g, ' ').replace(/\b\w/g, function(l) { return l.toUpperCase(); });
                reviewHtml += '<li><strong>' + label + ':</strong> ' + escapeHtml(formData[key]) + '</li>';
            }
        }
        reviewHtml += '</ul>';
        reviewHtml += '</div>';
        
        $reviewDetails.html(reviewHtml);
        $form.hide();
        $reviewScreen.show();
    });
    
    $(document).on('click', '.wptran-cancel-review-btn', function() {
        $('#wptran-review-authorize-screen').hide();
        $('#wptran-loan-payment-form').show();
    });
    
    $(document).on('click', '.wptran-authorize-btn', function() {
        var $form = $('#wptran-loan-payment-form');
        var $reviewScreen = $('#wptran-review-authorize-screen');
        var $confirmationScreen = $('#wptran-payment-confirmation-screen');
        
        var paymentData = {
            action: 'wptran_post_payment',
            nonce: wptran.nonce
        };
        
        $form.find('input, select').each(function() {
            var $field = $(this);
            var name = $field.attr('name');
            var value = $field.val();
            if (name && value) {
                paymentData[name] = value;
            }
        });
        
        $.ajax({
            url: wptran.ajax_url,
            type: 'POST',
            data: paymentData,
            success: function(response) {
                if (response.success) {
                    $reviewScreen.hide();
                    var confirmationHtml = '<div class="wptran-confirmation-success">';
                    confirmationHtml += '<p>Your payment has been submitted successfully!</p>';
                    if (response.data && response.data.postedPayments) {
                        confirmationHtml += '<p>Transaction ID: ' + (response.data.postedPayments[0].transactionId || 'N/A') + '</p>';
                    }
                    confirmationHtml += '</div>';
                    $('#wptran-confirmation-details').html(confirmationHtml);
                    $confirmationScreen.show();
                } else {
                    alert(response.data.message || 'Payment submission failed.');
                }
            },
            error: function() {
                alert('An error occurred while submitting the payment.');
            }
        });
    });
    
})(jQuery);

