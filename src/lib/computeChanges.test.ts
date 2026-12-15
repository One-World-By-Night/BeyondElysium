import { computeChanges, type SheetData } from './computeChanges';
import type { SchemaBlock } from '../types';

function block(
	slug: string,
	sectionType: SchemaBlock[ 'section_type' ]
): SchemaBlock {
	return {
		id: 1,
		slug,
		name: slug,
		section_type: sectionType,
		definition:
			sectionType === 'trait_list'
				? { items: [] }
				: ( {} as SchemaBlock[ 'definition' ] ),
		is_system: true,
		version: 1,
		created_by: 1,
		created_at: '',
		updated_at: '',
	};
}

describe( 'computeChanges — trait_list', () => {
	const blocks = { disciplines: block( 'disciplines', 'trait_list' ) };

	it( 'produces nothing for a no-op edit', () => {
		const sheet: SheetData = {
			disciplines: [ { name: 'Celerity', count: 2 } ],
		};
		expect( computeChanges( sheet, sheet, blocks ) ).toEqual( [] );
	} );

	it( 'produces nothing when the list is only reordered', () => {
		const original: SheetData = {
			disciplines: [
				{ name: 'Celerity', count: 2 },
				{ name: 'Fortitude', count: 1 },
			],
		};
		const reordered: SheetData = {
			disciplines: [
				{ name: 'Fortitude', count: 1 },
				{ name: 'Celerity', count: 2 },
			],
		};
		expect( computeChanges( original, reordered, blocks ) ).toEqual( [] );
	} );

	it( 'produces one modify_trait for a count change', () => {
		const original: SheetData = {
			disciplines: [ { name: 'Celerity', count: 2 } ],
		};
		const current: SheetData = {
			disciplines: [ { name: 'Celerity', count: 3 } ],
		};

		const changes = computeChanges( original, current, blocks );

		expect( changes ).toEqual( [
			{
				change_type: 'modify_trait',
				category: 'disciplines',
				change_data: {
					block_slug: 'disciplines',
					trait: { name: 'Celerity', count: 3 },
					previous: {
						name: 'Celerity',
						count: 2,
						specialization: undefined,
						note: undefined,
						chosen_cost: undefined,
					},
				},
			},
		] );
	} );

	it( 'produces nothing when a trait is removed and then the removal is undone', () => {
		const original: SheetData = {
			disciplines: [ { name: 'Celerity', count: 2 } ],
		};
		// Remove (mark) then undo, exactly what the editor's "Undo" affordance does.
		const current: SheetData = {
			disciplines: [ { name: 'Celerity', count: 2, _removed: false } ],
		};

		expect( computeChanges( original, current, blocks ) ).toEqual( [] );
	} );

	it( 'produces both an add and a remove when a different trait is added and another removed', () => {
		const original: SheetData = {
			disciplines: [ { name: 'Celerity', count: 1 } ],
		};
		const current: SheetData = {
			disciplines: [
				{ name: 'Celerity', count: 1, _removed: true },
				{ name: 'Fortitude', count: 1 },
			],
		};

		const changes = computeChanges( original, current, blocks );

		expect( changes ).toHaveLength( 2 );
		expect( changes ).toContainEqual( {
			change_type: 'remove_trait',
			category: 'disciplines',
			change_data: {
				block_slug: 'disciplines',
				trait: { name: 'Celerity' },
			},
		} );
		expect( changes ).toContainEqual( {
			change_type: 'add_trait',
			category: 'disciplines',
			change_data: {
				block_slug: 'disciplines',
				trait: { name: 'Fortitude', count: 1 },
			},
		} );
	} );

	it( 'appends a duplicate on an atomic list instead of treating it as a modification', () => {
		const atomicBlocks = {
			merits: {
				...block( 'merits', 'trait_list' ),
				definition: { items: [], atomic: true },
			},
		};
		const original: SheetData = {
			merits: [ { name: 'Contacts', count: 1 } ],
		};
		const current: SheetData = {
			merits: [
				{ name: 'Contacts', count: 1 },
				{ name: 'Contacts', count: 1, specialization: 'Police' },
			],
		};

		const changes = computeChanges( original, current, atomicBlocks );

		expect( changes ).toEqual( [
			{
				change_type: 'add_trait',
				category: 'merits',
				change_data: {
					block_slug: 'merits',
					trait: {
						name: 'Contacts',
						count: 1,
						specialization: 'Police',
					},
				},
			},
		] );
	} );
} );

