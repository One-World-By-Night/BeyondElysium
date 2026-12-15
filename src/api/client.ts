/**
 * REST API client for the Beyond Elysium plugin.
 */
import apiFetch from '@wordpress/api-fetch';
import type {
	Game,
	ChronicleContentCounts,
	MyGame,
	MyCapabilities,
	SchemaBlock,
	CreatureStack,
	StackDefinition,
	CreationRules,
	ResolvedStack,
	CreateGameRequest,
	UpdateGameRequest,
	UpdateChronicleSetupRequest,
	CatalogCorrection,
	CatalogCorrections,
	CorrectionPathStep,
	CatalogVariantBase,
	VariantUnmatched,
	CreateSchemaBlockRequest,
	UpdateSchemaBlockRequest,
	GameCollectionParams,
	SchemaBlockCollectionParams,
	CreatureStackCollectionParams,
	TemplateResolveResponse,
	Template,
	CreateTemplateRequest,
	UpdateTemplateRequest,
	GameMember,
	GameMemberLogEntry,
	GameMemberRole,
	ChroniclePlayerList,
	ChroniclePlayerResult,
	FormerNote,
	PlayerNote,
	CharacterLinkResult,
	PlayerInvite,
	PlayerInviteResult,
	AuthorizationSettings,
	GameStats,
	PlayerWithoutActiveCharacter,
	SetupStatus,
	DemoStatus,
	JoinableChronicle,
	MyJoinRequest,
	ChronicleJoinRequest,
	BotConnectionStatus,
	BotConnectCode,
	DiscordLinkPreview,
	DiscordLink,
} from '../types';
import type {
	Character,
	CharacterChange,
	CharacterSnapshot,
	CreateCharacterRequest,
	UpdateCharacterRequest,
	ChangeRequest,
	ChangeReviewRequest,
	ChangeEditRequest,
	SectionChoice,
	BulkXPRequest,
	BulkXPResponse,
	XpApplyRequest,
	XpApplyResponse,
	BulkPoolResetRequest,
	BulkPoolResetResponse,
	BulkStatusRequest,
	BulkStatusResponse,
	CharacterCollectionParams,
	ChangeCollectionParams,
	SnapshotCollectionParams,
	PreviewChangesResponse,
	QueueCollectionParams,
	QueueChange,
	MyChangeAcrossGames,
	BatchApproveResponse,
	SubmitSetResponse,
	UndoSetResponse,
	WithdrawSetResponse,
	SheetStyle,
	SheetStyleInput,
	WpUserSummary,
	ExportCharacterOptions,
	ExportCharacterResponse,
	PointAudit,
	CreationTally,
	NpcProfile,
	CharacterProfile,
	UpdateNpcProfileRequest,
} from '../types/character';
import type {
	Plot,
	PlotEntry,
	Connection,
	CreatePlotRequest,
	UpdatePlotRequest,
	PlotCollectionParams,
	MyPlotsResponse,
	CreateEntryRequest,
	CreateConnectionRequest,
	UpdateConnectionRequest,
	AllocateActionsResponse,
	GenerateRumorsResponse,
	EntityType,
	EntryAudienceValue,
	CharacterOption,
} from '../types/plot';
import type { Attachment, AttachmentEntityType } from '../types/attachment';
import type {
	CoordinatorOffice,
	CoordinatorRequest,
	CoordinatorSendBody,
	CoordinatorSendResponse,
	CoordinatorStatus,
	PendingPick,
	ToolkitCharacter,
	ToolkitRule,
} from '../types/coordinator';
import type {
	GameSession,
	SessionAttendance,
	CreateSessionRequest,
	UpdateSessionRequest,
	RecordAttendanceRequest,
	AwardAttendanceXpResponse,
	SessionSettings,
	SessionSettingsResponse,
	AfterGameReport,
	AfterGameReportRequest,
	AwardReportXpResponse,
	SpotlightRow,
} from '../types/session';
import type {
	ReleaseBatch,
	CreateReleaseBatchRequest,
	UpdateReleaseBatchRequest,
	ReleaseBatchItems,
	ReleaseNowSingleRequest,
} from '../types/releaseBatch';
import type { DowntimeQueueRow } from '../types/downtime';
import type { NoticeList, NoticeSettings } from '../lib/notices';
import type { PlayerHomeData, StorytellerHomeData } from '../types/home';
import type {
	CompendiumEntries,
	CompendiumHit,
	CompendiumSections,
	CompendiumType,
} from '../types/compendium';
import type {
	StaffQueue,
	StaffMember,
	StaffQueueCastingRow,
} from '../types/staffQueue';
import type {
	StaffGrantArea,
	StaffGrantsResponse,
	StaffGrantsSaved,
} from '../types/staffGrants';
import type {
	CatalogEntryFlag,
	CatalogEntry,
	CatalogListing,
	CatalogSectionsResponse,
} from '../types/catalog';
import type {
	NpcCasting,
	CreateNpcCastingRequest,
	UpdateNpcCastingRequest,
	EligibleMember,
	CastingBriefDocument,
} from '../types/npcCasting';
import type {
	Secret,
	SecretEntityType,
	CreateSecretRequest,
	UpdateSecretRequest,
	SecretReveal,
	CreateSecretRevealRequest,
	MySecretsResponse,
	LogKnowledgeRequest,
	PassSecretRequest,
	SecretPerson,
} from '../types/secret';
import type {
	Faction,
	FactionRequest,
	FactionMember,
	FactionMemberCandidate,
	Position,
	PositionRequest,
	PositionHistoryRow,
	PositionPresets,
} from '../types/faction';
import type {
	AprSettings,
	AprSettingsRequest,
	AprBackgroundOption,
	SpendableBackground,
	BackgroundUse,
	RecordBackgroundUseRequest,
	UpdateBackgroundUseRequest,
} from '../types/apr';
import type {
	QueryField,
	QueryResultCharacter,
	RunQueryRequest,
	RunStatisticsRequest,
	StatisticsResult,
	SavedQuery,
	SaveQueryRequest,
} from '../types/query';
import type {
	WorldObject,
	CreateWorldObjectRequest,
	UpdateWorldObjectRequest,
	WorldObjectCollectionParams,
	CopyForCharacterRequest,
	ItemEvent,
	TransferItemRequest,
	UseItemRequest,
	Boon,
	CreateBoonRequest,
	BoonLedgerParams,
	LocationLink,
	LocationLinkLabel,
	CatalogItemPage,
} from '../types/world';
import type {
	ImportPreview,
	ImportCommitResult,
	ImportResolutions,
	GameImportPreview,
	GameImportTarget,
	GameImportCommitResult,
} from '../types/import';
import type { VerifyResponse } from '../types/verify';
import type { WoundType, Wounds } from '../lib/play';
import type {
	MailLogEntry,
	MailLogOptions,
	MailLogParams,
} from '../types/mailLog';
import type {
	Transfer,
	InitiateTransferResponse,
	TransferReview,
	TransferAcceptResult,
} from '../types/transfer';
import type {
	Submission,
	SubmissionPreviewResponse,
	SubmissionReview,
	SubmissionAcceptResult,
	SubmissionVerification,
} from '../types/submission';

const BASE = '/be/v1';

/**
 * Converts a plain params object into a URL query string.
 */
function toQuery( params: Record< string, unknown > ): string {
	const parts: string[] = [];
	for ( const [ key, val ] of Object.entries( params ) ) {
		if ( val !== undefined && val !== null && val !== '' ) {
			parts.push(
				`${ encodeURIComponent( key ) }=${ encodeURIComponent(
					String( val )
				) }`
			);
		}
	}
	return parts.length ? '?' + parts.join( '&' ) : '';
}

/**
 * Fetches one page of a list route along with its totals.
 */
async function fetchPage< T >( options: {
	path: string;
	method?: string;
	data?: unknown;
} ): Promise< { items: T[]; total: number; totalPages: number } > {
	let response: Response;
	try {
		response = await apiFetch( { ...options, parse: false } );
	} catch ( error: unknown ) {
		if (
			error !== null &&
			typeof error === 'object' &&
			typeof ( error as Response ).json === 'function'
		) {
			const body = await ( error as Response )
				.json()
				.catch( () => undefined );
			throw body ?? error;
		}
		throw error;
	}
	const items = ( await response.json() ) as T[];
	return {
		items,
		total: parseInt( response.headers.get( 'X-WP-Total' ) ?? '0', 10 ),
		totalPages: parseInt(
			response.headers.get( 'X-WP-TotalPages' ) ?? '0',
			10
		),
	};
}

// ---------------------------------------------------------------------------
// Games
// ---------------------------------------------------------------------------

/**
 * REST client for the games (chronicles) collection: listing, fetching, creating, updating, and deleting a chronicle.
 */
export const games = {
	/**
	 * Fetches the list of games matching the given filters.
	 */
	list: ( params: GameCollectionParams = {} ): Promise< Game[] > =>
		apiFetch( {
			path: `${ BASE }/games${ toQuery(
				params as Record< string, unknown >
			) }`,
		} ),

	/**
	 * Fetches a single game by its slug.
	 */
	get: ( slug: string ): Promise< Game > =>
		apiFetch( { path: `${ BASE }/games/${ slug }` } ),

	/**
	 * Creates a new game/chronicle from the given request body.
	 */
	create: ( data: CreateGameRequest ): Promise< Game > =>
		apiFetch( { path: `${ BASE }/games`, method: 'POST', data } ),

	/**
	 * Updates an existing game identified by slug with the given partial request body.
	 */
	update: ( slug: string, data: UpdateGameRequest ): Promise< Game > =>
		apiFetch( { path: `${ BASE }/games/${ slug }`, method: 'PUT', data } ),

	/**
	 * Saves the three Chronicle Setup settings an HST may set for their own chronicle: creature types, sub-faction
	 * restrictions, and new-character approval.
	 */
	updateChronicleSetup: (
		gameSlug: string,
		data: UpdateChronicleSetupRequest
	): Promise< Game > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/chronicle-setup`,
			method: 'PUT',
			data,
		} ),

	/**
	 * Counts everything deleting a chronicle would delete with it.
	 */
	contentCounts: ( slug: string ): Promise< ChronicleContentCounts > =>
		apiFetch( { path: `${ BASE }/games/${ slug }/content` } ),

	/**
	 * Whether a chronicle is a demo, its cadence, and when it next resets.
	 */
	demoStatus: ( gameSlug: string ): Promise< DemoStatus > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/demo` } ),

	/**
	 * Resets a demo chronicle to its declared content now.
	 */
	resetDemo: ( slug: string ): Promise< { reset: boolean } > =>
		apiFetch( {
			path: `${ BASE }/games/${ slug }/demo/reset`,
			method: 'POST',
		} ),

	/**
	 * Deletes a game/chronicle by slug.
	 */
	delete: ( slug: string, withContent = false ): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/games/${ slug }${
				withContent ? '?with_content=1' : ''
			}`,
			method: 'DELETE',
		} ),

	/**
	 * Fetches every chronicle the current user actually holds a real membership row in, each with the role they hold
	 * there.
	 */
	mine: (): Promise< MyGame[] > => apiFetch( { path: `${ BASE }/my/games` } ),

	/**
	 * Fetches what the current user can actually do in one specific chronicle, resolved per chronicle.
	 */
	myCapabilities: (
		slug: string
	): Promise< { capabilities: MyCapabilities; accent_color: string } > =>
		apiFetch( { path: `${ BASE }/${ slug }/my/capabilities` } ),

	/**
	 * Fetches the site-wide brand accent default and whether the app layout is on.
	 */
	getBranding: (): Promise< Branding > =>
		apiFetch( { path: `${ BASE }/branding` } ),

	/**
	 * Sets the site-wide brand accent default.
	 */
	updateBranding: ( accentColor: string ): Promise< Branding > =>
		apiFetch( {
			path: `${ BASE }/branding`,
			method: 'PUT',
			data: { accent_color: accentColor },
		} ),

	/**
	 * Turns Beyond Elysium's own layout on My Chronicle and the Storyteller Toolkit on or off for the site.
	 */
	updateAppLayout: ( on: boolean ): Promise< Branding > =>
		apiFetch( {
			path: `${ BASE }/branding`,
			method: 'PUT',
			data: { app_layout: on },
		} ),
};

/**
 * The site's branding: the accent default and whether the app layout is on.
 */
export interface Branding {
	accent_color: string;
	app_layout: boolean;
}

// ---------------------------------------------------------------------------
// Schema Blocks
// ---------------------------------------------------------------------------

/**
 * REST client for the schema blocks collection: the reusable sheet-section definitions (trait lists, tiered powers,
 * resource pools, identity fields) that creature stacks are built from.
 */
export const schemaBlocks = {
	/**
	 * Fetches the list of schema blocks matching the given filters.
	 */
	list: (
		params: SchemaBlockCollectionParams = {}
	): Promise< SchemaBlock[] > =>
		apiFetch( {
			path: `${ BASE }/schema-blocks${ toQuery(
				params as Record< string, unknown >
			) }`,
		} ),

	/**
	 * Same collection as list(), with its totals.
	 */
	listPaginated: (
		params: SchemaBlockCollectionParams = {}
	): Promise< { items: SchemaBlock[]; total: number; totalPages: number } > =>
		fetchPage< SchemaBlock >( {
			path: `${ BASE }/schema-blocks${ toQuery(
				params as Record< string, unknown >
			) }`,
		} ),

	/**
	 * Fetches a single schema block by slug; with `own`, its own entries alone, without those of the blocks it includes.
	 */
	get: (
		slug: string,
		gameSlug?: string,
		own = false
	): Promise< SchemaBlock > =>
		apiFetch( {
			path: `${ BASE }/schema-blocks/${ slug }${ toQuery( {
				game_slug: gameSlug || undefined,
				own: own || undefined,
			} ) }`,
		} ),

	/**
	 * Creates a chronicle's own schema block from the given request body. slug, name, and section_type identify and
	 * classify it.
	 */
	create: (
		data: CreateSchemaBlockRequest,
		gameSlug: string
	): Promise< SchemaBlock > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/schema-blocks`,
			method: 'POST',
			data,
		} ),

	/**
	 * Updates a chronicle's schema block by slug: its own, or its copy of the book's. With `own`, the block comes back
	 * with its own entries alone.
	 */
	update: (
		slug: string,
		data: UpdateSchemaBlockRequest,
		gameSlug: string,
		own = false
	): Promise< SchemaBlock > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/schema-blocks/${ slug }${ toQuery( {
				own: own || undefined,
			} ) }`,
			method: 'PUT',
			data,
		} ),

	/**
	 * Deletes a chronicle's own schema block by slug.
	 */
	delete: ( slug: string, gameSlug: string ): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/schema-blocks/${ slug }`,
			method: 'DELETE',
		} ),
};

// ---------------------------------------------------------------------------
// Creature Stacks
// ---------------------------------------------------------------------------

/**
 * REST client for the creature stacks collection: the creature types (Vampire, Werewolf, and so on) that define which
 * schema blocks make up a character sheet.
 */
