<?php
/**
 * REST API used by the block.
 *
 * @package BibleStudyAI
 */

namespace BibleStudyAI;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

final class Rest {

	public const NAMESPACE = 'bible-study-ai/v1';

	private const UUID      = '(?P<uuid>[0-9a-f-]{36})';
	private const MAX_INPUT = 2000;
	private const MAX_DAYS  = 14;

	public function register_routes(): void {
		$text = array(
			'type'              => 'string',
			'required'          => true,
			'minLength'         => 2,
			'maxLength'         => self::MAX_INPUT,
			'validate_callback' => 'rest_validate_request_arg',
			'sanitize_callback' => 'sanitize_textarea_field',
		);

		$this->route(
			'/chat',
			WP_REST_Server::CREATABLE,
			'chat',
			array(
				'message' => $text,
				'session' => array(
					'type'   => 'string',
					'format' => 'uuid',
				),
			)
		);
		$this->route(
			'/plans',
			WP_REST_Server::CREATABLE,
			'create_plan',
			array(
				'topic' => $text,
				'days'  => array(
					'type'    => 'integer',
					'minimum' => 3,
					'maximum' => self::MAX_DAYS,
					'default' => 7,
				),
			)
		);
		$this->route(
			'/passage',
			WP_REST_Server::READABLE,
			'get_passage',
			array(
				'reference' => array(
					'type'      => 'string',
					'required'  => true,
					'maxLength' => 60,
				),
			)
		);
		$this->route( '/sessions', WP_REST_Server::READABLE, 'list_sessions' );
		$this->route( '/sessions/' . self::UUID, WP_REST_Server::READABLE, 'get_session' );
		$this->route( '/sessions/' . self::UUID, WP_REST_Server::DELETABLE, 'delete_session' );
		$this->route(
			'/sessions/' . self::UUID,
			WP_REST_Server::EDITABLE,
			'update_session',
			array(
				'title'     => array(
					'type'      => 'string',
					'minLength' => 1,
					'maxLength' => 200,
				),
				'shared'    => array( 'type' => 'boolean' ),
				'days_done' => array(
					'type'        => 'array',
					'maxItems'    => self::MAX_DAYS,
					'uniqueItems' => true,
					'items'       => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => self::MAX_DAYS,
					),
				),
			)
		);
		$this->route(
			'/sessions/' . self::UUID . '/messages/(?P<message>\d+)/feedback',
			WP_REST_Server::CREATABLE,
			'set_feedback',
			array(
				'value' => array(
					'type'     => 'integer',
					'enum'     => array( -1, 0, 1 ),
					'required' => true,
				),
			)
		);

		// Public by design: the session's owner chose to share it, and the token is random.
		register_rest_route(
			self::NAMESPACE,
			'/shared/(?P<token>[A-Za-z0-9]{32})',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_shared' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	public function chat( WP_REST_Request $request ): array|WP_Error {
		$question = $request['message'];
		$session  = null;
		if ( $request['session'] ) {
			$session = Sessions::find( $request['session'] );
			if ( ! $session || 'chat' !== $session->kind ) {
				return $this->not_found();
			}
		}

		$allowed = Access::spend();
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		$answer = ( new Assistant() )->answer( $session ? Sessions::history( $session ) : array(), $question );
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}

		// Saved only once there is an answer, so a failed request never leaves half a turn behind.
		$session ??= Sessions::create( 'chat', wp_html_excerpt( $question, 60, '…' ) );
		Sessions::add_message( $session, 'user', $question );
		$id = Sessions::add_message( $session, 'assistant', $answer['text'], $answer['citations'] );

