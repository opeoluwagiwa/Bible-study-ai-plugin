<?php
if (!defined('ABSPATH')) exit;

class BibleStudyAI_ContentCrawler {
    private $content_table = 'bible_study_ai_content';

    public function __construct() {
        register_activation_hook(BIBLE_STUDY_AI_PLUGIN_FILE, array($this, 'create_tables'));
        add_action('save_post', array($this, 'index_post'), 10, 3);
        add_action('delete_post', array($this, 'remove_post'));
    }

    public function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}{$this->content_table} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            post_id bigint(20) NOT NULL,
            content longtext NOT NULL,
            embedding_vector longtext,
            last_updated datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY post_id (post_id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    public function index_post($post_id, $post, $update) {
        if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
            return;
        }

        global $wpdb;
        $content = $this->extract_post_content($post);
        
        $wpdb->replace(
            $wpdb->prefix . $this->content_table,
            array(
                'post_id' => $post_id,
                'content' => $content,
                'last_updated' => current_time('mysql')
            ),
            array('%d', '%s', '%s')
        );
    }

    public function remove_post($post_id) {
        global $wpdb;
        $wpdb->delete(
            $wpdb->prefix . $this->content_table,
            array('post_id' => $post_id),
            array('%d')
        );
    }

    private function extract_post_content($post) {
        $content = $post->post_title . "\n\n";
        $content .= strip_tags(wp_strip_all_tags($post->post_content));
        return $content;
    }

    public function search_relevant_content($query, $limit = 5) {
        global $wpdb;
        
        // Simple keyword-based search for now
        $sql = $wpdb->prepare(
            "SELECT content FROM {$wpdb->prefix}{$this->content_table} 
            WHERE MATCH(content) AGAINST(%s IN NATURAL LANGUAGE MODE) 
            LIMIT %d",
            $query,
            $limit
        );

        return $wpdb->get_col($sql);
    }

    public function index_all_content() {
        $posts = get_posts(array(
            'post_type' => 'any',
            'posts_per_page' => -1,
            'post_status' => 'publish'
        ));

        foreach ($posts as $post) {
            $this->index_post($post->ID, $post, false);
        }

        return count($posts);
    }
}