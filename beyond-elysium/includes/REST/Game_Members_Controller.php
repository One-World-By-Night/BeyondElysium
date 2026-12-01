<?php

namespace BeyondElysium\REST;

use BeyondElysium\Models\Game;
use BeyondElysium\Models\Game_Member;
use BeyondElysium\Models\Game_Member_Log;

defined( 'ABSPATH' ) || exit;

/**
 * REST controller for chronicle membership.
 */
class Game_Members_Controller extends Base_Controller {

	protected $rest_base = 'members';

	/**
	 * Registers the game membership routes.
	 */
	public function register_routes(): void {
		register_rest_route( $this->namespace, '/(?P<game_slug>[a-z0-9\-]+)/' . $this->rest_base, [
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'get_items' ],
				'permission_callback' => $this->permission( 'be_manage_games' ),
			],
			[
				'methods'             => 'POST',
				'callback'            => [ $this, 'create_item' ],
				'permission_callback' => $this->permission( 'be_manage_games' ),
			],
		] );

		register_rest_route( $this->namespace, '/(?P<game_slug>[a-z0-9\-]+)/' . $this->rest_base . '/log', [
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'get_log' ],
				'permission_callback' => $this->permission( 'be_manage_games' ),
			],
		] );

		register_rest_route( $this->namespace, '/(?P<game_slug>[a-z0-9\-]+)/' . $this->rest_base . '/(?P<wp_user_id>\d+)', [
			[
				'methods'             => 'DELETE',
				'callback'            => [ $this, 'delete_item' ],
				'permission_callback' => $this->permission( 'be_manage_games' ),
			],
		] );
	}

	/**
	 * Lists the members of a game.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_items( $request ) {
		$game = $this->resolve_game( $request['game_slug'] );
		if ( is_wp_error( $game ) ) {
			return $game;
		}

		$members = Game_Member::for_game( (int) $game->id );

		// Enriches each member row with a display name and email, and whether their account can use their role.
		$enriched = array_map(
			static function ( $member ) {
				$user                = get_userdata( (int) $member->wp_user_id );
				$member->name        = $user ? $user->display_name : null;
				$member->user_email  = $user ? $user->user_email : null;
				$member->role_usable = $user && \BeyondElysium\Core\Authorization::role_usable_by( $user, (string) $member->role );
				return $member;
			},
			$members
		);

		return $this->success( $enriched );
	}

	/**
	 * Lists a game's latest 50 seat changes, newest first: the member, the role before and after, who made the change
	 * and when. A name is empty when its account is gone, and the maker's name is empty for a change made with nobody
	 * signed in.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_log( $request ) {
		$game = $this->resolve_game( $request['game_slug'] );
		if ( is_wp_error( $game ) ) {
			return $game;
		}

		$name = static function ( int $wp_user_id ): string {
			$user = $wp_user_id > 0 ? get_userdata( $wp_user_id ) : false;
			return $user ? (string) $user->display_name : '';
		};

		$rows = array_map(
			static function ( $row ) use ( $name ) {
				return [
					'id'              => (int) $row->id,
					'wp_user_id'      => (int) $row->wp_user_id,
					'name'            => $name( (int) $row->wp_user_id ),
					'old_role'        => (string) $row->old_role,
					'new_role'        => (string) $row->new_role,
					'changed_by'      => (int) $row->changed_by,
					'changed_by_name' => $name( (int) $row->changed_by ),
					'created_at'      => (string) $row->created_at,
				];
			},
			Game_Member_Log::for_game( (int) $game->id, 50 )
		);

		return $this->success( $rows );
	}

	/**
	 * Adds a member or changes an existing member's role.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function create_item( $request ) {
		$game = $this->resolve_game( $request['game_slug'] );
		if ( is_wp_error( $game ) ) {
			return $game;
		}

		$wp_user_id = (int) $request->get_param( 'wp_user_id' );
		$role       = (string) $request->get_param( 'role' );

		if ( ! $wp_user_id || ! get_userdata( $wp_user_id ) ) {
			return $this->error( 'invalid_param', __( 'wp_user_id must reference a real WordPress user.', 'beyond-elysium' ), 400 );
		}
		if ( ! in_array( $role, Game_Member::VALID_ROLES, true ) ) {
			return $this->error( 'invalid_param', sprintf( __( 'role must be one of: %s.', 'beyond-elysium' ), implode( ', ', Game_Member::VALID_ROLES ) ), 400 );
		}

		if ( ! Game_Member::set_role( (int) $game->id, $wp_user_id, $role ) ) {
			return $this->error( 'update_failed', __( 'Failed to set membership role.', 'beyond-elysium' ), 500 );
		}

		return $this->success( Game_Member::find( (int) $game->id, $wp_user_id ), 201 );
	}

	/**
	 * Removes a member from a game.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function delete_item( $request ) {
		$game = $this->resolve_game( $request['game_slug'] );
		if ( is_wp_error( $game ) ) {
			return $game;
		}

		Game_Member::remove( (int) $game->id, (int) $request['wp_user_id'] );
		return $this->success( null, 204 );
	}

	/**
	 * Resolves a game by its slug.
	 *
	 * @param string $game_slug
	 * @return object|\WP_Error
	 */
	protected function resolve_game( string $game_slug ) {
		$game = Game::find_by_slug( $game_slug );
		if ( ! $game ) {
			return $this->error( 'game_not_found', __( 'Game not found.', 'beyond-elysium' ), 404 );
		}
		return $game;
	}
}
