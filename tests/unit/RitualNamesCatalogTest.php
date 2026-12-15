<?php

namespace BeyondElysium\Tests\Unit;

use BeyondElysium\Services\Catalog_Citation;
use PHPUnit\Framework\TestCase;

/**
 * The rituals, rites, ritae and formulae the MET-Mechanics sheet adds to the ritual blocks.
 */
class RitualNamesCatalogTest extends TestCase {

	private const CATALOG = BE_PLUGIN_PATH . '/data/catalog/blocks/';

	private const ITEM_KEYS = [ 'name', 'cost', 'tier', 'group', 'subgroup', 'source', 'note', 'description', 'approval', 'reason', 'approval_by_value', 'prerequisites' ];

	/** Block => how many entries the sheet adds (mummy-formulae counts the Hekau the spells add as well). */
	private const ADDED = [
		'vampire-rituals' => 182,
		'vampire-ritae'   => 100,
		'kueijin-rites'   => 87,
		'werewolf-rites'  => 148,
		'fera-rites'      => 69,
		'demon-rituals'   => 8,
		'mummy-formulae'  => 398,
	];

	/** Ritae whose packet prints a price of its own: name => price. */
	private const RITAE_PRICED_BY_THEIR_PACKET = [
		'Rite of the Dragon'          => '12',
		'Rite of Blood'               => '8',
		'Rite of Sophia'              => '6',
		'Blessing of the Name'        => '12',
		'Guard Against the Adversary' => '14',
		'Protection of the Name'      => '14',
		"Samiel's Disdain"            => '10',
		'Shattering the Chains'       => '10',
		"Tracker's Mark"              => '8',
	];

	private const PRICE = [
		'vampire-rituals' => [
			'basic'        => '2',
			'intermediate' => '4',
			'advanced'     => '6',
		],
		'werewolf-rites'  => [
			'basic'        => '2',
			'intermediate' => '4',
			'advanced'     => '6',
		],
		'fera-rites'      => [
			'basic'        => '2',
			'intermediate' => '4',
			'advanced'     => '6',
		],
		'kueijin-rites'   => [
			'basic'        => '2',
			'intermediate' => '4',
			'advanced'     => '6',
		],
		'mummy-formulae'  => [
			'basic'        => '1',
			'intermediate' => '3',
			'advanced'     => '5',
			'elder'        => '6',
			'master'       => '7',
			'ascended'     => '8',
		],
	];

	private const TIER_WORD = [
		'basic'        => 'Basic',
		'intermediate' => 'Intermediate',
		'advanced'     => 'Advanced',
		'elder'        => 'Elder',
		'master'       => 'Master',
		'ascended'     => 'Ascendant',
		'methuselah'   => 'Methuselah',
		'unknown'      => 'Unknown',
	];

	private const SHEET_SOURCE = '/^MET-Mechanics\.xlsx, (Vampire|Fera|Kuei-jin|Demon|Mummy) row: /';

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
	private static function items( string $slug ): array {
		return self::block( $slug )['items'];
	}

	/**
	 * @return array<int,array<string,mixed>>
	 */
	private static function sheet_items( string $slug ): array {
		return array_values(
			array_filter(
				self::items( $slug ),
				static fn ( array $i ): bool => (bool) preg_match( self::SHEET_SOURCE, (string) ( $i['source'] ?? '' ) )
			)
		);
	}

	/**
	 * @return array<string,mixed>|null
	 */
	private static function item( string $slug, string $name ): ?array {
		foreach ( self::items( $slug ) as $item ) {
			if ( $item['name'] === $name ) {
				return $item;
			}
		}
		return null;
	}

