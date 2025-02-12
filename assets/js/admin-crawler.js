jQuery(document).ready(function($) {
    $('#reindex-content').on('click', function() {
        const button = $(this);
        const spinner = button.next('.spinner');
        const status = $('.reindex-status');

        button.prop('disabled', true);
        spinner.addClass('is-active');
        status.text('Indexing content...');

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'bible_study_ai_reindex',
                nonce: bibleStudyAIAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    status.text(`Successfully indexed ${response.data.count} items.`);
                } else {
                    status.text('Error: ' + response.data.message);
                }
            },
            error: function() {
                status.text('Error occurred while indexing content.');
            },
            complete: function() {
                button.prop('disabled', false);
                spinner.removeClass('is-active');
            }
        });
    });
});