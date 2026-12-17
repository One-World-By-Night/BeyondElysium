<?php

namespace BeyondElysium\Tests\Unit;

use BeyondElysium\Services\Change_Validator;
use PHPUnit\Framework\TestCase;

/**
 * Change_Validator normalizes and refuses submitted change shapes the engines would.
 */
class ChangeValidatorTest extends TestCase {

	private function blocks(): array {
		return [
			'abilities'   => (object) [ 'section_type' => 'trait_list', 'definition' => (object) [
				'items' => [ (object) [ 'name' => 'Occult', 'cost' => '2' ], (object) [ 'name' => 'Academics', 'cost' => '2' ] ],
			] ],
			'merits'      => (object) [ 'section_type' => 'trait_list', 'definition' => (object) [
				'allow_custom' => true,
				'items'        => [ (object) [ 'name' => 'Iron Will', 'cost' => '3' ], (object) [ 'name' => 'Contacts', 'cost' => '1 or 3' ] ],
			] ],
			'disciplines' => (object) [ 'section_type' => 'tiered_power', 'definition' => (object) [
				'powers' => [ (object) [ 'name' => 'Celerity', 'levels' => [
					(object) [ 'level' => 1, 'power_name' => 'Alacrity' ],
					(object) [ 'level' => 5, 'power_name' => 'Fleetness' ],
					(object) [ 'level' => null, 'power_name' => 'Precision', 'tier' => 'elder' ],
				] ] ],
			] ],
			'pools'       => (object) [ 'section_type' => 'resource_pool', 'definition' => (object) [
				'pools' => [
					(object) [ 'name' => 'Willpower', 'cost_per_dot' => 3, 'default_start' => 2 ],
					(object) [ 'name' => 'Glory' ],
					(object) [ 'name' => 'Balance', 'default_start' => 1, 'max' => 10, 'sliding_cost' => (object) [ 'equals_level' => true ] ],
				],
			] ],
			'identity'    => (object) [ 'section_type' => 'identity_field', 'definition' => (object) [
				'fields' => [
					(object) [ 'name' => 'Clan', 'field_type' => 'select', 'options' => [ 'Brujah', 'Tremere' ] ],
					(object) [ 'name' => 'Nature', 'field_type' => 'text' ],
				],
			] ],
		];
	}

	private function check( string $type, array $data, array $sheet = [], bool $manager = false, array $protected = [] ): array {
		return Change_Validator::validate( [ 'change_type' => $type, 'change_data' => $data ], $this->blocks(), $sheet, $manager, $protected );
	}

	public function test_a_misspelled_catalog_name_is_normalized_to_the_catalog_spelling(): void {
		$result = $this->check( 'add_trait', [ 'block_slug' => 'abilities', 'trait' => [ 'name' => ' occult ', 'count' => 3 ] ] );

		$this->assertTrue( $result['ok'] );
		$this->assertSame( 'Occult', $result['change_data']['trait']['name'] );
	}

	// --- A price is a Storyteller's to set on homebrew ------------------------------------

	public function test_a_players_price_on_a_custom_entry_is_dropped(): void {
		$result = $this->check( 'add_trait', [ 'block_slug' => 'merits', 'trait' => [ 'name' => 'Occult Library', 'count' => 3, 'custom' => true, 'chosen_cost' => 0 ] ] );

		$this->assertTrue( $result['ok'] );
		$this->assertTrue( $result['change_data']['trait']['custom'] );
		$this->assertArrayNotHasKey( 'chosen_cost', $result['change_data']['trait'] );
	}

	public function test_a_managers_price_on_a_custom_entry_is_kept(): void {
		$result = $this->check( 'add_trait', [ 'block_slug' => 'merits', 'trait' => [ 'name' => 'Occult Library', 'count' => 3, 'custom' => true, 'chosen_cost' => 2 ] ], [], true );

		$this->assertSame( 2, $result['change_data']['trait']['chosen_cost'] );
	}

