import { Icon, chartBar, shield } from '@wordpress/icons';
import { activityUserName, activityBreakdown } from './ActivityTable';

function ActivityInsightList( { title, items, emptyText } ) {
	return (
		<div className="aculect-ai-companion-activity-insight-list">
			<h3>{ title }</h3>
			{ items.length === 0 ? (
				<p>{ emptyText }</p>
			) : (
				<ul>
					{ items.map( ( item ) => (
						<li key={ item.label }>
							<span>{ item.label }</span>
							<strong>{ item.count }</strong>
						</li>
					) ) }
				</ul>
			) }
		</div>
	);
}

export function ActivityInsights( { activity } ) {
	const items = Array.isArray( activity?.items ) ? activity.items : [];
	const actionBreakdown = activityBreakdown(
		items,
		( item ) => item.action || 'Unknown action'
	);
	const userBreakdown = activityBreakdown( items, activityUserName );

	return (
		<aside className="aculect-ai-companion-activity-sidebar">
			<div className="aculect-ai-companion-side-panel">
				<div className="aculect-ai-companion-side-panel__heading">
					<span className="aculect-ai-companion-side-panel__icon">
						<Icon icon={ chartBar } size={ 20 } />
					</span>
					<h3>Activity trend</h3>
				</div>
				<p>
					{ activity.total || 0 } sanitized records match the current
					filters across { activity.totalPages || 1 } page
					{ activity.totalPages === 1 ? '' : 's' }.
				</p>
			</div>
			<ActivityInsightList
				title="Action breakdown"
				items={ actionBreakdown }
				emptyText="No actions match the current filters."
			/>
			<ActivityInsightList
				title="Top active users"
				items={ userBreakdown }
				emptyText="No connected users appear in this result set."
			/>
			<div className="aculect-ai-companion-side-panel">
				<div className="aculect-ai-companion-side-panel__heading">
					<span className="aculect-ai-companion-side-panel__icon">
						<Icon icon={ shield } size={ 20 } />
					</span>
					<h3>Privacy posture</h3>
				</div>
				<p>
					IP addresses are omitted from this dashboard. Details are
					limited to sanitized audit context and never include raw
					request bodies, tokens, OAuth codes, or secrets.
				</p>
			</div>
		</aside>
	);
}
