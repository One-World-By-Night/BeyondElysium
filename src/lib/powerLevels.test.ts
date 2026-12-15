import {
	choicesAt,
	heldPowerAt,
	levelsWithChoices,
	pruneChoices,
	withChoice,
} from './powerLevels';
import type { TieredPower } from '../types';

const FAMILY: TieredPower = {
	name: 'Thaumaturgy',
	levels: [
		{ level: 1, tier: 'basic', power_name: 'One' },
		{
			level: 2,
			tier: 'basic',
			power_name: 'Two',
			alternates: [
				{ power_name: 'Two Again', power_name_pt: 'Dois de Novo' },
				{ power_name: 'Two Third' },
			],
		},
		{ level: 3, tier: 'intermediate', power_name: 'Three' },
	],
};

describe( 'choicesAt', () => {
	it( 'lists the rung’s own power, then each alternate', () => {
		expect( choicesAt( FAMILY, 2 ).map( ( c ) => c.power_name ) ).toEqual( [
			'Two',
			'Two Again',
			'Two Third',
		] );
		expect( choicesAt( FAMILY, 2 ).map( ( c ) => c.alternate ) ).toEqual( [
			false,
			true,
			true,
		] );
	} );

	it( 'lists only the rung for a level with no alternates, and nothing for a level the ladder lacks', () => {
		expect( choicesAt( FAMILY, 1 ).map( ( c ) => c.power_name ) ).toEqual( [
			'One',
		] );
		expect( choicesAt( FAMILY, 9 ) ).toEqual( [] );
		expect( choicesAt( undefined, 1 ) ).toEqual( [] );
	} );
} );

describe( 'heldPowerAt', () => {
	it( 'is the chosen alternate, or the rung’s own when none is chosen', () => {
		expect(
			heldPowerAt( FAMILY, 2, { '2': 'Two Again' } )?.power_name
		).toBe( 'Two Again' );
		expect( heldPowerAt( FAMILY, 2, undefined )?.power_name ).toBe( 'Two' );
		expect( heldPowerAt( FAMILY, 2, {} )?.power_name ).toBe( 'Two' );
	} );

	it( 'reads a choice the catalog no longer offers as the rung’s own power', () => {
		expect( heldPowerAt( FAMILY, 2, { '2': 'Gone' } )?.power_name ).toBe(
			'Two'
		);
		expect(
			heldPowerAt( FAMILY, 1, { '1': 'Two Again' } )?.power_name
		).toBe( 'One' );
	} );
} );

describe( 'pruneChoices', () => {
	it( 'drops a choice above the level held', () => {
		expect( pruneChoices( { '2': 'Two Again', '4': 'X' }, 3 ) ).toEqual( {
			'2': 'Two Again',
		} );
		expect( pruneChoices( { '2': 'Two Again' }, 1 ) ).toEqual( {} );
		expect( pruneChoices( undefined, 3 ) ).toEqual( {} );
	} );
} );

describe( 'levelsWithChoices', () => {
	it( 'lists the held levels that offer more than one power', () => {
		expect( levelsWithChoices( FAMILY, 3 ) ).toEqual( [ 2 ] );
		expect( levelsWithChoices( FAMILY, 2 ) ).toEqual( [ 2 ] );
	} );

	it( 'leaves out a level the character has not reached', () => {
		expect( levelsWithChoices( FAMILY, 1 ) ).toEqual( [] );
	} );

	it( 'is empty for a family with no alternates or no family', () => {
		expect(
			levelsWithChoices(
				{
					name: 'Plain',
					levels: [ { level: 1, tier: 'basic', power_name: 'A' } ],
				},
				1
			)
		).toEqual( [] );
		expect( levelsWithChoices( undefined, 3 ) ).toEqual( [] );
	} );
} );

describe( 'withChoice', () => {
	it( 'records an alternate at its level beside the others', () => {
		expect(
			withChoice( { '1': 'Other' }, FAMILY, 2, 'Two Again' )
		).toEqual( {
			'1': 'Other',
			'2': 'Two Again',
		} );
	} );

	it( 'drops the record when the rung’s own power is chosen', () => {
		expect( withChoice( { '2': 'Two Again' }, FAMILY, 2, 'Two' ) ).toEqual(
			{}
		);
	} );

	it( 'records nothing for a name the level does not offer', () => {
		expect( withChoice( { '2': 'Two Again' }, FAMILY, 2, 'Gone' ) ).toEqual(
			{
				'2': 'Two Again',
			}
		);
	} );

	it( 'starts from nothing', () => {
		expect( withChoice( undefined, FAMILY, 2, 'Two Third' ) ).toEqual( {
			'2': 'Two Third',
		} );
	} );
} );
