<?php

namespace BeyondElysium\Tests\Thread;

use BeyondElysium\Models\Character;
use BeyondElysium\Models\Game;
use BeyondElysium\Models\Game_Member;
use BeyondElysium\Models\Transfer;
use BeyondElysium\Services\Character_Exporter;
use BeyondElysium\Services\Setup_Status;
use BeyondElysium\Services\Visits_Only;
use WP_REST_Request;
use WP_UnitTestCase;

/**
 * A chronicle set to hold visits only: its own characters are NPCs, and a player's character comes on a visit kept
 * current with its home and never moves in.
 */
class VisitsOnlyThreadTest extends WP_UnitTestCase {

	private string $host_slug = 'thread-visits-only-host';
	private string $home_slug = 'thread-visits-only-home';
	private int $host_id;
	private int $home_id;
	private int $hst;
	private int $home_hst;
	private int $ast;
	private int $player;
	private int $outsider;
	private array $mail = [];

	public function setUp(): void {
		parent::setUp();
		do_action( 'rest_api_init' );

		$this->host_id = (int) Game::create( [
			'slug'     => $this->host_slug,
			'name'     => 'Sabbat Office',
			'settings' => [ 'visits_only' => true, 'join_requests' => true ],
		] );
		$this->home_id = (int) Game::create( [ 'slug' => $this->home_slug, 'name' => 'Home Chronicle' ] );

		$this->hst      = self::factory()->user->create( [ 'role' => 'editor' ] );
		$this->ast      = self::factory()->user->create( [ 'role' => 'editor' ] );
		$this->home_hst = self::factory()->user->create( [ 'role' => 'editor' ] );
		$this->player   = self::factory()->user->create( [ 'role' => 'subscriber' ] );
		$this->outsider = self::factory()->user->create( [ 'role' => 'subscriber' ] );
		Game_Member::set_role( $this->host_id, $this->hst, 'hst' );
		Game_Member::set_role( $this->host_id, $this->ast, 'ast' );
		Game_Member::set_role( $this->host_id, $this->player, 'player' );
		Game_Member::set_role( $this->home_id, $this->home_hst, 'hst' );

		$this->mail = [];
		add_filter( 'pre_wp_mail', [ $this, 'capture_mail' ], 10, 2 );
		add_filter( 'pre_http_request', [ $this, 'loopback' ], 10, 3 );
	}

	public function tearDown(): void {
		remove_filter( 'pre_wp_mail', [ $this, 'capture_mail' ], 10 );
		remove_filter( 'pre_http_request', [ $this, 'loopback' ], 10 );
		parent::tearDown();
	}

	public function capture_mail( $pre, $atts ) {
		$this->mail[] = $atts;
		return true;
	}

	public function loopback( $preempt, $args, $url ) {
		if ( strpos( $url, '/verify/' ) !== false ) {
			$response = rest_get_server()->dispatch( new WP_REST_Request( 'GET', '/be/v1/verify/' . rawurldecode( substr( $url, strrpos( $url, '/' ) + 1 ) ) ) );
		} elseif ( strpos( $url, '/transfers/inbound' ) !== false ) {
			$request = new WP_REST_Request( 'POST', "/be/v1/{$this->host_slug}/transfers/inbound" );
			foreach ( (array) json_decode( (string) ( $args['body'] ?? '{}' ), true ) as $key => $value ) {
				$request->set_param( $key, $value );
			}
			$response = rest_get_server()->dispatch( $request );
		} elseif ( preg_match( '#/([a-z0-9\-]+)/transfers/([^/]+)/(from-host|from-home)#', $url, $m ) ) {
			$request = new WP_REST_Request( 'POST', "/be/v1/{$m[1]}/transfers/{$m[2]}/{$m[3]}" );
			foreach ( (array) json_decode( (string) ( $args['body'] ?? '{}' ), true ) as $key => $value ) {
				$request->set_param( $key, $value );
			}
			$response = rest_get_server()->dispatch( $request );
		} else {
			return $preempt;
		}
		return [
			'response' => [ 'code' => $response->get_status(), 'message' => '' ],
			'body'     => wp_json_encode( $response->get_data() ),
			'headers'  => [], 'cookies' => [], 'filename' => null,
		];
	}

