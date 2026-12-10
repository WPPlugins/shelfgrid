/**
 * Live Search block: results as you type from shelfgrid/v1/live-search (debounced, aborts stale
 * requests), arrow keys / Enter / Escape, "/" focuses the field. Enter with no row picked (and the
 * "View all" row) opens data-base with the term in data-param. Clearing a field that was filled
 * from the page URL reloads the page without the term.
 */
( function () {
	'use strict';

	var DEBOUNCE = 150;

	function esc( str ) {
		return String( str )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' )
			.replace( /"/g, '&quot;' );
	}

	/** Wrap every case-insensitive occurrence of the term in <mark>. */
	function highlight( title, term ) {
		var safe = esc( title );
		var needle = esc( term ).replace( /[.*+?^${}()|[\]\\]/g, '\\$&' );
		try {
			return needle ? safe.replace( new RegExp( '(' + needle + ')', 'gi' ), '<mark>$1</mark>' ) : safe;
		} catch ( e ) {
			return safe;
		}
	}

	/** printf-lite: %d and %s in order. */
	function fill( text, num, term ) {
		return esc( text ).replace( '%d', String( num ) ).replace( '%s', esc( term ) );
	}

	function Search( box ) {
		this.box     = box;
		this.input   = box.querySelector( '.shelfgrid-live-search__input' );
		this.panel   = box.querySelector( '.shelfgrid-live-search__panel' );
		this.clear   = box.querySelector( '.shelfgrid-live-search__clear' );
		this.key     = box.querySelector( '.shelfgrid-live-search__key' );
		this.d       = box.dataset;
		this.min     = parseInt( this.d.min, 10 ) || 2;
		this.timer   = null;
		this.ctrl    = null;
		this.rows    = [];
		this.active  = -1;
		this.bind();
	}

	Search.prototype.url = function ( q ) {
		var url = new URL( this.d.base, window.location.href );
		url.searchParams.delete( this.d.param );
		if ( q ) {
			url.searchParams.set( this.d.param, q );
		}
		return url.toString();
	};

	Search.prototype.bind = function () {
		var self = this;
		this.input.addEventListener( 'input', function () {
			self.onType();
		} );
		this.input.addEventListener( 'focus', function () {
			self.box.classList.add( 'is-focused' );
			if ( self.key ) {
				self.key.hidden = true;
			}
			if ( self.panel.innerHTML && self.input.value.trim().length >= self.min ) {
				self.open();
			}
		} );
		this.input.addEventListener( 'blur', function () {
			self.box.classList.remove( 'is-focused' );
			if ( self.key && ! self.input.value ) {
				self.key.hidden = false;
			}
		} );
		this.input.addEventListener( 'keydown', function ( e ) {
			self.onKeyDown( e );
		} );
		this.clear.addEventListener( 'click', function () {
			if ( self.d.active ) {
				window.location.href = self.url( '' );
				return;
			}
			self.reset();
			self.input.focus();
		} );
		this.panel.addEventListener( 'mousedown', function ( e ) {
			var row = e.target.closest( '[data-url]' );
			if ( row ) {
				e.preventDefault();
				window.location.href = row.getAttribute( 'data-url' );
			}
		} );
		this.panel.addEventListener( 'mousemove', function ( e ) {
			var row = e.target.closest( '[data-url]' );
			var idx = row ? self.rows.indexOf( row ) : -1;
			if ( -1 !== idx && idx !== self.active ) {
				self.setActive( idx );
			}
		} );
		document.addEventListener( 'click', function ( e ) {
			if ( ! self.box.contains( e.target ) ) {
				self.close();
			}
		} );
		if ( this.key ) {
			document.addEventListener( 'keydown', function ( e ) {
				var el = document.activeElement;
				if ( '/' !== e.key || ( el && ( 'INPUT' === el.tagName || 'TEXTAREA' === el.tagName || 'SELECT' === el.tagName || el.isContentEditable ) ) ) {
					return;
				}
				e.preventDefault();
				self.input.focus();
			} );
		}
	};

	Search.prototype.onType = function () {
		var self = this;
		var q    = this.input.value.trim();
		this.clear.hidden = ! q && ! this.d.active;
		if ( this.key ) {
			this.key.hidden = !! q;
		}
		window.clearTimeout( this.timer );
		if ( q.length < this.min ) {
			this.close();
			this.panel.innerHTML = '';
			return;
		}
		this.timer = window.setTimeout( function () {
			self.fetch( q );
		}, DEBOUNCE );
	};

	Search.prototype.fetch = function ( q ) {
		var self = this;
		if ( this.ctrl ) {
			this.ctrl.abort();
		}
		this.ctrl = 'AbortController' in window ? new AbortController() : null;
		var url = new URL( this.d.endpoint, window.location.href );
		url.searchParams.set( 'q', q );
		url.searchParams.set( 'limit', this.d.limit );
		url.searchParams.set( 'img', this.d.image );

		this.note( 'Searching…' );
		window.fetch( url.toString(), { credentials: 'same-origin', signal: this.ctrl ? this.ctrl.signal : undefined } )
			.then( function ( r ) {
				if ( ! r.ok ) {
					throw new Error( 'HTTP ' + r.status );
				}
				return r.json();
			} )
			.then( function ( data ) {
				// A slower earlier request must not overwrite a newer term.
				if ( self.input.value.trim() === q ) {
					self.render( data, q );
				}
			} )
			.catch( function ( err ) {
				if ( ( ! err || 'AbortError' !== err.name ) && self.input.value.trim() === q ) {
					self.note( 'Search is unavailable right now.' );
				}
			} );
	};

	Search.prototype.render = function ( data, q ) {
		var results = ( data && data.results ) || [];
		var total   = ( data && data.total ) || 0;
		var image   = '1' === this.d.image;
		var date    = '1' === this.d.date;
		var html    = '';

		if ( ! results.length ) {
			html = '<div class="shelfgrid-live-search__empty"><p class="shelfgrid-live-search__empty-title">' + fill( this.d.emptyTitle, 0, q ) + '</p>'
				+ ( this.d.emptyText ? '<p>' + esc( this.d.emptyText ) + '</p>' : '' ) + '</div>';
		}
		results.forEach( function ( item ) {
			html += '<a class="shelfgrid-live-search__row shelfgrid-d-flex' + ( image ? ' has-thumb' : '' ) + '" role="option" href="' + esc( item.url ) + '" data-url="' + esc( item.url ) + '">'
				+ ( image ? '<span class="shelfgrid-live-search__thumb" aria-hidden="true">' + ( item.image ? '<img src="' + esc( item.image ) + '" alt="" loading="lazy" decoding="async">' : '' ) + '</span>' : '' )
				+ '<span class="shelfgrid-live-search__text shelfgrid-d-flex"><span class="shelfgrid-live-search__title">' + highlight( item.title, q ) + '</span>'
				+ ( date && item.date ? '<span class="shelfgrid-live-search__date">' + esc( item.date ) + '</span>' : '' )
				+ '</span></a>';
		} );
		if ( '1' === this.d.viewAll && total > results.length ) {
			var all = this.url( q );
			html += '<a class="shelfgrid-live-search__all" role="option" href="' + esc( all ) + '" data-url="' + esc( all ) + '">' + fill( this.d.allText, total, q ) + '</a>';
		}

		this.panel.innerHTML = html;
		this.rows   = Array.prototype.slice.call( this.panel.querySelectorAll( '[data-url]' ) );
		this.active = -1;
		this.open();
	};

	Search.prototype.note = function ( text ) {
		this.panel.innerHTML = '<div class="shelfgrid-live-search__note">' + esc( text ) + '</div>';
		this.rows   = [];
		this.active = -1;
		this.open();
	};

	Search.prototype.setActive = function ( idx ) {
		if ( this.rows[ this.active ] ) {
			this.rows[ this.active ].classList.remove( 'is-active' );
		}
		this.active = idx;
		if ( this.rows[ idx ] ) {
			this.rows[ idx ].classList.add( 'is-active' );
			this.rows[ idx ].scrollIntoView( { block: 'nearest' } );
		}
	};

	Search.prototype.onKeyDown = function ( e ) {
		if ( 'Escape' === e.key ) {
			if ( this.panel.hidden ) {
				this.reset();
			} else {
				this.close();
			}
			return;
		}
		if ( 'ArrowDown' === e.key || 'ArrowUp' === e.key ) {
			if ( ! this.rows.length ) {
				return;
			}
			e.preventDefault();
			var next = this.active + ( 'ArrowDown' === e.key ? 1 : -1 );
			this.setActive( next >= this.rows.length ? 0 : ( next < 0 ? this.rows.length - 1 : next ) );
			return;
		}
		if ( 'Enter' === e.key ) {
			var q = this.input.value.trim();
			e.preventDefault();
			if ( this.rows[ this.active ] ) {
				window.location.href = this.rows[ this.active ].getAttribute( 'data-url' );
			} else if ( q || this.d.active ) {
				window.location.href = this.url( q );
			}
		}
	};

	Search.prototype.open = function () {
		this.panel.hidden = false;
		this.input.setAttribute( 'aria-expanded', 'true' );
	};

	Search.prototype.close = function () {
		this.panel.hidden = true;
		this.input.setAttribute( 'aria-expanded', 'false' );
		if ( this.rows[ this.active ] ) {
			this.rows[ this.active ].classList.remove( 'is-active' );
		}
		this.active = -1;
	};

	Search.prototype.reset = function () {
		this.input.value     = '';
		this.panel.innerHTML = '';
		this.rows            = [];
		this.close();
		this.clear.hidden = ! this.d.active;
		if ( this.key ) {
			this.key.hidden = false;
		}
	};

	function init() {
		document.querySelectorAll( '.shelfgrid-live-search__box' ).forEach( function ( box ) {
			if ( ! box.dataset.ready ) {
				box.dataset.ready = '1';
				new Search( box );
			}
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