describe( 'computeChanges — tiered_power', () => {
	const blocks = { disciplines: block( 'disciplines', 'tiered_power' ) };

	it( 'produces a modify_trait for a level change', () => {
		const original: SheetData = {
			disciplines: [ { name: 'Celerity', level: 2 } ],
		};
		const current: SheetData = {
			disciplines: [ { name: 'Celerity', level: 4 } ],
		};

		expect( computeChanges( original, current, blocks ) ).toEqual( [
			{
				change_type: 'modify_trait',
				category: 'disciplines',
				change_data: {
					block_slug: 'disciplines',
					trait: { name: 'Celerity', level: 4 },
					previous: { name: 'Celerity', level: 2 },
				},
			},
		] );
	} );

	it( 'produces a remove_trait for a dropped power', () => {
		const original: SheetData = {
			disciplines: [ { name: 'Celerity', level: 2 } ],
		};
		const current: SheetData = {
			disciplines: [ { name: 'Celerity', level: 2, _removed: true } ],
		};

		expect( computeChanges( original, current, blocks ) ).toEqual( [
			{
				change_type: 'remove_trait',
				category: 'disciplines',
				change_data: {
					block_slug: 'disciplines',
					trait: { name: 'Celerity' },
				},
			},
		] );
	} );

	it( 'treats a tradition change with an unchanged level as a real modify_trait', () => {
		const original: SheetData = {
			disciplines: [ { name: 'Ash Path', level: 5 } ],
		};
		const current: SheetData = {
			disciplines: [
				{ name: 'Ash Path', level: 5, tradition: 'Mortis' },
			],
		};

		expect( computeChanges( original, current, blocks ) ).toEqual( [
			{
				change_type: 'modify_trait',
				category: 'disciplines',
				change_data: {
					block_slug: 'disciplines',
					trait: { name: 'Ash Path', level: 5, tradition: 'Mortis' },
					previous: { name: 'Ash Path', level: 5 },
				},
			},
		] );
	} );

	it( 'sends an explicit empty tradition when one is cleared, since array_merge cannot unset', () => {
		const original: SheetData = {
			disciplines: [
				{ name: 'Ash Path', level: 5, tradition: 'Mortis' },
			],
		};
		const current: SheetData = {
			disciplines: [ { name: 'Ash Path', level: 5 } ],
		};

		const [ change ] = computeChanges( original, current, blocks );
		expect( change.change_data.trait ).toEqual( {
			name: 'Ash Path',
			level: 5,
			tradition: '',
		} );
	} );

	it( 'omits tradition entirely when a power has none', () => {
		const original: SheetData = {
			disciplines: [ { name: 'Celerity', level: 1 } ],
		};
		const current: SheetData = {
			disciplines: [ { name: 'Celerity', level: 2 } ],
		};

		const [ change ] = computeChanges( original, current, blocks );
		expect( change.change_data.trait ).not.toHaveProperty( 'tradition' );
	} );

	// Elder-and-above picks are matched by power_name within the tier.
	it( 'produces an add_trait carrying power_name for a new Elder-and-above pick', () => {
		const current: SheetData = {
			disciplines: [ { name: 'Celerity', power_name: 'Precision' } ],
		};

		expect( computeChanges( {}, current, blocks ) ).toEqual( [
			{
				change_type: 'add_trait',
				category: 'disciplines',
				change_data: {
					block_slug: 'disciplines',
					trait: { name: 'Celerity', power_name: 'Precision' },
				},
			},
		] );
	} );

	it( 'treats swapping one Elder pick for another as a remove plus an add, not a modify', () => {
		const original: SheetData = {
			disciplines: [ { name: 'Celerity', power_name: 'Precision' } ],
		};
		const current: SheetData = {
			disciplines: [ { name: 'Celerity', power_name: 'Projectile' } ],
		};

		const changes = computeChanges( original, current, blocks );
		expect( changes ).toHaveLength( 2 );
		expect( changes ).toContainEqual( {
			change_type: 'remove_trait',
			category: 'disciplines',
			change_data: {
				block_slug: 'disciplines',
				trait: { name: 'Celerity', power_name: 'Precision' },
			},
		} );
		expect( changes ).toContainEqual( {
			change_type: 'add_trait',
			category: 'disciplines',
			change_data: {
				block_slug: 'disciplines',
				trait: { name: 'Celerity', power_name: 'Projectile' },
			},
		} );
	} );

	it( 'holding two Elder picks at once and removing one leaves the other alone', () => {
		const original: SheetData = {
			disciplines: [
				{ name: 'Celerity', power_name: 'Precision' },
				{ name: 'Celerity', power_name: 'Projectile' },
			],
		};
		const current: SheetData = {
			disciplines: [ { name: 'Celerity', power_name: 'Projectile' } ],
		};

		expect( computeChanges( original, current, blocks ) ).toEqual( [
			{
				change_type: 'remove_trait',
				category: 'disciplines',
				change_data: {
					block_slug: 'disciplines',
					trait: { name: 'Celerity', power_name: 'Precision' },
				},
			},
		] );
	} );

	it( 'no-ops when two Elder picks are both held unchanged, even though they share a name', () => {
		const sheet: SheetData = {
			disciplines: [
				{ name: 'Celerity', power_name: 'Precision' },
				{ name: 'Celerity', power_name: 'Projectile' },
			],
		};

		expect( computeChanges( sheet, sheet, blocks ) ).toEqual( [] );
	} );

	it( 'omits power_name entirely for an ordinary numbered pick', () => {
		const original: SheetData = {
			disciplines: [ { name: 'Celerity', level: 1 } ],
		};
		const current: SheetData = {
			disciplines: [ { name: 'Celerity', level: 2 } ],
		};

		const [ change ] = computeChanges( original, current, blocks );
		expect( change.change_data.trait ).not.toHaveProperty( 'power_name' );
	} );
} );

