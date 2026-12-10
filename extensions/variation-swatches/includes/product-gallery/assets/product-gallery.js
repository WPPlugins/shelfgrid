/**
 * Product Gallery (class-product-gallery.php): galleries marked [data-shelfgrid-gallery].
 *
 *   flex    WooCommerce's FlexSlider over .slides > li. The thumbnail row is rendered by PHP and
 *           handed to FlexSlider as manualControls, so nothing moves when it starts. Zoom (wc-zoom)
 *           starts on a slide's first hover, so full-size files load only when wanted; the
 *           lightbox is PhotoSwipe (WooCommerce's .pswp markup).
 *   grid    every photo at once (CSS grid; a scroll-snap row on phones). Zoom and lightbox as above;
 *           a "+N" tile opens the lightbox at the hidden photos. As one row (grid_row) the arrows
 *           [data-shelfgrid-pg-step] scroll it by one photo and turn off at either end.
 *   simple  one photo; thumbnails and arrows swap it.
 *
 * Variations: WooCommerce calls $.fn.wc_variations_image_update on found_variation and reset; for a
 * form next to one of these galleries it is answered here. variation.shelfgrid_gallery (inline in the
 * variation JSON) rebuilds the gallery; no list, or a reset, brings back the product's own gallery
 * (the markup as first rendered). A swap keeps the layout (thumbnail column / row reserved by PHP),
 * waits for the new first photo to decode, then crossfades from a copy of the old one.
 *
 * Started on DOM ready and for Quick View popup content (shelfgrid_quick_view_loaded).
 */
