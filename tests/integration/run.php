<?php
/**
 * Integration tests. Run them inside WordPress with fake-provider.php loaded; see blueprint.json.
 * They read real passages from bible.helloao.org.
 *
 * @package BibleStudyAI
 */

use BibleStudyAI\Privacy;
use BibleStudyAI\Sessions;
use BibleStudyAI\Tests\FakeModel;

defined( 'ABSPATH' ) || exit;

// Only problems raised by the plugin's own files count.
$notices = array();
set_error_handler(
	static function ( int $level, string $message, string $file, int $line ) use ( &$notices ): bool {
		if ( str_contains( $file, 'bible-study-ai/' ) ) {
			$notices[] = "$message in $file:$line";
		}
		return false;
	}
);

$failures = 0;
$total    = 0;

$check = static function ( string $name, mixed $expected, mixed $actual ) use ( &$failures, &$total ): void {
	++$total;
	if ( $expected === $actual ) {
		echo "ok    $name\n";
		return;
	}
	++$failures;
	echo "FAIL  $name\n      expected " . wp_json_encode( $expected ) . "\n      actual   " . wp_json_encode( $actual ) . "\n";
};

/** @return array{0: int, 1: mixed} Status and body. */
$call = static function ( string $method, string $path, array $params = array() ): array {
	$request = new WP_REST_Request( $method, "/bible-study-ai/v1$path" );
	'GET' === $method ? $request->set_query_params( $params ) : $request->set_body_params( $params );
	$response = rest_do_request( $request );
	return array( $response->get_status(), $response->get_data() );
};

$configure = static fn( array $settings ) => update_option( 'bible_study_ai_settings', $settings );
$user      = static fn( string $name, string $role = 'subscriber' ): int => wp_insert_user(
	array(
		'user_login' => $name,
		'user_pass'  => wp_generate_password(),
		'user_email' => "$name@example.com",
		'role'       => $role,
	)
);
$ada       = $user( 'ada' );
$ben       = $user( 'ben' );

// Access.
wp_set_current_user( 0 );
$check( 'guests are refused by default', 401, $call( 'POST', '/chat', array( 'message' => 'Hello' ) )[0] );
$check( 'guests cannot read passages by default', 401, $call( 'GET', '/passage', array( 'reference' => 'John 3:16' ) )[0] );

// A normal conversation.
wp_set_current_user( $ada );
list( $status, $first ) = $call( 'POST', '/chat', array( 'message' => 'How do I stop worrying?' ) );
$check( 'chat works', 200, $status );
$check( 'the model called the passage tool before answering', 2, count( FakeModel::$requests ) );
$check( 'reasoning is not shown', false, str_contains( $first['message']['content'], 'Private reasoning' ) );
$check( 'the quote and every citation were verified', array( 'verified', 'verified', 'verified' ), array_column( $first['message']['citations'], 'status' ) );
$check( 'the passage text is real', true, str_starts_with( $first['message']['citations'][0]['verses'][0]['text'], 'In nothing be anxious' ) );
$uuid = $first['session']['id'];

list( , $second ) = $call( 'POST', '/chat', array( 'message' => 'Please misquote it', 'session' => $uuid ) );
$check( 'follow-up stays in the session', $uuid, $second['session']['id'] );
$check( 'the model was given the earlier turns', 3, count( FakeModel::$requests[2]['prompt'] ) );
$check( 'misquotes and invented verses are caught', array( 'Philippians 4:6' => 'misquoted', 'James 1:99' => 'not_found', 'John 3:16' => 'verified' ), array_column( $second['message']['citations'], 'status', 'reference' ) );

