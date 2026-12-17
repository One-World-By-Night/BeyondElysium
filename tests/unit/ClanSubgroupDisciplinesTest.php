<?php

namespace BeyondElysium\Tests\Unit;

use BeyondElysium\Database\Seeder;
use PHPUnit\Framework\TestCase;

/**
 * A subgroup of a clan reads its parent clan's in-clan Disciplines from `vampire-identity.clan_disciplines`: the same three, in the
 * parent's order. A subgroup with no clan parent has none of its own. The Salubri castes carry lists of their own, and the old
 * spelling of Saint John stays a key beside the new.
 */
class ClanSubgroupDisciplinesTest extends TestCase {

	private const SUBGROUPS = [
		'Assamite'           => [ 'Assamite Warrior', 'Bedouin Warrior Assamite', 'Byzantine Vizier Assamite', 'Dark Age Sorcerer Assamite', 'Banu Haqim' ],
		'Baali'              => [ 'Angellis Ater', 'Azaneali', 'Veneficti' ],
		'Brujah'             => [ 'Brujah Santos' ],
		'Followers of Set'   => [ 'Warrior Setite', 'Brotherhood of Midgard' ],
		'Gangrel'            => [ 'Ahrimanes', 'Einherjar', 'Gangrel Antitribu', 'Greek Gangrel', 'Mariners', 'Neo-Einherjar', 'Taifa', 'Wah\'Sheen' ],
		'Gargoyles'          => [ 'Simulacra Gargoyles' ],
		'Giovanni'           => [ 'Beryn', 'della Passaglia', 'Dunsirn', 'Ghiberti', 'Koenig', 'Li Weng', 'Machiavelli', 'Milliner', 'Pisanob', 'Putanesca', 'Rossellini', 'Rothstein', 'Saint John' ],
		'Malkavian'          => [ 'Ravenous Malkavian', 'Tryphosan Malkavian' ],
		'Old Clan Tzimisce'  => [ 'The Dracul' ],
		'Ravnos'             => [ 'Brahman', 'Renascut' ],
		'Telyavelic Tremere' => [ 'Telyavelic Antitribu' ],
		'Tzimisce'           => [ 'Naglopers' ],
	];

	/** @return array<string,mixed> */
	private static function identity(): array {
		foreach ( Seeder::get_blocks_to_seed() as $block ) {
			if ( 'vampire-identity' === $block['slug'] ) {
				return $block;
			}
		}
		self::fail( 'vampire-identity not found in get_blocks_to_seed().' );
	}

	/** @return array<string,array<int,string>> */
	private static function map(): array {
		return self::identity()['definition']['clan_disciplines'];
	}

	public function test_each_subgroup_reads_its_parent_clans_in_clan_disciplines(): void {
		$map   = self::map();
		$count = 0;
		foreach ( self::SUBGROUPS as $parent => $subgroups ) {
			$this->assertArrayHasKey( $parent, $map, "{$parent} has its own entry" );
			foreach ( $subgroups as $subgroup ) {
				$this->assertArrayHasKey( $subgroup, $map, "{$subgroup} has an entry" );
				$this->assertSame( $map[ $parent ], $map[ $subgroup ], "{$subgroup} takes {$parent}'s Disciplines" );
				++$count;
			}
		}
		$this->assertSame( 40, $count );
	}

	public function test_spot_checks_read_the_parents_three_disciplines(): void {
		$map = self::map();

		$this->assertSame( [ 'Celerity', 'Obfuscate', 'Quietus' ], $map['Banu Haqim'] );
		$this->assertSame( [ 'Animalism', 'Fortitude', 'Protean' ], $map['Gangrel Antitribu'] );
		$this->assertSame( [ 'Dominate', 'Necromancy', 'Potence' ], $map['Beryn'] );
		$this->assertSame( [ 'Animalism', 'Chimerstry', 'Fortitude' ], $map['Brahman'] );
		$this->assertSame( [ 'Fortitude', 'Potence', 'Visceratika' ], $map['Simulacra Gargoyles'] );
		$this->assertSame( [ 'Auspex', 'Presence', 'Thaumaturgy' ], $map['Telyavelic Antitribu'] );
	}

	public function test_a_subgroup_with_no_clan_parent_has_none(): void {
		$map = self::map();

		foreach ( [ 'Caitiff', 'Panders', 'Ghoul' ] as $name ) {
			$this->assertArrayNotHasKey( $name, $map, "{$name} has no in-clan Disciplines entry" );
		}
	}

	public function test_the_entries_held_before_are_unchanged_and_the_map_gains_the_subgroups_and_the_clans_given_lists(): void {
		$map = self::map();

		$this->assertCount( 139, $map );
		$this->assertSame( $map['Saint John'], $map['St. John'], 'a character that holds the old spelling is priced as before' );
		$this->assertSame( [ 'Celerity', 'Potence', 'Presence' ], $map['Brujah'] );
		$this->assertSame( [ 'Celerity', 'Potence', 'Presence' ], $map['Dispassionate Brujah'] );
		$this->assertSame( [ 'Animalism', 'Fortitude', 'Protean' ], $map['Country Gangrel'] );
		$this->assertSame( [ 'Auspex', 'Dominate', 'Thaumaturgy' ], $map['Tremere'], 'Tremere keeps its own three and gives none to Salubri' );
	}

	public function test_every_subgroup_is_an_option_of_the_clan_list(): void {
		$options = [];
		foreach ( self::identity()['definition']['fields'] as $field ) {
			if ( 'Clan' === $field['name'] ) {
				$options = $field['options'];
			}
		}
		$this->assertNotSame( [], $options );
		foreach ( self::SUBGROUPS as $subgroups ) {
			foreach ( $subgroups as $subgroup ) {
				$this->assertContains( $subgroup, $options, "{$subgroup} is a Clan option" );
			}
		}
	}
}