	public function test_a_players_choice_on_a_catalog_range_cost_is_kept(): void {
		$result = $this->check( 'add_trait', [ 'block_slug' => 'merits', 'trait' => [ 'name' => 'Contacts', 'count' => 1, 'chosen_cost' => 3 ] ] );

		$this->assertSame( 3, $result['change_data']['trait']['chosen_cost'], 'choosing among "1 or 3" is the one price a player legitimately sets' );
	}

	public function test_a_players_price_on_a_held_name_the_catalog_dropped_is_dropped_but_a_managers_is_kept(): void {
		$sheet  = [ 'merits' => [ [ 'name' => 'Retired Perk', 'count' => 1, 'custom' => true ] ] ];
		$change = [ 'block_slug' => 'merits', 'trait' => [ 'name' => 'Retired Perk', 'count' => 2, 'custom' => true, 'chosen_cost' => 1 ] ];

		$player  = $this->check( 'modify_trait', $change, $sheet );
		$manager = $this->check( 'modify_trait', $change, $sheet, true );

		$this->assertArrayNotHasKey( 'chosen_cost', $player['change_data']['trait'], 'it would otherwise reach the held row through the merge a modify does' );
		$this->assertSame( 1, $manager['change_data']['trait']['chosen_cost'] );
	}

	public function test_a_made_up_name_is_refused_where_custom_entries_are_not_allowed(): void {
		$result = $this->check( 'add_trait', [ 'block_slug' => 'abilities', 'trait' => [ 'name' => 'Basket Weaving' ] ] );

		$this->assertFalse( $result['ok'] );
		$this->assertSame( 'unknown_trait', $result['code'] );
	}

	public function test_claiming_custom_does_not_bypass_a_block_that_refuses_custom_entries(): void {
		$result = $this->check( 'add_trait', [ 'block_slug' => 'abilities', 'trait' => [ 'name' => 'Basket Weaving', 'custom' => true ] ] );

		$this->assertFalse( $result['ok'] );
	}

	public function test_a_storyteller_may_add_a_custom_entry_to_any_section(): void {
		$result = $this->check( 'add_trait', [ 'block_slug' => 'abilities', 'trait' => [ 'name' => 'Chronicle Lore' ] ], [], true );

		$this->assertTrue( $result['ok'] );
		$this->assertTrue( $result['change_data']['trait']['custom'] );
	}

	public function test_a_made_up_name_becomes_a_custom_entry_where_the_block_allows_one(): void {
		$result = $this->check( 'add_trait', [ 'block_slug' => 'merits', 'trait' => [ 'name' => 'Lucky Coin' ] ] );

		$this->assertTrue( $result['ok'] );
		$this->assertTrue( $result['change_data']['trait']['custom'] );
	}

	public function test_custom_is_stripped_from_a_catalog_name_so_it_is_priced(): void {
		$result = $this->check( 'add_trait', [ 'block_slug' => 'merits', 'trait' => [ 'name' => 'iron will', 'custom' => true ] ] );

		$this->assertTrue( $result['ok'] );
		$this->assertSame( 'Iron Will', $result['change_data']['trait']['name'] );
		$this->assertArrayNotHasKey( 'custom', $result['change_data']['trait'] );
	}

	public function test_counts_are_cast_to_integers_and_nonsense_is_refused(): void {
		$ok  = $this->check( 'modify_trait', [ 'block_slug' => 'abilities', 'trait' => [ 'name' => 'Occult', 'count' => '4' ] ] );
		$bad = $this->check( 'modify_trait', [ 'block_slug' => 'abilities', 'trait' => [ 'name' => 'Occult', 'count' => '4.5' ] ] );

		$this->assertSame( 4, $ok['change_data']['trait']['count'] );
		$this->assertFalse( $bad['ok'] );
	}

	public function test_unknown_trait_keys_are_dropped(): void {
		$result = $this->check( 'add_trait', [ 'block_slug' => 'abilities', 'trait' => [ 'name' => 'Occult', 'xp_cost' => 0, 'approval' => 'auto' ] ] );

		$this->assertSame( [ 'name' => 'Occult' ], $result['change_data']['trait'] );
	}