	private function call( int $as, string $method, string $route, array $params = [] ) {
		wp_set_current_user( $as );
		$request = new WP_REST_Request( $method, $route );
		foreach ( $params as $key => $value ) {
			$request->set_param( $key, $value );
		}
		return rest_get_server()->dispatch( $request );
	}

	private function visiting_copy( bool $kept_current ): array {
		$home_character = Character::create( [
			'name' => 'Visitor', 'stack_slug' => 'vampire', 'owner_type' => 'chronicle',
			'owner_slug' => $this->home_slug, 'status' => 'active',
		] );
		$uuid      = Character::find( $home_character )->uuid;
		$host_copy = Character::create( [
			'name' => 'Visitor', 'stack_slug' => 'vampire', 'owner_type' => 'chronicle',
			'owner_slug' => $this->host_slug, 'status' => 'active',
		] );
		$common = [
			'character_uuid' => $uuid, 'home_slug' => $this->home_slug, 'home_site' => home_url(),
			'home_chronicle' => 'Home Chronicle', 'host_slug' => $this->host_slug, 'host_site' => home_url(),
			'host_chronicle' => 'Sabbat Office', 'payload_hash' => 'abc', 'initiated_by' => 1,
		];
		$home_row = Transfer::create( $common + [ 'character_id' => $home_character, 'direction' => 'outbound', 'state' => 'visiting' ] );
		$host_row = Transfer::create( $common + [ 'character_id' => $host_copy, 'direction' => 'inbound', 'state' => 'visiting' ] );
		if ( $kept_current ) {
			Transfer::transition( $host_row, 'visiting', [ 'keep_current' => 1, 'keep_current_accepted' => 1 ] );
		}
		return [ 'home_row' => $home_row, 'host_row' => $host_row, 'host_copy' => $host_copy, 'home_character' => $home_character ];
	}

	public function test_the_switch_reads_from_the_chronicle_settings(): void {
		$this->assertTrue( Visits_Only::is_on( Game::find_by_slug( $this->host_slug ) ) );
		$this->assertFalse( Visits_Only::is_on( Game::find_by_slug( $this->home_slug ) ) );
		$this->assertFalse( Visits_Only::is_on( null ) );
	}

	public function test_join_requests_are_closed_whatever_the_join_switch_says(): void {
		$ask = $this->call( $this->outsider, 'POST', "/be/v1/{$this->host_slug}/join", [ 'message' => 'Let me in.' ] );
		$this->assertSame( 403, $ask->get_status() );
		$this->assertSame( 'join_requests_off', $ask->as_error()->get_error_code() );

		$joinable = $this->call( $this->outsider, 'GET', '/be/v1/joinable' );
		$this->assertNotContains( $this->host_slug, array_column( (array) $joinable->get_data(), 'slug' ) );
		$this->assertContains( $this->home_slug, array_column( (array) $joinable->get_data(), 'slug' ) );
	}

	public function test_a_player_cannot_create_a_character_here(): void {
		$response = $this->call( $this->player, 'POST', "/be/v1/{$this->host_slug}/characters", [ 'name' => 'Newcomer', 'stack_slug' => 'vampire' ] );

		$this->assertSame( 403, $response->get_status() );
		$this->assertSame( 'visits_only', $response->as_error()->get_error_code() );
		$this->assertSame( 0, Character::count_for_game( $this->host_slug ) );
	}

	public function test_a_storyteller_creates_only_npcs(): void {
		$response = $this->call( $this->hst, 'POST', "/be/v1/{$this->host_slug}/characters", [ 'name' => 'Cardinal', 'stack_slug' => 'vampire', 'is_npc' => false ] );

		$this->assertSame( 201, $response->get_status(), wp_json_encode( $response->get_data() ) );
		$made = Character::find( (int) $response->get_data()->id );
		$this->assertSame( 1, (int) $made->is_npc, 'the NPC flag is forced on' );
	}

