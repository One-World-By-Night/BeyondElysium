<?php

namespace BeyondElysium\Tests\Thread;

use BeyondElysium\Database\Schema;
use BeyondElysium\Models\Game;
use BeyondElysium\Models\Game_Member;
use BeyondElysium\Models\Game_Member_Log;
use WP_REST_Request;
use WP_UnitTestCase;

/**
 * The seat log: every chronicle role a member is given, changed or loses is recorded with who did it and when, goes with
 * the chronicle's content, and is read by an administrator through the member list's log route.
 */
class GameMemberLogThreadTest extends WP_UnitTestCase {

	private object $game;
	private int $admin_id;
	private int $member_id;

	public function setUp(): void {
		parent::setUp();
		do_action( 'rest_api_init' );

		$this->game      = $this->make_game( 'Seat Log Game' );
		$this->admin_id  = self::factory()->user->create( [ 'role' => 'administrator', 'display_name' => 'Seat Admin' ] );
		$this->member_id = self::factory()->user->create( [ 'role' => 'subscriber', 'display_name' => 'Seat Member' ] );
		wp_set_current_user( $this->admin_id );
	}

	private function make_game( string $name ): object {
		$slug = 'thread-seat-log-' . wp_generate_password( 8, false, false );
		Game::create( [ 'name' => $name, 'slug' => strtolower( $slug ) ] );
		return Game::find_by_slug( strtolower( $slug ) );
	}

	/**
	 * @return array<int,object>
	 */
	private function rows( ?object $game = null ): array {
		return Game_Member_Log::for_game( (int) ( $game ?? $this->game )->id, 50 );
	}

	private function get_log( string $slug ) {
		return rest_get_server()->dispatch( new WP_REST_Request( 'GET', "/be/v1/{$slug}/members/log" ) );
	}

	public function test_the_log_table_is_registered(): void {
		$this->assertContains( 'game_member_log', Schema::TABLES );
		$this->assertSame( [], array_intersect( [ 'game_member_log' ], Schema::missing_tables() ) );
	}

	public function test_adding_a_seat_is_recorded_with_who_did_it(): void {
		Game_Member::set_role( (int) $this->game->id, $this->member_id, 'ast' );

		$rows = $this->rows();
		$this->assertCount( 1, $rows );
		$this->assertSame( $this->member_id, (int) $rows[0]->wp_user_id );
		$this->assertSame( '', $rows[0]->old_role );
		$this->assertSame( 'ast', $rows[0]->new_role );
		$this->assertSame( $this->admin_id, (int) $rows[0]->changed_by );
		$this->assertNotEmpty( $rows[0]->created_at );
	}

	public function test_changing_a_role_records_the_old_and_the_new_role_newest_first(): void {
		Game_Member::set_role( (int) $this->game->id, $this->member_id, 'ast' );
		Game_Member::set_role( (int) $this->game->id, $this->member_id, 'hst' );

		$rows = $this->rows();
		$this->assertCount( 2, $rows );
		$this->assertSame( [ 'ast', 'hst' ], [ $rows[0]->old_role, $rows[0]->new_role ] );
		$this->assertSame( [ '', 'ast' ], [ $rows[1]->old_role, $rows[1]->new_role ] );
	}

	public function test_setting_the_role_a_member_already_holds_records_nothing(): void {
		Game_Member::set_role( (int) $this->game->id, $this->member_id, 'ast' );
		Game_Member::set_role( (int) $this->game->id, $this->member_id, 'ast' );

		$this->assertCount( 1, $this->rows() );
	}

	public function test_ensure_player_is_recorded_only_when_it_adds_the_seat(): void {
		Game_Member::ensure_player( (int) $this->game->id, $this->member_id );
		Game_Member::ensure_player( (int) $this->game->id, $this->member_id );

		$rows = $this->rows();
		$this->assertCount( 1, $rows );
		$this->assertSame( [ '', 'player' ], [ $rows[0]->old_role, $rows[0]->new_role ] );

		$other = self::factory()->user->create( [ 'role' => 'subscriber' ] );
		Game_Member::set_role( (int) $this->game->id, $other, 'hst' );
		Game_Member::ensure_player( (int) $this->game->id, $other );
		$this->assertCount( 2, $this->rows(), 'a member who already holds a seat is not recorded again' );
	}

	public function test_removing_a_seat_records_the_role_it_had(): void {
		Game_Member::set_role( (int) $this->game->id, $this->member_id, 'hst' );
		Game_Member::remove( (int) $this->game->id, $this->member_id );

		$rows = $this->rows();
		$this->assertCount( 2, $rows );
		$this->assertSame( [ 'hst', '' ], [ $rows[0]->old_role, $rows[0]->new_role ] );
	}

