<?php

namespace BeyondElysium\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The Powers the MET-Mechanics sheet adds: the new lists for the kinds no block held, the entries added to the blocks that
 * did, the Kuei-jin's own Qiao ladder, and where each new section sits on its creature stack and in its two system sheets.
 */
class PowerListsTest extends TestCase {

	private const CATALOG = BE_PLUGIN_PATH . '/data/catalog/';

	/** @return array<string,mixed> */
	private static function file( string $path ): array {
		$file = json_decode( (string) file_get_contents( self::CATALOG . $path ), true );
		self::assertIsArray( $file, $path );
		return $file;
	}

	/** @return array<string,mixed> */
	private static function block( string $slug ): array {
		return self::file( "blocks/{$slug}.json" );
	}

	/**
	 * @return array<string,array{0:string,1:string,2:string,3:int,4:int,5:string,6:?string,7:?string}>
	 *         slug, name, stack, display order, entries, a sample entry, its group, its tier
	 */
	public static function new_lists(): array {
		return [
			'Fomorian rewards'  => [ 'changeling-fomorian-rewards', 'Fomorian Rewards', 'changeling', 63, 135, 'Accursed Wounds', 'General', 'intermediate' ],
			'Redes'             => [ 'changeling-redes', 'Redes', 'changeling', 64, 18, 'Bargainers Bond', null, null ],
			'Brands'            => [ 'changeling-brands', 'Brands', 'changeling', 65, 6, 'Brand of the Cadaver', 'Dauntain', null ],
			'Demon investments' => [ 'demon-investments', 'Investments', 'demon', 64, 78, 'Apocalyptic Form', null, null ],
			'Infernal arcana'   => [ 'demon-infernal-arcana', 'Infernal Arcana', 'demon', 62, 45, 'Alter Fate', 'Fate and Portals', 'ascended' ],
			'Innate powers'     => [ 'demon-innate-powers', 'Innate Powers', 'demon', 63, 7, 'Healing Physical Damage', null, null ],
			'Mage investments'  => [ 'mage-investments', 'Investments', 'mage', 62, 20, 'All-Access Pass', null, null ],
			'Kuei-jin invest.'  => [ 'kueijin-investments', 'Investments', 'kueijin', 65, 8, 'The Iron Hands', null, null ],
			'Soul treatments'   => [ 'kueijin-soul-treatments', 'Soul Treatments', 'kueijin', 66, 7, 'Artful Clockwork Prince Treatment', null, null ],
			'Dharmic strengths' => [ 'kueijin-dharmic-strengths', 'Dharmic Strengths', 'kueijin', 67, 5, 'Typhoon of Lotus Petals', 'The Dance of the Thrashing Dragon', null ],
			'Dharmic weakness'  => [ 'kueijin-dharmic-weaknesses', 'Dharmic Weaknesses', 'kueijin', 68, 5, 'Sharpening the Soul-Knife', 'The Howl of the Devil-Tiger', null ],
			'Combat techniques' => [ 'kueijin-combat-techniques', 'Combat Techniques', 'kueijin', 69, 5, 'Chi Breaker', 'Mo Chi Kung Fu', null ],
			'Fera investments'  => [ 'fera-investments', 'Investments', 'fera', 63, 5, 'Devouring Touch', null, null ],
			'Archid traits'     => [ 'fera-archid-traits', 'Archid Traits', 'fera', 62, 52, 'Air Sacs', 'Mokole', null ],
			'Vampire invest.'   => [ 'vampire-investments', 'Investments', 'vampire', 66, 5, 'Infernal Wings', null, null ],
			'Blood affinities'  => [ 'mortal-blood-affinities', 'Blood Affinities', 'mortal', 72, 23, 'Baxt Charm', 'Draba', 'intermediate' ],
			'True Faith'        => [ 'mortal-true-faith', 'True Faith', 'mortal', 73, 6, 'Faith Healing', 'True Faith', null ],
			'Curses'            => [ 'hunter-curses', 'Curses', 'hunter', 71, 21, 'False Witness', 'Anathema', 'advanced' ],
			'Endowments'        => [ 'hunter-endowments', 'Endowments', 'hunter', 72, 20, 'Divine Liturgy', 'Benediction', 'intermediate' ],
			'Holy arts'         => [ 'hunter-holy-arts', 'Holy Arts', 'hunter', 73, 11, 'Aura of Sanctity', 'Boni Spiritus', 'intermediate' ],
			'Orisons'           => [ 'hunter-orisons', 'Orisons', 'hunter', 74, 9, 'Moral Compass', 'Conscience', null ],
			'Hunter gifts'      => [ 'hunter-gifts', 'Gifts', 'hunter', 76, 9, 'Terrible Swift Sword', 'Avenger', null ],
			'Inquisition rites' => [ 'hunter-inquisition-rituals', 'Inquisition Rituals', 'hunter', 77, 7, 'Blessed Vigilance', 'Inquisition', 'basic' ],
		];
	}

