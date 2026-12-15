<?php

namespace BeyondElysium\Services;

defined( 'ABSPATH' ) || exit;

/**
 * Reads a `tiered_power` family's levels out of its three containers: `levels` (the declared ladder), `elder` (picks,
 * keyed by rank) and `overflow` (ladder-rank levels beyond the ladder). A ladder rung may carry `alternates`: other
 * powers at its level, read apart from the levels so a level is never counted twice.
 */
class Power_Levels {

	/**
	 * Every level in a family, ladder then picks then overflow.
	 *
	 * @param object|array<string,mixed> $power
	 * @return array<int,object>
	 */
	public static function all( $power ): array {
		$levels = self::ladder( $power );

		foreach ( self::container( $power, 'elder' ) as $picks ) {
			foreach ( (array) $picks as $pick ) {
				$levels[] = (object) $pick;
			}
		}
		foreach ( self::container( $power, 'overflow' ) as $level ) {
			$levels[] = (object) $level;
		}

		return $levels;
	}

	/**
	 * Every named entry in a family: each level, pick and overflow level, then each rung's alternates. Anything that
	 * translates or looks up a power by its name reads this; anything that counts levels reads `all()`.
	 *
	 * @param object|array<string,mixed> $power
	 * @return array<int,object>
	 */
	public static function named( $power ): array {
		$entries = self::all( $power );
		foreach ( self::ladder( $power ) as $rung ) {
			foreach ( self::alternates( $rung ) as $alternate ) {
				$entries[] = $alternate;
			}
		}
		return $entries;
	}

	/**
	 * The declared ladder alone.
	 *
	 * @param object|array<string,mixed> $power
	 * @return array<int,object>
	 */
	public static function ladder( $power ): array {
		return array_map(
			static fn( $level ): object => (object) $level,
			array_values( self::container( $power, 'levels' ) )
		);
	}

	/**
	 * The alternates a ladder rung carries: other powers a character may hold at the rung's own level, tier and price.
	 *
	 * @param object|array<string,mixed> $rung
	 * @return array<int,object>
	 */
	public static function alternates( $rung ): array {
		$list = is_object( $rung ) ? ( $rung->alternates ?? [] ) : ( $rung['alternates'] ?? [] );
		return is_array( $list ) ? array_map( static fn( $alternate ): object => (object) $alternate, array_values( $list ) ) : [];
	}

	/**
	 * The names a character may hold at one ladder level: the rung's own power, then each alternate.
	 *
	 * @param object|array<string,mixed> $power
	 * @return string[]
	 */
	public static function choices_at( $power, int $level ): array {
		foreach ( self::ladder( $power ) as $rung ) {
			if ( (int) ( $rung->level ?? 0 ) !== $level ) {
				continue;
			}
			$names = [ (string) ( $rung->power_name ?? '' ) ];
			foreach ( self::alternates( $rung ) as $alternate ) {
				$names[] = (string) ( $alternate->power_name ?? '' );
			}
			return array_values( array_filter( $names, static fn( string $name ): bool => $name !== '' ) );
		}
		return [];
	}

	/**
	 * The power a character holds at a level: the choice recorded for it when the catalog still names one there, the
	 * rung's own power otherwise.
	 *
	 * @param object|array<string,mixed> $power
	 * @param array<int|string,mixed>    $chosen A held row's `alternates`: level => power name.
	 */
	public static function held_power_at( $power, int $level, array $chosen ): string {
		$choices = self::choices_at( $power, $level );
		$named   = $chosen[ (string) $level ] ?? $chosen[ $level ] ?? null;
		if ( is_string( $named ) && in_array( $named, $choices, true ) ) {
			return $named;
		}
		return $choices[0] ?? '';
	}

	/**
	 * The power at a level that a typed name or alias stands for, in the catalog's own spelling, or null when the level
	 * has no such power.
	 *
	 * @param object|array<string,mixed> $power
	 */
	public static function resolve_choice( $power, int $level, string $typed ): ?string {
		$typed = strtolower( trim( $typed ) );
		if ( $typed === '' ) {
			return null;
		}
		foreach ( self::ladder( $power ) as $rung ) {
			if ( (int) ( $rung->level ?? 0 ) !== $level ) {
				continue;
			}
			foreach ( array_merge( [ $rung ], self::alternates( $rung ) ) as $entry ) {
				$names = array_merge( [ (string) ( $entry->power_name ?? '' ) ], array_map( 'strval', (array) ( $entry->aliases ?? [] ) ) );
				foreach ( $names as $name ) {
					if ( $name !== '' && strtolower( trim( $name ) ) === $typed ) {
						return (string) ( $entry->power_name ?? '' );
					}
				}
			}
		}
		return null;
	}

	/**
	 * A held row's choices without any made above the level it holds.
	 *
	 * @param array<int|string,mixed> $chosen
	 * @return array<string,string>
	 */
	public static function prune_choices( array $chosen, int $level ): array {
		$kept = [];
		foreach ( $chosen as $at => $name ) {
			if ( is_numeric( $at ) && (int) $at >= 1 && (int) $at <= $level && is_string( $name ) ) {
				$kept[ (string) (int) $at ] = $name;
			}
		}
		return $kept;
	}

	/**
	 * The level or pick a name or alias belongs to; for an alternate's name, the rung it sits at. Null when the family
	 * has neither.
	 *
	 * @param object|array<string,mixed> $power
	 */
	public static function find_named( $power, string $power_name ): ?object {
		$level = Trait_Alias_Resolver::find_level_by_name( self::all( $power ), $power_name );
		if ( $level !== null ) {
			return $level;
		}
		$alternate = self::find_alternate( $power, $power_name );
		return $alternate === null ? null : $alternate['rung'];
	}

	/**
	 * The rung level and tier a named alternate sits at, or null when no rung carries it.
	 *
	 * @param object|array<string,mixed> $power
	 * @return array{level:int,tier:string,rung:object,alternate:object}|null
	 */
	public static function find_alternate( $power, string $power_name ): ?array {
		foreach ( self::ladder( $power ) as $rung ) {
			foreach ( self::alternates( $rung ) as $alternate ) {
				$names = array_merge( [ (string) ( $alternate->power_name ?? '' ) ], array_map( 'strval', (array) ( $alternate->aliases ?? [] ) ) );
				if ( in_array( $power_name, $names, true ) ) {
					return [ 'level' => (int) ( $rung->level ?? 0 ), 'tier' => (string) ( $rung->tier ?? '' ), 'rung' => $rung, 'alternate' => $alternate ];
				}
			}
		}
		return null;
	}

	/**
	 * One container off a family, accepting either the object shape a decoded definition carries or the array shape the
	 * seeder builds.
	 *
	 * @param object|array<string,mixed> $power
	 * @param string                     $key
	 * @return array<int|string,mixed>
	 */
	private static function container( $power, string $key ): array {
		if ( is_object( $power ) ) {
			return (array) ( $power->{$key} ?? [] );
		}
		return (array) ( $power[ $key ] ?? [] );
	}
}
