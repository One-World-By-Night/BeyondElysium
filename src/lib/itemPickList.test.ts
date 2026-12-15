import { itemPickList } from './itemPickList';

const rites = [
	{
		name: 'Uniting Caine\u2019s Blood',
		name_pt: 'Unir o Sangue de Caim',
		group: 'Pander',
	},
	{
		name: 'Dead Man\u2019s March',
		name_pt: 'Marcha do Homem Morto',
		group: 'Pander',
	},
	{ name: 'Binding', subgroup: 'Auctoritas' },
	{ name: 'Single Combat' },
];

describe( 'itemPickList', () => {
	it( 'offers the English names and no aliases on an English site', () => {
		const list = itemPickList( rites, [], false );

		expect( list.aliases ).toEqual( {} );
		expect( list.groups.map( ( g ) => g.label ) ).toEqual( [
			'Pander',
			'Ungrouped',
			'Ungrouped \u{203A} Auctoritas',
		] );
		expect( list.groups[ 0 ].options ).toEqual( [
			'Uniting Caine\u2019s Blood',
			'Dead Man\u2019s March',
		] );
		expect( list.nameFor( 'Dead Man\u2019s March', false ) ).toBe(
			'Dead Man\u2019s March'
		);
	} );

	it( 'offers the Portuguese name where there is one, falling back to English, on a Portuguese site', () => {
		const list = itemPickList( rites, [], true );

		expect( list.groups[ 0 ].options ).toEqual( [
			'Unir o Sangue de Caim',
			'Marcha do Homem Morto',
		] );
		expect( list.groups[ 1 ].options ).toEqual( [ 'Single Combat' ] );
		expect( list.aliases ).toEqual( {
			'Unir o Sangue de Caim': 'Uniting Caine\u2019s Blood',
			'Marcha do Homem Morto': 'Dead Man\u2019s March',
		} );
	} );

	it( 'maps a chosen label back to the English name the sheet stores', () => {
		const list = itemPickList( rites, [], true );

		expect( list.nameFor( 'Unir o Sangue de Caim', false ) ).toBe(
			'Uniting Caine\u2019s Blood'
		);
		expect( list.labelFor( 'Uniting Caine\u2019s Blood' ) ).toBe(
			'Unir o Sangue de Caim'
		);
	} );

	it( 'keeps a custom entry exactly as typed', () => {
		const list = itemPickList( rites, [], true );

		expect( list.nameFor( 'Unir o Sangue de Caim', true ) ).toBe(
			'Unir o Sangue de Caim'
		);
		expect( list.nameFor( 'A Rite Of My Own', true ) ).toBe(
			'A Rite Of My Own'
		);
		expect( list.labelFor( 'A Rite Of My Own' ) ).toBe(
			'A Rite Of My Own'
		);
	} );

	it( 'tells apart two items that share a Portuguese name', () => {
		const list = itemPickList(
			[
				{ name: 'Alpha', name_pt: 'Mesmo Nome' },
				{ name: 'Beta', name_pt: 'Mesmo Nome' },
			],
			[],
			true
		);

		expect( list.options ).toEqual( [ 'Mesmo Nome', 'Mesmo Nome [Beta]' ] );
		expect( list.nameFor( 'Mesmo Nome [Beta]', false ) ).toBe( 'Beta' );
		expect( list.nameFor( 'Mesmo Nome', false ) ).toBe( 'Alpha' );
	} );

	it( 'lists every item in catalog order when nothing is grouped', () => {
		const list = itemPickList(
			[ { name: 'One', name_pt: 'Um' }, { name: 'Two' } ],
			[],
			true
		);

		expect( list.groups ).toEqual( [] );
		expect( list.options ).toEqual( [ 'Um', 'Two' ] );
	} );

	it( 'passes the preferred groups to the sectioning', () => {
		const list = itemPickList( rites, [ 'Auctoritas' ], false );

		expect( list.groups.map( ( g ) => g.label )[ 0 ] ).toBe( 'Pander' );
	} );
} );
