import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import {
	hydratedTabsFromData,
	mergeSettingsPayload,
	normalizeTabName,
	settingsPayloadFetchUrl,
	tabNameIsHydrated,
} from '../../src/admin-tab-hydration.mjs';

const ADMIN_APP_SOURCE = readFileSync(
	new URL( '../../src/index.js', import.meta.url ),
	'utf8'
);
const ACCESSIBLE_TABS_SOURCE = readFileSync(
	new URL( '../../src/accessible-tabs.mjs', import.meta.url ),
	'utf8'
);

test( 'normalizes legacy tab aliases', () => {
	assert.equal( normalizeTabName( 'about' ), 'overview' );
	assert.equal( normalizeTabName( 'connectors' ), 'connect' );
	assert.equal( normalizeTabName( 'activity' ), 'activity' );
} );

test( 'uses server-provided hydrated tabs when present', () => {
	const data = { hydratedTabs: [ 'overview', 'connect', 'connections' ] };
	const fallbackTabs = [ 'overview', 'connect', 'activity' ];

	assert.deepEqual( hydratedTabsFromData( data, fallbackTabs ), [
		'overview',
		'connect',
		'connections',
	] );
	assert.equal(
		tabNameIsHydrated( 'connections', data, fallbackTabs ),
		true
	);
	assert.equal( tabNameIsHydrated( 'activity', data, fallbackTabs ), false );
} );

test( 'normalizes settings payload fetches to the current admin origin', () => {
	assert.equal(
		settingsPayloadFetchUrl(
			'https://example.com/wp-json/aculect-ai-companion/v1/settings-payload',
			'abilities',
			'https://admin.example.test/wp-admin/options-general.php?page=aculect-ai-companion'
		),
		'https://admin.example.test/wp-json/aculect-ai-companion/v1/settings-payload?tab=abilities'
	);
} );

test( 'falls back to all local tabs when old payloads omit hydration metadata', () => {
	const fallbackTabs = [ 'overview', 'connect', 'activity' ];

	assert.deepEqual( hydratedTabsFromData( {}, fallbackTabs ), fallbackTabs );
	assert.equal( tabNameIsHydrated( 'activity', {}, fallbackTabs ), true );
	assert.equal( tabNameIsHydrated( 'about', {}, fallbackTabs ), true );
} );

test( 'merges lazy tab payloads without clearing previously hydrated tab data', () => {
	const currentData = {
		hydratedTabs: [ 'overview', 'connections' ],
		sessions: [ { id: 1 } ],
		revokedSessions: [ { id: 2 } ],
		activity: { total: 0, items: [] },
	};
	const payload = {
		payloadTab: 'activity',
		hydratedTabs: [ 'overview', 'activity' ],
		sessions: [],
		revokedSessions: [],
		activity: { total: 3, items: [ { id: 3 } ] },
	};

	assert.deepEqual(
		mergeSettingsPayload( currentData, payload, 'activity' ),
		{
			hydratedTabs: [ 'overview', 'connections', 'activity' ],
			payloadTab: 'activity',
			sessions: [ { id: 1 } ],
			revokedSessions: [ { id: 2 } ],
			activity: { total: 3, items: [ { id: 3 } ] },
		}
	);
} );

test( 'keeps learning payloads scoped to the learning tab', () => {
	const currentData = {
		hydratedTabs: [ 'overview', 'learning' ],
		learningSuggestions: {
			summary: { total: 1 },
			items: [ { id: 'learn_1' } ],
		},
		memoryRecords: {
			summary: { total: 1 },
			items: [ { key: 'memory_1' } ],
		},
		incidentReports: {
			summary: { total: 1 },
			items: [ { report_id: 'incident_1' } ],
		},
	};
	const payload = {
		payloadTab: 'activity',
		hydratedTabs: [ 'overview', 'activity' ],
		learningSuggestions: {
			summary: { total: 0 },
			items: [],
		},
		memoryRecords: {
			summary: { total: 0 },
			items: [],
		},
		incidentReports: {
			summary: { total: 0 },
			items: [],
		},
		activity: { total: 2, items: [ { id: 2 } ] },
	};

	assert.deepEqual(
		mergeSettingsPayload( currentData, payload, 'activity' ),
		{
			hydratedTabs: [ 'overview', 'learning', 'activity' ],
			payloadTab: 'activity',
			learningSuggestions: {
				summary: { total: 1 },
				items: [ { id: 'learn_1' } ],
			},
			memoryRecords: {
				summary: { total: 1 },
				items: [ { key: 'memory_1' } ],
			},
			incidentReports: {
				summary: { total: 1 },
				items: [ { report_id: 'incident_1' } ],
			},
			activity: { total: 2, items: [ { id: 2 } ] },
		}
	);
} );