	public function test_a_character_here_is_held_by_a_storyteller_here_or_no_one(): void {
		$outside = $this->call( $this->hst, 'POST', "/be/v1/{$this->host_slug}/characters", [ 'name' => 'Held', 'stack_slug' => 'vampire', 'wp_user_id' => $this->outsider ] );
		$this->assertSame( 400, $outside->get_status() );
		$this->assertSame( 'visits_only_assignee', $outside->as_error()->get_error_code() );

		$player_seat = $this->call( $this->hst, 'POST', "/be/v1/{$this->host_slug}/characters", [ 'name' => 'Held', 'stack_slug' => 'vampire', 'wp_user_id' => $this->player ] );
		$this->assertSame( 400, $player_seat->get_status(), 'a Player seat is not a Storyteller seat' );

		$staff = $this->call( $this->hst, 'POST', "/be/v1/{$this->host_slug}/characters", [ 'name' => 'Held', 'stack_slug' => 'vampire', 'wp_user_id' => $this->ast ] );
		$this->assertSame( 201, $staff->get_status(), wp_json_encode( $staff->get_data() ) );
		$this->assertSame( $this->ast, (int) Character::find( (int) $staff->get_data()->id )->wp_user_id );
	}

	public function test_an_edit_cannot_clear_the_npc_flag_or_hand_the_character_to_a_player(): void {
		$id = Character::create( [ 'name' => 'Cardinal', 'stack_slug' => 'vampire', 'owner_type' => 'chronicle', 'owner_slug' => $this->host_slug, 'status' => 'active', 'is_npc' => 1 ] );

		$clear = $this->call( $this->hst, 'PUT', "/be/v1/{$this->host_slug}/characters/{$id}", [ 'is_npc' => false ] );
		$this->assertSame( 400, $clear->get_status() );
		$this->assertSame( 'visits_only_npc', $clear->as_error()->get_error_code() );

		$give = $this->call( $this->hst, 'PUT', "/be/v1/{$this->host_slug}/characters/{$id}", [ 'wp_user_id' => $this->outsider ] );
		$this->assertSame( 400, $give->get_status() );
		$this->assertSame( 'visits_only_assignee', $give->as_error()->get_error_code() );

		$invite = $this->call( $this->hst, 'PUT', "/be/v1/{$this->host_slug}/characters/{$id}", [ 'pending_player_email' => 'someone@example.test' ] );
		$this->assertSame( 400, $invite->get_status() );

		$rename = $this->call( $this->hst, 'PUT', "/be/v1/{$this->host_slug}/characters/{$id}", [ 'name' => 'Archbishop' ] );
		$this->assertSame( 200, $rename->get_status(), wp_json_encode( $rename->get_data() ) );
		$this->assertSame( 1, (int) Character::find( $id )->is_npc );
	}

	public function test_a_file_a_player_sends_in_is_refused_in_every_step(): void {
		$preview = $this->call( $this->player, 'POST', "/be/v1/{$this->host_slug}/submissions/preview" );
		$this->assertSame( 403, $preview->get_status() );
		$this->assertSame( 'visits_only', $preview->as_error()->get_error_code() );

		$send = $this->call( $this->outsider, 'POST', "/be/v1/{$this->host_slug}/submissions", [ 'arrival' => 'visiting' ] );
		$this->assertSame( 403, $send->get_status() );
		$this->assertSame( 'visits_only', $send->as_error()->get_error_code() );
	}

