/**
 * The characters the compendium offers to price for.
 */
import { everyPage } from './everyPage';
import type { Character } from '../types/character';

/**
 * The largest page the characters route returns.
 */
const PAGE_SIZE = 100;

/**
 * A manager's list is every player character of the chronicle by name, read a page at a time; anyone else gets their own
 * characters.
 */
export function charactersToPrice(
	canManage: boolean,
	fetchPage: ( params: {
		page: number;
		per_page: number;
		is_npc: boolean;
		orderby: 'name';
		order: 'ASC';
	} ) => Promise< { items: Character[]; total: number } >,
	mine: () => Promise< Character[] >
): Promise< Character[] > {
	if ( ! canManage ) {
		return mine();
	}
	return everyPage( ( page ) =>
		fetchPage( {
			page,
			per_page: PAGE_SIZE,
			is_npc: false,
			orderby: 'name',
			order: 'ASC',
		} )
	);
}
