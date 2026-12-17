<?php

namespace BeyondElysium\Tests\Unit;

use BeyondElysium\Database\Seeder;
use PHPUnit\Framework\TestCase;

/**
 * The clan, bloodline, faction, camp and sub-group kinds the MET-Mechanics sheet adds to the identity blocks: each kind has its own
 * select, each list is alphabetical, a name nearly spelling a held option is not added, and a Vampire clan carries its in-clan
 * Disciplines only where the sheet states them.
 */
class ClanSelectsTest extends TestCase {

	/** @return array<string,mixed> */
	private function block( string $slug ): array {
		foreach ( Seeder::get_blocks_to_seed() as $block ) {
			if ( $block['slug'] === $slug ) {
				return $block;
			}
		}
		$this->fail( "Block {$slug} not found in get_blocks_to_seed()." );
	}

	/** @return array<string,mixed> */
	private function field( string $slug, string $name ): array {
		foreach ( $this->block( $slug )['definition']['fields'] as $field ) {
			if ( $field['name'] === $name ) {
				return $field;
			}
		}
		$this->fail( "Field {$name} not found on {$slug}." );
	}

	/** @param array<int,string> $options */
	private function assertAlphabetical( array $options ): void {
		$sorted = $options;
		usort( $sorted, static fn( string $a, string $b ): int => strcasecmp( $a, $b ) );
		$this->assertSame( $sorted, $options );
		$this->assertSame( array_values( array_unique( $options ) ), $options, 'an option is listed twice' );
	}

	/** @return array<string,array{0:string,1:string,2:int,3:array<int,string>}> */
	public static function new_selects(): array {
		return [
			'Garou camp'             => [ 'werewolf-identity', 'Camp', 102, [ 'Aethera Inamorata', 'Ghost Dancers', 'The Hood', 'Amazons of Diana', 'Austere Howl', 'CyberDogs 2.0' ] ],
			'Kitsune camp'           => [ 'fera-identity', 'Camp', 1, [ 'Inari’s Messengers' ] ],
			'Nezumi school'          => [ 'fera-identity', 'Nezumi School', 5, [ 'Assassination', 'Divine Winds' ] ],
			'Rokea species'          => [ 'fera-identity', 'Rokea Species', 6, [ 'Great White', 'Goblin Shark' ] ],
			'Mokole varna'           => [ 'fera-identity', 'Varna', 6, [ 'Gharial/Syrta', 'Ora', 'Unktehi' ] ],
			'Changeling family'      => [ 'changeling-identity', 'Family', 14, [ 'Canotili', 'Rock Giants', 'Surems' ] ],
			'Changeling phylum'      => [ 'changeling-identity', 'Phylum', 6, [ 'Glomes', 'Solimonds' ] ],
			'Mage methodology'       => [ 'mage-identity', 'Methodology', 29, [ 'Genegineers', 'Watchers', 'Automata' ] ],
			'Mage pillar'            => [ 'mage-identity', 'Pillar', 16, [ 'Blot: Fara', 'Divinity: Uri-El', 'Spontaneity: Winter' ] ],
			'Vampire faction'        => [ 'vampire-identity', 'Faction', 82, [ 'Aurum Guild', 'Children of the Dracon', 'Knights of the Blood' ] ],
			'Baali cult'             => [ 'vampire-identity', 'Baali Cult', 10, [ 'Cult of Baal', 'The Molochim' ] ],
			'Baali philosophy'       => [ 'vampire-identity', 'Baali Philosophy', 3, [ 'The Celestials', 'The Destroyers' ] ],
			'Anarch impulse'         => [ 'vampire-identity', 'Anarch Impulse', 9, [ 'Autarchs', 'Reformers' ] ],
			'Anarch wave'            => [ 'vampire-identity', 'Anarch Wave', 4, [ 'Hacktivist Sorcery', 'Old Skool Sorcery' ] ],
			'Spectre type'           => [ 'wraith-identity', 'Spectre Type', 6, [ 'Malfeans', 'Nephwracks', 'Shades' ] ],
		];
	}

