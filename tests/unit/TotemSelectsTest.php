<?php

namespace BeyondElysium\Tests\Unit;

use BeyondElysium\Database\Seeder;
use PHPUnit\Framework\TestCase;

/**
 * The Totems the MET-Mechanics sheet adds to the Totem select of the Garou and Fera identity blocks: both blocks hold one identical,
 * alphabetical list of names, a sheet spelling of a held spirit (Mama Rat, Whippoorwil) is not listed beside the held name, and the
 * sheet's Cost and Group are not part of the field.
 */
class TotemSelectsTest extends TestCase {

	private const BLOCKS = [ 'werewolf-identity', 'fera-identity' ];

	/** @return array<string,mixed> */
	private function totem( string $slug ): array {
		foreach ( Seeder::get_blocks_to_seed() as $block ) {
			if ( $block['slug'] !== $slug ) {
				continue;
			}
			foreach ( $block['definition']['fields'] as $field ) {
				if ( 'Totem' === $field['name'] ) {
					return $field;
				}
			}
		}
		$this->fail( "No Totem field on {$slug}." );
	}

	/** @return array<string,array{0:string}> */
	public static function blocks(): array {
		return [
			'Garou' => [ 'werewolf-identity' ],
			'Fera'  => [ 'fera-identity' ],
		];
	}

	/** @dataProvider blocks */
	public function test_the_totem_select_lists_the_sheets_totems_alphabetically( string $slug ): void {
		$field = $this->totem( $slug );

		$this->assertSame( 'select', $field['field_type'] );
		$this->assertTrue( $field['allow_custom'], 'a Totem can still be typed in' );
		$this->assertFalse( $field['required'] );
		$this->assertCount( 270, $field['options'] );

		$sorted = $field['options'];
		usort( $sorted, static fn( string $a, string $b ): int => strcasecmp( $a, $b ) );
		$this->assertSame( $sorted, $field['options'], 'the options are alphabetical' );
		$this->assertSame( array_values( array_unique( $field['options'] ) ), $field['options'], 'an option is listed twice' );
	}

	public function test_both_blocks_hold_the_same_list(): void {
		$this->assertSame( $this->totem( 'werewolf-identity' )['options'], $this->totem( 'fera-identity' )['options'] );
	}

	/** @return array<string,array{0:string}> */
	public static function new_totems(): array {
		return [
			'pack totem'        => [ 'Adder' ],
			'a book totem'      => [ 'Wakinyan Tanka, Thunderbird' ],
			'Ananasi'           => [ 'Queen Ananasa' ],
			'Bastet'            => [ 'Citlacoatl, the Feathered Serpent King' ],
			'Kitsune'           => [ 'Kuzunoha' ],
			'Nezumi'            => [ 'Tesso, The Iron Rat' ],
			'Ratkin'            => [ 'Momma Rat' ],
			'Sentai'            => [ 'Seiryuu, the Azure Dragon' ],
			'Slew'              => [ 'Qyrl' ],
			'Nunnehi'           => [ 'Corn' ],
			'a sheet spelling'  => [ 'The Spirt Without a Name' ],
		];
	}

	/** @dataProvider new_totems */
	public function test_a_totem_the_sheet_adds_is_in_both_lists( string $name ): void {
		foreach ( self::BLOCKS as $slug ) {
			$this->assertContains( $name, $this->totem( $slug )['options'], "{$name} in {$slug}" );
		}
	}

	public function test_the_totems_already_held_stay(): void {
		foreach ( self::BLOCKS as $slug ) {
			foreach ( [ 'Bonyscrap', 'Rat', 'Ratatosk', 'Unicorn', 'Whippoorwill' ] as $name ) {
				$this->assertContains( $name, $this->totem( $slug )['options'], "{$name} in {$slug}" );
			}
		}
	}

	/** @return array<string,array{0:string,1:string}> */
	public static function same_spirits(): array {
		return [
			'Mama Rat'            => [ 'Mama Rat', 'Momma Rat' ],
			'O\'Mighty Dollar'    => [ 'O\'Mighty Dollar', 'O\' Mighty Dolla\'' ],
			'Stoutbridge Lion'    => [ 'Stoutbridge Lion', 'Stourbridge Lion' ],
			'The Great Trash Heap' => [ 'The Great Trash Heap', 'Great Trash Heap' ],
			'The Monkey King'     => [ 'The Monkey King', 'Monkey King' ],
			'Whippoorwil'         => [ 'Whippoorwil', 'Whippoorwill' ],
		];
	}

	/** @dataProvider same_spirits */
	public function test_another_spelling_of_a_held_spirit_is_not_listed( string $sheet, string $stands ): void {
		foreach ( self::BLOCKS as $slug ) {
			$options = $this->totem( $slug )['options'];
			$this->assertNotContains( $sheet, $options, "{$sheet} in {$slug}" );
			$this->assertContains( $stands, $options, "{$stands} in {$slug}" );
		}
	}

	public function test_the_field_carries_no_cost_or_group(): void {
		foreach ( self::BLOCKS as $slug ) {
			$keys = array_keys( $this->totem( $slug ) );
			sort( $keys );
			$this->assertSame( [ 'allow_custom', 'field_type', 'name', 'options', 'required' ], $keys, $slug );
		}
	}
}
