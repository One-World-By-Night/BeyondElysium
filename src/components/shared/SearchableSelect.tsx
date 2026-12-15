/**
 * Searchable combobox input.
 */
import {
	createPortal,
	useEffect,
	useId,
	useMemo,
	useRef,
	useState,
} from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import type { KeyboardEvent } from 'react';
import {
	buildOptionRows,
	canUseCustomEntry,
	flattenGroups,
	nextSelectableRow,
	onScreenOptions,
	resolveBlurCommit,
	type OptionAliases,
	type OptionGroup,
} from '../../lib/searchableSelect';
import './SearchableSelect.css';
import { listBoxStyle } from '../../lib/searchableSelectLayout';

interface SearchableSelectCommonProps {
	value: string;
	/**
	 * Called with the committed value and whether it came from the custom-entry row.
	 */
	onChange: ( value: string, isCustom: boolean ) => void;
	allowCustom?: boolean;
	placeholder?: string;
	disabled?: boolean;
	/**
	 * Accessible name for the input.
	 */
	ariaLabel?: string;
	/**
	 * Lets an external <label htmlFor> target this component's internal <input>.
	 */
	id?: string;
	/**
	 * Text shown at the right of an option's row, or null for none. A picker with no `hint` shows names alone.
	 */
	hint?: ( value: string ) => string | null;
	/**
	 * Called with the options on screen once the list has settled, each time the open list scrolls or filters.
	 */
	onVisibleOptions?: ( values: string[] ) => void;
	/**
	 * Other text an option answers to when typed, by option: the English name of an option shown in Portuguese.
	 */
	aliases?: OptionAliases;
}

/**
 * Exactly one of `options` or `groups`, enforced by the union.
 */
export type SearchableSelectProps = SearchableSelectCommonProps &
	(
		| { options: string[]; groups?: never }
		| { groups: OptionGroup[]; options?: never }
	);

/**
 * Above this many filtered options, only a scroll window of rows is rendered.
 */
const VIRTUALIZE_THRESHOLD = 200;
/**
 * The row height used until the first real option is measured.
 */
const FALLBACK_ROW_HEIGHT = 28;
const VISIBLE_ROWS = 10;
/**
 * How long the open list stays still before `onVisibleOptions` reports what is on screen.
 */
const VISIBLE_SETTLE_MS = 150;

/**
 * Renders a text input with a filtered dropdown listbox, wired up with ARIA combobox semantics.
 */
