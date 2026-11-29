<?php

namespace BeyondElysium\Models;

use BeyondElysium\Core\Notifications;
use BeyondElysium\Database\Manager;
use BeyondElysium\Database\Transaction;
use BeyondElysium\Services\Chronicle_Players;
use BeyondElysium\Services\Pool_Markers;
use BeyondElysium\Utils\Uuid;

defined( 'ABSPATH' ) || exit;

/**
 * Static data-access model for player and NPC characters.
 */
class Character {

	/**
	 * The full set of valid character statuses.
	 */
	const STATUSES = [ 'active', 'inactive', 'retired', 'dead', 'pending' ];

	/**
	 * Look up a single character by its primary key.
	 *
	 * @param int $id
	 * @return object|null
	 */
	public static function find( int $id ) {
		$row = Manager::get_row(
			'SELECT * FROM ' . Manager::table( 'characters' ) . ' WHERE id = %d',
			$id
		);
		return $row ? self::decode_sheet( $row ) : null;
	}

	/**
	 * Lock a character's row until the surrounding transaction ends.
	 *
	 * @param int $id
	 * @return void
	 */
	public static function lock( int $id ): void {
		Manager::get_var( 'SELECT id FROM ' . Manager::table( 'characters' ) . ' WHERE id = %d FOR UPDATE', $id );
	}

	/**
	 * Find a character by its permanent UUID.
	 *
	 * @param string $uuid Canonical 36-character UUID.
	 * @return object|null
	 */
	public static function find_by_uuid( string $uuid ) {
		if ( ! Uuid::is_valid( $uuid ) ) {
			return null;
		}

		$row = Manager::get_row(
			'SELECT * FROM ' . Manager::table( 'characters' ) . ' WHERE uuid = %s',
			strtolower( $uuid )
		);
		return $row ? self::decode_sheet( $row ) : null;
	}

	/**
	 * Return characters belonging to one game's chronicle.
	 *
	 * @param string              $game_slug
	 * @param array<string,mixed> $args Filters: status, stack_slug, is_npc, wp_user_id, search, per_page, offset, orderby, order.
	 * @return array<int,object>
	 */
	public static function all_for_game( string $game_slug, array $args = [] ): array {
		global $wpdb;
		$table = Manager::table( 'characters' );
		[ $where, $values ] = self::build_where( $game_slug, $args );

		$sql = 'SELECT * FROM ' . $table . ' WHERE ' . implode( ' AND ', $where );

		// Whitelisted sortable columns for the character list.
		$orderby = in_array( $args['orderby'] ?? 'name', [ 'name', 'status', 'created_at', 'updated_at', 'xp_earned', 'xp_unspent', 'stack_slug', 'player_name' ], true )
			? ( $args['orderby'] ?? 'name' )
			: 'name';
		$order   = strtoupper( $args['order'] ?? 'ASC' ) === 'DESC' ? 'DESC' : 'ASC';
		$sql    .= " ORDER BY {$orderby} {$order}";

		if ( isset( $args['per_page'] ) ) {
			$sql .= $wpdb->prepare( ' LIMIT %d OFFSET %d', (int) $args['per_page'], (int) ( $args['offset'] ?? 0 ) );
		}

		$sql  = $wpdb->prepare( $sql, $values );
		$rows = $wpdb->get_results( $sql ) ?: [];
		/** @var array<int,object> $decoded */
		$decoded = array_map( [ self::class, 'decode_sheet' ], $rows );
		return $decoded;
	}

	/**
	 * Count the characters belonging to one game's chronicle that match the given filters.
	 *
	 * @param string              $game_slug
	 * @param array<string,mixed> $args Same filters as all_for_game() (no pagination).
	 * @return int
	 */
	public static function count_for_game( string $game_slug, array $args = [] ): int {
		global $wpdb;
		$table = Manager::table( 'characters' );
		[ $where, $values ] = self::build_where( $game_slug, $args );

		$sql = 'SELECT COUNT(*) FROM ' . $table . ' WHERE ' . implode( ' AND ', $where );
		$sql = $wpdb->prepare( $sql, $values );
		return (int) $wpdb->get_var( $sql );
	}

