<?php

namespace BeyondElysium\Tests\Workflow;

use BeyondElysium\Models\Game;
use BeyondElysium\Models\Game_Member;
use BeyondElysium\Models\World_Object;
use WP_REST_Request;
use WP_UnitTestCase;

/**
 * A Storyteller narrows the Add from the book list to Fetishes that need a Fera, finds Apeskin by its English and its
 * Portuguese name, copies it into the chronicle, and the book's list still holds the same entry afterwards.
 */
class GeneralItemsWorkflowTest extends WP_UnitTestCase {

	private string $slug = 'general-items-workflow';

	private function dispatch( string $method, string $route, array $body = [], array $params = [] ) {
		$request = new WP_REST_Request( $method, $route );
		foreach ( $params as $key => $value ) {
			$request->set_param( $key, $value );
		}
		if ( $body ) {
			$request->set_header( 'Content-Type', 'application/json' );
			$request->set_body( wp_json_encode( $body ) );
		}
		return rest_get_server()->dispatch( $request );
	}

	public function test_a_storyteller_finds_a_general_fetish_and_copies_it_into_the_chronicle(): void {
		do_action( 'rest_api_init' );

		$game_id     = (int) Game::create( [ 'slug' => $this->slug, 'name' => 'General Items Workflow' ] );
		$storyteller = self::factory()->user->create( [ 'role' => 'editor' ] );
		Game_Member::set_role( $game_id, $storyteller, 'hst' );
		wp_set_current_user( $storyteller );

		// The whole list is paged, and the filters read from what the whole list holds.
		$whole = $this->dispatch( 'GET', '/be/v1/items/catalog' );
		$this->assertSame( 200, $whole->get_status() );
		$whole_data = $whole->get_data();
		$this->assertCount( 20, $whole_data['items'] );
		$this->assertContains( 'Fetish', $whole_data['kinds'] );
		$this->assertContains( 'Fera', $whole_data['creature_types'] );

		// Fetishes that need a Fera, found by the English name.
		$found = $this->dispatch( 'GET', '/be/v1/items/catalog', [], [ 'item_kind' => 'Fetish', 'creature_type' => 'Fera', 'search' => 'Apeskin' ] )->get_data();
		$this->assertSame( [ 'general-items:apeskin' ], array_column( $found['items'], 'book_ref' ) );

		// The same entry by its Portuguese name.
		$in_portuguese = $this->dispatch( 'GET', '/be/v1/items/catalog', [], [ 'item_kind' => 'Fetish', 'search' => 'Pele de Símio' ] )->get_data();
		$this->assertSame( [ 'general-items:apeskin' ], array_column( $in_portuguese['items'], 'book_ref' ) );

		// A Spirit Charm filter never shows it.
		$charms = $this->dispatch( 'GET', '/be/v1/items/catalog', [], [ 'item_kind' => 'Spirit Charm', 'search' => 'Apeskin' ] )->get_data();
		$this->assertSame( [], $charms['items'] );

		// The Storyteller copies it, the way the picker does.
		$entry   = $found['items'][0];
		$created = $this->dispatch( 'POST', "/be/v1/{$this->slug}/world-objects", [
			'object_type' => 'item',
			'name'        => $entry['name'],
			'properties'  => array_merge( $entry['properties'], [ 'book_ref' => $entry['book_ref'] ] ),
		] );
		$this->assertSame( 201, $created->get_status(), wp_json_encode( $created->get_data() ) );
		$saved = World_Object::find( (int) $created->get_data()->id );
		$this->assertSame( $game_id, (int) $saved->game_id );
		$this->assertSame( 'Apeskin', $saved->name );
		$this->assertSame( 'Fetish', $saved->properties['item_kind'] );
		$this->assertSame( 'Fera', $saved->properties['creature_type'] );
		$this->assertSame( 'general-items:apeskin', $saved->properties['book_ref'] );

		// The chronicle's own list shows the copy.
		$mine = $this->dispatch( 'GET', "/be/v1/{$this->slug}/world-objects", [], [ 'object_type' => 'item' ] )->get_data();
		$this->assertContains( 'Apeskin', array_map( static fn( $each ): string => (string) $each->name, (array) $mine ) );

		// The book's list is the same afterwards: the copy is the chronicle's, not the book's.
		$after = $this->dispatch( 'GET', '/be/v1/items/catalog' )->get_data();
		$this->assertSame( $whole_data['total'], $after['total'] );
		$again = $this->dispatch( 'GET', '/be/v1/items/catalog', [], [ 'search' => 'Apeskin' ] )->get_data();
		$this->assertSame( [ 'general-items:apeskin' ], array_column( $again['items'], 'book_ref' ) );
	}

	public function test_a_storyteller_copies_an_item_with_its_description_and_the_chronicle_keeps_it(): void {
		do_action( 'rest_api_init' );

		$game_id     = (int) Game::create( [ 'slug' => $this->slug, 'name' => 'General Items Workflow' ] );
		$storyteller = self::factory()->user->create( [ 'role' => 'editor' ] );
		Game_Member::set_role( $game_id, $storyteller, 'hst' );
		wp_set_current_user( $storyteller );

		$found = $this->dispatch( 'GET', '/be/v1/items/catalog', [], [ 'search' => 'Pooka’s Whiskers' ] )->get_data();
		$this->assertSame( [ 'general-items:pookas-whiskers' ], array_column( $found['items'], 'book_ref' ) );
		$entry = $found['items'][0];
		$this->assertStringContainsString( 'A glass vial containing a pooka’s stolen whiskers', $entry['description'] );

		$created = $this->dispatch( 'POST', "/be/v1/{$this->slug}/world-objects", [
			'object_type' => 'item',
			'name'        => $entry['name'],
			'description' => $entry['description'],
			'properties'  => array_merge( $entry['properties'], [ 'book_ref' => $entry['book_ref'] ] ),
		] );
		$this->assertSame( 201, $created->get_status(), wp_json_encode( $created->get_data() ) );
		$saved = World_Object::find( (int) $created->get_data()->id );
		$this->assertSame( $entry['description'], $saved->description, 'the stored text is the book wording, paragraph for paragraph' );

		// The book's own entry is untouched by the copy.
		$again = $this->dispatch( 'GET', '/be/v1/items/catalog', [], [ 'search' => 'Pooka’s Whiskers' ] )->get_data();
		$this->assertSame( $entry['description'], $again['items'][0]['description'] );
	}
}
