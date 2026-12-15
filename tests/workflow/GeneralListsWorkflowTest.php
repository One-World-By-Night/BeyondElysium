<?php

namespace BeyondElysium\Tests\Workflow;

use BeyondElysium\Models\Character;
use BeyondElysium\Models\Game;
use BeyondElysium\Models\Game_Member;
use BeyondElysium\Models\Schema_Block;
use WP_REST_Request;
use WP_UnitTestCase;

/**
 * A Mage buys a General Merit at the book's price, the Storyteller reprices it once for the chronicle, and from then on
 * a Vampire and another Mage both pay the new price while what the first Mage already holds stays as it was.
 */
class GeneralListsWorkflowTest extends WP_UnitTestCase {

	private string $slug = 'general-lists-workflow';

	private function dispatch( string $method, string $route, array $body = [] ) {
		$request = new WP_REST_Request( $method, $route );
		if ( $body ) {
			$request->set_header( 'Content-Type', 'application/json' );
			$request->set_body( wp_json_encode( $body ) );
		}
		return rest_get_server()->dispatch( $request );
	}

	/**
	 * A player asks for a General Merit on their character; a Storyteller approves it when it waits. Returns the XP it cost.
	 */
	private function buy( int $player, int $storyteller, int $character, string $block ): int {
		wp_set_current_user( $player );
		$submitted = $this->dispatch( 'POST', "/be/v1/{$this->slug}/characters/{$character}/changes", [
			'change_type' => 'add_trait',
			'category'    => 'merit',
			'change_data' => [ 'block_slug' => $block, 'trait' => [ 'name' => 'Danger Sense', 'count' => 1 ] ],
		] );
		$this->assertSame( 201, $submitted->get_status(), wp_json_encode( $submitted->get_data() ) );
		$change = $submitted->get_data();
		$cost   = (int) $change->xp_cost;

		if ( 'pending' === $change->status ) {
			wp_set_current_user( $storyteller );
			$queue = $this->dispatch( 'GET', "/be/v1/{$this->slug}/changes" )->get_data();
			$shown = array_values( array_filter( $queue, static fn( $each ): bool => (int) $each->id === (int) $change->id ) );
			$this->assertCount( 1, $shown );
			$this->assertSame( (float) $cost, (float) $shown[0]->xp_cost, 'the Storyteller is shown what the player was quoted' );
			$approved = $this->dispatch( 'PUT', "/be/v1/{$this->slug}/changes/{$change->id}", [ 'status' => 'approved', 'review_token' => $shown[0]->review_token ] );
			$this->assertSame( 200, $approved->get_status(), wp_json_encode( $approved->get_data() ) );
		}
		return $cost;
	}

	public function test_a_general_merit_is_repriced_once_for_every_creature_type(): void {
		do_action( 'rest_api_init' );
		$game_id = Game::create( [ 'slug' => $this->slug, 'name' => 'General Lists Workflow', 'created_by' => 1 ] );

		$storyteller = self::factory()->user->create( [ 'role' => 'editor' ] );
		Game_Member::set_role( (int) $game_id, $storyteller, 'hst' );
		$people = [];
		foreach ( [ 'first_mage' => 'mage', 'vampire' => 'vampire', 'second_mage' => 'mage' ] as $key => $stack ) {
			$player = self::factory()->user->create( [ 'role' => 'subscriber' ] );
			Game_Member::set_role( (int) $game_id, $player, 'player' );
			$id = Character::create( [
				'name' => "Workflow {$key}", 'stack_slug' => $stack, 'owner_type' => 'chronicle', 'owner_slug' => $this->slug, 'wp_user_id' => $player,
			] );
			Character::update_xp( $id, 20, 20 );
			$people[ $key ] = [ 'player' => $player, 'character' => $id, 'block' => "{$stack}-merits" ];
		}

		// The first Mage pays the book's price.
		$first = $people['first_mage'];
		$this->assertSame( 2, $this->buy( $first['player'], $storyteller, $first['character'], $first['block'] ) );
		$held = Character::find( $first['character'] );
		$this->assertSame( 'Danger Sense', $held->sheet_data['mage-merits'][0]['name'] );
		$this->assertSame( 18, (int) $held->xp_unspent );

		// The Storyteller reprices it once, on the General Merits section of the Catalog.
		wp_set_current_user( $storyteller );
		$listing = $this->dispatch( 'GET', "/be/v1/{$this->slug}/catalog/general-merits" )->get_data();
		$entries = array_values( array_filter( $listing['entries'], static fn( $entry ): bool => 'Danger Sense' === $entry['name'] ) );
		$this->assertCount( 1, $entries );
		$this->assertSame( [ 'characters' => 1, 'changes' => 0 ], $entries[0]['in_use'], 'the Mage who holds it is counted' );
		$repriced = $this->dispatch( 'PUT', "/be/v1/{$this->slug}/catalog/general-merits/entries", [
			'name' => 'Danger Sense', 'etag' => $entries[0]['etag'], 'changes' => [ 'cost' => '4' ],
		] );
		$this->assertSame( 200, $repriced->get_status(), wp_json_encode( $repriced->get_data() ) );

		// A Vampire and another Mage both pay the new price.
		$vampire = $people['vampire'];
		$this->assertSame( 4, $this->buy( $vampire['player'], $storyteller, $vampire['character'], $vampire['block'] ) );
		$second = $people['second_mage'];
		$this->assertSame( 4, $this->buy( $second['player'], $storyteller, $second['character'], $second['block'] ) );
		$this->assertSame( 16, (int) Character::find( $vampire['character'] )->xp_unspent );
		$this->assertSame( 16, (int) Character::find( $second['character'] )->xp_unspent );

		// What the first Mage held stays as it was: the row, and the XP.
		$after = Character::find( $first['character'] );
		$this->assertSame( [ [ 'name' => 'Danger Sense', 'count' => 1 ] ], array_map( static fn( $row ): array => [ 'name' => $row['name'], 'count' => (int) $row['count'] ], $after->sheet_data['mage-merits'] ) );
		$this->assertSame( 18, (int) $after->xp_unspent );

		// One copy was made, of General Merits, and the book keeps its price.
		$this->assertNotNull( Schema_Block::copy_for_game( 'general-merits', $this->slug ) );
		$this->assertNull( Schema_Block::copy_for_game( 'mage-merits', $this->slug ) );
		$this->assertNull( Schema_Block::copy_for_game( 'vampire-merits', $this->slug ) );
		foreach ( Schema_Block::find_by_slug( 'general-merits' )->definition->items as $item ) {
			if ( 'Danger Sense' === $item->name ) {
				$this->assertSame( '2', (string) $item->cost );
			}
		}
	}
}
