import { DeferredFeature } from './DeferredFeature';

const loadSkills = () =>
	import(
		/* webpackChunkName: "feature-skills" */ '../skills/SkillsDashboard'
	);
const loadChangelog = () =>
	import(
		/* webpackChunkName: "feature-changelog" */ '../changelog/ChangelogDashboard'
	);
const loadMemory = () =>
	import(
		/* webpackChunkName: "feature-memory" */ '../memory/MemoryRecordCard'
	);
const loadReadiness = () =>
	import(
		/* webpackChunkName: "feature-readiness" */ '../diagnostics/AgentReadinessPanel'
	);

export function SkillsDashboard( props ) {
	return (
		<DeferredFeature
			loader={ loadSkills }
			name="SkillsDashboard"
			label="Skills"
			featureProps={ props }
		/>
	);
}

export function ChangelogDashboard( props ) {
	return (
		<DeferredFeature
			loader={ loadChangelog }
			name="ChangelogDashboard"
			label="Changelog"
			featureProps={ props }
		/>
	);
}

export function MemoryRecordCard( props ) {
	return (
		<DeferredFeature
			loader={ loadMemory }
			name="MemoryRecordCard"
			label="Memory record"
			featureProps={ props }
		/>
	);
}

export function AgentReadinessPanel( props ) {
	return (
		<DeferredFeature
			loader={ loadReadiness }
			name="AgentReadinessPanel"
			label="Agent readiness"
			featureProps={ props }
		/>
	);
}