	/**
	 * The shared WHERE-clause builder behind `all_for_game()` and `count_for_game()`.
	 *
	 * @param string              $game_slug
	 * @param array<string,mixed> $args
	 * @return array{0: string[], 1: array<int,mixed>} `[$where_clauses, $bind_values]`.
	 */
	private static function build_where( string $game_slug, array $args ): array {
		global $wpdb;
		$where  = [ "owner_type = 'chronicle'", 'owner_slug = %s' ];
		$values = [ $game_slug ];

		if ( ! empty( $args['status'] ) ) {
			$where[]  = 'status = %s';
			$values[] = $args['status'];
		}

		if ( ! empty( $args['stack_slug'] ) ) {
			$where[]  = 'stack_slug = %s';
			$values[] = $args['stack_slug'];
		}

		if ( isset( $args['is_npc'] ) && $args['is_npc'] !== '' ) {
			$where[]  = 'is_npc = %d';
			$values[] = (int) $args['is_npc'];
		}

		if ( ! empty( $args['wp_user_id'] ) ) {
			$where[]  = 'wp_user_id = %d';
			$values[] = (int) $args['wp_user_id'];
		}

		if ( ! empty( $args['search'] ) ) {
			$where[]  = 'name LIKE %s';
			$values[] = '%' . $wpdb->esc_like( $args['search'] ) . '%';
		}

		return [ $where, $values ];
	}

	/**
	 * Count every character of one creature type, in any chronicle.
	 *
	 * @param string $stack_slug
	 * @return int
	 */
	public static function count_for_stack( string $stack_slug ): int {
		global $wpdb;
		$table = Manager::table( 'characters' );
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE stack_slug = %s", $stack_slug ) );
	}

	/**
	 * Return character counts grouped by stack_slug for one game.
	 *
	 * @param string $game_slug
	 * @return array<string,int> stack_slug => count
	 */
	public static function counts_by_stack_for_game( string $game_slug ): array {
		global $wpdb;
		$table = Manager::table( 'characters' );
		$sql   = $wpdb->prepare(
			"SELECT stack_slug, COUNT(*) as total FROM {$table} WHERE owner_type = 'chronicle' AND owner_slug = %s GROUP BY stack_slug",
			$game_slug
		);
		$rows  = $wpdb->get_results( $sql ) ?: [];

		$counts = [];
		foreach ( $rows as $row ) {
			$counts[ $row->stack_slug ] = (int) $row->total;
		}
		return $counts;
	}

	/**
	 * Return character counts grouped by status for one game.
	 *
	 * @param string $game_slug
	 * @return array<string,int> status => count
	 */
	public static function counts_by_status_for_game( string $game_slug ): array {
		global $wpdb;
		$table = Manager::table( 'characters' );
		$sql   = $wpdb->prepare(
			"SELECT status, COUNT(*) as total FROM {$table} WHERE owner_type = 'chronicle' AND owner_slug = %s GROUP BY status",
			$game_slug
		);
		$rows  = $wpdb->get_results( $sql ) ?: [];

		$counts = [];
		foreach ( $rows as $row ) {
			$counts[ $row->status ] = (int) $row->total;
		}
		return $counts;
	}

	/**
	 * Insert a new character row.
	 *
	 * @param array<string,mixed> $data Character data.
	 * @return int Insert ID, or 0 on failure.
	 */
	public static function create( array $data ): int {
		$allowed = [
			'name', 'stack_slug', 'owner_type', 'owner_slug',
			'wp_user_id', 'player_name', 'pending_player_email', 'status', 'is_npc',
			'narrator', 'start_date', 'biography', 'notes',
			'rp_notes', 'sheet_data', 'image_id', 'npc_detail',
		];

		$insert = [];
		foreach ( $allowed as $field ) {
			if ( array_key_exists( $field, $data ) ) {
				$insert[ $field ] = $data[ $field ];
			}
		}

		// Defaults.
		$insert['status']     = $insert['status'] ?? 'active';
		$insert['is_npc']     = isset( $insert['is_npc'] ) ? (int) $insert['is_npc'] : 0;
		$insert['owner_type'] = $insert['owner_type'] ?? 'chronicle';
		// Meaningful only on an NPC.
		$insert['npc_detail'] = in_array( $insert['npc_detail'] ?? null, [ 'full', 'quick' ], true ) ? $insert['npc_detail'] : 'full';

		if ( ! isset( $data['uuid'] ) || ! Uuid::is_valid( (string) $data['uuid'] ) ) {
			$insert['uuid'] = Uuid::v7();
		} else {
			$insert['uuid'] = strtolower( (string) $data['uuid'] );
		}

		// JSON-encode sheet_data if array.
		if ( isset( $insert['sheet_data'] ) && is_array( $insert['sheet_data'] ) ) {
			$insert['sheet_data'] = wp_json_encode( $insert['sheet_data'] );
		} elseif ( ! isset( $insert['sheet_data'] ) ) {
			$insert['sheet_data'] = '{}';
		}

		$insert['created_by'] = get_current_user_id();
		$insert['created_at'] = current_time( 'mysql' );
		$insert['updated_at'] = current_time( 'mysql' );

		$unit = Transaction::begin( 'be_character_create' );
		$id   = Manager::insert( 'characters', $insert );
		if ( ! $id ) {
			Transaction::rollback( $unit );
			return 0;
		}

		// Auto-create initial snapshot.
		Snapshot::create( (int) $id, null );

		// A join request (`await_approval`) grants membership only when a Storyteller activates it (update_header()).
		if ( $insert['owner_type'] === 'chronicle' && ! empty( $insert['wp_user_id'] ) && empty( $data['await_approval'] ) ) {
			self::ensure_player_membership( (string) $insert['owner_slug'], (int) $insert['wp_user_id'] );
		}

		$in_chronicle = $insert['owner_type'] === 'chronicle' && Game::find_by_slug( (string) ( $insert['owner_slug'] ?? '' ) );
		if ( $in_chronicle && self::ensure_plot( (int) $id ) === null ) {
			Transaction::rollback( $unit );
			return 0;
		}

		Transaction::commit( $unit );
		return (int) $id;
	}

