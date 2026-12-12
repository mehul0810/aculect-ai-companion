import { useEffect, useState } from '@wordpress/element';

export function useDataViewsModule() {
	const [ module, setModule ] = useState( null );
	const [ attempt, setAttempt ] = useState( 0 );

	useEffect( () => {
		let active = true;
		setModule( null );
		import( /* webpackChunkName: "feature-dataviews" */ './data-views' )
			.then( ( nextModule ) => {
				if ( active ) {
					setModule( nextModule );
				}
			} )
			.catch( () => {
				if ( active ) {
					setModule( { loadError: true } );
				}
			} );
		return () => {
			active = false;
		};
	}, [ attempt ] );

	return { ...module, retry: () => setAttempt( ( value ) => value + 1 ) };
}
