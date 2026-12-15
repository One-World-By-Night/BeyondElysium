<?php

namespace BeyondElysium\Tests\Thread;

use BeyondElysium\Models\Translation;
use BeyondElysium\Models\Translation_String;
use BeyondElysium\Services\Catalog_Translator;
use BeyondElysium\Services\Name_Key;
use WP_UnitTestCase;

/**
 * The shipped Portuguese names fill the names of the seeded catalog that have no Portuguese yet and touch nothing else.
 */
class ShippedNamesFillThreadTest extends WP_UnitTestCase {

	public function setUp(): void {
		parent::setUp();
		global $wpdb;
		$wpdb->query( 'DROP TEMPORARY TABLE IF EXISTS be_translations_fill_backup' );
		$wpdb->query( 'DROP TEMPORARY TABLE IF EXISTS be_translation_strings_fill_backup' );
		$wpdb->query( "CREATE TEMPORARY TABLE be_translations_fill_backup AS SELECT * FROM {$wpdb->prefix}be_translations" );
		$wpdb->query( "CREATE TEMPORARY TABLE be_translation_strings_fill_backup AS SELECT * FROM {$wpdb->prefix}be_translation_strings" );
		$wpdb->query( "DELETE FROM {$wpdb->prefix}be_translations" );
		Catalog_Translator::rescan();
	}

	public function tearDown(): void {
		global $wpdb;
		$wpdb->query( "DELETE FROM {$wpdb->prefix}be_translations" );
		$wpdb->query( "DELETE FROM {$wpdb->prefix}be_translation_strings" );
		$wpdb->query( "INSERT INTO {$wpdb->prefix}be_translation_strings SELECT * FROM be_translation_strings_fill_backup" );
		$wpdb->query( "INSERT INTO {$wpdb->prefix}be_translations SELECT * FROM be_translations_fill_backup" );
		$wpdb->query( 'DROP TEMPORARY TABLE IF EXISTS be_translations_fill_backup' );
		$wpdb->query( 'DROP TEMPORARY TABLE IF EXISTS be_translation_strings_fill_backup' );
		delete_option( 'be_translations_version' );
		parent::tearDown();
	}

	private function pt( string $name ): ?string {
		return Translation::map_for_locale( 'pt_BR' )[ Name_Key::for( $name ) ] ?? null;
	}

	public function test_a_catalog_name_without_portuguese_gets_the_shipped_draft(): void {
		$this->assertNull( $this->pt( 'Immune to Poisons' ) );

		$added = Catalog_Translator::fill_shipped_names();

		$this->assertGreaterThan( 1000, $added );
		$this->assertSame( 'Imune a Venenos', $this->pt( 'Immune to Poisons' ) );
		$this->assertSame( 'Sensível à Luz', $this->pt( 'Light Sensitive' ) );
	}

	public function test_a_name_that_already_has_portuguese_keeps_it(): void {
		$string = Translation_String::find_by_source_key( Name_Key::for( 'Light Sensitive' ) );
		$this->assertNotNull( $string );
		Translation::create( [ 'string_id' => (int) $string->id, 'locale' => 'pt_BR', 'translation' => 'Fotossensível', 'status' => 'approved' ] );

		Catalog_Translator::fill_shipped_names();

		$this->assertSame( 'Fotossensível', $this->pt( 'Light Sensitive' ) );
	}

	public function test_a_second_run_adds_nothing(): void {
		Catalog_Translator::fill_shipped_names();
		global $wpdb;
		$rows = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}be_translations" );

		$this->assertSame( 0, Catalog_Translator::fill_shipped_names() );
		$this->assertSame( $rows, (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}be_translations" ) );
	}

	public function test_a_shipped_name_the_catalog_does_not_use_adds_no_string_and_no_translation(): void {
		$path = (string) tempnam( sys_get_temp_dir(), 'be-pt' );
		file_put_contents( $path, "name,translation\nA Name No Block Holds,Um Nome Que Nenhum Bloco Tem\n" );
		global $wpdb;
		$strings = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}be_translation_strings" );

		$added = Catalog_Translator::fill_shipped_names( $path );
		unlink( $path );

		$this->assertSame( 0, $added );
		$this->assertSame( $strings, (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}be_translation_strings" ) );
		$this->assertNull( $this->pt( 'A Name No Block Holds' ) );
	}
}
