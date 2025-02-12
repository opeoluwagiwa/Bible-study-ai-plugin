<?php
if (!defined('ABSPATH')) exit;

class BibleStudyAI_ChatHistory {
    private $table_name = 'bible_study_ai_chat_history';

    public function __construct() {
        add_action('init', array($this, 'create_tables'));
    }

    public function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}{$this->table_name} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            session_id bigint(20) NOT NULL,
            user_id bigint(20) NOT NULL,
            message text NOT NULL,
            role varchar(20) NOT NULL,
            timestamp datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY session_id (session_id),
            KEY user_id (user_id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    public function add_message($session_id, $user_id, $message, $role = 'user') {
        global $wpdb;
        return $wpdb->insert(
            $wpdb->prefix . $this->table_name,
            array(
                'session_id' => $session_id,
                'user_id' => $user_id,
                'message' => $message,
                'role' => $role
            ),
            array('%d', '%d', '%s', '%s')
        );
    }

    public function get_session_history($session_id) {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}{$this->table_name} 
            WHERE session_id = %d 
            ORDER BY timestamp ASC",
            $session_id
        ));
    }
}