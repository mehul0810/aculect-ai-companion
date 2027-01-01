import { EmptyState } from '../shared/EmptyState';
import { isSampleRecord, SampleBadge } from '../shared/SampleBadge';

function LogContext( { context } ) {
	const hasContext =
		context &&
		typeof context === 'object' &&
		Object.keys( context ).length > 0;

	if ( ! hasContext ) {
		return <span className="aculect-ai-companion-muted">None</span>;
	}

	return (
		<details className="aculect-ai-companion-log-context">
			<summary>View</summary>
			<pre>{ JSON.stringify( context, null, 2 ) }</pre>
		</details>
	);
}

export function LogsTable( { logs } ) {
	const items = Array.isArray( logs?.items ) ? logs.items : [];

	if ( items.length === 0 ) {
		return (
			<EmptyState title="No diagnostic logs">
				No diagnostic logs have been recorded yet.
			</EmptyState>
		);
	}

	return (
		<div className="aculect-ai-companion-log-table-wrap">
			<table className="widefat striped aculect-ai-companion-log-table">
				<thead>
					<tr>
						<th>Time</th>
						<th>Level</th>
						<th>Event</th>
						<th>Provider</th>
						<th>Status</th>
						<th>Error</th>
						<th>Message</th>
						<th>Context</th>
					</tr>
				</thead>
				<tbody>
					{ items.map( ( item ) => (
						<tr key={ item.id }>
							<td>
								<strong>{ item.created_at }</strong>
								{ isSampleRecord( item ) && (
									<SampleBadge label="Preview" />
								) }
							</td>
							<td>
								<span
									className={ `aculect-ai-companion-log-level is-${ item.level }` }
								>
									{ item.level || 'info' }
								</span>
							</td>
							<td>
								<code>{ item.event }</code>
							</td>
							<td>{ item.provider || '-' }</td>
							<td>{ item.http_status || '-' }</td>
							<td>{ item.error_code || '-' }</td>
							<td>{ item.message || '-' }</td>
							<td>
								<LogContext context={ item.context } />
							</td>
						</tr>
					) ) }
				</tbody>
			</table>
		</div>
	);
}

export function activityAssistantName( item ) {
	return item.client_name || item.provider || item.client_id || 'Assistant';
}

export function activityUserName( item ) {
	if ( item.user ) {
		return item.user;
	}
	if ( item.context?.identity_status === 'unavailable_pre_auth' ) {
		return 'Identity unavailable';
	}

	return item.user_id ? `User #${ item.user_id }` : 'Unknown user';
}

export function activityTargetLabel( item ) {
	const targetType = item.target_type || 'site';

	return item.target_id ? `${ targetType } #${ item.target_id }` : targetType;
}

export function activityBreakdown( items, getLabel ) {
	const counts = items.reduce( ( totals, item ) => {
		const label = getLabel( item );

		return {
			...totals,
			[ label ]: ( totals[ label ] || 0 ) + 1,
		};
	}, {} );

	return Object.entries( counts )
		.map( ( [ label, count ] ) => ( { label, count } ) )
		.sort(
			( a, b ) => b.count - a.count || a.label.localeCompare( b.label )
		)
		.slice( 0, 5 );
}

function ActivityStatusPill( { status } ) {
	const normalizedStatus = status === 'error' ? 'error' : 'success';

	return (
		<span
			className={ `aculect-ai-companion-activity-status is-${ normalizedStatus }` }
		>
			{ normalizedStatus === 'error' ? 'Failed' : 'Success' }
		</span>
	);
}

export function activityStatusLabel( status ) {
	return status === 'error' ? 'Failed' : 'Success';
}

export function ActivityResultCell( { item } ) {
	return (
		<>
			<ActivityStatusPill status={ item.status } />
			{ item.error_code && (
				<span className="aculect-ai-companion-activity-error-code">
					{ item.error_code }
				</span>
			) }
		</>
	);
}

export function ActivityDetailsCell( { item } ) {
	return (
		<div className="aculect-ai-companion-data-view__stack">
			<span>{ item.message || '-' }</span>
			<LogContext context={ item.context } />
		</div>
	);
}

export function ActivityTable( { activity } ) {
	const items = Array.isArray( activity?.items ) ? activity.items : [];

	if ( items.length === 0 ) {
		return (
			<EmptyState title="No connected AI activity">
				No connected AI activity has been recorded yet.
			</EmptyState>
		);
	}

	return (
		<div className="aculect-ai-companion-activity-table-wrap">
			<table className="widefat striped aculect-ai-companion-activity-table">
				<thead>
					<tr>
						<th>Time</th>
						<th>User</th>
						<th>Assistant</th>
						<th>Action</th>
						<th>Target</th>
						<th>Result</th>
						<th>Details</th>
					</tr>
				</thead>
				<tbody>
					{ items.map( ( item ) => (
						<tr key={ item.id }>
							<td data-label="Time">
								<strong className="aculect-ai-companion-activity-table__time">
									{ item.created_at }
								</strong>
								{ isSampleRecord( item ) && (
									<SampleBadge label="Preview" />
								) }
							</td>
							<td data-label="User">
								{ activityUserName( item ) }
							</td>
							<td data-label="Assistant">
								{ activityAssistantName( item ) }
							</td>
							<td data-label="Action">
								<code>{ item.action }</code>
							</td>
							<td data-label="Target">
								{ activityTargetLabel( item ) }
							</td>
							<td data-label="Result">
								<ActivityResultCell item={ item } />
							</td>
							<td data-label="Details">
								<ActivityDetailsCell item={ item } />
							</td>
						</tr>
					) ) }
				</tbody>
			</table>
		</div>
	);
}

export function normalizeActivityView( currentView, itemCount, isConstrained ) {
	const perPage = Math.max( 1, itemCount || 1 );
	const baseView = {
		...currentView,
		search: '',
		page: 1,
		perPage,
	};

	if ( isConstrained ) {
		return {
			...baseView,
			type: 'list',
			titleField: 'summary',
			descriptionField: 'timeSummary',
			showTitle: true,
			showDescription: true,
			fields: [
				'listUser',
				'listAssistant',
				'listTarget',
				'listResult',
				'listDetails',
			],
			layout: {
				density: 'balanced',
			},
		};
	}

	return {
		...baseView,
		type: 'table',
		titleField: undefined,
		descriptionField: undefined,
		showTitle: undefined,
		showDescription: undefined,
		fields: [
			'time',
			'user',
			'assistant',
			'action',
			'target',
			'result',
			'details',
		],
		layout: {
			density: 'balanced',
			styles: {
				time: {
					width: '15%',
				},
				user: {
					width: '14%',
				},
				assistant: {
					width: '16%',
				},
				action: {
					width: '12%',
				},
				target: {
					width: '12%',
				},
				result: {
					width: '12%',
				},
				details: {
					width: '19%',
				},
			},
		},
	};
}
