<?php

namespace BeyondElysium\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The Disciplines, Blood Magic paths, Combination Disciplines and Kuei-jin Arts the MET-Mechanics sheet adds to the
 * Vampire and Kuei-jin power blocks.
 */
class DisciplineNamesCatalogTest extends TestCase {

	private const CATALOG = BE_PLUGIN_PATH . '/data/catalog/blocks/';

	private const POWER_BLOCKS = [
		'vampire-disciplines',
		'vampire-blood-magic',
		'kueijin-disciplines',
		'kueijin-shintai',
	];

	private const SHEET_SOURCE = '/^MET-Mechanics\.xlsx, (?<line>[A-Za-z-]+) row: /';

	/**
	 * @return array<string,mixed>
	 */
	private static function block( string $slug ): array {
		$block = json_decode( (string) file_get_contents( self::CATALOG . $slug . '.json' ), true );
		self::assertIsArray( $block, $slug );
		return $block['definition'];
	}

	/**
	 * @return array<string,mixed>|null
	 */
	private static function family( string $slug, string $name ): ?array {
		foreach ( self::block( $slug )['powers'] as $family ) {
			if ( $family['name'] === $name ) {
				return $family;
			}
		}
		return null;
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function held_family( string $slug, string $name ): array {
		$family = self::family( $slug, $name );
		self::assertNotNull( $family, "{$slug} holds no family named {$name}" );
		return $family;
	}

	/**
	 * @return string[] The power names of a family's levels, in level order.
	 */
	private static function level_names( array $family ): array {
		return array_column( $family['levels'], 'power_name' );
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function item( string $name ): array {
		foreach ( self::block( 'vampire-combo-disciplines' )['items'] as $item ) {
			if ( $item['name'] === $name ) {
				return $item;
			}
		}
		throw new \LogicException( "vampire-combo-disciplines holds no combination named {$name}" );
	}

	public function test_a_discipline_the_sheet_gives_in_full_is_a_family_with_the_blocks_costs(): void {
		$meminisse = self::held_family( 'vampire-disciplines', 'Meminisse' );
		$this->assertSame(
			[ 'Mnemonic Devices', 'Refresh my Memory', 'Change their Mind', 'Exchange of Things Past', 'Thief of Minds' ],
			self::level_names( $meminisse )
		);
		$this->assertSame( [ '3', '3', '6', '6', '9' ], array_column( $meminisse['levels'], 'cost' ) );
		$this->assertSame( [ 'basic', 'basic', 'intermediate', 'intermediate', 'advanced' ], array_column( $meminisse['levels'], 'tier' ) );
		$this->assertSame( [ 1, 2, 3, 4, 5 ], array_column( $meminisse['levels'], 'level' ) );
		$this->assertStringStartsWith( 'MET-Mechanics.xlsx, Vampire row: ', $meminisse['source'] );
		$this->assertSame( [], $meminisse['elder'] );
	}

	public function test_a_power_above_the_fifth_level_joins_its_tier_beside_the_book_powers(): void {
		$technica = self::held_family( 'vampire-disciplines', 'Technica' );
		$this->assertSame( 'Ghost in the Machine', $technica['elder']['elder'][0]['power_name'] );
		$this->assertSame( '12', $technica['elder']['elder'][0]['cost'] );
		$this->assertNull( $technica['elder']['elder'][0]['level'] );

		$auspex = array_column( self::held_family( 'vampire-disciplines', 'Auspex' )['elder']['elder'], 'power_name' );
		$this->assertContains( 'Cipher', $auspex );
		$this->assertContains( 'Babble', $auspex, 'a power the book already held stays' );

		$dominate = self::held_family( 'vampire-disciplines', 'Dominate' )['elder']['master'];
		$this->assertContains( 'Strings of the Marionette', array_column( $dominate, 'power_name' ) );
		$this->assertSame( [ '15' ], array_unique( array_column( $dominate, 'cost' ) ) );
	}

	public function test_a_control_that_is_not_a_clan_is_not_written_as_a_pick_restriction(): void {
		$restrictions = self::held_family( 'vampire-disciplines', 'Auspex' )['pick_restrictions'];
		$this->assertArrayNotHasKey( 'Cipher', $restrictions );
		$this->assertSame( 'Malkavian', $restrictions['Babble'] );
	}

	public function test_every_pick_restriction_names_a_clan_the_clan_list_holds(): void {
		$clans = [];
		foreach ( self::block( 'vampire-identity' )['fields'] as $field ) {
			if ( 'Clan' === $field['name'] ) {
				$clans = $field['options'];
			}
		}
		$this->assertNotSame( [], $clans );
		$strangers = [];
		foreach ( self::block( 'vampire-disciplines' )['powers'] as $family ) {
			foreach ( $family['pick_restrictions'] ?? [] as $power => $clan ) {
				if ( ! in_array( $clan, $clans, true ) ) {
					$strangers[] = "{$family['name']}: {$power} = {$clan}";
				}
			}
		}
		$this->assertSame( [], $strangers );
	}

	public function test_a_blood_magic_path_the_sheet_gives_in_full_names_its_tradition(): void {
		$iron = self::held_family( 'vampire-blood-magic', 'Way of Iron' );
		$this->assertSame(
			[ 'Gift of Iron', 'Bending the Earth', 'Grasping the Mountain', 'Armor Born of Iron', 'Form of the Titan' ],
			self::level_names( $iron )
		);
		$this->assertSame( [ 'Koldunism' => null ], $iron['traditions'] );
		$this->assertContains( 'Koldunism', self::block( 'vampire-blood-magic' )['traditions'] );
	}

	public function test_every_tradition_a_new_path_names_is_one_the_block_lists(): void {
		$listed  = self::block( 'vampire-blood-magic' )['traditions'];
		$unknown = [];
		foreach ( self::block( 'vampire-blood-magic' )['powers'] as $path ) {
			foreach ( array_keys( $path['traditions'] ) as $tradition ) {
				if ( ! in_array( $tradition, $listed, true ) ) {
					$unknown[] = "{$path['name']}: {$tradition}";
				}
			}
		}
		$this->assertSame( [], $unknown );
	}

	public function test_a_combination_carries_its_price_book_and_what_it_needs(): void {
		$combo = self::item( 'Forced March' );
		$this->assertSame( '6', $combo['cost'] );
		$this->assertStringStartsWith( 'MET-Mechanics.xlsx, Vampire row: ', $combo['source'] );
		$this->assertNull( $combo['description'] );
		$this->assertSame( [], $combo['prerequisites'] );
		$this->assertNull( $combo['tier'] );
		$this->assertSame( '7', self::item( 'Mask of Cathay' )['cost'] );
	}

	public function test_a_combination_with_no_price_on_the_sheet_is_not_added(): void {
		$names = array_column( self::block( 'vampire-combo-disciplines' )['items'], 'name' );
		foreach ( [ 'Bliss', 'Burning Wrath', 'Doubletalk' ] as $unpriced ) {
			$this->assertNotContains( $unpriced, $names );
		}
	}

	public function test_a_godbody_is_a_kuei_jin_family_at_the_kuei_jin_costs(): void {
		$earth = self::held_family( 'kueijin-disciplines', 'The Godbody of Earth' );
		$this->assertSame(
			[ 'Understanding with the Earth', 'Harmony with the Earth', 'Unity with the Earth', 'Moving with the Earth', 'The Elemental Self' ],
			self::level_names( $earth )
		);
		$this->assertSame( [ '4', '4', '7', '7', '10' ], array_column( $earth['levels'], 'cost' ) );
		$this->assertStringStartsWith( 'MET-Mechanics.xlsx, Kuei-jin row: ', $earth['source'] );
		$this->assertArrayNotHasKey( 'group', $earth );
	}

	public function test_a_family_a_variant_block_holds_is_not_added_to_its_base(): void {
		foreach ( [ 'Kiai', 'Mibasham', 'Dianxue', 'Book of Songs' ] as $held_by_the_variant ) {
			$this->assertNull( self::family( 'kueijin-disciplines', $held_by_the_variant ), $held_by_the_variant );
		}
		$this->assertNull( self::family( 'kueijin-shintai', 'Beast Shintai' ) );
		$this->assertNull( self::family( 'kueijin-disciplines', 'Beast Shintai' ) );
	}

	public function test_what_the_sheet_leaves_open_is_not_added(): void {
		$this->assertNull( self::family( 'kueijin-disciplines', 'Black Wind' ), 'the sheet gives three of its powers' );
		foreach ( self::POWER_BLOCKS as $slug ) {
			foreach ( self::block( $slug )['powers'] as $family ) {
				foreach ( $family['levels'] as $level ) {
					foreach ( $level['alternates'] ?? [] as $alternate ) {
						$this->assertNotSame(
							strtolower( $family['name'] ),
							strtolower( $alternate['power_name'] ),
							"{$slug}: {$family['name']} level {$level['level']} takes the path's own name as a power"
						);
					}
				}
			}
		}
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function rung( string $slug, string $family, int $level ): array {
		foreach ( self::held_family( $slug, $family )['levels'] as $rung ) {
			if ( $rung['level'] === $level ) {
				return $rung;
			}
		}
		self::fail( "{$slug} {$family} has no level {$level}" );
	}

	/**
	 * @return string[]
	 */
	private static function alternate_names( string $slug, string $family, int $level ): array {
		return array_column( self::rung( $slug, $family, $level )['alternates'] ?? [], 'power_name' );
	}

	public function test_a_second_power_the_sheet_prints_at_a_level_is_an_alternate_of_that_levels_rung(): void {
		$this->assertSame( [ 'Spit Blood' ], self::alternate_names( 'kueijin-disciplines', 'Blood Shintai', 2 ) );
		$this->assertSame( [ 'Spit Blood' ], self::alternate_names( 'kueijin-shintai', 'Blood Shintai', 2 ) );
		$this->assertSame( 'Blood Atemi', self::rung( 'kueijin-shintai', 'Blood Shintai', 2 )['power_name'], 'the power the book held stays the rung' );
		$this->assertSame( [ 'Jail of Water' ], self::alternate_names( 'vampire-blood-magic', "Neptune's Might", 2 ) );
		$this->assertSame( [ 'Flowing Water' ], self::alternate_names( 'vampire-blood-magic', "Neptune's Might", 4 ) );
		$this->assertSame( [ 'Inquisition of Captivite Vitae' ], self::alternate_names( 'vampire-blood-magic', 'Path of Blood', 1 ) );
		$this->assertSame(
			[ "Dolphin's Unsight", 'Phocidaean Webbing', 'Interred in the Earth' ],
			self::alternate_names( 'vampire-disciplines', 'Protean', 1 )
		);
	}

	public function test_an_alternate_has_a_name_and_a_book_and_no_level_tier_or_price_of_its_own(): void {
		$count = 0;
		foreach ( self::POWER_BLOCKS as $slug ) {
			foreach ( self::block( $slug )['powers'] as $family ) {
				foreach ( $family['levels'] as $level ) {
					foreach ( $level['alternates'] ?? [] as $alternate ) {
						++$count;
						$at = "{$slug} {$family['name']} level {$level['level']} {$alternate['power_name']}";
						$this->assertSame( [], array_diff( array_keys( $alternate ), [ 'power_name', 'source', 'aliases', 'description' ] ), $at );
						if ( 'Geomancy' !== $family['name'] ) {
							$this->assertMatchesRegularExpression( self::SHEET_SOURCE, (string) ( $alternate['source'] ?? '' ), $at );
						}
					}
				}
			}
		}
		$this->assertSame( 101, $count, 'the alternates in the four power blocks (the Kuei-jin Shintai are held in both Kuei-jin blocks)' );
	}

	public function test_the_alternates_are_counted_by_block(): void {
		$counts = [];
		foreach ( self::POWER_BLOCKS as $slug ) {
			$counts[ $slug ] = 0;
			foreach ( self::block( $slug )['powers'] as $family ) {
				foreach ( $family['levels'] as $level ) {
					$counts[ $slug ] += count( $level['alternates'] ?? [] );
				}
			}
		}
		$this->assertSame(
			[
				'vampire-disciplines' => 70,
				'vampire-blood-magic' => 12,
				'kueijin-disciplines' => 12,
				'kueijin-shintai'     => 7,
			],
			$counts
		);
	}

	public function test_a_power_the_sheet_prints_at_two_levels_sits_at_the_first_of_them(): void {
		$this->assertContains( 'Interred in the Earth', self::alternate_names( 'vampire-disciplines', 'Protean', 1 ) );
		$this->assertNotContains( 'Interred in the Earth', self::alternate_names( 'vampire-disciplines', 'Protean', 3 ) );
		$this->assertContains( 'Blood Agony', self::alternate_names( 'vampire-disciplines', 'Quietus', 2 ) );
		$this->assertNotContains( 'Blood Agony', self::alternate_names( 'vampire-disciplines', 'Quietus', 4 ) );
		$this->assertContains( 'Rend the Osseous Frame', self::alternate_names( 'vampire-disciplines', 'Vicissitude', 2 ) );
		$this->assertNotContains( 'Rend the Osseous Frame', self::alternate_names( 'vampire-disciplines', 'Vicissitude', 3 ) );
	}

	public function test_a_spelling_the_owner_called_the_same_is_an_alias_and_not_an_alternate(): void {
		$this->assertContains( 'A Taste for Blood', self::rung( 'vampire-blood-magic', 'Path of Blood', 1 )['aliases'] );
		$this->assertNotContains( 'A Taste for Blood', self::alternate_names( 'vampire-blood-magic', 'Path of Blood', 1 ) );
	}

	public function test_geomancy_has_two_powers_at_each_of_its_five_levels(): void {
		$geomancy = self::held_family( 'vampire-disciplines', 'Geomancy' );
		$this->assertSame(
			[ 'Resistance to Magic', 'Any Social Attribute', 'Any Physical Attribute', 'Any Ability', 'Any Attribute or Ability' ],
			self::level_names( $geomancy )
		);
		$this->assertSame(
			[ [ 'Blessing of Fate' ], [ 'Eye of Fate' ], [ 'Avoid Misfortune' ], [ 'Twist of Fate' ], [ 'Hand of Fate' ] ],
			array_map( static fn ( array $level ): array => array_column( $level['alternates'], 'power_name' ), $geomancy['levels'] )
		);
		$this->assertSame( [ '3', '3', '6', '6', '9' ], array_column( $geomancy['levels'], 'cost' ) );
		$this->assertSame( [ 1, 2, 3, 4, 5 ], array_column( $geomancy['levels'], 'level' ) );
		$this->assertSame( [], $geomancy['elder'] );
	}

	public function test_corrupted_edges_are_a_family_of_exalted_picks_that_spend_no_virtue(): void {
		$family = self::held_family( 'hunter-edges', 'Corrupted Edges' );
		$this->assertSame( 'Patron', $family['virtue'] );
		$this->assertFalse( $family['spends_virtue'] );
		$this->assertSame( [], $family['levels'] );
		$this->assertSame( [ 'Channel', 'Enthrall', 'Transport' ], array_column( $family['elder']['exalted'], 'power_name' ) );
		$this->assertSame( [ 'exalted' ], array_keys( $family['elder'] ) );
		$this->assertStringContainsString( 'Coordinator', $family['description'] );
		foreach ( self::block( 'hunter-edges' )['powers'] as $other ) {
			if ( 'Corrupted Edges' !== $other['name'] ) {
				$this->assertArrayNotHasKey( 'spends_virtue', $other, $other['name'] );
			}
		}
	}

	public function test_the_paths_the_owner_asked_for_are_held_with_all_five_powers(): void {
		$this->assertSame(
			[ 'Sagacity Demise', 'Sanguine Phage', 'Expulsion', 'Turning the Wheel', 'Blight' ],
			self::level_names( self::held_family( 'vampire-disciplines', 'Eastern Necromancy' ) )
		);
		$this->assertSame(
			[ 'Kindness', 'Honesty', 'Empathy', 'Generosity', 'Loyalty' ],
			self::level_names( self::held_family( 'vampire-blood-magic', 'Way of Harmony' ) )
		);
		$this->assertSame(
			[ 'A Taste for Blood', 'Blood Rage', 'Theft of Vitae', 'Potency of Blood', 'Cauldron of Blood' ],
			self::level_names( self::held_family( 'vampire-blood-magic', 'Way of Blood' ) )
		);
		$this->assertSame(
			[ 'Frost Bite', 'Blizzard', 'Icy Chill of Despair', 'Mask of Winter', 'Cold Heart' ],
			self::level_names( self::held_family( 'vampire-blood-magic', 'Way of Ice' ) )
		);
		$this->assertSame(
			[ 'Path of Lost Tribe, Level 1', 'Path of Lost Tribe, Level 2', 'Path of Lost Tribe, Level 3', 'Path of Lost Tribe, Level 4', 'Path of Lost Tribe, Level 5' ],
			self::level_names( self::held_family( 'vampire-disciplines', 'Pillars of Dracian' ) ),
			'a Discipline the packet prints with its levels as its power names is added as printed'
		);
	}

	public function test_every_family_the_sheet_adds_has_each_level_once_at_its_tiers_price(): void {
		$bad = [];
		foreach ( self::POWER_BLOCKS as $slug ) {
			$definition = self::block( $slug );
			$costs      = $definition['_meta']['costs'];
			foreach ( $definition['powers'] as $family ) {
				if ( preg_match( self::SHEET_SOURCE, (string) ( $family['source'] ?? '' ) ) !== 1 ) {
					continue;
				}
				if ( array_column( $family['levels'], 'level' ) !== [ 1, 2, 3, 4, 5 ] ) {
					$bad[] = "{$slug}: {$family['name']} does not give levels 1 to 5 once each";
				}
				foreach ( $family['levels'] as $level ) {
					if ( (string) $costs[ $level['tier'] ] !== $level['cost'] ) {
						$bad[] = "{$slug}: {$family['name']} {$level['power_name']} costs {$level['cost']}";
					}
				}
			}
		}
		$this->assertSame( [], $bad );
	}

	public function test_every_power_above_the_fifth_level_is_filed_under_its_own_tier_at_the_tiers_price(): void {
		$bad = [];
		foreach ( [ 'vampire-disciplines', 'vampire-blood-magic' ] as $slug ) {
			$costs = self::block( $slug )['_meta']['costs'] ?? [];
			foreach ( self::block( $slug )['powers'] as $family ) {
				foreach ( $family['elder'] as $tier => $powers ) {
					foreach ( $powers as $power ) {
						if ( $power['tier'] !== $tier || null !== $power['level'] ) {
							$bad[] = "{$slug}: {$family['name']} {$power['power_name']} is filed under {$tier}";
						}
						if ( isset( $costs[ $tier ] ) && (string) $costs[ $tier ] !== $power['cost'] ) {
							$bad[] = "{$slug}: {$family['name']} {$power['power_name']} costs {$power['cost']}";
						}
					}
				}
			}
		}
		$this->assertSame( [], $bad );
	}

	public function test_no_family_has_two_powers_at_one_level_and_a_family_the_sheet_adds_names_no_power_twice(): void {
		$bad = [];
		foreach ( self::POWER_BLOCKS as $slug ) {
			foreach ( self::block( $slug )['powers'] as $family ) {
				$levels = array_column( $family['levels'], 'level' );
				if ( count( $levels ) !== count( array_unique( $levels ) ) ) {
					$bad[] = "{$slug}: {$family['name']} has two powers at one level";
				}
				if ( preg_match( self::SHEET_SOURCE, (string) ( $family['source'] ?? '' ) ) !== 1 ) {
					continue;
				}
				$names = array_column( $family['levels'], 'power_name' );
				foreach ( $family['levels'] as $level ) {
					$names = array_merge( $names, array_column( $level['alternates'] ?? [], 'power_name' ) );
				}
				foreach ( $family['elder'] as $powers ) {
					$names = array_merge( $names, array_column( $powers, 'power_name' ) );
				}
				if ( count( $names ) !== count( array_unique( array_map( 'strtolower', $names ) ) ) ) {
					$bad[] = "{$slug}: {$family['name']} names a power twice";
				}
			}
		}
		$this->assertSame( [], $bad );
	}

	public function test_a_family_name_is_in_a_block_once(): void {
		$bad = [];
		foreach ( self::POWER_BLOCKS as $slug ) {
			$seen = [];
			foreach ( self::block( $slug )['powers'] as $family ) {
				$key = strtolower( $family['name'] );
				if ( isset( $seen[ $key ] ) ) {
					$bad[] = "{$slug}: {$family['name']}";
				}
				$seen[ $key ] = true;
			}
		}
		$this->assertSame( [], $bad );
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
		$this->assertSame( 'Dispositivos Mnemônicos', $rows['Mnemonic Devices'] ?? null );
		$this->assertSame( 'Compreensão com a Terra', $rows['Understanding with the Earth'] ?? null );
		$this->assertSame( 'Marcha Forçada', $rows['Forced March'] ?? null );
		$this->assertSame( 'Fios da Marionete', $rows['Strings of the Marionette'] ?? null );
	}
}
