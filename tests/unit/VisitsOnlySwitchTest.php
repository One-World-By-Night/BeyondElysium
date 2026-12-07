<?php

namespace BeyondElysium\Tests\Unit;

use BeyondElysium\Services\Visits_Only;
use PHPUnit\Framework\TestCase;

/**
 * The visits-only switch reads from a chronicle's settings and defaults to off.
 */
class VisitsOnlySwitchTest extends TestCase {

	public function test_it_is_off_without_a_chronicle(): void {
		$this->assertFalse( Visits_Only::is_on( null ) );
	}

	public function test_it_is_off_when_the_setting_was_never_saved(): void {
		$this->assertFalse( Visits_Only::is_on( (object) [ 'settings' => (object) [] ] ) );
	}

	public function test_it_is_off_when_the_setting_is_false(): void {
		$this->assertFalse( Visits_Only::is_on( (object) [ 'settings' => (object) [ 'visits_only' => false ] ] ) );
	}

	public function test_it_is_on_when_the_setting_is_true(): void {
		$this->assertTrue( Visits_Only::is_on( (object) [ 'settings' => (object) [ 'visits_only' => true ] ] ) );
	}
}
