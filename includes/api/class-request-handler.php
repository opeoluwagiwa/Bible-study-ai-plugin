<?php
if (!defined('ABSPATH')) exit;

class BibleStudyAI_RequestHandler {
    private $use_proxy = false;
    
    public function make_request($url, $headers, $body, $timeout = 30) {
        // Try direct request first
        $response = $this->send_request($url, $headers, $body, $timeout);
        
        // If direct request fails, try proxy
        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            $this->use_proxy = true;
            $response = $this->send_proxy_request($url, $headers, $body, $timeout);
        }
        
        return $response;
    }
    
    private function send_request($url, $headers, $body, $timeout) {
        return wp_remote_post($url, array(
            'headers' => $headers,
            'body' => json_encode($body),
            'timeout' => $timeout,
            'data_format' => 'body'
        ));
    }
    
    private function send_proxy_request($original_url, $headers, $body, $timeout) {
        $proxy_data = array(
            'target_url' => $original_url,
            'headers' => $headers,
            'body' => $body
        );
        
        return wp_remote_post(BibleStudyAI_APIConfig::PROXY_URL, array(
            'headers' => array('Content-Type' => 'application/json'),
            'body' => json_encode($proxy_data),
            'timeout' => $timeout,
            'data_format' => 'body'
        ));
    }
    
    public function is_using_proxy() {
        return $this->use_proxy;
    }
}