	public function test_an_offer_must_ask_to_be_kept_current_and_is_agreed_at_once(): void {
		$character = Character::create( [ 'name' => 'Traveller', 'stack_slug' => 'vampire', 'owner_type' => 'chronicle', 'owner_slug' => $this->home_slug, 'status' => 'active' ] );
		$uuid      = Character::find( $character )->uuid;
		$export    = Character_Exporter::export( $character, [ 'as_transfer' => true ] );
		preg_match( '/code=([A-Za-z0-9-]+)/', $export['xml'], $m );
		$offer = [
			'payload' => $export['xml'], 'short_code' => $m[1], 'home_site' => home_url(), 'home_slug' => $this->home_slug,
			'home_chronicle' => 'Home Chronicle', 'character_uuid' => $uuid,
		];

		$plain = $this->call( $this->hst, 'POST', "/be/v1/{$this->host_slug}/transfers/inbound", $offer );
		$this->assertSame( 422, $plain->get_status() );
		$this->assertSame( 'visits_only_keep_current', $plain->as_error()->get_error_code() );
		$this->assertNull( Transfer::find_open( $uuid, 'inbound' ) );

		$kept = $this->call( $this->hst, 'POST', "/be/v1/{$this->host_slug}/transfers/inbound", $offer + [ 'keep_current' => true ] );
		$this->assertSame( 202, $kept->get_status(), wp_json_encode( $kept->get_data() ) );
		$row = Transfer::find_open( $uuid, 'inbound' );

		Character::delete( $character );
		$accept = $this->call( $this->hst, 'POST', "/be/v1/{$this->host_slug}/transfers/{$row->id}/accept" );
		$this->assertSame( 200, $accept->get_status(), wp_json_encode( $accept->get_data() ) );
		$after = Transfer::find( (int) $row->id );
		$this->assertSame( 'visiting', $after->state );
		$this->assertTrue( $after->keep_current && $after->keep_current_accepted, 'accepting agrees to keep current' );
		$this->assertSame( 0, (int) Character::find( (int) $after->character_id )->is_npc, 'a visitor stays a player character' );
	}

	public function test_sending_from_home_reaches_a_visits_only_host_only_with_keep_current(): void {
		$character = Character::create( [ 'name' => 'Traveller', 'stack_slug' => 'vampire', 'owner_type' => 'chronicle', 'owner_slug' => $this->home_slug, 'status' => 'active' ] );
		$uuid      = Character::find( $character )->uuid;
		$send      = [ 'character_id' => $character, 'host_site' => home_url(), 'host_slug' => $this->host_slug ];

		$plain = $this->call( $this->home_hst, 'POST', "/be/v1/{$this->home_slug}/transfers/outbound", $send );
		$this->assertNull( Transfer::find_open( $uuid, 'inbound' ), 'the host refused an offer that does not keep current' );
		$this->assertStringContainsString( 'Keep current', wp_json_encode( $plain->get_data() ) );

		$left_open = Transfer::find_open( $uuid, 'outbound' );
		$this->assertNotNull( $left_open, 'the refused offer stays open at home for the Storyteller to cancel' );
		Transfer::transition( (int) $left_open->id, 'declined' );

		$kept = $this->call( $this->home_hst, 'POST', "/be/v1/{$this->home_slug}/transfers/outbound", $send + [ 'keep_current' => 1 ] );
		$this->assertSame( 200, $kept->get_status() );
		$this->assertTrue( (bool) $kept->get_data()['host']['pending_review'], 'the host took the offer' );
		$host_row = Transfer::find_open( $uuid, 'inbound' );
		$this->assertNotNull( $host_row, 'the host holds the offer' );
		$this->assertTrue( (bool) $host_row->keep_current );
	}

	public function test_an_offer_waiting_without_keep_current_cannot_be_accepted(): void {
		$character = Character::create( [ 'name' => 'Traveller', 'stack_slug' => 'vampire', 'owner_type' => 'chronicle', 'owner_slug' => $this->home_slug, 'status' => 'active' ] );
		$uuid      = Character::find( $character )->uuid;
		$row       = Transfer::create( [
			'character_uuid' => $uuid, 'character_id' => null, 'direction' => 'inbound', 'state' => 'offered',
			'home_slug' => $this->home_slug, 'home_site' => home_url(), 'home_chronicle' => 'Home Chronicle',
			'host_slug' => $this->host_slug, 'host_site' => home_url(), 'host_chronicle' => 'Sabbat Office',
			'payload_hash' => 'abc', 'payload' => '<x/>', 'initiated_by' => 1,
		] );

		$accept = $this->call( $this->hst, 'POST', "/be/v1/{$this->host_slug}/transfers/{$row}/accept" );

		$this->assertSame( 422, $accept->get_status() );
		$this->assertSame( 'visits_only_keep_current', $accept->as_error()->get_error_code() );
		$this->assertSame( 'offered', Transfer::find( $row )->state );
	}

