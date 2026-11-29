/**
 * What the Play view lets a player spend at the table from the Traits and Abilities the character holds: a row for each
 * held entry of a section marked `play_spend`, with one point for each count it holds and how many are spent tonight.
 */
import type { HeldTrait } from './heldTraits';

export type SpendKind = 'trait' | 'ability';

export interface NightLossEntries {
	lostEntries: Array< { blockSlug: string; name: string } >;
	expendedEntries: Array< {
		blockSlug: string;
		name: string;
		levels: number;
	} >;
}

export interface SpendRow {
	blockSlug: string;
	name: string;
	shown: string;
	kind: SpendKind;
	total: number;
	spent: number;
	left: number;
}

export interface SpendGroup {
	blockSlug: string;
	title: string;
	kind: SpendKind;
	rows: SpendRow[];
}

const fold = ( name: string ) => name.trim().toLowerCase();

/**
 * Every loss on the sheet with the block it came from, so a Trait or Ability is counted in its own section.
 */
export function nightLossEntries(
	sheetData: Record< string, unknown >
): NightLossEntries {
	const state = ( sheetData._night_losses ?? {} ) as Record<
		string,
		unknown
	>;
	const lost = Array.isArray( state.lost_traits ) ? state.lost_traits : [];
	const expended = Array.isArray( state.expended_abilities )
		? state.expended_abilities
		: [];
	const named = (
		entry: unknown
	): entry is { block_slug?: unknown; name: string; levels?: unknown } =>
		typeof entry === 'object' &&
		entry !== null &&
		typeof ( entry as { name?: unknown } ).name === 'string';
	const blockOf = ( entry: { block_slug?: unknown } ) =>
		typeof entry.block_slug === 'string' ? entry.block_slug : '';

	return {
		lostEntries: lost.filter( named ).map( ( entry ) => ( {
			blockSlug: blockOf( entry ),
			name: entry.name,
		} ) ),
		expendedEntries: expended.filter( named ).map( ( entry ) => ( {
			blockSlug: blockOf( entry ),
			name: entry.name,
			levels: Math.max( 1, Math.trunc( Number( entry.levels ) ) || 1 ),
		} ) ),
	};
}

function markerOf(
	blocks: Record< string, { definition?: unknown } >,
	blockSlug: string
): SpendKind | null {
	const marker = (
		blocks[ blockSlug ]?.definition as { play_spend?: unknown } | undefined
	 )?.play_spend;
	return marker === 'trait' || marker === 'ability' ? marker : null;
}

/**
 * The sections a player can spend from, in the character's order. A section with no `play_spend` marker is left out, so
 * negative lists and everything else the sheet holds never show a dot to tap.
 */
export function spendGroups(
	held: HeldTrait[],
	blocks: Record< string, { definition?: unknown } >,
	losses: NightLossEntries
): SpendGroup[] {
	const groups: SpendGroup[] = [];
	for ( const entry of held ) {
		if ( entry.sectionType !== 'trait_list' ) {
			continue;
		}
		const kind = markerOf( blocks, entry.blockSlug );
		if ( kind === null ) {
			continue;
		}
		const total = entry.rating === null ? 1 : entry.rating;
		if ( total < 1 ) {
			continue;
		}
		const wanted = fold( entry.name );
		const spent =
			kind === 'trait'
				? losses.lostEntries.filter(
						( loss ) =>
							loss.blockSlug === entry.blockSlug &&
							fold( loss.name ) === wanted
					).length
				: losses.expendedEntries
						.filter(
							( loss ) =>
								loss.blockSlug === entry.blockSlug &&
								fold( loss.name ) === wanted
						)
						.reduce( ( sum, loss ) => sum + loss.levels, 0 );
		const row: SpendRow = {
			blockSlug: entry.blockSlug,
			name: entry.name,
			shown: entry.shown,
			kind,
			total,
			spent: Math.min( spent, total ),
			left: Math.max( 0, total - spent ),
		};

		let group = groups.find( ( g ) => g.blockSlug === entry.blockSlug );
		if ( ! group ) {
			group = {
				blockSlug: entry.blockSlug,
				title: entry.section,
				kind,
				rows: [],
			};
			groups.push( group );
		}
		group.rows.push( row );
	}
	return groups;
}

/**
 * Names a row, so a tap still being sent and an answer for it find each other.
 */
export const spendKey = ( row: Pick< SpendRow, 'blockSlug' | 'name' > ) =>
	`spend.${ row.blockSlug }.${ row.name }`;

/**
 * Whether a tap on the row spends a point: one is left tonight.
 */
export const canSpend = ( row: SpendRow ) => row.left > 0;

/**
 * The groups as they read once the taps still being sent have landed: each pending tap spends a point of its row, never
 * more than the row had left. The answer for those taps replaces this when it arrives.
 */
export function withPending(
	groups: SpendGroup[],
	pending: Record< string, number >
): SpendGroup[] {
	return groups.map( ( group ) => ( {
		...group,
		rows: group.rows.map( ( row ) => {
			const taps = Math.min( pending[ spendKey( row ) ] ?? 0, row.left );
			return taps > 0
				? { ...row, spent: row.spent + taps, left: row.left - taps }
				: row;
		} ),
	} ) );
}