describe( 'computeChanges — the power held at a ladder level', () => {
	const blocks = { disciplines: block( 'disciplines', 'tiered_power' ) };

	it( 'sends one modify_trait when an alternate is chosen at a held level', () => {
		const original: SheetData = {
			disciplines: [ { name: 'Auspex', level: 3 } ],
		};
		const current: SheetData = {
			disciplines: [
				{
					name: 'Auspex',
					level: 3,
					alternates: { '2': 'Spirit Sight' },
				},
			],
		};

		expect( computeChanges( original, current, blocks ) ).toEqual( [
			{
				change_type: 'modify_trait',
				category: 'disciplines',
				change_data: {
					block_slug: 'disciplines',
					trait: {
						name: 'Auspex',
						level: 3,
						alternates: { '2': 'Spirit Sight' },
					},
					previous: { name: 'Auspex', level: 3 },
				},
			},
		] );
	} );

	it( 'sends an explicit empty map when the choices are cleared', () => {
		const original: SheetData = {
			disciplines: [
				{
					name: 'Auspex',
					level: 3,
					alternates: { '2': 'Spirit Sight' },
				},
			],
		};
		const current: SheetData = {
			disciplines: [ { name: 'Auspex', level: 3, alternates: {} } ],
		};

		const [ change ] = computeChanges( original, current, blocks );
		expect( change.change_data.trait ).toEqual( {
			name: 'Auspex',
			level: 3,
			alternates: {},
		} );
		expect( change.change_data.previous ).toEqual( {
			name: 'Auspex',
			level: 3,
			alternates: { '2': 'Spirit Sight' },
		} );
	} );

	it( 'sends the whole new set when one alternate replaces another', () => {
		const original: SheetData = {
			disciplines: [
				{
					name: 'Auspex',
					level: 3,
					alternates: { '1': 'Mind Sight', '2': 'Spirit Sight' },
				},
			],
		};
		const current: SheetData = {
			disciplines: [
				{
					name: 'Auspex',
					level: 3,
					alternates: { '1': 'Mind Sight', '2': 'Spirit Touch' },
				},
			],
		};

		const [ change ] = computeChanges( original, current, blocks );
		expect(
			( change.change_data.trait as { alternates?: unknown } ).alternates
		).toEqual( {
			'1': 'Mind Sight',
			'2': 'Spirit Touch',
		} );
	} );

	it( 'produces nothing when the same choices are held', () => {
		const original: SheetData = {
			disciplines: [
				{
					name: 'Auspex',
					level: 3,
					alternates: { '1': 'Mind Sight', '2': 'Spirit Sight' },
				},
			],
		};
		const current: SheetData = {
			disciplines: [
				{
					name: 'Auspex',
					level: 3,
					alternates: { '2': 'Spirit Sight', '1': 'Mind Sight' },
				},
			],
		};

		expect( computeChanges( original, current, blocks ) ).toEqual( [] );
	} );

	it( 'ignores a choice above the level held', () => {
		const original: SheetData = {
			disciplines: [
				{ name: 'Auspex', level: 2, alternates: { '4': 'Soul Mask' } },
			],
		};
		const current: SheetData = {
			disciplines: [ { name: 'Auspex', level: 2 } ],
		};

		expect( computeChanges( original, current, blocks ) ).toEqual( [] );
	} );

	it( 'drops the choices above a lowered level and clears what the character held', () => {
		const original: SheetData = {
			disciplines: [
				{ name: 'Auspex', level: 3, alternates: { '3': 'Soul Mask' } },
			],
		};
		const current: SheetData = {
			disciplines: [
				{ name: 'Auspex', level: 2, alternates: { '3': 'Soul Mask' } },
			],
		};

		const [ change ] = computeChanges( original, current, blocks );
		expect( change.change_data.trait ).toEqual( {
			name: 'Auspex',
			level: 2,
			alternates: {},
		} );
	} );

	it( 'carries the choices of a newly added power', () => {
		const current: SheetData = {
			disciplines: [
				{
					name: 'Auspex',
					level: 2,
					alternates: { '2': 'Spirit Sight' },
				},
			],
		};

		const [ change ] = computeChanges( {}, current, blocks );
		expect( change.change_type ).toBe( 'add_trait' );
		expect( change.change_data.trait ).toEqual( {
			name: 'Auspex',
			level: 2,
			alternates: { '2': 'Spirit Sight' },
		} );
	} );

	it( 'leaves alternates out of a power that has none chosen', () => {
		const original: SheetData = {
			disciplines: [ { name: 'Auspex', level: 1 } ],
		};
		const current: SheetData = {
			disciplines: [ { name: 'Auspex', level: 2 } ],
		};

		const [ change ] = computeChanges( original, current, blocks );
		expect( change.change_data.trait ).not.toHaveProperty( 'alternates' );
		expect( change.change_data.previous ).not.toHaveProperty(
			'alternates'
		);
	} );

	it( 'names the choice of a path held under two traditions', () => {
		const original: SheetData = {
			disciplines: [
				{ name: 'Ash Path', level: 3, tradition: 'Mortis' },
				{ name: 'Ash Path', level: 3, tradition: 'Sadhana' },
			],
		};
		const current: SheetData = {
			disciplines: [
				{ name: 'Ash Path', level: 3, tradition: 'Mortis' },
				{
					name: 'Ash Path',
					level: 3,
					tradition: 'Sadhana',
					alternates: { '1': 'Ash Eyes' },
				},
			],
		};

		const [ change ] = computeChanges( original, current, blocks );
		expect( change.change_type ).toBe( 'modify_trait' );
		expect( change.change_data.trait ).toEqual( {
			name: 'Ash Path',
			level: 3,
			tradition: 'Sadhana',
			alternates: { '1': 'Ash Eyes' },
		} );
	} );
} );

