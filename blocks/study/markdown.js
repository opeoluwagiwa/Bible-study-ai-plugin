/**
 * Renders the small part of Markdown the assistant uses.
 *
 * Builds DOM nodes and never touches innerHTML, so whatever the model writes
 * stays text. Links are limited to http and https.
 */

const INLINE =
	/\*\*(?<bold>[^*]+)\*\*|\*(?<italic>[^*\s][^*]*)\*|\[(?<label>[^\]]+)\]\((?<url>https?:\/\/[^\s)]+)\)/g;

function appendInline( parent, text ) {
	let position = 0;
	for ( const match of text.matchAll( INLINE ) ) {
		parent.append( text.slice( position, match.index ) );
		const { bold, italic, label, url } = match.groups;
		const node = document.createElement( bold ? 'strong' : italic ? 'em' : 'a' );
		node.textContent = bold ?? italic ?? label;
		if ( url ) {
			node.href = url;
		}
		parent.append( node );
		position = match.index + match[ 0 ].length;
	}
	parent.append( text.slice( position ) );
}

export function renderMarkdown( text ) {
	const fragment = document.createDocumentFragment();
	let block = null;

	for ( const line of text.split( '\n' ) ) {
		const [ , marker, rest ] =
			line.match( /^\s*(#{1,6}|[-*•]|\d+[.)]|>)\s+(.*)$/ ) ?? [ null, '', line.trim() ];
		if ( ! rest ) {
			block = null;
			continue;
		}

		let tag = 'P';
		if ( marker === '>' ) {
			tag = 'BLOCKQUOTE';
		} else if ( /^\d/.test( marker ) ) {
			tag = 'OL';
		} else if ( marker && ! marker.startsWith( '#' ) ) {
			tag = 'UL';
		}

		const isList = tag === 'OL' || tag === 'UL';
		if ( block?.tagName !== tag || marker.startsWith( '#' ) ) {
			block = document.createElement( tag );
			fragment.append( block );
		} else if ( ! isList ) {
			block.append( document.createElement( 'br' ) );
		}

		let target = block;
		if ( isList ) {
			target = document.createElement( 'li' );
			block.append( target );
		} else if ( marker.startsWith( '#' ) ) {
			target = document.createElement( 'strong' );
			block.append( target );
			block = null;
		}
		appendInline( target, rest );
	}
	return fragment;
}
