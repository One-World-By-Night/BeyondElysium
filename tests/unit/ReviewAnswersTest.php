<?php

namespace BeyondElysium\Tests\Unit;

use BeyondElysium\Database\Seeder;
use PHPUnit\Framework\TestCase;

/**
 * The catalog as it reads after the review of the MET-Mechanics sheet's leftovers: spellings the owner corrected, the names that
 * are spelled out ("Saint", not "St."), the clans that gained in-clan Disciplines, the Hunter creeds, and the powers the
 * review placed or left out.
 */
class ReviewAnswersTest extends TestCase {

	/** @return array<string,mixed> */
	private static function block( string $slug ): array {
		foreach ( Seeder::get_blocks_to_seed() as $block ) {
			if ( $block['slug'] === $slug ) {
				return $block;
			}
		}
		self::fail( "Block {$slug} not found in get_blocks_to_seed()." );
	}

	/** @return array<int,string> */
	private static function options( string $slug, string $field ): array {
		foreach ( self::block( $slug )['definition']['fields'] as $f ) {
			if ( $f['name'] === $field ) {
				return $f['options'];
			}
		}
		self::fail( "Field {$field} not found on {$slug}." );
	}

	/** @return array<string,array<int,string>> */
	private static function clan_map(): array {
		return self::block( 'vampire-identity' )['definition']['clan_disciplines'];
	}

	/** @return array<string,mixed> */
	private static function family( string $slug, string $name ): array {
		foreach ( self::block( $slug )['definition']['powers'] as $power ) {
			if ( $power['name'] === $name ) {
				return $power;
			}
		}
		self::fail( "Family {$name} not found on {$slug}." );
	}

	/** @param array<int,string> $options */
	private function assertAlphabetical( array $options ): void {
		$sorted = $options;
		usort( $sorted, static fn( string $a, string $b ): int => strcasecmp( $a, $b ) );
		$this->assertSame( $sorted, $options );
	}

	public function test_hypochondriac_is_spelled_as_the_wraith_players_guide_prints_it(): void {
		foreach ( [ 'Nature', 'Demeanor' ] as $field ) {
			$options = self::options( 'met-archetypes', $field );
			$this->assertContains( 'Hypochondriac', $options, "{$field} lists Hypochondriac" );
			$this->assertNotContains( 'Hypochondric', $options, "{$field} no longer lists the misspelling" );
		}
		$shadow = self::options( 'wraith-identity', 'Shadow' );
		$this->assertContains( 'Hypochondriac', $shadow );
		$this->assertNotContains( 'Hypochondric', $shadow );
	}

	public function test_brave_is_a_shadow_archetype(): void {
		$this->assertContains( 'Brave', self::options( 'wraith-identity', 'Shadow' ) );
		$this->assertAlphabetical( self::options( 'wraith-identity', 'Shadow' ) );
	}

	public function test_two_blood_magic_paths_are_also_listed_under_the_tradition_the_sheet_files_them_under(): void {
		$this->assertArrayHasKey( 'Dur An Ki', self::family( 'vampire-blood-magic', 'Whispers of the Heavens' )['traditions'] );
		$this->assertArrayHasKey( 'Thaumaturgy (Camarilla)', self::family( 'vampire-blood-magic', 'Whispers of the Heavens' )['traditions'] );
		$this->assertArrayHasKey( 'Dark Thaumaturgy', self::family( 'vampire-blood-magic', 'Path of Pain' )['traditions'] );
		$this->assertArrayHasKey( 'Dur An Ki', self::family( 'vampire-blood-magic', 'Path of Pain' )['traditions'] );
	}

	public function test_no_identity_option_abbreviates_saint(): void {
		foreach ( Seeder::get_blocks_to_seed() as $block ) {
			if ( ! str_ends_with( $block['slug'], '-identity' ) ) {
				continue;
			}
			foreach ( $block['definition']['fields'] as $field ) {
				foreach ( $field['options'] ?? [] as $option ) {
					$this->assertDoesNotMatchRegularExpression( '/\bSt\./', $option, "{$block['slug']} / {$field['name']}: {$option}" );
				}
			}
		}
	}

