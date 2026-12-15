/**
 * A block's `includes`: the other blocks whose entries a read offers beneath the block's own.
 */
import { __, sprintf } from '@wordpress/i18n';

/**
 * The block slugs a definition includes, in its order, each once.
 */
export function includedSlugs( definition: unknown ): string[] {
	const named = ( definition as { includes?: unknown } | null )?.includes;
	if ( ! Array.isArray( named ) ) {
		return [];
	}
	const slugs: string[] = [];
	for ( const slug of named ) {
		if (
			typeof slug === 'string' &&
			slug !== '' &&
			! slugs.includes( slug )
		) {
			slugs.push( slug );
		}
	}
	return slugs;
}

/**
 * The sentence under a block that includes others, naming each by the name the list gives it, else by its slug; null
 * when it includes none.
 */
export function includesNote(
	definition: unknown,
	blocks: ReadonlyArray< { slug: string; name: string } >
): string | null {
	const names = includedSlugs( definition ).map(
		( slug ) =>
			blocks.find( ( block ) => block.slug === slug )?.name ?? slug
	);
	if ( names.length === 0 ) {
		return null;
	}
	return sprintf(
		/* translators: %s: the name of the block, or names joined by commas, whose entries this block also offers */
		__(
			'Also offers every entry of %s, which you edit there.',
			'beyond-elysium'
		),
		names.join( ', ' )
	);
}
