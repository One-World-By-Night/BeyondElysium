<?php

namespace BeyondElysium\Tests\Thread;

use BeyondElysium\Models\Change;
use BeyondElysium\Models\Character;
use BeyondElysium\Models\Creature_Stack;
use BeyondElysium\Models\Game;
use BeyondElysium\Models\Game_Member;
use BeyondElysium\Models\Schema_Block;
use BeyondElysium\Models\Translation;
use BeyondElysium\Models\Translation_String;
use BeyondElysium\Services\Catalog_Translator;
use BeyondElysium\Services\Play_State;
use WP_REST_Request;
use WP_UnitTestCase;

/**
 * What a character can do at the table, as the Discord bot reads it: its pools with their kind, the Trait and Ability
 * rows it can spend tonight, its wounds, its losses, its XP and its waiting changes.
 */
class PlayStateThreadTest extends WP_UnitTestCase {

	private string $slug = 'thread-play-state';
	private int $game_id;
	private int $player;
	private int $stranger;
	private int $hst;

	public function setUp(): void {
		parent::setUp();
		do_action( 'rest_api_init' );

		Game::create( [ 'slug' => $this->slug, 'name' => 'Play State by Night' ] );
		$this->game_id = (int) Game::find_by_slug( $this->slug )->id;

		$this->player = self::factory()->user->create( [ 'role' => 'subscriber' ] );
		Game_Member::set_role( $this->game_id, $this->player, 'player' );

		$this->stranger = self::factory()->user->create( [ 'role' => 'subscriber' ] );
		Game_Member::set_role( $this->game_id, $this->stranger, 'player' );

		$this->hst = self::factory()->user->create( [ 'role' => 'editor' ] );
		Game_Member::set_role( $this->game_id, $this->hst, 'hst' );
	}

	public function tearDown(): void {
		global $locale;
		$locale = 'en_US';
		parent::tearDown();
	}

	/**
	 * @param array<string,mixed> $sheet_data
	 */
	private function character_of( string $stack, array $sheet_data ): int {
		return (int) Character::create( [
			'name'       => 'Play State ' . $stack,
			'stack_slug' => $stack,
			'owner_type' => 'chronicle',
			'owner_slug' => $this->slug,
			'wp_user_id' => $this->player,
			'sheet_data' => $sheet_data,
		] );
	}

	private function get_play( int $character_id, int $as ) {
		wp_set_current_user( $as );
		return rest_get_server()->dispatch( new WP_REST_Request( 'GET', "/be/v1/{$this->slug}/characters/{$character_id}/play" ) );
	}

	/**
	 * @return array<string,mixed>
	 */
	private function state_of( int $character_id ): array {
		$response = $this->get_play( $character_id, $this->player );
		$this->assertSame( 200, $response->get_status() );
		return $response->get_data();
	}

	/**
	 * The rows of one section group, as name => [held, spent, left].
	 *
	 * @param array<string,mixed> $state
	 * @return array<string,array{int,int,int}>
	 */
	private function rows_of( array $state, string $block_slug ): array {
		foreach ( $state['spend'] as $group ) {
			if ( $group['block_slug'] === $block_slug ) {
				$rows = [];
				foreach ( $group['rows'] as $row ) {
					$rows[ $row['name'] ] = [ $row['held'], $row['spent'], $row['left'] ];
				}
				return $rows;
			}
		}
		return [];
	}

