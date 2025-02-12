<?php
if (!defined('ABSPATH')) exit;

class BibleStudyAI_SessionViewer {
    public function __construct() {
        add_action('init', array($this, 'register_rewrite_rules'));
        add_filter('query_vars', array($this, 'register_query_vars'));
        add_action('template_redirect', array($this, 'handle_session_view'));
        add_action('wp_head', array($this, 'add_og_meta_tags'), 5);
    }

    public function register_rewrite_rules() {
        add_rewrite_rule(
            'bible-study/([^/]+)/?$',
            'index.php?bible_study_session=$matches[1]',
            'top'
        );
    }

    public function register_query_vars($vars) {
        $vars[] = 'bible_study_session';
        return $vars;
    }

    public function handle_session_view() {
        $session_id = get_query_var('bible_study_session');
        if (!$session_id) return;
        
        // Load the session viewer template
        include_once BIBLE_STUDY_AI_PLUGIN_DIR . 'templates/session-viewer.php';
        exit;
    }

    public function add_og_meta_tags() {
        // Only add meta tags on pages with our shortcode or session viewer
        global $post;
        if (!is_a($post, 'WP_Post') || 
            (!has_shortcode($post->post_content, 'bible_study_ai') && 
             !get_query_var('bible_study_session'))) {
            return;
        }

        $session_id = get_query_var('bible_study_session');
        $default_image = BIBLE_STUDY_AI_PLUGIN_URL . 'assets/images/bible-study-ai-share.jpg';
        
        // Default meta values
        $title = 'Bible Study AI';
        $description = 'Engage in meaningful Bible study discussions with AI assistance';
        $url = get_permalink();
        $image = $default_image;

        // If we have a session ID, try to get session-specific data
        if ($session_id) {
            $session_data = $this->get_session_data($session_id);
            if ($session_data) {
                $title = $session_data['title'];
                $description = $this->get_session_summary($session_data['messages']);
                $url = add_query_arg('session', $session_id, get_permalink());
            }
        }

        // Output meta tags
        ?>
        <!-- Open Graph Meta Tags -->
        <meta property="og:type" content="article" />
        <meta property="og:site_name" content="<?php echo esc_attr(get_bloginfo('name')); ?>" />
        <meta property="og:title" content="<?php echo esc_attr($title); ?>" />
        <meta property="og:description" content="<?php echo esc_attr($description); ?>" />
        <meta property="og:url" content="<?php echo esc_url($url); ?>" />
        <meta property="og:image" content="<?php echo esc_url($image); ?>" />
        <meta property="og:image:width" content="1200" />
        <meta property="og:image:height" content="630" />

        <!-- Twitter Card Meta Tags -->
        <meta name="twitter:card" content="summary_large_image" />
        <meta name="twitter:title" content="<?php echo esc_attr($title); ?>" />
        <meta name="twitter:description" content="<?php echo esc_attr($description); ?>" />
        <meta name="twitter:image" content="<?php echo esc_url($image); ?>" />
        <?php
    }

    private function get_session_data($session_id) {
        if (empty($session_id)) return null;

        // Get session data from transient first
        $session_data = get_transient('bsa_session_' . $session_id);
        if ($session_data !== false) {
            return $session_data;
        }

        // If no transient, try to get from database
        global $wpdb;
        $table_name = $wpdb->prefix . 'bible_study_ai_sessions';
        $session = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table_name} WHERE session_id = %s",
            $session_id
        ), ARRAY_A);

        if ($session) {
            // Cache the result for 1 hour
            set_transient('bsa_session_' . $session_id, $session, HOUR_IN_SECONDS);
            return $session;
        }

        return null;
    }

    private function get_session_summary($messages, $max_length = 200) {
        if (empty($messages)) {
            return 'Join this Bible study discussion and explore Scripture together.';
        }

        // Clean and combine messages
        $summary = '';
        foreach ($messages as $msg) {
            $content = strip_tags($msg['content']);
            $content = str_replace('AI Response:', '', $content);
            $summary .= trim($content) . ' ';
        }

        // Truncate and add ellipsis if needed
        if (mb_strlen($summary) > $max_length) {
            $summary = mb_substr($summary, 0, $max_length - 3) . '...';
        }

        return trim($summary);
    }
}

new BibleStudyAI_SessionViewer();