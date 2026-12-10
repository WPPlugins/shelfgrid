/*
 * Image block: vertical parallax, like GSAP ScrollSmoother's data-speed.
 * The image moves at `speed` x the scroll rate and sits at its natural spot when
 * centred in the viewport. No dependencies; deferred; one passive scroll
 * listener whose rAF work only touches images currently in view.
 */
( () => {
	const frames = [ ...document.querySelectorAll( '[data-shelfgrid-parallax]' ) ];
	if ( ! frames.length || matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) return;

	const mobile = matchMedia( '(max-width: 767px)' );
	const live = new Set();
	let queued = false, vh = innerHeight;

	const items = frames.map( ( el ) => {
		const img = el.querySelector( 'img' );
		const it = { el, img, k: 1 - ( parseFloat( el.dataset.shelfgridParallax ) || 1 ), clip: el.classList.contains( 'is-clip' ) };
		if ( it.clip && img ) el.style.borderRadius = getComputedStyle( img ).borderRadius; // the frame now does the rounding.
		return it;
	} ).filter( ( it ) => it.img && it.k );

	const off = ( it ) => it.el.dataset.shelfgridParallaxMobile === 'off' && mobile.matches;

	const update = () => {
		queued = false;
		// All reads first, then all writes: one layout per frame however many images are live.
		// Inside Frame measures the (unmoving) frame; otherwise the frame is display:contents,
		// so measure the img and take back the translate already applied.
		const rects = [ ...live ].map( ( it ) => [ it, off( it ) ? null : ( it.clip ? it.el : it.img ).getBoundingClientRect() ] );
		for ( const [ it, r ] of rects ) {
			if ( ! r ) {
				it.y = 0;
				it.img.style.removeProperty( '--shelfgrid-py' );
				it.img.style.removeProperty( '--shelfgrid-ps' );
				continue;
			}
			const h = r.height;
			const top = it.clip ? r.top : r.top - ( it.y || 0 );
			it.y = -it.k * ( top + h / 2 - vh / 2 );
			it.img.style.setProperty( '--shelfgrid-py', it.y.toFixed( 2 ) + 'px' );
			// Inside Frame: zoom just enough that the travel never shows an edge.
			if ( it.clip && h ) it.img.style.setProperty( '--shelfgrid-ps', ( 1 + ( Math.abs( it.k ) * ( vh + h ) ) / h ).toFixed( 4 ) );
		}
	};
	const queue = () => {
		if ( ! queued && live.size ) {
			queued = true;
			requestAnimationFrame( update );
		}
	};

	const io = new IntersectionObserver( ( entries ) => {
		for ( const e of entries ) {
			const it = items.find( ( x ) => x.el === e.target );
			e.isIntersecting ? live.add( it ) : live.delete( it );
		}
		queue();
	}, { rootMargin: '25% 0px' } );
	items.forEach( ( it ) => io.observe( it.el ) );

	addEventListener( 'scroll', queue, { passive: true } );
	addEventListener( 'resize', () => { vh = innerHeight; queue(); }, { passive: true } );
} )();
