/**
 * Diffs a character's sheet data against its pre-edit baseline and emits `Change` payloads shaped to match what the
 * server-side change engine reads.
 */

import type { SchemaBlock, TraitListDefinition } from '../types';
import { allowsMultiples, traitRowIdentity } from './traitIdentity';
import { pruneChoices, type ChosenAlternates } from './powerLevels';
import type { ChangeRequest, SheetData } from '../types/character';
import type { EditableTrait } from '../components/editors/TraitListEditor';
import type { EditableHeldPower } from '../components/editors/TieredPowerEditor';
import type { ResourcePoolValue } from './displayTemper';
import type { IdentityFieldValue } from '../components/editors/IdentityFieldEditor';

export type { SheetData };

/**
 * Pairs held rows across the two sheets, in two passes.
 */
function pairTraitRows(
	definition: TraitListDefinition,
	original: EditableTrait[],
	current: EditableTrait[]
): {
	pairs: Array< [ EditableTrait, EditableTrait ] >;
	added: EditableTrait[];
	removed: EditableTrait[];
} {
	const pairs: Array< [ EditableTrait, EditableTrait ] > = [];
	const origLeft = [ ...original ];
	const curLeft = [ ...current ];

	const take = (
		pool: EditableTrait[],
		match: ( row: EditableTrait ) => boolean
	) => {
		const at = pool.findIndex( match );
		return at === -1 ? null : pool.splice( at, 1 )[ 0 ];
	};

	for ( const row of [ ...origLeft ] ) {
		const identity = traitRowIdentity( definition, row );
		const partner = take(
			curLeft,
			( candidate ) =>
				traitRowIdentity( definition, candidate ) === identity
		);
		if ( partner ) {
			take( origLeft, ( candidate ) => candidate === row );
			pairs.push( [ row, partner ] );
		}
	}

	for ( const row of [ ...origLeft ] ) {
		const partner = take(
			curLeft,
			( candidate ) => candidate.name === row.name
		);
		if ( partner ) {
			take( origLeft, ( candidate ) => candidate === row );
			pairs.push( [ row, partner ] );
		}
	}

	return { pairs, added: curLeft, removed: origLeft };
}

/**
 * Diffs an original and current trait list into add/remove/modify change requests, matching entries by identity.
 */
function diffTraitList(
	blockSlug: string,
	definition: TraitListDefinition,
	original: EditableTrait[],
	current: EditableTrait[]
): ChangeRequest[] {
	const changes: ChangeRequest[] = [];
	const effectiveCurrent = current.filter( ( row ) => ! row._removed );

	const { pairs, added, removed } = pairTraitRows(
		definition,
		original,
		effectiveCurrent
	);

	for ( const [ o, c ] of pairs ) {
		const name = c.name;
		const changed: Partial< EditableTrait > = {};
		if ( ( o.count ?? 1 ) !== ( c.count ?? 1 ) ) {
			changed.count = c.count ?? 1;
		}
		if ( ( o.specialization ?? '' ) !== ( c.specialization ?? '' ) ) {
			changed.specialization = c.specialization;
		}
		if ( ( o.note ?? '' ) !== ( c.note ?? '' ) ) {
			changed.note = c.note;
		}
		if ( o.chosen_cost !== c.chosen_cost ) {
			changed.chosen_cost = c.chosen_cost;
		}
		if ( Object.keys( changed ).length > 0 ) {
			changes.push( {
				change_type: 'modify_trait',
				category: blockSlug,
				change_data: {
					block_slug: blockSlug,
					trait: { name, ...changed },
					previous: {
						name: o.name,
						count: o.count ?? 1,
						specialization: o.specialization,
						note: o.note,
						chosen_cost: o.chosen_cost,
					},
				},
			} );
		}
	}

	for ( const row of added ) {
		changes.push( {
			change_type: 'add_trait',
			category: blockSlug,
			change_data: {
				block_slug: blockSlug,
				trait: {
					name: row.name,
					count: row.count ?? 1,
					...( row.specialization
						? { specialization: row.specialization }
						: {} ),
					...( row.note ? { note: row.note } : {} ),
					...( row.custom ? { custom: true } : {} ),
					...( row.chosen_cost !== undefined
						? { chosen_cost: row.chosen_cost }
						: {} ),
				},
			},
		} );
	}

	// A removal must name WHICH holding is leaving wherever the label is part of what identifies it.
	for ( const row of removed ) {
		const labelled =
			allowsMultiples( definition, row.name ) && row.specialization
				? { specialization: row.specialization }
				: {};
		changes.push( {
			change_type: 'remove_trait',
			category: blockSlug,
			change_data: {
				block_slug: blockSlug,
				trait: { name: row.name, ...labelled },
			},
		} );
	}

	return changes;
}

