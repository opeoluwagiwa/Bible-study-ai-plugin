<?php
if (!defined('ABSPATH')) exit;

class BibleStudyAI_CrawlerSettings {
    public function __construct() {
        add_action('admin_init', array($this, 'register_settings'));
    }

    public function register_settings() {
        add_settings_section(
            'bible_study_ai_crawler_section',
            'Content Crawler Settings',
            array($this, 'crawler_section_callback'),
            'bible-study-ai-settings'
        );

        add_settings_field(
            'use_site_content',
            'Use Website Content',
            array($this, 'use_site_content_callback'),
            'bible-study-ai-settings',
            'bible_study_ai_crawler_section'
        );

        register_setting('bible_study_ai_options', 'bible_study_ai_crawler_options');
    }

    public function crawler_section_callback() {
        echo '<p>Configure how the AI assistant uses your website content.</p>';
        
        // Add reindex button
        echo '<div class="reindex-content">';
        echo '<button type="button" class="button button-secondary" id="reindex-content">Reindex All Content</button>';
        echo '<span class="spinner"></span>';
        echo '<span class="reindex-status"></span>';
        echo '</div>';
    }

    public function use_site_content_callback() {
        $options = get_option('bible_study_ai_crawler_options');
        $checked = isset($options['use_site_content']) ? $options['use_site_content'] : '0';
        ?>
        <label>
            <input type="checkbox" 
                   name="bible_study_ai_crawler_options[use_site_content]" 
                   value="1" 
                   <?php checked('1', $checked); ?> />
            Include website content in AI responses
        </label>
        <?php
    }
}