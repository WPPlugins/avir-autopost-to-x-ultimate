/**
 * AVIR Auto Post to X Ultimate Settings JavaScript
 * Handles API connection testing
 */

jQuery(document).ready(function($) {
    
    // Test API Connection
    $('#avir-twitter-x-autoposter-test-connection').on('click', function() {
        var button = $(this);
        var originalText = button.text();
        var resultDiv = $('#avir_connection_result');
        
        // Show loading state
        button.text(avirAutoPostXSettings.strings.testing || 'Testing Connection...').prop('disabled', true);
        resultDiv.html('');
        
        $.ajax({
            url: avirAutoPostXSettings.ajaxurl,
            type: 'POST',
            data: {
                action: 'avir_test_twitter_connection',
                nonce: avirAutoPostXSettings.nonce
            },
            success: function(response) {
                if (response.success) {
                    var userInfo = response.data.user_info;
                    var successHtml = '<div class="avir-twitter-x-autoposter-response-success">' +
                        '<h4>✓ ' + (avirAutoPostXSettings.strings.success || 'Connection successful!') + '</h4>' +
                        '<p><strong>' + (avirAutoPostXSettings.strings.account_info || 'Account Information:') + '</strong></p>' +
                        '<ul>' +
                        '<li><strong>Name:</strong> ' + userInfo.name + '</li>' +
                        '<li><strong>Username:</strong> @' + userInfo.username + '</li>' +
                        '<li><strong>User ID:</strong> ' + userInfo.id + '</li>' +
                        '</ul>' +
                        '<p><em>Your API credentials are working correctly!</em></p>' +
                        '</div>';
                    resultDiv.html(successHtml);
                } else {
                    resultDiv.html(
                        '<div class="avir-twitter-x-autoposter-response-error">' +
                        '<h4>✗ ' + (avirAutoPostXSettings.strings.error || 'Connection failed:') + '</h4>' +
                        '<p>' + response.data + '</p>' +
                        '<p><em>Please check your API credentials and try again.</em></p>' +
                        '</div>'
                    );
                }
            },
            error: function(xhr, status, error) {
                resultDiv.html(
                    '<div class="avir-twitter-x-autoposter-response-error">' +
                    '<h4>✗ Network Error</h4>' +
                    '<p>Unable to connect to the server. Please try again.</p>' +
                    '<p><em>Error details: ' + error + '</em></p>' +
                    '</div>'
                );
                console.error('AJAX Error:', status, error);
            },
            complete: function() {
                button.text(originalText).prop('disabled', false);
            }
        });
    });
	
	// Handle settings highlight
    if (window.location.hash === '#twitter_char_limit') {
        highlightSetting();
    }

    // Handle settings highlight
    if (window.location.hash) {
        highlightSetting(window.location.hash);
    }

    // Handle clicks on avir-twitter-x-autoposter-highlight-setting links
    $(document).on('click', '.avir-twitter-x-autoposter-highlight-setting', function(e) {
        e.preventDefault();
        var settingsUrl = $(this).attr('href');
        window.location.href = settingsUrl;
    });

    function highlightSetting(hash) {
        let selector;
        switch(hash) {
            case '#twitter_char_limit':
                selector = 'input[name="avir_twitter_x_char_limit"]';
                break;
            case '#excerpt_length':
                selector = 'input[name="avir_twitter_x_excerpt_length"]';
                break;
            default:
                return;
        }

        const $setting = $(selector);
        $setting.closest('tr').addClass('avir-twitter-x-autoposter-highlight-row');
        
        // Scroll to the highlighted setting
        $('html, body').animate({
            scrollTop: $setting.offset().top - 100
        }, 1000);
    }
    
});