// Failures.
list( $status, $error ) = $call( 'POST', '/chat', array( 'message' => 'outage please', 'session' => $uuid ) );
$check( 'provider failure is a 502', 502, $status );
$check( 'provider details are hidden from members', false, str_contains( $error['message'], 'acct_123' ) );
$check( 'endless tool calls are stopped', 502, $call( 'POST', '/chat', array( 'message' => 'loop please', 'session' => $uuid ) )[0] );
$check( 'failed turns are not saved', 4, count( $call( 'GET', "/sessions/$uuid" )[1]['messages'] ) );
$check( 'an empty question is refused', 400, $call( 'POST', '/chat', array( 'message' => '' ) )[0] );
$check( 'an over-long question is refused', 400, $call( 'POST', '/chat', array( 'message' => str_repeat( 'a', 2001 ) ) )[0] );

// Ownership.
$message_id = $first['message']['id'];
wp_set_current_user( $ben );
$check( 'another member cannot open the session', 404, $call( 'GET', "/sessions/$uuid" )[0] );
$check( 'another member cannot continue it', 404, $call( 'POST', '/chat', array( 'message' => 'Hello', 'session' => $uuid ) )[0] );
$check( 'another member cannot delete it', 404, $call( 'DELETE', "/sessions/$uuid" )[0] );
$check( 'another member cannot rate it', 404, $call( 'POST', "/sessions/$uuid/messages/$message_id/feedback", array( 'value' => 1 ) )[0] );
$check( 'another member does not see it listed', array(), $call( 'GET', '/sessions' )[1] );

// Feedback and sharing.
wp_set_current_user( $ada );
$check( 'the owner can rate an answer', 204, $call( 'POST', "/sessions/$uuid/messages/$message_id/feedback", array( 'value' => 1 ) )[0] );
$check( 'the rating is stored', 1, $call( 'GET', "/sessions/$uuid" )[1]['messages'][1]['feedback'] );
$token = $call( 'POST', "/sessions/$uuid", array( 'shared' => true ) )[1]['share_token'];
wp_set_current_user( 0 );
list( $status, $shared ) = $call( 'GET', "/shared/$token" );
$check( 'a shared study is public', 200, $status );
$check( 'a shared study does not reveal its ID', false, isset( $shared['id'] ) || isset( $shared['share_token'] ) );
wp_set_current_user( $ada );
$call( 'POST', "/sessions/$uuid", array( 'shared' => false ) );
$check( 'the link stops working when sharing is turned off', 404, $call( 'GET', "/shared/$token" )[0] );

// Reading plans.
FakeModel::$requests     = array();
list( $status, $plan ) = $call( 'POST', '/plans', array( 'topic' => 'Anxiety', 'days' => 7 ) );
$check( 'a plan is created', 200, $status );
$check( 'a plan with a made-up passage is sent back once', 2, count( FakeModel::$requests ) );
$check( 'the corrected plan is used, with tidy references', array( 'Matthew 6:25-34', '1 Peter 5:6-11' ), array_slice( array_column( $plan['plan']['days'], 'passage' ), 1, 2 ) );
$check( 'progress is saved', array( 1, 3 ), $call( 'POST', "/sessions/{$plan['id']}", array( 'days_done' => array( 1, 3 ) ) )[1]['days_done'] );
$check( 'progress can be cleared', array(), $call( 'POST', "/sessions/{$plan['id']}", array( 'days_done' => array() ) )[1]['days_done'] );
$check( 'a plan cannot be chatted with', 404, $call( 'POST', '/chat', array( 'message' => 'Hello', 'session' => $plan['id'] ) )[0] );
$check( 'plan length is limited', 400, $call( 'POST', '/plans', array( 'topic' => 'Anxiety', 'days' => 60 ) )[0] );