/**
 * Identity key for one held tiered-power row: the family name alone for a plain numbered holding (at most one per
 * family), or name+power_name for an Elder-and-above pick.
 */
function tieredPowerKey( row: EditableHeldPower ): string {
	return row.power_name ? `${ row.name }\u0000${ row.power_name }` : row.name;
}

/**
 * The alternates a held row records at or below its level, by level.
 */
function choicesOf( row: EditableHeldPower ): ChosenAlternates {
	return row.level === undefined
		? {}
		: pruneChoices( row.alternates, row.level );
}

/**
 * Whether two rows record the same alternate at every level.
 */
function sameChoices( a: EditableHeldPower, b: EditableHeldPower ): boolean {
	const key = ( row: EditableHeldPower ) =>
		JSON.stringify(
			Object.entries( choicesOf( row ) ).sort(
				( x, y ) => Number( x[ 0 ] ) - Number( y[ 0 ] )
			)
		);
	return key( a ) === key( b );
}

/**
 * The trait a change names for one held tiered-power row. A tradition is carried through verbatim, and the alternates
 * held at its levels when there are any.
 */
function powerTraitOf( row: EditableHeldPower ): {
	name: string;
	level?: number;
	power_name?: string;
	tradition?: string;
	alternates?: ChosenAlternates;
} {
	const trait: {
		name: string;
		level?: number;
		power_name?: string;
		tradition?: string;
		alternates?: ChosenAlternates;
	} = {
		name: row.name,
		level: row.level,
	};
	if ( row.power_name ) {
		trait.power_name = row.power_name;
	}
	if ( row.tradition ) {
		trait.tradition = row.tradition;
	}
	if ( Object.keys( choicesOf( row ) ).length > 0 ) {
		trait.alternates = choicesOf( row );
	}
	return trait;
}

/**
 * The trait a change names for a row that replaces another: the same as `powerTraitOf`, with an explicit empty set of
 * alternates where the row no longer holds any the old one did, since a merge cannot remove a key.
 */
function replacementTraitOf(
	old: EditableHeldPower,
	row: EditableHeldPower
): ReturnType< typeof powerTraitOf > {
	const trait = powerTraitOf( row );
	if ( old.tradition && ! row.tradition ) {
		trait.tradition = '';
	}
	if (
		trait.alternates === undefined &&
		Object.keys( choicesOf( old ) ).length > 0
	) {
		trait.alternates = {};
	}
	return trait;
}

/**
 * Whether a list holds one path under two different traditions, so a name alone cannot say which row is meant.
 */
function holdsTraditionTwins( rows: EditableHeldPower[] ): boolean {
	const traditions = new Map< string, Set< string > >();
	for ( const row of rows ) {
		const key = tieredPowerKey( row );
		const seen = traditions.get( key ) ?? new Set< string >();
		seen.add( row.tradition ?? '' );
		traditions.set( key, seen );
	}
	return [ ...traditions.values() ].some( ( seen ) => seen.size > 1 );
}

/**
 * Diffs a tiered-power list that holds one path under two traditions. Rows are paired the way an editor edits them:
 * first the row with the same path, tradition and level, then the same path and tradition, then the same path alone
 * (a tradition that was changed in place). A removal names the tradition of the row that is leaving.
 */