	/** @dataProvider new_lists */
	public function test_each_new_list_holds_the_sheets_entries( string $slug, string $name, string $stack, int $order, int $count, string $sample, ?string $group, ?string $tier ): void {
		$block = self::block( $slug );

		$this->assertSame( 'trait_list', $block['section_type'] );
		$this->assertSame( $name, $block['name'] );
		$items = $block['definition']['items'];
		$this->assertCount( $count, $items, $slug );
		$this->assertTrue( $block['definition']['atomic'] );
		$this->assertTrue( $block['definition']['allow_custom'] );

		$names = array_column( $items, 'name' );
		$this->assertSame( $names, array_values( array_unique( $names ) ), "{$slug}: an entry is listed twice" );
		$sorted = $names;
		usort( $sorted, static fn( string $a, string $b ): int => strcasecmp( $a, $b ) );
		$this->assertSame( $sorted, $names, "{$slug}: the entries are alphabetical" );

		$found = array_values( array_filter( $items, static fn( array $i ): bool => $i['name'] === $sample ) );
		$this->assertCount( 1, $found, "{$slug} lacks {$sample}" );
		$this->assertSame( $group, $found[0]['group'], "{$slug}: {$sample}'s group" );
		$this->assertSame( $tier, $found[0]['tier'], "{$slug}: {$sample}'s tier" );
		foreach ( $items as $item ) {
			$this->assertNotEmpty( $item['source'], "{$slug}: {$item['name']} names no source" );
			$this->assertStringStartsWith( 'MET-Mechanics.xlsx, ', $item['source'] );
			$this->assertNull( $item['description'], "{$slug}: {$item['name']} carries description text" );
		}

		$unpriced = array_filter( $items, static fn( array $i ): bool => null === $i['cost'] );
		$this->assertSame( count( $unpriced ) === count( $items ), ! empty( $block['definition']['count_is_cost'] ), "{$slug}: count_is_cost is set for a list with no price at all" );
	}

	/** @dataProvider new_lists */
	public function test_each_new_list_sits_on_its_stack_and_in_both_system_sheets( string $slug, string $name, string $stack, int $order ): void {
		$sections = self::file( "stacks/{$stack}.json" )['definition']['sections'];
		$found    = array_values( array_filter( $sections, static fn( array $s ): bool => $s['block_slug'] === $slug ) );
		$this->assertCount( 1, $found, "the {$stack} stack lists {$slug} once" );
		$this->assertSame( $name, $found[0]['label'] );
		$this->assertSame( $order, $found[0]['display_order'] );
		$this->assertFalse( $found[0]['required'] );

		foreach ( [ 'sheet_full', 'npc_full' ] as $type ) {
			$layout = self::file( "templates/{$stack}.{$type}.json" )['definition']['sections'];
			$slugs  = array_column( $layout, 'block_slug' );
			$this->assertContains( $slug, $slugs, "{$stack} {$type} shows {$slug}" );
			$this->assertSame( range( 1, count( $layout ) ), array_column( $layout, 'order' ), "{$stack} {$type}: the sections stay numbered one to n" );
			$this->assertSame( $slugs, array_values( array_unique( $slugs ) ), "{$stack} {$type}: a block is shown twice" );
			if ( 'npc_full' === $type ) {
				$this->assertSame( 'npc-roleplaying-notes', end( $slugs ), "{$stack} npc_full: the roleplaying notes stay last" );
			}
		}
	}

