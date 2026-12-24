<?php
/**
 * Server-rendered shell of the Bible Study block. view.js fills it in.
 *
 * @package BibleStudyAI
 */

namespace BibleStudyAI;

defined( 'ABSPATH' ) || exit;

// phpcs:ignore WordPress.Security.NonceVerification -- Read-only link to a shared study.
$bible_study_ai_token   = isset( $_GET['bible-study'] ) ? sanitize_text_field( wp_unslash( $_GET['bible-study'] ) ) : '';
$bible_study_ai_wrapper = get_block_wrapper_attributes( array( 'class' => 'bsa' ) );

if ( ! $bible_study_ai_token && ! Access::allowed() ) {
	printf(
		'<div %s><p>%s <a href="%s">%s</a></p></div>',
		$bible_study_ai_wrapper, // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped by core.
		esc_html__( 'The study assistant is for members of this site.', 'bible-study-ai' ),
		esc_url( wp_login_url( (string) get_permalink() ) ),
		esc_html__( 'Log in to start studying', 'bible-study-ai' )
	);
	return;
}

$bible_study_ai_config = array(
	'root'     => esc_url_raw( rest_url( Rest::NAMESPACE ) ),
	// Guests get no nonce: page caches would serve them an expired one, and it protects nothing.
	'nonce'    => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
	'loggedIn' => is_user_logged_in(),
	'shared'   => $bible_study_ai_token,
	'i18n'     => array(
		'assistant'    => __( 'Assistant', 'bible-study-ai' ),
		'you'          => __( 'You', 'bible-study-ai' ),
		'thinking'     => __( 'Looking up passages…', 'bible-study-ai' ),
		'planning'     => __( 'Choosing passages and checking they exist…', 'bible-study-ai' ),
		'failed'       => __( 'Something went wrong. Please try again.', 'bible-study-ai' ),
		'passages'     => __( 'Passages cited', 'bible-study-ai' ),
		'verified'     => __( 'Checked', 'bible-study-ai' ),
		'misquoted'    => __( 'Quoted wording differs from the text below', 'bible-study-ai' ),
		'not_found'    => __( 'This verse does not exist', 'bible-study-ai' ),
		'unavailable'  => __( 'Could not be checked', 'bible-study-ai' ),
		'helpful'      => __( 'Helpful', 'bible-study-ai' ),
		'unhelpful'    => __( 'Not helpful', 'bible-study-ai' ),
		'copy'         => __( 'Copy', 'bible-study-ai' ),
		'copied'       => __( 'Copied', 'bible-study-ai' ),
		'share'        => __( 'Share', 'bible-study-ai' ),
		'stopSharing'  => __( 'Stop sharing', 'bible-study-ai' ),
		'shareCopied'  => __( 'Link copied. Anyone who has it can read this study.', 'bible-study-ai' ),
		'shareReady'   => __( 'Anyone with this link can read this study:', 'bible-study-ai' ),
		'shareStopped' => __( 'The shared link no longer works.', 'bible-study-ai' ),
		'delete'       => __( 'Delete', 'bible-study-ai' ),
		'confirm'      => __( 'Delete this study? This cannot be undone.', 'bible-study-ai' ),
		/* translators: %d: day number in a reading plan. */
		'day'          => __( 'Day %d', 'bible-study-ai' ),
		'read'         => __( 'Read the passage', 'bible-study-ai' ),
		'loading'      => __( 'Loading…', 'bible-study-ai' ),
		'cut'          => __( 'Only the first part of this passage is shown.', 'bible-study-ai' ),
	),
);

// phpcs:disable WordPress.Security.EscapeOutput -- $bible_study_ai_wrapper is escaped by core.
?>
<div <?php echo $bible_study_ai_wrapper; ?> data-config="<?php echo esc_attr( (string) wp_json_encode( $bible_study_ai_config ) ); ?>">
	<?php // phpcs:enable ?>
	<?php if ( ! $bible_study_ai_token ) : ?>
		<div class="bsa-bar">
			<div class="bsa-modes" role="group" aria-label="<?php esc_attr_e( 'Start something new', 'bible-study-ai' ); ?>">
				<button type="button" data-mode="chat" aria-pressed="true"><?php esc_html_e( 'Ask a question', 'bible-study-ai' ); ?></button>
				<button type="button" data-mode="plan" aria-pressed="false"><?php esc_html_e( 'Make a reading plan', 'bible-study-ai' ); ?></button>
			</div>
			<details class="bsa-saved" hidden>
				<summary><?php esc_html_e( 'Saved studies', 'bible-study-ai' ); ?></summary>
				<ul></ul>
			</details>
		</div>
	<?php endif; ?>

	<div class="bsa-head" hidden>
		<h2 class="bsa-title"></h2>
		<div class="bsa-tools"></div>
	</div>
	<p class="bsa-status" role="status"></p>
	<div class="bsa-content" aria-live="polite"></div>

	<?php if ( ! $bible_study_ai_token ) : ?>
		<form class="bsa-form">
			<div class="bsa-field">
				<label for="bsa-input" data-chat="<?php esc_attr_e( 'Your question', 'bible-study-ai' ); ?>" data-plan="<?php esc_attr_e( 'What do you want to study?', 'bible-study-ai' ); ?>"><?php esc_html_e( 'Your question', 'bible-study-ai' ); ?></label>
				<textarea id="bsa-input" rows="3" minlength="2" maxlength="2000" required></textarea>
			</div>
			<div class="bsa-submit">
				<label class="bsa-days" hidden>
					<?php esc_html_e( 'Days', 'bible-study-ai' ); ?>
					<input type="number" min="3" max="14" value="7">
				</label>
				<button type="submit" class="wp-element-button" data-chat="<?php esc_attr_e( 'Ask', 'bible-study-ai' ); ?>" data-plan="<?php esc_attr_e( 'Make plan', 'bible-study-ai' ); ?>"><?php esc_html_e( 'Ask', 'bible-study-ai' ); ?></button>
			</div>
		</form>
	<?php endif; ?>
	<p class="bsa-note"><?php esc_html_e( 'Answers are written by AI and can be wrong. Cited verses are checked against the Bible text, but interpretation is yours to weigh.', 'bible-study-ai' ); ?></p>
</div>