	private function vampire_sheet(): array {
		return [
			'vampire-resources'       => [
				'Blood'     => [ 'permanent' => 10, 'temporary' => 6 ],
				'Willpower' => [ 'permanent' => 5, 'temporary' => 5 ],
				'Morality'  => [ 'permanent' => 7, 'temporary' => 7 ],
			],
			'vampire-abilities'       => [
				[ 'name' => 'Brawl', 'count' => 3 ],
				[ 'name' => 'Occult', 'count' => 2 ],
				[ 'name' => 'Dodge' ],
			],
			'met-physical-traits'     => [
				[ 'name' => 'Agile', 'count' => 1 ],
				[ 'name' => 'Athletic', 'count' => 2 ],
				[ 'name' => 'Tough', 'count' => 0 ],
			],
			'met-physical-traits-neg' => [ [ 'name' => 'Clumsy', 'count' => 1 ] ],
			'_wound_state'            => [ 'bashing' => 1, 'lethal' => 2, 'aggravated' => 0 ],
			'_night_losses'           => [
				'lost_traits'        => [
					[ 'block_slug' => 'met-physical-traits', 'name' => 'Athletic' ],
					[ 'block_slug' => 'met-physical-traits', 'name' => 'Athletic' ],
				],
				'expended_abilities' => [ [ 'block_slug' => 'vampire-abilities', 'name' => 'Brawl', 'levels' => 2 ] ],
			],
		];
	}

	// -------------------------------------------------------------------------
	// Pools
	// -------------------------------------------------------------------------

	public function test_a_vampire_lists_its_pools_with_their_kind(): void {
		$state = $this->state_of( $this->character_of( 'vampire', $this->vampire_sheet() ) );

		$pools = [];
		foreach ( $state['pools'] as $pool ) {
			$pools[ $pool['name'] ] = $pool;
		}

		$this->assertSame( [ 'Blood', 'Willpower', 'Morality' ], array_keys( $pools ) );

		$this->assertSame( 'vampire-resources', $pools['Blood']['block_slug'] );
		$this->assertSame( 'ordinary', $pools['Blood']['kind'] );
		$this->assertSame( 10, $pools['Blood']['permanent'] );
		$this->assertSame( 6, $pools['Blood']['temporary'] );
		$this->assertFalse( $pools['Blood']['permanent_spend'] );
		$this->assertNull( $pools['Blood']['max'] );

		$this->assertSame( 'ordinary', $pools['Willpower']['kind'] );
		$this->assertTrue( $pools['Willpower']['permanent_spend'] );

		$this->assertSame( 'rating_only', $pools['Morality']['kind'] );
		$this->assertFalse( $pools['Morality']['permanent_spend'] );
	}

	public function test_a_pool_that_builds_up_reports_its_ceiling(): void {
		$state = $this->state_of( $this->character_of( 'mage', [
			'mage-resources' => [
				'Paradox'   => [ 'permanent' => 0, 'temporary' => 3 ],
				'Arete'     => [ 'permanent' => 3, 'temporary' => 3 ],
				'Willpower' => [ 'permanent' => 6, 'temporary' => 6 ],
			],
		] ) );

		$pools = [];
		foreach ( $state['pools'] as $pool ) {
			$pools[ $pool['name'] ] = $pool;
		}

		$this->assertSame( 'accumulates', $pools['Paradox']['kind'] );
		$this->assertSame( 20, $pools['Paradox']['max'] );
		$this->assertSame( 3, $pools['Paradox']['temporary'] );
		$this->assertSame( 'rating_only', $pools['Arete']['kind'] );
		$this->assertTrue( $pools['Willpower']['permanent_spend'] );
	}

	public function test_a_pool_the_sheet_holds_no_ratings_for_is_left_out(): void {
		$state = $this->state_of( $this->character_of( 'vampire', [
			'vampire-resources' => [ 'Blood' => [ 'permanent' => 10, 'temporary' => 10 ] ],
		] ) );

		$this->assertSame( [ 'Blood' ], array_column( $state['pools'], 'name' ) );
	}

	// -------------------------------------------------------------------------
	// Traits and Abilities
	// -------------------------------------------------------------------------