export const creatureStacks = {
	/**
	 * Fetches the list of creature stacks matching the given filters.
	 */
	list: (
		params: CreatureStackCollectionParams = {}
	): Promise< CreatureStack[] > =>
		apiFetch( {
			path: `${ BASE }/creature-stacks${ toQuery(
				params as Record< string, unknown >
			) }`,
		} ),

	/**
	 * Fetches a single creature stack by slug, without resolving its referenced schema blocks.
	 */
	get: ( slug: string ): Promise< CreatureStack > =>
		apiFetch( { path: `${ BASE }/creature-stacks/${ slug }` } ),

	/**
	 * Fetches a creature stack together with the real SchemaBlock record for every block its sections reference.
	 * `characterId` adds the blocks that character holds beyond the stack's own sections, on a creature type that
	 * allows any block.
	 */
	resolve: (
		slug: string,
		gameSlug?: string,
		forCreation?: boolean,
		characterId?: number
	): Promise< ResolvedStack > =>
		apiFetch( {
			path: `${ BASE }/creature-stacks/${ slug }?resolve=true${
				gameSlug ? `&game_slug=${ encodeURIComponent( gameSlug ) }` : ''
			}${ forCreation ? '&for_creation=true' : '' }${
				characterId ? `&character_id=${ characterId }` : ''
			}`,
		} ),

	/**
	 * Creates a chronicle's own brand-new creature type: a slug, name and at least one section, built from nothing
	 * rather than a layer over one the book declares.
	 */
	create: (
		gameSlug: string,
		data: {
			slug: string;
			name: string;
			game_line?: string;
			sections: Array< {
				block_slug: string;
				label?: string;
				display_order?: number;
				required?: boolean;
			} >;
			creation_rules?: CreationRules;
		}
	): Promise< CreatureStack > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/creature-stacks`,
			method: 'POST',
			data,
		} ),

	/**
	 * Saves a chronicle's own layer over one of the book's creature types: its creation_rules and/or
	 * stack_definition.
	 */
	update: (
		slug: string,
		data: {
			stack_definition?: StackDefinition;
			creation_rules?: CreationRules;
		},
		gameSlug: string
	): Promise< CreatureStack > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/creature-stacks/${ slug }`,
			method: 'PUT',
			data,
		} ),

	/**
	 * Removes a chronicle's own layer, so it reads as the book's creature type again.
	 */
	reset: ( slug: string, gameSlug: string ): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/creature-stacks/${ slug }`,
			method: 'DELETE',
		} ),

	/**
	 * Adds a section for a block the chronicle can read to its own layer of a creature type.
	 */
	addSection: (
		slug: string,
		gameSlug: string,
		blockSlug: string,
		label?: string
	): Promise< CreatureStack > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/creature-stacks/${ slug }/sections`,
			method: 'POST',
			data: { block_slug: blockSlug, label },
		} ),

	/**
	 * Hides or shows one section of a chronicle's own layer of a creature type.
	 */
	updateSection: (
		slug: string,
		gameSlug: string,
		blockSlug: string,
		hidden: boolean
	): Promise< CreatureStack > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/creature-stacks/${ slug }/sections/${ blockSlug }`,
			method: 'PUT',
			data: { hidden },
		} ),

	/**
	 * Removes a section a chronicle added to its own layer. Refused for a section the book declares.
	 */
	removeSection: (
		slug: string,
		gameSlug: string,
		blockSlug: string
	): Promise< CreatureStack > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/creature-stacks/${ slug }/sections/${ blockSlug }`,
			method: 'DELETE',
		} ),
};

// ---------------------------------------------------------------------------
// Templates (game-scoped resolve)
// ---------------------------------------------------------------------------

/**
 * REST client for the book's sheet templates, read-only: the layouts every chronicle uses unless it has its own.
 */
export const templatesGlobal = {
	/**
	 * Fetches every global template.
	 */
	list: ( params: { per_page?: number } = {} ): Promise< Template[] > =>
		apiFetch( {
			path: `${ BASE }/templates${ toQuery(
				params as Record< string, unknown >
			) }`,
		} ),

	/**
	 * Fetches a single global template by its numeric id.
	 */
	get: ( id: number ): Promise< Template > =>
		apiFetch( { path: `${ BASE }/templates/${ id }` } ),
};
/**
 * REST client factory for a single chronicle's template resolution.
 */
export const templates = ( gameSlug: string ) => ( {
	/**
	 * Fetches this chronicle's own templates.
	 */
	list: ( params: { per_page?: number } = {} ): Promise< Template[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/templates${ toQuery(
				params as Record< string, unknown >
			) }`,
		} ),

	/**
	 * Creates a template for this chronicle only. name, template_type, and layout are required.
	 */
	create: ( data: CreateTemplateRequest ): Promise< Template > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/templates`,
			method: 'POST',
			data,
		} ),

	/**
	 * Updates one of this chronicle's own templates by id.
	 */
	update: ( id: number, data: UpdateTemplateRequest ): Promise< Template > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/templates/${ id }`,
			method: 'PUT',
			data,
		} ),

	/**
	 * Deletes one of this chronicle's own templates.
	 */
	delete: ( id: number ): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/templates/${ id }`,
			method: 'DELETE',
		} ),

	/**
	 * Resolves the sheet layout to use for a given stack and template type within this chronicle.
	 */
	resolve: (
		stackSlug: string,
		templateType: string
	): Promise< TemplateResolveResponse > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/templates/resolve${ toQuery( {
				stack_slug: stackSlug,
				template_type: templateType,
			} ) }`,
		} ),
} );

// ---------------------------------------------------------------------------
// Approval Rules (game-scoped)
// ---------------------------------------------------------------------------

export type ApprovalRuleTargetType =
	| 'item'
	| 'power'
	| 'level'
	| 'item_range'
	| 'pool_range'
	| 'field_option'
	| 'block_default'
	| 'block_in_type';

export interface ApprovalRule {
	id: string;
	block_slug: string;
	block_name: string;
	target_type: ApprovalRuleTargetType;
	target_name: string;
	level: number | null;
	/**
	 * item_range/pool_range: [from, to]. field_option: the option string. block_in_type: [in_type, out_of_type].
	 */
	extra:
		[ number, number ] | [ string | null, string | null ] | string | null;
	approval: string | null;
	reason: string | null;
}

export interface ApprovalRuleOptions {
	approval_levels: string[];
	reason_presets: string[];
}

export interface BylawAttachment {
	clause_id: number;
	family: string;
	name: string;
	levels?: number[];
	picks?: string[];
}

export interface BylawRule {
	clause_id: number;
	path: string;
	subject: string;
	pc: string | null;
	npc: string | null;
	coordinators: string[];
	modified: string;
	link: string;
	attachments: BylawAttachment[];
}

export interface BylawRefreshResult {
	rule_count: number;
	attachment_count: number;
	added: number;
	removed: number;
	changed: number;
	generated_at: string;
}

export interface ApprovalRuleRequest {
	block_slug: string;
	target_type: ApprovalRuleTargetType;
	target_name: string;
	level?: number;
	/**
	 * Required for item_range/pool_range targets.
	 */
	from?: number;
	/**
	 * Required for item_range/pool_range targets.
	 */
	to?: number;
	/**
	 * Required for field_option targets.
	 */
	option?: string;
	/**
	 * Required for block_in_type targets, alongside out_of_type.
	 */
	in_type?: string;
	/**
	 * Required for block_in_type targets, alongside in_type.
	 */
	out_of_type?: string;
	approval?: string;
	reason?: string;
}

/**
 * REST client factory for a single chronicle's approval rules.
 */
export const approvalRules = ( gameSlug: string ) => ( {
	/**
	 * Fetches every approval rule currently set across this chronicle's blocks.
	 */
	list: (): Promise< ApprovalRule[] > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/approval-rules` } ),

	/**
	 * Fetches the fixed approval-level and reason-preset vocabulary the form offers.
	 */
	options: (): Promise< ApprovalRuleOptions > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/approval-rules/options` } ),

	/**
	 * Fetches whether a change no rule has an opinion on is approved automatically, whether a removal, a lower
	 * rating, a relabel or a rename always waits, and whether the OWBN Character Bylaws switch is on.
	 */
	defaultPolicy: (): Promise< {
		auto_approve: boolean;
		approval_on_removal: boolean;
		owbn_bylaws: boolean;
	} > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/approval-rules/default` } ),

	/**
	 * Sets the chronicle's default approval policy, its removal/lowering switch, and/or its OWBN Character Bylaws
	 * switch - any one, any combination.
	 */
	setDefaultPolicy: ( changes: {
		auto_approve?: boolean;
		approval_on_removal?: boolean;
		owbn_bylaws?: boolean;
	} ): Promise< {
		auto_approve: boolean;
		approval_on_removal: boolean;
		owbn_bylaws: boolean;
	} > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/approval-rules/default`,
			method: 'PUT',
			data: changes,
		} ),

	/**
	 * The OWBN Character Bylaws reference list: every rule, each with its own attachments, filtered by search, tier
	 * and attached status.
	 */
	bylaws: (
		query: { search?: string; tier?: string; attached?: boolean } = {}
	): Promise< BylawRule[] > => {
		const params = new URLSearchParams( { per_page: '2000' } );
		if ( query.search ) {
			params.set( 'search', query.search );
		}
		if ( query.tier ) {
			params.set( 'tier', query.tier );
		}
		if ( query.attached !== undefined ) {
			params.set( 'attached', query.attached ? 'true' : 'false' );
		}
		return apiFetch( {
			path: `${ BASE }/${ gameSlug }/bylaws?${ params.toString() }`,
		} );
	},

	/**
	 * Re-pulls every Character Bylaw rule from council.owbn.net, keeping this site's own attachments for every
	 * clause that still exists.
	 */
	refreshBylaws: (): Promise< BylawRefreshResult > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/bylaws/refresh`,
			method: 'POST',
		} ),

	/**
	 * Creates (sets) a rule on the named item, power, or power level.
	 */
	create: ( data: ApprovalRuleRequest ): Promise< ApprovalRule > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/approval-rules`,
			method: 'POST',
			data,
		} ),

	/**
	 * Updates an existing rule, identified by the opaque id list() returned for it.
	 */
	update: (
		id: string,
		data: Partial< ApprovalRuleRequest >
	): Promise< ApprovalRule > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/approval-rules/${ id }`,
			method: 'PUT',
			data,
		} ),

	/**
	 * Clears a rule back to unset.
	 */
	remove: ( id: string ): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/approval-rules/${ id }`,
			method: 'DELETE',
		} ),
} );

/**
 * Uploads an already-built OWBN Character Bylaws file (`tools/bylaws/build.php`'s own output), for a site that
 * can't reach council.owbn.net directly. Site-wide, not per chronicle.
 */
export function uploadBylaws( file: File ): Promise< {
	rule_count: number;
	attachment_count: number;
} > {
	const body = new FormData();
	body.append( 'file', file );
	return apiFetch( {
		path: `${ BASE }/bylaws/upload`,
		method: 'POST',
		body,
	} );
}

// ---------------------------------------------------------------------------
// AI Assist
// ---------------------------------------------------------------------------

export interface AiAssistGenerateRequest {
	field_context: string;
	current_text: string;
	instruction: string;
}

export interface AiAssistGenerateResponse {
	suggestion: string;
}

export interface AiAssistSiteSettings {
	provider: 'openai' | 'claude';
	has_openai_key: boolean;
	has_claude_key: boolean;
	/**
	 * A self-hosted or otherwise compatible endpoint override.
	 */
	openai_base_url: string;
	openai_model: string;
	claude_base_url: string;
	claude_model: string;
}

export interface AiAssistChronicleSettings {
	enabled: boolean;
	provider: 'openai' | 'claude';
	has_openai_key: boolean;
	has_claude_key: boolean;
	openai_base_url: string;
	openai_model: string;
	claude_base_url: string;
	claude_model: string;
}

export interface AiAssistTestRequest {
	provider: 'openai' | 'claude';
	/**
	 * The value to test, which may not be saved yet.
	 */
	key: string;
	base_url?: string;
	model?: string;
}

export interface AiAssistTestResponse {
	message: string;
}

/**
 * Site-wide AI assist: settings that belong to no chronicle (Schema Block descriptions, Credits).
 */
export const aiAssistSite = {
	generate: (
		data: AiAssistGenerateRequest
	): Promise< AiAssistGenerateResponse > =>
		apiFetch( { path: `${ BASE }/ai-assist`, method: 'POST', data } ),

	getSettings: (): Promise< AiAssistSiteSettings > =>
		apiFetch( { path: `${ BASE }/ai-assist/settings` } ),

	/**
	 * A key field left out of data entirely is untouched.
	 */
	updateSettings: (
		data: Partial< {
			provider: string;
			openai_key: string;
			claude_key: string;
			openai_base_url: string;
			openai_model: string;
			claude_base_url: string;
			claude_model: string;
		} >
	): Promise< AiAssistSiteSettings > =>
		apiFetch( {
			path: `${ BASE }/ai-assist/settings`,
			method: 'PUT',
			data,
		} ),

	/**
	 * Tests a provider/key/endpoint combination directly, independent of what (if anything) is currently saved.
	 */
	testConnection: (
		data: AiAssistTestRequest
	): Promise< AiAssistTestResponse > =>
		apiFetch( { path: `${ BASE }/ai-assist/test`, method: 'POST', data } ),
};

export interface SigningConstant {
	defined: boolean;
	readable: boolean | null;
}

export interface SigningStatus {
	/**
	 * The site-wide opt-in.
	 */
	enabled: boolean;
	/**
	 * Whether a usable certificate is configured, independent of the opt-in.
	 */
	available: boolean;
	code: string;
	/**
	 * Both of the above: whether a print made right now would actually be signed.
	 */
	signing_now: boolean;
	constants: Record< string, SigningConstant >;
	can_generate: boolean;
	openssl_extension: boolean;
}

export interface GeneratedCertificate {
	certificate: string;
	private_key: string;
	common_name: string;
	expires: string;
}

/**
 * Secure printing.
 */
export const signing = {
	status: (): Promise< SigningStatus > =>
		apiFetch( { path: `${ BASE }/signing/status` } ),

	updateSettings: ( enabled: boolean ): Promise< { enabled: boolean } > =>
		apiFetch( {
			path: `${ BASE }/signing/settings`,
			method: 'PUT',
			data: { enabled },
		} ),

	generateCertificate: ( data: {
		passphrase: string;
		common_name?: string;
		days?: number;
	} ): Promise< GeneratedCertificate > =>
		apiFetch( {
			path: `${ BASE }/signing/certificate`,
			method: 'POST',
			data,
		} ),
};

/**
 * Chronicle-scoped AI assist: everything else (character/plot/rumor/world-object text).
 */
export const aiAssist = ( gameSlug: string ) => ( {
	generate: (
		data: AiAssistGenerateRequest
	): Promise< AiAssistGenerateResponse > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/ai-assist`,
			method: 'POST',
			data,
		} ),

	getSettings: (): Promise< AiAssistChronicleSettings > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/ai-assist/settings` } ),

	updateSettings: (
		data: Partial< {
			enabled: boolean;
			provider: string;
			openai_key: string;
			claude_key: string;
			openai_base_url: string;
			openai_model: string;
			claude_base_url: string;
			claude_model: string;
		} >
	): Promise< AiAssistChronicleSettings > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/ai-assist/settings`,
			method: 'PUT',
			data,
		} ),

	testConnection: (
		data: AiAssistTestRequest
	): Promise< AiAssistTestResponse > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/ai-assist/test`,
			method: 'POST',
			data,
		} ),

	draftNpc: ( data: {
		character_id: number;
		instruction?: string;
	} ): Promise< { data: Record< string, string > } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/ai-assist/npc-draft`,
			method: 'POST',
			data,
		} ),

	draftPlot: ( data: {
		premise: string;
		character_ids?: number[];
		npc_ids?: number[];
		faction_ids?: number[];
		instruction?: string;
	} ): Promise< { plot_id: number } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/ai-assist/plot-draft`,
			method: 'POST',
			data,
		} ),

	draftRecap: ( data: {
		session_id: number;
		instruction?: string;
	} ): Promise< { data: SessionRecap } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/ai-assist/recap-draft`,
			method: 'POST',
			data,
		} ),
} );

export interface SessionRecap {
	key_events: string;
	player_decisions: string;
	npcs_involved: Array< {
		name: string;
		status: 'alive' | 'injured' | 'dead' | 'unknown';
	} >;
	cliffhanger: string;
	prep: string;
}

export interface CharacterHook {
	plot_id: number;
	title: string;
	latest_entry_date: string | null;
}

// ---------------------------------------------------------------------------
// Characters (game-scoped)
// ---------------------------------------------------------------------------

/**
 * REST client factory for a single chronicle's characters.
 */
