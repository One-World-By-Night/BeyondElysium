/**
 * Pure filtering and custom-entry logic behind a searchable select control.
 */

/**
 * A named section of a pick list.
 */
export interface OptionGroup {
	label: string;
	options: string[];
}

/**
 * Other text an option also answers to, by option: the English name of an option shown in Portuguese.
 */
export type OptionAliases = Readonly< Record< string, string > >;

/**
 * One rendered line of the dropdown: a section heading, or a selectable option.
 */
export type OptionRow =
	{ kind: 'heading'; label: string } | { kind: 'option'; value: string };

/**
 * Filters `options` down to the entries containing `query` as a case-insensitive substring match, in the option or in
 * the alias it carries.
 */
export function filterOptions(
	options: string[],
	query: string,
	aliases: OptionAliases = {}
): string[] {
	const q = query.trim().toLowerCase();
	if ( ! q ) {
		return options;
	}
	return options.filter(
		( option ) =>
			option.toLowerCase().includes( q ) ||
			( aliases[ option ] ?? '' ).toLowerCase().includes( q )
	);
}

/**
 * Determines whether a typed query may be offered as a new custom entry.
 */
export function canUseCustomEntry(
	query: string,
	options: string[],
	allowCustom: boolean,
	aliases: OptionAliases = {}
): boolean {
	if ( ! allowCustom ) {
		return false;
	}
	const trimmed = query.trim();
	if ( ! trimmed ) {
		return false;
	}
	const lower = trimmed.toLowerCase();
	return ! options.some(
		( option ) =>
			option.toLowerCase() === lower ||
			aliases[ option ]?.toLowerCase() === lower
	);
}

/**
 * Determines what a blur (leaving the input) should commit, if anything.
 *
 * @return null when nothing should be committed.
 */
export function resolveBlurCommit(
	query: string,
	options: string[],
	allowCustom: boolean,
	aliases: OptionAliases = {}
): { value: string; isCustom: boolean } | null {
	const trimmed = query.trim();
	const exact =
		options.find(
			( option ) => option.toLowerCase() === trimmed.toLowerCase()
		) ??
		options.find(
			( option ) =>
				aliases[ option ] !== undefined &&
				aliases[ option ].toLowerCase() === trimmed.toLowerCase()
		);
	if ( exact !== undefined ) {
		return { value: exact, isCustom: false };
	}
	if ( canUseCustomEntry( query, options, allowCustom, aliases ) ) {
		return { value: trimmed, isCustom: true };
	}
	return null;
}

/**
 * Lays a grouped option list out as the flat row list the dropdown renders, applying the same query filter to each
 * group's options and dropping a group once nothing in it survives.
 */
export function buildOptionRows(
	groups: OptionGroup[],
	query: string,
	aliases: OptionAliases = {}
): OptionRow[] {
	const rows: OptionRow[] = [];
	for ( const group of groups ) {
		const matching = filterOptions( group.options, query, aliases );
		if ( matching.length === 0 ) {
			continue;
		}
		if ( group.label !== '' ) {
			rows.push( { kind: 'heading', label: group.label } );
		}
		for ( const value of matching ) {
			rows.push( { kind: 'option', value } );
		}
	}
	return rows;
}

/**
 * The next selectable row at or after `from`, moving by `step`.
 */
export function nextSelectableRow(
	rows: OptionRow[],
	from: number,
	step: 1 | -1,
	rowCount: number
): number {
	for ( let i = from; i >= 0 && i < rowCount; i += step ) {
		if ( i >= rows.length || rows[ i ].kind === 'option' ) {
			return i;
		}
	}
	return -1;
}

/**
 * The options on screen for a list scrolled to `scrollTop` with rows `rowHeight` tall and `visibleRows` showing: those
 * rows, two before and two after, without headings.
 */
export function onScreenOptions(
	rows: OptionRow[],
	scrollTop: number,
	rowHeight: number,
	visibleRows: number
): string[] {
	const first = Math.max( 0, Math.floor( scrollTop / rowHeight ) - 2 );
	return rows
		.slice( first, first + visibleRows + 4 )
		.flatMap( ( row ) => ( row.kind === 'option' ? [ row.value ] : [] ) );
}

/**
 * Every option across every group, in order.
 */
export function flattenGroups( groups: OptionGroup[] ): string[] {
	return groups.flatMap( ( group ) => group.options );
}

/**
 * One named group of things to pick from, each with the key it stands for and the label it is offered under.
 */
export interface LabelledGroup {
	label: string;
	items: Array< { key: string; label: string } >;
}

export interface PickList {
	groups: OptionGroup[];
	keyOf: ( label: string ) => string | undefined;
	labelOf: ( key: string ) => string;
}

/**
 * Groups of keyed items as a searchable select's pick list. A label another item already uses is made unique with its
 * key, a group with nothing in it is dropped, and a chosen label maps back to its key.
 */
export function pickList( groups: LabelledGroup[] ): PickList {
	const keyByLabel = new Map< string, string >();
	const labelByKey = new Map< string, string >();
	const optionGroups: OptionGroup[] = [];

	for ( const group of groups ) {
		const options: string[] = [];
		for ( const item of group.items ) {
			let label = item.label;
			if ( keyByLabel.has( label ) ) {
				label = `${ label } [${ item.key }]`;
			}
			keyByLabel.set( label, item.key );
			labelByKey.set( item.key, label );
			options.push( label );
		}
		if ( options.length > 0 ) {
			optionGroups.push( { label: group.label, options } );
		}
	}

	return {
		groups: optionGroups,
		keyOf: ( label ) => keyByLabel.get( label ),
		labelOf: ( key ) => labelByKey.get( key ) ?? '',
	};
}
