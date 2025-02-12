<?php
if (!defined('ABSPATH')) exit;

class BibleStudyAI_ErrorHandler {
    public static function handle_api_error($response) {
        if (is_wp_error($response)) {
            return array(
                'error' => $response->get_error_message(),
                'code' => 'wp_error'
            );
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        $http_code = wp_remote_retrieve_response_code($response);

        if ($http_code !== 200) {
            return array(
                'error' => isset($body['error']['message']) ? $body['error']['message'] : 'Unknown error',
                'code' => $http_code
            );
        }

        return false;
    }

    public static function log_error($error, $context = array()) {
        error_log(sprintf(
            '[Bible Study AI] Error: %s | Context: %s',
            $error,
            json_encode($context)
        ));
    }
}