	/**
	 * The title a character's own plot is made with: `<name> [id] Plot`.
	 *
	 * @param string $name
	 * @param int    $id
	 * @return string
	 */
	public static function plot_title( string $name, int $id ): string {
		return sprintf( '%s [%d] Plot', $name, $id );
	}

	/**
	 * A plot's title as a person reads it: a character's own plot reads "<name>'s plot" without its stored id, and
	 * any other title reads as written.
	 *
	 * @param string $title
	 * @return string
	 */
	public static function plot_display_title( string $title ): string {
		if ( ! preg_match( '/^(.+) \[\d+\] Plot$/', $title, $own ) ) {
			return $title;
		}
		/* translators: %s: a character's name, shown as the title of that character's own plot */
		return sprintf( __( "%s's plot", 'beyond-elysium' ), $own[1] );
	}

	/**
	 * A character's own plot: linked to it as its actor.
	 *
	 * @param int $id
	 * @return int|null
	 */
	public static function plot_id( int $id ): ?int {
		// 'apr_actor' is Services\Action_Allocator::ACTOR_LABEL.
		$plot_id = Manager::get_var(
			'SELECT p.id FROM ' . Manager::table( 'plots' ) . ' p
			 INNER JOIN ' . Manager::table( 'connections' ) . " c ON c.source_type = 'plot' AND c.source_id = p.id
			 WHERE c.target_type = 'character' AND c.target_id = %d AND c.label = %s AND p.game_date IS NULL
			 ORDER BY p.id ASC LIMIT 1",
			$id,
			'apr_actor'
		);
		return $plot_id ? (int) $plot_id : null;
	}

	/**
	 * A character's own plot, made now if it has none.
	 *
	 * @param int $id
	 * @return int|null Null for a character outside any existing chronicle, or when the plot couldn't be written - nothing is kept then.
	 */
	public static function ensure_plot( int $id ): ?int {
		$unit = Transaction::begin( 'be_character_plot' );
		self::lock( $id );

		$existing = self::plot_id( $id );
		if ( $existing !== null ) {
			Transaction::commit( $unit );
			return $existing;
		}

		$character = Manager::get_row( 'SELECT name, owner_type, owner_slug FROM ' . Manager::table( 'characters' ) . ' WHERE id = %d', $id );
		$game      = $character && $character->owner_type === 'chronicle' ? Game::find_by_slug( (string) $character->owner_slug ) : null;
		if ( ! $character || ! $game ) {
			Transaction::rollback( $unit );
			return null;
		}

		$plot_id = Plot::create( [
			'game_id'      => (int) $game->id,
			'title'        => self::plot_title( (string) $character->name, $id ),
			'initiated_by' => 'st',
			'created_by'   => get_current_user_id(),
			'audience'     => 'restricted',
		] );
		$linked  = $plot_id && Connection::create( [
			'game_id'     => (int) $game->id,
			'source_type' => 'plot',
			'source_id'   => (int) $plot_id,
			'target_type' => 'character',
			'target_id'   => $id,
			'label'       => 'apr_actor',
			'created_by'  => get_current_user_id(),
		] );
		if ( ! $linked ) {
			Transaction::rollback( $unit );
			return null;
		}

		Transaction::commit( $unit );
		return (int) $plot_id;
	}

	/**
	 * Grant a WordPress user at least player membership in the chronicle that owns a character.
	 *
	 * @param string $owner_slug
	 * @param int    $wp_user_id
	 * @return void
	 */
	private static function ensure_player_membership( string $owner_slug, int $wp_user_id ): void {
		$game = Game::find_by_slug( $owner_slug );
		if ( $game ) {
			Chronicle_Players::add( $game, $wp_user_id );
		}
	}

