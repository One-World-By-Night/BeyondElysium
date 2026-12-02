<?php

namespace BeyondElysium\Services;

use BeyondElysium\Models\Change;
use BeyondElysium\Models\Character;
use BeyondElysium\Models\Creature_Stack;

defined( 'ABSPATH' ) || exit;

/**
 * What a character can do at the table: its pools and how each behaves, the Trait and Ability rows it can spend
 * tonight, its wounds, its losses, its XP and the changes waiting on a Storyteller. The Play page works this out in the
 * browser; the Discord bot reads it from here.
 */
class Play_State {

	/**
	 * The state of one character.
	 *
	 * @param object $character A character row.
	 * @return array{
	 *     character:array{id:int,name:string,is_npc:bool},
	 *     pools:array<int,array<string,mixed>>,
	 *     spend:array<int,array<string,mixed>>,
	 *     wounds:array{bashing:int,lethal:int,aggravated:int},
	 *     health_levels:int|null,
	 *     losses:array{lost_traits:array<int,mixed>,expended_abilities:array<int,mixed>},
	 *     xp:array{unspent:int,waiting:int}
	 * }
	 */
	public static function for_character( object $character ): array {
		$sheet    = is_array( $character->sheet_data ?? null ) ? $character->sheet_data : [];
		$resolved = Creature_Stack::resolve( (string) $character->stack_slug, (string) ( $character->owner_slug ?? '' ), array_map( 'strval', array_keys( $sheet ) ) );
		$blocks   = $resolved['blocks'] ?? [];
		$sections = self::sections( $resolved, $blocks, $sheet );
		$losses   = Character::night_losses( (int) $character->id ) ?? [ 'lost_traits' => [], 'expended_abilities' => [] ];

		return [
			'character'     => [
				'id'     => (int) $character->id,
				'name'   => (string) $character->name,
				'is_npc' => (bool) (int) ( $character->is_npc ?? 0 ),
			],
			'pools'         => self::pools( $sections, $blocks, $sheet ),
			'spend'         => self::spend( $sections, $blocks, $sheet, $losses ),
			'wounds'        => self::wounds( $sheet ),
			'health_levels' => self::health_levels( $resolved, $blocks, $sheet ),
			'losses'        => $losses,
			'xp'            => [
				'unspent' => (int) ( $character->xp_unspent ?? 0 ),
				'waiting' => Change::count_for_character( (int) $character->id, [ 'status' => 'pending' ] ),
			],
		];
	}

	/**
	 * The sections a character's creature type lists, in display order, then any other block the sheet holds: each
	 * block's slug with the title it goes by.
	 *
	 * @param array{stack:object,blocks:array<string,object>}|null $resolved
	 * @param array<string,object>                                 $blocks
	 * @param array<string,mixed>                                  $sheet
	 * @return array<string,string>
	 */
	private static function sections( ?array $resolved, array $blocks, array $sheet ): array {
		$listed = [];
		foreach ( (array) ( $resolved['stack']->stack_definition->sections ?? [] ) as $index => $section ) {
			$slug = (string) ( $section->block_slug ?? '' );
			if ( $slug === '' || ! isset( $blocks[ $slug ] ) ) {
				continue;
			}
			$label    = (string) ( $section->label ?? '' );
			$listed[] = [
				'slug'  => $slug,
				'title' => $label !== '' ? $label : (string) ( $blocks[ $slug ]->name ?? $slug ),
				'order' => is_numeric( $section->display_order ?? null ) ? (int) $section->display_order : 0,
				'index' => $index,
			];
		}
		usort( $listed, static fn( array $a, array $b ): int => [ $a['order'], $a['index'] ] <=> [ $b['order'], $b['index'] ] );

		$sections = [];
		foreach ( $listed as $section ) {
			$sections[ $section['slug'] ] = $section['title'];
		}
		foreach ( array_keys( $sheet ) as $slug ) {
			$slug = (string) $slug;
			if ( ! isset( $sections[ $slug ] ) && isset( $blocks[ $slug ] ) ) {
				$sections[ $slug ] = (string) ( $blocks[ $slug ]->name ?? $slug );
			}
		}
		return $sections;
	}

