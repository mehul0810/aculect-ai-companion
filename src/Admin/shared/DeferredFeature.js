import { useEffect, useState } from '@wordpress/element';
import { Button, Notice } from '@wordpress/components';

/**
 * Load a tab feature without losing the caller's existing payload on failure.
 *
 * @param {Object}   props              Component properties.
 * @param {Function} props.loader       Dynamic module loader.
 * @param {string}   props.name         Named module export.
 * @param {string}   props.label        Human-readable feature name.
 * @param {Object}   props.featureProps Original feature properties.
 */
export function DeferredFeature( { loader, name, label, featureProps } ) {
	const [ attempt, setAttempt ] = useState( 0 );
	const [ result, setResult ] = useState( null );

	useEffect( () => {
		let active = true;
		setResult( null );
		loader()
			.then( ( module ) => {
				if ( active ) {
					setResult(
						module[ name ]
							? { Component: module[ name ] }
							: { error: true }
					);
				}
			} )
			.catch( () => {
				if ( active ) {
					setResult( { error: true } );
				}
			} );
		return () => {
			active = false;
		};
	}, [ loader, name, attempt ] );

	if ( result?.error ) {
		return (
			<Notice status="error" isDismissible={ false }>
				{ label } could not load.{ ' ' }
				<Button
					variant="link"
					onClick={ () => setAttempt( ( value ) => value + 1 ) }
				>
					Try again
				</Button>
			</Notice>
		);
	}
	if ( ! result ) {
		return <div role="status">Loading { label }…</div>;
	}
	const { Component } = result;
	return <Component { ...featureProps } />;
}
