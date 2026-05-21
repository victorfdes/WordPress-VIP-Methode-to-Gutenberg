#!/usr/bin/env node
/**
 * Headless Pug renderer for Newsroom Studio.
 *
 * Pulls an article's RAW block markup from the WordPress REST endpoint,
 * parses the Gutenberg block grammar (block name + attributes), maps each block
 * to a small view model, and renders it through Pug templates. This proves the
 * second transformation the brief calls for: Gutenberg block data → Pug.
 *
 * Usage:
 *   node render.js [postId]
 *   WP_BASE=http://localhost:8080 POST_ID=6 node render.js
 */

'use strict';

const fs = require( 'fs' );
const path = require( 'path' );
const pug = require( 'pug' );
const { parse } = require( '@wordpress/block-serialization-default-parser' );

const POST_ID = process.argv[ 2 ] || process.env.POST_ID || '6';
const WP_BASE = process.env.WP_BASE || 'http://localhost:8080';

const MONTHS = [
	'January', 'February', 'March', 'April', 'May', 'June',
	'July', 'August', 'September', 'October', 'November', 'December',
];

/** Format an ISO datetime to "21 May 2026, 4:30pm" using its own offset. */
function formatDateline( iso ) {
	if ( ! iso ) {
		return '';
	}
	const m = String( iso ).match( /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})/ );
	if ( ! m ) {
		return iso;
	}
	const [ , year, month, day, hourStr, minute ] = m;
	let hour = Number( hourStr );
	const meridiem = hour >= 12 ? 'pm' : 'am';
	hour = hour % 12 || 12;
	return `${ Number( day ) } ${ MONTHS[ Number( month ) - 1 ] } ${ year }, ${ hour }:${ minute }${ meridiem }`;
}

/** Inner content of the first <tag> in a string. */
function innerOf( html, tag ) {
	const m = html.match( new RegExp( `<${ tag }[^>]*>([\\s\\S]*)</${ tag }>` ) );
	return m ? m[ 1 ].trim() : html.trim();
}

const stripTags = ( html ) => html.replace( /<[^>]+>/g, '' ).trim();

/** Map a parsed block to a renderer-agnostic view model. */
function toViewModel( block ) {
	const attrs = block.attrs || {};
	const html = block.innerHTML || '';

	switch ( block.blockName ) {
		case 'core/paragraph': {
			const isLead = String( attrs.className || '' ).includes( 'nrs-standfirst' );
			return { type: isLead ? 'standfirst' : 'paragraph', html: innerOf( html, 'p' ) };
		}
		case 'core/heading':
			return { type: 'heading', text: stripTags( html ) };
		case 'newsroom/figure':
			return {
				type: 'image',
				src: attrs.url || '',
				alt: attrs.alt || '',
				caption: attrs.caption || '',
				credit: attrs.credit || '',
			};
		case 'newsroom/byline':
			return {
				type: 'byline',
				authors: attrs.authors || '',
				role: attrs.role || '',
				location: attrs.location || '',
				datetime: attrs.datetime || '',
				dateline: formatDateline( attrs.datetime || '' ),
				source: attrs.source || '',
			};
		case 'newsroom/pull-quote-sourced':
			return {
				type: 'pullquote',
				quote: attrs.quote || '',
				attribution: attrs.attribution || '',
				source: attrs.source || '',
			};
		case 'newsroom/key-facts':
			return {
				type: 'keyFacts',
				heading: attrs.heading || 'Key facts',
				variant: attrs.variant || 'at-a-glance',
				facts: Array.isArray( attrs.facts ) ? attrs.facts : [],
			};
		default:
			return null;
	}
}

async function main() {
	// Portable REST URL: works with plain permalinks (no rewrite rules needed).
	const url = `${ WP_BASE }/?rest_route=/newsroom/v1/article/${ POST_ID }`;
	const res = await fetch( url );
	if ( ! res.ok ) {
		throw new Error( `Request failed (${ res.status }) for ${ url }` );
	}
	const article = await res.json();

	const blocks = parse( article.blocks )
		.filter( ( b ) => b.blockName )
		.map( toViewModel )
		.filter( Boolean );

	const css = fs.readFileSync( path.join( __dirname, 'assets', 'article.css' ), 'utf8' );
	const out = pug.renderFile( path.join( __dirname, 'templates', 'article.pug' ), {
		title: article.title,
		link: article.link,
		guid: article.guid,
		blocks,
		css,
	} );

	const outDir = path.join( __dirname, 'out' );
	fs.mkdirSync( outDir, { recursive: true } );
	const outFile = path.join( outDir, `article-${ POST_ID }.html` );
	fs.writeFileSync( outFile, out );

	const counts = blocks.reduce( ( acc, b ) => {
		acc[ b.type ] = ( acc[ b.type ] || 0 ) + 1;
		return acc;
	}, {} );

	console.log( `✓ Parsed ${ blocks.length } blocks from "${ article.title }"` );
	console.log( '  ' + Object.entries( counts ).map( ( [ k, v ] ) => `${ k }×${ v }` ).join( ', ' ) );
	console.log( `→ ${ outFile }` );
}

main().catch( ( err ) => {
	console.error( 'Render failed:', err.message );
	process.exit( 1 );
} );
