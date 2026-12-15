/**
 * Reads a `tiered_power` family's levels out of its three containers: `levels` (the declared ladder), `elder` (picks,
 * keyed by rank) and `overflow` (ladder-rank levels beyond the ladder). The TypeScript twin of `Power_Levels`.
 */
import type { PowerLevel, PowerLevelAlternate, TieredPower } from '../types';

/**
 * Every level in a family, ladder then picks then overflow.
 */
export function allLevels( power: TieredPower | undefined ): PowerLevel[] {
	if ( ! power ) {
		return [];
	}
	const picks = Object.values( power.elder ?? {} ).flat();
	return [ ...( power.levels ?? [] ), ...picks, ...( power.overflow ?? [] ) ];
}

/**
 * The declared ladder alone.
 */
export function ladderLevels( power: TieredPower | undefined ): PowerLevel[] {
	return power?.levels ?? [];
}

/**
 * The rank a named pick sits under, read from `elder`'s own keys.
 */
export function pickRank(
	power: TieredPower | undefined,
	powerName: string
): string | undefined {
	for ( const [ rank, levels ] of Object.entries( power?.elder ?? {} ) ) {
		if ( levels.some( ( level ) => level.power_name === powerName ) ) {
			return rank;
		}
	}
	return undefined;
}

/**
 * What a held row records for each ladder level that has alternates: level number as text, then the power chosen.
 */
export type ChosenAlternates = Record< string, string >;

/**
 * One power a character may hold at a ladder level: the rung's own, or one of its alternates.
 */
export type LevelChoice = Pick<
	PowerLevel,
	'power_name' | 'power_name_pt' | 'description'
> & { alternate: boolean };

/**
 * The powers a character may hold at one ladder level: the rung's own first, then each alternate. Empty for a level the
 * ladder does not have.
 */
export function choicesAt(
	power: TieredPower | undefined,
	level: number
): LevelChoice[] {
	const rung = ladderLevels( power ).find(
		( entry ) => entry.level === level
	);
	if ( ! rung ) {
		return [];
	}
	const own: LevelChoice = {
		power_name: rung.power_name,
		power_name_pt: rung.power_name_pt,
		description: rung.description,
		alternate: false,
	};
	return [
		own,
		...( rung.alternates ?? [] ).map(
			( alternate: PowerLevelAlternate ): LevelChoice => ( {
				power_name: alternate.power_name,
				power_name_pt: alternate.power_name_pt,
				description: alternate.description,
				alternate: true,
			} )
		),
	];
}

/**
 * The power a character holds at a level: the choice recorded for it when the catalog still offers it there, the
 * rung's own power otherwise.
 */
export function heldPowerAt(
	power: TieredPower | undefined,
	level: number,
	chosen: ChosenAlternates | undefined
): LevelChoice | undefined {
	const choices = choicesAt( power, level );
	const named = chosen?.[ String( level ) ];
	return (
		choices.find(
			( choice ) => named !== undefined && choice.power_name === named
		) ?? choices[ 0 ]
	);
}

/**
 * A held row's choices without any above the level it holds.
 */
export function pruneChoices(
	chosen: ChosenAlternates | undefined,
	level: number
): ChosenAlternates {
	const kept: ChosenAlternates = {};
	for ( const [ at, name ] of Object.entries( chosen ?? {} ) ) {
		const number = Number( at );
		if ( Number.isInteger( number ) && number >= 1 && number <= level ) {
			kept[ String( number ) ] = name;
		}
	}
	return kept;
}

/**
 * The levels up to and including `level` at which the ladder offers more than one power, in ladder order.
 */
export function levelsWithChoices(
	power: TieredPower | undefined,
	level: number
): number[] {
	return ladderLevels( power )
		.filter(
			( rung ) =>
				typeof rung.level === 'number' &&
				rung.level >= 1 &&
				rung.level <= level &&
				( rung.alternates?.length ?? 0 ) > 0
		)
		.map( ( rung ) => rung.level as number );
}

/**
 * A row's choices with one level's power set: recorded when it is one of the level's alternates, removed when it is
 * the rung's own power, and left as they were for a name the level does not offer.
 */
export function withChoice(
	chosen: ChosenAlternates | undefined,
	power: TieredPower | undefined,
	level: number,
	powerName: string
): ChosenAlternates {
	const choices = choicesAt( power, level );
	const next: ChosenAlternates = { ...( chosen ?? {} ) };
	const picked = choices.find(
		( choice ) => choice.power_name === powerName
	);
	if ( ! picked ) {
		return next;
	}
	if ( picked.alternate ) {
		next[ String( level ) ] = picked.power_name;
	} else {
		delete next[ String( level ) ];
	}
	return next;
}