	/**
	 * @dataProvider new_selects
	 * @param array<int,string> $names
	 */
	public function test_each_kind_without_a_select_has_one( string $slug, string $field, int $count, array $names ): void {
		$f = $this->field( $slug, $field );

		$this->assertSame( 'select', $f['field_type'] );
		$this->assertTrue( $f['allow_custom'], "{$field} takes a typed-in value" );
		$this->assertFalse( $f['required'] );
		$this->assertCount( $count, $f['options'] );
		foreach ( $names as $name ) {
			$this->assertContains( $name, $f['options'], "{$name} is listed under {$field}" );
		}
		$this->assertAlphabetical( $f['options'] );
	}

	/** @return array<string,array{0:string,1:string,2:int,3:array<int,string>}> */
	public static function grown_selects(): array {
		return [
			'Vampire clan'     => [ 'vampire-identity', 'Clan', 147, [ 'Banu Haqim', 'Dispassionate Brujah', 'Rakta-Sadhu', 'Rossellini', 'Warriors of Glycon', 'Brotherhood of Midgard Skald', 'Brotherhood of Midgard Warrior' ] ],
			'Changeling kith'  => [ 'changeling-identity', 'Kith', 108, [ 'Acheri', 'Merfolk', 'Yawkyawk', 'Piskey' ] ],
			'Changeling house' => [ 'changeling-identity', 'House', 17, [ 'Danaan', 'House Lorelei', 'House Syrinx' ] ],
			'Changeling court' => [ 'changeling-identity', 'Court', 9, [ 'Green Court', 'Red Court', 'White Court' ] ],
			'Seeming'          => [ 'changeling-identity', 'Seeming', 12, [ 'Childling (Kinain)', 'Wilder (Inanimae)' ] ],
			'Mage faction'     => [ 'mage-identity', 'Faction', 104, [ 'Celestial Masters', 'Craftmason', 'Balamob', 'Vrati' ] ],
			'Demon faction'    => [ 'demon-identity', 'Faction', 8, [ 'Charonists', 'Chasteners', 'Reclaimers' ] ],
			'Mummy amenti'     => [ 'mummy-identity', 'Amenti', 21, [ 'Children of Apophis', 'Wu Feng', 'Xian Lung' ] ],
			'Association'      => [ 'mortal-identity', 'Association', 69, [ 'Florentine Heresy', 'Government Agencies', 'Scholarly Institutions' ] ],
			'Fera type'        => [ 'fera-identity', 'Fera Type', 52, [ 'Ahadi', 'Apis', 'Camazotz', 'Grondr', "Ali'i", 'Spynha' ] ],
			'Fera breed'       => [ 'fera-identity', 'Breed', 20, [ 'Arachnid', 'Squamus', 'Kojin', 'Ahi' ] ],
			'Fera auspice'     => [ 'fera-identity', 'Auspice', 62, [ 'Lantern', 'Hemanta', 'Yurei Asaka', 'Seers' ] ],
			'Wraith guild'     => [ 'wraith-identity', 'Guild', 18, [ 'Sandmen' ] ],
		];
	}

	/**
	 * @dataProvider grown_selects
	 * @param array<int,string> $names
	 */
	public function test_a_held_select_gains_the_names_of_its_kind( string $slug, string $field, int $count, array $names ): void {
		$options = $this->field( $slug, $field )['options'];

		$this->assertCount( $count, $options );
		foreach ( $names as $name ) {
			$this->assertContains( $name, $options, "{$name} is listed under {$field}" );
		}
	}

