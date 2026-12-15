<?php

namespace BeyondElysium\Tests\Thread;

use WP_REST_Request;
use WP_UnitTestCase;

/**
 * `GET /items/catalog` over the real shipped catalog: its filters, its pages and the lists the picker's filters read.
 */
class ItemsCatalogThreadTest extends WP_UnitTestCase {

	public function setUp(): void {
		parent::setUp();
		do_action( 'rest_api_init' );
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
	}

	/**
	 * @param array<string,mixed> $params
	 */
	private function list( array $params = [] ): \WP_REST_Response {
		$request = new WP_REST_Request( 'GET', '/be/v1/items/catalog' );
		foreach ( $params as $key => $value ) {
			$request->set_param( $key, $value );
		}
		$response = rest_get_server()->dispatch( $request );
		$this->assertSame( 200, $response->get_status() );
		return $response;
	}

	public function test_the_first_page_is_twenty_items_and_the_totals_cover_the_whole_catalog(): void {
		$response = $this->list();
		$data     = $response->get_data();
		$this->assertCount( 20, $data['items'] );
		$this->assertSame( 1894, $data['total'] );
		$this->assertSame( 1, $data['page'] );
		$this->assertSame( '1894', $response->get_headers()['X-WP-Total'] );
		$this->assertSame( '95', $response->get_headers()['X-WP-TotalPages'] );
	}

	public function test_a_page_is_at_most_a_hundred_and_the_pages_do_not_overlap(): void {
		$first  = $this->list( [ 'per_page' => 500 ] )->get_data();
		$second = $this->list( [ 'per_page' => 100, 'page' => 2 ] )->get_data();
		$this->assertCount( 100, $first['items'] );
		$this->assertCount( 100, $second['items'] );
		$this->assertSame( [], array_intersect( array_column( $first['items'], 'book_ref' ), array_column( $second['items'], 'book_ref' ) ) );
	}

	public function test_the_list_is_ordered_by_kind_then_items_for_every_creature_type_then_name(): void {
		$items = $this->list( [ 'per_page' => 100 ] )->get_data()['items'];
		$this->assertSame( 'Weapon', $items[0]['properties']['item_kind'] );
		$this->assertArrayNotHasKey( 'creature_type', $items[0]['properties'] );
		$names = array_column( array_filter( $items, static fn( array $i ): bool => $i['properties']['item_kind'] === 'Weapon' && ! isset( $i['properties']['creature_type'] ) ), 'name' );
		$sorted = $names;
		usort( $sorted, 'strcasecmp' );
		$this->assertSame( $sorted, array_values( $names ) );
	}

	public function test_filtering_by_kind(): void {
		$data = $this->list( [ 'item_kind' => 'Spirit Charm', 'per_page' => 100 ] )->get_data();
		$this->assertSame( 186, $data['total'] );
		foreach ( $data['items'] as $item ) {
			$this->assertSame( 'Spirit Charm', $item['properties']['item_kind'] );
		}
	}

	public function test_filtering_by_the_creature_type_an_item_needs(): void {
		$vampire = $this->list( [ 'creature_type' => 'Vampire', 'per_page' => 100 ] )->get_data();
		$this->assertSame( 77, $vampire['total'] );
		$general = $this->list( [ 'creature_type' => 'none', 'per_page' => 1 ] )->get_data();
		$all     = $this->list( [ 'per_page' => 1 ] )->get_data();
		$needing = 0;
		foreach ( [ 'Vampire', 'Fera', 'Mage', 'Changeling', 'Wraith', 'Hunter', 'Mortal', 'Mummy', 'Demon', 'Kuei-jin' ] as $creature ) {
			$needing += $this->list( [ 'creature_type' => $creature, 'per_page' => 1 ] )->get_data()['total'];
		}
		$this->assertSame( $all['total'], $general['total'] + $needing, 'every item either needs one creature type or none' );
	}

	public function test_kind_and_creature_type_filters_combine(): void {
		$data = $this->list( [ 'item_kind' => 'Wonder', 'creature_type' => 'Mage', 'per_page' => 100 ] )->get_data();
		$this->assertGreaterThan( 0, $data['total'] );
		foreach ( $data['items'] as $item ) {
			$this->assertSame( 'Wonder', $item['properties']['item_kind'] );
			$this->assertSame( 'Mage', $item['properties']['creature_type'] );
		}
	}

	public function test_a_search_finds_a_portuguese_name(): void {
		$data = $this->list( [ 'search' => 'Pele de Símio' ] )->get_data();
		$this->assertSame( 1, $data['total'] );
		$this->assertSame( 'Apeskin', $data['items'][0]['name'] );
	}

	public function test_the_filter_lists_name_what_the_whole_catalog_holds(): void {
		$data = $this->list( [ 'item_kind' => 'Armor', 'per_page' => 1 ] )->get_data();
		$this->assertSame( [ 'Weapon', 'Armor', 'Equipment', 'Wonder', 'Relic', 'Talen', 'Treasure', 'Fetish', 'Spirit Charm' ], $data['kinds'] );
		$this->assertSame( [ 'Vampire', 'Fera', 'Mage', 'Wraith', 'Hunter', 'Demon' ], $data['creature_types'], 'only the creature types an item needs' );
		$this->assertContains( 'Melee', $data['item_types'] );
		$this->assertContains( 'general-items', array_column( $data['books'], 'slug' ) );
	}

	public function test_a_page_past_the_last_and_an_unknown_creature_type_return_no_items_with_the_true_total(): void {
		$past = $this->list( [ 'page' => 500, 'per_page' => 100 ] )->get_data();
		$this->assertSame( [], $past['items'] );
		$this->assertSame( 1894, $past['total'] );

		$unknown = $this->list( [ 'creature_type' => 'Not A Creature Type' ] )->get_data();
		$this->assertSame( [], $unknown['items'] );
		$this->assertSame( 0, $unknown['total'] );
	}

	public function test_a_general_item_arrives_with_its_description_text(): void {
		$data = $this->list( [ 'search' => 'Thicket Dust' ] )->get_data();
		$this->assertSame( [ 'general-items:thicket-dust' ], array_column( $data['items'], 'book_ref' ) );
		$this->assertStringStartsWith( '<p>This relic takes the form of fine sand', $data['items'][0]['description'] );
		$this->assertStringEndsWith( 'to make it permanent.</p>', $data['items'][0]['description'] );
		$this->assertSame( 'Evocation: Lore of the Wild 2', $data['items'][0]['properties']['prerequisites'], 'the Evocation line is a field, not repeated in the text' );
		$this->assertStringNotContainsString( '<p>Evocation:', $data['items'][0]['description'] );
	}

	public function test_a_signed_out_request_is_refused(): void {
		wp_set_current_user( 0 );
		$response = rest_get_server()->dispatch( new WP_REST_Request( 'GET', '/be/v1/items/catalog' ) );
		$this->assertContains( $response->get_status(), [ 401, 403 ] );
	}
}
