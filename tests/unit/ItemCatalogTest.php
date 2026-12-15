<?php

namespace BeyondElysium\Tests\Unit;

use BeyondElysium\Services\Item_Catalog;
use PHPUnit\Framework\TestCase;

/**
 * The declared item catalog loader: load, search by name/book/type, and resolve a single entry by its `book_ref`,
 * against synthetic fixtures and the real shipped Dark Epics file.
 */
class ItemCatalogTest extends TestCase {

	/** @var string[] */
	private array $tmp_dirs = [];

	protected function tearDown(): void {
		foreach ( $this->tmp_dirs as $dir ) {
			self::remove_dir( $dir );
		}
		$this->tmp_dirs = [];
		Item_Catalog::reset_cache();
		parent::tearDown();
	}

	private static function remove_dir( string $dir ): void {
		if ( ! is_dir( $dir ) ) {
			return;
		}
		$items = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ),
			\RecursiveIteratorIterator::CHILD_FIRST
		);
		foreach ( $items as $item ) {
			$item->isDir() ? rmdir( $item->getPathname() ) : unlink( $item->getPathname() );
		}
		rmdir( $dir );
	}

	/**
	 * Builds a temp `data/catalog/items`-shaped tree from `['book-slug' => [...items...]]`.
	 *
	 * @param array<string,array<int,array<string,mixed>>> $books
	 */
	private function build_catalog( array $books ): string {
		$root = sys_get_temp_dir() . '/be-item-catalog-test-' . uniqid();
		@mkdir( $root, 0777, true );
		foreach ( $books as $slug => $items ) {
			$path = "{$root}/{$slug}.json";
			$data = [
				'format'     => 1,
				'kind'       => 'item_catalog',
				'slug'       => $slug,
				'name'       => ucfirst( $slug ),
				'provenance' => [ 'sources' => [ 'test fixture' ] ],
				'items'      => $items,
			];
			file_put_contents( $path, (string) json_encode( $data ) );
		}
		$this->tmp_dirs[] = $root;
		return $root;
	}

	private function item( string $key, string $name, array $overrides = [] ): array {
		return array_merge( [
			'key'         => $key,
			'name'        => $name,
			'object_type' => 'item',
			'properties'  => [ 'item_kind' => 'Weapon', 'item_type' => 'Melee' ],
			'source'      => [ 'book' => 'Test', 'code' => 'WW00000', 'page' => 1 ],
		], $overrides );
	}

	public function test_a_fresh_root_with_no_files_loads_empty(): void {
		$root = sys_get_temp_dir() . '/be-item-catalog-test-never-created-' . uniqid();
		$result = Item_Catalog::load( $root );
		$this->assertSame( [], $result['items'] );
		$this->assertSame( [], $result['books'] );
	}

	public function test_items_carry_their_own_book_name_slug_and_ref(): void {
		$root  = $this->build_catalog( [ 'test-book' => [ $this->item( 'broken-bottle', 'Broken Bottle' ) ] ] );
		$items = Item_Catalog::load( $root )['items'];
		$this->assertCount( 1, $items );
		$this->assertSame( 'Test-book', $items[0]['book'] );
		$this->assertSame( 'test-book', $items[0]['book_slug'] );
		$this->assertSame( 'test-book:broken-bottle', $items[0]['book_ref'] );
	}

	public function test_an_invalid_file_is_skipped_not_fatal(): void {
		$root = $this->build_catalog( [ 'good-book' => [ $this->item( 'knife', 'Knife' ) ] ] );
		file_put_contents( "{$root}/bad-book.json", '{ not valid json' );
		$result = Item_Catalog::load( $root );
		$this->assertCount( 1, $result['items'] );
		$this->assertNotEmpty( $result['errors'] );
	}

	public function test_search_by_name_is_case_insensitive_substring(): void {
		$root = $this->build_catalog( [ 'test-book' => [
			$this->item( 'broken-bottle', 'Broken Bottle' ),
			$this->item( 'knife', 'Knife/Dagger' ),
		] ] );
		$found = Item_Catalog::search( 'bottle', '', '', $root );
		$this->assertCount( 1, $found );
		$this->assertSame( 'Broken Bottle', $found[0]['name'] );
	}

	public function test_search_by_book_slug(): void {
		$root = $this->build_catalog( [
			'book-a' => [ $this->item( 'a1', 'Item A1' ) ],
			'book-b' => [ $this->item( 'b1', 'Item B1' ) ],
		] );
		$found = Item_Catalog::search( '', 'book-b', '', $root );
		$this->assertCount( 1, $found );
		$this->assertSame( 'Item B1', $found[0]['name'] );
	}

	public function test_search_by_item_type(): void {
		$root = $this->build_catalog( [ 'test-book' => [
			$this->item( 'sword', 'Sword', [ 'properties' => [ 'item_kind' => 'Weapon', 'item_type' => 'Melee' ] ] ),
			$this->item( 'bow', 'Bow', [ 'properties' => [ 'item_kind' => 'Weapon', 'item_type' => 'Ranged' ] ] ),
		] ] );
		$found = Item_Catalog::search( '', '', 'Ranged', $root );
		$this->assertCount( 1, $found );
		$this->assertSame( 'Bow', $found[0]['name'] );
	}

	public function test_find_resolves_a_real_book_ref(): void {
		$root  = $this->build_catalog( [ 'test-book' => [ $this->item( 'broken-bottle', 'Broken Bottle' ) ] ] );
		$found = Item_Catalog::find( 'test-book:broken-bottle', $root );
		$this->assertNotNull( $found );
		$this->assertSame( 'Broken Bottle', $found['name'] );
	}

	public function test_find_returns_null_for_an_unknown_ref(): void {
		$root = $this->build_catalog( [ 'test-book' => [ $this->item( 'broken-bottle', 'Broken Bottle' ) ] ] );
		$this->assertNull( Item_Catalog::find( 'test-book:no-such-key', $root ) );
	}

	public function test_the_real_shipped_catalog_loads_and_resolves(): void {
		Item_Catalog::reset_cache();
		$result = Item_Catalog::load();
		$this->assertSame( [], $result['errors'] );
		$this->assertCount( 174 + 1720, $result['items'], 'the ten book files (174 entries) and the General items (1,720)' );
		$this->assertContains( 'Dark Epics', array_column( $result['books'], 'name' ) );
		$this->assertContains( 'Laws of the Night Revised Edition', array_column( $result['books'], 'name' ) );
		$this->assertContains( "Mind's Eye Theatre: Changing Breeds II", array_column( $result['books'], 'name' ) );
		$this->assertContains( 'Changing Breeds 4', array_column( $result['books'], 'name' ) );

		$bottle = Item_Catalog::find( 'dark-epics:broken-bottle' );
		$this->assertNotNull( $bottle );
		$this->assertSame( 'Broken Bottle', $bottle['name'] );
		$this->assertSame( 1, $bottle['properties']['bonus'] );

		$stake = Item_Catalog::find( 'laws-of-the-night-revised:wooden-stake' );
		$this->assertNotNull( $stake );
		$this->assertSame( 'Wooden Stake', $stake['name'] );

		$fetish = Item_Catalog::find( 'changing-breeds-2:mace-of-the-winds' );
		$this->assertNotNull( $fetish );
		$this->assertSame( 'Mace of the Winds', $fetish['name'] );
		$this->assertSame( 3, $fetish['properties']['bonus'] );

		$bindhi = Item_Catalog::find( 'changing-breeds-4:indomitable-eye' );
		$this->assertNotNull( $bindhi );
		$this->assertSame( 'Indomitable Eye', $bindhi['name'] );
		$this->assertSame( 5, $bindhi['properties']['level'] );
	}

	public function test_search_by_kind_and_by_creature_type(): void {
		$root = $this->build_catalog( [ 'test-book' => [
			$this->item( 'sword', 'Sword' ),
			$this->item( 'vest', 'Vest', [ 'properties' => [ 'item_kind' => 'Armor' ] ] ),
			$this->item( 'apeskin', 'Apeskin', [ 'properties' => [ 'item_kind' => 'Fetish', 'creature_type' => 'Fera' ] ] ),
			$this->item( 'wand', 'Wand', [ 'properties' => [ 'item_kind' => 'Wonder', 'creature_type' => 'Mage' ] ] ),
		] ] );
		$this->assertSame( [ 'Vest' ], array_column( Item_Catalog::search( '', '', '', $root, 'armor' ), 'name' ) );
		$this->assertSame( [ 'Apeskin' ], array_column( Item_Catalog::search( '', '', '', $root, '', 'Fera' ), 'name' ) );
		$this->assertSame( [ 'Sword', 'Vest' ], array_column( Item_Catalog::search( '', '', '', $root, '', 'none' ), 'name' ) );
		$this->assertSame( [], Item_Catalog::search( '', '', '', $root, 'Weapon', 'Mage' ) );
		$this->assertCount( 4, Item_Catalog::search( '', '', '', $root ) );
	}

	public function test_search_by_name_also_reads_the_portuguese_name(): void {
		$root = $this->build_catalog( [ 'test-book' => [ $this->item( 'bottle', 'Broken Bottle', [ 'name_pt' => 'Garrafa Quebrada' ] ) ] ] );
		$this->assertCount( 1, Item_Catalog::search( 'garrafa', '', '', $root ) );
		$this->assertCount( 1, Item_Catalog::search( 'bottle', '', '', $root ) );
	}

	public function test_list_order_is_kind_then_items_for_every_creature_then_name(): void {
		$root = $this->build_catalog( [ 'test-book' => [
			$this->item( 'z', 'Zed', [ 'properties' => [ 'item_kind' => 'Fetish', 'creature_type' => 'Fera' ] ] ),
			$this->item( 'a', 'Axe', [ 'properties' => [ 'item_kind' => 'Weapon', 'creature_type' => 'Hunter' ] ] ),
			$this->item( 'b', 'Bow', [ 'properties' => [ 'item_kind' => 'Weapon' ] ] ),
			$this->item( 'c', 'Cloak', [ 'properties' => [ 'item_kind' => 'Armor' ] ] ),
			$this->item( 'd', 'Dagger', [ 'properties' => [ 'item_kind' => 'Weapon' ] ] ),
		] ] );
		$ordered = Item_Catalog::in_list_order( Item_Catalog::search( '', '', '', $root ) );
		$this->assertSame( [ 'Bow', 'Dagger', 'Axe', 'Cloak', 'Zed' ], array_column( $ordered, 'name' ) );
	}

	public function test_every_shipped_entry_has_a_kind_and_only_a_known_creature_type(): void {
		Item_Catalog::reset_cache();
		$books = [];
		foreach ( Item_Catalog::load()['items'] as $item ) {
			$props = $item['properties'];
			$this->assertContains( $props['item_kind'] ?? null, Item_Catalog::KINDS, $item['book_ref'] . ' has no known kind' );
			if ( isset( $props['creature_type'] ) ) {
				$this->assertContains( $props['creature_type'], Item_Catalog::CREATURE_TYPES, $item['book_ref'] );
			}
			$books[ $item['book_slug'] ][ $item['key'] ] = true;
		}
		$this->assertArrayHasKey( 'general-items', $books );
		$this->assertCount( 1720, $books['general-items'] );
	}

	public function test_a_book_file_entry_is_filed_under_the_kind_its_book_type_means(): void {
		$kinds = [ 'Melee' => 'Weapon', 'Throwing' => 'Weapon', 'Ranged' => 'Weapon', 'Firearm' => 'Weapon', 'Firearm Add-on' => 'Weapon', 'Armor' => 'Armor', 'Shield' => 'Armor', 'Fetish' => 'Fetish', 'Talen' => 'Talen' ];
		$seen  = 0;
		foreach ( Item_Catalog::load()['items'] as $item ) {
			if ( $item['book_slug'] === 'general-items' ) {
				continue;
			}
			$this->assertSame( $kinds[ $item['properties']['item_type'] ], $item['properties']['item_kind'], $item['book_ref'] );
			if ( in_array( $item['properties']['item_kind'], [ 'Fetish', 'Talen' ], true ) ) {
				$this->assertSame( 'Fera', $item['properties']['creature_type'] ?? null, $item['book_ref'] . ' is a fetish or a talen and needs Fera' );
			}
			++$seen;
		}
		$this->assertSame( 174, $seen );
	}

	public function test_the_general_items_repeat_no_book_file_name_and_carry_no_house_rules(): void {
		$book_names = [];
		$general    = [];
		foreach ( Item_Catalog::load()['items'] as $item ) {
			$loose = preg_replace( '/[^a-z0-9]+/', ' ', strtolower( $item['name'] ) );
			if ( $item['book_slug'] === 'general-items' ) {
				$general[] = $item;
			} else {
				$book_names[ $loose ] = true;
			}
		}
		$this->assertCount( 1720, $general );
		$counts = array_count_values( array_map( static fn( array $i ): string => $i['properties']['item_kind'], $general ) );
		ksort( $counts );
		$this->assertSame( [ 'Armor' => 9, 'Equipment' => 128, 'Fetish' => 475, 'Relic' => 179, 'Spirit Charm' => 186, 'Talen' => 114, 'Treasure' => 75, 'Weapon' => 52, 'Wonder' => 502 ], $counts );
		foreach ( $general as $item ) {
			$this->assertArrayNotHasKey( 'house_rules', $item );
			$this->assertArrayNotHasKey( preg_replace( '/[^a-z0-9]+/', ' ', strtolower( $item['name'] ) ), $book_names, $item['name'] . ' is in a book file already' );
			if ( $item['properties']['item_kind'] === 'Fetish' ) {
				$this->assertNotEmpty( $item['properties']['creature_type'] ?? '', $item['name'] . ' is a fetish and needs a creature type' );
			}
		}
	}

	public function test_a_general_item_carries_its_description_as_plain_paragraphs(): void {
		$described = 0;
		foreach ( Item_Catalog::load()['items'] as $item ) {
			if ( $item['book_slug'] !== 'general-items' || ! isset( $item['description'] ) ) {
				continue;
			}
			++$described;
			$this->assertMatchesRegularExpression( '/^(<p>[^<>]+<\/p>)+$/', $item['description'], $item['book_ref'] . ' is not plain paragraphs' );
			$this->assertStringNotContainsStringIgnoringCase( 'house rule', $item['description'], $item['book_ref'] . ' carries a house rule' );
		}
		$this->assertSame( 420, $described );
	}

	public function test_a_description_keeps_the_book_wording_and_drops_only_the_stats_read_into_properties(): void {
		$shield = Item_Catalog::find( 'general-items:blood-shield' );
		$this->assertNotNull( $shield );
		$this->assertSame( '<p>+4 Bonus traits but the costs the character 3 blood traits.</p>', $shield['description'] );

		$whiskers = Item_Catalog::find( 'general-items:pookas-whiskers' );
		$this->assertNotNull( $whiskers );
		$this->assertStringStartsWith( '<p>A glass vial containing a pooka’s stolen whiskers', $whiskers['description'] );

		$blowgun = Item_Catalog::find( 'general-items:blowgun' );
		$this->assertNotNull( $blowgun );
		$this->assertSame( 1, $blowgun['properties']['damage_amount'] );
		$this->assertStringContainsString( '(May use Poison or Drugs)', $blowgun['description'], 'a stat line read only in part stays in full' );
	}

	public function test_a_general_item_with_nothing_beyond_its_stats_has_no_description(): void {
		$garrotte = Item_Catalog::find( 'general-items:garrotte' );
		$this->assertNotNull( $garrotte );
		$this->assertArrayNotHasKey( 'description', $garrotte );
		$this->assertSame( 1, $garrotte['properties']['damage_amount'] );
	}

	public function test_a_stat_line_read_in_full_is_not_repeated_in_the_description(): void {
		$apeskin = Item_Catalog::find( 'general-items:apeskin' );
		$this->assertNotNull( $apeskin );
		$this->assertSame( 6, $apeskin['properties']['tempers'][0]['count'] );
		$this->assertStringStartsWith( '<p>This fetish is a scrape of ape', $apeskin['description'] );
		$this->assertStringNotContainsString( 'Gnosis', $apeskin['description'] );
	}

	public function test_a_treasures_glamour_activation_and_arts_are_fields_and_not_repeated_in_the_text(): void {
		$rapier = Item_Catalog::find( 'general-items:ballerina-rapier' );
		$this->assertNotNull( $rapier );
		$this->assertSame( [ [ 'name' => 'Glamour', 'count' => 8 ] ], $rapier['properties']['tempers'] );
		$this->assertSame( 'Activation: Social/Performance Diff: 10; Arts: Gimmix', $rapier['properties']['powers'] );
		$this->assertStringStartsWith( '<p>This beautifully crafted blade', $rapier['description'] );
		$this->assertStringNotContainsString( 'Activation', $rapier['description'] );

		$boar_tusk = Item_Catalog::find( 'general-items:boar-tusk' );
		$this->assertNotNull( $boar_tusk );
		$this->assertSame( 'Arts: Beastskin', $boar_tusk['properties']['powers'], 'a dash for Glamour and Activation says nothing and is left out' );
		$this->assertArrayNotHasKey( 'tempers', $boar_tusk['properties'] );
	}

	public function test_a_relics_evocations_are_in_its_prerequisites_and_not_repeated_in_the_text(): void {
		$armor = Item_Catalog::find( 'general-items:armor-of-mercy' );
		$this->assertNotNull( $armor );
		$this->assertSame( 'Evocation: Lore of Humanity 2, Lore of Celestials 3, Lore of Longing 3', $armor['properties']['prerequisites'] );
		$this->assertStringNotContainsString( 'Evocation', $armor['description'] );
	}

	public function test_a_spirit_charms_power_cost_is_kept_whole_and_a_fetishs_spirit_is_its_affinity(): void {
		$adrift = Item_Catalog::find( 'general-items:adrift-on-the-sea-of-dreams' );
		$this->assertNotNull( $adrift );
		$this->assertSame( '10/visit', $adrift['properties']['book_cost'] );
		$this->assertStringNotContainsString( 'Power Cost', $adrift['description'] );

		$klaive = Item_Catalog::find( 'general-items:alpha-klaive' );
		$this->assertNotNull( $klaive );
		$this->assertSame( 'Falcon', $klaive['properties']['item_subtype'] );
		$this->assertStringNotContainsString( 'Spirit:', $klaive['description'] );
		$this->assertStringContainsString( '<p>Traits: 3</p>', $klaive['description'], 'a line no field holds stays in the text' );
	}

	public function test_a_book_file_keeps_its_own_short_description(): void {
		$crossbow = Item_Catalog::find( 'dark-epics:crossbow' );
		$this->assertNotNull( $crossbow );
		$this->assertSame( 'Rate: One.', $crossbow['description'] );
	}

	public function test_a_book_files_item_gains_the_sheets_description_text(): void {
		$club = Item_Catalog::find( 'laws-of-the-night-revised:club' );
		$this->assertNotNull( $club );
		$this->assertSame( '<p>This can be anything from a chair leg to a length of pipe.</p>', $club['description'] );

		$vest = Item_Catalog::find( 'dark-epics:ballistic-vest' );
		$this->assertNotNull( $vest );
		$this->assertStringStartsWith( '<p>Health Levels: 2. Most modern armor is made of materials', $vest['description'], 'the book entry\'s own note stays first' );
		$this->assertStringContainsString( '</p><p>Popular usage calls this sort of vest', $vest['description'] );
	}

	public function test_every_book_file_description_the_sheet_added_is_plain_paragraphs(): void {
		$with_text = 0;
		foreach ( Item_Catalog::load()['items'] as $item ) {
			if ( $item['book_slug'] === 'general-items' || ! isset( $item['description'] ) || strpos( $item['description'], '<p>' ) !== 0 ) {
				continue;
			}
			++$with_text;
			$this->assertMatchesRegularExpression( '/^(<p>[^<>]+<\/p>)+$/', $item['description'], $item['book_ref'] . ' is not plain paragraphs' );
			$this->assertStringNotContainsStringIgnoringCase( 'house rule', $item['description'] );
		}
		$this->assertSame( 89, $with_text );
	}

	public function test_a_general_fetish_carries_its_tribe_its_stats_and_its_portuguese_name(): void {
		$apeskin = Item_Catalog::find( 'general-items:apeskin' );
		$this->assertNotNull( $apeskin );
		$this->assertSame( 'Pele de Símio', $apeskin['name_pt'] );
		$this->assertSame( 'Fera', $apeskin['properties']['creature_type'] );
		$this->assertSame( 'Garou', $apeskin['properties']['affiliation'] );
		$this->assertSame( 'Fetishes', $apeskin['properties']['item_group'] );
		$this->assertSame( [ [ 'name' => 'Gnosis', 'count' => 6 ] ], $apeskin['properties']['tempers'] );
		$this->assertSame( 'Laws of the Wild Revised', $apeskin['source']['book'] );
	}

	public function test_a_general_weapon_reads_its_printed_stats(): void {
		$blowgun = Item_Catalog::find( 'general-items:blowgun' );
		$this->assertNotNull( $blowgun );
		$this->assertSame( 'Zarabatana', $blowgun['name_pt'] );
		$this->assertSame( 'Weapon', $blowgun['properties']['item_kind'] );
		$this->assertSame( 'Special Weapons', $blowgun['properties']['item_group'] );
		$this->assertSame( 2, $blowgun['properties']['bonus'] );
		$this->assertSame( 1, $blowgun['properties']['damage_amount'] );
		$this->assertSame( 'Lethal', $blowgun['properties']['damage_type'] );
		$this->assertArrayNotHasKey( 'creature_type', $blowgun['properties'] );
		$this->assertSame( 'OWbN Assamite Antitribu Genre Packet', $blowgun['source']['book'] );
	}

	public function test_a_weapon_a_book_file_holds_is_not_added_a_second_time(): void {
		$katana = array_values( array_filter( Item_Catalog::search( 'Katana' ), static fn( array $i ): bool => $i['name'] === 'Katana' ) );
		$this->assertCount( 1, $katana );
		$this->assertSame( 'laws-of-the-east', $katana[0]['book_slug'] );
	}
}
