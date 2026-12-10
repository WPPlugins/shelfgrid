// Joins the section files in this folder (NNN-name.css, in file-name order) into ../slider.css.
// slider.css is the file WordPress loads; edit the sections, then run: node build.mjs
// The order is the cascade order of the original single file, so keep the numbers.
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const dir   = path.dirname( fileURLToPath( import.meta.url ) );
const parts = fs.readdirSync( dir ).filter( ( f ) => /^\d{3}-.*\.css$/.test( f ) ).sort();
if ( parts.length < 31 ) {
	// Never write a partial slider.css (a missing section would silently drop styles site-wide).
	console.error( `Only ${ parts.length } section files found; slider.css not written.` );
	process.exit( 1 );
}
const out   = parts.map( ( f ) => fs.readFileSync( path.join( dir, f ), 'utf8' ) ).join( '' );
const dest  = path.join( dir, '..', 'slider.css' );
const tmp   = dest + '.tmp-' + process.pid;
fs.writeFileSync( tmp, out );
fs.renameSync( tmp, dest ); // atomic swap, so a concurrent page load never sees half a file
console.log( `slider.css: ${ parts.length } sections, ${ out.split( '\n' ).length - 1 } lines` );
