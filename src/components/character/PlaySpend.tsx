/**
 * The Traits and Abilities a player spends at the table on the Play view: a row for each held entry with one dot for every
 * point it holds. A tap on a dot spends one more point tonight, as often as it is tapped; touching and holding a dot (or a
 * right click, or the context-menu key) opens the choice to put one back.
 */
import { useRef } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import {
	canSpend,
	spendKey,
	type SpendGroup,
	type SpendRow,
} from '../../lib/playSpend';

/**
 * How long a dot is held before it counts as a hold, in milliseconds.
 */
const HOLD_MS = 500;

export interface PlaySpendProps {
	groups: SpendGroup[];
	problems: Record< string, string >;
	onSpend: ( row: SpendRow ) => void;
	onMenu: ( row: SpendRow ) => void;
}

function Rows( {
	group,
	problems,
	onSpend,
	onMenu,
}: { group: SpendGroup } & Omit< PlaySpendProps, 'groups' | 'busy' > ) {
	const timer = useRef< number | undefined >( undefined );
	const held = useRef( false );

	const startHold = ( row: SpendRow ) => {
		held.current = false;
		window.clearTimeout( timer.current );
		timer.current = window.setTimeout( () => {
			held.current = true;
			onMenu( row );
		}, HOLD_MS );
	};
	const endHold = () => window.clearTimeout( timer.current );

	return (
		<>
			<h4 className="be-play__spend-title">{ group.title }</h4>
			<ul className="be-play__spend-list">
				{ group.rows.map( ( row ) => {
					const key = spendKey( row );
					return (
						<li className="be-play__spend-row" key={ row.name }>
							<span className="be-play__spend-name">
								{ row.shown }
								{ row.spent > 0 && (
									<span className="be-play__count">
										{ ' ' }
										{ sprintf(
											/* translators: 1: how many points are left tonight, 2: how many the character holds */
											__(
												'%1$d of %2$d left',
												'beyond-elysium'
											),
											row.left,
											row.total
										) }
									</span>
								) }
							</span>
							<span className="be-play__spend-dots">
								{ Array.from(
									{ length: row.total },
									( _unused, index ) => (
										<button
											key={ index }
											type="button"
											className={ `be-play__dot ${
												index < row.left
													? 'is-held'
													: 'is-spent'
											}` }
											aria-disabled={ ! canSpend( row ) }
											aria-haspopup="dialog"
											aria-label={
												canSpend( row )
													? sprintf(
															/* translators: 1: a Trait or Ability, 2: how many points are left tonight, 3: how many the character holds */
															__(
																'%1$s, %2$d of %3$d left. Tap to spend one, touch and hold to put one back.',
																'beyond-elysium'
															),
															row.shown,
															row.left,
															row.total
														)
													: sprintf(
															/* translators: 1: a Trait or Ability, 2: how many the character holds */
															__(
																'%1$s, none of %2$d left. Touch and hold to put one back.',
																'beyond-elysium'
															),
															row.shown,
															row.total
														)
											}
											onPointerDown={ () =>
												startHold( row )
											}
											onPointerUp={ endHold }
											onPointerLeave={ endHold }
											onPointerCancel={ endHold }
											onContextMenu={ ( event ) => {
												event.preventDefault();
												endHold();
												held.current = true;
												onMenu( row );
											} }
											onClick={ () => {
												if ( held.current ) {
													held.current = false;
													return;
												}
												if ( canSpend( row ) ) {
													onSpend( row );
												}
											} }
										/>
									)
								) }
							</span>
							{ problems[ key ] && (
								<p className="be-play__problem" role="alert">
									{ problems[ key ] }
								</p>
							) }
						</li>
					);
				} ) }
			</ul>
		</>
	);
}

export default function PlaySpend( {
	groups,
	problems,
	onSpend,
	onMenu,
}: PlaySpendProps ) {
	const kinds: Array< { kind: SpendGroup[ 'kind' ]; heading: string } > = [
		{ kind: 'trait', heading: __( 'Traits', 'beyond-elysium' ) },
		{ kind: 'ability', heading: __( 'Abilities', 'beyond-elysium' ) },
	];
	return (
		<>
			{ kinds.map( ( { kind, heading } ) => {
				const shown = groups.filter( ( group ) => group.kind === kind );
				if ( shown.length === 0 ) {
					return null;
				}
				return (
					<section
						className="be-play__section be-play__spend"
						key={ kind }
					>
						<h3>{ heading }</h3>
						<p className="be-play__note">
							{ __(
								'Tap a dot to spend a point tonight. Touch and hold to put one back.',
								'beyond-elysium'
							) }
						</p>
						{ shown.map( ( group ) => (
							<Rows
								key={ group.blockSlug }
								group={ group }
								problems={ problems }
								onSpend={ onSpend }
								onMenu={ onMenu }
							/>
						) ) }
					</section>
				);
			} ) }
		</>
	);
}
