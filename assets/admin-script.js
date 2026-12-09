/* global jQuery, avirAutoPostXAjax */
(function ($) {
    'use strict';

    $(function () {
        if (typeof avirAutoPostXAjax === 'undefined') return;
        var config = avirAutoPostXAjax, strings = config.strings;
        var box = $('#avir-twitter-x-autoposter-meta-box[data-mode]');
        var text = $('#avir-twitter-x-autoposter-post-text');
        var hashtags = $('#avir-twitter-x-autoposter-hashtags');
        var position = $('#avir-twitter-x-autoposter-hashtag-position');
        var postButton = $('#avir_post_to_twitter');
        var modal = $('#avir-twitter-x-autoposter-preview-modal');
        var confirmBox = $('#avir-manual-confirmation');
        var manual = box.data('mode') === 'manual';
        var ready = box.data('api-ready') === 'yes';
        var pending = null, busy = false, regenerating = false;
        var limit = Number(text.data('char-limit')) || 280;
        var format = $('#avir-post-format'), custom = $('#avir-custom-limit'), titleChoice = $('#avir-include-title');
        var siteLimit = Number(format.data('site-limit')) || limit;
        var presets = {short:280, extended:500, detailed:1500};
        function formatFields() {
            return {post_format: format.val() || 'site', custom_limit: custom.val() || siteLimit, include_title: titleChoice.is(':checked') ? '1' : '0'};
        }
        function validLimit() {
            var value = Number(custom.val());
            return format.val() !== 'custom' || (Number.isInteger(value) && value >= 1 && value <= 25000);
        }
        function updateFormat() {
            if (!format.length) return;
            var choice = format.val();
            $('#avir-custom-limit-row').prop('hidden', choice !== 'custom');
            custom.prop('disabled', choice !== 'custom');
            if (choice === 'custom' && validLimit()) limit = Number(custom.val());
            else if (choice !== 'custom') limit = presets[choice] || siteLimit;
            $('#avir-active-limit').text(limit);
            $('#avir-format-note').text(!validLimit() ? 'Enter a limit from 1 to 25,000.' : (limit > 280 ? 'Longer posts require an eligible X subscription. Choose Regenerate Post to apply this format.' : 'Choose Regenerate Post to apply this format.'));
            $('#avir-regenerate-post').prop('disabled', regenerating || !validLimit());
        }
        var buttonLabel = manual ? strings.share : strings.direct;

        function message(success, value) {
            var panel = $('<div>').addClass('avir-twitter-x-autoposter-response-' + (success ? 'success' : 'error')).text(value);
            if (!success && config.guide_url) panel.append($('<p>').append($('<a>', {href:config.guide_url, target:'_blank', rel:'noopener noreferrer'}).text('Troubleshooting instructions ↗')));
            $('#avir_twitter_response').empty().append(panel);
        }
        function request(action, fields) {
            return $.ajax({url: config.ajaxurl, type: 'POST', data: $.extend({
                action: action, post_id: box.data('post-id'), nonce: $('#avir_twitter_x_autoposter_nonce').val()
            }, fields)});
        }
        function errorMessage(response) {
            return response && typeof response.data === 'string' ? response.data : strings.network_error;
        }
        function normalizeTags(value) {
            return Array.from(new Set(String(value || '').split(/\s+/).map(function (tag) {
                return tag.replace(/^#+/, '').replace(/[^a-zA-Z0-9_]/g, '');
            }).filter(Boolean).map(function (tag) { return '#' + tag; }))).join(' ');
        }
        function draft() {
            var raw = String(text.val() || '');
            var tags = normalizeTags(hashtags.val());
            var pos = position.val() === 'top' ? 'top' : 'bottom';
            var finalText = tags ? (pos === 'top' ? tags + '\n\n' + raw : raw + '\n\n' + tags) : raw;
            return $.extend({raw_post_text: raw, hashtags: tags, hashtag_position: pos, post_x_text: finalText,
                include_image: $('#avir_include_featured_image').is(':checked')}, format.length ? formatFields() : {});
        }
        // Local estimate using the published twitter-text v3 weight ranges.
        // Recognizes common URLs and emoji sequences; X remains authoritative.
        function count(value) {
            value = String(value || '').replace(/\r\n?/g, '\n');
            if (value.normalize) value = value.normalize('NFC');
            var tokenPattern = /((?<![\p{L}\p{N}_@])(?:(?:https?:\/\/|www\.)[^\s<>"\u201C\u201D]+|(?:[\p{L}\p{N}](?:[\p{L}\p{N}-]*[\p{L}\p{N}])?\.)+[a-z]{2,63}(?![\p{L}\p{N}_-])(?::[0-9]+)?(?:[/?#][^\s<>"\u201C\u201D]*)?))|([0-9#*]\uFE0F?\u20E3|\p{Regional_Indicator}{2}|(?:\p{Emoji_Presentation}|\p{Extended_Pictographic}\uFE0F)\uFE0F?\p{Emoji_Modifier}?(?:[\u{E0020}-\u{E007E}]+\u{E007F})?(?:\u200D\p{Extended_Pictographic}\uFE0F?\p{Emoji_Modifier}?)*)|([\s\S])/giu;
            var total = 0, m;
            while ((m = tokenPattern.exec(value)) !== null) {
                if (m[1]) {
                    var url = m[1], end = 0, last, pairs = {')':'(', ']':'[', '}':'{'};
                    while (url.length) {
                        last = url.slice(-1);
                        if ('.,!?;:'.indexOf(last) === -1 && (!pairs[last] || url.split(last).length <= url.split(pairs[last]).length)) break;
                        url = url.slice(0, -1); end++;
                    }
                    total += 23 + end;
                } else if (m[2]) total += 2;
                else {
                    var n = m[0].codePointAt(0);
                    total += n <= 4351 || (n >= 8192 && n <= 8205) || (n >= 8208 && n <= 8223) || (n >= 8242 && n <= 8247) ? 1 : 2;
                }
            }
            return total;
        }
        function refresh() {
            if (!text.length) return;
            var length = count(draft().post_x_text);
            var counter = $('#avir-twitter-x-autoposter-char-count');
            var prefix = 'avir-twitter-x-autoposter-char-count-';
            counter.text(length).removeClass(prefix + 'normal ' + prefix + 'warning ' + prefix + 'danger ' + prefix + 'success')
                .addClass(prefix + (length > limit ? 'danger' : 'success'));
            $('#avir_fbp_ength_notice').remove();
            if (length > limit || (manual && length > 280)) {
                $('<div>', {id:'avir_fbp_ength_notice', class:'notice notice-warning inline'}).append($('<p>').text(manual ? strings.manual_long : strings.over_limit)).insertAfter(counter.closest('.avir-twitter-x-autoposter-char-count-wrapper'));
            }
            postButton.prop('disabled', busy || !validLimit() || (!manual && (!ready || length > limit)));
        }
        function updateStatus(status, number) {
            var indicator = $('.avir-twitter-x-autoposter-status-indicator');
            indicator.removeClass('posted not-posted').addClass(status === 'posted' ? 'posted' : 'not-posted')
                .data('status', status).data('count', number);
            indicator.find('.status-text').text(status === 'posted' ? 'Posted ' + number + ' times' : 'Not Posted');
            $('#tweet_details').toggle(status === 'posted');
            if (status === 'posted') {
                var date = $('.avir-twitter-x-autoposter-posted-status-date');
                if (!date.length) date = $('<div>', {class:'avir-twitter-x-autoposter-posted-status-date'}).prependTo('#tweet_details');
                date.text('Posted: just now');
            }
            $('.avir-twitter-x-autoposter-posted-status-id').remove();
        }
        function closePreview() {
            modal.removeClass('show').hide(); $('body').removeClass('avir-twitter-x-autoposter-modal-open');
        }
        function valid(data) {
            if (!validLimit()) { message(false, 'Enter a custom limit from 1 to 25,000.'); return false; }
            if (!data.post_x_text.trim()) { message(false, strings.empty_text); return false; }
            if (!manual && (!ready || count(data.post_x_text) > limit)) { message(false, ready ? strings.over_limit : 'API credentials are missing.'); return false; }
            return true;
        }
        function showPreview() {
            var data = draft();
            if (!valid(data)) return;
            modal.find('.avir-twitter-x-autoposter-preview-content').text(data.post_x_text).css('white-space', 'pre-wrap');
            modal.find('.avir-twitter-x-autoposter-preview-image').toggle(!manual && data.include_image);
            modal.addClass('show').show(); $('body').addClass('avir-twitter-x-autoposter-modal-open');
        }
        function shareManually(data) {
            // All text, URLs and hashtags are encoded once as one Web Intent parameter.
            var intent = 'https://x.com/intent/tweet?text=' + encodeURIComponent(data.post_x_text);
            // Do not silently shorten the user's prepared content.
            // Avoid huge URLs; copy/paste remains available for long-form X posts.
            var tooLong = intent.length > 7500;
            if (tooLong) intent = 'https://x.com/compose/post';
            pending = data;
            $('#avir-manual-reopen').attr('href', intent);
            confirmBox.prop('hidden', false);
            closePreview();
            window.open(intent, '_blank', 'noopener,noreferrer');
            message(true, tooLong ? strings.manual_url_long : strings.manual_opened);
        }
        function publish() {
            if (busy) return;
            var data = draft();
            if (!valid(data)) return;
            if (manual) { shareManually(data); return; }
            closePreview();
            busy = true; refresh(); postButton.text(strings.posting);
            request('avir_twitter_post', data).done(function (response) {
                if (response.success) { updateStatus('posted', response.data.count); message(true, response.data.message); }
                else message(false, errorMessage(response));
            }).fail(function () { message(false, strings.network_error); }).always(function () {
                busy = false; postButton.text(buttonLabel); refresh();
            });
        }
        function copyText(value) {
            if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(value);
            return new Promise(function (resolve, reject) {
                var temp = $('<textarea>').val(value).css({position:'fixed', left:'-9999px'}).appendTo('body');
                temp[0].select();
                try { if (document.execCommand('copy')) resolve(); else reject(); } catch (e) { reject(e); }
                temp.remove();
            });
        }
        if (box.length && text.length) {
            updateFormat();
            format.on('change', function () {
                if (format.val() !== 'custom' && (!Number.isInteger(Number(custom.val())) || Number(custom.val()) < 1 || Number(custom.val()) > 25000)) custom.val(siteLimit);
                titleChoice.prop('checked', format.val() !== 'short');
                updateFormat(); refresh();
            });
            custom.on('input change', function () { updateFormat(); refresh(); });
            titleChoice.on('change', function () { $('#avir-format-note').text('Choose Regenerate Post to apply this change.'); });
            text.add(hashtags).on('input', refresh);
            hashtags.on('blur', function () { hashtags.val(normalizeTags(hashtags.val())); refresh(); });
            position.on('change', refresh);
            $('#avir-twitter-x-toggle-post-settings').on('click', function (e) {
                e.preventDefault(); var settings = $('#avir-twitter-x-autoposter-post-settings').toggle();
                $(this).text(settings.is(':visible') ? 'Hide Post Settings' : '+ Create Post');
            });
            postButton.on('click', function (e) { e.preventDefault(); if ($('#avir_preview_post').is(':checked')) showPreview(); else publish(); });
            $('#avir-send-tweet').on('click', publish);
            $('.avir-twitter-x-autoposter-modal-close, #avir-edit-tweet').on('click', closePreview);
            modal.on('click', function (e) { if (e.target === this) closePreview(); });
            $(document).on('keydown', function (e) { if (e.key === 'Escape' && modal.is(':visible')) closePreview(); });
            $('#avir-copy-post-text').on('click', function () {
                var button = $(this), old = button.html();
                copyText(draft().post_x_text).then(function () {
                    button.text('Copied!'); setTimeout(function () { button.html(old); }, 2000);
                }, function () { text[0].select(); message(false, 'Clipboard unavailable. Copy the text manually, including hashtags.'); });
            });
            $('#avir-regenerate-post').on('click', function () {
                var button = $(this), status = $('#avir-regenerate-status'), previous = String(text.val() || ''), fields = $.extend(format.length ? formatFields() : {}, {hashtags:normalizeTags(hashtags.val())});
                if (regenerating || !validLimit()) return;
                var signature = JSON.stringify(fields);
                if (previous.trim() && !window.confirm('Replace the current Post Text with a new excerpt? Your saved draft will not change until you save it.')) return;
                // Gutenberg's store exposes the current edited title and serialized content.
                try {
                    var editor = window.wp && wp.data && wp.data.select('core/editor');
                    if (editor && typeof editor.getEditedPostAttribute === 'function') {
                        var title = editor.getEditedPostAttribute('title');
                        var content = typeof editor.getEditedPostContent === 'function' ? editor.getEditedPostContent() : editor.getEditedPostAttribute('content');
                        if (typeof title === 'string') fields.editor_title = title;
                        if (typeof content === 'string') fields.editor_content = content;
                    }
                } catch (e) { /* Classic editor or unavailable store. */ }
                if (typeof fields.editor_title !== 'string' && $('#title').length) fields.editor_title = $('#title').val();
                if (typeof fields.editor_content !== 'string') {
                    var classic = window.tinymce && tinymce.get('content');
                    if (classic && !classic.isHidden()) fields.editor_content = classic.getContent();
                    else if ($('#content').length) fields.editor_content = $('#content').val();
                }
                regenerating = true; button.prop('disabled', true); status.text('Regenerating…');
                request('avir_regenerate_post', fields).done(function (response) {
                    if (!response.success || !response.data || typeof response.data.text !== 'string') { status.text(errorMessage(response)); return; }
                    if (String(text.val() || '') !== previous || signature !== JSON.stringify($.extend(format.length ? formatFields() : {}, {hashtags:normalizeTags(hashtags.val())}))) { status.text('Post text or format changed while regenerating. Try again.'); return; }
                    text.val(response.data.text).trigger('input');
                    status.text('Post regenerated from ' + (response.data.source === 'editor' ? 'the current editor content' : 'the saved article') + '. Save Draft to keep it.');
                }).fail(function () { status.text(strings.network_error); }).always(function () { regenerating = false; button.prop('disabled', !validLimit()); });
            });
            $('#avir-save-draft').on('click', function () {
                var button = $(this); if (!validLimit()) { message(false, 'Enter a custom limit from 1 to 25,000.'); return; } button.prop('disabled', true);
                request('avir_twitter_post', $.extend(draft(), {save_draft:'true'})).done(function (response) {
                    message(response.success, response.success ? response.data : errorMessage(response));
                }).fail(function () { message(false, strings.network_error); }).always(function () { button.prop('disabled', false); });
            });
            $('#avir-confirm-manual').on('click', function () {
                if (!manual || !pending || busy) return;
                var button = $(this); busy = true; button.prop('disabled', true); refresh();
                request('avir_confirm_manual_share', pending).done(function (response) {
                    if (response.success) {
                        pending = null; confirmBox.prop('hidden', true); updateStatus('posted', response.data.count); message(true, response.data.message);
                    } else message(false, errorMessage(response));
                }).fail(function () { message(false, strings.network_error); }).always(function () { busy = false; button.prop('disabled', false); refresh(); });
            });
            $('#avir-cancel-manual').on('click', function () {
                if (busy) return;
                pending = null; confirmBox.prop('hidden', true); $('#avir_twitter_response').empty();
            });
            $('.avir-twitter-x-autoposter-status-indicator').on('click', function () {
                var indicator = $(this); if (indicator.data('loading')) return;
                indicator.data('loading', true).css('opacity', 0.5);
                var status = indicator.data('status') === 'posted' ? 'not_posted' : 'posted';
                request('avir_update_tweet_status', {status:status}).done(function (response) {
                    if (response.success) updateStatus(response.data.status, response.data.count); else message(false, errorMessage(response));
                }).fail(function () { message(false, strings.network_error); }).always(function () { indicator.data('loading', false).css('opacity', 1); });
            });
            refresh();
        }
        // Existing post-list status column remains available in both modes.
        $(document).on('click', '.avir-twitter-x-autoposter-column-status', function (e) {
            e.preventDefault(); var indicator = $(this); if (indicator.hasClass('loading')) return;
            indicator.addClass('loading');
            $.ajax({url:config.ajaxurl, type:'POST', data:{action:'avir_twitter_x_toggle_status', post_id:indicator.data('post-id'), nonce:indicator.data('nonce')}})
                .done(function (response) {
                    if (!response.success) { window.alert(errorMessage(response)); return; }
                    var posted = response.data.status === 'posted', number = response.data.count;
                    indicator.removeClass('posted not-posted').addClass(posted ? 'posted' : 'not-posted').data('count', number)
                        .attr('title', posted ? 'Posted ' + number + ' times' : 'Not Posted');
                    indicator.find('.post-count').remove();
                    if (number > 0) indicator.append($('<span>', {class:'post-count'}).text(number));
                }).fail(function () { window.alert(strings.network_error); }).always(function () { indicator.removeClass('loading'); });
        });
    });
})(jQuery);
