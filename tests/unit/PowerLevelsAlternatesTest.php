<?php

namespace BeyondElysium\Tests\Unit;

use BeyondElysium\Services\Power_Levels;
use PHPUnit\Framework\TestCase;

/**
 * A ladder rung's alternates: other powers a character may hold at the rung's level.
 */
class PowerLevelsAlternatesTest extends TestCase {

	private function family(): object {
		return json_decode( (string) json_encode( [
			'name'   => 'Thaumaturgy',
			'levels' => [
				[ 'level' => 1, 'tier' => 'basic', 'power_name' => 'One' ],
				[ 'level' => 2, 'tier' => 'basic', 'power_name' => 'Two', 'alternates' => [ [ 'power_name' => 'Two Again' ], [ 'power_name' => 'Two Third', 'aliases' => [ 'Second Three' ] ] ] ],
				[ 'level' => 3, 'tier' => 'intermediate', 'power_name' => 'Three' ],
			],
			'elder'  => [ 'elder' => [ [ 'tier' => 'elder', 'power_name' => 'Pick' ] ] ],
		] ) );
	}

	public function test_all_does_not_count_an_alternate_as_a_level(): void {
		$names = array_map( static fn( $l ) => $l->power_name, Power_Levels::all( $this->family() ) );
		$this->assertSame( [ 'One', 'Two', 'Three', 'Pick' ], $names );
	}

	public function test_alternates_of_a_rung_are_its_own_list(): void {
		$family = $this->family();
		$this->assertSame( [ 'Two Again', 'Two Third' ], array_map( static fn( $a ) => $a->power_name, Power_Levels::alternates( Power_Levels::ladder( $family )[1] ) ) );
		$this->assertSame( [], Power_Levels::alternates( Power_Levels::ladder( $family )[0] ) );
	}

	public function test_the_choices_at_a_level_are_the_rungs_own_power_then_its_alternates(): void {
		$family = $this->family();
		$this->assertSame( [ 'Two', 'Two Again', 'Two Third' ], Power_Levels::choices_at( $family, 2 ) );
		$this->assertSame( [ 'One' ], Power_Levels::choices_at( $family, 1 ) );
		$this->assertSame( [], Power_Levels::choices_at( $family, 9 ) );
	}

	public function test_an_array_family_reads_the_same_as_an_object_one(): void {
		$family = json_decode( (string) json_encode( $this->family() ), true );
		$this->assertSame( [ 'Two', 'Two Again', 'Two Third' ], Power_Levels::choices_at( $family, 2 ) );
	}

	public function test_the_power_held_at_a_level_is_the_choice_made_or_the_rungs_own(): void {
		$family = $this->family();
		$this->assertSame( 'Two', Power_Levels::held_power_at( $family, 2, [] ) );
		$this->assertSame( 'Two Again', Power_Levels::held_power_at( $family, 2, [ '2' => 'Two Again' ] ) );
		$this->assertSame( 'Two', Power_Levels::held_power_at( $family, 2, [ '2' => 'No Such Power' ] ), 'a choice the catalog lacks reads as the rung' );
		$this->assertSame( 'One', Power_Levels::held_power_at( $family, 1, [ '1' => 'Two Again' ] ) );
	}

	public function test_an_alias_names_the_alternate_it_belongs_to(): void {
		$this->assertSame( 'Two Third', Power_Levels::resolve_choice( $this->family(), 2, 'second three' ) );
		$this->assertSame( 'Two', Power_Levels::resolve_choice( $this->family(), 2, 'TWO' ) );
		$this->assertNull( Power_Levels::resolve_choice( $this->family(), 2, 'Three' ) );
	}

	public function test_a_choice_made_above_the_held_level_is_dropped(): void {
		$this->assertSame( [ '2' => 'Two Again' ], Power_Levels::prune_choices( [ '2' => 'Two Again', '4' => 'X' ], 3 ) );
		$this->assertSame( [], Power_Levels::prune_choices( [ '2' => 'Two Again' ], 1 ) );
	}

	public function test_a_name_that_is_an_alternate_is_found_with_its_level(): void {
		$found = Power_Levels::find_alternate( $this->family(), 'Two Third' );
		$this->assertNotNull( $found );
		$this->assertSame( 2, $found['level'] );
		$this->assertSame( 'basic', $found['tier'] );
		$this->assertNull( Power_Levels::find_alternate( $this->family(), 'Two' ) );
	}
}
