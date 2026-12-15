<?php

namespace BeyondElysium\Tests\Thread;

use BeyondElysium\Database\Seeder;
use BeyondElysium\Models\Change;
use BeyondElysium\Models\Character;
use BeyondElysium\Models\Game_Member;
use BeyondElysium\Models\Schema_Block;
use WP_REST_Request;
use WP_UnitTestCase;

/**
 * A character holding a ladder level picks which of the level's powers it holds, through the shipped Vampire
 * Disciplines: the pick costs nothing and holds no XP, applies when it is approved, a level's own power clears it, and
 * a chronicle's own copy gains the book's alternates and keeps what the chronicle changed.
 */
class AlternatesThreadTest extends WP_UnitTestCase {

	private string $slug = 'thread-alternates';
	private int $game_id;
	private int $character_id;
	private int $player_id;
	private int $st_id;

	public function setUp(): void {
		parent::setUp();
		do_action( 'rest_api_init' );
		Seeder::seed_schema_blocks();

		global $wpdb;
		$wpdb->insert( $wpdb->prefix . 'be_games', [
			'slug' => $this->slug, 'name' => 'Thread Alternates',
			'created_by' => 1, 'created_at' => current_time( 'mysql' ), 'updated_at' => current_time( 'mysql' ),
		] );
		$this->game_id = (int) $wpdb->insert_id;

		$this->player_id = self::factory()->user->create( [ 'role' => 'subscriber' ] );
		Game_Member::set_role( $this->game_id, $this->player_id, 'player' );
		$this->st_id = self::factory()->user->create( [ 'role' => 'administrator' ] );

		$this->character_id = Character::create( [
			'name' => 'Alternates Test Character', 'stack_slug' => 'vampire',
			'owner_type' => 'chronicle', 'owner_slug' => $this->slug, 'wp_user_id' => $this->player_id,
			'sheet_data' => [
				'vampire-identity'    => [ 'Clan' => 'Gangrel' ],
				'vampire-disciplines' => [ [ 'name' => 'Protean', 'level' => 3 ] ],
			],
		] );
		Character::update_xp( $this->character_id, 20, 20 );
	}

	private function dispatch( WP_REST_Request $request ) {
		return rest_get_server()->dispatch( $request );
	}

	/**
	 * @param array<string,string> $alternates
	 * @return array<string,mixed>
	 */
	private function choice( array $alternates, int $level = 3 ): array {
		return [
			'change_type' => 'modify_trait',
			'category'    => 'trait',
			'change_data' => [
				'block_slug' => 'vampire-disciplines',
				'trait'      => [ 'name' => 'Protean', 'level' => $level, 'alternates' => $alternates ],
				'previous'   => [ 'name' => 'Protean', 'level' => 3 ],
			],
		];
	}

	/** @return array<string,mixed> */
	private function preview( array $change ): array {
		wp_set_current_user( $this->player_id );
		$request = new WP_REST_Request( 'POST', "/be/v1/{$this->slug}/characters/{$this->character_id}/preview-changes" );
		$request->set_param( 'changes', [ $change ] );
		$response = $this->dispatch( $request );
		$this->assertSame( 200, $response->get_status() );
		return $response->get_data()['results'][0];
	}

	private function submit( array $change ) {
		wp_set_current_user( $this->player_id );
		$request = new WP_REST_Request( 'POST', "/be/v1/{$this->slug}/characters/{$this->character_id}/changes/submit" );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( wp_json_encode( [ 'changes' => [ $change ] ] ) );
		return $this->dispatch( $request );
	}

	/** @return array<int,object> */
	private function held(): array {
		return (array) Character::find( $this->character_id )->sheet_data['vampire-disciplines'];
	}

	/** @return array<string,mixed> */
	private function protean( object $block ): array {
		foreach ( $block->definition->powers as $power ) {
			if ( 'Protean' === $power->name ) {
				return json_decode( (string) wp_json_encode( $power ), true );
			}
		}
		$this->fail( 'Protean not found.' );
	}

	public function test_the_book_offers_three_alternates_at_proteans_first_level(): void {
		$levels = $this->protean( Schema_Block::find_by_slug( 'vampire-disciplines' ) )['levels'];

		$this->assertSame( 'Eyes of the Beast', $levels[0]['power_name'] );
		$this->assertSame(
			[ "Dolphin's Unsight", 'Phocidaean Webbing', 'Interred in the Earth' ],
			array_column( $levels[0]['alternates'], 'power_name' )
		);
	}

	public function test_choosing_an_alternate_costs_nothing(): void {
		$result = $this->preview( $this->choice( [ '1' => "Dolphin's Unsight" ] ) );

		$this->assertEmpty( $result['invalid'] ?? null, wp_json_encode( $result ) );
		$this->assertSame( 0, (int) $result['xp_cost'], wp_json_encode( $result ) );
	}

	public function test_a_level_with_no_alternates_is_refused(): void {
		$result = $this->preview( $this->choice( [ '3' => 'Anything At All' ] ) );

		$this->assertNotEmpty( $result['invalid'] ?? null, wp_json_encode( $result ) );
	}

	public function test_a_power_another_level_offers_is_refused(): void {
		$result = $this->preview( $this->choice( [ '1' => 'Feral Weapons' ] ) );

		$this->assertNotEmpty( $result['invalid'] ?? null, wp_json_encode( $result ) );
	}

