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
            var errorUrl = (typeof wptranProcessing !== 'undefined' && wptranProcessing.routes && wptranProcessing.routes.application_error) 
                ? wptranProcessing.routes.application_error 
                : ((typeof wptran !== 'undefined' && wptran.routes && wptran.routes.application_error) 
                    ? wptran.routes.application_error 
                    : '/portal/application-error/');
            window.location.href = errorUrl;
            return;
        }
        
        var isProcessing = false;
        var attemptCount = 0;
        var maxAttempts = 3;
        
        function processApplication() {
            if (isProcessing) {
                return;
            }
            
            isProcessing = true;
            attemptCount++;
            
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
                            setTimeout(function() {
                                window.location.href = response.data.redirect;
                            }, 1000);
                        } else {
                            // No redirect yet, retry shortly
                            scheduleRetry('Still processing your application...');
                        }
                    } else {
                        // Error response
                        var errorMsg = response.data && response.data.message 
                            ? response.data.message 
                            : 'An error occurred processing your application';
                        var errorCode = response.data && response.data.code ? parseInt(response.data.code, 10) : null;

                        // Validation/client errors should not be retried
                        if (errorCode && errorCode >= 400 && errorCode < 500) {
                            updateStatus(errorMsg, 'error');
                            if (response.data && response.data.redirect) {
                                setTimeout(function() {
                                    window.location.href = response.data.redirect;
                                }, 2000);
                            }
                            return;
                        }
                        
                        // Retry a few times before failing hard (keep one stable message to avoid UI flicker)
                        if (attemptCount < maxAttempts) {
                            updateStatus('Processing your application...', 'info');
                            scheduleRetry();
                            return;
                        }
                        
                        // If redirect provided, go there after delay
                        if (response.data && response.data.redirect) {
                            setTimeout(function() {
                                window.location.href = response.data.redirect;
                            }, 3000);
                        } else {
                            // No redirect, show error
                            var errorUrl = (typeof wptranProcessing !== 'undefined' && wptranProcessing.routes && wptranProcessing.routes.application_error) 
                                ? wptranProcessing.routes.application_error 
                                : ((typeof wptran !== 'undefined' && wptran.routes && wptran.routes.application_error) 
                                    ? wptran.routes.application_error 
                                    : '/portal/application-error/');
                            setTimeout(function() {
                                window.location.href = errorUrl;
                            }, 5000);
                        }
                        
                    }
                },
                error: function(xhr, status, error) {
                    isProcessing = false;
                    
                    if (status === 'timeout') {
                        updateStatus('Request timed out. Retrying...', 'info');
                    } else {
                        updateStatus('Temporary error while processing. Retrying...', 'info');
                    }
                    
                    if (attemptCount < maxAttempts) {
                        scheduleRetry();
                    } else {
                        var errorUrl = (typeof wptranProcessing !== 'undefined' && wptranProcessing.routes && wptranProcessing.routes.application_error) 
                            ? wptranProcessing.routes.application_error 
                            : ((typeof wptran !== 'undefined' && wptran.routes && wptran.routes.application_error) 
                                ? wptran.routes.application_error 
                                : '/portal/application-error/');
                        setTimeout(function() {
                            window.location.href = errorUrl;
                        }, 5000);
                    }
                }
            });
        }

        function scheduleRetry(message) {
            isProcessing = false;
            if (message) {
                updateStatus(message, 'info');
            }
            setTimeout(function() {
                processApplication();
            }, 3000);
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
    });
    
})(jQuery);