describe( 'computeChanges — tiered_power rows for one path in two traditions', () => {
	const blocks = { magic: block( 'magic', 'tiered_power' ) };
	const good = {
		name: 'Awakening of the Steel',
		level: 5,
		custom: true,
		tradition: 'Dur An Ki',
	};
	const stale = {
		name: 'Awakening of the Steel',
		level: 5,
		tradition: 'Dur-An-Ki',
	};

	it( 'produces nothing when neither row was touched', () => {
		const sheet: SheetData = { magic: [ good, stale ] };
		expect( computeChanges( sheet, sheet, blocks ) ).toEqual( [] );
	} );

	it( 'removes the row that left and names its tradition', () => {
		expect(
			computeChanges(
				{ magic: [ good, stale ] },
				{ magic: [ good, { ...stale, _removed: true } ] },
				blocks
			)
		).toEqual( [
			{
				change_type: 'remove_trait',
				category: 'magic',
				change_data: {
					block_slug: 'magic',
					trait: {
						name: 'Awakening of the Steel',
						tradition: 'Dur-An-Ki',
					},
				},
			},
		] );
	} );

	it( 'raises the row that was raised and names the tradition it had', () => {
		expect(
			computeChanges(
				{ magic: [ good, stale ] },
				{ magic: [ good, { ...stale, level: 4 } ] },
				blocks
			)
		).toEqual( [
			{
				change_type: 'modify_trait',
				category: 'magic',
				change_data: {
					block_slug: 'magic',
					trait: {
						name: 'Awakening of the Steel',
						level: 4,
						tradition: 'Dur-An-Ki',
					},
					previous: {
						name: 'Awakening of the Steel',
						level: 5,
						tradition: 'Dur-An-Ki',
					},
				},
			},
		] );
	} );

	it( 'raises the first row of the two without losing the edit', () => {
		const changes = computeChanges(
			{ magic: [ good, stale ] },
			{ magic: [ { ...good, level: 4 }, stale ] },
			blocks
		);
		expect( changes ).toHaveLength( 1 );
		expect( changes[ 0 ].change_data.trait ).toMatchObject( {
			level: 4,
			tradition: 'Dur An Ki',
		} );
		expect( changes[ 0 ].change_data.previous ).toMatchObject( {
			level: 5,
			tradition: 'Dur An Ki',
		} );
	} );

	it( 'removes the first row of the two and names its tradition', () => {
		expect(
			computeChanges(
				{ magic: [ good, stale ] },
				{ magic: [ { ...good, _removed: true }, stale ] },
				blocks
			)
		).toEqual( [
			{
				change_type: 'remove_trait',
				category: 'magic',
				change_data: {
					block_slug: 'magic',
					trait: {
						name: 'Awakening of the Steel',
						tradition: 'Dur An Ki',
					},
				},
			},
		] );
	} );

	it( 'reads a tradition respelled in place as a modify of that row', () => {
		const changes = computeChanges(
			{ magic: [ good, stale ] },
			{ magic: [ good, { ...stale, tradition: 'Dur An Ki' } ] },
			blocks
		);
		expect( changes ).toHaveLength( 1 );
		expect( changes[ 0 ].change_type ).toBe( 'modify_trait' );
		expect( changes[ 0 ].change_data.previous ).toMatchObject( {
			tradition: 'Dur-An-Ki',
		} );
		expect( changes[ 0 ].change_data.trait ).toMatchObject( {
			tradition: 'Dur An Ki',
		} );
	} );

	it( 'leaves rows for each level of another path alone', () => {
		const rungs = [ 1, 2, 3 ].map( ( level ) => ( {
			name: 'Sepulchre Path',
			level,
			tradition: 'Necromancy',
		} ) );
		const sheet: SheetData = { magic: [ good, stale, ...rungs ] };
		expect( computeChanges( sheet, sheet, blocks ) ).toEqual( [] );
	} );

	it( 'still matches by name alone where no path is held in two traditions', () => {
		expect(
			computeChanges(
				{ magic: [ { name: 'Ash Path', level: 5 } ] },
				{
					magic: [
						{ name: 'Ash Path', level: 5, tradition: 'Mortis' },
					],
				},
				blocks
			)
		).toHaveLength( 1 );
	} );
} );

