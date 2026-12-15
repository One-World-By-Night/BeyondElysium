/**
 * Search/book/type/kind/creature picker over the declared, read-only item catalog - "Add from the book" on Items &
 * Locations and "Start from a book entry" on Propose an Item both open this and hand the chosen entry back to their own
 * caller.
 */
import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import api from '../../api/client';
import { isPortugueseLocale } from '../../lib/localizeName';
import type { CatalogBookRef, CatalogItemEntry } from '../../types/world';
import './BookItemPicker.css';

export interface BookItemPickerProps {
	onPick: ( entry: CatalogItemEntry ) => void;
	onCancel: () => void;
}

const PAGE_SIZE = 100;

/**
 * Filter value for the items that need no creature type.
 */
export const NO_CREATURE_TYPE = 'none';

/**
 * An entry's name in the viewer's language: the Portuguese name when the site is in Portuguese and the entry has one.
 */
export function entryName( entry: CatalogItemEntry ): string {
	return isPortugueseLocale() && entry.name_pt ? entry.name_pt : entry.name;
}

const KIND_LABELS: Record< string, () => string > = {
	Weapon: () => __( 'Weapon', 'beyond-elysium' ),
	Armor: () => __( 'Armor', 'beyond-elysium' ),
	Equipment: () => __( 'Equipment', 'beyond-elysium' ),
	Wonder: () => __( 'Wonder', 'beyond-elysium' ),
	Relic: () => __( 'Relic', 'beyond-elysium' ),
	Talen: () => __( 'Talen', 'beyond-elysium' ),
	Treasure: () => __( 'Treasure', 'beyond-elysium' ),
	Fetish: () => __( 'Fetish', 'beyond-elysium' ),
	'Spirit Charm': () => __( 'Spirit Charm', 'beyond-elysium' ),
};

const CREATURE_LABELS: Record< string, () => string > = {
	Vampire: () => __( 'Vampire', 'beyond-elysium' ),
	Fera: () => __( 'Fera', 'beyond-elysium' ),
	Mage: () => __( 'Mage', 'beyond-elysium' ),
	Changeling: () => __( 'Changeling', 'beyond-elysium' ),
	Wraith: () => __( 'Wraith', 'beyond-elysium' ),
	Hunter: () => __( 'Hunter', 'beyond-elysium' ),
	Mortal: () => __( 'Mortal', 'beyond-elysium' ),
	Mummy: () => __( 'Mummy', 'beyond-elysium' ),
	Demon: () => __( 'Demon', 'beyond-elysium' ),
	'Kuei-jin': () => __( 'Kuei-jin', 'beyond-elysium' ),
};

/**
 * An item kind in the viewer's language; a kind with no label reads as stored.
 */
export function kindLabel( kind: string ): string {
	return KIND_LABELS[ kind ]?.() ?? kind;
}

/**
 * A creature type an item needs, in the viewer's language; one with no label reads as stored.
 */
export function creatureLabel( creature: string ): string {
	return CREATURE_LABELS[ creature ]?.() ?? creature;
}

/**
 * The line under an entry's name: its kind, the tribe or faction it belongs to, and the creature type that needs it.
 */
export function entryDetail( entry: CatalogItemEntry ): string {
	const props = entry.properties;
	const parts = [
		kindLabel( String( props.item_kind ?? '' ) ),
		String( props.affiliation ?? '' ),
	].filter( Boolean );
	const creature = String( props.creature_type ?? '' );
	if ( creature ) {
		parts.push(
			sprintf(
				/* translators: %s: a creature type, such as Vampire or Fera */
				__( 'needs %s', 'beyond-elysium' ),
				creatureLabel( creature )
			)
		);
	}
	return parts.join( ' · ' );
}