test( 'admin app removes the retired internal links tab surface', () => {
	assert.doesNotMatch(
		ADMIN_APP_SOURCE,
		/{ name: 'links-map', title: 'Internal Links', icon: category }/
	);
	assert.doesNotMatch(
		ADMIN_APP_SOURCE,
		/function InternalLinksDashboard\( \{ data, internalLinksMap \} \)/
	);
	assert.doesNotMatch( ADMIN_APP_SOURCE, /name="links_state"/ );
	assert.doesNotMatch( ADMIN_APP_SOURCE, /name="links_post_type"/ );
	assert.doesNotMatch( ADMIN_APP_SOURCE, /name="links_min_inbound"/ );
	assert.doesNotMatch(
		ADMIN_APP_SOURCE,
		/<InternalLinksTable items=\{ items \} \/>/
	);
} );

const activitySource = ( component ) =>
	readFileSync(
		new URL(
			`../../src/Admin/activity/${ component }.js`,
			import.meta.url
		),
		'utf8'
	);

test( 'activity admin view uses DataViews while preserving server filters and table fallback', () => {
	assert.match(
		activitySource( 'ActivityDataViews' ),
		/function ActivityDataViews\( \{ activity \} \)/
	);
	assert.match(
		activitySource( 'ActivityDataViews' ),
		/if \( ! DataViewsComponent \|\| ! filterSortAndPaginateRows \) \{\s*return <ActivityTable activity=\{ activity \} \/>;\s*\}/s
	);
	assert.match(
		activitySource( 'ActivityDataViews' ),
		/defaultLayouts=\{\s*isConstrainedAdminWidth\s*\?\s*DATA_VIEW_CONNECTION_LIST_LAYOUTS\s*:\s*DATA_VIEW_TABLE_LAYOUTS\s*\}/s
	);
	assert.match( ADMIN_APP_SOURCE, /name="activity_range"/ );
	assert.match( ADMIN_APP_SOURCE, /name="activity_status"/ );
	assert.match( ADMIN_APP_SOURCE, /name="activity_user"/ );
	assert.match( ADMIN_APP_SOURCE, /name="activity_assistant"/ );
	assert.match( ADMIN_APP_SOURCE, /name="activity_action"/ );
	assert.match( ADMIN_APP_SOURCE, /name="activity_search"/ );
	assert.match(
		ADMIN_APP_SOURCE,
		/<ActivityDataViews\s+activity=\{ activity \}\s*\/>/s
	);
} );

test( 'activity labels pre-auth refresh rejections as identity unavailable', () => {
	assert.match(
		activitySource( 'ActivityTable' ),
		/item\.context\?\.identity_status === 'unavailable_pre_auth'/
	);
	assert.match(
		activitySource( 'ActivityTable' ),
		/return 'Identity unavailable';/
	);
} );

