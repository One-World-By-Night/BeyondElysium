<?php

namespace BeyondElysium\Tests\Unit;

use BeyondElysium\Services\Catalog_Citation;
use PHPUnit\Framework\TestCase;

/**
 * The Mage rotes the MET-Mechanics sheet adds to the rote list.
 */
class RoteNamesCatalogTest extends TestCase {

	private const CATALOG = BE_PLUGIN_PATH . '/data/catalog/blocks/';

	private const ITEM_KEYS = [ 'name', 'cost', 'tier', 'group', 'subgroup', 'source', 'note', 'description', 'approval', 'reason', 'approval_by_value', 'prerequisites' ];

	private const ADDED = 270;

	/** The rotes the sheet gives no Sphere for ('Any'): each costs its rank's number of points and needs no Sphere. */
	private const ANY_SPHERE = [
		'The Tune of Pan'      => '1',
		"Courtier's Senses"    => '2',
		"Merchant's Appraisal" => '2',
	];

	private const HELD = 804;

	private const RANK = [
		'Apprentice' => 1,
		'Initiate'   => 2,
		'Disciple'   => 3,
		'Adept'      => 4,
		'Master'     => 5,
	];

	private const SHEET_SOURCE = '/^MET-Mechanics\.xlsx, Mage row: /';

	/**
	 * @return array<string,mixed>
	 */
	private static function block( string $slug ): array {
		$block = json_decode( (string) file_get_contents( self::CATALOG . $slug . '.json' ), true );
		self::assertIsArray( $block, $slug );
		return $block['definition'];
	}

	/**
	 * @return array<int,array<string,mixed>>
	 */
	private static function rotes(): array {
		return self::block( 'mage-rotes' )['items'];
	}

	/**
	 * @return array<int,array<string,mixed>>
	 */
	private static function sheet_rotes(): array {
		return array_values(
			array_filter(
				self::rotes(),
				static fn ( array $i ): bool => (bool) preg_match( self::SHEET_SOURCE, (string) ( $i['source'] ?? '' ) )
			)
		);
	}

	/**
	 * @return array<string,mixed>|null
	 */
	private static function rote( string $name ): ?array {
		foreach ( self::rotes() as $rote ) {
			if ( $rote['name'] === $name ) {
				return $rote;
			}
		}
		return null;
	}

	/**
	 * A name with its leading article and a plural's last s left out, folded.
	 */
	private static function unit_name( string $name ): string {
		$name = (string) preg_replace( '/^(a|an|the)\s+/iu', '', trim( $name ) );
		$name = (string) preg_replace( '/[^\p{L}\p{N}]+/u', '', mb_strtolower( $name ) );
		return strlen( $name ) > 4 && str_ends_with( $name, 's' ) ? substr( $name, 0, -1 ) : $name;
	}

	/**
	 * The Sphere sets a note names, in order, each a list of [Sphere, level].
	 *
	 * @return array<int,array<int,array{0:string,1:int}>>
	 */
	private static function note_sets( string $note ): array {
		$body = str_starts_with( $note, 'Level' ) && str_contains( $note, '—' ) ? explode( '—', $note, 2 )[1] : $note;
		$sets = [];
		foreach ( explode( ';', $body ) as $text ) {
			$set = [];
			foreach ( explode( ',', $text ) as $term ) {
				self::assertSame( 1, preg_match( '/^\s*(\w+(?: Sphere)?):\s*(Apprentice|Initiate|Disciple|Adept|Master)\s*$/u', $term, $m ), "note term '{$term}' in '{$note}'" );
				$set[] = [ $m[1], self::RANK[ $m[2] ] ];
			}
			$sets[] = $set;
		}
		return $sets;
	}

	/**
	 * @return array<string,string>
	 */
	private static function portuguese(): array {
		$rows = [];
		$fh   = fopen( BE_PLUGIN_PATH . '/data/translations/pt_BR.csv', 'r' );
		self::assertNotFalse( $fh );
		fgetcsv( $fh, 0, ',', '"', '' );
		while ( ( $row = fgetcsv( $fh, 0, ',', '"', '' ) ) !== false ) {
			$rows[ $row[0] ] = $row[1] ?? '';
		}
		fclose( $fh );
		return $rows;
	}

	public function test_the_sheet_adds_the_pinned_number_of_rotes_and_none_that_were_held_move(): void {
		$all = self::rotes();
		$this->assertCount( self::ADDED, self::sheet_rotes() );
		$this->assertCount( self::HELD + self::ADDED, $all );
		$this->assertSame( 'Access This', $all[0]['name'] );
		$this->assertSame( 'Zen and the Art of Panhandling', $all[ self::HELD - 1 ]['name'] );
		foreach ( array_slice( $all, 0, self::HELD ) as $i => $rote ) {
			$this->assertDoesNotMatchRegularExpression( self::SHEET_SOURCE, (string) $rote['source'], "held rote {$i} {$rote['name']}" );
		}
	}

