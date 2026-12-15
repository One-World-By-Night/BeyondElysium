<?php
/**
 * A trait list's own entries with the entries of the lists it includes beneath them.
 *
 * @package BeyondElysium
 */

namespace BeyondElysium\Services;

defined( 'ABSPATH' ) || exit;

/**
 * A block's definition names other blocks under `includes`. Read, it offers its own entries and, beneath them, every
 * entry of each included block it does not hold by name (trimmed, in any case), each marked with the included block's
 * slug under `included_from`, the whole list in name order. Entries the reader leaves out by name stay out.
 */
class Block_Includes {

	/**
	 * The key a merged entry carries: the slug of the block it comes from.
	 */
	const MARK = 'included_from';

	/**
	 * The list a definition's entries sit in.
	 */
	const LIST = 'items';

	/**
	 * The block slugs a definition includes, in its order, each once.
	 *
	 * @param mixed $definition An object or array definition.
	 * @return string[]
	 */
	public static function slugs( $definition ): array {
		$named = is_object( $definition ) ? ( $definition->includes ?? null ) : ( is_array( $definition ) ? ( $definition['includes'] ?? null ) : null );
		$slugs = [];
		foreach ( is_array( $named ) ? $named : [] as $slug ) {
			if ( is_string( $slug ) && $slug !== '' && ! in_array( $slug, $slugs, true ) ) {
				$slugs[] = $slug;
			}
		}
		return $slugs;
	}

	/**
	 * The name an entry is matched by.
	 */
	public static function key( string $name ): string {
		return mb_strtolower( trim( $name ) );
	}

	/**
	 * A copy of the definition with each included definition's entries beneath its own.
	 *
	 * @param object               $definition The block's own definition.
	 * @param array<string,object> $included   Each included block's own definition, by slug, in the order to merge.
	 * @param string[]             $left_out   Names never taken from an included block.
	 * @return object
	 */
	public static function merge( object $definition, array $included, array $left_out = [] ): object {
		$merged = clone $definition;
		$list   = self::LIST;
		$own    = is_array( $definition->$list ?? null ) ? $definition->$list : [];
		$held   = [];
		foreach ( $own as $entry ) {
			$held[ self::key( self::name_of( $entry ) ) ] = true;
		}
		foreach ( $left_out as $name ) {
			$held[ self::key( (string) $name ) ] = true;
		}

		$entries = $own;
		foreach ( $included as $slug => $other ) {
			foreach ( is_array( $other->$list ?? null ) ? $other->$list : [] as $entry ) {
				$key = self::key( self::name_of( $entry ) );
				if ( ! is_object( $entry ) || $key === '' || isset( $held[ $key ] ) ) {
					continue;
				}
				$held[ $key ] = true;
				$copy         = clone $entry;
				$copy->{self::MARK} = (string) $slug;
				$entries[]    = $copy;
			}
		}

		usort(
			$entries,
			static fn( $a, $b ): int => strcmp( self::key( self::name_of( $a ) ), self::key( self::name_of( $b ) ) )
		);
		$merged->$list = $entries;
		return $merged;
	}

	/**
	 * The definition without the entries a merge added.
	 *
	 * @param mixed $definition An object or array definition.
	 * @return mixed The same shape it came in.
	 */
	public static function strip( $definition ) {
		$list = self::LIST;
		if ( is_object( $definition ) && is_array( $definition->$list ?? null ) ) {
			$definition        = clone $definition;
			$definition->$list = array_values( array_filter( $definition->$list, static fn( $entry ): bool => ! self::is_merged( $entry ) ) );
		} elseif ( is_array( $definition ) && is_array( $definition[ $list ] ?? null ) ) {
			$definition[ $list ] = array_values( array_filter( $definition[ $list ], static fn( $entry ): bool => ! self::is_merged( $entry ) ) );
		}
		return $definition;
	}

	/**
	 * The definition with every entry kept and the mark taken off the entries a merge added.
	 *
	 * @param object $definition
	 * @return object
	 */
	public static function strip_marks( object $definition ): object {
		$list       = self::LIST;
		$definition = clone $definition;
		if ( is_array( $definition->$list ?? null ) ) {
			$entries = [];
			foreach ( $definition->$list as $entry ) {
				if ( is_object( $entry ) && isset( $entry->{self::MARK} ) ) {
					$entry = clone $entry;
					unset( $entry->{self::MARK} );
				}
				$entries[] = $entry;
			}
			$definition->$list = $entries;
		}
		return $definition;
	}

	/**
	 * Whether an entry was added by a merge.
	 *
	 * @param mixed $entry
	 */
	public static function is_merged( $entry ): bool {
		if ( is_object( $entry ) ) {
			return isset( $entry->{self::MARK} );
		}
		return is_array( $entry ) && isset( $entry[ self::MARK ] );
	}

	/**
	 * A catalog file block's entries with the entries of each block it includes beneath them, unmarked, as arrays.
	 *
	 * @param array<string,array<string,mixed>> $blocks Catalog blocks by slug, each holding its `definition`.
	 * @return array<int,array<string,mixed>>
	 */
	public static function entries_of( array $blocks, string $slug ): array {
		$definition = $blocks[ $slug ]['definition'] ?? [];
		$own        = json_decode( (string) json_encode( $definition ) );
		if ( ! is_object( $own ) ) {
			return [];
		}
		$included = [];
		foreach ( self::slugs( $definition ) as $other ) {
			$read = json_decode( (string) json_encode( $blocks[ $other ]['definition'] ?? [] ) );
			if ( is_object( $read ) ) {
				$included[ $other ] = $read;
			}
		}
		$read = json_decode( (string) json_encode( self::strip_marks( self::merge( $own, $included ) ) ), true );
		return is_array( $read ) && is_array( $read[ self::LIST ] ?? null ) ? array_values( $read[ self::LIST ] ) : [];
	}

	/**
	 * Every slug a catalog file block includes, each once.
	 *
	 * @param array<string,array<string,mixed>> $blocks Catalog blocks by slug, each holding its `definition`.
	 * @return string[]
	 */
	public static function included_slugs( array $blocks ): array {
		$included = [];
		foreach ( $blocks as $block ) {
			foreach ( self::slugs( $block['definition'] ?? [] ) as $slug ) {
				$included[ $slug ] = true;
			}
		}
		return array_keys( $included );
	}

	/**
	 * @param mixed $entry
	 */
	private static function name_of( $entry ): string {
		if ( is_object( $entry ) ) {
			return is_scalar( $entry->name ?? null ) ? (string) $entry->name : '';
		}
		return is_array( $entry ) && is_scalar( $entry['name'] ?? null ) ? (string) $entry['name'] : '';
	}
}