	public function test_the_chosen_alternate_is_kept_on_the_held_row_and_no_xp_moves(): void {
		$response = $this->submit( $this->choice( [ '1' => "Dolphin's Unsight" ] ) );
		$this->assertSame( 201, $response->get_status(), wp_json_encode( $response->get_data() ) );

		$changes = $response->get_data()['changes'];
		$this->assertCount( 1, $changes );
		$this->assertSame( 0, (int) $changes[0]->xp_cost );
		$this->assertSame( 0, Change::held_xp( $this->character_id ), 'a choice holds no XP while it waits' );
		$this->assertArrayNotHasKey( 'alternates', (array) $this->held()[0], 'nothing is applied before approval' );
		$this->approve_waiting();

		$row = (array) $this->held()[0];
		$this->assertSame( 'Protean', $row['name'] );
		$this->assertSame( 3, (int) $row['level'] );
		$this->assertSame( [ '1' => "Dolphin's Unsight" ], (array) $row['alternates'] );
		$this->assertSame( 20, (int) Character::find( $this->character_id )->xp_unspent );
		$this->assertSame( 0, Change::held_xp( $this->character_id ) );
	}

	public function test_choosing_the_levels_own_power_again_clears_the_choice(): void {
		$set = $this->submit( $this->choice( [ '1' => "Dolphin's Unsight" ] ) );
		$this->assertSame( 201, $set->get_status() );
		$this->approve_waiting();

		$cleared = $this->submit( $this->choice( [ '1' => 'Eyes of the Beast' ] ) );
		$this->assertSame( 201, $cleared->get_status(), wp_json_encode( $cleared->get_data() ) );
		$this->approve_waiting();

		$row = (array) $this->held()[0];
		$this->assertSame( [], (array) ( $row['alternates'] ?? [] ) );
		$this->assertSame( 20, (int) Character::find( $this->character_id )->xp_unspent );
	}

	public function test_a_chronicle_copy_gains_the_books_alternates_and_keeps_its_own_edits(): void {
		$real = json_decode( (string) wp_json_encode( Schema_Block::find_by_slug( 'vampire-disciplines' )->definition ), true );

		$older = $real;
		foreach ( $older['powers'] as $i => $power ) {
			foreach ( $power['levels'] ?? [] as $j => $level ) {
				unset( $older['powers'][ $i ]['levels'][ $j ]['alternates'] );
			}
			if ( 'Protean' === $power['name'] ) {
				$older['powers'][ $i ]['levels'][0]['alternates'] = [ [ 'power_name' => "Dolphin's Unsight", 'source' => 'Older book' ] ];
			}
		}
		$this->assertTrue( Schema_Block::update( 'vampire-disciplines', [ 'definition' => $older ] ) );

		$fork = Schema_Block::find_or_create_fork_for_game( 'vampire-disciplines', $this->slug );
		$copy = json_decode( (string) wp_json_encode( $fork->definition ), true );
		foreach ( $copy['powers'] as $i => $power ) {
			if ( 'Celerity' === $power['name'] ) {
				$copy['powers'][ $i ]['levels'][0]['cost'] = '4';
			}
			if ( 'Protean' === $power['name'] ) {
				$copy['powers'][ $i ]['levels'][0]['alternates'][0]['source'] = 'Chronicle note';
			}
		}
		$this->assertTrue( Schema_Block::update( 'vampire-disciplines', [ 'definition' => $copy ], $this->slug ) );

		$own = $this->protean( Schema_Block::find_for_game( 'vampire-disciplines', $this->slug ) );
		$this->assertCount( 1, $own['levels'][0]['alternates'], 'the copy was made over the older book' );

		$this->assertTrue( Schema_Block::update( 'vampire-disciplines', [ 'definition' => $real ] ) );
		$this->assertGreaterThanOrEqual( 1, Schema_Block::refresh_forks( 'vampire-disciplines' ) );

		$block = Schema_Block::find_for_game( 'vampire-disciplines', $this->slug );
		$this->assertSame( $this->slug, $block->game_slug );
		$this->assertSame(
			[ "Dolphin's Unsight", 'Phocidaean Webbing', 'Interred in the Earth' ],
			array_column( $this->protean( $block )['levels'][0]['alternates'], 'power_name' ),
			"the book's alternates reach the chronicle's copy"
		);
		$this->assertSame( 'Chronicle note', $this->protean( $block )['levels'][0]['alternates'][0]['source'], "the chronicle's own change to an alternate stays" );
		foreach ( $block->definition->powers as $power ) {
			if ( 'Celerity' === $power->name ) {
				$this->assertSame( '4', $power->levels[0]->cost, "the chronicle's own price stays" );
			}
		}

		wp_set_current_user( $this->player_id );
		$result = $this->preview( $this->choice( [ '1' => 'Phocidaean Webbing' ] ) );
		$this->assertEmpty( $result['invalid'] ?? null, wp_json_encode( $result ) );
		$this->assertSame( 0, (int) $result['xp_cost'] );
	}

	private function approve_waiting(): void {
		wp_set_current_user( $this->st_id );
		$waiting = $this->dispatch( new WP_REST_Request( 'GET', "/be/v1/{$this->slug}/changes" ) )->get_data();
		foreach ( (array) ( $waiting['items'] ?? $waiting ) as $change ) {
			if ( 'pending' === ( $change->status ?? '' ) ) {
				$decision = new WP_REST_Request( 'PUT', "/be/v1/{$this->slug}/changes/{$change->id}" );
				$decision->set_param( 'status', 'approved' );
				$this->dispatch( $decision );
			}
		}
	}
}
