/**
 * The pick list a trait list's Add pop-up offers: each catalog item under the name the viewer reads, grouped as the
 * catalog groups it, and mapped back to the English name the sheet stores.
 */
import { groupCatalogItems, type GroupableItem } from './catalogGroups';
import type { OptionAliases, OptionGroup } from './searchableSelect';

/**
 * Only the fields the pick list reads.
 */
export interface PickableItem extends GroupableItem {
	name_pt?: string | null;
}

export interface ItemPickList {
	/**
	 * Sections of offered names; empty when the catalog groups nothing.
	 */
	groups: OptionGroup[];
	/**
	 * Every offered name in catalog order, for a list that groups nothing.
	 */
	options: string[];
	/**
	 * Each offered name that differs from its English name, with that English name, so a search finds either.
	 */
	aliases: OptionAliases;
	/**
	 * The name to hold for a chosen or typed value: the English name for an offered item, the typed text for a custom
	 * entry.
	 */
	nameFor: ( value: string, isCustom: boolean ) => string;
	/**
	 * The offered name for a held name; the held name itself when it is not a catalog item.
	 */
	labelFor: ( name: string ) => string;
}

/**
 * Offers each item under its Portuguese name on a Portuguese site where it has one, and under its English name
 * otherwise. Two items that would share a name are told apart by the English name in brackets.
 */
export function itemPickList(
	items: PickableItem[],
	preferred: string[],
	portuguese: boolean
): ItemPickList {
	const nameByLabel = new Map< string, string >();
	const labelByName = new Map< string, string >();
	const aliases: Record< string, string > = {};

	for ( const item of items ) {
		let label = portuguese && item.name_pt ? item.name_pt : item.name;
		if ( nameByLabel.has( label ) ) {
			label = `${ label } [${ item.name }]`;
		}
		nameByLabel.set( label, item.name );
		labelByName.set( item.name, label );
		if ( label !== item.name ) {
			aliases[ label ] = item.name;
		}
	}

	const labelFor = ( name: string ) => labelByName.get( name ) ?? name;

	return {
		groups: groupCatalogItems( items, preferred ).map( ( group ) => ( {
			label: group.label,
			options: group.options.map( labelFor ),
		} ) ),
		options: items.map( ( item ) => labelFor( item.name ) ),
		aliases,
		nameFor: ( value, isCustom ) =>
			isCustom ? value : ( nameByLabel.get( value ) ?? value ),
		labelFor,
	};
}