describe( 'computeChanges — resource_pool', () => {
	const blocks = { pools: block( 'pools', 'resource_pool' ) };

	it( 'produces one modify_resource per pool that moved', () => {
		const original: SheetData = {
			pools: {
				Blood: { permanent: 10, temporary: 10 },
				Willpower: { permanent: 5, temporary: 5 },
			},
		};
		const current: SheetData = {
			pools: {
				Blood: { permanent: 10, temporary: 8 },
				Willpower: { permanent: 5, temporary: 5 },
			},
		};

		expect( computeChanges( original, current, blocks ) ).toEqual( [
			{
				change_type: 'modify_resource',
				category: 'pools',
				change_data: {
					block_slug: 'pools',
					values: { Blood: { permanent: 10, temporary: 8 } },
				},
			},
		] );
	} );
} );

describe( 'computeChanges — identity_field', () => {
	const blocks = { identity: block( 'identity', 'identity_field' ) };

	it( 'produces one modify_identity per changed field', () => {
		const original: SheetData = {
			identity: { Clan: 'Brujah', Sect: 'Camarilla' },
		};
		const current: SheetData = {
			identity: { Clan: 'Toreador', Sect: 'Camarilla' },
		};

		expect( computeChanges( original, current, blocks ) ).toEqual( [
			{
				change_type: 'modify_identity',
				category: 'identity',
				change_data: {
					block_slug: 'identity',
					fields: { Clan: 'Toreador' },
				},
			},
		] );
	} );

	it( 'compares a multiselect field by value, not reference', () => {
		const original: SheetData = {
			identity: { chosen_in_clan: [ 'Brujah', 'Toreador' ] },
		};
		const current: SheetData = {
			identity: { chosen_in_clan: [ 'Brujah', 'Toreador' ] },
		};

		expect( computeChanges( original, current, blocks ) ).toEqual( [] );
	} );
} );

