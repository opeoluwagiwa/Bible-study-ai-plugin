<?php
if (!defined('ABSPATH')) exit;

class BibleStudyAI_Templates {
    private $table_name = 'bible_study_ai_templates';

    public function __construct() {
        add_action('init', array($this, 'create_tables'));
        $this->maybe_insert_default_templates();
    }

    public function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}{$this->table_name} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            title varchar(255) NOT NULL,
            description text,
            prompt_template text NOT NULL,
            category varchar(50) NOT NULL,
            is_default tinyint(1) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    private function maybe_insert_default_templates() {
        global $wpdb;
        $count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}{$this->table_name} WHERE is_default = 1");
        
        if ($count == 0) {
            $this->insert_default_templates();
        }
    }

    private function insert_default_templates() {
        $defaults = array(
            array(
                'title' => 'Chapter Summary',
                'description' => 'Get a comprehensive summary of a Bible chapter',
                'prompt_template' => 'Provide a detailed summary of {{chapter}} including main themes, key verses, and historical context.',
                'category' => 'summary',
                'is_default' => 1
            ),
            array(
                'title' => 'Character Study',
                'description' => 'Analyze a biblical character',
                'prompt_template' => 'Analyze the character of {{person}} including their role, actions, and lessons from their life.',
                'category' => 'character',
                'is_default' => 1
            )
        );

        global $wpdb;
        foreach ($defaults as $template) {
            $wpdb->insert($wpdb->prefix . $this->table_name, $template);
        }
    }

    public function get_templates($category = null) {
        global $wpdb;
        $sql = "SELECT * FROM {$wpdb->prefix}{$this->table_name}";
        if ($category) {
            $sql .= $wpdb->prepare(" WHERE category = %s", $category);
        }
        return $wpdb->get_results($sql);
    }
}