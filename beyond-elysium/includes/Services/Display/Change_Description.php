<?php

namespace BeyondElysium\Services\Display;

defined( 'ABSPATH' ) || exit;

/**
 * Formats one `character_changes` row as a short human-readable string, e.g. "Celerity 2 -> 4".
 */
class Change_Description {

	/**
	 * Builds the display string for one change, branching on `$change_type` and reading whatever fields that type's
	 * `$change_data` carries.
	 *
	 * @param string               $change_type
	 * @param array<string,mixed>  $change_data
	 */
	public static function describe( string $change_type, array $change_data ): string {
		// Every word is translated.
		switch ( $change_type ) {
			case 'add_trait':
				$trait = (array) ( $change_data['trait'] ?? [] );
				$name  = $trait['name'] ?? __( 'Unknown', 'beyond-elysium' );
				if ( ! empty( $trait['spent_rank'] ) && isset( $trait['spent_cost'] ) ) {
					$rank = ucfirst( (string) $trait['spent_rank'] );
					/* translators: 1: edge name, 2: edge rank (Touched, Gifted, Devoted, Inspired, Exalted), 3: how many dots it spends, 4: the pool it spends from */
					return sprintf(
						__( 'Added %1$s: %2$s Edge, %3$s %4$s Trait(s) spent', 'beyond-elysium' ),
						$trait['power_name'] ?? $name,
						$rank,
						$trait['spent_cost'],
						$trait['spent_pool'] ?? ''
					);
				}
				if ( isset( $trait['level'] ) ) {
					/* translators: 1: trait or power name, 2: level */
					return sprintf( __( 'Added %1$s %2$s', 'beyond-elysium' ), $name, $trait['level'] );
				}
				$count  = $trait['count'] ?? 1;
				$suffix = ! empty( $trait['specialization'] ) ? ' (' . $trait['specialization'] . ')' : '';
				return $count > 1
					/* translators: 1: trait name, 2: count, 3: specialization in parentheses, or nothing */
					? sprintf( __( 'Added %1$s x%2$s%3$s', 'beyond-elysium' ), $name, $count, $suffix )
					/* translators: 1: trait name, 2: specialization in parentheses, or nothing */
					: sprintf( __( 'Added %1$s%2$s', 'beyond-elysium' ), $name, $suffix );

			case 'remove_trait':
				$trait = (array) ( $change_data['trait'] ?? [] );
				/* translators: %s: trait name */
				return sprintf( __( 'Removed %s', 'beyond-elysium' ), $trait['power_name'] ?? ( $trait['name'] ?? __( 'Unknown', 'beyond-elysium' ) ) );

			case 'modify_trait':
				$trait    = (array) ( $change_data['trait'] ?? [] );
				$previous = isset( $change_data['previous'] ) ? (array) $change_data['previous'] : null;
				$name     = $trait['name'] ?? ( $previous['name'] ?? __( 'Unknown', 'beyond-elysium' ) );

				$level_moved = isset( $trait['level'] ) && ( ! isset( $previous['level'] ) || (int) $previous['level'] !== (int) $trait['level'] );
				$chosen      = $level_moved ? [] : self::changed_choices( $trait, $previous );
				if ( $chosen !== [] ) {
					if ( count( $chosen ) > 1 ) {
						/* translators: %s: power name */
						return sprintf( __( '%s: choices changed', 'beyond-elysium' ), $name );
					}
					$at = (string) array_key_first( $chosen );
					return $chosen[ $at ] === null
						/* translators: 1: power name, 2: ladder level */
						? sprintf( __( '%1$s: level %2$s is back to its own power', 'beyond-elysium' ), $name, $at )
						/* translators: 1: power name, 2: ladder level, 3: the power now held at that level */
						: sprintf( __( '%1$s: level %2$s is now %3$s', 'beyond-elysium' ), $name, $at, $chosen[ $at ] );
				}
				if ( isset( $trait['level'] ) ) {
					return isset( $previous['level'] )
						/* translators: 1: power name, 2: level before, 3: level after */
						? sprintf( __( '%1$s %2$s → %3$s', 'beyond-elysium' ), $name, $previous['level'], $trait['level'] )
						/* translators: 1: power name, 2: level after */
						: sprintf( __( '%1$s → level %2$s', 'beyond-elysium' ), $name, $trait['level'] );
				}
				if ( isset( $trait['count'] ) ) {
					return isset( $previous['count'] )
						/* translators: 1: trait name, 2: count before, 3: count after */
						? sprintf( __( '%1$s x%2$s → x%3$s', 'beyond-elysium' ), $name, $previous['count'], $trait['count'] )
						/* translators: 1: trait name, 2: count after */
						: sprintf( __( '%1$s → x%2$s', 'beyond-elysium' ), $name, $trait['count'] );
				}
				/* translators: %s: trait name */
				return sprintf( __( '%s updated', 'beyond-elysium' ), $name );

			case 'modify_resource':
				$values = (array) ( $change_data['values'] ?? [] );
				if ( empty( $values ) ) {
					return __( 'Resource updated', 'beyond-elysium' );
				}
				$pool  = array_key_first( $values );
				$value = (array) $values[ $pool ];
				if ( isset( $value['raised_cost'] ) ) {
					/* translators: 1: pool being raised (e.g. Mercy), 2: its new permanent rating, 3: how many temporary points it cost, 4: the pool those temporary points came from (e.g. Conviction) */
					return sprintf(
						__( '%1$s raised to %2$s for %3$s %4$s', 'beyond-elysium' ),
						$pool,
						$value['permanent'] ?? '?',
						$value['raised_cost'],
						$value['raised_from'] ?? ''
					);
				}
				/* translators: 1: resource pool name, 2: permanent value, 3: temporary value */
				return sprintf( __( '%1$s: %2$s perm / %3$s temp', 'beyond-elysium' ), $pool, $value['permanent'] ?? '?', $value['temporary'] ?? '?' );

			case 'modify_identity':
				$fields = (array) ( $change_data['fields'] ?? [] );
				if ( empty( $fields ) ) {
					return __( 'Identity updated', 'beyond-elysium' );
				}
				$field = array_key_first( $fields );
				$value = $fields[ $field ];
				// A multiselect's choices read as the sheet shows them.
				$value = is_array( $value ) ? implode( ', ', array_map( 'strval', $value ) ) : (string) $value;
				/* translators: 1: identity field name, 2: its new value */
				return sprintf( __( '%1$s → %2$s', 'beyond-elysium' ), $field, $value );

			case 'xp_earn':
				$amount = $change_data['amount'] ?? 0;
				$reason = ! empty( $change_data['reason'] ) ? ' (' . $change_data['reason'] . ')' : '';
				/* translators: 1: XP awarded, 2: the award's reason in parentheses, or nothing */
				return sprintf( __( '+%1$s XP%2$s', 'beyond-elysium' ), $amount, $reason );

			case 'xp_adjust':
				$amount = $change_data['amount'] ?? 0;
				$reason = ! empty( $change_data['reason'] ) ? ' (' . $change_data['reason'] . ')' : '';
				/* translators: 1: signed XP adjustment, 2: the adjustment's reason in parentheses, or nothing */
				return sprintf( __( 'XP adjusted by %1$s%2$s', 'beyond-elysium' ), $amount, $reason );

			case 'import_note':
				return ! empty( $change_data['reason'] ) ? $change_data['reason'] : __( 'Imported note', 'beyond-elysium' );

			case 'creation_spend':
				return ! empty( $change_data['reason'] ) ? $change_data['reason'] : __( 'Character build', 'beyond-elysium' );

			case 'pool_spend':
				$trait = (array) ( $change_data['trait'] ?? [] );
				/* translators: 1: trait name, 2: the pool it was paid from */
				return sprintf(
					__( 'Granted %1$s from %2$s', 'beyond-elysium' ),
					$trait['name'] ?? __( 'Unknown', 'beyond-elysium' ),
					$change_data['pool_field'] ?? __( 'a pool', 'beyond-elysium' )
				);

			case 'catalog_rekey':
				$counts  = (array) ( $change_data['counts'] ?? [] );
				$moved     = (int) ( $counts['moved_rows'] ?? 0 );
				$matched   = (int) ( $counts['rekeyed'] ?? 0 );
				$respelled = (int) ( $counts['respelled'] ?? 0 );
				$dropped   = (int) ( $counts['dropped'] ?? 0 );
				$parts     = [];
				if ( $moved > 0 ) {
					/* translators: %d: how many rows the catalog update moved to their new section */
					$parts[] = sprintf( _n( '%d row moved to its new catalog section', '%d rows moved to their new catalog sections', $moved, 'beyond-elysium' ), $moved );
				}
				if ( $matched > 0 ) {
					/* translators: %d: how many custom entries the catalog update matched to a catalog item */
					$parts[] = sprintf( _n( '%d custom entry matched to the catalog', '%d custom entries matched to the catalog', $matched, 'beyond-elysium' ), $matched );
				}
				if ( $respelled > 0 ) {
					/* translators: %d: how many catalog names the catalog update respelled to the spelling the catalog now uses */
					$parts[] = sprintf( _n( '%d name spelled to match the catalog', '%d names spelled to match the catalog', $respelled, 'beyond-elysium' ), $respelled );
				}
				if ( $dropped > 0 ) {
					/* translators: %d: how many rows the catalog update dropped because the sheet already held them */
					$parts[] = sprintf( _n( '%d repeated row dropped', '%d repeated rows dropped', $dropped, 'beyond-elysium' ), $dropped );
				}
				if ( $parts === [] ) {
					return __( 'Catalog update', 'beyond-elysium' );
				}
				/* translators: %s: what the catalog update did, e.g. "24 rows moved to their new catalog sections, 7 custom entries matched to the catalog" */
				return sprintf( __( 'Catalog update: %s', 'beyond-elysium' ), implode( ', ', $parts ) );

			case 'catalog_rekey_revert':
				return ! empty( $change_data['forced'] )
					? __( 'Catalog update undone, including changes made since', 'beyond-elysium' )
					: __( 'Catalog update undone', 'beyond-elysium' );

			case 'propose_world_object':
				/* translators: 1: object type (item/location/rote), 2: its proposed name */
				return sprintf(
					__( 'Proposed %1$s: %2$s', 'beyond-elysium' ),
					$change_data['object_type'] ?? __( 'item', 'beyond-elysium' ),
					$change_data['name'] ?? __( 'Unknown', 'beyond-elysium' )
				);

			case 'propose_faction':
				/* translators: 1: faction type (coterie/pack/cabal/motley/other), 2: its proposed name */
				return sprintf(
					__( 'Proposed %1$s: %2$s', 'beyond-elysium' ),
					$change_data['faction_type'] ?? __( 'group', 'beyond-elysium' ),
					$change_data['name'] ?? __( 'Unknown', 'beyond-elysium' )
				);

			case 'log_knowledge':
				/* translators: %s: the title of what the character claims to have learned */
				return sprintf(
					__( 'Logged knowledge: %s', 'beyond-elysium' ),
					$change_data['title'] ?? __( 'Unknown', 'beyond-elysium' )
				);

			case 'pass_secret':
				/* translators: 1: the telling character, 2: the recipient, 3: the secret's title */
				return sprintf(
					__( '%1$s wants to tell %2$s: %3$s', 'beyond-elysium' ),
					$change_data['from_name'] ?? __( 'A character', 'beyond-elysium' ),
					$change_data['to_name'] ?? __( 'another character', 'beyond-elysium' ),
					$change_data['secret_title'] ?? __( 'a secret', 'beyond-elysium' )
				);

			case 'pool_permanent_spent':
				/* translators: 1: a pool's name, such as Willpower, 2: its permanent rating before the spend, 3: after it */
				return sprintf(
					__( 'Spent 1 permanent %1$s (%2$d → %3$d)', 'beyond-elysium' ),
					$change_data['pool_name'] ?? __( 'Unknown', 'beyond-elysium' ),
					(int) ( $change_data['from'] ?? 0 ),
					(int) ( $change_data['to'] ?? 0 )
				);

			case 'temporary_pool_spend':
				/* translators: 1: a pool's name, such as Blood, 2: its temporary points before the change, 3: after it */
				return sprintf(
					__( '%1$s: temporary %2$d → %3$d', 'beyond-elysium' ),
					$change_data['pool_name'] ?? __( 'Unknown', 'beyond-elysium' ),
					(int) ( $change_data['from'] ?? 0 ),
					(int) ( $change_data['to'] ?? 0 )
				);

			case 'wound_taken':
				/* translators: 1: how many levels of damage, 2: the kind of damage, such as lethal */
				return sprintf(
					__( 'Took %1$d %2$s damage', 'beyond-elysium' ),
					abs( (int) ( $change_data['delta'] ?? 0 ) ),
					self::wound_word( $change_data['type'] ?? null )
				);

			case 'wound_healed':
				/* translators: 1: how many levels of damage, 2: the kind of damage, such as lethal */
				return sprintf(
					__( 'Healed %1$d %2$s damage', 'beyond-elysium' ),
					abs( (int) ( $change_data['delta'] ?? 0 ) ),
					self::wound_word( $change_data['type'] ?? null )
				);

			case 'night_loss_trait':
				/* translators: %s: the name of a Trait lost tonight */
				return sprintf(
					__( 'Lost %s tonight', 'beyond-elysium' ),
					$change_data['name'] ?? __( 'Unknown', 'beyond-elysium' )
				);

			case 'night_loss_ability':
				$levels = max( 1, (int) ( $change_data['levels'] ?? 1 ) );
				/* translators: 1: an Ability's name, 2: how many of its levels were expended tonight */
				return sprintf(
					_n(
						'Expended %2$d level of %1$s tonight',
						'Expended %2$d levels of %1$s tonight',
						$levels,
						'beyond-elysium'
					),
					$change_data['name'] ?? __( 'Unknown', 'beyond-elysium' ),
					$levels
				);

			case 'night_loss_undone':
				if ( ( $change_data['kind'] ?? '' ) === 'ability' ) {
					$levels = max( 1, (int) ( $change_data['levels'] ?? 1 ) );
					/* translators: 1: an Ability's name, 2: how many of its levels were put back */
					return sprintf(
						_n(
							'Put back %2$d level of %1$s',
							'Put back %2$d levels of %1$s',
							$levels,
							'beyond-elysium'
						),
						$change_data['name'] ?? __( 'Unknown', 'beyond-elysium' ),
						$levels
					);
				}
				/* translators: %s: the name of a Trait put back after being lost tonight */
				return sprintf(
					__( 'Put back %s', 'beyond-elysium' ),
					$change_data['name'] ?? __( 'Unknown', 'beyond-elysium' )
				);

			case 'night_losses_cleared':
				return __( "The night's losses were cleared", 'beyond-elysium' );

			case 'session_closed':
				/* translators: %s: the session's game date, Y-m-d */
				return sprintf(
					__( 'Night closed: %s', 'beyond-elysium' ),
					(string) ( $change_data['game_date'] ?? '' )
				);

			case 'visit_note':
				/* translators: %s: the host chronicle's note about a visiting character */
				return sprintf(
					__( 'Note from the host chronicle: %s', 'beyond-elysium' ),
					$change_data['note'] ?? ''
				);

			case 'visit_pairing':
				$host_name = $change_data['host_chronicle'] ?? __( 'A host chronicle', 'beyond-elysium' );
				if ( ! empty( $change_data['host_site'] ) ) {
					/* translators: 1: the host chronicle's own name, 2: the host site's address */
					return sprintf(
						__( '%1$s (%2$s) asks to keep this character current.', 'beyond-elysium' ),
						$host_name,
						$change_data['host_site']
					);
				}
				/* translators: %s: the host chronicle's own name */
				return sprintf(
					__( '%s asks to keep this character current.', 'beyond-elysium' ),
					$host_name
				);

			case 'player_link':
				$player = (string) ( $change_data['player'] ?? '' );
				if ( $player === '' ) {
					$player = __( 'a player', 'beyond-elysium' );
				}
				if ( ! empty( $change_data['unlinked'] ) ) {
					/* translators: %s: the player's display name */
					return sprintf( __( 'Unlinked from %s', 'beyond-elysium' ), $player );
				}
				return ! empty( $change_data['invite_id'] )
					/* translators: %s: the player's display name */
					? sprintf( __( 'Linked to %s through an invite', 'beyond-elysium' ), $player )
					/* translators: %s: the player's display name */
					: sprintf( __( 'Linked to %s', 'beyond-elysium' ), $player );

			default:
				return __( 'Unknown change', 'beyond-elysium' );
		}
	}

