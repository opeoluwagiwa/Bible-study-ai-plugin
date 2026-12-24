<?php
/**
 * Stores study sessions and their messages.
 *
 * A session is addressed by a random UUID. Sessions that belong to a user can only be
 * opened by that user. Guest sessions have no owner, so the UUID itself is the key.
 *
 * @package BibleStudyAI
 */

namespace BibleStudyAI;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- These are the plugin's own tables, so there is no higher-level API for them.

final class Sessions {

	public const DB_VERSION = '2';

	private const GUEST_LIFETIME = 30 * DAY_IN_SECONDS;
	private const HISTORY_LENGTH = 12;

	public static function install(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sessions = self::sessions_table();
		$messages = self::messages_table();
		$charset  = $wpdb->get_charset_collate();

		dbDelta(
			"CREATE TABLE $sessions (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			uuid char(36) NOT NULL,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			kind varchar(10) NOT NULL DEFAULT 'chat',
			title varchar(200) NOT NULL DEFAULT '',
			share_token varchar(32) NOT NULL DEFAULT '',
			days_done varchar(100) NOT NULL DEFAULT '',
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY uuid (uuid),
			KEY user_updated (user_id,updated_at),
			KEY share_token (share_token)
			) $charset;
			CREATE TABLE $messages (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			session_id bigint(20) unsigned NOT NULL,
			role varchar(10) NOT NULL,
			content longtext NOT NULL,
			citations longtext NOT NULL,
			feedback tinyint(1) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY session_id (session_id)
			) $charset;"
		);

		update_option( 'bible_study_ai_db_version', self::DB_VERSION );
	}

	public static function create( string $kind, string $title ): object {
		global $wpdb;
		$uuid = wp_generate_uuid4();
		$wpdb->insert(
			self::sessions_table(),
			array(
				'uuid'       => $uuid,
				'user_id'    => get_current_user_id(),
				'kind'       => $kind,
				'title'      => mb_substr( $title, 0, 200 ),
				'updated_at' => current_time( 'mysql', true ),
			)
		);
		return self::find( $uuid );
	}

	/**
	 * Finds a session the current visitor is allowed to open.
	 */
	public static function find( string $uuid ): ?object {
		global $wpdb;
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM %i WHERE uuid = %s AND user_id IN (0, %d)", self::sessions_table(), $uuid, get_current_user_id() )
		);
	}

	public static function find_shared( string $token ): ?object {
		global $wpdb;
		return '' === $token ? null : $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE share_token = %s", self::sessions_table(), $token ) );
	}

	/**
	 * @return list<object>
	 */
	public static function for_user( int $user_id, int $limit = 50, int $offset = 0 ): array {
		global $wpdb;
		if ( ! $user_id ) {
			return array();
		}
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM %i WHERE user_id = %d ORDER BY updated_at DESC, id DESC LIMIT %d OFFSET %d", self::sessions_table(), $user_id, $limit, $offset )
		);
	}

	public static function update( object $session, array $fields ): void {
		global $wpdb;
		$wpdb->update( self::sessions_table(), $fields, array( 'id' => $session->id ) );
	}

	public static function add_message( object $session, string $role, string $content, array $citations = array() ): int {
		global $wpdb;
		$now = current_time( 'mysql', true );
		$wpdb->insert(
			self::messages_table(),
			array(
				'session_id' => $session->id,
				'role'       => $role,
				'content'    => $content,
				'citations'  => wp_json_encode( $citations ),
				'created_at' => $now,
			)
		);
		$message_id = (int) $wpdb->insert_id;
		self::update( $session, array( 'updated_at' => $now ) );
		return $message_id;
	}

	/**
	 * @return list<object> All messages, oldest first.
	 */
	public static function messages( object $session ): array {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE session_id = %d ORDER BY id", self::messages_table(), $session->id ) );
	}

	/**
	 * Recent turns to give the model as context.
	 *
	 * @return list<array{role: string, content: string}>
	 */
	public static function history( object $session ): array {
		$recent = array_slice( self::messages( $session ), -self::HISTORY_LENGTH );
		return array_map(
			static fn( object $message ): array => array(
				'role'    => $message->role,
				'content' => $message->content,
			),
			$recent
		);
	}

	public static function set_feedback( object $session, int $message_id, int $feedback ): bool {
		global $wpdb;
		$where = array(
			'id'         => $message_id,
			'session_id' => $session->id,
			'role'       => 'assistant',
		);
		return false !== $wpdb->update( self::messages_table(), array( 'feedback' => $feedback ), $where );
	}

	public static function delete( object $session ): void {
		global $wpdb;
		$wpdb->delete( self::messages_table(), array( 'session_id' => $session->id ) );
		$wpdb->delete( self::sessions_table(), array( 'id' => $session->id ) );
	}

	public static function delete_for_user( int $user_id ): int {
		$sessions = self::for_user( $user_id, PHP_INT_MAX );
		array_map( array( self::class, 'delete' ), $sessions );
		return count( $sessions );
	}

	public static function delete_expired_guest_sessions(): void {
		global $wpdb;
		$cutoff  = gmdate( 'Y-m-d H:i:s', time() - self::GUEST_LIFETIME );
		$expired = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE user_id = 0 AND updated_at < %s LIMIT 500", self::sessions_table(), $cutoff ) );
		array_map( array( self::class, 'delete' ), $expired );
	}

	/**
	 * @return array{sessions: int, answers: int, helpful: int, unhelpful: int}
	 */
	public static function totals(): array {
		global $wpdb;
		$answers = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) AS answers, SUM(feedback = 1) AS helpful, SUM(feedback = -1) AS unhelpful FROM %i WHERE role = 'assistant'", self::messages_table() ) );
		return array(
			'sessions'  => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', self::sessions_table() ) ),
			'answers'   => (int) $answers->answers,
			'helpful'   => (int) $answers->helpful,
			'unhelpful' => (int) $answers->unhelpful,
		);
	}

	private static function sessions_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'bible_study_ai_v2_sessions';
	}

	private static function messages_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'bible_study_ai_v2_messages';
	}
}