export function SearchableSelect( {
	options,
	groups,
	value,
	onChange,
	allowCustom,
	placeholder,
	disabled,
	ariaLabel,
	id,
	hint,
	onVisibleOptions,
	aliases,
}: SearchableSelectProps ) {
	const [ query, setQuery ] = useState( value );
	const [ open, setOpen ] = useState( false );
	const [ highlighted, setHighlighted ] = useState( 0 );
	const [ scrollTop, setScrollTop ] = useState( 0 );
	const [ rowHeight, setRowHeight ] = useState( FALLBACK_ROW_HEIGHT );
	const [ listRect, setListRect ] = useState< {
		top: number;
		left: number;
		width: number;
		openUpward: boolean;
	} | null >( null );
	const listRef = useRef< HTMLUListElement >( null );
	const inputRef = useRef< HTMLInputElement >( null );
	const measuredOptionRef = useRef< HTMLLIElement | null >( null );
	// The listbox id: useId()'s output with every ":" removed.
	const listboxId = useId().replace( /:/g, '' );
	const optionId = ( index: number ) => `${ listboxId }-option-${ index }`;

	// Portaled to document.body.
	useEffect( () => {
		if ( ! open ) {
			return;
		}
		const reposition = () => {
			const rect = inputRef.current?.getBoundingClientRect();
			if ( ! rect ) {
				return;
			}
			const spaceBelow = window.innerHeight - rect.bottom;
			const openUpward = spaceBelow < 200 && rect.top > spaceBelow;
			setListRect( {
				top: openUpward ? rect.top : rect.bottom,
				left: rect.left,
				width: rect.width,
				openUpward,
			} );
		};
		reposition();
		window.addEventListener( 'scroll', reposition, true );
		window.addEventListener( 'resize', reposition );
		return () => {
			window.removeEventListener( 'scroll', reposition, true );
			window.removeEventListener( 'resize', reposition );
		};
	}, [ open ] );

	// Measures the real rendered row height once an option exists.
	const measureFirstOption = ( el: HTMLLIElement | null ) => {
		measuredOptionRef.current = el;
		if ( el ) {
			const height = el.getBoundingClientRect().height;
			if ( height > 0 && height !== rowHeight ) {
				setRowHeight( height );
			}
		}
	};

	// One list whether the caller grouped or not: an ungrouped caller is simply a single group with no heading.
	const sections = useMemo(
		() => groups ?? [ { label: '', options: options ?? [] } ],
		[ groups, options ]
	);
	const allOptions = useMemo( () => flattenGroups( sections ), [ sections ] );
	const rows = useMemo(
		() => buildOptionRows( sections, query, aliases ),
		[ sections, query, aliases ]
	);
	const showCustomRow = useMemo(
		() =>
			canUseCustomEntry(
				query,
				allOptions,
				allowCustom ?? false,
				aliases
			),
		[ query, allOptions, allowCustom, aliases ]
	);

	// The custom row, when shown, is appended after every section as a navigable row.
	const rowCount = rows.length + ( showCustomRow ? 1 : 0 );

	// Row 0 can be a heading, and re-filtering can turn the highlighted row into one.
	useEffect( () => {
		const current = rows[ highlighted ];
		if (
			highlighted < rowCount &&
			( ! current || current.kind === 'option' )
		) {
			return;
		}
		const next = nextSelectableRow( rows, 0, 1, rowCount );
		setHighlighted( next === -1 ? 0 : next );
	}, [ rows, rowCount, highlighted ] );

	/**
	 * Commits the option (or the custom-entry row) at `index`: updates the input text, calls `onChange` with the
	 * resulting value and whether it was a custom entry, and closes the dropdown.
	 */
	const selectIndex = ( index: number ) => {
		if ( index === rows.length && showCustomRow ) {
			onChange( query.trim(), true );
			setQuery( query.trim() );
		} else {
			const row = rows[ index ];
			// A heading is a label, not a choice.
			if ( ! row || row.kind !== 'option' ) {
				return;
			}
			onChange( row.value, false );
			setQuery( row.value );
		}
		setOpen( false );
	};

	/**
	 * Keyboard handler for the input: ArrowDown/ArrowUp open the dropdown if closed, or move the highlighted row while
	 * open (clamped to the row count).
	 */
	const onKeyDown = ( e: KeyboardEvent< HTMLInputElement > ) => {
		if ( ! open && ( e.key === 'ArrowDown' || e.key === 'ArrowUp' ) ) {
			setOpen( true );
			return;
		}
		if ( ! open ) {
			return;
		}

		if ( e.key === 'ArrowDown' ) {
			e.preventDefault();
			setHighlighted( ( i ) => {
				const next = nextSelectableRow( rows, i + 1, 1, rowCount );
				return next === -1 ? i : next;
			} );
		} else if ( e.key === 'ArrowUp' ) {
			e.preventDefault();
			setHighlighted( ( i ) => {
				const prev = nextSelectableRow( rows, i - 1, -1, rowCount );
				return prev === -1 ? i : prev;
			} );
		} else if ( e.key === 'Enter' ) {
			e.preventDefault();
			selectIndex( highlighted );
		} else if ( e.key === 'Escape' ) {
			setOpen( false );
		}
	};

	// Virtualization measures one row height and multiplies.
	const virtualized = rows.length > VIRTUALIZE_THRESHOLD;
	const listHeight = rowHeight * VISIBLE_ROWS;
	const firstVisible = virtualized
		? Math.max( 0, Math.floor( scrollTop / rowHeight ) - 2 )
		: 0;
	const lastVisible = virtualized
		? Math.min( rows.length, firstVisible + VISIBLE_ROWS + 4 )
		: rows.length;
	const visibleRows = virtualized
		? rows.slice( firstVisible, lastVisible )
		: rows;

	// The options on screen, named whether or not the list renders every row.
	const onScreenKey = onScreenOptions(
		rows,
		scrollTop,
		rowHeight,
		VISIBLE_ROWS
	).join( '\u0000' );
	const visibleCallback = useRef( onVisibleOptions );
	visibleCallback.current = onVisibleOptions;
	useEffect( () => {
		if ( ! open || ! visibleCallback.current || onScreenKey === '' ) {
			return undefined;
		}
		const timer = window.setTimeout(
			() => visibleCallback.current?.( onScreenKey.split( '\u0000' ) ),
			VISIBLE_SETTLE_MS
		);
		return () => window.clearTimeout( timer );
	}, [ open, onScreenKey ] );

	const dropdown = open && rowCount > 0 && listRect && (
		<ul
			className="be-searchable-select__list be-searchable-select__list--portaled"
			data-no-translation=""
			ref={ listRef }
			id={ listboxId }
			role="listbox"
			style={ listBoxStyle(
				listRect,
				window.innerHeight,
				virtualized,
				listHeight
			) }
			onScroll={ ( e ) =>
				setScrollTop( ( e.target as HTMLUListElement ).scrollTop )
			}
		>
			{ virtualized && (
				<li style={ { height: firstVisible * rowHeight } } />
			) }
			{ ( () => {
				// The height probe has to land on a real option.
				let probed = false;
				return visibleRows.map( ( row, i ) => {
					const index = virtualized ? firstVisible + i : i;
					if ( row.kind === 'heading' ) {
						return (
							<li
								key={ `heading-${ index }` }
								// `presentation`, not `group` or `option`: this row is a label inside a listbox.
								role="presentation"
								className="be-searchable-select__group"
								style={
									virtualized
										? { height: rowHeight }
										: undefined
								}
							>
								{ row.label }
							</li>
						);
					}
					const isProbe = ! probed;
					probed = true;
					return (
						<li
							key={ `option-${ index }` }
							id={ optionId( index ) }
							ref={ isProbe ? measureFirstOption : undefined }
							role="option"
							aria-selected={ index === highlighted }
							className={
								'be-searchable-select__option' +
								( hint
									? ' be-searchable-select__option--hinted'
									: '' ) +
								( index === highlighted
									? ' be-searchable-select__option--highlighted'
									: '' )
							}
							onMouseDown={ () => selectIndex( index ) }
						>
							{ hint ? (
								<>
									<span className="be-searchable-select__name">
										{ row.value }
									</span>
									{ hint( row.value ) && (
										<span className="be-searchable-select__hint">
											{ hint( row.value ) }
										</span>
									) }
								</>
							) : (
								row.value
							) }
						</li>
					);
				} );
			} )() }
			{ virtualized && (
				<li
					style={ {
						height: ( rows.length - lastVisible ) * rowHeight,
					} }
				/>
			) }
			{ showCustomRow && (
				<li
					id={ optionId( rows.length ) }
					role="option"
					aria-selected={ rows.length === highlighted }
					className={
						'be-searchable-select__option be-searchable-select__option--custom' +
						( rows.length === highlighted
							? ' be-searchable-select__option--highlighted'
							: '' )
					}
					onMouseDown={ () => selectIndex( rows.length ) }
				>
					{ sprintf(
						/* translators: %1$s: the free-text value typed, offered as a custom option */
						__( 'Use "%1$s" (custom)', 'beyond-elysium' ),
						query.trim()
					) }
				</li>
			) }
		</ul>
	);

	return (
		<div className="be-searchable-select">
			<input
				type="text"
				id={ id }
				ref={ inputRef }
				className="be-searchable-select__input"
				value={ query }
				placeholder={ placeholder }
				disabled={ disabled }
				role="combobox"
				aria-expanded={ open && rowCount > 0 }
				aria-controls={ listboxId }
				aria-autocomplete="list"
				aria-activedescendant={
					open && rowCount > 0 ? optionId( highlighted ) : undefined
				}
				aria-label={ ariaLabel ?? placeholder }
				autoComplete="off"
				onFocus={ () => setOpen( true ) }
				onClick={ () => setOpen( true ) }
				onBlur={ () => {
					// Commits a typed value on blur even when no dropdown row was explicitly picked.
					const commit = resolveBlurCommit(
						query,
						allOptions,
						allowCustom ?? false,
						aliases
					);
					if ( commit ) {
						onChange( commit.value, commit.isCustom );
					}
					window.setTimeout( () => setOpen( false ), 150 );
				} }
				onChange={ ( e ) => {
					setQuery( e.target.value );
					setHighlighted( 0 );
					setOpen( true );
				} }
				onKeyDown={ onKeyDown }
			/>
			{ dropdown && createPortal( dropdown, document.body ) }
		</div>
	);
}

export default SearchableSelect;