export function BookItemPicker( { onPick, onCancel }: BookItemPickerProps ) {
	const [ search, setSearch ] = useState( '' );
	const [ book, setBook ] = useState( '' );
	const [ itemType, setItemType ] = useState( '' );
	const [ itemKind, setItemKind ] = useState( '' );
	const [ creatureType, setCreatureType ] = useState( '' );
	const [ page, setPage ] = useState( 1 );
	const [ items, setItems ] = useState< CatalogItemEntry[] >( [] );
	const [ total, setTotal ] = useState( 0 );
	const [ books, setBooks ] = useState< CatalogBookRef[] >( [] );
	const [ itemTypes, setItemTypes ] = useState< string[] >( [] );
	const [ kinds, setKinds ] = useState< string[] >( [] );
	const [ creatureTypes, setCreatureTypes ] = useState< string[] >( [] );
	const [ loading, setLoading ] = useState( true );
	const [ error, setError ] = useState< string | null >( null );

	useEffect( () => {
		setPage( 1 );
	}, [ search, book, itemType, itemKind, creatureType ] );

	useEffect( () => {
		let cancelled = false;
		setLoading( true );
		setError( null );
		api.itemsCatalog
			.list( {
				search,
				book,
				itemType,
				itemKind,
				creatureType,
				page,
				perPage: PAGE_SIZE,
			} )
			.then( ( result ) => {
				if ( cancelled ) {
					return;
				}
				setItems( ( previous ) =>
					page > 1 ? [ ...previous, ...result.items ] : result.items
				);
				setTotal( result.total );
				setBooks( result.books );
				setItemTypes( result.item_types );
				setKinds( result.kinds );
				setCreatureTypes( result.creature_types );
			} )
			.catch( () => {
				if ( ! cancelled ) {
					setError(
						__(
							'Failed to load the book catalog. Try again.',
							'beyond-elysium'
						)
					);
				}
			} )
			.finally( () => {
				if ( ! cancelled ) {
					setLoading( false );
				}
			} );
		return () => {
			cancelled = true;
		};
	}, [ search, book, itemType, itemKind, creatureType, page ] );

	return (
		<div className="be-book-item-picker">
			<div className="be-book-item-picker__filters">
				<input
					type="search"
					placeholder={ __( 'Search by name…', 'beyond-elysium' ) }
					value={ search }
					onChange={ ( e ) => setSearch( e.target.value ) }
				/>
				<select
					aria-label={ __( 'Item kind', 'beyond-elysium' ) }
					value={ itemKind }
					onChange={ ( e ) => setItemKind( e.target.value ) }
				>
					<option value="">
						{ __( 'All kinds', 'beyond-elysium' ) }
					</option>
					{ kinds.map( ( k ) => (
						<option key={ k } value={ k }>
							{ kindLabel( k ) }
						</option>
					) ) }
				</select>
				<select
					aria-label={ __( 'Creature type', 'beyond-elysium' ) }
					value={ creatureType }
					onChange={ ( e ) => setCreatureType( e.target.value ) }
				>
					<option value="">
						{ __( 'Any creature type', 'beyond-elysium' ) }
					</option>
					<option value={ NO_CREATURE_TYPE }>
						{ __( 'Needs no creature type', 'beyond-elysium' ) }
					</option>
					{ creatureTypes.map( ( c ) => (
						<option key={ c } value={ c }>
							{ sprintf(
								/* translators: %s: a creature type, such as Vampire or Fera */
								__( 'Needs %s', 'beyond-elysium' ),
								creatureLabel( c )
							) }
						</option>
					) ) }
				</select>
				<select
					aria-label={ __( 'Book', 'beyond-elysium' ) }
					value={ book }
					onChange={ ( e ) => setBook( e.target.value ) }
				>
					<option value="">
						{ __( 'All books', 'beyond-elysium' ) }
					</option>
					{ books.map( ( b ) => (
						<option key={ b.slug } value={ b.slug }>
							{ b.name }
						</option>
					) ) }
				</select>
				<select
					aria-label={ __( 'Type', 'beyond-elysium' ) }
					value={ itemType }
					onChange={ ( e ) => setItemType( e.target.value ) }
				>
					<option value="">
						{ __( 'All types', 'beyond-elysium' ) }
					</option>
					{ itemTypes.map( ( t ) => (
						<option key={ t } value={ t }>
							{ t }
						</option>
					) ) }
				</select>
			</div>

			{ error && (
				<p className="be-book-item-picker__error" role="alert">
					{ error }
				</p>
			) }

			{ loading && page === 1 ? (
				<p>{ __( 'Loading…', 'beyond-elysium' ) }</p>
			) : error ? null : items.length === 0 ? (
				<p>{ __( 'No matching items.', 'beyond-elysium' ) }</p>
			) : (
				<>
					<ul className="be-book-item-picker__list">
						{ items.map( ( item ) => (
							<li key={ item.book_ref }>
								<div className="be-book-item-picker__row">
									<span className="be-book-item-picker__name">
										{ entryName( item ) }
										<span className="be-book-item-picker__detail">
											{ entryDetail( item ) }
										</span>
									</span>
									<span className="be-book-item-picker__book">
										{ item.source?.book ?? item.book }
									</span>
									<button
										type="button"
										onClick={ () => onPick( item ) }
									>
										{ __( 'Use this', 'beyond-elysium' ) }
									</button>
								</div>
							</li>
						) ) }
					</ul>
					<p className="be-book-item-picker__count">
						{ sprintf(
							/* translators: 1: items shown, 2: items that match */
							__( 'Showing %1$d of %2$d', 'beyond-elysium' ),
							items.length,
							total
						) }
					</p>
					{ items.length < total && (
						<button
							type="button"
							disabled={ loading }
							onClick={ () => setPage( page + 1 ) }
						>
							{ __( 'Show more', 'beyond-elysium' ) }
						</button>
					) }
				</>
			) }

			<button type="button" onClick={ onCancel }>
				{ __( 'Cancel', 'beyond-elysium' ) }
			</button>
		</div>
	);
}

export default BookItemPicker;
