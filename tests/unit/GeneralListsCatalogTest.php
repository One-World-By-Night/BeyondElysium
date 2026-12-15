<?php

namespace BeyondElysium\Tests\Unit;

use BeyondElysium\Services\Block_Includes;
use PHPUnit\Framework\TestCase;

/**
 * Every creature block that includes a General block reads back every entry it held before it did, unchanged but
 * for its `source` and `note`. `tests/fixtures/general-lists-before.json` holds those entries: for each block, each
 * name as it is matched and a hash of everything else about the entry.
 */
class GeneralListsCatalogTest extends TestCase {

	private const CATALOG = BE_PLUGIN_PATH . '/data/catalog/blocks/';

	private const FIXTURE = BE_PLUGIN_ROOT . '/tests/fixtures/general-lists-before.json';

	private const FAMILIES = [ 'abilities', 'backgrounds', 'merits', 'flaws' ];

	/**
	 * Aliases the sheet's other names put on entries the blocks already held.
	 */
	private const ADDED_ALIASES = [
		'Acute Senses',
		'Self Confident',
		'Specialist Drivers License',
		'License To . . .',
		'Mana Pool',
		'Light Sensitive',
		'Brain Washed',
		'Thin Blooded Regnant',
		'Expression: Kipu',
		'Soul-Forging',
	];

	/**
	 * The values an entry carries that say nothing, as though it left the key out.
	 */
	private const DEFAULTS = [
		'cost'              => null,
		'tier'              => null,
		'group'             => null,
		'subgroup'          => null,
		'description'       => null,
		'approval'          => null,
		'reason'            => null,
		'approval_by_value' => [],
		'prerequisites'     => [],
		'allow_multiples'   => false,
	];

	/**
	 * @return array<string,mixed>
	 */
	private static function block( string $slug ): array {
		$decoded = json_decode( (string) file_get_contents( self::CATALOG . $slug . '.json' ), true );
		self::assertIsArray( $decoded, $slug );
		return $decoded;
	}

	/**
	 * @return array<string,array<string,string>>
	 */
	private static function before(): array {
		$decoded = json_decode( (string) file_get_contents( self::FIXTURE ), true );
		self::assertIsArray( $decoded );
		return $decoded;
	}

	/**
	 * @param mixed $value
	 */
	private static function sorted( &$value ): void {
		if ( ! is_array( $value ) ) {
			return;
		}
		if ( ! array_is_list( $value ) ) {
			ksort( $value );
		}
		foreach ( $value as &$inner ) {
			self::sorted( $inner );
		}
	}

	/**
	 * Everything about an entry but its name, `source` and `note`, and the aliases the sheet's other names add, with
	 * values that say nothing left out, hashed.
	 *
	 * @param array<string,mixed> $item
	 */
	private static function mechanics( array $item ): string {
		$kept = [];
		foreach ( $item as $key => $value ) {
			if ( in_array( $key, [ 'name', 'source', 'note', Block_Includes::MARK ], true ) ) {
				continue;
			}
			if ( 'aliases' === $key && is_array( $value ) ) {
				$value = array_values( array_diff( $value, self::ADDED_ALIASES ) );
				if ( [] === $value ) {
					continue;
				}
			}
			if ( array_key_exists( $key, self::DEFAULTS ) && $value === self::DEFAULTS[ $key ] ) {
				continue;
			}
			$kept[ $key ] = $value;
		}
		self::sorted( $kept );
		return substr( md5( (string) json_encode( $kept, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ), 0, 12 );
	}

	/**
	 * A block's entries as a read gives them, by name as it is matched.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	private static function read( string $slug ): array {
		$own      = json_decode( (string) json_encode( self::block( $slug )['definition'] ) );
		$included = [];
		foreach ( Block_Includes::slugs( $own ) as $other ) {
			$included[ $other ] = json_decode( (string) json_encode( self::block( $other )['definition'] ) );
		}
		$merged = json_decode( (string) json_encode( Block_Includes::merge( $own, $included ) ), true );

		$entries = [];
		foreach ( $merged['items'] as $item ) {
			$entries[ Block_Includes::key( (string) $item['name'] ) ] = $item;
		}
		return $entries;
	}

	public function test_every_block_reads_back_every_entry_it_held_unchanged(): void {
		$lost    = [];
		$changed = [];
		foreach ( self::before() as $slug => $held ) {
			$now = self::read( $slug );
			foreach ( $held as $name => $hash ) {
				if ( ! isset( $now[ $name ] ) ) {
					$lost[] = "{$slug}: {$name}";
				} elseif ( self::mechanics( $now[ $name ] ) !== $hash ) {
					$changed[] = "{$slug}: {$name}";
				}
			}
		}
		$this->assertSame( [], $lost, 'A block no longer offers an entry it held' );
		$this->assertSame( [], $changed, 'A block offers an entry it held with other mechanics' );
	}

	public function test_every_creature_block_of_a_family_includes_that_family_s_general_block_alone(): void {
		$families = [];
		foreach ( array_keys( self::before() ) as $slug ) {
			$family = substr( (string) strrchr( $slug, '-' ), 1 );
			$this->assertContains( $family, self::FAMILIES, $slug );
			$this->assertSame( [ "general-{$family}" ], Block_Includes::slugs( self::block( $slug )['definition'] ), $slug );
			$families[ $family ] = ( $families[ $family ] ?? 0 ) + 1;
		}
		foreach ( self::FAMILIES as $family ) {
			$this->assertSame( 12, $families[ $family ] ?? 0, "{$family}: every creature type and Various" );
		}
	}

	public function test_no_general_block_includes_another_or_carries_a_merge_mark(): void {
		foreach ( self::FAMILIES as $family ) {
			$general = self::block( "general-{$family}" );
			$this->assertSame( 'trait_list', $general['section_type'] );
			$this->assertSame( [], Block_Includes::slugs( $general['definition'] ), $family );
			foreach ( $general['definition']['items'] as $item ) {
				$this->assertArrayNotHasKey( Block_Includes::MARK, $item, "{$family}: {$item['name']}" );
			}
		}
	}

	public function test_every_creature_block_offers_every_general_entry(): void {
		foreach ( array_keys( self::before() ) as $slug ) {
			$family = substr( (string) strrchr( $slug, '-' ), 1 );
			$now    = self::read( $slug );
			foreach ( self::block( "general-{$family}" )['definition']['items'] as $item ) {
				$this->assertArrayHasKey( Block_Includes::key( (string) $item['name'] ), $now, "{$slug}: {$item['name']}" );
			}
		}
	}
}
