<?php

namespace BeyondElysium\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The Wraith creature type lists its combination Arcanoi and its Shadecraft, and its two Arcanoi blocks (the book's and the
 * OWBN packet's) hold the same families with the sheet's added powers.
 */
class WraithArcanoiSectionsTest extends TestCase {

	private const CATALOG = BE_PLUGIN_PATH . '/data/catalog/';

	/**
	 * @return array<string,mixed>
	 */
	private static function file( string $path ): array {
		$file = json_decode( (string) file_get_contents( self::CATALOG . $path ), true );
		self::assertIsArray( $file, $path );
		return $file;
	}

	/**
	 * @return array<string,mixed>|null
	 */
	private static function section( array $sections, string $block_slug ): ?array {
		foreach ( $sections as $section ) {
			if ( ( $section['block_slug'] ?? '' ) === $block_slug ) {
				return $section;
			}
		}
		return null;
	}

	/**
	 * @return array<string,array{0:string,1:string,2:int}>
	 */
	public static function new_sections(): array {
		return [
			'combination' => [ 'wraith-combo-arcanoi', 'Combination Arcanoi', 64 ],
			'shadecraft'  => [ 'wraith-shadecraft', 'Shadecraft', 65 ],
		];
	}

	/**
	 * @dataProvider new_sections
	 */
	public function test_the_stack_lists_the_section_after_the_arcanoi( string $slug, string $label, int $order ): void {
		$sections = self::file( 'stacks/wraith.json' )['definition']['sections'];
		$section  = self::section( $sections, $slug );

		$this->assertNotNull( $section, "the Wraith stack has no {$label} section" );
		$this->assertSame( $label, $section['label'] );
		$this->assertSame( $order, $section['display_order'] );
		$this->assertFalse( $section['required'] );
		$this->assertGreaterThan( self::section( $sections, 'wraith-arcanoi' )['display_order'], $section['display_order'] );
	}

	/**
	 * @return array<string,array{0:string}>
	 */
	public static function full_templates(): array {
		return [
			'sheet_full' => [ 'templates/wraith.sheet_full.json' ],
			'npc_full'   => [ 'templates/wraith.npc_full.json' ],
		];
	}

	/**
	 * @dataProvider full_templates
	 */
	public function test_each_full_template_shows_both_sections_beside_the_arcanoi( string $path ): void {
		$sections = self::file( $path )['definition']['sections'];
		$slugs    = array_column( $sections, 'block_slug' );
		$at       = array_search( 'wraith-arcanoi', $slugs, true );

		$this->assertSame( 'wraith-combo-arcanoi', $slugs[ $at + 1 ], "{$path}: the combination Arcanoi follow the Arcanoi" );
		$this->assertSame( 'wraith-shadecraft', $slugs[ $at + 2 ], "{$path}: Shadecraft follows the combination Arcanoi" );
		$this->assertSame( range( 1, count( $sections ) ), array_column( $sections, 'order' ), 'the sections stay numbered one to n' );
		$this->assertSame( 'Combination Arcanoi', self::section( $sections, 'wraith-combo-arcanoi' )['title'] );
		$this->assertSame( 'Shadecraft', self::section( $sections, 'wraith-shadecraft' )['title'] );
	}

	public function test_the_two_lists_hold_the_sheets_unranked_entries_with_no_price(): void {
		$combo = self::file( 'blocks/wraith-combo-arcanoi.json' );
		$shade = self::file( 'blocks/wraith-shadecraft.json' );

		$this->assertSame( 'trait_list', $combo['section_type'] );
		$this->assertSame( 'trait_list', $shade['section_type'] );
		$this->assertCount( 14, $combo['definition']['items'] );
		$this->assertCount( 11, $shade['definition']['items'] );
		foreach ( $combo['definition']['items'] as $item ) {
			$this->assertNull( $item['cost'], $item['name'] );
			$this->assertStringContainsString( ' / ', (string) $item['note'], "{$item['name']} names the two Arcanoi it combines" );
		}
		foreach ( $shade['definition']['items'] as $item ) {
			$this->assertNull( $item['cost'], $item['name'] );
		}
	}

	/**
	 * @return array<string,array{0:string,1:array<string,int>}>
	 */
	public static function arcanoi_blocks(): array {
		return [
			'the book'        => [ 'blocks/wraith-arcanoi.json', [ 'basic' => 4, 'intermediate' => 6, 'advanced' => 9, 'innate' => 2 ] ],
			'the OWBN packet' => [ 'blocks/owbn-wraith_arcanoi.json', [ 'basic' => 4, 'intermediate' => 7, 'advanced' => 10, 'innate' => 0 ] ],
		];
	}

	/**
	 * @dataProvider arcanoi_blocks
	 * @param array<string,int> $costs
	 */
	public function test_each_arcanoi_block_holds_the_new_families_priced_as_the_block_prices( string $path, array $costs ): void {
		$powers   = self::file( $path )['definition']['powers'];
		$families = array_column( $powers, null, 'name' );

		$this->assertCount( 43, $powers, 'the 27 held families, the 12 the sheet adds and the 4 with a level named Level N' );
		foreach ( [ 'Contaminate (Dark)', 'Corruption (Dark)', 'Hive Mind (Dark)', 'Maleficence (Dark)', 'Shroud Rending (Dark)', 'Tempest Weaving (Dark)', 'Tempestos (Dark)', 'Serendipity', 'Connaissance', 'False Life', 'Leechcraft', 'Osseum' ] as $name ) {
			$this->assertArrayHasKey( $name, $families, "{$path} lacks {$name}" );
		}
		$this->assertContains( 'Contaminate', $families['Contaminate (Dark)']['aliases'] );
		$this->assertContains( 'Larceny', $families['Larceny (Dark)']['aliases'] );

		foreach ( $powers as $family ) {
			$levels = array_column( $family['levels'], 'level' );
			$this->assertSame( [ 1, 2, 3, 4, 5 ], $levels, "{$family['name']} holds levels 1 to 5" );
			foreach ( $family['levels'] as $level ) {
				$this->assertSame( (string) $costs[ $level['tier'] ], $level['cost'], "{$family['name']} level {$level['level']}" );
				$names = array_merge( [ $level['power_name'] ], array_column( $level['alternates'] ?? [], 'power_name' ) );
				$this->assertSame( $names, array_values( array_unique( $names ) ), "{$family['name']} level {$level['level']} repeats a power" );
			}
			foreach ( $family['elder']['innate'] ?? [] as $innate ) {
				$this->assertSame( (string) $costs['innate'], $innate['cost'], "{$family['name']} innate {$innate['power_name']}" );
			}
		}
	}

	/**
	 * @dataProvider arcanoi_blocks
	 * @param array<string,int> $costs
	 */
	public function test_a_level_the_sheet_gives_no_power_for_is_named_level_and_its_number( string $path, array $costs ): void {
		$families = array_column( self::file( $path )['definition']['powers'], null, 'name' );
		$named    = [
			'Larceny (Dark)'   => [ 4 ],
			'Blightet Insight' => [ 1 ],
			'Collogue'         => [ 3 ],
			'Medical'          => [ 1, 3, 5 ],
		];
		foreach ( $named as $family => $placeholders ) {
			$this->assertArrayHasKey( $family, $families, "{$path} lacks {$family}" );
			foreach ( $families[ $family ]['levels'] as $level ) {
				if ( in_array( $level['level'], $placeholders, true ) ) {
					$this->assertSame( 'Level ' . $level['level'], $level['power_name'], "{$family} level {$level['level']}" );
					$this->assertSame( (string) $costs[ $level['tier'] ], $level['cost'], "{$family} level {$level['level']} is priced as the level is" );
				} else {
					$this->assertStringStartsNotWith( 'Level ', $level['power_name'], "{$family} level {$level['level']} keeps the sheet's power" );
				}
			}
		}
		$medical = array_column( $families['Medical']['levels'], 'power_name', 'level' );
		$this->assertSame( 'Alter Vital Signs', $medical[2] );
		$this->assertSame( 'Faint', $medical[4] );
	}

	/**
	 * @dataProvider arcanoi_blocks
	 * @param array<string,int> $costs
	 */
	public function test_the_sheets_other_spellings_of_held_powers_are_their_aliases( string $path, array $costs ): void {
		$spellings = [
			'Puppet Theater'            => 'Puppet Theatre',
			'Cowing the Bestial Spirit' => 'Cowing the Beastial Spirit',
			'Withdraw Essense'          => 'Withdraw Essence',
			'Nullify Thorns'            => 'Nullify Thorn',
			'Give Higher Passions'      => 'Give Higer Passions',
			'Shapesense'                => 'Sharp Sense',
		];
		$aliases   = [];
		foreach ( self::file( $path )['definition']['powers'] as $family ) {
			$powers = [];
			foreach ( $family['levels'] as $level ) {
				$powers = array_merge( $powers, [ $level ], $level['alternates'] ?? [] );
			}
			foreach ( $family['elder'] ?? [] as $list ) {
				$powers = array_merge( $powers, $list );
			}
			foreach ( $powers as $power ) {
				foreach ( $power['aliases'] ?? [] as $alias ) {
					$aliases[ $power['power_name'] ][] = $alias;
				}
			}
		}
		foreach ( $spellings as $held => $sheet ) {
			$this->assertContains( $sheet, $aliases[ $held ] ?? [], "{$path}: {$sheet} is an alias of {$held}" );
		}
	}

	public function test_intimidation_is_intimation_and_a_power_is_held_once(): void {
		$powers = array_column( self::file( 'blocks/wraith-arcanoi.json' )['definition']['powers'], null, 'name' );
		$this->assertArrayNotHasKey( 'Intimidation', $powers );

		$names = [];
		foreach ( $powers as $family ) {
			foreach ( $family['levels'] as $level ) {
				foreach ( array_merge( [ $level ], $level['alternates'] ?? [] ) as $power ) {
					$names[] = [ $family['name'], mb_strtolower( $power['power_name'] ) ];
				}
			}
		}
		$keys = array_map( static fn( $pair ) => $pair[0] . '|' . $pair[1], $names );
		$this->assertSame( $keys, array_values( array_unique( $keys ) ), 'no power is held twice in one family' );
		$intimation = array_column( array_filter( $names, static fn( $pair ) => $pair[0] === 'Intimation' ), 1 );
		$this->assertContains( 'impulse', $intimation, 'the Wraith 20 Intimation powers are held under Intimation' );
	}

	public function test_both_arcanoi_blocks_hold_the_same_powers_in_every_family(): void {
		$flat = static function ( string $path ): array {
			$out = [];
			foreach ( self::file( $path )['definition']['powers'] as $family ) {
				foreach ( $family['levels'] as $level ) {
					$names = array_merge( [ $level['power_name'] ], array_column( $level['alternates'] ?? [], 'power_name' ) );
					$names = array_map( static fn( $name ) => preg_replace( '/[^a-z0-9]/', '', strtolower( $name ) ), $names );
					sort( $names );
					$out[ $family['name'] ][ $level['level'] ] = $names;
				}
			}
			return $out;
		};
		$book = $flat( 'blocks/wraith-arcanoi.json' );
		$owbn = $flat( 'blocks/owbn-wraith_arcanoi.json' );

		foreach ( $book as $family => $levels ) {
			foreach ( $levels as $level => $names ) {
				$this->assertSame( $names, $owbn[ $family ][ $level ], "{$family} level {$level}: the two blocks pick from the same powers" );
			}
		}
	}
}
