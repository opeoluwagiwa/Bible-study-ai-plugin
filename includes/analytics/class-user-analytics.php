<?php
if (!defined('ABSPATH')) exit;

class BibleStudyAI_UserAnalytics {
    private $table_name = 'bible_study_ai_analytics';

    public function __construct() {
        add_action('init', array($this, 'create_tables'));
    }

    public function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}{$this->table_name} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            session_count int DEFAULT 0,
            total_study_time int DEFAULT 0,
            verses_studied text,
            last_session datetime,
            study_streak int DEFAULT 0,
            PRIMARY KEY (id),
            UNIQUE KEY user_id (user_id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    public function track_session($user_id, $duration, $verses) {
        global $wpdb;
        
        // Update or create user analytics
        $data = array(
            'user_id' => $user_id,
            'session_count' => 1,
            'total_study_time' => $duration,
            'verses_studied' => json_encode($verses),
            'last_session' => current_time('mysql')
        );

        $wpdb->replace(
            $wpdb->prefix . $this->table_name,
            $data,
            array('%d', '%d', '%d', '%s', '%s')
        );

        $this->update_streak($user_id);
    }

    private function update_streak($user_id) {
        global $wpdb;
        $analytics = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}{$this->table_name} WHERE user_id = %d",
            $user_id
        ));

        if (!$analytics) return;

        $last_session = new DateTime($analytics->last_session);
        $today = new DateTime();
        $diff = $today->diff($last_session);

        if ($diff->days == 1) {
            $wpdb->update(
                $wpdb->prefix . $this->table_name,
                array('study_streak' => $analytics->study_streak + 1),
                array('user_id' => $user_id)
            );
        } elseif ($diff->days > 1) {
            $wpdb->update(
                $wpdb->prefix . $this->table_name,
                array('study_streak' => 0),
                array('user_id' => $user_id)
            );
        }
    }

    public function get_user_stats($user_id) {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}{$this->table_name} WHERE user_id = %d",
            $user_id
        ));
    }
}