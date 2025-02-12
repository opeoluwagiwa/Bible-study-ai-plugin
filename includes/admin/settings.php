<?php
if (!defined('ABSPATH')) exit;

class BibleStudyAI_Settings {
    private $options;
    private $option_name = 'bible_study_ai_options';
    private $page_slug = 'bible-study-ai-settings';

    public function __construct() {
        add_action('admin_menu', array($this, 'add_plugin_page'));
        add_action('admin_init', array($this, 'page_init'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
    }

    public function enqueue_admin_scripts($hook) {
        if ($hook !== 'toplevel_page_' . $this->page_slug) return;

        wp_enqueue_script(
            'bible-study-ai-admin',
            BIBLE_STUDY_AI_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            BIBLE_STUDY_AI_VERSION,
            true
        );

        wp_localize_script('bible-study-ai-admin', 'bibleStudyAIAdmin', array(
            'nonce' => wp_create_nonce('bible_study_ai_admin_nonce'),
            'ajaxurl' => admin_url('admin-ajax.php')
        ));
    }

    public function add_plugin_page() {
        add_menu_page(
            'Bible Study AI',
            'Bible Study AI',
            'manage_options',
            $this->page_slug,
            array($this, 'create_admin_page'),
            'dashicons-book-alt'
        );
    }

    public function create_admin_page() {
        $this->options = get_option($this->option_name);
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <form method="post" action="options.php">
                <?php
                settings_fields('bible_study_ai_option_group');
                do_settings_sections($this->page_slug);
                ?>
                
                <div class="api-test-section" style="margin: 20px 0;">
                    <button type="button" id="test-api-connection" class="button button-secondary">
                        Test API Connection
                    </button>
                    <span class="spinner" style="float: none; margin-left: 10px;"></span>
                    <span id="api-test-result" style="margin-left: 10px;"></span>
                </div>

                <?php submit_button(); ?>
            </form>

            <div class="content-training-section">
                <h2>Website Content Training</h2>
                <p>Train the AI assistant with your website's content to provide more relevant responses.</p>
                
                <div class="training-controls">
                    <button type="button" id="start-content-training" class="button button-primary">
                        Start Content Training
                    </button>
                    <span class="spinner" style="float: none; margin-left: 10px;"></span>
                    <span id="training-status"></span>
                </div>
            </div>
        </div>
        <?php
    }

    public function page_init() {
        register_setting(
            'bible_study_ai_option_group',
            $this->option_name,
            array($this, 'sanitize')
        );

        add_settings_section(
            'bible_study_ai_setting_section',
            'API Settings',
            array($this, 'section_info'),
            $this->page_slug
        );

        add_settings_field(
            'api_key',
            'OpenAI API Key',
            array($this, 'api_key_callback'),
            $this->page_slug,
            'bible_study_ai_setting_section'
        );

        add_settings_field(
            'ai_personality',
            'AI Personality',
            array($this, 'ai_personality_callback'),
            $this->page_slug,
            'bible_study_ai_setting_section'
        );
    }

    public function sanitize($input) {
        $new_input = array();
        
        if (isset($input['api_key'])) {
            $new_input['api_key'] = sanitize_text_field($input['api_key']);
        }

        if (isset($input['ai_personality'])) {
            $new_input['ai_personality'] = sanitize_text_field($input['ai_personality']);
        }

        return $new_input;
    }

    public function section_info() {
        echo 'Configure your Bible Study AI settings below:';
    }

    public function api_key_callback() {
        $value = isset($this->options['api_key']) ? $this->options['api_key'] : '';
        ?>
        <input type="password" 
               size="40" 
               name="<?php echo esc_attr($this->option_name); ?>[api_key]" 
               value="<?php echo esc_attr($value); ?>" />
        <p class="description">Enter your OpenAI API key. You can find this in your <a href="https://platform.openai.com/api-keys" target="_blank" rel="noopener noreferrer">OpenAI dashboard</a>.</p>
        <?php
    }

    public function ai_personality_callback() {
        $value = isset($this->options['ai_personality']) ? $this->options['ai_personality'] : 'teacher';
        ?>
        <select name="<?php echo esc_attr($this->option_name); ?>[ai_personality]">
            <option value="teacher" <?php selected($value, 'teacher'); ?>>Biblical Teacher</option>
            <option value="scholar" <?php selected($value, 'scholar'); ?>>Biblical Scholar</option>
            <option value="pastor" <?php selected($value, 'pastor'); ?>>Pastor</option>
            <option value="study_partner" <?php selected($value, 'study_partner'); ?>>Study Partner</option>
        </select>
        <p class="description">Choose how you want the AI to interact with users.</p>
        <?php
    }
}

if (is_admin()) {
    new BibleStudyAI_Settings();
}