// Passages, in several translations.
$check( 'nonsense is not a reference', 400, $call( 'GET', '/passage', array( 'reference' => 'hello' ) )[0] );
$check( 'a missing verse is a 404', 404, $call( 'GET', '/passage', array( 'reference' => 'John 3:99' ) )[0] );
$check( 'a range past the end is a 404', 404, $call( 'GET', '/passage', array( 'reference' => 'John 3:16-99' ) )[0] );
$check( 'long passages are cut', true, $call( 'GET', '/passage', array( 'reference' => 'Psalm 119' ) )[1]['truncated'] );
$check( 'ranges can cross chapters', 5, count( $call( 'GET', '/passage', array( 'reference' => 'Genesis 1:30-2:3' ) )[1]['verses'] ) );
foreach ( array( 'BSB' => 'For God so loved the world that He gave His one and only Son,', 'eng_kjv' => 'For God so loved the world, that he gave his only begotten Son,', 'eng_asv' => 'For God so loved the world, that he gave his only begotten Son,' ) as $id => $expected ) {
	$configure( array( 'translation' => $id ) );
	$text = $call( 'GET', '/passage', array( 'reference' => 'John 3:16' ) )[1]['verses'][0]['text'];
	$check( "$id text is clean", $expected, substr( $text, 0, strlen( $expected ) ) );
}

// Site search only ever returns public content.
$configure( array() );
wp_insert_post( array( 'post_title' => 'Sermon on lament', 'post_content' => 'Public words', 'post_status' => 'publish' ) );
wp_insert_post( array( 'post_title' => 'Draft on lament', 'post_content' => 'Hidden words', 'post_status' => 'draft' ) );
wp_insert_post( array( 'post_title' => 'Private on lament', 'post_content' => 'Hidden words', 'post_status' => 'private' ) );
wp_insert_post( array( 'post_title' => 'Locked lament', 'post_content' => 'Hidden words', 'post_status' => 'publish', 'post_password' => 'x' ) );
wp_set_current_user( 1 );
$found = wp_get_ability( 'bible-study-ai/search-site' )->execute( array( 'keywords' => 'lament' ) );
$check( 'site search skips drafts, private and locked posts', array( 'Sermon on lament' ), array_column( $found['results'], 'title' ) );

// Limits.
wp_set_current_user( $ben );
$configure( array( 'hourly_limit' => 2 ) );
$statuses = array();
for ( $i = 0; $i < 3; $i++ ) {
	$statuses[] = $call( 'POST', '/chat', array( 'message' => 'Hello there' ) )[0];
}
$check( 'the hourly limit holds', array( 200, 200, 429 ), $statuses );

// Guests, when allowed.
$configure( array( 'allow_guests' => true ) );
wp_set_current_user( 0 );
list( $status, $guest ) = $call( 'POST', '/chat', array( 'message' => 'Hello there' ) );
$check( 'guests can chat when allowed', 200, $status );
$check( 'a guest can reopen a session by its ID', 200, $call( 'GET', "/sessions/{$guest['session']['id']}" )[0] );
$check( 'guest sessions are never listed', array(), $call( 'GET', '/sessions' )[1] );
global $wpdb;
$wpdb->update( $wpdb->prefix . 'bible_study_ai_v2_sessions', array( 'updated_at' => '2020-01-01 00:00:00' ), array( 'uuid' => $guest['session']['id'] ) );
$wpdb->update( $wpdb->prefix . 'bible_study_ai_v2_sessions', array( 'updated_at' => '2020-01-01 00:00:00' ), array( 'uuid' => $uuid ) );
do_action( 'bible_study_ai_cleanup' );
$check( 'old guest sessions expire', 404, $call( 'GET', "/sessions/{$guest['session']['id']}" )[0] );
wp_set_current_user( $ada );
$check( 'members keep their old sessions', 200, $call( 'GET', "/sessions/$uuid" )[0] );

// Personal data tools.
$check( 'personal data export includes both studies', 2, count( Privacy::export( 'ada@example.com' )['data'] ) );
$check( 'personal data erasure removes both studies', 2, Privacy::erase( 'ada@example.com' )['items_removed'] );
$check( 'nothing is left afterwards', array(), Sessions::for_user( $ada ) );

$check( 'no PHP notices along the way', array(), $notices );
$check( 'no database errors along the way', '', $wpdb->last_error );

echo "\n" . ( $total - $failures ) . " of $total passed on WordPress " . get_bloginfo( 'version' ) . ', PHP ' . PHP_VERSION . "\n";
if ( $failures ) {
	throw new RuntimeException( "$failures integration tests failed." );
}
