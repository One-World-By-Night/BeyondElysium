/**
 * The words a chronicle's roles and its seat changes are shown in.
 */
import { __, sprintf } from '@wordpress/i18n';
import type { GameMemberLogEntry, GameMemberRole } from '../types';

/**
 * Each chronicle role as the screens name it.
 */
export const ROLE_LABEL: Record< GameMemberRole, string > = {
	hst: __( 'HST', 'beyond-elysium' ),
	ast: __( 'AST', 'beyond-elysium' ),
	narrator: __( 'Narrator', 'beyond-elysium' ),
	boons: __( 'Harpy (boons)', 'beyond-elysium' ),
	player: __( 'Player', 'beyond-elysium' ),
};

/**
 * A role's name, or the stored key for a role this list does not hold.
 */
export function roleLabel( role: string ): string {
	return ROLE_LABEL[ role as GameMemberRole ] ?? role;
}

/**
 * What a seat change did: "Added as AST", "AST to HST" or "Removed, was HST".
 */
export function seatChangeText( entry: GameMemberLogEntry ): string {
	if ( entry.old_role === '' ) {
		return sprintf(
			/* translators: %s: a chronicle role, such as AST */
			__( 'Added as %s', 'beyond-elysium' ),
			roleLabel( entry.new_role )
		);
	}
	if ( entry.new_role === '' ) {
		return sprintf(
			/* translators: %s: a chronicle role, such as HST */
			__( 'Removed, was %s', 'beyond-elysium' ),
			roleLabel( entry.old_role )
		);
	}
	return sprintf(
		/* translators: 1: the role before, such as AST, 2: the role after, such as HST */
		__( '%1$s to %2$s', 'beyond-elysium' ),
		roleLabel( entry.old_role ),
		roleLabel( entry.new_role )
	);
}

/**
 * The member whose seat changed, or "A removed account".
 */
export function seatMemberName( entry: GameMemberLogEntry ): string {
	return entry.name !== ''
		? entry.name
		: __( 'A removed account', 'beyond-elysium' );
}

/**
 * Who made a seat change: their name, "The site" when nobody was signed in, or "A removed account".
 */
export function seatChangedBy( entry: GameMemberLogEntry ): string {
	if ( entry.changed_by === 0 ) {
		return __( 'The site', 'beyond-elysium' );
	}
	return entry.changed_by_name !== ''
		? entry.changed_by_name
		: __( 'A removed account', 'beyond-elysium' );
}
