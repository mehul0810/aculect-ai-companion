import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { test } from 'node:test';
import assert from 'node:assert/strict';

const read = ( path ) =>
	readFileSync( new URL( `../../${ path }`, import.meta.url ), 'utf8' );

test( 'feature-only code and styles are deferred from the admin entry', () => {
	const entry = read( 'src/index.js' );
	const features = read( 'src/Admin/shared/DeferredFeatures.js' );
	for ( const name of [ 'skills', 'changelog', 'memory', 'readiness' ] ) {
		assert.match(
			features,
			new RegExp( `webpackChunkName: "feature-${ name }"` )
		);
	}
	assert.doesNotMatch(
		entry,
		/import .*from '\.\/Admin\/(skills|changelog|memory|diagnostics)\//
	);
	const styles = read( 'src/style.scss' );
	assert.doesNotMatch( styles, /dataviews\/build-style|styles\/tab-panels/ );
	assert.match( read( 'src/Admin/shared/data-views.js' ), /dataviews\.scss/ );
	assert.match(
		read( 'src/Admin/shared/dataviews.scss' ),
		/dataviews\/build-style\/style\.css/
	);
	assert.match(
		read( 'src/Admin/skills/SkillsDashboard.js' ),
		/styles\/_skills\.scss/
	);
	assert.match(
		read( 'src/Admin/changelog/ChangelogDashboard.js' ),
		/styles\/_changelog\.scss/
	);
	assert.match(
		read( 'src/Admin/diagnostics/AgentReadinessPanel.js' ),
		/agent-readiness\.scss/
	);
} );

test( 'deferred loading has in-place retry, cleanup and forwards caller data', () => {
	const feature = read( 'src/Admin/shared/DeferredFeature.js' );
	assert.match( feature, /role="status"/ );
	assert.match( feature, /status="error"/ );
	assert.match( feature, /setAttempt/ );
	assert.match( feature, /active = false/ );
	assert.match( feature, /<Component \{ \.\.\.featureProps \} \/>/ );
	const dataview = read( 'src/Admin/shared/useDataViewsModule.js' );
	assert.match( dataview, /feature-dataviews/ );
	assert.match( dataview, /retry:.*setAttempt/ );
	assert.match( dataview, /active = false/ );
	assert.doesNotMatch(
		read( 'src/index.js' ),
		/window\.location\.reload\(\)/
	);
} );

test( 'both shared stylesheet enqueues opt into the RTL replacement', () => {
	assert.match(
		read( 'src/Admin/SettingsStyles.php' ),
		/wp_style_add_data\([^\n]+, 'rtl', 'replace' \)/
	);
	for ( const file of [ 'SettingsPage.php', 'ApprovalTab.php' ] ) {
		assert.match(
			read( `src/Admin/${ file }` ),
			/SettingsStyles::enqueue\(/
		);
	}
} );

test( 'deferred feature retries a failed load and forwards the original payload', async () => {
	const tooling = createRequire(
		import.meta.resolve( '@wordpress/scripts/package.json' )
	);
	const { transformSync } = tooling( '@babel/core' );
	const { runInNewContext } = await import( 'node:vm' );
	const code = transformSync( read( 'src/Admin/shared/DeferredFeature.js' ), {
		babelrc: false,
		configFile: false,
		plugins: [
			[ '@babel/plugin-transform-react-jsx', { pragma: 'h' } ],
			'@babel/plugin-transform-modules-commonjs',
		],
	} ).code;
	const state = [];
	let cursor = 0;
	let dependencies;
	let pendingEffect;
	const exports = {};
	const h = ( type, props, ...children ) => ( {
		type,
		props: props || {},
		children,
	} );
	runInNewContext( code, {
		exports,
		h,
		require( name ) {
			if ( name === '@wordpress/components' ) {
				return { Button: 'Button', Notice: 'Notice' };
			}
			return {
				useState( initial ) {
					const index = cursor++;
					if ( ! ( index in state ) ) {
						state[ index ] = initial;
					}
					return [
						state[ index ],
						( value ) => {
							state[ index ] =
								typeof value === 'function'
									? value( state[ index ] )
									: value;
						},
					];
				},
				useEffect( effect, nextDependencies ) {
					if (
						! dependencies ||
						nextDependencies.some(
							( value, index ) => value !== dependencies[ index ]
						)
					) {
						dependencies = nextDependencies;
						pendingEffect = effect;
					}
				},
			};
		},
	} );
	const payload = { saved: 'keep me' };
	let calls = 0;
	const Component = () => null;
	const props = {
		loader: () =>
			++calls === 1
				? Promise.reject( Error( 'offline' ) )
				: Promise.resolve( { Feature: Component } ),
		name: 'Feature',
		label: 'Feature',
		featureProps: payload,
	};
	const render = () => {
		cursor = 0;
		return exports.DeferredFeature( props );
	};
	assert.equal( render().props.role, 'status' );
	pendingEffect();
	await new Promise( ( resolve ) => setImmediate( resolve ) );
	let tree = render();
	assert.equal( tree.type, 'Notice' );
	tree.children.find( ( child ) => child?.type === 'Button' ).props.onClick();
	render();
	pendingEffect();
	await new Promise( ( resolve ) => setImmediate( resolve ) );
	tree = render();
	assert.equal( tree.type, Component );
	assert.equal( tree.props.saved, payload.saved );
	assert.equal( calls, 2 );
} );
