<?php

namespace BeyondElysium\Tests\Unit;

use BeyondElysium\Database\Seeder;
use BeyondElysium\Services\Field_Registry;
use PHPUnit\Framework\TestCase;

/**
 * The archetype kinds the MET-Mechanics sheet adds to the Kuei-Jin and Wraith identity blocks: each kind has its own select, each
 * list is alphabetical, and Grapevine's Life, Death and Regret keys reach the Wraith fields.
 */
class ArchetypeSelectsTest extends TestCase {

	/** @return array<string,mixed> */
	private function field( string $slug, string $name ): array {
		foreach ( Seeder::get_blocks_to_seed() as $block ) {
			if ( $block['slug'] !== $slug ) {
				continue;
			}
			foreach ( $block['definition']['fields'] as $field ) {
				if ( $field['name'] === $name ) {
					return $field;
				}
			}
			$this->fail( "Field {$name} not found on {$slug}." );
		}
		$this->fail( "Block {$slug} not found in get_blocks_to_seed()." );
	}

	private function assertAlphabetical( array $options ): void {
		$sorted = $options;
		usort( $sorted, static fn( string $a, string $b ): int => strcasecmp( $a, $b ) );
		$this->assertSame( $sorted, $options );
		$this->assertSame( array_values( array_unique( $options ) ), $options, 'an option is listed twice' );
	}

	public function test_kuei_jin_po_archetype_takes_the_genre_packet_archetypes(): void {
		$field = $this->field( 'kueijin-identity', "P'o Archetype" );

		foreach ( [ 'Bandit', 'Slave', 'Actor', 'Hero', 'Hikikomori', 'Innocent', 'Lover', 'Salaryman', 'Senior Student' ] as $name ) {
			$this->assertContains( $name, $field['options'], "{$name} is a P'o archetype" );
		}
		$this->assertCount( 15, $field['options'] );
		$this->assertTrue( $field['allow_custom'] );
		$this->assertAlphabetical( $field['options'] );
	}

	public function test_a_spectres_psyche_archetype_is_its_own_select(): void {
		$field = $this->field( 'wraith-identity', 'Psyche' );

		$this->assertSame( 'select', $field['field_type'] );
		$this->assertSame( [ 'Agent', 'Comrade', 'Confessor', 'Counselor', 'Nurturer', 'Saint', 'Savior' ], $field['options'] );
		$this->assertTrue( $field['allow_custom'] );
	}

	public function test_the_shadow_select_takes_the_archetypes_the_books_print_as_shadow_archetypes(): void {
		$options = $this->field( 'wraith-identity', 'Shadow' )['options'];

		$read = [
			'Abuser', 'Superego',
			'Delver', 'False Friend', 'Somnambulist', 'Stormcrow', 'The Voice of Hope', 'Quiescent',
			'Informer', 'Inquisitor',
			'Alien', 'Conqueror', 'Destroyer', 'Disincarnate', 'Fearless', 'Future Reincarnation', 'Narcissist', 'Obsessed', 'Reincarnation',
			'Comedian', 'Lover', 'Mr. Adventure', 'Paranoid', 'Sophomore', 'Workaholic',
			'Plague Dog', 'Rager', 'Victim', 'Innocent', 'Compulsive', 'Kahuna', 'Beast', 'Dictator', 'Hermit', 'Outcast', 'Sorcerer',
			'Brave', 'Hypochondriac',
		];
		foreach ( $read as $name ) {
			$this->assertContains( $name, $options, "{$name} is a Shadow archetype" );
		}
		$this->assertCount( 58, $options );
		$this->assertNotContains( 'Drifter', $options, 'the Wraith Player\'s Guide prints Drifter as a Nature, not a Shadow archetype' );
		$this->assertNotContains( 'Driven', $options );
		$this->assertAlphabetical( $options );
	}

	public function test_a_psyche_archetype_is_not_a_shadow_archetype(): void {
		$shadow = $this->field( 'wraith-identity', 'Shadow' )['options'];

		foreach ( $this->field( 'wraith-identity', 'Psyche' )['options'] as $name ) {
			$this->assertNotContains( $name, $shadow, "{$name} is a Psyche archetype, not a Shadow one" );
		}
	}

	public function test_a_wraiths_life_death_and_regret_are_selects_that_keep_free_text(): void {
		$expected = [
			'Life'   => 13,
			'Death'  => 8,
			'Regret' => 9,
		];
		foreach ( $expected as $name => $count ) {
			$field = $this->field( 'wraith-identity', $name );
			$this->assertSame( 'select', $field['field_type'], $name );
			$this->assertCount( $count, $field['options'], $name );
			$this->assertTrue( $field['allow_custom'], $name );
			$this->assertAlphabetical( $field['options'] );
		}
		$this->assertContains( 'Cop', $this->field( 'wraith-identity', 'Life' )['options'] );
		$this->assertContains( 'Suicide', $this->field( 'wraith-identity', 'Death' )['options'] );
		$this->assertContains( 'Unfinished Business', $this->field( 'wraith-identity', 'Regret' )['options'] );
	}

	public function test_the_wraith_identity_fields_keep_their_order_with_the_new_ones_after(): void {
		foreach ( Seeder::get_blocks_to_seed() as $block ) {
			if ( $block['slug'] === 'wraith-identity' ) {
				$this->assertSame(
					[ 'Ethnos', 'Guild', 'Faction', 'Legion', 'Shadow', 'Psyche', 'Life', 'Death', 'Regret' ],
					array_slice( array_column( $block['definition']['fields'], 'name' ), 0, 9 )
				);
				return;
			}
		}
		$this->fail( 'wraith-identity is not seeded.' );
	}

	public function test_grapevine_life_death_and_regret_reach_the_wraith_fields(): void {
		$map = Field_Registry::map();
		foreach ( [ 'life' => 'Life', 'death' => 'Death', 'regret' => 'Regret' ] as $key => $field ) {
			$this->assertSame( 'json', $map[ $key ]['source'], $key );
			$this->assertSame( 'wraith-identity', $map[ $key ]['block'], $key );
			$this->assertSame( $field, $map[ $key ]['field'], $key );
		}

		$exchange = require __DIR__ . '/../../beyond-elysium/includes/Services/gex-identity-map.php';
		$this->assertSame( 'life', $exchange['wraith']['identity']['fields']['Life'] );
		$this->assertSame( 'death', $exchange['wraith']['identity']['fields']['Death'] );
		$this->assertSame( 'regret', $exchange['wraith']['identity']['fields']['Regret'] );
	}
}
