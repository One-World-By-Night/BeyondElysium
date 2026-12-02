import {
	canSpend,
	nightLossEntries,
	spendGroups,
	spendKey,
	withPending,
} from './playSpend';
import { heldTraits, type HeldTrait } from './heldTraits';
import input from '../../tests/fixtures/play-spend-input.json';
import expected from '../../tests/fixtures/play-spend-expected.json';

const held = (
	blockSlug: string,
	section: string,
	name: string,
	rating: number | null
): HeldTrait => ( {
	blockSlug,
	section,
	sectionType: 'trait_list',
	name,
	rating,
	shown: name,
} );

const blocks = {
	'met-physical-traits': { definition: { play_spend: 'trait' } },
	'vampire-abilities': { definition: { play_spend: 'ability' } },
	'met-physical-traits-neg': { definition: { negative: true } },
	'vampire-merits': { definition: {} },
};

const nothing = { lostEntries: [], expendedEntries: [] };

describe( 'nightLossEntries', () => {
	it( 'reads each loss with the block it came from, and skips what names nothing', () => {
		expect(
			nightLossEntries( {
				_night_losses: {
					lost_traits: [
						{ block_slug: 'met-physical-traits', name: 'Graceful' },
						{ block_slug: 'met-physical-traits' },
						'nonsense',
					],
					expended_abilities: [
						{
							block_slug: 'vampire-abilities',
							name: 'Occult',
							levels: 2,
						},
						{ block_slug: 'vampire-abilities', name: 'Brawl' },
					],
				},
			} )
		).toEqual( {
			lostEntries: [
				{ blockSlug: 'met-physical-traits', name: 'Graceful' },
			],
			expendedEntries: [
				{ blockSlug: 'vampire-abilities', name: 'Occult', levels: 2 },
				{ blockSlug: 'vampire-abilities', name: 'Brawl', levels: 1 },
			],
		} );
		expect( nightLossEntries( {} ) ).toEqual( nothing );
	} );
} );

describe( 'spendGroups', () => {
	it( 'makes one row for each held entry of a section marked for the table, with its points', () => {
		const groups = spendGroups(
			[
				held( 'met-physical-traits', 'Physical Traits', 'Graceful', 2 ),
				held( 'met-physical-traits', 'Physical Traits', 'Quick', 1 ),
				held( 'vampire-abilities', 'Vampire Abilities', 'Occult', 4 ),
			],
			blocks,
			nothing
		);

		expect( groups.map( ( g ) => [ g.kind, g.title ] ) ).toEqual( [
			[ 'trait', 'Physical Traits' ],
			[ 'ability', 'Vampire Abilities' ],
		] );
		expect(
			groups[ 0 ].rows.map( ( r ) => [
				r.name,
				r.total,
				r.spent,
				r.left,
			] )
		).toEqual( [
			[ 'Graceful', 2, 0, 2 ],
			[ 'Quick', 1, 0, 1 ],
		] );
		expect( groups[ 1 ].rows[ 0 ] ).toMatchObject( {
			name: 'Occult',
			total: 4,
			left: 4,
		} );
	} );

	it( 'leaves out sections with no marker and negative lists', () => {
		const groups = spendGroups(
			[
				held( 'vampire-merits', 'Merits', 'Iron Will', 5 ),
				held( 'met-physical-traits-neg', 'Negative', 'Clumsy', 1 ),
				held( 'unknown-block', 'Unknown', 'Thing', 1 ),
			],
			blocks,
			nothing
		);
		expect( groups ).toEqual( [] );
	} );

	it( 'counts a Trait lost twice as two points spent, never more than it holds', () => {
		const row = ( losses: number ) =>
			spendGroups(
				[ held( 'met-physical-traits', 'Physical', 'Graceful', 2 ) ],
				blocks,
				{
					lostEntries: Array.from( { length: losses }, () => ( {
						blockSlug: 'met-physical-traits',
						name: 'Graceful',
					} ) ),
					expendedEntries: [],
				}
			)[ 0 ].rows[ 0 ];

		expect( row( 1 ) ).toMatchObject( { spent: 1, left: 1 } );
		expect( row( 2 ) ).toMatchObject( { spent: 2, left: 0 } );
		expect( row( 5 ) ).toMatchObject( { spent: 2, left: 0 } );
	} );

	it( 'adds up the levels of an Ability expended in several steps', () => {
		const row = spendGroups(
			[ held( 'vampire-abilities', 'Abilities', 'Occult', 4 ) ],
			blocks,
			{
				lostEntries: [],
				expendedEntries: [
					{
						blockSlug: 'vampire-abilities',
						name: 'Occult',
						levels: 1,
					},
					{
						blockSlug: 'vampire-abilities',
						name: 'Occult',
						levels: 2,
					},
				],
			}
		)[ 0 ].rows[ 0 ];
		expect( row ).toMatchObject( { spent: 3, left: 1 } );
	} );

	it( 'matches names without regard to case or spacing, and keeps blocks apart', () => {
		const groups = spendGroups(
			[
				held( 'met-physical-traits', 'Physical', 'Graceful', 2 ),
				held( 'vampire-abilities', 'Abilities', 'Graceful', 2 ),
			],
			blocks,
			{
				lostEntries: [
					{ blockSlug: 'met-physical-traits', name: ' graceful ' },
				],
				expendedEntries: [],
			}
		);
		expect( groups[ 0 ].rows[ 0 ].spent ).toBe( 1 );
		expect( groups[ 1 ].rows[ 0 ].spent ).toBe( 0 );
	} );

	it( 'gives a Trait with no count one point and leaves out one with none', () => {
		const groups = spendGroups(
			[
				held( 'met-physical-traits', 'Physical', 'Tenacious', null ),
				held( 'met-physical-traits', 'Physical', 'Hollow', 0 ),
			],
			blocks,
			nothing
		);
		expect( groups[ 0 ].rows.map( ( r ) => [ r.name, r.total ] ) ).toEqual(
			[ [ 'Tenacious', 1 ] ]
		);
	} );
} );