export const characters = ( gameSlug: string ) => ( {
	/**
	 * Fetches the list of characters in this chronicle matching the given filters.
	 */
	list: ( params: CharacterCollectionParams = {} ): Promise< Character[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters${ toQuery(
				params as Record< string, unknown >
			) }`,
		} ),

	/**
	 * Same collection as list().
	 */
	listPaginated: (
		params: CharacterCollectionParams = {}
	): Promise< { items: Character[]; total: number; totalPages: number } > =>
		fetchPage< Character >( {
			path: `${ BASE }/${ gameSlug }/characters${ toQuery(
				params as Record< string, unknown >
			) }`,
		} ),

	/**
	 * Fetches a single character by id within this chronicle.
	 */
	get: ( id: number ): Promise< Character > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/characters/${ id }` } ),

	/**
	 * The plots a character is connected to, split into Open and Resolved.
	 */
	hooks: (
		id: number
	): Promise< { open: CharacterHook[]; resolved: CharacterHook[] } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ id }/hooks`,
		} ),

	/**
	 * Saves a new held-entry order for a `player_order`-flagged block (Blood Magic, Rituals).
	 */
	saveOrder: (
		id: number,
		blockSlug: string,
		order: number[],
		names: string[]
	): Promise< { order: unknown[] } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ id }/order/${ blockSlug }`,
			method: 'PUT',
			data: { order, names },
		} ),

	/**
	 * Creates a new character in this chronicle from the given request body. name and stack_slug are required.
	 */
	create: ( data: CreateCharacterRequest ): Promise< Character > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters`,
			method: 'POST',
			data,
		} ),

	/**
	 * Updates an existing character by id with the given partial request body.
	 */
	update: (
		id: number,
		data: UpdateCharacterRequest
	): Promise< Character > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ id }`,
			method: 'PUT',
			data,
		} ),

	/**
	 * Deletes a character by id.
	 */
	delete: ( id: number ): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ id }`,
			method: 'DELETE',
		} ),

	/**
	 * Prices a batch of proposed changes for a character without submitting them.
	 */
	previewChanges: (
		id: number,
		changes: ChangeRequest[]
	): Promise< PreviewChangesResponse > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ id }/preview-changes`,
			method: 'POST',
			data: { changes },
		} ),

	/**
	 * Fetches the characters in this chronicle belonging to the current player.
	 */
	myCharacters: (): Promise< Character[] > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/my/characters` } ),

	/**
	 * Fetches the fixed status vocabulary for a bulk-status picker.
	 */
	statuses: (): Promise< { statuses: string[] } > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/characters/statuses` } ),

	/**
	 * Sets the same status on a group of characters at once.
	 */
	bulkStatus: ( data: BulkStatusRequest ): Promise< BulkStatusResponse > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/bulk-status`,
			method: 'POST',
			data,
		} ),

	/**
	 * Exports a character to a Grapevine `.gex` XML document.
	 */
	export: (
		id: number,
		options: ExportCharacterOptions = {}
	): Promise< ExportCharacterResponse > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ id }/export`,
			method: 'POST',
			data: { format: 'gex-xml', ...options },
		} ),

	/**
	 * Fetches the itemised point audit for one character.
	 */
	pointAudit: ( id: number ): Promise< PointAudit > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ id }/point-audit`,
		} ),

	/**
	 * Fetches the creation tally for a pending character's own saved sheet.
	 */
	creationTally: ( id: number ): Promise< CreationTally > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ id }/creation-tally`,
		} ),
} );

/**
 * REST client for looking up WordPress user accounts.
 */
export const wpUsers = {
	/**
	 * Searches WordPress user accounts by display name or email.
	 */
	search: ( search = '' ): Promise< WpUserSummary[] > =>
		apiFetch( {
			path: `${ BASE }/wp-users${ toQuery( {
				search: search || undefined,
			} ) }`,
		} ),

	/**
	 * Resolves a known set of user ids to their display names, for seeding a picker that already holds a saved value.
	 */
	byIds: ( ids: number[] ): Promise< WpUserSummary[] > =>
		apiFetch( {
			path: `${ BASE }/wp-users${ toQuery( {
				include: ids.join( ',' ),
			} ) }`,
		} ),

	/**
	 * A chronicle Storyteller's search for an account to assign as a player: at least three letters of a name, no email
	 * addresses back unless the search is that exact address.
	 */
	searchForChronicle: (
		gameSlug: string,
		search: string
	): Promise< WpUserSummary[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/wp-users${ toQuery( {
				search: search || undefined,
			} ) }`,
		} ),
};

// ---------------------------------------------------------------------------
// Chronicle-scoped authorization
// ---------------------------------------------------------------------------

/**
 * REST client factory for a single chronicle's membership list: which WordPress accounts hold which role (head
 * storyteller, assistant storyteller, narrator, player) within it.
 */
export const gameMembers = ( gameSlug: string ) => ( {
	/**
	 * Fetches every member of this chronicle along with their role. name and user_email are enriched server-side for
	 * display.
	 */
	list: (): Promise< GameMember[] > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/members` } ),

	/**
	 * Adds a WordPress user to this chronicle with the given role, or changes their role if they are already a member.
	 */
	set: ( wpUserId: number, role: GameMemberRole ): Promise< GameMember > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/members`,
			method: 'POST',
			data: { wp_user_id: wpUserId, role },
		} ),

	/**
	 * Removes a WordPress user's membership from this chronicle entirely.
	 */
	remove: ( wpUserId: number ): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/members/${ wpUserId }`,
			method: 'DELETE',
		} ),

	/**
	 * Fetches this chronicle's latest 50 seat changes, newest first.
	 */
	log: (): Promise< GameMemberLogEntry[] > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/members/log` } ),
} );

/**
 * REST client factory for a chronicle's players, for its Storytellers: list them, make an existing account a player,
 * or take a player out.
 */
export const chroniclePlayers = ( gameSlug: string ) => ( {
	list: (): Promise< ChroniclePlayerList > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/players` } ),

	add: ( wpUserId: number ): Promise< ChroniclePlayerResult > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/players`,
			method: 'POST',
			data: { wp_user_id: wpUserId },
		} ),

	/**
	 * The chronicle's private note about one player.
	 */
	note: ( wpUserId: number ): Promise< PlayerNote > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/players/${ wpUserId }/notes`,
		} ),

	saveNote: ( wpUserId: number, notes: string ): Promise< PlayerNote > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/players/${ wpUserId }/notes`,
			method: 'PUT',
			data: { notes },
		} ),

	deleteNote: ( wpUserId: number ): Promise< PlayerNote > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/players/${ wpUserId }/notes`,
			method: 'DELETE',
		} ),

	/**
	 * The notes the chronicle holds about people who are no longer in it.
	 */
	formerNotes: (): Promise< FormerNote[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/players/former-notes`,
		} ),

	remove: ( wpUserId: number ): Promise< ChroniclePlayerResult > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/players/${ wpUserId }`,
			method: 'DELETE',
		} ),

	/**
	 * The chronicle's open invites.
	 */
	invites: (): Promise< PlayerInvite[] > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/players/invites` } ),

	/**
	 * Invites an email with the given characters; an existing account is made a player and linked at once.
	 */
	invite: (
		email: string,
		characterIds: number[],
		sendEmail: boolean
	): Promise< PlayerInviteResult > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/players/invites`,
			method: 'POST',
			data: {
				email,
				character_ids: characterIds,
				send_email: sendEmail,
			},
		} ),

	/**
	 * Cancels an open invite.
	 */
	cancelInvite: ( id: number ): Promise< { cancelled: boolean } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/players/invites/${ id }`,
			method: 'DELETE',
		} ),

	/**
	 * Links many characters to one of the chronicle's members.
	 */
	linkCharacters: (
		wpUserId: number,
		characterIds: number[]
	): Promise< CharacterLinkResult > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/players/${ wpUserId }/characters`,
			method: 'POST',
			data: { character_ids: characterIds },
		} ),

	/**
	 * Unlinks one character from the member it is linked to.
	 */
	unlinkCharacter: (
		wpUserId: number,
		characterId: number
	): Promise< { unlinked: boolean } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/players/${ wpUserId }/characters/${ characterId }`,
			method: 'DELETE',
		} ),

	/**
	 * Every join request on this chronicle, waiting first.
	 */
	joinRequests: (): Promise< ChronicleJoinRequest[] > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/players/join-requests` } ),

	/**
	 * Approves a waiting join request.
	 */
	approveJoinRequest: ( id: number ): Promise< ChronicleJoinRequest > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/players/join-requests/${ id }/approve`,
			method: 'POST',
		} ),

	/**
	 * Refuses a waiting join request, with an optional note.
	 */
	refuseJoinRequest: (
		id: number,
		note: string
	): Promise< ChronicleJoinRequest > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/players/join-requests/${ id }/refuse`,
			method: 'POST',
			data: { note },
		} ),
} );

/**
 * REST client for the applicant's own side of joining a chronicle: the joinable list, asking, checking, and
 * withdrawing a request.
 */
export const joinRequests = {
	/**
	 * Every chronicle on this site taking join requests that the caller isn't already a member of.
	 */
	joinable: (): Promise< JoinableChronicle[] > =>
		apiFetch( { path: `${ BASE }/joinable` } ),

	/**
	 * Opens a join request on one chronicle.
	 */
	ask: ( gameSlug: string, message: string ): Promise< MyJoinRequest > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/join`,
			method: 'POST',
			data: { message },
		} ),

	/**
	 * The caller's own waiting request on one chronicle, or null.
	 */
	mine: ( gameSlug: string ): Promise< MyJoinRequest | null > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/join` } ),

	/**
	 * Withdraws the caller's own waiting request on one chronicle.
	 */
	withdraw: ( gameSlug: string ): Promise< null > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/join`,
			method: 'DELETE',
		} ),
};

/**
 * REST client for a chronicle's Catalog screen: the sections that take entries of its own, and the entry-sized writes.
 */
export const catalog = ( gameSlug: string ) => ( {
	sections: (): Promise< CatalogSectionsResponse > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/catalog` } ),

	entries: ( blockSlug: string, stack: string ): Promise< CatalogListing > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/catalog/${ blockSlug }${ toQuery( {
				stack,
			} ) }`,
		} ),

	add: (
		blockSlug: string,
		stack: string,
		fields: Record< string, unknown >
	): Promise< { entry: CatalogEntry | null } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/catalog/${ blockSlug }/entries`,
			method: 'POST',
			data: { ...fields, stack },
		} ),

	change: (
		blockSlug: string,
		stack: string,
		name: string,
		etag: string,
		changes: Record< string, unknown >
	): Promise< { entry: CatalogEntry | null } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/catalog/${ blockSlug }/entries`,
			method: 'PUT',
			data: { name, etag, changes, stack },
		} ),

	remove: (
		blockSlug: string,
		name: string,
		etag: string
	): Promise< { removed: boolean } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/catalog/${ blockSlug }/entries`,
			method: 'DELETE',
			data: { name, etag },
		} ),

	revert: (
		blockSlug: string,
		stack: string,
		name: string
	): Promise< { entry: CatalogEntry | null } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/catalog/${ blockSlug }/entries/revert`,
			method: 'POST',
			data: { name, stack },
		} ),

	setInType: (
		blockSlug: string,
		stack: string,
		name: string,
		etag: string,
		filed: {
			in_clan?: Record< string, string[] >;
			category_values?: Record< string, string >;
		}
	): Promise< { entry: CatalogEntry | null } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/catalog/${ blockSlug }/in-type`,
			method: 'PUT',
			data: { name, etag, stack, ...filed },
		} ),

	/**
	 * Settles a flagged change: keeps the chronicle's value, or takes the book's.
	 */
	settle: (
		action: 'keep' | 'take',
		blockSlug: string,
		path: CatalogEntryFlag[ 'path' ]
	): Promise< unknown > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/catalog-corrections/${ action }`,
			method: 'POST',
			data: { kind: 'block', target: blockSlug, path },
		} ),
} );

/**
 * REST client for what an HST gives an AST or a Narrator beyond the role's own bundle.
 */
export const staffGrants = ( gameSlug: string ) => ( {
	list: (): Promise< StaffGrantsResponse > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/staff-grants` } ),

	set: (
		wpUserId: number,
		areas: StaffGrantArea[]
	): Promise< StaffGrantsSaved > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/staff-grants/${ wpUserId }`,
			method: 'PUT',
			data: { areas },
		} ),
} );

/**
 * REST client for connecting a chronicle to a Discord server.
 */
export const bot = ( gameSlug: string ) => ( {
	/**
	 * The chronicle's current connection status.
	 */
	connection: (): Promise< BotConnectionStatus > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/bot/connection` } ),

	/**
	 * Generates a connect code, replacing any live code.
	 */
	generateCode: (): Promise< BotConnectCode > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/bot/connect-codes`,
			method: 'POST',
		} ),

	/**
	 * Disconnects the chronicle's Discord server.
	 */
	disconnect: (): Promise< { connected: boolean } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/bot/connection`,
			method: 'DELETE',
		} ),
} );

/**
 * REST client for Discord link requests.
 */
