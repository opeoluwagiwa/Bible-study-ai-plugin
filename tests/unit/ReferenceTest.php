<?php

use BibleStudyAI\Reference;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReferenceTest extends TestCase {

	public static function valid(): array {
		return array(
			array( 'John 3:16', 'John 3:16' ),
			array( 'jn 3:16', 'John 3:16' ),
			array( '1 Cor. 13:4-7', '1 Corinthians 13:4-7' ),
			array( '1Cor 13:4–7', '1 Corinthians 13:4-7' ),
			array( 'I John 4:8', '1 John 4:8' ),
			array( 'First John 4:8', '1 John 4:8' ),
			array( '2nd Timothy 3:16', '2 Timothy 3:16' ),
			array( 'III John 4', '3 John 1:4' ),
			array( 'Isaiah 53:5', 'Isaiah 53:5' ),
			array( 'Song of Songs 2:1', 'Song of Solomon 2:1' ),
			array( 'Psalms 23', 'Psalm 23' ),
			array( 'Matthew 5-7', 'Matthew 5-7' ),
			array( 'Genesis 1:1-2:3', 'Genesis 1:1-2:3' ),
			array( 'Jude 3', 'Jude 1:3' ),
			array( 'Jude 3-5', 'Jude 1:3-5' ),
			array( 'Jude 1', 'Jude 1' ),
		);
	}

	#[DataProvider( 'valid' )]
	public function test_parses( string $input, string $label ): void {
		$this->assertSame( $label, Reference::parse( $input )?->label() );
	}

	public static function invalid(): array {
		return array(
			array( '' ),
			array( 'John' ),
			array( 'John 22:1' ),
			array( 'John 3:0' ),
			array( 'John 0' ),
			array( 'John 3:16-4' ),
			array( 'Genesis 2:3-1:1' ),
			array( 'Hezekiah 3:16' ),
			array( '4 John 1:1' ),
			array( 'John 3:16 and more' ),
		);
	}

	#[DataProvider( 'invalid' )]
	public function test_rejects( string $input ): void {
		$this->assertNull( Reference::parse( $input ) );
	}

	public function test_every_book_name_round_trips(): void {
		$books = ( new ReflectionClass( Reference::class ) )->getConstant( 'BOOKS' );
		$this->assertCount( 66, $books );
		foreach ( $books as $id => list( $name, $chapters, $short ) ) {
			foreach ( array( $name, ...$short ) as $alias ) {
				$this->assertSame( $id, Reference::parse( "$alias 1:1" )?->book, $alias );
			}
			$this->assertNotNull( Reference::parse( "$name $chapters:1" ), $name );
			$this->assertNull( Reference::parse( "$name " . ( $chapters + 1 ) . ':1' ), $name );
		}
	}

	public function test_finds_references_in_prose(): void {
		$text  = 'Compare Rom 8:28 with 1 Peter 1:6-7. In Acts 2 the church grows (see also Phil. 4:13).';
		$found = array_map( static fn( $item ) => $item['reference']?->label(), Reference::find_all( $text ) );
		$this->assertSame( array( 'Romans 8:28', '1 Peter 1:6-7', 'Acts 2', 'Philippians 4:13' ), $found );
	}

	public function test_ignores_ordinary_words(): void {
		$text = 'Please mark 3 items. Is 5 enough? I am 30. My job 2 years ago. Dan 7 is his nickname. Song 4 on the album.';
		$this->assertSame( array(), Reference::find_all( $text ) );
	}

	public function test_reports_impossible_chapters(): void {
		$found = Reference::find_all( 'As John 45:2 says' );
		$this->assertCount( 1, $found );
		$this->assertNull( $found[0]['reference'] );
	}

	public function test_includes_verses_across_chapters(): void {
		$reference = Reference::parse( 'Genesis 1:30-2:3' );
		$this->assertFalse( $reference->includes( 1, 29 ) );
		$this->assertTrue( $reference->includes( 1, 31 ) );
		$this->assertTrue( $reference->includes( 2, 3 ) );
		$this->assertFalse( $reference->includes( 2, 4 ) );
	}
}
