import assert from 'node:assert/strict';
import test from 'node:test';
import { readFileSync } from 'node:fs';
import { uncovered } from '../../bin/check-phpstan-coverage.mjs';

const { scripts } = JSON.parse( readFileSync( 'composer.json', 'utf8' ) );
const config = readFileSync( 'phpstan.neon.dist', 'utf8' );

test( 'production coverage includes new nested files and detects omitted roots or filters', () => {
	const files = [
		'src/NewModule/Thing.php',
		'aculect-ai-companion.php',
		'uninstall.php',
	];
	assert.deepEqual( uncovered( scripts, config, files ), [] );
	assert.deepEqual(
		uncovered(
			scripts,
			config.replace( '    - uninstall.php\n', '' ),
			files
		),
		[ 'uninstall.php' ]
	);
	assert.deepEqual( uncovered( scripts, config, [ 'new-entry.php' ] ), [
		'new-entry.php',
	] );
	assert.throws( () =>
		uncovered(
			{ ...scripts, analyse: scripts.analyse + ' src' },
			config,
			files
		)
	);
	assert.throws( () =>
		uncovered(
			scripts,
			config + '\n  excludePaths:\n    - src/NewModule\n',
			files
		)
	);
} );
