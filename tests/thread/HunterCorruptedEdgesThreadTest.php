<?php

namespace BeyondElysium\Tests\Thread;

use BeyondElysium\Models\Character;
use BeyondElysium\Models\Game;
use BeyondElysium\Models\Schema_Block;
use WP_REST_Request;
use WP_UnitTestCase;

/**
 * A family that declares `spends_virtue: false` in a `spent_from` block is bought and removed without touching any
 * Virtue pool and without charging XP.
 */
class HunterCorruptedEdgesThreadTest extends WP_UnitTestCase {

	private string $slug = 'thread-hunter-corrupted';
	private int $character_id;
	private int $player_id;

	public function setUp(): void {
		parent::setUp();
		do_action( 'rest_api_init' );
		Game::create( [ 'slug' => $this->slug, 'name' => 'Hunter Corrupted Edges' ] );
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );

		$fork = Schema_Block::find_or_create_fork_for_game( 'hunter-edges', $this->slug );
		$this->assertNotNull( $fork );
		$definition           = json_decode( (string) wp_json_encode( $fork->definition ), true );
		$definition['powers'][] = [
			'name'          => 'Corrupted Edges',
			'virtue'        => 'Patron',
			'spends_virtue' => false,
			'levels'        => [],
			'elder'         => [ 'exalted' => [
				[ 'level' => null, 'tier' => 'exalted', 'power_name' => 'Channel' ],
				[ 'level' => null, 'tier' => 'exalted', 'power_name' => 'Enthrall' ],
			] ],
		];
		Schema_Block::update( 'hunter-edges', [ 'definition' => $definition ], $this->slug );

		$this->player_id    = self::factory()->user->create( [ 'role' => 'subscriber' ] );
		$this->character_id = (int) Character::create( [
			'name'       => 'Patron Test',
			'stack_slug' => 'hunter',
			'owner_type' => 'chronicle',
			'owner_slug' => $this->slug,
			'wp_user_id' => $this->player_id,
			'sheet_data' => [
				'hunter-identity'  => [ 'Creed' => 'Innocence' ],
				'hunter-virtues'   => [ 'Mercy' => [ 'permanent' => 3, 'temporary' => 0, 'spent' => 3 ] ],
				'hunter-resources' => [ 'Conviction' => [ 'permanent' => 3, 'temporary' => 0 ] ],
			],
		] );
		wp_set_current_user( $this->player_id );
	}

	private function send( string $method, string $route, array $body = [] ) {
		$request = new WP_REST_Request( $method, "/be/v1/{$this->slug}{$route}" );
		if ( $body ) {
			$request->set_header( 'Content-Type', 'application/json' );
			$request->set_body( wp_json_encode( $body ) );
		}
		return rest_get_server()->dispatch( $request );
	}

	private function edge( string $type, string $power_name ): array {
		return [
			'change_type' => $type,
			'category'    => 'hunter-edges',
			'change_data' => [ 'block_slug' => 'hunter-edges', 'trait' => [ 'name' => 'Corrupted Edges', 'power_name' => $power_name ] ],
		];
	}

	private function approve( int $change_id ): void {
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
		$response = $this->send( 'PUT', "/changes/{$change_id}", [ 'status' => 'approved' ] );
		$this->assertSame( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );
		wp_set_current_user( $this->player_id );
	}

	public function test_a_corrupted_edge_is_bought_with_every_virtue_spent_and_takes_nothing_from_any_pool(): void {
		$submitted = $this->send( 'POST', "/characters/{$this->character_id}/changes", $this->edge( 'add_trait', 'Channel' ) );
		$this->assertSame( 201, $submitted->get_status(), wp_json_encode( $submitted->get_data() ) );
		$this->assertEquals( 0, $submitted->get_data()->xp_cost, 'an edge never charges XP' );

		$this->approve( (int) $submitted->get_data()->id );

		$sheet = Character::find( $this->character_id )->sheet_data;
		$this->assertSame( [ [ 'name' => 'Corrupted Edges', 'power_name' => 'Channel' ] ], $sheet['hunter-edges'] );
		$this->assertSame( [ 'Mercy' ], array_keys( $sheet['hunter-virtues'] ), 'no Patron pool appears' );
		$this->assertSame( 3, $sheet['hunter-virtues']['Mercy']['spent'] );
	}

	public function test_a_second_corrupted_edge_is_not_held_to_a_lower_rank_or_the_primary_path(): void {
		$first = $this->send( 'POST', "/characters/{$this->character_id}/changes", $this->edge( 'add_trait', 'Channel' ) );
		$this->assertSame( 201, $first->get_status(), wp_json_encode( $first->get_data() ) );
		$this->approve( (int) $first->get_data()->id );

		$second = $this->send( 'POST', "/characters/{$this->character_id}/changes", $this->edge( 'add_trait', 'Enthrall' ) );
		$this->assertSame( 201, $second->get_status(), wp_json_encode( $second->get_data() ) );
	}

	public function test_removing_a_corrupted_edge_leaves_every_pool_as_it_was(): void {
		$sheet                   = Character::find( $this->character_id )->sheet_data;
		$sheet['hunter-edges']   = [ [ 'name' => 'Corrupted Edges', 'power_name' => 'Channel' ] ];
		Character::update_sheet_data( $this->character_id, $sheet );

		$submitted = $this->send( 'POST', "/characters/{$this->character_id}/changes", $this->edge( 'remove_trait', 'Channel' ) );
		$this->assertSame( 201, $submitted->get_status(), wp_json_encode( $submitted->get_data() ) );
		$this->approve( (int) $submitted->get_data()->id );

		$after = Character::find( $this->character_id )->sheet_data;
		$this->assertSame( [], $after['hunter-edges'] );
		$this->assertSame( 3, $after['hunter-virtues']['Mercy']['spent'] );
		$this->assertArrayNotHasKey( 'Patron', $after['hunter-virtues'] );
	}
}
