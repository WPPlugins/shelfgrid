/* Shared "After page load" loader (Google Maps, Iframe, Video, Image, Info Box and Embed Code blocks). Once the page has loaded, wait
 * data-delay ms (and an idle moment, at most 2 s more), then build each placeholder's iframe when it is
 * within 200px of the viewport. Optional data-allow / data-allowfullscreen / data-referrerpolicy / data-sandbox
 * are copied onto the iframe; data-tag="video" builds a <video> instead, with data-flags (e.g. "controls muted");
 * data-tag="img" marks a real <img> whose data-srcset / data-sizes / data-src are moved back in place;
 * data-tag="html" swaps the element's <template> content in and runs its scripts in order. */
( () => {
	// Inserted <script>s never run, so each is re-created; one at a time, so an external library
	// has loaded before the inline code after it runs (the order the code was written in).
	const runScripts = ( list ) => {
		const old = list.shift();
		if ( ! old ) return;
		const s = document.createElement( 'script' );
		[ ...old.attributes ].forEach( ( a ) => s.setAttribute( a.name, a.value ) );
		s.text = old.text;
		if ( s.src ) {
			s.async = false;
			s.onload = s.onerror = () => runScripts( list );
		}
		old.replaceWith( s );
		if ( ! s.src ) runScripts( list );
	};

	const load = ( p ) => {
		const d = p.dataset;
		if ( 'html' === d.tag ) {
			const tpl = p.querySelector( 'template' );
			if ( ! tpl ) return;
			p.replaceChildren( tpl.content.cloneNode( true ) );
			p.classList.remove( 'shelfgrid-lazy-frame' );
			runScripts( [ ...p.querySelectorAll( 'script' ) ] );
			return;
		}
		if ( 'img' === d.tag ) {
			if ( d.srcset ) p.srcset = d.srcset;
			if ( d.sizes ) p.sizes = d.sizes;
			p.src = d.src;
			p.classList.remove( 'shelfgrid-lazy-frame' );
			return;
		}
		const f = document.createElement( 'video' === d.tag ? 'video' : 'iframe' );
		f.src = d.src;
		( d.flags || '' ).split( ' ' ).forEach( ( k ) => k && ( f[ 'playsinline' === k ? 'playsInline' : k ] = true ) );
		f.title = d.title || '';
		if ( d.allow ) f.allow = d.allow;
		if ( 'allowfullscreen' in d ) f.allowFullscreen = true;
		if ( d.referrerpolicy ) f.referrerPolicy = d.referrerpolicy;
		if ( 'sandbox' in d ) f.setAttribute( 'sandbox', d.sandbox );
		p.replaceWith( f );
	};
	const start = () => {
		const io = 'IntersectionObserver' in window && new IntersectionObserver( ( entries ) => entries.forEach( ( e ) => {
			if ( e.isIntersecting ) {
				io.unobserve( e.target );
				load( e.target );
			}
		} ), { rootMargin: '200px' } );
		document.querySelectorAll( '.shelfgrid-lazy-frame' ).forEach( ( p ) => {
			setTimeout( () => {
				const go = () => ( io ? io.observe( p ) : load( p ) );
				'requestIdleCallback' in window ? requestIdleCallback( go, { timeout: 2000 } ) : go();
			}, +p.dataset.delay || 0 );
		} );
	};
	'complete' === document.readyState ? start() : window.addEventListener( 'load', start );
} )();
