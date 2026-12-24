<?php
/**
 * Decides who may use the assistant, and how often.
 *
 * @package BibleStudyAI
 */

namespace BibleStudyAI;

use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Access {

	public static function allowed(): bool {
		return is_user_logged_in() || Settings::get( 'allow_guests' );
	}

	/**
	 * REST permission callback.
	 */
	public static function check(): bool|WP_Error {
		return self::allowed() ? true : new WP_Error(
			'bible_study_ai_login_required',
			__( 'Please log in to use the study assistant.', 'bible-study-ai' ),
			array( 'status' => 401 )
		);
	}

	/**
	 * Counts one AI request against the visitor's hourly limit and the site's daily limit.
	 *
	 * The counters are transients, so two simultaneous requests can both slip through on
	 * the last one. That is acceptable for a cost guard and avoids a write lock.
	 */
	public static function spend(): bool|WP_Error {
		$user_id = get_current_user_id();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Only ever hashed.
		$visitor = $user_id ? "user-$user_id" : 'guest-' . ( $_SERVER['REMOTE_ADDR'] ?? '' );

		// Addresses are hashed so the limiter never stores one.
		$limits = array(
			'bsa_hour_' . substr( wp_hash( $visitor . gmdate( 'YmdH' ) ), 0, 20 ) => array(
				(int) Settings::get( 'hourly_limit' ),
				HOUR_IN_SECONDS,
				__( 'You have reached the hourly limit. Please try again later.', 'bible-study-ai' ),
			),
			'bsa_day_' . gmdate( 'Ymd' ) => array(
				(int) Settings::get( 'daily_limit' ),
				DAY_IN_SECONDS,
				__( 'The study assistant has reached its limit for today. Please come back tomorrow.', 'bible-study-ai' ),
			),
		);

		foreach ( $limits as $key => list( $limit, , $message ) ) {
			if ( (int) get_transient( $key ) >= $limit ) {
				return new WP_Error( 'bible_study_ai_limit_reached', $message, array( 'status' => 429 ) );
			}
		}
		foreach ( $limits as $key => list( , $lifetime ) ) {
			set_transient( $key, (int) get_transient( $key ) + 1, $lifetime );
		}
		return true;
	}
}
