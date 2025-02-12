<?php
/**
 * Plugin Name: Bible Study AI
 * Plugin URI: https://example.com/bible-study-ai
 * Description: AI-powered Bible study assistant with content-aware responses and study tracking
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://example.com
 * Text Domain: bible-study-ai
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) exit;

define('BIBLE_STUDY_AI_VERSION', '1.0.0');
define('BIBLE_STUDY_AI_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('BIBLE_STUDY_AI_PLUGIN_URL', plugin_dir_url(__FILE__));
define('BIBLE_STUDY_AI_PLUGIN_FILE', __FILE__);

class BibleStudyAI {
    private static $instance = null;
    private $feedback_table = 'bible_study_ai_feedback';
    private $conversation_table = 'bible_study_ai_conversations';

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        $this->includes();
        $this->init_hooks();
    }

    public function activate() {
        // Create necessary database tables
        $chat_history = new BibleStudyAI_ChatHistory();
        $chat_history->create_tables();

        $user_analytics = new BibleStudyAI_UserAnalytics();
        $user_analytics->create_tables();

        $content_crawler = new BibleStudyAI_ContentCrawler();
        $content_crawler->create_tables();

        $study_templates = new BibleStudyAI_Templates();
        $study_templates->create_tables();

        // Create feedback and conversation tables
        $this->create_feedback_table();
        $this->create_conversation_table();
    }

    private function create_feedback_table() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        $table_name = $wpdb->prefix . $this->feedback_table;

        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            content text NOT NULL,
            feedback varchar(10) NOT NULL,
            user_id bigint(20) NOT NULL,
            session_id varchar(50) DEFAULT NULL,
            message_id varchar(50) DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY feedback (feedback),
            KEY session_id (session_id),
            KEY message_id (message_id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    private function create_conversation_table() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        $table_name = $wpdb->prefix . $this->conversation_table;

        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            session_id varchar(50) NOT NULL,
            user_id bigint(20) NOT NULL,
            message_count int DEFAULT 1,
            last_message_at datetime DEFAULT CURRENT_TIMESTAMP,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY session_id (session_id),
            KEY user_id (user_id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    private function includes() {
        // Core classes
        require_once BIBLE_STUDY_AI_PLUGIN_DIR . 'includes/utils/class-error-handler.php';
        require_once BIBLE_STUDY_AI_PLUGIN_DIR . 'includes/utils/class-response-formatter.php';
        
        // API related
        require_once BIBLE_STUDY_AI_PLUGIN_DIR . 'includes/api/class-api-config.php';
        require_once BIBLE_STUDY_AI_PLUGIN_DIR . 'includes/api/class-request-handler.php';
        require_once BIBLE_STUDY_AI_PLUGIN_DIR . 'includes/api/class-openai-client.php';
        require_once BIBLE_STUDY_AI_PLUGIN_DIR . 'includes/api/class-ai-handler.php';
        require_once BIBLE_STUDY_AI_PLUGIN_DIR . 'includes/api/class-api-test.php';
        
        // Admin
        require_once BIBLE_STUDY_AI_PLUGIN_DIR . 'includes/admin/settings.php';
        require_once BIBLE_STUDY_AI_PLUGIN_DIR . 'includes/admin/class-crawler-settings.php';
        
        // Features
        require_once BIBLE_STUDY_AI_PLUGIN_DIR . 'includes/bible/class-verse-detector.php';
        require_once BIBLE_STUDY_AI_PLUGIN_DIR . 'includes/chat/class-chat-history.php';
        require_once BIBLE_STUDY_AI_PLUGIN_DIR . 'includes/analytics/class-user-analytics.php';
        require_once BIBLE_STUDY_AI_PLUGIN_DIR . 'includes/export/class-session-exporter.php';
        require_once BIBLE_STUDY_AI_PLUGIN_DIR . 'includes/templates/class-study-templates.php';
        require_once BIBLE_STUDY_AI_PLUGIN_DIR . 'includes/crawler/class-content-crawler.php';
        require_once BIBLE_STUDY_AI_PLUGIN_DIR . 'includes/frontend/shortcodes.php';
    }

    private function init_hooks() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_ajax_bible_study_ai_request', array($this, 'handle_ai_request'));
        add_action('wp_ajax_bible_study_ai_feedback', array($this, 'handle_feedback'));
        add_action('wp_ajax_bible_study_ai_reindex', array($this, 'handle_reindex'));
    }

    public function enqueue_scripts() {
        // Enqueue Font Awesome for icons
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

        wp_localize_script('bible-study-ai', 'bibleStudyAI', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('bible_study_ai_nonce')
        ));
    }

    public function enqueue_admin_scripts($hook) {
        if ('settings_page_bible-study-ai-settings' !== $hook) {
            return;
        }

        wp_enqueue_script(
            'bible-study-ai-admin',
            BIBLE_STUDY_AI_PLUGIN_URL . 'assets/js/admin-crawler.js',
            array('jquery'),
            BIBLE_STUDY_AI_VERSION,
            true
        );

        wp_localize_script('bible-study-ai-admin', 'bibleStudyAIAdmin', array(
            'nonce' => wp_create_nonce('bible_study_ai_admin_nonce')
        ));
    }

    public function handle_ai_request() {
        check_ajax_referer('bible_study_ai_nonce', 'nonce');
        
        $prompt = sanitize_textarea_field($_POST['prompt']);
        $session_id = isset($_POST['session_id']) ? sanitize_text_field($_POST['session_id']) : null;
        $is_followup = false;

        if (empty($prompt)) {
            wp_send_json_error(array('message' => 'Prompt is required'));
        }

        // Check if this is a follow-up question
        if ($session_id) {
            global $wpdb;
            $table_name = $wpdb->prefix . $this->conversation_table;
            $conversation = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $table_name WHERE session_id = %s",
                $session_id
            ));

            if ($conversation) {
                $is_followup = true;
                // Update conversation
                $wpdb->update(
                    $table_name,
                    array(
                        'message_count' => $conversation->message_count + 1,
                        'last_message_at' => current_time('mysql')
                    ),
                    array('session_id' => $session_id)
                );
            } else {
                // New conversation
                $wpdb->insert(
                    $table_name,
                    array(
                        'session_id' => $session_id,
                        'user_id' => get_current_user_id(),
                        'created_at' => current_time('mysql'),
                        'last_message_at' => current_time('mysql')
                    )
                );
            }
        }

        $ai_handler = new BibleStudyAI_Handler();
        $response = $ai_handler->get_ai_response($prompt, $is_followup);
        
        if (isset($response['error'])) {
            wp_send_json_error($response);
        }
        
        wp_send_json_success($response);
    }

    public function handle_feedback() {
        check_ajax_referer('bible_study_ai_nonce', 'nonce');
        
        $feedback = sanitize_text_field($_POST['feedback']);
        $content = sanitize_textarea_field($_POST['content']);
        $session_id = isset($_POST['session_id']) ? sanitize_text_field($_POST['session_id']) : null;
        $message_id = isset($_POST['message_id']) ? sanitize_text_field($_POST['message_id']) : null;
        
        if (empty($feedback) || empty($content)) {
            wp_send_json_error(array('message' => 'Missing required fields'));
        }

        if (!in_array($feedback, array('up', 'down'))) {
            wp_send_json_error(array('message' => 'Invalid feedback type'));
        }
        
        // Store feedback in database
        global $wpdb;
        $table_name = $wpdb->prefix . $this->feedback_table;
        
        $result = $wpdb->insert(
            $table_name,
            array(
                'content' => $content,
                'feedback' => $feedback,
                'user_id' => get_current_user_id(),
                'session_id' => $session_id,
                'message_id' => $message_id,
                'created_at' => current_time('mysql')
            ),
            array('%s', '%s', '%d', '%s', '%s', '%s')
        );
        
        if ($result) {
            wp_send_json_success();
        } else {
            wp_send_json_error(array('message' => 'Error saving feedback'));
        }
    }

    public function handle_reindex() {
        check_ajax_referer('bible_study_ai_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Unauthorized'));
        }

        $crawler = new BibleStudyAI_ContentCrawler();
        $count = $crawler->index_all_content();
        
        wp_send_json_success(array('count' => $count));
    }
}

// Initialize the plugin
function bible_study_ai() {
    return BibleStudyAI::get_instance();
}

add_action('plugins_loaded', 'bible_study_ai');