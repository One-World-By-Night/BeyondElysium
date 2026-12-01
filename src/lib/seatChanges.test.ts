import {
	roleLabel,
	seatChangeText,
	seatChangedBy,
	seatMemberName,
} from './seatChanges';
import type { GameMemberLogEntry } from '../types';

function entry( over: Partial< GameMemberLogEntry > ): GameMemberLogEntry {
	return {
		id: 1,
		wp_user_id: 7,
		name: 'Caitlin',
		old_role: '',
		new_role: 'ast',
		changed_by: 3,
		changed_by_name: 'Adam',
		created_at: '2026-12-01 09:03:18',
		...over,
	};
}

describe( 'seatChanges', () => {
	it( 'names each chronicle role', () => {
		expect( roleLabel( 'hst' ) ).toBe( 'HST' );
		expect( roleLabel( 'ast' ) ).toBe( 'AST' );
		expect( roleLabel( 'narrator' ) ).toBe( 'Narrator' );
		expect( roleLabel( 'boons' ) ).toBe( 'Harpy (boons)' );
		expect( roleLabel( 'player' ) ).toBe( 'Player' );
	} );

	it( 'shows a role it does not know as stored', () => {
		expect( roleLabel( 'herald' ) ).toBe( 'herald' );
	} );

	it( 'reads a new seat as added', () => {
		expect( seatChangeText( entry( {} ) ) ).toBe( 'Added as AST' );
	} );

	it( 'reads a changed role as from one to the other', () => {
		expect(
			seatChangeText( entry( { old_role: 'ast', new_role: 'hst' } ) )
		).toBe( 'AST to HST' );
	} );

	it( 'reads a removed seat with the role it had', () => {
		expect(
			seatChangeText( entry( { old_role: 'hst', new_role: '' } ) )
		).toBe( 'Removed, was HST' );
	} );

	it( 'names who made the change', () => {
		expect( seatChangedBy( entry( {} ) ) ).toBe( 'Adam' );
	} );

	it( 'names a change made with nobody signed in as the site', () => {
		expect(
			seatChangedBy( entry( { changed_by: 0, changed_by_name: '' } ) )
		).toBe( 'The site' );
	} );

	it( 'names an account that is gone as removed', () => {
		expect(
			seatChangedBy( entry( { changed_by: 9, changed_by_name: '' } ) )
		).toBe( 'A removed account' );
		expect( seatMemberName( entry( { name: '' } ) ) ).toBe(
			'A removed account'
		);
		expect( seatMemberName( entry( {} ) ) ).toBe( 'Caitlin' );
	} );
} );
