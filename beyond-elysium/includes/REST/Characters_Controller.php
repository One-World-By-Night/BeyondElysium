<?php

namespace BeyondElysium\REST;

use BeyondElysium\Models\Attachment;
use BeyondElysium\Models\Change;
use BeyondElysium\Models\Character;
use BeyondElysium\Models\Creature_Stack;
use BeyondElysium\Models\Game;
use BeyondElysium\Models\Connection;
use BeyondElysium\Models\Join_Request;
use BeyondElysium\Models\Plot;
use BeyondElysium\Models\Plot_Entry;
use BeyondElysium\Models\Schema_Block;
use BeyondElysium\Models\Transfer;
use BeyondElysium\Services\Change_Engine;
use BeyondElysium\Services\Creation_Limits;
use BeyondElysium\Services\Creation_Review;
use BeyondElysium\Services\Creation_Tally;
use BeyondElysium\Services\Join_Gate;
use BeyondElysium\Services\Notices;
use BeyondElysium\Services\St_Visibility;
use BeyondElysium\Services\Visits_Only;

defined( 'ABSPATH' ) || exit;

/**
 * REST controller for player and non-player characters.
 */
class Characters_Controller extends Base_Controller {

	protected $rest_base = 'characters';

	/**
	 * Valid character status values.
	 */
	const STATUSES = Character::STATUSES;

