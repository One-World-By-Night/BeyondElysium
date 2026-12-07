<?php

namespace BeyondElysium\Services;

use BeyondElysium\Database\Manager;
use BeyondElysium\Models\Game;
use BeyondElysium\Models\Game_Member;
use BeyondElysium\Models\Transfer;

defined( 'ABSPATH' ) || exit;

/**
 * A chronicle that only hosts: its own characters are NPCs, and a player's character comes on a visit kept current
 * with its home chronicle and never moves in.
 */
class Visits_Only {

	public const SETTING = 'visits_only';

	/**
	 * Whether the chronicle's visits-only switch is on.
	 *
	 * @param object|null $game A games row.
	 */
	public static function is_on( ?object $game ): bool {
		return $game !== null && ! empty( $game->settings->{self::SETTING} );
	}

	/**
	 * Whether the chronicle with this slug has the switch on.
	 */
	public static function is_on_for_slug( string $game_slug ): bool {
		return self::is_on( Game::find_by_slug( $game_slug ) );
	}

	/**
	 * Whether an account may hold a character of this chronicle: a Storyteller seat here, or no account at all.
	 *
	 * @param object   $game       A games row.
	 * @param int|null $wp_user_id The account, or null for none.
	 */
	public static function may_hold( object $game, ?int $wp_user_id ): bool {
		if ( $wp_user_id === null || $wp_user_id === 0 ) {
			return true;
		}
		return in_array( $wp_user_id, Game_Member::staff_ids_for_game( (int) $game->id ), true );
	}

	/**
	 * Whether a visiting copy is read-only here: this chronicle is visits-only, the character's latest visit is open, and
	 * its home does not have it kept current.
	 *
	 * @param object $character A characters row.
	 */
	public static function copy_locked( object $character ): bool {
		if ( ! self::is_on_for_slug( (string) ( $character->owner_slug ?? '' ) ) ) {
			return false;
		}
		$visit = Transfer::most_recent_inbound_visit( (int) $character->id );
		return $visit !== null && $visit->state === 'visiting' && ! ( $visit->keep_current && $visit->keep_current_accepted );
	}

	/**
	 * How many characters of this chronicle's own are not NPCs: every player character here that did not arrive on a
	 * visit.
	 */
	public static function own_player_character_count( object $game ): int {
		$characters = Manager::table( 'characters' );
		$transfers  = Manager::table( 'character_transfers' );
		return (int) Manager::get_var(
			"SELECT COUNT(*) FROM {$characters} c WHERE c.owner_type = 'chronicle' AND c.owner_slug = %s AND c.is_npc = 0
			 AND NOT EXISTS ( SELECT 1 FROM {$transfers} t WHERE t.character_id = c.id AND t.direction = 'inbound' )",
			(string) $game->slug
		);
	}
}