	public function test_spend_rows_count_what_is_held_and_what_is_spent_tonight(): void {
		$state = $this->state_of( $this->character_of( 'vampire', $this->vampire_sheet() ) );

		$this->assertSame( [ 'vampire-abilities', 'met-physical-traits' ], array_column( $state['spend'], 'block_slug' ) );
		$this->assertSame( [ 'ability', 'trait' ], array_column( $state['spend'], 'kind' ) );
		$this->assertSame( [ 'Abilities', 'Physical Traits' ], array_column( $state['spend'], 'title' ) );

		$this->assertSame(
			[ 'Brawl' => [ 3, 2, 1 ], 'Occult' => [ 2, 0, 2 ], 'Dodge' => [ 1, 0, 1 ] ],
			$this->rows_of( $state, 'vampire-abilities' )
		);
		$this->assertSame(
			[ 'Agile' => [ 1, 0, 1 ], 'Athletic' => [ 2, 2, 0 ] ],
			$this->rows_of( $state, 'met-physical-traits' )
		);
	}

	public function test_a_list_the_catalog_does_not_mark_has_no_spend_rows(): void {
		$state = $this->state_of( $this->character_of( 'vampire', $this->vampire_sheet() ) );

		$this->assertNotContains( 'met-physical-traits-neg', array_column( $state['spend'], 'block_slug' ) );
	}

	public function test_two_rows_of_one_name_are_one_row_with_both_counts(): void {
		$state = $this->state_of( $this->character_of( 'vampire', [
			'met-physical-traits' => [
				[ 'name' => 'Agile', 'count' => 1 ],
				[ 'name' => 'agile', 'count' => 2 ],
			],
		] ) );

		$this->assertSame( [ 'Agile' => [ 3, 0, 3 ] ], $this->rows_of( $state, 'met-physical-traits' ) );
	}

	public function test_more_spent_than_held_shows_nothing_left_and_never_a_negative(): void {
		$state = $this->state_of( $this->character_of( 'vampire', [
			'met-physical-traits' => [ [ 'name' => 'Agile', 'count' => 1 ] ],
			'_night_losses'       => [
				'lost_traits'        => [
					[ 'block_slug' => 'met-physical-traits', 'name' => 'Agile' ],
					[ 'block_slug' => 'met-physical-traits', 'name' => 'Agile' ],
				],
				'expended_abilities' => [],
			],
		] ) );

		$this->assertSame( [ 'Agile' => [ 1, 1, 0 ] ], $this->rows_of( $state, 'met-physical-traits' ) );
	}

	public function test_a_character_holding_nothing_marked_has_no_spend_groups(): void {
		$state = $this->state_of( $this->character_of( 'wraith', [
			'wraith-resources' => [ 'Pathos' => [ 'permanent' => 5, 'temporary' => 5 ] ],
		] ) );

		$this->assertSame( [], $state['spend'] );
	}

	// -------------------------------------------------------------------------
	// Wounds, health, losses, XP
	// -------------------------------------------------------------------------

	public function test_wounds_and_tonights_losses_are_read_from_the_sheet(): void {
		$state = $this->state_of( $this->character_of( 'vampire', $this->vampire_sheet() ) );

		$this->assertSame( [ 'bashing' => 1, 'lethal' => 2, 'aggravated' => 0 ], $state['wounds'] );
		$this->assertCount( 2, $state['losses']['lost_traits'] );
		$this->assertSame( 'Brawl', $state['losses']['expended_abilities'][0]['name'] );
	}

	public function test_a_sheet_with_no_wounds_or_losses_reads_as_zeros_and_empty_lists(): void {
		$state = $this->state_of( $this->character_of( 'vampire', [] ) );

		$this->assertSame( [ 'bashing' => 0, 'lethal' => 0, 'aggravated' => 0 ], $state['wounds'] );
		$this->assertSame( [ 'lost_traits' => [], 'expended_abilities' => [] ], $state['losses'] );
	}

	public function test_health_levels_fall_back_to_the_catalogs_default_when_the_sheet_stores_none(): void {
		$state = $this->state_of( $this->character_of( 'vampire', [] ) );

		$this->assertSame( 9, $state['health_levels'] );
	}

	public function test_health_levels_count_the_stored_rows_when_there_are_some(): void {
		$state = $this->state_of( $this->character_of( 'vampire', [
			'vampire-health' => [ [ 'name' => 'Healthy', 'count' => 2 ], [ 'name' => 'Bruised' ] ],
		] ) );

		$this->assertSame( 3, $state['health_levels'] );
	}

