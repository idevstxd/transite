/**
 * Processing Page JavaScript
 * Polls for application status and redirects when ready
 */

(function($) {
    'use strict';
    
    $(document).ready(function() {
        var entryId = wptranProcessing.entry_id;
        
        if (!entryId) {
            // Use route URL if available, otherwise fallback
            var errorUrl = (typeof wptran !== 'undefined' && wptran.routes && wptran.routes.application_error) 
                ? wptran.routes.application_error 
                : '/portal/application-error/';
            window.location.href = errorUrl;
            return;
        }
        
        var isProcessing = false;
        var pollInterval = null;
        var pollCount = 0;
        var maxPolls = 60; // 5 minutes max (60 * 5 seconds)
        
        function processApplication() {
            if (isProcessing) {
                return;
            }
            
            isProcessing = true;
            pollCount++;
            
            // Show processing message
            updateStatus('Processing your application...');
            
            $.ajax({
                url: wptranProcessing.ajax_url,
                type: 'POST',
                data: {
                    action: 'wptran_process_application',
                    nonce: wptranProcessing.nonce,
                    entry_id: entryId
                },
                timeout: 300000, // 5 minutes
                success: function(response) {
                    isProcessing = false;
                    
                    if (response.success) {
                        if (response.data && response.data.redirect) {
                            // Got redirect URL, stop polling and redirect
                            updateStatus('Application processed! Redirecting...');
                            clearInterval(pollInterval);
                            setTimeout(function() {
                                window.location.href = response.data.redirect;
                            }, 1000);
                        } else {
                            // Still processing, continue polling
                            if (pollCount < maxPolls) {
                                isProcessing = false;
                            } else {
                                // Max polls reached
                                updateStatus('Processing is taking longer than expected. Please contact support.');
                                clearInterval(pollInterval);
                            }
                        }
                    } else {
                        // Error response
                        var errorMsg = response.data && response.data.message 
                            ? response.data.message 
                            : 'An error occurred processing your application';
                        
                        updateStatus(errorMsg, 'error');
                        
                        // If redirect provided, go there after delay
                        if (response.data && response.data.redirect) {
                            setTimeout(function() {
                                window.location.href = response.data.redirect;
                            }, 3000);
                        } else {
                            // No redirect, show error
                            var errorUrl = (typeof wptran !== 'undefined' && wptran.routes && wptran.routes.application_error) 
                                ? wptran.routes.application_error 
                                : '/portal/application-error/';
                            setTimeout(function() {
                                window.location.href = errorUrl;
                            }, 5000);
                        }
                        
                        clearInterval(pollInterval);
                    }
                },
                error: function(xhr, status, error) {
                    isProcessing = false;
                    
                    if (status === 'timeout') {
                        updateStatus('Request timed out. Please contact support.', 'error');
                    } else {
                        updateStatus('An error occurred. Please try again or contact support.', 'error');
                    }
                    
                    // Retry once after delay
                    if (pollCount < 3) {
                        setTimeout(function() {
                            isProcessing = false;
                        }, 5000);
                    } else {
                        clearInterval(pollInterval);
                        var errorUrl = (typeof wptran !== 'undefined' && wptran.routes && wptran.routes.application_error) 
                            ? wptran.routes.application_error 
                            : '/portal/application-error/';
                        setTimeout(function() {
                            window.location.href = errorUrl;
                        }, 5000);
                    }
                }
            });
        }
        
        function updateStatus(message, type) {
            type = type || 'info';
            var $container = $('.wptran-processing-container');
            var $message = $container.find('.wptran-processing-message');
            var $spinner = $container.find('.wptran-spinner');
            
            if ($container.length === 0) {
                // Fallback: create status element if container doesn't exist
                $('body').append('<div id="wptran-processing-status" class="wptran-processing-container"><div class="wptran-spinner"></div><p class="wptran-processing-message">' + message + '</p></div>');
                $container = $('#wptran-processing-status');
                $message = $container.find('.wptran-processing-message');
                $spinner = $container.find('.wptran-spinner');
            }
            
            // Update message
            if ($message.length > 0) {
                $message.text(message);
                
                if (type === 'error') {
                    $message.addClass('error');
                    if ($spinner.length > 0) {
                        $spinner.hide();
                    }
                } else {
                    $message.removeClass('error');
                    if ($spinner.length > 0) {
                        $spinner.show();
                    }
                }
            }
        }
        
        // Start processing immediately
        processApplication();
        
        // Poll every 5 seconds as backup (in case first request fails)
        pollInterval = setInterval(function() {
            if (!isProcessing && pollCount < maxPolls) {
                processApplication();
            }
        }, 5000);
    });
    
})(jQuery);

