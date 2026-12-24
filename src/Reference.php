<?php
/**
 * A parsed Bible reference, such as "1 Cor 13:4-7".
 *
 * Has no WordPress dependencies, so it can be unit tested on its own.
 *
 * @package BibleStudyAI
 */

namespace BibleStudyAI;

final class Reference {

	/**
	 * USFM book ID => [ name, chapters, abbreviations ].
	 *
	 * Abbreviations that are also ordinary English words ("Is", "Am", "So") are left
	 * out on purpose: "Am 3" in a sentence is far more often a typo than Amos.
	 */
	private const BOOKS = array(
		'GEN' => array( 'Genesis', 50, array( 'Gen' ) ),
		'EXO' => array( 'Exodus', 40, array( 'Exod', 'Exo', 'Ex' ) ),
		'LEV' => array( 'Leviticus', 27, array( 'Lev' ) ),
		'NUM' => array( 'Numbers', 36, array( 'Num' ) ),
		'DEU' => array( 'Deuteronomy', 34, array( 'Deut', 'Dt' ) ),
		'JOS' => array( 'Joshua', 24, array( 'Josh' ) ),
		'JDG' => array( 'Judges', 21, array( 'Judg', 'Jdg' ) ),
		'RUT' => array( 'Ruth', 4, array() ),
		'1SA' => array( '1 Samuel', 31, array( '1 Sam' ) ),
		'2SA' => array( '2 Samuel', 24, array( '2 Sam' ) ),
		'1KI' => array( '1 Kings', 22, array( '1 Kgs' ) ),
		'2KI' => array( '2 Kings', 25, array( '2 Kgs' ) ),
		'1CH' => array( '1 Chronicles', 29, array( '1 Chron', '1 Chr' ) ),
		'2CH' => array( '2 Chronicles', 36, array( '2 Chron', '2 Chr' ) ),
		'EZR' => array( 'Ezra', 10, array() ),
		'NEH' => array( 'Nehemiah', 13, array( 'Neh' ) ),
		'EST' => array( 'Esther', 10, array( 'Esth' ) ),
		'JOB' => array( 'Job', 42, array() ),
		'PSA' => array( 'Psalms', 150, array( 'Psalm', 'Pss', 'Psa', 'Ps' ) ),
		'PRO' => array( 'Proverbs', 31, array( 'Prov' ) ),
		'ECC' => array( 'Ecclesiastes', 12, array( 'Eccles', 'Eccl' ) ),
		'SNG' => array( 'Song of Solomon', 8, array( 'Song of Songs', 'Song' ) ),
		'ISA' => array( 'Isaiah', 66, array( 'Isa' ) ),
		'JER' => array( 'Jeremiah', 52, array( 'Jer' ) ),
		'LAM' => array( 'Lamentations', 5, array( 'Lam' ) ),
		'EZK' => array( 'Ezekiel', 48, array( 'Ezek' ) ),
		'DAN' => array( 'Daniel', 12, array( 'Dan' ) ),
		'HOS' => array( 'Hosea', 14, array( 'Hos' ) ),
		'JOL' => array( 'Joel', 3, array() ),
		'AMO' => array( 'Amos', 9, array() ),
		'OBA' => array( 'Obadiah', 1, array( 'Obad' ) ),
		'JON' => array( 'Jonah', 4, array( 'Jon' ) ),
		'MIC' => array( 'Micah', 7, array( 'Mic' ) ),
		'NAM' => array( 'Nahum', 3, array( 'Nah' ) ),
		'HAB' => array( 'Habakkuk', 3, array( 'Hab' ) ),
		'ZEP' => array( 'Zephaniah', 3, array( 'Zeph' ) ),
		'HAG' => array( 'Haggai', 2, array( 'Hag' ) ),
		'ZEC' => array( 'Zechariah', 14, array( 'Zech' ) ),
		'MAL' => array( 'Malachi', 4, array( 'Mal' ) ),
		'MAT' => array( 'Matthew', 28, array( 'Matt', 'Mt' ) ),
		'MRK' => array( 'Mark', 16, array( 'Mk' ) ),
		'LUK' => array( 'Luke', 24, array( 'Lk' ) ),
		'JHN' => array( 'John', 21, array( 'Jn' ) ),
		'ACT' => array( 'Acts', 28, array() ),
		'ROM' => array( 'Romans', 16, array( 'Rom' ) ),
		'1CO' => array( '1 Corinthians', 16, array( '1 Cor' ) ),
		'2CO' => array( '2 Corinthians', 13, array( '2 Cor' ) ),
		'GAL' => array( 'Galatians', 6, array( 'Gal' ) ),
		'EPH' => array( 'Ephesians', 6, array( 'Eph' ) ),
		'PHP' => array( 'Philippians', 4, array( 'Phil' ) ),
		'COL' => array( 'Colossians', 4, array( 'Col' ) ),
		'1TH' => array( '1 Thessalonians', 5, array( '1 Thess' ) ),
		'2TH' => array( '2 Thessalonians', 3, array( '2 Thess' ) ),
		'1TI' => array( '1 Timothy', 6, array( '1 Tim' ) ),
		'2TI' => array( '2 Timothy', 4, array( '2 Tim' ) ),
		'TIT' => array( 'Titus', 3, array() ),
		'PHM' => array( 'Philemon', 1, array( 'Phlm' ) ),
		'HEB' => array( 'Hebrews', 13, array( 'Heb' ) ),
		'JAS' => array( 'James', 5, array( 'Jas' ) ),
		'1PE' => array( '1 Peter', 5, array( '1 Pet' ) ),
		'2PE' => array( '2 Peter', 3, array( '2 Pet' ) ),
		'1JN' => array( '1 John', 5, array( '1 Jn' ) ),
		'2JN' => array( '2 John', 1, array( '2 Jn' ) ),
		'3JN' => array( '3 John', 1, array( '3 Jn' ) ),
		'JUD' => array( 'Jude', 1, array() ),
		'REV' => array( 'Revelation', 22, array( 'Revelations', 'Rev' ) ),
	);

