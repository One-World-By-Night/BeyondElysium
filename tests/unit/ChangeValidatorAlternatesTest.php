<?php

namespace BeyondElysium\Tests\Unit;

use BeyondElysium\Services\Change_Validator;
use PHPUnit\Framework\TestCase;

/**
 * A change may choose which power a character holds at a ladder level that has alternates.
 */
class ChangeValidatorAlternatesTest extends TestCase {

	private function blocks(): array {
		return [
			'disciplines' => (object) [ 'section_type' => 'tiered_power', 'definition' => (object) [
				'powers' => [
					(object) [ 'name' => 'Thaumaturgy', 'levels' => [
						(object) [ 'level' => 1, 'tier' => 'basic', 'power_name' => 'One' ],
						(object) [ 'level' => 2, 'tier' => 'basic', 'power_name' => 'Two', 'alternates' => [
							(object) [ 'power_name' => 'Two Again' ],
							(object) [ 'power_name' => 'Two Third', 'aliases' => [ 'Second Three' ] ],
						] ],
						(object) [ 'level' => 3, 'tier' => 'intermediate', 'power_name' => 'Three', 'alternates' => [ (object) [ 'power_name' => 'Three Again' ] ] ],
					], 'elder' => [ 'elder' => [ (object) [ 'tier' => 'elder', 'power_name' => 'Pick' ] ] ] ],
					(object) [ 'name' => 'Plain', 'levels' => [ (object) [ 'level' => 1, 'tier' => 'basic', 'power_name' => 'Only' ] ] ],
				],
			] ],
		];
	}

	private function check( string $type, array $trait, array $sheet = [] ): array {
		return Change_Validator::validate(
			[ 'change_type' => $type, 'change_data' => [ 'block_slug' => 'disciplines', 'trait' => $trait ] ],
			$this->blocks(),
			[ 'disciplines' => $sheet ],
			false,
			[]
		);
	}

	private function held( int $level = 3 ): array {
		return [ [ 'name' => 'Thaumaturgy', 'level' => $level ] ];
	}

	public function test_a_held_family_may_choose_an_alternate_at_a_level_it_holds(): void {
		$result = $this->check( 'modify_trait', [ 'name' => 'thaumaturgy', 'level' => 3, 'alternates' => [ '2' => 'two again' ] ], $this->held() );

		$this->assertTrue( $result['ok'], (string) ( $result['message'] ?? '' ) );
		$this->assertSame( [ '2' => 'Two Again' ], $result['change_data']['trait']['alternates'] );
	}

	public function test_an_alias_names_the_alternate_in_the_catalogs_spelling(): void {
		$result = $this->check( 'modify_trait', [ 'name' => 'Thaumaturgy', 'alternates' => [ 2 => 'second three' ] ], $this->held() );

		$this->assertTrue( $result['ok'] );
		$this->assertSame( [ '2' => 'Two Third' ], $result['change_data']['trait']['alternates'] );
	}

	public function test_choosing_the_rungs_own_power_clears_the_choice_and_keeps_the_key(): void {
		$result = $this->check( 'modify_trait', [ 'name' => 'Thaumaturgy', 'alternates' => [ '2' => 'TWO' ] ], [ [ 'name' => 'Thaumaturgy', 'level' => 3, 'alternates' => [ '2' => 'Two Again' ] ] ] );

		$this->assertTrue( $result['ok'] );
		$this->assertSame( [], $result['change_data']['trait']['alternates'] );
	}

	public function test_a_level_with_no_alternates_is_refused(): void {
		$result = $this->check( 'modify_trait', [ 'name' => 'Thaumaturgy', 'alternates' => [ '1' => 'Anything' ] ], $this->held() );

		$this->assertFalse( $result['ok'] );
		$this->assertSame( 'unknown_alternate', $result['code'] );
	}

	public function test_a_power_the_level_does_not_offer_is_refused(): void {
		$result = $this->check( 'modify_trait', [ 'name' => 'Thaumaturgy', 'alternates' => [ '2' => 'Three Again' ] ], $this->held() );

		$this->assertFalse( $result['ok'] );
		$this->assertSame( 'unknown_alternate', $result['code'] );
	}

	public function test_a_choice_above_the_level_held_after_the_change_is_dropped(): void {
		$result = $this->check( 'modify_trait', [ 'name' => 'Thaumaturgy', 'level' => 2, 'alternates' => [ '2' => 'Two Again', '3' => 'Three Again' ] ], $this->held() );

		$this->assertTrue( $result['ok'] );
		$this->assertSame( [ '2' => 'Two Again' ], $result['change_data']['trait']['alternates'] );
	}

	public function test_a_new_holding_may_carry_its_choices(): void {
		$result = $this->check( 'add_trait', [ 'name' => 'Thaumaturgy', 'level' => 3, 'alternates' => [ '3' => 'Three Again' ] ] );

		$this->assertTrue( $result['ok'] );
		$this->assertSame( [ '3' => 'Three Again' ], $result['change_data']['trait']['alternates'] );
	}

	public function test_a_pick_never_carries_choices(): void {
		$result = $this->check( 'add_trait', [ 'name' => 'Thaumaturgy', 'power_name' => 'Pick', 'alternates' => [ '2' => 'Two Again' ] ] );

		$this->assertTrue( $result['ok'] );
		$this->assertArrayNotHasKey( 'alternates', $result['change_data']['trait'] );
	}

	public function test_a_change_without_choices_carries_none(): void {
		$result = $this->check( 'modify_trait', [ 'name' => 'Thaumaturgy', 'level' => 2 ], $this->held() );

		$this->assertTrue( $result['ok'] );
		$this->assertArrayNotHasKey( 'alternates', $result['change_data']['trait'] );
	}

	public function test_choices_must_be_a_map_of_levels_to_names(): void {
		$result = $this->check( 'modify_trait', [ 'name' => 'Thaumaturgy', 'alternates' => 'Two Again' ], $this->held() );

		$this->assertFalse( $result['ok'] );
		$this->assertSame( 'invalid_param', $result['code'] );
	}
}