export const discordLinks = ( gameSlug: string ) => ( {
	/**
	 * Reads a link request by its token.
	 */
	preview: ( token: string ): Promise< DiscordLinkPreview > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/discord-links/preview`,
			method: 'POST',
			data: { token },
		} ),

	/**
	 * Confirms a link request with the signed-in user's own characters.
	 */
	confirm: (
		token: string,
		characterIds: number[]
	): Promise< { status: string } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/discord-links/confirm`,
			method: 'POST',
			data: { token, character_ids: characterIds },
		} ),

	/**
	 * Ends the signed-in user's own link.
	 */
	revokeMine: (): Promise< { revoked: boolean } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/discord-links/mine`,
			method: 'DELETE',
		} ),

	/**
	 * Lists the chronicle's links, optionally narrowed to one status.
	 */
	list: ( status?: string ): Promise< DiscordLink[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/discord-links${
				status ? `?status=${ status }` : ''
			}`,
		} ),

	/**
	 * Approves a confirmed link.
	 */
	approve: ( id: number ): Promise< { status: string } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/discord-links/${ id }/approve`,
			method: 'POST',
		} ),

	/**
	 * Declines a confirmed link.
	 */
	decline: ( id: number ): Promise< { status: string } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/discord-links/${ id }/decline`,
			method: 'POST',
		} ),

	/**
	 * Revokes an approved link.
	 */
	revoke: ( id: number ): Promise< { status: string } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/discord-links/${ id }/revoke`,
			method: 'POST',
		} ),
} );

/**
 * REST client for the plugin's site-wide authorization configuration: whether external access-control integration is
 * enabled.
 */
export const authorizationSettings = {
	/**
	 * Fetches the current authorization configuration.
	 */
	get: (): Promise< AuthorizationSettings > =>
		apiFetch( { path: `${ BASE }/authorization-settings` } ),

	/**
	 * Enables or disables external access-control integration site-wide.
	 */
	update: ( ascEnabled: boolean ): Promise< AuthorizationSettings > =>
		apiFetch( {
			path: `${ BASE }/authorization-settings`,
			method: 'PUT',
			data: { asc_enabled: ascEnabled },
		} ),
};

// ---------------------------------------------------------------------------
// Data Management — the uninstall keep/download/delete choice
// ---------------------------------------------------------------------------

export interface DataManagementSettings {
	delete_on_uninstall: boolean;
}

export interface DataExport {
	exported_at: string;
	plugin_version: string | null;
	tables: Record< string, Record< string, unknown >[] >;
}

export const dataManagement = {
	/**
	 * Fetches whether uninstalling this plugin is currently set to delete its data.
	 */
	get: (): Promise< DataManagementSettings > =>
		apiFetch( { path: `${ BASE }/data-management` } ),

	/**
	 * Turns the uninstall delete-data behavior on or off, site-wide.
	 */
	update: ( deleteOnUninstall: boolean ): Promise< DataManagementSettings > =>
		apiFetch( {
			path: `${ BASE }/data-management`,
			method: 'PUT',
			data: { delete_on_uninstall: deleteOnUninstall },
		} ),

	/**
	 * Fetches a full export of every plugin table, for a manual backup.
	 */
	export: (): Promise< DataExport > =>
		apiFetch( { path: `${ BASE }/data-management/export` } ),
};

// ---------------------------------------------------------------------------
// Docs — the wp-admin "Docs" page's own content source
// ---------------------------------------------------------------------------

/**
 * REST client for the plugin's built-in documentation pages shown in wp-admin.
 */
export const itemsCatalog = {
	/**
	 * Lists the declared, read-only item catalog - any signed-in account, book data only - filtered by a name search,
	 * a book slug, an item type, a kind and a creature type (`none` for the items that need none), one page at a time.
	 */
	list: (
		options: {
			search?: string;
			book?: string;
			itemType?: string;
			itemKind?: string;
			creatureType?: string;
			page?: number;
			perPage?: number;
		} = {}
	): Promise< CatalogItemPage > => {
		const params = new URLSearchParams();
		if ( options.search ) {
			params.set( 'search', options.search );
		}
		if ( options.book ) {
			params.set( 'book', options.book );
		}
		if ( options.itemType ) {
			params.set( 'item_type', options.itemType );
		}
		if ( options.itemKind ) {
			params.set( 'item_kind', options.itemKind );
		}
		if ( options.creatureType ) {
			params.set( 'creature_type', options.creatureType );
		}
		if ( options.page ) {
			params.set( 'page', String( options.page ) );
		}
		if ( options.perPage ) {
			params.set( 'per_page', String( options.perPage ) );
		}
		const query = params.toString();
		return apiFetch( {
			path: `${ BASE }/items/catalog${ query ? `?${ query }` : '' }`,
		} );
	},
};

/**
 * A documentation page's Markdown, the language it is in, and whether the viewer's own language had no translation
 * of it.
 */
export interface DocContent {
	content: string;
	language: 'en' | 'pt_BR';
	fallback: boolean;
}

export const docs = {
	/**
	 * Fetches the content of one built-in documentation page by its slug, in the viewer's language when it is
	 * translated.
	 */
	get: (
		slug: 'st-guide' | 'admin-guide' | 'player-guide' | 'rest-api'
	): Promise< { slug: string } & DocContent > =>
		apiFetch( { path: `${ BASE }/docs/${ slug }` } ),

	/**
	 * Fetches one screen's help page (`docs/help/{key}.md`), the Markdown a screen's `?` opens in the help panel, in
	 * the viewer's language when it is translated.
	 */
	help: ( key: string ): Promise< { key: string } & DocContent > =>
		apiFetch( {
			path: `${ BASE }/docs/help/${ encodeURIComponent( key ) }`,
		} ),
};

// ---------------------------------------------------------------------------
// Credits — the "Powered by BeyondElysium" footer and its Credits modal
// ---------------------------------------------------------------------------

export interface InMemoriamEntry {
	name: string;
	note?: string;
}

export interface CreditsResponse {
	credits_text: string;
	in_memoriam: InMemoriamEntry[];
}

/**
 * REST client for the plugin's credits text and in-memoriam list, shared site-wide.
 */
export const credits = {
	/**
	 * Fetches the current credits text and in-memoriam list.
	 */
	get: (): Promise< CreditsResponse > =>
		apiFetch( { path: `${ BASE }/credits` } ),

	/**
	 * Updates the credits text. The in-memoriam list has no write path.
	 */
	update: (
		data: Partial< Pick< CreditsResponse, 'credits_text' > >
	): Promise< CreditsResponse > =>
		apiFetch( { path: `${ BASE }/credits`, method: 'PUT', data } ),
};

// ---------------------------------------------------------------------------
// Game stats
// ---------------------------------------------------------------------------

/**
 * REST client factory for a single chronicle's Storyteller dashboard statistics.
 */
export const gameStats = ( gameSlug: string ) => ( {
	/**
	 * Fetches the aggregate dashboard numbers for this chronicle: character counts, pending change count, active plot
	 * count, recent activity, and the roster-health count.
	 */
	get: (): Promise< GameStats > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/stats` } ),

	/**
	 * Fetches the actual player list behind `players_without_active_character`'s count.
	 */
	playersWithoutActiveCharacter: (): Promise<
		PlayerWithoutActiveCharacter[]
	> =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/stats/players-without-active-character`,
		} ),
} );

/**
 * REST client factory for the Chronicle Setup checklist.
 */
export const setupStatus = ( gameSlug: string ) => ( {
	get: (): Promise< SetupStatus > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/setup-status` } ),
} );

/**
 * REST client factory for the creation tally: a draft build in progress, not yet saved.
 */
export const creationTally = ( gameSlug: string ) => ( {
	/**
	 * Tallies a draft build against its creature type's declared creation rules.
	 */
	draft: (
		stackSlug: string,
		sheetData: Record< string, unknown >
	): Promise< CreationTally > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/creation-tally`,
			method: 'POST',
			data: { stack_slug: stackSlug, sheet_data: sheetData },
		} ),
} );

/**
 * What the caller's unfinished new character holds: the fields the builder keeps.
 */
export interface CharacterDraft {
	name?: string;
	stack_slug?: string;
	step?: string;
	sheet_data?: Record< string, unknown >;
	biography?: string;
}

export interface CharacterDraftRecord {
	draft: CharacterDraft | null;
	updated_at: string | null;
}

/**
 * REST client factory for the caller's own unfinished new character in one chronicle.
 */
export const characterDraft = ( gameSlug: string ) => ( {
	get: (): Promise< CharacterDraftRecord > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/my/character-draft` } ),

	save: ( draft: CharacterDraft ): Promise< CharacterDraftRecord > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/my/character-draft`,
			method: 'PUT',
			data: { draft },
		} ),

	discard: (): Promise< CharacterDraftRecord > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/my/character-draft`,
			method: 'DELETE',
		} ),
} );

/**
 * REST client factory for the book variants a chronicle chooses: listing them, previewing the held entries a choice
 * would unmatch, and choosing.
 */
export const catalogVariants = ( gameSlug: string ) => ( {
	/**
	 * Fetches every base block with variants and the ones the chronicle chose.
	 */
	list: (): Promise< { bases: CatalogVariantBase[] } > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/catalog-variants` } ),

	/**
	 * Fetches the held entries a choice of variants for a base block would leave unmatched.
	 */
	preview: (
		base: string,
		variants: string[]
	): Promise< { unmatched: VariantUnmatched[] } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/catalog-variants/preview`,
			method: 'POST',
			data: { base, variants },
		} ),

	/**
	 * Chooses a base block's variants.
	 */
	choose: (
		base: string,
		variants: string[]
	): Promise< { bases: CatalogVariantBase[] } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/catalog-variants`,
			method: 'PUT',
			data: { base, variants },
		} ),
} );

/**
 * REST client factory for a chronicle's book corrections: listing them, and keeping or taking one or all.
 */
export const catalogCorrections = ( gameSlug: string ) => ( {
	/**
	 * Fetches the corrections the chronicle has to review.
	 */
	list: (): Promise< CatalogCorrections > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/catalog-corrections` } ),

	/**
	 * Keeps the chronicle's value at one correction.
	 */
	keep: (
		kind: CatalogCorrection[ 'kind' ],
		target: string,
		path: CorrectionPathStep[]
	): Promise< CatalogCorrections > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/catalog-corrections/keep`,
			method: 'POST',
			data: { kind, target, path },
		} ),

	/**
	 * Keeps the chronicle's value at every correction.
	 */
	keepAll: (): Promise< CatalogCorrections > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/catalog-corrections/keep`,
			method: 'POST',
			data: { all: true },
		} ),

	/**
	 * Takes the book's value at one correction.
	 */
	take: (
		kind: CatalogCorrection[ 'kind' ],
		target: string,
		path: CorrectionPathStep[]
	): Promise< CatalogCorrections > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/catalog-corrections/take`,
			method: 'POST',
			data: { kind, target, path },
		} ),
} );

// ---------------------------------------------------------------------------
// Changes (game + character scoped)
// ---------------------------------------------------------------------------

/**
 * REST client factory for a single chronicle's character changes: submitting, reviewing, and listing edits, plus the
 * game-wide approval queue and the player's own pending changes.
 */
/**
 * Sending a waiting change to the Archivist Toolkit for a Coordinator.
 */
export const coordinator = ( gameSlug: string ) => ( {
	/**
	 * How a send goes in this chronicle, and who it would be made as.
	 */
	status: (): Promise< CoordinatorStatus > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/coordinator` } ),

	/**
	 * The Toolkit's regulation rules that match a search.
	 */
	rules: ( term: string ): Promise< { results: ToolkitRule[] } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/coordinator/rules?term=${ encodeURIComponent(
				term
			) }`,
		} ),

	/**
	 * The Coordinator offices a request can name.
	 */
	offices: (): Promise< { offices: CoordinatorOffice[] } > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/coordinator/offices` } ),

	/**
	 * Sends waiting changes to the Toolkit, or in a demo shows what would be sent.
	 */
	send: ( body: CoordinatorSendBody ): Promise< CoordinatorSendResponse > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/coordinator/send`,
			method: 'POST',
			data: body,
		} ),

	/**
	 * Reads one request now and answers where it stands.
	 */
	check: (
		requestId: number
	): Promise< {
		request: CoordinatorRequest | null;
		message: string | null;
	} > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/coordinator/requests/${ requestId }/check`,
			method: 'POST',
		} ),

	/**
	 * The picks of a pending new character that ask for a Coordinator.
	 */
	picks: ( characterId: number ): Promise< { picks: PendingPick[] } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ characterId }/coordinator-picks`,
		} ),

	/**
	 * Characters in the Toolkit that could be this one.
	 */
	searchCharacters: (
		characterId: number,
		term: string
	): Promise< { results: ToolkitCharacter[] } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ characterId }/toolkit-search?term=${ encodeURIComponent(
				term
			) }`,
		} ),

	/**
	 * The Toolkit record a character is linked to, or null.
	 */
	link: ( characterId: number ): Promise< { uuid: string | null } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ characterId }/toolkit-link`,
		} ),

	setLink: (
		characterId: number,
		uuid: string
	): Promise< { uuid: string | null } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ characterId }/toolkit-link`,
			method: 'PUT',
			data: { uuid },
		} ),

	clearLink: ( characterId: number ): Promise< { uuid: string | null } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ characterId }/toolkit-link`,
			method: 'DELETE',
		} ),
} );

export const changes = ( gameSlug: string ) => ( {
	/**
	 * Fetches the changes recorded against a single character.
	 */
	list: (
		characterId: number,
		params: ChangeCollectionParams = {}
	): Promise< CharacterChange[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ characterId }/changes${ toQuery(
				params as Record< string, unknown >
			) }`,
		} ),

	/**
	 * Submits a new change against a character from the given request body.
	 */
	create: (
		characterId: number,
		data: ChangeRequest
	): Promise< CharacterChange > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ characterId }/changes`,
			method: 'POST',
			data,
		} ),

	/**
	 * Submits a character's whole set of pending editor changes together, under one shared submission id.
	 */
	submitSet: (
		characterId: number,
		changeSet: ChangeRequest[]
	): Promise< SubmitSetResponse > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ characterId }/changes/submit`,
			method: 'POST',
			data: { changes: changeSet },
		} ),

	/**
	 * Withdraws one change that is still waiting: nothing is applied and the XP it held is free again.
	 */
	withdraw: ( changeId: number ): Promise< CharacterChange > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/changes/${ changeId }/withdraw`,
			method: 'POST',
			data: {},
		} ),

	/**
	 * Withdraws every change of one submission that is still waiting.
	 */
	withdrawSet: (
		characterId: number,
		submissionId: string
	): Promise< WithdrawSetResponse > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ characterId }/submissions/${ submissionId }/withdraw`,
			method: 'POST',
			data: {},
		} ),

	/**
	 * Undoes one approved change: its XP goes back and its sheet changes are put back. A Storyteller's own act.
	 */
	undo: ( changeId: number, note = '' ): Promise< CharacterChange > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/changes/${ changeId }/undo`,
			method: 'POST',
			data: { note },
		} ),

	/**
	 * Undoes every undoable approved change of one submission, together or not at all.
	 */
	undoSet: (
		characterId: number,
		submissionId: string,
		note = ''
	): Promise< UndoSetResponse > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ characterId }/submissions/${ submissionId }/undo`,
			method: 'POST',
			data: { note },
		} ),

	/**
	 * Approves or rejects a pending change by id.
	 */
	review: (
		changeId: number,
		data: ChangeReviewRequest
	): Promise< CharacterChange > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/changes/${ changeId }`,
			method: 'PUT',
			data,
		} ),

	/**
	 * Edits a change that is still waiting - its content, its price and the note to the player - and leaves it pending.
	 * Answers with the change as the queue shows it.
	 */
	edit: (
		changeId: number,
		data: ChangeEditRequest
	): Promise< QueueChange > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/changes/${ changeId }`,
			method: 'PATCH',
			data,
		} ),

	/**
	 * The sections an added entry could be filed in instead; empty for a change that cannot move.
	 */
	sections: ( changeId: number ): Promise< SectionChoice[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/changes/${ changeId }/sections`,
		} ),

	/**
	 * Fetches the game-wide change approval queue, spanning every character in the chronicle.
	 */
	queue: (
		params: QueueCollectionParams = {}
	): Promise< { items: QueueChange[]; total: number; totalPages: number } > =>
		fetchPage< QueueChange >( {
			path: `${ BASE }/${ gameSlug }/changes${ toQuery(
				params as Record< string, unknown >
			) }`,
		} ),

	/**
	 * Approves a batch of pending changes by id in one request. reviewTokens maps each id to the review_token the queue
	 * issued.
	 */
	batchApprove: (
		changeIds: number[],
		reviewTokens: Record< number, string > = {}
	): Promise< BatchApproveResponse > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/changes/batch-approve`,
			method: 'POST',
			data: { change_ids: changeIds, review_tokens: reviewTokens },
		} ),

	/**
	 * Fetches the current player's own pending changes across every one of their characters.
	 */
	myChanges: (): Promise< QueueChange[] > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/my/changes` } ),
} );

/**
 * REST client for the notices the site shows a person in its own header, in one chronicle.
 */
export const notices = ( gameSlug: string ) => ( {
	/**
	 * The person's own unread count and newest notices.
	 */
	list: (): Promise< NoticeList > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/notices` } ),

	/**
	 * A Storyteller's own choice of how often to hear of changes waiting; '' clears it.
	 */
	saveSettings: ( waitingNotify: string ): Promise< NoticeSettings > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/notices/settings`,
			method: 'POST',
			data: { waiting_notify: waitingNotify },
		} ),

	/**
	 * Marks the named notices read, or every unread one when none is named. Answers with what is still unread.
	 */
	markRead: ( ids?: number[] ): Promise< { unread: number } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/notices/read`,
			method: 'POST',
			data: ids ? { ids } : {},
		} ),
} );

/**
 * REST client for what a member's home in one chronicle shows.
 */
export const home = ( gameSlug: string ) => ( {
	/**
	 * The signed-in member's own characters, what is due, what is new and what is next.
	 */
	player: (): Promise< PlayerHomeData > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/home/player` } ),

	/**
	 * A Storyteller's home: what waits on them, the next game night and who has had no attention.
	 */
	storyteller: (): Promise< StorytellerHomeData > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/home/storyteller` } ),
} );

/**
 * REST client for the chronicle's catalog as a member may read it.
 */
export const compendium = ( gameSlug: string ) => ( {
	/**
	 * The creature types the chronicle has on that the person may see.
	 */
	types: (): Promise< CompendiumType[] > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/compendium` } ),

	/**
	 * One creature type's sections that hold entries, each with how many.
	 */
	sections: ( stack: string ): Promise< CompendiumSections > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/compendium/${ stack }` } ),

	/**
	 * One section's entries.
	 */
	entries: ( stack: string, block: string ): Promise< CompendiumEntries > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/compendium/${ stack }/${ block }`,
		} ),

	/**
	 * Names across a creature type's sections that hold the words searched for.
	 */
	search: ( stack: string, query: string ): Promise< CompendiumHit[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/compendium/search${ toQuery( {
				stack,
				q: query,
			} ) }`,
		} ),
} );

/**
 * REST client for the current player's own changes across every chronicle on this site where they have a character.
 */
export const myChangesAcrossGames = () => ( {
	list: (): Promise< MyChangeAcrossGames[] > =>
		apiFetch( { path: `${ BASE }/my/changes` } ),
} );

