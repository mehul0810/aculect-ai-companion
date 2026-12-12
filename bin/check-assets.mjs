import { createHash } from 'node:crypto';
import {
	appendFileSync,
	lstatSync,
	readdirSync,
	readFileSync,
	writeFileSync,
} from 'node:fs';
import { join } from 'node:path';
import { pathToFileURL } from 'node:url';
import { gzipSync } from 'node:zlib';

// Bytes, not KiB. Keep the existing large async DataViews dependency visible.
const limits = {
	script: [ 185000, 48000 ],
	style: [ 117000, 15000 ],
	initial: [ 300000, 62000 ],
	deferred: [ 2100000, 370000 ],
	archive: [ 2525000, 440000 ],
};

export function enforce( bucket, files ) {
	const raw = files.reduce( ( sum, file ) => sum + file.raw, 0 );
	const gzip = files.reduce( ( sum, file ) => sum + file.gzip, 0 );
	const [ maxRaw, maxGzip ] = limits[ bucket ];
	if ( raw > maxRaw || gzip > maxGzip ) {
		throw new Error(
			bucket +
				' exceeds budget: ' +
				raw +
				'/' +
				maxRaw +
				' raw, ' +
				gzip +
				'/' +
				maxGzip +
				' gzip.'
		);
	}
	return { raw, gzip, maxRaw, maxGzip };
}

export function measure( directory, assets ) {
	const expected = assets.map( ( asset ) => asset.name ).sort();
	const actual = readdirSync( directory, { recursive: true } )
		.filter(
			( name ) => ! lstatSync( join( directory, name ) ).isDirectory()
		)
		.sort();
	if (
		! expected.length ||
		JSON.stringify( actual ) !== JSON.stringify( expected )
	) {
		throw new Error(
			'Build file inventory mismatch: ' +
				expected
					.filter( ( name ) => ! actual.includes( name ) )
					.concat(
						actual.filter( ( name ) => ! expected.includes( name ) )
					)
					.join( ', ' )
		);
	}
	return assets.map( ( asset ) => {
		const path = join( directory, asset.name );
		if ( ! lstatSync( path ).isFile() || /\.map$/.test( path ) ) {
			throw new Error( 'Unexpected production asset: ' + asset.name );
		}
		const bytes = readFileSync( path );
		if (
			! bytes.length ||
			createHash( 'sha256' ).update( bytes ).digest( 'hex' ) !==
				asset.sha256
		) {
			throw new Error( 'Build digest mismatch: ' + asset.name );
		}
		return {
			...asset,
			raw: bytes.length,
			gzip: gzipSync( bytes, { level: 9 } ).length,
		};
	} );
}

function checkGroups( files, groups ) {
	const names = new Set( files.map( ( file ) => file.name ) );
	for ( const [ name, entries ] of Object.entries( groups ) ) {
		if (
			! entries.length ||
			entries.some( ( entry ) => ! names.has( entry ) )
		) {
			throw new Error( 'Missing output for chunk group ' + name );
		}
	}
	for ( const suffix of [
		'skills',
		'changelog',
		'memory',
		'readiness',
		'dataviews',
	] ) {
		const group = 'feature-' + suffix;
		const entries = groups[ group ];
		if (
			! entries?.includes( group + '.js' ) ||
			entries.some( ( entry ) => groups.index.includes( entry ) )
		) {
			throw new Error( 'Missing or eager feature: ' + group );
		}
		if (
			suffix !== 'memory' &&
			! entries.some(
				( entry ) =>
					entry.startsWith( group + '.' ) && entry.endsWith( '.css' )
			)
		) {
			throw new Error( 'Missing feature styles: ' + group );
		}
	}
	for ( const name of names ) {
		if (
			name.endsWith( '.css' ) &&
			! name.endsWith( '-rtl.css' ) &&
			! names.has(
				name.replace( /(?:\.[a-f0-9]{8})?\.css$/, '-rtl.css' )
			)
		) {
			throw new Error( 'Missing RTL counterpart: ' + name );
		}
	}
}

export function check( directory, manifest ) {
	const files = measure( directory, manifest.assets );
	checkGroups( files, manifest.groups );
	const scripts = files.filter(
		( file ) => file.initial && file.name.endsWith( '.js' )
	);
	const totals = { script: enforce( 'script', scripts ) };
	for ( const direction of [ 'ltr', 'rtl' ] ) {
		const style = files.filter(
			( file ) =>
				file.initial &&
				file.name.endsWith( '.css' ) &&
				file.name.endsWith( '-rtl.css' ) === ( direction === 'rtl' )
		);
		totals[ direction + 'Style' ] = enforce( 'style', style );
		totals[ direction ] = enforce( 'initial', [ ...scripts, ...style ] );
		totals[ direction + 'Deferred' ] = enforce(
			'deferred',
			files.filter(
				( file ) =>
					! file.initial &&
					( ! file.name.endsWith( '.css' ) ||
						file.name.endsWith( '-rtl.css' ) ===
							( direction === 'rtl' ) )
			)
		);
	}
	totals.archive = enforce( 'archive', files );
	return {
		node: process.version,
		zlib: process.versions.zlib,
		totals,
		groups: manifest.groups,
		files,
	};
}

if (
	process.argv[ 1 ] &&
	import.meta.url === pathToFileURL( process.argv[ 1 ] ).href
) {
	const out = 'artifacts/smoke/assets/';
	const arg = process.argv[ 2 ];
	const report = check(
		arg && arg !== '--report' ? arg : 'build',
		JSON.parse( readFileSync( out + 'manifest.json', 'utf8' ) )
	);
	writeFileSync(
		out + 'report.json',
		JSON.stringify( report, null, 2 ) + '\n'
	);
	const summary = [
		'### Admin assets (bytes)',
		'| Group | Raw / limit | Gzip / limit |',
		'| --- | ---: | ---: |',
		...Object.entries( report.totals ).map(
			( [ key, row ] ) =>
				'| ' +
				key +
				' | ' +
				row.raw +
				' / ' +
				row.maxRaw +
				' | ' +
				row.gzip +
				' / ' +
				row.maxGzip +
				' |'
		),
		'',
	].join( '\n' );
	process.stdout.write( summary );
	if ( process.env.GITHUB_STEP_SUMMARY && ! arg ) {
		appendFileSync( process.env.GITHUB_STEP_SUMMARY, summary );
	}
	if ( arg === '--report' ) {
		process.stdout.write( JSON.stringify( report, null, 2 ) + '\n' );
	}
}
