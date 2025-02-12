<?php
if (!defined('ABSPATH')) exit;

class BibleStudyAI_ResponseFormatter {
    public static function format_ai_response($response_data) {
        if (isset($response_data['error'])) {
            return array(
                'success' => false,
                'message' => $response_data['error']
            );
        }

        return array(
            'success' => true,
            'data' => array(
                'response' => $response_data['response'],
                'timestamp' => current_time('mysql')
            )
        );
    }
}