	/** @return array<string,array{0:string,1:int,2:int}> */
	public static function grown_lists(): array {
		return [
			'Fomori powers'      => [ 'mortal-fomori', 58, 192 ],
			'Bioenhancements'    => [ 'mortal-bioenhancements', 20, 31 ],
			'Gargoyle powers'    => [ 'vampire-gargoyle-powers', 8, 12 ],
			'Changeling stigmas' => [ 'changeling-stigmas', 9, 12 ],
			'Spells and rituals' => [ 'mortal-hedge-magic-formulae', 414, 507 ],
		];
	}

	/** @dataProvider grown_lists */
	public function test_a_held_list_gains_the_sheets_entries_and_keeps_its_own( string $slug, int $before, int $after ): void {
		$items = self::block( $slug )['definition']['items'];
		$this->assertCount( $after, $items, $slug );
		$names = array_column( $items, 'name' );
		if ( 'mortal-hedge-magic-formulae' !== $slug ) {
			$this->assertSame( $names, array_values( array_unique( $names ) ), "{$slug}: a name is listed twice" );
		}
		$this->assertCount( $after - $before, array_filter( $items, static fn( array $i ): bool => str_starts_with( (string) $i['source'], 'MET-Mechanics.xlsx, ' ) ), "{$slug}: the entries this release adds" );
	}

	public function test_the_sorcery_levels_the_block_lacked_are_priced_as_its_own_levels_are(): void {
		$items = self::block( 'mortal-hedge-magic-formulae' )['definition']['items'];
		$by    = [];
		foreach ( $items as $i ) {
			$by[ $i['group'] ][ $i['name'] ] = $i;
		}
		foreach ( [ 'Conveyance', 'Hellfire', 'Shapeshifting', 'Summoning', 'Warding' ] as $path ) {
			$costs = array_map( static fn( array $i ): ?string => $i['cost'], array_intersect_key( $by[ $path ], array_flip( [ 'Apprentice Level', 'Initiate Level', 'Disciple Level', 'Adept Level', 'Master Level' ] ) ) );
			ksort( $costs );
			$this->assertSame( [ 'Adept Level' => '6', 'Apprentice Level' => '3', 'Disciple Level' => '6', 'Initiate Level' => '3', 'Master Level' => '9' ], $costs, $path );
			$this->assertSame( 'formula', $by[ $path ]['Adept Level']['subgroup'] );
			$this->assertSame( [ [ 'block_slug' => 'mortal-hedge-magic', 'power' => $path, 'min_level' => 1 ] ], $by[ $path ]['Adept Level']['prerequisites'] );
		}
		$this->assertArrayNotHasKey( 'Onieromancy', $by, 'Onieromancy is an alias of Oneiromancy, not a group' );
		$this->assertSame( '6', $by['Alchemy']['Adept Level']['cost'], 'a held level keeps its price' );
		$this->assertSame( '3', $by['Alchemy']['Apprentice Spell']['cost'] );
		$this->assertSame( '6', $by['Alchemy']['Accelamine']['cost'], 'a spell at the Adept level costs what an Adept spell does' );
	}