	public function test_a_name_that_nearly_spells_a_held_option_is_not_added(): void {
		$this->assertNotContains( 'Alchemists', $this->field( 'wraith-identity', 'Guild' )['options'], 'a plural of the held Alchemist' );
		$this->assertNotContains( 'Cryptics', $this->field( 'demon-identity', 'Faction' )['options'] );
		$this->assertNotContains( 'House Dougal', $this->field( 'changeling-identity', 'House' )['options'], 'the held option is Dougal' );
		$this->assertNotContains( 'Engineers', $this->field( 'fera-identity', 'Auspice' )['options'] );
		$this->assertNotContains( 'Goblins', $this->field( 'changeling-identity', 'Kith' )['options'] );
		$this->assertNotContains( 'Ishmaelites', $this->field( 'mummy-identity', 'Amenti' )['options'] );
		$this->assertNotContains( 'White Howler', $this->field( 'werewolf-identity', 'Tribe' )['options'] );
	}

	public function test_the_lost_tribes_are_tribes_and_not_fera_types(): void {
		$tribes = $this->field( 'werewolf-identity', 'Tribe' )['options'];
		$types  = $this->field( 'fera-identity', 'Fera Type' )['options'];

		$this->assertContains( 'Croatan', $tribes );
		$this->assertContains( 'White Howlers', $tribes );
		$this->assertNotContains( 'Croatan', $types );
		$this->assertNotContains( 'White Howlers', $types );
	}

	public function test_a_vampire_clan_carries_its_in_clan_disciplines_where_the_sheet_states_them(): void {
		$map = $this->block( 'vampire-identity' )['definition']['clan_disciplines'];

		$this->assertSame( [ 'Celerity', 'Potence', 'Presence' ], $map['Dispassionate Brujah'] );
		$this->assertSame( [ 'Obfuscate', 'Presence', 'Serpentis' ], $map['Warriors of Glycon'] );
		$this->assertSame( [ 'Animalism', 'Chimerstry', 'Sadhana' ], $map['Rakta-Sadhu'] );
		$this->assertSame( [ 'Animalism', 'Chimerstry', 'Fortitude' ], $map['Morelli'] );
		$this->assertSame( [ 'Animalism', 'Auspex', 'Koldunism' ], $map['Koldun'] );
		$this->assertSame( [ 'Animalism', 'Auspex', 'Chimerstry' ], $map['Brahmin/Phuri Dae'] );
		$this->assertSame( [ 'Animalism', 'Fortitude', 'Protean' ], $map['Country Gangrel'] );
		$this->assertSame( [ 'Celerity', 'Obfuscate', 'Protean' ], $map['City Gangrel'] );
		$this->assertSame( [ 'Auspex', 'Fortitude', 'Obeah' ], $map['Salubri'], 'the sheet states them for the clan of its own' );
	}

	public function test_the_four_fera_types_with_a_gift_list_of_their_name_are_their_own_species(): void {
		$species = $this->block( 'fera-identity' )['definition']['type_species'];

		foreach ( [ 'Ahadi', 'Apis', 'Camazotz', 'Grondr' ] as $name ) {
			$this->assertSame( $name, $species[ $name ], "{$name} reads its own Gift list" );
		}
		$this->assertSame( 'Bastet', $species['Khan'], 'a held species is unchanged' );
	}

	public function test_the_new_fields_follow_the_held_ones_in_the_order_the_generator_writes_them(): void {
		$names = static fn( array $block ): array => array_column( $block['definition']['fields'], 'name' );

		$this->assertSame(
			[ 'Clan', 'Sect', 'Generation', 'Sire', 'Title', 'Morality Path', 'Conscience or Conviction', 'Self-Control or Instinct', 'In-clan Disciplines', 'Anarch Impulse', 'Anarch Wave', 'Baali Cult', 'Baali Philosophy', 'Faction' ],
			$names( $this->block( 'vampire-identity' ) )
		);
		$this->assertSame(
			[ 'Fera Type', 'Breed', 'Auspice', 'Rank', 'Pack', 'Totem', 'Camp', 'Nezumi School', 'Rokea Species', 'Varna' ],
			$names( $this->block( 'fera-identity' ) )
		);
	}
}