	/**
	 * Closes this account's waiting join request on this chronicle, tied to the character just activated, and emails
	 * it was approved.
	 *
	 * @param string $owner_slug
	 * @param int    $wp_user_id
	 * @param int    $character_id
	 * @return void
	 */
	private static function close_join_request( string $owner_slug, int $wp_user_id, int $character_id ): void {
		$game = Game::find_by_slug( $owner_slug );
		if ( ! $game ) {
			return;
		}
		$waiting = Join_Request::find_waiting( (int) $game->id, $wp_user_id );
		if ( ! $waiting || (int) ( $waiting->character_id ?? 0 ) !== $character_id ) {
			return;
		}
		Join_Request::approve( (int) $waiting->id, get_current_user_id() );
		Notifications::join_answered( $game, $waiting, true, null );
	}

	/**
	 * Update a character's header fields.
	 *
	 * @param int                 $id
	 * @param array<string,mixed> $data Fields to update.
	 * @return bool
	 */
	public static function update_header( int $id, array $data ): bool {
		// 'uuid' is not editable: it is assigned once at creation and never changes.
		$allowed = [
			'name', 'status', 'biography', 'notes', 'rp_notes',
			'narrator', 'player_name', 'start_date', 'is_npc', 'image_id', 'wp_user_id',
			'pending_player_email', 'assigned_to', 'npc_detail',
			'public_name', 'public_description', 'public_image_id', 'profile_audience', 'profile_audience_rules',
			'profile_show_player',
		];

		$update = [];
		foreach ( $allowed as $field ) {
			if ( array_key_exists( $field, $data ) ) {
				$update[ $field ] = $data[ $field ];
			}
		}

		if ( array_key_exists( 'assigned_to', $update ) ) {
			$update['assigned_to'] = ! empty( $update['assigned_to'] ) ? (int) $update['assigned_to'] : null;
		}
		if ( array_key_exists( 'npc_detail', $update ) && ! in_array( $update['npc_detail'], [ 'full', 'quick' ], true ) ) {
			return false;
		}
		if ( array_key_exists( 'public_image_id', $update ) ) {
			$update['public_image_id'] = ! empty( $update['public_image_id'] ) ? (int) $update['public_image_id'] : null;
		}
		if ( array_key_exists( 'profile_audience_rules', $update ) ) {
			$update['profile_audience_rules'] = self::encode_json_field( $update['profile_audience_rules'] );
			if ( $update['profile_audience_rules'] === false ) {
				return false;
			}
		}

		if ( empty( $update ) ) {
			return false;
		}

		$old_name = array_key_exists( 'name', $update )
			? Manager::get_var( 'SELECT name FROM ' . Manager::table( 'characters' ) . ' WHERE id = %d', $id )
			: null;

		$update['updated_at'] = current_time( 'mysql' );
		$result               = Manager::update( 'characters', $update, [ 'id' => $id ] );

		if ( $result !== false && $old_name !== null && (string) $old_name !== (string) $update['name'] ) {
			$plot_id = self::plot_id( $id );
			$plot    = $plot_id ? Plot::find( $plot_id ) : null;
			if ( $plot && $plot->title === self::plot_title( (string) $old_name, $id ) ) {
				Plot::update( (int) $plot_id, [ 'title' => self::plot_title( (string) $update['name'], $id ) ] );
			}
			do_action( 'be_character_changed', $id, 'name' );
		}

		if ( $result !== false && ! empty( $update['wp_user_id'] ) ) {
			// Looks up just owner_slug.
			$owner_slug = Manager::get_var(
				'SELECT owner_slug FROM ' . Manager::table( 'characters' ) . ' WHERE id = %d AND owner_type = %s',
				$id,
				'chronicle'
			);
			if ( $owner_slug ) {
				self::ensure_player_membership( (string) $owner_slug, (int) $update['wp_user_id'] );
			}
		}

		// Activating a character approves its player's join request, if it was one.
		if ( $result !== false && ( $update['status'] ?? null ) === 'active' ) {
			$owner = (array) Manager::get_row(
				'SELECT owner_slug, wp_user_id FROM ' . Manager::table( 'characters' ) . ' WHERE id = %d AND owner_type = %s',
				$id,
				'chronicle'
			);
			if ( ! empty( $owner['wp_user_id'] ) ) {
				self::ensure_player_membership( (string) $owner['owner_slug'], (int) $owner['wp_user_id'] );
				self::close_join_request( (string) $owner['owner_slug'], (int) $owner['wp_user_id'], $id );
			}
		}

		return $result !== false;
	}

	/**
	 * Links a character to its record in the Archivist Toolkit by that record's uuid, or unlinks it with null.
	 */
	public static function set_oat_link( int $id, ?string $uuid ): bool {
		return Manager::update( 'characters', [ 'oat_character_uuid' => $uuid ], [ 'id' => $id ] ) !== false;
	}

