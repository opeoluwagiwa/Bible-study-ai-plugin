<?php
if (!defined('ABSPATH')) exit;

get_header();
?>

<div class="bsa-container bsa-max-w-4xl bsa-mx-auto bsa-py-8 bsa-px-4">
    <div id="bsa-session-viewer" class="bsa-bg-white bsa-rounded-lg bsa-shadow-lg bsa-overflow-hidden">
        <div class="bsa-p-6">
            <h1 id="session-title" class="bsa-text-2xl bsa-font-bold bsa-mb-4"></h1>
            <div id="session-content" class="bsa-space-y-4"></div>
        </div>
        
        <div class="bsa-p-4 bsa-bg-gray-50 bsa-border-t">
            <p class="bsa-text-center">
                Want to start your own Bible study session? 
                <a href="<?php echo esc_url(home_url('/bible-study')); ?>" class="bsa-text-blue-600 hover:bsa-underline">
                    Click here to begin
                </a>
            </p>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const sessionId = '<?php echo esc_js(get_query_var('bible_study_session')); ?>';
    const sessionManager = new SessionManager();
    const session = sessionManager.getById(sessionId);

    if (session) {
        document.getElementById('session-title').textContent = session.title;
        const content = document.getElementById('session-content');
        
        session.messages.forEach(msg => {
            const messageEl = document.createElement('div');
            messageEl.className = `bsa-message ${msg.type === 'user' ? 'bsa-message-user' : 'bsa-message-ai'}`;
            messageEl.textContent = msg.content;
            content.appendChild(messageEl);
        });
    } else {
        document.getElementById('session-title').textContent = 'Session Not Found';
        document.getElementById('session-content').innerHTML = `
            <div class="bsa-text-center bsa-text-gray-500 bsa-py-8">
                This session may have expired or been deleted.
            </div>
        `;
    }
});
</script>

<?php get_footer(); ?>