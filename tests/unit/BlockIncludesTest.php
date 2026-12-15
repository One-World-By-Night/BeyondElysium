<?php

namespace BeyondElysium\Tests\Unit;

use BeyondElysium\Services\Block_Includes;
use PHPUnit\Framework\TestCase;

/**
 * A block that includes others reads its own entries with each included entry it does not hold beneath them, marked
 * with the block it came from, in name order.
 */
class BlockIncludesTest extends TestCase {

	/**
	 * @param array<int,array<string,mixed>> $items
	 */
	private static function definition( array $items, array $extra = [] ): object {
		return json_decode( (string) json_encode( array_merge( $extra, [ 'items' => $items ] ) ) );
	}

	/**
	 * @return string[]
	 */
	private static function names( object $definition ): array {
		return array_map( static fn( $item ): string => (string) $item->name, $definition->items );
	}

	public function test_it_reads_the_slugs_a_definition_includes_once_each_in_order(): void {
		$this->assertSame( [ 'general-merits', 'other' ], Block_Includes::slugs( (object) [ 'includes' => [ 'general-merits', '', 'other', 'general-merits', 7 ] ] ) );
		$this->assertSame( [ 'general-merits' ], Block_Includes::slugs( [ 'includes' => [ 'general-merits' ] ] ) );
		$this->assertSame( [], Block_Includes::slugs( (object) [ 'items' => [] ] ) );
		$this->assertSame( [], Block_Includes::slugs( (object) [ 'includes' => 'general-merits' ] ) );
		$this->assertSame( [], Block_Includes::slugs( null ) );
	}

	public function test_included_entries_sit_beneath_the_own_entries_in_name_order_with_their_block_named(): void {
		$own     = self::definition( [ [ 'name' => 'Zealot', 'cost' => '2' ], [ 'name' => 'Acute Sense', 'cost' => '1' ] ], [ 'includes' => [ 'general-merits' ] ] );
		$general = self::definition( [ [ 'name' => 'Iron Will', 'cost' => '3-5' ], [ 'name' => 'Lucky', 'cost' => '4' ] ] );

		$merged = Block_Includes::merge( $own, [ 'general-merits' => $general ] );

		$this->assertSame( [ 'Acute Sense', 'Iron Will', 'Lucky', 'Zealot' ], self::names( $merged ) );
		$this->assertSame( 'general-merits', $merged->items[1]->included_from );
		$this->assertSame( 'general-merits', $merged->items[2]->included_from );
		$this->assertFalse( isset( $merged->items[0]->included_from ) );
		$this->assertFalse( isset( $merged->items[3]->included_from ) );
		$this->assertSame( [ 'general-merits' ], $merged->includes );
	}

	public function test_an_own_entry_wins_by_name_whatever_its_case_or_spacing(): void {
		$own     = self::definition( [ [ 'name' => '  iron will ', 'cost' => '2' ] ] );
		$general = self::definition( [ [ 'name' => 'Iron Will', 'cost' => '3-5' ], [ 'name' => 'Lucky', 'cost' => '4' ] ] );

		$merged = Block_Includes::merge( $own, [ 'general-merits' => $general ] );

		$this->assertCount( 2, $merged->items );
		$this->assertSame( '2', $merged->items[0]->cost );
		$this->assertFalse( isset( $merged->items[0]->included_from ) );
	}

	public function test_a_name_left_out_is_never_taken_from_an_included_block(): void {
		$own     = self::definition( [ [ 'name' => 'Allies', 'cost' => '2' ] ] );
		$general = self::definition( [ [ 'name' => 'Allies', 'cost' => '1' ], [ 'name' => 'Bureaucracy', 'cost' => '1' ], [ 'name' => 'Church', 'cost' => '1' ] ] );

		$merged = Block_Includes::merge( $own, [ 'general-backgrounds' => $general ], [ 'BUREAUCRACY' ] );

		$this->assertSame( [ 'Allies', 'Church' ], self::names( $merged ) );
		$this->assertSame( '2', $merged->items[0]->cost );
	}

