/**
 * The characters the compendium prices for: every page of a chronicle's characters for a manager, never a page larger
 * than the route allows, and a player's own characters from their own route.
 */
import { describe, expect, it, vi } from 'vitest';
import { charactersToPrice } from './compendiumCharacters';
import type { Character } from '../types/character';

const ROUTE_MAXIMUM = 100;

function roster( total: number ) {
	const asked: Array< Record< string, unknown > > = [];
	const fetchPage = async ( params: Record< string, unknown > ) => {
		asked.push( params );
		const perPage = Number( params.per_page );
		const page = Number( params.page );
		if ( perPage > ROUTE_MAXIMUM ) {
			throw new Error( 'rest_invalid_param' );
		}
		const start = ( page - 1 ) * perPage;
		const items = Array.from(
			{ length: Math.max( 0, Math.min( perPage, total - start ) ) },
			( _, i ) => ( { id: start + i + 1 } ) as unknown as Character
		);
		return { items, total };
	};
	return { asked, fetchPage };
}

describe( 'charactersToPrice', () => {
	it( 'reads every page for a manager and never asks for more than the route allows', async () => {
		const { asked, fetchPage } = roster( 357 );
		const mine = vi.fn();

		const characters = await charactersToPrice( true, fetchPage, mine );

		expect( characters ).toHaveLength( 357 );
		expect( asked.map( ( a ) => a.page ) ).toEqual( [ 1, 2, 3, 4 ] );
		for ( const params of asked ) {
			expect( Number( params.per_page ) ).toBeLessThanOrEqual(
				ROUTE_MAXIMUM
			);
		}
		expect( mine ).not.toHaveBeenCalled();
	} );

	it( 'asks for player characters by name and asks once when they fit on a page', async () => {
		const { asked, fetchPage } = roster( 40 );

		const characters = await charactersToPrice( true, fetchPage, vi.fn() );

		expect( characters ).toHaveLength( 40 );
		expect( asked ).toHaveLength( 1 );
		expect( asked[ 0 ] ).toMatchObject( {
			is_npc: false,
			orderby: 'name',
			order: 'ASC',
		} );
	} );

	it( "reads a player's own characters from their own route", async () => {
		const { asked, fetchPage } = roster( 500 );
		const own = [ { id: 9 } ] as unknown as Character[];

		const characters = await charactersToPrice(
			false,
			fetchPage,
			async () => own
		);

		expect( characters ).toBe( own );
		expect( asked ).toHaveLength( 0 );
	} );
} );
