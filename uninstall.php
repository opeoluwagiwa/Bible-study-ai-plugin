<?php
/**
 * Removes everything the plugin stored, including tables left behind by version 1.
 *
 * @package BibleStudyAI
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

foreach ( array( 'v2_sessions', 'v2_messages', 'chat_history', 'analytics', 'content', 'templates', 'feedback', 'conversations' ) as $bible_study_ai_table ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Removing the plugin's own tables.
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'bible_study_ai_' . $bible_study_ai_table ) );
}

foreach ( array( 'settings', 'options', 'crawler_options', 'db_version' ) as $bible_study_ai_option ) {
	delete_option( "bible_study_ai_{$bible_study_ai_option}" );
}

wp_clear_scheduled_hook( 'bible_study_ai_cleanup' );
