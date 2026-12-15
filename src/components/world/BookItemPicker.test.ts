import { setLocaleData } from '@wordpress/i18n';
import {
	creatureLabel,
	entryDetail,
	entryName,
	kindLabel,
} from './BookItemPicker';
import type { CatalogItemEntry } from '../../types/world';

function entry(
	overrides: Partial< CatalogItemEntry > = {}
): CatalogItemEntry {
	return {
		key: 'apeskin',
		name: 'Apeskin',
		name_pt: 'Pele de Símio',
		object_type: 'item',
		properties: {
			item_kind: 'Fetish',
			creature_type: 'Fera',
			affiliation: 'Garou',
			item_group: 'Fetishes',
		},
		source: { book: 'Laws of the Wild Revised' },
		book: 'General items',
		book_slug: 'general-items',
		book_ref: 'general-items:apeskin',
		...overrides,
	};
}

describe( 'entryName', () => {
	afterEach( () => {
		delete ( window as unknown as Record< string, unknown > ).beyondElysium;
	} );

	it( 'shows the English name on an English site', () => {
		( window as unknown as Record< string, unknown > ).beyondElysium = {
			locale: 'en_US',
		};
		expect( entryName( entry() ) ).toBe( 'Apeskin' );
	} );

	it( 'shows the Portuguese name on a Portuguese site', () => {
		( window as unknown as Record< string, unknown > ).beyondElysium = {
			locale: 'pt_BR',
		};
		expect( entryName( entry() ) ).toBe( 'Pele de Símio' );
	} );

	it( 'falls back to the English name when an entry has no Portuguese one', () => {
		( window as unknown as Record< string, unknown > ).beyondElysium = {
			locale: 'pt_BR',
		};
		expect( entryName( entry( { name_pt: undefined } ) ) ).toBe(
			'Apeskin'
		);
	} );
} );

describe( 'entryDetail', () => {
	it( 'lists the kind, the tribe or faction and the creature type that needs it', () => {
		expect( entryDetail( entry() ) ).toBe( 'Fetish · Garou · needs Fera' );
	} );

	it( 'says only the kind for an item that needs no creature type', () => {
		expect(
			entryDetail( entry( { properties: { item_kind: 'Weapon' } } ) )
		).toBe( 'Weapon' );
	} );

	it( 'is empty for an entry with no kind', () => {
		expect( entryDetail( entry( { properties: {} } ) ) ).toBe( '' );
	} );
} );

describe( 'kindLabel and creatureLabel', () => {
	afterEach( () => {
		setLocaleData( { '': { domain: 'beyond-elysium' } }, 'beyond-elysium' );
	} );

	it( 'read as stored for a value with no label', () => {
		expect( kindLabel( 'Gadget' ) ).toBe( 'Gadget' );
		expect( creatureLabel( 'Sprite' ) ).toBe( 'Sprite' );
	} );

	it( 'follow the site language in the filters and under an entry name', () => {
		setLocaleData(
			{
				'': { domain: 'beyond-elysium' },
				Fetish: [ 'Fetiche' ],
				Fera: [ 'Fera' ],
				Vampire: [ 'Vampiro' ],
				'needs %s': [ 'precisa de %s' ],
			},
			'beyond-elysium'
		);
		expect( kindLabel( 'Fetish' ) ).toBe( 'Fetiche' );
		expect( creatureLabel( 'Vampire' ) ).toBe( 'Vampiro' );
		expect(
			entryDetail(
				entry( {
					properties: {
						item_kind: 'Fetish',
						creature_type: 'Vampire',
						affiliation: 'Garou',
					},
				} )
			)
		).toBe( 'Fetiche · Garou · precisa de Vampiro' );
	} );
} );
