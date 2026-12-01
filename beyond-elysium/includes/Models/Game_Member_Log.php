<?php

namespace BeyondElysium\Models;

use BeyondElysium\Database\Manager;

defined( 'ABSPATH' ) || exit;

/**
 * Static data-access model for the seat log: one row each time a member's chronicle role is added, changed or removed,
 * with who made the change and when.
 */
class Game_Member_Log {

	/**
	 * Records one seat change. Writes nothing when the role is the same before and after.
	 *
	 * @param int      $game_id
	 * @param int      $wp_user_id The member whose seat changed.
	 * @param string   $old_role   The role before, '' for a new seat.
	 * @param string   $new_role   The role after, '' for a removed seat.
	 * @param int|null $changed_by Who made the change: null for the signed-in user, 0 for nobody signed in.
	 * @return void
	 */
	public static function record( int $game_id, int $wp_user_id, string $old_role, string $new_role, ?int $changed_by = null ): void {
		if ( $old_role === $new_role ) {
			return;
		}

		Manager::insert(
			'game_member_log',
			[
				'game_id'    => $game_id,
				'wp_user_id' => $wp_user_id,
				'old_role'   => $old_role,
				'new_role'   => $new_role,
				'changed_by' => $changed_by ?? get_current_user_id(),
				'created_at' => current_time( 'mysql' ),
			]
		);
	}

	/**
	 * One chronicle's seat changes, newest first.
	 *
	 * @param int $game_id
	 * @param int $limit
	 * @return array<int,object>
	 */
	public static function for_game( int $game_id, int $limit = 50 ): array {
		return Manager::get_results(
			'SELECT * FROM ' . Manager::table( 'game_member_log' ) . ' WHERE game_id = %d ORDER BY created_at DESC, id DESC LIMIT %d',
			$game_id,
			max( 1, $limit )
		);
	}
}