/**
 * The diff pairs held rows by identity.
 */
describe( 'computeChanges — trait_list rows that may be held more than once', () => {
	const blocks = {
		backgrounds: {
			...block( 'backgrounds', 'trait_list' ),
			definition: {
				items: [
					{ name: 'Retainers', allow_multiples: true },
					{ name: 'Generation' },
				],
			},
		},
	};

	const two: SheetData = {
		backgrounds: [
			{ name: 'Retainers', count: 3, specialization: 'John Doe' },
			{ name: 'Retainers', count: 2, specialization: 'Sue Smith' },
		],
	};

	it( 'removes exactly the holding that left, and names it', () => {
		const current: SheetData = {
			backgrounds: [
				{ name: 'Retainers', count: 2, specialization: 'Sue Smith' },
			],
		};

		expect( computeChanges( two, current, blocks ) ).toEqual( [
			{
				change_type: 'remove_trait',
				category: 'backgrounds',
				change_data: {
					block_slug: 'backgrounds',
					trait: { name: 'Retainers', specialization: 'John Doe' },
				},
			},
		] );
	} );

	it( 'raises one holding without touching the other', () => {
		const current: SheetData = {
			backgrounds: [
				{ name: 'Retainers', count: 3, specialization: 'John Doe' },
				{ name: 'Retainers', count: 4, specialization: 'Sue Smith' },
			],
		};

		const changes = computeChanges( two, current, blocks );

		expect( changes ).toHaveLength( 1 );
		expect( changes[ 0 ].change_type ).toBe( 'modify_trait' );
		expect( changes[ 0 ].change_data ).toMatchObject( {
			trait: { name: 'Retainers', count: 4 },
			previous: { specialization: 'Sue Smith' },
		} );
	} );

	it( 'reads a relabel as a relabel, naming the label it had before', () => {
		const original: SheetData = {
			backgrounds: [
				{ name: 'Retainers', count: 3, specialization: 'John Doe' },
			],
		};
		const current: SheetData = {
			backgrounds: [
				{ name: 'Retainers', count: 3, specialization: 'Jack Doe' },
			],
		};

		const changes = computeChanges( original, current, blocks );

		expect( changes ).toHaveLength( 1 );
		expect( changes[ 0 ].change_type ).toBe( 'modify_trait' );
		expect( changes[ 0 ].change_data ).toMatchObject( {
			trait: { name: 'Retainers', specialization: 'Jack Doe' },
			previous: { specialization: 'John Doe' },
		} );
	} );

	it( 'still ignores the label where the item cannot be held twice', () => {
		const original: SheetData = {
			backgrounds: [
				{ name: 'Generation', count: 2, specialization: '8th' },
			],
		};
		const current: SheetData = {
			backgrounds: [
				{ name: 'Generation', count: 2, specialization: '7th' },
			],
		};

		const changes = computeChanges( original, current, blocks );

		expect( changes ).toHaveLength( 1 );
		expect( changes[ 0 ].change_type ).toBe( 'modify_trait' );
		expect( changes[ 0 ].change_data.trait ).toEqual( {
			name: 'Generation',
			specialization: '7th',
		} );
	} );
} );
