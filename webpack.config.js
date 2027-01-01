// Retain wp-scripts' loaders, externals, dependency extraction and RTL generation.
const config = require( '@wordpress/scripts/config/webpack.config' );
const { mkdirSync, writeFileSync, readFileSync } = require( 'node:fs' );
const { createHash } = require( 'node:crypto' );
const { join } = require( 'node:path' );
const { execFileSync } = require( 'node:child_process' );

const cssIndex = config.plugins.findIndex(
	( plugin ) => plugin.constructor.name === 'MiniCssExtractPlugin'
);
const css = config.plugins[ cssIndex ];
// Webpack serializes this function into the client: no closures or build-time values.
function insert( link ) {
	if ( document.documentElement.dir === 'rtl' ) {
		// wp-scripts emits [name]-rtl.css without the content hash.
		link.href = link.href.replace(
			/\.([a-f0-9]{8})\.css$/,
			'-rtl.css?ver=$1'
		);
	}
	const shell = document.getElementById(
		'aculect-ai-companion-settings-style-css'
	);
	if ( shell ) {
		shell.before( link );
		return;
	}
	document.head.appendChild( link );
}
config.plugins[ cssIndex ] = new css.constructor( {
	...css.options,
	chunkFilename: '[name].[contenthash:8].css',
	insert,
} );

if ( config.mode === 'production' ) {
	config.plugins.push( {
		apply( compiler ) {
			compiler.hooks.afterEmit.tap( 'AculectAssets', ( compilation ) => {
				if ( compilation.errors.length ) {
					return;
				}
				const file = ( name ) =>
					name.split( '?' )[ 0 ].replace( /^\.\//, '' );
				const initial = new Set(
					compilation.entrypoints
						.get( 'index' )
						.getFiles()
						.map( file )
				);
				const assets = compilation.getAssets().map( ( asset ) => {
					const name = file( asset.name );
					const bytes = readFileSync(
						join( compiler.outputPath, name )
					);
					return {
						name,
						initial: initial.has(
							name.replace( /-rtl\.css$/, '.css' )
						),
						sha256: createHash( 'sha256' )
							.update( bytes )
							.digest( 'hex' ),
					};
				} );
				const directory = join( __dirname, 'artifacts/smoke/assets' );
				mkdirSync( directory, { recursive: true } );
				const groups = Object.fromEntries(
					Array.from(
						compilation.namedChunkGroups,
						( [ name, group ] ) => [
							name,
							group.getFiles().map( file ),
						]
					)
				);
				writeFileSync(
					join( directory, 'manifest.json' ),
					JSON.stringify( { assets, groups }, null, 2 ) + '\n'
				);
			} );
		},
	} );
}

if ( config.mode === 'development' ) {
	config.plugins.push( {
		apply( compiler ) {
			const widgets = join( __dirname, 'widgets' );
			const builder = join( __dirname, 'scripts/build-widgets.mjs' );
			compiler.hooks.afterCompile.tap(
				'AculectWidgets',
				( compilation ) => {
					compilation.contextDependencies.add( widgets );
					compilation.fileDependencies.add( builder );
				}
			);
			let built = false;
			compiler.hooks.watchRun.tap( 'AculectWidgets', () => {
				const changes = [
					...( compiler.modifiedFiles || [] ),
					...( compiler.removedFiles || [] ),
				];
				if (
					! built ||
					changes.some(
						( path ) =>
							path === builder || path.startsWith( widgets )
					)
				) {
					built = false;
					execFileSync( process.execPath, [ builder ], {
						stdio: 'inherit',
					} );
					built = true;
				}
			} );
		},
	} );
}

module.exports = config;