	/**
	 * Replace a character's sheet_data column with a new JSON-encoded payload.
	 *
	 * @param int                 $id
	 * @param array<string,mixed> $sheet_data
	 * @return bool
	 */
	public static function update_sheet_data( int $id, array $sheet_data ): bool {
		$update = [
			'sheet_data' => wp_json_encode( $sheet_data ),
			'updated_at' => current_time( 'mysql' ),
		];
		$result = Manager::update( 'characters', $update, [ 'id' => $id ] );
		if ( $result !== false ) {
			do_action( 'be_character_changed', $id, 'sheet_data' );
		}
		return $result !== false;
	}

	/**
	 * Resets one held resource pool's temporary rating back to its permanent one.
	 *
	 * @param int    $id
	 * @param string $block_slug
	 * @param string $pool_name
	 * @return bool False only when the character itself does not exist.
	 */
	public static function reset_pool_to_permanent( int $id, string $block_slug, string $pool_name ): bool {
		$character = self::find( $id );
		if ( ! $character ) {
			return false;
		}

		$sheet_data = $character->sheet_data;
		$pool       = $sheet_data[ $block_slug ][ $pool_name ] ?? null;

		if ( ! is_array( $pool ) || ! array_key_exists( 'permanent', $pool ) ) {
			return true;
		}

		$sheet_data[ $block_slug ][ $pool_name ]['temporary'] = $pool['permanent'];
		return self::update_sheet_data( $id, $sheet_data );
	}

	/**
	 * Writes a new temporary rating onto one held resource pool, leaving its permanent rating untouched.
	 *
	 * @param int    $id
	 * @param string $block_slug
	 * @param string $pool_name
	 * @param int|float $value
	 * @return bool False when the character does not exist, or does not hold that pool.
	 */
	public static function set_pool_temporary( int $id, string $block_slug, string $pool_name, int|float $value ): bool {
		$character = self::find( $id );
		if ( ! $character ) {
			return false;
		}

		$sheet_data = $character->sheet_data;
		$pool       = $sheet_data[ $block_slug ][ $pool_name ] ?? null;
		if ( ! is_array( $pool ) || ! array_key_exists( 'permanent', $pool ) ) {
			return false;
		}

		$sheet_data[ $block_slug ][ $pool_name ]['temporary'] = $value;
		return self::update_sheet_data( $id, $sheet_data );
	}

	/**
	 * Writes both ratings onto one held resource pool.
	 *
	 * @param int    $id
	 * @param string $block_slug
	 * @param string $pool_name
	 * @param int    $permanent
	 * @param int    $temporary
	 * @return bool False when the character does not exist, or does not hold that pool.
	 */
	public static function set_pool_ratings( int $id, string $block_slug, string $pool_name, int $permanent, int $temporary ): bool {
		$character = self::find( $id );
		if ( ! $character ) {
			return false;
		}

		$sheet_data = $character->sheet_data;
		$pool       = $sheet_data[ $block_slug ][ $pool_name ] ?? null;
		if ( ! is_array( $pool ) || ! array_key_exists( 'permanent', $pool ) ) {
			return false;
		}

		$sheet_data[ $block_slug ][ $pool_name ]['permanent'] = $permanent;
		$sheet_data[ $block_slug ][ $pool_name ]['temporary'] = $temporary;
		return self::update_sheet_data( $id, $sheet_data );
	}

	/**
	 * Resets every resource pool a character holds back to its permanent rating, found directly on sheet_data - a
	 * pool is any `{permanent, temporary}` pair, wherever it is held. A pool with no temporary points and a pool
	 * whose temporary points build up are left as they are.
	 *
	 * @param int $id
	 * @return bool False only when the character itself does not exist.
	 */
	public static function reset_all_pools_to_permanent( int $id ): bool {
		$character = self::find( $id );
		if ( ! $character ) {
			return false;
		}

		$kept = Pool_Markers::for_character( $character );
		foreach ( (array) $character->sheet_data as $block_slug => $block ) {
			if ( ! is_array( $block ) ) {
				continue;
			}
			foreach ( $block as $pool_name => $pool ) {
				if ( isset( $kept[ $block_slug ][ $pool_name ] ) ) {
					continue;
				}
				if ( is_array( $pool ) && array_key_exists( 'permanent', $pool ) && array_key_exists( 'temporary', $pool ) ) {
					self::reset_pool_to_permanent( $id, (string) $block_slug, (string) $pool_name );
				}
			}
		}
		return true;
	}

