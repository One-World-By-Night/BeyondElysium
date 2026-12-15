<?php

namespace BeyondElysium\Tests\Unit;

use BeyondElysium\Services\Kept_List_Backfill;
use BeyondElysium\Services\Trait_Mapper;
use PHPUnit\Framework\TestCase;

/**
 * The Kuei-jin creature type lists its Rites: the stack, both full templates and the Grapevine import.
 */
class KueijinRitesSectionTest extends TestCase {

	private const CATALOG = BE_PLUGIN_PATH . '/data/catalog/';

	/**
	 * @return array<string,mixed>
	 */
	private static function definition( string $path ): array {
		$file = json_decode( (string) file_get_contents( self::CATALOG . $path ), true );
		self::assertIsArray( $file, $path );
		return $file['definition'];
	}

	/**
	 * @return array<string,mixed>|null
	 */
	private static function section( array $sections, string $block_slug ): ?array {
		foreach ( $sections as $section ) {
			if ( ( $section['block_slug'] ?? '' ) === $block_slug ) {
				return $section;
			}
		}
		return null;
	}

	public function test_the_stack_lists_the_rites_after_the_disciplines(): void {
		$sections = self::definition( 'stacks/kueijin.json' )['sections'];
		$rites    = self::section( $sections, 'kueijin-rites' );

		$this->assertNotNull( $rites, 'the Kuei-jin stack has no Rites section' );
		$this->assertSame( 'Rites', $rites['label'] );
		$this->assertSame( 61, $rites['display_order'] );
		$this->assertFalse( $rites['required'] );
		$this->assertGreaterThan( self::section( $sections, 'kueijin-disciplines' )['display_order'], $rites['display_order'] );
	}

	/**
	 * @return array<string,array{0:string}>
	 */
	public static function full_templates(): array {
		return [
			'sheet_full' => [ 'templates/kueijin.sheet_full.json' ],
			'npc_full'   => [ 'templates/kueijin.npc_full.json' ],
		];
	}

	/**
	 * @dataProvider full_templates
	 */
	public function test_each_full_template_shows_the_rites( string $path ): void {
		$sections = self::definition( $path )['sections'];
		$rites    = self::section( $sections, 'kueijin-rites' );

		$this->assertNotNull( $rites, "{$path} does not show the Rites" );
		$this->assertSame( 'Rites', $rites['title'] );

		$orders = array_column( $sections, 'order' );
		$this->assertSame( range( 1, count( $sections ) ), $orders, 'the sections stay numbered one to n' );
	}

	public function test_the_grapevine_rites_list_goes_to_the_block_and_is_backfilled(): void {
		$result = Trait_Mapper::classify_list( 'kueijin', 'Rites' );

		$this->assertSame( 'sheet_block', $result['outcome'] );
		$this->assertSame( 'kueijin-rites', $result['block_slug'] );
		$this->assertTrue( $result['backfill'] );
	}

	public function test_the_backfill_fills_the_rites_beside_status_and_guanxi(): void {
		$lists = Kept_List_Backfill::lists()['kueijin'] ?? [];

		$this->assertSame( 'kueijin-rites', $lists['Rites'] ?? null );
		$this->assertSame( 'kueijin-status', $lists['Status'] ?? null );
		$this->assertSame( 'kueijin-guanxi', $lists['Guanxi'] ?? null );
	}

	public function test_the_rites_block_the_section_names_exists_and_holds_the_shipped_rites(): void {
		$block = self::definition( 'blocks/kueijin-rites.json' );

		$this->assertCount( 99, $block['items'] );
	}
}
