jQuery(document).ready(function($) {
    'use strict';

    // Gerar API Key
    $('#carz-generate-api-key').on('click', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        var originalText = $button.text();
        
        $button.text(carzApiAdmin.strings.generating).prop('disabled', true);

        $.ajax({
            url: carzApiAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'carz_generate_api_key',
                nonce: carzApiAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    $('#carz_api_key').val(response.data.api_key);
                    alert(carzApiAdmin.strings.key_generated);
                } else {
                    alert(response.data.message || carzApiAdmin.strings.error);
                }
            },
            error: function() {
                alert(carzApiAdmin.strings.error);
            },
            complete: function() {
                $button.text(originalText).prop('disabled', false);
            }
        });
    });

    // Flush rewrite rules
    $('#carz-flush-rewrite').on('click', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        var originalText = $button.text();
        
        $button.text(carzApiAdmin.strings.flushing).prop('disabled', true);

        $.ajax({
            url: carzApiAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'carz_test_endpoint',
                nonce: carzApiAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    alert(carzApiAdmin.strings.flushed_success);
                } else {
                    alert(response.data.message || carzApiAdmin.strings.error);
                }
            },
            error: function() {
                alert(carzApiAdmin.strings.error);
            },
            complete: function() {
                $button.text(originalText).prop('disabled', false);
            }
        });
    });
});