	public function test_a_creature_type_with_no_health_track_has_no_health_levels(): void {
		$state = $this->state_of( $this->character_of( 'wraith', [] ) );

		$this->assertNull( $state['health_levels'] );
	}

	public function test_xp_and_waiting_changes_are_counted(): void {
		$id = $this->character_of( 'vampire', [] );
		Character::update_xp( $id, 12, 12 );
		Change::create( [
			'character_id' => $id,
			'change_type'  => 'trait_raise',
			'category'     => 'vampire-abilities',
			'change_data'  => [ 'name' => 'Brawl' ],
			'xp_cost'      => 3,
			'status'       => 'pending',
			'submitted_by' => $this->player,
			'notes'        => '',
		] );
		Change::create( [
			'character_id' => $id,
			'change_type'  => 'trait_raise',
			'category'     => 'vampire-abilities',
			'change_data'  => [ 'name' => 'Occult' ],
			'xp_cost'      => 3,
			'status'       => 'approved',
			'submitted_by' => $this->player,
			'notes'        => '',
		] );

		$state = $this->state_of( $id );

		$this->assertSame( 12, $state['xp']['unspent'] );
		$this->assertSame( 1, $state['xp']['waiting'] );
	}

	public function test_the_character_is_named(): void {
		$id    = $this->character_of( 'vampire', [] );
		$state = $this->state_of( $id );

		$this->assertSame( $id, $state['character']['id'] );
		$this->assertSame( 'Play State vampire', $state['character']['name'] );
		$this->assertFalse( $state['character']['is_npc'] );
	}

	// -------------------------------------------------------------------------
	// Who may read it
	// -------------------------------------------------------------------------

	public function test_another_player_is_refused(): void {
		$id = $this->character_of( 'vampire', $this->vampire_sheet() );

		$this->assertSame( 403, $this->get_play( $id, $this->stranger )->get_status() );
	}

	public function test_a_visitor_who_is_signed_out_is_refused(): void {
		$id = $this->character_of( 'vampire', $this->vampire_sheet() );

		$this->assertContains( $this->get_play( $id, 0 )->get_status(), [ 401, 403 ] );
	}

	public function test_a_storyteller_can_read_a_players_state(): void {
		$id = $this->character_of( 'vampire', $this->vampire_sheet() );

		$this->assertSame( 200, $this->get_play( $id, $this->hst )->get_status() );
	}

	public function test_a_character_in_another_chronicle_is_not_found(): void {
		$id = (int) Character::create( [
			'name' => 'Elsewhere', 'stack_slug' => 'vampire', 'owner_type' => 'chronicle', 'owner_slug' => 'some-other-game',
			'wp_user_id' => $this->player, 'sheet_data' => [],
		] );

		$this->assertSame( 404, $this->get_play( $id, $this->player )->get_status() );
	}

	public function test_reading_it_changes_nothing(): void {
		$id      = $this->character_of( 'vampire', $this->vampire_sheet() );
		$before  = Character::find( $id )->sheet_data;
		$changes = Change::count_for_character( $id );

		$this->state_of( $id );

		$this->assertSame( $before, Character::find( $id )->sheet_data );
		$this->assertSame( $changes, Change::count_for_character( $id ) );
	}

	// -------------------------------------------------------------------------
	// The list and the route that enforces it
	// -------------------------------------------------------------------------

	public function test_every_row_agrees_with_what_the_night_loss_route_counts(): void {
		$id    = $this->character_of( 'vampire', $this->vampire_sheet() );
		$state = $this->state_of( $id );

		foreach ( $state['spend'] as $group ) {
			foreach ( $group['rows'] as $row ) {
				$points = Character::night_points( $id, $group['kind'], $group['block_slug'], $row['name'] );
				$this->assertSame( $row['held'], $points['held'], $row['name'] );
				$this->assertSame( $row['left'], max( 0, $points['held'] - $points['spent'] ), $row['name'] );
			}
		}
	}