// ---------------------------------------------------------------------------
// Snapshots (game + character scoped)
// ---------------------------------------------------------------------------

/**
 * REST client factory for a single chronicle's character snapshots: saved point-in-time copies of a character's sheet
 * data.
 */
export const snapshots = ( gameSlug: string ) => ( {
	/**
	 * Fetches the list of snapshots saved for a character.
	 */
	list: (
		characterId: number,
		params: SnapshotCollectionParams = {}
	): Promise< CharacterSnapshot[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ characterId }/snapshots${ toQuery(
				params as Record< string, unknown >
			) }`,
		} ),

	/**
	 * Fetches a single saved snapshot by id for a character.
	 */
	get: (
		characterId: number,
		snapshotId: number
	): Promise< CharacterSnapshot > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ characterId }/snapshots/${ snapshotId }`,
		} ),

	/**
	 * Saves a new snapshot of a character's current sheet data.
	 */
	create: ( characterId: number ): Promise< CharacterSnapshot > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ characterId }/snapshots`,
			method: 'POST',
			data: {},
		} ),
} );

// ---------------------------------------------------------------------------
// Sheet Style (game + character scoped) — one cosmetic override per character.
// ---------------------------------------------------------------------------

/**
 * REST client factory for a single chronicle's character sheet style overrides: per-character cosmetic customization
 * such as fonts, colors, and section graphics.
 */
export const sheetStyle = ( gameSlug: string ) => ( {
	/**
	 * Fetches a character's saved sheet style override.
	 */
	get: ( characterId: number ): Promise< SheetStyle > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ characterId }/sheet-style`,
		} ),

	/**
	 * Saves a character's sheet style override from the given request body.
	 */
	save: (
		characterId: number,
		data: SheetStyleInput
	): Promise< SheetStyle > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ characterId }/sheet-style`,
			method: 'PUT',
			data,
		} ),

	/**
	 * Clears a character's sheet style override entirely, returning it to the default appearance.
	 */
	reset: ( characterId: number ): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ characterId }/sheet-style`,
			method: 'DELETE',
		} ),
} );

/**
 * The Traits lost and Ability levels expended tonight, as the server keeps them.
 */
export interface NightLossesResponse {
	lost_traits: Array< { block_slug?: string; name?: string } >;
	expended_abilities: Array< {
		block_slug?: string;
		name?: string;
		levels?: number;
	} >;
}

/**
 * REST client factory for a character's tonight's state: its pools' temporary ratings and its wounds. The same routes
 * Revenant calls, which let in the character's own player and a Storyteller and always log what they do.
 */
export const temporaryState = ( gameSlug: string, characterId: number ) => {
	const base = `${ BASE }/${ gameSlug }/characters/${ characterId }`;
	return {
		/**
		 * Moves one pool's temporary rating by `delta` (negative spends), answering the ratings now held.
		 */
		adjustPool: (
			blockSlug: string,
			poolName: string,
			delta: number
		): Promise< { permanent: number; temporary: number } > =>
			apiFetch( {
				path: `${ base }/temporary/pool`,
				method: 'POST',
				data: { block_slug: blockSlug, pool_name: poolName, delta },
			} ),

		/**
		 * Spends one permanent point of a pool the books spend permanently: answers the ratings now held, or that the
		 * spend waits for a Storyteller.
		 */
		spendPermanent: (
			blockSlug: string,
			poolName: string,
			reason: string
		): Promise<
			| {
					applied: true;
					waiting: false;
					permanent: number;
					temporary: number;
			  }
			| { applied: false; waiting: true; change_id: number }
		> =>
			apiFetch( {
				path: `${ base }/permanent/pool`,
				method: 'POST',
				data: { block_slug: blockSlug, pool_name: poolName, reason },
			} ),

		/**
		 * Marks one point of a Trait lost tonight, answering the night's losses now held.
		 */
		loseTrait: (
			blockSlug: string,
			name: string
		): Promise< NightLossesResponse > =>
			apiFetch( {
				path: `${ base }/night-losses`,
				method: 'POST',
				data: { kind: 'trait', block_slug: blockSlug, name },
			} ),

		/**
		 * Expends one level of an Ability tonight, answering the night's losses now held.
		 */
		expendAbility: (
			blockSlug: string,
			name: string
		): Promise< NightLossesResponse > =>
			apiFetch( {
				path: `${ base }/night-losses`,
				method: 'POST',
				data: {
					kind: 'ability',
					block_slug: blockSlug,
					name,
					levels: 1,
				},
			} ),

		/**
		 * Puts back the latest point of a Trait or level of an Ability spent tonight.
		 */
		putBack: (
			kind: 'trait' | 'ability',
			blockSlug: string,
			name: string
		): Promise< NightLossesResponse > =>
			apiFetch( {
				path: `${ base }/night-losses/undo`,
				method: 'POST',
				data: { kind, block_slug: blockSlug, name },
			} ),

		/**
		 * Takes one level of damage of a type, answering the wounds now held.
		 */
		wound: ( type: WoundType ): Promise< { wounds: Wounds } > =>
			apiFetch( {
				path: `${ base }/wound`,
				method: 'POST',
				data: { type, amount: 1 },
			} ),

		/**
		 * Heals one level of damage of a type, answering the wounds now held.
		 */
		heal: ( type: WoundType ): Promise< { wounds: Wounds } > =>
			apiFetch( {
				path: `${ base }/heal`,
				method: 'POST',
				data: { type, amount: 1 },
			} ),
	};
};

/**
 * REST client factory for a chronicle's signed-PDF character sheets.
 */
export const sheets = ( gameSlug: string ) => ( {
	/**
	 * Builds the signed-PDF download URL for one or more characters, reading the REST root and nonce from
	 * `window.beyondElysium`.
	 */
	pdfUrl: (
		characterIds: number[],
		options: {
			background?: boolean;
			notes?: boolean;
			xpHistory?: boolean;
			fullPowerNames?: boolean;
			/**
			 * Default true server-side.
			 */
			showCost?: boolean;
			/**
			 * The site's own paper when left out.
			 */
			pageSize?: 'letter' | 'a4';
		} = {}
	): string => {
		const params = new URLSearchParams( {
			character_ids: characterIds.join( ',' ),
		} );
		if ( options.background ) {
			params.set( 'background', '1' );
		}
		if ( options.notes ) {
			params.set( 'notes', '1' );
		}
		if ( options.xpHistory ) {
			params.set( 'xp_history', '1' );
		}
		if ( options.fullPowerNames ) {
			params.set( 'full_power_names', '1' );
		}
		if ( options.showCost === false ) {
			params.set( 'show_cost', '0' );
		}
		if ( options.pageSize ) {
			params.set( 'page_size', options.pageSize );
		}
		params.set( '_wpnonce', window.beyondElysium?.nonce ?? '' );

		const root =
			window.beyondElysium?.restUrl ??
			`${ window.location.origin }/wp-json/be/v1/`;
		return `${ root }${ gameSlug }/sheets/pdf?${ params.toString() }`;
	},

	/**
	 * Preflight: is this chronicle's sheet signing actually configured?
	 */
	availability: (): Promise< { ok: boolean; code: string } > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/sheets/availability` } ),
} );

/**
 * REST client factory for the 19 GV301 reports.
 */
export interface ReportRow {
	key: string;
	title: string;
	/**
	 * One line on what the report holds.
	 */
	summary: string;
	shape: string;
	entity: string | null;
}

export const reports = ( gameSlug: string ) => ( {
	/**
	 * The report registry: key, title, shape, entity.
	 */
	list: (): Promise< ReportRow[] > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/reports` } ),

	/**
	 * The plain JSON form of one resolved report.
	 */
	document: (
		reportKey: string,
		options: { characterId?: number; order?: string } = {}
	): Promise< Record< string, unknown > > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/reports/${ reportKey }${ toQuery( {
				...( options.characterId
					? { character_id: options.characterId }
					: {} ),
				...( options.order ? { order: options.order } : {} ),
			} ) }`,
		} ),

	/**
	 * Whether each card report (item-cards, location-cards, rote-cards) is available for a character.
	 */
	availability: (
		characterId?: number
	): Promise< Record< string, boolean > > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/reports/availability${ toQuery(
				characterId ? { character_id: characterId } : {}
			) }`,
		} ),

	/**
	 * Builds the signed-PDF download URL for one report.
	 */
	pdfUrl: (
		reportKey: string,
		options: {
			statField?: string;
			statType?: string;
			characterId?: number;
			objectId?: number;
			order?: string;
			conditions?: Array< {
				field: string;
				operator: string;
				value?: unknown;
			} >;
		} = {}
	): string => {
		const params = new URLSearchParams();
		if ( options.statField ) {
			params.set( 'stat_field', options.statField );
		}
		if ( options.statType ) {
			params.set( 'stat_type', options.statType );
		}
		if ( options.characterId ) {
			params.set( 'character_id', String( options.characterId ) );
		}
		if ( options.objectId ) {
			params.set( 'object_id', String( options.objectId ) );
		}
		if ( options.order ) {
			params.set( 'order', options.order );
		}
		if ( options.conditions && options.conditions.length > 0 ) {
			params.set( 'conditions', JSON.stringify( options.conditions ) );
		}
		params.set( '_wpnonce', window.beyondElysium?.nonce ?? '' );

		const root =
			window.beyondElysium?.restUrl ??
			`${ window.location.origin }/wp-json/be/v1/`;
		return `${ root }${ gameSlug }/reports/${ reportKey }/pdf?${ params.toString() }`;
	},
} );

// ---------------------------------------------------------------------------
// Experience (game-scoped)
// ---------------------------------------------------------------------------

/**
 * REST client factory for a single chronicle's experience-point operations.
 */
export const experience = ( gameSlug: string ) => ( {
	/**
	 * Awards the same amount of XP to a group of characters at once, with a shared reason recorded against each award.
	 */
	bulkAward: ( data: BulkXPRequest ): Promise< BulkXPResponse > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/experience/bulk-award`,
			method: 'POST',
			data,
		} ),

	/**
	 * Applies a different, Storyteller-chosen amount to each of several characters in one call - a positive amount
	 * awards, a negative amount takes XP back.
	 */
	apply: ( data: XpApplyRequest ): Promise< XpApplyResponse > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/experience/apply`,
			method: 'POST',
			data,
		} ),
} );

// ---------------------------------------------------------------------------
// Resource pools (game-scoped)
// ---------------------------------------------------------------------------

/**
 * REST client factory for a single chronicle's resource-pool bulk maintenance.
 */
export const resourcePools = ( gameSlug: string ) => ( {
	/**
	 * Resets one named resource pool's temporary rating back to its permanent one, across a group of characters at once.
	 */
	bulkReset: (
		data: BulkPoolResetRequest
	): Promise< BulkPoolResetResponse > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/resource-pools/bulk-reset`,
			method: 'POST',
			data,
		} ),
} );

// ---------------------------------------------------------------------------
// Plots (game-scoped)
// ---------------------------------------------------------------------------

/**
 * REST client factory for a single chronicle's plots: listing, fetching, creating, updating, and deleting plots,
 * actions, and rumors, plus action allocation and rumor generation.
 */
export const plots = ( gameSlug: string ) => ( {
	/**
	 * Fetches the list of plots in this chronicle matching the given filters.
	 */
	list: ( params: PlotCollectionParams = {} ): Promise< Plot[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/plots${ toQuery(
				params as Record< string, unknown >
			) }`,
		} ),

	/**
	 * Same collection as list().
	 */
	listPaginated: (
		params: PlotCollectionParams = {}
	): Promise< { items: Plot[]; total: number; totalPages: number } > =>
		fetchPage< Plot >( {
			path: `${ BASE }/${ gameSlug }/plots${ toQuery(
				params as Record< string, unknown >
			) }`,
		} ),

	/**
	 * Fetches a single plot, action, or rumor by id.
	 */
	get: ( id: number ): Promise< Plot > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/plots/${ id }` } ),

	/**
	 * Fetches the plots resolved as relevant to the current player, through both direct connections and target-query
	 * matching.
	 */
	myPlots: (): Promise< MyPlotsResponse > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/my/plots` } ),

	/**
	 * Creates a new plot, action, or rumor from the given request body.
	 */
	create: ( data: CreatePlotRequest ): Promise< Plot > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/plots`,
			method: 'POST',
			data,
		} ),

	/**
	 * Updates an existing plot, action, or rumor by id with the given partial request body.
	 */
	update: ( id: number, data: UpdatePlotRequest ): Promise< Plot > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/plots/${ id }`,
			method: 'PUT',
			data,
		} ),

	/**
	 * Deletes a plot, action, or rumor by id.
	 */
	delete: ( id: number ): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/plots/${ id }`,
			method: 'DELETE',
		} ),

	/**
	 * Allocates a character's available actions across their held powers for a given game date. commit false previews the
	 * allocation only.
	 */
	allocateActions: (
		characterId: number,
		gameDate: string,
		commit = false,
		parentPlotId?: number
	): Promise< AllocateActionsResponse > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/plots/allocate-actions`,
			method: 'POST',
			data: {
				character_id: characterId,
				game_date: gameDate,
				commit,
				parent_plot_id: parentPlotId,
			},
		} ),

	/**
	 * Generates candidate rumors for a given game date. commit false previews the candidates only.
	 */
	generateRumors: (
		gameDate: string,
		commit = false
	): Promise< GenerateRumorsResponse > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/plots/generate-rumors`,
			method: 'POST',
			data: { game_date: gameDate, commit },
		} ),

	/**
	 * Lists who may be invited into a player plot: active, non-NPC characters not already connected to it.
	 */
	memberCandidates: ( id: number ): Promise< CharacterOption[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/plots/${ id }/member-candidates`,
		} ),

	/**
	 * Adds a character to a player plot as an invited co-narrator.
	 */
	addMember: ( id: number, characterId: number ): Promise< Connection > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/plots/${ id }/members`,
			method: 'POST',
			data: { character_id: characterId },
		} ),

	/**
	 * Removes a character from a player plot's membership by its connection id (not the character id).
	 */
	removeMember: ( id: number, connectionId: number ): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/plots/${ id }/members/${ connectionId }`,
			method: 'DELETE',
		} ),

	/**
	 * Every character who can currently see this plot.
	 */
	visibleCharacters: ( id: number ): Promise< CharacterOption[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/plots/${ id }/visible-characters`,
		} ),
} );

// ---------------------------------------------------------------------------
// Action & Rumor settings and the background-use ledger (game-scoped)
// ---------------------------------------------------------------------------

/**
 * REST client factory for a single chronicle's Action & Rumor configuration and its background-use ledger.
 */
export const apr = ( gameSlug: string ) => ( {
	/**
	 * Fetches the chronicle's full thirteen-knob configuration.
	 */
	getSettings: (): Promise< AprSettings > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/apr-settings` } ),

	/**
	 * Updates any subset of the chronicle's knobs.
	 */
	updateSettings: ( data: AprSettingsRequest ): Promise< AprSettings > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/apr-settings`,
			method: 'PUT',
			data: { apr: data },
		} ),

	/**
	 * Fetches the fork-aware union of every background/influence name, for the background_actions picker.
	 */
	backgroundOptions: (): Promise< AprBackgroundOption[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/apr-settings/backgrounds`,
		} ),

	/**
	 * Fetches the backgrounds a character holds, each annotated with its live budget when one exists.
	 */
	spendable: ( characterId: number ): Promise< SpendableBackground[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ characterId }/spendable`,
		} ),

	/**
	 * Fetches a character's recorded background uses for one game date.
	 */
	backgroundUses: (
		characterId: number,
		gameDate: string
	): Promise< BackgroundUse[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ characterId }/background-uses?game_date=${ encodeURIComponent(
				gameDate
			) }`,
		} ),

	/**
	 * Records one background use.
	 */
	recordUse: (
		characterId: number,
		data: RecordBackgroundUseRequest
	): Promise< BackgroundUse > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ characterId }/background-uses`,
			method: 'POST',
			data,
		} ),

	/**
	 * Edits a use's text, result, or cost.
	 */
	updateUse: (
		id: number,
		data: UpdateBackgroundUseRequest
	): Promise< BackgroundUse > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/background-uses/${ id }`,
			method: 'PUT',
			data,
		} ),

	/**
	 * Deletes one use - Grapevine's "Clear this use".
	 */
	deleteUse: ( id: number ): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/background-uses/${ id }`,
			method: 'DELETE',
		} ),

	/**
	 * Clears every use for one character, optionally bounded to a game-date range.
	 */
	clearForCharacter: (
		characterId: number,
		from?: string,
		to?: string
	): Promise< { cleared: number } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ characterId }/background-uses/clear`,
			method: 'POST',
			data: { from, to },
		} ),

	/**
	 * Clears every use for one game date across the whole chronicle.
	 */
	clearForDate: ( gameDate: string ): Promise< { cleared: number } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/background-uses/clear-date`,
			method: 'POST',
			data: { game_date: gameDate },
		} ),
} );

// ---------------------------------------------------------------------------
// Plot Entries (game-scoped)
// ---------------------------------------------------------------------------

/**
 * REST client factory for a single chronicle's plot entries: the individual timeline entries (actions, responses,
 * notes, resolutions) recorded against a plot.
 */
export const plotEntries = ( gameSlug: string ) => ( {
	/**
	 * Fetches the entries recorded against a single plot, action, or rumor, optionally filtered to one entry type.
	 */
	list: ( plotId: number, entryType?: string ): Promise< PlotEntry[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/plots/${ plotId }/entries${ toQuery(
				{ entry_type: entryType }
			) }`,
		} ),

	/**
	 * Creates a new entry against a plot, action, or rumor from the given request body.
	 */
	create: (
		plotId: number,
		data: CreateEntryRequest
	): Promise< PlotEntry > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/plots/${ plotId }/entries`,
			method: 'POST',
			data,
		} ),

	/**
	 * Updates an existing entry's content, and optionally its audience, by id.
	 */
	update: (
		id: number,
		data: {
			content: string;
			audience?: EntryAudienceValue;
			audience_character_ids?: number[];
		}
	): Promise< PlotEntry > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/entries/${ id }`,
			method: 'PUT',
			data,
		} ),

	/**
	 * Deletes a plot entry by id.
	 */
	delete: ( id: number ): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/entries/${ id }`,
			method: 'DELETE',
		} ),
} );

// ---------------------------------------------------------------------------
// Connections (game-scoped)
// ---------------------------------------------------------------------------

/**
 * REST client factory for a single chronicle's connections: links between characters, plots, world objects, and tags.
 */
export const connections = ( gameSlug: string ) => ( {
	/**
	 * Fetches connections matching the given source/target filters.
	 */
	list: (
		params: {
			source_type?: EntityType;
			source_id?: number;
			target_type?: EntityType;
			target_id?: number;
		} = {}
	): Promise< Connection[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/connections${ toQuery(
				params as Record< string, unknown >
			) }`,
		} ),

	/**
	 * Fetches every connection involving a single entity, in either direction.
	 */
	forEntity: (
		entityType: EntityType,
		entityId: number
	): Promise< Connection[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/connections${ toQuery( {
				entity_type: entityType,
				entity_id: entityId,
			} ) }`,
		} ),

	/**
	 * Creates a new connection between two entities from the given request body.
	 */
	create: ( data: CreateConnectionRequest ): Promise< Connection > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/connections`,
			method: 'POST',
			data,
		} ),

	/**
	 * Updates an existing connection's label and/or notes by id.
	 */
	update: (
		id: number,
		data: UpdateConnectionRequest
	): Promise< Connection > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/connections/${ id }`,
			method: 'PUT',
			data,
		} ),

	/**
	 * Deletes a connection by id.
	 */
	delete: ( id: number ): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/connections/${ id }`,
			method: 'DELETE',
		} ),
} );