describe( 'spending a point', () => {
	const row = {
		blockSlug: 'met-physical-traits',
		name: 'Graceful',
		shown: 'Graceful',
		kind: 'trait' as const,
		total: 3,
		spent: 1,
		left: 2,
	};

	it( 'can be done while a point is left, and not when none is', () => {
		expect( canSpend( row ) ).toBe( true );
		expect( canSpend( { ...row, spent: 3, left: 0 } ) ).toBe( false );
	} );

	it( 'names a row by its block and its name', () => {
		expect( spendKey( row ) ).toBe( 'spend.met-physical-traits.Graceful' );
	} );

	it( 'counts taps that are still being sent, so quick taps each spend one', () => {
		const groups = [
			{
				blockSlug: 'met-physical-traits',
				title: 'Physical',
				kind: 'trait' as const,
				rows: [
					row,
					{ ...row, name: 'Quick', total: 1, spent: 0, left: 1 },
				],
			},
		];
		const after = withPending( groups, { [ spendKey( row ) ]: 2 } );

		expect( after[ 0 ].rows[ 0 ] ).toMatchObject( { spent: 3, left: 0 } );
		expect( after[ 0 ].rows[ 1 ] ).toMatchObject( { spent: 0, left: 1 } );
		expect( groups[ 0 ].rows[ 0 ].left ).toBe( 2 );
	} );

	it( 'never counts more taps than the points that were left', () => {
		const groups = [
			{
				blockSlug: 'met-physical-traits',
				title: 'Physical',
				kind: 'trait' as const,
				rows: [ row ],
			},
		];
		expect(
			withPending( groups, { [ spendKey( row ) ]: 9 } )[ 0 ].rows[ 0 ]
		).toMatchObject( { spent: 3, left: 0 } );
		expect( withPending( groups, {} ) ).toEqual( groups );
	} );
} );

describe( 'the shared fixture', () => {
	it( 'gives the groups the server computes for the same sheet', () => {
		const groups = spendGroups(
			heldTraits( input.sections, input.sheet_data ),
			input.blocks,
			nightLossEntries( input.sheet_data )
		);

		expect(
			groups.map( ( group ) => ( {
				block_slug: group.blockSlug,
				title: group.title,
				kind: group.kind,
				rows: group.rows.map( ( row ) => ( {
					name: row.name,
					held: row.total,
					spent: row.spent,
					left: row.left,
				} ) ),
			} ) )
		).toEqual( expected.groups );
	} );
} );
