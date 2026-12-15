<?php

namespace BeyondElysium\Services;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the declared item catalog at `data/catalog/items/**` - one file per book, each a flat list of items read
 * straight from that book, never written to a table.
 */
class Item_Catalog {

	/**
	 * The kinds an item is filed under, in the order a list shows them.
	 */
	const KINDS = [ 'Weapon', 'Armor', 'Equipment', 'Wonder', 'Relic', 'Talen', 'Treasure', 'Fetish', 'Spirit Charm' ];

	/**
	 * The creature types an item can need.
	 */
	const CREATURE_TYPES = [ 'Vampire', 'Fera', 'Mage', 'Changeling', 'Wraith', 'Hunter', 'Mortal', 'Mummy', 'Demon', 'Kuei-jin' ];

	/**
	 * `creature_type` filter value for an item that needs no creature type.
	 */
	const NO_CREATURE_TYPE = 'none';

	/**
	 * Default catalog root, relative to this file.
	 */
	const DEFAULT_ROOT = __DIR__ . '/../../data/catalog/items';

	/**
	 * Per-request cache, keyed by root path.
	 *
	 * @var array<string,array{items:array<int,array<string,mixed>>,books:array<int,array{slug:string,name:string}>,errors:array<int,string>}>
	 */
	private static array $cache = [];

	/**
	 * Every `.json` file directly under $root, sorted for deterministic order.
	 *
	 * @return string[]
	 */
	private static function scan_files( string $root ): array {
		if ( ! is_dir( $root ) ) {
			return [];
		}
		$files = [];
		foreach ( glob( $root . '/*.json' ) ?: [] as $path ) {
			$files[] = $path;
		}
		sort( $files );
		return $files;
	}

	/**
	 * Every valid book file's items, flattened into one list with `book`/`book_slug` carried onto each entry, plus
	 * a `book_ref` of `{book_slug}:{key}` for the create form's `duplicateFrom` to resolve back to.
	 *
	 * @return array{items:array<int,array<string,mixed>>,books:array<int,array{slug:string,name:string}>,errors:array<int,string>}
	 */
	public static function load( string $root = self::DEFAULT_ROOT ): array {
		if ( isset( self::$cache[ $root ] ) ) {
			return self::$cache[ $root ];
		}

		$result = [ 'items' => [], 'books' => [], 'errors' => [] ];

		foreach ( self::scan_files( $root ) as $path ) {
			$raw  = (string) file_get_contents( $path );
			$data = json_decode( $raw, true );
			$stem = pathinfo( $path, PATHINFO_FILENAME );

			if ( json_last_error() !== JSON_ERROR_NONE || ! is_array( $data ) ) {
				$result['errors'][] = sprintf( '%s: not valid JSON', $path );
				continue;
			}

			$errors = Catalog_Validator::validate_file( $data, $stem );
			if ( $errors !== [] ) {
				$result['errors'][] = sprintf( '%s: %s', $path, implode( '; ', $errors ) );
				continue;
			}

			$book_slug          = (string) ( $data['slug'] ?? $stem );
			$book_name          = (string) ( $data['name'] ?? $book_slug );
			$result['books'][] = [ 'slug' => $book_slug, 'name' => $book_name ];

			foreach ( (array) $data['items'] as $item ) {
				if ( ! is_array( $item ) ) {
					continue;
				}
				$item['book']      = $book_name;
				$item['book_slug'] = $book_slug;
				$item['book_ref']  = $book_slug . ':' . (string) ( $item['key'] ?? '' );
				$result['items'][] = $item;
			}
		}

		if ( $result['errors'] !== [] ) {
			foreach ( $result['errors'] as $error ) {
				error_log( 'Beyond Elysium: declared item catalog file skipped - ' . $error );
			}
		}

		self::$cache[ $root ] = $result;
		return $result;
	}

	/**
	 * Clears the per-root cache.
	 */
	public static function reset_cache(): void {
		self::$cache = [];
	}

	/**
	 * Searches the loaded catalog by name (substring, case-insensitive), book slug, `properties.item_type`,
	 * `properties.item_kind` and `properties.creature_type`. A `$creature` of `none` keeps the items that need no
	 * creature type.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function search( string $query = '', string $book = '', string $item_type = '', string $root = self::DEFAULT_ROOT, string $kind = '', string $creature = '' ): array {
		$items = self::load( $root )['items'];

		if ( $query !== '' ) {
			$items = array_values( array_filter( $items, static function ( array $item ) use ( $query ): bool {
				return stripos( (string) ( $item['name'] ?? '' ), $query ) !== false
					|| stripos( (string) ( $item['name_pt'] ?? '' ), $query ) !== false;
			} ) );
		}
		if ( $book !== '' ) {
			$items = array_values( array_filter( $items, static function ( array $item ) use ( $book ): bool {
				return ( $item['book_slug'] ?? '' ) === $book;
			} ) );
		}
		if ( $item_type !== '' ) {
			$items = array_values( array_filter( $items, static function ( array $item ) use ( $item_type ): bool {
				return strcasecmp( (string) ( $item['properties']['item_type'] ?? '' ), $item_type ) === 0;
			} ) );
		}
		if ( $kind !== '' ) {
			$items = array_values( array_filter( $items, static function ( array $item ) use ( $kind ): bool {
				return strcasecmp( (string) ( $item['properties']['item_kind'] ?? '' ), $kind ) === 0;
			} ) );
		}
		if ( $creature !== '' ) {
			$items = array_values( array_filter( $items, static function ( array $item ) use ( $creature ): bool {
				$needs = (string) ( $item['properties']['creature_type'] ?? '' );
				return strcasecmp( $creature, self::NO_CREATURE_TYPE ) === 0 ? $needs === '' : strcasecmp( $needs, $creature ) === 0;
			} ) );
		}

		return $items;
	}

	/**
	 * The items in the order a list shows them: by kind, items for every creature type before those that need one,
	 * then by name.
	 *
	 * @param array<int,array<string,mixed>> $items
	 * @return array<int,array<string,mixed>>
	 */
	public static function in_list_order( array $items ): array {
		$kind_rank = array_flip( self::KINDS );
		usort( $items, static function ( array $a, array $b ) use ( $kind_rank ): int {
			$ra = $kind_rank[ (string) ( $a['properties']['item_kind'] ?? '' ) ] ?? count( $kind_rank );
			$rb = $kind_rank[ (string) ( $b['properties']['item_kind'] ?? '' ) ] ?? count( $kind_rank );
			if ( $ra !== $rb ) {
				return $ra <=> $rb;
			}
			$na = (string) ( $a['properties']['creature_type'] ?? '' ) !== '' ? 1 : 0;
			$nb = (string) ( $b['properties']['creature_type'] ?? '' ) !== '' ? 1 : 0;
			if ( $na !== $nb ) {
				return $na <=> $nb;
			}
			return strcasecmp( (string) ( $a['name'] ?? '' ), (string) ( $b['name'] ?? '' ) );
		} );
		return $items;
	}

	/**
	 * One entry by its `book_ref` (`{book_slug}:{key}`), or null if no book or no matching key exists.
	 *
	 * @return array<string,mixed>|null
	 */
	public static function find( string $book_ref, string $root = self::DEFAULT_ROOT ): ?array {
		foreach ( self::load( $root )['items'] as $item ) {
			if ( ( $item['book_ref'] ?? '' ) === $book_ref ) {
				return $item;
			}
		}
		return null;
	}
}
