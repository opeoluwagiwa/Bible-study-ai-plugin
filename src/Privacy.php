<?php
/**
 * Connects study sessions to the WordPress personal data export and erasure tools.
 *
 * @package BibleStudyAI
 */

namespace BibleStudyAI;

defined( 'ABSPATH' ) || exit;

final class Privacy {

	private const PER_PAGE = 50;

	public static function register(): void {
		add_filter(
			'wp_privacy_personal_data_exporters',
			static function ( array $exporters ): array {
				$exporters['bible-study-ai'] = array(
					'exporter_friendly_name' => __( 'Bible study sessions', 'bible-study-ai' ),
					'callback'               => array( self::class, 'export' ),
				);
				return $exporters;
			}
		);
		add_filter(
			'wp_privacy_personal_data_erasers',
			static function ( array $erasers ): array {
				$erasers['bible-study-ai'] = array(
					'eraser_friendly_name' => __( 'Bible study sessions', 'bible-study-ai' ),
					'callback'             => array( self::class, 'erase' ),
				);
				return $erasers;
			}
		);
		add_action( 'admin_init', array( self::class, 'suggest_policy_text' ) );
	}

	public static function export( string $email, int $page = 1 ): array {
		$user     = get_user_by( 'email', $email );
		$sessions = $user ? Sessions::for_user( $user->ID, self::PER_PAGE, ( $page - 1 ) * self::PER_PAGE ) : array();
		$items    = array();
		foreach ( $sessions as $session ) {
			$data = array(
				array(
					'name'  => __( 'Title', 'bible-study-ai' ),
					'value' => esc_html( $session->title ),
				),
			);
			foreach ( Sessions::messages( $session ) as $message ) {
				$data[] = array(
					'name'  => 'user' === $message->role ? __( 'You', 'bible-study-ai' ) : __( 'Assistant', 'bible-study-ai' ),
					'value' => esc_html( $message->content ),
				);
			}
			$items[] = array(
				'group_id'    => 'bible-study-ai',
				'group_label' => __( 'Bible study sessions', 'bible-study-ai' ),
				'item_id'     => 'bible-study-' . $session->id,
				'data'        => $data,
			);
		}
		return array(
			'data' => $items,
			'done' => count( $sessions ) < self::PER_PAGE,
		);
	}

	public static function erase( string $email ): array {
		$user = get_user_by( 'email', $email );
		return array(
			'items_removed'  => $user ? Sessions::delete_for_user( $user->ID ) : 0,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}

	public static function suggest_policy_text(): void {
		wp_add_privacy_policy_content(
			'Bible Study AI',
			'<p>' . esc_html__( 'When you use the Bible study assistant, your questions are sent to the AI provider this site uses so that it can answer them. Your sessions are stored on this site until you delete them. If you are not logged in, they are deleted 30 days after you last used them. Bible passages are fetched by this site from bible.helloao.org, which does not receive any information about you.', 'bible-study-ai' ) . '</p>'
		);
	}
}
