jQuery(document).ready(function($) {
    'use strict';
    
    // Handle form submission
    $('#bnr-settings-form').on('submit', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $submitBtn = $form.find('button[type="submit"]');
        var $message = $('#bnr-message');
        
        // Show loading state
        $submitBtn.prop('disabled', true).text(bnr_ajax.strings.saving);
        $message.addClass('hidden');
        
        // Get form data
        var formData = {
            action: 'bnr_save_settings',
            nonce: bnr_ajax.nonce,
            find_text: $('#bnr_find_text').val(),
            replace_text: $('#bnr_replace_text').val()
        };
        
        // Send AJAX request
        $.ajax({
            url: bnr_ajax.ajax_url,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    // Show success message
                    $message.removeClass('hidden bnr-error-message').addClass('bnr-success-message')
                           .html('<strong>Success!</strong> ' + response.data.message);
                    
                    // Update preview if both fields have values
                    if (response.data.find_text && response.data.replace_text) {
                        updatePreview(response.data.find_text, response.data.replace_text);
                    } else {
                        hidePreview();
                    }
                    
                    // Scroll to message
                    $('html, body').animate({
                        scrollTop: $message.offset().top - 100
                    }, 500);
                } else {
                    // Show error message
                    $message.removeClass('hidden bnr-success-message').addClass('bnr-error-message')
                           .html('<strong>Error!</strong> ' + (response.data || bnr_ajax.strings.error));
                }
            },
            error: function() {
                // Show error message
                $message.removeClass('hidden bnr-success-message').addClass('bnr-error-message')
                       .html('<strong>Error!</strong> ' + bnr_ajax.strings.error);
            },
            complete: function() {
                // Reset button state
                $submitBtn.prop('disabled', false).text('Save Settings');
            }
        });
    });
    
    // Handle clear settings button
    $('#bnr-clear-settings').on('click', function(e) {
        e.preventDefault();
        
        if (confirm('Are you sure you want to clear all settings? This action cannot be undone.')) {
            $('#bnr_find_text').val('');
            $('#bnr_replace_text').val('');
            hidePreview();
            
            // Show success message
            var $message = $('#bnr-message');
            $message.removeClass('hidden bnr-error-message').addClass('bnr-success-message')
                   .html('<strong>Success!</strong> Settings cleared successfully!');
        }
    });
    
    // Real-time preview update
    $('#bnr_find_text, #bnr_replace_text').on('input', function() {
        var findText = $('#bnr_find_text').val().trim();
        var replaceText = $('#bnr_replace_text').val().trim();
        
        if (findText && replaceText) {
            updatePreview(findText, replaceText);
        } else {
            hidePreview();
        }
    });
    
    // Function to update preview
    function updatePreview(findText, replaceText) {
        var $preview = $('.bnr-preview');
        if ($preview.length === 0) {
            // Create preview if it doesn't exist
            $preview = $('<div class="bnr-preview"><h3 class="text-lg font-medium text-gray-800 mb-2">Preview</h3><p class="text-sm text-gray-600"></p><p class="mt-2 text-xs text-gray-500">This replacement will be applied to all posts, pages, and widgets on your frontend.</p></div>');
            $('#bnr-settings-form').after($preview);
        }
        
        $preview.find('p:first').html(
            '<span class="font-medium">' + escapeHtml(findText) + '</span> ' +
            '<span class="mx-2 text-gray-400">→</span> ' +
            '<span class="font-medium text-green-600">' + escapeHtml(replaceText) + '</span>'
        );
    }
    
    // Function to hide preview
    function hidePreview() {
        $('.bnr-preview').remove();
    }
    
    // Function to escape HTML
    function escapeHtml(text) {
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }
});