	private function __construct(
		public readonly string $book,
		public readonly int $chapter,
		public readonly ?int $verse,
		public readonly int $end_chapter,
		public readonly ?int $end_verse
	) {}

	/**
	 * Parses a string that should be a single reference and nothing else.
	 */
	public static function parse( string $text ): ?self {
		$text = trim( $text );
		if ( ! preg_match( '/^' . self::pattern() . '$/iu', $text, $match ) ) {
			return null;
		}
		return self::from_match( $match );
	}

	/**
	 * Finds every reference in a block of prose.
	 *
	 * @return list<array{raw: string, offset: int, reference: ?self}> The reference is null when
	 *         the text looks like a citation but the chapter cannot exist, e.g. "John 45:2".
	 */
	public static function find_all( string $text ): array {
		// Case-sensitive, so "mark 3 items" is not read as the Gospel of Mark.
		preg_match_all( '/(?<![\p{L}\p{N}])' . self::pattern() . '(?![\p{L}\p{N}])/u', $text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL );

		$found = array();
		foreach ( $matches as $match ) {
			$values = array_map( static fn( $group ) => $group[0], $match );

			// A bare "Name 3" only counts when the book is written out in full.
			if ( null === ( $values['verse'] ?? null ) && ! self::is_full_name( $values['book'] ) ) {
				continue;
			}
			$found[] = array(
				'raw'       => $match[0][0],
				'offset'    => $match[0][1],
				'reference' => self::from_match( $values ),
			);
		}
		return $found;
	}

	public function label(): string {
		$name  = 'PSA' === $this->book ? 'Psalm' : self::BOOKS[ $this->book ][0];
		$label = $name . ' ' . $this->chapter;
		if ( null === $this->verse ) {
			return $this->end_chapter > $this->chapter ? $label . '-' . $this->end_chapter : $label;
		}
		$label .= ':' . $this->verse;
		if ( $this->end_chapter > $this->chapter ) {
			return $label . '-' . $this->end_chapter . ':' . $this->end_verse;
		}
		return $this->end_verse > $this->verse ? $label . '-' . $this->end_verse : $label;
	}

	/**
	 * Whether a verse falls inside this reference.
	 */
	public function includes( int $chapter, int $verse ): bool {
		if ( $chapter < $this->chapter || $chapter > $this->end_chapter ) {
			return false;
		}
		if ( null === $this->verse ) {
			return true;
		}
		$after_start = $chapter > $this->chapter || $verse >= $this->verse;
		$before_end  = $chapter < $this->end_chapter || $verse <= $this->end_verse;
		return $after_start && $before_end;
	}

