import { useEffect, useState } from '@wordpress/element';
import api from '../api/client';

/**
 * Whether the chronicle with this slug only holds visits: its own characters are NPCs, and a player's character
 * comes on a visit from its home chronicle.
 */
export function useVisitsOnly( gameSlug: string ): boolean {
	const [ on, setOn ] = useState( false );

	useEffect( () => {
		let current = true;
		if ( ! gameSlug ) {
			setOn( false );
			return undefined;
		}
		api.games
			.get( gameSlug )
			.then( ( game ) => {
				if ( current ) {
					setOn( game.settings?.visits_only === true );
				}
			} )
			.catch( () => {
				if ( current ) {
					setOn( false );
				}
			} );
		return () => {
			current = false;
		};
	}, [ gameSlug ] );

	return on;
}