	public function test_a_visitor_is_never_kept_for_good(): void {
		$visit = $this->visiting_copy( true );

		$retain = $this->call( $this->hst, 'POST', "/be/v1/{$this->host_slug}/transfers/{$visit['host_row']}/retain" );

		$this->assertSame( 403, $retain->get_status() );
		$this->assertSame( 'visits_only', $retain->as_error()->get_error_code() );
		$this->assertSame( 'visiting', Transfer::find( $visit['host_row'] )->state );
	}

	public function test_home_giving_the_character_up_ends_the_visit_here(): void {
		$visit = $this->visiting_copy( true );

		$release = $this->call( $this->home_hst, 'POST', "/be/v1/{$this->home_slug}/transfers/{$visit['home_row']}/release" );

		$this->assertSame( 200, $release->get_status(), wp_json_encode( $release->get_data() ) );
		$this->assertSame( 'released', Transfer::find( $visit['home_row'] )->state );
		$this->assertSame( 'ended', Transfer::find( $visit['host_row'] )->state, 'the host never keeps it' );
		$this->assertSame( 'inactive', Character::find( $visit['host_copy'] )->status );
	}

	public function test_a_visiting_copy_is_read_only_while_home_does_not_keep_it_current(): void {
		$visit = $this->visiting_copy( false );
		$id    = $visit['host_copy'];

		$edit = $this->call( $this->hst, 'PUT', "/be/v1/{$this->host_slug}/characters/{$id}", [ 'biography' => 'Changed.' ] );
		$this->assertSame( 403, $edit->get_status() );
		$this->assertSame( 'visits_only_locked', $edit->as_error()->get_error_code() );

		$change = $this->call( $this->hst, 'POST', "/be/v1/{$this->host_slug}/characters/{$id}/changes", [
			'change_type' => 'xp_earn', 'category' => 'experience', 'change_data' => [ 'amount' => 1 ],
		] );
		$this->assertSame( 403, $change->get_status() );
		$this->assertSame( 'visits_only_locked', $change->as_error()->get_error_code() );

		$this->assertTrue( Visits_Only::copy_locked( Character::find( $id ) ) );
	}

	public function test_a_kept_current_copy_is_not_locked_by_the_switch(): void {
		$visit = $this->visiting_copy( true );

		$this->assertFalse( Visits_Only::copy_locked( Character::find( $visit['host_copy'] ) ) );
		$edit = $this->call( $this->hst, 'PUT', "/be/v1/{$this->host_slug}/characters/{$visit['host_copy']}", [ 'biography' => 'Changed.' ] );
		$this->assertSame( 200, $edit->get_status(), wp_json_encode( $edit->get_data() ) );
	}

	public function test_a_copy_on_an_ordinary_chronicle_is_never_locked(): void {
		$home_only = Character::create( [ 'name' => 'Local', 'stack_slug' => 'vampire', 'owner_type' => 'chronicle', 'owner_slug' => $this->home_slug, 'status' => 'active' ] );

		$this->assertFalse( Visits_Only::copy_locked( Character::find( $home_only ) ) );
	}

	public function test_an_import_brings_every_character_in_as_an_npc(): void {
		$source = Character::create( [ 'name' => 'Imported Bishop', 'stack_slug' => 'vampire', 'owner_type' => 'chronicle', 'owner_slug' => $this->home_slug, 'status' => 'active', 'is_npc' => 0 ] );
		$parsed = \BeyondElysium\Services\GEX_Xml_Parser::parse_string( Character_Exporter::export( $source )['xml'] );
		Character::delete( $source );

		$result = \BeyondElysium\REST\Import_Controller::apply_import( $this->host_id, $this->host_slug, $parsed, 'file.gex', [], [ 'force_npc' => true ] );

		$this->assertSame( 'created', $result['characters'][0]['action'], wp_json_encode( $result ) );
		$this->assertSame( 1, (int) Character::find( (int) $result['characters'][0]['id'] )->is_npc );
	}