function diffTieredPowerByTradition(
	blockSlug: string,
	original: EditableHeldPower[],
	current: EditableHeldPower[]
): ChangeRequest[] {
	const partner: Array< number | null > = original.map( () => null );
	const taken = new Set< number >();
	const claim = (
		matches: ( o: EditableHeldPower, c: EditableHeldPower ) => boolean
	) => {
		original.forEach( ( o, i ) => {
			if ( partner[ i ] !== null ) {
				return;
			}
			const at = current.findIndex(
				( c, k ) => ! taken.has( k ) && matches( o, c )
			);
			if ( at !== -1 ) {
				partner[ i ] = at;
				taken.add( at );
			}
		} );
	};
	const sameKey = ( o: EditableHeldPower, c: EditableHeldPower ) =>
		tieredPowerKey( o ) === tieredPowerKey( c );
	const sameTradition = ( o: EditableHeldPower, c: EditableHeldPower ) =>
		( o.tradition ?? '' ) === ( c.tradition ?? '' );
	claim(
		( o, c ) =>
			sameKey( o, c ) && sameTradition( o, c ) && o.level === c.level
	);
	claim( ( o, c ) => sameKey( o, c ) && sameTradition( o, c ) );
	claim( sameKey );

	const changes: ChangeRequest[] = [];
	original.forEach( ( o, i ) => {
		const at = partner[ i ];
		if ( at === null ) {
			changes.push( {
				change_type: 'remove_trait',
				category: blockSlug,
				change_data: {
					block_slug: blockSlug,
					trait: {
						name: o.name,
						...( o.power_name ? { power_name: o.power_name } : {} ),
						...( o.tradition ? { tradition: o.tradition } : {} ),
					},
				},
			} );
			return;
		}
		const c = current[ at ];
		if (
			o.level !== c.level ||
			o.tradition !== c.tradition ||
			! sameChoices( o, c )
		) {
			const trait = replacementTraitOf( o, c );
			changes.push( {
				change_type: 'modify_trait',
				category: blockSlug,
				change_data: {
					block_slug: blockSlug,
					trait,
					previous: powerTraitOf( o ),
				},
			} );
		}
	} );
	current.forEach( ( c, k ) => {
		if ( ! taken.has( k ) ) {
			changes.push( {
				change_type: 'add_trait',
				category: blockSlug,
				change_data: {
					block_slug: blockSlug,
					trait: powerTraitOf( c ),
				},
			} );
		}
	} );
	return changes;
}

/**
 * Diffs an original and current tiered-power list into add/remove/modify change requests, matching entries by
 * tieredPowerKey(); a list that holds one path under two traditions is matched by tradition as well.
 */
function diffTieredPower(
	blockSlug: string,
	original: EditableHeldPower[],
	current: EditableHeldPower[]
): ChangeRequest[] {
	const changes: ChangeRequest[] = [];
	const effectiveCurrent = current.filter( ( row ) => ! row._removed );

	if (
		holdsTraditionTwins( original ) ||
		holdsTraditionTwins( effectiveCurrent )
	) {
		return diffTieredPowerByTradition(
			blockSlug,
			original,
			effectiveCurrent
		);
	}

	const origByKey = new Map(
		original.map( ( row ) => [ tieredPowerKey( row ), row ] )
	);
	const curByKey = new Map(
		effectiveCurrent.map( ( row ) => [ tieredPowerKey( row ), row ] )
	);
	const allKeys = new Set( [ ...origByKey.keys(), ...curByKey.keys() ] );

	const traitOf = powerTraitOf;

	for ( const key of allKeys ) {
		const o = origByKey.get( key );
		const c = curByKey.get( key );

		if ( o && c ) {
			if (
				o.level !== c.level ||
				o.tradition !== c.tradition ||
				! sameChoices( o, c )
			) {
				// A cleared tradition or set of alternates is sent as an explicit empty value.
				const trait = replacementTraitOf( o, c );
				changes.push( {
					change_type: 'modify_trait',
					category: blockSlug,
					change_data: {
						block_slug: blockSlug,
						trait,
						previous: traitOf( o ),
					},
				} );
			}
		} else if ( c ) {
			changes.push( {
				change_type: 'add_trait',
				category: blockSlug,
				change_data: { block_slug: blockSlug, trait: traitOf( c ) },
			} );
		} else if ( o ) {
			// A removal must name which specific pick is leaving when the family holds more than one.
			const trait: { name: string; power_name?: string } = {
				name: o.name,
			};
			if ( o.power_name ) {
				trait.power_name = o.power_name;
			}
			changes.push( {
				change_type: 'remove_trait',
				category: blockSlug,
				change_data: { block_slug: blockSlug, trait },
			} );
		}
	}

	return changes;
}