	private static function pattern(): string {
		static $pattern = null;
		if ( null !== $pattern ) {
			return $pattern;
		}

		$names = array_keys( self::aliases() );
		usort( $names, static fn( $a, $b ) => strlen( $b ) <=> strlen( $a ) );

		$alternatives = array_map(
			static function ( string $name ): string {
				$quoted = preg_quote( $name, '/' );
				// "1 John" may also be written "1John", "I John" or "First John".
				$ordinals = array(
					'1' => '(?:1(?:st)?|I|First)',
					'2' => '(?:2(?:nd)?|II|Second)',
					'3' => '(?:3(?:rd)?|III|Third)',
				);
				if ( isset( $ordinals[ $name[0] ] ) ) {
					return $ordinals[ $name[0] ] . '\s*' . substr( $quoted, 2 );
				}
				return $quoted;
			},
			$names
		);

		$pattern = '(?<book>' . implode( '|', $alternatives ) . ')\.?\s+(?<chapter>\d{1,3})'
			. '(?:\s*:\s*(?<verse>\d{1,3}))?'
			. '(?:\s*[-\x{2010}-\x{2014}]\s*(?:(?<endchapter>\d{1,3})\s*:\s*)?(?<end>\d{1,3}))?';
		return $pattern;
	}

	/**
	 * @return array<string, string> Name or abbreviation => book ID.
	 */
	private static function aliases(): array {
		static $aliases = array();
		if ( ! $aliases ) {
			foreach ( self::BOOKS as $id => list( $name, , $short ) ) {
				foreach ( array( $name, ...$short ) as $alias ) {
					$aliases[ $alias ] = $id;
				}
			}
		}
		return $aliases;
	}

	private static function book_id( string $name ): ?string {
		static $lookup = array();
		if ( ! $lookup ) {
			foreach ( self::aliases() as $alias => $id ) {
				$lookup[ strtolower( str_replace( ' ', '', $alias ) ) ] = $id;
			}
		}
		$key = strtolower( (string) preg_replace( '/\s+/', '', $name ) );
		if ( isset( $lookup[ $key ] ) ) {
			return $lookup[ $key ];
		}
		$key = (string) preg_replace( array( '/^(3rd|iii|third)/', '/^(2nd|ii|second)/', '/^(1st|i|first)/' ), array( '3', '2', '1' ), $key, 1 );
		return $lookup[ $key ] ?? null;
	}

	private static function is_full_name( string $name ): bool {
		$id = self::book_id( $name );
		return null !== $id && ( 'PSA' === $id || strlen( $name ) >= strlen( self::BOOKS[ $id ][0] ) );
	}

	/**
	 * @param array<string|int, string|null> $match Named regex groups.
	 */
	private static function from_match( array $match ): ?self {
		$int  = static fn( string $key ): ?int => isset( $match[ $key ] ) && '' !== $match[ $key ] ? (int) $match[ $key ] : null;
		$book = self::book_id( (string) $match['book'] );
		if ( null === $book ) {
			return null;
		}

		$chapter     = (int) $match['chapter'];
		$verse       = $int( 'verse' );
		$end         = $int( 'end' );
		$end_chapter = $int( 'endchapter' );
		$chapters    = self::BOOKS[ $book ][1];

		// One-chapter books are cited by verse alone: "Jude 3" is Jude 1:3.
		if ( 1 === $chapters && null === $verse && ( $chapter > 1 || null !== $end ) ) {
			$verse   = $chapter;
			$chapter = 1;
		}

		if ( null === $verse ) {
			// A range of whole chapters, "Matthew 5-7", or the odd "John 3-4:2".
			$end_chapter = $end_chapter ?? $end ?? $chapter;
			$end         = null;
		} else {
			$end_chapter = $end_chapter ?? $chapter;
			$end         = $end ?? $verse;
		}

		$valid = $chapter >= 1
			&& $end_chapter >= $chapter
			&& $end_chapter <= $chapters
			&& ( null === $verse || $verse >= 1 )
			&& ( null === $verse || $end_chapter > $chapter || $end >= $verse );

		return $valid ? new self( $book, $chapter, $verse, $end_chapter, $end ) : null;
	}
}