	public function test_spending_what_is_left_works_and_one_more_is_refused(): void {
		$id    = $this->character_of( 'vampire', $this->vampire_sheet() );
		$state = $this->state_of( $id );
		$this->assertSame( [ 3, 2, 1 ], $this->rows_of( $state, 'vampire-abilities' )['Brawl'] );

		wp_set_current_user( $this->player );
		$spend = new WP_REST_Request( 'POST', "/be/v1/{$this->slug}/characters/{$id}/night-losses" );
		$spend->set_param( 'kind', 'ability' );
		$spend->set_param( 'block_slug', 'vampire-abilities' );
		$spend->set_param( 'name', 'Brawl' );

		$this->assertSame( 201, rest_get_server()->dispatch( $spend )->get_status() );
		$this->assertSame( [ 3, 3, 0 ], $this->rows_of( $this->state_of( $id ), 'vampire-abilities' )['Brawl'] );
		$this->assertSame( 409, rest_get_server()->dispatch( $spend )->get_status() );
	}

	// -------------------------------------------------------------------------
	// Names in the site's language
	// -------------------------------------------------------------------------

	public function test_a_label_follows_the_sites_language_and_the_name_stays_the_stored_one(): void {
		Schema_Block::create( [
			'slug'         => 'play-state-abilities',
			'name'         => 'Play State Abilities',
			'section_type' => 'trait_list',
			'definition'   => [ 'play_spend' => 'ability', 'display' => 'multiplier', 'items' => [ [ 'name' => 'Play State Occult Term' ] ] ],
			'is_system'    => 0,
		] );
		Creature_Stack::create( [
			'slug'             => 'play-state-stack',
			'name'             => 'Play State Stack',
			'stack_definition' => [ 'sections' => [ [ 'block_slug' => 'play-state-abilities', 'label' => 'Abilities', 'display_order' => 1 ] ] ],
			'is_system'        => 0,
			'created_by'       => $this->hst,
		] );
		$string_id = (int) Translation_String::create( [ 'source_text' => 'Play State Occult Term' ] );
		Translation::create( [ 'string_id' => $string_id, 'locale' => 'pt_BR', 'translation' => 'Ocultismo', 'status' => 'approved' ] );
		Catalog_Translator::bust_cache();

		$id = $this->character_of( 'play-state-stack', [ 'play-state-abilities' => [ [ 'name' => 'Play State Occult Term', 'count' => 3 ] ] ] );

		$english = Play_State::for_character( Character::find( $id ) );
		$this->assertSame( 'Play State Occult Term', $english['spend'][0]['rows'][0]['label'] );

		global $locale;
		$locale = 'pt_BR';
		$portuguese = Play_State::for_character( Character::find( $id ) );
		$this->assertSame( 'Ocultismo', $portuguese['spend'][0]['rows'][0]['label'] );
		$this->assertSame( 'Play State Occult Term', $portuguese['spend'][0]['rows'][0]['name'] );
	}

	// -------------------------------------------------------------------------
	// The website's own rule
	// -------------------------------------------------------------------------

	public function test_the_spend_groups_equal_what_the_website_computes_for_the_same_sheet(): void {
		$input    = json_decode( (string) file_get_contents( __DIR__ . '/../fixtures/play-spend-input.json' ), true );
		$expected = json_decode( (string) file_get_contents( __DIR__ . '/../fixtures/play-spend-expected.json' ), true );

		$state = $this->state_of( $this->character_of( $input['stack'], $input['sheet_data'] ) );

		$actual = [];
		foreach ( $state['spend'] as $group ) {
			$rows = [];
			foreach ( $group['rows'] as $row ) {
				$rows[] = [ 'name' => $row['name'], 'held' => $row['held'], 'spent' => $row['spent'], 'left' => $row['left'] ];
			}
			$actual[] = [ 'block_slug' => $group['block_slug'], 'title' => $group['title'], 'kind' => $group['kind'], 'rows' => $rows ];
		}

		$this->assertSame( $expected['groups'], $actual );
	}
}