	public function test_the_saint_names_are_spelled_out_in_the_lists_that_held_them(): void {
		$association = self::options( 'mortal-identity', 'Association' );
		foreach ( [ 'Order of Saint Joan', 'Order of Saint Michael', 'Order of Saint Peter', 'Sect of Saint James', 'Sisterhood of Saint Claire', 'Society of Saint George' ] as $name ) {
			$this->assertContains( $name, $association );
		}
		$this->assertAlphabetical( $association );
		$this->assertContains( 'Saint John', self::options( 'vampire-identity', 'Clan' ) );
		$this->assertContains( 'Order of Saint Blaise', self::options( 'vampire-identity', 'Faction' ) );
	}

	public function test_saint_john_prices_its_disciplines_in_clan_and_a_character_of_the_old_spelling_keeps_doing_so(): void {
		$map = self::clan_map();
		$this->assertArrayHasKey( 'Saint John', $map );
		$this->assertArrayHasKey( 'St. John', $map, 'a character that holds the old spelling keeps its in-clan prices' );
		$this->assertSame( $map['St. John'], $map['Saint John'] );
		$this->assertSame( $map['Giovanni'], $map['Saint John'] );
	}

	public function test_the_two_mage_factions_are_spelled_as_the_sheet_prints_them(): void {
		$factions = self::options( 'mage-identity', 'Faction' );
		$this->assertContains( 'Alexandrian Society', $factions );
		$this->assertContains( 'Solitaries', $factions );
		$this->assertNotContains( 'Alexandran Society', $factions );
		$this->assertNotContains( 'Solitaires', $factions );
		$this->assertAlphabetical( $factions );
	}

	public function test_kamakshi_is_spelled_as_the_sheet_prints_it_and_the_old_gift_list_name_still_finds_it(): void {
		$auspice = self::options( 'fera-identity', 'Auspice' );
		$this->assertContains( 'Kamakshi', $auspice );
		$this->assertNotContains( 'Kamaakshi', $auspice );
		$list = self::family( 'fera-gifts', 'Nagah: Kamakshi' );
		$this->assertSame( 'Kamakshi', $list['category_values']['subgroup'] );
		$this->assertContains( 'Nagah: Kamaakshi', $list['aliases'] );
		foreach ( self::block( 'fera-gifts' )['definition']['powers'] as $power ) {
			$this->assertNotSame( 'Nagah: Kamaakshi', $power['name'], 'the old name is an alias, not a second list' );
		}
	}

	public function test_cyberdogs_2_0_is_a_camp_of_its_own(): void {
		$camps = self::options( 'werewolf-identity', 'Camp' );
		$this->assertContains( 'CyberDogs 2.0', $camps );
		$this->assertContains( 'CyberDogs', $camps );
		$this->assertAlphabetical( $camps );
	}

	public function test_the_five_creed_names_join_the_hunter_creeds_with_their_virtue_and_conviction(): void {
		$identity = self::block( 'hunter-identity' )['definition'];
		$creeds   = self::options( 'hunter-identity', 'Creed' );
		$this->assertCount( 14, $creeds );
		$equal = [ 'Avenger' => 'Vengeance', 'Defender' => 'Defense', 'Judge' => 'Judgment', 'Redeemer' => 'Redemption', 'Wayward' => 'Deviance' ];
		foreach ( $equal as $name => $held ) {
			$this->assertContains( $name, $creeds );
			$this->assertSame( $identity['creed_primary_virtue'][ $held ], $identity['creed_primary_virtue'][ $name ], "{$name} has the virtue {$held} has" );
			$this->assertSame( $identity['creed_conviction'][ $held ], $identity['creed_conviction'][ $name ], "{$name} starts with the Conviction {$held} does" );
		}
		foreach ( $creeds as $creed ) {
			$this->assertArrayHasKey( $creed, $identity['creed_primary_virtue'], "{$creed} has a primary Virtue" );
			$this->assertArrayHasKey( $creed, $identity['creed_conviction'], "{$creed} has a starting Conviction" );
		}
	}

	public function test_each_new_creed_is_read_as_the_creed_it_is_the_same_as_when_a_hunter_buys_an_edge(): void {
		$aliases = self::block( 'hunter-edges' )['definition']['_meta']['spent_from']['creed_aliases'];
		$this->assertSame(
			[ 'Avenger' => 'Vengeance', 'Defender' => 'Defense', 'Judge' => 'Judgment', 'Redeemer' => 'Redemption', 'Wayward' => 'Deviance' ],
			$aliases
		);
		$families = array_column( self::block( 'hunter-edges' )['definition']['powers'], 'name' );
		foreach ( $aliases as $same ) {
			$this->assertContains( $same . ' Path', $families );
		}
	}

