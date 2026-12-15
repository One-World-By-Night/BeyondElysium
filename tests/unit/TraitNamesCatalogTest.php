<?php

namespace BeyondElysium\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The Abilities, Backgrounds, Merits and Flaws the MET-Mechanics sheet adds to each creature type's blocks.
 */
class TraitNamesCatalogTest extends TestCase {

	private const CATALOG = BE_PLUGIN_PATH . '/data/catalog/blocks/';

	private const FAMILIES = [ 'abilities', 'backgrounds', 'merits', 'flaws' ];

	private const SHEET_SOURCE = '/^MET-Mechanics\.xlsx, (?<line>[A-Za-z-]+) row: /';

	/**
	 * @return array<string,mixed>
	 */
	private static function item( string $slug, string $name ): array {
		$block = json_decode( (string) file_get_contents( self::CATALOG . $slug . '.json' ), true );
		self::assertIsArray( $block, $slug );
		foreach ( $block['definition']['items'] as $item ) {
			if ( $item['name'] === $name ) {
				return $item;
			}
		}
		throw new \LogicException( "{$slug} holds no entry named {$name}" );
	}

	private static function holds( string $slug, string $name ): bool {
		$block = json_decode( (string) file_get_contents( self::CATALOG . $slug . '.json' ), true );
		foreach ( $block['definition']['items'] as $item ) {
			if ( $item['name'] === $name ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Every entry of every block of the four families, with its block and the line its source names.
	 *
	 * @return array<int,array{slug:string,line:string,item:array<string,mixed>}>
	 */
	private static function sheet_entries(): array {
		$found = [];
		foreach ( self::FAMILIES as $family ) {
			foreach ( glob( self::CATALOG . "*-{$family}.json" ) ?: [] as $file ) {
				$slug  = basename( $file, '.json' );
				$block = json_decode( (string) file_get_contents( $file ), true );
				foreach ( $block['definition']['items'] as $item ) {
					if ( preg_match( self::SHEET_SOURCE, (string) ( $item['source'] ?? '' ), $m ) === 1 && 'General' !== $m['line'] ) {
						$found[] = [ 'slug' => $slug, 'line' => $m['line'], 'item' => $item ];
					}
				}
			}
		}
		return $found;
	}

	public function test_a_name_the_sheet_adds_lands_in_its_lines_block_with_the_sheets_cost_and_book(): void {
		$item = self::item( 'mummy-merits', 'Immune to Poisons' );
		$this->assertSame( '3', $item['cost'] );
		$this->assertNull( $item['group'] );
		$this->assertSame( 'MET-Mechanics.xlsx, Mummy row: Mummy: The Resurrection', $item['source'] );
		$this->assertNull( $item['description'] );

		$this->assertSame( '1', self::item( 'mummy-abilities', 'Carousing' )['cost'] );
		$this->assertSame( 'Talent', self::item( 'mummy-abilities', 'Carousing' )['group'] );
	}

	public function test_a_flaws_cost_is_stored_positive_and_a_range_the_way_the_blocks_write_one(): void {
		$this->assertSame( '5', self::item( 'vampire-flaws', 'Diabolist, Known' )['cost'] );
		$this->assertSame( '3-5', self::item( 'fera-merits', 'Free from the Yava' )['cost'] );
	}

	public function test_no_name_the_sheet_adds_has_a_negative_cost_or_one_the_blocks_do_not_write(): void {
		$odd = [];
		foreach ( self::sheet_entries() as $entry ) {
			$cost = $entry['item']['cost'];
			if ( null !== $cost && preg_match( '/^\d+(?:-\d+| or \d+|\+)?$/', (string) $cost ) !== 1 ) {
				$odd[] = $entry['slug'] . ': ' . $entry['item']['name'] . ' = ' . $cost;
			}
		}
		$this->assertSame( [], $odd );
	}

	public function test_a_group_a_prerequisite_and_a_control_the_sheet_states_are_kept(): void {
		$burning = self::item( 'changeling-merits', 'Burning Gaze' );
		$this->assertSame( 'Beaumayn', $burning['group'] );
		$this->assertSame( 'Requires: Beaumayn only', $burning['note'] );
		$this->assertSame( 'Requires: Memory Background', self::item( 'mummy-merits', 'Deja Vu' )['note'] );
		$this->assertSame( 'Control: Uchumallki', self::item( 'mummy-flaws', 'Kusna' )['note'] );
	}

	public function test_a_name_printed_for_two_groups_keeps_neither_as_its_group_and_names_both(): void {
		$yava = self::item( 'fera-merits', 'Free from the Yava' );
		$this->assertNull( $yava['group'] );
		$this->assertSame( 'For: Ajaba; Bastet', $yava['note'] );
	}

	public function test_a_name_printed_for_two_lines_is_an_own_entry_in_each_lines_block(): void {
		foreach ( [ 'fera-abilities', 'mage-abilities' ] as $slug ) {
			$this->assertTrue( self::holds( $slug, 'Beast Lore' ), $slug );
		}
		foreach ( [ 'changeling-merits', 'fera-merits', 'mage-merits' ] as $slug ) {
			$this->assertTrue( self::holds( $slug, 'Elemental Affinity' ), $slug );
		}
		$this->assertSame( '5', self::item( 'changeling-merits', 'Elemental Affinity' )['cost'] );
		$this->assertSame( '4', self::item( 'mage-merits', 'Elemental Affinity' )['cost'] );
	}

	public function test_a_name_printed_for_hunters_and_mortals_is_in_both_blocks(): void {
		$this->assertTrue( self::holds( 'hunter-flaws', 'Phobia, Mild' ) );
		$this->assertTrue( self::holds( 'mortal-flaws', 'Phobia, Mild' ) );
	}

	public function test_the_fera_blocks_take_the_fera_names_and_the_werewolf_blocks_none(): void {
		$this->assertTrue( self::holds( 'fera-merits', 'Free from the Yava' ) );
		foreach ( self::sheet_entries() as $entry ) {
			$this->assertStringStartsNotWith( 'werewolf-', $entry['slug'] );
		}
	}

	public function test_a_spelling_of_a_name_BE_holds_is_an_alias_of_that_entry_and_not_an_entry(): void {
		$aliases = [
			[ 'general-merits', 'Acute Sense', 'Acute Senses' ],
			[ 'general-merits', 'Self-Confident', 'Self Confident' ],
			[ 'various-merits', 'Acute Sense', 'Acute Senses' ],
			[ 'hunter-merits', "Specialist Driver's License", 'Specialist Drivers License' ],
			[ 'mage-merits', 'License To...', 'License To . . .' ],
			[ 'mortal-backgrounds', 'Mana-Pool', 'Mana Pool' ],
			[ 'vampire-flaws', 'Light-Sensitive', 'Light Sensitive' ],
			[ 'mortal-flaws', 'Brainwashed', 'Brain Washed' ],
			[ 'mortal-flaws', 'Thin-Blooded Regnant', 'Thin Blooded Regnant' ],
			[ 'mummy-abilities', 'Expression, Kipu', 'Expression: Kipu' ],
			[ 'wraith-abilities', 'Soulforging', 'Soul-Forging' ],
		];
		foreach ( $aliases as [ $slug, $name, $spelling ] ) {
			$this->assertContains( $spelling, self::item( $slug, $name )['aliases'], "{$slug}: {$name}" );
			$this->assertFalse( self::holds( $slug, $spelling ), "{$slug}: {$spelling}" );
		}
	}

	public function test_two_spellings_the_sheet_prints_for_one_new_trait_are_one_entry_with_the_other_as_its_alias(): void {
		foreach ( [ 'mage-merits', 'various-merits' ] as $slug ) {
			$this->assertContains( 'Hideaway', self::item( $slug, 'Hide Away' )['aliases'], $slug );
			$this->assertFalse( self::holds( $slug, 'Hideaway' ), $slug );
		}
		foreach ( [ 'fera-flaws', 'wraith-flaws', 'various-flaws' ] as $slug ) {
			$this->assertContains( 'Blabbermouth', self::item( $slug, 'Blabber Mouth' )['aliases'], $slug );
			$this->assertFalse( self::holds( $slug, 'Blabbermouth' ), $slug );
		}
	}

	public function test_every_name_the_sheet_adds_is_in_the_various_block_of_its_family_too(): void {
		$missing = [];
		$various = [];
		foreach ( self::FAMILIES as $family ) {
			$block = json_decode( (string) file_get_contents( self::CATALOG . "various-{$family}.json" ), true );
			foreach ( $block['definition']['items'] as $item ) {
				$various[ $family ][ strtolower( $item['name'] ) ] = true;
			}
		}
		foreach ( self::sheet_entries() as $entry ) {
			if ( str_starts_with( $entry['slug'], 'various-' ) ) {
				continue;
			}
			$family = substr( (string) strrchr( $entry['slug'], '-' ), 1 );
			if ( ! isset( $various[ $family ][ strtolower( $entry['item']['name'] ) ] ) ) {
				$missing[] = $entry['slug'] . ': ' . $entry['item']['name'];
			}
		}
		$this->assertSame( [], $missing );
	}

	public function test_the_sheet_adds_the_counted_entries_to_each_family(): void {
		$counts = array_fill_keys( self::FAMILIES, 0 );
		foreach ( self::sheet_entries() as $entry ) {
			if ( ! str_starts_with( $entry['slug'], 'various-' ) ) {
				++$counts[ substr( (string) strrchr( $entry['slug'], '-' ), 1 ) ];
			}
		}
		$this->assertSame( [ 'abilities' => 311, 'backgrounds' => 202, 'merits' => 482, 'flaws' => 484 ], $counts );
	}

	public function test_no_block_of_the_four_families_holds_one_name_twice_in_any_spelling(): void {
		$twice = [];
		foreach ( self::FAMILIES as $family ) {
			foreach ( glob( self::CATALOG . "*-{$family}.json" ) ?: [] as $file ) {
				$block = json_decode( (string) file_get_contents( $file ), true );
				$seen  = [];
				foreach ( $block['definition']['items'] as $item ) {
					$key = (string) preg_replace( '/[^a-z0-9]/', '', str_replace( '&', 'and', strtolower( $item['name'] ) ) );
					if ( isset( $seen[ $key ] ) ) {
						$twice[] = basename( $file ) . ': ' . $item['name'];
					}
					$seen[ $key ] = true;
				}
			}
		}
		$this->assertSame( [], $twice );
	}

	public function test_the_new_names_are_translated_in_the_shipped_portuguese_names(): void {
		$pairs = [];
		foreach ( \BeyondElysium\Services\Catalog_Translator::shipped_pt_pairs() as [ $name, $translation ] ) {
			$pairs[ $name ] = $translation;
		}
		$this->assertSame( 'Imune a Venenos', $pairs['Immune to Poisons'] ?? null );
		$this->assertSame( 'Diabolista, Conhecido', $pairs['Diabolist, Known'] ?? null );
		$this->assertSame( 'Olhar Ardente', $pairs['Burning Gaze'] ?? null );
	}
}