/**
 * Whether two resource-pool values have equal permanent and temporary amounts.
 */
function poolsEqual(
	a: ResourcePoolValue | undefined,
	b: ResourcePoolValue | undefined
): boolean {
	return (
		( a?.permanent ?? 0 ) === ( b?.permanent ?? 0 ) &&
		( a?.temporary ?? 0 ) === ( b?.temporary ?? 0 )
	);
}

/**
 * Diffs an original and current map of resource-pool values, returning one `modify_resource` change per pool whose
 * permanent or temporary amount differs.
 */
function diffResourcePool(
	blockSlug: string,
	original: Record< string, ResourcePoolValue >,
	current: Record< string, ResourcePoolValue >
): ChangeRequest[] {
	const changes: ChangeRequest[] = [];
	const allPools = new Set( [
		...Object.keys( original ),
		...Object.keys( current ),
	] );

	for ( const poolName of allPools ) {
		if ( ! poolsEqual( original[ poolName ], current[ poolName ] ) ) {
			changes.push( {
				change_type: 'modify_resource',
				category: blockSlug,
				change_data: {
					block_slug: blockSlug,
					values: { [ poolName ]: current[ poolName ] },
				},
			} );
		}
	}

	return changes;
}

/**
 * Whether two identity-field values are equal, comparing array values by content.
 */
function valuesEqual( a: IdentityFieldValue, b: IdentityFieldValue ): boolean {
	if ( Array.isArray( a ) || Array.isArray( b ) ) {
		return JSON.stringify( a ?? [] ) === JSON.stringify( b ?? [] );
	}
	return ( a ?? '' ) === ( b ?? '' );
}

/**
 * Diffs an original and current map of identity-field values, returning one `modify_identity` change per field whose
 * value differs.
 */
function diffIdentityField(
	blockSlug: string,
	original: Record< string, IdentityFieldValue >,
	current: Record< string, IdentityFieldValue >
): ChangeRequest[] {
	const changes: ChangeRequest[] = [];
	const allFields = new Set( [
		...Object.keys( original ),
		...Object.keys( current ),
	] );

	for ( const fieldName of allFields ) {
		if ( ! valuesEqual( original[ fieldName ], current[ fieldName ] ) ) {
			changes.push( {
				change_type: 'modify_identity',
				category: blockSlug,
				change_data: {
					block_slug: blockSlug,
					fields: { [ fieldName ]: current[ fieldName ] },
				},
			} );
		}
	}

	return changes;
}

/**
 * Diffs every block a stack declares against its current values, dispatching to the matching diff routine by the
 * block's `section_type`.
 */
export function computeChanges(
	original: SheetData,
	current: SheetData,
	blocks: Record< string, SchemaBlock >
): ChangeRequest[] {
	const changes: ChangeRequest[] = [];

	for ( const [ blockSlug, block ] of Object.entries( blocks ) ) {
		switch ( block.section_type ) {
			case 'trait_list':
				changes.push(
					...diffTraitList(
						blockSlug,
						( block.definition as TraitListDefinition ) ?? {
							items: [],
						},
						( original[ blockSlug ] as
							EditableTrait[] | undefined ) ?? [],
						( current[ blockSlug ] as
							EditableTrait[] | undefined ) ?? []
					)
				);
				break;

			case 'tiered_power':
				changes.push(
					...diffTieredPower(
						blockSlug,
						( original[ blockSlug ] as
							EditableHeldPower[] | undefined ) ?? [],
						( current[ blockSlug ] as
							EditableHeldPower[] | undefined ) ?? []
					)
				);
				break;

			case 'resource_pool':
				changes.push(
					...diffResourcePool(
						blockSlug,
						( original[ blockSlug ] as
							Record< string, ResourcePoolValue > | undefined ) ??
							{},
						( current[ blockSlug ] as
							Record< string, ResourcePoolValue > | undefined ) ??
							{}
					)
				);
				break;

			case 'identity_field':
				changes.push(
					...diffIdentityField(
						blockSlug,
						( original[ blockSlug ] as
							| Record< string, IdentityFieldValue >
							| undefined ) ?? {},
						( current[ blockSlug ] as
							| Record< string, IdentityFieldValue >
							| undefined ) ?? {}
					)
				);
				break;

			default:
				break;
		}
	}

	return changes;
}