// ---------------------------------------------------------------------------
// Query fields (global)
// ---------------------------------------------------------------------------

/**
 * REST client for the global list of fields the query builder can search on.
 */
export const queryFields = {
	/**
	 * Fetches the queryable fields for a given inventory (such as characters).
	 */
	list: ( inventory = 'char' ): Promise< QueryField[] > =>
		apiFetch( {
			path: `${ BASE }/query-fields${ toQuery( { inventory } ) }`,
		} ),
};

// ---------------------------------------------------------------------------
// Query, Statistics and Saved Queries (game-scoped)
// ---------------------------------------------------------------------------

/**
 * REST client factory for a single chronicle's query tool: running ad hoc character queries and statistics, and
 * managing saved queries.
 */
export const query = ( gameSlug: string ) => ( {
	/**
	 * Runs a query against this chronicle's characters and returns the matching characters directly.
	 */
	run: ( data: RunQueryRequest ): Promise< QueryResultCharacter[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/query`,
			method: 'POST',
			data,
		} ),

	/**
	 * Same query as run(), but reads total and totalPages from the X-WP-Total / X-WP-TotalPages response headers.
	 */
	runPaginated: (
		data: RunQueryRequest
	): Promise< {
		items: QueryResultCharacter[];
		total: number;
		totalPages: number;
	} > =>
		fetchPage< QueryResultCharacter >( {
			path: `${ BASE }/${ gameSlug }/query`,
			method: 'POST',
			data,
		} ),

	/**
	 * Runs a statistics aggregate over the characters matching a set of query conditions.
	 */
	statistics: ( data: RunStatisticsRequest ): Promise< StatisticsResult > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/statistics`,
			method: 'POST',
			data,
		} ),

	savedQueries: {
		/**
		 * Fetches every query this chronicle has saved, including automatically retained recent searches.
		 */
		list: (): Promise< SavedQuery[] > =>
			apiFetch( { path: `${ BASE }/${ gameSlug }/queries` } ),

		/**
		 * Saves a new query from the given request body.
		 */
		create: ( data: SaveQueryRequest ): Promise< SavedQuery > =>
			apiFetch( {
				path: `${ BASE }/${ gameSlug }/queries`,
				method: 'POST',
				data,
			} ),

		/**
		 * Updates an existing saved query by id with the given partial request body.
		 */
		update: (
			id: number,
			data: Partial< SaveQueryRequest >
		): Promise< SavedQuery > =>
			apiFetch( {
				path: `${ BASE }/${ gameSlug }/queries/${ id }`,
				method: 'PUT',
				data,
			} ),

		/**
		 * Deletes a saved query by id.
		 */
		delete: ( id: number ): Promise< void > =>
			apiFetch( {
				path: `${ BASE }/${ gameSlug }/queries/${ id }`,
				method: 'DELETE',
			} ),
	},
} );

// ---------------------------------------------------------------------------
// World Objects (game-scoped)
// ---------------------------------------------------------------------------

/**
 * REST client factory for a single chronicle's world objects: items, locations, and rotes shared across the
 * chronicle.
 */
export const worldObjects = ( gameSlug: string ) => ( {
	/**
	 * Fetches the list of world objects matching the given filters.
	 */
	list: (
		params: WorldObjectCollectionParams = {}
	): Promise< WorldObject[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/world-objects${ toQuery(
				params as Record< string, unknown >
			) }`,
		} ),

	/**
	 * Same collection as list().
	 */
	listPaginated: (
		params: WorldObjectCollectionParams = {}
	): Promise< { items: WorldObject[]; total: number; totalPages: number } > =>
		fetchPage< WorldObject >( {
			path: `${ BASE }/${ gameSlug }/world-objects${ toQuery(
				params as Record< string, unknown >
			) }`,
		} ),

	/**
	 * Fetches a single world object by id.
	 */
	get: ( id: number ): Promise< WorldObject > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/world-objects/${ id }` } ),

	/**
	 * Creates a new world object from the given request body.
	 */
	create: ( data: CreateWorldObjectRequest ): Promise< WorldObject > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/world-objects`,
			method: 'POST',
			data,
		} ),

	/**
	 * Updates an existing world object by id with the given partial request body.
	 */
	update: (
		id: number,
		data: UpdateWorldObjectRequest
	): Promise< WorldObject > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/world-objects/${ id }`,
			method: 'PUT',
			data,
		} ),

	/**
	 * Deletes a world object by id.
	 */
	delete: ( id: number ): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/world-objects/${ id }`,
			method: 'DELETE',
		} ),

	/**
	 * Copies an item for a specific character.
	 */
	copyForCharacter: (
		id: number,
		data: CopyForCharacterRequest
	): Promise< WorldObject > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/world-objects/${ id }/copy-for-character`,
			method: 'POST',
			data,
		} ),

	/**
	 * Spends one use of an item.
	 */
	use: ( id: number, data: UseItemRequest ): Promise< WorldObject > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/world-objects/${ id }/use`,
			method: 'POST',
			data,
		} ),

	/**
	 * Transfers an item to a new character, or clears its holder for `how: 'lost'`.
	 */
	transfer: (
		id: number,
		data: TransferItemRequest
	): Promise< WorldObject > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/world-objects/${ id }/transfer`,
			method: 'POST',
			data,
		} ),

	/**
	 * Fetches an item's own history, oldest first.
	 */
	events: ( id: number ): Promise< ItemEvent[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/world-objects/${ id }/events`,
		} ),

	/**
	 * Revokes every verification code ever printed for one item.
	 */
	revokeCards: ( id: number ): Promise< { revoked: number } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/world-objects/${ id }/revoke-cards`,
			method: 'POST',
		} ),
} );

// ---------------------------------------------------------------------------
// Location links (game-scoped)
// ---------------------------------------------------------------------------

/**
 * REST client factory for a location's four named links and the "who's here" roster read through the same route.
 */
export const locations = ( gameSlug: string ) => ( {
	/**
	 * Every link a manager can see, or just the "who's here" NPC roster for anyone else.
	 */
	links: ( locationId: number ): Promise< LocationLink[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/locations/${ locationId }/links`,
		} ),

	/**
	 * Creates a link. be_manage_world_objects only.
	 */
	createLink: (
		locationId: number,
		data: {
			label: LocationLinkLabel;
			source_type: 'character';
			source_id: number;
		}
	): Promise< LocationLink > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/locations/${ locationId }/links`,
			method: 'POST',
			data,
		} ),

	/**
	 * Removes a link. be_manage_world_objects only.
	 */
	deleteLink: ( locationId: number, linkId: number ): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/locations/${ locationId }/links/${ linkId }`,
			method: 'DELETE',
		} ),
} );

// ---------------------------------------------------------------------------
// Secrets and reveals (game-scoped)
// ---------------------------------------------------------------------------

/**
 * REST client factory for Storyteller-authored secrets and their reveals.
 */
export const secrets = ( gameSlug: string ) => ( {
	/**
	 * Every secret on one entity the viewer can see.
	 */
	list: (
		entityType: SecretEntityType,
		entityId: number
	): Promise< Secret[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/secrets${ toQuery( {
				entity_type: entityType,
				entity_id: entityId,
			} ) }`,
		} ),

	/**
	 * "What I Know" - every secret revealed to one of the caller's own characters, plus their own waiting logs and
	 * passes.
	 */
	mine: (): Promise< MySecretsResponse > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/my/secrets` } ),

	/**
	 * Every secret in the chronicle, for the tie-to-an-existing-secret picker. be_manage_plots only.
	 */
	all: ( search?: string ): Promise< Secret[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/secrets/all${ toQuery( { search } ) }`,
		} ),

	/**
	 * The characters the caller may name as the person who told them something: their Who's Who plus anyone their
	 * characters are connected to, never their own characters.
	 */
	people: (): Promise< SecretPerson[] > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/my/secrets/people` } ),

	/**
	 * Logs what one of the caller's own characters learned, for a Storyteller to tie to a secret.
	 */
	logKnowledge: ( data: LogKnowledgeRequest ): Promise< unknown > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/my/secrets/log`,
			method: 'POST',
			data,
		} ),

	/**
	 * Tells another character a secret the caller's own character already knows.
	 */
	pass: ( secretId: number, data: PassSecretRequest ): Promise< unknown > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/secrets/${ secretId }/pass`,
			method: 'POST',
			data,
		} ),

	/**
	 * Creates a secret. be_manage_plots only.
	 */
	create: ( data: CreateSecretRequest ): Promise< Secret > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/secrets`,
			method: 'POST',
			data,
		} ),

	/**
	 * Updates a secret. be_manage_plots only.
	 */
	update: ( id: number, data: UpdateSecretRequest ): Promise< Secret > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/secrets/${ id }`,
			method: 'PUT',
			data,
		} ),

	/**
	 * Deletes a secret and every one of its reveals. be_manage_plots only.
	 */
	remove: ( id: number ): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/secrets/${ id }`,
			method: 'DELETE',
		} ),

	/**
	 * Every reveal of one secret. be_manage_plots only.
	 */
	reveals: ( secretId: number ): Promise< SecretReveal[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/secrets/${ secretId }/reveals`,
		} ),

	/**
	 * Reveals a secret to a character. be_manage_plots only.
	 */
	createReveal: (
		secretId: number,
		data: CreateSecretRevealRequest
	): Promise< SecretReveal > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/secrets/${ secretId }/reveals`,
			method: 'POST',
			data,
		} ),

	/**
	 * Removes a reveal. be_manage_plots only.
	 */
	deleteReveal: ( secretId: number, revealId: number ): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/secrets/${ secretId }/reveals/${ revealId }`,
			method: 'DELETE',
		} ),
} );

// ---------------------------------------------------------------------------
// Factions and their members (game-scoped)
// ---------------------------------------------------------------------------

/**
 * REST client factory for chronicle factions and their membership.
 */
export const factions = ( gameSlug: string ) => ( {
	/**
	 * Every faction the viewer can see.
	 */
	list: (): Promise< Faction[] > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/factions` } ),

	get: ( id: number ): Promise< Faction > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/factions/${ id }` } ),

	/**
	 * Creates a faction directly. be_manage_factions only.
	 */
	create: ( data: FactionRequest ): Promise< Faction > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/factions`,
			method: 'POST',
			data,
		} ),

	/**
	 * Updates a faction. be_manage_factions only.
	 */
	update: ( id: number, data: FactionRequest ): Promise< Faction > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/factions/${ id }`,
			method: 'PUT',
			data,
		} ),

	/**
	 * Deletes a faction and unlinks its positions. be_manage_factions only.
	 */
	remove: ( id: number ): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/factions/${ id }`,
			method: 'DELETE',
		} ),

	/**
	 * The member roster with rank and leader flags.
	 */
	members: ( id: number ): Promise< FactionMember[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/factions/${ id }/members`,
		} ),

	/**
	 * The name-only invite picker.
	 */
	memberCandidates: ( id: number ): Promise< FactionMemberCandidate[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/factions/${ id }/members/candidates`,
		} ),

	/**
	 * Adds a character to a faction.
	 */
	addMember: ( id: number, characterId: number ): Promise< FactionMember > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/factions/${ id }/members`,
			method: 'POST',
			data: { character_id: characterId },
		} ),

	/**
	 * Removes a member.
	 */
	removeMember: ( id: number, characterId: number ): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/factions/${ id }/members/${ characterId }`,
			method: 'DELETE',
		} ),

	/**
	 * Sets a member's rank, leader flag and/or whether the membership shows on public profiles.
	 */
	updateMember: (
		id: number,
		characterId: number,
		data: {
			rank?: string | null;
			is_leader?: boolean;
			is_public?: boolean;
		}
	): Promise< FactionMember > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/factions/${ id }/members/${ characterId }`,
			method: 'PATCH',
			data,
		} ),
} );

// ---------------------------------------------------------------------------
// Court/office positions (game-scoped)
// ---------------------------------------------------------------------------

/**
 * REST client factory for chronicle-wide offices, optionally scoped to a faction.
 */
export const positions = ( gameSlug: string ) => ( {
	/**
	 * Every position the viewer can see, optionally narrowed to one faction.
	 */
	list: ( factionId?: number ): Promise< Position[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/positions${ toQuery( {
				faction_id: factionId,
			} ) }`,
		} ),

	/**
	 * Creates a position. be_manage_factions only.
	 */
	create: ( data: PositionRequest ): Promise< Position > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/positions`,
			method: 'POST',
			data,
		} ),

	/**
	 * Updates a position, including its holder (recorded to history). be_manage_factions only.
	 */
	update: ( id: number, data: PositionRequest ): Promise< Position > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/positions/${ id }`,
			method: 'PUT',
			data,
		} ),

	/**
	 * Deletes a position and its holder history. be_manage_factions only.
	 */
	remove: ( id: number ): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/positions/${ id }`,
			method: 'DELETE',
		} ),

	/**
	 * A position's own full holder history. be_manage_factions only.
	 */
	history: ( id: number ): Promise< PositionHistoryRow[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/positions/${ id }/history`,
		} ),

	/**
	 * The title preset groups for the picker. be_manage_factions only.
	 */
	presets: (): Promise< PositionPresets > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/position-presets` } ),
} );

// ---------------------------------------------------------------------------
// Attachments (game-scoped)
// ---------------------------------------------------------------------------

/**
 * REST client factory for file uploads on a plot, item, or location.
 */
export const attachments = ( gameSlug: string ) => ( {
	/**
	 * Uploads a file onto a plot, item, or location.
	 */
	upload: (
		entityType: AttachmentEntityType,
		entityId: number,
		file: File
	): Promise< Attachment > => {
		const body = new FormData();
		body.append( 'entity_type', entityType );
		body.append( 'entity_id', String( entityId ) );
		body.append( 'file', file );
		return apiFetch( {
			path: `${ BASE }/${ gameSlug }/attachments`,
			method: 'POST',
			body,
		} );
	},

	/**
	 * Builds the direct download URL for one attachment.
	 */
	downloadUrl: ( id: number ): string => {
		const params = new URLSearchParams( {
			_wpnonce: window.beyondElysium?.nonce ?? '',
		} );
		const root =
			window.beyondElysium?.restUrl ??
			`${ window.location.origin }/wp-json/be/v1/`;
		return `${ root }${ gameSlug }/attachments/${ id }?${ params.toString() }`;
	},

	/**
	 * Deletes an attachment by id: the database row and its file on disk together.
	 */
	delete: ( id: number ): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/attachments/${ id }`,
			method: 'DELETE',
		} ),
} );

