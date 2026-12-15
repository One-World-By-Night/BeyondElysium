<?php

namespace BeyondElysium\Tests\Unit;

use BeyondElysium\Services\Catalog_Citation;
use PHPUnit\Framework\TestCase;

/**
 * The Gifts the MET-Mechanics sheet adds to the Werewolf and Fera Gift blocks and their Wild West and Dark Ages variants.
 */
class GiftNamesCatalogTest extends TestCase {

	private const CATALOG = BE_PLUGIN_PATH . '/data/catalog/blocks/';

	private const BLOCKS = [
		'werewolf-gifts',
		'fera-gifts',
		'wyldwest-werewolf_gifts',
		'wyldwest-fera_gifts',
		'darkages-werewolf_gifts',
		'darkages-fera_gifts',
		'hengeyokai-werewolf_gifts',
		'hengeyokai-fera_gifts',
	];

	private const PRICE = [
		'basic'        => '3',
		'intermediate' => '6',
		'advanced'     => '9',
		'elder'        => '12',
		'legend'       => '12',
	];

	/**
	 * The Elder Gifts the sheet prints at level 6 of the Werewolf and Fera lists, by block.
	 */
	private const ELDER_GIFTS = [
		'werewolf-gifts' => [
			'Firebringer',
			'Invoked Presence',
			'Breaking the Bonds',
			'Release from Bondage',
			'Break the Bonds',
			'One on One',
			'Unstoppable Warrior',
			'Prelude to Apocalypse',
			'Thought-Form of the Twelve Ministers',
			'Becoming Uktena',
		],
		'fera-gifts'     => [
			'The Fleeing Scarab',
			'Royal Privilege',
			"Coyote's Howl",
		],
	];

	private const SHEET_SOURCE = '/^MET-Mechanics\.xlsx, Fera row: /';