( function ( $ ) {
	'use strict';

	var ATTR = 'data-shelfgrid-gallery';

	function config( root ) {
		try {
			return JSON.parse( root.getAttribute( ATTR ) ) || {};
		} catch ( e ) {
			return {};
		}
	}

	function el( tag, attrs ) {
		var n = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			if ( null !== attrs[ k ] && undefined !== attrs[ k ] && '' !== attrs[ k ] ) {
				n.setAttribute( k, attrs[ k ] );
			}
		} );
		return n;
	}

	/* ---- FlexSlider engine ---------------------------------------------- */

	function startFlex( root, c ) {
		var slider = root.querySelector( '.shelfgrid-pg__slider' );
		var slides = slider ? slider.querySelectorAll( '.slides > li' ) : [];
		var thumbs = root.querySelectorAll( '.shelfgrid-pg__thumbs > li' );
		if ( ! slider || slides.length < 2 || ! $ || ! $.fn.flexslider ) {
			root.classList.add( 'is-ready' );
			return;
		}
		// FlexSlider widens .slides at once but sizes the slides 100 ms later; until then each square
		// slide would be as wide as the whole strip (and as tall). Give them their width up front.
		slider.style.setProperty( '--pg-slide-w', ( root.shelfgridSlideW || slider.clientWidth ) + 'px' );
		root.shelfgridSlideW = 0;
		$( slider ).flexslider( {
			selector: '.slides > li',
			animation: c.animation || 'slide',
			animationLoop: false, // looping clones slides, which breaks the lightbox index
			animationSpeed: 350,
			slideshow: false,
			smoothHeight: false,
			keyboard: false, // would steer every slider on the page
			touch: true,
			controlNav: c.thumbs && thumbs.length ? true : !! c.dots,
			manualControls: c.thumbs && thumbs.length ? $( thumbs ) : '',
			directionNav: !! c.arrows,
			prevText: '',
			nextText: '',
			start: function () {
				root.classList.add( 'is-ready' );
				Array.prototype.forEach.call( root.querySelectorAll( '.flex-prev, .flex-next' ), function ( a ) {
					a.setAttribute( 'role', 'button' );
					a.setAttribute( 'aria-label', a.classList.contains( 'flex-prev' ) ? 'Previous image' : 'Next image' );
				} );
			},
			after: function ( s ) {
				var active = thumbs[ s.currentSlide ];
				var list = root.querySelector( '.shelfgrid-pg__thumbs' );
				if ( active && list ) {
					list.scrollTo( {
						left: active.offsetLeft - ( list.clientWidth - active.offsetWidth ) / 2,
						top: active.offsetTop - ( list.clientHeight - active.offsetHeight ) / 2,
						behavior: 'smooth',
					} );
				}
			},
		} );
	}

	function currentIndex( root ) {
		var s = $ && $( root.querySelector( '.shelfgrid-pg__slider' ) ).data( 'flexslider' );
		return s ? s.currentSlide : 0;
	}

	function bindFlex( root ) {
		var last = null;
		root.addEventListener( 'mousemove', function ( e ) {
			last = e;
		} );
		// Zoom on first hover of a slide, and only when the file is larger than the slide.
		root.addEventListener( 'mouseover', function ( e ) {
			var c = config( root );
			var li = e.target.closest ? e.target.closest( '.shelfgrid-pg__slide' ) : null;
			if ( ! c.zoom || ! li || li.shelfgridZoom || ! $ || ! $.fn.zoom ) {
				return;
			}
			var a = li.querySelector( '.shelfgrid-pg__link' );
			if ( ! a || ( parseInt( a.getAttribute( 'data-w' ), 10 ) || 0 ) <= li.clientWidth * 1.1 ) {
				return;
			}
			li.shelfgridZoom = true;
			$( li ).zoom( {
				url: a.href,
				touch: false,
				magnify: 1,
				callback: function () {
					// jquery.zoom binds its hover handlers once the file loads; start it if still hovered.
					if ( li.matches( ':hover' ) && last ) {
						$( li ).trigger( $.Event( 'mouseenter', { pageX: last.pageX, pageY: last.pageY } ) );
					}
				},
			} );
		} );
		root.addEventListener( 'click', function ( e ) {
			var t = e.target.closest ? e.target : null;
			if ( ! t ) {
				return;
			}
			var expand = t.closest( '.shelfgrid-pg__expand' );
			var slide = t.closest( '.shelfgrid-pg__slide' );
			if ( ! expand && ! slide ) {
				return;
			}
			e.preventDefault(); // never navigate to the image file
			if ( config( root ).lightbox ) {
				var at = expand ? currentIndex( root ) : Array.prototype.indexOf.call( slide.parentNode.children, slide );
				openLightbox( root, slide && slide.querySelector( '.shelfgrid-pg__more' ) ? at + 1 : at ); // "+N" starts at the hidden photos
			}
		} );
	}

	function openLightbox( root, index ) {
		if ( 'function' !== typeof window.PhotoSwipe || 'function' !== typeof window.PhotoSwipeUI_Default ) {
			return;
		}
		var dialog = root.closest( 'dialog' );
		var pswp = ( dialog && dialog.querySelector( '.pswp' ) ) || document.querySelector( '.pswp' );
		if ( ! pswp ) {
			return;
		}
		var items = Array.prototype.map.call( root.querySelectorAll( '.slides > li .shelfgrid-pg__link, .shelfgrid-pg__grid > li .shelfgrid-pg__link' ), function ( a ) {
			var img = a.querySelector( 'img' );
			return {
				src: a.href,
				w: parseInt( a.getAttribute( 'data-w' ), 10 ) || 1200,
				h: parseInt( a.getAttribute( 'data-h' ), 10 ) || 1200,
				msrc: img ? img.currentSrc || img.src : '',
				title: img ? img.getAttribute( 'alt' ) || '' : '',
			};
		} );
		// In a dialog (quick view) the lightbox must be the dialog's own child: containers isolate
		// their stacking, so inside the gallery's column the summary column would paint over it,
		// and outside the dialog the top layer would cover it. Put back where it was on close.
		var home = null;
		if ( dialog && pswp.parentNode !== dialog ) {
			home = { parent: pswp.parentNode, next: pswp.nextSibling };
			dialog.appendChild( pswp );
		}
		var box = new window.PhotoSwipe( pswp, window.PhotoSwipeUI_Default, items, {
			index: Math.max( 0, Math.min( index || 0, items.length - 1 ) ),
			shareEl: false,
			closeOnScroll: false,
			history: false,
			hideAnimationDuration: 0,
			showAnimationDuration: 0,
		} );
		if ( home ) {
			box.listen( 'destroy', function () {
				if ( home.parent.isConnected ) {
					home.parent.insertBefore( pswp, home.next && home.next.parentNode === home.parent ? home.next : null );
				}
			} );
		}
		box.init();
	}

	/* ---- Simple engine -------------------------------------------------- */

	function setMain( root, src, srcset, sizes ) {
		var img = root.querySelector( '.shelfgrid-qvg__img' );
		if ( ! img || ! src ) {
			return;
		}
		img.classList.add( 'is-swapping' );
		var done = function () {
			img.classList.remove( 'is-swapping' );
		};
		img.onload = done;
		img.onerror = done;
		if ( srcset ) {
			img.setAttribute( 'srcset', srcset );
			if ( sizes ) {
				img.setAttribute( 'sizes', sizes );
			}
		} else {
			img.removeAttribute( 'srcset' );
		}
		img.src = src;
		if ( img.complete ) {
			done();
		}
	}

	function showThumb( root, index ) {
		var thumbs = root.querySelectorAll( '.shelfgrid-qvg__thumb' );
		if ( ! thumbs.length ) {
			return;
		}
		index = ( ( index % thumbs.length ) + thumbs.length ) % thumbs.length;
		Array.prototype.forEach.call( thumbs, function ( t, n ) {
			t.classList.toggle( 'is-active', n === index );
			t.setAttribute( 'aria-pressed', n === index ? 'true' : 'false' );
		} );
		setMain( root, thumbs[ index ].getAttribute( 'data-src' ), thumbs[ index ].getAttribute( 'data-srcset' ), thumbs[ index ].getAttribute( 'data-sizes' ) );
	}

	function activeThumb( root ) {
		var thumbs = Array.prototype.slice.call( root.querySelectorAll( '.shelfgrid-qvg__thumb' ) );
		return Math.max( 0, thumbs.indexOf( root.querySelector( '.shelfgrid-qvg__thumb.is-active' ) ) );
	}

	document.addEventListener( 'click', function ( e ) {
		var t = e.target.closest ? e.target : null;
		var root = t && t.closest( '[' + ATTR + '].shelfgrid-pg--simple' );
		if ( ! root ) {
			return;
		}
		var thumb = t.closest( '.shelfgrid-qvg__thumb' );
		var step = t.closest( '[data-shelfgrid-qvg-step]' );
		if ( thumb ) {
			showThumb( root, Array.prototype.indexOf.call( root.querySelectorAll( '.shelfgrid-qvg__thumb' ), thumb ) );
		} else if ( step && root.querySelector( '.shelfgrid-qvg__thumb' ) ) {
			showThumb( root, activeThumb( root ) + parseInt( step.getAttribute( 'data-shelfgrid-qvg-step' ), 10 ) );
		}
	} );

	/* ---- Variation galleries -------------------------------------------- */

	function slideFor( img, i, grid ) {
		var li = el( 'li', { class: 'shelfgrid-pg__slide' + ( grid ? ' shelfgrid-pg__cell' : '' ) } );
		var a = el( 'a', { class: 'shelfgrid-pg__link', href: img.full, 'data-w': img.fw, 'data-h': img.fh } );
		a.appendChild( el( 'img', { class: 'shelfgrid-pg__img', src: img.src, srcset: img.srcset, sizes: img.sizes, width: img.w, height: img.h, alt: img.alt, loading: i ? 'lazy' : 'eager', decoding: 'async' } ) );
		li.appendChild( a );
		return li;
	}

	function thumbFor( img, i, n, flex ) {
		var label = 'Show image ' + ( i + 1 ) + ' of ' + n;
		var pic = el( 'img', { src: img.thumb, alt: '', loading: i < 5 ? 'eager' : 'lazy', decoding: 'async' } );
		if ( flex ) {
			var li = el( 'li', { class: 'shelfgrid-pg__thumb' + ( 0 === i ? ' flex-active' : '' ) } );
			var b = el( 'button', { type: 'button', 'aria-label': label } );
			b.appendChild( pic );
			li.appendChild( b );
			return li;
		}
		var btn = el( 'button', { type: 'button', class: 'shelfgrid-qvg__thumb' + ( 0 === i ? ' is-active' : '' ), 'data-src': img.src, 'data-srcset': img.srcset, 'data-sizes': img.sizes, 'aria-label': label, 'aria-pressed': 0 === i ? 'true' : 'false' } );
		btn.appendChild( pic );
		return btn;
	}

	/** The product's gallery markup with these images in it. */
	function build( root, c, images ) {
		var tpl = document.createElement( 'div' );
		tpl.innerHTML = root.shelfgridDefault;
		var flex = 'flex' === c.engine;
		if ( 'grid' === c.engine ) {
			var grid = tpl.querySelector( '.shelfgrid-pg__grid' );
			var limit = c.limit && c.limit < images.length ? c.limit : 0;
			grid.textContent = '';
			images.forEach( function ( img, i ) {
				var cell = slideFor( img, i, true );
				if ( limit && i >= limit ) {
					cell.hidden = true;
				}
				if ( limit && i === limit - 1 ) {
					var more = el( 'span', { class: 'shelfgrid-pg__more shelfgrid-d-flex' } );
					more.textContent = '+' + ( images.length - limit );
					cell.firstChild.appendChild( more );
				}
				grid.appendChild( cell );
			} );
			return tpl.innerHTML;
		}
		var thumbs = tpl.querySelector( flex ? '.shelfgrid-pg__thumbs' : '.shelfgrid-qvg__thumbs' );
		if ( thumbs ) {
			thumbs.textContent = '';
			images.forEach( function ( img, i ) {
				thumbs.appendChild( thumbFor( img, i, images.length, flex ) );
			} );
			// Same layout for every variation: a reserved thumbnail column / row stays, even for one photo.
			thumbs.hidden = ! root.shelfgridThumbs && images.length < 2;
		}
		if ( flex ) {
			var list = tpl.querySelector( '.slides' );
			list.textContent = '';
			images.forEach( function ( img, i ) {
				list.appendChild( slideFor( img, i ) );
			} );
			var first = list.querySelector( 'img' );
			if ( first ) {
				first.setAttribute( 'fetchpriority', 'high' );
			}
		} else {
			var main = tpl.querySelector( '.shelfgrid-qvg__img' );
			if ( main ) {
				main.setAttribute( 'src', images[ 0 ].src );
				main.setAttribute( 'srcset', images[ 0 ].srcset || '' );
				main.setAttribute( 'sizes', images[ 0 ].sizes || '' );
				main.setAttribute( 'alt', images[ 0 ].alt || '' );
			}
			Array.prototype.forEach.call( tpl.querySelectorAll( '.shelfgrid-qvg__nav' ), function ( n ) {
				n.hidden = ! c.arrows || images.length < 2;
			} );
		}
		return tpl.innerHTML;
	}

	/** First photo of a gallery's markup, as { src, srcset, sizes }. */
	function firstOf( html ) {
		var tpl = document.createElement( 'div' );
		tpl.innerHTML = html;
		var img = tpl.querySelector( '.shelfgrid-pg__img, .shelfgrid-qvg__img' );
		return img ? { src: img.getAttribute( 'src' ), srcset: img.getAttribute( 'srcset' ), sizes: img.getAttribute( 'sizes' ) } : null;
	}

	/**
	 * Downloads and decodes the first photo (and fetches the thumbnails) before the swap, so the new
	 * gallery paints complete in one frame. Gives up waiting after 700 ms.
	 */
	function preload( first, thumbs ) {
		var jobs = ( thumbs || [] ).map( function ( src ) {
			return new Promise( function ( resolve ) {
				var t = new Image();
				t.onload = t.onerror = resolve;
				t.src = src;
			} );
		} );
		if ( first && first.src ) {
			var img = new Image();
			if ( first.srcset ) {
				img.sizes = first.sizes || '';
				img.srcset = first.srcset;
			}
			img.src = first.src;
			jobs.push( img.decode ? img.decode()[ 'catch' ]( function () {} ) : new Promise( function ( resolve ) {
				img.onload = img.onerror = resolve;
			} ) );
		}
		return Promise.race( [ Promise.all( jobs ), new Promise( function ( resolve ) {
			setTimeout( resolve, 700 );
		} ) ] );
	}

	/** The photo showing now, and the box it sits in. */
	function visible( root ) {
		var img = root.querySelector( '.flex-active-slide .shelfgrid-pg__img' ) || root.querySelector( '.shelfgrid-pg__img, .shelfgrid-qvg__img' );
		return img;
	}

	/**
	 * Crossfade: a copy of the old photo is laid over the new gallery and faded out, so the photo
	 * changes smoothly while the layout stays exactly where it was.
	 */
	function crossfade( root, ghost ) {
		var box = root.querySelector( '.shelfgrid-pg__slider, .shelfgrid-qvg__stage' );
		if ( ! ghost || ! box ) {
			return;
		}
		ghost.className = 'shelfgrid-pg__ghost';
		ghost.removeAttribute( 'loading' );
		ghost.removeAttribute( 'srcset' ); // keep the exact file already on screen
		box.appendChild( ghost );
		void ghost.offsetWidth; // start the transition from opacity 1
		ghost.classList.add( 'is-out' );
		var gone = function () {
			if ( ghost.parentNode ) {
				ghost.parentNode.removeChild( ghost );
			}
		};
		ghost.addEventListener( 'transitionend', gone, { once: true } );
		setTimeout( gone, 600 );
	}

	function swap( root, variation ) {
		var c = config( root );
		if ( false === c.variations ) {
			return;
		}
		var images = variation && variation.shelfgrid_gallery && variation.shelfgrid_gallery.length ? variation.shelfgrid_gallery : null;
		var key = images ? images.map( function ( i ) {
			return i.id;
		} ).join( ',' ) : '';
		if ( ( root.shelfgridKey || '' ) === key ) {
			if ( 'flex' === c.engine && $ ) {
				var s = $( root.querySelector( '.shelfgrid-pg__slider' ) ).data( 'flexslider' );
				if ( s && s.currentSlide ) {
					s.flexAnimate( 0 );
				}
			} else if ( root.querySelector( '.shelfgrid-qvg__thumb' ) ) {
				showThumb( root, 0 );
			}
			return;
		}
		root.shelfgridKey = key;
		var token = ( root.shelfgridToken || 0 ) + 1;
		root.shelfgridToken = token;
		var html = images ? build( root, c, images ) : root.shelfgridDefault;
		var first = images ? images[ 0 ] : firstOf( html );
		var thumbs = images ? images.map( function ( i ) {
			return i.thumb;
		} ) : [];
		preload( first, thumbs ).then( function () {
			if ( root.shelfgridToken !== token ) {
				return; // a later pick won
			}
			var old = visible( root );
			var ghost = old ? old.cloneNode( false ) : null;
			if ( ghost && old ) {
				ghost.style.objectFit = getComputedStyle( old ).objectFit;
			}
			var box = root.querySelector( '.shelfgrid-pg__slider' );
			root.shelfgridSlideW = box ? box.clientWidth : 0; // a swap never changes the width; don't re-measure mid-swap
			root.style.minHeight = root.offsetHeight + 'px'; // hold the space while FlexSlider measures
			root.innerHTML = html;
			if ( 'flex' === c.engine ) {
				startFlex( root, c );
			}
			var list = root.querySelector( '.shelfgrid-pg__thumbs, .shelfgrid-qvg__thumbs' );
			if ( list && images ) {
				list.classList.add( 'is-new' );
			}
			if ( 'grid' === c.engine ) {
				root.querySelector( '.shelfgrid-pg__grid' ).classList.add( 'is-new' );
			} else {
				crossfade( root, ghost );
			}
			root.style.minHeight = '';
		} );
	}

	/** The gallery that belongs with a variation form: same popup, same template or same product. */
	function galleryFor( form ) {
		var scope = form.closest( '.shelfgrid-qv-content' ) || form.closest( '.shelfgrid-tb-location' ) || form.closest( '.product' );
		return scope ? scope.querySelector( '[' + ATTR + ']' ) : null;
	}

	function patch() {
		if ( ! $ || ! $.fn.wc_variations_image_update || $.fn.wc_variations_image_update.shelfgrid ) {
			return;
		}
		var original = $.fn.wc_variations_image_update;
		var mine = function ( variation ) {
			var root = this[ 0 ] && galleryFor( this[ 0 ] );
			if ( root ) {
				init( root.parentNode );
				swap( root, variation );
				return this;
			}
			return original.apply( this, arguments );
		};
		mine.shelfgrid = true;
		$.fn.wc_variations_image_update = mine;
	}

	/* ---- One-row grid: arrows ------------------------------------------- */

	function rowState( list ) {
		var main = list.parentNode;
		var max  = list.scrollWidth - list.clientWidth - 1;
		Array.prototype.forEach.call( main.querySelectorAll( '[data-shelfgrid-pg-step]' ), function ( b ) {
			b.disabled = '-1' === b.getAttribute( 'data-shelfgrid-pg-step' ) ? list.scrollLeft <= 1 : list.scrollLeft >= max;
		} );
	}

	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest && e.target.closest( '[data-shelfgrid-pg-step]' );
		var list = btn && btn.parentNode.querySelector( '.shelfgrid-pg__grid' );
		if ( ! list || ! list.firstElementChild ) {
			return;
		}
		var gap = parseFloat( getComputedStyle( list ).columnGap ) || 0;
		list.scrollBy( { left: ( list.firstElementChild.getBoundingClientRect().width + gap ) * parseInt( btn.getAttribute( 'data-shelfgrid-pg-step' ), 10 ), behavior: 'smooth' } );
	} );

	document.addEventListener( 'scroll', function ( e ) {
		if ( e.target.classList && e.target.classList.contains( 'shelfgrid-pg__grid' ) && e.target.parentNode.querySelector( '[data-shelfgrid-pg-step]' ) ) {
			rowState( e.target );
		}
	}, true );

	/* ---- Start ------------------------------------------------------------ */

	function init( scope ) {
		Array.prototype.forEach.call( ( scope || document ).querySelectorAll( '[' + ATTR + ']' ), function ( root ) {
			if ( root.shelfgridInit ) {
				return;
			}
			root.shelfgridInit = true;
			root.shelfgridDefault = root.innerHTML; // before FlexSlider rewrites it
			var list = root.querySelector( '.shelfgrid-pg__thumbs, .shelfgrid-qvg__thumbs' );
			root.shelfgridThumbs = !! list && ! list.hidden; // layout is fixed from here on
			var c = config( root );
			if ( 'flex' === c.engine || 'grid' === c.engine ) {
				bindFlex( root ); // zoom + lightbox
			}
			if ( 'flex' === c.engine ) {
				startFlex( root, c );
			}
		} );
	}

	patch();
	if ( $ ) {
		$( patch ); // add-to-cart-variation.js may load after this file; forms start on DOM ready too
		$( document ).on( 'wc_variation_form', patch );
		$( document.body ).on( 'shelfgrid_quick_view_loaded', function ( e, body ) {
			patch();
			init( body );
		} );
	}
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			init( document );
		} );
	} else {
		init( document );
	}
	window.shelfgridGallery = { init: init };
}( window.jQuery ) );
