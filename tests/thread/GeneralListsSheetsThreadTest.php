<?php

namespace BeyondElysium\Tests\Thread;

use BeyondElysium\Database\Seeder;
use BeyondElysium\Models\Character;
use BeyondElysium\Models\Creature_Stack;
use BeyondElysium\Models\Game;
use BeyondElysium\Models\Schema_Block;
use BeyondElysium\Services\Block_Includes;
use BeyondElysium\Services\Change_Engine;
use BeyondElysium\Services\Character_Exporter;
use BeyondElysium\Services\Cost_Engine;
use BeyondElysium\Services\Play_State;
use BeyondElysium\Services\Purchase_Scope;
use BeyondElysium\Services\Sheet_Document;
use WP_UnitTestCase;

/**
 * Characters that already hold entries read the same when the lists move into the General blocks: a character holding
 * every entry of every list that includes a General block gets the same printed sheet, Grapevine export, play state,
 * price and approval level for each next step under the old flat blocks and under the merged ones.
 */
class GeneralListsSheetsThreadTest extends WP_UnitTestCase {

	private const GENERAL = [ 'general-abilities', 'general-backgrounds', 'general-merits', 'general-flaws' ];

	private string $slug = 'thread-general-sheets';
	private int $admin;

	public function setUp(): void {
		parent::setUp();
		Game::create( [ 'slug' => $this->slug, 'name' => 'General Sheets by Night' ] );
		$this->admin = self::factory()->user->create( [ 'role' => 'administrator' ] );
		wp_set_current_user( $this->admin );
		Purchase_Scope::reset_cache();
	}

	public function tearDown(): void {
		Purchase_Scope::reset_cache();
		parent::tearDown();
	}

	/**
	 * Every block that includes a General block, by creature type slug.
	 *
	 * @return array<string,string[]>
	 */
	private function including(): array {
		$by_stack = [];
		foreach ( self::GENERAL as $general ) {
			foreach ( Schema_Block::including( $general, '' ) as $slug ) {
				$stack = substr( $slug, 0, (int) strrpos( $slug, '-' ) );
				if ( 'various' !== $stack && null !== Creature_Stack::find_for_game( $stack, $this->slug ) ) {
					$by_stack[ $stack ][] = $slug;
				}
			}
		}
		ksort( $by_stack );
		return $by_stack;
	}

	/**
	 * Every block a General block reaches, stored the way the lists were before they were shared: each entry its
	 * own, no `includes`.
	 *
	 * @param string[] $slugs
	 */
	private function flatten( array $slugs ): void {
		foreach ( $slugs as $slug ) {
			$flat = json_decode( (string) wp_json_encode( Schema_Block::find_by_slug( $slug )->definition ), true );
			unset( $flat['includes'] );
			foreach ( $flat['items'] as &$item ) {
				unset( $item['included_from'] );
			}
			unset( $item );
			$this->assertTrue( Schema_Block::update( $slug, [ 'definition' => $flat ] ), $slug );
		}
		Purchase_Scope::reset_cache();
	}

	/**
	 * The text of a value with the moments it names taken out, so two reads of the same sheet compare equal.
	 *
	 * @param mixed $value
	 */
	private static function stable( $value ): string {
		return (string) preg_replace( '/\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}(\.\d+)?(Z|[+-]\d{2}:?\d{2})?/', 'T', (string) wp_json_encode( $value ) );
	}

	/**
	 * Everything a held sheet reads from the catalog.
	 *
	 * @param array<int,array{id:int,stack:string,blocks:string[]}> $held
	 * @return array<string,string>
	 */
	private function capture( array $held ): array {
		$out = [];
		foreach ( $held as $each ) {
			$character = Character::find( $each['id'] );
			$stack     = $each['stack'];

			$out[ "{$stack} sheet" ]  = self::stable( Sheet_Document::for_characters( [ $each['id'] ], $this->slug ) );
			$out[ "{$stack} export" ] = self::stable( Character_Exporter::export( $each['id'] ) );
			$out[ "{$stack} play" ]   = self::stable( Play_State::for_character( $character ) );

			foreach ( $each['blocks'] as $block ) {
				foreach ( $character->sheet_data[ $block ] as $row ) {
					$change = [ 'change_type' => 'add_trait', 'change_data' => [ 'block_slug' => $block, 'trait' => [ 'name' => $row['name'], 'count' => 2 ] ] ];
					$quote  = Cost_Engine::quote_for_change( $character, $change, false );
					$level  = Change_Engine::resolve_approval_level( $character, (object) $change );
					$out[ "{$stack} {$block} {$row['name']}" ] = self::stable( [ $quote, $level ] );
				}
			}
		}
		return $out;
	}

	public function test_a_character_holding_every_entry_reads_the_same_under_flat_and_merged_blocks(): void {
		$including = $this->including();
		$this->assertGreaterThanOrEqual( 10, count( $including ), 'every creature type that shares General lists is covered' );

		$every = array_merge( ...array_values( $including ) );
		$held  = [];
		foreach ( $including as $stack => $blocks ) {
			$sheet = [];
			foreach ( $blocks as $block ) {
				$rows = [];
				foreach ( Schema_Block::find_by_slug( $block )->definition->items as $item ) {
					$rows[] = [ 'name' => $item->name, 'count' => 1 ];
				}
				$sheet[ $block ] = $rows;
			}
			$id     = Character::create( [ 'name' => "Holds Everything {$stack}", 'stack_slug' => $stack, 'owner_type' => 'chronicle', 'owner_slug' => $this->slug, 'sheet_data' => $sheet ] );
			$held[] = [ 'id' => (int) $id, 'stack' => $stack, 'blocks' => array_keys( $sheet ) ];
		}
		$total = 0;
		foreach ( $held as $each ) {
			foreach ( Character::find( $each['id'] )->sheet_data as $rows ) {
				$total += count( $rows );
			}
		}
		$this->assertGreaterThan( 1500, $total, 'the characters hold the lists whole' );

		$this->flatten( array_merge( $every, self::GENERAL ) );
		foreach ( $every as $slug ) {
			$own = Schema_Block::find_own_for_game( $slug );
			$this->assertSame( [], Block_Includes::slugs( $own->definition ), "{$slug} is flat for the first read" );
		}
		$before = $this->capture( $held );

		Seeder::seed_schema_blocks();
		Purchase_Scope::reset_cache();
		foreach ( $every as $slug ) {
			$this->assertNotSame( [], Block_Includes::slugs( Schema_Block::find_own_for_game( $slug )->definition ), "{$slug} names its General block again" );
		}
		$after = $this->capture( $held );

		$this->assertSame( array_keys( $before ), array_keys( $after ), 'every read happened both times' );
		$differing = [];
		foreach ( $before as $key => $value ) {
			if ( $value !== $after[ $key ] ) {
				$differing[] = $key;
			}
		}
		$this->assertSame( [], array_slice( $differing, 0, 10 ), count( $differing ) . ' reads differ out of ' . count( $before ) );
		$this->assertGreaterThan( 1500, count( $before ), 'the reads cover every held entry' );
	}
}
