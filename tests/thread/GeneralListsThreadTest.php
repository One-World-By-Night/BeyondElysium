<?php

namespace BeyondElysium\Tests\Thread;

use BeyondElysium\Database\Seeder;
use BeyondElysium\Models\Change;
use BeyondElysium\Models\Character;
use BeyondElysium\Models\Game;
use BeyondElysium\Models\Game_Member;
use BeyondElysium\Models\Schema_Block;
use BeyondElysium\Services\Catalog_Corrections;
use BeyondElysium\Services\Catalog_Holders;
use BeyondElysium\Services\Change_Engine;
use BeyondElysium\Services\Cost_Engine;
use WP_REST_Request;
use WP_UnitTestCase;

/**
 * The General lists: four shared blocks each creature block names under `includes` and reads merged beneath its own
 * entries. A chronicle edits a General entry once for every creature type, a writer never copies General entries
 * into a creature block, and a chronicle that changed entries before they moved keeps what it changed.
 */
class GeneralListsThreadTest extends WP_UnitTestCase {

	private string $slug = 'thread-general-lists';
	private string $other = 'thread-general-other';
	private int $game_id;
	private int $hst;

	public function setUp(): void {
		parent::setUp();
		do_action( 'rest_api_init' );
		$this->game_id = (int) Game::create( [ 'slug' => $this->slug, 'name' => 'General Lists by Night' ] );
		Game::create( [ 'slug' => $this->other, 'name' => 'Another Chronicle' ] );

		$this->hst = self::factory()->user->create( [ 'role' => 'editor' ] );
		Game_Member::set_role( $this->game_id, $this->hst, 'hst' );
		wp_set_current_user( $this->hst );
	}

	/**
	 * @param array<string,mixed> $params
	 */
	private function call( string $method, string $route, array $params = [] ) {
		$request = new WP_REST_Request( $method, $route );
		foreach ( $params as $key => $value ) {
			$request->set_param( $key, $value );
		}
		return rest_get_server()->dispatch( $request );
	}

	/**
	 * @param array<string,mixed> $params
	 */
	private function catalog( string $method, string $route, array $params = [] ) {
		return $this->call( $method, "/be/v1/{$this->slug}/catalog{$route}", $params );
	}

	/**
	 * @return array<string,mixed>
	 */
	private function entry( string $block, string $name, string $stack = '' ): array {
		$listing = $this->catalog( 'GET', "/{$block}", [ 'stack' => $stack ] )->get_data();
		foreach ( $listing['entries'] as $entry ) {
			if ( 0 === strcasecmp( $entry['name'], $name ) ) {
				return $entry;
			}
		}
		$this->fail( "{$name} is not in {$block}" );
	}

	/**
	 * The item a read block holds by name, or null.
	 */
	private static function item( ?object $block, string $name ): ?object {
		foreach ( is_array( $block->definition->items ?? null ) ? $block->definition->items : [] as $item ) {
			if ( 0 === strcasecmp( (string) $item->name, $name ) ) {
				return $item;
			}
		}
		return null;
	}

	/**
	 * @return string[] Lowercased names.
	 */
	private static function names( ?object $block ): array {
		return array_map( static fn( $item ): string => strtolower( (string) $item->name ), $block->definition->items ?? [] );
	}

	/**
	 * How many entries the shipped file of a block holds of its own, so a pin follows the data and not a number.
	 */
	private static function shipped_count( string $slug ): int {
		$file = json_decode( (string) file_get_contents( BE_PLUGIN_PATH . "/data/catalog/blocks/{$slug}.json" ), true );
		return count( $file['definition']['items'] ?? [] );
	}

	/**
	 * A stored definition, as the row holds it.
	 *
	 * @return array<string,mixed>
	 */
	private static function stored( string $slug, string $game_slug = '' ): array {
		global $wpdb;
		return json_decode( (string) $wpdb->get_var( $wpdb->prepare(
			"SELECT definition FROM {$wpdb->prefix}be_schema_blocks WHERE slug = %s AND game_slug = %s",
			$slug,
			$game_slug
		) ), true ) ?: [];
	}

	/**
	 * @param array<string,mixed> $definition
	 */
	private static function stored_item( array $definition, string $name ): ?array {
		foreach ( $definition['items'] ?? [] as $item ) {
			if ( 0 === strcasecmp( (string) $item['name'], $name ) ) {
				return $item;
			}
		}
		return null;
	}

