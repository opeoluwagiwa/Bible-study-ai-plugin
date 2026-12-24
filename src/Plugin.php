<?php
/**
 * Wires the plugin into WordPress.
 *
 * @package BibleStudyAI
 */

namespace BibleStudyAI;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	private const CLEANUP_HOOK = 'bible_study_ai_cleanup';

	public static function boot(): void {
		if ( get_option( 'bible_study_ai_db_version' ) !== Sessions::DB_VERSION ) {
			self::activate();
		}

		add_action( 'init', array( self::class, 'register_block' ) );
		add_action( 'rest_api_init', array( new Rest(), 'register_routes' ) );
		add_action( 'wp_abilities_api_categories_init', array( Abilities::class, 'register_category' ) );
		add_action( 'wp_abilities_api_init', array( Abilities::class, 'register' ) );
		add_action( self::CLEANUP_HOOK, array( Sessions::class, 'delete_expired_guest_sessions' ) );
		add_action( 'deleted_user', array( Sessions::class, 'delete_for_user' ) );
		add_filter( 'wp_robots', array( self::class, 'hide_shared_studies' ) );
		add_shortcode( 'bible_study_ai', array( self::class, 'render' ) );

		Privacy::register();
		if ( is_admin() ) {
			Settings::register();
		}
	}

	public static function activate(): void {
		Sessions::install();
		if ( ! wp_next_scheduled( self::CLEANUP_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CLEANUP_HOOK );
		}
	}

	public static function deactivate(): void {
		wp_clear_scheduled_hook( self::CLEANUP_HOOK );
	}

	public static function register_block(): void {
		register_block_type( dirname( PLUGIN_FILE ) . '/blocks/study' );
	}

	/**
	 * Keeps shared studies out of search engines.
	 */
	public static function hide_shared_studies( array $robots ): array {
		// phpcs:ignore WordPress.Security.NonceVerification -- Only checks that the parameter is there.
		return isset( $_GET['bible-study'] ) ? wp_robots_no_robots( $robots ) : $robots;
	}

	/**
	 * Shortcode output. Going through the block keeps asset loading in one place.
	 */
	public static function render(): string {
		return do_blocks( '<!-- wp:bible-study-ai/study /-->' );
	}
}
