/* ShelfGrid → Starter Sites: library (sidebar + grouped grid), live preview, stepwise site import. */
( function () {
	'use strict';
	const cfg = window.ShelfGridStarterSites;
	const $ = ( id ) => document.getElementById( id );
	const state = { lib: null, imported: {}, sites: {}, sg: {}, kitOwner: '', front: 0, filter: 'all', q: '', current: null, lastFocus: null, busy: false };

	const STEPS = [
		[ 'media', 'Images' ],
		[ 'terms', 'Categories, tags and attributes' ],
		[ 'kit', 'Global Kit — typography and colours' ],
		[ 'shells', 'Pages, templates and store designs' ],
		[ 'products', 'Products' ],
		[ 'posts', 'Posts' ],
		[ 'build', 'Menus, content and display rules' ],
		[ 'css', 'Styles' ],
	];
	const PALETTE = [ '#2563eb', '#7c3aed', '#db2777', '#ea580c', '#0891b2', '#16a34a', '#ca8a04', '#4f46e5', '#dc2626', '#0d9488', '#9333ea', '#475569' ];

	/* ------------------------------------------------------------ helpers */

	function api( path, opts = {} ) {
		return fetch( cfg.rest + path, {
			method: opts.method || 'GET',
			headers: { 'X-WP-Nonce': cfg.nonce, 'Content-Type': 'application/json' },
			body: opts.body ? JSON.stringify( opts.body ) : undefined,
			credentials: 'same-origin',
		} ).then( async ( r ) => {
			const data = await r.json().catch( () => ( {} ) );
			if ( ! r.ok ) throw new Error( data.message || 'Request failed (' + r.status + ').' );
			return data;
		} );
	}

	function el( tag, attrs = {}, ...kids ) {
		const n = document.createElement( tag );
		for ( const [ k, v ] of Object.entries( attrs ) ) {
			if ( k === 'class' ) n.className = v;
			else if ( k === 'html' ) n.innerHTML = v;
			else if ( k.startsWith( 'on' ) ) n.addEventListener( k.slice( 2 ), v );
			else if ( v !== false && v != null ) n.setAttribute( k, v === true ? '' : v );
		}
		kids.flat().forEach( ( c ) => c != null && c !== false && n.append( c.nodeType ? c : document.createTextNode( c ) ) );
		return n;
	}
	const icon = ( name ) => el( 'span', { class: 'dashicons dashicons-' + name, 'aria-hidden': 'true' } );
	const esc = ( s ) => String( s ).replace( /[&<>"']/g, ( c ) => ( { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' } )[ c ] );
	const plural = ( n, one, many ) => n + ' ' + ( n === 1 ? one : many || one + 's' );
	const homeName = ( home ) => ( home.front ? 'Home' : home.title );
	const key = ( site, page ) => state.lib.source.host + '/' + site + ':' + page;
	const siteKey = ( site ) => state.lib.source.host + '/' + site.id;
	const count = () => state.lib.sites.reduce( ( n, s ) => n + s.homes.length, 0 );
	const proCount = () => state.lib.sites.reduce( ( n, s ) => n + s.homes.filter( ( h ) => h.pro ).length, 0 );
	const locked = ( home ) => !! home.pro; // freemium: Pro designs preview only

	function avatar( site ) {
		let h = 0;
		for ( const ch of site.name ) h = ( h * 31 + ch.charCodeAt( 0 ) ) >>> 0;
		const initials = site.name.replace( /^the\s+/i, '' ).split( /\s+/ ).map( ( w ) => w[ 0 ] ).join( '' ).slice( 0, 2 ).toUpperCase();
		return el( 'span', { class: 'sgss-avatar', style: 'background:' + PALETTE[ h % PALETTE.length ], 'aria-hidden': 'true' }, initials );
	}

	function conn( stateName, text ) {
		$( 'sgss-conn' ).dataset.state = stateName;
		$( 'sgss-conn-text' ).textContent = text;
	}

	/* ------------------------------------------------------------ load */

	function skeleton() {
		const main = $( 'sgss-main' );
		main.innerHTML = '';
		const grid = el( 'div', { class: 'sgss-grid', 'aria-hidden': 'true' } );
		for ( let i = 0; i < 8; i++ ) grid.append( el( 'div', { class: 'sgss-card sgss-skel' }, el( 'div', { class: 'sgss-shot' } ), el( 'div', { class: 'sgss-skel-line' } ), el( 'div', { class: 'sgss-skel-line' } ) ) );
		main.append( el( 'section', { class: 'sgss-section' }, grid ) );
	}

	function load( refresh ) {
		skeleton();
		conn( 'loading', 'Connecting…' );
		return api( 'library' + ( refresh ? '?refresh=1' : '' ) )
			.then( ( data ) => {
				state.sg = data.sg || {};
				state.plugins = data.plugins || '';
				state.lib = data.library;
				state.lib.source.host = new URL( state.lib.source.url ).hostname;
				state.imported = data.imported || {};
				state.sites = data.sites || {};
				state.kitOwner = data.kitOwner || '';
				state.front = data.front || 0;
				conn( 'ok', state.lib.source.name || state.lib.source.host );
				stats();
				nav();
				render();
			} )
			.catch( ( e ) => {
				conn( 'error', 'Connection failed' );
				empty( 'warning', 'The library could not be loaded', 'The demo source did not answer. Reload the page to try again.' );
			} );
	}

	function stats() {
		$( 'sgss-stats' ).hidden = false;
		$( 'sgss-stat-sites' ).textContent = state.lib.sites.length;
		$( 'sgss-stat-homes' ).textContent = count();
		$( 'sgss-stat-free' ).textContent = count() - proCount();
		$( 'sgss-stat-pro' ).textContent = proCount();
		$( 'sgss-stat-imported' ).textContent = Object.keys( state.imported ).length;
	}

	/* ------------------------------------------------------------ sidebar */

	function nav() {
		const box = $( 'sgss-nav' );
		box.innerHTML = '';
		const item = ( id, lead, label, n ) =>
			box.append( el( 'button', { type: 'button', class: state.filter === id ? 'is-on' : '', 'aria-pressed': state.filter === id ? 'true' : 'false', onclick: () => { state.filter = id; nav(); render(); $( 'sgss-main' ).scrollIntoView( { block: 'start', behavior: 'smooth' } ); } }, lead, el( 'span', { class: 'sgss-nav-name' }, label ), el( 'span', { class: 'sgss-count' }, String( n ) ) ) );
		item( 'all', el( 'span', { class: 'sgss-nav-icon' }, icon( 'screenoptions' ) ), 'All designs', count() );
		item( 'free', el( 'span', { class: 'sgss-nav-icon' }, icon( 'unlock' ) ), 'Free', count() - proCount() );
		item( 'pro', el( 'span', { class: 'sgss-nav-icon sgss-nav-icon--pro' }, icon( 'awards' ) ), 'Pro', proCount() );
		item( 'imported', el( 'span', { class: 'sgss-nav-icon' }, icon( 'yes-alt' ) ), 'Imported', Object.keys( state.imported ).length );
		box.append( el( 'p', { class: 'sgss-nav-label' }, 'Sites' ) );
		state.lib.sites.forEach( ( s ) => item( String( s.id ), avatar( s ), s.name, s.homes.length ) );
	}

	/* ------------------------------------------------------------ main */

	function empty( ic, title, text ) {
		$( 'sgss-main' ).innerHTML = '';
		$( 'sgss-main' ).append( el( 'div', { class: 'sgss-empty' }, icon( ic ), el( 'strong', {}, title ), el( 'span', {}, text ) ) );
	}

	function matches( site, home ) {
		const q = state.q.trim().toLowerCase();
		return ! q || ( site.name + ' ' + homeName( home ) + ' ' + home.title ).toLowerCase().includes( q );
	}

	function render() {
		const main = $( 'sgss-main' );
		main.innerHTML = '';
		// One continuous grid (no per-site headings), so rows never break with empty cells between sites.
		let shown = 0;
		const grid = el( 'div', { class: 'sgss-grid' } );
		const tier = state.filter === 'free' || state.filter === 'pro';
		state.lib.sites.forEach( ( site ) => {
			if ( state.filter !== 'all' && state.filter !== 'imported' && ! tier && state.filter !== String( site.id ) ) return;
			site.homes.forEach( ( h ) => {
				const done = state.imported[ key( site.id, h.id ) ];
				if ( ! matches( site, h ) ) return;
				if ( state.filter === 'imported' && ! done ) return;
				if ( tier && ( state.filter === 'pro' ) !== !! h.pro ) return;
				grid.append( card( site, h, done ) );
				shown++;
			} );
		} );
		if ( shown ) main.append( el( 'section', { class: 'sgss-section' }, grid ) );
		if ( ! shown ) {
			if ( state.filter === 'imported' && ! state.q ) empty( 'download', 'Nothing imported yet', 'Pick a design and press Import — it shows up here.' );
			else empty( 'search', 'No designs match “' + state.q + '”', 'Try a site name, or clear the search.' );
		}
	}


	function card( site, home, done ) {
		const name = homeName( home );
		const shot = home.thumb
			? el( 'img', { src: home.thumb, alt: '', width: 310, height: 350, loading: 'lazy', decoding: 'async' } )
			: el( 'div', { class: 'sgss-noshot' }, icon( 'format-image' ) );
		const lock = locked( home );
		return el( 'article', { class: 'sgss-card' + ( lock ? ' is-locked' : '' ), 'aria-label': site.name + ' — ' + name + ( home.pro ? ' (Pro)' : '' ) },
			el( 'div', { class: 'sgss-shot' },
				shot,
				el( 'div', { class: 'sgss-badges' },
					home.pro ? el( 'span', { class: 'sgss-badge sgss-badge--pro' }, icon( 'awards' ), 'PRO' ) : el( 'span', { class: 'sgss-badge sgss-badge--free' }, 'FREE' ),
					done ? el( 'span', { class: 'sgss-badge sgss-badge--ok' }, icon( 'yes' ), done.page === state.front ? 'Imported · front' : 'Imported' ) : null
				),
				el( 'div', { class: 'sgss-hover' },
					el( 'button', { type: 'button', class: 'sgss-btn sgss-btn--ghost', onclick: () => openPreview( site, home ) }, icon( 'visibility' ), 'Preview' ),
					lock
						? el( 'button', { type: 'button', class: 'sgss-btn sgss-btn--pro', onclick: () => openImport( site, home ) }, icon( 'awards' ), 'Pro design' )
						: el( 'button', { type: 'button', class: 'sgss-btn sgss-btn--primary', onclick: () => openImport( site, home ) }, icon( 'download' ), done ? 'Import again' : 'Import' )
				)
			),
			el( 'div', { class: 'sgss-meta' },
				el( 'div', {}, el( 'h3', {}, name ), el( 'p', {}, site.name ) ),
				done ? el( 'a', { href: done.url, target: '_blank', rel: 'noopener' }, 'View', icon( 'arrow-right-alt2' ) ) : null
			)
		);
	}

	/* ------------------------------------------------------------ modals */

	function openModal( id, focus ) {
		state.lastFocus = document.activeElement;
		$( id ).hidden = false;
		document.body.classList.add( 'sgss-locked' );
		( focus || $( id ).querySelector( '[data-close]' ) ).focus();
	}

	function closeModal( m ) {
		if ( state.busy && m.id === 'sgss-import' ) return;
		m.hidden = true;
		if ( m.id === 'sgss-preview' ) $( 'sgss-preview-frame' ).src = 'about:blank';
		if ( ! document.querySelector( '.sgss-modal:not([hidden])' ) ) document.body.classList.remove( 'sgss-locked' );
		if ( state.lastFocus && document.contains( state.lastFocus ) ) state.lastFocus.focus();
	}

	document.addEventListener( 'click', ( e ) => {
		const c = e.target.closest( '[data-close]' );
		if ( c ) closeModal( c.closest( '.sgss-modal' ) );
		else if ( e.target.classList.contains( 'sgss-modal--dialog' ) ) closeModal( e.target );
	} );
	document.addEventListener( 'keydown', ( e ) => {
		if ( e.key !== 'Escape' ) return;
		const open = [ ...document.querySelectorAll( '.sgss-modal:not([hidden])' ) ].pop();
		if ( open ) closeModal( open );
	} );

	/* Preview */
	function openPreview( site, home ) {
		state.current = { site, home };
		$( 'sgss-preview-title' ).textContent = homeName( home );
		$( 'sgss-preview-site' ).textContent = site.name;
		$( 'sgss-preview-open' ).href = home.url;
		setDevice( '100%' );
		$( 'sgss-frame' ).classList.remove( 'is-loaded' );
		$( 'sgss-preview-frame' ).src = home.url + ( home.url.includes( '?' ) ? '&' : '?' ) + cfg.previewArg + '=1';
		openModal( 'sgss-preview' );
	}
	$( 'sgss-preview-frame' ).addEventListener( 'load', () => {
		if ( $( 'sgss-preview-frame' ).src !== 'about:blank' ) $( 'sgss-frame' ).classList.add( 'is-loaded' );
	} );
	function setDevice( w ) {
		$( 'sgss-frame' ).style.width = w;
		document.querySelectorAll( '.sgss-devices button' ).forEach( ( b ) => {
			const on = b.dataset.w === w;
			b.classList.toggle( 'is-on', on );
			b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		} );
	}
	document.querySelectorAll( '.sgss-devices button' ).forEach( ( b ) => b.addEventListener( 'click', () => setDevice( b.dataset.w ) ) );
	$( 'sgss-preview-import' ).addEventListener( 'click', () => {
		const { site, home } = state.current;
		closeModal( $( 'sgss-preview' ) );
		openImport( site, home );
	} );

	/* Import */
	function include( ic, title, note, out ) {
		return el( 'li', { class: out ? 'is-out' : '' }, icon( ic ), el( 'div', {}, el( 'strong', {}, title ), note ? el( 'span', { class: 'sgss-inc-note' }, note ) : null ) );
	}

	function openImport( site, home ) {
		state.current = { site, home };
		const done = state.imported[ key( site.id, home.id ) ];
		const others = site.homes.length - 1;
		$( 'sgss-import-eyebrow' ).textContent = done ? 'Import again' : 'Import store';
		$( 'sgss-import-title' ).textContent = site.name + ' — ' + homeName( home );
		$( 'sgss-import-sub' ).textContent = done ? 'Updates “' + done.title + '” and everything that came with it.' : home.url;
		$( 'sgss-import-thumb' ).src = home.thumb || '';
		$( 'sgss-import-name' ).value = done ? done.title : site.name + ' ' + homeName( home );
		$( 'sgss-import-name' ).disabled = !! done;
		$( 'sgss-import-front' ).checked = !! done && done.page === state.front;
		const list = $( 'sgss-import-scope' );
		list.innerHTML = '';
		list.append(
			include( 'products', ( site.products ? plural( site.products, 'product' ) : 'The products' ), 'with categories, attributes, variations and photos' ),
			include( 'cart', 'Cart, checkout, thank-you and account designs', 'plus quick view' ),
			include( 'layout', 'Header, footer, shop and product templates', 'Theme Builder templates' ),
			include( 'filter', 'Product filters and sliders', 'the ones the store uses' ),
			include( 'admin-page', 'The store’s other pages', 'About, Contact and the like' ),
			include( 'menu', 'Menus and mega menus', 'with their links remapped' ),
			include( 'admin-post', ( site.posts ? plural( site.posts, 'post' ) : 'Blog posts' ), 'with their categories and tags' ),
			include( 'art', 'The full Global Kit', 'typography and colours' ),
			others > 0 ? include( 'hidden', plural( others, 'other home design' ) + ( 1 === others ? ' stays' : ' stay' ) + ' behind', 'only this home is imported', true ) : null
		);
		const warn = $( 'sgss-import-warn' );
		const clash = state.kitOwner && state.kitOwner !== siteKey( site );
		const noWoo = ! state.sg.woocommerce;
		warn.hidden = ! clash && ! noWoo;
		warn.innerHTML = noWoo
			? '<span class="dashicons dashicons-warning" aria-hidden="true"></span><span>Starter sites are WooCommerce stores. <a href="' + esc( state.plugins ) + '">Install and activate WooCommerce</a> first.</span>'
			: clash ? '<span class="dashicons dashicons-warning" aria-hidden="true"></span><span>This site’s Global Kit came from another import. Presets that clash are added under new names instead of replacing it.</span>' : '';
		const lock = locked( home );
		if ( lock ) warn.hidden = true; // nothing will be imported
		$( 'sgss-import-lock' ).hidden = ! lock;
		$( 'sgss-import-go' ).hidden = lock;
		$( 'sgss-import-go' ).disabled = noWoo;
		document.querySelector( '#sgss-import-form .sgss-form-row' ).hidden = lock;
		document.querySelector( '#sgss-import-form .sgss-switch' ).hidden = lock;
		$( 'sgss-import-name' ).disabled = !! done;
		$( 'sgss-import-eyebrow' ).textContent = lock ? 'Pro design' : $( 'sgss-import-eyebrow' ).textContent;
		$( 'sgss-import-form' ).hidden = false;
		$( 'sgss-progress' ).hidden = true;
		$( 'sgss-done' ).hidden = true;
		openModal( 'sgss-import', lock ? $( 'sgss-import-preview' ) : ( done ? $( 'sgss-import-go' ) : $( 'sgss-import-name' ) ) );
	}
	$( 'sgss-import-preview' ).addEventListener( 'click', () => {
		const { site, home } = state.current;
		closeModal( $( 'sgss-import' ) );
		openPreview( site, home );
	} );

	function steps( stage, message ) {
		const box = $( 'sgss-steps' );
		if ( ! box.children.length ) {
			STEPS.forEach( ( [ id, label ] ) => box.append( el( 'li', { 'data-step': id }, el( 'span', { class: 'sgss-step-icon' } ), el( 'span', {}, label ), el( 'span', { class: 'sgss-step-note' } ) ) ) );
		}
		const at = stage === 'done' ? STEPS.length : STEPS.findIndex( ( s ) => s[ 0 ] === stage );
		// A step's message names the step it reports on ("Images 5 of 7", "Posts 30 of 60"), which can be the one
		// that just finished: put the count on that step, not on the one now running.
		const m = /^(Images|Products|Posts|Styles) (\d+) of (\d+)/.exec( message || '' );
		const counted = m ? { Images: 'media', Products: 'products', Posts: 'posts', Styles: 'css' }[ m[ 1 ] ] : '';
		[ ...box.children ].forEach( ( li, i ) => {
			li.classList.toggle( 'is-done', i < at );
			li.classList.toggle( 'is-active', i === at );
			li.querySelector( '.sgss-step-icon' ).innerHTML = i === at ? '<span class="sgss-spinner"></span>' : '';
			if ( counted && li.dataset.step === counted ) li.querySelector( '.sgss-step-note' ).textContent = m[ 2 ] + ' / ' + m[ 3 ];
		} );
	}

	function bar( p, msg ) {
		const v = Math.max( 0, Math.min( 100, p ) );
		$( 'sgss-bar' ).style.width = v + '%';
		$( 'sgss-bar-wrap' ).setAttribute( 'aria-valuenow', String( v ) );
		$( 'sgss-progress-msg' ).textContent = msg || '';
	}

	$( 'sgss-import-form' ).addEventListener( 'submit', ( e ) => {
		e.preventDefault();
		const { site, home } = state.current;
		$( 'sgss-import-form' ).hidden = true;
		$( 'sgss-progress' ).hidden = false;
		$( 'sgss-steps' ).innerHTML = '';
		$( 'sgss-import-eyebrow' ).textContent = 'Importing';
		state.busy = true;
		steps( 'media' );
		bar( 2, 'Asking ' + site.name + ' for the store…' );
		api( 'import/start', { method: 'POST', body: { site: site.id, page: home.id, title: $( 'sgss-import-name' ).value, front: $( 'sgss-import-front' ).checked } } )
			.then( ( r ) => { steps( r.stage, r.message ); bar( r.percent, r.message ); return loop( r.job ); } )
			.catch( ( err ) => {
				state.busy = false;
				$( 'sgss-import-eyebrow' ).textContent = 'Import stopped';
				$( 'sgss-progress-msg' ).innerHTML = '<span class="sgss-error">' + esc( err.message ) + '</span>';
				$( 'sgss-import-form' ).hidden = false;
			} );
	} );

	function loop( job ) {
		return api( 'import/step', { method: 'POST', body: { job } } ).then( ( r ) => {
			steps( r.stage, r.message );
			bar( r.percent, r.message );
			if ( ! r.done ) return loop( job );
			finish( r );
		} );
	}

	function finish( r ) {
		state.busy = false;
		const { site, home } = state.current;
		const res = r.result;
		const s = r.stats;
		$( 'sgss-progress' ).hidden = true;
		$( 'sgss-done' ).hidden = false;
		$( 'sgss-import-eyebrow' ).textContent = 'Done';
		$( 'sgss-done-title' ).textContent = site.name + ' is ready';
		$( 'sgss-view' ).href = res.url;
		$( 'sgss-edit' ).href = res.edit;
		const chips = $( 'sgss-log' );
		chips.innerHTML = '';
		[
			s.products ? plural( s.products, 'product' ) : null,
			s.variations ? plural( s.variations, 'variation' ) : null,
			s.attributes ? plural( s.attributes, 'new attribute' ) : null,
			s.posts ? plural( s.posts, 'post' ) : null,
			s.pages ? plural( s.pages, 'page' ) : null,
			s.designs ? plural( s.designs, 'store design' ) : null,
			s.filters ? plural( s.filters, 'filter set' ) : null,
			s.sliders ? plural( s.sliders, 'slider' ) : null,
			s.reviews ? plural( s.reviews, 'review' ) : null,
			s.templates ? plural( s.templates, 'template' ) : null,
			s.terms ? plural( s.terms, 'new category / tag', 'new categories / tags' ) : null,
			s.media + s.media_reused ? plural( s.media + s.media_reused, 'image' ) : null,
			s.media_failed ? s.media_failed + ' images → placeholder' : null,
		].filter( Boolean ).forEach( ( t ) => chips.append( el( 'li', {}, t ) ) );
		( res.log || [] ).forEach( ( t ) => chips.append( el( 'li', { class: 'is-warn' }, t ) ) );
		state.imported[ key( site.id, home.id ) ] = { page: res.page, url: res.url, title: $( 'sgss-import-name' ).value };
		if ( $( 'sgss-import-front' ).checked ) state.front = res.page;
		state.kitOwner = state.kitOwner || siteKey( site );
		stats();
		nav();
		render();
		$( 'sgss-view' ).focus();
	}

	let t;
	$( 'sgss-search' ).addEventListener( 'input', ( e ) => {
		clearTimeout( t );
		t = setTimeout( () => { state.q = e.target.value; if ( state.lib ) render(); }, 120 );
	} );

	load( false );
}() );