// ---------------------------------------------------------------------------
// Game Sessions (game-scoped)
// ---------------------------------------------------------------------------

/**
 * REST client factory for a single chronicle's game sessions: the calendar, sign-in attendance, and awarding
 * attendance XP.
 */
export const sessions = ( gameSlug: string ) => ( {
	/**
	 * The chronicle's sessions, soonest first, optionally narrowed to a date range.
	 */
	list: (
		params: { from?: string; to?: string } = {}
	): Promise< GameSession[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/sessions${ toQuery(
				params as Record< string, unknown >
			) }`,
		} ),

	/**
	 * Creates a new session. game_date is required and must be unique in this chronicle.
	 */
	create: ( data: CreateSessionRequest ): Promise< GameSession > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/sessions`,
			method: 'POST',
			data,
		} ),

	/**
	 * Updates an existing session.
	 */
	update: (
		id: number,
		data: UpdateSessionRequest
	): Promise< GameSession > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/sessions/${ id }`,
			method: 'PUT',
			data,
		} ),

	/**
	 * Deletes a session; refused with a 409 if it already has attendance recorded.
	 */
	delete: ( id: number ): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/sessions/${ id }`,
			method: 'DELETE',
		} ),

	/**
	 * Lists everyone recorded present at a session.
	 */
	getAttendance: ( sessionId: number ): Promise< SessionAttendance[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/sessions/${ sessionId }/attendance`,
		} ),

	/**
	 * Records a sign-in: a real character, or a visitor by name.
	 */
	addAttendance: (
		sessionId: number,
		data: RecordAttendanceRequest
	): Promise< SessionAttendance > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/sessions/${ sessionId }/attendance`,
			method: 'POST',
			data,
		} ),

	/**
	 * Removes one attendance row from a session.
	 */
	removeAttendance: (
		sessionId: number,
		attendanceId: number
	): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/sessions/${ sessionId }/attendance/${ attendanceId }`,
			method: 'DELETE',
		} ),

	/**
	 * Awards attendance XP once to everyone signed in at a session.
	 */
	awardAttendanceXp: (
		sessionId: number,
		options: { amount?: number; force?: boolean } = {}
	): Promise< AwardAttendanceXpResponse > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/sessions/${ sessionId }/award-attendance-xp`,
			method: 'POST',
			data: options,
		} ),

	/**
	 * Updates this chronicle's session-related settings and/or its recurring release-schedule rules.
	 */
	updateSettings: (
		data: SessionSettings
	): Promise< SessionSettingsResponse > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/session-settings`,
			method: 'PUT',
			data,
		} ),

	/**
	 * Sets one character's own downtime deadline for this session.
	 */
	addDowntimeExtension: (
		sessionId: number,
		characterId: number,
		until: string
	): Promise< Record< string, string > > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/sessions/${ sessionId }/downtime-extensions`,
			method: 'POST',
			data: { character_id: characterId, until },
		} ),

	/**
	 * Removes one character's downtime extension, returning them to the session's own deadline.
	 */
	removeDowntimeExtension: (
		sessionId: number,
		characterId: number
	): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/sessions/${ sessionId }/downtime-extensions/${ characterId }`,
			method: 'DELETE',
		} ),

	/**
	 * After-game reports for a session.
	 */
	getReports: ( sessionId: number ): Promise< AfterGameReport[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/sessions/${ sessionId }/reports`,
		} ),

	/**
	 * Files a report for the caller's own character.
	 */
	createReport: (
		sessionId: number,
		data: AfterGameReportRequest
	): Promise< AfterGameReport > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/sessions/${ sessionId }/reports`,
			method: 'POST',
			data,
		} ),

	/**
	 * Edits the caller's own report, until the session's own reports_due_at.
	 */
	updateReport: (
		sessionId: number,
		data: AfterGameReportRequest
	): Promise< AfterGameReport > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/sessions/${ sessionId }/reports`,
			method: 'PUT',
			data,
		} ),

	/**
	 * Marks a report read by a Storyteller.
	 */
	markReportRead: ( reportId: number ): Promise< AfterGameReport > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/after-game-reports/${ reportId }/read`,
			method: 'POST',
		} ),

	/**
	 * Awards report XP once to every character with a report at a session.
	 */
	awardReportXp: (
		sessionId: number,
		options: { amount?: number; force?: boolean } = {}
	): Promise< AwardReportXpResponse > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/sessions/${ sessionId }/award-report-xp`,
			method: 'POST',
			data: options,
		} ),

	/**
	 * The spotlight check - every active, non-NPC character's own attention profile, flagged first then least recent
	 * attention.
	 */
	getSpotlight: (): Promise< SpotlightRow[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/spotlight`,
		} ),
} );

// ---------------------------------------------------------------------------
// NPC Castings (game-scoped)
// ---------------------------------------------------------------------------

/**
 * REST client factory for NPC casting: who plays which NPC at which session, and their brief.
 */
export const castings = ( gameSlug: string ) => ( {
	/**
	 * Every casting for one session.
	 */
	list: ( sessionId: number ): Promise< NpcCasting[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/castings${ toQuery( {
				session_id: sessionId,
			} ) }`,
		} ),

	/**
	 * Casts a chronicle member to play an NPC for a session. be_manage_characters only.
	 */
	create: ( data: CreateNpcCastingRequest ): Promise< NpcCasting > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/castings`,
			method: 'POST',
			data,
		} ),

	/**
	 * Updates a casting's cast member and/or brief.
	 */
	update: (
		id: number,
		data: UpdateNpcCastingRequest
	): Promise< NpcCasting > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/castings/${ id }`,
			method: 'PUT',
			data,
		} ),

	/**
	 * Removes a casting.
	 */
	remove: ( id: number ): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/castings/${ id }`,
			method: 'DELETE',
		} ),

	/**
	 * Every chronicle member, any role.
	 */
	eligibleMembers: (): Promise< EligibleMember[] > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/castings/members` } ),

	/**
	 * The current viewer's own upcoming castings (today or later), joined with the NPC's name and the session's date.
	 */
	myUpcoming: (): Promise< StaffQueueCastingRow[] > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/castings/my-upcoming` } ),

	/**
	 * The read-only brief: the NPC's resolved sections plus the casting's own brief text.
	 */
	brief: ( id: number ): Promise< CastingBriefDocument > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/castings/${ id }/brief` } ),

	/**
	 * Builds the signed-PDF download URL for one casting's brief.
	 */
	briefPdfUrl: ( id: number ): string => {
		const params = new URLSearchParams( {
			_wpnonce: window.beyondElysium?.nonce ?? '',
		} );
		const root =
			window.beyondElysium?.restUrl ??
			`${ window.location.origin }/wp-json/be/v1/`;
		return `${ root }${ gameSlug }/castings/${ id }/brief.pdf?${ params.toString() }`;
	},
} );

// ---------------------------------------------------------------------------
// Downtime queue (game-scoped)
// ---------------------------------------------------------------------------

/**
 * REST client factory for the Storyteller downtime queue.
 */
export const downtime = ( gameSlug: string ) => ( {
	/**
	 * One row per action plot for a game date, unanswered first.
	 */
	queue: ( gameDate: string ): Promise< DowntimeQueueRow[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/downtime/queue${ toQuery( {
				game_date: gameDate,
			} ) }`,
		} ),
} );

// ---------------------------------------------------------------------------
// My Queue and staff assignment (game-scoped)
// ---------------------------------------------------------------------------

/**
 * REST client factory for My Queue and the staff picker it and every assignee field share.
 */
export const myQueue = ( gameSlug: string ) => ( {
	/**
	 * The four My Queue sections for the current viewer in this chronicle.
	 */
	get: (): Promise< StaffQueue > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/my/queue` } ),
	/**
	 * Every hst/ast/narrator member of this chronicle.
	 */
	staff: (): Promise< StaffMember[] > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/staff` } ),
} );

// ---------------------------------------------------------------------------
// NPC public profiles ("Who's Who", game-scoped)
// ---------------------------------------------------------------------------

/**
 * REST client factory for the Who's Who NPC directory and its public profiles.
 */
export const npcs = ( gameSlug: string ) => ( {
	/**
	 * Every NPC whose Who's Who profile the current viewer can see.
	 */
	list: (): Promise< NpcProfile[] > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/npcs` } ),

	/**
	 * One NPC's Who's Who profile.
	 */
	get: ( id: number ): Promise< NpcProfile > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/npcs/${ id }` } ),

	/**
	 * Every NPC and player-character profile the current viewer can see.
	 */
	profiles: (): Promise< CharacterProfile[] > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/profiles` } ),

	/**
	 * Updates a character's public-profile fields.
	 */
	updateProfile: (
		characterId: number,
		data: UpdateNpcProfileRequest
	): Promise< NpcProfile > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/characters/${ characterId }/profile`,
			method: 'PUT',
			data,
		} ),
} );

// ---------------------------------------------------------------------------
// Release Batches (game-scoped)
// ---------------------------------------------------------------------------

/**
 * REST client factory for a single chronicle's release batches: scheduling rumors and downtime answers to go out
 * together, several between games.
 */
export const releaseBatches = ( gameSlug: string ) => ( {
	/**
	 * This chronicle's release batches, newest created first, optionally narrowed by status.
	 */
	list: ( status?: ReleaseBatch[ 'status' ] ): Promise< ReleaseBatch[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/release-batches${ toQuery(
				status ? { status } : {}
			) }`,
		} ),

	/**
	 * Creates a batch: scheduled when release_at is given, draft.
	 */
	create: ( data: CreateReleaseBatchRequest ): Promise< ReleaseBatch > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/release-batches`,
			method: 'POST',
			data,
		} ),

	/**
	 * Updates a draft or scheduled batch's name, release_at, and/or status.
	 */
	update: (
		id: number,
		data: UpdateReleaseBatchRequest
	): Promise< ReleaseBatch > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/release-batches/${ id }`,
			method: 'PUT',
			data,
		} ),

	/**
	 * Deletes a draft or scheduled batch, returning its items to draft.
	 */
	delete: ( id: number ): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/release-batches/${ id }`,
			method: 'DELETE',
		} ),

	/**
	 * Lists a batch's held items: rumors, downtime answers and reveals.
	 */
	getItems: ( id: number ): Promise< ReleaseBatchItems > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/release-batches/${ id }/items`,
		} ),

	/**
	 * Adds a plot or entry to a batch: sets held and this batch's id on it.
	 */
	addItem: (
		id: number,
		type: 'plot' | 'entry',
		itemId: number
	): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/release-batches/${ id }/items`,
			method: 'POST',
			data: { type, id: itemId },
		} ),

	/**
	 * Removes one item from a batch, returning it to draft.
	 */
	removeItem: (
		id: number,
		type: 'plot' | 'entry',
		itemId: number
	): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/release-batches/${ id }/items/${ type }/${ itemId }`,
			method: 'DELETE',
		} ),

	/**
	 * Releases one existing batch immediately.
	 */
	releaseNow: ( id: number ): Promise< ReleaseBatch > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/release-batches/${ id }/release-now`,
			method: 'POST',
		} ),

	/**
	 * Creates a batch, fills it with the given items, and releases it in one call.
	 */
	releaseNowSingle: (
		data: ReleaseNowSingleRequest
	): Promise< ReleaseBatch > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/release-batches/release-now`,
			method: 'POST',
			data,
		} ),
} );

// ---------------------------------------------------------------------------
// Boons / Harpy Ledger (game-scoped)
// ---------------------------------------------------------------------------

/**
 * REST client factory for a single chronicle's boons: the harpy ledger of favors owed between characters.
 */