test( 'learning review surfaces render behind explicit active-state checks', () => {
	assert.match(
		ADMIN_APP_SOURCE,
		/initialLearningSurface\( window\.location\.search \)/
	);
	assert.match(
		ADMIN_APP_SOURCE,
		/<section[^>]+aculect-learning-panel-suggestions[^>]+hidden=\{ activeSurface !== 'suggestions' \}/s
	);
	assert.match(
		ADMIN_APP_SOURCE,
		/<section[^>]+aculect-learning-panel-memory[^>]+hidden=\{ activeSurface !== 'memory' \}/s
	);
	assert.match(
		ADMIN_APP_SOURCE,
		/<section[^>]+aculect-learning-panel-incidents[^>]+hidden=\{ activeSurface !== 'incidents' \}/s
	);
	assert.match( ADMIN_APP_SOURCE, /<AccessibleTabList/ );
	assert.match( ACCESSIBLE_TABS_SOURCE, /role="tablist"/ );
	assert.match( ACCESSIBLE_TABS_SOURCE, /role="tab"/ );
	assert.match( ACCESSIBLE_TABS_SOURCE, /aria-selected=\{ selected \}/ );
	assert.match( ACCESSIBLE_TABS_SOURCE, /aria-controls=/ );
	assert.match( ACCESSIBLE_TABS_SOURCE, /tabIndex=\{ selected \? 0 : -1 \}/ );
	assert.doesNotMatch( ACCESSIBLE_TABS_SOURCE, /isPressed=/ );
	assert.doesNotMatch( ACCESSIBLE_TABS_SOURCE, /aria-pressed/ );
	assert.match(
		ACCESSIBLE_TABS_SOURCE,
		/'ArrowLeft', 'ArrowRight', 'Home', 'End'/
	);
	assert.doesNotMatch(
		ADMIN_APP_SOURCE,
		/Review MCP suggestions before they influence Aculect\s*Intelligence, and inspect incident reports/
	);
} );

test( 'merges diagnostic updates without clearing loaded logs', () => {
	const currentData = {
		hydratedTabs: [ 'overview', 'logs' ],
		diagnostics: {
			loggingEnabled: true,
			retentionDays: 30,
			logs: { total: 5, items: [ { id: 5 } ] },
		},
	};
	const payload = {
		payloadTab: 'advanced',
		hydratedTabs: [ 'overview', 'advanced' ],
		diagnostics: {
			loggingEnabled: false,
			retentionDays: 14,
			logs: { total: 0, items: [] },
		},
	};

	assert.deepEqual(
		mergeSettingsPayload( currentData, payload, 'advanced' ),
		{
			hydratedTabs: [ 'overview', 'logs', 'advanced' ],
			payloadTab: 'advanced',
			diagnostics: {
				loggingEnabled: false,
				retentionDays: 14,
				logs: { total: 5, items: [ { id: 5 } ] },
			},
		}
	);
} );

test( 'sample notice copy is explicit preview language', () => {
	assert.match(
		ADMIN_APP_SOURCE,
		/Preview data - these are examples, not real connections or activity\./
	);
} );

test( 'diagnostics expose bounded OAuth capacity recovery without rendering client secrets', () => {
	assert.match(
		ADMIN_APP_SOURCE,
		/function DiagnosticsOAuthCapacityPanel\( \{ data, oauthClients \} \)/
	);
	assert.match(
		ADMIN_APP_SOURCE,
		/revokeStaleOAuthClientAction[\s\S]*name="oauth_client_id"/
	);
	assert.match(
		ADMIN_APP_SOURCE,
		/These registrations have no live authorization code,[\s\S]*access token, or refresh token\./
	);
	assert.doesNotMatch( ADMIN_APP_SOURCE, /client_secret_hash/ );
} );

test( 'connections never use local preview rows or preview-only actions', () => {
	assert.doesNotMatch( ADMIN_APP_SOURCE, /sample-session-/ );
	assert.match(
		ADMIN_APP_SOURCE,
		/const sampleDataActive =\s*\n\s*Boolean\( sampleData\.enabled \) &&/s
	);
	assert.match(
		ADMIN_APP_SOURCE,
		/Array\.isArray\( sampleData\.appliedTabs \)[\s\S]*sampleData\.appliedTabs\.includes\( activeTab\.name \)/s
	);
} );

test( 'real connection state stays separate from sample rows in the connections dashboard', () => {
	assert.match(
		ADMIN_APP_SOURCE,
		/const hasRealActiveConnections = activeSessionCount > 0;/
	);
	assert.match(
		ADMIN_APP_SOURCE,
		/const shouldShowAccessControl =\s*\n\s*hasRealActiveConnections &&\s*\n\s*Boolean\(/s
	);
	assert.match(
		ADMIN_APP_SOURCE,
		/let accessStatusLabel = 'No active AI access';[\s\S]*else if \( hasRealActiveConnections \) \{\s*accessStatusLabel = 'AI access is active';/s
	);
	assert.match( ADMIN_APP_SOURCE, /\{ hasRealActiveConnections && \(/ );
} );
