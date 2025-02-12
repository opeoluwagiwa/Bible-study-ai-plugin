<?php
if (!defined('ABSPATH')) exit;

class BibleStudyAI_APITest {
    public function __construct() {
        add_action('wp_ajax_bible_study_ai_test_connection', array($this, 'test_connection'));
    }

    public function test_connection() {
        check_ajax_referer('bible_study_ai_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Unauthorized'));
        }

        $options = get_option('bible_study_ai_options');
        
        if (empty($options['api_key'])) {
            wp_send_json_error(array('message' => 'API key is not set'));
        }

        try {
            $response = wp_remote_post('https://api.openai.com/v1/chat/completions', array(
                'headers' => array(
                    'Authorization' => 'Bearer ' . $options['api_key'],
                    'Content-Type' => 'application/json'
                ),
                'body' => json_encode(array(
                    'model' => 'gpt-3.5-turbo',
                    'messages' => array(
                        array(
                            'role' => 'user',
                            'content' => 'Test connection'
                        )
                    ),
                    'max_tokens' => 5
                )),
                'timeout' => 15
            ));

            if (is_wp_error($response)) {
                wp_send_json_error(array('message' => $response->get_error_message()));
            }

            $body = json_decode(wp_remote_retrieve_body($response), true);
            $status = wp_remote_retrieve_response_code($response);

            if ($status !== 200) {
                $error = isset($body['error']['message']) ? $body['error']['message'] : 'Unknown error';
                wp_send_json_error(array('message' => $error));
            }

            wp_send_json_success(array('message' => 'Connection successful'));
        } catch (Exception $e) {
            wp_send_json_error(array('message' => 'Connection error: ' . $e->getMessage()));
        }
    }
}

new BibleStudyAI_APITest();