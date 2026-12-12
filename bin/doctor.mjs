import { spawnSync } from 'node:child_process';
import { existsSync, readFileSync } from 'node:fs';

const node = readFileSync( '.nvmrc', 'utf8' ).trim();
function check( label, ok ) {
	process.stdout.write( ( ok ? 'OK   ' : 'FAIL ' ) + label + '\n' );
	if ( ! ok ) {
		process.exitCode = 1;
	}
}
check(
	'Node ' + node + ' (current ' + process.versions.node + ')',
	process.versions.node === node
);
const npm = spawnSync( 'npm', [ '--version' ], { encoding: 'utf8' } );
check( 'npm 11+', npm.status === 0 && Number.parseInt( npm.stdout, 10 ) >= 11 );
for ( const cmd of [
	'git',
	'bash',
	'rsync',
	'zip',
	'unzip',
	'shasum',
	'php',
	'composer',
] ) {
	check(
		cmd,
		spawnSync( 'sh', [ '-c', 'command -v "$1"', 'check', cmd ] ).status ===
			0
	);
}
check(
	'PHP 8.2+ and locked extensions',
	spawnSync( 'composer', [ 'check-platform-reqs', '--lock' ], {
		stdio: 'inherit',
	} ).status === 0
);
for ( const path of [
	'vendor/autoload.php',
	'vendor/bin/phpstan',
	'vendor/bin/phpunit',
	'node_modules/.bin/wp-scripts',
	'node_modules/terser/package.json',
] ) {
	check( path, existsSync( path ) );
}
process.stdout.write(
	'Use composer install and npm ci for missing local tools. Isolated WP and browser proof require separate fixtures.\n'
);
