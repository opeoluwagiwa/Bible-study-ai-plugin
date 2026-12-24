<?php
/**
 * Checks the Bible references and quotations in an AI answer against the real text.
 *
 * Language models misquote scripture and invent verse numbers with complete
 * confidence. Every citation is therefore looked up again after the model has
 * finished, in code the model has no influence over.
 *
 * @package BibleStudyAI
 */

namespace BibleStudyAI;

use Closure;

final class CitationChecker {

	public const VERIFIED    = 'verified';
	public const MISQUOTED   = 'misquoted';
	public const NOT_FOUND   = 'not_found';
	public const UNAVAILABLE = 'unavailable';

	/** How far a quotation may sit from the reference it belongs to, in bytes. */
	private const MAX_DISTANCE = 60;

	/** Shorter quoted phrases are usually single terms, not quotations. */
	private const MIN_QUOTE_WORDS = 4;

	private const MAX_CITATIONS = 20;

	/**
	 * @param Closure(Reference): array{found: bool, verses: list<array{chapter: int, verse: int, text: string}>, truncated?: bool} $lookup
	 *        Returns found = false for a passage that does not exist, and an empty verse
	 *        list with found = true when the text could not be loaded.
	 */
	public function __construct( private readonly Closure $lookup ) {}

	/**
	 * @return list<array{reference: string, status: string, verses: list<array{chapter: int, verse: int, text: string}>}>
	 */
	public function check( string $answer ): array {
		$citations = Reference::find_all( $answer );
		$quotes    = $this->assign_quotes( $answer, $citations );
		$results   = array();

		foreach ( $citations as $index => $citation ) {
			$reference = $citation['reference'];
			$label     = $reference ? $reference->label() : $citation['raw'];

			if ( ! isset( $results[ $label ] ) ) {
				if ( count( $results ) >= self::MAX_CITATIONS ) {
					continue;
				}
				$results[ $label ] = $this->look_up( $label, $reference );
			}
			if ( self::VERIFIED !== $results[ $label ]['status'] || $results[ $label ]['truncated'] ) {
				continue;
			}

			$passage = implode( ' ', array_column( $results[ $label ]['verses'], 'text' ) );
			foreach ( $quotes[ $index ] ?? array() as $quote ) {
				if ( ! $this->contains( $passage, $quote ) ) {
					$results[ $label ]['status'] = self::MISQUOTED;
				}
			}
		}

		return array_values(
			array_map(
				static function ( array $result ): array {
					unset( $result['truncated'] );
					return $result;
				},
				$results
			)
		);
	}

	private function look_up( string $label, ?Reference $reference ): array {
		$passage = $reference ? ( $this->lookup )( $reference ) : array(
			'found'  => false,
			'verses' => array(),
		);
		$status  = self::VERIFIED;
		if ( ! $passage['found'] ) {
			$status = self::NOT_FOUND;
		} elseif ( ! $passage['verses'] ) {
			$status = self::UNAVAILABLE;
		}
		return array(
			'reference' => $label,
			'status'    => $status,
			'verses'    => $passage['verses'],
			'truncated' => $passage['truncated'] ?? false,
		);
	}

	/**
	 * Pairs each quotation with the closest reference: "..." (John 3:16) or John 3:16 says "...".
	 *
	 * @return array<int, list<string>> Citation index => quotations.
	 */
	private function assign_quotes( string $answer, array $citations ): array {
		preg_match_all( '/“([^“”]+)”|"([^"\n]+)"/u', $answer, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );

		$assigned = array();
		foreach ( $matches as $match ) {
			$quote = $match[2][0] ?? $match[1][0];
			if ( count( $this->words( $quote ) ) < self::MIN_QUOTE_WORDS ) {
				continue;
			}

			$start   = $match[0][1];
			$end     = $start + strlen( $match[0][0] );
			$closest = null;
			$best    = self::MAX_DISTANCE;
			foreach ( $citations as $index => $citation ) {
				$after    = $citation['offset'] - $end;
				$before   = $start - ( $citation['offset'] + strlen( $citation['raw'] ) );
				$distance = max( $after, $before );
				$between  = $after >= 0 ? substr( $answer, $end, $after ) : substr( $answer, $end - strlen( $match[0][0] ) - max( 0, $before ), max( 0, $before ) );

				// A quotation belongs to a reference in its own paragraph.
				if ( $distance >= 0 && $distance <= $best && ! str_contains( $between, "\n\n" ) ) {
					$best    = $distance;
					$closest = $index;
				}
			}
			if ( null !== $closest ) {
				$assigned[ $closest ][] = $quote;
			}
		}
		return $assigned;
	}

	/**
	 * Compares words only, so punctuation, case and "..." gaps do not matter.
	 */
	private function contains( string $passage, string $quote ): bool {
		$haystack = ' ' . implode( ' ', $this->words( $passage ) ) . ' ';
		foreach ( preg_split( '/…|\.{3}|\[[^\]]*\]/u', $quote ) as $segment ) {
			$needle = implode( ' ', $this->words( $segment ) );
			if ( '' !== $needle && ! str_contains( $haystack, " $needle " ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * @return list<string>
	 */
	private function words( string $text ): array {
		$text = str_replace( array( '’', '‘', "'" ), '', mb_strtolower( $text ) );
		preg_match_all( '/[\p{L}\p{N}]+/u', $text, $matches );
		return $matches[0];
	}
}
