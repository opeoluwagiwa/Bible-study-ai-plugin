<?php
/**
 * Registers the tools the assistant can call as WordPress abilities.
 *
 * Because they are ordinary abilities, other plugins and MCP clients can use them too.
 *
 * @package BibleStudyAI
 */

namespace BibleStudyAI;

use WP_Error;
use WP_Post;
use WP_Query;

defined( 'ABSPATH' ) || exit;

final class Abilities {

	public const GET_PASSAGE = 'bible-study-ai/get-passage';
	public const SEARCH_SITE = 'bible-study-ai/search-site';

	private const CATEGORY = 'bible-study';

	/**
	 * @return list<string> Abilities the assistant may call.
	 */
	public static function for_assistant(): array {
		return Settings::get( 'use_site_content' )
			? array( self::GET_PASSAGE, self::SEARCH_SITE )
			: array( self::GET_PASSAGE );
	}

	public static function register_category(): void {
		wp_register_ability_category(
			self::CATEGORY,
			array(
				'label'       => __( 'Bible study', 'bible-study-ai' ),
				'description' => __( 'Look up Bible passages and related content on this site.', 'bible-study-ai' ),
			)
		);
	}

	public static function register(): void {
		$meta = array(
			'public'      => true,
			'annotations' => array(
				'readonly'    => true,
				'destructive' => false,
				'idempotent'  => true,
			),
		);

		wp_register_ability(
			self::GET_PASSAGE,
			array(
				'label'               => __( 'Get Bible passage', 'bible-study-ai' ),
				'description'         => 'Returns the exact text of a Bible passage. Use it before quoting or explaining any verse. Accepts one reference per call, such as "John 3:16", "Romans 8:28-30" or "Psalm 23". Long passages are cut off, and "truncated" is then true.',
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'reference' => array(
							'type'        => 'string',
							'description' => 'Book, chapter and optional verses, for example "1 Corinthians 13:4-7".',
						),
					),
					'required'             => array( 'reference' ),
					'additionalProperties' => false,
				),
				'output_schema'       => array( 'type' => 'object' ),
				'execute_callback'    => array( self::class, 'get_passage' ),
				'permission_callback' => array( Access::class, 'allowed' ),
				'meta'                => $meta,
			)
		);

		wp_register_ability(
			self::SEARCH_SITE,
			array(
				'label'               => __( 'Search site content', 'bible-study-ai' ),
				'description'         => 'Searches the published posts and pages on this website, such as sermons and devotionals. Use one to three keywords. Returns up to five results with a title, link and extract.',
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'keywords' => array(
							'type'        => 'string',
							'description' => 'One to three search keywords.',
						),
					),
					'required'             => array( 'keywords' ),
					'additionalProperties' => false,
				),
				'output_schema'       => array( 'type' => 'object' ),
				'execute_callback'    => array( self::class, 'search_site' ),
				'permission_callback' => array( Access::class, 'allowed' ),
				'meta'                => $meta,
			)
		);
	}

	public static function get_passage( array $input ): array|WP_Error {
		$reference = Reference::parse( $input['reference'] );
		if ( ! $reference ) {
			return new WP_Error(
				'bible_study_ai_bad_reference',
				__( 'That is not a Bible reference. Use a form such as "John 3:16".', 'bible-study-ai' ),
				array( 'status' => 400 )
			);
		}
		return Bible::passage( $reference );
	}

	public static function search_site( array $input ): array {
		$query = new WP_Query(
			array(
				's'                   => $input['keywords'],
				'post_type'           => array_values( get_post_types( array( 'exclude_from_search' => false ) ) ),
				'post_status'         => 'publish',
				'has_password'        => false,
				'posts_per_page'      => 5,
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		);

		return array(
			'results' => array_map(
				static fn( WP_Post $post ): array => array(
					'title'   => wp_strip_all_tags( $post->post_title ),
					'url'     => (string) get_permalink( $post ),
					'extract' => wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 150 ),
				),
				$query->posts
			),
		);
	}
}
