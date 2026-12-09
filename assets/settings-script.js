/**
 * AVIR Auto Post to X Ultimate Settings JavaScript
 * Handles API connection testing
 */

jQuery(document).ready(function($) {
    
    var test = $('#avir-twitter-x-autoposter-test-connection');
    var method = $('#avir-auth-method');
    var modes = $('input[name="avir_twitter_x_publishing_mode"]');
    var credentials = $('#avir-legacy-credentials input, #avir-oauth2-id, #avir-oauth2-secret');
    var saved = test.attr('data-method');
    var savedMode = test.attr('data-mode');
    var savedReady = test.attr('data-ready') === 'yes';
    var savedStatus = $('#avir-test-status').text();
    var label = saved === 'oauth2' ? 'OAuth 2.0' : 'OAuth 1.0a';
    var busy = false;
    var initial = credentials.map(function () { return this.value; }).get();
    var connect = $('#avir-connect-x'), disconnect = $('#avir-disconnect-x');
    var canConnect = !connect.prop('disabled');
    var priorDirty = false;
    function updateMode() {
        if (!test.length) return;
        var selected = method.val();
        var mode = modes.filter(':checked').val();
        var dirty = selected !== saved || mode !== savedMode || credentials.toArray().some(function (el, i) { return el.value !== initial[i]; });
        $('#avir-oauth2, #avir-oauth2-connect-card').prop('hidden', selected !== 'oauth2');
        $('#avir-legacy').prop('hidden', selected !== 'oauth1');
        // Hidden inputs remain enabled so both saved credential sets survive submission.
        $('#avir-legacy-credentials input').prop('required', mode === 'api' && selected === 'oauth1');
        test.prop('disabled', busy || dirty || savedMode !== 'api' || !savedReady);
        connect.prop('disabled', dirty || !canConnect);
        disconnect.prop('disabled', dirty);
        $('#avir-test-status').text(dirty ? 'Save Changes before connecting or testing the selected authentication method.' : savedStatus);
        if (dirty && !priorDirty) $('#avir_connection_result').empty();
        priorDirty = dirty;
    }
    modes.add(method).add(credentials).on('change input', updateMode);
    updateMode();
    $('#avir-copy-callback').on('click', function () {
        var field = $('#avir-callback-url')[0], status = $('#avir-callback-copy-status');
        function fallback() {
            field.focus(); field.select();
            try { if (document.execCommand('copy')) { status.text('Copied!'); return; } } catch (e) {}
            status.text('URL selected. Copy it manually.');
        }
        if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(field.value).then(function () { status.text('Copied!'); }, fallback);
        else fallback();
    });
    test.on('click', function () {
        if (test.prop('disabled')) return;
        var resultDiv = $('#avir_connection_result');
        busy = true; test.text('Testing ' + label + '…'); updateMode(); resultDiv.empty();
        function failure(message, actual) {
            resultDiv.empty().append($('<div>', {class:'avir-twitter-x-autoposter-response-error'}).text((actual || label) + ': ' + message));
        }
        $.ajax({url: avirAutoPostXSettings.ajaxurl, type:'POST', data:{action:'avir_test_twitter_connection', nonce:avirAutoPostXSettings.nonce, auth_method:saved}})
            .done(function (response) {
                if (priorDirty) return;
                var data = response.data || {};
                if (response.success && data.method === label && data.user_info) {
                    var info = data.user_info;
                    var panel = $('<div>', {class:'avir-twitter-x-autoposter-response-success'});
                    panel.append($('<h4>').text(data.message));
                    panel.append($('<p>').text('Authentication method: ' + data.method));
                    panel.append($('<p>').text('Name: ' + info.name + ' | @' + info.username + ' | ID: ' + info.id));
                    resultDiv.empty().append(panel);
                } else failure(typeof data === 'string' ? data : (data.message || 'Could not verify the saved authentication method.'), data.method);
            }).fail(function () { if (!priorDirty) failure('Network error. Please try again.'); })
            .always(function () { busy = false; test.text('Test ' + label + ' Connection'); updateMode(); });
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
        if (!$setting.length) return;
        $setting.closest('tr').addClass('avir-twitter-x-autoposter-highlight-row');
        
        // Scroll to the highlighted setting
        $('html, body').animate({
            scrollTop: $setting.offset().top - 100
        }, 1000);
    }
    
});