	private function price_for( string $block, string $name, string $stack, string $game ): ?int {
		$character = Character::find( Character::create( [
			'name' => 'Quote Subject ' . wp_generate_password( 6, false ), 'stack_slug' => $stack, 'owner_type' => 'chronicle', 'owner_slug' => $game,
		] ) );
		$quote = Cost_Engine::quote_for_change( $character, [
			'change_type' => 'add_trait',
			'change_data' => [ 'block_slug' => $block, 'trait' => [ 'name' => $name, 'count' => 1 ] ],
		], false );
		return $quote['priced'] ? (int) $quote['xp'] : null;
	}

	// ---------------------------------------------------------------------------------------------------------------
	// Reads
	// ---------------------------------------------------------------------------------------------------------------

	public function test_the_book_reads_a_creature_block_with_the_general_entries_beneath_its_own(): void {
		$merged = Schema_Block::find_for_game( 'mage-merits' );
		$own    = Schema_Block::find_own_for_game( 'mage-merits' );

		$this->assertSame( [ 'general-merits' ], $merged->definition->includes );
		$this->assertNull( self::item( $own, 'Danger Sense' ), 'the block\'s own entries hold none of General\'s' );
		$this->assertCount( self::shipped_count( 'mage-merits' ), $own->definition->items );
		foreach ( $own->definition->items as $item ) {
			$this->assertObjectNotHasProperty( 'included_from', $item );
		}

		$general = self::item( $merged, 'Danger Sense' );
		$this->assertSame( 'general-merits', $general->included_from );
		$this->assertSame( '2', (string) $general->cost );

		$akashic = self::item( $merged, 'Akashic Awareness' );
		$this->assertObjectNotHasProperty( 'included_from', $akashic, 'a creature\'s own entry carries no mark' );

		$names = self::names( $merged );
		$this->assertSame( array_values( array_unique( $names ) ), $names, 'a name is listed once' );
		$sorted = $names;
		sort( $sorted, SORT_STRING );
		$this->assertSame( $sorted, $names, 'the list is in name order' );
		$this->assertGreaterThan( count( $own->definition->items ), count( $merged->definition->items ) );
	}

	public function test_a_creatures_own_copy_of_a_general_entry_wins_by_name(): void {
		$general = Schema_Block::find_by_slug( 'general-backgrounds' );
		$own     = Schema_Block::find_own_for_game( 'vampire-backgrounds' );
		$merged  = Schema_Block::find_for_game( 'vampire-backgrounds' );

		$shared = array_values( array_intersect( self::names( $general ), self::names( $own ) ) );
		$this->assertNotSame( [], $shared, 'the Vampire block keeps a copy of at least one General entry that differs' );
		foreach ( $shared as $name ) {
			$read = self::item( $merged, $name );
			$this->assertObjectNotHasProperty( 'included_from', $read, "{$name}: the creature's own copy is the one read" );
			$this->assertEquals( self::item( $own, $name )->cost ?? null, $read->cost ?? null );
		}
	}

	public function test_every_finder_merges_and_the_own_finder_does_not(): void {
		$one = Schema_Block::find_by_slug( 'vampire-merits' );
		$this->assertNotNull( self::item( $one, 'Danger Sense' ) );
		$this->assertNotNull( self::item( Schema_Block::find( (int) $one->id ), 'Danger Sense' ) );
		$this->assertNotNull( self::item( Schema_Block::find_for_game( 'vampire-merits', $this->slug ), 'Danger Sense' ) );

		$many = Schema_Block::find_by_slugs_for_game( [ 'vampire-merits', 'mage-merits' ], $this->slug );
		$this->assertCount( 2, $many );
		foreach ( $many as $block ) {
			$this->assertNotNull( self::item( $block, 'Danger Sense' ), $block->slug );
		}

		$listed = Schema_Block::all_for_game( [ 'section_type' => 'trait_list', 'per_page' => 500, 'offset' => 0 ], $this->slug );
		$by     = array_column( array_map( static fn( $block ): array => [ 'slug' => $block->slug, 'block' => $block ], $listed ), 'block', 'slug' );
		$this->assertNotNull( self::item( $by['mage-merits'], 'Danger Sense' ) );

		$own_list = Schema_Block::all_for_game( [ 'section_type' => 'trait_list', 'per_page' => 500, 'offset' => 0 ], $this->slug, true );
		$own_by   = array_column( array_map( static fn( $block ): array => [ 'slug' => $block->slug, 'block' => $block ], $own_list ), 'block', 'slug' );
		$this->assertNull( self::item( $own_by['mage-merits'], 'Danger Sense' ) );
		$this->assertNotNull( self::item( $own_by['general-merits'], 'Danger Sense' ), 'General\'s own list is its own entries' );
	}

