<?php
/**
 * Fetches Bible text from the Free Use Bible API and caches it.
 *
 * @package BibleStudyAI
 */

namespace BibleStudyAI;

use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Bible {

	private const API          = 'https://bible.helloao.org/api';
	private const MAX_CHAPTERS = 3;
	private const MAX_VERSES   = 80;

	/**
	 * Translations whose licence allows this kind of reuse.
	 */
	public const TRANSLATIONS = array(
		'ENGWEBP' => 'World English Bible',
		'BSB'     => 'Berean Standard Bible',
		'eng_kjv' => 'King James Version',
		'eng_asv' => 'American Standard Version',
	);

	public static function translation(): string {
		$id = Settings::get( 'translation' );
		return isset( self::TRANSLATIONS[ $id ] ) ? $id : 'ENGWEBP';
	}

	/**
	 * Looks up the text of a reference.
	 *
	 * @return array{reference: string, translation: string, verses: list<array{chapter: int, verse: int, text: string}>, truncated: bool}|WP_Error
	 */
	public static function passage( Reference $reference ): array|WP_Error {
		$last_chapter = min( $reference->end_chapter, $reference->chapter + self::MAX_CHAPTERS - 1 );
		$truncated    = $last_chapter < $reference->end_chapter;
		$verses       = array();

		for ( $number = $reference->chapter; $number <= $last_chapter; $number++ ) {
			$chapter = self::chapter( $reference->book, $number );
			if ( is_wp_error( $chapter ) ) {
				return $chapter;
			}
			foreach ( $chapter as $verse => $text ) {
				if ( $reference->includes( $number, $verse ) ) {
					$verses[] = array(
						'chapter' => $number,
						'verse'   => $verse,
						'text'    => $text,
					);
				}
			}

			// "John 3:16-99" starts in the right place but runs off the end of the chapter.
			if ( null !== $reference->verse && $number === $reference->end_chapter && $reference->end_verse > max( array_keys( $chapter ) ) ) {
				$verses = array();
			}
		}

		if ( ! $verses ) {
			return new WP_Error(
				'bible_study_ai_no_such_passage',
				/* translators: 1: Bible reference, 2: translation name. */
				sprintf( __( '%1$s does not exist in the %2$s.', 'bible-study-ai' ), $reference->label(), self::TRANSLATIONS[ self::translation() ] ),
				array( 'status' => 404 )
			);
		}

		return array(
			'reference'   => $reference->label(),
			'translation' => self::TRANSLATIONS[ self::translation() ],
			'verses'      => array_slice( $verses, 0, self::MAX_VERSES ),
			'truncated'   => $truncated || count( $verses ) > self::MAX_VERSES,
		);
	}

	/**
	 * @return array<int, string>|WP_Error Verse number => text.
	 */
	private static function chapter( string $book, int $chapter ): array|WP_Error {
		$translation = self::translation();
		$cache_key   = "bsa_{$translation}_{$book}_{$chapter}";
		$cached      = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$response = wp_remote_get( self::API . "/$translation/$book/$chapter.json", array( 'timeout' => 10 ) );
		$data     = 200 === wp_remote_retrieve_response_code( $response )
			? json_decode( wp_remote_retrieve_body( $response ), true )
			: null;

		$verses = array();
		foreach ( $data['chapter']['content'] ?? array() as $item ) {
			if ( 'verse' === ( $item['type'] ?? '' ) ) {
				$verses[ (int) $item['number'] ] = self::plain_text( $item['content'] );
			}
		}

		if ( ! $verses ) {
			return new WP_Error(
				'bible_study_ai_bible_unavailable',
				__( 'The Bible text could not be loaded. Please try again in a moment.', 'bible-study-ai' ),
				array( 'status' => 502 )
			);
		}

		set_transient( $cache_key, $verses, MONTH_IN_SECONDS );
		return $verses;
	}

	/**
	 * Flattens the API's mix of strings, poetry lines and footnote markers.
	 */
	private static function plain_text( array $content ): string {
		$parts = array_map( static fn( $part ) => is_string( $part ) ? $part : ( $part['text'] ?? '' ), $content );
		$text  = str_replace( '¶', '', implode( ' ', $parts ) );
		$text  = (string) preg_replace( '/\s+/u', ' ', $text );
		return trim( (string) preg_replace( '/\s+([,.;:!?])/u', '$1', $text ) );
	}
}