	/** @return array<string,array{0:string,1:array<int,string>}> */
	public static function clan_lists(): array {
		return [
			'Salubri'            => [ 'Salubri', [ 'Auspex', 'Fortitude', 'Obeah' ] ],
			'Healer Salubri'     => [ 'Healer Salubri', [ 'Auspex', 'Presence', 'Obeah' ] ],
			'Warrior Salubri'    => [ 'Warrior Salubri', [ 'Auspex', 'Fortitude', 'Valeren' ] ],
			'Watcher Salubri'    => [ 'Watcher Salubri', [ 'Auspex', 'Obfuscate', 'Valeren' ] ],
			'Al-Amin'            => [ 'Al-Amin', [ 'Auspex', 'Fortitude', 'Valeren' ] ],
			'Bay\'t Mainoon'     => [ 'Bay\'t Mainoon', [ 'Auspex', 'Dementation', 'Obfuscate' ] ],
			'Bay\'t Muirim'      => [ 'Bay\'t Muirim', [ 'Animalism', 'Chimerstry', 'Fortitude' ] ],
			'Bay\'t Mushakis'    => [ 'Bay\'t Mushakis', [ 'Celerity', 'Potence', 'Presence' ] ],
			'Bay\'t Mutasharid'  => [ 'Bay\'t Mutasharid', [ 'Animalism', 'Obfuscate', 'Potence' ] ],
			'Qabilat Al-Khayal'  => [ 'Qabilat Al-Khayal', [ 'Dominate', 'Obtenebration', 'Potence' ] ],
			'Qabilat Al-Mawt'    => [ 'Qabilat Al-Mawt', [ 'Auspex', 'Fortitude', 'Mortis' ] ],
			'Ray\'een Al-Fen'    => [ 'Ray\'een Al-Fen', [ 'Auspex', 'Celerity', 'Presence' ] ],
			'Walid Set'          => [ 'Walid Set', [ 'Obfuscate', 'Presence', 'Serpentis' ] ],
			'Bonsam'             => [ 'Bonsam', [ 'Abombwe', 'Obfuscate', 'Potence' ] ],
			'Danava'             => [ 'Danava', [ 'Dominate', 'Fortitude', 'Thaumaturgy' ] ],
			'Kinyonyi'           => [ 'Kinyonyi', [ 'Animalism', 'Chimerstry', 'Fortitude' ] ],
			'Mla Watu'           => [ 'Mla Watu', [ 'Auspex', 'Fortitude', 'Necromancy' ] ],
			'Nkulu Zao'          => [ 'Nkulu Zao', [ 'Auspex', 'Fortitude', 'Obeah' ] ],
			'Mnemosyne'          => [ 'Mnemosyne', [ 'Auspex', 'Obfuscate', 'Meminisse' ] ],
			'Wu Zao'             => [ 'Wu Zao', [ 'Auspex', 'Obfuscate', 'Valeren' ] ],
			'Brotherhood of Midgard' => [ 'Brotherhood of Midgard', [ 'Obfuscate', 'Presence', 'Serpentis' ] ],
			'Midgard Skald'      => [ 'Brotherhood of Midgard Skald', [ 'Obfuscate', 'Presence', 'Seidr' ] ],
			'Midgard Warrior'    => [ 'Brotherhood of Midgard Warrior', [ 'Potence', 'Presence', 'Serpentis' ] ],
		];
	}

	/**
	 * @dataProvider clan_lists
	 * @param array<int,string> $disciplines
	 */
	public function test_a_clan_the_owner_gave_a_list_for_prices_those_three_disciplines_in_clan( string $clan, array $disciplines ): void {
		$map = self::clan_map();
		$this->assertArrayHasKey( $clan, $map );
		$this->assertSame( $disciplines, $map[ $clan ] );
		$this->assertContains( $clan, self::options( 'vampire-identity', 'Clan' ) );
	}

	public function test_the_brotherhood_of_midgard_keeps_its_own_option_and_gains_two_beside_it(): void {
		$clans = self::options( 'vampire-identity', 'Clan' );
		$this->assertContains( 'Brotherhood of Midgard', $clans );
		$this->assertAlphabetical( $clans );
	}

	public function test_the_plain_brotherhood_of_midgard_takes_the_followers_of_set_list(): void {
		$map = self::clan_map();
		$this->assertSame( $map['Followers of Set'], $map['Brotherhood of Midgard'] );
		$this->assertSame( [ 'Obfuscate', 'Presence', 'Serpentis' ], $map['Brotherhood of Midgard'] );
	}