	/**
	 * Reads a character's current wound counts by type, each zero when never recorded.
	 *
	 * @param int $id
	 * @return array{bashing:int,lethal:int,aggravated:int}|null Null when the character does not exist.
	 */
	public static function wound_state( int $id ): ?array {
		$character = self::find( $id );
		if ( ! $character ) {
			return null;
		}

		$state = $character->sheet_data['_wound_state'] ?? [];
		$state = is_array( $state ) ? $state : [];
		return [
			'bashing'    => (int) ( $state['bashing'] ?? 0 ),
			'lethal'     => (int) ( $state['lethal'] ?? 0 ),
			'aggravated' => (int) ( $state['aggravated'] ?? 0 ),
		];
	}

	/**
	 * Writes a character's wound count for one damage type, leaving the other two untouched.
	 *
	 * @param int    $id
	 * @param string $type  bashing, lethal or aggravated.
	 * @param int    $value
	 * @return bool False only when the character itself does not exist.
	 */
	public static function set_wound( int $id, string $type, int $value ): bool {
		$character = self::find( $id );
		if ( ! $character ) {
			return false;
		}

		$sheet_data                          = $character->sheet_data;
		$sheet_data['_wound_state'][ $type ] = $value;
		return self::update_sheet_data( $id, $sheet_data );
	}

	/**
	 * Reads a character's night losses: bid Traits lost and Ability levels expended since the last session close.
	 *
	 * @param int $id
	 * @return array{lost_traits:array<int,array<string,mixed>>,expended_abilities:array<int,array<string,mixed>>}|null
	 *         Null when the character does not exist.
	 */
	public static function night_losses( int $id ): ?array {
		$character = self::find( $id );
		if ( ! $character ) {
			return null;
		}

		$state = $character->sheet_data['_night_losses'] ?? [];
		$state = is_array( $state ) ? $state : [];
		return [
			'lost_traits'        => is_array( $state['lost_traits'] ?? null ) ? $state['lost_traits'] : [],
			'expended_abilities' => is_array( $state['expended_abilities'] ?? null ) ? $state['expended_abilities'] : [],
		];
	}

	/**
	 * Appends one entry to a character's night losses.
	 *
	 * @param int                 $id
	 * @param string              $kind  trait or ability.
	 * @param array<string,mixed> $entry
	 * @return bool False only when the character itself does not exist.
	 */
	public static function append_night_loss( int $id, string $kind, array $entry ): bool {
		$character = self::find( $id );
		$losses    = self::night_losses( $id );
		if ( ! $character || $losses === null ) {
			return false;
		}

		$key              = $kind === 'ability' ? 'expended_abilities' : 'lost_traits';
		$losses[ $key ][] = $entry;

		$sheet_data                  = $character->sheet_data;
		$sheet_data['_night_losses'] = $losses;
		return self::update_sheet_data( $id, $sheet_data );
	}

	/**
	 * Takes back the latest loss of one name in one block: a lost Trait's latest entry goes, an expended Ability gives back
	 * one level (its entry goes when that was its last). Names are matched without regard to case or spacing.
	 *
	 * @param int    $id
	 * @param string $kind       trait or ability.
	 * @param string $block_slug
	 * @param string $name
	 * @return bool False when the character does not exist or nothing matched.
	 */
	public static function remove_night_loss( int $id, string $kind, string $block_slug, string $name ): bool {
		$character = self::find( $id );
		$losses    = self::night_losses( $id );
		if ( ! $character || $losses === null ) {
			return false;
		}

		$key     = $kind === 'ability' ? 'expended_abilities' : 'lost_traits';
		$wanted  = self::fold_name( $name );
		$entries = $losses[ $key ];
		for ( $at = count( $entries ) - 1; $at >= 0; $at-- ) {
			$entry = $entries[ $at ];
			if ( ! is_array( $entry ) || ( $entry['block_slug'] ?? '' ) !== $block_slug || self::fold_name( (string) ( $entry['name'] ?? '' ) ) !== $wanted ) {
				continue;
			}
			$levels = $kind === 'ability' ? max( 1, (int) ( $entry['levels'] ?? 1 ) ) : 1;
			if ( $levels > 1 ) {
				$entries[ $at ]['levels'] = $levels - 1;
			} else {
				array_splice( $entries, $at, 1 );
			}
			$losses[ $key ]              = array_values( $entries );
			$sheet_data                  = $character->sheet_data;
			$sheet_data['_night_losses'] = $losses;
			return self::update_sheet_data( $id, $sheet_data );
		}
		return false;
	}

