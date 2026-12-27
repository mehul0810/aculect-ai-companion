export function isSampleRecord( value ) {
	return value?.is_sample === true || value?.isSample === true;
}

export function SampleBadge( { label = 'Sample' } ) {
	return <span className="aculect-ai-companion-sample-badge">{ label }</span>;
}
