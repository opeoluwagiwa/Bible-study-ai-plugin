<?php
/**
 * Plugin settings and the settings page.
 *
 * @package BibleStudyAI
 */

namespace BibleStudyAI;

defined( 'ABSPATH' ) || exit;

final class Settings {

	private const OPTION     = 'bible_study_ai_settings';
	private const OLD_OPTION = 'bible_study_ai_options';
	private const PAGE       = 'bible-study-ai';

	private const DEFAULTS = array(
		'translation'      => 'ENGWEBP',
		'tone'             => 'teacher',
		'use_site_content' => true,
		'allow_guests'     => false,
		'hourly_limit'     => 20,
		'daily_limit'      => 300,
		'model'            => '',
	);

	public static function get( string $key ): mixed {
		$saved = get_option( self::OPTION, array() );
		return $saved[ $key ] ?? self::DEFAULTS[ $key ];
	}

	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'add_page' ) );
		add_action(
			'admin_init',
			static fn() => register_setting(
				self::OPTION,
				self::OPTION,
				array(
					'type'              => 'array',
					'sanitize_callback' => array( self::class, 'sanitize' ),
				)
			)
		);
		add_filter(
			'plugin_action_links_' . plugin_basename( PLUGIN_FILE ),
			static fn( array $links ): array => array(
				'settings' => sprintf( '<a href="%s">%s</a>', esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ), esc_html__( 'Settings', 'bible-study-ai' ) ),
			) + $links
		);
	}

	public static function add_page(): void {
		add_options_page( 'Bible Study AI', 'Bible Study AI', 'manage_options', self::PAGE, array( self::class, 'render' ) );
	}

	public static function sanitize( mixed $input ): array {
		$input = is_array( $input ) ? $input : array();
		$pick  = static fn( string $key, array $allowed ): string => isset( $allowed[ $input[ $key ] ?? '' ] ) ? $input[ $key ] : self::DEFAULTS[ $key ];
		$limit = static fn( string $key ): int => max( 1, min( 100000, (int) ( $input[ $key ] ?? self::DEFAULTS[ $key ] ) ) );

		return array(
			'translation'      => $pick( 'translation', Bible::TRANSLATIONS ),
			'tone'             => $pick( 'tone', Assistant::TONES ),
			'use_site_content' => ! empty( $input['use_site_content'] ),
			'allow_guests'     => ! empty( $input['allow_guests'] ),
			'hourly_limit'     => $limit( 'hourly_limit' ),
			'daily_limit'      => $limit( 'daily_limit' ),
			'model'            => sanitize_text_field( $input['model'] ?? '' ),
		);
	}

	public static function render(): void {
		$ready  = Assistant::is_ready();
		$totals = Sessions::totals();
		$tones  = array(
			'teacher'       => __( 'Teacher', 'bible-study-ai' ),
			'scholar'       => __( 'Scholar', 'bible-study-ai' ),
			'pastor'        => __( 'Pastor', 'bible-study-ai' ),
			'study_partner' => __( 'Study partner', 'bible-study-ai' ),
		);

		// Version 1 kept an OpenAI key in its own option. Connectors replaces it, so once a
		// provider works there is no reason to keep a second copy of a secret around.
		$has_old_key = ! empty( get_option( self::OLD_OPTION )['api_key'] );
		if ( $ready && $has_old_key ) {
			delete_option( self::OLD_OPTION );
			$has_old_key = false;
		}
		?>
		<div class="wrap">
			<h1>Bible Study AI</h1>

			<?php if ( $ready ) : ?>
				<div class="notice notice-success inline"><p><?php esc_html_e( 'An AI provider is connected. Add the Bible Study block to any page to get started.', 'bible-study-ai' ); ?></p></div>
			<?php else : ?>
				<div class="notice notice-warning inline"><p>
					<?php
					echo esc_html(
						$has_old_key
							? __( 'API keys are now managed by WordPress. Connect OpenAI, or any other provider, and the key saved by version 1 will be removed.', 'bible-study-ai' )
							: __( 'Connect an AI provider that supports text and tool calling to switch the assistant on.', 'bible-study-ai' )
					);
					?>
					<a href="<?php echo esc_url( admin_url( 'options-connectors.php' ) ); ?>"><?php esc_html_e( 'Open Connectors', 'bible-study-ai' ); ?></a>
				</p></div>
			<?php endif; ?>

			<form action="options.php" method="post">
				<?php settings_fields( self::OPTION ); ?>
				<table class="form-table" role="presentation">
					<?php
					self::select( 'translation', __( 'Bible translation', 'bible-study-ai' ), Bible::TRANSLATIONS );
					self::select( 'tone', __( 'Teaching style', 'bible-study-ai' ), $tones );
					self::checkbox( 'use_site_content', __( 'Site content', 'bible-study-ai' ), __( 'Let the assistant search published posts and pages', 'bible-study-ai' ) );
					self::checkbox( 'allow_guests', __( 'Visitors', 'bible-study-ai' ), __( 'Let people use the assistant without logging in', 'bible-study-ai' ) );
					self::input( 'hourly_limit', 'number', __( 'Requests per person, per hour', 'bible-study-ai' ) );
					self::input( 'daily_limit', 'number', __( 'Requests for the whole site, per day', 'bible-study-ai' ), __( 'Helps keep your AI provider bill under control. One request can use several model calls.', 'bible-study-ai' ) );
					self::input( 'model', 'text', __( 'Preferred model ID', 'bible-study-ai' ), __( 'Optional. Leave empty to let WordPress choose.', 'bible-study-ai' ) );
					?>
				</table>
				<?php submit_button(); ?>
			</form>

			<h2><?php esc_html_e( 'Usage', 'bible-study-ai' ); ?></h2>
			<p>
				<?php
				printf(
					/* translators: 1: number of sessions, 2: number of answers, 3: helpful ratings, 4: unhelpful ratings. */
					esc_html__( 'Sessions: %1$s. Answers: %2$s. Rated helpful: %3$s. Rated unhelpful: %4$s.', 'bible-study-ai' ),
					esc_html( number_format_i18n( $totals['sessions'] ) ),
					esc_html( number_format_i18n( $totals['answers'] ) ),
					esc_html( number_format_i18n( $totals['helpful'] ) ),
					esc_html( number_format_i18n( $totals['unhelpful'] ) )
				);
				?>
			</p>
		</div>
		<?php
	}

	private static function select( string $key, string $label, array $choices ): void {
		self::row_start( $key, $label );
		printf( '<select id="bsa-%1$s" name="%2$s[%1$s]">', esc_attr( $key ), esc_attr( self::OPTION ) );
		foreach ( $choices as $value => $name ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $value ), selected( self::get( $key ), $value, false ), esc_html( $name ) );
		}
		echo '</select></td></tr>';
	}

	private static function checkbox( string $key, string $label, string $description ): void {
		self::row_start( $key, $label );
		printf(
			'<label><input type="checkbox" id="bsa-%1$s" name="%2$s[%1$s]" value="1"%3$s> %4$s</label></td></tr>',
			esc_attr( $key ),
			esc_attr( self::OPTION ),
			checked( self::get( $key ), true, false ),
			esc_html( $description )
		);
	}

	private static function input( string $key, string $type, string $label, string $description = '' ): void {
		self::row_start( $key, $label );
		printf(
			'<input type="%1$s" id="bsa-%2$s" name="%3$s[%2$s]" value="%4$s" class="%5$s"%6$s>',
			esc_attr( $type ),
			esc_attr( $key ),
			esc_attr( self::OPTION ),
			esc_attr( (string) self::get( $key ) ),
			'number' === $type ? 'small-text' : 'regular-text',
			'number' === $type ? ' min="1"' : ''
		);
		if ( $description ) {
			printf( '<p class="description">%s</p>', esc_html( $description ) );
		}
		echo '</td></tr>';
	}

	private static function row_start( string $key, string $label ): void {
		printf( '<tr><th scope="row"><label for="bsa-%s">%s</label></th><td>', esc_attr( $key ), esc_html( $label ) );
	}
}
