import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
import { mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import test from 'node:test';
import { enforce, measure } from '../../bin/check-assets.mjs';

test( 'aggregate budgets fail independently for raw and compressed bytes', () => {
	const item = { raw: 150000, gzip: 31000 };
	assert.equal( enforce( 'initial', [ item, item ] ).gzip, 62000 );
	for ( const extra of [
		{ raw: 1, gzip: 0 },
		{ raw: 0, gzip: 1 },
	] ) {
		assert.throws(
			() => enforce( 'initial', [ item, item, extra ] ),
			/exceeds budget/
		);
	}
} );

test( 'staged lazy files must match compiler output, including new vendor chunk names', ( t ) => {
	const directory = mkdtempSync( join( tmpdir(), 'aculect-asset-check-' ) );
	t.after( () => rmSync( directory, { recursive: true, force: true } ) );
	const files = [ 'index.js', '73.js', 'panel-rtl.css' ].map( ( name ) => ( {
		name,
		sha256: createHash( 'sha256' ).update( name ).digest( 'hex' ),
	} ) );
	const verify = () => measure( directory, files );
	writeFileSync( join( directory, 'index.js' ), 'index.js' );
	writeFileSync( join( directory, 'panel-rtl.css' ), 'panel-rtl.css' );
	assert.throws( verify, /73\.js/ );
	writeFileSync( join( directory, '73.js' ), 'changed' );
	assert.throws( verify, /digest mismatch/ );
	writeFileSync( join( directory, '73.js' ), '73.js' );
	assert.equal( verify().length, 3 );
	writeFileSync( join( directory, 'old.js' ), 'stale' );
	assert.throws( verify, /old\.js/ );
} );
