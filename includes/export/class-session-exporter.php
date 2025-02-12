<?php
if (!defined('ABSPATH')) exit;

class BibleStudyAI_SessionExporter {
    public function export_session($session_id) {
        $session = $this->get_session_data($session_id);
        
        $export_data = array(
            'version' => BIBLE_STUDY_AI_VERSION,
            'session' => $session,
            'exported_at' => current_time('mysql')
        );

        return wp_json_encode($export_data);
    }

    public function import_session($json_data) {
        $data = json_decode($json_data, true);
        if (!$this->validate_import_data($data)) {
            return new WP_Error('invalid_import', 'Invalid import data format');
        }

        return $this->save_session($data['session']);
    }

    private function validate_import_data($data) {
        return isset($data['version']) && isset($data['session']);
    }

    private function get_session_data($session_id) {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}bible_study_ai_sessions WHERE id = %d",
            $session_id
        ));
    }

    private function save_session($session_data) {
        global $wpdb;
        return $wpdb->insert(
            "{$wpdb->prefix}bible_study_ai_sessions",
            $session_data
        );
    }
}