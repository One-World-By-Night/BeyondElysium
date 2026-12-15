<?php

namespace BeyondElysium\Tests\Unit;

use BeyondElysium\Services\Change_Engine;
use PHPUnit\Framework\TestCase;

/**
 * Choosing which alternate a character holds at a ladder level is a swap, which the removal approval rule reaches.
 */
class ChangeEngineAlternatesTest extends TestCase {

	private function caught( array $trait, array $held ): bool {
		$character = (object) [ 'owner_slug' => 'x', 'sheet_data' => [ 'disciplines' => [ $held ] ] ];
		return Change_Engine::catches_removal_rule( $character, [
			'change_type' => 'modify_trait',
			'change_data' => [ 'block_slug' => 'disciplines', 'trait' => $trait ],
		] );
	}

	public function test_choosing_another_alternate_is_a_swap(): void {
		$this->assertTrue( $this->caught( [ 'name' => 'Thaumaturgy', 'alternates' => [ '2' => 'Two Again' ] ], [ 'name' => 'Thaumaturgy', 'level' => 3 ] ) );
		$this->assertTrue( $this->caught( [ 'name' => 'Thaumaturgy', 'alternates' => [ '2' => 'Two Third' ] ], [ 'name' => 'Thaumaturgy', 'level' => 3, 'alternates' => [ '2' => 'Two Again' ] ] ) );
	}

	public function test_going_back_to_the_rungs_own_power_is_a_swap(): void {
		$this->assertTrue( $this->caught( [ 'name' => 'Thaumaturgy', 'alternates' => [] ], [ 'name' => 'Thaumaturgy', 'level' => 3, 'alternates' => [ '2' => 'Two Again' ] ] ) );
	}

	public function test_the_same_choices_are_not_a_swap(): void {
		$this->assertFalse( $this->caught( [ 'name' => 'Thaumaturgy', 'alternates' => [ '2' => 'Two Again' ] ], [ 'name' => 'Thaumaturgy', 'level' => 3, 'alternates' => [ '2' => 'Two Again' ] ] ) );
		$this->assertFalse( $this->caught( [ 'name' => 'Thaumaturgy', 'alternates' => [] ], [ 'name' => 'Thaumaturgy', 'level' => 3 ] ) );
	}

	public function test_a_choice_above_the_level_after_a_raise_is_not_counted(): void {
		$this->assertFalse( $this->caught( [ 'name' => 'Thaumaturgy', 'level' => 4, 'alternates' => [ '2' => 'Two Again' ] ], [ 'name' => 'Thaumaturgy', 'level' => 3, 'alternates' => [ '2' => 'Two Again', '5' => 'Stale' ] ] ) );
	}

	public function test_lowering_the_level_is_still_caught(): void {
		$this->assertTrue( $this->caught( [ 'name' => 'Thaumaturgy', 'level' => 2 ], [ 'name' => 'Thaumaturgy', 'level' => 3 ] ) );
	}
}