	public function test_removing_a_held_entry_the_catalog_no_longer_has_is_allowed(): void {
		$sheet  = [ 'abilities' => [ [ 'name' => 'Retired Skill', 'count' => 2 ] ] ];
		$result = $this->check( 'remove_trait', [ 'block_slug' => 'abilities', 'trait' => [ 'name' => 'Retired Skill' ] ], $sheet );

		$this->assertTrue( $result['ok'] );
	}

	public function test_a_power_level_sent_as_a_string_becomes_an_integer(): void {
		$result = $this->check( 'modify_trait', [ 'block_slug' => 'disciplines', 'trait' => [ 'name' => 'celerity', 'level' => '5' ] ] );

		$this->assertTrue( $result['ok'] );
		$this->assertSame( 'Celerity', $result['change_data']['trait']['name'] );
		$this->assertSame( 5, $result['change_data']['trait']['level'] );
	}

	public function test_a_made_up_elder_power_is_refused_and_a_real_one_is_normalized(): void {
		$fake = $this->check( 'add_trait', [ 'block_slug' => 'disciplines', 'trait' => [ 'name' => 'Celerity', 'power_name' => 'Not A Real Power' ] ] );
		$real = $this->check( 'add_trait', [ 'block_slug' => 'disciplines', 'trait' => [ 'name' => 'Celerity', 'power_name' => 'precision' ] ] );

		$this->assertFalse( $fake['ok'] );
		$this->assertSame( 'unknown_power_pick', $fake['code'] );
		$this->assertSame( 'Precision', $real['change_data']['trait']['power_name'] );
	}

	public function test_a_resource_change_naming_two_pools_is_refused(): void {
		$result = $this->check( 'modify_resource', [ 'block_slug' => 'pools', 'values' => [
			'Willpower' => [ 'temporary' => 1 ],
			'Glory'     => [ 'permanent' => 10 ],
		] ] );

		$this->assertFalse( $result['ok'] );
	}

	public function test_an_identity_change_naming_two_fields_is_refused(): void {
		$result = $this->check( 'modify_identity', [ 'block_slug' => 'identity', 'fields' => [ 'Nature' => 'Survivor', 'Clan' => 'Tremere' ] ] );

		$this->assertFalse( $result['ok'] );
	}

	public function test_a_player_cannot_set_an_awarded_pools_permanent_rating(): void {
		$sheet = [ 'pools' => [ 'Glory' => [ 'permanent' => 1, 'temporary' => 1 ] ] ];

		$raise  = $this->check( 'modify_resource', [ 'block_slug' => 'pools', 'values' => [ 'Glory' => [ 'permanent' => 5, 'temporary' => 1 ] ] ], $sheet );
		$spend  = $this->check( 'modify_resource', [ 'block_slug' => 'pools', 'values' => [ 'Glory' => [ 'permanent' => 1, 'temporary' => 0 ] ] ], $sheet );
		$staff  = $this->check( 'modify_resource', [ 'block_slug' => 'pools', 'values' => [ 'Glory' => [ 'permanent' => 5, 'temporary' => 5 ] ] ], $sheet, true );

		$this->assertSame( 'pool_not_purchasable', $raise['code'] );
		$this->assertTrue( $spend['ok'] );
		$this->assertTrue( $staff['ok'] );
	}

	public function test_a_player_may_buy_a_priced_pools_permanent_rating(): void {
		$result = $this->check( 'modify_resource', [ 'block_slug' => 'pools', 'values' => [ 'willpower' => [ 'permanent' => '4', 'temporary' => '4' ] ] ] );

		$this->assertTrue( $result['ok'] );
		$this->assertSame( [ 'Willpower' => [ 'permanent' => 4, 'temporary' => 4 ] ], $result['change_data']['values'] );
	}

