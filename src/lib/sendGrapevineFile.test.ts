import {
	chroniclesTakingFiles,
	myChroniclesTakingFiles,
	otherChroniclesFor,
} from './sendGrapevineFile';
import type { MyGame, Game } from '../types';

function game( slug: string, name: string ): Game {
	return {
		id: 1,
		name,
		slug,
		game_type: 'met',
		description: '',
		settings: null,
		asc_role_path: null,
	} as Game;
}

function visitsOnly( slug: string, name: string ): Game {
	return { ...game( slug, name ), settings: { visits_only: true } } as Game;
}

function myGame( slug: string, name: string ): MyGame {
	return { slug, name, role: 'player' };
}

describe( 'otherChroniclesFor', () => {
	it( 'puts every chronicle the sender does not already belong to under Other', () => {
		const mine = [ myGame( 'kony', 'Kings of New York' ) ];
		const all = [
			game( 'kony', 'Kings of New York' ),
			game( 'boston', 'Boston by Night' ),
		];

		expect( otherChroniclesFor( mine, all ) ).toEqual( [
			game( 'boston', 'Boston by Night' ),
		] );
	} );

	it( 'never repeats a chronicle the sender already belongs to', () => {
		const mine = [
			myGame( 'kony', 'Kings of New York' ),
			myGame( 'boston', 'Boston by Night' ),
		];
		const all = [
			game( 'kony', 'Kings of New York' ),
			game( 'boston', 'Boston by Night' ),
			game( 'be-demo', 'Beyond Elysium Demo' ),
		];

		const others = otherChroniclesFor( mine, all );
		expect( others.map( ( g ) => g.slug ) ).toEqual( [ 'be-demo' ] );
	} );

	it( 'returns every chronicle when the sender has no memberships at all', () => {
		const all = [ game( 'kony', 'Kings of New York' ) ];
		expect( otherChroniclesFor( [], all ) ).toEqual( all );
	} );
} );

describe( 'chroniclesTakingFiles', () => {
	it( 'drops a chronicle that holds visits only', () => {
		const all = [
			game( 'boston', 'Boston by Night' ),
			visitsOnly( 'sabbat', 'Sabbat Office' ),
		];

		expect( chroniclesTakingFiles( all ).map( ( g ) => g.slug ) ).toEqual( [
			'boston',
		] );
	} );

	it( 'keeps a chronicle whose switch is off or never set', () => {
		const off = {
			...game( 'kony', 'Kings of New York' ),
			settings: { visits_only: false },
		} as Game;
		const all = [ off, game( 'boston', 'Boston by Night' ) ];

		expect( chroniclesTakingFiles( all ) ).toEqual( all );
	} );
} );

describe( 'myChroniclesTakingFiles', () => {
	it( "drops the sender's own chronicle that holds visits only", () => {
		const mine = [
			myGame( 'kony', 'Kings of New York' ),
			myGame( 'sabbat', 'Sabbat Office' ),
		];
		const all = [
			game( 'kony', 'Kings of New York' ),
			visitsOnly( 'sabbat', 'Sabbat Office' ),
		];

		expect( myChroniclesTakingFiles( mine, all ) ).toEqual( [
			myGame( 'kony', 'Kings of New York' ),
		] );
	} );

	it( 'keeps a chronicle that is missing from the full list', () => {
		const mine = [ myGame( 'kony', 'Kings of New York' ) ];

		expect( myChroniclesTakingFiles( mine, [] ) ).toEqual( mine );
	} );
} );