	public function test_a_clan_with_no_fixed_list_has_no_entry(): void {
		$map = self::clan_map();
		foreach ( [ 'Brotivitch', 'Bushi', 'Children of Osiris', 'Laibon', 'Maeghar', 'Xi Dundu' ] as $clan ) {
			$this->assertArrayNotHasKey( $clan, $map, $clan );
		}
	}

	public function test_no_clan_option_is_a_plural_the_owner_ruled_out(): void {
		$this->assertNotContains( 'White Howler', self::options( 'werewolf-identity', 'Tribe' ) );
		$this->assertNotContains( 'Independents', self::options( 'mortal-identity', 'Association' ) );
		$this->assertNotContains( 'Solificati', self::options( 'mage-identity', 'Faction' ) );
		$this->assertNotContains( 'Ishmaelites', self::options( 'mummy-identity', 'Amenti' ) );
		$this->assertNotContains( 'Others', self::options( 'mummy-identity', 'Amenti' ) );
		$this->assertNotContains( 'Goblins', self::options( 'changeling-identity', 'Kith' ) );
		$this->assertNotContains( 'Proctors', self::options( 'wraith-identity', 'Guild' ) );
	}

	public function test_possessed_powers_are_fomori_powers_a_mortal_can_hold(): void {
		$names = array_column( self::block( 'mortal-fomori' )['definition']['items'], 'name' );
		$this->assertCount( 192, $names );
		$this->assertCount( 192, array_unique( array_map( 'strtolower', $names ) ), 'no power is listed twice' );
		foreach ( [ 'Acid Breath', 'Amphibious', 'Titanic Strength', 'Hide of Apophis', 'Mouth of Apophis', 'Ink Jet', 'Shark Mouth' ] as $name ) {
			$this->assertContains( $name, $names );
		}
	}

	public function test_celestial_flames_is_the_qiao_of_the_i_shen_power_celestial_fires(): void {
		$family = self::family( 'kueijin-qiao', 'Qiao of the I Shen' );
		$fires  = null;
		foreach ( $family['levels'] as $level ) {
			if ( 'Celestial Fires' === $level['power_name'] ) {
				$fires = $level;
			}
		}
		$this->assertNotNull( $fires );
		$this->assertSame( 4, $fires['level'] );
		$this->assertContains( 'Celestial Flames', $fires['aliases'] );
	}

	public function test_onieromancy_is_the_hedge_magic_path_oneiromancy(): void {
		$this->assertContains( 'Onieromancy', self::family( 'mortal-hedge-magic', 'Oneiromancy' )['aliases'] );
	}

	/** @return array<string,array{0:string}> */
	public static function packet_paths(): array {
		return [
			'Exorcism'       => [ 'Exorcism' ],
			'Maelstroms'     => [ 'Maelstroms' ],
			'Necrontics'     => [ 'Necrontics' ],
			'Spirit Chasing' => [ 'Spirit Chasing' ],
			'Starlight'      => [ 'Starlight' ],
		];
	}

	/** @dataProvider packet_paths */
	public function test_a_packet_path_with_no_levels_of_its_own_takes_the_blocks_level_names_and_prices( string $name ): void {
		$family = self::family( 'mortal-hedge-magic', $name );
		$this->assertSame(
			[ 'Apprentice Level', 'Initiate Level', 'Adept Level', 'Disciple Level', 'Master Level' ],
			array_column( $family['levels'], 'power_name' )
		);
		$this->assertSame( [ '3', '3', '6', '6', '9' ], array_column( $family['levels'], 'cost' ) );
		$this->assertSame( [ 1, 2, 3, 4, 5 ], array_column( $family['levels'], 'level' ) );
	}

	public function test_hedge_magic_holds_forty_seven_paths(): void {
		$this->assertCount( 47, self::block( 'mortal-hedge-magic' )['definition']['powers'] );
	}

	public function test_the_powers_the_owner_left_out_add_nothing_to_the_hedge_magic_formulae(): void {
		$formulae = array_column( self::block( 'mortal-hedge-magic-formulae' )['definition']['items'], 'name' );
		$this->assertCount( 507, $formulae );
		foreach ( [ 'Via Oraculi One', 'Via Oraculi Five', 'Enchantment Basic', 'Summon Daimonic Being', 'Scrying' ] as $name ) {
			$this->assertNotContains( $name, $formulae, $name );
		}
	}
}