	/**
	 * How many points a sheet holds of one name in one block (a list's count, one when it has none), and how many of
	 * them are already lost or expended tonight.
	 *
	 * @param int    $id
	 * @param string $kind
	 * @param string $block_slug
	 * @param string $name
	 * @return array{held:int,spent:int}|null Null when the character does not exist.
	 */
	public static function night_points( int $id, string $kind, string $block_slug, string $name ): ?array {
		$character = self::find( $id );
		$losses    = self::night_losses( $id );
		if ( ! $character || $losses === null ) {
			return null;
		}

		$wanted = self::fold_name( $name );
		$held   = 0;
		foreach ( (array) ( $character->sheet_data[ $block_slug ] ?? [] ) as $row ) {
			if ( is_array( $row ) && self::fold_name( (string) ( $row['name'] ?? '' ) ) === $wanted ) {
				$count = $row['count'] ?? null;
				$held += is_numeric( $count ) ? max( 0, (int) $count ) : 1;
			}
		}

		$spent = 0;
		$key   = $kind === 'ability' ? 'expended_abilities' : 'lost_traits';
		foreach ( $losses[ $key ] as $entry ) {
			if ( is_array( $entry ) && ( $entry['block_slug'] ?? '' ) === $block_slug && self::fold_name( (string) ( $entry['name'] ?? '' ) ) === $wanted ) {
				$spent += $kind === 'ability' ? max( 1, (int) ( $entry['levels'] ?? 1 ) ) : 1;
			}
		}

		return [ 'held' => $held, 'spent' => $spent ];
	}

	private static function fold_name( string $name ): string {
		return mb_strtolower( trim( $name ) );
	}

	/**
	 * Clears a character's night losses entirely.
	 *
	 * @param int $id
	 * @return bool False only when the character itself does not exist.
	 */
	public static function clear_night_losses( int $id ): bool {
		$character = self::find( $id );
		if ( ! $character ) {
			return false;
		}

		$sheet_data                  = $character->sheet_data;
		$sheet_data['_night_losses'] = [ 'lost_traits' => [], 'expended_abilities' => [] ];
		return self::update_sheet_data( $id, $sheet_data );
	}

	/**
	 * Sets the same status on a batch of characters at once.
	 *
	 * @param int[]  $ids
	 * @param string $status     Validated by the caller against `self::STATUSES`.
	 * @param string $game_slug
	 * @return array<int,array{id:int,success:bool,error?:string}>
	 */
	public static function bulk_update_status( array $ids, string $status, string $game_slug ): array {
		$results = [];
		foreach ( $ids as $id ) {
			$id        = (int) $id;
			$character = self::find( $id );
			if ( ! $character || $character->owner_slug !== $game_slug ) {
				$results[] = [ 'id' => $id, 'success' => false, 'error' => 'not_found' ];
				continue;
			}
			$results[] = [ 'id' => $id, 'success' => self::update_header( $id, [ 'status' => $status ] ) ];
		}
		return $results;
	}

