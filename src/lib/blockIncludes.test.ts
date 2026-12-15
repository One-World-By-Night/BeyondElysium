import { describe, expect, it } from 'vitest';
import { includedSlugs, includesNote } from './blockIncludes';

describe( 'includedSlugs', () => {
	it( 'reads the slugs a definition includes, once each, in order', () => {
		expect(
			includedSlugs( {
				includes: [
					'general-merits',
					'',
					'other',
					'general-merits',
					7,
				],
			} )
		).toEqual( [ 'general-merits', 'other' ] );
	} );

	it( 'reads nothing from a definition without a list of includes', () => {
		expect( includedSlugs( { items: [] } ) ).toEqual( [] );
		expect( includedSlugs( { includes: 'general-merits' } ) ).toEqual( [] );
		expect( includedSlugs( null ) ).toEqual( [] );
		expect( includedSlugs( undefined ) ).toEqual( [] );
	} );
} );

describe( 'includesNote', () => {
	const blocks = [
		{ slug: 'general-merits', name: 'General Merits' },
		{ slug: 'general-flaws', name: 'General Flaws' },
	];

	it( 'names each included block by its own name', () => {
		expect(
			includesNote( { includes: [ 'general-merits' ] }, blocks )
		).toBe(
			'Also offers every entry of General Merits, which you edit there.'
		);
	} );

	it( 'falls back to the slug of a block the list does not hold and joins several', () => {
		expect(
			includesNote(
				{ includes: [ 'general-flaws', 'missing-block' ] },
				blocks
			)
		).toBe(
			'Also offers every entry of General Flaws, missing-block, which you edit there.'
		);
	} );

	it( 'says nothing for a block that includes none', () => {
		expect( includesNote( { items: [] }, blocks ) ).toBeNull();
	} );
} );
