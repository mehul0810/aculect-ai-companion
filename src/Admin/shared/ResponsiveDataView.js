import { useEffect, useState } from '@wordpress/element';

export const CONSTRAINED_ADMIN_MEDIA_QUERY = '(max-width: 782px)';
export const DATA_VIEW_TABLE_LAYOUTS = { table: true };
export const DATA_VIEW_CONNECTION_LIST_LAYOUTS = { list: true };

export function useMediaQuery( query ) {
	const getMatches = () =>
		typeof window !== 'undefined' &&
		typeof window.matchMedia === 'function' &&
		window.matchMedia( query ).matches;
	const [ matches, setMatches ] = useState( getMatches );
	useEffect( () => {
		if (
			typeof window === 'undefined' ||
			typeof window.matchMedia !== 'function'
		) {
			return undefined;
		}

		const mediaQueryList = window.matchMedia( query );
		const handleChange = ( event ) => setMatches( event.matches );
		setMatches( mediaQueryList.matches );

		if ( typeof mediaQueryList.addEventListener === 'function' ) {
			mediaQueryList.addEventListener( 'change', handleChange );
			return () =>
				mediaQueryList.removeEventListener( 'change', handleChange );
		}

		mediaQueryList.addListener( handleChange );

		return () => mediaQueryList.removeListener( handleChange );
	}, [ query ] );

	return matches;
}

export function ConnectionResponsiveField( { label, children } ) {
	return (
		<div className="aculect-ai-companion-connection-list-field">
			<span className="aculect-ai-companion-connection-list-field__label">
				{ label }
			</span>
			<div className="aculect-ai-companion-connection-list-field__value">
				{ children }
			</div>
		</div>
	);
}