	public function test_a_player_cannot_raise_a_pool_past_its_own_maximum_but_a_storyteller_can(): void {
		$sheet = [ 'pools' => [ 'Balance' => [ 'permanent' => 10, 'temporary' => 10 ] ] ];

		$raise = $this->check( 'modify_resource', [ 'block_slug' => 'pools', 'values' => [ 'Balance' => [ 'permanent' => 11, 'temporary' => 11 ] ] ], $sheet );
		$staff = $this->check( 'modify_resource', [ 'block_slug' => 'pools', 'values' => [ 'Balance' => [ 'permanent' => 11, 'temporary' => 11 ] ] ], $sheet, true );
		$lower = $this->check( 'modify_resource', [ 'block_slug' => 'pools', 'values' => [ 'Balance' => [ 'permanent' => 9, 'temporary' => 9 ] ] ], $sheet );

		$this->assertSame( 'pool_above_maximum', $raise['code'] );
		$this->assertTrue( $staff['ok'] );
		$this->assertTrue( $lower['ok'] );
	}

	public function test_a_pool_already_above_its_maximum_may_change_another_way(): void {
		// An imported or Storyteller-set rating above the maximum stays editable in its temporary points.
		$sheet  = [ 'pools' => [ 'Balance' => [ 'permanent' => 12, 'temporary' => 12 ] ] ];
		$result = $this->check( 'modify_resource', [ 'block_slug' => 'pools', 'values' => [ 'Balance' => [ 'permanent' => 12, 'temporary' => 11 ] ] ], $sheet );

		$this->assertTrue( $result['ok'] );
	}

	public function test_a_player_may_buy_a_pool_priced_by_level(): void {
		$result = $this->check( 'modify_resource', [ 'block_slug' => 'pools', 'values' => [ 'Balance' => [ 'permanent' => 2, 'temporary' => 2 ] ] ] );

		$this->assertTrue( $result['ok'] );
	}

	public function test_a_select_field_accepts_only_its_options(): void {
		$ok  = $this->check( 'modify_identity', [ 'block_slug' => 'identity', 'fields' => [ 'Clan' => 'tremere' ] ] );
		$bad = $this->check( 'modify_identity', [ 'block_slug' => 'identity', 'fields' => [ 'Clan' => 'Gangrel' ] ] );

		$this->assertSame( [ 'Clan' => 'Tremere' ], $ok['change_data']['fields'] );
		$this->assertSame( 'unknown_option', $bad['code'] );
	}

	public function test_a_player_cannot_clear_the_field_discipline_pricing_reads_but_a_storyteller_can(): void {
		$protected = [ 'identity.Clan' ];

		$player = $this->check( 'modify_identity', [ 'block_slug' => 'identity', 'fields' => [ 'Clan' => '' ] ], [], false, $protected );
		$staff  = $this->check( 'modify_identity', [ 'block_slug' => 'identity', 'fields' => [ 'Clan' => '' ] ], [], true, $protected );

		$this->assertSame( 'field_required', $player['code'] );
		$this->assertTrue( $staff['ok'] );
	}

	public function test_change_types_sections_and_blocks_are_checked(): void {
		$this->assertSame( 'invalid_change_type', $this->check( 'import_note', [ 'block_slug' => 'abilities' ] )['code'] );
		$this->assertSame( 'invalid_change_type', $this->check( 'catalog_rekey', [ 'block_slug' => 'abilities', 'trait' => [ 'name' => 'Occult' ] ] )['code'], 'written by the cutover, never submitted' );
		$this->assertSame( 'invalid_change_type', $this->check( 'catalog_rekey_revert', [ 'block_slug' => 'abilities' ] )['code'] );
		$this->assertSame( 'unknown_block', $this->check( 'add_trait', [ 'block_slug' => 'not-on-this-stack', 'trait' => [ 'name' => 'Occult' ] ] )['code'] );
		$this->assertSame( 'wrong_section_type', $this->check( 'modify_resource', [ 'block_slug' => 'abilities', 'values' => [ 'Occult' => 1 ] ] )['code'] );
	}