	public function test_every_rote_the_sheet_adds_has_the_blocks_own_keys_and_no_price_of_its_own(): void {
		foreach ( self::sheet_rotes() as $rote ) {
			$this->assertSame( self::ITEM_KEYS, array_keys( $rote ), $rote['name'] );
			foreach ( [ 'tier', 'group', 'subgroup', 'description', 'approval', 'reason' ] as $key ) {
				$this->assertNull( $rote[ $key ], "{$rote['name']} {$key}" );
			}
			$this->assertSame( self::ANY_SPHERE[ $rote['name'] ] ?? null, $rote['cost'], "{$rote['name']} cost" );
			$this->assertSame( [], $rote['approval_by_value'], $rote['name'] );
			$this->assertNotEmpty( $rote['note'], $rote['name'] );
		}
	}

	public function test_every_rote_the_sheet_adds_needs_the_cheapest_set_its_note_names(): void {
		$spheres = array_column( self::block( 'mage-spheres' )['powers'], 'name' );
		foreach ( self::sheet_rotes() as $rote ) {
			if ( isset( self::ANY_SPHERE[ $rote['name'] ] ) ) {
				$this->assertSame( [], $rote['prerequisites'], $rote['name'] );
				continue;
			}
			$sets = self::note_sets( (string) $rote['note'] );
			$best = $sets[0];
			foreach ( $sets as $set ) {
				if ( array_sum( array_column( $set, 1 ) ) < array_sum( array_column( $best, 1 ) ) ) {
					$best = $set;
				}
			}
			$expected = array_map(
				static fn ( array $term ): array => [
					'block_slug' => 'mage-spheres',
					'power'      => $term[0],
					'min_level'  => $term[1],
				],
				$best
			);
			$this->assertSame( $expected, $rote['prerequisites'], $rote['name'] );
			$names = array_column( $rote['prerequisites'], 'power' );
			$this->assertSame( $names, array_values( array_unique( $names ) ), $rote['name'] );
			foreach ( $names as $name ) {
				$this->assertContains( $name, $spheres, $rote['name'] );
			}
		}
	}

	public function test_a_rote_with_one_set_of_spheres_is_levelled_by_its_highest_rank(): void {
		foreach ( self::sheet_rotes() as $rote ) {
			$sets = self::note_sets( (string) $rote['note'] );
			if ( isset( self::ANY_SPHERE[ $rote['name'] ] ) ) {
				$this->assertSame( 1, preg_match( '/^Level (\d) — Any Sphere: /u', (string) $rote['note'], $m ), $rote['name'] );
				$this->assertSame( self::ANY_SPHERE[ $rote['name'] ], $m[1], $rote['name'] );
				continue;
			}
			if ( 1 !== count( $sets ) ) {
				$this->assertStringStartsNotWith( 'Level', (string) $rote['note'], $rote['name'] );
				continue;
			}
			$this->assertSame( 1, preg_match( '/^Level (\d) — /u', (string) $rote['note'], $m ), $rote['name'] );
			$this->assertSame( max( array_column( $sets[0], 1 ) ), (int) $m[1], $rote['name'] );
		}
	}

	public function test_a_rote_the_sheet_prints_in_several_sets_of_spheres_keeps_every_set_and_the_cheapest_is_the_prerequisite(): void {
		$sucker = self::rote( 'Spot the Sucker' );
		$this->assertNotNull( $sucker );
		$this->assertSame( 'Life: Apprentice; Mind: Apprentice; Life: Apprentice, Entropy: Apprentice; Mind: Apprentice, Entropy: Apprentice', $sucker['note'] );
		$this->assertSame( [ [ 'mage-spheres', 'Life', 1 ] ], array_map( static fn ( array $p ): array => [ $p['block_slug'], $p['power'], $p['min_level'] ], $sucker['prerequisites'] ) );

		$capiche = self::rote( 'Capiche?' );
		$this->assertNotNull( $capiche );
		$this->assertSame( 'Mind: Initiate; Entropy: Disciple', $capiche['note'] );
		$this->assertSame( [ [ 'Mind', 2 ] ], array_map( static fn ( array $p ): array => [ $p['power'], $p['min_level'] ], $capiche['prerequisites'] ) );
	}

