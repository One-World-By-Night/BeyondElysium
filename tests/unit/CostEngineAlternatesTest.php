<?php

namespace BeyondElysium\Tests\Unit;

use BeyondElysium\Services\Cost_Engine;
use PHPUnit\Framework\TestCase;

/**
 * An alternate at a ladder level costs what its level costs, once: choosing one changes no price.
 */
class CostEngineAlternatesTest extends TestCase {

	private function definition(): object {
		return json_decode( (string) json_encode( [
			'_meta'      => [
				'ranks'  => [ 'basic', 'intermediate', 'advanced' ],
				'ladder' => [ 'basic' => 2, 'intermediate' => 2, 'advanced' => 1 ],
				'costs'  => [ 'basic' => 3, 'intermediate' => 6, 'advanced' => 9 ],
			],
			'sequential' => true,
			'powers'     => [ [ 'name' => 'Thaumaturgy', 'levels' => [
				[ 'level' => 1, 'tier' => 'basic', 'power_name' => 'One', 'cost' => '3' ],
				[ 'level' => 2, 'tier' => 'basic', 'power_name' => 'Two', 'cost' => '3', 'alternates' => [ [ 'power_name' => 'Two Again' ] ] ],
				[ 'level' => 3, 'tier' => 'intermediate', 'power_name' => 'Three', 'cost' => '6' ],
				[ 'level' => 4, 'tier' => 'intermediate', 'power_name' => 'Four', 'cost' => '6' ],
				[ 'level' => 5, 'tier' => 'advanced', 'power_name' => 'Five', 'cost' => '9' ],
			] ] ],
		] ) );
	}

	/** @param array<string,mixed> $trait */
	private function price( string $type, array $trait, int $held_level = 3 ): int {
		$sheet = [ 'disciplines' => [ [ 'name' => 'Thaumaturgy', 'level' => $held_level ] ] ];
		return Cost_Engine::price_tiered_power_change( $sheet, $this->definition(), $type, [ 'block_slug' => 'disciplines', 'trait' => $trait ], false );
	}

	public function test_choosing_an_alternate_at_a_held_level_costs_nothing(): void {
		$this->assertSame( 0, $this->price( 'modify_trait', [ 'name' => 'Thaumaturgy', 'alternates' => [ '2' => 'Two Again' ] ] ) );
		$this->assertSame( 0, $this->price( 'modify_trait', [ 'name' => 'Thaumaturgy', 'level' => 3, 'alternates' => [ '2' => 'Two Again' ] ] ) );
	}

	public function test_a_raise_that_also_chooses_pays_only_for_the_levels(): void {
		$this->assertSame( 6, $this->price( 'modify_trait', [ 'name' => 'Thaumaturgy', 'level' => 4, 'alternates' => [ '2' => 'Two Again' ] ] ), 'level 4 costs its own 6 once' );
	}

	public function test_a_holding_with_a_choice_is_priced_by_its_level(): void {
		$held = Cost_Engine::price_held_tiered_power( $this->definition(), [ 'name' => 'Thaumaturgy', 'level' => 3, 'alternates' => [ '2' => 'Two Again' ] ], false );
		$plain = Cost_Engine::price_held_tiered_power( $this->definition(), [ 'name' => 'Thaumaturgy', 'level' => 3 ], false );

		$this->assertSame( $plain['xp'], $held['xp'] );
		$this->assertSame( 12, $held['xp'], '3 + 3 + 6' );
	}

	public function test_a_held_pick_named_for_an_alternate_is_priced_at_its_rungs_price(): void {
		$held = Cost_Engine::price_held_tiered_power( $this->definition(), [ 'name' => 'Thaumaturgy', 'power_name' => 'Two Again' ], false );

		$this->assertSame( 3, $held['xp'] );
		$this->assertNull( $held['unpriced_reason'] );
	}

	public function test_adding_an_alternate_by_name_is_priced_at_its_rungs_price(): void {
		$this->assertSame( 3, Cost_Engine::price_tiered_power_change( [], $this->definition(), 'add_trait', [ 'block_slug' => 'disciplines', 'trait' => [ 'name' => 'Thaumaturgy', 'power_name' => 'Two Again' ] ], false ) );
	}
}