	/**
	 * @return array<string,mixed>
	 */
	private static function block( string $slug ): array {
		$block = json_decode( (string) file_get_contents( self::CATALOG . $slug . '.json' ), true );
		self::assertIsArray( $block, $slug );
		return $block['definition'];
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function list_of( string $slug, string $name ): array {
		foreach ( self::block( $slug )['powers'] as $list ) {
			if ( $list['name'] === $name ) {
				return $list;
			}
		}
		self::fail( "{$slug} holds no list named {$name}" );
	}

	private static function has_list( string $slug, string $name ): bool {
		foreach ( self::block( $slug )['powers'] as $list ) {
			if ( $list['name'] === $name ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * @return array<string,mixed>|null
	 */
	private static function pick( array $list, string $tier, string $name ): ?array {
		foreach ( $list['elder'][ $tier ] ?? [] as $pick ) {
			if ( $pick['power_name'] === $name ) {
				return $pick;
			}
		}
		return null;
	}

	private static function count_picks( array $list ): int {
		$n = 0;
		foreach ( $list['elder'] as $picks ) {
			$n += count( $picks );
		}
		return $n;
	}

	/**
	 * Every pick in every Gift block: [block, list, bucket, pick].
	 *
	 * @return iterable<int,array{0:string,1:string,2:string,3:array<string,mixed>}>
	 */
	private static function every_pick(): iterable {
		foreach ( self::BLOCKS as $slug ) {
			foreach ( self::block( $slug )['powers'] as $list ) {
				foreach ( $list['elder'] as $bucket => $picks ) {
					foreach ( $picks as $pick ) {
						yield [ $slug, $list['name'], $bucket, $pick ];
					}
				}
			}
		}
	}

	public function test_every_pick_the_sheet_adds_sits_in_its_ranks_bucket_at_the_ranks_price(): void {
		$count = 0;
		foreach ( self::every_pick() as [ $slug, $list, $bucket, $pick ] ) {
			if ( ! preg_match( self::SHEET_SOURCE, (string) ( $pick['source'] ?? '' ) ) ) {
				continue;
			}
			++$count;
			$at = "{$slug} {$list} {$pick['power_name']}";
			$this->assertNull( $pick['level'], $at );
			$this->assertSame( $bucket, $pick['tier'], $at );
			$this->assertSame( self::PRICE[ $bucket ], $pick['cost'], $at );
			$this->assertSame( [ 'level', 'tier', 'power_name', 'cost', 'source' ], array_keys( $pick ), $at );
		}
		$this->assertSame( 1128, $count, 'the picks that carry the sheet as their source' );
	}

	public function test_every_source_the_sheet_writes_names_a_book(): void {
		foreach ( self::every_pick() as [ $slug, $list, , $pick ] ) {
			$source = (string) ( $pick['source'] ?? '' );
			if ( preg_match( self::SHEET_SOURCE, $source ) ) {
				$this->assertNotNull( Catalog_Citation::book_of( $source ), "{$slug} {$list} {$pick['power_name']}: {$source}" );
			}
		}
	}

	public function test_a_list_never_holds_the_same_power_twice_in_the_picks_the_sheet_adds(): void {
		$seen = [];
		foreach ( self::every_pick() as [ $slug, $list, , $pick ] ) {
			$key = $slug . '|' . $list . '|' . mb_strtolower( $pick['power_name'] );
			if ( preg_match( self::SHEET_SOURCE, (string) ( $pick['source'] ?? '' ) ) ) {
				$this->assertArrayNotHasKey( $key, $seen, "{$slug} {$list} {$pick['power_name']} is held twice" );
			}
			$seen[ $key ] = true;
		}
	}

	public function test_a_list_name_appears_once_in_a_block(): void {
		foreach ( self::BLOCKS as $slug ) {
			$names = array_column( self::block( $slug )['powers'], 'name' );
			$this->assertSame( $names, array_values( array_unique( $names ) ), $slug );
		}
	}

	public function test_the_tribes_werewolf_identity_lists_have_gifts_of_their_own(): void {
		$croatan = self::list_of( 'werewolf-gifts', 'Croatan' );
		$this->assertSame( [ 'tribe' => 'Croatan' ], $croatan['category_values'] );
		$this->assertSame( [], $croatan['levels'] );
		$this->assertSame( 16, self::count_picks( $croatan ) );
		$cookfire = self::pick( $croatan, 'basic', 'Cookfire' );
		$this->assertNotNull( $cookfire );
		$this->assertSame( '3', $cookfire['cost'] );

		$howlers = self::list_of( 'werewolf-gifts', 'White Howlers' );
		$this->assertSame( [ 'tribe' => 'White Howlers' ], $howlers['category_values'] );
		$this->assertSame( 16, self::count_picks( $howlers ) );
		$this->assertNotNull( self::pick( $howlers, 'basic', 'Shining Sigils' ) );
		$this->assertFalse( self::has_list( 'werewolf-gifts', 'White Howler' ) );
	}

	public function test_a_bracketed_garou_list_joins_its_parent_tribe_and_names_the_lodge_in_the_source(): void {
		$fangs = self::list_of( 'werewolf-gifts', 'Silver Fangs' );
		$mind  = self::pick( $fangs, 'basic', 'Austere Mind' );
		$this->assertNotNull( $mind );
		$this->assertStringEndsWith( '; Austere Howl', $mind['source'] );
		$this->assertSame( 'Tribebook: Silver Fangs, pg. 69', Catalog_Citation::book_of( $mind['source'] ) );

		foreach ( self::BLOCKS as $slug ) {
			foreach ( self::block( $slug )['powers'] as $list ) {
				$this->assertStringNotContainsString( '(', $list['name'], "{$slug} holds a bracketed list" );
			}
		}
	}

	public function test_the_nagah_castes_are_subgroup_lists_of_the_species_in_fera_identitys_spelling(): void {
		$kali = self::list_of( 'fera-gifts', 'Nagah: Kali' );
		$this->assertSame( [ 'species' => 'Nagah', 'subgroup' => 'Kali' ], $kali['category_values'] );
		$this->assertSame( 14, self::count_picks( $kali ) );
		$this->assertTrue( self::has_list( 'fera-gifts', 'Nagah: Kamaakshi' ) );
		$this->assertFalse( self::has_list( 'fera-gifts', 'Nagah: Kamakshi' ) );
	}

	public function test_a_creature_no_fera_type_maps_to_still_has_its_lists(): void {
		foreach ( [ 'Ahadi', 'Apis', 'Camazotz', 'Grondr' ] as $species ) {
			$list = self::list_of( 'fera-gifts', $species );
			$this->assertSame( [ 'species' => $species ], $list['category_values'] );
		}
		$dawn = self::list_of( 'fera-gifts', 'Apis: Dawn' );
		$this->assertSame( [ 'species' => 'Apis', 'subgroup' => 'Dawn' ], $dawn['category_values'] );
		$this->assertSame( 6, self::count_picks( $dawn ) );
	}

	public function test_ajaba_and_nezumi_stay_subgroups_of_the_creatures_BE_holds_them_under(): void {
		$this->assertFalse( self::has_list( 'fera-gifts', 'Ajaba' ) );
		$this->assertFalse( self::has_list( 'fera-gifts', 'Nezumi' ) );
		$this->assertTrue( self::has_list( 'fera-gifts', 'Bastet: Ajaba' ) );
		$this->assertTrue( self::has_list( 'fera-gifts', 'Ratkin: Nezumi' ) );
	}

	public function test_a_wild_west_or_dark_ages_printing_goes_to_its_variant_block(): void {
		$bsd = self::list_of( 'wyldwest-werewolf_gifts', 'Black Spiral Dancers' );
		$this->assertSame( [ 'tribe' => 'Black Spiral Dancers' ], $bsd['category_values'] );
		$bite = self::pick( $bsd, 'basic', 'Bite of the Bat' );
		$this->assertNotNull( $bite );
		$this->assertStringContainsString( 'Werewolf The Wild West', $bite['source'] );
		$this->assertNull( self::pick( self::list_of( 'werewolf-gifts', 'Black Spiral Dancers' ), 'basic', 'Bite of the Bat' ) );

		$warders = self::list_of( 'darkages-werewolf_gifts', 'Warders of Man' );
		$this->assertNotNull( self::pick( $warders, 'advanced', 'Command the Blaze' ) );
	}

	public function test_what_the_sheet_leaves_for_the_owner_is_not_added(): void {
		$sheet = [];
		foreach ( self::every_pick() as [ , $list, , $pick ] ) {
			if ( preg_match( self::SHEET_SOURCE, (string) ( $pick['source'] ?? '' ) ) ) {
				$sheet[ $pick['power_name'] ] = $list;
			}
		}
		foreach ( [ 'Hengeyokai: Mirror', 'Hengeyokai: Leaf', 'Ratkin: Yurei Asaka', 'Nezumi: Yurei Asaka' ] as $name ) {
			$this->assertFalse( self::has_list( 'fera-gifts', $name ), $name );
			$this->assertFalse( self::has_list( 'werewolf-gifts', $name ), $name );
			$this->assertFalse( self::has_list( 'hengeyokai-fera_gifts', $name ), $name );
		}
	}

	public function test_the_elder_gifts_are_picks_in_an_elder_rank_priced_at_twelve(): void {
		foreach ( self::ELDER_GIFTS as $slug => $names ) {
			$held = [];
			foreach ( self::block( $slug )['powers'] as $list ) {
				foreach ( $list['elder']['elder'] ?? [] as $pick ) {
					$held[ $pick['power_name'] ] = $pick;
				}
			}
			$this->assertSame( $names, array_keys( $held ), $slug );
			foreach ( $held as $name => $pick ) {
				$this->assertNull( $pick['level'], $name );
				$this->assertSame( 'elder', $pick['tier'], $name );
				$this->assertSame( '12', $pick['cost'], $name );
			}
		}
	}

	public function test_the_werewolf_and_fera_gift_blocks_have_an_elder_rank_below_the_legend_rank(): void {
		$werewolf = self::block( 'werewolf-gifts' )['_meta'];
		$this->assertSame( [ 'basic', 'intermediate', 'advanced', 'elder', 'legend' ], $werewolf['ranks'] );
		$this->assertSame( 12, $werewolf['costs']['elder'] );
		$this->assertSame( '+1', $werewolf['out_of_type']['elder'] );

		$fera = self::block( 'fera-gifts' )['_meta'];
		$this->assertSame( [ 'basic', 'intermediate', 'advanced', 'elder' ], $fera['ranks'] );
		$this->assertSame( 12, $fera['costs']['elder'] );
		$this->assertSame( '+1', $fera['out_of_type']['elder'] );
	}

	public function test_no_other_gift_block_has_an_elder_rank(): void {
		foreach ( array_diff( self::BLOCKS, [ 'werewolf-gifts', 'fera-gifts' ] ) as $slug ) {
			$this->assertNotContains( 'elder', self::block( $slug )['_meta']['ranks'], $slug );
			foreach ( self::block( $slug )['powers'] as $list ) {
				$this->assertArrayNotHasKey( 'elder', $list['elder'], "{$slug} {$list['name']}" );
			}
		}
	}

	public function test_a_gift_a_list_already_holds_at_a_lower_rank_stays_there(): void {
		$silver_fangs = self::list_of( 'werewolf-gifts', 'Silver Fangs' );
		$this->assertNotNull( self::pick( $silver_fangs, 'advanced', 'Renew the Cycle' ) );
		$this->assertNull( self::pick( $silver_fangs, 'elder', 'Renew the Cycle' ) );
	}

	public function test_the_lists_the_sheet_prints_for_kinfolk_ronin_and_the_hengeyokai_courts_are_added(): void {
		$expected = [
			'werewolf-gifts'            => [ 'Blade Slave' => 1, 'Followers of Turu the Kookaburra' => 1, 'Kailindo' => 2, 'Kinfolk' => 2, 'Ronin' => 4, 'Skin Dancer' => 2 ],
			'hengeyokai-werewolf_gifts' => [ 'Lantern' => 5, 'Fist' => 5, 'Mirror' => 11, 'Leaf' => 6, 'Pillar' => 8, 'Courtier' => 6, 'Nezumi' => 13, 'Yeren' => 5 ],
		];
		foreach ( $expected as $slug => $lists ) {
			foreach ( $lists as $name => $picks ) {
				$this->assertSame( $picks, self::count_picks( self::list_of( $slug, $name ) ), "{$slug} {$name}" );
			}
		}
		$this->assertSame( [ 'tribe' => 'Ronin' ], self::list_of( 'werewolf-gifts', 'Ronin' )['category_values'] );
		$this->assertSame( [ 'auspice' => 'Mirror' ], self::list_of( 'hengeyokai-werewolf_gifts', 'Mirror' )['category_values'] );
	}

	public function test_the_portuguese_names_of_what_the_sheet_adds_are_in_the_translation_file(): void {
		$rows = [];
		$fh   = fopen( BE_PLUGIN_PATH . '/data/translations/pt_BR.csv', 'r' );
		$this->assertNotFalse( $fh );
		fgetcsv( $fh, 0, ',', '"', '' );
		while ( ( $row = fgetcsv( $fh, 0, ',', '"', '' ) ) !== false ) {
			$rows[ $row[0] ] = $row[1] ?? '';
		}
		fclose( $fh );
		$this->assertSame( 'Fogueira', $rows['Cookfire'] ?? null );
		$this->assertSame( 'Mordida do Morcego', $rows['Bite of the Bat'] ?? null );
		$this->assertSame( 'Discernir Fraqueza', $rows['Discern Weakness'] ?? null );
		$this->assertSame( 'Ressurgimento do Wyld', $rows['Wyld Resurgence'] ?? null );
	}
}
