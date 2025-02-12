<?php
if (!defined('ABSPATH')) exit;

class BibleStudyAI_Shortcodes {
    public function __construct() {
        add_shortcode('bible_study_ai', array($this, 'render_bible_study'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
    }

    public function enqueue_assets() {
        global $post;
        if (is_a($post, 'WP_Post') && has_shortcode($post->post_content, 'bible_study_ai')) {
            // Enqueue Font Awesome
            wp_enqueue_style(
                'font-awesome',
                'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css',
                array(),
                '6.5.1'
            );

            wp_enqueue_style(
                'bible-study-ai',
                BIBLE_STUDY_AI_PLUGIN_URL . 'assets/css/bible-study-ai.css',
                array('font-awesome'),
                BIBLE_STUDY_AI_VERSION
            );

            wp_enqueue_script(
                'bible-study-ai',
                BIBLE_STUDY_AI_PLUGIN_URL . 'assets/js/bible-study-ai.js',
                array('jquery'),
                BIBLE_STUDY_AI_VERSION,
                true
            );

            // Add current page URL for sharing
            $current_url = add_query_arg(array(), get_permalink());
            
            wp_localize_script('bible-study-ai', 'bibleStudyAI', array(
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('bible_study_ai_nonce'),
                'currentUrl' => $current_url
            ));
        }
    }

    public function render_bible_study($atts) {
        $options = get_option('bible_study_ai_options');
        if (empty($options['api_key'])) {
            return '<div class="bsa-error">Please configure the Bible Study AI plugin settings first.</div>';
        }

        ob_start();
        ?>
        <div id="bible-study-ai-root" class="bsa-container">
            <div class="bsa-flex bsa-min-h-screen bsa-bg-gray-100">
                <!-- Sessions Sidebar -->
                <div class="bsa-w-64 bsa-bg-gray-50 bsa-p-4 bsa-border-r">
                    <h2 class="bsa-text-lg bsa-font-semibold bsa-mb-4">Study Sessions</h2>
                    <div id="bsa-sessions-list" class="bsa-space-y-2"></div>
                </div>
                
                <!-- Main Chat Area -->
                <div class="bsa-flex-1 bsa-p-8">
                    <div class="bsa-max-w-2xl bsa-mx-auto">
                        <h1 class="bsa-text-3xl bsa-font-bold bsa-text-gray-900 bsa-mb-6">Bible Study Assistant</h1>
                        
                        <div class="bsa-bg-white bsa-rounded-lg bsa-shadow-lg bsa-overflow-hidden">
                            <!-- Session Title -->
                            <div class="bsa-p-4 bsa-border-b">
                                <input 
                                    id="bsa-title"
                                    type="text" 
                                    placeholder="Session Title" 
                                    class="bsa-w-full bsa-px-4 bsa-py-2 bsa-text-xl bsa-font-semibold bsa-border-0 focus:bsa-ring-0 focus:bsa-outline-none"
                                />
                            </div>

                            <!-- Chat Messages -->
                            <div id="bsa-chat-area" class="bsa-h-96 bsa-overflow-y-auto bsa-p-4 bsa-space-y-4"></div>

                            <!-- Share Buttons -->
                            <div id="bsa-share-buttons" class="bsa-hidden bsa-p-4 bsa-border-t">
                                <div class="bsa-flex bsa-gap-2 bsa-justify-end">
                                    <button class="bsa-share-btn bsa-twitter" title="Share on X">
                                        <i class="fa-brands fa-x-twitter"></i>
                                    </button>
                                    <button class="bsa-share-btn bsa-linkedin" title="Share on LinkedIn">
                                        <i class="fa-brands fa-linkedin"></i>
                                    </button>
                                    <button class="bsa-share-btn bsa-facebook" title="Share on Facebook">
                                        <i class="fa-brands fa-facebook-f"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Input Area -->
                            <div class="bsa-p-4 bsa-border-t bsa-bg-gray-50">
                                <div class="bsa-flex bsa-gap-4">
                                    <textarea
                                        id="bsa-input"
                                        placeholder="Type your message..."
                                        class="bsa-flex-1 bsa-min-h-[44px] bsa-p-3 bsa-border bsa-rounded-lg focus:bsa-ring-2 focus:bsa-ring-blue-500 bsa-resize-none"
                                        rows="1"
                                    ></textarea>
                                    <button 
                                        id="bsa-send"
                                        class="bsa-px-6 bsa-py-2 bsa-bg-blue-600 bsa-text-white bsa-rounded-lg hover:bsa-bg-blue-700 bsa-transition-colors"
                                    >
                                        Send
                                    </button>
                                </div>
                                <div class="bsa-mt-2 bsa-flex bsa-justify-end bsa-gap-2">
                                    <button 
                                        id="bsa-save-session"
                                        class="bsa-px-4 bsa-py-2 bsa-bg-green-600 bsa-text-white bsa-rounded-lg hover:bsa-bg-green-700 bsa-transition-colors"
                                    >
                                        Save Session
                                    </button>
                                    <button 
                                        id="bsa-new-session"
                                        class="bsa-px-4 bsa-py-2 bsa-bg-blue-600 bsa-text-white bsa-rounded-lg hover:bsa-bg-blue-700 bsa-transition-colors"
                                    >
                                        New Session
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

new BibleStudyAI_Shortcodes();