	public function test_an_xp_change_needs_a_whole_nonzero_amount(): void {
		$ok  = $this->check( 'xp_adjust', [ 'amount' => '5', 'reason' => '<b>Session</b>' ], [], true );
		$bad = $this->check( 'xp_adjust', [ 'amount' => 0 ], [], true );

		$this->assertSame( [ 'amount' => 5, 'reason' => 'Session' ], $ok['change_data'] );
		$this->assertFalse( $bad['ok'] );
	}

	public function test_only_a_manager_can_adjust_experience(): void {
		$result = $this->check( 'xp_adjust', [ 'amount' => -5 ] );
		$this->assertFalse( $result['ok'] );
		$this->assertSame( 'invalid_change_type', $result['code'] );
	}

	public function test_a_players_xp_request_needs_a_whole_number_from_1_to_10000(): void {
		$this->assertFalse( $this->check( 'xp_earn', [ 'amount' => 0, 'request' => [ 'where' => 'A game' ] ] )['ok'] );
		$this->assertFalse( $this->check( 'xp_earn', [ 'amount' => -3, 'request' => [ 'where' => 'A game' ] ] )['ok'] );
		$this->assertFalse( $this->check( 'xp_earn', [ 'amount' => 10001, 'request' => [ 'where' => 'A game' ] ] )['ok'] );
		$this->assertFalse( $this->check( 'xp_earn', [ 'amount' => 2.5, 'request' => [ 'where' => 'A game' ] ] )['ok'] );

		$ok = $this->check( 'xp_earn', [ 'amount' => 10000, 'request' => [ 'where' => 'A game' ] ] );
		$this->assertTrue( $ok['ok'] );
		$this->assertSame( 10000, $ok['change_data']['amount'] );
	}

	public function test_a_players_xp_request_needs_where_it_was_earned(): void {
		$this->assertFalse( $this->check( 'xp_earn', [ 'amount' => 3 ] )['ok'] );
		$this->assertFalse( $this->check( 'xp_earn', [ 'amount' => 3, 'request' => [] ] )['ok'] );
		$this->assertFalse( $this->check( 'xp_earn', [ 'amount' => 3, 'request' => [ 'where' => '   ' ] ] )['ok'] );
		$this->assertFalse( $this->check( 'xp_earn', [ 'amount' => 3, 'request' => [ 'where' => str_repeat( 'x', 201 ) ] ] )['ok'] );
	}

	public function test_a_players_xp_request_builds_its_own_reason(): void {
		$dated = $this->check( 'xp_earn', [ 'amount' => 3, 'request' => [ 'where' => 'Kings of Chicago', 'date' => '2026-09-27' ] ] );
		$this->assertSame( 'Requested: Kings of Chicago, 2026-09-27', $dated['change_data']['reason'] );

		$undated = $this->check( 'xp_earn', [ 'amount' => 3, 'request' => [ 'where' => 'Kings of Chicago' ] ] );
		$this->assertSame( 'Requested: Kings of Chicago', $undated['change_data']['reason'] );
		$this->assertNull( $undated['change_data']['request']['date'] );
	}

	public function test_a_players_xp_request_rejects_a_bad_date_or_an_overlong_note(): void {
		$this->assertFalse( $this->check( 'xp_earn', [ 'amount' => 3, 'request' => [ 'where' => 'A game', 'date' => 'not a date' ] ] )['ok'] );
		$this->assertFalse( $this->check( 'xp_earn', [ 'amount' => 3, 'request' => [ 'where' => 'A game', 'date' => '2099-01-01' ] ] )['ok'] );
		$this->assertFalse( $this->check( 'xp_earn', [ 'amount' => 3, 'request' => [ 'where' => 'A game', 'note' => str_repeat( 'x', 2001 ) ] ] )['ok'] );

		$result = $this->check( 'xp_earn', [ 'amount' => 3, 'request' => [ 'where' => 'A game', 'note' => '<b>Ran the door</b>' ] ] );
		$this->assertTrue( $result['ok'] );
		$this->assertSame( 'Ran the door', $result['change_data']['request']['note'] );
	}

	// --- spent_from / raised_by -------------------------------------------------

