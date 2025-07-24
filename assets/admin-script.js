jQuery(document).ready(function($) {
    if (typeof avirAutoPostXAjax !== 'undefined') {
        avirAutoPostXAutoPoster.init();
    }
});

var avirAutoPostXAutoPoster = {
    init: function() {
        this.bindEvents();
        this.updateCharCount();
    },

    bindEvents: function() {
        var self = this;
		
		jQuery(document).on('submit', '#post', function() {
			// Make sure the textarea value is included in the form submission
			var textareaContent = jQuery('#avir-twitter-x-autoposter-post-text').val();
			if (textareaContent) {
				// Add a hidden field with the textarea content
				jQuery('<input>').attr({
					type: 'hidden',
					name: 'avir-twitter-x-autoposter-post-text',
					value: textareaContent
				}).appendTo('#post');
			}
		});

        jQuery('#avir-twitter-x-autoposter-post-text').on('keypress', function(e) {
			var tweetText = jQuery(this).val();
			var hashtags = jQuery('#avir-twitter-x-autoposter-hashtags').val();
			var hashtagPosition = jQuery('#avir-twitter-x-autoposter-hashtag-position').val();
			var charLimit = parseInt(jQuery(this).data('char-limit'));

			var finalText = self.getFinalText(tweetText + String.fromCharCode(e.which), hashtags, hashtagPosition);
			var length = self.countCharacters(finalText);

			// If adding this character would exceed the limit, prevent it
			if (length > charLimit) {
				// Allow typing more text
				if (1==1) {
					setTimeout(function() {
						self.updateCharCount();
					}, 10);
				// Disallow typing post limit
				} else {
					e.preventDefault();
					return false;
				}
			}
		});
		
		jQuery('#avir_preview_post').on('change', function() {
            var postButton = jQuery('#avir_post_to_twitter');
            postButton.text(
                jQuery(this).is(':checked') ? 
                (avirAutoPostXAjax.strings.preview || 'Preview Post') : 
                (avirAutoPostXAjax.strings.post || 'Post to X')   
            );
        });

        jQuery('#avir_post_to_twitter').on('click', function(e) {
            e.preventDefault();
            if (jQuery('#avir_preview_post').is(':checked')) {
                self.showPreview();
            } else {
                self.postToTwitterX(false);
            }
        });
		
		jQuery('#avir_tweet_status').on('change', function() {
			var status = jQuery(this).val();
			var postId = avirAutoPostXAutoPoster.getPostIdFromUrl();

			jQuery.ajax({
				url: avirAutoPostXAjax.ajaxurl,
				type: 'POST',
				data: {
					action: 'avir_twitter_post',
					post_id: postId,
					post_x_text: finalText,
					raw_post_text: jQuery('#avir-twitter-x-autoposter-post-text').val(),
					include_image: jQuery('#avir_include_featured_image').is(':checked'),
					nonce: jQuery('#avir_twitter_x_autoposter_nonce').val()
				},
				success: function(response) {
					if (response.success) {
						jQuery('#tweet_details').toggle(status === 'posted');
					}
				}
			});
		});

		
		// All other event handlers should use jQuery, not $
		jQuery('#avir-twitter-x-autoposter-post-text, #avir-twitter-x-autoposter-hashtags').on('input keyup paste', function() {
			self.enforceCharacterLimit();
			self.updateCharCount();
		});

		jQuery('#avir-twitter-x-autoposter-hashtag-position').on('change', function() {
			self.updateCharCount();
		});

		jQuery('#avir-twitter-x-autoposter-hashtags').on('blur', function() {
			self.formatHashtags();
		});

		// Post status
		jQuery('.avir-twitter-x-autoposter-status-indicator').on('click', function() {
			var indicator = jQuery(this);
			var currentStatus = indicator.data('status');
			var newStatus = currentStatus === 'posted' ? 'not_posted' : 'posted';
			var postId = avirAutoPostXAutoPoster.getPostIdFromUrl();

			// Show loading state
			indicator.css('opacity', '0.5');

			jQuery.ajax({
				url: avirAutoPostXAjax.ajaxurl,
				type: 'POST',
				data: {
					action: 'avir_update_tweet_status',
					status: newStatus,
					post_id: postId,
					nonce: jQuery('#avir_twitter_x_autoposter_nonce').val()
				},
				success: function(response) {
					if (response.success) {
						// Update status indicator
						indicator
							.removeClass('posted not-posted')
							.addClass(newStatus === 'posted' ? 'posted' : 'not-posted')
							.data('status', newStatus)
							.data('count', response.data.count);

						// Update status text
						var statusText = newStatus === 'posted' ? 
							'Posted ' + response.data.count + ' times' : 
							'Not Posted';
						indicator.find('.status-text').text(statusText);

						// Show/hide details
						jQuery('#tweet_details').toggle(newStatus === 'posted');

						if (newStatus === 'posted') {
							// Update timestamp
							jQuery('.avir-twitter-x-autoposter-posted-status-date').text(
								'Posted: just now'
							);
						}
					}
				},
				complete: function() {
					indicator.css('opacity', '1');
				}
			});
});

		
		jQuery('#avir-twitter-x-toggle-post-settings').on('click', function(e) {
			e.preventDefault();
			jQuery('#avir-twitter-x-autoposter-post-settings').toggle();
			jQuery(this).text(
				jQuery('#avir-twitter-x-autoposter-post-settings').is(':visible') ? 'Hide Post Settings' : '+ Create Post'
			);
		});
		
		// Copy button functionality
		jQuery('#avir-copy-post-text').on('click', function() {
			var textarea = document.getElementById('avir-twitter-x-autoposter-post-text');
			textarea.select();
			document.execCommand('copy');

			// Show temporary success message
			var button = jQuery(this);
			var originalText = button.html();
			button.html('<span class="dashicons dashicons-yes"></span> Copied!');
			setTimeout(function() {
				button.html(originalText);
			}, 2000);
		});

		// Save Draft button functionality
		jQuery('#avir-save-draft').on('click', function() {
			var self = avirAutoPostXAutoPoster;
			var button = jQuery(this);
			var originalText = button.html();
			var responseDiv = jQuery('#avir_twitter_response');
			var postId = self.getPostIdFromUrl();

			// Get the raw post text (without hashtags)
			var rawPostText = jQuery('#avir-twitter-x-autoposter-post-text').val();

			// Disable button and show loading state
			button.prop('disabled', true).html('<span class="dashicons dashicons-update spinning"></span> Saving...');
			responseDiv.html('');

			// Make the AJAX request
			jQuery.ajax({
				url: avirAutoPostXAjax.ajaxurl,
				type: 'POST',
				data: {
					action: 'avir_twitter_post',
					post_id: postId,
					post_x_text: rawPostText,
					raw_post_text: rawPostText,
					hashtags: jQuery('#avir-twitter-x-autoposter-hashtags').val(),
					hashtag_position: jQuery('#avir-twitter-x-autoposter-hashtag-position').val(),
					save_draft: 'true',
					nonce: jQuery('#avir_twitter_x_autoposter_nonce').val()
				},
				success: function(response) {
					if (response.success) {
						// Show success message
						responseDiv.html('<div class="avir-twitter-x-autoposter-response-success">' + 
							response.data + '</div>');
					} else {
						// Show error message
						responseDiv.html('<div class="avir-twitter-x-autoposter-response-error">' + 
							(response.data || 'Error saving draft') + '</div>');
					}
				},
				error: function(xhr, status, error) {
					// Show network error
					responseDiv.html('<div class="avir-twitter-x-autoposter-response-error">' + 
						avirAutoPostXAjax.strings.network_error + '</div>');
					console.error('AJAX Error:', status, error);
				},
				complete: function() {
					// Reset button state
					button.prop('disabled', false).html(originalText);
				}
			});
		});		
		
		
		
    },

    enforceCharacterLimit: function() {
		var charLimit = parseInt(jQuery('#avir-twitter-x-autoposter-post-text').data('char-limit'));
		var tweetText = jQuery('#avir-twitter-x-autoposter-post-text').val();
		var hashtags = jQuery('#avir-twitter-x-autoposter-hashtags').val();
		var hashtagPosition = jQuery('#avir-twitter-x-autoposter-hashtag-position').val();

		var finalText = this.getFinalText(tweetText, hashtags, hashtagPosition);
		var length = this.countCharacters(finalText);

		// If length exceeds limit, prevent the last keystroke
		if (length > charLimit) {
			// Prevent further input by returning false
			return false;
		}
	},

	updateCharCount: function() {
		var tweetText = jQuery('#avir-twitter-x-autoposter-post-text').val();
		var hashtags = jQuery('#avir-twitter-x-autoposter-hashtags').val();
		var hashtagPosition = jQuery('#avir-twitter-x-autoposter-hashtag-position').val();
		var charLimit = parseInt(jQuery('#avir-twitter-x-autoposter-post-text').data('char-limit'));
		var countDisplay = jQuery('#avir-twitter-x-autoposter-char-count');
		var postButton = jQuery('#avir_post_to_twitter');
		var noticeContainer = jQuery('#avir_fbp_ength_notice');

		var finalText = this.getFinalText(tweetText, hashtags, hashtagPosition);
		var length = this.countCharacters(finalText);

		countDisplay.text(length);

		// Clear any existing notices
		noticeContainer.remove();

		if (length > charLimit) {
			postButton.prop('disabled', true);

			// Create and insert notice
			var notice = jQuery('<div/>', {
				id: 'avir_fbp_ength_notice',
				class: 'notice notice-error inline',
				css: {
					'margin': '10px 0',
					'padding': '10px',
					'border': '4px dashed #dc3545'
				}
			}).html(
				'<span>' + 
				sprintf(
					avirAutoPostXAjax.strings.length_exceeded,
					length,
					charLimit,
					'<a href="' + avirAutoPostXAjax.settings_url + '#twitter_char_limit" class="avir-twitter-x-autoposter-highlight-setting">' +
					avirAutoPostXAjax.strings.adjust_limit +
					'</a>'
				) +
				'</span>'
			);

			jQuery('#avir-twitter-x-autoposter-post-text').after(notice);
		} else {
			postButton.prop('disabled', false);
		}

		// Update character count styles
		countDisplay.removeClass('avir-twitter-x-autoposter-char-count-normal avir-twitter-x-autoposter-char-count-warning avir-twitter-x-autoposter-char-count-danger avir-twitter-x-autoposter-char-count-success');
		if (length > charLimit) {
			countDisplay.addClass('avir-twitter-x-autoposter-char-count-danger');
		} else if (length > charLimit * 0.9) {
			countDisplay.addClass('avir-twitter-x-autoposter-char-count-warning');
		} else {
			countDisplay.addClass('avir-twitter-x-autoposter-char-count-success');
		}
	},

	
	countCharacters: function(text) {
		// Check if text is defined and is a string
		if (text === undefined || text === null) {
			return 0;
		}

		// Convert to string if it's not already
		if (typeof text !== 'string') {
			text = String(text);
		}

		return Array.from(text).length;
	},

    getFinalText: function(tweetText, hashtags, hashtagPosition) {
        var finalText = tweetText;
        if (hashtags && hashtags.trim()) {
            finalText = (hashtagPosition === 'top' ? hashtags + '\n\n' + tweetText : tweetText + '\n\n' + hashtags);
        }
        return finalText;
    },

    formatHashtags: function() {
        var hashtags = jQuery('#avir-twitter-x-autoposter-hashtags').val();

        if (!hashtags.trim()) {
            return;
        }

        var hashtagArray = hashtags.split(/\s+/).filter(Boolean);

        var formattedHashtags = [];

        hashtagArray.forEach(function(tag) {
            tag = tag.replace(/^#+/, '');
            if (tag) {
                tag = tag.split(/\s+/)[0];
                tag = tag.replace(/[^a-zA-Z0-9_]/g, '');
                if (tag) {
                    formattedHashtags.push('#' + tag);
                }
            }
        });

        jQuery('#avir-twitter-x-autoposter-hashtags').val([...new Set(formattedHashtags)].join(' '));

        this.updateCharCount();
    },

	showPreview: function() {
		var self = this;
		var finalText = this.getFinalText(
			jQuery('#avir-twitter-x-autoposter-post-text').val(),
			jQuery('#avir-twitter-x-autoposter-hashtags').val(),
			jQuery('#avir-twitter-x-autoposter-hashtag-position').val()
		);

		// Convert newlines to <br> tags but prevent double-escaping
		finalText = finalText.split('\n').join('<br>');

		var modal = jQuery('#avir-twitter-x-autoposter-preview-modal');
		modal.find('.avir-twitter-x-autoposter-preview-content').html(finalText);

		// Image preview handling
		var imageContainer = modal.find('.avir-twitter-x-autoposter-preview-image');

		if (jQuery('#avir_include_featured_image').is(':checked')) {
			// Show the image container if checkbox is checked
			imageContainer.show();
		} else {
			// Hide the image container if checkbox is unchecked
			imageContainer.hide();
		}

		// Show modal
		modal.fadeIn('fast');
		jQuery('body').addClass('avir-twitter-x-autoposter-modal-open');

		// Add handler for post button in preview modal
		jQuery('#avir-send-tweet').off('click').on('click', function() {
			self.postToTwitterX(true);
		});
},

	postToTwitterX: function(fromPreview) {
		var self = this;
		var postButton = fromPreview ? jQuery('#avir-send-tweet') : jQuery('#avir_post_to_twitter');
		var originalButtonText = postButton.text();
		var responseDiv = jQuery('#avir_twitter_response');
		var postId = this.getPostIdFromUrl();

		// Get the raw post text (without hashtags)
		var rawPostText = jQuery('#avir-twitter-x-autoposter-post-text').val();

		// Get the final text including hashtags
		var finalText = this.getFinalText(
			rawPostText,
			jQuery('#avir-twitter-x-autoposter-hashtags').val(),
			jQuery('#avir-twitter-x-autoposter-hashtag-position').val()
		);

		// Check if text is empty
		if (!finalText.trim()) {
			responseDiv.html('<div class="avir-twitter-x-autoposter-response-error">Please enter some text for the tweet.</div>');
			return;
		}

		// Disable button and show loading state
		postButton.prop('disabled', true).text(avirAutoPostXAjax.strings.posting || 'Posting...');
		responseDiv.html('');

		// If from preview, close the modal
		if (fromPreview) {
			closePreviewModal();
		}

		// Make the AJAX request
		jQuery.ajax({
			url: avirAutoPostXAjax.ajaxurl,
			type: 'POST',
			data: {
				action: 'avir_twitter_post',
				post_id: postId,
				post_x_text: finalText,
				raw_post_text: rawPostText, // Send the raw post text separately
				include_image: jQuery('#avir_include_featured_image').is(':checked'),
				hashtags: jQuery('#avir-twitter-x-autoposter-hashtags').val(),
        		hashtag_position: jQuery('#avir-twitter-x-autoposter-hashtag-position').val(),
				nonce: jQuery('#avir_twitter_x_autoposter_nonce').val()
			},
			success: function(response) {
				if (response.success) {
					// Show success message from the 'message' property
					responseDiv.html('<div class="avir-twitter-x-autoposter-response-success">' + 
						(response.data.message || 'Tweet posted successfully!') + '</div>');

					// Update status section
					jQuery('#avir_tweet_status').val('posted');
					jQuery('#tweet_details').show();

					// Update post count if available
					if (response.data.count) {
						var statusIndicator = jQuery('.avir-twitter-x-autoposter-status-indicator');
						statusIndicator.data('count', response.data.count);
						var statusText = 'Posted ' + response.data.count + ' times';
						statusIndicator.find('.status-text').text(statusText);
					}

					// Update post date
					jQuery('.avir-twitter-x-autoposter-posted-status-date').text(
						'Posted: just now'
					);

					// Update button text for next post
					jQuery('#avir_post_to_twitter').text(avirAutoPostXAjax.strings.post_again);
				} else {
					// Show error message
					responseDiv.html('<div class="avir-twitter-x-autoposter-response-error">' + 
						(response.data || 'Error posting to Twitter/X') + '</div>');
				}
			},
			error: function(xhr, status, error) {
				// Show network error
				responseDiv.html('<div class="avir-twitter-x-autoposter-response-error">' + 
					avirAutoPostXAjax.strings.network_error + '</div>');
				console.error('AJAX Error:', status, error);
			},
			complete: function() {
				// Reset button state
				postButton.prop('disabled', false).text(originalButtonText);
			}
		});
	},

	getPostIdFromUrl: function() {
		var urlParams = new URLSearchParams(window.location.search);
		return urlParams.get('post');
	}
};

var AvirTextUtils = {};


// Status Column Click Handler
jQuery(document).ready(function($) {
    // Status column click handler - SINGLE CONSOLIDATED HANDLER
    $(document).on('click', '.avir-twitter-x-autoposter-column-status', function(e) {
        e.preventDefault();
        var $status = $(this);
        var postId = $status.data('post-id');
        var nonce = $status.data('nonce');
        
        if ($status.hasClass('loading')) {
            return;
        }
        
        $status.addClass('loading');
        
        $.ajax({
            url: avirAutoPostXAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'avir_twitter_x_toggle_status',
                post_id: postId,
                nonce: nonce,
                status: $status.hasClass('posted') ? 'not_posted' : 'posted'
            },
            success: function(response) {
                if (response.success) {
                    $status.toggleClass('posted not-posted');
                    
                    // Update count data attribute
                    $status.data('count', response.data.count);
                    
                    // Update title with count information
                    var title = $status.hasClass('posted') ? 
                        'Posted ' + response.data.count + ' times' : 
                        'Not Posted';
                    $status.attr('title', title);
                    
                    // Update count badge
                    if (response.data.count > 0) {
                        if ($status.find('.post-count').length) {
                            $status.find('.post-count').text(response.data.count);
                        } else {
                            $status.append('<span class="post-count">' + response.data.count + '</span>');
                        }
                    } else {
                        $status.find('.post-count').remove();
                    }
                } else {
                    console.error('Error updating status:', response.data);
                    alert(response.data || 'Error updating status');
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error);
                $status.removeClass('loading');
            },
            complete: function() {
                $status.removeClass('loading');
            }
        });
    });
});




// Modal close function
function closePreviewModal() {
    jQuery('#avir-twitter-x-autoposter-preview-modal').fadeOut('fast');
    jQuery('body').removeClass('avir-twitter-x-autoposter-modal-open');
}

// Attach closePreviewModal to click handlers
jQuery(document).ready(function($) {
    jQuery('.avir-twitter-x-autoposter-modal-close, #avir-edit-tweet, #avir-twitter-x-autoposter-preview-modal').on('click', function(event) {
        if (jQuery(event.target).hasClass('avir-twitter-x-autoposter-modal') || jQuery(event.target).hasClass('avir-twitter-x-autoposter-modal-close') || jQuery(event.target).attr('id') === 'avir-edit-tweet') {
            closePreviewModal();
        }
    });
});





// Define sprintf if it's not already defined (e.g., in WordPress core)
if (typeof sprintf !== 'function') {
    function sprintf(format) {
        var args = Array.prototype.slice.call(arguments, 1);
        var i = 0;
        return format.replace(/%s/g, function() {
            return args[i++];
        });
    }
}