		return array(
			'session' => $this->summary( $session ),
			'message' => array(
				'id'        => $id,
				'role'      => 'assistant',
				'content'   => $answer['text'],
				'citations' => $answer['citations'],
				'feedback'  => 0,
			),
		);
	}

	public function create_plan( WP_REST_Request $request ): array|WP_Error {
		$allowed = Access::spend();
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}
		$plan = ( new Assistant() )->plan( $request['topic'], $request['days'] );
		if ( is_wp_error( $plan ) ) {
			return $plan;
		}
		$session = Sessions::create( 'plan', $plan['title'] );
		Sessions::add_message( $session, 'assistant', wp_json_encode( $plan ) );
		return $this->full( $session );
	}

	public function get_passage( WP_REST_Request $request ): array|WP_Error {
		return Abilities::get_passage( array( 'reference' => $request['reference'] ) );
	}

	public function list_sessions(): array {
		return array_map( array( $this, 'summary' ), Sessions::for_user( get_current_user_id() ) );
	}

	public function get_session( WP_REST_Request $request ): array|WP_Error {
		$session = Sessions::find( $request['uuid'] );
		return $session ? $this->full( $session ) : $this->not_found();
	}

	public function update_session( WP_REST_Request $request ): array|WP_Error {
		$session = Sessions::find( $request['uuid'] );
		if ( ! $session ) {
			return $this->not_found();
		}

		$fields = array();
		if ( isset( $request['title'] ) ) {
			$fields['title'] = sanitize_text_field( $request['title'] );
		}
		if ( isset( $request['days_done'] ) ) {
			$fields['days_done'] = implode( ',', $request['days_done'] );
		}
		if ( isset( $request['shared'] ) ) {
			// Sharing again keeps the same link. Turning it off and on makes a new one.
			$token                 = $session->share_token ? $session->share_token : wp_generate_password( 32, false );
			$fields['share_token'] = $request['shared'] ? $token : '';
		}
		if ( $fields ) {
			Sessions::update( $session, $fields );
		}
		return $this->summary( Sessions::find( $request['uuid'] ) );
	}

	public function delete_session( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$session = Sessions::find( $request['uuid'] );
		if ( ! $session ) {
			return $this->not_found();
		}
		Sessions::delete( $session );
		return new WP_REST_Response( null, 204 );
	}

	public function set_feedback( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$session = Sessions::find( $request['uuid'] );
		if ( ! $session || ! Sessions::set_feedback( $session, (int) $request['message'], $request['value'] ) ) {
			return $this->not_found();
		}
		return new WP_REST_Response( null, 204 );
	}

	public function get_shared( WP_REST_Request $request ): array|WP_Error {
		$session = Sessions::find_shared( $request['token'] );
		if ( ! $session ) {
			return $this->not_found();
		}
		$shared = $this->full( $session );

		// The session ID is what lets a guest edit their session, so a reader must not get it.
		unset( $shared['id'], $shared['share_token'], $shared['days_done'] );
		return $shared;
	}

	private function route( string $path, string $methods, string $callback, array $args = array() ): void {
		register_rest_route(
			self::NAMESPACE,
			$path,
			array(
				'methods'             => $methods,
				'callback'            => array( $this, $callback ),
				'permission_callback' => array( Access::class, 'check' ),
				'args'                => $args,
			)
		);
	}

	private function summary( object $session ): array {
		return array(
			'id'          => $session->uuid,
			'kind'        => $session->kind,
			'title'       => $session->title,
			'share_token' => $session->share_token,
			'days_done'   => array_map( 'intval', array_filter( explode( ',', $session->days_done ) ) ),
			'updated_at'  => mysql_to_rfc3339( $session->updated_at ) . 'Z',
		);
	}

	private function full( object $session ): array {
		$messages = Sessions::messages( $session );
		$data     = $this->summary( $session );
		if ( 'plan' === $session->kind ) {
			$data['plan'] = json_decode( $messages[0]->content ?? '', true );
			return $data;
		}
		$data['messages'] = array_map(
			static fn( object $message ): array => array(
				'id'        => (int) $message->id,
				'role'      => $message->role,
				'content'   => $message->content,
				'citations' => json_decode( $message->citations, true ),
				'feedback'  => (int) $message->feedback,
			),
			$messages
		);
		return $data;
	}

	private function not_found(): WP_Error {
		return new WP_Error( 'bible_study_ai_not_found', __( 'This study was not found. It may have been deleted.', 'bible-study-ai' ), array( 'status' => 404 ) );
	}
}