	/**
	 * Every pool the sheet stores a permanent and a temporary rating for.
	 *
	 * @param array<string,string> $sections
	 * @param array<string,object> $blocks
	 * @param array<string,mixed>  $sheet
	 * @return array<int,array<string,mixed>>
	 */
	private static function pools( array $sections, array $blocks, array $sheet ): array {
		$pools = [];
		foreach ( array_keys( $sections ) as $slug ) {
			$block = $blocks[ $slug ];
			if ( ( $block->section_type ?? '' ) !== 'resource_pool' || ! is_array( $sheet[ $slug ] ?? null ) ) {
				continue;
			}
			foreach ( (array) ( $block->definition->pools ?? [] ) as $pool ) {
				if ( ! is_object( $pool ) || ! isset( $pool->name ) ) {
					continue;
				}
				$value = $sheet[ $slug ][ $pool->name ] ?? null;
				if ( ! is_array( $value ) || ! is_numeric( $value['permanent'] ?? null ) || ! is_numeric( $value['temporary'] ?? null ) ) {
					continue;
				}
				$kind    = Pool_Markers::kind_of( $pool );
				$pools[] = [
					'block_slug'      => $slug,
					'name'            => (string) $pool->name,
					'label'           => self::use_portuguese() && ! empty( $pool->label_pt ) ? (string) $pool->label_pt : (string) $pool->name,
					'permanent'       => self::number( $value['permanent'] ),
					'temporary'       => self::number( $value['temporary'] ),
					'kind'            => $kind,
					'max'             => $kind === Pool_Markers::ACCUMULATES ? Pool_Markers::ceiling_of( $pool ) : null,
					'permanent_spend' => ! empty( $pool->permanent_spend ),
				];
			}
		}
		return $pools;
	}

	/**
	 * The Trait and Ability sections the catalog marks `play_spend`, each held entry once with its count, how many are
	 * spent tonight and how many are left.
	 *
	 * @param array<string,string>                                                             $sections
	 * @param array<string,object>                                                             $blocks
	 * @param array<string,mixed>                                                              $sheet
	 * @param array{lost_traits:array<int,mixed>,expended_abilities:array<int,mixed>}          $losses
	 * @return array<int,array<string,mixed>>
	 */
	private static function spend( array $sections, array $blocks, array $sheet, array $losses ): array {
		$groups = [];
		foreach ( $sections as $slug => $title ) {
			$block = $blocks[ $slug ];
			$kind  = $block->definition->play_spend ?? null;
			if ( ( $block->section_type ?? '' ) !== 'trait_list' || ! in_array( $kind, [ 'trait', 'ability' ], true ) || ! is_array( $sheet[ $slug ] ?? null ) ) {
				continue;
			}

			$held = [];
			foreach ( $sheet[ $slug ] as $row ) {
				if ( ! is_array( $row ) || ! is_string( $row['name'] ?? null ) || $row['name'] === '' ) {
					continue;
				}
				$key           = self::fold( $row['name'] );
				$held[ $key ]  = $held[ $key ] ?? [ 'name' => $row['name'], 'held' => 0 ];
				$count         = $row['count'] ?? null;
				$held[ $key ]['held'] += is_numeric( $count ) ? max( 0, (int) $count ) : 1;
			}

			$rows = [];
			foreach ( $held as $key => $entry ) {
				if ( $entry['held'] < 1 ) {
					continue;
				}
				$spent  = min( $entry['held'], self::spent( $kind, $slug, $key, $losses ) );
				$rows[] = [
					'name'  => $entry['name'],
					'label' => self::item_label( $block, $entry['name'] ),
					'held'  => $entry['held'],
					'spent' => $spent,
					'left'  => $entry['held'] - $spent,
				];
			}
			if ( $rows !== [] ) {
				$groups[] = [ 'block_slug' => $slug, 'title' => $title, 'kind' => $kind, 'rows' => $rows ];
			}
		}
		return $groups;
	}

