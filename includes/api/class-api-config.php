<?php
if (!defined('ABSPATH')) exit;

class BibleStudyAI_APIConfig {
    const PROXY_URL = 'https://your-proxy-domain.com/api/proxy';
    
    public static function get_api_config($provider = 'openai') {
        $configs = array(
            'openai' => array(
                'url' => 'https://api.openai.com/v1/chat/completions',
                'model' => 'gpt-3.5-turbo',
                'fallback_url' => self::PROXY_URL . '/openai'
            ),
            'perplexity' => array(
                'url' => 'https://api.perplexity.ai/chat/completions',
                'model' => 'pplx-7b-chat',
                'fallback_url' => self::PROXY_URL . '/perplexity'
            )
        );
        
        return isset($configs[$provider]) ? $configs[$provider] : $configs['openai'];
    }
}