	/**
	 * The kind of damage in a sentence: bashing, lethal or aggravated, in lower case.
	 *
	 * @param mixed $type
	 */
	private static function wound_word( $type ): string {
		switch ( $type ) {
			case 'bashing':
				return mb_strtolower( __( 'Bashing', 'beyond-elysium' ) );
			case 'lethal':
				return mb_strtolower( __( 'Lethal', 'beyond-elysium' ) );
			default:
				return mb_strtolower( __( 'Aggravated', 'beyond-elysium' ) );
		}
	}

	/**
	 * The signed XP delta one approved change actually applied, matching `Change_Engine::approve()`'s own inline
	 * arithmetic: `xp_earn`/`xp_adjust` carry an already-signed `amount`.
	 *
	 * @param array<string,mixed> $change_data
	 */
	public static function xp_delta( string $change_type, array $change_data, float $xp_cost ): int {
		if ( $change_type === 'xp_earn' || $change_type === 'xp_adjust' ) {
			return (int) ( $change_data['amount'] ?? 0 );
		}
		if ( $xp_cost > 0 ) {
			return -(int) $xp_cost;
		}
		return 0;
	}

	/**
	 * The ladder levels whose chosen alternate differs between a change's trait and the row it replaces, each with the
	 * name now chosen there, or null where the level goes back to its own power.
	 *
	 * @param array<string,mixed>      $trait
	 * @param array<string,mixed>|null $previous
	 * @return array<int,string|null>
	 */
	private static function changed_choices( array $trait, ?array $previous ): array {
		if ( ! array_key_exists( 'alternates', $trait ) ) {
			return [];
		}
		$now    = self::choices_of( $trait );
		$before = self::choices_of( $previous ?? [] );
		$moved  = [];
		foreach ( array_unique( array_merge( array_keys( $now ), array_keys( $before ) ) ) as $level ) {
			if ( ( $now[ $level ] ?? null ) !== ( $before[ $level ] ?? null ) ) {
				$moved[ (int) $level ] = $now[ $level ] ?? null;
			}
		}
		ksort( $moved );
		return $moved;
	}

	/**
	 * The alternates a row records, by level.
	 *
	 * @param array<string,mixed> $row
	 * @return array<int|string,string>
	 */
	private static function choices_of( array $row ): array {
		$raw = $row['alternates'] ?? [];
		if ( ! is_array( $raw ) && ! is_object( $raw ) ) {
			return [];
		}
		$kept = [];
		foreach ( (array) $raw as $level => $name ) {
			if ( is_string( $name ) && $name !== '' ) {
				$kept[ (int) $level ] = $name;
			}
		}
		return $kept;
	}
}