	public function test_a_chronicle_changes_a_general_entry_once_and_every_creature_type_reads_it(): void {
		$this->assertSame( 2, $this->price_for( 'vampire-merits', 'Danger Sense', 'vampire', $this->slug ) );
		$this->assertSame( 2, $this->price_for( 'mage-merits', 'Danger Sense', 'mage', $this->slug ) );

		$entry    = $this->entry( 'general-merits', 'Danger Sense' );
		$response = $this->catalog( 'PUT', '/general-merits/entries', [ 'name' => 'Danger Sense', 'etag' => $entry['etag'], 'changes' => [ 'cost' => '4' ] ] );
		$this->assertSame( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );

		$this->assertNotNull( Schema_Block::copy_for_game( 'general-merits', $this->slug ), 'the chronicle copied General Merits' );
		$this->assertNull( Schema_Block::copy_for_game( 'vampire-merits', $this->slug ), 'no creature block was copied' );
		$this->assertNull( Schema_Block::copy_for_game( 'mage-merits', $this->slug ) );

		$this->assertSame( 4, $this->price_for( 'vampire-merits', 'Danger Sense', 'vampire', $this->slug ), 'a Vampire pays the chronicle\'s price' );
		$this->assertSame( 4, $this->price_for( 'mage-merits', 'Danger Sense', 'mage', $this->slug ), 'a Mage pays the same' );
		$this->assertSame( '4', (string) self::item( Schema_Block::find_for_game( 'mage-merits', $this->slug ), 'Danger Sense' )->cost );

		$this->assertSame( 2, $this->price_for( 'vampire-merits', 'Danger Sense', 'vampire', $this->other ), 'another chronicle pays the book\'s price' );
		$this->assertSame( '2', (string) self::item( Schema_Block::find_by_slug( 'general-merits' ), 'Danger Sense' )->cost, 'the book keeps its price' );
	}

	public function test_a_chronicles_own_copy_of_a_creature_block_still_reads_the_chronicles_general_copy(): void {
		$entry = $this->entry( 'general-merits', 'Danger Sense' );
		$this->catalog( 'PUT', '/general-merits/entries', [ 'name' => 'Danger Sense', 'etag' => $entry['etag'], 'changes' => [ 'cost' => '5' ] ] );

		$added = $this->catalog( 'POST', '/mage-merits/entries', [ 'name' => 'Hollow Wit', 'cost' => '3' ] );
		$this->assertSame( 201, $added->get_status(), wp_json_encode( $added->get_data() ) );
		$this->assertNotNull( Schema_Block::copy_for_game( 'mage-merits', $this->slug ) );

		$read = Schema_Block::find_for_game( 'mage-merits', $this->slug );
		$this->assertNotNull( self::item( $read, 'Hollow Wit' ) );
		$this->assertSame( '5', (string) self::item( $read, 'Danger Sense' )->cost, 'the chronicle\'s General copy, not the book\'s' );
		$this->assertSame( 'general-merits', self::item( $read, 'Danger Sense' )->included_from );
	}

	// ---------------------------------------------------------------------------------------------------------------
	// Writes
	// ---------------------------------------------------------------------------------------------------------------