	/**
	 * Atomically adjust a character's XP counters. xp_earned is floored at zero.
	 *
	 * @param int $id
	 * @param int $earned_delta  Delta for xp_earned (can be negative for adjustments).
	 * @param int $unspent_delta Delta for xp_unspent (can be negative when spending).
	 * @return bool
	 */
	public static function update_xp( int $id, int $earned_delta, int $unspent_delta ): bool {
		global $wpdb;
		$table  = Manager::table( 'characters' );
		$result = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table} SET xp_earned = GREATEST(0, CAST(xp_earned AS SIGNED) + %d), xp_unspent = CAST(xp_unspent AS SIGNED) + %d, updated_at = %s WHERE id = %d",
				$earned_delta,
				$unspent_delta,
				current_time( 'mysql' ),
				$id
			)
		);
		if ( $result !== false ) {
			do_action( 'be_character_changed', $id, 'xp' );
		}
		return $result !== false;
	}

	/**
	 * Delete a character by ID, cascading to everything that references it.
	 *
	 * @param int $id
	 * @return bool
	 */
	public static function delete( int $id ): bool {
		$savepoint = Transaction::begin( 'be_character_delete' );

		$character = self::find( $id );
		if ( $character ) {
			self::delete_allocation_plots( $id );
			self::close_transfers( $character );
		}

		Connection::delete_for_entity( 'character', $id );
		Attachment::delete_for_entity( 'character', $id );
		Change::delete_for_character( $id );
		Snapshot::delete_for_character( $id );
		Sheet_Style::delete_for_character( $id );
		$result = Manager::delete( 'characters', [ 'id' => $id ] );

		if ( $result === false ) {
			Transaction::rollback( $savepoint );
			return false;
		}

		Transaction::commit( $savepoint );
		return true;
	}

	/**
	 * Deletes every action allocation plot a character is the actor of.
	 *
	 * @param int $id
	 */
	private static function delete_allocation_plots( int $id ): void {
		global $wpdb;
		$connections = Manager::table( 'connections' );
		// 'apr_actor' is Services\Action_Allocator::ACTOR_LABEL.
		$plot_ids = $wpdb->get_col( $wpdb->prepare(
			"SELECT source_id FROM {$connections}
			 WHERE source_type = 'plot' AND target_type = 'character' AND target_id = %d AND label = %s",
			$id,
			'apr_actor'
		) );
		foreach ( array_unique( array_map( 'intval', $plot_ids ) ) as $plot_id ) {
			Plot::delete( $plot_id );
		}
	}

	/**
	 * Closes every visit still open for a character being deleted, both directions - one can be open per host.
	 *
	 * @param object $character
	 */
	private static function close_transfers( object $character ): void {
		foreach ( Transfer::open_visits_for_character( (string) $character->uuid ) as $visit ) {
			if ( $visit->direction === 'outbound' && $visit->home_slug === $character->owner_slug ) {
				if ( $visit->state === 'offered' ) {
					Transfer::transition( (int) $visit->id, 'declined' );
					if ( ! empty( $visit->attestation_id ) ) {
						Attestation::revoke( (int) $visit->attestation_id );
					}
				} elseif ( $visit->state === 'visiting' ) {
					Transfer::transition( (int) $visit->id, 'released' );
				}
			} elseif ( $visit->direction === 'inbound' && (int) $visit->character_id === (int) $character->id && $visit->state === 'visiting' ) {
				Transfer::transition( (int) $visit->id, 'ended' );
			}
		}
	}

	/**
	 * Find a character by exact name within one game.
	 *
	 * @param string $name
	 * @param string $game_slug
	 * @return object|null
	 */
	public static function find_by_name_in_game( string $name, string $game_slug ) {
		$row = Manager::get_row(
			"SELECT * FROM " . Manager::table( 'characters' ) . "
			 WHERE owner_type = 'chronicle' AND owner_slug = %s AND name = %s
			 ORDER BY id ASC LIMIT 1",
			$game_slug,
			$name
		);
		return $row ? self::decode_sheet( $row ) : null;
	}

	/**
	 * Return every character owned by a specific WordPress user within one game.
	 *
	 * @param int    $wp_user_id
	 * @param string $game_slug
	 * @return array<int,object>
	 */
	public static function find_for_user( int $wp_user_id, string $game_slug ): array {
		global $wpdb;
		$table = Manager::table( 'characters' );
		$sql   = $wpdb->prepare(
			"SELECT * FROM {$table} WHERE wp_user_id = %d AND owner_slug = %s ORDER BY name ASC",
			$wp_user_id,
			$game_slug
		);
		$rows  = $wpdb->get_results( $sql ) ?: [];
		/** @var array<int,object> $decoded */
		$decoded = array_map( [ self::class, 'decode_sheet' ], $rows );
		return $decoded;
	}

	/**
	 * Decode a row's sheet_data JSON field into an array in place, and cast is_npc to a real boolean.
	 *
	 * @template T of object|null
	 * @param T $row Row from the database, or null when the query found nothing.
	 * @return T The same row, or null when null was passed in.
	 */
	private static function decode_sheet( $row ) {
		if ( $row && isset( $row->sheet_data ) && is_string( $row->sheet_data ) ) {
			$row->sheet_data = json_decode( $row->sheet_data, true );
			if ( $row->sheet_data === null ) {
				$row->sheet_data = [];
			}
		}
		if ( $row && isset( $row->is_npc ) ) {
			$row->is_npc = (bool) $row->is_npc;
		}
		if ( $row && isset( $row->profile_show_player ) ) {
			$row->profile_show_player = (bool) $row->profile_show_player;
		}
		if ( $row && property_exists( $row, 'profile_audience_rules' ) && is_string( $row->profile_audience_rules ) ) {
			$decoded = json_decode( $row->profile_audience_rules, true );
			if ( json_last_error() !== JSON_ERROR_NONE ) {
				error_log( sprintf( 'Beyond Elysium: character id %d has corrupt profile_audience_rules JSON; treating as null.', (int) ( $row->id ?? 0 ) ) );
				$decoded = null;
			}
			$row->profile_audience_rules = $decoded;
		}
		return $row;
	}

	/**
	 * Encode a value for a JSON column, matching Plot::encode_json_field()'s exact contract: null stays null, an array or
	 * object is JSON-encoded, anything else is cast to string.
	 *
	 * @param mixed $value
	 * @return string|null|false False when wp_json_encode() itself cannot encode the value.
	 */
	private static function encode_json_field( $value ) {
		if ( $value === null ) {
			return null;
		}
		if ( is_array( $value ) || is_object( $value ) ) {
			return wp_json_encode( $value );
		}
		return (string) $value;
	}
}