	public function test_the_ladder_blocks_gain_alternates_and_the_families_they_lacked(): void {
		$families = static function ( string $slug ): array {
			$out = [];
			foreach ( self::block( $slug )['definition']['powers'] as $f ) {
				$out[ $f['name'] ] = $f;
			}
			return $out;
		};
		$magic = $families( 'mortal-hedge-magic' );
		$this->assertCount( 47, $magic );
		foreach ( [ 'Anima', 'Manes' ] as $new ) {
			$this->assertSame( [ 1, 2, 3, 4, 5 ], array_column( $magic[ $new ]['levels'], 'level' ) );
		}
		$this->assertSame( 'Level 1', $magic['Anima']['levels'][0]['power_name'], 'a level the sheet gives no power for is named Level N' );
		$this->assertSame( 'Verse of Man', $magic['Anima']['levels'][1]['power_name'] );
		$this->assertSame( 'Seal', $magic['Ephemera']['levels'][0]['alternates'][0]['power_name'] );

		$psychic = $families( 'mortal-psychic' );
		$this->assertCount( 23, $psychic );
		$this->assertSame( [ 'Psychic Sense', 'Share Will', 'Group Effect', 'Share Powers', 'Power Gestalt' ], array_column( $psychic['Synergy']['levels'], 'power_name' ) );

		$theurgy = $families( 'mortal-theurgy' );
		$this->assertCount( 6, $theurgy );
		$alternates = [];
		foreach ( $theurgy as $f ) {
			foreach ( $f['levels'] as $lv ) {
				foreach ( $lv['alternates'] ?? [] as $a ) {
					$alternates[] = $a['power_name'];
				}
			}
		}
		$this->assertCount( 10, $alternates );
		$this->assertContains( 'Ritual of Wakening', $alternates );
		$this->assertNotContains( 'Séance', $alternates );
	}

	public function test_qiao_is_a_ladder_of_the_kueijin_with_their_own_prices(): void {
		$block = self::block( 'kueijin-qiao' );

		$this->assertSame( 'tiered_power', $block['section_type'] );
		$this->assertSame( [ 'basic' => 3, 'intermediate' => 5, 'advanced' => 8 ], $block['definition']['_meta']['costs'] );
		$families = $block['definition']['powers'];
		$this->assertCount( 9, $families );
		$elder = 0;
		$master = 0;
		foreach ( $families as $f ) {
			$this->assertSame( [ 1, 2, 3, 4, 5 ], array_column( $f['levels'], 'level' ), $f['name'] );
			$this->assertSame( [ '3', '3', '5', '5', '8' ], array_column( $f['levels'], 'cost' ), $f['name'] );
			$elder  += count( $f['elder']['elder'] ?? [] );
			$master += count( $f['elder']['master'] ?? [] );
		}
		$this->assertSame( 9, $elder );
		$this->assertSame( 8, $master );
		$chien = array_values( array_filter( $families, static fn( array $f ): bool => 'Qiao of the Chien' === $f['name'] ) )[0];
		$this->assertSame( [ 'Frozen River', 'Stolen Serpent', 'Celestial Barrier', 'Clutch of the Wan Kuei', 'Bite of the Mu' ], array_column( $chien['levels'], 'power_name' ) );

		$mortal = self::block( 'mortal-martial-arts' )['definition']['powers'];
		$held   = array_values( array_filter( $mortal, static fn( array $f ): bool => 'Qiao of the Chien' === $f['name'] ) )[0];
		$this->assertSame( [ '3', '3', '6', '6', '9' ], array_column( $held['levels'], 'cost' ), 'the Mortal Qiao keeps its own prices' );

		$sections = self::file( 'stacks/kueijin.json' )['definition']['sections'];
		$found    = array_values( array_filter( $sections, static fn( array $s ): bool => 'kueijin-qiao' === $s['block_slug'] ) );
		$this->assertCount( 1, $found );
		$this->assertSame( 64, $found[0]['display_order'] );
		foreach ( [ 'sheet_full', 'npc_full' ] as $type ) {
			$this->assertContains( 'kueijin-qiao', array_column( self::file( "templates/kueijin.{$type}.json" )['definition']['sections'], 'block_slug' ) );
		}
	}

	public function test_an_investment_carries_its_rating_and_what_it_needs(): void {
		$items = self::block( 'demon-investments' )['definition']['items'];
		$one   = array_values( array_filter( $items, static fn( array $i ): bool => 'Apocalyptic Form' === $i['name'] ) )[0];
		$this->assertSame( '4', $one['cost'] );
		$this->assertSame( 'Rating 1', $one['note'] );
		$two = array_values( array_filter( $items, static fn( array $i ): bool => 'Demonic Form' === $i['name'] ) )[0];
		$this->assertStringContainsString( 'Prerequisites: Apocalyptic Form', (string) $two['note'] );
	}
}