	public function test_a_single_sphere_effect_the_laws_of_ascension_print_is_a_rote_of_that_sphere(): void {
		$rote = self::rote( 'Rip the Man-Body' );
		$this->assertNotNull( $rote );
		$this->assertSame( 'Level 3 — Life: Disciple', $rote['note'] );
		$this->assertSame( 'MET-Mechanics.xlsx, Mage row: Laws of Ascension', $rote['source'] );
		$this->assertSame( [ [ 'mage-spheres', 'Life', 3 ] ], array_map( static fn ( array $p ): array => [ $p['block_slug'], $p['power'], $p['min_level'] ], $rote['prerequisites'] ) );
	}

	public function test_a_rote_from_two_books_names_both(): void {
		$shield = self::rote( 'Shield of Soul' );
		$this->assertNotNull( $shield );
		$this->assertSame( 'MET-Mechanics.xlsx, Mage row: Forged by Dragon Fire, pg. 79; The Infinite Tapestry, pg. 183', $shield['source'] );
		$this->assertSame( 'Level 3 — Prime: Disciple, Spirit: Initiate', $shield['note'] );
	}

	public function test_every_source_the_sheet_writes_names_a_book(): void {
		foreach ( self::sheet_rotes() as $rote ) {
			$this->assertNotNull( Catalog_Citation::book_of( (string) $rote['source'] ), "{$rote['name']}: {$rote['source']}" );
		}
	}

	public function test_a_rote_the_sheet_adds_is_held_once(): void {
		$held = [];
		foreach ( self::rotes() as $rote ) {
			$key          = self::unit_name( (string) $rote['name'] );
			$held[ $key ] = ( $held[ $key ] ?? 0 ) + 1;
		}
		foreach ( self::sheet_rotes() as $rote ) {
			$this->assertSame( 1, $held[ self::unit_name( (string) $rote['name'] ) ], "{$rote['name']} is held more than once" );
		}
	}

	public function test_what_the_sheet_leaves_for_the_owner_is_not_added(): void {
		foreach ( [ 'Aegis Magicus', 'Akashic Cliff Notes', 'Cool Glamor', 'Penance for the Siccari', "Dionysius' Gift", "Morpheus' Kiss", 'Spoliatio Posterus ad Pensio Nam Nunc' ] as $name ) {
			$this->assertNull( self::rote( $name ), $name );
		}
		$this->assertNotNull( self::rote( 'Akashic Cliffs Notes' ), 'the spelling BE holds stays' );
	}

	public function test_a_sheet_spelling_the_owner_called_the_same_is_an_alias_of_the_held_rote(): void {
		$aliases = [
			'Akashic Cliffs Notes'                => 'Akashic Cliff Notes',
			'Cool Glamour'                        => 'Cool Glamor',
			"Dionysus's Gift"                     => "Dionysius' Gift",
			'Morpheus’s Kiss'                     => "Morpheus' Kiss",
			'Penance for the Sicarii'             => 'Penance for the Siccari',
			'Spoliato Posterus ad Pensio Nam Nunc' => 'Spoliatio Posterus ad Pensio Nam Nunc',
		];
		foreach ( $aliases as $held => $spelling ) {
			$rote = self::rote( $held );
			$this->assertNotNull( $rote, $held );
			$this->assertSame( [ $spelling ], $rote['aliases'], $held );
		}
	}

	public function test_a_rote_the_sheet_words_with_its_own_name_for_a_sphere_is_read_through_the_owners_terms(): void {
		$blindsided = self::rote( 'Blindsided' );
		$this->assertNotNull( $blindsided );
		$this->assertSame(
			[ [ 'Correspondence', 3 ], [ 'Prime', 2 ] ],
			array_map( static fn ( array $p ): array => [ $p['power'], $p['min_level'] ], $blindsided['prerequisites'] ),
			'Connection is Correspondence and the cheapest set is the prerequisite'
		);
		$disappear = self::rote( 'I Disappear' );
		$this->assertNotNull( $disappear );
		$this->assertSame( 'Correspondence: Disciple, Forces: Initiate; Correspondence: Disciple, Forces: Initiate, Mind: Initiate', $disappear['note'] );
	}

	public function test_the_portuguese_names_are_in_the_translation_file(): void {
		$pt = self::portuguese();
		$this->assertSame( 'Rasgar o Corpo de Homem', $pt['Rip the Man-Body'] );
		$this->assertSame( 'Desviar Balas', $pt['Deflect Bullets'] );
		$this->assertSame( 'Escudo da Alma', $pt['Shield of Soul'] );
		$have = 0;
		foreach ( self::sheet_rotes() as $rote ) {
			$have += isset( $pt[ $rote['name'] ] ) ? 1 : 0;
		}
		$this->assertGreaterThanOrEqual( 232, $have );
	}
}