	/**
	 * A ritual's name without its group prefix, its trailing tier or parenthetical, its leading article and a plural's last s.
	 */
	private static function unit_name( string $name ): string {
		$name = (string) preg_replace( '/\s*\([^)]*\)\s*$/u', '', $name );
		if ( str_contains( $name, ': ' ) ) {
			$name = explode( ': ', $name, 2 )[1];
		}
		$name = (string) preg_replace( '/^(a|an|the)\s+/iu', '', trim( $name ) );
		$name = (string) preg_replace( '/[^\p{L}\p{N}]+/u', '', mb_strtolower( $name ) );
		return strlen( $name ) > 4 && str_ends_with( $name, 's' ) ? substr( $name, 0, -1 ) : $name;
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

	public function test_the_sheet_adds_the_pinned_number_of_entries_to_each_block(): void {
		foreach ( self::ADDED as $slug => $count ) {
			$this->assertCount( $count, self::sheet_items( $slug ), $slug );
		}
	}

	public function test_every_entry_the_sheet_adds_has_the_blocks_own_keys(): void {
		foreach ( array_keys( self::ADDED ) as $slug ) {
			$expected = in_array( $slug, [ 'werewolf-rites', 'fera-rites' ], true ) ? array_merge( self::ITEM_KEYS, [ 'category' ] ) : self::ITEM_KEYS;
			foreach ( self::sheet_items( $slug ) as $item ) {
				$keys = array_keys( $item );
				if ( 'mummy-formulae' === $slug && isset( $item['aliases'] ) ) {
					$this->assertSame( array_merge( $expected, [ 'aliases' ] ), $keys, "{$slug} {$item['name']}" );
					continue;
				}
				$this->assertSame( $expected, $keys, "{$slug} {$item['name']}" );
			}
		}
	}

	public function test_every_entry_the_sheet_adds_carries_its_ranks_price(): void {
		foreach ( self::PRICE as $slug => $prices ) {
			foreach ( self::sheet_items( $slug ) as $item ) {
				$at = "{$slug} {$item['name']}";
				if ( 'mummy-formulae' !== $slug && null === $item['tier'] ) {
					if ( in_array( $item['group'], [ 'Anarch Curse', 'Anarch Poison' ], true ) ) {
						$this->assertSame( '8', $item['cost'], $at . ' is priced at the sheet\'s own price' );
					} elseif ( 'kueijin-rites' === $slug ) {
						$this->assertTrue( null === $item['cost'] || ctype_digit( (string) $item['cost'] ), $at );
					} else {
						$this->assertNull( $item['cost'], $at );
					}
					continue;
				}
				if ( 'mummy-formulae' !== $slug && in_array( $item['tier'], [ 'elder', 'master', 'ascended', 'methuselah' ], true ) ) {
					$this->assertTrue( null === $item['cost'] || ctype_digit( (string) $item['cost'] ), $at );
					continue;
				}
				$this->assertArrayHasKey( $item['tier'], $prices, $at );
				$this->assertSame( $prices[ $item['tier'] ], $item['cost'], $at );
			}
		}
		foreach ( self::sheet_items( 'demon-rituals' ) as $item ) {
			$this->assertNull( $item['tier'], $item['name'] );
			if ( in_array( $item['name'], [ 'Profane Passing', 'Pyre of the Profane' ], true ) ) {
				$this->assertNull( $item['cost'], $item['name'] . ' has no house and no price' );
				$this->assertNull( $item['group'], $item['name'] );
				continue;
			}
			$this->assertMatchesRegularExpression( '/^\d+$/', (string) $item['cost'], $item['name'] );
		}
	}

	public function test_a_vampire_ritual_the_sheet_adds_is_named_group_name_and_tier(): void {
		foreach ( self::sheet_items( 'vampire-rituals' ) as $item ) {
			$expected = $item['group'] . ': ';
			$this->assertStringStartsWith( $expected, $item['name'], $item['name'] );
			$this->assertStringEndsWith( ' (' . self::TIER_WORD[ $item['tier'] ?? 'unknown' ] . ')', $item['name'], $item['name'] );
		}
	}

	public function test_every_source_the_sheet_writes_names_a_book(): void {
		foreach ( array_keys( self::ADDED ) as $slug ) {
			foreach ( self::sheet_items( $slug ) as $item ) {
				$this->assertNotNull( Catalog_Citation::book_of( (string) $item['source'] ), "{$slug} {$item['name']}: {$item['source']}" );
			}
		}
	}

	public function test_a_ritual_the_sheet_adds_is_held_once_in_its_unit(): void {
		foreach ( array_keys( self::ADDED ) as $slug ) {
			$whole_block = in_array( $slug, [ 'werewolf-rites', 'fera-rites', 'vampire-ritae' ], true );
			$held        = [];
			foreach ( self::items( $slug ) as $item ) {
				$key          = ( $whole_block ? '' : (string) $item['group'] ) . '|' . self::unit_name( $item['name'] );
				$held[ $key ] = ( $held[ $key ] ?? 0 ) + 1;
			}
			foreach ( self::sheet_items( $slug ) as $item ) {
				$key = ( $whole_block ? '' : (string) $item['group'] ) . '|' . self::unit_name( $item['name'] );
				$this->assertSame( 1, $held[ $key ], "{$slug} {$item['name']} is held more than once" );
			}
		}
	}

	public function test_the_groups_no_list_had_exist_now(): void {
		$groups = static fn ( string $slug ): array => array_values( array_unique( array_column( self::items( $slug ), 'group' ) ) );
		foreach ( [ 'Anarch Curse', 'Anarch Poison', 'Seidr' ] as $group ) {
			$this->assertContains( $group, $groups( 'vampire-rituals' ), $group );
		}
		foreach ( [ 'Wendigo', 'Stargazers', 'Silver Fangs', 'Uktena', 'White Howlers' ] as $tribe ) {
			$this->assertContains( $tribe, $groups( 'werewolf-rites' ), $tribe );
		}
		foreach ( [ 'Ahadi', 'Apis', 'Camazotz', 'Grondr' ] as $creature ) {
			$this->assertContains( $creature, $groups( 'fera-rites' ), $creature );
		}
		$this->assertSame( 22, count( array_filter( self::items( 'vampire-rituals' ), static fn ( array $i ): bool => 'Anarch Curse' === $i['group'] ) ) );
	}

	public function test_an_elder_or_higher_ritual_is_added_as_BEs_own_are(): void {
		$sands = self::item( 'vampire-rituals', 'Thaumaturgy: Sands of Time (Elder)' );
		$this->assertNotNull( $sands );
		$this->assertSame( 'elder', $sands['tier'] );
		$this->assertNull( $sands['cost'] );
		$this->assertSame( 'Thaumaturgy', $sands['group'] );

		$bone = self::item( 'vampire-rituals', 'Thaumaturgy: Bone of the Kindred (Ascendant)' );
		$this->assertNotNull( $bone );
		$this->assertSame( 'ascended', $bone['tier'] );
		$this->assertNull( $bone['cost'] );

		$weapon = self::item( 'vampire-rituals', 'Koldunism: Weapon of the Kindred Soul (Methuselah)' );
		$this->assertNotNull( $weapon );
		$this->assertSame( 'methuselah', $weapon['tier'] );

		$barring = self::item( 'mummy-formulae', 'Barring the Gates' );
		$this->assertNotNull( $barring );
		$this->assertSame( 'ascended', $barring['tier'] );
		$this->assertSame( '8', $barring['cost'] );
		$this->assertSame( 'mummy-hekau', $barring['prerequisites'][0]['block_slug'] );
		$this->assertSame( 'Necromancy', $barring['prerequisites'][0]['power'] );
	}

	public function test_a_ritual_the_sheet_gives_no_level_is_added_unranked_and_unpriced_as_BEs_unknown_ones_are(): void {
		$boon = self::item( 'vampire-rituals', 'Hedge Magic: Boon of Wellness (Unknown)' );
		$this->assertNotNull( $boon );
		$this->assertNull( $boon['tier'] );
		$this->assertNull( $boon['cost'] );
		$this->assertSame( 'Hedge Magic', $boon['group'] );

		$held = self::item( 'vampire-rituals', 'Judicium: Return the Blade (Unknown)' );
		$this->assertNotNull( $held );
		$this->assertNull( $held['tier'] );
		$this->assertNull( $held['cost'] );

		$equinox = self::item( 'werewolf-rites', 'Autumnal Equinox' );
		$this->assertNotNull( $equinox );
		$this->assertNull( $equinox['tier'] );
		$this->assertNull( $equinox['cost'] );
		$this->assertNull( $equinox['group'] );
		$this->assertNull( $equinox['category'] );

		$memory = self::item( 'fera-rites', 'Rite of Memory' );
		$this->assertNotNull( $memory );
		$this->assertSame( 'Corax', $memory['group'] );
		$this->assertNull( $memory['tier'] );
	}

	public function test_a_mummy_formula_the_original_book_prices_higher_takes_the_blocks_price(): void {
		$chattel = self::item( 'mummy-formulae', 'Lesser Chattel' );
		$this->assertNotNull( $chattel );
		$this->assertSame( 'basic', $chattel['tier'] );
		$this->assertSame( '1', $chattel['cost'] );
		$bond = self::item( 'mummy-formulae', 'Superior Bond of Fate' );
		$this->assertNotNull( $bond );
		$this->assertSame( '3', $bond['cost'] );
	}

	public function test_a_master_the_sheet_prices_off_BEs_twelve_is_left_for_the_owner(): void {
		foreach ( self::sheet_items( 'vampire-rituals' ) as $item ) {
			if ( 'master' === $item['tier'] ) {
				$this->assertNull( $item['cost'], $item['name'] );
			}
		}
	}

	public function test_the_ritae_the_sheet_adds_sit_in_vampire_ritae_at_two_with_no_level(): void {
		$holidays = self::item( 'vampire-ritae', 'High Holidays' );
		$this->assertNotNull( $holidays );
		$this->assertSame( '2', $holidays['cost'] );
		$this->assertNull( $holidays['tier'] );
		$this->assertNull( $holidays['group'] );
		$this->assertSame( 'MET-Mechanics.xlsx, Vampire row: OWbN Ecumenical Council Packet', $holidays['source'] );

		$names = array_column( self::items( 'vampire-ritae' ), 'name' );
		$this->assertSame( $names, array_values( array_unique( $names ) ) );
		$this->assertSame( 'Binding', $names[0], 'the ritae BE already held stay first' );
		$this->assertNull( self::item( 'vampire-ritae', 'Tests of Pain' ), 'Test of Pain is held and spelled nearly the same' );
		foreach ( self::items( 'vampire-ritae' ) as $item ) {
			$this->assertSame( self::RITAE_PRICED_BY_THEIR_PACKET[ $item['name'] ] ?? '2', $item['cost'], $item['name'] );
			$this->assertNull( $item['tier'], $item['name'] );
		}
	}

	public function test_a_sect_set_of_ritae_is_the_group_and_the_kind_the_text_states_is_the_subgroup(): void {
		$expected = [
			'Ealamat Alkayin'       => [ 'Assamite Antitribu', 'Ignoblis' ],
			'Uniting Caine’s Blood' => [ 'Pander', 'Ignoblis' ],
			'Choir Initiation'      => [ 'Salubri Antitribu', 'Ignoblis' ],
			'Dia de los Muertos'    => [ null, 'Ignoblis' ],
			'Red Pentecost'         => [ null, 'Ignoblis' ],
			'High Holidays'         => [ null, null ],
			'Single Combat'         => [ null, null ],
		];
		foreach ( $expected as $name => [ $group, $kind ] ) {
			$item = self::item( 'vampire-ritae', $name );
			$this->assertNotNull( $item, $name );
			$this->assertSame( $group, $item['group'], $name );
			$this->assertSame( $kind, $item['subgroup'], $name );
			$this->assertNull( $item['note'], $name );
		}
		$groups = array_values( array_unique( array_map( static fn ( array $i ): ?string => $i['group'], self::items( 'vampire-ritae' ) ), SORT_REGULAR ) );
		$this->assertEqualsCanonicalizing( [ null, 'Assamite Antitribu', 'Pander', 'Salubri Antitribu', 'Blooding' ], $groups );
		foreach ( self::items( 'vampire-ritae' ) as $item ) {
			$this->assertContains( $item['subgroup'], [ null, 'Auctoritas', 'Ignoblis' ], $item['name'] );
		}
	}

	public function test_the_ritae_BE_held_gain_their_kind_from_their_source(): void {
		$kinds = [];
		foreach ( self::items( 'vampire-ritae' ) as $item ) {
			if ( in_array( $item['source'], [ 'Auctoritas', 'Ignoblis' ], true ) ) {
				$this->assertSame( $item['source'], $item['subgroup'], $item['name'] );
				$this->assertNull( $item['group'], $item['name'] );
				$kinds[ $item['source'] ] = ( $kinds[ $item['source'] ] ?? 0 ) + 1;
			}
		}
		$this->assertSame( [ 'Auctoritas' => 13, 'Ignoblis' => 12 ], $kinds );
	}

	public function test_a_rite_names_its_tribe_or_its_category_unless_the_sheet_makes_it_universal(): void {
		foreach ( self::items( 'werewolf-rites' ) as $item ) {
			if ( preg_match( self::SHEET_SOURCE, (string) ( $item['source'] ?? '' ) ) ) {
				continue;
			}
			$this->assertTrue( null !== $item['group'] || null !== $item['category'], "{$item['name']} has neither a tribe nor a category" );
		}
		$remembrance = self::item( 'werewolf-rites', 'Rite of Remembrance' );
		$this->assertNotNull( $remembrance );
		$this->assertSame( 'Wendigo', $remembrance['group'] );
		$this->assertNull( $remembrance['category'] );
		$this->assertSame( 'basic', $remembrance['tier'] );

		$kingship = self::item( 'werewolf-rites', 'Rite of Kingship' );
		$this->assertNotNull( $kingship );
		$this->assertSame( 'Silver Fangs', $kingship['group'] );

		$adoration = self::item( 'werewolf-rites', 'Rite of Adoration' );
		$this->assertNotNull( $adoration );
		$this->assertNull( $adoration['group'] );
		$this->assertNull( $adoration['category'] );
		$this->assertSame( 'basic', $adoration['tier'] );
		$this->assertSame( '2', $adoration['cost'] );
		$this->assertStringContainsString( 'Players Guide to Garou', $adoration['source'] );
	}

	public function test_a_fera_rite_of_a_creature_without_a_list_before_has_one_now(): void {
		$communion = self::item( 'fera-rites', 'Rite of Communion' );
		$this->assertNotNull( $communion );
		$this->assertSame( 'Ahadi', $communion['group'] );
		$this->assertSame( '2', $communion['cost'] );
	}

	public function test_what_the_sheet_leaves_for_the_owner_is_not_added(): void {
		foreach ( [ 'Conciliatory Doorway Ritual', 'The Breathing Mask', 'The Righteous Hunt', 'Growing the Ancestor' ] as $unranked_kind ) {
			$item = self::item( 'kueijin-rites', $unranked_kind );
			$this->assertNotNull( $item, $unranked_kind );
			$this->assertNull( $item['tier'], $unranked_kind );
			$this->assertStringStartsWith( 'Level on the sheet: ', (string) $item['note'], $unranked_kind );
		}
		$this->assertSame( '1', self::item( 'kueijin-rites', 'Conciliatory Doorway Ritual' )['cost'], 'the sheet\'s own price stays where it gives one' );

		$mummy_groups = array_values( array_unique( array_column( self::items( 'mummy-formulae' ), 'group' ) ) );
		$this->assertSame(
			[ 'Alchemy', 'Alitu', 'Amulets', 'Celestial', 'Effigy', 'Feng Tan', 'Lung Tan', 'Necromancy', 'Nomenclature', 'Respiro', 'Sacrifice', 'Sarandu', 'Saudade', 'Wu T’ian Arts' ],
			$this->sorted( $mummy_groups )
		);

		foreach ( [ 'Eyes of the Ever Vigiland', 'Rite of Pregnant Mule', 'End Times Rite' ] as $typo ) {
			$this->assertNull( self::item( 'werewolf-rites', $typo ), $typo );
			$this->assertNull( self::item( 'vampire-rituals', 'Thaumaturgy: ' . $typo . ' (Master)' ), $typo );
		}
	}

	public function test_a_kuei_jin_rite_the_sheet_files_under_a_category_is_a_group_of_its_own(): void {
		$counts = [];
		foreach ( self::sheet_items( 'kueijin-rites' ) as $item ) {
			$counts[ $item['group'] ] = ( $counts[ $item['group'] ] ?? 0 ) + 1;
			$this->assertNull( $item['subgroup'], $item['name'] );
			$this->assertSame( [], $item['prerequisites'], $item['name'] );
		}
		ksort( $counts );
		$this->assertSame( [ '' => 9, 'Category 1' => 4, 'Category 2' => 48, 'Category 3' => 17, 'Category 4' => 9 ], $counts );
		$this->assertCount( 12, array_filter( self::items( 'kueijin-rites' ), static fn ( array $i ): bool => ! preg_match( self::SHEET_SOURCE, (string) $i['source'] ) ), 'the twelve rites BE held are unchanged' );

		$ranked = [
			'Binding Goods'                  => [ 'Category 1', 'basic', '2' ],
			'Facing the Dynastic Way'        => [ 'Category 1', 'intermediate', '4' ],
			'Dragon Scours the Shadows'      => [ 'Category 2', 'advanced', '6' ],
			'Inquisition of the Prying Magistrate' => [ 'Category 3', 'intermediate', '4' ],
		];
		foreach ( $ranked as $name => [ $group, $tier, $cost ] ) {
			$item = self::item( 'kueijin-rites', $name );
			$this->assertNotNull( $item, $name );
			$this->assertSame( [ $group, $tier, $cost ], [ $item['group'], $item['tier'], $item['cost'] ], $name );
		}
		foreach ( [ 'Asserting the Heavenly Privilege of Yang Demon Command' => 'Category 2', 'Bakemono Rite' => 'Category 3', 'Crowning the Ancestor' => 'Category 4' ] as $name => $group ) {
			$item = self::item( 'kueijin-rites', $name );
			$this->assertNotNull( $item, $name );
			$this->assertSame( $group, $item['group'], $name );
			$this->assertNull( $item['tier'], $name );
			$this->assertNull( $item['cost'], $name );
		}
		$groups = array_values( array_unique( array_column( self::items( 'kueijin-rites' ), 'group' ) ) );
		$this->assertSame( [ null, 'Category 1', 'Category 2', 'Category 3', 'Category 4', 'Chi Rites', 'Individual Rites', 'Rites of Wind and Water', 'Social Rites' ], $this->sorted( $groups ) );
	}

	public function test_the_groups_the_owner_asked_for_hold_their_rites(): void {
		$expected = [
			'werewolf-rites' => [ 'Pure Landers' => 10, 'Lupus' => 1, 'Philodox' => 4, 'Galliard' => 1, 'Ragabash' => 1, 'Skin Dancer' => 1 ],
			'fera-rites'     => [ 'Ajaba' => 1, 'Changing Breeds' => 1, 'Hajj' => 2, 'Impundulu' => 2, 'Nezumi' => 3, 'Wyld' => 2 ],
			'vampire-ritae'  => [ 'Blooding' => 6 ],
			'mummy-formulae' => [ 'Sacrifice' => 7, 'Wu T’ian Arts' => 9 ],
		];
		foreach ( $expected as $slug => $groups ) {
			foreach ( $groups as $group => $count ) {
				$held = array_filter( self::sheet_items( $slug ), static fn ( array $i ): bool => $group === $i['group'] );
				$this->assertCount( $count, $held, "{$slug} {$group}" );
			}
		}
		foreach ( self::sheet_items( 'mummy-formulae' ) as $item ) {
			if ( in_array( $item['group'], [ 'Sacrifice', 'Wu T’ian Arts' ], true ) ) {
				$this->assertSame( [], $item['prerequisites'], $item['name'] . ' needs no Hekau path' );
			}
		}
	}

	public function test_the_hekau_the_sheet_prints_for_mummy_paths_join_mummy_formulae(): void {
		$new_groups = [ 'Alitu' => 21, 'Feng Tan' => 19, 'Lung Tan' => 16, 'Respiro' => 21, 'Sarandu' => 26, 'Saudade' => 32 ];
		foreach ( $new_groups as $group => $count ) {
			$held = array_filter( self::sheet_items( 'mummy-formulae' ), static fn ( array $i ): bool => $group === $i['group'] );
			$this->assertCount( $count, $held, $group );
			foreach ( $held as $item ) {
				$this->assertSame( [], $item['prerequisites'], "{$item['name']} sits in a group that is no Hekau path" );
			}
		}
		$paths = [ 'Alchemy', 'Amulets', 'Celestial', 'Effigy', 'Necromancy', 'Nomenclature' ];
		foreach ( self::sheet_items( 'mummy-formulae' ) as $item ) {
			if ( ! in_array( $item['group'], $paths, true ) || str_starts_with( (string) $item['note'], 'Capacochan' ) ) {
				continue;
			}
			$this->assertSame( 'mummy-hekau', $item['prerequisites'][0]['block_slug'] ?? null, $item['name'] );
			$this->assertSame( $item['group'], $item['prerequisites'][0]['power'], $item['name'] );
		}
	}

	public function test_a_fera_rite_of_a_kind_the_block_had_no_category_for_has_one_now(): void {
		$categories = self::block( 'fera-rites' )['categories'];
		foreach ( [ 'Shared', 'Samskara', 'Changing Auspices', 'School of Assassination' ] as $kind ) {
			$this->assertContains( $kind, $categories, $kind );
		}
	}

	public function test_a_sheet_spelling_the_owner_called_the_same_is_an_alias_of_the_held_ritual(): void {
		$aliases = [
			[ 'werewolf-rites', 'Beltaine', 'Beltane' ],
			[ 'werewolf-rites', 'Rite of the Pregnant Mule', 'Rite of Pregnant Mule' ],
			[ 'werewolf-rites', 'End Time Rite', 'End Times Rite' ],
			[ 'fera-rites', 'Rite of Feeding the Ghosts', 'Rite of Feeding Ghosts' ],
			[ 'fera-rites', 'Rite of the Spirit Tattoo', 'Rite of Spirit Tattoo' ],
			[ 'fera-rites', 'Rite of Goblin Chrysalis', 'Rite of the Goblin Chrysalis' ],
			[ 'fera-rites', 'Rite of Plague Genesis', 'Rite of Plage Genesis' ],
			[ 'vampire-ritae', 'Test of Pain', 'Tests of Pain' ],
			[ 'vampire-rituals', 'Thaumaturgy: Eyes of the Ever Vigilant (asc)', 'Thaumaturgy: Eyes of the Ever Vigiland (asc)' ],
			[ 'mummy-formulae', 'Potion of the Seperable Ka', 'Potion of the Separable Ka' ],
			[ 'mummy-formulae', 'Basic Weather Magic I', 'Basic Weather Magic' ],
			[ 'mummy-formulae', 'Intermediate Weather Magic I', 'Intermediate Weather Magic' ],
		];
		foreach ( $aliases as [ $slug, $held, $spelling ] ) {
			$item = self::item( $slug, $held );
			$this->assertNotNull( $item, $held );
			$this->assertContains( $spelling, $item['aliases'], $held );
			$this->assertNull( self::item( $slug, $spelling ), "{$spelling} is not a ritual of its own" );
		}
		$this->assertNotNull( self::item( 'werewolf-rites', 'Rite of the Sacred Place' ), 'a different rite is added' );
		$this->assertNotNull( self::item( 'fera-rites', 'Rite of True Making' ), 'a different rite is added' );
	}

	public function test_the_portuguese_names_of_what_the_sheet_adds_are_in_the_translation_file(): void {
		$rows = self::portuguese();
		$this->assertSame( 'Grandes Festas', $rows['High Holidays'] ?? null );
		$this->assertSame( 'Maldição das Gerações', $rows['Anarch Curse: Curse of Generations (Intermediate)'] ?? null );
		$this->assertSame( 'Rito da Recordação', $rows['Rite of Remembrance'] ?? null );
		$this->assertSame( 'Rito da Comunhão', $rows['Rite of Communion'] ?? null );
		$this->assertSame( 'Trancar os Portões', $rows['Barring the Gates'] ?? null );
		$this->assertSame( 'Atar Bens', $rows['Binding Goods'] ?? null );
		$this->assertSame( 'Unir o Sangue de Caim', $rows['Uniting Caine’s Blood'] ?? null );
	}

	/**
	 * @param array<int,mixed> $values
	 * @return array<int,mixed>
	 */
	private function sorted( array $values ): array {
		sort( $values );
		return $values;
	}
}
