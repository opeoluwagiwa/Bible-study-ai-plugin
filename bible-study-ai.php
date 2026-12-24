<?php
/**
 * Plugin Name:       Bible Study AI
 * Plugin URI:        https://github.com/opeoluwagiwa/Bible-study-ai-plugin
 * Description:       A Bible study assistant that looks up real passages before it answers and checks every verse it cites. Works with any AI provider connected to WordPress.
 * Version:           2.0.0
 * Requires at least: 7.0
 * Requires PHP:      8.1
 * Author:            Opeoluwa Giwa
 * Author URI:        https://github.com/opeoluwagiwa
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bible-study-ai
 *
 * @package BibleStudyAI
 */

namespace BibleStudyAI;

defined( 'ABSPATH' ) || exit;

const VERSION     = '2.0.0';
const PLUGIN_FILE = __FILE__;

spl_autoload_register(
	static function ( string $class_name ): void {
		if ( str_starts_with( $class_name, __NAMESPACE__ . '\\' ) ) {
			$file = __DIR__ . '/src/' . substr( $class_name, strlen( __NAMESPACE__ ) + 1 ) . '.php';
			if ( is_readable( $file ) ) {
				require $file;
			}
		}
	}
);

register_activation_hook( __FILE__, array( Plugin::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Plugin::class, 'deactivate' ) );
add_action( 'plugins_loaded', array( Plugin::class, 'boot' ) );