	public function test_the_first_included_block_wins_a_name_two_of_them_hold(): void {
		$own   = self::definition( [] );
		$one   = self::definition( [ [ 'name' => 'Lucky', 'cost' => '4' ] ] );
		$other = self::definition( [ [ 'name' => 'Lucky', 'cost' => '1' ] ] );

		$merged = Block_Includes::merge( $own, [ 'one' => $one, 'other' => $other ] );

		$this->assertCount( 1, $merged->items );
		$this->assertSame( 'one', $merged->items[0]->included_from );
		$this->assertSame( '4', $merged->items[0]->cost );
	}

	public function test_merging_leaves_both_definitions_as_they_were(): void {
		$own     = self::definition( [ [ 'name' => 'Zealot' ] ] );
		$general = self::definition( [ [ 'name' => 'Lucky' ] ] );

		Block_Includes::merge( $own, [ 'general-merits' => $general ] );

		$this->assertSame( [ 'Zealot' ], self::names( $own ) );
		$this->assertFalse( isset( $general->items[0]->included_from ) );
	}

	public function test_strip_takes_out_what_a_merge_added_in_either_shape(): void {
		$merged = Block_Includes::merge( self::definition( [ [ 'name' => 'Zealot' ] ] ), [ 'g' => self::definition( [ [ 'name' => 'Lucky' ] ] ) ] );

		$this->assertSame( [ 'Zealot' ], self::names( Block_Includes::strip( $merged ) ) );
		$this->assertCount( 2, $merged->items, 'strip works on a copy' );

		$array = json_decode( (string) json_encode( $merged ), true );
		$this->assertSame( [ [ 'name' => 'Zealot' ] ], Block_Includes::strip( $array )['items'] );
		$this->assertSame( 'text', Block_Includes::strip( 'text' ) );
	}

	public function test_strip_marks_keeps_every_entry_and_takes_the_mark_off(): void {
		$merged = Block_Includes::merge( self::definition( [ [ 'name' => 'Zealot' ] ] ), [ 'g' => self::definition( [ [ 'name' => 'Lucky' ] ] ) ] );

		$plain = Block_Includes::strip_marks( $merged );

		$this->assertSame( [ 'Lucky', 'Zealot' ], self::names( $plain ) );
		$this->assertFalse( Block_Includes::is_merged( $plain->items[0] ) );
		$this->assertTrue( Block_Includes::is_merged( $merged->items[0] ), 'strip_marks works on a copy' );
	}

	public function test_is_merged_reads_an_object_or_an_array_entry(): void {
		$this->assertTrue( Block_Includes::is_merged( (object) [ 'name' => 'Lucky', 'included_from' => 'g' ] ) );
		$this->assertTrue( Block_Includes::is_merged( [ 'name' => 'Lucky', 'included_from' => 'g' ] ) );
		$this->assertFalse( Block_Includes::is_merged( [ 'name' => 'Lucky' ] ) );
		$this->assertFalse( Block_Includes::is_merged( 'Lucky' ) );
	}

	public function test_a_catalog_file_block_reads_its_own_entries_with_the_included_ones_unmarked(): void {
		$blocks = [
			'vampire-merits' => [ 'definition' => [ 'includes' => [ 'general-merits' ], 'items' => [ [ 'name' => 'Iron Will', 'cost' => '5' ], [ 'name' => 'Zealot', 'cost' => '2' ] ] ] ],
			'general-merits' => [ 'definition' => [ 'items' => [ [ 'name' => 'iron will', 'cost' => '3-5' ], [ 'name' => 'Lucky', 'cost' => '4' ] ] ] ],
			'mage-merits'    => [ 'definition' => [ 'items' => [ [ 'name' => 'Avatar', 'cost' => '1' ] ] ] ],
		];

		$this->assertSame(
			[ [ 'name' => 'Iron Will', 'cost' => '5' ], [ 'name' => 'Lucky', 'cost' => '4' ], [ 'name' => 'Zealot', 'cost' => '2' ] ],
			Block_Includes::entries_of( $blocks, 'vampire-merits' )
		);
		$this->assertSame( [ [ 'name' => 'Avatar', 'cost' => '1' ] ], Block_Includes::entries_of( $blocks, 'mage-merits' ) );
		$this->assertSame( [], Block_Includes::entries_of( $blocks, 'not-a-block' ) );
		$this->assertSame( [ 'general-merits' ], Block_Includes::included_slugs( $blocks ) );
	}
}
