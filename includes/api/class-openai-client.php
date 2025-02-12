<?php
if (!defined('ABSPATH')) exit;

class BibleStudyAI_OpenAIClient {
    private $api_key;
    private $config;

    public function __construct($api_key) {
        $this->api_key = $api_key;
        $this->config = BibleStudyAI_APIConfig::get_api_config('openai');
    }

    public function generate_response($prompt) {
        $headers = array(
            'Authorization' => 'Bearer ' . $this->api_key,
            'Content-Type' => 'application/json'
        );

        $body = array(
            'model' => $this->config['model'],
            'messages' => array(
                array(
                    'role' => 'system',
                    'content' => $prompt['system']
                ),
                array(
                    'role' => 'user',
                    'content' => $prompt['user']
                )
            ),
            'temperature' => 0.7,
            'max_tokens' => 2000,
            'presence_penalty' => 0.6,
            'frequency_penalty' => 0.5
        );

        try {
            $response = wp_remote_post($this->config['url'], array(
                'headers' => $headers,
                'body' => json_encode($body),
                'timeout' => 60,
                'data_format' => 'body'
            ));

            if (is_wp_error($response)) {
                throw new Exception($response->get_error_message());
            }

            $response_code = wp_remote_retrieve_response_code($response);
            $response_body = json_decode(wp_remote_retrieve_body($response), true);

            if ($response_code !== 200) {
                $error_message = isset($response_body['error']['message']) 
                    ? $response_body['error']['message'] 
                    : 'Unknown error occurred';
                throw new Exception($error_message);
            }

            if (empty($response_body['choices'][0]['message']['content'])) {
                throw new Exception('No response content received from AI');
            }

            return array(
                'response' => $response_body['choices'][0]['message']['content'],
                'usage' => isset($response_body['usage']) ? $response_body['usage'] : null
            );

        } catch (Exception $e) {
            error_log('Bible Study AI - OpenAI Error: ' . $e->getMessage());
            return array(
                'error' => $e->getMessage()
            );
        }
    }
}