	public function test_update_drops_the_merged_entries_before_it_saves(): void {
		$own_count = count( Schema_Block::find_own_for_game( 'mage-merits' )->definition->items );

		$read = Schema_Block::find_for_game( 'mage-merits', $this->slug );
		$this->assertGreaterThan( $own_count, count( $read->definition->items ) );
		Schema_Block::find_or_create_fork_for_game( 'mage-merits', $this->slug );

		$this->assertTrue( Schema_Block::update( 'mage-merits', [ 'definition' => $read->definition ], $this->slug ) );
		$copy = self::stored( 'mage-merits', $this->slug );
		$this->assertCount( $own_count, $copy['items'], 'the copy holds the block\'s own entries and no General entry' );
		$this->assertNull( self::stored_item( $copy, 'Danger Sense' ) );
		$this->assertSame( [ 'general-merits' ], $copy['includes'], 'the copy still names its General block' );
		$this->assertStringNotContainsString( 'included_from', (string) wp_json_encode( $copy ) );

		$this->assertTrue( Schema_Block::update( 'mage-merits', [ 'definition' => $read->definition ] ), 'the book\'s row too' );
		$this->assertCount( $own_count, self::stored( 'mage-merits' )['items'] );
		$this->assertStringNotContainsString( 'included_from', (string) wp_json_encode( self::stored( 'mage-merits' ) ) );
	}

	public function test_the_schema_blocks_editor_reads_own_entries_and_saves_without_copying_general(): void {
		$own_count = count( Schema_Block::find_own_for_game( 'mage-merits' )->definition->items );

		$merged = $this->call( 'GET', '/be/v1/schema-blocks/mage-merits', [ 'game_slug' => $this->slug ] );
		$this->assertSame( 200, $merged->get_status() );
		$this->assertGreaterThan( $own_count, count( $merged->get_data()->definition->items ), 'a read without own is merged' );

		$own = $this->call( 'GET', '/be/v1/schema-blocks/mage-merits', [ 'game_slug' => $this->slug, 'own' => 'true' ] );
		$this->assertCount( $own_count, $own->get_data()->definition->items );
		$this->assertSame( [ 'general-merits' ], $own->get_data()->definition->includes );

		$off = $this->call( 'GET', '/be/v1/schema-blocks/mage-merits', [ 'game_slug' => $this->slug, 'own' => 'false' ] );
		$this->assertGreaterThan( $own_count, count( $off->get_data()->definition->items ), 'own=false is a merged read' );

		$list = $this->call( 'GET', '/be/v1/schema-blocks', [ 'game_slug' => $this->slug, 'search' => 'Merits', 'own' => 'true', 'per_page' => 100 ] );
		$this->assertSame( 200, $list->get_status() );
		foreach ( $list->get_data() as $block ) {
			$this->assertStringNotContainsString( 'included_from', (string) wp_json_encode( $block->definition ), $block->slug );
		}

		Schema_Block::find_or_create_fork_for_game( 'mage-merits', $this->slug );
		$definition                  = json_decode( (string) wp_json_encode( $own->get_data()->definition ), true );
		$definition['items'][0]['cost'] = '3';
		$save = $this->call( 'PUT', "/be/v1/{$this->slug}/schema-blocks/mage-merits", [ 'definition' => $definition ] );
		$this->assertSame( 200, $save->get_status(), wp_json_encode( $save->get_data() ) );
		$this->assertCount( $own_count, self::stored( 'mage-merits', $this->slug )['items'], 'saving the editor\'s own read adds no General entry' );
	}

	public function test_an_entry_a_general_block_offers_cannot_be_added_to_a_creature_block(): void {
		$response = $this->catalog( 'POST', '/vampire-merits/entries', [ 'name' => 'Danger Sense', 'cost' => '2' ] );
		$this->assertSame( 409, $response->get_status() );
		$this->assertSame( 'entry_exists', $response->as_error()->get_error_code() );
		$this->assertStringContainsString( 'General', $response->as_error()->get_error_message() );
		$this->assertNull( Schema_Block::copy_for_game( 'vampire-merits', $this->slug ), 'nothing was written' );
	}

	// ---------------------------------------------------------------------------------------------------------------
	// The Catalog tab
	// ---------------------------------------------------------------------------------------------------------------