	/**
	 * How many points of one entry are lost or expended tonight.
	 *
	 * @param array{lost_traits:array<int,mixed>,expended_abilities:array<int,mixed>} $losses
	 */
	private static function spent( string $kind, string $block_slug, string $folded_name, array $losses ): int {
		$spent = 0;
		$key   = $kind === 'ability' ? 'expended_abilities' : 'lost_traits';
		foreach ( $losses[ $key ] as $entry ) {
			if ( is_array( $entry ) && ( $entry['block_slug'] ?? '' ) === $block_slug && self::fold( (string) ( $entry['name'] ?? '' ) ) === $folded_name ) {
				$spent += $kind === 'ability' ? max( 1, (int) ( $entry['levels'] ?? 1 ) ) : 1;
			}
		}
		return $spent;
	}

	/**
	 * A catalog entry's name in the site's language; the stored name when the catalog has no translation of it.
	 */
	private static function item_label( object $block, string $name ): string {
		if ( self::use_portuguese() ) {
			foreach ( (array) ( $block->definition->items ?? [] ) as $item ) {
				if ( is_object( $item ) && ( $item->name ?? null ) === $name && ! empty( $item->name_pt ) ) {
					return (string) $item->name_pt;
				}
			}
		}
		return $name;
	}

	/**
	 * Damage taken, by type.
	 *
	 * @param array<string,mixed> $sheet
	 * @return array{bashing:int,lethal:int,aggravated:int}
	 */
	private static function wounds( array $sheet ): array {
		$state = is_array( $sheet['_wound_state'] ?? null ) ? $sheet['_wound_state'] : [];
		$read  = static fn( string $type ): int => max( 0, (int) ( $state[ $type ] ?? 0 ) );
		return [ 'bashing' => $read( 'bashing' ), 'lethal' => $read( 'lethal' ), 'aggravated' => $read( 'aggravated' ) ];
	}

	/**
	 * How many boxes the creature type's health track has for this character: the levels its Health section stores, or
	 * the catalog's own starting levels when it stores none. Null for a creature type with no declared track.
	 *
	 * @param array{stack:object,blocks:array<string,object>}|null $resolved
	 * @param array<string,object>                                 $blocks
	 * @param array<string,mixed>                                  $sheet
	 */
	private static function health_levels( ?array $resolved, array $blocks, array $sheet ): ?int {
		foreach ( (array) ( $resolved['stack']->stack_definition->sections ?? [] ) as $section ) {
			if ( empty( $section->health_track ) ) {
				continue;
			}
			$slug  = (string) ( $section->block_slug ?? '' );
			$total = self::health_boxes( $sheet[ $slug ] ?? null );
			if ( $total === 0 ) {
				$total = self::health_boxes( $blocks[ $slug ]->definition->default_held ?? null );
			}
			return $total > 0 ? $total : null;
		}
		return null;
	}

	/**
	 * The boxes a list of health levels adds up to: a row with no count is one level, a row of none is left out.
	 *
	 * @param mixed $rows
	 */
	private static function health_boxes( $rows ): int {
		if ( ! is_array( $rows ) ) {
			return 0;
		}
		$total = 0;
		foreach ( $rows as $row ) {
			$row = is_object( $row ) ? (array) $row : $row;
			if ( ! is_array( $row ) || ! is_string( $row['name'] ?? null ) || $row['name'] === '' ) {
				continue;
			}
			$count = $row['count'] ?? null;
			if ( is_int( $count ) || is_float( $count ) || is_string( $count ) ) {
				$count = is_numeric( $count ) ? (int) $count : 0;
			} else {
				$count = 1;
			}
			$total += max( 0, $count );
		}
		return $total;
	}

	/**
	 * A stored rating as a number: a whole number stays whole.
	 *
	 * @param mixed $value
	 * @return int|float
	 */
	private static function number( $value ) {
		$number = $value + 0;
		return is_float( $number ) && floor( $number ) === $number ? (int) $number : $number;
	}

	private static function fold( string $name ): string {
		return mb_strtolower( trim( $name ) );
	}

	private static function use_portuguese(): bool {
		return Sheet_Document::use_portuguese();
	}
}