export const boons = ( gameSlug: string ) => ( {
	/**
	 * Fetches the boon ledger matching the given filters.
	 */
	ledger: ( params: BoonLedgerParams = {} ): Promise< Boon[] > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/boons${ toQuery(
				params as Record< string, unknown >
			) }`,
		} ),

	/**
	 * Records a new boon between two characters from the given request body.
	 */
	create: ( data: CreateBoonRequest ): Promise< Boon > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/boons`,
			method: 'POST',
			data,
		} ),

	/**
	 * Marks a boon as repaid by id, with an optional note recording how it was actually settled.
	 */
	repay: ( id: number, note?: string ): Promise< WorldObject > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/boons/${ id }/repay`,
			method: 'PUT',
			data: note ? { repaid_note: note } : {},
		} ),
} );

// ---------------------------------------------------------------------------
// Import (game-scoped)
// ---------------------------------------------------------------------------

/**
 * REST client factory for a single chronicle's Grapevine exchange file imports: uploading a file, polling job status,
 * and committing the resolved result.
 */
export const gexImport = ( gameSlug: string ) => ( {
	/**
	 * Uploads a Grapevine exchange file for parsing.
	 */
	parse: ( file: File ): Promise< ImportPreview > => {
		const body = new FormData();
		body.append( 'file', file );
		return apiFetch( {
			path: `${ BASE }/${ gameSlug }/import/parse`,
			method: 'POST',
			body,
		} );
	},

	/**
	 * Fetches the current preview for a previously started import job by id, in the same shape as parse().
	 */
	getJob: ( jobId: string ): Promise< ImportPreview > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/import/${ jobId }` } ),

	/**
	 * Commits a previewed import job, applying the given resolutions for any duplicates and flagged or unresolved traits.
	 */
	commit: (
		jobId: string,
		resolutions?: ImportResolutions
	): Promise< ImportCommitResult > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/import/${ jobId }/commit`,
			method: 'POST',
			data: { resolutions: resolutions ?? {} },
		} ),
} );

// ---------------------------------------------------------------------------
// Game file (.gv3, GVBG) import — non-game-scoped
// ---------------------------------------------------------------------------

/**
 * REST client factory for full game file (.gv3, GVBG) imports: uploading a file, polling job status, and committing
 * it as a new or merged chronicle.
 */
export const gameImport = () => ( {
	/**
	 * Uploads a game file for parsing.
	 */
	parse: ( file: File ): Promise< GameImportPreview > => {
		const body = new FormData();
		body.append( 'file', file );
		return apiFetch( {
			path: `${ BASE }/import/game/parse`,
			method: 'POST',
			body,
		} );
	},

	/**
	 * Fetches the current preview for a previously started game import job by id.
	 */
	getJob: ( jobId: string, target?: string ): Promise< GameImportPreview > =>
		apiFetch( {
			path: `${ BASE }/import/game/${ jobId }${
				target ? `?target=${ encodeURIComponent( target ) }` : ''
			}`,
		} ),

	/**
	 * Commits a previewed game import job to the given target, either as a new chronicle or merged into an existing one,
	 * applying the given duplicate/trait resolutions.
	 */
	commit: (
		jobId: string,
		target: GameImportTarget,
		resolutions?: ImportResolutions
	): Promise< GameImportCommitResult > =>
		apiFetch( {
			path: `${ BASE }/import/game/${ jobId }/commit`,
			method: 'POST',
			data: { target, resolutions: resolutions ?? {} },
		} ),
} );

// ---------------------------------------------------------------------------
// Transfers
// ---------------------------------------------------------------------------

/**
 * REST client for one chronicle's transfers: its own outbound actions as the home chronicle, reviewing and deciding
 * offers as the host, and its combined transfer list.
 */
export const transfers = ( gameSlug: string ) => ( {
	/**
	 * Lists every transfer this chronicle is party to on this site.
	 */
	list: (): Promise< Transfer[] > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/transfers` } ),

	/**
	 * Initiates an outbound transfer for one character.
	 */
	initiate: (
		characterId: number,
		hostSite?: string,
		hostSlug?: string,
		keepCurrent?: boolean
	): Promise< InitiateTransferResponse > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/transfers/outbound`,
			method: 'POST',
			data: {
				character_id: characterId,
				host_site: hostSite ?? '',
				host_slug: hostSlug ?? '',
				keep_current: keepCurrent ? 1 : 0,
			},
		} ),

	/**
	 * Home ST permanently gives the character up.
	 */
	release: ( transferId: number ): Promise< Transfer > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/transfers/${ transferId }/release`,
			method: 'POST',
		} ),

	/**
	 * Home ST cancels a still-pending transfer, revoking an offer still waiting at the host.
	 */
	decline: ( transferId: number ): Promise< Transfer > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/transfers/${ transferId }/decline`,
			method: 'POST',
		} ),

	/**
	 * Host ST reviews a waiting offer, shown like a parsed import file.
	 */
	review: ( transferId: number ): Promise< TransferReview > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/transfers/${ transferId }/review`,
		} ),

	/**
	 * Host ST accepts a waiting offer with the same decisions an import commit takes.
	 */
	accept: (
		transferId: number,
		resolutions: ImportResolutions
	): Promise< TransferAcceptResult > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/transfers/${ transferId }/accept`,
			method: 'POST',
			data: { resolutions },
		} ),

	/**
	 * Host ST refuses a waiting offer.
	 */
	refuse: ( transferId: number ): Promise< Transfer > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/transfers/${ transferId }/refuse`,
			method: 'POST',
		} ),

	/**
	 * Host ST ends a visit.
	 */
	sendHome: ( transferId: number ): Promise< Transfer > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/transfers/${ transferId }/send-home`,
			method: 'POST',
		} ),

	/**
	 * Host ST keeps a visiting character for good.
	 */
	retain: ( transferId: number ): Promise< Transfer > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/transfers/${ transferId }/retain`,
			method: 'POST',
		} ),

	/**
	 * Either side turns keep-current on or off for an open visit.
	 */
	keepCurrent: ( transferId: number, on: boolean ): Promise< Transfer > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/transfers/${ transferId }/keep-current`,
			method: 'POST',
			data: { on },
		} ),

	/**
	 * Host ST agrees to keep a visiting character current, after review.
	 */
	keepCurrentAccept: ( transferId: number ): Promise< Transfer > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/transfers/${ transferId }/keep-current/accept`,
			method: 'POST',
		} ),

	/**
	 * Host ST shares a free-text note about a visiting character with its real home.
	 */
	note: ( transferId: number, note: string ): Promise< { ok: boolean } > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/transfers/${ transferId }/note`,
			method: 'POST',
			data: { note },
		} ),
} );

// ---------------------------------------------------------------------------
// Submissions
// ---------------------------------------------------------------------------

/**
 * REST client for one chronicle's player-sent Grapevine files: sending one (anyone signed in), withdrawing your own,
 * and a Storyteller's review, verification check, accept, and refuse.
 */
export const submissions = ( gameSlug: string ) => ( {
	/**
	 * This chronicle's own waiting submissions, newest first.
	 */
	list: (): Promise< Submission[] > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/submissions` } ),

	/**
	 * Reads an uploaded file and reports what it holds, storing nothing yet.
	 */
	preview: ( file: File ): Promise< SubmissionPreviewResponse > => {
		const body = new FormData();
		body.append( 'file', file );
		return apiFetch( {
			path: `${ BASE }/${ gameSlug }/submissions/preview`,
			method: 'POST',
			body,
		} );
	},

	/**
	 * Sends a file: picks the character (when the file holds more than one) and joining/visiting.
	 */
	create: (
		file: File,
		arrival: 'joining' | 'visiting',
		options?: {
			characterIndex?: number;
			homeChronicle?: string;
			keepCurrent?: boolean;
		}
	): Promise< Submission > => {
		const body = new FormData();
		body.append( 'file', file );
		body.append( 'arrival', arrival );
		if ( options?.characterIndex !== undefined ) {
			body.append( 'character_index', String( options.characterIndex ) );
		}
		if ( options?.homeChronicle ) {
			body.append( 'home_chronicle', options.homeChronicle );
		}
		if ( options?.keepCurrent ) {
			body.append( 'keep_current', '1' );
		}
		return apiFetch( {
			path: `${ BASE }/${ gameSlug }/submissions`,
			method: 'POST',
			body,
		} );
	},

	/**
	 * The sender withdraws their own still-waiting submission.
	 */
	withdraw: ( submissionId: number ): Promise< Submission > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/submissions/${ submissionId }/withdraw`,
			method: 'POST',
		} ),

	/**
	 * Storyteller reviews a waiting submission, shown like a parsed import file.
	 */
	review: ( submissionId: number ): Promise< SubmissionReview > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/submissions/${ submissionId }/review`,
		} ),

	/**
	 * Checks a waiting submission's own verification code, if it carries one.
	 */
	verification: ( submissionId: number ): Promise< SubmissionVerification > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/submissions/${ submissionId }/verification`,
		} ),

	/**
	 * Storyteller accepts a waiting submission with the same decisions an import commit takes.
	 */
	accept: (
		submissionId: number,
		resolutions: ImportResolutions,
		arrival?: 'joining' | 'visiting'
	): Promise< SubmissionAcceptResult > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/submissions/${ submissionId }/accept`,
			method: 'POST',
			data: { resolutions, ...( arrival ? { arrival } : {} ) },
		} ),

	/**
	 * Storyteller refuses a waiting submission.
	 */
	refuse: ( submissionId: number, note?: string ): Promise< Submission > =>
		apiFetch( {
			path: `${ BASE }/${ gameSlug }/submissions/${ submissionId }/refuse`,
			method: 'POST',
			data: note ? { note } : {},
		} ),
} );

/**
 * The caller's own last submissions across every chronicle they've sent one to, newest first.
 */
export const mySubmissions = () => ( {
	list: (): Promise< Submission[] > =>
		apiFetch( { path: `${ BASE }/my/submissions` } ),
} );

// ---------------------------------------------------------------------------
// Verification
// ---------------------------------------------------------------------------

/**
 * Resolves a short verification code (minted by exporting a character with the `verify` option) to what was attested
 * at issue time, plus whether it still matches the character today.
 */
export const verification = () => ( {
	resolve: ( code: string ): Promise< VerifyResponse > =>
		apiFetch( {
			path: `${ BASE }/verify/${ encodeURIComponent( code ) }`,
		} ),
} );

// ---------------------------------------------------------------------------
// Translations — site-wide
// ---------------------------------------------------------------------------

export interface TranslationUsage {
	block: string;
	section_type: string;
	role: string;
}

export type TranslationStatus =
	'draft' | 'needs_review' | 'approved' | 'conflict';

/**
 * One row of `list()`: a catalog term left-joined with its translation for the requested locale.
 */
export interface TranslationRow {
	id: string;
	source_key: string;
	source_text: string;
	used_in: TranslationUsage[];
	first_seen: string;
	last_seen: string | null;
	translation_id: string | null;
	translation: string | null;
	status: TranslationStatus | null;
	context: string | null;
}

export interface TranslationFilters {
	status?: 'untranslated' | TranslationStatus;
	block?: string;
	search?: string;
	has_translation?: boolean;
}

export interface TranslationStats {
	locale: string;
	total: number;
	translated: number;
	untranslated: number;
	by_status: Record< TranslationStatus, number >;
	by_block: Record< string, { total: number; translated: number } >;
}

export interface TranslationLocales {
	/**
	 * Locales with at least one real translation row already.
	 */
	with_rows: string[];
	/**
	 * Every locale WordPress itself has installed, en_US always first.
	 */
	installed: string[];
}

export interface TranslationBulkRow {
	source_text: string;
	translation: string;
	status?: TranslationStatus;
}

export interface TranslationBulkResult {
	updated: number;
	skipped: number;
}

export interface TranslationImportSample {
	source_text: string;
	outcome: 'added' | 'updated' | 'unmatched' | 'conflict';
	existing?: string;
	incoming?: string;
}

export interface TranslationImportResult {
	added: number;
	updated: number;
	unchanged: number;
	unmatched: number;
	conflicts: number;
	sample: TranslationImportSample[];
	dry_run: boolean;
}

/**
 * REST client for catalog term translation.
 */
export const translations = {
	/**
	 * One page of catalog terms for `locale`, left-joined with their translation.
	 */
	list: (
		locale: string,
		filters: TranslationFilters = {},
		page = 1,
		perPage = 100
	): Promise< {
		items: TranslationRow[];
		total: number;
		totalPages: number;
	} > =>
		fetchPage< TranslationRow >( {
			path: `${ BASE }/translations${ toQuery( {
				locale,
				...filters,
				page,
				per_page: perPage,
			} as Record< string, unknown > ) }`,
		} ),

	/**
	 * Per-locale totals, per-status counts, and a per-block breakdown, for the progress display.
	 */
	stats: ( locale: string ): Promise< TranslationStats > =>
		apiFetch( {
			path: `${ BASE }/translations/progress${ toQuery( { locale } ) }`,
		} ),

	/**
	 * Locales with real rows already, plus every locale WordPress itself has installed.
	 */
	locales: (): Promise< TranslationLocales > =>
		apiFetch( { path: `${ BASE }/translations/locales` } ),

	/**
	 * Creates or replaces one term's translation for a locale, by an existing string_id or a bare source_text.
	 */
	save: (
		locale: string,
		term: { stringId?: string; sourceText?: string },
		translation: string,
		status: TranslationStatus = 'draft'
	): Promise< {
		id: string;
		string_id: string;
		locale: string;
		translation: string;
		status: TranslationStatus;
	} > =>
		apiFetch( {
			path: `${ BASE }/translations`,
			method: 'POST',
			data: {
				locale,
				string_id: term.stringId,
				source_text: term.sourceText,
				translation,
				status,
			},
		} ),

	/**
	 * Updates an existing translation row's own translation text and/or status.
	 */
	update: (
		id: string,
		data: Partial< { translation: string; status: TranslationStatus } >
	): Promise< unknown > =>
		apiFetch( {
			path: `${ BASE }/translations/${ id }`,
			method: 'PATCH',
			data,
		} ),

	remove: ( id: string ): Promise< void > =>
		apiFetch( {
			path: `${ BASE }/translations/${ id }`,
			method: 'DELETE',
		} ),

	/**
	 * Bulk-sets many rows at once by source_text.
	 */
	bulk: (
		locale: string,
		rows: TranslationBulkRow[]
	): Promise< TranslationBulkResult > =>
		apiFetch( {
			path: `${ BASE }/translations/bulk`,
			method: 'POST',
			data: { locale, rows },
		} ),

	/**
	 * Builds the CSV export download URL for the current filters, matching `list()`'s own filter vocabulary exactly.
	 */
	exportUrl: ( locale: string, filters: TranslationFilters = {} ): string => {
		const params = new URLSearchParams( { locale } );
		if ( filters.status ) {
			params.set( 'status', filters.status );
		}
		if ( filters.block ) {
			params.set( 'block', filters.block );
		}
		if ( filters.search ) {
			params.set( 'search', filters.search );
		}
		if ( filters.has_translation !== undefined ) {
			params.set(
				'has_translation',
				filters.has_translation ? '1' : '0'
			);
		}
		params.set( '_wpnonce', window.beyondElysium?.nonce ?? '' );

		const root =
			window.beyondElysium?.restUrl ??
			`${ window.location.origin }/wp-json/be/v1/`;
		return `${ root }translations/export?${ params.toString() }`;
	},

	/**
	 * Uploads a CSV for import.
	 */
	import: (
		locale: string,
		file: File,
		dryRun: boolean
	): Promise< TranslationImportResult > => {
		const body = new FormData();
		body.append( 'locale', locale );
		body.append( 'dry_run', dryRun ? '1' : '0' );
		body.append( 'file', file );
		return apiFetch( {
			path: `${ BASE }/translations/import-csv`,
			method: 'POST',
			body,
		} );
	},

	/**
	 * Re-walks the real catalog and refreshes the string index against it.
	 */
	rescan: (): Promise< {
		added: number;
		updated: number;
		orphaned: number;
	} > =>
		apiFetch( { path: `${ BASE }/translations/rescan`, method: 'POST' } ),
};

// ---------------------------------------------------------------------------
// Mail log (game-scoped)
// ---------------------------------------------------------------------------

/**
 * REST client factory for a chronicle's mail log.
 */
export const mailLog = ( gameSlug: string ) => ( {
	/**
	 * One page of the chronicle's log, newest first, with its totals.
	 */
	list: (
		params: MailLogParams = {}
	): Promise< {
		items: MailLogEntry[];
		total: number;
		totalPages: number;
	} > =>
		fetchPage< MailLogEntry >( {
			path: `${ BASE }/${ gameSlug }/mail-log${ toQuery(
				params as Record< string, unknown >
			) }`,
		} ),

	/**
	 * The kinds, results and periods the filters offer, and how many days rows are kept.
	 */
	options: (): Promise< MailLogOptions > =>
		apiFetch( { path: `${ BASE }/${ gameSlug }/mail-log/options` } ),
} );

// ---------------------------------------------------------------------------
// Default export: grouped API object
// ---------------------------------------------------------------------------

/**
 * The full REST API client, grouping every resource's client object under one default export for convenient
 * single-import usage throughout the plugin.
 */
const api = {
	games,
	schemaBlocks,
	creatureStacks,
	templates,
	templatesGlobal,
	approvalRules,
	uploadBylaws,
	characters,
	changes,
	notices,
	home,
	compendium,
	myChangesAcrossGames,
	snapshots,
	sheetStyle,
	sheets,
	temporaryState,
	reports,
	experience,
	resourcePools,
	plots,
	apr,
	plotEntries,
	connections,
	queryFields,
	query,
	worldObjects,
	itemsCatalog,
	locations,
	secrets,
	factions,
	positions,
	attachments,
	sessions,
	castings,
	releaseBatches,
	downtime,
	myQueue,
	npcs,
	boons,
	gexImport,
	gameImport,
	verification,
	transfers,
	submissions,
	mySubmissions,
	wpUsers,
	gameMembers,
	chroniclePlayers,
	joinRequests,
	staffGrants,
	catalog,
	bot,
	discordLinks,
	coordinator,
	authorizationSettings,
	dataManagement,
	gameStats,
	setupStatus,
	creationTally,
	characterDraft,
	catalogCorrections,
	catalogVariants,
	docs,
	credits,
	aiAssist,
	aiAssistSite,
	signing,
	translations,
	mailLog,
};
export default api;
