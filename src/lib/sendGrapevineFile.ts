/**
 * Splits the Send a Grapevine File form's chronicle picker into "Your chronicles" (the sender's own real memberships)
 * and "Other chronicles" (every other chronicle on the site).
 */
import type { MyGame, Game } from '../types';

export function otherChroniclesFor(
	myChronicles: MyGame[],
	allChronicles: Game[]
): Game[] {
	const mySlugs = new Set( myChronicles.map( ( g ) => g.slug ) );
	return allChronicles.filter( ( g ) => ! mySlugs.has( g.slug ) );
}

/**
 * The chronicles that take a file a player sends in: every chronicle that does not hold visits only.
 */
export function chroniclesTakingFiles( allChronicles: Game[] ): Game[] {
	return allChronicles.filter( ( g ) => g.settings?.visits_only !== true );
}

/**
 * The sender's own chronicles that take a file a player sends in. A chronicle missing from the full list stays.
 */
export function myChroniclesTakingFiles(
	myChronicles: MyGame[],
	allChronicles: Game[]
): MyGame[] {
	const closed = new Set(
		allChronicles
			.filter( ( g ) => g.settings?.visits_only === true )
			.map( ( g ) => g.slug )
	);
	return myChronicles.filter( ( g ) => ! closed.has( g.slug ) );
}