	public function test_removing_a_seat_that_is_not_there_records_nothing(): void {
		Game_Member::remove( (int) $this->game->id, $this->member_id );

		$this->assertCount( 0, $this->rows() );
	}

	public function test_removing_a_user_everywhere_records_each_chronicle(): void {
		$other = $this->make_game( 'Other Seat Log Game' );
		Game_Member::set_role( (int) $this->game->id, $this->member_id, 'ast' );
		Game_Member::set_role( (int) $other->id, $this->member_id, 'player' );

		Game_Member::remove_user_everywhere( $this->member_id );

		$this->assertSame( [ 'ast', '' ], [ $this->rows()[0]->old_role, $this->rows()[0]->new_role ] );
		$this->assertSame( [ 'player', '' ], [ $this->rows( $other )[0]->old_role, $this->rows( $other )[0]->new_role ] );
	}

	public function test_a_change_made_with_nobody_signed_in_is_recorded_as_the_site(): void {
		wp_set_current_user( 0 );
		Game_Member::set_role( (int) $this->game->id, $this->member_id, 'player' );

		$this->assertSame( 0, (int) $this->rows()[0]->changed_by );
	}

	public function test_the_log_goes_with_the_chronicle_content(): void {
		$other = $this->make_game( 'Kept Seat Log Game' );
		Game_Member::set_role( (int) $this->game->id, $this->member_id, 'ast' );
		Game_Member::set_role( (int) $other->id, $this->member_id, 'ast' );

		$this->assertTrue( Game::clear_content( (int) $this->game->id ) );

		$this->assertCount( 0, $this->rows() );
		$this->assertCount( 1, $this->rows( $other ), 'another chronicle keeps its log' );
	}

	public function test_the_log_route_lists_the_changes_newest_first_with_names(): void {
		Game_Member::set_role( (int) $this->game->id, $this->member_id, 'ast' );
		Game_Member::set_role( (int) $this->game->id, $this->member_id, 'hst' );

		$response = $this->get_log( (string) $this->game->slug );
		$this->assertSame( 200, $response->get_status() );

		$data = $response->get_data();
		$this->assertCount( 2, $data );
		$this->assertSame( 'ast', $data[0]['old_role'] );
		$this->assertSame( 'hst', $data[0]['new_role'] );
		$this->assertSame( $this->member_id, $data[0]['wp_user_id'] );
		$this->assertSame( 'Seat Member', $data[0]['name'] );
		$this->assertSame( $this->admin_id, $data[0]['changed_by'] );
		$this->assertSame( 'Seat Admin', $data[0]['changed_by_name'] );
		$this->assertIsString( $data[0]['created_at'] );
	}

	public function test_the_log_route_leaves_a_name_empty_for_the_site_and_for_an_account_that_is_gone(): void {
		wp_set_current_user( 0 );
		Game_Member::set_role( (int) $this->game->id, $this->member_id, 'player' );
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $this->member_id );

		wp_set_current_user( $this->admin_id );
		$data = $this->get_log( (string) $this->game->slug )->get_data();

		$this->assertSame( 0, $data[ count( $data ) - 1 ]['changed_by'] );
		$this->assertSame( '', $data[ count( $data ) - 1 ]['changed_by_name'] );
		$this->assertSame( '', $data[ count( $data ) - 1 ]['name'] );
	}

	public function test_the_log_route_is_refused_to_a_storyteller_who_is_not_an_administrator(): void {
		$storyteller = self::factory()->user->create( [ 'role' => 'editor' ] );
		Game_Member::set_role( (int) $this->game->id, $storyteller, 'hst' );
		wp_set_current_user( $storyteller );

		$this->assertSame( 403, $this->get_log( (string) $this->game->slug )->get_status() );
	}

	public function test_the_log_route_is_refused_to_a_visitor(): void {
		wp_set_current_user( 0 );

		$this->assertContains( $this->get_log( (string) $this->game->slug )->get_status(), [ 401, 403 ] );
	}

	public function test_removing_a_member_through_the_route_still_works_and_is_recorded(): void {
		Game_Member::set_role( (int) $this->game->id, $this->member_id, 'ast' );

		$response = rest_get_server()->dispatch( new WP_REST_Request( 'DELETE', "/be/v1/{$this->game->slug}/members/{$this->member_id}" ) );

		$this->assertSame( 204, $response->get_status() );
		$this->assertNull( Game_Member::find( (int) $this->game->id, $this->member_id ) );
		$this->assertSame( [ 'ast', '' ], [ $this->rows()[0]->old_role, $this->rows()[0]->new_role ] );
	}
}
