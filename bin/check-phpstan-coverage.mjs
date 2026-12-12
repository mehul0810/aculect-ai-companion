// Guard the production roots used by Composer; do not maintain a second file list.
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { pathToFileURL } from 'node:url';

export function uncovered( scripts, config, files ) {
	if (
		! /^phpstan analyse --configuration=phpstan\.neon\.dist --memory-limit=\d+[GM]$/.test(
			scripts.analyse
		) ||
		[ 'ci:php', 'release:ready' ].some(
			( name ) => ! scripts[ name ].includes( '@analyse' )
		) ||
		/^\s*(excludePaths|excludes_analyse|fileExtensions):/m.test( config )
	) {
		throw new Error(
			'Use full configured PHPStan paths, without narrowed CLI arguments or exclusions.'
		);
	}
	const paths =
		config.match( /^  paths:\n((?:    - [^\n]+\n)+)/m )?.[ 1 ] ?? '';
	const roots = paths
		.trim()
		.split( '\n' )
		.map( ( line ) => line.trim().slice( 2 ) );
	return files.filter(
		( file ) =>
			! roots.some(
				( root ) => file === root || file.startsWith( root + '/' )
			)
	);
}

if (
	process.argv[ 1 ] &&
	import.meta.url === pathToFileURL( process.argv[ 1 ] ).href
) {
	const files = execFileSync(
		'git',
		[
			'ls-files',
			'-z',
			'--cached',
			'--others',
			'--exclude-standard',
			'*.php',
		],
		{
			encoding: 'utf8',
		}
	)
		.split( '\0' )
		.filter(
			( file ) =>
				file &&
				! /^(?:\.codex\/|bin\/|tests\/|scripts\/|phpstan-bootstrap\.php$)/.test(
					file
				)
		);
	const missed = uncovered(
		JSON.parse( readFileSync( 'composer.json', 'utf8' ) ).scripts,
		readFileSync( 'phpstan.neon.dist', 'utf8' ),
		files
	);
	if ( ! files.length || missed.length ) {
		throw new Error(
			'Incomplete PHPStan production coverage: ' + missed.join( ', ' )
		);
	}
	process.stdout.write(
		files.length + ' production PHP files covered by PHPStan roots.\n'
	);
}