	public function test_the_catalog_tab_lists_a_general_group_first_and_creature_sections_list_their_own(): void {
		$groups = $this->catalog( 'GET', '' )->get_data()['creature_types'];
		$this->assertSame( '_general', $groups[0]['stack'] );
		$this->assertTrue( $groups[0]['general'] );

		$general = array_column( $groups[0]['sections'], null, 'block_slug' );
		foreach ( [ 'general-abilities', 'general-backgrounds', 'general-merits', 'general-flaws' ] as $slug ) {
			$this->assertArrayHasKey( $slug, $general );
		}
		foreach ( array_slice( $groups, 1 ) as $group ) {
			$this->assertFalse( $group['general'] );
		}

		$by_stack = array_column( array_slice( $groups, 1 ), 'sections', 'stack' );
		$mage     = array_column( $by_stack['mage'], null, 'block_slug' );
		$this->assertSame( [ 'general-merits' ], $mage['mage-merits']['includes'] );

		$general_entries = $this->catalog( 'GET', '/general-merits' )->get_data()['entries'];
		$this->assertContains( 'Danger Sense', array_column( $general_entries, 'name' ) );
		$mage_entries = $this->catalog( 'GET', '/mage-merits', [ 'stack' => 'mage' ] )->get_data()['entries'];
		$this->assertNotContains( 'Danger Sense', array_column( $mage_entries, 'name' ), 'a creature section lists its own entries' );
		$this->assertContains( 'Akashic Awareness', array_column( $mage_entries, 'name' ) );
	}

	public function test_a_general_entrys_in_use_count_adds_every_including_block(): void {
		foreach ( [ [ 'vampire', 'vampire-merits' ], [ 'mage', 'mage-merits' ], [ 'mage', 'mage-merits' ] ] as $i => [ $stack, $block ] ) {
			Character::create( [
				'name' => "Holder {$i}", 'stack_slug' => $stack, 'owner_type' => 'chronicle', 'owner_slug' => $this->slug,
				'sheet_data' => [ $block => [ [ 'name' => 'Danger Sense', 'count' => 1 ] ] ],
			] );
		}
		$waiting = Character::create( [ 'name' => 'Waiting', 'stack_slug' => 'vampire', 'owner_type' => 'chronicle', 'owner_slug' => $this->slug ] );
		Change::create( [
			'character_id' => $waiting, 'change_type' => 'add_trait', 'status' => 'pending', 'submitted_by' => $this->hst,
			'change_data'  => [ 'block_slug' => 'vampire-merits', 'trait' => [ 'name' => 'Danger Sense', 'count' => 1 ] ],
		] );
		Character::create( [
			'name' => 'Elsewhere', 'stack_slug' => 'mage', 'owner_type' => 'chronicle', 'owner_slug' => $this->other,
			'sheet_data' => [ 'mage-merits' => [ [ 'name' => 'Danger Sense', 'count' => 1 ] ] ],
		] );

		$this->assertSame( [ 'characters' => 3, 'changes' => 1 ], Catalog_Holders::of( Catalog_Holders::for_block( $this->slug, 'general-merits' ), 'Danger Sense' ) );
		$this->assertSame( [ 'characters' => 1, 'changes' => 1 ], Catalog_Holders::of( Catalog_Holders::for_block( $this->slug, 'vampire-merits' ), 'Danger Sense' ), 'a creature block counts only its own holders' );
		$this->assertSame( [ 'characters' => 2, 'changes' => 0 ], Catalog_Holders::of( Catalog_Holders::for_block( $this->slug, 'mage-merits' ), 'Danger Sense' ) );

		$entry = $this->entry( 'general-merits', 'Danger Sense' );
		$this->assertSame( [ 'characters' => 3, 'changes' => 1 ], $entry['in_use'] );
		$this->assertSame( '3 characters hold this, and 1 change waiting names it.', $entry['in_use_note'] );

		$renamed = $this->catalog( 'PUT', '/general-merits/entries', [ 'name' => 'Danger Sense', 'etag' => $entry['etag'], 'changes' => [ 'cost' => '4' ] ] );
		$this->assertSame( 200, $renamed->get_status(), 'a held entry can be repriced' );
		$this->assertSame( [ 'characters' => 3, 'changes' => 1 ], $this->entry( 'general-merits', 'Danger Sense' )['in_use'] );
	}

	// ---------------------------------------------------------------------------------------------------------------
	// Approval rules
	// ---------------------------------------------------------------------------------------------------------------

