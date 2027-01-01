import assert from 'node:assert/strict';
import test from 'node:test';
import { readFileSync } from 'node:fs';
import { classifyChanges } from '../../bin/ci-changes.mjs';
import { failedChecks } from '../../bin/ci-required.mjs';

const workflow = ( name ) =>
	readFileSync(
		new URL( '../../.github/workflows/' + name, import.meta.url ),
		'utf8'
	);

test( 'OAuth fixture and unit-contract edits cannot skip packaged proof', () => {
	for ( const path of [
		'tests/Integration/OAuth/setup.php',
		'tests/Unit/Connectors/OAuth/AuthorizationControllerTest.php',
		'tests/Integration/Browser/oauth-contract.mjs',
		'tests/js/oauth-release-gates.test.mjs',
		'tests/js/ci-changes.test.mjs',
	] ) {
		const flags = classifyChanges( [ path ] );
		assert.equal( flags.quality, true );
	}
} );

test( 'every canonical package requires OAuth proof in the aggregate', () => {
	const flags = classifyChanges( [ 'src/Connectors/Helpers.php' ] );
	const names = [ 'database', 'compatibility', 'security', 'package-proof' ];
	const needs = {
		quality: { result: 'success' },
		php: { result: 'success' },
		secrets: { result: 'success' },
		scope: {
			result: 'success',
			outputs: Object.fromEntries(
				Object.entries( flags ).map( ( [ key, value ] ) => [
					key,
					String( value ),
				] )
			),
		},
		...Object.fromEntries(
			names.map( ( name ) => [ name, { result: 'success' } ] )
		),
	};
	assert.deepEqual( failedChecks( needs ), [] );
	for ( const result of [ 'failure', 'cancelled', 'skipped', undefined ] ) {
		assert.deepEqual(
			failedChecks( { ...needs, 'package-proof': { result } } ),
			[ 'package-proof' ]
		);
	}
} );

test( 'both release publishers depend on exact-package OAuth proof', () => {
	for ( const name of [ 'prerelease.yml', 'release.yml' ] ) {
		const content = workflow( name );
		assert.match(
			content,
			/uses: \.\/\.github\/workflows\/ci\.yml[\s\S]*?full: true/
		);
		const publishing = content.slice( content.indexOf( '\n  publish:' ) );
		assert.match( publishing, /needs: \[[^\]\n]*package[^\]\n]*\]/ );
		assert.match( content, /full: true\n      release-proof: true/ );
	}
	const ci = workflow( 'ci.yml' );
	assert.match(
		ci,
		/package-proof:\n    name: Exact package proofs\n    needs: quality\n    if: needs\.quality\.outputs\.quality == 'true'\n    uses: \.\/\.github\/workflows\/package-proof\.yml/
	);
	assert.match( ci, /needs: \[[^\]\n]*package-proof[^\]\n]*\]/ );
	assert.match(
		ci,
		/release-proof: \$\{\{ inputs\.release-proof \|\| false \}\}/
	);
	assert.match(
		ci,
		/package-sha256: \$\{\{ needs\.quality\.outputs\.sha256 \}\}/
	);
	assert.match(
		ci,
		/package-artifact-name: \$\{\{ needs\.quality\.outputs\.artifact-name \}\}/
	);
	const content = workflow( 'package-proof.yml' );
	assert.match(
		content,
		/sha256sum --check aculect-ai-companion\.zip\.sha256/
	);
	assert.match(
		content,
		/node tests\/Integration\/Browser\/oauth-contract\.mjs/
	);
	assert.match( content, /explicit owner approval is required/ );
	assert.match( content, /needs: \[oauth, release\]/ );
	assert.match(
		content,
		/CI_EXPECTED: '\{"oauth":true,"release":\$\{\{ inputs\.release-proof \}\}\}'/
	);
	assert.doesNotMatch(
		content,
		/continue-on-error: true|retry@|upload-artifact/
	);
} );
