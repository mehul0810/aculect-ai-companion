// Build a disposable npm ci input from the reviewed top-level lock, never a second lock.
import { readFileSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { pathToFileURL } from 'node:url';

export function browserLock( lock ) {
	const names = [ '@playwright/test', 'playwright', 'playwright-core' ];
	const version = lock.packages[ 'node_modules/@playwright/test' ].version;
	const root = {
		name: 'aculect-browser-proof',
		private: true,
		devDependencies: { '@playwright/test': version },
	};
	const packages = { '': root };
	for ( const [ index, name ] of names.entries() ) {
		const path = 'node_modules/' + name;
		const entry = lock.packages[ path ];
		const next = names[ index + 1 ];
		const dependencies = next ? { [ next ]: version } : {};
		if (
			! entry ||
			! /^sha512-/.test( entry.integrity ) ||
			entry.version !== version ||
			! entry.resolved?.startsWith( 'https://registry.npmjs.org/' ) ||
			JSON.stringify( entry.dependencies ?? {} ) !==
				JSON.stringify( dependencies ) ||
			entry.peerDependencies ||
			entry.optionalDependencies ||
			entry.hasInstallScript
		) {
			throw new Error(
				'Review changed Playwright lock graph before running package proofs: ' +
					name
			);
		}
		packages[ path ] = entry;
	}
	return {
		name: root.name,
		lockfileVersion: lock.lockfileVersion,
		requires: true,
		packages,
	};
}

if (
	process.argv[ 1 ] &&
	import.meta.url === pathToFileURL( process.argv[ 1 ] ).href
) {
	const subset = browserLock(
		JSON.parse( readFileSync( 'package-lock.json', 'utf8' ) )
	);
	for ( const [ file, value ] of Object.entries( {
		'package.json': subset.packages[ '' ],
		'package-lock.json': subset,
	} ) ) {
		writeFileSync(
			join( process.argv[ 2 ], file ),
			JSON.stringify( value ),
			{ flag: 'wx' }
		);
	}
}
