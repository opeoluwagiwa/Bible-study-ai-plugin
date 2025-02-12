jQuery(document).ready(function($) {
    // API Connection Test
    $('#test-api-connection').on('click', function() {
        const button = $(this);
        const spinner = button.next('.spinner');
        const result = $('#api-test-result');

        button.prop('disabled', true);
        spinner.addClass('is-active');
        result.html('');

        $.ajax({
            url: bibleStudyAIAdmin.ajaxurl,
            type: 'POST',
            data: {
                action: 'bible_study_ai_test_connection',
                nonce: bibleStudyAIAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    result.html('<span style="color: green;">✓ Connection successful!</span>');
                } else {
                    result.html('<span style="color: red;">✗ ' + response.data.message + '</span>');
                }
            },
            error: function() {
                result.html('<span style="color: red;">✗ Connection failed</span>');
            },
            complete: function() {
                button.prop('disabled', false);
                spinner.removeClass('is-active');
            }
        });
    });

    // Content Training
    $('#start-content-training').on('click', function() {
        const button = $(this);
        const spinner = button.next('.spinner');
        const status = $('#training-status');

        button.prop('disabled', true);
        spinner.addClass('is-active');
        status.html('Starting content indexing...');

        $.ajax({
            url: bibleStudyAIAdmin.ajaxurl,
            type: 'POST',
            data: {
                action: 'bible_study_ai_reindex',
                nonce: bibleStudyAIAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    status.html('<span style="color: green;">✓ Successfully indexed ' + response.data.count + ' items</span>');
                } else {
                    status.html('<span style="color: red;">✗ ' + response.data.message + '</span>');
                }
            },
            error: function() {
                status.html('<span style="color: red;">✗ Indexing failed</span>');
            },
            complete: function() {
                button.prop('disabled', false);
                spinner.removeClass('is-active');
            }
        });
    });
});