	public function test_an_import_on_an_ordinary_chronicle_keeps_the_file_as_it_is(): void {
		$source = Character::create( [ 'name' => 'Imported Bishop', 'stack_slug' => 'vampire', 'owner_type' => 'chronicle', 'owner_slug' => $this->host_slug, 'status' => 'active', 'is_npc' => 0 ] );
		$parsed = \BeyondElysium\Services\GEX_Xml_Parser::parse_string( Character_Exporter::export( $source )['xml'] );
		Character::delete( $source );

		$result = \BeyondElysium\REST\Import_Controller::apply_import( $this->home_id, $this->home_slug, $parsed, 'file.gex', [] );

		$this->assertSame( 0, (int) Character::find( (int) $result['characters'][0]['id'] )->is_npc );
	}

	public function test_the_setup_row_reports_the_switch_and_what_it_leaves_alone(): void {
		Character::create( [ 'name' => 'Older Player Character', 'stack_slug' => 'vampire', 'owner_type' => 'chronicle', 'owner_slug' => $this->host_slug, 'status' => 'active', 'is_npc' => 0 ] );
		$this->visiting_copy( true );

		$rows = array_column( Setup_Status::rows( Game::find_by_slug( $this->host_slug ) ), null, 'id' );

		$this->assertSame( 'ok', $rows['visits_only']['status'] );
		$this->assertStringContainsString( '1 character here is not an NPC', $rows['visits_only']['detail'], 'a visiting copy is not counted' );
		$this->assertSame( 'be_manage_games', $rows['visits_only']['fix']['capability'] );

		$off = array_column( Setup_Status::rows( Game::find_by_slug( $this->home_slug ) ), null, 'id' );
		$this->assertSame( 'info', $off['visits_only']['status'] );
	}

	public function test_only_a_site_administrator_can_switch_it(): void {
		$admin = self::factory()->user->create( [ 'role' => 'administrator' ] );

		$on = $this->call( $admin, 'PUT', "/be/v1/games/{$this->home_slug}", [ 'settings' => [ 'visits_only' => '1' ] ] );
		$this->assertSame( 200, $on->get_status(), wp_json_encode( $on->get_data() ) );
		$this->assertTrue( Visits_Only::is_on( Game::find_by_slug( $this->home_slug ) ) );

		$off = $this->call( $admin, 'PUT', "/be/v1/games/{$this->home_slug}", [ 'settings' => [ 'visits_only' => false ] ] );
		$this->assertSame( 200, $off->get_status() );
		$this->assertFalse( Visits_Only::is_on( Game::find_by_slug( $this->home_slug ) ) );

		$by_hst = $this->call( $this->hst, 'PUT', "/be/v1/{$this->host_slug}/chronicle-setup", [ 'visits_only' => false ] );
		$this->assertGreaterThanOrEqual( 400, $by_hst->get_status(), 'the chronicle setup route has no visits_only field' );
		$this->assertTrue( Visits_Only::is_on( Game::find_by_slug( $this->host_slug ) ) );

		$by_hst_games = $this->call( $this->hst, 'PUT', "/be/v1/games/{$this->host_slug}", [ 'settings' => [ 'visits_only' => false ] ] );
		$this->assertSame( 403, $by_hst_games->get_status() );
		$this->assertTrue( Visits_Only::is_on( Game::find_by_slug( $this->host_slug ) ) );
	}

	public function test_the_transfer_list_tells_the_screen_the_chronicle_holds_visits_only(): void {
		$this->visiting_copy( true );

		$list = $this->call( $this->hst, 'GET', "/be/v1/{$this->host_slug}/transfers" );

		$this->assertSame( 200, $list->get_status() );
		foreach ( $list->get_data() as $row ) {
			$this->assertTrue( $row->visits_only );
		}
		$this->assertNotEmpty( $list->get_data() );
	}
}