	/**
	 * Registers the character routes.
	 */
	public function register_routes(): void {
		// Lists and creates characters for a game.
		register_rest_route( $this->namespace, '/(?P<game_slug>[a-z0-9\-]+)/characters', [
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'get_items' ],
				'permission_callback' => $this->permission( 'be_view_characters' ),
				'args'                => $this->get_collection_params(),
			],
			[
				'methods'             => 'POST',
				'callback'            => [ $this, 'create_item' ],
				'permission_callback' => $this->permission( 'be_edit_own_characters', true ),
			],
		] );

		// The current user's own characters in this game.
		register_rest_route( $this->namespace, '/(?P<game_slug>[a-z0-9\-]+)/my/characters', [
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'get_my_characters' ],
				'permission_callback' => $this->permission( 'be_view_characters' ),
			],
		] );

		register_rest_route( $this->namespace, '/(?P<game_slug>[a-z0-9\-]+)/characters/statuses', [
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'get_statuses' ],
				'permission_callback' => $this->permission( 'be_manage_characters' ),
			],
		] );

		// Sets the same status on a batch of characters at once.
		register_rest_route( $this->namespace, '/(?P<game_slug>[a-z0-9\-]+)/characters/bulk-status', [
			[
				'methods'             => 'POST',
				'callback'            => [ $this, 'bulk_status' ],
				'permission_callback' => $this->permission( 'be_manage_characters' ),
			],
		] );

		// Grants one trait_list item paid for from a named resource pool rather than the character's own XP.
		register_rest_route( $this->namespace, '/(?P<game_slug>[a-z0-9\-]+)/characters/(?P<id>\d+)/pool-purchases', [
			[
				'methods'             => 'POST',
				'callback'            => [ $this, 'spend_pool' ],
				'permission_callback' => $this->permission( 'be_manage_characters' ),
			],
		] );

		// The plots a character is connected to, open and resolved, each with its own latest entry's date.
		register_rest_route( $this->namespace, '/(?P<game_slug>[a-z0-9\-]+)/characters/(?P<id>\d+)/hooks', [
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'get_hooks' ],
				'permission_callback' => $this->permission( 'be_manage_characters' ),
			],
		] );

		// Retrieves, updates, or deletes a single character.
		register_rest_route( $this->namespace, '/(?P<game_slug>[a-z0-9\-]+)/characters/(?P<id>\d+)', [
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'get_item' ],
				'permission_callback' => $this->permission( 'be_view_characters' ),
			],
			[
				'methods'             => 'PUT',
				'callback'            => [ $this, 'update_item' ],
				'permission_callback' => $this->permission( 'be_edit_own_characters' ),
			],
			[
				'methods'             => 'DELETE',
				'callback'            => [ $this, 'delete_item' ],
				'permission_callback' => $this->permission( 'be_delete_characters' ),
			],
		] );

		register_rest_route( $this->namespace, '/(?P<game_slug>[a-z0-9\-]+)/characters/(?P<id>\d+)/posting-profile', [
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'get_posting_profile' ],
				'permission_callback' => $this->permission( 'be_view_characters' ),
			],
		] );

		// Site-wide WordPress user search.
		register_rest_route( $this->namespace, '/wp-users', [
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'search_wp_users' ],
				'permission_callback' => $this->permission( 'be_manage_games' ),
			],
		] );

		// A chronicle Storyteller's account search for assigning a player to a character.
		register_rest_route( $this->namespace, '/(?P<game_slug>[a-z0-9\-]+)/wp-users', [
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'search_wp_users_for_chronicle' ],
				'permission_callback' => $this->permission( 'be_manage_characters' ),
			],
		] );
	}

	/**
	 * Searches WordPress users by display name, email, or login.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response
	 */
	public function search_wp_users( $request ) {
		$search  = trim( (string) $request->get_param( 'search' ) );
		$include = trim( (string) $request->get_param( 'include' ) );

		$args = [
			'number'  => 50,
			'orderby' => 'display_name',
			'order'   => 'ASC',
		];
		if ( $include !== '' ) {
			$args['include'] = array_map( 'intval', array_filter( explode( ',', $include ) ) );
		} elseif ( $search !== '' ) {
			$args['search']         = '*' . $search . '*';
			$args['search_columns'] = [ 'display_name', 'user_email', 'user_login' ];
		}

		$users = get_users( $args );

		return $this->success( array_map(
			static fn( $u ) => [ 'id' => $u->ID, 'display_name' => $u->display_name, 'email' => $u->user_email ],
			$users
		) );
	}

	/**
	 * Finds an account to assign as a character's player or to add as a player, for a Storyteller of this chronicle:
	 * every account on the network, not only this site's.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response
	 */
	public function search_wp_users_for_chronicle( $request ) {
		$search = trim( (string) $request->get_param( 'search' ) );
		if ( mb_strlen( $search ) < 3 ) {
			return $this->success( [] );
		}

		if ( is_email( $search ) ) {
			$user = get_user_by( 'email', $search );
			return $this->success( $user ? [ [ 'id' => $user->ID, 'display_name' => $user->display_name, 'email' => $user->user_email ] ] : [] );
		}

		$users = get_users( [
			'blog_id'        => is_multisite() ? 0 : get_current_blog_id(),
			'number'         => 20,
			'orderby'        => 'display_name',
			'order'          => 'ASC',
			'search'         => '*' . $search . '*',
			'search_columns' => [ 'display_name', 'user_login' ],
		] );

		return $this->success( array_map(
			static fn( $u ) => [ 'id' => $u->ID, 'display_name' => $u->display_name ],
			$users
		) );
	}

	/**
	 * Returns the fixed status vocabulary a bulk-status picker offers.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_statuses() {
		return $this->success( [ 'statuses' => self::STATUSES ] );
	}

	/**
	 * Sets the same status on a batch of characters at once.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function bulk_status( $request ) {
		$game = $this->resolve_game( $request['game_slug'] );
		if ( is_wp_error( $game ) ) {
			return $game;
		}

		$character_ids = $request->get_param( 'character_ids' );
		if ( empty( $character_ids ) || ! is_array( $character_ids ) ) {
			return $this->error( 'invalid_param', __( 'character_ids must be a non-empty array of integers.', 'beyond-elysium' ), 400 );
		}

		$status = $request->get_param( 'status' );
		if ( ! in_array( $status, self::STATUSES, true ) ) {
			return $this->error( 'invalid_param', sprintf( __( 'status must be one of: %s.', 'beyond-elysium' ), implode( ', ', self::STATUSES ) ), 400 );
		}

		$results = Character::bulk_update_status( array_map( 'intval', $character_ids ), $status, $request['game_slug'] );

		return $this->success( [
			'results' => $results,
			'updated' => count( array_filter( $results, static fn( $r ) => $r['success'] ) ),
		] );
	}

	/**
	 * Grants one trait_list item to a character, paid for from the resource pool its block names in `_meta.paid_from`.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function spend_pool( $request ) {
		$game = $this->resolve_game( $request['game_slug'] );
		if ( is_wp_error( $game ) ) {
			return $game;
		}

		$character = Character::find( (int) $request['id'] );
		if ( ! $character || $character->owner_slug !== $request['game_slug'] ) {
			return $this->error( 'character_not_found', __( 'Character not found in this game.', 'beyond-elysium' ), 404 );
		}

		$block_slug = (string) $request->get_param( 'block_slug' );
		$name       = (string) $request->get_param( 'name' );
		if ( $block_slug === '' || $name === '' ) {
			return $this->error( 'invalid_param', __( 'block_slug and name are required.', 'beyond-elysium' ), 400 );
		}

		$result = Change_Engine::spend_pool_on_trait( (int) $character->id, $block_slug, $name, get_current_user_id() );
		if ( ! $result['ok'] ) {
			$messages = [
				'not_found'            => __( 'Character not found.', 'beyond-elysium' ),
				'not_pool_funded'      => __( 'This block has no `_meta.paid_from` pool to spend from.', 'beyond-elysium' ),
				'unknown_item'         => __( 'That item is not in this block\'s catalog.', 'beyond-elysium' ),
				'insufficient_balance' => __( 'The pool does not hold enough for this purchase.', 'beyond-elysium' ),
			];
			$error = (string) ( $result['error'] ?? 'spend_failed' );
			return $this->error( $error, $messages[ $error ] ?? __( 'The purchase could not be completed.', 'beyond-elysium' ), 400 );
		}

		return $this->success( [ 'change_id' => $result['change_id'] ], 201 );
	}

	/**
	 * Every plot a character is connected to, split into Open (status `active`) and Resolved (`resolved` or
	 * `archived`), each with its own latest entry's date.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_hooks( $request ) {
		$game = $this->resolve_game( $request['game_slug'] );
		if ( is_wp_error( $game ) ) {
			return $game;
		}
		$character = Character::find( (int) $request['id'] );
		if ( ! $character || $character->owner_slug !== $request['game_slug'] ) {
			return $this->error( 'character_not_found', __( 'Character not found in this game.', 'beyond-elysium' ), 404 );
		}

		$open     = [];
		$resolved = [];
		foreach ( Connection::for_entity( 'character', (int) $character->id ) as $connection ) {
			if ( $connection->label === \BeyondElysium\Services\Action_Allocator::ACTOR_LABEL ) {
				// The character's own home plot (action-allocation bookkeeping), not a story hook.
				continue;
			}
			$plot_id = $connection->source_type === 'plot' ? (int) $connection->source_id : ( $connection->target_type === 'plot' ? (int) $connection->target_id : 0 );
			if ( $plot_id === 0 ) {
				continue;
			}
			$plot = Plot::find( $plot_id );
			if ( ! $plot || (int) $plot->game_id !== (int) $game->id ) {
				continue;
			}
			$latest = null;
			foreach ( Plot_Entry::for_plot( $plot_id ) as $entry ) {
				$date = $entry->event_date ?: substr( (string) $entry->created_at, 0, 10 );
				if ( $date && ( $latest === null || $date > $latest ) ) {
					$latest = $date;
				}
			}
			$row = [ 'plot_id' => $plot_id, 'title' => $plot->title, 'latest_entry_date' => $latest ];
			if ( $plot->status === 'active' ) {
				$open[] = $row;
			} else {
				$resolved[] = $row;
			}
		}

		return $this->success( [ 'open' => $open, 'resolved' => $resolved ] );
	}

	/**
	 * Lists characters for a game with optional filters and pagination.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_items( $request ) {
		$game = $this->resolve_game( $request['game_slug'] );
		if ( is_wp_error( $game ) ) {
			return $game;
		}

		// An exact UUID match short-circuits the filtered listing, returned as a single-item collection.
		$uuid = $request->get_param( 'uuid' );
		if ( $uuid ) {
			$character = Character::find_by_uuid( (string) $uuid );
			$visible   = $character
				&& $character->owner_slug === $request['game_slug']
				&& ( \BeyondElysium\Core\Authorization::can( 'be_manage_characters' ) || (int) $character->wp_user_id === get_current_user_id() );
			$found = $visible ? [ $character ] : [];
			return $this->paginate( $this->success( $found ), count( $found ), 1, 1 );
		}

		$can_manage = \BeyondElysium\Core\Authorization::can( 'be_manage_characters' );
		// A Narrator may list every character, to allocate actions.
		$can_view_roster = $can_manage || \BeyondElysium\Core\Authorization::can( 'be_manage_plots' );

		$pagination = $this->get_pagination( $request );
		$args       = [
			'status'     => $request->get_param( 'status' ),
			'stack_slug' => $request->get_param( 'stack_slug' ),
			// A non-manager is restricted to their own characters regardless of the requested wp_user_id.
			'wp_user_id' => $can_view_roster ? $request->get_param( 'wp_user_id' ) : get_current_user_id(),
			'is_npc'     => $can_manage && $request->get_param( 'is_npc' ) !== null ? $request->get_param( 'is_npc' ) : 0,
			'search'     => $request->get_param( 'search' ),
			'orderby'    => $request->get_param( 'orderby' ) ?: 'name',
			'order'      => $request->get_param( 'order' ) ?: 'ASC',
			'per_page'   => $pagination['per_page'],
			'offset'     => $pagination['offset'],
		];

		$items = Character::all_for_game( $request['game_slug'], $args );

		// Every open visit per uuid for the page.
		$open_visits = Transfer::open_states_for_game( $request['game_slug'] );

		foreach ( $items as $item ) {
			$item->image_url = $item->image_id ? wp_get_attachment_image_url( (int) $item->image_id, 'thumbnail' ) : null;
			$item->visits = self::visits_shape( $open_visits[ $item->uuid ] ?? [] );
			$item->visiting_from = self::visiting_from_shape( $open_visits[ $item->uuid ] ?? [] );
			self::apply_computed_player_fields( $item, $can_manage );
		}

		$hidden = $can_manage ? [] : Schema_Block::storyteller_only_slugs( $game->slug );
		foreach ( $items as $item ) {
			St_Visibility::filter_character( $item, $game, $can_manage, $hidden );
		}

		$total    = Character::count_for_game( $request['game_slug'], $args );
		$response = $this->success( $items );
		return $this->paginate( $response, $total, $pagination['per_page'], $pagination['page'] );
	}

	/**
	 * Retrieves a single character by ID, scoped to the game.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_item( $request ) {
		$game = $this->resolve_game( $request['game_slug'] );
		if ( is_wp_error( $game ) ) {
			return $game;
		}

		$character = Character::find( (int) $request['id'] );
		if ( ! $character ) {
			return $this->error( 'character_not_found', __( 'Character not found.', 'beyond-elysium' ), 404 );
		}

		// Verify character belongs to this game.
		if ( $character->owner_slug !== $request['game_slug'] ) {
			return $this->error( 'character_not_found', __( 'Character not found in this game.', 'beyond-elysium' ), 404 );
		}

		$can_manage      = \BeyondElysium\Core\Authorization::can( 'be_manage_characters' );
		$can_view_roster = $can_manage || \BeyondElysium\Core\Authorization::can( 'be_manage_plots' );

		// A non-manager (and not a Narrator viewing someone else's) may only view their own character.
		if ( ! $can_view_roster && (int) $character->wp_user_id !== get_current_user_id() ) {
			return $this->error( 'ownership_denied', __( 'You do not have permission to view this character.', 'beyond-elysium' ), 403 );
		}

		St_Visibility::filter_character( $character, $game, $can_manage );

		// What the character's waiting changes will cost when approved.
		$character->xp_held = \BeyondElysium\Models\Change::held_xp( (int) $character->id );

		// Computed permission flags.
		$character->can_edit   = $this->can_edit_character( $character );
		$character->can_manage = $can_manage;
		// A per-user grant (User_Settings).
		$character->can_customize_sheet = current_user_can( 'be_customize_sheet' )
			&& ( $can_manage || (int) $character->wp_user_id === get_current_user_id() );

		// Resolves the stored attachment ID to a real URL for the client.
		$character->image_url = $character->image_id
			? wp_get_attachment_image_url( (int) $character->image_id, 'medium' )
			: null;

		$open_visits = Transfer::open_states_for_game( $request['game_slug'] )[ $character->uuid ] ?? [];
		$character->visits = self::visits_shape( $open_visits );
		$character->visiting_from = self::visiting_from_shape( $open_visits );

		self::apply_computed_player_fields( $character, $can_manage );

		// What a Storyteller should look at on this sheet; nothing for anyone else.
		$traditions                = \BeyondElysium\Services\Blood_Magic_Refile::catalog_traditions( (string) $character->owner_slug );
		$character->sheet_warnings = $can_manage && is_array( $character->sheet_data )
			? \BeyondElysium\Services\Repeated_Holdings::in_sheet( $character->sheet_data, $traditions['known'], $traditions['aliases'] )
			: [];

		$character->attachments = array_map( [ Attachment::class, 'public_shape' ], Attachment::for_entity( 'character', (int) $character->id ) );

		return $this->success( $character );
	}

	/**
	 * The minimal shape a Discord bot needs to post as a character: its Who's Who display name, its resolved
	 * portrait, whether it is an NPC, and whether its own profile is public to the whole chronicle.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_posting_profile( $request ) {
		$game = $this->resolve_game( $request['game_slug'] );
		if ( is_wp_error( $game ) ) {
			return $game;
		}

		$character = Character::find( (int) $request['id'] );
		if ( ! $character || $character->owner_slug !== $request['game_slug'] ) {
			return $this->error( 'character_not_found', __( 'Character not found in this game.', 'beyond-elysium' ), 404 );
		}

		$can_manage = \BeyondElysium\Core\Authorization::can( 'be_manage_characters' );
		if ( ! $can_manage && (int) $character->wp_user_id !== get_current_user_id() ) {
			return $this->error( 'ownership_denied', __( 'You do not have permission to post as this character.', 'beyond-elysium' ), 403 );
		}

		$image_id  = ! empty( $character->public_image_id ) ? (int) $character->public_image_id : ( $character->image_id ? (int) $character->image_id : null );
		$image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'medium' ) : null;

		return $this->success( [
			'id'             => (int) $character->id,
			'display_name'   => Npc_Profiles_Controller::display_name( $character ),
			'image_url'      => $image_url ?: null,
			'is_npc'         => (bool) $character->is_npc,
			'profile_public' => ( $character->profile_audience ?? 'storytellers' ) === 'everyone' && $character->status === 'active',
		] );
	}

	/**
	 * Lists the current user's own characters in this game.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_my_characters( $request ) {
		$game = $this->resolve_game( $request['game_slug'] );
		if ( is_wp_error( $game ) ) {
			return $game;
		}

		$items      = Character::find_for_user( get_current_user_id(), $request['game_slug'] );
		$can_manage = \BeyondElysium\Core\Authorization::can( 'be_manage_characters' );
		$hidden     = $can_manage ? [] : Schema_Block::storyteller_only_slugs( $game->slug );

		foreach ( $items as $item ) {
			$item->image_url = $item->image_id ? wp_get_attachment_image_url( (int) $item->image_id, 'thumbnail' ) : null;
			St_Visibility::filter_character( $item, $game, $can_manage, $hidden );
		}

		return $this->success( $items );
	}

	/**
	 * The public `visits` shape: every other chronicle a character is also currently active at, from its own
	 * outbound rows - "Also active at Boston, BBF."
	 *
	 * @param array<int,array<string,mixed>> $open_visits One character's own rows from `Transfer::open_states_for_game()`.
	 * @return array<int,array{host_chronicle:?string,host_site:?string,keep_current:bool,delivered_at:?string}>
	 */
	private static function visits_shape( array $open_visits ): array {
		$visits = [];
		foreach ( $open_visits as $visit ) {
			if ( $visit['direction'] !== 'outbound' ) {
				continue;
			}
			$visits[] = [
				'host_chronicle'    => $visit['chronicle'],
				'host_site'         => $visit['host_site'],
				'keep_current'      => $visit['keep_current'],
				'delivered_at'      => $visit['delivered_at'],
				'unreachable_since' => $visit['unreachable_since'],
			];
		}
		return $visits;
	}

	/**
	 * Whether this character row is itself a visitor here right now, from an open inbound row - the chronicle it came
	 * from, for the sheet's own notice. At most one.
	 *
	 * @param array<int,array<string,mixed>> $open_visits One character's own rows from `Transfer::open_states_for_game()`.
	 * @return array{home_chronicle:?string,since:string,unreachable_since:?string}|null
	 */
	private static function visiting_from_shape( array $open_visits ): ?array {
		foreach ( $open_visits as $visit ) {
			if ( $visit['direction'] === 'inbound' ) {
				return [
					'home_chronicle'    => $visit['chronicle'],
					'since'             => $visit['since'],
					'keep_current'      => $visit['keep_current'],
					'delivered_at'      => $visit['delivered_at'],
					'unreachable_since' => $visit['unreachable_since'],
				];
			}
		}
		return null;
	}

	/**
	 * Computes the player_name and pending_match fields on a character.
	 *
	 * @param object $character
	 * @param bool   $can_manage
	 */
	private static function apply_computed_player_fields( $character, bool $can_manage ): void {
		if ( $character->wp_user_id ) {
			$user = get_userdata( (int) $character->wp_user_id );
			if ( $user ) {
				$character->player_name = $user->display_name;
			}
			if ( $can_manage ) {
				$character->pending_match = null;
			}
			return;
		}

		if ( ! $can_manage ) {
			return;
		}

		$match = $character->pending_player_email ? get_user_by( 'email', $character->pending_player_email ) : false;
		$character->pending_match = $match ? [ 'id' => $match->ID, 'display_name' => $match->display_name ] : null;
	}

	/**
	 * Creates a new character in the game.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function create_item( $request ) {
		$game = $this->resolve_game( $request['game_slug'] );
		if ( is_wp_error( $game ) ) {
			return $game;
		}

		$name = $request->get_param( 'name' );
		if ( empty( $name ) ) {
			return $this->error( 'invalid_param', __( 'Missing required field: name.', 'beyond-elysium' ), 400 );
		}

		$stack_slug = $request->get_param( 'stack_slug' );
		if ( empty( $stack_slug ) ) {
			return $this->error( 'invalid_param', __( 'Missing required field: stack_slug.', 'beyond-elysium' ), 400 );
		}

		// Refuses a creature type this chronicle has not enabled.
		$allowed_stacks = array_column( Creature_Stack::all_for_game( $request['game_slug'], [], false, \BeyondElysium\Core\Authorization::can( 'be_manage_characters' ) ), 'slug' );
		if ( ! in_array( $stack_slug, $allowed_stacks, true ) ) {
			return $this->error(
				'invalid_param',
				sprintf(
					/* translators: %s: comma-separated list of stack slugs this chronicle allows */
					__( 'stack_slug must be one of the creature types this chronicle allows: %s.', 'beyond-elysium' ),
					implode( ', ', $allowed_stacks )
				),
				400
			);
		}

		$is_manager  = \BeyondElysium\Core\Authorization::can( 'be_manage_characters' );
		$visits_only = Visits_Only::is_on( $game );

		if ( $visits_only && ! $is_manager ) {
			return $this->error(
				'visits_only',
				sprintf(
					/* translators: %s: the chronicle's name */
					__( '%s holds visits only. A character visits from its home chronicle, sent by a Storyteller there.', 'beyond-elysium' ),
					$game->name
				),
				403
			);
		}

		// A non-manager's wp_user_id is always forced to their own id, never taken from the request.
		$wp_user_id = $is_manager ? $request->get_param( 'wp_user_id' ) : get_current_user_id();

		if ( $visits_only && ! Visits_Only::may_hold( $game, $wp_user_id ? (int) $wp_user_id : null ) ) {
			return $this->error( 'visits_only_assignee', self::visits_only_assignee_message(), 400 );
		}

		// Only a Storyteller may mark a sheet as one already in play, taking neither the starting XP nor the build's charge.
		$existing_character = $is_manager && $request->get_param( 'existing_character' );

		$requested_status = $request->get_param( 'status' );
		if ( $requested_status && ! in_array( $requested_status, self::STATUSES, true ) ) {
			return $this->error( 'invalid_param', sprintf( __( 'status must be one of: %s.', 'beyond-elysium' ), implode( ', ', self::STATUSES ) ), 400 );
		}

		// A newcomer with no membership or accessSchema grant asks to join.
		$joining       = ! $is_manager && ! \BeyondElysium\Core\Authorization::can( 'be_edit_own_characters' );
		$join_request  = $joining ? Join_Request::find_waiting( (int) $game->id, get_current_user_id() ) : null;
		if ( $joining ) {
			$gate = Join_Gate::refusal( $game, $join_request, get_current_user_id() );
			if ( $gate !== null ) {
				return $this->error( $gate['code'], $gate['message'], $gate['status'] );
			}
		}

		if ( $is_manager ) {
			$status = $requested_status ?: 'active';
		} elseif ( $joining ) {
			$status = 'pending';
		} else {
			// A non-manager's status is never trusted.
			$status = ! empty( $game->settings->require_new_character_approval ) ? 'pending' : 'active';
		}
		$needs_storyteller = [];

		$start_date = $request->get_param( 'start_date' );
		if ( $start_date && ! self::is_valid_date( $start_date ) ) {
			return $this->error( 'invalid_param', __( 'start_date must be a valid date (YYYY-MM-DD).', 'beyond-elysium' ), 400 );
		}

		// The starting sheet is written directly, each trait unpriced; only the build as a whole is priced, as one total.
		$sheet_data = $request->get_param( 'sheet_data' );
		if ( $sheet_data !== null && ! is_array( $sheet_data ) ) {
			return $this->error( 'invalid_param', __( 'sheet_data must be an object.', 'beyond-elysium' ), 400 );
		}
		$sheet_data = $sheet_data ?: [];

		$resolved = Creature_Stack::resolve( $stack_slug, $request['game_slug'], array_keys( $sheet_data ) );
		if ( ! $resolved ) {
			return $this->error( 'invalid_param', __( 'stack_slug does not resolve to a real creature stack.', 'beyond-elysium' ), 400 );
		}

		if ( ! empty( $sheet_data ) ) {
			$unknown_blocks = array_diff( array_keys( $sheet_data ), array_keys( $resolved['blocks'] ) );
			if ( $unknown_blocks ) {
				return $this->error(
					'invalid_param',
					sprintf( __( 'sheet_data references block(s) not on this creature stack: %s.', 'beyond-elysium' ), implode( ', ', $unknown_blocks ) ),
					400
				);
			}

			// Enforces the chronicle's sub-faction restrictions.
			$disallowed = Creature_Stack::find_disallowed_identity_value( $stack_slug, $sheet_data, $resolved['blocks'], $request['game_slug'] );
			if ( $disallowed ) {
				return $this->error(
					'invalid_param',
					sprintf(
						/* translators: 1: identity field name, 2: the disallowed value submitted */
						__( '%1$s "%2$s" is not allowed by this chronicle.', 'beyond-elysium' ),
						$disallowed['field'],
						$disallowed['value']
					),
					400
				);
			}

			$hidden = Creature_Stack::find_closed_entry( $resolved['stack'], $sheet_data );
			if ( $hidden !== null ) {
				return $this->error(
					'section_hidden',
					/* translators: %s: a sheet section, such as Blood Magic */
					sprintf( __( '%s is hidden in this chronicle, so nothing new can be bought in it.', 'beyond-elysium' ), $hidden ),
					400
				);
			}
		}

		// Applies each block's own default_held starting template, where a hidden section doesn't close it.
		$closed = Creature_Stack::closed_blocks( $resolved['stack'] );
		foreach ( $resolved['blocks'] as $block_slug => $block ) {
			if ( array_key_exists( $block_slug, $sheet_data ) || in_array( (string) $block_slug, $closed, true ) ) {
				continue;
			}
			$default_held = $block->definition->default_held ?? null;
			if ( $default_held ) {
				$sheet_data[ $block_slug ] = $default_held;
			}
		}

		// The build's own cost, priced against the chronicle's creation rules; charged once the character exists.
		$starting_xp   = (int) ( $game->settings->starting_xp ?? 0 );
		$tally         = $existing_character ? null : Creation_Tally::for_stack( $resolved['stack'], $resolved['blocks'], $sheet_data, $request['game_slug'], $starting_xp );
		$creation_cost = $tally === null ? 0 : $tally['xp']['needed'];

		// Ratings only play can raise are a Storyteller's to set at creation.
		$refusal = ! $is_manager && $tally !== null ? Creation_Limits::refusal( $tally ) : null;
		if ( $refusal !== null ) {
			return $this->error( 'creation_limit', $refusal, 400 );
		}

		// A build the starting experience can't pay for is refused for everyone but an existing sheet.
		$over_budget = $tally !== null ? Creation_Limits::over_budget( $tally, $is_manager ) : null;
		if ( $over_budget !== null ) {
			return $this->error( 'creation_over_budget', $over_budget, 400 );
		}

		// A pick the chronicle's rules hand to a Storyteller starts a member's new character pending, whatever the
		// chronicle's own switch says. A Storyteller's own request stands.
		if ( ! $is_manager ) {
			$needs_storyteller = Creation_Review::needs_storyteller( $resolved['stack'], $resolved['blocks'], $sheet_data, $game, $tally );
			if ( $needs_storyteller !== [] ) {
				$status = 'pending';
			}
		}

		$data = [
			'name'        => sanitize_text_field( $name ),
			'stack_slug'  => sanitize_text_field( $stack_slug ),
			'owner_type'  => 'chronicle',
			'owner_slug'  => $request['game_slug'],
			'wp_user_id'  => $wp_user_id,
			// Stored only when there is no wp_user_id.
			'player_name' => $wp_user_id
				? null
				: ( $request->get_param( 'player_name' ) ? sanitize_text_field( $request->get_param( 'player_name' ) ) : null ),
			'status'      => $status,
			// A non-manager's is_npc claim is never trusted.
			'is_npc'      => $visits_only || ( $is_manager && $request->get_param( 'is_npc' ) ) ? 1 : 0,
			// Whether a new NPC is quick or full.
			'npc_detail'  => $is_manager && $request->get_param( 'npc_detail' ) === 'quick' ? 'quick' : 'full',
			'narrator'    => $request->get_param( 'narrator' ) ? sanitize_text_field( $request->get_param( 'narrator' ) ) : null,
			'start_date'  => $start_date,
			// Biography and notes are rich text, sanitized with the same allowlist as post content.
			'biography'   => $request->get_param( 'biography' ) ? wp_kses_post( $request->get_param( 'biography' ) ) : null,
			'notes'       => $request->get_param( 'notes' ) ? wp_kses_post( $request->get_param( 'notes' ) ) : null,
			'rp_notes'    => $request->get_param( 'rp_notes' ) ? sanitize_textarea_field( $request->get_param( 'rp_notes' ) ) : null,
			'sheet_data'  => $sheet_data,
			// A join request grants no membership until a Storyteller activates the character.
			'await_approval' => $joining,
		];

		$id = Character::create( $data );
		if ( ! $id ) {
			return $this->error( 'create_failed', __( 'Failed to create character.', 'beyond-elysium' ), 500 );
		}

		if ( $starting_xp > 0 && ! $existing_character ) {
			Character::update_xp( $id, $starting_xp, $starting_xp );
			Change::create( [
				'character_id' => $id,
				'change_type'  => 'xp_earn',
				'category'     => 'experience',
				'change_data'  => [ 'amount' => $starting_xp, 'reason' => __( 'Starting experience', 'beyond-elysium' ) ],
				'xp_cost'      => 0,
				'status'       => 'approved',
				'submitted_by' => get_current_user_id(),
			] );
		}
		if ( $creation_cost > 0 ) {
			Character::update_xp( $id, 0, -$creation_cost );
			Change::create( [
				'character_id' => $id,
				'change_type'  => 'creation_spend',
				'category'     => 'experience',
				'change_data'  => [ 'reason' => __( 'Character build', 'beyond-elysium' ) ],
				'xp_cost'      => $creation_cost,
				'status'       => 'approved',
				'submitted_by' => get_current_user_id(),
			] );
		}

		// Tells the chronicle's Storytellers about a member's new character that waits for them.
		if ( ! $is_manager && ! $joining && $status === 'pending' ) {
			$waiting_character = Character::find( $id );
			if ( $waiting_character ) {
				Notices::character_waiting( $game, $waiting_character, count( $needs_storyteller ), get_current_user_id() );
			}
		}

		// Removes the person's own unfinished build in this chronicle.
		if ( (int) $wp_user_id === get_current_user_id() ) {
			\BeyondElysium\Models\Character_Draft::delete( (int) $game->id, get_current_user_id() );
		}

		$character = Character::find( $id );
		if ( ! $character ) {
			return $this->error( 'character_not_found', __( 'Character not found.', 'beyond-elysium' ), 404 );
		}
		if ( $joining ) {
			if ( $join_request ) {
				// Already asked through the Join panel - tie the character to it, no second email.
				Join_Request::tie_character( (int) $join_request->id, $id );
			} else {
				\BeyondElysium\Core\Notifications::join_requested_legacy( $game, $character, wp_get_current_user() );
			}
			$character->join_pending = true;
		}
		return $this->success( $character, 201 );
	}

	/**
	 * Updates the header fields of a character.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function update_item( $request ) {
		$game = $this->resolve_game( $request['game_slug'] );
		if ( is_wp_error( $game ) ) {
			return $game;
		}

		$character = Character::find( (int) $request['id'] );
		if ( ! $character ) {
			return $this->error( 'character_not_found', __( 'Character not found.', 'beyond-elysium' ), 404 );
		}

		if ( $character->owner_slug !== $request['game_slug'] ) {
			return $this->error( 'character_not_found', __( 'Character not found in this game.', 'beyond-elysium' ), 404 );
		}

		if ( ! $this->can_edit_character( $character ) ) {
			return $this->error( 'ownership_denied', __( 'You do not have permission to edit this character.', 'beyond-elysium' ), 403 );
		}

		$locked = $this->visits_only_lock_refusal( $character );
		if ( $locked !== null ) {
			return $locked;
		}

		$is_manager = \BeyondElysium\Core\Authorization::can( 'be_manage_characters' );

		if ( ! $is_manager ) {
			$refusal = $this->host_copy_edit_refusal( $character );
			if ( $refusal !== null ) {
				return $refusal;
			}
		}

		// A player edits their own character's story and portrait.
		$allowed_fields = [ 'name', 'biography', 'notes', 'player_name', 'start_date', 'image_id' ];
		if ( $is_manager ) {
			array_push( $allowed_fields, 'status', 'narrator', 'rp_notes', 'is_npc', 'npc_detail' );
		}

		// Sanitized the same way create_item() sanitizes each field.
		$sanitizers = [
			'name'        => 'sanitize_text_field',
			'narrator'    => 'sanitize_text_field',
			'player_name' => 'sanitize_text_field',
			'biography'   => 'wp_kses_post',
			'notes'       => 'wp_kses_post',
			'rp_notes'    => 'sanitize_textarea_field',
		];

		$data = [];
		foreach ( $allowed_fields as $field ) {
			$value = $request->get_param( $field );
			if ( $value !== null ) {
				$data[ $field ] = isset( $sanitizers[ $field ] ) ? call_user_func( $sanitizers[ $field ], (string) $value ) : $value;
			}
		}

		if ( isset( $data['status'] ) && ! in_array( $data['status'], self::STATUSES, true ) ) {
			return $this->error( 'invalid_param', sprintf( __( 'status must be one of: %s.', 'beyond-elysium' ), implode( ', ', self::STATUSES ) ), 400 );
		}

		// Promotes a quick NPC to a full one.
		if ( isset( $data['npc_detail'] ) && ! in_array( $data['npc_detail'], [ 'full', 'quick' ], true ) ) {
			return $this->error( 'invalid_param', __( 'npc_detail must be one of: full, quick.', 'beyond-elysium' ), 400 );
		}

		// Manager-only; an omitted field and an explicit unassign are different.
		if ( $is_manager && $request->has_param( 'wp_user_id' ) ) {
			$raw = $request->get_param( 'wp_user_id' );
			if ( $raw === null || $raw === '' || (int) $raw === 0 ) {
				$data['wp_user_id'] = null;
			} else {
				$user = get_userdata( (int) $raw );
				if ( ! $user ) {
					return $this->error( 'invalid_param', __( 'wp_user_id does not match a real WordPress user.', 'beyond-elysium' ), 400 );
				}
				$data['wp_user_id'] = (int) $raw;
			}
		}

		// Manager-only; handled like wp_user_id.
		if ( $is_manager && $request->has_param( 'pending_player_email' ) ) {
			$raw = trim( (string) $request->get_param( 'pending_player_email' ) );
			if ( $raw === '' ) {
				$data['pending_player_email'] = null;
			} elseif ( ! is_email( $raw ) ) {
				return $this->error( 'invalid_param', __( 'pending_player_email must be a valid email address.', 'beyond-elysium' ), 400 );
			} else {
				$data['pending_player_email'] = strtolower( sanitize_email( $raw ) );
			}
		}
		if ( isset( $data['wp_user_id'] ) && $data['wp_user_id'] !== null && ! $request->has_param( 'pending_player_email' ) ) {
			$data['pending_player_email'] = null;
		}

		// Uses whichever wp_user_id this request leaves in place, newly assigned or pre-existing.
		$effective_wp_user_id = array_key_exists( 'wp_user_id', $data ) ? $data['wp_user_id'] : $character->wp_user_id;
		if ( $effective_wp_user_id ) {
			unset( $data['player_name'] );
			// A new assignment in this request also clears any stale stored player_name.
			if ( array_key_exists( 'wp_user_id', $data ) && $data['wp_user_id'] !== null ) {
				$data['player_name'] = null;
			}
		}

		if ( isset( $data['start_date'] ) && ! self::is_valid_date( $data['start_date'] ) ) {
			return $this->error( 'invalid_param', __( 'start_date must be a valid date (YYYY-MM-DD).', 'beyond-elysium' ), 400 );
		}

		if ( ! empty( $data['image_id'] ) && get_post_type( (int) $data['image_id'] ) !== 'attachment' ) {
			return $this->error( 'invalid_param', __( 'image_id must be a real media attachment.', 'beyond-elysium' ), 400 );
		}

		if ( isset( $data['is_npc'] ) ) {
			$data['is_npc'] = $data['is_npc'] ? 1 : 0;
		}

		if ( Visits_Only::is_on( $game ) ) {
			if ( $character->is_npc && isset( $data['is_npc'] ) && ! $data['is_npc'] ) {
				return $this->error( 'visits_only_npc', __( 'A character of this chronicle stays an NPC. Only visitors are player characters here.', 'beyond-elysium' ), 400 );
			}
			if ( ! empty( $data['wp_user_id'] ) && ! Visits_Only::may_hold( $game, (int) $data['wp_user_id'] ) ) {
				return $this->error( 'visits_only_assignee', self::visits_only_assignee_message(), 400 );
			}
			if ( ! empty( $data['pending_player_email'] ) ) {
				return $this->error( 'visits_only_assignee', self::visits_only_assignee_message(), 400 );
			}
		}

		// Staff assignment for an NPC.
		if ( $is_manager && $character->is_npc && $request->has_param( 'assigned_to' ) ) {
			$raw = $request->get_param( 'assigned_to' );
			if ( $raw === null || $raw === '' || (int) $raw === 0 ) {
				$data['assigned_to'] = null;
			} else {
				$assignee = \BeyondElysium\Models\Game_Member::find( (int) $game->id, (int) $raw );
				if ( ! $assignee || ! in_array( $assignee->role, \BeyondElysium\Models\Game_Member::STAFF_ROLES, true ) ) {
					return $this->error( 'invalid_assignee', __( 'assigned_to must be a chronicle member with role hst, ast, or narrator.', 'beyond-elysium' ), 400 );
				}
				$data['assigned_to'] = (int) $raw;
			}
		}

		Character::update_header( (int) $request['id'], $data );

		// A pending email waits as the chronicle's invite for that address.
		if ( ! empty( $data['pending_player_email'] ) ) {
			\BeyondElysium\Services\Player_Invites::hold( $game, (string) $data['pending_player_email'], get_current_user_id() );
		}

		$updated = Character::find( (int) $request['id'] );
		if ( ! \BeyondElysium\Core\Authorization::can( 'be_manage_characters' ) ) {
			unset( $updated->rp_notes );
		}
		return $this->success( $updated );
	}

	/**
	 * Why a visits-only chronicle refuses a player on one of its characters.
	 */
	private static function visits_only_assignee_message(): string {
		return __( 'A character of this chronicle belongs to its Storytellers. Assign it to a Storyteller of this chronicle, or to no one.', 'beyond-elysium' );
	}

	/**
	 * Deletes a character.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function delete_item( $request ) {
		$game = $this->resolve_game( $request['game_slug'] );
		if ( is_wp_error( $game ) ) {
			return $game;
		}

		$character = Character::find( (int) $request['id'] );
		if ( ! $character ) {
			return $this->error( 'character_not_found', __( 'Character not found.', 'beyond-elysium' ), 404 );
		}

		if ( $character->owner_slug !== $request['game_slug'] ) {
			return $this->error( 'character_not_found', __( 'Character not found in this game.', 'beyond-elysium' ), 404 );
		}

		Character::delete( (int) $request['id'] );
		return $this->success( null, 204 );
	}

	/**
	 * Resolves a game by slug, returning a WP_Error if not found.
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

	/**
	 * Checks whether the current user can edit the given character.
	 *
	 * @param object $character
	 * @return bool
	 */
	protected function can_edit_character( $character ): bool {
		if ( \BeyondElysium\Core\Authorization::can( 'be_manage_characters' ) ) {
			return true;
		}
		// Player can edit only their own character.
		return (int) $character->wp_user_id === get_current_user_id();
	}

	/**
	 * Checks whether a value is a valid Y-m-d date string.
	 *
	 * @param mixed $value
	 * @return bool
	 */
	private static function is_valid_date( $value ): bool {
		if ( ! is_string( $value ) ) {
			return false;
		}
		$parsed = \DateTime::createFromFormat( 'Y-m-d', $value );
		return $parsed !== false && $parsed->format( 'Y-m-d' ) === $value;
	}

	/**
	 * Defines the query parameters accepted by the collection endpoint.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function get_collection_params(): array {
		return [
			'status'     => [
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			],
			'stack_slug' => [
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			],
			'is_npc'     => [
				'type' => 'boolean',
			],
			'search'     => [
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			],
			'uuid'       => [
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'description'       => 'Exact lookup by permanent character UUID.',
			],
			'orderby'    => [
				'type'    => 'string',
				'default' => 'name',
				'enum'    => [ 'name', 'status', 'created_at', 'updated_at', 'xp_earned', 'xp_unspent', 'stack_slug', 'player_name' ],
			],
			'order'      => [
				'type'    => 'string',
				'default' => 'ASC',
				'enum'    => [ 'ASC', 'DESC' ],
			],
			'page'       => [
				'type'    => 'integer',
				'default' => 1,
				'minimum' => 1,
			],
			'per_page'   => [
				'type'    => 'integer',
				'default' => 20,
				'minimum' => 1,
				'maximum' => 100,
			],
		];
	}
}
