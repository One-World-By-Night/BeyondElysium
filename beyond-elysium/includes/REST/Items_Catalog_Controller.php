<?php

namespace BeyondElysium\REST;

use BeyondElysium\Services\Item_Catalog;

defined( 'ABSPATH' ) || exit;

/**
 * REST controller for the declared item catalog - book data, read-only, not chronicle-scoped.
 */
class Items_Catalog_Controller extends Base_Controller {

	protected $rest_base = 'items/catalog';

	/**
	 * Registers the REST route for the item catalog.
	 */
	public function register_routes(): void {
		register_rest_route( $this->namespace, '/' . $this->rest_base, [
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'get_items' ],
				'permission_callback' => $this->permission( 'be_view_characters' ),
			],
		] );
	}

	/**
	 * Lists the declared item catalog in list order, filtered by a name search, a book slug, an item type, a kind and a
	 * creature type (`none` for the items that need none), one page at a time (20 by default, 100 at most). The item types,
	 * kinds and creature types the whole catalog holds come with every page so the filters can list them.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response
	 */
	public function get_items( $request ) {
		$items = Item_Catalog::in_list_order( Item_Catalog::search(
			(string) ( $request->get_param( 'search' ) ?? '' ),
			(string) ( $request->get_param( 'book' ) ?? '' ),
			(string) ( $request->get_param( 'item_type' ) ?? '' ),
			Item_Catalog::DEFAULT_ROOT,
			(string) ( $request->get_param( 'item_kind' ) ?? '' ),
			(string) ( $request->get_param( 'creature_type' ) ?? '' )
		) );

		$paging = $this->get_pagination( $request );

		$books = [];
		foreach ( Item_Catalog::load()['books'] as $book ) {
			$books[ $book['slug'] ] = $book;
		}

		$all            = Item_Catalog::load()['items'];
		$kinds_held     = array_values( array_unique( array_map( static fn( array $i ): string => (string) ( $i['properties']['item_kind'] ?? '' ), $all ) ) );
		$creatures_held = array_values( array_unique( array_map( static fn( array $i ): string => (string) ( $i['properties']['creature_type'] ?? '' ), $all ) ) );
		$types_held     = array_values( array_unique( array_filter( array_map( static fn( array $i ): string => (string) ( $i['properties']['item_type'] ?? '' ), $all ) ) ) );
		sort( $types_held );

		$response = new \WP_REST_Response( [
			'items'          => array_slice( $items, $paging['offset'], $paging['per_page'] ),
			'books'          => array_values( $books ),
			'total'          => count( $items ),
			'page'           => $paging['page'],
			'per_page'       => $paging['per_page'],
			'kinds'          => array_values( array_filter( Item_Catalog::KINDS, static fn( string $k ): bool => in_array( $k, $kinds_held, true ) ) ),
			'item_types'     => $types_held,
			'creature_types' => array_values( array_filter( Item_Catalog::CREATURE_TYPES, static fn( string $c ): bool => in_array( $c, $creatures_held, true ) ) ),
		], 200 );

		return $this->paginate( $response, count( $items ), $paging['per_page'], $paging['page'] );
	}
}