	private function hunterBlocks(): array {
		return $this->blocks() + [
			'hunter-edges' => (object) [ 'section_type' => 'tiered_power', 'definition' => (object) [
				'_meta'  => (object) [
					'ranks'      => [ 'touched', 'gifted' ],
					'ladder'     => [],
					'spent_from' => (object) [
						'pool_block'      => 'hunter-virtues',
						'by_family_field' => 'virtue',
						'rank_cost'       => (object) [ 'touched' => 1, 'gifted' => 2 ],
						'creed_check'     => 'hunter-identity.Creed',
					],
				],
				'powers' => [
					(object) [
						'name'   => 'Innocence Path', 'virtue' => 'Mercy',
						'levels' => [],
						'elder'  => (object) [ 'touched' => [ (object) [ 'level' => null, 'tier' => 'touched', 'power_name' => 'Hide' ] ] ],
					],
					(object) [
						'name' => 'Deviance Path', 'virtue' => 'Vision', 'creed_restricted_to' => [ 'Deviance' ],
						'levels' => [],
						'elder'  => (object) [ 'touched' => [ (object) [ 'level' => null, 'tier' => 'touched', 'power_name' => 'Impart' ] ] ],
					],
				],
			] ],
			'hunter-virtues' => (object) [ 'section_type' => 'resource_pool', 'definition' => (object) [
				'pools' => [
					(object) [ 'name' => 'Mercy', 'default_start' => 0, 'raised_by' => (object) [ 'from' => 'hunter-resources.Conviction', 'temporary' => 10 ] ],
					(object) [ 'name' => 'Vision', 'default_start' => 0, 'raised_by' => (object) [ 'from' => 'hunter-resources.Conviction', 'temporary' => 10 ] ],
				],
			] ],
			'hunter-resources' => (object) [ 'section_type' => 'resource_pool', 'definition' => (object) [
				'pools' => [ (object) [ 'name' => 'Conviction', 'default_start' => 3 ] ],
			] ],
			'hunter-identity' => (object) [ 'section_type' => 'identity_field', 'definition' => (object) [
				'fields' => [ (object) [ 'name' => 'Creed', 'field_type' => 'select', 'options' => [ 'Innocence', 'Deviance' ] ] ],
			] ],
		];
	}

	private function checkHunter( string $type, array $data, array $sheet = [], bool $manager = false ): array {
		return Change_Validator::validate( [ 'change_type' => $type, 'change_data' => $data ], $this->hunterBlocks(), $sheet, $manager );
	}

	public function test_buying_an_edge_with_enough_unspent_virtue_traits_succeeds(): void {
		$sheet  = [ 'hunter-virtues' => [ 'Mercy' => [ 'permanent' => 3, 'spent' => 0 ] ] ];
		$result = $this->checkHunter( 'add_trait', [ 'block_slug' => 'hunter-edges', 'trait' => [ 'name' => 'Innocence Path', 'power_name' => 'Hide' ] ], $sheet );

		$this->assertTrue( $result['ok'], (string) ( $result['message'] ?? '' ) );
	}

	public function test_buying_an_edge_without_enough_unspent_virtue_traits_is_refused(): void {
		$sheet  = [ 'hunter-virtues' => [ 'Mercy' => [ 'permanent' => 3, 'spent' => 3 ] ] ];
		$result = $this->checkHunter( 'add_trait', [ 'block_slug' => 'hunter-edges', 'trait' => [ 'name' => 'Innocence Path', 'power_name' => 'Hide' ] ], $sheet );

		$this->assertFalse( $result['ok'] );
		$this->assertSame( 'not_enough_unspent', $result['code'] );
	}

	public function test_removing_a_held_edge_never_checks_unspent_dots(): void {
		$sheet  = [
			'hunter-edges'   => [ [ 'name' => 'Innocence Path', 'power_name' => 'Hide' ] ],
			'hunter-virtues' => [ 'Mercy' => [ 'permanent' => 3, 'spent' => 3 ] ],
		];
		$result = $this->checkHunter( 'remove_trait', [ 'block_slug' => 'hunter-edges', 'trait' => [ 'name' => 'Innocence Path', 'power_name' => 'Hide' ] ], $sheet );

		$this->assertTrue( $result['ok'] );
	}