	public function test_an_approval_rule_on_a_general_entry_reaches_every_creature_type(): void {
		$made = $this->call( 'POST', "/be/v1/{$this->slug}/approval-rules", [
			'block_slug' => 'general-merits', 'target_type' => 'item', 'target_name' => 'Danger Sense', 'approval' => 'st', 'reason' => 'Hunter Coordinator Notify',
		] );
		$this->assertSame( 201, $made->get_status(), wp_json_encode( $made->get_data() ) );

		$this->assertNotNull( Schema_Block::copy_for_game( 'general-merits', $this->slug ), 'the rule is set on the General block' );
		$this->assertNull( Schema_Block::copy_for_game( 'vampire-merits', $this->slug ), 'no creature block was copied' );
		$this->assertNull( Schema_Block::copy_for_game( 'mage-merits', $this->slug ) );

		foreach ( [ [ 'vampire', 'vampire-merits' ], [ 'mage', 'mage-merits' ] ] as [ $stack, $block ] ) {
			$character = Character::find( Character::create( [ 'name' => "Subject {$stack}", 'stack_slug' => $stack, 'owner_type' => 'chronicle', 'owner_slug' => $this->slug ] ) );
			$change    = (object) [ 'change_type' => 'add_trait', 'change_data' => [ 'block_slug' => $block, 'trait' => [ 'name' => 'Danger Sense', 'count' => 1 ] ] ];
			$resolved  = Change_Engine::explicit_approval( $character, $change );
			$this->assertSame( 'st', $resolved['level'] ?? null, "{$stack} needs a Storyteller" );
		}

		$elsewhere = Character::find( Character::create( [ 'name' => 'Subject elsewhere', 'stack_slug' => 'mage', 'owner_type' => 'chronicle', 'owner_slug' => $this->other ] ) );
		$change    = (object) [ 'change_type' => 'add_trait', 'change_data' => [ 'block_slug' => 'mage-merits', 'trait' => [ 'name' => 'Danger Sense', 'count' => 1 ] ] ];
		$this->assertNull( Change_Engine::explicit_approval( $elsewhere, $change ), 'another chronicle has no such rule' );

		$listed = $this->call( 'GET', "/be/v1/{$this->slug}/approval-rules" )->get_data();
		$this->assertContains( 'general-merits', array_column( $listed, 'block_slug' ) );
		$this->assertNotContains( 'mage-merits', array_column( $listed, 'block_slug' ), 'the rule is listed once, on the General block' );
	}

	// ---------------------------------------------------------------------------------------------------------------
	// A chronicle that changed entries before they moved: kony's shape
	// ---------------------------------------------------------------------------------------------------------------

	/**
	 * A chronicle that changed entries of a flat list: the book's Vampire Backgrounds with every General entry its
	 * own, the chronicle's copy of it with two entries repriced and two removed, then the seeder bringing in the
	 * shared book (ten own entries and `includes`) and rebuilding the copy.
	 */
	private function seed_over_a_chronicle_that_changed_entries(): void {
		$flat = json_decode( (string) wp_json_encode( Schema_Block::find_by_slug( 'vampire-backgrounds' )->definition ), true );
		unset( $flat['includes'] );
		foreach ( $flat['items'] as &$item ) {
			unset( $item['included_from'] );
		}
		unset( $item );
		$this->assertTrue( Schema_Block::update( 'vampire-backgrounds', [ 'definition' => $flat ] ) );
		$this->assertNotNull( self::stored_item( self::stored( 'vampire-backgrounds' ), 'Allies' ), 'the old book held Allies itself' );
		$this->assertNotNull( self::stored_item( self::stored( 'vampire-backgrounds' ), 'Bureaucracy' ) );

		$copy = json_decode( (string) wp_json_encode( Schema_Block::find_or_create_fork_for_game( 'vampire-backgrounds', $this->slug )->definition ), true );
		$this->assertNotSame( '2', (string) self::stored_item( $copy, 'Allies' )['cost'] );
		$kept = [];
		foreach ( $copy['items'] as $item ) {
			if ( in_array( $item['name'], [ 'Bureaucracy', 'Church' ], true ) ) {
				continue;
			}
			if ( in_array( $item['name'], [ 'Allies', 'Contacts' ], true ) ) {
				$item['cost'] = '2';
			}
			$kept[] = $item;
		}
		$copy['items'] = $kept;
		$this->assertTrue( Schema_Block::update( 'vampire-backgrounds', [ 'definition' => $copy ], $this->slug ) );

		Seeder::seed_schema_blocks();
	}

