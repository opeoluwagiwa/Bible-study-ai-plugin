<?php

use BibleStudyAI\CitationChecker;
use BibleStudyAI\Reference;
use PHPUnit\Framework\TestCase;

final class CitationCheckerTest extends TestCase {

	private const TEXT = array(
		'John 3:16'   => 'For God so loved the world, that he gave his only born Son, that whoever believes in him should not perish, but have eternal life.',
		'John 14:27'  => 'Peace I leave with you. My peace I give to you; not as the world gives, I give to you. Don’t let your heart be troubled, neither let it be fearful.',
		'Psalm 23:1'  => 'Yahweh is my shepherd; I shall lack nothing.',
	);

	private int $lookups = 0;

	private function statuses( string $answer ): array {
		$checker = new CitationChecker(
			function ( Reference $reference ): array {
				++$this->lookups;
				$label = $reference->label();
				if ( 'Psalm 119' === $label ) {
					return array( 'found' => true, 'verses' => array( array( 'chapter' => 119, 'verse' => 1, 'text' => 'Blessed' ) ), 'truncated' => true );
				}
				if ( 'Mark 1:1' === $label ) {
					return array( 'found' => true, 'verses' => array() );
				}
				$text = self::TEXT[ $label ] ?? null;
				return array(
					'found'  => null !== $text,
					'verses' => null === $text ? array() : array( array( 'chapter' => $reference->chapter, 'verse' => (int) $reference->verse, 'text' => $text ) ),
				);
			}
		);
		return array_column( $checker->check( $answer ), 'status', 'reference' );
	}

	public function test_correct_quote_is_verified(): void {
		$this->assertSame( array( 'John 3:16' => 'verified' ), $this->statuses( 'It says "For God so loved the world" (John 3:16).' ) );
	}

	public function test_punctuation_case_and_ellipses_do_not_matter(): void {
		$this->assertSame( array( 'John 14:27' => 'verified' ), $this->statuses( '“peace I leave with you … don\'t let your heart be troubled” (John 14:27)' ) );
	}

	public function test_changed_words_are_flagged(): void {
		$this->assertSame( array( 'John 3:16' => 'misquoted' ), $this->statuses( '"For God so loved the church that he gave" (John 3:16)' ) );
	}

	public function test_quote_after_the_reference(): void {
		$this->assertSame( array( 'Psalm 23:1' => 'misquoted' ), $this->statuses( 'Psalm 23:1 says, "The Lord is my shepherd, I shall not want."' ) );
	}

	public function test_each_quote_goes_to_the_nearest_reference(): void {
		$answer = '"For God so loved the world" (John 3:16) and "My peace I give to you" (John 14:27).';
		$this->assertSame( array( 'John 3:16' => 'verified', 'John 14:27' => 'verified' ), $this->statuses( $answer ) );
	}

	public function test_one_bad_quote_is_enough_to_flag_a_repeated_reference(): void {
		$answer = "\"For God so loved the world\" (John 3:16).\n\nLater: \"he gave his favourite Son away\" (John 3:16).";
		$this->assertSame( array( 'John 3:16' => 'misquoted' ), $this->statuses( $answer ) );
		$this->assertSame( 1, $this->lookups );
	}

	public function test_quotes_in_another_paragraph_are_left_alone(): void {
		$this->assertSame( array( 'John 3:16' => 'verified' ), $this->statuses( "She said \"this is not a verse\".\n\nJohn 3:16 is well known." ) );
	}

	public function test_invented_verses_are_reported(): void {
		$this->assertSame( array( 'John 3:99' => 'not_found', 'John 45:2' => 'not_found' ), $this->statuses( 'See John 3:99 and John 45:2.' ) );
	}

	public function test_outage_is_not_reported_as_an_invented_verse(): void {
		$this->assertSame( array( 'Mark 1:1' => 'unavailable' ), $this->statuses( 'See Mark 1:1.' ) );
	}

	public function test_quotes_from_truncated_passages_are_not_judged(): void {
		$this->assertSame( array( 'Psalm 119' => 'verified' ), $this->statuses( '"Your word is a lamp to my feet" (Psalm 119)' ) );
	}

	public function test_answer_without_references(): void {
		$this->assertSame( array(), $this->statuses( 'Hello, "how are you doing today" friend.' ) );
	}
}