	public function test_a_creed_restricted_edge_is_refused_for_the_wrong_creed(): void {
		$sheet  = [
			'hunter-identity' => [ 'Creed' => 'Innocence' ],
			'hunter-virtues'  => [ 'Vision' => [ 'permanent' => 5, 'spent' => 0 ] ],
		];
		$result = $this->checkHunter( 'add_trait', [ 'block_slug' => 'hunter-edges', 'trait' => [ 'name' => 'Deviance Path', 'power_name' => 'Impart' ] ], $sheet );

		$this->assertFalse( $result['ok'] );
		$this->assertSame( 'creed_restricted', $result['code'] );
	}

	public function test_a_creed_restricted_edge_is_allowed_for_the_matching_creed(): void {
		$sheet  = [
			'hunter-identity' => [ 'Creed' => 'Deviance' ],
			'hunter-virtues'  => [ 'Vision' => [ 'permanent' => 5, 'spent' => 0 ] ],
		];
		$result = $this->checkHunter( 'add_trait', [ 'block_slug' => 'hunter-edges', 'trait' => [ 'name' => 'Deviance Path', 'power_name' => 'Impart' ] ], $sheet );

		$this->assertTrue( $result['ok'], (string) ( $result['message'] ?? '' ) );
	}

	/** The hunter blocks with `creed_aliases` naming two creeds that are the same as a creed the Edge families are named for. */
	private function checkAliasedHunter( array $data, array $sheet ): array {
		$blocks = $this->hunterBlocks();
		$blocks['hunter-edges']->definition->_meta->spent_from->creed_aliases = (object) [ 'Wayward' => 'Deviance', 'Guardian' => 'Innocence' ];
		return Change_Validator::validate( [ 'change_type' => 'add_trait', 'change_data' => $data ], $blocks, $sheet, false );
	}

	public function test_a_creed_that_is_an_alias_of_a_restricted_creed_may_buy_its_edge(): void {
		$sheet  = [
			'hunter-identity' => [ 'Creed' => 'Wayward' ],
			'hunter-virtues'  => [ 'Vision' => [ 'permanent' => 5, 'spent' => 0 ] ],
		];
		$result = $this->checkAliasedHunter( [ 'block_slug' => 'hunter-edges', 'trait' => [ 'name' => 'Deviance Path', 'power_name' => 'Impart' ] ], $sheet );

		$this->assertTrue( $result['ok'], (string) ( $result['message'] ?? '' ) );
	}

	public function test_a_creed_that_is_an_alias_has_the_aliased_creeds_path_as_its_primary_path(): void {
		$sheet  = [
			'hunter-identity' => [ 'Creed' => 'Guardian' ],
			'hunter-virtues'  => [ 'Mercy' => [ 'permanent' => 3, 'spent' => 0 ] ],
		];
		$result = $this->checkAliasedHunter( [ 'block_slug' => 'hunter-edges', 'trait' => [ 'name' => 'Innocence Path', 'power_name' => 'Hide' ] ], $sheet );

		$this->assertTrue( $result['ok'], (string) ( $result['message'] ?? '' ) );
	}

	public function test_a_creed_with_no_alias_still_has_its_own_name_for_a_path(): void {
		$sheet  = [
			'hunter-identity' => [ 'Creed' => 'Drifter' ],
			'hunter-virtues'  => [ 'Mercy' => [ 'permanent' => 3, 'spent' => 0 ] ],
		];
		$result = $this->checkAliasedHunter( [ 'block_slug' => 'hunter-edges', 'trait' => [ 'name' => 'Innocence Path', 'power_name' => 'Hide' ] ], $sheet );

		$this->assertFalse( $result['ok'] );
		$this->assertSame( 'outranks_primary_path', $result['code'] );
	}