	public function test_the_seeder_rebuilds_a_chronicle_that_changed_entries_before_they_moved(): void {
		$this->seed_over_a_chronicle_that_changed_entries();

		$book = self::stored( 'vampire-backgrounds' );
		$this->assertSame( [ 'general-backgrounds' ], $book['includes'], 'the book names General again' );
		$this->assertNull( self::stored_item( $book, 'Allies' ), 'and no longer holds the entries General now offers' );
		$this->assertCount( self::shipped_count( 'vampire-backgrounds' ), $book['items'] );

		$copy = self::stored( 'vampire-backgrounds', $this->slug );
		$this->assertSame( [ 'general-backgrounds' ], $copy['includes'] );
		$this->assertSame( '2', (string) self::stored_item( $copy, 'Allies' )['cost'], 'the repriced entries stay the chronicle\'s own' );
		$this->assertSame( '2', (string) self::stored_item( $copy, 'Contacts' )['cost'] );
		$this->assertNull( self::stored_item( $copy, 'Bureaucracy' ), 'a removal is not put back' );
		$this->assertNull( self::stored_item( $copy, 'Church' ) );
		$this->assertStringNotContainsString( 'included_from', (string) wp_json_encode( $copy ) );

		$read = Schema_Block::find_for_game( 'vampire-backgrounds', $this->slug );
		$this->assertSame( '2', (string) self::item( $read, 'Allies' )->cost, 'the chronicle\'s price wins by name over General\'s' );
		$this->assertObjectNotHasProperty( 'included_from', self::item( $read, 'Allies' ) );
		$this->assertNull( self::item( $read, 'Bureaucracy' ), 'a removed name stays out though General offers it' );
		$this->assertNull( self::item( $read, 'Church' ) );
		$this->assertSame( array_values( array_unique( self::names( $read ) ) ), self::names( $read ), 'every name once' );

		$general = Schema_Block::find_by_slug( 'general-backgrounds' );
		$offered = array_diff( self::names( $general ), [ 'bureaucracy', 'church' ], self::names( Schema_Block::find_own_for_game( 'vampire-backgrounds', $this->slug ) ) );
		$this->assertNotSame( [], $offered );
		foreach ( $offered as $name ) {
			$this->assertSame( 'general-backgrounds', self::item( $read, $name )->included_from ?? null, "{$name} comes from General" );
		}

		$elsewhere = Schema_Block::find_for_game( 'vampire-backgrounds', $this->other );
		$this->assertNotNull( self::item( $elsewhere, 'Bureaucracy' ), 'another chronicle still reads the book' );
		$this->assertSame( '1', (string) self::item( $elsewhere, 'Allies' )->cost );
	}

	public function test_the_seeder_raises_no_new_flags_for_a_chronicle_that_changed_entries_before_they_moved(): void {
		$game = Game::find( $this->game_id );
		$this->assertSame( [], Catalog_Corrections::for_game( $game ) );

		$this->seed_over_a_chronicle_that_changed_entries();

		$flags = array_filter( Catalog_Corrections::for_game( $game ), static fn( array $flag ): bool => 'vampire-backgrounds' === $flag['target'] );
		$this->assertSame( [], array_values( $flags ), 'no change reads as a book removal or a book change' );
	}

	public function test_taking_the_books_value_for_a_moved_entry_drops_the_chronicles_copy(): void {
		$this->seed_over_a_chronicle_that_changed_entries();

		$entry = $this->entry( 'vampire-backgrounds', 'Allies', 'vampire' );
		$this->assertSame( '2', (string) $entry['cost'] );
		$this->assertSame( 'changed', $entry['origin'], 'a change over the General entry reads as changed' );

		$back = $this->catalog( 'POST', '/vampire-backgrounds/entries/revert', [ 'name' => 'Allies' ] );
		$this->assertSame( 200, $back->get_status(), wp_json_encode( $back->get_data() ) );

		$this->assertNull( self::stored_item( self::stored( 'vampire-backgrounds', $this->slug ), 'Allies' ), 'the moved entry left the chronicle\'s copy' );
		$read = Schema_Block::find_for_game( 'vampire-backgrounds', $this->slug );
		$this->assertSame( '1', (string) self::item( $read, 'Allies' )->cost, 'General\'s price shows' );
		$this->assertSame( 'general-backgrounds', self::item( $read, 'Allies' )->included_from );
		$this->assertSame( '2', (string) self::item( $read, 'Contacts' )->cost, 'an entry not reverted keeps the chronicle\'s price' );
	}
}