	public function test_an_aliased_creed_is_still_refused_another_creeds_restricted_edge(): void {
		$sheet  = [
			'hunter-identity' => [ 'Creed' => 'Guardian' ],
			'hunter-virtues'  => [ 'Vision' => [ 'permanent' => 5, 'spent' => 0 ] ],
		];
		$result = $this->checkAliasedHunter( [ 'block_slug' => 'hunter-edges', 'trait' => [ 'name' => 'Deviance Path', 'power_name' => 'Impart' ] ], $sheet );

		$this->assertFalse( $result['ok'] );
		$this->assertSame( 'creed_restricted', $result['code'] );
	}

	public function test_raising_a_virtue_with_enough_temporary_conviction_succeeds(): void {
		$sheet  = [
			'hunter-virtues'   => [ 'Mercy' => [ 'permanent' => 2, 'temporary' => 2 ] ],
			'hunter-resources' => [ 'Conviction' => [ 'permanent' => 3, 'temporary' => 10 ] ],
		];
		$result = $this->checkHunter( 'modify_resource', [ 'block_slug' => 'hunter-virtues', 'values' => [ 'Mercy' => [ 'permanent' => 3, 'temporary' => 2 ] ] ], $sheet );

		$this->assertTrue( $result['ok'], (string) ( $result['message'] ?? '' ) );
	}

	public function test_raising_a_virtue_without_enough_temporary_conviction_is_refused(): void {
		$sheet  = [
			'hunter-virtues'   => [ 'Mercy' => [ 'permanent' => 2, 'temporary' => 2 ] ],
			'hunter-resources' => [ 'Conviction' => [ 'permanent' => 3, 'temporary' => 9 ] ],
		];
		$result = $this->checkHunter( 'modify_resource', [ 'block_slug' => 'hunter-virtues', 'values' => [ 'Mercy' => [ 'permanent' => 3, 'temporary' => 2 ] ] ], $sheet );

		$this->assertFalse( $result['ok'] );
		$this->assertSame( 'not_enough_temporary', $result['code'] );
	}

	public function test_lowering_a_raised_by_pool_never_checks_temporary_points(): void {
		$sheet  = [
			'hunter-virtues'   => [ 'Mercy' => [ 'permanent' => 3, 'temporary' => 0 ] ],
			'hunter-resources' => [ 'Conviction' => [ 'permanent' => 3, 'temporary' => 0 ] ],
		];
		$result = $this->checkHunter( 'modify_resource', [ 'block_slug' => 'hunter-virtues', 'values' => [ 'Mercy' => [ 'permanent' => 2, 'temporary' => 0 ] ] ], $sheet );

		$this->assertTrue( $result['ok'] );
	}

	public function test_protected_fields_are_every_field_the_stacks_in_type_tests_read(): void {
		$stack = json_decode( (string) json_encode( [ 'stack_definition' => [ 'sections' => [
			[ 'block_slug' => 'vampire-disciplines', 'in_type' => [
				[ 'kind' => 'names', 'values' => [ 'map' => 'vampire-identity.clan_disciplines', 'by' => [ 'Clan' ] ] ],
				[ 'kind' => 'chosen', 'values' => [ 'field' => 'vampire-identity.chosen_in_clan' ], 'when' => [ 'field' => 'vampire-identity.Sect', 'is' => [ 'Anarch' ] ] ],
			] ],
			[ 'block_slug' => 'werewolf-gifts', 'in_type' => [
				[ 'kind' => 'all', 'tests' => [
					[ 'kind' => 'names', 'values' => [ 'field' => [ 'werewolf-identity.Breed', 'werewolf-identity.Tribe' ] ] ],
					[ 'kind' => 'names', 'values' => [ 'constant' => [ 'Homid' ] ] ],
				] ],
			] ],
			[ 'block_slug' => 'met-abilities' ],
		] ] ] ) );

		$this->assertSame(
			[ 'vampire-identity.Clan', 'vampire-identity.Sect', 'vampire-identity.chosen_in_clan', 'werewolf-identity.Breed', 'werewolf-identity.Tribe' ],
			Change_Validator::protected_fields( $stack )
		);
	}
}
